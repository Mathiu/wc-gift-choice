<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WGC_Cart {

    /**
     * Register the cart hooks for gift validation, maintenance, and AJAX selection.
     */
    public function __construct() {
        add_filter( 'woocommerce_update_cart_validation', [ $this, 'validate_quantity_update' ], 10, 4 );
        add_filter( 'woocommerce_store_api_cart_item_quantity_validation', [ $this, 'validate_store_api_quantity' ], 10, 4 );
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'maintain_gift_item' ], 20 );
        add_filter( 'woocommerce_cart_item_quantity', [ $this, 'render_fixed_quantity' ], 10, 3 );
        add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'add_gift_meta_to_order_item' ], 10, 4 );
        add_filter( 'woocommerce_platon_skip_platon_order_item_override', [ $this, 'dont_skip_gift_in_platon' ], 10, 2 );
        add_action( 'wc_ajax_wgc_set_gift', [ $this, 'ajax_set_gift' ] );
    }

    /**
     * Reject cart quantity updates for gift items - the gift is always exactly 1.
     */
    public function validate_quantity_update( bool $passed, string $cart_item_key, array $values, int $quantity ): bool {
        if ( empty( $values['_wgc_gift'] ) || 1 === $quantity ) {
            return $passed;
        }

        wc_add_notice( __( 'The gift quantity cannot be changed.', 'wc-gift-choice' ), 'error' );
        return false;
    }

    /**
     * Reject Store API cart item quantity updates for gift items - the gift is always exactly 1.
     */
    public function validate_store_api_quantity( bool $valid, $quantity, WC_Product $product, array $cart_item ): bool|WP_Error {
        if ( ! empty( $cart_item['_wgc_gift'] ) && 1 !== (int) $quantity ) {
            return new WP_Error( 'wgc_gift_quantity', __( 'The gift quantity cannot be changed.', 'wc-gift-choice' ) );
        }

        return $valid;
    }

    /**
     * Render a fixed quantity (no input) for gift items on the cart page.
     */
    public function render_fixed_quantity( string $product_quantity, string $cart_item_key, array $cart_item ): string {
        if ( ! empty( $cart_item['_wgc_gift'] ) ) {
            return '1';
        }

        return $product_quantity;
    }

    /**
     * Enforce the gift invariants on every totals calculation (quantity 1, zero
     * price, sold individually), and on the first pass only, remove extra or
     * invalid gift items and drop the gift when the cart no longer qualifies.
     */
    public function maintain_gift_item( WC_Cart $cart ): void {
        // Always enforce the gift invariants, even on recursive totals calculations.
        foreach ( $cart->cart_contents as $cart_item_key => $cart_item ) {
            if ( empty( $cart_item['_wgc_gift'] ) || ! isset( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
                continue;
            }

            $cart->cart_contents[ $cart_item_key ]['quantity'] = 1;
            $cart_item['data']->set_price( 0 );
            $cart_item['data']->set_sold_individually( true );
        }

        if ( did_action( 'woocommerce_before_calculate_totals' ) > 1 ) {
            return;
        }

        $gift_ids = wgc_get_gift_product_ids();
        $selected_gift_id = 0;

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( empty( $cart_item['_wgc_gift'] ) ) {
                continue;
            }

            $product_id = (int) $cart_item['product_id'];
            $product = wc_get_product( $product_id );
            if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
                $cart->remove_cart_item( $cart_item_key );
                continue;
            }

            // Only one gift per order: drop any extra gift items.
            if ( $selected_gift_id > 0 || ! in_array( $product_id, $gift_ids, true ) ) {
                $cart->remove_cart_item( $cart_item_key );
                continue;
            }

            $selected_gift_id = $product_id;
        }

        // Remove the gift when the cart no longer qualifies.
        if ( $selected_gift_id > 0 && ! wgc_cart_qualifies_for_gift( $cart ) ) {
            foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
                if ( ! empty( $cart_item['_wgc_gift'] ) ) {
                    $cart->remove_cart_item( $cart_item_key );
                }
            }
        }
    }

    /**
     * Copy the gift flag from cart item data onto the order item.
     * WooCommerce 3.0+ does not copy arbitrary cart item data to order items,
     * so this must be done explicitly at order creation.
     */
    public function add_gift_meta_to_order_item( WC_Order_Item_Product $item, string $cart_item_key, array $values, WC_Order $order ): void {
        if ( ! empty( $values['_wgc_gift'] ) ) {
            $item->add_meta_data( '_wgc_gift', 'yes', true );
        }
    }

    /**
     * Tell woocommerce-platon to include gift items (zero-priced) in the order sent to Platon.
     */
    public function dont_skip_gift_in_platon( bool $override, WC_Order_Item $item ): bool {
        if ( $item instanceof WC_Order_Item_Product && $item->get_meta( '_wgc_gift' ) ) {
            return false;
        }

        return $override;
    }

    /**
     * AJAX endpoint: set or clear the selected gift.
     */
    public function ajax_set_gift(): void {
        check_ajax_referer( 'wgc_set_gift', 'nonce' );

        $product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

        if ( ! wgc_cart_qualifies_for_gift() ) {
            wp_send_json_error( [ 'message' => __( 'Your cart does not qualify for a gift.', 'wc-gift-choice' ) ] );
        }

        if ( $product_id > 0 ) {
            if ( ! in_array( $product_id, wgc_get_gift_product_ids(), true ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid gift selection.', 'wc-gift-choice' ) ] );
            }

            $product = wc_get_product( $product_id );
            if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
                wp_send_json_error( [ 'message' => __( 'This gift is no longer available.', 'wc-gift-choice' ) ] );
            }
        }

        $cart = WC()->cart;

        // Clear any existing gift.
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( ! empty( $cart_item['_wgc_gift'] ) ) {
                $cart->remove_cart_item( $cart_item_key );
            }
        }

        if ( $product_id > 0 ) {
            $added = $cart->add_to_cart( $product_id, 1, 0, [], [ '_wgc_gift' => true ] );

            if ( ! $added ) {
                wp_send_json_error( [ 'message' => __( 'Could not add the gift to your cart.', 'wc-gift-choice' ) ] );
            }
        }

        $cart->calculate_totals();

        wp_send_json_success( [
            'selected_gift_id' => wgc_get_selected_gift_id(),
        ] );
    }
}
