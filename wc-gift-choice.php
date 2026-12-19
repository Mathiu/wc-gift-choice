<?php
/**
 * Plugin Name: WC Gift Choice
 * Plugin URI:
 * Description: Lets customers choose a free gift product on cart/checkout when the order subtotal exceeds a configurable threshold.
 * Version: 1.0.0
 * Author:
 * Author URI:
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-gift-choice
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 7.1
 * WC tested up to: 11.4
 *
 * @package WC_Gift_Choice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WGC_VERSION', '1.0.0' );
define( 'WGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WGC_SETTINGS_OPTION_NAME', 'wgc_settings' );

// Declare HPOS compatibility.
add_action(
    'before_woocommerce_init',
    function () {
        if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }
);

require WGC_PLUGIN_DIR . 'includes/helpers.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-settings.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-frontend.php';
require WGC_PLUGIN_DIR . 'includes/class-wgc-cart.php';

add_action(
    'init',
    function () {
        load_plugin_textdomain( 'wc-gift-choice', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }
);

add_action(
    'plugins_loaded',
    function () {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        new WGC_Settings();
        new WGC_Frontend();
        new WGC_Cart();
    },
    20
);
