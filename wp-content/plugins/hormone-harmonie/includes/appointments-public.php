<?php
defined('ABSPATH')||exit;
function hh_ap_field_labels(){return array('first_name'=>'Prénom','last_name'=>'Nom','email'=>'E-mail','phone'=>'Téléphone','gender'=>'Vous êtes','age'=>'Âge','baby_project'=>'Projet bébé','main_concern'=>'Préoccupation principale','consulted_professional'=>'Professionnel de santé déjà consulté','exams_description'=>'Examens réalisés','has_diagnosis'=>'Diagnostic reçu','diagnosis_details'=>'Précisions sur le diagnostic','consultation_reasons'=>'Motifs','consultation_reason_other'=>'Autre motif','platform_preference'=>'Plateforme souhaitée');}
add_action('template_redirect',function(){
 $id=(int)(get_option('hh_page_ids',array())['consultation']??0);if($id&&is_page($id)){nocache_headers();header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');}
});
add_action('admin_init',function(){if(($_GET['page']??'')==='hh-appointments'){nocache_headers();header('Referrer-Policy: no-referrer');}});
add_action('wp_enqueue_scripts',function(){if(is_page((int)(get_option('hh_page_ids',array())['consultation']??0)))wp_enqueue_style('hh-appointments',plugins_url('../assets/appointments.css',__FILE__),array(),'0.7.0');});
function hh_ap_public_confirmation($token){
 $b=hh_ap_booking($token);if(!$b)return '<p role="alert">Réservation introuvable.</p>';
 $warning='';if($b['state']==='pending')try{$b=hh_ap_reconcile($b);}catch(Throwable $e){$warning=$e->getMessage();}
 global $wpdb;$slot=$wpdb->get_row($wpdb->prepare('SELECT s.*,v.name,v.duration,v.meeting_type FROM '.hh_ap_table('slots').' s JOIN '.hh_ap_table('services').' v ON v.id=s.service_id WHERE s.id=%s',$b['slot_id']),ARRAY_A);
 ob_start();echo '<section class="hh-ap-confirm"><h2>'.($b['state']==='confirmed'?'Votre consultation est confirmée':($b['state']==='pending'?'Votre réservation est en attente de paiement':'Réservation clôturée')).'</h2>';
 if($warning)echo '<p role="alert">'.esc_html($warning).'</p>';
 echo '<p>Référence : '.esc_html($b['reference']).'</p><p>'.esc_html($slot['name']).'</p><p>'.esc_html(wp_date('d/m/Y H:i',$slot['starts'],new DateTimeZone('Europe/Brussels'))).' — heure de Bruxelles</p><p>Montant : '.esc_html(number_format($b['cents']/100,2,',',' ')).' €</p>';
 if($b['state']==='confirmed'){
  $data=json_decode($b['questionnaire'],true);echo '<p>Plateforme souhaitée : '.esc_html(hh_ap_platforms()[$data['platform_preference']]??'').'</p>';
  if($b['meeting_url'])echo '<p><a class="button" rel="noreferrer noopener" target="_blank" href="'.esc_url($b['meeting_url'],array('https')).'">Accéder à la réunion</a></p>';else echo '<p>Les modalités de connexion vous seront communiquées par H&H.</p>';
  echo '<p>Votre préférence de plateforme a été transmise à l’équipe. Le lien prévu reste valable tant qu’un nouveau lien ne vous a pas été communiqué.</p>';
 }elseif($b['state']==='pending'){
  echo '<p>Le rendez-vous sera confirmé après vérification du paiement. Un paiement interrompu ne libère le créneau qu’après confirmation de son expiration par Stripe.</p>';
  if($b['checkout_url'])echo '<p><a class="button" rel="noreferrer" href="'.esc_url($b['checkout_url'],array('https')).'">Payer et confirmer le rendez-vous</a></p>';
  echo '<p><a href="'.esc_url(hh_ap_link($token)).'">Actualiser le statut</a></p>';
 }
 echo '</section>';return ob_get_clean();
}
add_shortcode('hh_consultations',function(){
 if(!get_option('hh_ap_ready'))return '<p>Les consultations seront bientôt disponibles.</p>';
 if(isset($_GET['hh_booking']))return hh_ap_public_confirmation(sanitize_text_field(wp_unslash($_GET['hh_booking'])));
 global $wpdb;$services=$wpdb->get_results('SELECT * FROM '.hh_ap_table('services').' WHERE active=1 ORDER BY sort_order,name',ARRAY_A);if(!$services)return '<p>Aucun accompagnement disponible actuellement.</p>';
 $chosen=sanitize_text_field(wp_unslash($_GET['service']??$services[0]['id']));$service=null;foreach($services as $s)if($s['id']===$chosen)$service=$s;if(!$service)$service=$services[0];
 // Only public availability fields: never meeting links or client data.
 $slots=$wpdb->get_results($wpdb->prepare('SELECT id,starts,ends,cents FROM '.hh_ap_table('slots')." WHERE service_id=%s AND status='available' AND starts>%d ORDER BY starts",$service['id'],time()),ARRAY_A);
 $page=get_permalink();ob_start();echo '<div class="hh-ap-intro"><h2>Réserver une consultation</h2><p>Choisissez votre accompagnement et un créneau, puis complétez le questionnaire pour préparer votre consultation.</p></div><div class="hh-ap-layout"><aside aria-label="Accompagnements">';
 foreach($services as $s)echo '<a class="hh-ap-service '.($s['id']===$service['id']?'is-active':'').'" href="'.esc_url(add_query_arg('service',$s['id'],$page)).'"><strong>'.esc_html($s['name']).'</strong><span>'.(int)$s['duration'].' min · Prix selon le créneau</span></a>';echo '</aside><section><h2>'.esc_html($service['name']).'</h2><div class="hh-ap-description">'.wpautop(esc_html($service['description']?:$service['short_description'])).'</div>';
 if(!$slots){echo '<p class="hh-note">Aucun créneau disponible pour cet accompagnement pour le moment.</p></section></div>';return ob_get_clean();}
 echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'" class="hh-ap-form"><input type="hidden" name="action" value="hh_ap_book"><input type="hidden" name="service_id" value="'.esc_attr($service['id']).'"><input type="hidden" name="request_token" value="'.esc_attr(bin2hex(random_bytes(32))).'">';wp_nonce_field('hh_ap_book');
 echo '<fieldset><legend>Votre créneau — heure de Bruxelles *</legend><div class="hh-ap-slots">';foreach($slots as $s)echo '<label><input type="radio" name="slot_id" required value="'.esc_attr($s['id']).'"><span>'.esc_html(wp_date('d/m/Y H:i',$s['starts'],new DateTimeZone('Europe/Brussels'))).' – '.esc_html(wp_date('H:i',$s['ends'],new DateTimeZone('Europe/Brussels'))).'<strong>'.($s['cents']?esc_html(number_format($s['cents']/100,2,',',' ')).' €':'Gratuit').'</strong></span></label>';echo '</div></fieldset><div class="hh-ap-grid">';
 foreach(array('first_name'=>'Prénom','last_name'=>'Nom','email'=>'E-mail','phone'=>'Téléphone (facultatif)') as $key=>$label)echo '<label>'.esc_html($label).($key==='phone'?'':' *').'<input name="'.$key.'" type="'.($key==='email'?'email':($key==='phone'?'tel':'text')).'" maxlength="'.($key==='email'?190:($key==='phone'?30:100)).'" '.($key==='phone'?'':'required').'></label>';echo '</div>';
 echo '<fieldset><legend>Vous êtes *</legend><label><input type="radio" name="gender" value="female" required> Femme</label> <label><input type="radio" name="gender" value="male" required> Homme</label></fieldset><label>Âge *<input type="number" name="age" min="1" max="120" required></label>';
 foreach(array('baby_project'=>'Êtes-vous actuellement en projet bébé ?','consulted_professional'=>'Avez-vous déjà consulté un professionnel de santé ?','has_diagnosis'=>'Avez-vous reçu un diagnostic ?') as $key=>$label){echo '<fieldset><legend>'.esc_html($label).' *</legend><label><input type="radio" name="'.$key.'" value="1" required> Oui</label> <label><input type="radio" name="'.$key.'" value="0" required> Non</label></fieldset>';}
 foreach(array('main_concern'=>'Quelle est votre principale préoccupation ? *','exams_description'=>'Quels examens avez-vous déjà réalisés ?','diagnosis_details'=>'Précisez le diagnostic (obligatoire si vous avez répondu oui)') as $key=>$label)echo '<label>'.esc_html($label).'<textarea name="'.$key.'" maxlength="10000" rows="4" '.($key==='main_concern'?'required':'').'></textarea></label>';
 echo '<fieldset><legend>Pourquoi souhaitez-vous une consultation ? *</legend>';foreach(hh_ap_reasons() as $key=>$label)echo '<label class="hh-ap-choice"><input type="checkbox" name="consultation_reasons[]" value="'.$key.'"> '.esc_html($label).'</label>';echo '</fieldset><label>Autre motif (obligatoire si « Autre » est sélectionné)<textarea name="consultation_reason_other" maxlength="2000" rows="3"></textarea></label>';
 echo '<label>Documents d’examens (facultatif)<input type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"></label><p class="hh-ap-help">3 documents maximum, 5 Mo chacun. PDF, JPG ou PNG. Accessibles uniquement aux administrateurs H&H.</p><label>Plateforme souhaitée<select name="platform_preference">';foreach(hh_ap_platforms() as $key=>$label)echo '<option value="'.$key.'">'.esc_html($label).'</option>';echo '</select></label><p>Le lien de réunion sera disponible après confirmation de la réservation.</p><button class="button" type="submit">Continuer la réservation</button></form></section></div>';return ob_get_clean();
});
add_action('admin_post_hh_ap_book','hh_ap_submit');add_action('admin_post_nopriv_hh_ap_book','hh_ap_submit');
function hh_ap_submit(){
 nocache_headers();header('Referrer-Policy: no-referrer');
 if(!get_option('hh_ap_ready'))wp_die('Consultations indisponibles.');check_admin_referer('hh_ap_book');
 $data=wp_unslash($_POST);$token=is_string($data['request_token']??null)?$data['request_token']:'';
 try{
  $valid=hh_ap_validate($data);$files=array();$upload=$_FILES['documents']??null;
  if($upload){if(!is_array($upload['error']??null)||count($upload['error'])>3)throw new InvalidArgumentException('Trois documents maximum.');foreach($upload['error'] as $i=>$error){if($error===UPLOAD_ERR_NO_FILE)continue;if($error!==UPLOAD_ERR_OK||!is_uploaded_file($upload['tmp_name'][$i]))throw new InvalidArgumentException('Téléversement incomplet ou trop volumineux.');if($upload['size'][$i]>5*1024*1024)throw new InvalidArgumentException('Chaque document doit faire au maximum 5 Mo.');$files[]=array('name'=>$upload['name'][$i],'content'=>file_get_contents($upload['tmp_name'][$i]));}}
  $existing=hh_ap_booking($token);
  if(!$existing){$rate='hh_ap_rate_'.hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'',wp_salt());$n=(int)get_transient($rate);if($n>=10)throw new RuntimeException('Trop de tentatives. Réessayez plus tard.');set_transient($rate,$n+1,HOUR_IN_SECONDS);}
  $booking=hh_ap_book($valid,$files,$token);wp_safe_redirect(hh_ap_link($booking['token']));exit;
 }catch(Throwable $e){
  if(hh_ap_booking($token)){wp_safe_redirect(hh_ap_link($token));exit;}
  wp_die(esc_html($e->getMessage()),'Réservation non enregistrée',array('response'=>400,'back_link'=>true));
 }
}
