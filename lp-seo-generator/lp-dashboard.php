<?php
/** Per-LP workspace: one place with tabs (Ringkasan, Konten, SEO, Tampilan, Topik SILO, Artikel, Review). */
defined('ABSPATH') || exit;

function lpseo_lp_url($post_id, $tab = '', $message = '') {
    $args = ['page' => 'lpseo-lp', 'lp_post_id' => (int) $post_id];
    if ($tab !== '') {
        $args['tab'] = $tab;
    }
    if ($message !== '') {
        $args['lpseo_msg'] = $message;
    }
    return lpseo_clean_url(add_query_arg($args, admin_url('admin.php')));
}

function lpseo_lp_current() {
    $id = isset($_REQUEST['lp_post_id']) && is_scalar($_REQUEST['lp_post_id']) ? absint($_REQUEST['lp_post_id']) : 0;
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_type !== 'page' || !current_user_can('edit_post', $id)) {
        return null;
    }
    return $post;
}

/** Theme switch from admin (global per LP). */
add_action('admin_post_lpseo_lp_theme', function () {
    $post = lpseo_lp_current();
    if (!$post) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    check_admin_referer('lpseo_lp_theme_' . $post->ID);
    $theme = isset($_POST['theme']) && $_POST['theme'] === 'dark' ? 'dark' : 'light';
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $brief['theme'] = $theme;
    update_post_meta($post->ID, '_lpseo_brief', wp_slash($brief));
    set_transient('lpseo_lp_notice_' . get_current_user_id(), 'Tampilan LP diubah ke ' . $theme . '.', 120);
    wp_safe_redirect(lpseo_lp_url($post->ID, 'tampilan'));
    exit;
});

add_action('admin_post_lpseo_lp_fix_url', function () {
    $post = lpseo_lp_current();
    if (!$post) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    check_admin_referer('lpseo_lp_fix_url_' . $post->ID);
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $brief['parent_path'] = function_exists('lpseo_derive_parent_path')
        ? lpseo_derive_parent_path($brief['keyword'] ?? '', $brief['market'] ?? '', $brief['type'] ?? 'service')
        : 'jasa/website';
    $brief['slug'] = sanitize_title($brief['market'] ?? $post->post_name);
    update_post_meta($post->ID, '_lpseo_brief', wp_slash($brief));
    lpseo_apply_url_structure($post->ID, $brief);
    if (function_exists('flush_rewrite_rules')) { flush_rewrite_rules(false); }
    set_transient('lpseo_lp_notice_' . get_current_user_id(), 'Struktur URL diperbaiki: /' . $brief['parent_path'] . '/' . $brief['slug'] . '/', 120);
    wp_safe_redirect(lpseo_lp_url($post->ID, 'seo'));
    exit;
});

function lpseo_lp_tabs() {
    return [
        'ringkasan' => 'Ringkasan', 'konten' => 'Konten', 'seo' => 'SEO', 'tampilan' => 'Tampilan',
        'inquiry' => 'Inquiry', 'silo' => 'Topik SILO', 'artikel' => 'Artikel', 'review' => 'Review',
    ];
}

function lpseo_lp_dashboard_page() {
    $post = lpseo_lp_current();
    if (!$post) {
        wp_die(esc_html('LP tidak ditemukan atau akses ditolak.'), '', ['response' => 403]);
    }
    $tabs = lpseo_lp_tabs();
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'ringkasan';
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $settings = lpseo_settings();
    $theme = isset($brief['theme']) && $brief['theme'] !== '' ? $brief['theme'] : ($settings['theme'] ?? 'light');
    $revision = lpseo_readiness($post->ID);
    $approval = get_post_meta($post->ID, '_lpseo_approval', true);
    $approved = $revision !== '' && is_array($approval) && ($approval['revision'] ?? '') === $revision;

    echo '<div class="wrap lpseo-admin lpseo-workspace">';
    echo '<h1>' . esc_html($post->post_title) . '</h1>';
    echo '<p class="lpseo-hint">' . esc_html('Status: ' . get_post_status_object($post->post_status)->label . ' · ' . ($approved ? 'Disetujui' : 'Menunggu review')) . '</p>';
    echo '<p><a class="button button-primary" href="' . esc_url(get_permalink($post->ID)) . '" target="_blank">' . esc_html('Lihat LP') . '</a> ' .
        '<a class="button" href="' . esc_url(get_edit_post_link($post->ID, 'raw')) . '">' . esc_html('Edit teks (WP)') . '</a> ' .
        '<a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-pages')) . '">' . esc_html('Kembali ke daftar') . '</a></p>';
    $notice_key = 'lpseo_lp_notice_' . get_current_user_id();
    $notice = get_transient($notice_key);
    if (is_string($notice)) {
        delete_transient($notice_key);
        echo '<p role="status" class="lpseo-notice">' . esc_html($notice) . '</p>';
    }
    echo '<nav class="lpseo-lp-tabs" aria-label="' . esc_attr('Tab workspace LP') . '">';
    foreach ($tabs as $key => $label) {
        echo '<a class="' . ($key === $tab ? 'current' : '') . '" href="' . esc_url(lpseo_lp_url($post->ID, $key)) . '">' . esc_html($label) . '</a> ';
    }
    echo '</nav><div class="lpseo-lp-panel">';

    if ($tab === 'ringkasan') {
        echo '<h2>Ringkasan</h2>';
        echo '<p>Keyword: <strong>' . esc_html($brief['keyword'] ?? '-') . '</strong> · Kota: ' . esc_html($brief['market'] ?? '-') . '</p>';
        echo '<p>Brand: ' . esc_html(lpseo_brand($brief, $settings)) . ' · Tampilan: ' . esc_html($theme) . '</p>';
        echo '<p>Content support: ' . (lpseo_can_generate_support($post->ID) ? 'Memenuhi syarat' : 'Terkunci') . '</p>';
        echo '<p><a class="button" href="' . esc_url(lpseo_lp_url($post->ID, 'silo')) . '">' . esc_html('Kelola topik SILO') . '</a></p>';
    } elseif ($tab === 'konten') {
        echo '<h2>Konten</h2>';
        $content = (string) $post->post_content;
        echo '<p>Section terdeteksi: ' . substr_count($content, 'class="lpseo-section"') . ' · Price card: ' . substr_count($content, 'lpseo-price-card') . '</p>';
        echo '<p class="lpseo-hint">' . esc_html('Copy ditulis AI dari data brief. Untuk sunting manual, gunakan editor WordPress.') . '</p>';
        echo '<p>' . lpseo_get_action_link_html($post, 'generate', 'Generate ulang LP', lpseo_editor_revision($post)) . '</p>';
    } elseif ($tab === 'seo') {
        echo '<h2>SEO</h2>';
        echo '<p>SEO title: ' . esc_html(lpseo_seo_title_text($post->ID)) . '</p>';
        echo '<p>Meta description: ' . esc_html(lpseo_seo_description_text($post->ID)) . '</p>';
        echo '<p>Canonical: <a href="' . esc_url(lpseo_canonical()) . '">' . esc_html(lpseo_canonical()) . '</a></p>';
        $brief_path = isset($brief['parent_path']) && $brief['parent_path'] !== '' ? trim($brief['parent_path'], '/') : 'jasa/website';
        echo '<p>Struktur URL: /' . esc_html($brief_path . '/' . $post->post_name) . '/</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_lp_fix_url"><input type="hidden" name="lp_post_id" value="' . (int) $post->ID . '">';
        wp_nonce_field('lpseo_lp_fix_url_' . $post->ID);
        echo '<button class="button">' . esc_html('Sesuaikan URL dari keyword') . '</button></form>';
    } elseif ($tab === 'tampilan') {
        echo '<h2>Tampilan LP</h2>';
        echo '<p class="lpseo-hint">' . esc_html('Pilih tema LP. Pengunjung akan melihat tema ini; Anda bisa mengganti kapan saja.') . '</p>';
        foreach (['light' => 'Terang', 'dark' => 'Gelap'] as $key => $label) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
            echo '<input type="hidden" name="action" value="lpseo_lp_theme"><input type="hidden" name="lp_post_id" value="' . (int) $post->ID . '"><input type="hidden" name="theme" value="' . esc_attr($key) . '">';
            wp_nonce_field('lpseo_lp_theme_' . $post->ID);
            echo '<button class="button ' . ($theme === $key ? 'button-primary' : '') . '">' . esc_html($label) . '</button></form> ';
        }
        echo '<p><a class="button" href="' . esc_url(get_permalink($post->ID)) . '" target="_blank">' . esc_html('Lihat hasil') . '</a></p>';
        if (!empty($settings['image_model'])) {
            echo '<p>' . lpseo_get_action_link_html($post, 'generate_image', 'Generate gambar AI', lpseo_editor_revision($post)) . '</p>';
        }
    } elseif ($tab === 'inquiry') {
        echo '<h2>Form inquiry</h2>';
        $override = isset($brief['inquiry_enabled']) && in_array((string) $brief['inquiry_enabled'], ['auto', '0', '1'], true)
            ? (string) $brief['inquiry_enabled'] : 'auto';
        echo '<p class="lpseo-hint">' . esc_html('Aktif/nonaktifkan form pada LP ini. Status-default diatur di Pengaturan. LP dan kota pengirim tercatat otomatis di menu Inquiry.') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_lp_inquiry_toggle">';
        echo '<input type="hidden" name="lp_post_id" value="' . (int) $post->ID . '">';
        wp_nonce_field('lpseo_lp_inquiry_' . $post->ID);
        echo '<label for="lpseo-inquiry-toggle">' . esc_html('Form inquiry') . '</label> ';
        echo '<select id="lpseo-inquiry-toggle" name="inquiry_enabled">';
        foreach (['auto' => 'Ikuti pengaturan', '1' => 'Aktif', '0' => 'Nonaktif'] as $key => $label) {
            echo '<option value="' . esc_attr($key) . '"' . selected($override, $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select> <button class="button button-primary">' . esc_html('Simpan') . '</button></form>';
        $recent = function_exists('lpseo_inquiry_recent') ? lpseo_inquiry_recent($post->ID, 5) : [];
        echo '<p><strong>' . esc_html('Inquiry terakhir') . ':</strong> ' .
            (function_exists('lpseo_inquiry_count') ? (int) lpseo_inquiry_count($post->ID) : 0) . '</p>';
        if ($recent) {
            echo '<ul>';
            foreach ($recent as $inquiry) {
                echo '<li>' . esc_html(get_the_time('Y-m-d H:i', $inquiry)) . ' — ' .
                    esc_html((string) get_post_meta($inquiry->ID, '_lpseo_inquiry_name', true)) . ' (' .
                    esc_html((string) get_post_meta($inquiry->ID, '_lpseo_inquiry_city', true)) . ')</li>';
            }
            echo '</ul>';
        }
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-inquiry&lp_id=' . $post->ID)) . '">' .
            esc_html('Lihat semua inquiry LP ini') . '</a></p>';
    } elseif ($tab === 'silo') {
        echo '<h2>Topik SILO</h2>';
        echo '<p class="lpseo-hint">' . esc_html('Ide dibuat AI memakai keyword utama sebagai silo head; topik tidak boleh menduplikasi keyword utama.') . '</p>';
        echo '<p><a class="button button-secondary" href="' . esc_url(lpseo_topics_url($post->ID)) . '">' . esc_html('Buka dashboard topik penuh') . '</a></p>';
        echo '<h3>Tambah topik manual</h3>';
        echo '<form class="lpseo-topic-add" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="lpseo_topic_add"><input type="hidden" name="lp_post_id" value="' . (int) $post->ID . '"><input type="hidden" name="lpseo_from" value="lp">';
        wp_nonce_field('lpseo_topics_manage_' . $post->ID);
        echo '<label>Judul <input type="text" name="topic_title" class="regular-text"></label> ';
        echo '<label>Keyword <input type="text" name="topic_keyword" class="regular-text"></label> ';
        echo '<label>Funnel <select name="topic_funnel"><option value="tofu">TOFU</option><option value="mofu">MOFU</option><option value="bofu">BOFU</option></select></label> ';
        echo '<button class="button">Tambah</button></form>';
        echo '<h3>Daftar topik</h3><table class="widefat striped"><thead><tr><th>Judul</th><th>Keyword</th><th>Funnel</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        $topics = get_post_meta($post->ID, '_lpseo_topics', true);
        $topics = is_array($topics) ? array_values($topics) : [];
        foreach ($topics as $index => $topic) {
            if (!is_array($topic)) {
                continue;
            }
            echo '<tr><td>' . esc_html($topic['title'] ?? '') . '</td><td>' . esc_html($topic['keyword'] ?? '') . '</td><td>' . esc_html(strtoupper($topic['funnel'] ?? 'tofu')) . '</td><td>' . esc_html($topic['status'] ?? 'idea') . '</td><td>';
            foreach ([['lpseo_topic_status', 'approved', 'Approve'], ['lpseo_topic_status', 'rejected', 'Tolak'], ['lpseo_topic_draft', '', 'Generate'], ['lpseo_topic_delete', '', 'Hapus']] as $action) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
                echo '<input type="hidden" name="action" value="' . esc_attr($action[0]) . '"><input type="hidden" name="lp_post_id" value="' . (int) $post->ID . '"><input type="hidden" name="lpseo_from" value="lp"><input type="hidden" name="topic_index" value="' . (int) $index . '">';
                if ($action[1] !== '') {
                    echo '<input type="hidden" name="topic_status" value="' . esc_attr($action[1]) . '">';
                }
                wp_nonce_field('lpseo_topics_manage_' . $post->ID);
                echo '<button class="button button-small">' . esc_html($action[2]) . '</button></form> ';
            }
            echo '</td></tr>';
        }
        if (!$topics) {
            echo '<tr><td colspan="5">' . esc_html('Belum ada topik. Klik dashboard topik untuk generate ide AI.') . '</td></tr>';
        }
        echo '</tbody></table>';
    } elseif ($tab === 'artikel') {
        echo '<h2>Artikel pendukung</h2>';
        $posts = get_posts([
            'post_type' => 'post', 'post_status' => ['draft', 'pending', 'publish'], 'numberposts' => -1,
            'meta_key' => '_lpseo_lp_post_id', 'meta_value' => (string) $post->ID, 'suppress_filters' => true,
        ]);
        if ($posts) {
            echo '<ul>';
            foreach ($posts as $article) {
                echo '<li><a href="' . esc_url(get_edit_post_link($article->ID, 'raw')) . '">' . esc_html($article->post_title) . '</a> — ' . esc_html($article->post_status) . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . esc_html('Belum ada artikel. Generate dari tab Topik SILO.') . '</p>';
        }
    } else {
        echo '<h2>Review & approval</h2>';
        echo '<p>' . ($approved ? 'Versi ini disetujui.' : 'Versi ini belum disetujui.') . '</p>';
        echo '<p>' . lpseo_get_action_link_html($post, 'approve', 'Setujui', $revision) . ' ' .
            lpseo_get_action_link_html($post, 'revoke', 'Cabut persetujuan', $revision) . '</p>';
    }
    echo '</div></div>';
}

/** Echo-free action link helper (returns markup). */
function lpseo_get_action_link_html($post, $action, $label, $revision) {
    if (!function_exists('lpseo_action_url')) {
        return '';
    }
    $url = lpseo_action_url($post, $action, $revision);
    return '<a class="button" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
}
