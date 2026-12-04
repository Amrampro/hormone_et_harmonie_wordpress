<?php
/** Product extensions. Standard commerce data remains owned by WooCommerce. */
defined('ABSPATH') || exit;
function hh_product_fields() {
    return array(
        'suitability'=>'Est-ce fait pour vous ?',
        'formula_benefits'=>'Ce que cette formule peut vous apporter',
        'cure_duration'=>'Durée de la cure',
        'usage_advice'=>"Conseils d’utilisation",
        'composition'=>'Composition',
        'precautions'=>"Précautions d’emploi",
        'benefits'=>'Bénéfices (un par ligne)',
        'ingredients'=>'Ingrédients (ancien champ)',
        'usage'=>'Utilisation (ancien champ)',
    );
}
add_filter('woocommerce_product_data_tabs',function($tabs) {
    $tabs['hh_details']=array('label'=>'Détails H&H','target'=>'hh_product_details','priority'=>65);
    return $tabs;
});
add_action('woocommerce_product_data_panels',function() {
    echo '<div id="hh_product_details" class="panel woocommerce_options_panel hidden">';
    wp_nonce_field('hh_save_product_details','hh_product_details_nonce');
    foreach(hh_product_fields() as $key=>$label) {
        woocommerce_wp_textarea_input(array('id'=>'_hh_'.$key,'label'=>$label,'rows'=>4,'style'=>'width:95%;min-height:90px;','description'=>'Texte de la fiche produit. Laisser vide pour masquer cette section.'));
    }
    woocommerce_wp_checkbox(array('id'=>'_hh_is_new','label'=>'Nouveauté'));
    woocommerce_wp_checkbox(array('id'=>'_hh_stock_limited','label'=>'Stock limité','description'=>'Indication visuelle uniquement. La disponibilité et les quantités restent gérées dans Inventaire.'));
    echo '</div>';
});
function hh_save_product_details($product) {
    if(!current_user_can('edit_post',$product->get_id())) return;
    $nonce=$_POST['hh_product_details_nonce'] ?? '';
    if(!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce),'hh_save_product_details')) return;
    foreach(hh_product_fields() as $key=>$label) {
        $name='_hh_'.$key;
        if(isset($_POST[$name]) && is_string($_POST[$name])) $product->update_meta_data($name,sanitize_textarea_field(wp_unslash($_POST[$name])));
    }
    foreach(array('is_new','stock_limited') as $key) {
        $product->update_meta_data('_hh_'.$key,isset($_POST['_hh_'.$key]) && 'yes' === $_POST['_hh_'.$key] ? 'yes' : 'no');
    }
}
add_action('woocommerce_admin_process_product_object','hh_save_product_details');
function hh_product_benefits() {
    global $product;
    if(!$product instanceof WC_Product) return;
    $benefits=array_values(array_filter(array_map('trim',preg_split('/\R/u',(string)$product->get_meta('_hh_benefits')) ?: array()),fn($line)=>$line!==''));
    if(!$benefits) return;
    echo '<section class="hh-product-benefits" aria-labelledby="hh-product-benefits-title"><h2 id="hh-product-benefits-title">Bénéfices</h2><ul>';
    foreach($benefits as $benefit) echo '<li><span class="hh-benefit-check" aria-hidden="true">✓</span><span>'.esc_html($benefit).'</span></li>';
    echo '</ul></section>';
}
// WooCommerce renders the purchase form at priority 30 and product metadata at 40.
add_action('woocommerce_single_product_summary','hh_product_benefits',35);
function hh_product_sections($product) {
    $sections=array();
    foreach(array_slice(hh_product_fields(),0,6,true) as $key=>$label) {
        $value=(string)$product->get_meta('_hh_'.$key);
        if('' === trim($value)) {
            $fallback=array('formula_benefits'=>'benefits','usage_advice'=>'usage','composition'=>'ingredients');
            if(isset($fallback[$key])) $value=(string)$product->get_meta('_hh_'.$fallback[$key]);
        }
        if('' !== trim($value)) $sections[$key]=array('title'=>$label,'content'=>$value);
    }
    return $sections;
}
add_action('woocommerce_after_single_product_summary',function() {
    global $product;
    if(!$product instanceof WC_Product) return;
    $sections=hh_product_sections($product);
    if(!$sections) return;
    echo '<section class="hh-product-details" aria-label="Informations sur le produit">';
    foreach($sections as $section) {
        echo '<details><summary>'.esc_html($section['title']).'</summary><div>'.wpautop(esc_html($section['content'])).'</div></details>';
    }
    echo '</section>';
},8);
function hh_product_badges() {
    global $product;
    if(!$product instanceof WC_Product) return;
    if('yes' === $product->get_meta('_hh_is_new')) echo '<span class="hh-product-badge">Nouveauté</span>';
    if($product->is_in_stock() && 'yes' === $product->get_meta('_hh_stock_limited')) echo '<span class="hh-product-badge hh-limited">Stock limité</span>';
}
add_action('woocommerce_before_shop_loop_item_title','hh_product_badges',11);
add_action('woocommerce_single_product_summary','hh_product_badges',6);
add_filter('woocommerce_get_availability_text',function($text,$product) {
    if($product->is_in_stock() && !$product->is_on_backorder(1) && 'yes' === $product->get_meta('_hh_stock_limited')) return 'Stock limité';
    return $text;
},10,2);
// Runs even for an empty catalogue, unlike before_shop_loop.
add_action('woocommerce_archive_description',function() {
    if(!is_shop() && !is_product_taxonomy()) return;
    echo '<section class="hh-catalog-tools" aria-label="Rechercher un produit">';
    get_product_search_form();
    $terms=get_terms(array('taxonomy'=>'product_cat','hide_empty'=>true));
    if(!is_wp_error($terms) && $terms) {
        echo '<nav class="hh-category-pills" aria-label="Catégories de produits"><a class="hh-pill" href="'.esc_url(wc_get_page_permalink('shop')).'">Tous</a>';
        foreach($terms as $term) {
            $url=get_term_link($term);
            if(!is_wp_error($url)) echo '<a class="hh-pill" '.(is_product_category($term->slug) ? 'aria-current="page" ' : '').'href="'.esc_url($url).'">'.esc_html($term->name).'</a>';
        }
        echo '</nav>';
    }
    echo '</section>';
},25);


