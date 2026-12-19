<?php
/**
 * Frontend gift chooser and threshold notice.
 *
 * @package WC_Gift_Choice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Renders the gift chooser and threshold notice and keeps them in sync via AJAX.
 */
class WGC_Frontend {

    /**
     * Register the frontend hooks for the gift chooser and threshold notice.
     */
    public function __construct() {
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        // Renders inside div.cart-collaterals, left of div.cart_totals.
        add_action( 'woocommerce_cart_collaterals', [ $this, 'render_gift_choice' ], 6 );
        // Renders directly above the woocommerce-checkout-review-order-table container.
        add_action( 'woocommerce_checkout_before_order_review', [ $this, 'render_gift_choice' ] );

        // Nudge when the cart is below the threshold but gifts are configured.
        add_action( 'woocommerce_before_cart', [ $this, 'render_threshold_notice' ] );
        add_action( 'woocommerce_before_checkout_form', [ $this, 'render_threshold_notice' ] );
        // Priority 11 renders after WooCommerce prints its own notices in the same spot.
        add_action( 'woocommerce_before_shop_loop', [ $this, 'render_threshold_notice' ], 5 );
        add_action( 'woocommerce_before_single_product', [ $this, 'render_threshold_notice' ], 11 );
        add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'notice_fragment' ] );

        // Keep the chooser in sync with AJAX cart updates (quantity changes etc.).
        add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'cart_fragment' ] );
        add_action( 'wc_ajax_wgc_get_chooser', [ $this, 'ajax_get_chooser' ] );

        // Refresh the chooser together with the rest of checkout via AJAX fragments.
        add_filter( 'woocommerce_update_order_review_fragments', [ $this, 'checkout_fragment' ] );
    }

    /**
     * Enqueue the frontend assets on cart, checkout, shop, and product pages.
     */
    public function enqueue_assets(): void {
        if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() && ! is_product_taxonomy() ) {
            return;
        }

        wp_enqueue_style(
            'wgc-gift-choice',
            WGC_PLUGIN_URL . 'assets/gift-choice.css',
            [],
            WGC_VERSION
        );

        wp_enqueue_script(
            'wgc-gift-choice',
            WGC_PLUGIN_URL . 'assets/gift-choice.js',
            [ 'jquery' ],
            WGC_VERSION,
            true
        );

        wp_localize_script(
            'wgc-gift-choice',
            'wgcGiftChoice',
            [
                'ajaxUrl'    => WC_AJAX::get_endpoint( 'wgc_set_gift' ),
                'chooserUrl' => WC_AJAX::get_endpoint( 'wgc_get_chooser' ),
                'nonce'      => wp_create_nonce( 'wgc_set_gift' ),
                'isCart'     => is_cart(),
                'isCheckout' => is_checkout(),
                'isShop'     => ( is_shop() || is_product_taxonomy() ),
                'isProduct'  => is_product(),
                'i18n_error' => __( 'Something went wrong. Please try again.', 'wc-gift-choice' ),
            ]
        );
    }

    /**
     * Add the gift chooser as a checkout AJAX fragment so it stays in sync
     * when the order review table is refreshed.
     */
    public function checkout_fragment( array $fragments ): array {
        // Always return the fragment (empty when not qualifying) so a stale chooser
        // gets removed from the page on refresh.
        $fragments['div.wgc-gift-choice-wrapper'] = $this->get_wrapper_html();

        return $fragments;
    }

    /**
     * AJAX endpoint: return the current chooser wrapper markup, so the
     * frontend can show/hide it after AJAX cart updates.
     */
    public function ajax_get_chooser(): void {
        check_ajax_referer( 'wgc_set_gift', 'nonce' );

        wp_send_json_success(
            [
                'html'   => $this->get_wrapper_html(),
                'notice' => $this->get_notice_wrapper_html(),
            ]
        );
    }

    /**
     * Add the gift chooser as a cart AJAX fragment so it shows/hides when the
     * cart crosses the threshold during cart updates (quantity changes etc.).
     */
    public function cart_fragment( array $fragments ): array {
        $fragments['div.wgc-gift-choice-wrapper'] = $this->get_wrapper_html();

        return $fragments;
    }

    /**
     * Render the gift chooser on the cart and checkout pages.
     */
    public function render_gift_choice(): void {
        echo $this->get_wrapper_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped template.
    }

    /**
     * Show an info notice when the cart is below the gift threshold.
     */
    public function render_threshold_notice(): void {
        echo $this->get_notice_wrapper_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped template.
    }

    /**
     * Keep the threshold notice in sync when products are added/removed via AJAX.
     */
    public function notice_fragment( array $fragments ): array {
        $fragments['div.wgc-threshold-notice-wrapper'] = $this->get_notice_wrapper_html();

        return $fragments;
    }

    /**
     * Print the threshold notice, tagged with a data attribute for CSS targeting.
     */
    private function print_threshold_notice(): void {
        $notice = $this->get_threshold_notice();

        if ( null !== $notice ) {
            wc_print_notice( $notice, 'notice', [ 'wgc-threshold-notice' => 'below' ] );
        }
    }

    /**
     * Build the threshold notice wrapper. The wrapper is always present (empty
     * when there is no notice) so AJAX fragments and JS can reliably replace it.
     */
    private function get_notice_wrapper_html(): string {
        ob_start();
        echo '<div class="wgc-threshold-notice-wrapper">';
        $this->print_threshold_notice();
        echo '</div>';

        return (string) ob_get_clean();
    }

    /**
     * Build the below-threshold notice text, or null when no notice should show.
     */
    private function get_threshold_notice(): ?string {
        if ( wgc_cart_qualifies_for_gift() || ! wgc_cart_is_below_threshold() ) {
            return null;
        }

        $text = wgc_get_notice();

        if ( str_contains( $text, '%s' ) ) {
            $text = str_replace( '%s', wc_price( wgc_get_threshold() ), $text );
        }

        return $text;
    }

    /**
     * Build the gift chooser wrapper. The wrapper is always present (empty when
     * the chooser should not display) so AJAX fragments can reliably replace it.
     */
    private function get_wrapper_html(): string {
        return '<div class="wgc-gift-choice-wrapper">' . ( $this->get_html() ?? '' ) . '</div>';
    }

    /**
     * Build the gift chooser markup, or null when it should not be displayed.
     */
    private function get_html(): ?string {
        if ( ! wgc_cart_qualifies_for_gift() ) {
            return null;
        }

        $gift_ids         = wgc_get_gift_product_ids();
        $selected_gift_id = wgc_get_selected_gift_id();

        $products = [];
        foreach ( $gift_ids as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
                continue;
            }

            $products[] = [
                'id'    => $product_id,
                'name'  => $product->get_name(),
                'image' => $product->get_image( 'woocommerce_thumbnail' ),
            ];
        }

        if ( empty( $products ) ) {
            return null;
        }

        ob_start();
        wc_get_template(
            'gift-choice.php',
            [
                'products'         => $products,
                'selected_gift_id' => $selected_gift_id,
            ],
            '',
            WGC_PLUGIN_DIR . 'templates/'
        );

        return (string) ob_get_clean();
    }
}
