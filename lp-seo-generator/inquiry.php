<?php
/**
 * Secure inquiry form for LP pages.
 *
 * Stores inquiries as a private post type, records the LP and detected city,
 * and protects the public endpoint with nonce, honeypot, Cloudflare Turnstile,
 * rate limiting and sanitized validation.
 */
defined('ABSPATH') || exit;

/** Fields that can be enabled in the inquiry form. */
function lpseo_inquiry_field_catalog() {
    return [
        'name' => ['label' => 'Nama', 'type' => 'text', 'required' => true, 'autocomplete' => 'name', 'max' => 80, 'placeholder' => 'Nama Anda'],
        'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'max' => 120, 'placeholder' => 'nama@perusahaan.com'],
        'phone' => ['label' => 'WhatsApp / Telepon', 'type' => 'tel', 'required' => false, 'autocomplete' => 'tel', 'max' => 30, 'placeholder' => '08xxxxxxxxxx'],
        'message' => ['label' => 'Pesan', 'type' => 'textarea', 'required' => true, 'autocomplete' => 'off', 'max' => 2000, 'placeholder' => 'Ceritakan kebutuhan Anda...'],
    ];
}

/** Enabled field keys, in a stable order. */
function lpseo_inquiry_enabled_fields() {
    $settings = lpseo_settings();
    $catalog = lpseo_inquiry_field_catalog();
    $configured = isset($settings['inquiry_fields']) && is_string($settings['inquiry_fields'])
        ? lpseo_parse_terms($settings['inquiry_fields']) : [];
    if (!$configured) {
        return array_keys($catalog);
    }
    $fields = [];
    foreach ($configured as $key) {
        $key = sanitize_key($key);
        if (isset($catalog[$key]) && !in_array($key, $fields, true)) {
            $fields[] = $key;
        }
    }
    return $fields ?: array_keys($catalog);
}

/** Whether an inquiry form is active globally and for this LP. */
function lpseo_inquiry_is_enabled($lp_id = 0) {
    $settings = lpseo_settings();
    $global = !array_key_exists('inquiry_enabled', $settings) ? 1 : (int) $settings['inquiry_enabled'];
    if ($global !== 1) {
        return false;
    }
    if ((int) $lp_id > 0) {
        $brief = get_post_meta((int) $lp_id, '_lpseo_brief', true);
        $override = is_array($brief) && isset($brief['inquiry_enabled']) ? (string) $brief['inquiry_enabled'] : 'auto';
        if ($override === '0') { return false; }
        if ($override === '1') { return true; }
    }
    return true;
}

/** Client IP: only trust the Cloudflare header when explicitly enabled. */
function lpseo_inquiry_client_ip() {
    $settings = lpseo_settings();
    $ip = '';
    if (!empty($settings['inquiry_trust_cf']) && isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = (string) $_SERVER['REMOTE_ADDR'];
    }
    $ip = trim($ip);
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

/** Never store a raw IP; a salted hash is enough for throttling and audits. */
function lpseo_inquiry_ip_hash($ip) {
    return substr((string) wp_hash('lpseo-inquiry|' . (string) $ip), 0, 24);
}

/** Resolve a city from Cloudflare headers, then a privacy-friendly fallback API. */
function lpseo_inquiry_city($ip, $ip_hash) {
    $settings = lpseo_settings();
    $provider = isset($settings['inquiry_geo_provider']) && is_string($settings['inquiry_geo_provider'])
        ? $settings['inquiry_geo_provider'] : 'auto';
    $cache_key = 'lpseo_city_' . $ip_hash;
    $cached = get_transient($cache_key);
    if (is_string($cached) && $cached !== '') {
        return $cached;
    }

    $city = '';
    if ($provider === 'cloudflare' || $provider === 'auto') {
        if (isset($_SERVER['HTTP_CF_IPCITY']) && trim((string) $_SERVER['HTTP_CF_IPCITY']) !== '') {
            $city = (string) $_SERVER['HTTP_CF_IPCITY'];
        } elseif (isset($_SERVER['HTTP_CF_IPCOUNTRY']) && trim((string) $_SERVER['HTTP_CF_IPCOUNTRY']) !== '') {
            $city = (string) $_SERVER['HTTP_CF_IPCOUNTRY'];
        }
    }
    if ($city !== '') {
        $city = substr(sanitize_text_field($city), 0, 80);
        set_transient($cache_key, $city, DAY_IN_SECONDS);
        return $city;
    }

    if (($provider === 'ipapi' || $provider === 'auto') && $ip !== '' &&
        filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $url = 'https://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,city,regionName,country';
        $response = wp_safe_remote_get($url, ['timeout' => 3]);
        if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $data = json_decode(wp_remote_retrieve_body($response), true);
            if (is_array($data) && ($data['status'] ?? '') === 'success') {
                $parts = array_filter([$data['city'] ?? '', $data['regionName'] ?? ''], 'is_string');
                $city = substr(sanitize_text_field(implode(', ', $parts)), 0, 80);
            }
        }
    }
    if ($city !== '') {
        set_transient($cache_key, $city, DAY_IN_SECONDS);
    }
    return $city;
}

/** Verify Cloudflare Turnstile when enabled. Disabled = allow (for non-CF setups). */
function lpseo_inquiry_verify_turnstile($token, $ip) {
    $settings = lpseo_settings();
    if (empty($settings['turnstile_enabled'])) {
        return true;
    }
    $secret = isset($settings['turnstile_secret_key']) ? trim((string) $settings['turnstile_secret_key']) : '';
    $token = is_string($token) ? trim($token) : '';
    if ($secret === '' || $token === '') {
        return false;
    }
    $response = wp_safe_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'timeout' => 10,
        'body' => ['secret' => $secret, 'response' => $token, 'remoteip' => $ip],
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || empty($data['success'])) {
        return false;
    }
    // Replay window: a solved challenge must be recent.
    $issued = isset($data['challenge_ts']) ? strtotime((string) $data['challenge_ts']) : false;
    if ($issued && abs(time() - $issued) > 300) {
        return false;
    }
    return true;
}

/** Fixed, sanitized messages for query-string status codes. */
function lpseo_inquiry_notice($status, $code) {
    if ($status === 'success') {
        $settings = lpseo_settings();
        $custom = isset($settings['inquiry_success_text']) ? trim((string) $settings['inquiry_success_text']) : '';
        return ['success', $custom !== '' ? $custom :
            'Pesan Anda sudah kami terima. Kami akan menghubungi Anda melalui kontak yang diberikan.'];
    }
    if ($status !== 'error') {
        return ['', ''];
    }
    $messages = [
        'nonce' => 'Form kedaluwarsa. Muat ulang halaman dan coba lagi.',
        'spam' => 'Pengiriman ditolak oleh filter anti-spam.',
        'rate' => 'Terlalu banyak pengiriman. Silakan coba lagi beberapa saat.',
        'turnstile' => 'Verifikasi Cloudflare Turnstile gagal. Silakan coba lagi.',
        'name' => 'Nama wajib diisi (maksimal 80 karakter).',
        'email' => 'Alamat email tidak valid.',
        'phone' => 'Nomor telepon terlalu panjang.',
        'message' => 'Pesan wajib diisi antara 10 sampai 2000 karakter.',
        'disabled' => 'Form inquiry tidak tersedia untuk halaman ini.',
        'storage' => 'Pesan gagal disimpan. Silakan coba lagi.',
    ];
    return ['error', $messages[$code] ?? 'Pengiriman gagal. Periksa isian dan coba lagi.'];
}

/** Render the public form. Returns an empty string when disabled. */
function lpseo_inquiry_form_html($lp_id) {
    $lp_id = (int) $lp_id;
    if (!lpseo_inquiry_is_enabled($lp_id)) {
        return '';
    }
    $settings = lpseo_settings();
    $fields = lpseo_inquiry_enabled_fields();
    $catalog = lpseo_inquiry_field_catalog();
    $title = isset($settings['inquiry_title']) && trim((string) $settings['inquiry_title']) !== ''
        ? trim((string) $settings['inquiry_title']) : 'Minta penawaran';
    $button = isset($settings['inquiry_button_text']) && trim((string) $settings['inquiry_button_text']) !== ''
        ? trim((string) $settings['inquiry_button_text']) : 'Kirim inquiry';
    $seq = isset($GLOBALS['lpseo_inquiry_form_seq']) ? (int) $GLOBALS['lpseo_inquiry_form_seq'] + 1 : 1;
    $GLOBALS['lpseo_inquiry_form_seq'] = $seq;
    $form_id = 'lpseo-inquiry-' . $lp_id . '-' . $seq;

    $status = isset($_GET['lpseo_inquiry']) ? sanitize_key((string) $_GET['lpseo_inquiry']) : '';
    $code = isset($_GET['lpseo_inquiry_code']) ? sanitize_key((string) $_GET['lpseo_inquiry_code']) : '';
    $notice = lpseo_inquiry_notice($status, $code);

    $turnstile = !empty($settings['turnstile_enabled']) &&
        isset($settings['turnstile_site_key']) && trim((string) $settings['turnstile_site_key']) !== '';
    if ($turnstile) {
        wp_enqueue_script('lpseo-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [], null, true);
    }

    $html = '<section class="lpseo-inquiry" id="lpseo-inquiry" aria-labelledby="' . esc_attr($form_id . '-title') . '">';
    $html .= '<h2 id="' . esc_attr($form_id . '-title') . '">' . esc_html($title) . '</h2>';
    $html .= '<p class="lpseo-inquiry-intro">' . esc_html('Ceritakan kebutuhan Anda. Kami akan membalas melalui kontak yang Anda berikan.') . '</p>';
    if ($notice[0] !== '') {
        $html .= '<p class="lpseo-inquiry-notice lpseo-inquiry-' . esc_attr($notice[0]) . '" role="status">' . esc_html($notice[1]) . '</p>';
    }
    $html .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lpseo-inquiry-form">';
    $html .= '<input type="hidden" name="action" value="lpseo_inquiry">';
    $html .= '<input type="hidden" name="lpseo_lp_id" value="' . (int) $lp_id . '">';
    $html .= '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('lpseo_inquiry_' . $lp_id)) . '">';

    foreach ($fields as $key) {
        if (!isset($catalog[$key])) { continue; }
        $cfg = $catalog[$key];
        $input_id = esc_attr($form_id . '-' . $key);
        $name = 'lpseo_inquiry[' . $key . ']';
        $html .= '<div class="lpseo-inquiry-field">';
        $html .= '<label for="' . $input_id . '">' . esc_html($cfg['label']) .
            ($cfg['required'] ? ' <span aria-hidden="true">*</span>' : '') . '</label>';
        $attributes = 'id="' . $input_id . '" name="' . esc_attr($name) . '" maxlength="' . (int) $cfg['max'] . '"' .
            ($cfg['required'] ? ' required' : '') . ' autocomplete="' . esc_attr($cfg['autocomplete']) . '"';
        if ($cfg['type'] === 'textarea') {
            $html .= '<textarea ' . $attributes . ' rows="5" placeholder="' . esc_attr($cfg['placeholder']) . '"></textarea>';
        } else {
            $html .= '<input ' . $attributes . ' type="' . esc_attr($cfg['type']) . '" placeholder="' . esc_attr($cfg['placeholder']) . '">';
        }
        $html .= '</div>';
    }

    // Honeypot: hidden from humans and assistive tech, tempting to bots.
    $html .= '<p class="lpseo-inquiry-hp" aria-hidden="true"><label for="' . esc_attr($form_id . '-website') . '">Situs web' .
        '<input id="' . esc_attr($form_id . '-website') . '" type="text" name="lpseo_website" tabindex="-1" autocomplete="off"></label></p>';

    if ($turnstile) {
        $html .= '<div class="cf-turnstile" data-sitekey="' . esc_attr(trim((string) $settings['turnstile_site_key'])) . '" data-theme="auto"></div>';
    }

    $html .= '<button type="submit" class="lpseo-cta">' . esc_html($button) . '</button>';
    $html .= '</form></section>';
    return $html;
}

/** Shortcode: [lpseo_inquiry] or [lpseo_inquiry lp_id="123"]. */
function lpseo_inquiry_shortcode($atts) {
    $atts = is_array($atts) ? $atts : [];
    $lp_id = isset($atts['lp_id']) ? (int) $atts['lp_id'] : (function_exists('get_the_ID') ? (int) get_the_ID() : 0);
    return lpseo_inquiry_form_html($lp_id);
}
add_shortcode('lpseo_inquiry', 'lpseo_inquiry_shortcode');

/** Public POST endpoint: validate, throttle, verify, store. */
function lpseo_inquiry_handle_submit() {
    $lp_id = absint($_POST['lpseo_lp_id'] ?? 0);
    $finish = static function ($status, $code = '') use ($lp_id) {
        $url = function_exists('get_permalink') ? (string) get_permalink($lp_id) : home_url('/');
        $url = function_exists('lpseo_clean_url') ? lpseo_clean_url($url) : $url;
        $join = strpos($url, '?') === false ? '?' : '&';
        $url .= $join . 'lpseo_inquiry=' . rawurlencode($status);
        if ($code !== '') { $url .= '&lpseo_inquiry_code=' . rawurlencode($code); }
        wp_safe_redirect($url);
        exit;
    };

    if ($lp_id < 1 || !lpseo_inquiry_is_enabled($lp_id) || !get_post($lp_id)) {
        $finish('error', 'disabled');
    }
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'lpseo_inquiry_' . $lp_id)) {
        $finish('error', 'nonce');
    }
    if (trim((string) ($_POST['lpseo_website'] ?? '')) !== '') {
        $finish('error', 'spam');
    }

    $settings = lpseo_settings();
    $ip = lpseo_inquiry_client_ip();
    $ip_hash = lpseo_inquiry_ip_hash($ip);
    $limit = max(1, min(20, (int) ($settings['inquiry_rate_limit'] ?? 5)));
    $window = max(60, min(86400, (int) ($settings['inquiry_rate_window'] ?? 3600)));
    $rate_key = 'lpseo_inquiry_rl_' . $ip_hash;
    $count = (int) get_transient($rate_key);
    if ($count >= $limit) {
        $finish('error', 'rate');
    }
    set_transient($rate_key, $count + 1, $window);

    if (!lpseo_inquiry_verify_turnstile($_POST['cf-turnstile-response'] ?? '', $ip)) {
        $finish('error', 'turnstile');
    }

    $raw = isset($_POST['lpseo_inquiry']) && is_array($_POST['lpseo_inquiry']) ? $_POST['lpseo_inquiry'] : [];
    $values = [];
    foreach (lpseo_inquiry_enabled_fields() as $key) {
        $value = isset($raw[$key]) && is_string($raw[$key]) ? sanitize_textarea_field($raw[$key]) : '';
        $values[$key] = trim($value);
    }
    $name = isset($values['name']) ? $values['name'] : '';
    $email = isset($values['email']) ? sanitize_email($values['email']) : '';
    $phone = isset($values['phone']) ? $values['phone'] : '';
    $message = isset($values['message']) ? $values['message'] : '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { $finish('error', 'name'); }
    if ($email === '' || !is_email($email)) { $finish('error', 'email'); }
    if ($phone !== '' && mb_strlen($phone) > 30) { $finish('error', 'phone'); }
    if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) { $finish('error', 'message'); }

    $city = lpseo_inquiry_city($ip, $ip_hash);
    $post_id = wp_insert_post(wp_slash([
        'post_type' => 'lpseo_inquiry', 'post_status' => 'publish',
        'post_title' => mb_substr($name, 0, 60) . ($city !== '' ? ' — ' . $city : ''),
    ]), true);
    if (is_wp_error($post_id) || !$post_id) {
        $finish('error', 'storage');
    }
    $meta = [
        'lp_id' => $lp_id, 'lp_title' => get_the_title($lp_id), 'city' => $city,
        'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message,
        'ip_hash' => $ip_hash, 'created' => time(), 'turnstile' => empty($settings['turnstile_enabled']) ? 0 : 1,
        'status' => 'new',
    ];
    foreach ($meta as $key => $value) {
        update_post_meta((int) $post_id, '_lpseo_inquiry_' . $key, $value);
    }
    lpseo_inquiry_notify((int) $post_id, $meta);
    $finish('success');
}
add_action('admin_post_nopriv_lpseo_inquiry', 'lpseo_inquiry_handle_submit');
add_action('admin_post_lpseo_inquiry', 'lpseo_inquiry_handle_submit');

/** Optional plain-text email notification. */
function lpseo_inquiry_notify($inquiry_id, array $meta) {
    $settings = lpseo_settings();
    $to = isset($settings['inquiry_notify_email']) ? sanitize_email((string) $settings['inquiry_notify_email']) : '';
    if ($to === '' || !is_email($to)) {
        return;
    }
    $subject = 'Inquiry baru LP: ' . ($meta['lp_title'] ?? '-');
    $lines = [
        'LP: ' . ($meta['lp_title'] ?? '-'),
        'Kota/IP: ' . (($meta['city'] ?? '') !== '' ? $meta['city'] : 'tidak terdeteksi'),
        'Nama: ' . ($meta['name'] ?? '-'),
        'Email: ' . ($meta['email'] ?? '-'),
        'Telepon: ' . ($meta['phone'] ?? '-'),
        '',
        ($meta['message'] ?? ''),
        '',
        'Lihat: ' . admin_url('admin.php?page=lpseo-inquiry'),
    ];
    wp_mail($to, $subject, implode("\n", $lines), ['Content-Type: text/plain; charset=UTF-8']);
}

/** Register the private inquiry post type. */
function lpseo_inquiry_register_post_type() {
    register_post_type('lpseo_inquiry', [
        'labels' => ['name' => 'Inquiry LP', 'singular_name' => 'Inquiry'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => false,
        'exclude_from_search' => true, 'publicly_queryable' => false, 'rewrite' => false, 'query_var' => false,
        'capability_type' => 'post', 'map_meta_cap' => true,
        'supports' => ['title'], 'has_archive' => false,
    ]);
}
add_action('init', 'lpseo_inquiry_register_post_type');

/** Count inquiries, optionally filtered by LP and status. */
function lpseo_inquiry_count($lp_id = 0, $status = '') {
    $args = [
        'post_type' => 'lpseo_inquiry', 'post_status' => 'publish', 'numberposts' => -1,
        'fields' => 'ids', 'suppress_filters' => true,
    ];
    if ((int) $lp_id > 0) {
        $args['meta_query'] = [[
            'key' => '_lpseo_inquiry_lp_id', 'value' => (int) $lp_id, 'compare' => '=', 'type' => 'NUMERIC',
        ]];
    }
    $ids = get_posts($args);
    if ($status !== '') {
        $ids = array_values(array_filter((array) $ids, static function ($id) use ($status) {
            return get_post_meta((int) $id, '_lpseo_inquiry_status', true) === $status;
        }));
    }
    return count((array) $ids);
}

/** Recent inquiries for a single LP (used in the LP workspace). */
function lpseo_inquiry_recent($lp_id, $limit = 5) {
    return get_posts([
        'post_type' => 'lpseo_inquiry', 'post_status' => 'publish', 'numberposts' => max(1, min(20, (int) $limit)),
        'suppress_filters' => true,
        'meta_query' => [[
            'key' => '_lpseo_inquiry_lp_id', 'value' => (int) $lp_id, 'compare' => '=', 'type' => 'NUMERIC',
        ]],
    ]);
}

/** Admin list page with LP/city/status columns and status actions. */
function lpseo_inquiry_list_page() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $lp_filter = absint($_GET['lp_id'] ?? 0);
    $status_filter = isset($_GET['inquiry_status']) ? sanitize_key((string) $_GET['inquiry_status']) : '';
    if (!in_array($status_filter, ['', 'new', 'read', 'replied'], true)) {
        $status_filter = '';
    }
    $args = [
        'post_type' => 'lpseo_inquiry', 'post_status' => 'publish', 'numberposts' => 50,
        'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => true,
    ];
    $meta_query = [];
    if ($lp_filter > 0) {
        $meta_query[] = ['key' => '_lpseo_inquiry_lp_id', 'value' => $lp_filter, 'compare' => '=', 'type' => 'NUMERIC'];
    }
    if ($status_filter !== '') {
        $meta_query[] = ['key' => '_lpseo_inquiry_status', 'value' => $status_filter, 'compare' => '='];
    }
    if ($meta_query) { $args['meta_query'] = $meta_query; }
    $items = get_posts($args);

    echo '<div class="wrap lpseo-admin"><h1>' . esc_html('Inquiry masuk') . '</h1>';
    echo '<p class="lpseo-admin-intro">' . esc_html('Pesan dari form inquiry LP. LP, kota, dan status tercatat otomatis; alamat IP hanya disimpan sebagai hash.') . '</p>';
    echo '<form method="get" class="lpseo-inquiry-filters">';
    echo '<input type="hidden" name="page" value="lpseo-inquiry">';
    echo '<label>' . esc_html('LP') . ' <select name="lp_id"><option value="0">' . esc_html('Semua') . '</option>';
    foreach (lpseo_managed_pages() as $page) {
        echo '<option value="' . (int) $page->ID . '"' . selected($lp_filter, (int) $page->ID, false) . '>' .
            esc_html(get_the_title($page->ID)) . '</option>';
    }
    echo '</select></label> ';
    echo '<label>' . esc_html('Status') . ' <select name="inquiry_status">';
    foreach (['' => 'Semua', 'new' => 'Baru', 'read' => 'Dibaca', 'replied' => 'Dibalas'] as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($status_filter, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label> <button class="button">' . esc_html('Filter') . '</button></form>';

    echo '<table class="widefat striped lpseo-inquiry-table"><thead><tr>';
    foreach (['Waktu', 'LP', 'Kota', 'Nama', 'Kontak', 'Status', 'Aksi'] as $column) {
        echo '<th scope="col">' . esc_html($column) . '</th>';
    }
    echo '</tr></thead><tbody>';
    if (!$items) {
        echo '<tr><td colspan="7">' . esc_html('Belum ada inquiry.') . '</td></tr>';
    }
    foreach ($items as $item) {
        $id = (int) $item->ID;
        $lp_id = (int) get_post_meta($id, '_lpseo_inquiry_lp_id', true);
        $city = (string) get_post_meta($id, '_lpseo_inquiry_city', true);
        $name = (string) get_post_meta($id, '_lpseo_inquiry_name', true);
        $email = (string) get_post_meta($id, '_lpseo_inquiry_email', true);
        $phone = (string) get_post_meta($id, '_lpseo_inquiry_phone', true);
        $status = (string) get_post_meta($id, '_lpseo_inquiry_status', true);
        $message = (string) get_post_meta($id, '_lpseo_inquiry_message', true);
        echo '<tr>';
        echo '<td>' . esc_html(get_the_time('Y-m-d H:i', $item)) . '</td>';
        echo '<td>' . esc_html((string) get_post_meta($id, '_lpseo_inquiry_lp_title', true)) .
            ' <small>#' . $lp_id . '</small></td>';
        echo '<td>' . esc_html($city !== '' ? $city : '-') . '</td>';
        echo '<td><strong>' . esc_html($name) . '</strong><br><small>' . esc_html(mb_substr($message, 0, 90)) . '</small></td>';
        echo '<td>' . esc_html($email) . ($phone !== '' ? '<br>' . esc_html($phone) : '') . '</td>';
        echo '<td>' . esc_html($status) . '</td>';
        echo '<td><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_inquiry_status">';
        echo '<input type="hidden" name="inquiry_id" value="' . $id . '">';
        wp_nonce_field('lpseo_inquiry_status_' . $id);
        echo '<select name="inquiry_new_status" aria-label="' . esc_attr('Ubah status inquiry ' . $id) . '">';
        foreach (['new' => 'Baru', 'read' => 'Dibaca', 'replied' => 'Dibalas'] as $key => $label) {
            echo '<option value="' . esc_attr($key) . '"' . selected($status, $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select> <button class="button button-small">' . esc_html('Simpan') . '</button></form></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

/** Update inquiry status from the admin list. */
function lpseo_inquiry_status_action() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $id = absint($_POST['inquiry_id'] ?? 0);
    check_admin_referer('lpseo_inquiry_status_' . $id);
    $status = sanitize_key((string) ($_POST['inquiry_new_status'] ?? ''));
    if (in_array($status, ['new', 'read', 'replied'], true)) {
        update_post_meta($id, '_lpseo_inquiry_status', $status);
    }
    wp_safe_redirect(admin_url('admin.php?page=lpseo-inquiry'));
    exit;
}
add_action('admin_post_lpseo_inquiry_status', 'lpseo_inquiry_status_action');

/** Toggle the inquiry form for one LP from its workspace. */
function lpseo_inquiry_toggle_action() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $lp_id = absint($_POST['lp_post_id'] ?? 0);
    check_admin_referer('lpseo_lp_inquiry_' . $lp_id);
    $value = sanitize_key((string) ($_POST['inquiry_enabled'] ?? 'auto'));
    if (!in_array($value, ['auto', '0', '1'], true)) { $value = 'auto'; }
    $brief = get_post_meta($lp_id, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $brief['inquiry_enabled'] = $value;
    update_post_meta($lp_id, '_lpseo_brief', $brief);
    wp_safe_redirect(admin_url('admin.php?page=lpseo-lp&post=' . $lp_id . '&tab=inquiry'));
    exit;
}
add_action('admin_post_lpseo_lp_inquiry_toggle', 'lpseo_inquiry_toggle_action');
