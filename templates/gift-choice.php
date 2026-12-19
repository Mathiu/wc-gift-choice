<?php
/**
 * Gift choice template.
 *
 * @package WC_Gift_Choice
 *
 * @var array $products Available gift products.
 * @var int   $selected_gift_id Currently selected gift product ID (0 = none).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wcgc-gift-choice">
    <h3 class="wcgc-gift-choice__title"><?php echo esc_html( wcgc_get_heading() ); ?></h3>
    <p class="wcgc-gift-choice__hint"><?php echo esc_html( wcgc_get_hint() ); ?></p>

    <div class="wcgc-gift-choice__list">
        <?php foreach ( $products as $product ) : ?>
            <label class="wcgc-gift-choice__item<?php echo $selected_gift_id === $product['id'] ? ' is-selected' : ''; ?>">
                <input
                    type="radio"
                    class="wcgc-gift-choice__input"
                    name="wcgc_gift"
                    value="<?php echo esc_attr( $product['id'] ); ?>"
                    <?php checked( $selected_gift_id, $product['id'] ); ?>
                />
                <span class="wcgc-gift-choice__image"><?php echo $product['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC product image HTML. ?></span>
                <span class="wcgc-gift-choice__name"><?php echo esc_html( $product['name'] ); ?></span>
                <span class="wcgc-gift-choice__price"><?php esc_html_e( 'Free', 'wc-gift-choice' ); ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>
