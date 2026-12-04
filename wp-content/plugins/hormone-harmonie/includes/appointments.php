<?php
defined('ABSPATH')||exit;
require_once __DIR__.'/appointments-validation.php';
function hh_ap_table($name){global $wpdb;return $wpdb->prefix.'hh_ap_'.$name;}
function hh_ap_query($sql){global $wpdb;$result=$wpdb->query($sql);if($result===false)throw new RuntimeException('Enregistrement indisponible.');return $result;}
function hh_ap_install(){
 global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$collate=$wpdb->get_charset_collate();
 $schemas=array(
 'services'=>"id varchar(36) NOT NULL, name varchar(190) NOT NULL, short_description text NOT NULL, description longtext NOT NULL, duration int NOT NULL, meeting_type varchar(20) NOT NULL, active tinyint NOT NULL DEFAULT 1, sort_order int NOT NULL DEFAULT 0, PRIMARY KEY (id)",
 'slots'=>"id varchar(36) NOT NULL, service_id varchar(36) NOT NULL, starts bigint NOT NULL, ends bigint NOT NULL, cents int NOT NULL DEFAULT 0, status varchar(20) NOT NULL DEFAULT 'available', meeting_url text NOT NULL, booking_id bigint NULL, PRIMARY KEY (id), KEY availability (service_id,status,starts)",
 'bookings'=>"id bigint unsigned NOT NULL AUTO_INCREMENT, reference varchar(45) NOT NULL, slot_id varchar(36) NOT NULL, token varchar(64) NOT NULL, state varchar(24) NOT NULL, cents int NOT NULL, stripe_mode varchar(4) NOT NULL DEFAULT 'test', session_id varchar(255) NULL, checkout_url text NOT NULL, expires bigint NOT NULL, first_name varchar(100) NOT NULL, last_name varchar(100) NOT NULL, email varchar(190) NOT NULL, phone varchar(30) NOT NULL, questionnaire longtext NOT NULL, meeting_url text NOT NULL, created bigint NOT NULL, email_sent bigint NULL, email_lock bigint NULL, PRIMARY KEY (id), UNIQUE KEY token (token), UNIQUE KEY reference (reference), UNIQUE KEY session_id (session_id), KEY pending (state,expires)",
 'documents'=>"id varchar(36) NOT NULL, booking_id bigint NOT NULL, name varchar(180) NOT NULL, mime varchar(40) NOT NULL, bytes int NOT NULL, PRIMARY KEY (id), KEY booking (booking_id)",
 'chunks'=>"document_id varchar(36) NOT NULL, chunk_no int NOT NULL, content mediumblob NOT NULL, PRIMARY KEY (document_id,chunk_no)"
 );
 foreach($schemas as $name=>$definition){$definition=str_replace(', ',",\n",$definition);dbDelta('CREATE TABLE '.hh_ap_table($name)." (\n".$definition."\n) ENGINE=InnoDB $collate;");}
 foreach(array_keys($schemas) as $name)if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',hh_ap_table($name)))!==hh_ap_table($name))throw new RuntimeException('Table manquante.');
 $source='C:/Users/Katana/AppData/Local/Temp/HormoneEtHarmony-backups/block7-source-private.json';$data=json_decode(file_get_contents($source),true);if(!$data)throw new RuntimeException('Source consultations absente.');
 foreach($data['services'] as $s){$table=hh_ap_table('services');if(!$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id=%s",$s['id'])))if($wpdb->insert($table,array('id'=>$s['id'],'name'=>$s['name'],'short_description'=>$s['short_description']??'','description'=>$s['description']??'','duration'=>(int)$s['duration_minutes'],'meeting_type'=>$s['meeting_type'],'active'=>(int)$s['is_active'],'sort_order'=>(int)$s['display_order']))===false)throw new RuntimeException('Import service impossible.');}
 foreach($data['slots'] as $s){$table=hh_ap_table('slots');if(!$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id=%s",$s['id'])))if($wpdb->insert($table,array('id'=>$s['id'],'service_id'=>$s['service_id'],'starts'=>hh_ap_time($s['available_date'],$s['start_time']),'ends'=>hh_ap_time($s['available_date'],$s['end_time']),'cents'=>hh_ap_price($s['price']),'status'=>$s['status']==='booked'?'legacy_booked':$s['status'],'meeting_url'=>hh_ap_url($s['meeting_url']??'')))===false)throw new RuntimeException('Import créneau impossible.');}
 $page=(int)(get_option('hh_page_ids',array())['consultation']??0);if(!$page)throw new RuntimeException('Page consultation absente.');
 if(!get_option('hh_ap_ready'))update_option('hh_ap_page_before',array('content'=>get_post_field('post_content',$page),'status'=>get_post_status($page)),false);
 wp_update_post(array('ID'=>$page,'post_content'=>'[hh_consultations]','post_status'=>'publish'));update_option('hh_ap_ready','1',false);
 if(!wp_next_scheduled('hh_ap_refresh'))wp_schedule_event(time()+60,'hh_five_minutes','hh_ap_refresh');
}
function hh_ap_link($token){$page=(int)(get_option('hh_page_ids',array())['consultation']??0);return add_query_arg('hh_booking',$token,get_permalink($page));}
function hh_ap_booking($token){global $wpdb;if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token))return null;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.hh_ap_table('bookings').' WHERE token=%s',$token),ARRAY_A);}
function hh_ap_book($data,$files,$token){
 global $wpdb;$b=hh_ap_table('bookings');$s=hh_ap_table('slots');$services=hh_ap_table('services');
 if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new InvalidArgumentException('Formulaire invalide.');
 $existing=hh_ap_booking($token);if($existing)return $existing;
 if(count($files)>3)throw new InvalidArgumentException('Trois documents maximum.');
 foreach($files as &$file){$file['mime']=hh_ap_file_type($file['content']);$file['name']=substr(sanitize_file_name($file['name']),0,180)?:'document';}unset($file);
 hh_ap_query('START TRANSACTION');
 try{
  // One practitioner: also lock overlapping slots across services to prevent concurrent overlap.
  $slot=$wpdb->get_row($wpdb->prepare("SELECT s.* FROM $s s JOIN $services v ON v.id=s.service_id WHERE s.id=%s AND s.service_id=%s AND v.active=1 FOR UPDATE",$data['slot_id'],$data['service_id']),ARRAY_A);
  if(!$slot||$slot['status']!=='available'||(int)$slot['starts']<=time())throw new InvalidArgumentException('Ce créneau n’est plus disponible.');
  $conflicts=$wpdb->get_results($wpdb->prepare("SELECT id,status FROM $s WHERE starts<%d AND ends>%d AND id<>%s FOR UPDATE",$slot['ends'],$slot['starts'],$slot['id']),ARRAY_A);
  foreach($conflicts as $c)if(in_array($c['status'],array('held','booked','legacy_booked'),true))throw new InvalidArgumentException('Un rendez-vous occupe déjà cet horaire.');
  $mode=hh_ap_mode();if($slot['cents']>0&&!hh_ap_stripe_key($mode))throw new RuntimeException('Paiement indisponible : contactez H&H.');
  $row=array('reference'=>'RDV-'.strtoupper(wp_generate_uuid4()),'slot_id'=>$slot['id'],'token'=>$token,'state'=>$slot['cents']>0?'pending':'confirmed','cents'=>$slot['cents'],'stripe_mode'=>$mode,'checkout_url'=>'','expires'=>time()+31*60,'first_name'=>$data['first_name'],'last_name'=>$data['last_name'],'email'=>$data['email'],'phone'=>$data['phone'],'questionnaire'=>wp_json_encode($data),'meeting_url'=>$slot['meeting_url'],'created'=>time());
  if($wpdb->insert($b,$row)===false)throw new RuntimeException('Réservation impossible.');$id=(int)$wpdb->insert_id;
  hh_ap_query($wpdb->prepare("UPDATE $s SET status=%s,booking_id=%d WHERE id=%s",$slot['cents']>0?'held':'booked',$id,$slot['id']));
  foreach($files as $file){$doc=wp_generate_uuid4();if($wpdb->insert(hh_ap_table('documents'),array('id'=>$doc,'booking_id'=>$id,'name'=>$file['name'],'mime'=>$file['mime'],'bytes'=>strlen($file['content'])))===false)throw new RuntimeException('Document non enregistré.');foreach(str_split($file['content'],512*1024) as $i=>$chunk)if($wpdb->insert(hh_ap_table('chunks'),array('document_id'=>$doc,'chunk_no'=>$i,'content'=>$chunk))===false)throw new RuntimeException('Document incomplet.');}
  hh_ap_query('COMMIT');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
 $booking=hh_ap_booking($token);
 if($booking['state']==='pending')hh_ap_checkout($booking);
 else hh_ap_email($booking);
 return hh_ap_booking($token);
}
function hh_ap_email($booking){
 global $wpdb;if($booking['state']!=='confirmed'||$booking['email_sent'])return;
 $b=hh_ap_table('bookings');$claimed=$wpdb->query($wpdb->prepare("UPDATE $b SET email_lock=%d WHERE id=%d AND email_sent IS NULL AND (email_lock IS NULL OR email_lock<%d)",time(),$booking['id'],time()-600));if(!$claimed)return;
 $slot=$wpdb->get_row($wpdb->prepare('SELECT s.*,v.name FROM '.hh_ap_table('slots').' s JOIN '.hh_ap_table('services').' v ON v.id=s.service_id WHERE s.id=%s',$booking['slot_id']),ARRAY_A);
 $text="Votre consultation est confirmée.\nRéférence : ".$booking['reference']."\n".$slot['name']."\n".wp_date('d/m/Y H:i',$slot['starts'],new DateTimeZone('Europe/Brussels'))." (heure de Bruxelles)\nMontant : ".number_format($booking['cents']/100,2,',',' ')." EUR\n";
 $text.="Votre réservation : ".hh_ap_link($booking['token'])."\n";
 // No questionnaire or document attachment is sent by e-mail.
 $progress_key = 'hh_ap_customer_mail_' . (int) $booking['id'];
 try {
     if (!get_option($progress_key)) {
         if (!wp_mail($booking['email'], 'Confirmation de consultation — Hormone & Harmonie', $text)) {
             // Still notify the practice if the customer address rejects the message.
             $customer_sent = false;
         } else {
             update_option($progress_key, true, false);
             $customer_sent = true;
         }
     } else {
         $customer_sent = true;
     }

     $office_key = 'hh_ap_practice_mail_' . (int) $booking['id'];
     $office_sent = (bool) get_option($office_key);
     if (!$office_sent && class_exists(\WPMailSMTP\Options::class)) {
         $recipient = \WPMailSMTP\Options::init()->get('mail', 'from_email');
         if (is_email($recipient)) {
             $message = sprintf(
                 "Une consultation a été confirmée.\nRéférence : %s\nCréneau : %s (heure de Bruxelles)\n",
                 $booking['reference'],
                 wp_date('d/m/Y à H:i', $slot['starts'], new DateTimeZone('Europe/Brussels'))
             );
             $office_sent = wp_mail($recipient, 'Nouvelle consultation confirmée — Hormone & Harmonie', $message);
             if ($office_sent) {
                 update_option($office_key, true, false);
             }
         }
     }
     if ($customer_sent && $office_sent && $wpdb->update($b, array('email_sent'=>time()), array('id'=>$booking['id'])) === 1) {
         delete_option($progress_key);
         delete_option($office_key);
     }
 } finally {
     $wpdb->update($b, array('email_lock'=>null), array('id'=>$booking['id']));
 }
}
require_once __DIR__.'/appointments-payments.php';
require_once __DIR__.'/appointments-admin.php';
require_once __DIR__.'/appointments-public.php';
