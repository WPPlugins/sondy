<?php
/**
 * Remove Sondy options and cached API responses when the plugin is deleted.
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$powr_dir_options = [
    'powr_api_base_url',
    'powr_api_token',
    'powr_detail_page_id',
    'powr_location_listing_page_id',
    'powr_small_practice_mode',
    'powr_provider_simplify_max',
    'powr_location_simplify_max',
    'powr_dir_rules_version',
    'powr_dir_installed_version',
    'powr_dir_service_links',
];

foreach ($powr_dir_options as $powr_dir_option) {
    delete_option($powr_dir_option);
}

// Cached API responses are stored as transients named powr_api_{md5}.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like('_transient_powr_api_') . '%',
        $wpdb->esc_like('_transient_timeout_powr_api_') . '%'
    )
);
