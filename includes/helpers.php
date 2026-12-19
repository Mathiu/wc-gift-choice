<?php
/**
 * Global helper functions.
 *
 * @package WC_Gift_Choice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get a plugin setting with default.
 */
function wcgc_get_setting( string $key, $default = null ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound -- Kept for backward compatibility with the documented helper signature.
    $options = get_option( WCGC_SETTINGS_OPTION_NAME, [] );
    return $options[ $key ] ?? $default;
}

/**
 * Get configured gift product IDs.
 */
function wcgc_get_gift_product_ids(): array {
    $ids = (array) wcgc_get_setting( 'products', [] );
    return array_map( 'absint', array_filter( $ids ) );
}

/**
 * Get the cart subtotal threshold.
 */
function wcgc_get_threshold(): float {
    return (float) wcgc_get_setting( 'threshold', 0 );
}

/**
 * Get the cart subtotal that qualifies for a gift (excludes the gift item itself).
 */
function wcgc_get_qualifying_subtotal( ?WC_Cart $cart = null ): float {
    $cart = $cart ?? ( function_exists( 'WC' ) ? WC()->cart : null );
    if ( ! $cart ) {
        return 0.0;
    }

    $subtotal = 0;
    foreach ( $cart->get_cart() as $cart_item ) {
        if ( ! empty( $cart_item['_wcgc_gift'] ) ) {
            continue;
        }
        $subtotal += (float) $cart_item['line_subtotal'] + (float) $cart_item['line_subtotal_tax'];
    }

    return $subtotal;
}

/**
 * Whether the cart qualifies for a gift (subtotal meets threshold and gifts are configured).
 */
function wcgc_cart_qualifies_for_gift( ?WC_Cart $cart = null ): bool {
    $gift_ids = wcgc_get_gift_product_ids();
    if ( empty( $gift_ids ) ) {
        return false;
    }

    $threshold = wcgc_get_threshold();
    if ( $threshold <= 0 ) {
        return false;
    }

    return wcgc_get_qualifying_subtotal( $cart ) >= $threshold;
}

/**
 * Whether the cart is below the threshold while gifts are configured
 * (i.e. the customer could still reach the gift).
 */
function wcgc_cart_is_below_threshold( ?WC_Cart $cart = null ): bool {
    if ( empty( wcgc_get_gift_product_ids() ) || wcgc_get_threshold() <= 0 ) {
        return false;
    }

    return wcgc_get_qualifying_subtotal( $cart ) < wcgc_get_threshold();
}

/**
 * Get the currently selected gift product ID from the cart (0 if none).
 */
function wcgc_get_selected_gift_id(): int {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return 0;
    }

    foreach ( WC()->cart->get_cart() as $cart_item ) {
        if ( ! empty( $cart_item['_wcgc_gift'] ) ) {
            return (int) $cart_item['product_id'];
        }
    }

    return 0;
}

/**
 * Get the gift section heading, falling back to the default (translatable) one.
 */
function wcgc_get_heading(): string {
    $heading = trim( (string) wcgc_get_setting( 'heading', '' ) );

    return '' !== $heading ? $heading : wcgc_get_default_heading();
}

/**
 * Get the default gift section heading.
 */
function wcgc_get_default_heading(): string {
    return __( 'Choose your free gift', 'wc-gift-choice' );
}

/**
 * Get the gift section description, falling back to the default (translatable) one.
 */
function wcgc_get_hint(): string {
    $hint = trim( (string) wcgc_get_setting( 'hint', '' ) );

    return '' !== $hint ? $hint : wcgc_get_default_hint();
}

/**
 * Get the default gift section description.
 */
function wcgc_get_default_hint(): string {
    return __( 'You can pick one free gift for your order.', 'wc-gift-choice' );
}

/**
 * Get the below-threshold notice text, falling back to the default (translatable) one.
 * %s in the text is replaced with the formatted threshold amount.
 */
function wcgc_get_notice(): string {
    $notice = trim( (string) wcgc_get_setting( 'notice', '' ) );

    return '' !== $notice ? $notice : wcgc_get_default_notice();
}

/**
 * Get the default below-threshold notice text.
 */
function wcgc_get_default_notice(): string {
    /* translators: %s: threshold amount. */
    return __( 'You can get a free gift for orders over %s.', 'wc-gift-choice' );
}
