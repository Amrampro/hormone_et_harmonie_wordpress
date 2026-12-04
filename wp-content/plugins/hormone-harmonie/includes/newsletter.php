<?php
defined('ABSPATH') || exit;

function hh_newsletter_install() {
    if(get_option('hh_newsletter_schema')==='1')return;
    global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php'; $charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$wpdb->prefix}hh_campaigns (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        subject varchar(190) NOT NULL,
        body longtext NOT NULL,
        state varchar(20) NOT NULL DEFAULT 'draft',
        created datetime NOT NULL,
        PRIMARY KEY  (id)
    ) $charset;");
    dbDelta("CREATE TABLE {$wpdb->prefix}hh_campaign_queue (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        campaign_id bigint unsigned NOT NULL,
        subscriber_id bigint unsigned NOT NULL,
        state varchar(20) NOT NULL DEFAULT 'pending',
        updated datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY recipient (campaign_id,subscriber_id),
        KEY processing (state,campaign_id)
    ) $charset;");
    if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->prefix.'hh_campaign_queue')))update_option('hh_newsletter_schema','1',false);
}
add_action('admin_init','hh_newsletter_install');

function hh_newsletter_token($id,$email) {return hash_hmac('sha256',$id.'|'.strtolower($email),wp_salt('auth'));}
function hh_newsletter_message($body,$subscriber=null) {
    $html='<div style="max-width:640px;margin:auto;font-family:Arial,sans-serif;line-height:1.6"><h2>Hormone &amp; Harmonie</h2>'.wpautop(wp_kses_post($body));
    if($subscriber){
        $url=add_query_arg(array('action'=>'hh_newsletter_unsubscribe','id'=>$subscriber->id,'token'=>hh_newsletter_token($subscriber->id,$subscriber->email)),admin_url('admin-post.php'));
        $html.='<hr><p>Vous recevez ce message suite à votre inscription à notre newsletter. <a href="'.esc_url($url).'">Me désinscrire</a></p>';
    }else $html.='<hr><p>Prévisualisation / test : le lien personnel de désinscription sera ajouté pour chaque abonné.</p>';
    return $html.'</div>';
}
function hh_newsletter_launch($id) {
    global $wpdb;
    // Atomic transition prevents double-clicks from queuing a second campaign.
    if(!$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}hh_campaigns SET state='preparing' WHERE id=%d AND state='draft'",$id)))throw new RuntimeException('Cette campagne a déjà été lancée ou est indisponible.');
    $insert=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->prefix}hh_campaign_queue (campaign_id,subscriber_id,state,updated) SELECT %d,id,'pending',%s FROM {$wpdb->prefix}hh_subscribers WHERE active=1",$id,current_time('mysql')));
    if($insert===false){$wpdb->update($wpdb->prefix.'hh_campaigns',array('state'=>'draft'),array('id'=>$id));throw new RuntimeException('Impossible de préparer les destinataires.');}
    $wpdb->update($wpdb->prefix.'hh_campaigns',array('state'=>'queued'),array('id'=>$id));
    if(!wp_next_scheduled('hh_newsletter_tick'))wp_schedule_single_event(time()+5,'hh_newsletter_tick');
}
function hh_newsletter_process() {
    global $wpdb;
    $rows=$wpdb->get_results("SELECT q.* FROM {$wpdb->prefix}hh_campaign_queue q INNER JOIN {$wpdb->prefix}hh_campaigns c ON c.id=q.campaign_id WHERE q.state='pending' AND c.state='queued' ORDER BY q.id LIMIT 10");
    foreach($rows as $row){
        // Claim once. A crashed/uncertain send is never automatically repeated.
        if(!$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}hh_campaign_queue SET state='sending',updated=%s WHERE id=%d AND state='pending'",current_time('mysql'),$row->id)))continue;
        $campaign=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_campaigns WHERE id=%d",$row->campaign_id));
        $subscriber=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_subscribers WHERE id=%d AND active=1",$row->subscriber_id));
        $state='skipped';
        if($campaign && $campaign->state==='queued' && $subscriber && is_email($subscriber->email)){
            try{$state=wp_mail($subscriber->email,$campaign->subject,hh_newsletter_message($campaign->body,$subscriber),array('Content-Type: text/html; charset=UTF-8'))?'sent':'failed';}
            catch(Throwable $e){$state='failed';}
        }
        $wpdb->update($wpdb->prefix.'hh_campaign_queue',array('state'=>$state,'updated'=>current_time('mysql')),array('id'=>$row->id));
    }
    $wpdb->query("UPDATE {$wpdb->prefix}hh_campaigns c SET state='finished' WHERE c.state='queued' AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}hh_campaign_queue q WHERE q.campaign_id=c.id AND q.state IN ('pending','sending'))");
    if($wpdb->get_var("SELECT q.id FROM {$wpdb->prefix}hh_campaign_queue q JOIN {$wpdb->prefix}hh_campaigns c ON c.id=q.campaign_id WHERE q.state='pending' AND c.state='queued' LIMIT 1") && !wp_next_scheduled('hh_newsletter_tick'))wp_schedule_single_event(time()+60,'hh_newsletter_tick');
}
add_action('hh_newsletter_tick','hh_newsletter_process');

function hh_newsletter_unsubscribe() {
    global $wpdb;$id=absint($_REQUEST['id']??0);$token=sanitize_text_field(wp_unslash($_REQUEST['token']??''));
    $s=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_subscribers WHERE id=%d",$id));
    if(!$s || !hash_equals(hh_newsletter_token($id,$s->email),$token))wp_die('Lien invalide.',403);
    if($_SERVER['REQUEST_METHOD']==='POST'){$wpdb->update($wpdb->prefix.'hh_subscribers',array('active'=>0),array('id'=>$id));wp_die('Votre désinscription est enregistrée. Vous ne recevrez plus nos newsletters.','Désinscription',array('response'=>200));}
    // GET is a confirmation page, so link scanners cannot unsubscribe customers.
    wp_die('<p>Confirmez votre désinscription de la newsletter Hormone &amp; Harmonie.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_newsletter_unsubscribe"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="token" value="'.esc_attr($token).'"><button type="submit">Me désinscrire</button></form>','Newsletter',array('response'=>200));
}
add_action('admin_post_hh_newsletter_unsubscribe','hh_newsletter_unsubscribe');
add_action('admin_post_nopriv_hh_newsletter_unsubscribe','hh_newsletter_unsubscribe');

add_action('admin_menu',function(){add_submenu_page('hh-foundations','Campagnes newsletter','Campagnes newsletter','manage_options','hh-newsletter','hh_newsletter_admin');});
function hh_newsletter_admin() {
    if(!current_user_can('manage_options'))return;global $wpdb;
    $id=absint($_GET['campaign']??0);$c=$id?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_campaigns WHERE id=%d",$id)):null;
    $active=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}hh_subscribers WHERE active=1");
    echo '<div class="wrap"><h1>Campagnes newsletter</h1><p><strong>'.$active.' abonnés actifs.</strong> Les personnes désinscrites sont exclues des envois. Chaque message comporte un lien de désinscription.</p><p><a href="'.esc_url(admin_url('admin.php?page=hh-messages')).'">Gérer les inscriptions</a> · <a href="'.esc_url(admin_url('admin.php?page=hh-newsletter')).'">Nouvelle campagne</a></p>';
    $messages=array('saved'=>'Brouillon enregistré. Vérifiez l’aperçu avant de lancer l’envoi.','test'=>'E-mail de test accepté par le serveur. Vérifiez sa réception.','queued'=>'Campagne lancée. Envoi par lots de 10 via WordPress Cron.','cancelled'=>'Les envois encore en attente sont annulés.');
    $notice=sanitize_key($_GET['notice']??'');if(isset($messages[$notice]))echo '<div class="notice notice-success"><p>'.esc_html($messages[$notice]).'</p></div>';
    if(!$c || $c->state==='draft'){
        echo '<h2>Rédiger une campagne</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_newsletter_manage"><input type="hidden" name="operation" value="save"><input type="hidden" name="campaign" value="'.($c?(int)$c->id:0).'">';wp_nonce_field('hh_newsletter_manage');
        echo '<p><label>Objet du mail<br><input class="large-text" name="subject" required maxlength="190" value="'.esc_attr($c->subject??'').'"></label></p>';
        wp_editor($c->body??'','hh_newsletter_body',array('textarea_name'=>'body','textarea_rows'=>12,'media_buttons'=>false));submit_button('Enregistrer le brouillon et voir l’aperçu');echo '</form>';
    }
    if($c){
        echo '<h2>Aperçu : '.esc_html($c->subject).'</h2><div style="background:white;padding:20px;border:1px solid #ccc">'.hh_newsletter_message($c->body).'</div>';
        if($c->state==='draft'){
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_newsletter_manage"><input type="hidden" name="operation" value="test"><input type="hidden" name="campaign" value="'.(int)$c->id.'">';wp_nonce_field('hh_newsletter_manage');echo '<p><label>Adresse du test <input type="email" required name="test_email" value="'.esc_attr(wp_get_current_user()->user_email).'"></label> ';submit_button('Envoyer un test','secondary','submit',false);echo '</p></form>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_newsletter_manage"><input type="hidden" name="operation" value="launch"><input type="hidden" name="campaign" value="'.(int)$c->id.'">';wp_nonce_field('hh_newsletter_manage');echo '<p><label><input type="checkbox" name="confirm" value="1" required> Je confirme l’envoi de ce contenu enregistré aux '.$active.' abonnés actifs.</label></p>';submit_button('Lancer l’envoi aux abonnés');echo '</form>';
        }
        if($c->state==='queued'){
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_newsletter_manage"><input type="hidden" name="operation" value="cancel"><input type="hidden" name="campaign" value="'.(int)$c->id.'">';wp_nonce_field('hh_newsletter_manage');submit_button('Annuler les envois en attente','secondary');echo '</form>';
        }
    }
    echo '<h2>Historique des campagnes</h2><p>« Acceptés » signifie acceptés par le serveur de messagerie, pas nécessairement reçus. Les échecs ne sont pas renvoyés automatiquement. Les envois interrompus restent à vérifier pour éviter les doublons. Les lots avancent lors des visites du site ; configurez une tâche Cron sur l’hébergement pour un traitement régulier.</p><table class="widefat striped"><thead><tr><th>Objet</th><th>État</th><th>Suivi</th></tr></thead><tbody>';
    $labels=array('draft'=>'Brouillon','preparing'=>'Préparation','queued'=>'En cours','finished'=>'Traitée','cancelled'=>'Annulée');
    $states=array('pending'=>'En attente','sending'=>'En cours / à vérifier','sent'=>'Acceptés','failed'=>'Échecs','skipped'=>'Exclus','cancelled'=>'Annulés');
    foreach($wpdb->get_results("SELECT * FROM {$wpdb->prefix}hh_campaigns ORDER BY id DESC LIMIT 50") as $row){
        $counts=$wpdb->get_results($wpdb->prepare("SELECT state,COUNT(*) n FROM {$wpdb->prefix}hh_campaign_queue WHERE campaign_id=%d GROUP BY state",$row->id));$parts=array();foreach($counts as $n)$parts[]=($states[$n->state]??$n->state).': '.$n->n;
        echo '<tr><td><a href="'.esc_url(admin_url('admin.php?page=hh-newsletter&campaign='.$row->id)).'">'.esc_html($row->subject).'</a></td><td>'.esc_html($labels[$row->state]??$row->state).'</td><td>'.esc_html(implode(' · ',$parts)).'</td></tr>';
    }echo '</tbody></table></div>';
}
add_action('admin_post_hh_newsletter_manage',function(){
    if(!current_user_can('manage_options'))wp_die('Accès refusé.',403);check_admin_referer('hh_newsletter_manage');global $wpdb;
    $id=absint($_POST['campaign']??0);$op=sanitize_key($_POST['operation']??'');$notice='';
    $c=$id?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}hh_campaigns WHERE id=%d",$id)):null;
    try{
        if($op==='save'){
            if($id && (!$c || $c->state!=='draft'))throw new RuntimeException('Seul un brouillon peut être modifié.');
            $subject=sanitize_text_field(wp_unslash($_POST['subject']??''));$body=wp_kses_post(wp_unslash($_POST['body']??''));
            if(!$subject || mb_strlen($subject)>190 || !trim(wp_strip_all_tags($body)))throw new RuntimeException('Objet et contenu requis (objet : 190 caractères maximum).');
            if($id)$ok=$wpdb->update($wpdb->prefix.'hh_campaigns',array('subject'=>$subject,'body'=>$body),array('id'=>$id,'state'=>'draft'));
            else{$ok=$wpdb->insert($wpdb->prefix.'hh_campaigns',array('subject'=>$subject,'body'=>$body,'state'=>'draft','created'=>current_time('mysql')));$id=$wpdb->insert_id;}
            if($ok===false)throw new RuntimeException('Enregistrement impossible.');$notice='saved';
        }elseif($op==='test'){
            $email=sanitize_email(wp_unslash($_POST['test_email']??''));if(!$c || $c->state!=='draft' || !is_email($email))throw new RuntimeException('Brouillon et adresse valides requis.');
            if(!wp_mail($email,'[TEST] '.$c->subject,hh_newsletter_message($c->body),array('Content-Type: text/html; charset=UTF-8')))throw new RuntimeException('Échec de l’envoi du test. Vérifiez WP Mail SMTP.');$notice='test';
        }elseif($op==='launch'){
            if(($_POST['confirm']??'')!=='1')throw new RuntimeException('Confirmez les destinataires.');hh_newsletter_launch($id);$notice='queued';
        }elseif($op==='cancel'){
            $wpdb->update($wpdb->prefix.'hh_campaigns',array('state'=>'cancelled'),array('id'=>$id,'state'=>'queued'));
            $wpdb->update($wpdb->prefix.'hh_campaign_queue',array('state'=>'cancelled'),array('campaign_id'=>$id,'state'=>'pending'));$notice='cancelled';
        }else throw new RuntimeException('Action inconnue.');
    }catch(Throwable $e){wp_die(esc_html($e->getMessage()),'Newsletter',array('back_link'=>true));}
    wp_safe_redirect(admin_url('admin.php?page=hh-newsletter&campaign='.$id.'&notice='.$notice));exit;
});
