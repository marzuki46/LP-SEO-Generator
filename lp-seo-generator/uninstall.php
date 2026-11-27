<?php
/**
 * Uninstall cleanup. LP data on WordPress Pages is preserved.
 *
 * Per project policy: deactivation/upgrade never deletes data; permanent
 * uninstall only removes plugin-owned option + transients. Posts, `_lpseo_brief`,
 * `_lpseo_approval`, `_lpseo_approval_log`, attachments are kept. A future
 * explicit "remove all data" option may delete them, but is not done here.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('lpseo_settings');
delete_site_transient('lpseo_update_manifest');
delete_site_transient('update_plugins');

// Per-user notice transients are time-limited; clear known pattern if API allows.
if (function_exists('wp_clean_plugins_cache')) {
    wp_clean_plugins_cache();
}
