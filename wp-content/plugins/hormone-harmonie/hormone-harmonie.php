<?php
/**
 * Plugin Name: Hormone & Harmonie
 * Description: Fondations et fonctionnalités spécifiques du site Hormone & Harmonie.
 * Version: 0.9.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: hormone-harmonie
 */
defined( 'ABSPATH' ) || exit;
define( 'HH_CORE_VERSION', '0.9.0' );
require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/products.php';
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );
// Activation deliberately does not modify payment settings or create content.
// Setup is explicit, protected by capability and nonce, or invoked by the local CLI installer.



require_once __DIR__ . '/includes/catalog-import.php';
require_once __DIR__ . '/includes/commerce.php';
require_once __DIR__ . '/includes/appointments.php';
require_once __DIR__ . '/includes/production.php';
require_once __DIR__ . '/includes/content.php';
require_once __DIR__ . '/includes/order-import.php';
require_once __DIR__ . '/includes/newsletter.php';
require_once __DIR__ . '/includes/seo.php';
