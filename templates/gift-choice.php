<?php

/**
 * Gift choice template.
 *
 * @var array $products Available gift products.
 * @var int   $selected_gift_id Currently selected gift product ID (0 = none).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wgc-gift-choice">
    <h3 class="wgc-gift-choice__title"><?php echo esc_html( wgc_get_heading() ); ?></h3>
    <p class="wgc-gift-choice__hint"><?php echo esc_html( wgc_get_hint() ); ?></p>

    <div class="wgc-gift-choice__list">
        <?php foreach ( $products as $product ) : ?>
            <label class="wgc-gift-choice__item<?php echo $selected_gift_id === $product['id'] ? ' is-selected' : ''; ?>">
                <input
                    type="radio"
                    class="wgc-gift-choice__input"
                    name="wgc_gift"
                    value="<?php echo esc_attr( $product['id'] ); ?>"
                    <?php checked( $selected_gift_id, $product['id'] ); ?>
                />
                <span class="wgc-gift-choice__image"><?php echo $product['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC product image HTML. ?></span>
                <span class="wgc-gift-choice__name"><?php echo esc_html( $product['name'] ); ?></span>
                <span class="wgc-gift-choice__price"><?php esc_html_e( 'Free', 'wc-gift-choice' ); ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>
