<?php
defined('ABSPATH') || exit;
function hh_design($key) {
    static $data;
    if(null === $data) { $data=json_decode(file_get_contents(get_template_directory().'/assets/data/design.json'),true) ?: array(); }
    return get_theme_mod('hh_'.$key,$data[$key] ?? '');
}
function hh_asset($name) { return get_template_directory_uri().'/assets/img/'.$name; }
function hh_page_url($key) {
    $ids=get_option('hh_page_ids',array()); $id=(int)($ids[$key] ?? 0);
    if(!$id) return '';
    if('publish' === get_post_status($id)) return get_permalink($id);
    return current_user_can('edit_post',$id) ? get_preview_post_link($id) : '';
}
function hh_page_active($key) {
    if($key==='home') return is_front_page();
    if($key==='shop' && function_exists('is_shop')) return is_shop() || is_product_taxonomy() || is_product();
    if($key==='events' && is_singular('hh_event')) return true;
    $ids=get_option('hh_page_ids',array());
    return !empty($ids[$key]) && is_page((int)$ids[$key]);
}
function hh_link($key,$label,$class='') {
    $url=hh_page_url($key);
    if($url) echo '<a class="'.esc_attr($class).'" '.(hh_page_active($key)?'aria-current="page" ':'').'href="'.esc_url($url).'">'.esc_html($label).'</a>';
}
function hh_icon($name) {
    $paths=array(
        'leaf'=>'<path d="M20 4C9 2 2 9 6 16s16 1 14-12Z"/><path d="m4 21 11-12"/>',
        'heart'=>'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
        'bag'=>'<path d="M5 7h14l2 14H3L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',
        'user'=>'<circle cx="12" cy="7" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/>',
        'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 5 10 8L22 5"/>'
    );
    return '<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name] ?? $paths['leaf']).'</svg>';
}
add_action('wp_enqueue_scripts',function() {
    wp_enqueue_style('hh-fonts','https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Inter:wght@300;400;500;600;700&display=swap',array(),null);
    wp_enqueue_style('hh-design',get_template_directory_uri().'/assets/design.css',array('hh-theme','hh-fonts'),filemtime(get_template_directory().'/assets/design.css'));
    wp_enqueue_script('hh-navigation',get_template_directory_uri().'/assets/site.js',array(),filemtime(get_template_directory().'/assets/site.js'),true);
});
add_action('customize_register',function($customizer) {
    $customizer->add_section('hh_identity',array('title'=>'Hormone & Harmonie : identité','priority'=>35));
    foreach(array('promotional_text'=>'Bandeau promotionnel','email'=>'E-mail public','phone'=>'Téléphone','address'=>'Adresse','story'=>'Mon histoire','vision'=>'Vision','mission'=>'Mission','expertise'=>'Expertise') as $key=>$label) {
        $customizer->add_setting('hh_'.$key,array('default'=>hh_design($key),'sanitize_callback'=>'sanitize_textarea_field'));
        $customizer->add_control('hh_'.$key,array('section'=>'hh_identity','label'=>$label,'type'=>'textarea'));
    }
});
add_filter('woocommerce_add_to_cart_fragments',function($fragments) {
    $fragments['span.hh-cart-count']='<span class="hh-cart-count">'.(WC()->cart ? (int)WC()->cart->get_cart_contents_count() : 0).'</span>';
    return $fragments;
});

