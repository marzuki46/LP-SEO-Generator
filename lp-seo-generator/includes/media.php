<?php
/**
 * AI image pipeline for LP hero (9Router /v1/images/generations).
 * Keeps provenance in brief (`image_model`, `image_source`), validates bytes,
 * stores as a WP attachment and sets it as the featured image.
 */
defined('ABSPATH') || exit;

/** Build the image prompt from brief + brand facts. No invented claims. */
function lpseo_image_prompt(array $brief, array $settings, $brand = '') {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    $category = lpseo_category($type);
    $facts = isset($brief['category_facts']) && is_array($brief['category_facts']) ? $brief['category_facts'] : [];
    $facts_text = '';
    foreach ($facts as $key => $value) {
        if (is_string($value) && trim($value) !== '' && !in_array($key, ['catalog', 'pricing', 'proof'], true)) {
            $facts_text .= ' ' . $key . ': ' . trim($value) . '.';
        }
    }
    $custom = $str($brief['image_prompt'] ?? '');
    if ($custom !== '') {
        return $custom;
    }
    $parts = [
        'Editorial website hero image for a polished ' . ($category['label'] ?? 'offer') . ' landing page.',
        'Brand: ' . ($brand !== '' ? $brand : ($str($brief['brand'] ?? '') !== '' ? $str($brief['brand'] ?? '') : 'neutral')),
        'Topic: ' . ($str($brief['keyword'] ?? '') !== '' ? $str($brief['keyword'] ?? '') : 'local business website'),
        'Market: ' . ($str($brief['market'] ?? '') !== '' ? $str($brief['market'] ?? '') : 'local'),
        'Offer: ' . ($str($brief['offer'] ?? '') !== '' ? $str($brief['offer'] ?? '') : 'professional local service'),
        trim($facts_text),
        'Clean modern composition, ample negative space for headline, natural light, authentic, absolutely no text, letters, words, labels, watermarks, logos, or UI elements, no people in branded uniforms, no invented credentials.',
        'Photojournalistic style, realistic, high detail, 16:9 hero crop-safe.',
    ];
    return implode(' ', array_filter($parts, static function ($p) { return $p !== ''; }));
}

/** Detect allowed image bytes; returns mime or ''. */
function lpseo_image_mime($bytes) {
    if (!is_string($bytes) || strlen($bytes) < 12) {
        return '';
    }
    $head = substr($bytes, 0, 12);
    if (strpos($head, "\x89PNG\r\n\x1a\n") === 0) {
        return 'image/png';
    }
    if (strpos($head, "\xFF\xD8\xFF") === 0) {
        return 'image/jpeg';
    }
    if (strpos($head, 'RIFF') === 0 && substr($bytes, 8, 4) === 'WEBP') {
        return 'image/webp';
    }
    return '';
}

/**
 * Generate one hero image through 9Router and attach it to the LP.
 *
 * @return int|WP_Error Attachment ID or WP_Error.
 */
function lpseo_generate_image($post_id, array $brief, array $settings) {
    $base = isset($settings['router_url']) && is_string($settings['router_url']) ? rtrim($settings['router_url'], '/') : '';
    $key = lpseo_api_key('router', $settings);
    $model = isset($settings['image_model']) && is_string($settings['image_model']) && trim($settings['image_model']) !== ''
        ? trim($settings['image_model']) : 'gemini/gemini-3-pro-image-preview';
    if ($base === '' || $key === '') {
        return new WP_Error('configuration', 'Isi router_url dan API key 9Router untuk menghasilkan gambar.');
    }
    if (strpos($base, '/v1') === false) {
        $base .= '/v1';
    }
    if (strpos($base, 'https://') !== 0 || !wp_http_validate_url($base) ||
        wp_parse_url($base, PHP_URL_QUERY) !== null || wp_parse_url($base, PHP_URL_FRAGMENT) !== null ||
        wp_parse_url($base, PHP_URL_USER) !== null || wp_parse_url($base, PHP_URL_PASS) !== null ||
        wp_parse_url($base, PHP_URL_PORT) !== null) {
        return new WP_Error('configuration', 'Base URL 9Router tidak valid.');
    }
    // Validate that the configured model is actually an image model.
    $models_url = rtrim($settings['router_url'], '/') . '/models/image';
    $models_response = wp_safe_remote_get($models_url, [
        'headers' => ['Authorization' => 'Bearer ' . $key, 'Accept' => 'application/json'],
        'timeout' => 15,
    ]);
    if (!is_wp_error($models_response) && (int) wp_remote_retrieve_response_code($models_response) === 200) {
        $available = json_decode((string) wp_remote_retrieve_body($models_response), true);
        if (is_array($available)) {
            $ids = [];
            foreach (($available['data'] ?? []) as $item) {
                if (is_array($item) && isset($item['id']) && is_string($item['id'])) {
                    $ids[] = $item['id'];
                }
            }
            if ($ids && !in_array($model, $ids, true)) {
                return new WP_Error('image_model', 'Model gambar tidak tersedia. Pilih model dari /v1/models/image.');
            }
        }
    }

    $size = isset($settings['image_size']) && is_string($settings['image_size']) && preg_match('/^\d{3,4}x\d{3,4}$/', $settings['image_size'])
        ? $settings['image_size'] : '1024x1024';
    $prompt = lpseo_image_prompt($brief, $settings, lpseo_brand($brief, $settings));
    $url = $base . '/images/generations?response_format=binary';

    // Build an ordered fallback chain. A single Gemini quota error must not
    // leave the LP without an image; Cloudflare models work without `size`.
    $candidates = [$model];
    $cloudflare = [];
    if (isset($available) && is_array($available)) {
        foreach ($ids as $candidate) {
            if (strpos($candidate, 'cf/') === 0) { $cloudflare[] = $candidate; }
        }
    }
    if (!$cloudflare) {
        $cloudflare = ['cf/@cf/black-forest-labs/flux-1-schnell', 'cf/@cf/black-forest-labs/flux-2-klein-4b'];
    }
    $candidates = array_merge($candidates, array_slice($cloudflare, 0, 3));
    foreach ($ids as $candidate) {
        if (strpos($candidate, 'gemini/') === 0 && !in_array($candidate, $candidates, true)) {
            $candidates[] = $candidate;
        }
    }
    $candidates = array_values(array_unique(array_slice($candidates, 0, 6)));

    $response = null;
    $status = 0;
    $bytes = '';
    $last_error = '';
    foreach ($candidates as $candidate) {
        $payload = ['model' => $candidate, 'prompt' => $prompt];
        // Cloudflare Workers reject width/height; omit size for those models.
        if (strpos($candidate, 'cf/') !== 0) { $payload['size'] = $size; }
        $response = wp_safe_remote_post($url, [
            'headers' => ['Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
            'timeout' => 120,
            'redirection' => 0,
            'limit_response_size' => 12 * 1024 * 1024,
        ]);
        if (is_wp_error($response)) {
            $last_error = 'image_request';
            continue;
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status === 200) {
            $bytes = (string) wp_remote_retrieve_body($response);
            if (lpseo_image_mime($bytes) !== '') { $model = $candidate; break; }
            $last_error = 'image_format';
            continue;
        }
        $last_error = 'image_provider_' . $status;
    }
    if ($bytes === '' || lpseo_image_mime($bytes) === '') {
        return new WP_Error($last_error !== '' ? $last_error : 'image_provider',
            'Layanan gambar AI tidak tersedia saat ini (' . $last_error . ').');
    }
    $mime = lpseo_image_mime($bytes);
    if (!function_exists('wp_upload_bits')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $ext = $mime === 'image/png' ? '.png' : ($mime === 'image/webp' ? '.webp' : '.jpg');
    $filename = 'lpseo-' . (int) $post_id . '-' . gmdate('YmdHis') . $ext;
    $upload = wp_upload_bits($filename, null, $bytes);
    if (!empty($upload['error']) || empty($upload['file'])) {
        return new WP_Error('image_upload', 'Gagal menyimpan berkas gambar AI.');
    }
    $file = $upload['file'];
    if (!function_exists('wp_check_filetype')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $filetype = wp_check_filetype($file, null);
    if (!function_exists('wp_insert_attachment')) {
        require_once ABSPATH . 'wp-admin/includes/post.php';
    }
    $attachment = [
        'guid' => isset($upload['url']) ? $upload['url'] : '',
        'post_mime_type' => !empty($filetype['type']) ? $filetype['type'] : $mime,
        'post_title' => 'Gambar LP ' . (int) $post_id,
        'post_status' => 'inherit',
        'post_parent' => (int) $post_id,
    ];
    $attach_id = wp_insert_attachment($attachment, $file, (int) $post_id);
    if (is_wp_error($attach_id) || !$attach_id) {
        return new WP_Error('image_attach', 'Gagal membuat attachment gambar AI.');
    }
    if (!function_exists('wp_generate_attachment_metadata')) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }
    wp_update_attachment_metadata($attach_id, wp_generate_attachment_metadata($attach_id, $file));
    update_post_meta($attach_id, '_lpseo_image_source', 'ai:' . $model);
    update_post_meta($attach_id, '_lpseo_image_prompt', $prompt);
    return (int) $attach_id;
}

/** Available image models from 9Router, cached for 15 minutes. */
function lpseo_image_models() {
    return lpseo_router_models('/models/image');
}

/** Text/chat models from 9Router (/v1/models), cached for 15 minutes. */
function lpseo_text_models() {
    return lpseo_router_models('/models');
}

function lpseo_router_models($path) {
    $transient = 'lpseo_models_' . md5($path);
    $cached = get_transient($transient);
    if (is_array($cached)) {
        return $cached;
    }
    $settings = lpseo_settings();
    $key = lpseo_api_key('router', $settings);
    $url = isset($settings['router_url']) && is_string($settings['router_url']) && $settings['router_url'] !== '' ? rtrim($settings['router_url'], '/') . $path : '';
    if ($key === '' || $url === '') {
        return [];
    }
    $response = wp_safe_remote_get($url, [
        'headers' => ['Authorization' => 'Bearer ' . $key, 'Accept' => 'application/json'],
        'timeout' => 15,
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return [];
    }
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    $models = [];
    foreach (($data['data'] ?? []) as $item) {
        if (is_array($item) && isset($item['id']) && is_string($item['id'])) {
            $models[] = $item['id'];
        }
    }
    set_transient($transient, $models, 15 * MINUTE_IN_SECONDS);
    return $models;
}

/** Local cover fallback (GD) when AI image is unavailable — always gives the LP a hero visual. */
function lpseo_generate_cover_fallback($post_id, array $brief) {
    if (!function_exists('imagecreatetruecolor')) {
        return new WP_Error('gd', 'Ekstensi GD tidak tersedia.');
    }
    $width = 1200; $height = 630;
    $image = imagecreatetruecolor($width, $height);
    $c1 = [30, 58, 95]; $c2 = [18, 40, 63];
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int) ($c1[0] * (1 - $ratio) + $c2[0] * $ratio);
        $g = (int) ($c1[1] * (1 - $ratio) + $c2[1] * $ratio);
        $b = (int) ($c1[2] * (1 - $ratio) + $c2[2] * $ratio);
        imagefilledrectangle($image, 0, $y, $width, $y + 1, imagecolorallocate($image, $r, $g, $b));
    }
    $white = imagecolorallocate($image, 255, 255, 255);
    $gold = imagecolorallocate($image, 231, 182, 92);
    $soft = imagecolorallocate($image, 191, 211, 235);
    $brand = (string) lpseo_brand($brief, lpseo_settings());
    $keyword = trim((string) ($brief['keyword'] ?? ''));
    $market = trim((string) ($brief['market'] ?? ''));
    $font = 'C:/Windows/Fonts/segoeui.ttf';
    $bold = 'C:/Windows/Fonts/segoeuib.ttf';
    $use_ttf = function_exists('imagettftext') && is_readable($bold) && is_readable($font);
    if ($use_ttf) {
        imagettftext($image, 20, 0, 60, 90, $gold, $bold, 'LP SEO GENERATOR');
        $headline = $keyword !== '' ? $keyword : ($brand !== '' ? $brand : 'Local Business');
        // Wrap the headline so long local keywords stay inside the frame.
        $words = preg_split('/\s+/u', $headline) ?: [];
        $line = ''; $y = 190;
        foreach ($words as $word) {
            $trial = $line === '' ? $word : $line . ' ' . $word;
            $box = imagettfbbox(44, 0, $bold, $trial);
            if (is_array($box) && ($box[2] - $box[0]) > 1080 && $line !== '') {
                imagettftext($image, 44, 0, 60, $y, $white, $bold, $line);
                $line = $word; $y += 58;
                if ($y > 430) { break; }
            } else { $line = $trial; }
        }
        if ($line !== '') { imagettftext($image, 44, 0, 60, $y, $white, $bold, $line); }
        $sub = $market !== '' ? 'Area layanan: ' . $market : ($brand !== '' ? $brand : 'Local service');
        imagettftext($image, 24, 0, 60, 540, $soft, $font, $sub);
        imagettftext($image, 16, 0, 60, 585, $soft, $font, 'Cover otomatis - LP SEO Generator');
    } else {
        imagestring($image, 5, 60, 80, 'LP SEO GENERATOR', $gold);
        imagestring($image, 4, 60, 150, mb_substr($keyword ?: ($brand ?: 'Local Business'), 0, 48), $white);
        imagestring($image, 3, 60, 560, 'Cover otomatis - LP SEO Generator', $soft);
    }
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    if (!function_exists('wp_upload_bits')) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
    $name = 'lpseo-cover-' . (int) $post_id . '-' . gmdate('YmdHis') . '.png';
    $upload = wp_upload_bits($name, null, $bytes);
    if (!empty($upload['error']) || empty($upload['file'])) { return new WP_Error('upload', 'Gagal menyimpan cover.'); }
    if (!function_exists('wp_insert_attachment')) { require_once ABSPATH . 'wp-admin/includes/post.php'; }
    $attach_id = wp_insert_attachment([
        'guid' => $upload['url'], 'post_mime_type' => 'image/png',
        'post_title' => 'Cover LP ' . (int) $post_id, 'post_status' => 'inherit', 'post_parent' => (int) $post_id,
    ], $upload['file'], (int) $post_id);
    if (is_wp_error($attach_id)) { return $attach_id; }
    if (!function_exists('wp_update_attachment_metadata')) { require_once ABSPATH . 'wp-admin/includes/image.php'; }
    wp_update_attachment_metadata($attach_id, [
        'width' => $width, 'height' => $height,
        'file' => get_post_meta($attach_id, '_wp_attached_file', true),
        'mime-type' => 'image/png',
    ]);
    update_post_meta($attach_id, '_lpseo_image_source', 'local-cover');
    return (int) $attach_id;
}

/** Register the "Generate gambar" admin action. */
function lpseo_image_hook() {
    add_action('admin_post_lpseo_generate_image', 'lpseo_generate_image_action');
}
add_action('init', 'lpseo_image_hook');

/** Admin action: generate image + set featured image. */
function lpseo_generate_image_action() {
    if (function_exists('lpseo_raise_time_limit')) { lpseo_raise_time_limit(300); }
    $post = lpseo_action_page('generate_image');
    $revision = lpseo_editor_revision($post);
    if (!hash_equals($revision, lpseo_action_revision())) {
        lpseo_return_to_editor($post, 'Versi draft berubah. Buka ulang editor.');
    }
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $settings = lpseo_settings();
    $result = lpseo_generate_image($post->ID, $brief, $settings);
    $notice = 'Gambar hero AI tersimpan sebagai gambar unggulan.';
    if (is_wp_error($result)) {
        // Provider quota/rate-limit must not leave the LP without a hero visual.
        $error_code = $result->get_error_code();
        $fallback = lpseo_generate_cover_fallback($post->ID, $brief);
        if (is_wp_error($fallback)) {
            lpseo_return_to_editor($post, $result->get_error_message());
        }
        $result = $fallback;
        $notice = 'AI gambar sedang dibatasi (' . $error_code . '). Cover lokal dipasang; coba lagi nanti.';
    }
    set_post_thumbnail($post->ID, (int) $result);
    delete_post_meta($post->ID, '_lpseo_approval');
    lpseo_return_to_editor($post, $notice);
}
