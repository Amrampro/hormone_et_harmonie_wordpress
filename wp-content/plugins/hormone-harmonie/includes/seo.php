<?php
defined('ABSPATH') || exit;

// Use the brand logo as the tab icon until an icon is chosen in WordPress Settings.
add_filter('get_site_icon_url',function($url){
    return $url ?: get_theme_file_uri('/assets/img/logo-navbar.png');
});

function hh_seo_local() {
    $host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
    return in_array(wp_get_environment_type(),array('local','development','staging'),true)
        || in_array($host,array('localhost','127.0.0.1','::1'),true)
        || str_ends_with($host,'.local') || str_ends_with($host,'.test');
}
function hh_enable_public_indexing_on_launch() {
    $host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    if ($host !== 'hharmonie.com' || hh_seo_local() || get_option('hh_public_indexing_launched')) {
        return;
    }
    update_option('blog_public', '1');
    if ((string) get_option('blog_public') === '1') {
        update_option('hh_public_indexing_launched', '1');
    }
}
add_action('init', 'hh_enable_public_indexing_on_launch', 1);
function hh_seo_private_ids() {
    $ids=get_option('hh_page_ids',array());$private=array();
    foreach(array('cart','checkout','account') as $key)if(!empty($ids[$key]))$private[]=(int)$ids[$key];
    foreach(array('woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id') as $option)if(get_option($option))$private[]=(int)get_option($option);
    return array_unique($private);
}
add_filter('wp_robots',function($robots){
    if(hh_seo_local() || is_search() || is_404() || is_attachment() || (is_page() && in_array(get_queried_object_id(),hh_seo_private_ids(),true))){
        unset($robots['index']);$robots['noindex']=true;
    }
    return $robots;
});
add_filter('robots_txt',function($text){return hh_seo_local()?"User-agent: *\nDisallow: /\n":$text;},20);
add_filter('wp_sitemaps_add_provider',function($provider,$name){return $name==='users'?false:$provider;},10,2);
add_filter('wp_sitemaps_posts_query_args',function($args,$type){
    if($type==='page')$args['post__not_in']=array_unique(array_merge($args['post__not_in']??array(),hh_seo_private_ids()));
    return $args;
},10,2);
add_filter('document_title_parts',function($parts){
    if(is_front_page())unset($parts['tagline']);
    if(is_front_page())$parts['title']='Hormone & Harmonie — Naturopathie, fertilité et équilibre hormonal';
    return $parts;
});
function hh_seo_description() {
    if(is_front_page())return 'Hormone & Harmonie : accompagnement en naturopathie, fertilité et équilibre hormonal. Découvrez nos tisanes, compléments et consultations personnalisées.';
    $ids=get_option('hh_page_ids',array());
    $descriptions=array(
        'shop'=>'Découvrez les tisanes, compléments alimentaires et accessoires Hormone & Harmonie. Consultez les compositions, conseils d’utilisation et disponibilités.',
        'contact'=>'Contactez Hormone & Harmonie : formulaire, adresse e-mail, téléphone et coordonnées à Charleroi en Belgique.',
        'consultation'=>'Découvrez les consultations Hormone & Harmonie et réservez un créneau pour un accompagnement personnalisé en naturopathie.',
        'collaborators'=>'Découvrez les partenaires de Hormone & Harmonie et leurs coordonnées.',
        'faqs'=>'Retrouvez les réponses aux questions fréquentes sur Hormone & Harmonie, les produits, les commandes et les consultations.'
    );
    foreach($descriptions as $key=>$description)if(!empty($ids[$key]) && get_queried_object_id()===(int)$ids[$key])return $description;
    if(is_singular()){$post=get_queried_object();$text=$post->post_excerpt ?: $post->post_content;}
    elseif(is_tax() || is_category() || is_tag())$text=term_description();
    else return '';
    $text=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes($text))));
    if($text==='')return '';
    return mb_strlen($text)>160?mb_substr($text,0,157).'…':$text;
}
add_action('wp_head',function(){
    // Avoid duplicate descriptions if an SEO plugin is installed later.
    if(defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION'))return;
    if(is_search() || is_404() || is_attachment() || (is_page() && in_array(get_queried_object_id(),hh_seo_private_ids(),true)))return;
    $description=hh_seo_description();
    if($description!=='')echo '<meta name="description" content="'.esc_attr($description).'">'."\n";
},5);
