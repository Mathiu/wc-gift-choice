<?php
/**
 * Uninstall WC Gift Choice.
 *
 * @package WC_Gift_Choice
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete the plugin settings option for the current site when the user opted in.
 */
function wcgc_uninstall_site(): void {
    $settings = get_option( 'wcgc_settings', [] );

    if ( is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] ) ) {
        delete_option( 'wcgc_settings' );
    }
}

if ( is_multisite() ) {
    foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
        switch_to_blog( $site_id );
        wcgc_uninstall_site();
        restore_current_blog();
    }
} else {
    wcgc_uninstall_site();
}
