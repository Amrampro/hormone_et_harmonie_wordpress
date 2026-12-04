<?php
defined( 'ABSPATH' ) || exit;

function hh_page_definitions() {
    return array(
        'home' => array( 'Accueil', 'accueil', '<p>Bienvenue chez Hormone &amp; Harmonie.</p>' ),
        'shop' => array( 'Boutique', 'shop', '' ),
        'cart' => array( 'Panier', 'cart', '[woocommerce_cart]' ),
        'checkout' => array( 'Commande', 'checkout', '[woocommerce_checkout]' ),
        'account' => array( 'Mon compte', 'account', '[woocommerce_my_account]' ),
        'approach' => array( 'Notre approche', 'approach', '' ),
        'about' => array( 'À propos', 'about', '' ),
        'blog' => array( 'Blog', 'blog', '' ),
        'events' => array( 'Événements', 'events', '' ),
        'consultation' => array( 'Consultation', 'consultation', '' ),
        'contact' => array( 'Contact', 'contact', '' ),
        'collaborators' => array( 'Collaborateurs', 'collaborators', '' ),
        'faqs' => array( 'Questions fréquentes', 'faqs', '' ),
        'fidelity' => array( 'Fidélité', 'fidelity', '' ),
    );
}

function hh_setup_foundations() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return new WP_Error( 'hh_woocommerce_missing', 'Activez WooCommerce avant de préparer les pages.' );
    }
    $pages = get_option( 'hh_page_ids', array() );
    $wc_options = array( 'shop' => 'woocommerce_shop_page_id', 'cart' => 'woocommerce_cart_page_id', 'checkout' => 'woocommerce_checkout_page_id', 'account' => 'woocommerce_myaccount_page_id' );
    foreach ( hh_page_definitions() as $key => $definition ) {
        $candidates = array( $pages[ $key ] ?? 0 );
        if ( isset( $wc_options[ $key ] ) ) { $candidates[] = get_option( $wc_options[ $key ], 0 ); }
        $post = null;
        foreach ( $candidates as $id ) {
            $candidate = $id ? get_post( (int) $id ) : null;
            if ( $candidate && 'page' === $candidate->post_type && ! in_array( $candidate->post_status, array( 'trash', 'auto-draft' ), true ) ) { $post = $candidate; break; }
        }
        if ( ! $post ) {
            $candidate = get_page_by_path( $definition[1], OBJECT, 'page' );
            if ( $candidate && ! in_array( $candidate->post_status, array( 'trash', 'auto-draft' ), true ) ) { $post = $candidate; }
        }
        if ( $post ) {
            $id = $post->ID; // Preserve existing content, slug and publication status.
        } else {
            $operational = in_array( $key, array( 'home', 'shop', 'cart', 'checkout', 'account', 'blog' ), true );
            $id = wp_insert_post( array(
                'post_type' => 'page',
                'post_title' => $definition[0],
                'post_name' => $definition[1],
                'post_content' => $definition[2],
                'post_status' => $operational ? 'publish' : 'draft',
                'comment_status' => 'closed',
                'meta_input' => array( '_hh_foundation_page' => $key ),
            ), true );
            if ( is_wp_error( $id ) ) { return $id; }
        }
        $pages[ $key ] = (int) $id;
        // Save progressively so a failed run can be retried without duplicates.
        update_option( 'hh_page_ids', $pages, false );
        if ( isset( $wc_options[ $key ] ) ) { update_option( $wc_options[ $key ], $id ); }
    }
    if ( ! get_post( (int) get_option( 'page_on_front', 0 ) ) ) {
        update_option( 'page_on_front', $pages['home'] );
        update_option( 'show_on_front', 'page' );
    }
    if ( ! get_post( (int) get_option( 'page_for_posts', 0 ) ) ) {
        update_option( 'page_for_posts', $pages['blog'] );
    }
    update_option( 'woocommerce_currency', 'EUR' );
    if ( ! get_option( 'permalink_structure' ) ) { update_option( 'permalink_structure', '/%postname%/' ); }
    $menus = array(
        'primary' => array( 'home', 'shop', 'blog', 'account' ),
        'footer' => array( 'shop', 'cart', 'account' ),
    );
    $locations = get_theme_mod( 'nav_menu_locations', array() );
    foreach ( $menus as $location => $keys ) {
        // Existing assigned menus belong to the user.
        if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) { continue; }
        $name = 'Hormone & Harmonie — ' . $location;
        $menu = wp_get_nav_menu_object( $name );
        $menu_id = $menu ? $menu->term_id : wp_create_nav_menu( $name );
        if ( is_wp_error( $menu_id ) ) { return $menu_id; }
        $items = wp_get_nav_menu_items( $menu_id ) ?: array();
        $existing = array_map( function ( $item ) { return (int) $item->object_id; }, $items );
        foreach ( $keys as $key ) {
            if ( 'publish' !== get_post_status( $pages[ $key ] ) || in_array( $pages[ $key ], $existing, true ) ) { continue; }
            $item_id = wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-object-id' => $pages[ $key ], 'menu-item-object' => 'page',
                'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
            ) );
            if ( is_wp_error( $item_id ) ) { return $item_id; }
        }
        $locations[ $location ] = (int) $menu_id;
    }
    set_theme_mod( 'nav_menu_locations', $locations );
    update_option( 'hh_foundations_version', HH_CORE_VERSION, false );
    flush_rewrite_rules( false );
    return $pages;
}

