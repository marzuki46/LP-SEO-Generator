<?php
/**
 * GitHub-hosted update checker for LP SEO Generator.
 *
 * Reads a signed-by-HTTPS `version.json` manifest from the plugin's own GitHub
 * repository and exposes WordPress' one-click "Update" button in
 * wp-admin/plugins.php. No credentials are stored in the plugin; an optional
 * `LPSEO_GITHUB_TOKEN` (env or constant) can be supplied for private repos.
 *
 * Package must be a release ZIP whose single root folder is `lp-seo-generator/`.
 */
defined('ABSPATH') || exit;

/** GitHub `owner/repo`. */
if (!defined('LPSEO_GITHUB_REPO')) {
    define('LPSEO_GITHUB_REPO', 'marzuki46/LP-SEO-Generator');
}
/** Default branch. */
if (!defined('LPSEO_GITHUB_BRANCH')) {
    define('LPSEO_GITHUB_BRANCH', 'main');
}
/** Plugin slug for the WP updater. */
if (!defined('LPSEO_PLUGIN_SLUG')) {
    define('LPSEO_PLUGIN_SLUG', 'lp-seo-generator');
}

/** Built-in manifest URL (GitHub Contents API). */
function lpseo_update_manifest_url() {
    return 'https://api.github.com/repos/' . LPSEO_GITHUB_REPO . '/contents/version.json?ref=' . rawurlencode(LPSEO_GITHUB_BRANCH);
}
/** Secondary mirrors (raw HEAD + raw + CDN). */
function lpseo_update_manifest_mirrors() {
    return [
        lpseo_update_manifest_url(),
        'https://github.com/' . LPSEO_GITHUB_REPO . '/raw/HEAD/version.json',
        'https://raw.githubusercontent.com/' . LPSEO_GITHUB_REPO . '/' . LPSEO_GITHUB_BRANCH . '/version.json',
        'https://cdn.jsdelivr.net/gh/' . LPSEO_GITHUB_REPO . '@' . LPSEO_GITHUB_BRANCH . '/version.json',
    ];
}

/** Optional GitHub token for private repos. Never logged/echoed. */
function lpseo_github_token() {
    if (defined('LPSEO_GITHUB_TOKEN') && constant('LPSEO_GITHUB_TOKEN') !== '') {
        return (string) constant('LPSEO_GITHUB_TOKEN');
    }
    $env = getenv('LPSEO_GITHUB_TOKEN');
    return is_string($env) && $env !== '' ? $env : '';
}

/** Normalize + validate a manifest payload. Returns [] if invalid. */
function lpseo_sanitize_update_manifest($data) {
    if (!is_array($data)) {
        return [];
    }
    $version = isset($data['version']) ? sanitize_text_field((string) $data['version']) : '';
    if ($version === '' || !preg_match('/^\d+\.\d+\.\d+$/', $version)) {
        return [];
    }
    $package = isset($data['package']) ? esc_url_raw((string) $data['package']) : '';
    if ($package === '' || strpos($package, 'https://') !== 0) {
        return [];
    }
    return [
        'version' => $version,
        'package' => $package,
        'homepage' => isset($data['homepage']) ? esc_url_raw((string) $data['homepage']) : 'https://github.com/' . LPSEO_GITHUB_REPO,
        'requires' => isset($data['requires']) ? sanitize_text_field((string) $data['requires']) : '5.6',
        'requires_php' => isset($data['requires_php']) ? sanitize_text_field((string) $data['requires_php']) : '7.4',
        'tested' => isset($data['tested']) ? sanitize_text_field((string) $data['tested']) : '',
        'changelog' => isset($data['changelog']) ? wp_kses_post((string) $data['changelog']) : '',
    ];
}

/** Fetch + parse one manifest mirror. */
function lpseo_fetch_update_manifest($url) {
    $args = [
        'timeout' => 15,
        'redirection' => 2,
        'headers' => ['Accept' => 'application/json', 'Cache-Control' => 'no-cache, no-store, must-revalidate', 'Pragma' => 'no-cache'],
    ];
    $token = lpseo_github_token();
    if ($token !== '') {
        $args['headers']['Authorization'] = 'Bearer ' . $token;
    }
    $response = wp_safe_remote_get(add_query_arg('t', time(), $url), $args);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return [];
    }
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    // GitHub Contents API returns base64 content.
    if (is_array($data) && isset($data['content'], $data['encoding']) && strtolower((string) $data['encoding']) === 'base64') {
        $decoded = base64_decode(preg_replace('/\s+/', '', (string) $data['content']), true);
        if ($decoded !== false) {
            $data = json_decode($decoded, true);
        }
    }
    return lpseo_sanitize_update_manifest(is_array($data) ? $data : []);
}

/** Get the update manifest, cached for 15 minutes. */
function lpseo_update_manifest($force = false) {
    if (!$force) {
        $cached = get_site_transient('lpseo_update_manifest');
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }
    }
    $manifest = [];
    foreach (lpseo_update_manifest_mirrors() as $url) {
        $manifest = lpseo_fetch_update_manifest($url);
        if (!empty($manifest['version'])) {
            break;
        }
    }
    if (empty($manifest['version'])) {
        set_site_transient('lpseo_update_manifest', [], 5 * MINUTE_IN_SECONDS);
        return [];
    }
    set_site_transient('lpseo_update_manifest', $manifest, 15 * MINUTE_IN_SECONDS);
    return $manifest;
}

/** Register update hooks. */
function lpseo_update_hook() {
    add_filter('pre_set_site_transient_update_plugins', 'lpseo_inject_update');
    add_filter('site_transient_update_plugins', 'lpseo_inject_update');
    add_filter('plugins_api', 'lpseo_plugin_information', 20, 3);
    add_filter('plugin_action_links_' . plugin_basename(LPSEO_PLUGIN_FILE), 'lpseo_update_action_links');
    add_action('admin_post_lpseo_check_update', 'lpseo_check_update_now');
    add_action('upgrader_process_complete', 'lpseo_clear_update_cache');
}
add_action('init', 'lpseo_update_hook');

/** Inject our update into the plugin update transient -> one-click "Update". */
function lpseo_inject_update($transient) {
    if (!is_object($transient)) {
        return $transient;
    }
    if (!isset($transient->response) || !is_array($transient->response)) {
        $transient->response = [];
    }
    $manifest = lpseo_update_manifest();
    if (empty($manifest['version']) || !version_compare($manifest['version'], LPSEO_VERSION, '>')) {
        return $transient;
    }
    $plugin = plugin_basename(LPSEO_PLUGIN_FILE);
    if (isset($transient->no_update) && is_array($transient->no_update)) {
        unset($transient->no_update[$plugin]);
    }
    $transient->response[$plugin] = (object) [
        'id' => $plugin,
        'slug' => LPSEO_PLUGIN_SLUG,
        'plugin' => $plugin,
        'new_version' => $manifest['version'],
        'url' => $manifest['homepage'],
        'package' => $manifest['package'],
        'requires' => $manifest['requires'],
        'requires_php' => $manifest['requires_php'],
        'tested' => $manifest['tested'],
        'icons' => [],
        'banners' => [],
    ];
    return $transient;
}

/** "View details" popup. */
function lpseo_plugin_information($result, $action, $args) {
    if ($action !== 'plugin_information' || !is_object($args) || (string) ($args->slug ?? '') !== LPSEO_PLUGIN_SLUG) {
        return $result;
    }
    $manifest = lpseo_update_manifest();
    if (empty($manifest['version'])) {
        return $result;
    }
    return (object) [
        'name' => 'LP SEO Generator',
        'slug' => LPSEO_PLUGIN_SLUG,
        'version' => $manifest['version'],
        'requires' => $manifest['requires'],
        'requires_php' => $manifest['requires_php'],
        'tested' => $manifest['tested'],
        'homepage' => $manifest['homepage'],
        'download_link' => $manifest['package'],
        'sections' => [
            'description' => __('Generate dan review landing page jasa/produk lokal dengan AI, SEO, approval, dan SEO silo.', 'lp-seo-generator'),
            'changelog' => $manifest['changelog'],
        ],
    ];
}

/** Add "Cek update" action link. */
function lpseo_update_action_links($links) {
    $plugin = plugin_basename(LPSEO_PLUGIN_FILE);
    $url = wp_nonce_url(admin_url('admin-post.php?action=lpseo_check_update'), 'lpseo_check_update_' . $plugin);
    $links['lpseo_check_update'] = '<a href="' . esc_url($url) . '">' . esc_html__('Cek update', 'lp-seo-generator') . '</a>';
    return $links;
}

/** Forced update check then redirect back to Plugins. */
function lpseo_check_update_now() {
    if (!current_user_can('update_plugins')) {
        wp_die(esc_html__('Akses ditolak.', 'lp-seo-generator'), '', ['response' => 403]);
    }
    check_admin_referer('lpseo_check_update_' . plugin_basename(LPSEO_PLUGIN_FILE));
    lpseo_clear_update_cache();
    wp_safe_redirect(admin_url('plugins.php'));
    exit;
}

/** Clear cached update info. */
function lpseo_clear_update_cache() {
    delete_site_transient('lpseo_update_manifest');
    delete_site_transient('update_plugins');
    if (function_exists('wp_clean_plugins_cache')) {
        wp_clean_plugins_cache();
    }
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }
    if (function_exists('lpseo_queue_cleanup')) {
        lpseo_queue_cleanup();
    }
}

register_activation_hook(LPSEO_PLUGIN_FILE, 'lpseo_clear_update_cache');
