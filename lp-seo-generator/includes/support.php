<?php
/**
 * AI-written support articles (content support) for an approved LP.
 * Draft child pages; gated by `lpseo_can_generate_support()` at enqueue,
 * start and save. Nothing is published here.
 */
defined('ABSPATH') || exit;

/** Topic plan TOFU / MOFU / BOFU for one LP. */
function lpseo_support_topics(array $brief, $post_id = 0) {
    if ($post_id) {
        $saved = get_post_meta((int) $post_id, '_lpseo_topics', true);
        if (is_array($saved) && $saved) {
            return $saved;
        }
    }
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($brief['keyword'] ?? '') !== '' ? $str($brief['keyword'] ?? '') : 'layanan lokal';
    $market = $str($brief['market'] ?? '');
    $has_market = $market !== '' && stripos($keyword, $market) !== false;
    $suffix = ($market !== '' && !$has_market) ? ' di ' . $market : '';
    $tofu = 'cara memilih ' . $keyword . $suffix;
    $mofu = 'perbandingan ' . $keyword . $suffix;
    $bofu = $keyword . $suffix . ' penawaran';
    $title_case = static function ($value) {
        return str_replace([' Di ', ' Yang ', ' Untuk '], [' di ', ' yang ', ' untuk '], ucwords($value));
    };
    return [
        ['funnel' => 'tofu', 'keyword' => $tofu, 'title' => $title_case($tofu)],
        ['funnel' => 'mofu', 'keyword' => $mofu, 'title' => $title_case(str_replace('perbandingan ', 'perbandingan pilihan ', $mofu))],
        ['funnel' => 'bofu', 'keyword' => $bofu, 'title' => $title_case($bofu)],
    ];
}

/** Validate structured AI article output. */
function lpseo_support_validate($document, $title) {
    if (!is_array($document) || json_last_error() !== JSON_ERROR_NONE) {
        return new WP_Error('format', 'Respons artikel bukan JSON valid.');
    }
    if (array_key_exists('schema_version', $document) && (int) $document['schema_version'] !== 1) {
        return new WP_Error('format', 'schema_version artikel tidak didukung.');
    }
    $intro = $document['intro'] ?? '';
    $sections = $document['sections'] ?? null;
    $conclusion = $document['conclusion'] ?? '';
    if (!is_string($intro) || trim($intro) === '' || !is_array($sections) || !$sections ||
        !is_string($conclusion) || trim($conclusion) === '') {
        return new WP_Error('format', 'Artikel belum lengkap (intro, sections, conclusion).');
    }
    $clean = ['title' => is_string($document['title'] ?? null) && trim($document['title']) !== ''
        ? trim($document['title']) : $title, 'intro' => trim($intro), 'sections' => [], 'conclusion' => trim($conclusion)];
    foreach ($sections as $section) {
        if (!is_array($section)) {
            return new WP_Error('format', 'Bagian artikel tidak valid.');
        }
        $heading = $section['heading'] ?? '';
        $paragraphs = $section['paragraphs'] ?? null;
        if (!is_string($heading) || trim($heading) === '' || !is_array($paragraphs) || !$paragraphs) {
            return new WP_Error('format', 'Bagian artikel tidak lengkap.');
        }
        $body = [];
        foreach ($paragraphs as $paragraph) {
            if (!is_string($paragraph) || trim($paragraph) === '') {
                return new WP_Error('format', 'Paragraf artikel tidak valid.');
            }
            $body[] = trim($paragraph);
        }
        $clean['sections'][] = ['heading' => trim($heading), 'paragraphs' => $body];
    }
    return $clean;
}

/** Render safe HTML with one brand link in the opening paragraph. */
function lpseo_support_render(array $article, $brand_url, $brand, $lp_url = '', $lp_keyword = '', array $terms = [], $anchor_index = 0) {
    $html = "<!-- wp:html -->\n";
    $html .= '<p>' . esc_html($article['intro']) . '</p>' . "\n";
    // Exactly one contextual link using the LP target keyword as anchor.
    if ($lp_keyword !== '' && $lp_url !== '') {
        $anchor = class_exists('LPSEO\\Support\\SupportService')
            ? \LPSEO\Support\SupportService::anchor($lp_keyword, $brand, $anchor_index) : $lp_keyword;
        $lead_ins = [
            'Lihat panduan lengkap: ', 'Pelajari detail penawaran: ', 'Rincian layanan: ', 'Informasi lebih lanjut: ',
        ];
        $lead = $lead_ins[abs((int) $anchor_index) % count($lead_ins)];
        $html .= '<p>' . esc_html__($lead, 'lp-seo-generator') .
            '<a href="' . esc_url($lp_url) . '">' . esc_html($anchor) . '</a>.</p>' . "\n";
    }
    // Support content is contextual to the LP. Never fall back to the root domain.
    $brand_destination = $lp_url !== '' ? $lp_url : (is_string($brand_url) ? $brand_url : '');
    if ($brand !== '' && $brand_destination !== '') {
        $html .= '<p>' . esc_html__('Artikel ini disiapkan oleh ', 'lp-seo-generator') .
            '<a href="' . esc_url($brand_destination) . '">' . esc_html($brand) . '</a>.</p>' . "\n";
    }
    foreach ($article['sections'] as $section) {
        $html .= '<h2>' . esc_html($section['heading']) . '</h2>' . "\n";
        foreach ($section['paragraphs'] as $paragraph) {
            $html .= '<p>' . esc_html($paragraph) . '</p>' . "\n";
        }
    }
    $html .= '<h2>' . esc_html('Kesimpulan') . '</h2><p>' . esc_html($article['conclusion']) . '</p>' . "\n";
    $related = array_values(array_filter(array_merge(
        isset($terms['entities']) && is_array($terms['entities']) ? $terms['entities'] : [],
        isset($terms['semantic']) && is_array($terms['semantic']) ? $terms['semantic'] : []
    ), static function ($term) { return is_string($term) && trim($term) !== ''; }));
    if ($related) {
        $areas = array_slice(array_values(array_unique($related)), 0, 6);
        $html .= '<h2>' . esc_html('Cakupan layanan') . '</h2><p>' .
            esc_html(sprintf(
                'Panduan ini dipakai untuk kebutuhan di %s. Lingkup penawaran dan detail pemesanan tersedia pada halaman utama layanan.',
                implode(', ', $areas)
            )) . '</p>' . "\n";
    }
    $html .= '<!-- /wp:html -->';
    return $html;
}

/**
 * Create one AI-written support draft as a child page of the LP.
 *
 * @return int|WP_Error Post ID or error.
 */
function lpseo_generate_support_article($lp_id, array $brief, array $settings, array $topic) {
    if (!lpseo_can_generate_support($lp_id)) {
        return new WP_Error('lp_not_approved', 'LP belum terbit dengan versi yang disetujui.');
    }
    $config = lpseo_ai_provider($brief, $settings);
    if (is_wp_error($config)) {
        return $config;
    }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $brand = lpseo_brand($brief, $settings);
    $terms = lpseo_term_sets($brief, $settings);
    $context = [
        'schema_version' => 1,
        'title' => isset($topic['title']) && is_string($topic['title']) ? $topic['title'] : '',
        'funnel' => isset($topic['funnel']) && is_string($topic['funnel']) ? $topic['funnel'] : 'mofu',
        'target_keyword' => isset($topic['keyword']) && is_string($topic['keyword']) ? $topic['keyword'] : '',
        'language' => $language,
        'parent_lp_title' => get_the_title($lp_id),
        'brand' => $brand,
        'offer_facts' => isset($brief['offer']) && is_string($brief['offer']) ? $brief['offer'] : '',
        'market' => isset($brief['market']) && is_string($brief['market']) ? $brief['market'] : '',
        'semantic_keywords' => $terms['semantic'],
        'entities' => $terms['entities'],
        'lp_outline' => lpseo_parse_terms($brief['lp_outline'] ?? '') ?: lpseo_keyword_intel($brief, $settings)['lp_outline'],
        'support_outline' => lpseo_parse_terms($brief['support_outline'] ?? '') ?: lpseo_keyword_intel($brief, $settings)['support_outline'],
    ];
    $prompt = 'Write one support article for the approved landing page. Return only a JSON object with ' .
        'title, intro (string), sections (array of {heading, paragraphs[]}), conclusion (string). ' .
        'Plan the article from the supplied support_outline and the topic keyword first, then perfect the copy. ' .
        'Use the requested language and funnel. Include every supplied semantic keyword and entity at least once ' .
        'in the article, naturally and only where factually supported. ' .
        'Do not invent prices, testimonials, certifications, addresses, ' .
        'contact details, or results. Do not add a brand link; the plugin inserts exactly one editorial brand link. ' .
        'Use plain text only. ' . wp_json_encode($context);
    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return $answer;
    }
    $document = lpseo_decode_json_object($answer);
    if (is_wp_error($document)) {
        return $document;
    }
    $article = lpseo_support_validate($document, $context['title']);
    if (is_wp_error($article)) {
        return $article;
    }
    if (!lpseo_can_generate_support($lp_id)) {
        return new WP_Error('lp_not_approved', 'Approval berubah saat artikel dibuat.');
    }
    // Support content is contextual to the LP. Never use the root domain.
    $brand_url = get_permalink($lp_id);
    $existing_support = get_posts([
        'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
        'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => (int) $lp_id, 'compare' => '=', 'type' => 'NUMERIC']],
        'suppress_filters' => true,
    ]);
    $anchor_index = count((array) $existing_support);
    $content = lpseo_support_render($article, $brand_url, $brand, get_permalink((int) $lp_id), (string) ($brief['keyword'] ?? ''), $terms, $anchor_index);
    // Support articles are WordPress Posts, not Pages; the LP remains the Page/SILO head.
    $post_id = wp_insert_post(wp_slash([
        'post_type' => 'post', 'post_status' => 'draft',
        'post_title' => $article['title'], 'post_content' => $content,
    ]), true);
    if (is_wp_error($post_id)) {
        return $post_id;
    }
    update_post_meta($post_id, '_lpseo_support_topic', [
        'funnel' => $context['funnel'], 'keyword' => $context['target_keyword'], 'lp_post_id' => (int) $lp_id,
    ]);
    update_post_meta($post_id, '_lpseo_lp_post_id', (int) $lp_id);
    // New SILO rewrite rule must be available immediately.
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }
    return (int) $post_id;
}

/** Validate AI-generated topic list. */
function lpseo_topics_validate($document, $primary = '') {
    if (!is_array($document)) {
        return new WP_Error('format', 'Respons topik bukan JSON objek.');
    }
    $topics = $document['topics'] ?? null;
    if (!is_array($topics) || !$topics) {
        return new WP_Error('format', 'Respons topik kosong.');
    }
    $clean = [];
    foreach ($topics as $topic) {
        if (!is_array($topic)) {
            continue;
        }
        $funnel = isset($topic['funnel']) && is_string($topic['funnel']) ? strtolower(trim($topic['funnel'])) : '';
        if (!in_array($funnel, ['tofu', 'mofu', 'bofu'], true)) {
            continue;
        }
        $title = isset($topic['title']) && is_string($topic['title']) ? trim($topic['title']) : '';
        $keyword = isset($topic['keyword']) && is_string($topic['keyword']) ? trim($topic['keyword']) : '';
        if ($title === '' || $keyword === '') {
            continue;
        }
        $normalize = static function ($value) {
            return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($value)));
        };
        $normalized_keyword = $normalize($keyword);
        $normalized_primary = $normalize((string) $primary);
        if ($normalized_keyword === '' || ($normalized_primary !== '' && $normalized_keyword === $normalized_primary)) {
            continue;
        }
        $duplicate = false;
        foreach ($clean as $existing) {
            if ($normalize($existing['keyword']) === $normalized_keyword) {
                $duplicate = true;
                break;
            }
        }
        if ($duplicate) {
            continue;
        }
        $clean[] = [
            'funnel' => $funnel, 'title' => sanitize_text_field($title),
            'keyword' => sanitize_text_field($keyword),
            'angle' => isset($topic['angle']) && is_string($topic['angle']) ? sanitize_textarea_field($topic['angle']) : '',
            'source' => 'ai', 'status' => 'idea',
        ];
    }
    if (!$clean) {
        return new WP_Error('format', 'Tidak ada topik valid dari AI.');
    }
    return $clean;
}

/** Ask AI for topics related to the LP, then save them for review. */
function lpseo_generate_topics($lp_id, array $brief, array $settings) {
    $config = lpseo_ai_provider($brief, $settings);
    if (is_wp_error($config)) {
        return $config;
    }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $context = [
        'schema_version' => 1,
        'lp_title' => function_exists('get_the_title') ? get_the_title((int) $lp_id) : '',
        'target_keyword' => isset($brief['keyword']) && is_string($brief['keyword']) ? $brief['keyword'] : '',
        'market' => isset($brief['market']) && is_string($brief['market']) ? $brief['market'] : '',
        'language' => $language,
        'brand' => lpseo_brand($brief, $settings),
        'offer_facts' => isset($brief['offer']) && is_string($brief['offer']) ? $brief['offer'] : '',
        'semantic_keywords' => lpseo_term_sets($brief, $settings)['semantic'],
        'entities' => lpseo_term_sets($brief, $settings)['entities'],
        'support_outline' => lpseo_parse_terms($brief['support_outline'] ?? '') ?: lpseo_keyword_intel($brief, $settings)['support_outline'],
    ];
    $prompt = 'You are planning a content SILO around this landing page. The LP target keyword is the SILO head. ' .
        'Propose 3-6 distinct support topic ideas: TOFU (informational), MOFU (comparison/evaluation), BOFU (quote/offer). ' .
        'Return only a JSON object with topics: [{funnel:"tofu|mofu|bofu", keyword, title, angle}]. ' .
        'Rules: NEVER reuse or paraphrase the LP target keyword as a topic keyword — topics must be different ' .
        'semantic keywords in the same SILO. Follow the supplied support_outline first when present, then refine it. ' .
        'Use semantic variants and entities from the brief, market, offer ' .
        'and category facts. Each topic keyword must be unique and non-redundant. Do not invent prices, ' .
        'testimonials, certifications, addresses or results. Use the requested language; plain text only. ' . wp_json_encode($context);
    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return $answer;
    }
    $document = lpseo_decode_json_object($answer);
    if (is_wp_error($document)) {
        return $document;
    }
    $primary = isset($brief['keyword']) && is_string($brief['keyword']) ? $brief['keyword'] : '';
    $topics = lpseo_topics_validate($document, $primary);
    if (!is_wp_error($topics) && class_exists('LPSEO\\Support\\SupportService')) {
        foreach ($topics as &$topic) {
            $topic['title'] = \LPSEO\Support\SupportService::localAngle(
                (string) ($brief['market'] ?? ''), (string) ($topic['title'] ?? ''), $language);
            $topic['angle'] = \LPSEO\Support\SupportService::localAngle(
                (string) ($brief['market'] ?? ''), (string) ($topic['angle'] ?? ''), $language);
        }
        unset($topic);
    }
    return $topics;
}

/* --------------------------------------------------------------------------
 * SILO permalink for support Posts: /<lp-parent-chain>/<post-slug>/
 * Posts stay Posts in WP, but their public URL follows the LP hierarchy.
 * ------------------------------------------------------------------------ */

/** Base path of an LP (e.g. jasa/website/solo). */
function lpseo_support_base($lp_id) {
    if (function_exists('get_page_uri')) {
        $path = get_page_uri((int) $lp_id);
        return is_string($path) ? trim($path, '/') : '';
    }
    return '';
}

/** Register our two query vars. */
function lpseo_support_query_vars($vars) {
    $vars[] = 'lpseo_support_slug';
    $vars[] = 'lpseo_lp_id';
    return $vars;
}
add_filter('query_vars', 'lpseo_support_query_vars');

/** Add rewrite rules for every support Post that has an LP parent. */
function lpseo_support_rewrites() {
    $posts = get_posts([
        'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1,
        'meta_key' => '_lpseo_lp_post_id', 'fields' => 'ids', 'suppress_filters' => true,
    ]);
    foreach ($posts as $post_id) {
        $lp_id = (int) get_post_meta((int) $post_id, '_lpseo_lp_post_id', true);
        $base = lpseo_support_base($lp_id);
        if ($base === '') {
            continue;
        }
        add_rewrite_rule(
            '^' . preg_quote($base, '/') . '/([^/]+)/?$',
            'index.php?lpseo_support_slug=$matches[1]&lpseo_lp_id=' . $lp_id,
            'top'
        );
    }
}
add_action('init', 'lpseo_support_rewrites', 5);

/** Make get_permalink()/post_type_link use the SILO URL. */
function lpseo_support_post_link($permalink, $post, $leavename = false) {
    if (is_object($post) && ($post->post_type ?? '') === 'post') {
        $lp_id = (int) get_post_meta((int) $post->ID, '_lpseo_lp_post_id', true);
        $base = $lp_id ? lpseo_support_base($lp_id) : '';
        if ($base !== '') {
            $slug = $leavename ? '%postname%' : $post->post_name;
            // If a real child Page occupies the same path, keep the native post URL.
            if (!$leavename && function_exists('get_page_by_path') && get_page_by_path($base . '/' . $slug, OBJECT, 'page')) {
                return $permalink;
            }
            return trailingslashit(home_url(user_trailingslashit($base . '/' . $slug)));
        }
    }
    return $permalink;
}
add_filter('post_type_link', 'lpseo_support_post_link', 10, 3);
// Built-in `post` post type uses `post_link`, not `post_type_link`.
add_filter('post_link', 'lpseo_support_post_link', 10, 3);

/** Resolve our rewrite vars to the actual support Post. */
function lpseo_support_pre_get_posts($query) {
    if (!($query instanceof WP_Query) || !$query->is_main_query() || is_admin()) {
        return;
    }
    $slug = isset($query->query_vars['lpseo_support_slug']) ? sanitize_title_for_query((string) $query->query_vars['lpseo_support_slug']) : '';
    $lp_id = isset($query->query_vars['lpseo_lp_id']) ? absint($query->query_vars['lpseo_lp_id']) : 0;
    if ($slug === '' || !$lp_id) {
        return;
    }
    $found = get_posts([
        'post_type' => 'post', 'post_status' => 'publish', 'name' => $slug, 'numberposts' => 1,
        'meta_key' => '_lpseo_lp_post_id', 'meta_value' => (string) $lp_id, 'suppress_filters' => true,
    ]);
    if ($found) {
        $query->set('p', (int) $found[0]->ID);
        $query->set('post_type', 'post');
        $query->set('name', '');
        $query->set('pagename', '');
        $query->set('lpseo_support_slug', '');
        $query->set('lpseo_lp_id', 0);
        // is_single()/is_home() are computed in parse_query(), before this hook.
        // Recompute and clear the blog flag so the theme renders the article.
        $query->parse_query();
        $query->is_home = false;
        $query->is_single = true;
        $query->is_singular = true;
    }
}
add_action('pre_get_posts', 'lpseo_support_pre_get_posts');

/** Schedule a support post according to Settings (posts per day). */
function lpseo_schedule_support_post($draft_id, $index) {
    $settings = lpseo_settings();
    if (empty($settings['schedule_enabled'])) {
        return false;
    }
    $per_day = min(4, max(1, absint($settings['posts_per_day'] ?? 1)));
    $day_offset = (int) floor((int) $index / $per_day);
    $slot = (int) $index % $per_day;
    $now = current_time('timestamp');
    $base = $now + ($day_offset * DAY_IN_SECONDS);
    $date = date('Y-m-d', $base) . ' ' . sprintf('%02d', 9 + ($slot * 3)) . ':00:00';
    $timestamp = strtotime($date);
    // Never schedule in the past — WordPress would publish immediately.
    if ($timestamp <= $now + 3600) {
        $timestamp += DAY_IN_SECONDS;
        $date = date('Y-m-d H:i:s', $timestamp);
    }
    update_post_meta((int) $draft_id, '_lpseo_scheduled_for', $date);
    $gmt_timestamp = strtotime((string) get_gmt_from_date($date));
    wp_schedule_single_event($gmt_timestamp, 'lpseo_publish_support', [(int) $draft_id]);
    return $date;
}

/** Publish a scheduled support post, rechecking LP approval first. */
function lpseo_publish_support_callback($draft_id) {
    $draft_id = (int) $draft_id;
    $post = get_post($draft_id);
    if (!$post || $post->post_type !== 'post' || $post->post_status === 'publish') {
        return;
    }
    $lp_id = (int) get_post_meta($draft_id, '_lpseo_lp_post_id', true);
    if ($lp_id && !lpseo_can_generate_support($lp_id)) {
        update_post_meta($draft_id, '_lpseo_schedule_blocked', gmdate('c'));
        return; // approval revoked/changed — keep as draft
    }
    wp_update_post(['ID' => $draft_id, 'post_status' => 'publish']);
    delete_post_meta($draft_id, '_lpseo_scheduled_for');
}
add_action('lpseo_publish_support', 'lpseo_publish_support_callback');

/** Register admin actions. */
function lpseo_support_hook() {
    add_action('admin_post_lpseo_support_draft', function () {
    if (function_exists('lpseo_raise_time_limit')) { lpseo_raise_time_limit(300); }
    lpseo_support_draft_action();
});
    add_action('admin_post_lpseo_topics', 'lpseo_topics_action');
}
add_action('init', 'lpseo_support_hook');

/** Admin action: create one support draft from the selected topic. */
function lpseo_support_draft_action() {
    $post = lpseo_action_page('support_draft');
    if (!lpseo_can_generate_support($post->ID)) {
        lpseo_return_to_editor($post, 'LP belum memenuhi syarat content support.');
    }
    $revision = lpseo_readiness($post->ID);
    if (!hash_equals($revision, lpseo_action_revision())) {
        lpseo_return_to_editor($post, 'Versi LP berubah. Buka ulang editor.');
    }
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $topics = lpseo_support_topics($brief, $post->ID);
    $index = isset($_GET['topic']) && is_scalar($_GET['topic']) ? absint($_GET['topic']) : 0;
    $topic = $topics[$index] ?? $topics[0];
    $draft = lpseo_generate_support_article($post->ID, $brief, lpseo_settings(), $topic);
    if (is_wp_error($draft)) {
        lpseo_return_to_editor($post, $draft->get_error_message());
    }
    lpseo_return_to_editor($post, 'Draf artikel support (' . $topic['funnel'] . ') dibuat di bawah LP ini.');
}

/** Admin action: generate related topics from the LP and store them. */
function lpseo_topics_action() {
    $post = lpseo_action_page('topics');
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    if (empty($brief['keyword'])) {
        lpseo_return_to_editor($post, 'Simpan keyword target LP terlebih dahulu.');
    }
    $topics = lpseo_generate_topics($post->ID, $brief, lpseo_settings());
    if (is_wp_error($topics)) {
        lpseo_return_to_editor($post, $topics->get_error_message());
    }
    update_post_meta($post->ID, '_lpseo_topics', $topics);
    lpseo_return_to_editor($post, count($topics) . ' topik terkait LP dibuat. Pilih topik lalu buat draf artikel.');
}
