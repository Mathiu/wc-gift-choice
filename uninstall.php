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
function wgc_uninstall_site(): void {
    $settings = get_option( 'wgc_settings', [] );

    if ( is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] ) ) {
        delete_option( 'wgc_settings' );
    }
}

if ( is_multisite() ) {
    foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
        switch_to_blog( $site_id );
        wgc_uninstall_site();
        restore_current_blog();
    }
} else {
    wgc_uninstall_site();
}
