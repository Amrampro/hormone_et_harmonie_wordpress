<?php
define('ABSPATH', __DIR__);
$options = array('woocommerce_stripe_settings' => array(
    'test_webhook_secret' => 'old-local-secret',
    'webhook_secret' => 'production-secret-placeholder',
    'testmode' => 'yes',
));
function add_action($name, $callback, $priority = 10) { $GLOBALS['migration_callback'] = $callback; }
function get_option($name, $default = false) { return $GLOBALS['options'][$name] ?? $default; }
function update_option($name, $value, $autoload = null) { $GLOBALS['options'][$name] = $value; return true; }
require __DIR__ . '/../wp-content/plugins/hormone-harmonie/includes/production.php';
$migration_callback();
if (isset($options['woocommerce_stripe_settings']['test_webhook_secret']) ||
    $options['woocommerce_stripe_settings']['webhook_secret'] !== 'production-secret-placeholder' ||
    $options['woocommerce_stripe_settings']['testmode'] !== 'yes') {
    throw new Exception('Migration changed unrelated Stripe settings or failed to retire local secret.');
}
$options['woocommerce_stripe_settings']['test_webhook_secret'] = 'future-gateway-test-secret';
$migration_callback();
if ($options['woocommerce_stripe_settings']['test_webhook_secret'] !== 'future-gateway-test-secret') {
    throw new Exception('Migration must run only once.');
}
echo "Stripe local-secret migration: passed.\n";
