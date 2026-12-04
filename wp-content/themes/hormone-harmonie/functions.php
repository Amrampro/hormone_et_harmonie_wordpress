<?php
defined( 'ABSPATH' ) || exit;
add_action( 'after_setup_theme', function () {
    load_theme_textdomain( 'hormone-harmonie', get_template_directory() . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo', array( 'height' => 100, 'width' => 300, 'flex-width' => true, 'flex-height' => true ) );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
    register_nav_menus( array( 'primary' => 'Navigation principale', 'footer' => 'Pied de page' ) );
} );
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'hh-theme', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );


require_once get_template_directory() . '/design.php';
