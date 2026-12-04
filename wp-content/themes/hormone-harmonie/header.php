<?php defined('ABSPATH') || exit; ?>
<!doctype html><html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="hh-skip" href="#main-content">Aller au contenu</a>
<div class="hh-promo-bar"><div class="hh-promo-track"><span class="hh-promo-text"><?php echo esc_html(hh_design('promotional_text')); ?></span><span class="hh-promo-text" aria-hidden="true"><?php echo esc_html(hh_design('promotional_text')); ?></span></div></div>
<header class="hh-header"><div class="hh-container hh-header-inner">
<div class="hh-brand"><?php if(has_custom_logo()) { the_custom_logo(); } else { ?><a href="<?php echo esc_url(home_url('/')); ?>" rel="home"><img src="<?php echo esc_url(hh_asset('logo-navbar.png')); ?>" alt="Hormone &amp; Harmonie — Accueil" width="220" height="80"></a><?php } ?></div>
<button class="hh-menu-toggle" aria-controls="hh-navigation" aria-expanded="false">☰ <span>Menu</span></button>
<nav id="hh-navigation" class="hh-navigation" aria-label="Navigation principale">
<?php hh_link('home','Accueil'); ?>
<div class="hh-products-nav"><button class="hh-products-toggle<?php echo hh_page_active('shop')?' is-current':''; ?>" aria-expanded="false" aria-controls="hh-products-menu">Nos produits <span aria-hidden="true">⌄</span></button>
<div id="hh-products-menu" class="hh-products-menu" hidden>
<button type="button" class="hh-category-arrow hh-category-prev" aria-label="Catégories précédentes" aria-controls="hh-category-track">&#8249;</button>
<div id="hh-category-track" class="hh-category-track" tabindex="0" aria-label="Catégories de produits">
<a class="hh-category-card" href="<?php echo esc_url(hh_page_url('shop')); ?>"><img src="<?php echo esc_url(hh_asset('all-products.png')); ?>" alt="" width="320" height="208"><span>Tous les produits</span></a>
<?php if(taxonomy_exists('product_cat')) { $terms=get_terms(array('taxonomy'=>'product_cat','hide_empty'=>true)); if(!is_wp_error($terms)) { foreach($terms as $term) { $url=get_term_link($term); if(is_wp_error($url)) continue; $image=wp_get_attachment_image((int)get_term_meta($term->term_id,'thumbnail_id',true),'medium_large',false,array('alt'=>'','loading'=>'lazy')); if(!$image) $image='<img src="'.esc_url(hh_asset('all-products.png')).'" alt="" width="320" height="208">'; echo '<a class="hh-category-card" href="'.esc_url($url).'">'.$image.'<span>'.esc_html($term->name).'</span></a>'; } } } ?>
</div><button type="button" class="hh-category-arrow hh-category-next" aria-label="Catégories suivantes" aria-controls="hh-category-track">&#8250;</button>
</div></div>
<?php foreach(array('approach'=>'Notre approche','about'=>'À propos','consultation'=>'Consultation','events'=>'Événements','faqs'=>'FAQ','contact'=>'Contact','collaborators'=>'Nos partenaires') as $key=>$label) hh_link($key,$label); ?>
</nav><div class="hh-header-actions">
<?php if(hh_page_url('account')) { ?><a href="<?php echo esc_url(hh_page_url('account')); ?>" aria-label="Mon compte"><?php echo hh_icon('user'); ?></a><?php } ?>
<?php if(function_exists('wc_get_cart_url')) { ?><a href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="Voir le panier"><?php echo hh_icon('bag'); ?><span class="hh-cart-count"><?php echo WC()->cart ? (int)WC()->cart->get_cart_contents_count() : 0; ?></span></a><?php } ?></div>
</div></header><main id="main-content" class="hh-main" tabindex="-1">
