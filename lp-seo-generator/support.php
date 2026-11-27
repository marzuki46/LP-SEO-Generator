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
    $suffix = $market !== '' ? ' di ' . $market : '';
    return [
        ['funnel' => 'tofu', 'keyword' => 'cara memilih ' . $keyword . $suffix, 'title' => 'Cara Memilih ' . ucfirst($keyword) . $suffix],
        ['funnel' => 'mofu', 'keyword' => 'perbandingan ' . $keyword . $suffix, 'title' => 'Perbandingan Pilihan ' . ucfirst($keyword) . $suffix],
        ['funnel' => 'bofu', 'keyword' => $keyword . $suffix . ' – penawaran', 'title' => 'Penawaran ' . ucfirst($keyword) . $suffix],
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
function lpseo_support_render(array $article, $brand_url, $brand) {
    $html = "<!-- wp:html -->\n";
    $html .= '<p>' . esc_html($article['intro']) . '</p>' . "\n";
    if ($brand !== '' && is_string($brand_url) && $brand_url !== '') {
        $html .= '<p>' . esc_html__('Artikel ini disiapkan oleh ', 'lp-seo-generator') .
            '<a href="' . esc_url($brand_url) . '">' . esc_html($brand) . '</a>.</p>' . "\n";
    }
    foreach ($article['sections'] as $section) {
        $html .= '<h2>' . esc_html($section['heading']) . '</h2>' . "\n";
        foreach ($section['paragraphs'] as $paragraph) {
            $html .= '<p>' . esc_html($paragraph) . '</p>' . "\n";
        }
    }
    $html .= '<h2>' . esc_html('Kesimpulan') . '</h2><p>' . esc_html($article['conclusion']) . '</p>' . "\n";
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
    ];
    $prompt = 'Write one support article for the approved landing page. Return only a JSON object with ' .
        'title, intro (string), sections (array of {heading, paragraphs[]}), conclusion (string). ' .
        'Use the requested language and funnel. Do not invent prices, testimonials, certifications, addresses, ' .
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
    $brand_url = ($brief['brand_link'] ?? 'landing') === 'root' ? home_url('/') : get_permalink($lp_id);
    $content = lpseo_support_render($article, $brand_url, $brand);
    $post_id = wp_insert_post(wp_slash([
        'post_type' => 'page', 'post_status' => 'draft', 'post_parent' => (int) $lp_id,
        'post_title' => $article['title'], 'post_content' => $content,
    ]), true);
    if (is_wp_error($post_id)) {
        return $post_id;
    }
    update_post_meta($post_id, '_lpseo_support_topic', [
        'funnel' => $context['funnel'], 'keyword' => $context['target_keyword'], 'lp_post_id' => (int) $lp_id,
    ]);
    return (int) $post_id;
}

/** Validate AI-generated topic list. */
function lpseo_topics_validate($document) {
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
        $clean[] = [
            'funnel' => $funnel, 'title' => sanitize_text_field($title),
            'keyword' => sanitize_text_field($keyword),
            'angle' => isset($topic['angle']) && is_string($topic['angle']) ? sanitize_textarea_field($topic['angle']) : '',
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
    ];
    $prompt = 'Propose 3-6 SEO support topics tightly related to this landing page: one TOFU (informational), ' .
        'one or more MOFU (comparison/evaluation), one BOFU (quote/offer). Return only a JSON object ' .
        'with topics: [{funnel:"tofu|mofu|bofu", keyword, title, angle}]. Use the requested language. ' .
        'Match the LP market and intent; do not duplicate the LP keyword exactly, do not invent prices, ' .
        'testimonials, certifications, or results. Plain text only. ' . wp_json_encode($context);
    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return $answer;
    }
    $document = lpseo_decode_json_object($answer);
    if (is_wp_error($document)) {
        return $document;
    }
    return lpseo_topics_validate($document);
}

/** Register admin actions. */
function lpseo_support_hook() {
    add_action('admin_post_lpseo_support_draft', 'lpseo_support_draft_action');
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
