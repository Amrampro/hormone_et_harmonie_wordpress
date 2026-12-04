<?php
defined('ABSPATH') || exit;
function hh_content_install() {
    global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$collate=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$wpdb->prefix}hh_contacts (
id bigint unsigned NOT NULL AUTO_INCREMENT,
source_id varchar(36) NULL,
name varchar(190) NOT NULL,
email varchar(254) NOT NULL,
subject varchar(255) NOT NULL,
message text NOT NULL,
is_read tinyint NOT NULL DEFAULT 0,
created datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY source_id (source_id)
) $collate;");
    dbDelta("CREATE TABLE {$wpdb->prefix}hh_subscribers (
id bigint unsigned NOT NULL AUTO_INCREMENT,
email varchar(190) NOT NULL,
active tinyint NOT NULL DEFAULT 1,
origin varchar(30) NOT NULL DEFAULT 'website',
created datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY email (email)
) $collate;");
    update_option('hh_content_ready',1,false);
}
function hh_content_validate_form($kind,$input) {
    if(!empty($input['website']))throw new InvalidArgumentException('Demande non acceptée.');
    $email=trim((string)($input['email']??''));if(strlen($email)>190||!is_email($email))throw new InvalidArgumentException('Adresse e-mail invalide.');
    if(empty($input['consent']))throw new InvalidArgumentException('Veuillez confirmer votre accord.');
    $data=array('email'=>strtolower($email));
    if($kind==='contact')foreach(array('name'=>190,'subject'=>255,'message'=>10000) as $key=>$max){$value=trim((string)($input[$key]??''));if(!$value||mb_strlen($value)>$max)throw new InvalidArgumentException('Veuillez compléter les champs et respecter leur longueur maximale.');$data[$key]=$key==='message'?sanitize_textarea_field($value):sanitize_text_field($value);}
    elseif($kind!=='newsletter')throw new InvalidArgumentException('Formulaire inconnu.');
    return $data;
}
function hh_content_store_form($kind,$data) {
    global $wpdb;
    if($kind==='contact')$ok=$wpdb->insert($wpdb->prefix.'hh_contacts',array_merge($data,array('created'=>current_time('mysql'))));
    else $ok=$wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->prefix}hh_subscribers (email,created,origin,active) VALUES (%s,%s,'website',1) ON DUPLICATE KEY UPDATE active=1",$data['email'],current_time('mysql')));
    if($ok===false)throw new RuntimeException('Enregistrement indisponible. Veuillez réessayer.');
}
function hh_content_form($kind) {
    if(!get_option('hh_content_ready'))return '';
    $html='';if(($_GET['hh_form']??'')===$kind){$status=sanitize_key($_GET['hh_result']??'');$messages=array('success'=>$kind==='contact'?'Votre message a été transmis à notre équipe.':'Votre inscription est enregistrée.','invalid'=>'Veuillez vérifier les champs et votre accord.','limited'=>'Trop de demandes. Merci de réessayer plus tard.','error'=>'Le service est indisponible. Réessayez plus tard.');if(isset($messages[$status]))$html='<p class="hh-form-message" role="status">'.esc_html($messages[$status]).'</p>';}
    $html.='<form class="hh-public-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_public_content"><input type="hidden" name="kind" value="'.esc_attr($kind).'">'.wp_nonce_field('hh_public_'.$kind,'_wpnonce',true,false);
    $html.='<label class="hh-trap" aria-hidden="true">Site web<input name="website" tabindex="-1" autocomplete="off"></label>';
    if($kind==='contact')$html.='<label>Nom<input name="name" required maxlength="190" autocomplete="name"></label>';
    $html.='<label>Adresse e-mail<input type="email" name="email" maxlength="190" autocomplete="email" required></label>';
    if($kind==='contact')$html.='<label>Objet<input name="subject" required maxlength="255"></label><label>Message<textarea name="message" required maxlength="10000" rows="6"></textarea></label>';
    $html.='<label class="hh-consent"><input type="checkbox" name="consent" value="1" required> '.($kind==='contact'?'J’accepte que mes coordonnées soient utilisées pour répondre à ma demande.':'Je souhaite recevoir les actualités et offres de Hormone & Harmonie. Je peux me désinscrire grâce au lien présent dans chaque newsletter.').'</label><button class="hh-button" type="submit">'.($kind==='contact'?'Envoyer mon message':'M’inscrire').'</button></form>';
    return $html;
}
function hh_contact_page() {
    $html='<div class="hh-contact-layout"><section class="hh-contact-form" aria-labelledby="hh-contact-form-title"><h2 id="hh-contact-form-title">Envoyez-nous un message</h2>'.hh_content_form('contact').'</section>';
    if(function_exists('hh_design')) {
        $html.='<section class="hh-contact-coordinates" aria-labelledby="hh-contact-coordinates-title"><h2 id="hh-contact-coordinates-title">Nos coordonnées</h2><address>';
        $icons=array('email'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>','phone'=>'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/>','address'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>');
        foreach(array('email'=>'Email','phone'=>'Téléphone','address'=>'Adresse') as $key=>$label) {
            $value=trim((string)hh_design($key));if($value==='')continue;
            $content=esc_html($value);
            if($key==='email')$content='<a href="'.esc_url('mailto:'.$value).'">'.$content.'</a>';
            elseif($key==='phone')$content='<a href="'.esc_url('tel:'.preg_replace('/[^+0-9]/','',$value)).'">'.$content.'</a>';
            $html.='<div class="hh-contact-coordinate"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">'.$icons[$key].'</svg><div><h3>'.esc_html($label).'</h3><p>'.$content.'</p></div></div>';
        }
        $html.='</address><div class="hh-contact-hours"><h3>Heures d’ouverture</h3><p>Lundi - Vendredi : 9h00 - 18h00<br>Samedi : 10h00 - 16h00<br>Dimanche : Fermé</p></div></section>';
    }
    return $html.'</div>';
}
add_shortcode('hh_contact','hh_contact_page');
add_action('hh_newsletter_form',function(){echo hh_content_form('newsletter');});
function hh_public_content_submit() {
    $kind=sanitize_key($_POST['kind']??'');if(!in_array($kind,array('contact','newsletter'),true))wp_die('Formulaire inconnu.',400);
    check_admin_referer('hh_public_'.$kind);
    $result='success';
    try{
        $data=hh_content_validate_form($kind,wp_unslash($_POST));
        $key='hh_form_'.hash_hmac('sha256',($_SERVER['REMOTE_ADDR']??'local').'|'.$kind,wp_salt());$count=(int)get_transient($key);
        if($count>=8)$result='limited';else{set_transient($key,$count+1,HOUR_IN_SECONDS);hh_content_store_form($kind,$data);}
    }catch(InvalidArgumentException $e){$result='invalid';}catch(Throwable $e){$result='error';}
    $pages=get_option('hh_page_ids',array());$url=$kind==='contact'&&isset($pages['contact'])?get_permalink($pages['contact']):home_url('/');
    wp_safe_redirect(add_query_arg(array('hh_form'=>$kind,'hh_result'=>$result),$url));exit;
}
add_action('admin_post_hh_public_content','hh_public_content_submit');
add_action('admin_post_nopriv_hh_public_content','hh_public_content_submit');
add_action('admin_menu',function(){add_submenu_page('hh-foundations','Messages et newsletter','Messages et newsletter','manage_options','hh-messages','hh_content_messages');add_submenu_page('hh-foundations','Indicateurs','Indicateurs','manage_options','hh-indicators','hh_content_indicators');});
function hh_content_messages() {
    if(!current_user_can('manage_options'))return;global $wpdb;
    echo '<div class="wrap"><h1>Messages et newsletter</h1><p>Les messages restent privés dans cette administration. Aucune campagne automatique n’est envoyée.</p>';
    $page=max(1,absint($_GET['paged']??1));$offset=($page-1)*30;
    foreach(array('contacts'=>'Messages','subscribers'=>'Inscriptions newsletter') as $table=>$title){$count=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}hh_$table");$rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_$table ORDER BY id DESC LIMIT 30 OFFSET %d",$offset),ARRAY_A);echo '<h2>'.esc_html($title).' ('.$count.')</h2><table class="widefat striped"><tbody>';
        foreach($rows as $row){echo '<tr><td>'.esc_html($row['created']).'</td><td>'.esc_html($row['email']).'</td><td>';if($table==='contacts')echo '<strong>'.esc_html($row['name'].' — '.$row['subject']).'</strong><p>'.nl2br(esc_html($row['message'])).'</p>'.($row['is_read']?'Lu':'Non lu');else echo $row['active']?'Inscription active':'Désinscrit';echo '</td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_content_manage"><input type="hidden" name="table" value="'.esc_attr($table).'"><input type="hidden" name="id" value="'.(int)$row['id'].'">';wp_nonce_field('hh_content_manage');submit_button($table==='contacts'?'Marquer comme lu':($row['active']?'Désinscrire':'Réactiver'),'secondary','submit',false);echo '</form></td></tr>';}
        echo '</tbody></table>';if($count>$page*30)echo '<p><a href="'.esc_url(add_query_arg('paged',$page+1)).'">Page suivante</a></p>';
    }
    if($page>1)echo '<p><a href="'.esc_url(add_query_arg('paged',$page-1)).'">Page précédente</a></p>';echo '</div>';
}
add_action('admin_post_hh_content_manage',function(){
    if(!current_user_can('manage_options'))wp_die('Accès refusé',403);check_admin_referer('hh_content_manage');global $wpdb;$id=absint($_POST['id']??0);$table=sanitize_key($_POST['table']??'');
    if($table==='contacts')$wpdb->update($wpdb->prefix.'hh_contacts',array('is_read'=>1),array('id'=>$id));
    elseif($table==='subscribers')$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}hh_subscribers SET active=1-active WHERE id=%d",$id));
    wp_safe_redirect(admin_url('admin.php?page=hh-messages'));exit;
});
function hh_content_indicators() {
    if(!current_user_can('manage_options'))return;global $wpdb;
    echo '<div class="wrap"><h1>Indicateurs H&H</h1><p>Les chiffres ci-dessous concernent les consultations WordPress en production. Les tests Stripe sont exclus ; ils ne représentent pas un chiffre d’affaires réel.</p>';
    $stats=$wpdb->get_row("SELECT COUNT(*) AS count,COALESCE(SUM(cents),0) AS cents FROM {$wpdb->prefix}hh_ap_bookings WHERE state='confirmed' AND stripe_mode='live'",ARRAY_A);
    echo '<p>Consultations confirmées : '.(int)$stats['count'].' — '.esc_html(number_format($stats['cents']/100,2,',',' ')).' EUR.</p>';
    echo '<p>Messages non lus : '.(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}hh_contacts WHERE is_read=0").'</p><p>Inscriptions actives : '.(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}hh_subscribers WHERE active=1").'</p>';
    echo '<p><a class="button" href="'.esc_url(admin_url('admin.php?page=wc-admin&path=/analytics/overview')).'">Ventes, remboursements et statistiques WooCommerce</a></p><p>Les rapports WooCommerce peuvent contenir les commandes de test locales. Les commandes historiques React sont désormais importées dans WooCommerce.</p></div>';
}
