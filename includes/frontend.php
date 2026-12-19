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
 * Enqueue the frontend assets on cart, checkout, shop, and product pages.
 */
function wcgc_enqueue_assets(): void {
    if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() && ! is_product_taxonomy() ) {
        return;
    }

    wp_enqueue_style(
        'wcgc-gift-choice',
        WCGC_PLUGIN_URL . 'assets/gift-choice.css',
        [],
        WCGC_VERSION
    );

    wp_enqueue_script(
        'wcgc-gift-choice',
        WCGC_PLUGIN_URL . 'assets/gift-choice.js',
        [ 'jquery' ],
        WCGC_VERSION,
        true
    );

    wp_localize_script(
        'wcgc-gift-choice',
        'wcgcGiftChoice',
        [
            'ajaxUrl'    => WC_AJAX::get_endpoint( 'wcgc_set_gift' ),
            'chooserUrl' => WC_AJAX::get_endpoint( 'wcgc_get_chooser' ),
            'nonce'      => wp_create_nonce( 'wcgc_set_gift' ),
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
function wcgc_checkout_fragment( array $fragments ): array {
    // Always return the fragment (empty when not qualifying) so a stale chooser
    // gets removed from the page on refresh.
    $fragments['div.wcgc-gift-choice-wrapper'] = wcgc_get_wrapper_html();

    return $fragments;
}

/**
 * AJAX endpoint: return the current chooser wrapper markup, so the
 * frontend can show/hide it after AJAX cart updates.
 */
function wcgc_ajax_get_chooser(): void {
    check_ajax_referer( 'wcgc_set_gift', 'nonce' );

    wp_send_json_success(
        [
            'html'   => wcgc_get_wrapper_html(),
            'notice' => wcgc_get_notice_wrapper_html(),
        ]
    );
}

/**
 * Add the gift chooser as a cart AJAX fragment so it shows/hides when the
 * cart crosses the threshold during cart updates (quantity changes etc.).
 */
function wcgc_cart_fragment( array $fragments ): array {
    $fragments['div.wcgc-gift-choice-wrapper'] = wcgc_get_wrapper_html();

    return $fragments;
}

/**
 * Render the gift chooser on the cart and checkout pages.
 */
function wcgc_render_gift_choice(): void {
    echo wcgc_get_wrapper_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped template.
}

/**
 * Show an info notice when the cart is below the gift threshold.
 */
function wcgc_render_threshold_notice(): void {
    echo wcgc_get_notice_wrapper_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped template.
}

/**
 * Keep the threshold notice in sync when products are added/removed via AJAX.
 */
function wcgc_notice_fragment( array $fragments ): array {
    $fragments['div.wcgc-threshold-notice-wrapper'] = wcgc_get_notice_wrapper_html();

    return $fragments;
}

/**
 * Print the threshold notice, tagged with a data attribute for CSS targeting.
 */
function wcgc_print_threshold_notice(): void {
    $notice = wcgc_get_threshold_notice();

    if ( null !== $notice ) {
        wc_print_notice( $notice, 'notice', [ 'wcgc-threshold-notice' => 'below' ] );
    }
}

/**
 * Build the threshold notice wrapper. The wrapper is always present (empty
 * when there is no notice) so AJAX fragments and JS can reliably replace it.
 */
function wcgc_get_notice_wrapper_html(): string {
    ob_start();
    echo '<div class="wcgc-threshold-notice-wrapper">';
    wcgc_print_threshold_notice();
    echo '</div>';

    return (string) ob_get_clean();
}

/**
 * Build the below-threshold notice text, or null when no notice should show.
 */
function wcgc_get_threshold_notice(): ?string {
    if ( wcgc_cart_qualifies_for_gift() || ! wcgc_cart_is_below_threshold() ) {
        return null;
    }

    $text = wcgc_get_notice();

    if ( str_contains( $text, '%s' ) ) {
        $text = str_replace( '%s', wc_price( wcgc_get_threshold() ), $text );
    }

    return $text;
}

/**
 * Build the gift chooser wrapper. The wrapper is always present (empty when
 * the chooser should not display) so AJAX fragments can reliably replace it.
 */
function wcgc_get_wrapper_html(): string {
    return '<div class="wcgc-gift-choice-wrapper">' . ( wcgc_get_html() ?? '' ) . '</div>';
}

/**
 * Build the gift chooser markup, or null when it should not be displayed.
 */
function wcgc_get_html(): ?string {
    if ( ! wcgc_cart_qualifies_for_gift() ) {
        return null;
    }

    $gift_ids         = wcgc_get_gift_product_ids();
    $selected_gift_id = wcgc_get_selected_gift_id();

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
        WCGC_PLUGIN_DIR . 'templates/'
    );

    return (string) ob_get_clean();
}
