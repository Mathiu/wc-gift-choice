<?php
/**
 * Plugin Name: WC Gift Choice
 * Plugin URI: https://github.com/Mathiu/wc-gift-choice
 * Description: Lets customers choose a free gift product on cart/checkout when the order subtotal exceeds a configurable threshold.
 * Version: 1.0.0
 * Author: Mateusz Palaczyk
 * Author URI: mailto:mate.palaczyk@gmail.com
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

define( 'WCGC_VERSION', '1.0.0' );
define( 'WCGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WCGC_SETTINGS_OPTION_NAME', 'wcgc_settings' );

require WCGC_PLUGIN_DIR . 'includes/helpers.php';
require WCGC_PLUGIN_DIR . 'includes/settings.php';
require WCGC_PLUGIN_DIR . 'includes/frontend.php';
require WCGC_PLUGIN_DIR . 'includes/cart.php';

/**
 * Declare HPOS compatibility.
 */
function wcgc_declare_hpos_compatibility(): void {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
}
add_action( 'before_woocommerce_init', 'wcgc_declare_hpos_compatibility' );

/**
 * Load the plugin translations.
 */
function wcgc_load_textdomain(): void {
    load_plugin_textdomain( 'wc-gift-choice', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'wcgc_load_textdomain' );

/**
 * Register the plugin hooks once WooCommerce is loaded.
 */
function wcgc_init(): void {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    add_action( 'admin_menu', 'wcgc_register_settings_page' );
    add_action( 'admin_init', 'wcgc_register_settings' );
    add_action( 'admin_enqueue_scripts', 'wcgc_enqueue_admin_assets' );
    add_filter( 'option_page_capability_wcgc_settings_group', 'wcgc_settings_page_capability' );

    add_action( 'wp_enqueue_scripts', 'wcgc_enqueue_assets' );
    // Renders inside div.cart-collaterals, left of div.cart_totals.
    add_action( 'woocommerce_cart_collaterals', 'wcgc_render_gift_choice', 6 );
    // Renders directly above the woocommerce-checkout-review-order-table container.
    add_action( 'woocommerce_checkout_before_order_review', 'wcgc_render_gift_choice' );

    // Nudge when the cart is below the threshold but gifts are configured.
    add_action( 'woocommerce_before_cart', 'wcgc_render_threshold_notice' );
    add_action( 'woocommerce_before_checkout_form', 'wcgc_render_threshold_notice' );
    // Priority 11 renders after WooCommerce prints its own notices in the same spot.
    add_action( 'woocommerce_before_shop_loop', 'wcgc_render_threshold_notice', 5 );
    add_action( 'woocommerce_before_single_product', 'wcgc_render_threshold_notice', 11 );
    add_filter( 'woocommerce_add_to_cart_fragments', 'wcgc_notice_fragment' );

    // Keep the chooser in sync with AJAX cart updates (quantity changes etc.).
    add_filter( 'woocommerce_add_to_cart_fragments', 'wcgc_cart_fragment' );
    add_action( 'wc_ajax_wcgc_get_chooser', 'wcgc_ajax_get_chooser' );

    // Refresh the chooser together with the rest of checkout via AJAX fragments.
    add_filter( 'woocommerce_update_order_review_fragments', 'wcgc_checkout_fragment' );

    add_filter( 'woocommerce_update_cart_validation', 'wcgc_validate_quantity_update', 10, 4 );
    add_filter( 'woocommerce_store_api_cart_item_quantity_validation', 'wcgc_validate_store_api_quantity', 10, 4 );
    add_action( 'woocommerce_before_calculate_totals', 'wcgc_maintain_gift_item', 20 );
    add_filter( 'woocommerce_cart_item_quantity', 'wcgc_render_fixed_quantity', 10, 3 );
    add_action( 'woocommerce_checkout_create_order_line_item', 'wcgc_add_gift_meta_to_order_item', 10, 4 );
    add_action( 'wc_ajax_wcgc_set_gift', 'wcgc_ajax_set_gift' );
}
add_action( 'plugins_loaded', 'wcgc_init', 20 );
