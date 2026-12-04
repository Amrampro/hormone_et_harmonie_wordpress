<?php
defined('ABSPATH')||exit;
add_action('admin_menu',function(){add_submenu_page('hh-foundations','Consultations et rendez-vous','Consultations','manage_options','hh-appointments','hh_ap_admin');});
function hh_ap_admin_form($action){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr($action).'">';wp_nonce_field($action);}
function hh_ap_input($label,$name,$value='',$type='text',$required=true){echo '<p><label>'.esc_html($label).'<br><input style="width:min(100%,600px)" type="'.esc_attr($type).'" name="'.esc_attr($name).'" value="'.esc_attr($value).'" '.($required?'required':'').'></label></p>';}
function hh_ap_admin(){
 if(!current_user_can('manage_options'))return;global $wpdb;
 echo '<div class="wrap"><h1>Consultations et rendez-vous H&H</h1><p>Horaires : Europe/Brussels. Les questionnaires et documents ne sont accessibles qu’aux administrateurs.</p>';
 if(!get_option('hh_ap_ready')){hh_ap_admin_form('hh_ap_install');submit_button('Préparer les consultations et importer les créneaux');echo '</form></div>';return;}
 if(isset($_GET['notice']))echo '<div class="notice notice-info"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['notice']))).'</p></div>';
 $services=$wpdb->get_results('SELECT * FROM '.hh_ap_table('services').' ORDER BY sort_order,name',ARRAY_A);
 $editing=null;foreach($services as $v)if($v['id']===($_GET['service']??''))$editing=$v;
 echo '<h2>Accompagnements</h2><table class="widefat"><tr><th>Nom</th><th>Durée</th><th>État</th><th>Gestion</th></tr>';
 foreach($services as $v)echo '<tr><td>'.esc_html($v['name']).'</td><td>'.(int)$v['duration'].' min</td><td>'.($v['active']?'Actif':'Archivé').'</td><td><a href="'.esc_url(add_query_arg('service',$v['id'],admin_url('admin.php?page=hh-appointments'))).'">Modifier</a></td></tr>';echo '</table>';
 echo '<details '.($editing?'open':'').'><summary><h3>'.($editing?'Modifier l’accompagnement':'Ajouter un accompagnement').'</h3></summary>';hh_ap_admin_form('hh_ap_save_service');
 echo '<input type="hidden" name="id" value="'.esc_attr($editing['id']??'').'">';hh_ap_input('Nom','name',$editing['name']??'');hh_ap_input('Durée en minutes','duration',$editing['duration']??60,'number');
 foreach(array('short_description'=>'Présentation courte','description'=>'Description') as $key=>$label)echo '<p><label>'.esc_html($label).'<br><textarea style="width:min(100%,800px)" rows="5" name="'.$key.'">'.esc_textarea($editing[$key]??'').'</textarea></label></p>';
 echo '<p><label>Format <select name="meeting_type">';foreach(array('online'=>'En ligne','physical'=>'Présentiel','phone'=>'Téléphone','hybrid'=>'Hybride') as $key=>$label)echo '<option value="'.$key.'" '.selected($editing['meeting_type']??'online',$key,false).'>'.$label.'</option>';echo '</select></label></p>';
 hh_ap_input('Ordre d’affichage','sort_order',$editing['sort_order']??0,'number');echo '<p><label><input type="checkbox" name="active" value="1" '.checked($editing['active']??1,1,false).'> Actif (décocher pour archiver)</label></p>';submit_button('Enregistrer l’accompagnement');echo '</form></details>';
 $slots=$wpdb->get_results('SELECT s.*,v.name FROM '.hh_ap_table('slots').' s JOIN '.hh_ap_table('services').' v ON v.id=s.service_id ORDER BY starts DESC LIMIT 200',ARRAY_A);$slot=null;foreach($slots as $v)if($v['id']===($_GET['slot']??''))$slot=$v;
 echo '<h2>Créneaux</h2><table class="widefat striped"><tr><th>Date / heure Bruxelles</th><th>Accompagnement</th><th>Prix</th><th>État</th><th></th></tr>';
 foreach($slots as $v){echo '<tr><td>'.esc_html(wp_date('d/m/Y H:i',$v['starts'],new DateTimeZone('Europe/Brussels'))).'</td><td>'.esc_html($v['name']).'</td><td>'.esc_html(number_format($v['cents']/100,2,',',' ')).' €</td><td>'.esc_html($v['status']).'</td><td>';if(in_array($v['status'],array('available','blocked'),true))echo '<a href="'.esc_url(add_query_arg('slot',$v['id'],admin_url('admin.php?page=hh-appointments'))).'">Modifier / bloquer</a>';echo '</td></tr>';}echo '</table>';
 echo '<details '.($slot?'open':'').'><summary><h3>'.($slot?'Modifier le créneau':'Ajouter un créneau').'</h3></summary>';hh_ap_admin_form('hh_ap_save_slot');echo '<input type="hidden" name="id" value="'.esc_attr($slot['id']??'').'"><p><label>Accompagnement <select name="service_id" required>';foreach($services as $v)echo '<option value="'.esc_attr($v['id']).'" '.selected($slot['service_id']??'',$v['id'],false).'>'.esc_html($v['name']).'</option>';echo '</select></label></p>';
 $tz=new DateTimeZone('Europe/Brussels');hh_ap_input('Date','date',$slot?wp_date('Y-m-d',$slot['starts'],$tz):'','date');hh_ap_input('Début','start',$slot?wp_date('H:i',$slot['starts'],$tz):'','time');hh_ap_input('Fin','end',$slot?wp_date('H:i',$slot['ends'],$tz):'','time');hh_ap_input('Prix en euros (0 pour gratuit)','price',$slot?number_format($slot['cents']/100,2,'.',''):'0');hh_ap_input('Lien de réunion HTTPS (privé)','meeting_url',$slot['meeting_url']??'','url',false);
 echo '<p><label>État <select name="status"><option value="available" '.selected($slot['status']??'available','available',false).'>Disponible</option><option value="blocked" '.selected($slot['status']??'','blocked',false).'>Bloqué / archivé</option></select></label></p>';submit_button('Enregistrer le créneau');echo '</form></details>';
 $page=max(1,absint($_GET['p']??1));$rows=$wpdb->get_results($wpdb->prepare('SELECT b.*,s.starts,v.name FROM '.hh_ap_table('bookings').' b JOIN '.hh_ap_table('slots').' s ON s.id=b.slot_id JOIN '.hh_ap_table('services').' v ON v.id=s.service_id ORDER BY b.created DESC LIMIT 50 OFFSET %d',($page-1)*50),ARRAY_A);
 echo '<h2>Réservations</h2><table class="widefat"><tr><th>Référence</th><th>Client</th><th>Créneau</th><th>État</th><th></th></tr>';
 foreach($rows as $v)echo '<tr><td>'.esc_html($v['reference']).'</td><td>'.esc_html($v['first_name'].' '.$v['last_name']).'</td><td>'.esc_html(wp_date('d/m/Y H:i',$v['starts'],$tz)).'</td><td>'.esc_html($v['state']).'</td><td><a href="'.esc_url(add_query_arg('booking',$v['id'],admin_url('admin.php?page=hh-appointments'))).'">Dossier privé</a></td></tr>';echo '</table>';
 if($page>1)echo '<a href="'.esc_url(add_query_arg('p',$page-1)).'">Page précédente</a> ';if(count($rows)===50)echo '<a href="'.esc_url(add_query_arg('p',$page+1)).'">Page suivante</a>';
 if(!empty($_GET['booking'])){
  $v=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.hh_ap_table('bookings').' WHERE id=%d',absint($_GET['booking'])),ARRAY_A);
  if($v){echo '<h2>Dossier privé — '.esc_html($v['reference']).'</h2><p>'.esc_html($v['email'].' — '.$v['phone']).'</p><dl>';
   foreach(json_decode($v['questionnaire'],true)?:array() as $key=>$value){if(in_array($key,array('service_id','slot_id'),true))continue;echo '<dt><strong>'.esc_html(hh_ap_field_labels()[$key]??$key).'</strong></dt><dd style="white-space:pre-wrap">'.esc_html(is_array($value)?implode(', ',$value):(string)$value).'</dd>';}echo '</dl>';
   $docs=$wpdb->get_results($wpdb->prepare('SELECT id,name FROM '.hh_ap_table('documents').' WHERE booking_id=%d',$v['id']),ARRAY_A);foreach($docs as $doc)echo '<p><a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=hh_ap_document&id='.$doc['id']),'hh_ap_document_'.$doc['id'])).'">Télécharger '.esc_html($doc['name']).'</a></p>';
   hh_ap_admin_form('hh_ap_booking_action');echo '<input type="hidden" name="id" value="'.(int)$v['id'].'"><select name="operation"><option value="refresh">Vérifier le paiement</option><option value="resend">Renvoyer la confirmation</option><option value="cancel_free">Annuler un rendez-vous gratuit</option><option value="expire">Annuler un paiement en attente</option></select>';submit_button('Appliquer');echo '</form>';
  }
 }
 echo '<p>Les réservations payées ne sont jamais annulées ni remboursées automatiquement. La confirmation du paiement dépend de Stripe ; un créneau reste protégé tant que son état n’a pas été vérifié.</p>';
 $test=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/test-appointments-runtime.php';if(is_file($test)){hh_ap_admin_form('hh_ap_test');submit_button('Exécuter les tests locaux sans envoi','secondary');echo '</form>';}
 if(is_file(dirname($test).'/test-appointments-stripe.php')){hh_ap_admin_form('hh_ap_stripe_test');submit_button('Tester la création et l’expiration Stripe (sans débit)','secondary');echo '</form>';}
 echo '</div>';
}
function hh_ap_admin_guard($action){if(!current_user_can('manage_options'))wp_die('Accès refusé.','',array('response'=>403));check_admin_referer($action);}
function hh_ap_admin_done($message){wp_safe_redirect(add_query_arg('notice',$message,admin_url('admin.php?page=hh-appointments')));exit;}
add_action('admin_post_hh_ap_install',function(){hh_ap_admin_guard('hh_ap_install');try{hh_ap_install();hh_ap_admin_done('Consultations préparées : 2 accompagnements et 19 créneaux repris.');}catch(Throwable $e){wp_die(esc_html($e->getMessage()));}});
add_action('admin_post_hh_ap_save_service',function(){
 hh_ap_admin_guard('hh_ap_save_service');global $wpdb;$data=wp_unslash($_POST);$id=sanitize_text_field($data['id']??'')?:wp_generate_uuid4();
 try{
  $name=sanitize_text_field($data['name']??'');$duration=filter_var($data['duration']??'',FILTER_VALIDATE_INT);$type=$data['meeting_type']??'';
  if(!$name||mb_strlen($name)>190||$duration<1||$duration>1440||!in_array($type,array('online','physical','phone','hybrid'),true))throw new InvalidArgumentException('Nom, durée ou format invalide.');
  $row=array('name'=>$name,'short_description'=>sanitize_textarea_field($data['short_description']??''),'description'=>sanitize_textarea_field($data['description']??''),'duration'=>$duration,'meeting_type'=>$type,'active'=>isset($data['active'])?1:0,'sort_order'=>(int)($data['sort_order']??0));
  if(mb_strlen($row['description'])>10000||mb_strlen($row['short_description'])>2000)throw new InvalidArgumentException('Description trop longue.');
  $table=hh_ap_table('services');$result=$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id=%s",$id))?$wpdb->update($table,$row,array('id'=>$id)):$wpdb->insert($table,array_merge(array('id'=>$id),$row));if($result===false)throw new RuntimeException('Enregistrement impossible.');hh_ap_admin_done('Accompagnement enregistré.');
 }catch(Throwable $e){wp_die(esc_html($e->getMessage()));}
});
add_action('admin_post_hh_ap_save_slot',function(){
 hh_ap_admin_guard('hh_ap_save_slot');global $wpdb;$data=wp_unslash($_POST);$table=hh_ap_table('slots');
 try{
  $start=hh_ap_time($data['date']??'',$data['start']??'');$end=hh_ap_time($data['date']??'',$data['end']??'');if($start<=time()||$end<=$start)throw new InvalidArgumentException('Choisissez un créneau futur avec une fin après le début.');
  $service=sanitize_text_field($data['service_id']??'');if(!$wpdb->get_var($wpdb->prepare('SELECT id FROM '.hh_ap_table('services').' WHERE id=%s',$service)))throw new InvalidArgumentException('Accompagnement absent.');
  $status=$data['status']??'';if(!in_array($status,array('available','blocked'),true))throw new InvalidArgumentException('État invalide.');
  $row=array('service_id'=>$service,'starts'=>$start,'ends'=>$end,'cents'=>hh_ap_price($data['price']??''),'meeting_url'=>hh_ap_url($data['meeting_url']??''),'status'=>$status);$id=sanitize_text_field($data['id']??'');
  hh_ap_query('START TRANSACTION');
  if($id){$old=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%s FOR UPDATE",$id),ARRAY_A);if(!$old||!in_array($old['status'],array('available','blocked'),true)||$old['booking_id'])throw new InvalidArgumentException('Un créneau réservé ne peut pas être modifié.');$result=$wpdb->update($table,$row,array('id'=>$id));}
  else $result=$wpdb->insert($table,array_merge(array('id'=>wp_generate_uuid4()),$row));
  if($result===false)throw new RuntimeException('Enregistrement impossible.');hh_ap_query('COMMIT');hh_ap_admin_done('Créneau enregistré.');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_die(esc_html($e->getMessage()));}
});
add_action('admin_post_hh_ap_document',function(){
 if(!current_user_can('manage_options'))wp_die('Accès refusé.','',array('response'=>403));$id=sanitize_text_field(wp_unslash($_GET['id']??''));check_admin_referer('hh_ap_document_'.$id);global $wpdb;
 $doc=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.hh_ap_table('documents').' WHERE id=%s',$id),ARRAY_A);if(!$doc)wp_die('Document introuvable.','',array('response'=>404));
 $parts=$wpdb->get_col($wpdb->prepare('SELECT content FROM '.hh_ap_table('chunks').' WHERE document_id=%s ORDER BY chunk_no',$id));$bytes=implode('',$parts);if(strlen($bytes)!==(int)$doc['bytes'])wp_die('Document incomplet.');
 nocache_headers();header('X-Content-Type-Options: nosniff');header('Content-Type: '.$doc['mime']);header("Content-Disposition: attachment; filename=document; filename*=UTF-8''".rawurlencode($doc['name']));header('Content-Length: '.strlen($bytes));echo $bytes;exit;
});
add_action('admin_post_hh_ap_booking_action',function(){
 hh_ap_admin_guard('hh_ap_booking_action');global $wpdb;$table=hh_ap_table('bookings');$v=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",absint($_POST['id']??0)),ARRAY_A);if(!$v)wp_die('Réservation absente.');
 try{
  $op=sanitize_key($_POST['operation']??'');
  if($op==='refresh')hh_ap_reconcile($v);
  elseif($op==='resend'&&$v['state']==='confirmed'){$wpdb->update($table,array('email_sent'=>null),array('id'=>$v['id']));$v['email_sent']=null;hh_ap_email($v);}
  elseif($op==='expire'&&$v['state']==='pending'){
   $v=hh_ap_reconcile($v);if($v['state']==='pending'){hh_ap_stripe('checkout/sessions/'.rawurlencode($v['session_id']).'/expire',$v['stripe_mode'],array(),$v['reference'].'-expire');hh_ap_reconcile($v);}
  }elseif($op==='cancel_free'&&(int)$v['cents']===0){
   hh_ap_query('START TRANSACTION');$locked=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d FOR UPDATE",$v['id']),ARRAY_A);if($locked['state']!=='confirmed')throw new RuntimeException('Réservation non confirmée.');hh_ap_query($wpdb->prepare("UPDATE $table SET state='cancelled' WHERE id=%d",$v['id']));hh_ap_query($wpdb->prepare('UPDATE '.hh_ap_table('slots')." SET status='available',booking_id=NULL WHERE id=%s AND booking_id=%d",$v['slot_id'],$v['id']));hh_ap_query('COMMIT');
  }else throw new InvalidArgumentException('Action incompatible avec cette réservation.');
  hh_ap_admin_done('Action effectuée.');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_die(esc_html($e->getMessage()));}
});
add_action('admin_post_hh_ap_test',function(){hh_ap_admin_guard('hh_ap_test');$path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/test-appointments-runtime.php';if(!is_file($path))wp_die('Test local absent.');require $path;exit;});
add_action('admin_post_hh_ap_stripe_test',function(){hh_ap_admin_guard('hh_ap_stripe_test');$path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/test-appointments-stripe.php';if(!is_file($path))wp_die('Test local absent.');require $path;exit;});
