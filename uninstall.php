<?php
/**
 * Remove plugin transients when the plugin is deleted.
 *
 * @package ACF_SVG_Icon
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

$like = '%' . $wpdb->esc_like( '_swp_acf_svg_icon_' ) . '%';

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $like
    )
);
