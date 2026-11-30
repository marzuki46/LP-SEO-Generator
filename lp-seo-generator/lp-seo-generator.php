<?php
/**
 * Plugin Name: LP SEO Generator
 * Description: Generate and review landing pages for individual SEO silos.
 * Version: 0.4.28
 * Requires PHP: 7.4
 * Text Domain: lp-seo-generator
 */
defined('ABSPATH') || exit;

define('LPSEO_VERSION', '0.4.28');
define('LPSEO_PLUGIN_FILE', __FILE__);

/** WordPress' add_query_arg can emit `&amp;`; URLs used in redirects must stay raw. */
function lpseo_clean_url($url) {
    return str_replace(['&amp;', '&#038;'], '&', (string) $url);
}

/** AI calls can exceed the default 30s PHP limit. Raise it where supported. */
function lpseo_raise_time_limit($seconds = 300) {
    if (function_exists('set_time_limit')) {
        @set_time_limit((int) $seconds);
    }
}

require_once __DIR__ . '/categories.php';
require_once __DIR__ . '/generation.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/lp-dashboard.php';
require_once __DIR__ . '/media.php';
require_once __DIR__ . '/support.php';
require_once __DIR__ . '/inquiry.php';
require_once __DIR__ . '/wizard.php';
require_once __DIR__ . '/update.php';

/** Global settings, always an array. */
function lpseo_settings() {
    $settings = get_option('lpseo_settings', []);
    return is_array($settings) ? $settings : [];
}

add_action('init', static function () {
    load_plugin_textdomain('lp-seo-generator', false, dirname(plugin_basename(LPSEO_PLUGIN_FILE)) . '/languages');
});

// SILO rewrite rules for support Posts need a one-time flush on activation.
register_activation_hook(LPSEO_PLUGIN_FILE, static function () {
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules();
    }
    if (function_exists('lpseo_queue_cleanup')) {
        lpseo_queue_cleanup();
    }
});

/**
 * Effective brand name for a brief: explicit per-LP brand, else selected saved profile.
 * Field-level facts are never borrowed across brands/markets.
 */
function lpseo_brand($brief, $settings) {
    if (!is_array($brief) || !is_array($settings)) {
        return '';
    }
    $profile = isset($brief['brand_profile']) && is_string($brief['brand_profile']) ? $brief['brand_profile'] : '';
    $brands = isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : [];
    $custom = isset($brief['brand']) && is_string($brief['brand']) ? trim($brief['brand']) : '';
    $main = isset($settings['brand']) && is_string($settings['brand']) ? trim($settings['brand']) : '';
    if ($profile === '') {
        // Empty profile = brand set in main Settings; per-LP name only overrides when present.
        return $custom !== '' ? $custom : $main;
    }
    if (isset($brands[$profile]) && is_string($brands[$profile])) {
        return $brands[$profile];
    }
    return $main;
}

/**
 * Revision hash. Preserves the legacy v0.2.1 `lpseo_readiness()` algorithm:
 * PHP-serialize of title, content, slug, parent chain, excerpt, thumbnail,
 * full brief, effective brand and global brief; SHA-256. Any change to content,
 * title, canonical path, parent, brand, CTA, slug, featured image or brief
 * invalidates approval because the hash changes. Returns '' when not eligible.
 */
function lpseo_readiness($post_id) {
    $page = get_post($post_id);
    if (!$page || !is_object($page)) {
        return '';
    }
    $brief = get_post_meta($post_id, '_lpseo_brief', true);
    if (!is_array($brief)) {
        $brief = [];
    }
    $settings = lpseo_settings();
    $brand = lpseo_brand($brief, $settings);

    if ($page->post_type !== 'page' || empty($brief['keyword']) ||
        empty($brief['offer']) || $brand === '' || empty($page->post_title) ||
        trim(wp_strip_all_tags((string) $page->post_content)) === '' ||
        in_array($page->post_status, ['auto-draft', 'trash'], true)) {
        return '';
    }

    return hash('sha256', serialize([
        $page->post_title, $page->post_content, ($page->post_name ?: sanitize_title($page->post_title)),
        $page->post_parent, ($page->post_parent ? get_page_uri($page->post_parent) : ''), $page->post_excerpt,
        get_post_thumbnail_id($post_id), $brief, $brand, $settings['brief'] ?? '',
    ]));
}

/** CSP eligibility gate: published + approved + unchanged since review. */
function lpseo_can_generate_support($post_id) {
    $approval = get_post_meta($post_id, '_lpseo_approval', true);
    $revision = lpseo_readiness($post_id);
    return get_post_status($post_id) === 'publish' && $revision !== '' &&
        is_array($approval) && isset($approval['revision']) && is_string($approval['revision']) &&
        hash_equals($approval['revision'], $revision);
}

/** Is this a rendered LP page? */
function lpseo_is_lp() {
    if (!is_page()) {
        return false;
    }
    $brief = get_post_meta(get_queried_object_id(), '_lpseo_brief', true);
    return is_array($brief) && !empty($brief['keyword']);
}

add_filter('template_include', function ($template) {
    if (!lpseo_is_lp()) {
        return $template;
    }
    wp_enqueue_style('lpseo-page', plugins_url('page.css', __FILE__), [], LPSEO_VERSION);
    return __DIR__ . '/template.php';
}, 99);

/* --------------------------------------------------------------------------
 * SEO: single canonical source, SEO title + description, no duplicate output
 * when an active SEO plugin already handles metadata.
 * ------------------------------------------------------------------------ */

/** Known SEO plugins whose adapter should win to avoid duplicate metadata. */
function lpseo_seo_plugin_active() {
    if (!function_exists('is_plugin_active')) {
        if (defined('ABSPATH') && file_exists(ABSPATH . 'wp-admin/includes/plugin.php')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }
    if (!function_exists('is_plugin_active')) {
        return false;
    }
    $plugins = [
        'wordpress-seo/wp-seo.php',
        'wordpress-seo-premium/wp-seo-premium.php',
        'seo-by-rank-math/rank-math.php',
        'all-in-one-seo-pack/all_in_one_seo_pack.php',
        'all-in-one-seo-pack-pro/all_in_one_seo_pack.php',
        'aioseo/aioseo.php',
        'wp-seopress/seopress.php',
        'wp-seopress-pro/seopress-pro.php',
        'the-seo-framework/autodescription.php',
    ];
    foreach ($plugins as $plugin) {
        if (is_plugin_active($plugin)) {
            return true;
        }
    }
    return false;
}

/** Brief for current LP. */
function lpseo_current_brief() {
    $brief = get_post_meta(get_queried_object_id(), '_lpseo_brief', true);
    return is_array($brief) ? $brief : [];
}

/** Canonical URL: one source, current permalink. */
function lpseo_canonical() {
    $id = get_queried_object_id();
    $url = '';
    if (function_exists('wp_get_canonical_url')) {
        $url = wp_get_canonical_url($id);
    }
    if (!is_string($url) || $url === '') {
        $url = get_permalink($id);
    }
    return is_string($url) ? $url : '';
}

/** SEO title. */
function lpseo_seo_title_text($id) {
    $brief = get_post_meta($id, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    if (!empty($brief['seo_title']) && is_string($brief['seo_title'])) {
        return trim($brief['seo_title']);
    }
    $post = get_post($id);
    return $post && !empty($post->post_title) ? trim((string) $post->post_title) : '';
}

/** Meta description. */
function lpseo_seo_description_text($id) {
    $brief = get_post_meta($id, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    if (!empty($brief['seo_description']) && is_string($brief['seo_description'])) {
        return trim($brief['seo_description']);
    }
    $source = '';
    if (!empty($brief['offer']) && is_string($brief['offer'])) {
        $source = $brief['offer'];
    } elseif (function_exists('get_post_field')) {
        $source = (string) get_post_field('post_content', $id);
    }
    $text = trim(wp_strip_all_tags($source));
    if ($text === '') {
        return '';
    }
    if (function_exists('wp_trim_words')) {
        return wp_trim_words($text, 30, '…');
    }
    return mb_substr($text, 0, 155);
}

add_filter('pre_get_document_title', function ($title) {
    if (!lpseo_is_lp() || lpseo_seo_plugin_active()) {
        return $title;
    }
    $custom = lpseo_seo_title_text(get_queried_object_id());
    return $custom !== '' ? $custom : $title;
}, 99);

/** Extract FAQ pairs from generated HTML. */
function lpseo_faq_from_content($content) {
    $faq = [];
    if (!is_string($content) || !preg_match('/<section[^>]*id="lpseo-faq"[^>]*>(.*?)<\/section>/s', $content, $match)) {
        return $faq;
    }
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/s', $match[1], $headings);
    preg_match_all('/<p[^>]*>(.*?)<\/p>/s', $match[1], $paragraphs);
    $question = isset($headings[1][0]) ? trim(wp_strip_all_tags($headings[1][0])) : '';
    $answer = trim(implode(' ', array_map('wp_strip_all_tags', $paragraphs[1])));
    if ($question !== '' && $answer !== '') {
        $faq[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
    }
    return $faq;
}

/** Structured data (JSON-LD) for the LP. */
function lpseo_schema_graph($id, $canonical) {
    $brief = get_post_meta($id, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $post = get_post($id);
    $settings = lpseo_settings();
    $brand = lpseo_brand($brief, $settings);
    $name = $post ? (string) $post->post_title : '';
    $description = lpseo_seo_description_text($id);
    $image = has_post_thumbnail($id) ? get_the_post_thumbnail_url($id, 'full') : '';
    $phone = preg_replace('/\D+/', '', (string) ($brief['whatsapp_number'] ?? ''));

    $entity_type = ($brief['type'] ?? 'service') === 'service' ? 'LocalBusiness' : 'Product';
    $entity = [
        '@type' => $entity_type,
        '@id' => $canonical . '#entity',
        'name' => $brand !== '' ? $brand : $name,
        'description' => $description,
        'url' => $canonical,
    ];
    if ($image !== '') { $entity['image'] = $image; }
    if ($phone !== '') {
        if (strpos($phone, '0') === 0) { $phone = '62' . substr($phone, 1); }
        elseif (strpos($phone, '8') === 0) { $phone = '62' . $phone; }
        $entity['telephone'] = '+' . $phone;
    }
    if (!empty($brief['market'])) { $entity['areaServed'] = (string) $brief['market']; }

    $ancestors = array_reverse(get_ancestors($id, 'page'));
    $crumbs = [];
    $position = 1;
    foreach ($ancestors as $ancestor) {
        $crumbs[] = ['@type' => 'ListItem', 'position' => $position++, 'name' => get_the_title($ancestor), 'item' => get_permalink($ancestor)];
    }
    $crumbs[] = ['@type' => 'ListItem', 'position' => $position, 'name' => $name, 'item' => $canonical];

    $graph = [
        ['@type' => 'WebSite', '@id' => home_url('/') . '#website', 'name' => get_bloginfo('name'), 'url' => home_url('/')],
        ['@type' => 'WebPage', '@id' => $canonical . '#webpage', 'name' => $name,
            'description' => $description, 'url' => $canonical, 'isPartOf' => ['@id' => home_url('/') . '#website'],
            'primaryImageOfPage' => $image !== '' ? ['@type' => 'ImageObject', 'url' => $image] : null,
            'breadcrumb' => ['@id' => $canonical . '#breadcrumb']],
        $entity,
        ['@type' => 'BreadcrumbList', '@id' => $canonical . '#breadcrumb', 'itemListElement' => $crumbs],
    ];
    $faq = lpseo_faq_from_content($post ? (string) $post->post_content : '');
    if ($faq) {
        $graph[] = ['@type' => 'FAQPage', '@id' => $canonical . '#faq', 'mainEntity' => $faq];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

/** Output Open Graph / Twitter / JSON-LD when no SEO plugin handles it. */
function lpseo_output_meta_schema($canonical, $description) {
    $id = get_queried_object_id();
    $image = has_post_thumbnail($id) ? get_the_post_thumbnail_url($id, 'full') : '';
    $title = lpseo_seo_title_text($id);
    echo '<meta property="og:type" content="website" />' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '" />' . "\n";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '" />' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '" />' . "\n";
    if ($image !== '') {
        echo '<meta property="og:image" content="' . esc_url($image) . '" />' . "\n";
    }
    echo '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '" />' . "\n";
    $json = wp_json_encode(lpseo_schema_graph($id, $canonical), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (is_string($json)) {
        echo '<script type="application/ld+json">' . str_replace('</', '<\\/', $json) . '</script>' . "\n";
    }
}

add_action('wp_head', function () {
    if (!lpseo_is_lp() || lpseo_seo_plugin_active()) {
        return;
    }
    // Single canonical source: remove core canonical, emit ours once.
    remove_action('wp_head', 'rel_canonical');
    $canonical = lpseo_canonical();
    if ($canonical !== '') {
        echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
    }
    $description = lpseo_seo_description_text(get_queried_object_id());
    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
    }
    lpseo_output_meta_schema($canonical, $description);
}, 1);

/** Article/BlogPosting schema for support posts. */
add_action('wp_head', function () {
    if (!is_single() || lpseo_seo_plugin_active()) {
        return;
    }
    $post = get_queried_object();
    if (!($post instanceof WP_Post) || $post->post_type !== 'post') {
        return;
    }
    $lp_id = (int) get_post_meta($post->ID, '_lpseo_lp_post_id', true);
    if (!$lp_id) {
        return;
    }
    $lp = get_post($lp_id);
    $canonical = get_permalink($post->ID);
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => get_the_title($post->ID),
        'description' => lpseo_seo_description_text($post->ID),
        'datePublished' => get_the_date('c', $post->ID),
        'dateModified' => get_the_modified_date('c', $post->ID),
        'author' => ['@type' => 'Organization', 'name' => lpseo_brand(get_post_meta($lp_id, '_lpseo_brief', true) ?: [], lpseo_settings())],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
        'url' => $canonical,
    ];
    if (has_post_thumbnail($post->ID)) {
        $data['image'] = get_the_post_thumbnail_url($post->ID, 'full');
    }
    if ($lp) {
        $data['isPartOf'] = ['@type' => 'WebSite', 'name' => get_bloginfo('name'), 'url' => get_permalink($lp_id)];
    }
    $json = wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (is_string($json)) {
        echo '<script type="application/ld+json">' . str_replace('</', '<\\/', $json) . '</script>' . "\n";
    }
}, 2);
