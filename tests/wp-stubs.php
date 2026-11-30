<?php
/** Minimal WordPress substitutes for fast unit tests (no WP installation). */
define('ABSPATH', dirname(__DIR__));
if (!defined('OBJECT')) { define('OBJECT', 'OBJECT'); }
if (!defined('MINUTE_IN_SECONDS')) { define('MINUTE_IN_SECONDS', 60); }
if (!defined('DAY_IN_SECONDS')) { define('DAY_IN_SECONDS', 86400); }

class WP_Error
{
    public $code;
    public $message;

    public function __construct($code = '', $message = '')
    {
        $this->code = $code;
        $this->message = $message;
    }

    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}

function add_action(...$args) {}
function add_filter(...$args) {}
function register_activation_hook(...$args) {}
function do_action(...$args) {}
function apply_filters($tag, $value) { return $value; }
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function load_plugin_textdomain(...$args) {}

function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_http_validate_url($url) { return $url; }
function wp_date($format) { return gmdate($format); }
function wp_json_encode($value) { return json_encode($value); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code($response) { return $response['status'] ?? 0; }
function wp_remote_retrieve_body($response) { return $response['body'] ?? ''; }
function wp_safe_remote_get($url, $args = []) { return ['status' => 0, 'body' => '']; }
function wp_safe_remote_post($url, $args = []) { return $GLOBALS['lpseo_fake_response'] ?? ['status' => 0, 'body' => '']; }
function add_query_arg($args, $url = '') {
    $query = http_build_query($args);
    return $url . (strpos($url, '?') === false ? '?' : '&') . $query;
}
function trailingslashit($value) { return rtrim($value, '/') . '/'; }
function user_trailingslashit($value) { return trailingslashit($value); }
function home_url($path = '') { return 'https://example.test' . $path; }
function admin_url($path = '') { return 'https://example.test/wp-admin/' . $path; }
function esc_url($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_url_raw($value, $protocols = null) { return (string) $value; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_html__($value, $domain = null) { return esc_html($value); }
function __($value, $domain = null) { return $value; }
function wp_kses_post($value) { return (string) $value; }
function sanitize_text_field($value) { return trim((string) $value); }
function sanitize_textarea_field($value) { return trim((string) $value); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string) $value)); }
function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $value)), '-'); }
function sanitize_title_for_query($value) { return sanitize_title($value); }
function absint($value) { return abs((int) $value); }
function wp_strip_all_tags($value) { return strip_tags((string) $value); }
function wp_trim_words($text, $num_words = 55, $more = null) { return $text; }
function get_post_field($field, $post_id) {
    $post = get_post($post_id);
    return $post && isset($post->$field) ? $post->$field : '';
}
function get_option($key, $default = []) { return $GLOBALS['lpseo_options'][$key] ?? $default; }
function update_option($key, $value) { $GLOBALS['lpseo_options'][$key] = $value; return true; }
function get_post($id) { return $GLOBALS['lpseo_page'] ?? null; }
function get_post_status($id) { $post = get_post($id); return $post ? $post->post_status : false; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['lpseo_meta'][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['lpseo_meta'][$key] = $value; return true; }
function delete_post_meta($id, $key) { unset($GLOBALS['lpseo_meta'][$key]); return true; }
function get_post_thumbnail_id($id) { return 0; }
function get_page_uri($page) { return 'jasa/website'; }
function get_page_by_path($path, $output = OBJECT, $post_type = 'page') { return null; }
function get_the_title($id) { $post = get_post($id); return $post ? $post->post_title : ''; }
function get_permalink($id = 0) { return home_url('/contoh/'); }
function get_current_user_id() { return 1; }
function get_transient($key) { return $GLOBALS['lpseo_transients'][$key] ?? false; }
function set_transient($key, $value, $expiration = 0) { $GLOBALS['lpseo_transients'][$key] = $value; return true; }
function delete_transient($key) { unset($GLOBALS['lpseo_transients'][$key]); return true; }
function flush_rewrite_rules($hard = true) {}
function wp_nonce_url($url, $action = -1) { return $url; }
function wp_nonce_field($action = -1) { echo ''; }
function check_admin_referer($action = -1) { return true; }
function current_user_can($capability, $object_id = null) { return true; }
function wp_die($message = '', $title = '', $args = []) { throw new RuntimeException((string) $message); }
function wp_safe_redirect($url) {}
function wp_send_json_success($data = null) {}
function wp_send_json_error($data = null, $status_code = null) {}
function get_posts($args = []) { return []; }
function get_post_types($args = [], $output = 'names') { return ['page' => 'page', 'post' => 'post']; }
function selected($selected, $current = true, $echo = true) { return $selected === $current ? ' selected="selected"' : ''; }
function submit_button($text = 'Save Changes', $type = 'primary', $name = 'submit', $wrap = true) { echo ''; }
function settings_fields($group) { echo ''; }
function settings_errors() { echo ''; }
function add_meta_box(...$args) {}
function wp_enqueue_style(...$args) {}
function wp_enqueue_script(...$args) {}
function wp_localize_script(...$args) {}
function admin_url_placeholder() {}
function get_edit_post_link($id, $context = 'display') { return admin_url('post.php?post=' . (int) $id . '&action=edit'); }
function user_can($user, $capability, $object_id = null) { return true; }
function add_shortcode(...$args) {}
function register_post_type(...$args) {}
function wp_create_nonce($action) { return 'nonce'; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'nonce' ? 1 : false; }
function wp_hash($value) { return md5((string) $value); }
function sanitize_email($value) { $v = trim((string) $value); return strpos($v, '@') !== false ? strtolower($v) : ''; }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : false; }
function wp_mail($to, $subject, $message, $headers = []) { return true; }
function wp_delete_post($id, $force = false) { return true; }
function esc_js($value) { return str_replace(["\r", "\n", "'"], ['', '', "\\'"], (string) $value); }
function get_the_time($format, $post = null) { return gmdate('Y-m-d H:i'); }

