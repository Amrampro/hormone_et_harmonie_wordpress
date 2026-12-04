<?php
defined('ABSPATH') || exit;

// Remove the former Stripe CLI signing secret once. A later test connection
// configured through the official gateway remains untouched.
add_action('init', function () {
    if (get_option('hh_local_webhook_retired')) return;
    $settings = get_option('woocommerce_stripe_settings', array());
    if (is_array($settings)) {
        unset($settings['test_webhook_secret']);
        update_option('woocommerce_stripe_settings', $settings);
    }
    update_option('hh_local_webhook_retired', 1, false);
}, 5);
