<?php
/**
 * Guided LP wizard: 4 short steps, minimal thinking for the user.
 * Step 1 data -> Step 2 generate LP -> Step 3 approve & topics -> Step 4 articles & done.
 */
defined('ABSPATH') || exit;

/** Fallback article copy when no AI provider is configured. */
function lpseo_support_local_article(array $brief, array $topic) {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($topic['keyword'] ?? '');
    $title = $str($topic['title'] ?? '') !== '' ? $str($topic['title'] ?? '') : $keyword;
    $market = $str($brief['market'] ?? '');
    $offer = $str($brief['offer'] ?? '');
    $brand = lpseo_brand($brief, lpseo_settings());
    $intro = $offer !== '' ? $offer : 'Panduan singkat seputar ' . $keyword . '.';
    if ($market !== '') {
        $intro .= ' Fokus area: ' . $market . '.';
    }
    return [
        'title' => $title,
        'intro' => $intro,
        'sections' => [
            ['heading' => 'Hal yang perlu diketahui', 'paragraphs' => [$intro]],
            ['heading' => 'Cara memilih', 'paragraphs' => ['Sesuaikan kebutuhan Anda dengan data yang tersedia di halaman utama.']],
        ],
        'conclusion' => 'Untuk penawaran dan detail lebih lanjut, silakan hubungi ' . ($brand !== '' ? $brand : 'kami') . '.',
    ];
}

/** Make support generation work without a provider. */
function lpseo_support_article_or_local($lp_id, array $brief, array $topic) {
    $result = lpseo_generate_support_article($lp_id, $brief, lpseo_settings(), $topic);
    if (!is_wp_error($result)) {
        return $result;
    }
    if (!lpseo_can_generate_support($lp_id)) {
        return $result;
    }
    $article = lpseo_support_local_article($brief, $topic);
    $brand = lpseo_brand($brief, lpseo_settings());
    $brand_url = get_permalink((int) $lp_id);
    $content = lpseo_support_render($article, $brand_url, $brand, get_permalink((int) $lp_id), (string) ($brief['keyword'] ?? ''), lpseo_term_sets($brief, lpseo_settings()));
    $post_id = wp_insert_post(wp_slash([
        'post_type' => 'post', 'post_status' => 'draft',
        'post_title' => $article['title'], 'post_content' => $content,
    ]), true);
    if (is_wp_error($post_id)) {
        return $post_id;
    }
    update_post_meta($post_id, '_lpseo_support_topic', [
        'funnel' => $topic['funnel'] ?? 'tofu', 'keyword' => $topic['keyword'] ?? '', 'lp_post_id' => (int) $lp_id,
    ]);
    update_post_meta($post_id, '_lpseo_lp_post_id', (int) $lp_id);
    return (int) $post_id;
}

/** Derive /jasa/<layanan>/<kota>/ from keyword, e.g. jasa seo lokal semarang -> jasa/seo. */
function lpseo_derive_parent_path($keyword, $market = '', $type = 'service') {
    $text = strtolower((string) $keyword);
    $stop = ['jasa', 'jasa pembuatan', 'pembuatan', 'buat', 'lokal', 'di', 'untuk', 'service', 'seo lokal',
        'konsultan', 'penawaran', 'harga', 'terbaik', 'profesional', 'murah'];
    if ($market !== '') {
        $text = str_ireplace((string) $market, ' ', $text);
    }
    foreach ($stop as $word) {
        $text = preg_replace('/\b' . preg_quote($word, '/') . '\b/', ' ', $text);
    }
    $text = trim(preg_replace('/[^a-z0-9]+/', ' ', $text));
    $tokens = array_slice(preg_split('/\s+/', $text) ?: [], 0, 3);
    $service = implode('-', array_filter($tokens));
    if ($service === '') {
        $service = 'website';
    }
    $prefix = 'jasa';
    if ($type === 'digital') { $prefix = 'produk-digital'; }
    if ($type === 'physical') { $prefix = 'produk'; }
    if ($type === 'amazon') { $prefix = 'review'; }
    return $prefix . '/' . $service;
}

function lpseo_wizard_url($step, $lp_id = 0, $message = '') {
    $args = ['page' => 'lpseo-create', 'step' => (int) $step];
    if ($lp_id) {
        $args['lp_post_id'] = (int) $lp_id;
    }
    if ($message !== '') {
        $args['lpseo_msg'] = $message;
    }
    return lpseo_clean_url(add_query_arg($args, admin_url('admin.php')));
}

function lpseo_wizard_redirect($step, $lp_id = 0, $message = '') {
    wp_safe_redirect(lpseo_wizard_url($step, $lp_id, $message));
    exit;
}

/**
 * Refuse a second LP that occupies the same keyword/URL slot.
 * Returns ['type'=>..., 'id'=>..., 'title'=>...] or an empty array.
 */
function lpseo_find_duplicate_lp($keyword, $market, $parent_path = '', $slug = '', $exclude_id = 0) {
    $normalize = static function ($value) {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/\s+/', ' ', $value);
        return trim((string) $value);
    };
    $keyword = $normalize($keyword);
    $market = $normalize($market);
    $parent_path = trim((string) $parent_path, '/');
    $slug = $normalize($slug);
    if ($keyword === '' && $market === '' && $slug === '') { return []; }
    if (!function_exists('lpseo_managed_pages')) { return []; }

    foreach (lpseo_managed_pages() as $page) {
        $id = (int) $page->ID;
        if ($id === (int) $exclude_id) { continue; }
        $brief = get_post_meta($id, '_lpseo_brief', true);
        $brief = is_array($brief) ? $brief : [];
        $other_keyword = $normalize($brief['keyword'] ?? '');
        $other_market = $normalize($brief['market'] ?? '');
        $other_parent = trim((string) ($brief['parent_path'] ?? ''), '/');
        $other_slug = $normalize($page->post_name ?: ($brief['slug'] ?? ''));

        if ($keyword !== '' && $other_keyword === $keyword && ($market === '' || $other_market === $market)) {
            return ['type' => 'keyword', 'id' => $id, 'title' => (string) $page->post_title];
        }
        if ($slug !== '' && $other_slug === $slug &&
            ($market === '' || $other_market === $market) &&
            ($parent_path === '' || $other_parent === '' || $other_parent === $parent_path)) {
            return ['type' => 'url', 'id' => $id, 'title' => (string) $page->post_title];
        }
    }
    return [];
}

function lpseo_wizard_lp() {
    $lp_id = isset($_REQUEST['lp_post_id']) && is_scalar($_REQUEST['lp_post_id']) ? absint($_REQUEST['lp_post_id']) : 0;
    if (!$lp_id) {
        $lp_id = (int) get_transient('lpseo_wizard_lp_' . get_current_user_id());
    }
    $post = $lp_id ? get_post($lp_id) : null;
    if (!$post || $post->post_type !== 'page' || !current_user_can('edit_post', $lp_id)) {
        return null;
    }
    return $post;
}

function lpseo_wizard_nonce($step, $lp_id = 0) {
    return 'lpseo_wizard_' . $step . '_' . $lp_id;
}

/* Step 1: create LP page + content. */
add_action('admin_post_lpseo_wizard_step1', function () {
    lpseo_raise_time_limit(300);
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    check_admin_referer(lpseo_wizard_nonce(1));
    $type = isset($_POST['type']) && in_array($_POST['type'], ['service', 'digital', 'physical', 'amazon'], true) ? $_POST['type'] : 'service';
    $wizard_settings = lpseo_settings();
    $provider = 'gemini';
    if (($wizard_settings['router_model'] ?? '') !== '' && lpseo_api_key('router', $wizard_settings) !== '' && ($wizard_settings['router_url'] ?? '') !== '') {
        $provider = 'router';
    } elseif (($wizard_settings['gemini_model'] ?? '') !== '' && lpseo_api_key('gemini', $wizard_settings) !== '') {
        $provider = 'gemini';
    }
    $keyword_value = sanitize_text_field($_POST['keyword'] ?? '');
    $market_value = sanitize_text_field($_POST['market'] ?? '');
    $master_key = isset($_POST['master_offer']) && is_string($_POST['master_offer']) ? sanitize_key($_POST['master_offer']) : '';
    $master_offers = function_exists('lpseo_master_offers') ? lpseo_master_offers($wizard_settings) : [];
    $master = $master_offers[$master_key] ?? [];
    if (!empty($master['type'])) { $type = $master['type']; }
    if ($keyword_value === '' && !empty($master['name'])) {
        $keyword_value = 'jasa ' . $master['name'] . ($market_value !== '' ? ' di ' . $market_value : '');
    }
    // The parent path is the service/category branch only. The market belongs
    // in the LP slug; a trailing market segment would nest LPs under LPs.
    $posted_parent = isset($_POST['parent_path']) && trim((string) $_POST['parent_path']) !== ''
        ? trim(sanitize_text_field($_POST['parent_path']), '/') : '';
    $market_slug = $market_value !== '' ? sanitize_title($market_value) : '';
    if ($posted_parent !== '' && $market_slug !== '') {
        $parts = array_values(array_filter(explode('/', $posted_parent), 'strlen'));
        if (end($parts) === $market_slug) { array_pop($parts); }
        $posted_parent = implode('/', $parts);
    }
    $parent_path = $posted_parent !== ''
        ? $posted_parent : lpseo_derive_parent_path($keyword_value, $market_value, $type);
    $slug_value = isset($_POST['slug']) && trim((string) $_POST['slug']) !== ''
        ? sanitize_title($_POST['slug']) : sanitize_title($market_value);

    $duplicate = lpseo_find_duplicate_lp($keyword_value, $market_value, $parent_path, $slug_value);
    if ($duplicate) {
        $message = $duplicate['type'] === 'keyword'
            ? 'LP dengan keyword dan kota yang sama sudah ada: ' . $duplicate['title'] . ' (ID ' . $duplicate['id'] . '). Edit LP tersebut atau gunakan keyword lain.'
            : 'URL / keyword lokasi ini sudah dipakai LP lain: ' . $duplicate['title'] . ' (ID ' . $duplicate['id'] . '). Tidak membuat duplikat dengan akhiran -2.';
        lpseo_wizard_redirect(1, 0, $message);
    }

    $post = wp_insert_post(wp_slash([
        'post_type' => 'page', 'post_status' => 'draft',
        'post_title' => $keyword_value !== '' ? $keyword_value : 'Landing Page Baru',
    ]), true);
    if (is_wp_error($post)) {
        lpseo_wizard_redirect(1, 0, 'Gagal membuat halaman.');
    }

    $framework_options = function_exists('lpseo_framework_options') ? lpseo_framework_options() : ['aida' => 'AIDA'];
    $framework = isset($_POST['framework']) && is_string($_POST['framework']) ? sanitize_key($_POST['framework']) : (string) ($wizard_settings['default_framework'] ?? 'aida');
    if (!isset($framework_options[$framework])) { $framework = 'aida'; }
    $brief = [
        'keyword' => $keyword_value,
        'market' => $market_value,
        'brand' => sanitize_text_field($_POST['brand'] ?? '') ?: sanitize_text_field($master['brand'] ?? ''),
        'brand_profile' => sanitize_key($_POST['brand_profile'] ?? ''),
        'offer' => sanitize_textarea_field($_POST['offer'] ?? '') ?: sanitize_textarea_field($master['brief'] ?? '') ?: $keyword_value,
        'local_area' => sanitize_text_field($_POST['local_area'] ?? ''),
        'local_business_type' => sanitize_text_field($_POST['local_business_type'] ?? ''),
        'local_case' => sanitize_textarea_field($_POST['local_case'] ?? ''),
        'local_price' => sanitize_text_field($_POST['local_price'] ?? '') ?: sanitize_text_field($master['price'] ?? ''),
        'local_contact' => sanitize_text_field($_POST['local_contact'] ?? ''),
        'type' => $type, 'framework' => $framework, 'language' => 'id-ID', 'provider' => $provider,
        'whatsapp_number' => sanitize_text_field($_POST['whatsapp_number'] ?? '') ?: sanitize_text_field($master['phone'] ?? ''),
        'cta_source' => ($master['phone'] ?? '') !== '' || (isset($_POST['whatsapp_number']) && trim((string) $_POST['whatsapp_number']) !== '') ? 'whatsapp' : 'url',
        'brand_link' => 'landing', 'cta' => '',
        'pricing_count' => isset($_POST['pricing_count']) ? sanitize_text_field($_POST['pricing_count']) : '0',
        'parent_path' => $parent_path,
        'slug' => $slug_value,
        'master_offer' => $master_key,
        'business_category' => sanitize_key($master['category'] ?? ''),
        'image_prompt' => sanitize_textarea_field($master['image_prompt'] ?? ''),
    ];
    // Always have keyword intelligence before outlining/writing copy, even if JS is unavailable.
    $intel = lpseo_keyword_intel([
        'keyword' => $keyword_value, 'market' => $market_value,
        'type' => $type, 'framework' => $framework, 'language' => 'id-ID',
    ], $wizard_settings);
    foreach (['semantic_keywords', 'entities', 'lp_outline', 'support_outline'] as $intel_key) {
        $posted = isset($_POST[$intel_key]) && is_string($_POST[$intel_key]) ? sanitize_textarea_field($_POST[$intel_key]) : '';
        $brief[$intel_key] = $posted !== '' ? $posted : ($intel[$intel_key] ?? '');
    }
    $posted_intent = isset($_POST['keyword_intent']) && is_string($_POST['keyword_intent']) ? wp_unslash($_POST['keyword_intent']) : '';
    $decoded_intent = json_decode($posted_intent, true);
    $brief['keyword_intent'] = is_array($decoded_intent) ? $decoded_intent : ($intel['keyword_intent'] ?? []);
    $cards = absint($brief['pricing_count']);
    if ($cards > 4) {
        $cards = 4;
    }
    $default_cards = function_exists('lpseo_default_price_cards') ? lpseo_default_price_cards($wizard_settings) : [];
    if ($cards === 0 && $default_cards) {
        $cards = count($default_cards);
        $brief['pricing_count'] = (string) $cards;
    }
    for ($i = 1; $i <= $cards; $i++) {
        $default = $default_cards[$i - 1] ?? [];
        $brief['price_' . $i . '_title'] = $default['title'] ?? 'Paket ' . $i;
        $brief['price_' . $i . '_price'] = $default['price'] ?? 'Hubungi kami';
        $brief['price_' . $i . '_desc'] = $default['description'] ?? 'Penawaran paket ' . $i;
        $brief['price_' . $i . '_features'] = $default['features'] ?? 'Detail mengikuti kebutuhan';
    }
    update_post_meta($post, '_lpseo_brief', wp_slash($brief));
    lpseo_apply_url_structure($post, $brief);
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }

    $content = lpseo_generate_page($brief, lpseo_settings());
    $notice = 'LP dibuat dan konten diisi otomatis.';
    if (is_wp_error($content)) {
        $notice = 'Provider AI gagal (' . $content->get_error_message() . '). Konten dibuat dari data brief.';
        $content = lpseo_generate_page($brief, []);
        $source = 'local';
    } else {
        $source = isset($GLOBALS['lpseo_last_generation_source']) ? $GLOBALS['lpseo_last_generation_source'] : 'ai';
    }
    if (!is_wp_error($content)) {
        wp_update_post(wp_slash(['ID' => $post, 'post_content' => $content]));
        update_post_meta($post, '_lpseo_generation_source', $source);
    }
    // The LP is published immediately with a clean permalink. Review is still
    // recorded as an approval so support content remains revision-locked.
    wp_update_post(wp_slash(['ID' => $post, 'post_status' => 'publish']));
    $image_settings = lpseo_settings();
    $auto_image = !array_key_exists('auto_image_enabled', $image_settings) || (int) $image_settings['auto_image_enabled'] === 1;
    if ($auto_image && !has_post_thumbnail($post)) {
        $image = function_exists('lpseo_generate_image')
            ? lpseo_generate_image($post, $brief, $image_settings) : new WP_Error('image', 'unavailable');
        if (!is_wp_error($image) && $image) {
            set_post_thumbnail($post, (int) $image);
            $notice .= ' Gambar hero AI berhasil dibuat.';
        } else {
            $cover = function_exists('lpseo_generate_cover_fallback')
                ? lpseo_generate_cover_fallback($post, $brief) : $image;
            if (!is_wp_error($cover) && $cover) {
                set_post_thumbnail($post, (int) $cover);
                $notice .= ' Gambar AI tidak tersedia; cover otomatis dipasang (bisa diganti lewat tab Tampilan).';
            }
        }
    }
    $revision = function_exists('lpseo_readiness') ? lpseo_readiness($post) : '';
    if ($revision !== '') {
        update_post_meta($post, '_lpseo_approval', [
            'revision' => $revision, 'user_id' => get_current_user_id(),
            'approved_at' => gmdate('c'), 'note' => 'Wizard — otomatis setelah generate',
        ]);
        if (function_exists('lpseo_record_audit')) {
            lpseo_record_audit($post, 'approved', $revision, 'Wizard');
        }
    }
    if (function_exists('flush_rewrite_rules')) { flush_rewrite_rules(false); }
    $notice = 'LP berhasil dibuat, terbit, dan siap dibuatkan topik.' .
        (isset($source) && $source === 'local' ? ' Konten dibuat dari data brief (provider AI tidak tersedia).' : '');
    lpseo_wizard_redirect(2, $post, $notice);
});

/* Step 2: approve + publish + generate topics. */
add_action('admin_post_lpseo_wizard_step2', function () {
    lpseo_raise_time_limit(300);
    $post = lpseo_wizard_lp();
    if (!$post) {
        lpseo_wizard_redirect(1, 0, 'LP tidak ditemukan.');
    }
    check_admin_referer(lpseo_wizard_nonce(2, $post->ID));
    set_transient('lpseo_wizard_lp_' . get_current_user_id(), (int) $post->ID, HOUR_IN_SECONDS);
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    wp_update_post(wp_slash(['ID' => $post->ID, 'post_status' => 'publish']));
    $revision = lpseo_readiness($post->ID);
    if ($revision === '') {
        lpseo_wizard_redirect(2, $post->ID, 'LP belum lengkap. Kembali ke editor.');
    }
    update_post_meta($post->ID, '_lpseo_approval', [
        'revision' => $revision, 'user_id' => get_current_user_id(), 'approved_at' => gmdate('c'), 'note' => 'Wizard',
    ]);
    lpseo_record_audit($post->ID, 'approved', $revision, 'Wizard');
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }
    $wizard_settings = lpseo_settings();
    $auto_topics = !array_key_exists('auto_topics_enabled', $wizard_settings) || (int) $wizard_settings['auto_topics_enabled'] === 1;
    $auto_content = !array_key_exists('auto_content_enabled', $wizard_settings) || (int) $wizard_settings['auto_content_enabled'] === 1;
    $topics = $auto_topics ? lpseo_generate_topics($post->ID, $brief, $wizard_settings) : [];
    if (is_wp_error($topics)) {
        $topics = lpseo_support_topics($brief, $post->ID);
    }
    update_post_meta($post->ID, '_lpseo_topics', $topics);
    if (!empty($topics) && $auto_content) {
        // Auto-generate article drafts right after topics (one AI call per request).
        set_transient('lpseo_wizard_lp_' . get_current_user_id(), (int) $post->ID, HOUR_IN_SECONDS);
        $auto = wp_nonce_url(add_query_arg([
            'action' => 'lpseo_wizard_step3', 'lp_post_id' => $post->ID, 'topic_index' => 0,
        ], admin_url('admin-post.php')), lpseo_wizard_nonce(3, $post->ID));
        wp_safe_redirect(lpseo_clean_url($auto));
        exit;
    }
    lpseo_wizard_redirect(3, $post->ID, 'LP disetujui dan diterbitkan.');
});

/* Step 3: create all article drafts. */
add_action('admin_post_lpseo_wizard_step3', function () {
    lpseo_raise_time_limit(300);
    $post = lpseo_wizard_lp();
    if (!$post) {
        lpseo_wizard_redirect(1, 0, 'LP tidak ditemukan.');
    }
    check_admin_referer(lpseo_wizard_nonce(3, $post->ID));
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $topics = get_post_meta($post->ID, '_lpseo_topics', true);
    $topics = is_array($topics) ? array_values($topics) : [];
    // One AI call per request to respect PHP max_execution_time.
    if (function_exists('set_time_limit')) {
        @set_time_limit(120);
    }
    $start = isset($_REQUEST['topic_index']) && is_scalar($_REQUEST['topic_index']) ? absint($_REQUEST['topic_index']) : 0;
    $index = -1;
    $topic = null;
    for ($i = $start, $n = count($topics); $i < $n; $i++) {
        if (is_array($topics[$i]) && ($topics[$i]['status'] ?? '') !== 'used') {
            $index = $i;
            $topic = $topics[$i];
            break;
        }
    }
    if ($index === -1) {
        delete_transient('lpseo_wizard_lp_' . get_current_user_id());
        lpseo_wizard_redirect(4, $post->ID, count($topics) . ' artikel siap.');
    }

    $draft = lpseo_support_article_or_local($post->ID, $brief, $topic);
    if (is_wp_error($draft)) {
        // Skip this topic and continue with the next one.
        $next = $index + 1;
        $url = wp_nonce_url(add_query_arg([
            'action' => 'lpseo_wizard_step3', 'lp_post_id' => $post->ID, 'topic_index' => $next,
        ], admin_url('admin-post.php')), lpseo_wizard_nonce(3, $post->ID));
        wp_safe_redirect(lpseo_clean_url($url));
        exit;
    }
    $scheduled = function_exists('lpseo_schedule_support_post') ? lpseo_schedule_support_post($draft, $index) : false;
    $topic['status'] = 'used';
    $topic['draft_id'] = (int) $draft;
    if ($scheduled) {
        $topic['scheduled_for'] = $scheduled;
    }
    $topics[$index] = $topic;
    update_post_meta($post->ID, '_lpseo_topics', $topics);

    $next = $index + 1;
    $remaining = 0;
    foreach ($topics as $item) {
        if (is_array($item) && ($item['status'] ?? '') !== 'used') {
            $remaining++;
        }
    }
    if ($remaining > 0 && $next < count($topics)) {
        $url = wp_nonce_url(add_query_arg([
            'action' => 'lpseo_wizard_step3', 'lp_post_id' => $post->ID, 'topic_index' => $next,
        ], admin_url('admin-post.php')), lpseo_wizard_nonce(3, $post->ID));
        wp_safe_redirect(lpseo_clean_url($url));
        exit;
    }
    delete_transient('lpseo_wizard_lp_' . get_current_user_id());
    lpseo_wizard_redirect(4, $post->ID, count($topics) . ' draf artikel dibuat.');
});

/** Wizard screen. */
function lpseo_wizard_page() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $settings = lpseo_settings();
    $step = isset($_GET['step']) ? absint($_GET['step']) : 1;
    if ($step < 1 || $step > 4) {
        $step = 1;
    }
    $lp = lpseo_wizard_lp();
    if ($step > 1 && !$lp) {
        $step = 1;
    }
    echo '<div class="wrap lpseo-admin lpseo-wizard">';
    echo '<h1>Buat Landing Page — Panduan 4 Langkah</h1>';
    echo '<p class="lpseo-hint">Isi minimum, lalu klik tombol lanjut. AI yang menulis copy LP, topik, dan artikel.</p>';
    echo '<ol class="lpseo-steps"><li class="' . ($step === 1 ? 'current' : 'done') . '">Data</li>' .
        '<li class="' . ($step === 2 ? 'current' : ($step > 2 ? 'done' : '')) . '">Generate LP</li>' .
        '<li class="' . ($step === 3 ? 'current' : ($step > 3 ? 'done' : '')) . '">Setujui & topik</li>' .
        '<li class="' . ($step === 4 ? 'current' : '') . '">Artikel & selesai</li></ol>';
    $message = isset($_GET['lpseo_msg']) && is_string($_GET['lpseo_msg']) ? sanitize_text_field($_GET['lpseo_msg']) : '';
    if ($message !== '') {
        echo '<p role="status" class="lpseo-notice">' . esc_html($message) . '</p>';
    }

    if ($step === 1) {
        $brands = ['' => 'Gunakan brand utama'] + (isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : []);
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lpseo-wizard-form">';
        echo '<input type="hidden" name="action" value="lpseo_wizard_step1">';
        wp_nonce_field(lpseo_wizard_nonce(1));
        $master_offers = function_exists('lpseo_master_offers') ? lpseo_master_offers($settings) : [];
        echo '<p class="lpseo-master-picker"><label><strong>1. Pilih master jasa/produk</strong> <select name="master_offer" id="lpseo-master-offer"><option value="">Pilih penawaran tersimpan atau isi manual</option>';
        foreach ($master_offers as $master_key => $master_offer) {
            $label = $master_offer['name'] . ' — ' . ($master_offer['category'] === 'jasa' ? 'Jasa' : ucfirst(str_replace('_', ' ', $master_offer['category']))) . ($master_offer['brand'] !== '' ? ' — ' . $master_offer['brand'] : '');
            echo '<option value="' . esc_attr($master_key) . '" data-name="' . esc_attr($master_offer['name']) . '" data-category="' . esc_attr($master_offer['category']) . '" data-brand="' . esc_attr($master_offer['brand']) . '" data-price="' . esc_attr($master_offer['price']) . '" data-brief="' . esc_attr($master_offer['brief']) . '" data-image-prompt="' . esc_attr($master_offer['image_prompt']) . '" data-phone="' . esc_attr($master_offer['phone'] ?? '') . '" data-type="' . esc_attr($master_offer['type']) . '">' . esc_html($label) . '</option>';
        }
        echo '</select></label> <span class="lpseo-hint">Brand, kategori bisnis, brief, harga, jenis, dan prompt gambar akan terisi otomatis.</span></p>';
        $preset_master = isset($_GET['master']) && is_scalar($_GET['master']) ? sanitize_text_field((string) $_GET['master']) : '';
        if ($preset_master !== '') {
            foreach ($master_offers as $preset_key => $preset_offer) {
                if (strcasecmp($preset_offer['name'], $preset_master) === 0) {
                    echo '<script>(function(){var s=document.getElementById("lpseo-master-offer");if(s){s.value=' . wp_json_encode($preset_key) . ';s.dispatchEvent(new Event("change",{bubbles:true}));}})();</script>';
                    break;
                }
            }
        }
        echo '<p><label>Brand <select name="brand_profile">';
        foreach ($brands as $key => $label) {
            echo '<option value="' . esc_attr($key) . '">' . esc_html($label) . '</option>';
        }
        echo '</select></label></p>';
        echo '<p><label>Keyword target <div style="display:flex;gap:.50rem;align-items:center;margin-top:.25rem;"><input type="text" name="keyword" class="regular-text" placeholder="otomatis dari master + kota" style="flex:1;"><button type="button" class="button" id="lpseo-keyword-generate">✨ Generate riset AI</button></div></label> <span class="lpseo-keyword-suggest-status" role="status" aria-live="polite" style="margin-left:.5rem;color:#0a5d0a;font-weight:600;"></span></p>';
        // Keyword intelligence runs on first keyword entry and is reviewed before copy/design.
        echo '<input type="hidden" name="keyword_intent" id="lpseo-keyword-intent">';
        echo '<section class="lpseo-intent-analysis"><h2>2. Pemahaman target keyword oleh AI</h2><p class="lpseo-hint">Sebelum copy dibuat, AI menafsirkan apa yang wajib ada dan apa yang diinginkan pengguna. Hasil ini disimpan ke brief dan dipakai sebagai bahan prompt generator LP.</p><div id="lpseo-intent-result" aria-live="polite"><p class="lpseo-hint">Isi keyword atau pilih master jasa untuk melihat analisis.</p></div></section>';
        echo '<details class="lpseo-outline-preview" open><summary>3. Tinjau kerangka SEO sebelum membuat konten</summary>';
        echo '<p class="lpseo-hint lpseo-intel-hint">Alur generator: pemahaman keyword → riset keyword → outline LP dan support → copywriting → desain LP. Field ini diisi otomatis dari keyword dan bisa Anda koreksi sebelum generate.</p>';
        foreach ([
            'semantic_keywords' => ['Semantic keyword transaksional', 4],
            'entities' => ['Entitas dan wilayah terkait', 4],
            'lp_outline' => ['Kerangka pembahasan LP', 6],
            'support_outline' => ['Kerangka artikel support (TOFU/MOFU/BOFU)', 6],
        ] as $intel_field => $intel_config) {
            echo '<p><label>' . esc_html($intel_config[0]) . '<textarea name="' . esc_attr($intel_field) . '" rows="' . (int) $intel_config[1] . '" readonly></textarea></label></p>';
        }
        echo '</details>';
        echo '<p class="lpseo-duplicate-warning" role="alert" aria-live="polite"></p>';
        echo '<p><label>Kota <input type="text" name="market" class="regular-text" required placeholder="Solo"></label></p>';
        echo '<p><label>Jenis <select name="type"><option value="service">Jasa</option><option value="digital">Produk digital</option><option value="physical">Produk fisik</option><option value="amazon">Amazon</option></select></label></p>';
        echo '<p><label>Framework konten <select name="framework">';
        $selected_framework = isset($_GET['framework']) && is_scalar($_GET['framework']) ? sanitize_key((string) $_GET['framework']) : (string) (lpseo_settings()['default_framework'] ?? 'aida');
        $framework_options = function_exists('lpseo_framework_options') ? lpseo_framework_options() : ['aida' => 'AIDA'];
        if (!isset($framework_options[$selected_framework])) { $selected_framework = 'aida'; }
        foreach ($framework_options as $framework_key => $framework_label) {
            echo '<option value="' . esc_attr($framework_key) . '"' . selected($framework_key, $selected_framework, false) . '>' . esc_html($framework_label) . '</option>';
        }
        echo '</select> <span class="lpseo-hint">Kerangka ini memengaruhi outline dan urutan copy LP.</span></label></p>';
        echo '<p><label>Nomor WhatsApp (opsional) <input type="text" name="whatsapp_number" class="regular-text" placeholder="08123456789"></label></p>';
        echo '<p><label>Ringkasan penawaran (opsional) <textarea name="offer" rows="3" class="large-text"></textarea></label></p>';
        echo '<details class="lpseo-local-facts"><summary><strong>Data pembeda tambahan (opsional)</strong></summary><fieldset><p class="lpseo-hint">Master penawaran sudah mengisi data utama. Tambahkan fakta lokal hanya jika memang tersedia dan boleh dipublikasikan.</p>';
        echo '<p><button type="button" class="button" id="lpseo-wizard-suggest">✨ Isi data pembeda dengan AI</button> <span class="lpseo-suggest-status" role="status" aria-live="polite"></span></p>';
        foreach ([
            'local_area' => ['Area/kawasan layanan', 'text', 'Surakarta, Karanganyar, Sragen'],
            'local_business_type' => ['Jenis usaha lokal', 'text', 'UMKM kuliner dan ritel'],
            'local_case' => ['Kasus/portofolio nyata', 'textarea', 'Website untuk kafe di Solo'],
            'local_price' => ['Kisaran harga (bila disepakati)', 'text', 'Mulai dari ...'],
            'local_contact' => ['Kontak/alamat (bila boleh dipublikasikan)', 'text', 'WhatsApp / alamat'],
        ] as $key => $cfg) {
            echo '<p><label>' . esc_html($cfg[0]) . ' <' . ($cfg[1] === 'textarea' ? 'textarea name="' . $key . '" rows="2" class="large-text" placeholder="' . esc_attr($cfg[2]) . '"></textarea>' :
                'input type="text" name="' . $key . '" class="regular-text" placeholder="' . esc_attr($cfg[2]) . '">') . '</label></p>';
        }
        echo '</fieldset></details>';
        $default_price_cards = function_exists('lpseo_default_price_cards') ? lpseo_default_price_cards(lpseo_settings()) : [];
        $default_count = count($default_price_cards);
        echo '<p><label>Jumlah price card <select name="pricing_count"><option value="0"' . selected(0, $default_count ? $default_count : 0, false) . '>Tanpa kartu harga</option><option value="1"' . selected(1, $default_count, false) . '>1</option><option value="2"' . selected(2, $default_count, false) . '>2</option><option value="3"' . selected(3, $default_count, false) . '>3</option><option value="4"' . selected(4, $default_count, false) . '>4</option></select></label> <span class="lpseo-hint">Harga default diambil dari Pengaturan jika sudah diisi.</span></p>';
        echo '<p><label>Struktur URL (induk) <input type="text" name="parent_path" class="regular-text" placeholder="jasa/seo"></label> ' .
            '<span class="lpseo-hint">Default otomatis dari keyword dan jenis penawaran; pasar/kota menjadi slug halaman.</span></p>';
        echo '<p><label>Slug halaman <input type="text" name="slug" class="regular-text" placeholder="semarang"></label></p>';
        submit_button('Buat & lanjut ke generate LP', 'primary');
        echo '</form>';
        echo '<script>(function(){var s=document.getElementById("lpseo-master-offer");if(!s)return;var f=function(n){return document.querySelector("[name=\""+n+"\"]");};var trigger=function(el){el.dispatchEvent(new Event("change",{bubbles:true}));el.dispatchEvent(new Event("blur",{bubbles:true}));};s.addEventListener("change",function(){var o=s.options[s.selectedIndex],m=f("market"),k=f("keyword"),b=f("offer"),p=f("local_price"),i=f("image_prompt"),t=f("type"),w=f("whatsapp_number");if(!o||!o.value)return;if(t&&o.dataset.type)t.value=o.dataset.type;if(k&&!k.value)k.value=(o.dataset.type==="service"?"jasa ":"")+(o.dataset.name||"")+(m&&m.value?" di "+m.value:"");if(b&&!b.value)b.value=o.dataset.brief||"";if(p&&!p.value)p.value=o.dataset.price||"";if(i)i.value=o.dataset.imagePrompt||"";if(w&&!w.value)w.value=o.dataset.phone||"";if(k)trigger(k);});var m=f("market");if(m)m.addEventListener("input",function(){var o=s.options[s.selectedIndex],k=f("keyword");if(o&&o.value&&k&&!k.dataset.edited)k.value=(o.dataset.type==="service"?"jasa ":"")+(o.dataset.name||"")+(m.value?" di "+m.value:"");});var k=f("keyword");if(k){k.addEventListener("input",function(){k.dataset.edited="1";});k.addEventListener("change",function(){if(k.value)k.dataset.edited="1";});}})();</script>';
    } elseif ($step === 2) {
        $brief = get_post_meta($lp->ID, '_lpseo_brief', true);
        $brief = is_array($brief) ? $brief : [];
        echo '<p><strong>' . esc_html($lp->post_title) . '</strong></p>';
        echo '<p class="lpseo-hint">LP sudah terbit dengan URL rapi dan konten siap. Langkah berikutnya: buat topik SILO.</p>';
        echo '<p><a class="button" href="' . esc_url(get_permalink($lp->ID)) . '" target="_blank">' . esc_html('Lihat preview') . '</a> ' .
            '<a class="button" href="' . esc_url(get_edit_post_link($lp->ID, 'raw')) . '">' . esc_html('Edit isi (opsional)') . '</a> ';
        if (!empty(lpseo_settings()['image_model'])) {
            echo '<a class="button" href="' . esc_url(lpseo_action_url($lp, 'generate_image', lpseo_editor_revision($lp))) . '">' . esc_html('Generate gambar AI') . '</a>';
        }
        echo '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_wizard_step2"><input type="hidden" name="lp_post_id" value="' . (int) $lp->ID . '">';
        wp_nonce_field(lpseo_wizard_nonce(2, $lp->ID));
        submit_button('Buat topik SILO', 'primary');
        echo '</form>';
    } elseif ($step === 3) {
        $topics = get_post_meta($lp->ID, '_lpseo_topics', true);
        $topics = is_array($topics) ? $topics : [];
        echo '<p>' . count($topics) . ' topik SILO siap dibuatkan artikel.</p>';
        foreach ($topics as $topic) {
            if (!is_array($topic)) {
                continue;
            }
            echo '<p><strong>' . esc_html($topic['title'] ?? '') . '</strong> — ' . esc_html(strtoupper($topic['funnel'] ?? 'tofu')) . '</p>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_wizard_step3"><input type="hidden" name="lp_post_id" value="' . (int) $lp->ID . '">';
        wp_nonce_field(lpseo_wizard_nonce(3, $lp->ID));
        submit_button('Buat semua draf artikel', 'primary');
        echo '</form>';
    } else {
        echo '<h2>Selesai</h2>';
        echo '<p><a class="button button-primary" href="' . esc_url(get_permalink($lp->ID)) . '" target="_blank">' . esc_html('Lihat LP') . '</a> ' .
            '<a class="button" href="' . esc_url(lpseo_topics_url($lp->ID)) . '">' . esc_html('Lihat topik') . '</a> ' .
            '<a class="button" href="' . esc_url(admin_url('edit.php?post_type=post')) . '">' . esc_html('Lihat artikel') . '</a></p>';
        echo '<p><a class="button" href="' . esc_url(lpseo_wizard_url(1)) . '">' . esc_html('Buat LP lagi') . '</a></p>';
    }
    echo '</div>';
}
