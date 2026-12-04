<?php
defined('ABSPATH') || exit;

function hh_content_types() {
    return array('hh_event'=>'Événements','hh_faq'=>'FAQ','hh_partner'=>'Partenaires','hh_testimonial'=>'Témoignages','hh_banner'=>'Bannières','hh_legal'=>'Liens légaux');
}
function hh_content_fields() {
    return array('hh_event'=>array('starts_at'=>'Début (heure de Bruxelles)','ends_at'=>'Fin (heure de Bruxelles)','event_type'=>'Type : online, onsite ou hybrid','location_name'=>'Lieu','city'=>'Ville','online_url'=>'Lien de participation','capacity'=>'Capacité','price'=>'Prix EUR'), 'hh_partner'=>array('person_name'=>'Personne de contact','address'=>'Adresse','phone'=>'Téléphone','country'=>'Pays'), 'hh_testimonial'=>array('product_id'=>'Identifiant WordPress du produit'), 'hh_banner'=>array('page_name'=>'Page (home pour accueil)','button'=>'Texte du bouton','link'=>'Lien du bouton'), 'hh_legal'=>array('link'=>'Adresse du document'));
}
function hh_content_register() {
    foreach(hh_content_types() as $type=>$label) register_post_type($type,array('labels'=>array('name'=>$label,'singular_name'=>$label,'add_new_item'=>'Ajouter : '.$label,'edit_item'=>'Modifier : '.$label),'public'=>$type==='hh_event','show_ui'=>true,'show_in_menu'=>'hh-foundations','show_in_rest'=>true,'supports'=>array('title','editor','excerpt','thumbnail','page-attributes'),'rewrite'=>$type==='hh_event'?array('slug'=>'evenement'):false,'capability_type'=>'post','map_meta_cap'=>true));
    register_taxonomy('hh_faq_category','hh_faq',array('label'=>'Catégories FAQ','public'=>false,'show_ui'=>true,'show_in_rest'=>true,'hierarchical'=>true));
}
add_action('init','hh_content_register');
add_action('add_meta_boxes',function(){foreach(hh_content_fields() as $type=>$fields)add_meta_box('hh-content-fields','Informations complémentaires','hh_content_box',$type);});
function hh_content_box($post) {
    wp_nonce_field('hh_content_fields','hh_content_nonce');
    foreach(hh_content_fields()[$post->post_type]??array() as $key=>$label) echo '<p><label>'.esc_html($label).'<br><input class="widefat" name="hh_content['.esc_attr($key).']" value="'.esc_attr(get_post_meta($post->ID,'_hh_'.$key,true)).'"></label></p>';
    echo '<p>Publier pour afficher ; passer en brouillon pour masquer. L’ordre se règle dans les attributs.</p>';
}
add_action('save_post',function($id,$post){
    if(wp_is_post_revision($id)||!isset($_POST['hh_content_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hh_content_nonce'])),'hh_content_fields')||!current_user_can('edit_post',$id))return;
    $input=wp_unslash($_POST['hh_content']??array());
    foreach(hh_content_fields()[$post->post_type]??array() as $key=>$label){$value=is_scalar($input[$key]??null)?(string)$input[$key]:'';if(in_array($key,array('link','online_url'),true))$value=esc_url_raw($value,array('http','https'));else $value=sanitize_text_field($value);update_post_meta($id,'_hh_'.$key,$value);}
},10,2);
function hh_content_list($type,$limit=100) { return get_posts(array('post_type'=>$type,'post_status'=>'publish','numberposts'=>$limit,'orderby'=>array('menu_order'=>'ASC','date'=>'DESC'))); }
function hh_content_cards($type,$limit=100) {
    $html='<div class="hh-content-grid">';
    foreach(hh_content_list($type,$limit) as $p){$html.='<article class="hh-card hh-content-card">'.get_the_post_thumbnail($p,'medium_large',array('loading'=>'lazy')).'<h3>'.esc_html($p->post_title).'</h3>';
        if($type==='hh_event')$html.='<p>'.esc_html(get_post_meta($p->ID,'_hh_starts_at',true)).' — heure de Bruxelles</p><p>'.esc_html(get_post_meta($p->ID,'_hh_city',true)).'</p>'.wpautop(wp_kses_post($p->post_excerpt)).'<a href="'.esc_url(get_permalink($p)).'">Voir l’événement</a>';
        else {$html.=wpautop(wp_kses_post($p->post_content));if($type==='hh_partner')$html.=hh_partner_coordinates($p->ID);}
        $html.='</article>';
    }
    return $html.'</div>';
}
function hh_partner_coordinates($id) {
    $icons=array('address'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>','country'=>'<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>','phone'=>'<path d="M5 3h4l2 5-3 2a16 16 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2C10 21 3 14 3 5a2 2 0 0 1 2-2Z"/>');
    $html='<div class="hh-partner-coordinates">';
    foreach(array('address'=>'Adresse','country'=>'Pays','phone'=>'Téléphone') as $key=>$label) {
        $value=trim((string)get_post_meta($id,'_hh_'.$key,true));if($value==='')continue;
        $text=esc_html($value);if($key==='phone')$text='<a href="'.esc_url('tel:'.preg_replace('/[^+0-9]/','',$value)).'">'.$text.'</a>';
        $html.='<p class="hh-partner-coordinate"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">'.$icons[$key].'</svg><span><strong>'.esc_html($label).' :</strong> '.$text.'</span></p>';
    }
    return $html.'</div>';
}
add_shortcode('hh_events',fn()=>hh_content_cards('hh_event'));
add_shortcode('hh_partners',fn()=>hh_content_cards('hh_partner'));
add_shortcode('hh_testimonials',fn()=>hh_content_cards('hh_testimonial'));
add_shortcode('hh_faqs',function(){
    $html='';$groups=array();foreach(hh_content_list('hh_faq',200) as $p){$terms=wp_get_post_terms($p->ID,'hh_faq_category',array('fields'=>'names'));$groups[!is_wp_error($terms)&&$terms?$terms[0]:'Général'][]=$p;}
    foreach($groups as $category=>$items){$html.='<section class="hh-faq-group"><h2>'.esc_html($category).'</h2>';foreach($items as $p)$html.='<details><summary>'.esc_html($p->post_title).'</summary><div>'.wpautop(wp_kses_post($p->post_content)).'</div></details>';$html.='</section>';}
    return $html;
});
add_filter('the_content',function($content){
    if(!is_singular('hh_event')||!in_the_loop()||!is_main_query())return $content;
    $id=get_the_ID();$details='<div class="hh-event-details">';foreach(array('starts_at'=>'Début (Bruxelles)','ends_at'=>'Fin','location_name'=>'Lieu','city'=>'Ville','capacity'=>'Capacité','price'=>'Prix EUR') as $key=>$label){$value=get_post_meta($id,'_hh_'.$key,true);if($value!=='')$details.='<p><strong>'.esc_html($label).' :</strong> '.esc_html($value).'</p>';}
    $url=get_post_meta($id,'_hh_online_url',true);if($url)$details.='<a class="hh-button" href="'.esc_url($url).'" rel="noopener noreferrer" target="_blank">Lien de participation</a>';
    return $details.'</div>'.$content;
});
function hh_content_banner() {
    foreach(hh_content_list('hh_banner') as $p){if(get_post_meta($p->ID,'_hh_page_name',true)!=='home')continue;echo '<section class="hh-hero">'.get_the_post_thumbnail($p,'full',array('fetchpriority'=>'high'));if($p->post_title && $p->post_title!=='Bannière accueil')echo '<h2>'.esc_html($p->post_title).'</h2>';echo wpautop(wp_kses_post($p->post_content));$url=get_post_meta($p->ID,'_hh_link',true);if($url)echo '<a class="hh-button" href="'.esc_url($url).'">'.esc_html(get_post_meta($p->ID,'_hh_button',true)?:'Découvrir').'</a>';echo '</section>';}
}
add_action('hh_legal_links',function(){foreach(hh_content_list('hh_legal') as $p)echo '<a href="'.esc_url(get_post_meta($p->ID,'_hh_link',true)).'" target="_blank" rel="noopener noreferrer">'.esc_html($p->post_title).'</a>';});
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('hh-content',plugins_url('../assets/content.css',__FILE__),array(),filemtime(__DIR__.'/../assets/content.css'));});
require_once __DIR__.'/content-forms.php';
