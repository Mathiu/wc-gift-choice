<?php
/**
 * Admin settings page.
 *
 * @package WC_Gift_Choice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers and renders the plugin settings page.
 */
class WGC_Settings {

    /**
     * Register the admin hooks for the settings page.
     */
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_filter( 'option_page_capability_wgc_settings_group', [ $this, 'settings_page_capability' ] );
    }

    /**
     * Allow shop managers (manage_woocommerce) to save the plugin settings.
     */
    public function settings_page_capability(): string {
        return 'manage_woocommerce';
    }

    /**
     * Add the settings page under the WooCommerce menu.
     */
    public function register_page(): void {
        add_submenu_page(
            'woocommerce',
            __( 'Gift Choice', 'wc-gift-choice' ),
            __( 'Gift Choice', 'wc-gift-choice' ),
            'manage_woocommerce',
            'wc-gift-choice',
            [ $this, 'render_page' ]
        );
    }

    /**
     * Register the plugin settings option with its sanitize callback.
     */
    public function register_settings(): void {
        register_setting(
            'wgc_settings_group',
            WGC_SETTINGS_OPTION_NAME,
            [ 'sanitize_callback' => [ $this, 'sanitize_settings' ] ]
        );
    }

    /**
     * Sanitize the submitted settings before they are stored.
     */
    public function sanitize_settings( $input ): array {
        $input  = (array) $input;
        $output = [];

        $product_ids        = array_map( 'absint', (array) ( $input['products'] ?? [] ) );
        $product_ids        = array_values( array_unique( array_filter( $product_ids ) ) );
        $product_ids        = array_filter(
            $product_ids,
            static function ( int $product_id ): bool {
                $product = wc_get_product( $product_id );
                return $product instanceof WC_Product && ! $product->is_type( [ 'variable', 'grouped', 'external' ] );
            }
        );
        $output['products'] = array_values( $product_ids );

        $threshold = (string) ( $input['threshold'] ?? 0 );
        if ( false !== strpos( $threshold, '.' ) ) {
            $threshold = str_replace( ',', '', $threshold );
        } else {
            $threshold = str_replace( ',', '.', $threshold );
        }
        $output['threshold'] = max( 0, (float) $threshold );

        $output['heading']                  = sanitize_text_field( (string) ( $input['heading'] ?? '' ) );
        $output['hint']                     = sanitize_text_field( (string) ( $input['hint'] ?? '' ) );
        $output['notice']                   = sanitize_text_field( (string) ( $input['notice'] ?? '' ) );
        $output['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] );

        return $output;
    }

    /**
     * Enqueue the WooCommerce admin assets on the plugin settings page.
     */
    public function enqueue_assets( string $hook ): void {
        if ( 'woocommerce_page_wc-gift-choice' !== $hook ) {
            return;
        }

        // WooCommerce enhanced select (selectWoo) for the product autocomplete multiselect.
        // The select2 CSS is bundled in woocommerce_admin_styles, which is not auto-enqueued
        // on custom submenu pages, so it must be pulled in explicitly.
        wp_enqueue_style( 'woocommerce_admin_styles' );
        wp_enqueue_script( 'wc-enhanced-select' );

        wp_add_inline_style(
            'woocommerce_admin_styles',
            '
            .wgc-field__control { display: flex; align-items: center; gap: 6px; }
            .wgc-field .description { display: block; margin-top: 4px; }
            .wgc-field__suffix { color: #50575e; }
        '
        );
    }

    /**
     * Render the plugin settings page.
     */
    public function render_page(): void {
        $options      = get_option( WGC_SETTINGS_OPTION_NAME, [] );
        $selected_ids = array_map( 'absint', (array) ( $options['products'] ?? [] ) );
        $threshold    = $options['threshold'] ?? '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Gift Choice', 'wc-gift-choice' ); ?></h1>

            <form method="post" action="options.php">
                <?php settings_fields( 'wgc_settings_group' ); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="wgc-products"><?php esc_html_e( 'Gift products', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <select
                                        id="wgc-products"
                                        class="wc-product-search"
                                        multiple="multiple"
                                        style="width: 50%;"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[products][]"
                                        data-placeholder="<?php esc_attr_e( 'Search for a product&hellip;', 'wc-gift-choice' ); ?>"
                                        data-action="woocommerce_json_search_products"
                                        data-exclude_type="variable,grouped,external"
                                        data-allow_clear="true">
                                        <?php foreach ( $selected_ids as $product_id ) : ?>
                                            <?php $product = wc_get_product( $product_id ); ?>
                                            <?php if ( $product instanceof WC_Product ) : ?>
                                                <option value="<?php echo esc_attr( $product_id ); ?>" selected="selected">
                                                    <?php echo esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ); ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'Products the customer can choose from as a free gift.', 'wc-gift-choice' ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wgc-threshold"><?php esc_html_e( 'Cart subtotal threshold', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <input
                                        id="wgc-threshold"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        style="width: 12em;"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[threshold]"
                                        value="<?php echo esc_attr( $threshold ); ?>"
                                    />
                                    <span class="wgc-field__suffix"><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></span>
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'Gift choice is shown when the cart subtotal is greater than or equal to this value.', 'wc-gift-choice' ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wgc-heading"><?php esc_html_e( 'Section heading', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <input
                                        id="wgc-heading"
                                        type="text"
                                        class="regular-text"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[heading]"
                                        value="<?php echo esc_attr( $options['heading'] ?? '' ); ?>"
                                        placeholder="<?php echo esc_attr( wgc_get_default_heading() ); ?>"
                                    />
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'Leave empty to use the default heading.', 'wc-gift-choice' ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wgc-hint"><?php esc_html_e( 'Section description', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <input
                                        id="wgc-hint"
                                        type="text"
                                        class="regular-text"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[hint]"
                                        value="<?php echo esc_attr( $options['hint'] ?? '' ); ?>"
                                        placeholder="<?php echo esc_attr( wgc_get_default_hint() ); ?>"
                                    />
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'Leave empty to use the default description.', 'wc-gift-choice' ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wgc-notice"><?php esc_html_e( 'Threshold notice', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <input
                                        id="wgc-notice"
                                        type="text"
                                        class="regular-text"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[notice]"
                                        value="<?php echo esc_attr( $options['notice'] ?? '' ); ?>"
                                        placeholder="<?php echo esc_attr( wgc_get_default_notice() ); ?>"
                                    />
                                </div>
                                <p class="description">
                                    <?php
                                    /* translators: %s: placeholder for the threshold amount in the notice text. */
                                    esc_html_e( 'Notice shown when the cart is below the threshold. Use %s as a placeholder for the threshold amount. Leave empty to use the default.', 'wc-gift-choice' );
                                    ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wgc-delete-data-on-uninstall"><?php esc_html_e( 'Delete data on uninstall', 'wc-gift-choice' ); ?></label>
                        </th>
                        <td>
                            <div class="wgc-field">
                                <div class="wgc-field__control">
                                    <input
                                        id="wgc-delete-data-on-uninstall"
                                        type="checkbox"
                                        name="<?php echo esc_attr( WGC_SETTINGS_OPTION_NAME ); ?>[delete_data_on_uninstall]"
                                        value="1"
                                        <?php checked( ! empty( $options['delete_data_on_uninstall'] ) ); ?>
                                    />
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'Remove the plugin settings from the database when the plugin is uninstalled.', 'wc-gift-choice' ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
