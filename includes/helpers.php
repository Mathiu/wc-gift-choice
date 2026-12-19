<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get the cart subtotal that qualifies for a gift (excludes the gift item itself).
 */
function wgc_get_qualifying_subtotal(): float {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return 0.0;
    }

    $subtotal = 0;
    foreach ( WC()->cart->get_cart() as $cart_item ) {
        if ( ! empty( $cart_item['_wgc_gift'] ) ) {
            continue;
        }
        $subtotal += (float) $cart_item['line_subtotal'] + (float) $cart_item['line_subtotal_tax'];
    }

    return $subtotal;
}

/**
 * Whether the cart qualifies for a gift (subtotal meets threshold and gifts are configured).
 */
function wgc_cart_qualifies_for_gift(): bool {
    $gift_ids = wgc_get_gift_product_ids();
    if ( empty( $gift_ids ) ) {
        return false;
    }

    $threshold = wgc_get_threshold();
    if ( $threshold <= 0 ) {
        return false;
    }

    return wgc_get_qualifying_subtotal() >= $threshold;
}

/**
 * Whether the cart is below the threshold while gifts are configured
 * (i.e. the customer could still reach the gift).
 */
function wgc_cart_is_below_threshold(): bool {
    if ( empty( wgc_get_gift_product_ids() ) || wgc_get_threshold() <= 0 ) {
        return false;
    }

    return wgc_get_qualifying_subtotal() < wgc_get_threshold();
}

/**
 * Get the currently selected gift product ID from the cart (0 if none).
 */
function wgc_get_selected_gift_id(): int {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return 0;
    }

    foreach ( WC()->cart->get_cart() as $cart_item ) {
        if ( ! empty( $cart_item['_wgc_gift'] ) ) {
            return (int) $cart_item['product_id'];
        }
    }

    return 0;
}

/**
 * Get the gift section heading, falling back to the default (translatable) one.
 */
function wgc_get_heading(): string {
    $heading = trim( (string) wgc_get_setting( 'heading', '' ) );

    return '' !== $heading ? $heading : wgc_get_default_heading();
}

function wgc_get_default_heading(): string {
    return __( 'Choose your free gift', 'wc-gift-choice' );
}

/**
 * Get the gift section description, falling back to the default (translatable) one.
 */
function wgc_get_hint(): string {
    $hint = trim( (string) wgc_get_setting( 'hint', '' ) );

    return '' !== $hint ? $hint : wgc_get_default_hint();
}

function wgc_get_default_hint(): string {
    return __( 'You can pick one free gift for your order.', 'wc-gift-choice' );
}

/**
 * Get the below-threshold notice text, falling back to the default (translatable) one.
 * %s in the text is replaced with the formatted threshold amount.
 */
function wgc_get_notice(): string {
    $notice = trim( (string) wgc_get_setting( 'notice', '' ) );

    return '' !== $notice ? $notice : wgc_get_default_notice();
}

function wgc_get_default_notice(): string {
    return __( 'You can get a free gift for orders over %s.', 'wc-gift-choice' );
}
