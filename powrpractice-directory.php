<?php
/**
 * Plugin Name:       Sondy
 * Description:       Sondy provider and location directory shortcodes, powered by the Sondy API.
 * Version:           1.10.6
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sondy
 * Text Domain:       sondy
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('POWR_DIR_VERSION', '1.10.6');
define('POWR_DIR_FILE', __FILE__);
define('POWR_DIR_PATH', plugin_dir_path(__FILE__));
define('POWR_DIR_URL', plugin_dir_url(__FILE__));

/**
 * Cache-bust version from the asset file's last-modified time on disk.
 */
function powr_dir_asset_version(string $relative_path): string
{
    $path = POWR_DIR_PATH . $relative_path;

    return file_exists($path) ? (string) filemtime($path) : POWR_DIR_VERSION;
}

require_once POWR_DIR_PATH . 'includes/class-phone.php';
require_once POWR_DIR_PATH . 'includes/class-video.php';
require_once POWR_DIR_PATH . 'includes/class-schema.php';
require_once POWR_DIR_PATH . 'includes/class-api-client.php';
require_once POWR_DIR_PATH . 'includes/class-settings-page.php';
require_once POWR_DIR_PATH . 'includes/class-rewrites.php';
require_once POWR_DIR_PATH . 'includes/class-seo.php';
require_once POWR_DIR_PATH . 'includes/class-directory-html.php';
require_once POWR_DIR_PATH . 'includes/class-shortcodes.php';

/**
 * Activation: ensure option keys exist without autoload so the token
 * is not loaded on every front-end request; register + flush rewrites.
 */
function powr_dir_activate(): void
{
    if (false === get_option('powr_api_base_url', false)) {
        add_option('powr_api_base_url', '', '', 'no');
    }
    if (false === get_option('powr_api_token', false)) {
        add_option('powr_api_token', '', '', 'no');
    }
    if (false === get_option('powr_detail_page_id', false)) {
        add_option('powr_detail_page_id', 0, '', 'no');
    }
    if (false === get_option('powr_location_listing_page_id', false)) {
        add_option('powr_location_listing_page_id', 0, '', 'no');
    }
    if (false === get_option('powr_small_practice_mode', false)) {
        add_option('powr_small_practice_mode', 0, '', 'no');
    }
    if (false === get_option('powr_provider_simplify_max', false)) {
        add_option('powr_provider_simplify_max', 3, '', 'no');
    }
    if (false === get_option('powr_location_simplify_max', false)) {
        add_option('powr_location_simplify_max', 3, '', 'no');
    }
    if (false === get_option('powr_cdn_headshots_enabled', false)) {
        add_option('powr_cdn_headshots_enabled', 0, '', 'no');
    }

    Powr_Dir_Rewrites::flush_rules();
}
register_activation_hook(__FILE__, 'powr_dir_activate');

/**
 * Deactivation: drop custom rewrite rules from the site.
 */
function powr_dir_deactivate(): void
{
    flush_rewrite_rules(false);
}
register_deactivation_hook(__FILE__, 'powr_dir_deactivate');

/**
 * After an SVN/auto update, clear cached API responses and any object
 * cache so sites start serving the new code's output immediately instead
 * of stale data left over from before the update.
 */
function powr_dir_maybe_clear_cache_after_update(): void
{
    if (get_option('powr_dir_installed_version') === POWR_DIR_VERSION) {
        return;
    }

    Powr_Dir_Api_Client::clear_cache();

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }

    update_option('powr_dir_installed_version', POWR_DIR_VERSION, false);
}

add_action('plugins_loaded', static function (): void {
    Powr_Dir_Settings_Page::init();
    Powr_Dir_Rewrites::init();
    Powr_Dir_Seo::init();
    Powr_Dir_Schema::init();
    Powr_Dir_Shortcodes::init();
    powr_dir_maybe_clear_cache_after_update();
});
