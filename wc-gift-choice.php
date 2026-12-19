<?php
/**
 * Plugin Name: WC Gift Choice
 * Description: Lets customers choose a free gift product on cart/checkout when the order subtotal exceeds a configurable threshold.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Text Domain: wc-gift-choice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WGC_VERSION', '1.0.0' );
define( 'WGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WGC_SETTINGS_OPTION_NAME', 'wgc_settings' );

// Declare HPOS compatibility.
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

require WGC_PLUGIN_DIR . 'includes/helpers.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-settings.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-frontend.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-cart.php';

add_action( 'init', function () {
    load_plugin_textdomain( 'wc-gift-choice', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    new WGC_Settings();
    new WGC_Frontend();
    new WGC_Cart();
}, 20 );

/**
 * Get a plugin setting with default.
 */
function wgc_get_setting( string $key, $default = null ) {
    $options = get_option( WGC_SETTINGS_OPTION_NAME, [] );
    return $options[ $key ] ?? $default;
}

/**
 * Get configured gift product IDs.
 */
function wgc_get_gift_product_ids(): array {
    $ids = (array) wgc_get_setting( 'products', [] );
    return array_map( 'absint', array_filter( $ids ) );
}

/**
 * Get the cart subtotal threshold.
 */
function wgc_get_threshold(): float {
    return (float) wgc_get_setting( 'threshold', 0 );
}
