<?php
defined('ABSPATH') || exit;

define('LPSEO_TEXT_DOMAIN', 'lp-seo-generator');

/* --------------------------------------------------------------------------
 * Field definitions
 * ------------------------------------------------------------------------ */

function lpseo_fields() {
    $fields = [
        'keyword' => ['Keyword target', 'text'],
        'semantic_keywords' => ['Semantic keyword (otomatis dari keyword; satu per baris)', 'textarea'],
        'entities' => ['Entitas keyword / area (otomatis dari keyword; satu per baris)', 'textarea'],
        'lp_outline' => ['Outline LP (dibuat sebelum konten; satu per baris)', 'textarea'],
        'support_outline' => ['Outline artikel pendukung (dibuat sebelum konten; satu per baris)', 'textarea'],
        'market' => ['Kota atau pasar target', 'text'],
        'local_area' => ['Fakta lokal — area/kawasan layanan', 'text', 'Contoh: Surakarta, Karanganyar, Sragen'],
        'local_business_type' => ['Fakta lokal — jenis usaha yang dilayani', 'text', 'Contoh: UMKM kuliner dan ritel'],
        'local_case' => ['Fakta lokal — kasus/portofolio nyata', 'textarea', 'Contoh: Membuat website untuk kafe di Solo'],
        'local_price' => ['Fakta lokal — kisaran harga', 'text', 'Isi hanya jika harga memang disepakati'],
        'local_contact' => ['Fakta lokal — kontak/alamat', 'text', 'Isi hanya jika boleh dipublikasikan'],
        'brand' => ['Nama brand khusus LP', 'text'],
        'offer' => ['Brief penawaran dan fakta yang dapat diverifikasi', 'textarea'],
        'type' => ['Jenis penawaran', [
            'service' => 'Jasa', 'digital' => 'Produk digital', 'physical' => 'Produk fisik', 'amazon' => 'Afiliasi Amazon',
        ]],
        'framework' => ['Framework konten', function_exists('lpseo_framework_options') ? lpseo_framework_options() : ['aida' => 'AIDA']],
        'language' => ['Bahasa', ['id-ID' => 'Indonesia', 'en-US' => 'English (US)']],
        'provider' => ['Provider AI', ['gemini' => 'Gemini', 'router' => '9Router']],
        'brand_link' => ['Tujuan tautan brand dalam artikel', ['landing' => 'LP ini']],
        'cta_source' => ['Sumber tombol CTA', ['url' => 'URL manual', 'whatsapp' => 'WhatsApp dari no. di brief', 'amazon' => 'Produk/kode afiliasi Amazon', 'auto' => 'Otomatis (WhatsApp bila ada, selain itu URL)']],
        'whatsapp_number' => ['Nomor WhatsApp (contoh 08123456789 atau +628123456789)', 'text'],
        'whatsapp_message' => ['Pesan WhatsApp awal (opsional)', 'textarea'],
        'amazon_affiliate_tag' => ['Kode afiliasi Amazon khusus LP (opsional)', 'text'],
        'cta' => ['URL CTA manual (dipakai bila sumber URL)', 'url'],
        'pricing_count' => ['Jumlah price card (1–4)', ['1' => '1 kartu', '2' => '2 kartu', '3' => '3 kartu', '4' => '4 kartu']],
        'theme' => ['Tampilan LP', ['' => 'Ikuti pengaturan', 'light' => 'Terang', 'dark' => 'Gelap']],
        'inquiry_enabled' => ['Form inquiry di LP ini', ['auto' => 'Ikuti pengaturan', '1' => 'Aktif', '0' => 'Nonaktif']],
        'parent_path' => ['Jalur halaman induk (contoh: jasa/website → /jasa/website/solo/)', 'text'],
        'slug' => ['Slug halaman (contoh: solo)', 'text'],
        'image_prompt' => ['Prompt gambar AI khusus LP (opsional)', 'textarea'],
        'seo_title' => ['SEO title (opsional; default judul halaman)', 'text'],
        'seo_description' => ['Meta description SEO (opsional)', 'textarea'],
    ];
    foreach (lpseo_price_card_fields() as $key => $definition) {
        $fields[$key] = $definition;
    }
    return $fields;
}

/** Repeatable price card fields for up to 4 cards. */
function lpseo_price_card_fields() {
    $fields = [];
    for ($i = 1; $i <= 4; $i++) {
        $fields['price_' . $i . '_title'] = [sprintf('Paket %d — nama', $i), 'text'];
        $fields['price_' . $i . '_price'] = [sprintf('Paket %d — harga / teks harga', $i), 'text'];
        $fields['price_' . $i . '_desc'] = [sprintf('Paket %d — ringkasan', $i), 'textarea'];
        $fields['price_' . $i . '_features'] = [sprintf('Paket %d — fitur (satu per baris)', $i), 'textarea'];
    }
    return $fields;
}

function lpseo_allowed_url_schemes() {
    return ['https', 'http', 'mailto', 'tel'];
}

/** Human-readable framework blueprints for the visual pipeline and preview. */
function lpseo_framework_blueprints() {
    return [
        'aida' => ['goal' => 'Mengarahkan perhatian sampai tindakan', 'stages' => [
            ['name' => 'Attention', 'output' => 'Headline, subheadline, dan hero CTA yang langsung menjelaskan nilai utama.'],
            ['name' => 'Interest', 'output' => 'Masalah, konteks, dan layanan yang membuat pengunjung terus membaca.'],
            ['name' => 'Desire', 'output' => 'Manfaat, bukti, paket, FAQ, dan alasan memilih.'],
            ['name' => 'Action', 'output' => 'CTA inquiry atau tombol penawaran yang jelas dan berulang secara wajar.'],
        ], 'sample' => ['Hero', 'Masalah & kebutuhan', 'Manfaat utama', 'Paket / penawaran', 'FAQ', 'CTA akhir']],
        'pas' => ['goal' => 'Mengangkat masalah tanpa klaim berlebihan lalu menawarkan solusi', 'stages' => [
            ['name' => 'Problem', 'output' => 'Situasi dan hambatan yang relevan dengan target market.'],
            ['name' => 'Agitate', 'output' => 'Dampak praktis jika masalah dibiarkan, tanpa menakut-nakuti.'],
            ['name' => 'Solution', 'output' => 'Layanan, produk, proses, dan langkah berikutnya.'],
        ], 'sample' => ['Hero', 'Masalah target market', 'Dampak yang perlu dihindari', 'Solusi & proses', 'FAQ', 'CTA']],
        'fab' => ['goal' => 'Mengubah fitur terverifikasi menjadi manfaat yang mudah dipahami', 'stages' => [
            ['name' => 'Feature', 'output' => 'Fitur atau spesifikasi yang benar-benar tersedia.'],
            ['name' => 'Advantage', 'output' => 'Keunggulan praktis dibanding cara alternatif.'],
            ['name' => 'Benefit', 'output' => 'Dampak positif bagi kebutuhan pembeli atau pengguna.'],
        ], 'sample' => ['Hero produk', 'Fitur utama', 'Keunggulan', 'Manfaat untuk pengguna', 'Paket', 'FAQ & CTA']],
        'local_authority' => ['goal' => 'Membangun otoritas jasa lokal melalui konteks wilayah dan bukti', 'stages' => [
            ['name' => 'Positioning lokal', 'output' => 'Keyword utama, pasar, area layanan, dan jenis bisnis yang dilayani.'],
            ['name' => 'Authority', 'output' => 'Proses kerja, fakta lokal, portofolio yang diizinkan, dan kriteria memilih.'],
            ['name' => 'Conversion', 'output' => 'Paket, FAQ, form inquiry, serta cakupan kecamatan atau wilayah.'],
        ], 'sample' => ['Hero lokal', 'Layanan', 'Masalah bisnis lokal', 'Proses & bukti', 'Cakupan wilayah', 'FAQ & inquiry']],
        'lead_gen' => ['goal' => 'Memaksimalkan inquiry dengan pesan singkat dan CTA pada momen tepat', 'stages' => [
            ['name' => 'Attract', 'output' => 'Headline yang menyaring target market dan menjelaskan hasil yang dicari.'],
            ['name' => 'Qualify', 'output' => 'Masalah, kriteria, dan informasi yang membantu pengunjung menilai kecocokan.'],
            ['name' => 'Capture', 'output' => 'CTA dan form inquiry dengan field seperlunya.'],
        ], 'sample' => ['Hero + CTA', 'Masalah utama', 'Solusi singkat', 'Kriteria kecocokan', 'Form inquiry', 'FAQ']],
        'product_showcase' => ['goal' => 'Menampilkan produk fisik atau digital secara lengkap sebelum pembelian', 'stages' => [
            ['name' => 'Product promise', 'output' => 'Janji produk, siapa yang cocok, dan konteks pemakaian.'],
            ['name' => 'Proof of fit', 'output' => 'Fitur, benefit, spesifikasi, kompatibilitas, dan cara penggunaan.'],
            ['name' => 'Purchase decision', 'output' => 'Paket, harga yang tersedia, FAQ, dan CTA pembelian atau inquiry.'],
        ], 'sample' => ['Hero produk', 'Untuk siapa', 'Fitur & benefit', 'Cara penggunaan', 'Paket / harga', 'FAQ & CTA']],
        'silo_hub' => ['goal' => 'Menjadikan LP sebagai pusat layanan dan navigasi artikel support', 'stages' => [
            ['name' => 'Hub offer', 'output' => 'Penawaran utama dan intent keyword yang menjadi pusat silo.'],
            ['name' => 'Topic cluster', 'output' => 'Topik TOFU, MOFU, dan BOFU yang mengarah kembali ke LP.'],
            ['name' => 'Internal linking', 'output' => 'Kartu Blog, contextual links, CTA, dan struktur URL di bawah LP.'],
        ], 'sample' => ['Hero', 'Penawaran utama', 'Panduan pilihan', 'Artikel TOFU / MOFU / BOFU', 'FAQ', 'CTA']],
    ];
}

/* --------------------------------------------------------------------------
 * Menu
 * ------------------------------------------------------------------------ */

add_action('admin_menu', function () {
    add_menu_page('LP SEO Generator', 'LP SEO Generator', 'edit_pages', 'lpseo-dashboard', 'lpseo_dashboard', 'dashicons-layout');
    add_submenu_page('lpseo-dashboard', 'Dashboard', 'Dashboard', 'edit_pages', 'lpseo-dashboard', 'lpseo_dashboard');

    // Phase 1: setup first (business master data, then framework).
    add_submenu_page('lpseo-dashboard', 'Kategori Bisnis', 'Kategori Bisnis', 'edit_pages', 'lpseo-businesses', 'lpseo_businesses_page');
    add_submenu_page('lpseo-dashboard', 'Framework LP', 'Framework LP', 'edit_pages', 'lpseo-frameworks', 'lpseo_frameworks_page');

    // Phase 2: create and inspect landing pages.
    add_submenu_page('lpseo-dashboard', 'Buat Landing Page', 'Buat LP', 'edit_pages', 'lpseo-create', 'lpseo_wizard_page');
    add_submenu_page('lpseo-dashboard', 'Daftar Landing Page', 'Daftar LP', 'edit_pages', 'lpseo-pages', 'lpseo_list_pages');

    // Phase 3: support content funnel.
    add_submenu_page('lpseo-dashboard', 'Post Support', 'Post Support', 'edit_pages', 'lpseo-posts', 'lpseo_posts_page');

    // Operations and configuration.
    add_submenu_page('lpseo-dashboard', 'Inquiry masuk', 'Inquiry', 'edit_pages', 'lpseo-inquiry', 'lpseo_inquiry_list_page');
    add_submenu_page('lpseo-dashboard', 'Pengaturan LP SEO', 'Pengaturan', 'manage_options', 'lpseo-settings', 'lpseo_settings_page');

    // Contextual screens opened from LP rows; intentionally hidden from the menu.
    add_submenu_page('lpseo-dashboard', 'Workspace LP', null, 'edit_pages', 'lpseo-lp', 'lpseo_lp_dashboard_page');
    add_submenu_page('lpseo-dashboard', 'Topik LP', null, 'edit_pages', 'lpseo-topics', 'lpseo_topics_page');
    add_submenu_page('lpseo-dashboard', 'Detail Inquiry', null, 'edit_pages', 'lpseo-inquiry-detail', 'lpseo_inquiry_detail_page');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (!is_string($hook)) {
        return;
    }
    $is_lpseo = strpos($hook, 'lpseo') !== false;
    $is_page_editor = $hook === 'post.php' || $hook === 'post-new.php';
    if (!$is_lpseo && !$is_page_editor) {
        return;
    }
    wp_enqueue_style('lpseo-admin', \LPSEO\Plugin::asset('css/admin.css'), [], LPSEO_VERSION);
    // "Generate" button on the brief form -> AI suggestions to fill empty fields.
    wp_enqueue_script('lpseo-admin-js', \LPSEO\Plugin::asset('js/admin.js'), [], LPSEO_VERSION, true);
    wp_localize_script('lpseo-admin-js', 'lpseoAdmin', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('lpseo_suggest'),
        'i18n' => [
            'working' => 'Membuat saran…',
            'error' => 'Gagal membuat saran. Periksa konfigurasi provider dan coba lagi.',
            'done' => 'Saran terisi pada field kosong. Tinjau dan edit sebelum menyimpan.',
            'intel' => 'Semantic keyword, entitas, dan outline otomatis sudah dibuat dari keyword.',
            'nothing' => 'Tidak ada saran baru.',
            'local' => ' (provider AI belum merespons; saran lokal dipakai. Tinjau sebelum menerbitkan).',
        ],
    ]);
});

/** Keep hidden contextual screens out of the admin menu. */
add_action('admin_head', function () {
    echo '<style>#adminmenu a[href$="page=lpseo-lp"],#adminmenu a[href$="page=lpseo-topics"],#adminmenu a[href$="page=lpseo-inquiry-detail"]{display:none!important}</style>';
});

function lpseo_create_page() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    wp_safe_redirect(admin_url('post-new.php?post_type=page&lpseo=1'));
    exit;
}

function lpseo_editor_menu() {
    $screen = get_current_screen();
    if (!$screen || $screen->base !== 'post' || $screen->post_type !== 'page') {
        return '';
    }
    if ($screen->action === 'add') {
        return (isset($_GET['lpseo']) && is_scalar($_GET['lpseo']) && $_GET['lpseo'] === '1') ? 'lpseo-create' : '';
    }
    $post_id = isset($_GET['post']) && is_scalar($_GET['post']) ? absint($_GET['post']) : 0;
    return $post_id && get_post_meta($post_id, '_lpseo_brief', true) ? 'lpseo-pages' : '';
}

add_filter('parent_file', function ($parent) {
    return lpseo_editor_menu() !== '' ? 'lpseo-dashboard' : $parent;
});

add_filter('submenu_file', function ($submenu) {
    return lpseo_editor_menu() ?: $submenu;
});

function lpseo_managed_pages() {
    return array_filter(get_posts([
        'post_type' => 'page', 'post_status' => ['draft', 'pending', 'future', 'publish', 'private'],
        'meta_key' => '_lpseo_brief', 'numberposts' => -1,
    ]), static function ($page) {
        // Structural parent pages created for /jasa/website/... are not LPs.
        if (get_post_meta($page->ID, '_lpseo_parent_page', true)) {
            return false;
        }
        $slug = strtolower(trim((string) $page->post_name));
        $title = strtolower(trim((string) $page->post_title));
        // Legacy duplicates created before the guard (jasa, jasa-2, website-3, ...).
        if (preg_match('/^(?:jasa|website)(?:-\d+)?$/', $slug) &&
            preg_match('/^(?:jasa|website)(?: \d+)?$/', $title) &&
            trim(wp_strip_all_tags((string) $page->post_content)) === '') {
            update_post_meta($page->ID, '_lpseo_parent_page', 1);
            return false;
        }
        return current_user_can('edit_post', $page->ID);
    });
}

/* --------------------------------------------------------------------------
 * Dashboard + list
 * ------------------------------------------------------------------------ */

function lpseo_dashboard() {
    $pages = lpseo_managed_pages();
    $published = count(array_filter($pages, static function ($page) { return $page->post_status === 'publish'; }));
    $drafts = count(array_filter($pages, static function ($page) { return $page->post_status === 'draft'; }));
    $eligible = count(array_filter($pages, static function ($page) { return lpseo_can_generate_support($page->ID); }));
    $total = count($pages);
    $support_counts = ['draft' => 0, 'future' => 0, 'publish' => 0];
    foreach (get_posts([
        'post_type' => 'post', 'post_status' => ['draft', 'future', 'publish'],
        'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true,
        'meta_query' => [['key' => '_lpseo_lp_post_id', 'compare' => 'EXISTS']],
    ]) as $support_id) {
        $status = get_post_status((int) $support_id);
        if (isset($support_counts[$status])) { $support_counts[$status]++; }
    }
    $settings = lpseo_settings();
    $has_ai = function_exists('lpseo_ai_provider') && !is_wp_error(lpseo_ai_provider([], $settings));
    $auto_on = static function ($key) use ($settings) {
        return !array_key_exists($key, $settings) || (int) $settings[$key] === 1;
    };
    $recent = array_slice($pages, 0, 5);
    $recent_rows = [];
    foreach ($recent as $lp) {
        $brief = get_post_meta($lp->ID, '_lpseo_brief', true);
        $brief = is_array($brief) ? $brief : [];
        $recent_rows[] = [
            'title' => $lp->post_title,
            'keyword' => (string) ($brief['keyword'] ?? ''),
            'market' => (string) ($brief['market'] ?? ''),
            'status' => $lp->post_status,
        ];
    }
    $stats = [
        'total' => $total, 'published' => $published, 'drafts' => $drafts, 'eligible' => $eligible,
        'support_draft' => $support_counts['draft'], 'support_future' => $support_counts['future'],
        'support_publish' => $support_counts['publish'], 'recent' => $recent_rows,
    ];
    $report = function_exists('lpseo_ai_dashboard_report') ? lpseo_ai_dashboard_report($stats, $settings) : [];
    echo '<div class="wrap lpseo-admin lpseo-command"><h1>Dashboard LP SEO Generator</h1>';
    echo '<section class="lpseo-hero"><div><p class="lpseo-eyebrow">Command center</p><h2>Produksi LP dalam satu pandangan</h2><p>Pantau hasil, baca laporan AI, dan lanjutkan pekerjaan tanpa berpindah menu.</p>';
    echo '<div class="lpseo-admin-actions"><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=lpseo-create')) . '">Buat LP baru</a><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-posts')) . '">Post Support</a></div></div>';
    echo '<div class="lpseo-hero-score"><span>Publish rate</span><strong>' . ($total > 0 ? round(($published / $total) * 100) . '%' : '0%') . '</strong><small>' . $published . ' dari ' . $total . ' LP</small></div></section>';
    echo '<div class="lpseo-stat-grid">';
    lpseo_stat_card(esc_html('Total LP'), $total);
    lpseo_stat_card(esc_html('LP terbit'), $published);
    lpseo_stat_card(esc_html('LP draft'), $drafts);
    lpseo_stat_card(esc_html('Siap support'), $eligible);
    lpseo_stat_card(esc_html('Artikel draft'), $support_counts['draft']);
    lpseo_stat_card(esc_html('Artikel terjadwal'), $support_counts['future']);
    echo '</div>';
    echo '<div class="lpseo-command-grid">';
    echo '<section class="lpseo-dashboard-card lpseo-ai-report"><div class="lpseo-section-heading"><div><p class="lpseo-eyebrow">AI report</p><h2>' . esc_html($report['headline'] ?? 'Laporan produksi') . '</h2></div><span class="lpseo-report-source">' . esc_html(($report['source'] ?? '') === 'ai' ? 'Dari AI' : 'Analisis lokal') . '</span></div>';
    echo '<p class="lpseo-report-diagnosis">' . esc_html($report['diagnosis'] ?? '') . '</p>';
    echo '<ol class="lpseo-report-list">';
    foreach (($report['recommendations'] ?? []) as $item) { echo '<li>' . esc_html($item) . '</li>'; }
    echo '</ol><p class="lpseo-report-focus"><strong>Fokus hari ini:</strong> ' . esc_html($report['focus'] ?? '') . '</p></section>';
    echo '<section class="lpseo-dashboard-card"><h2>Lanjut kerja</h2><ul class="lpseo-next-list">';
    echo '<li><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=lpseo-create')) . '">Buat LP baru</a><span>Mulai dari master jasa, kota, dan framework.</span></li>';
    echo '<li><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-pages')) . '">Daftar LP</a><span>Edit, generate, approve, dan perbaiki URL.</span></li>';
    echo '<li><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-posts')) . '">Post Support</a><span>Kelola artikel per LP dan jadwal terbit.</span></li>';
    echo '<li><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-inquiry')) . '">Inquiry</a><span>Tindak lanjut pesan masuk dari LP.</span></li>';
    echo '</ul></section>';
    echo '<section class="lpseo-dashboard-card"><h2>Pipeline workbench</h2><ol class="lpseo-pipeline lpseo-pipeline-small">';
    $pipe = [
        ['Kategori Bisnis', 'lpseo-businesses', 'Atur jasa/produk, brand, WA, harga, dan brief.'],
        ['Framework LP', 'lpseo-frameworks', 'Lihat model copy, prompt, dan pipeline sebelum menulis.'],
        ['Buat LP', 'lpseo-create', 'Master + kota + framework menghasilkan brief dan outline.'],
        ['Post Support', 'lpseo-posts', 'Artikel turunan, internal link, dan jadwal terbit.'],
        ['Pengaturan', 'lpseo-settings', 'AI, automasi, anti-slop, dan opsi tampilan.'],
    ];
    foreach ($pipe as $step) {
        echo '<li><strong>' . esc_html($step[0]) . '</strong><span>' . esc_html($step[2]) . '</span><a href="' . esc_url(admin_url('admin.php?page=' . $step[1])) . '">Buka</a></li>';
    }
    echo '</ol></section>';
    echo '<section class="lpseo-dashboard-card"><h2>Status sistem</h2><ul class="lpseo-status-list">';
    echo '<li><span>Provider AI</span><strong>' . ($has_ai ? 'Siap' : 'Belum dikonfigurasi') . '</strong></li>';
    echo '<li><span>Generate topik otomatis</span><strong>' . ($auto_on('auto_topics_enabled') ? 'Aktif' : 'Nonaktif') . '</strong></li>';
    echo '<li><span>Pemahaman keyword otomatis</span><strong>' . ($auto_on('auto_intent_enabled') ? 'Aktif' : 'Nonaktif') . '</strong></li>';
    echo '<li><span>Konten otomatis</span><strong>' . ($auto_on('auto_content_enabled') ? 'Aktif' : 'Nonaktif') . '</strong></li>';
    echo '<li><span>Gambar otomatis</span><strong>' . ($auto_on('auto_image_enabled') ? 'Aktif' : 'Nonaktif') . '</strong></li>';
    echo '<li><span>Anti-slop</span><strong>' . ($auto_on('antislop_enabled') ? 'Aktif' : 'Nonaktif') . '</strong></li>';
    echo '</ul><p><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-settings')) . '">Periksa pengaturan</a></p></section>';
    echo '</div>';
    echo '<section class="lpseo-dashboard-card lpseo-recent"><h2>LP terbaru</h2><table class="widefat striped"><thead><tr><th>Judul</th><th>Keyword</th><th>Pasar</th><th>Status</th></tr></thead><tbody>';
    if (!$recent_rows) { echo '<tr><td colspan="4">Belum ada LP.</td></tr>'; }
    foreach ($recent_rows as $row) {
        echo '<tr><td><strong>' . esc_html($row['title']) . '</strong></td><td>' . esc_html($row['keyword']) . '</td><td>' . esc_html($row['market']) . '</td><td>' . esc_html($row['status']) . '</td></tr>';
    }
    echo '</tbody></table></section>';
    echo '<details class="lpseo-dashboard-maintenance"><summary>Pemeliharaan data</summary>';
    lpseo_cleanup_form();
    echo '</details>';
    $notice_key = 'lpseo_cleanup_notice_' . get_current_user_id();
    $notice = get_transient($notice_key);
    if (is_string($notice)) {
        delete_transient($notice_key);
        echo '<p role="status" class="lpseo-notice">' . esc_html($notice) . '</p>';
    }
    echo '</div>';
}

/** Remove duplicate structural parent pages accidentally saved as LPs. */
function lpseo_cleanup_orphan_parents($limit = 200) {
    $keep = [];
    $lps = get_posts([
        'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1,
        'meta_key' => '_lpseo_brief', 'fields' => 'ids', 'suppress_filters' => true,
    ]);
    foreach ($lps as $lp_id) {
        $brief = get_post_meta((int) $lp_id, '_lpseo_brief', true);
        if (!is_array($brief) || empty($brief['keyword'])) {
            continue;
        }
        $title = strtolower(trim((string) get_post_field('post_title', (int) $lp_id)));
        // Skip structural duplicates; only real LP titles define a parent chain to keep.
        if (preg_match('/^(?:jasa|website)(?: \d+)?$/', $title)) {
            continue;
        }
        // Never delete the real LP itself, regardless of its generated slug.
        $keep[(int) $lp_id] = true;
        $parent = (int) get_post_field('post_parent', (int) $lp_id);
        $guard = 0;
        while ($parent && $guard++ < 5) {
            $slug = strtolower(trim((string) get_post_field('post_name', $parent)));
            if (preg_match('/^(?:jasa|website)(?:-\d+)?$/', $slug)) {
                $keep[$parent] = true;
            }
            $parent = (int) get_post_field('post_parent', $parent);
        }
    }
    $candidates = get_posts([
        'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1,
        'meta_key' => '_lpseo_brief', 'suppress_filters' => true,
    ]);
    $deleted = 0;
    foreach ($candidates as $page) {
        if (isset($keep[(int) $page->ID])) {
            continue;
        }
        $slug = isset($page->post_name) ? strtolower(trim($page->post_name)) : '';
        $title = isset($page->post_title) ? strtolower(trim($page->post_title)) : '';
        // Catch structural parents and every duplicated child slug such as
        // surakarta-689, surakarta-691, jasa-2, website-3, ...
        $structural_title = preg_match('/^(?:jasa|website)(?: \d+)?$/', $title);
        $duplicate_slug = preg_match('/-\d+$/', $slug) || preg_match('/^(?:jasa|website|surakarta)(?:-\d+)?$/', $slug);
        if (!$structural_title && !$duplicate_slug) {
            continue;
        }
        if (trim(wp_strip_all_tags((string) $page->post_content)) !== '') {
            continue;
        }
        wp_delete_post((int) $page->ID, true);
        $deleted++;
        if ($deleted >= (int) $limit) {
            break;
        }
    }
    return $deleted;
}

/** Re-apply hierarchical URL (parent chain + slug) to real LPs after cleanup. */
function lpseo_repair_lp_urls() {
    $fixed = 0;
    $lps = get_posts([
        'post_type' => 'page', 'post_status' => ['draft', 'pending', 'publish', 'private'],
        'meta_key' => '_lpseo_brief', 'numberposts' => -1, 'suppress_filters' => true,
    ]);
    foreach ($lps as $lp) {
        $title = strtolower(trim((string) $lp->post_title));
        if (preg_match('/^(?:jasa|website)(?: \d+)?$/', $title)) {
            continue;
        }
        if (get_post_meta($lp->ID, '_lpseo_parent_page', true)) {
            continue;
        }
        $brief = get_post_meta($lp->ID, '_lpseo_brief', true);
        if (!is_array($brief) || empty($brief['keyword'])) {
            continue;
        }
        lpseo_apply_url_structure($lp->ID, $brief);
        $fixed++;
    }
    return $fixed;
}

/** Queue an automatic cleanup after activation/update. */
function lpseo_queue_cleanup() {
    set_transient('lpseo_cleanup_needed', 1, DAY_IN_SECONDS);
}

/** POST form for the manual cleanup button (no expiring GET link). */
function lpseo_cleanup_form() {
    echo '<form class="lpseo-cleanup-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="lpseo_cleanup_parents">';
    wp_nonce_field('lpseo_cleanup_parents');
    echo '<button type="submit" class="button">' . esc_html('Bersihkan duplikat & perbaiki URL') . '</button>';
    echo '</form>';
}

/** Clean up in batches directly when plugin pages are opened (no nonce link). */
add_action('admin_init', function () {
    if (!get_transient('lpseo_cleanup_needed')) {
        return;
    }
    if (isset($_GET['action']) && $_GET['action'] === 'lpseo_cleanup_parents') {
        return;
    }
    $page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '';
    if (strpos($page, 'lpseo') !== 0 || !current_user_can('edit_pages')) {
        return;
    }
    $deleted = lpseo_cleanup_orphan_parents(500);
    if ($deleted >= 500) {
        return; // remaining duplicates handled on next page load
    }
    delete_transient('lpseo_cleanup_needed');
    $fixed = lpseo_repair_lp_urls();
    set_transient('lpseo_cleanup_notice_' . get_current_user_id(), $deleted . ' duplikat dihapus, ' . $fixed . ' URL LP diperbaiki. Bersih.', 120);
});

add_action('admin_post_lpseo_cleanup_parents', function () {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    check_admin_referer('lpseo_cleanup_parents');
    $deleted = lpseo_cleanup_orphan_parents(500);
    if ($deleted >= 500) {
        // Transient keeps the automatic batch cleanup going on next page load.
        set_transient('lpseo_cleanup_notice_' . get_current_user_id(), $deleted . ' duplikat dibersihkan, masih berlanjut…', 120);
    } else {
        delete_transient('lpseo_cleanup_needed');
        $fixed = lpseo_repair_lp_urls();
        set_transient('lpseo_cleanup_notice_' . get_current_user_id(), $deleted . ' duplikat dihapus, ' . $fixed . ' URL LP diperbaiki. Bersih.', 120);
    }
    wp_safe_redirect(admin_url('admin.php?page=lpseo-dashboard'));
    exit;
});

function lpseo_stat_card($label, $value) {
    echo '<div class="lpseo-stat-card"><span class="lpseo-stat-value">' . (int) $value . '</span><span class="lpseo-stat-label">' . $label . '</span></div>';
}

/** Visual framework library: inspect the pipeline before using it. */
function lpseo_frameworks_page() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $blueprints = lpseo_framework_blueprints();
    $key = isset($_GET['framework']) && is_scalar($_GET['framework']) ? sanitize_key((string) $_GET['framework']) : 'local_authority';
    if (!isset($blueprints[$key])) { $key = 'local_authority'; }
    $selected = $blueprints[$key];
    $options = function_exists('lpseo_framework_options') ? lpseo_framework_options() : [];
    echo '<div class="wrap lpseo-admin lpseo-framework-page"><h1>Framework LP</h1>';
    echo '<p class="lpseo-admin-intro">Pilih model LP, pantau pipeline-nya, lalu lihat detail output sebelum framework dipakai untuk membuat halaman.</p>';
    echo '<div class="lpseo-framework-toolbar"><label for="lpseo-framework-select"><strong>Model framework</strong></label><select id="lpseo-framework-select">';
    foreach ($options as $option_key => $label) {
        echo '<option value="' . esc_attr($option_key) . '"' . selected($option_key, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=lpseo-create&framework=' . rawurlencode($key))) . '">Gunakan framework ini</a></div>';
    echo '<h2>' . esc_html($options[$key] ?? $key) . '</h2><p class="lpseo-framework-goal"><strong>Tujuan:</strong> ' . esc_html($selected['goal']) . '</p>';
    echo '<ol class="lpseo-pipeline" aria-label="Pipeline pembuatan LP">';
    $pipeline = ['Brief & intent' => 'Input keyword, pasar, kategori, fakta, dan tujuan LP.', 'Outline' => 'Rencana section dan heading sebelum penulisan copy.', 'SEO context' => 'Semantic keyword, entitas, wilayah, FAQ, dan internal link.', 'Copywriting' => 'Isi setiap section mengikuti framework dan fakta terverifikasi.', 'Render & schema' => 'Template aman membentuk HTML responsif, CTA, dan schema.', 'Review & publish' => 'Preview, revisi, approve, lalu buat support content.'];
    foreach ($pipeline as $stage => $description) {
        echo '<li><strong>' . esc_html($stage) . '</strong><span>' . esc_html($description) . '</span></li>';
    }
    echo '</ol>';
    echo '<div class="lpseo-framework-columns"><section class="lpseo-framework-panel"><h2>Detail kerangka</h2><div class="lpseo-stage-list">';
    foreach ($selected['stages'] as $index => $stage) {
        echo '<details' . ($index === 0 ? ' open' : '') . '><summary><span class="lpseo-stage-number">' . (int) ($index + 1) . '</span><strong>' . esc_html($stage['name']) . '</strong></summary><p>' . esc_html($stage['output']) . '</p></details>';
    }
    echo '</div></section><section class="lpseo-framework-panel"><h2>Contoh hasil section</h2><p class="lpseo-hint">Ini adalah bentuk output yang akan dipantau. Isi akhirnya mengikuti keyword, market, dan fakta yang Anda masukkan.</p><div class="lpseo-output-preview">';
    foreach ($selected['sample'] as $index => $section) {
        echo '<article><small>SECTION ' . esc_html(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) . '</small><strong>' . esc_html($section) . '</strong><span>' . esc_html($index === 0 ? 'Headline + supporting copy + CTA' : 'Heading, paragraf, bullet, atau card sesuai data brief') . '</span></article>';
    }
    echo '</div></section></div>';
    $preview_prompt = function_exists('lpseo_page_prompt_preview')
        ? lpseo_page_prompt_preview('Jasa Pembuatan Website di Solo', 'Solo', $key, 'service') : 'Prompt belum tersedia.';
    echo '<details class="lpseo-prompt-inspector" open><summary><strong>Prompt Inspector — contoh: Jasa Pembuatan Website di Solo</strong></summary><p class="lpseo-hint">Ini adalah prompt instruksi yang dikirim ke provider AI. API key tidak ditampilkan. Aturan anti-slop diambil dari panduan penulisan anti-AI terbuka dan dapat dimatikan di Pengaturan.</p><button type="button" class="button" id="lpseo-copy-prompt">Salin prompt</button> <span class="lpseo-hint" id="lpseo-copy-prompt-status" role="status" aria-live="polite"></span><textarea id="lpseo-prompt-preview" readonly rows="24" aria-label="Prompt yang dikirim ke AI">' . esc_textarea($preview_prompt) . '</textarea></details>';
    echo '<div class="lpseo-framework-actions"><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=lpseo-create&framework=' . rawurlencode($key))) . '">Mulai pipeline dengan framework ini</a> <a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-dashboard')) . '">Kembali ke Dashboard</a></div></div>';
    echo '<script>(function(){var s=document.getElementById("lpseo-framework-select");if(s){s.addEventListener("change",function(){window.location.href="' . esc_url(admin_url('admin.php?page=lpseo-frameworks')) . '&framework="+encodeURIComponent(s.value);});}var b=document.getElementById("lpseo-copy-prompt"),t=document.getElementById("lpseo-prompt-preview"),m=document.getElementById("lpseo-copy-prompt-status");if(b&&t){b.addEventListener("click",function(){t.select();if(navigator.clipboard){navigator.clipboard.writeText(t.value);}else{document.execCommand("copy");}if(m){m.textContent="Prompt disalin.";}});}})();</script>';
}

/** Save a structured offer into the shared master catalog option. */
add_action('admin_post_lpseo_save_offer', function () {
    if (!current_user_can('edit_pages')) { wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]); }
    check_admin_referer('lpseo_save_offer');
    $settings = lpseo_settings();
    $offers = function_exists('lpseo_master_offers') ? lpseo_master_offers($settings) : [];
    $category = isset($_POST['category']) && is_string($_POST['category']) ? sanitize_key($_POST['category']) : 'jasa';
    $categories = function_exists('lpseo_business_categories') ? lpseo_business_categories() : ['jasa' => []];
    if (!isset($categories[$category])) { $category = 'jasa'; }
    $name = isset($_POST['offer_name']) && is_string($_POST['offer_name']) ? sanitize_text_field(wp_unslash($_POST['offer_name'])) : '';
    if ($name !== '') {
        $slug = sanitize_key(sanitize_title($name));
        $pick = static function ($key) {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
        };
        $brief = isset($_POST['offer_brief']) && is_string($_POST['offer_brief']) ? sanitize_textarea_field(wp_unslash($_POST['offer_brief'])) : '';
        $image_prompt = isset($_POST['offer_image_prompt']) && is_string($_POST['offer_image_prompt']) ? sanitize_textarea_field(wp_unslash($_POST['offer_image_prompt'])) : '';
        $offers[$slug] = [
            'name' => $name, 'category' => $category, 'brand' => $pick('offer_brand'),
            'price' => $pick('offer_price'), 'image_prompt' => $image_prompt,
            'brief' => $brief, 'phone' => $pick('offer_phone'),
            'type' => ['produk_digital' => 'digital', 'produk_fisik' => 'physical', 'amazon' => 'amazon'][$category] ?? 'service',
        ];
        $lines = [];
        foreach ($offers as $offer) {
            $lines[] = implode(' | ', [
                $offer['name'], $offer['category'], $offer['brand'], $offer['price'],
                $offer['image_prompt'], $offer['brief'], $offer['phone'] ?? '',
            ]);
        }
        $settings['master_offers'] = implode("\n", $lines);
        update_option('lpseo_settings', $settings);
    }
    wp_safe_redirect(add_query_arg(['page' => 'lpseo-businesses', 'kategori' => $category, 'saved' => '1'], admin_url('admin.php')));
    exit;
});

/** Dedicated business-category catalog, separate from framework and settings. */
function lpseo_businesses_page() {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $categories = function_exists('lpseo_business_categories') ? lpseo_business_categories() : [];
    $settings = lpseo_settings();
    $offers = function_exists('lpseo_master_offers') ? lpseo_master_offers($settings) : [];
    $active = isset($_GET['kategori']) && is_scalar($_GET['kategori']) ? sanitize_key((string) $_GET['kategori']) : '';
    if ($active !== '' && !isset($categories[$active])) { $active = ''; }
    echo '<div class="wrap lpseo-admin lpseo-business-page"><h1>Kategori Bisnis</h1>';
    echo '<p class="lpseo-admin-intro">Pilih kategori bisnis untuk melihat penawaran, contoh keyword, dan cara AI memahami niat pencari. Setiap kategori bisa langsung dipakai membuat LP.</p>';
    if (isset($_GET['saved'])) { echo '<p class="lpseo-notice" role="status">Penawaran disimpan.</p>'; }
    echo '<nav class="lpseo-settings-tabs" aria-label="Kategori bisnis">';
    foreach ($categories as $key => $category) {
        $url = add_query_arg(['page' => 'lpseo-businesses', 'kategori' => $key], admin_url('admin.php'));
        echo '<a class="' . esc_attr($active === $key ? 'active' : '') . '" href="' . esc_url($url) . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . esc_html($category['label']) . '</a>';
    }
    echo '</nav>';
    if ($active === '') {
        echo '<section class="lpseo-business-grid">';
        foreach ($categories as $key => $category) {
            $count = count(array_filter($offers, static function ($offer) use ($key) { return ($offer['category'] ?? '') === $key; }));
            echo '<article><h2>' . esc_html($category['label']) . '</h2><p>' . esc_html($category['intent']) . '</p><p class="lpseo-hint">' . $count . ' penawaran tersimpan.</p><a class="button" href="' . esc_url(add_query_arg(['page' => 'lpseo-businesses', 'kategori' => $key], admin_url('admin.php'))) . '">Lihat kategori</a></article>';
        }
        echo '</section>';
    } else {
        $category = $categories[$active];
        echo '<h2>' . esc_html($category['label']) . '</h2><p>' . esc_html($category['intent']) . '</p>';
        $filtered = array_filter($offers, static function ($offer) use ($active) { return ($offer['category'] ?? '') === $active; });
        echo '<h2>Tambah penawaran baru</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lpseo-offer-form"><input type="hidden" name="action" value="lpseo_save_offer">';
        wp_nonce_field('lpseo_save_offer');
        echo '<input type="hidden" name="category" value="' . esc_attr($active) . '">';
        echo '<div class="lpseo-offer-form-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;">';
        echo '<div class="lpseo-offer-col">';
        echo '<p><label>Nama jasa/produk<br><input type="text" name="offer_name" class="regular-text" required placeholder="Pembuatan Website" style="width:100%"></label></p>';
        echo '<p><label>Brand<br><input type="text" name="offer_brand" class="regular-text" placeholder="Marzuki Studio" style="width:100%"></label></p>';
        echo '<p><label>Nomor WhatsApp<br><input type="tel" name="offer_phone" class="regular-text" placeholder="08123456789" style="width:100%"></label></p>';
        echo '</div>';
        echo '<div class="lpseo-offer-col">';
        echo '<p><label>Harga<br><input type="text" name="offer_price" class="regular-text" placeholder="Rp 1.500.000" style="width:100%"></label></p>';
        echo '<p><label>Prompt gambar/icon<br><textarea name="offer_image_prompt" rows="2" class="large-text" placeholder="Ilustrasi website profesional untuk UMKM" style="width:100%"></textarea></label></p>';
        echo '<p><label>Brief penawaran<br><textarea name="offer_brief" rows="2" class="large-text" placeholder="Jasa pembuatan website untuk UMKM dan bisnis lokal" style="width:100%"></textarea></label></p>';
        echo '</div>';
        echo '</div>';
        submit_button('Simpan penawaran', 'primary');
        echo '</form>';
        echo '<h2>Penawaran tersimpan</h2>';
        echo '<table class="widefat striped"><thead><tr><th>Penawaran</th><th>Brand</th><th>WA</th><th>Harga</th><th>Brief</th><th>Aksi</th></tr></thead><tbody>';
        if (!$filtered) {
            echo '<tr><td colspan="6">Belum ada penawaran untuk kategori ini.</td></tr>';
        }
        foreach ($filtered as $offer) {
            echo '<tr><td><strong>' . esc_html($offer['name']) . '</strong></td><td>' . esc_html($offer['brand']) . '</td><td>' . esc_html($offer['phone'] ?? '') . '</td><td>' . esc_html($offer['price']) . '</td><td>' . esc_html($offer['brief']) . '</td><td><a class="button button-primary" href="' . esc_url(add_query_arg(['page' => 'lpseo-create', 'framework' => 'aida', 'master' => $offer['name']], admin_url('admin.php'))) . '">Buat LP</a></td></tr>';
        }
        echo '</tbody></table>';
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-businesses')) . '">Semua kategori</a></p>';
    }
    echo '</div>';
}

/** Create, schedule, publish, or delete one support post from the plugin. */
add_action('admin_post_lpseo_post_action', function () {
    if (!current_user_can('edit_pages')) { wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]); }
    check_admin_referer('lpseo_post_action');
    $lp_id = isset($_POST['lp_id']) ? absint($_POST['lp_id']) : 0;
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $op = isset($_POST['post_op']) ? sanitize_key((string) $_POST['post_op']) : '';
    $redirect = add_query_arg(['page' => 'lpseo-posts', 'lp_id' => $lp_id], admin_url('admin.php'));
    if ($op === 'create') {
        $brief = get_post_meta($lp_id, '_lpseo_brief', true);
        $brief = is_array($brief) ? $brief : [];
        $topics = lpseo_support_topics($brief, $lp_id);
        $topic = $topics[0] ?? ['title' => 'Artikel pendukung', 'keyword' => (string) ($brief['keyword'] ?? ''), 'funnel' => 'tofu'];
        $draft = lpseo_support_article_or_local($lp_id, $brief, $topic);
        if (!is_wp_error($draft)) {
            lpseo_schedule_support_post($draft, 0);
            $redirect = add_query_arg(['page' => 'lpseo-posts', 'lp_id' => $lp_id, 'created' => '1'], admin_url('admin.php'));
        }
    } elseif ($post_id && get_post_type($post_id) === 'post') {
        if ($op === 'publish') {
            wp_update_post(['ID' => $post_id, 'post_status' => 'publish']);
            delete_post_meta($post_id, '_lpseo_scheduled_for');
        } elseif ($op === 'draft') {
            wp_update_post(['ID' => $post_id, 'post_status' => 'draft']);
        } elseif ($op === 'schedule') {
            $when = isset($_POST['schedule_date']) ? sanitize_text_field(wp_unslash($_POST['schedule_date'])) : '';
            $timestamp = $when !== '' ? strtotime($when) : strtotime('+1 day 09:00');
            if ($timestamp && $timestamp > current_time('timestamp')) {
                $date = date('Y-m-d H:i:s', $timestamp);
                update_post_meta($post_id, '_lpseo_scheduled_for', $date);
                wp_clear_scheduled_hook('lpseo_publish_support', [$post_id]);
                wp_schedule_single_event(strtotime((string) get_gmt_from_date($date)), 'lpseo_publish_support', [$post_id]);
                wp_update_post(['ID' => $post_id, 'post_status' => 'future', 'post_date' => $date]);
            }
        } elseif ($op === 'delete') {
            wp_delete_post($post_id, true);
        }
    }
    wp_safe_redirect($redirect);
    exit;
});

/** Support post dashboard: LP selector, category filter, and full post CRUD. */
function lpseo_posts_page() {
    if (!current_user_can('edit_pages')) { wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]); }
    $requested = isset($_GET['lp_id']) ? absint($_GET['lp_id']) : 0;
    $category = isset($_GET['kategori']) ? sanitize_key((string) $_GET['kategori']) : '';
    echo '<div class="wrap lpseo-admin lpseo-posts-page"><h1>Post Support</h1>';
    echo '<p class="lpseo-admin-intro">Daftar LP ditampilkan sebagai tabel dengan pencarian dan filter. Klik Buka Dashboard untuk mengelola support content LP tersebut.</p>';
    if (isset($_GET['created'])) { echo '<p class="lpseo-notice" role="status">Artikel baru dibuat.</p>'; }
    $pages = lpseo_managed_pages();
    if ($requested === 0 && $pages) { $requested = (int) $pages[0]->ID; }
    if ($requested && !get_post($requested)) { $requested = 0; }
    $page = $requested ? get_post($requested) : null;
    if (!$page) {
        $categories = function_exists('lpseo_business_categories') ? lpseo_business_categories() : [];
        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" class="lpseo-filters"><input type="hidden" name="page" value="lpseo-posts">';
        echo '<label>Cari LP <input type="search" name="s" value="' . esc_attr(isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '') . '" placeholder="jasa pembuatan website solo"></label>';
        echo '<label>Kategori <select name="kategori"><option value="">Semua kategori</option>';
        foreach ($categories as $cat_slug => $cat_def) {
            echo '<option value="' . esc_attr($cat_slug) . '"' . selected($cat_slug, $category, false) . '>' . esc_html($cat_def['label']) . '</option>';
        }
        echo '</select></label>';
        submit_button('Filter', 'secondary', '', false);
        echo '</form>';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        if ($search !== '' || $category !== '') {
            $pages = array_values(array_filter($pages, static function ($p) use ($search, $category) {
                $b = get_post_meta($p->ID, '_lpseo_brief', true);
                $b = is_array($b) ? $b : [];
                $haystack = strtolower($p->post_title . ' ' . ($b['keyword'] ?? '') . ' ' . ($b['market'] ?? ''));
                if ($search !== '' && strpos($haystack, strtolower($search)) === false) { return false; }
                if ($category === '') { return true; }
                $cat = $b['business_category'] ?? '';
                if ($cat === '' && !empty($b['keyword'])) {
                    $cat = function_exists('lpseo_business_category') ? lpseo_business_category($b['keyword'], $b['type'] ?? 'service') : 'jasa';
                }
                return $cat === $category;
            }));
        }
        echo '<table class="widefat striped"><thead><tr><th>LP</th><th>Kategori</th><th>Pasar</th><th>Artikel</th><th>Aksi</th></tr></thead><tbody>';
        if (!$pages) { echo '<tr><td colspan="5">Belum ada LP yang cocok.</td></tr>'; }
        foreach ($pages as $lp) {
            $b = get_post_meta($lp->ID, '_lpseo_brief', true);
            $b = is_array($b) ? $b : [];
            $cat = $b['business_category'] ?? '';
            if ($cat === '' && !empty($b['keyword'])) {
                $cat = function_exists('lpseo_business_category') ? lpseo_business_category($b['keyword'], $b['type'] ?? 'service') : 'jasa';
            }
            $count = count((array) get_posts([
                'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
                'suppress_filters' => true,
                'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => (int) $lp->ID, 'compare' => '=', 'type' => 'NUMERIC']],
            ]));
            echo '<tr><td><strong>' . esc_html($lp->post_title) . '</strong></td><td>' . esc_html($categories[$cat]['label'] ?? ucfirst($cat)) . '</td><td>' . esc_html($b['market'] ?? '') . '</td><td>' . $count . '</td><td>';
            echo '<a class="button button-primary" href="' . esc_url(add_query_arg(['page' => 'lpseo-posts', 'lp_id' => $lp->ID], admin_url('admin.php'))) . '">Buka Dashboard</a> ';
            echo '<a class="button" href="' . esc_url(get_permalink($lp->ID)) . '">Lihat LP</a>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        return;
    }
    $brief = get_post_meta($page->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $cat_key = $brief['business_category'] ?? 'jasa';
    $categories = function_exists('lpseo_business_categories') ? lpseo_business_categories() : [];
    echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=lpseo-posts')) . '">← Semua LP</a></p>';
    echo '<section class="lpseo-post-group"><h2>' . esc_html($page->post_title) . '</h2>';
    echo '<p class="lpseo-hint">Kategori: ' . esc_html($categories[$cat_key]['label'] ?? ucfirst($cat_key)) . ' · ' . esc_html($brief['keyword'] ?? '') . '</p>';
    echo '<p><a class="button button-primary" href="' . esc_url(lpseo_topics_url($page->ID)) . '">Dashboard support content</a> <a class="button" href="' . esc_url(get_permalink($page->ID)) . '">Lihat LP</a></p>';
    $posts = get_posts([
        'post_type' => 'post', 'post_status' => ['draft', 'pending', 'future', 'publish', 'private'],
        'numberposts' => -1, 'suppress_filters' => true,
        'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => (int) $page->ID, 'compare' => '=', 'type' => 'NUMERIC']],
    ]);
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lpseo-post-create"><input type="hidden" name="action" value="lpseo_post_action">';
    wp_nonce_field('lpseo_post_action');
    echo '<input type="hidden" name="lp_id" value="' . (int) $page->ID . '"><input type="hidden" name="post_op" value="create">';
    submit_button('Buat artikel baru', 'secondary');
    echo '</form>';
    echo '<table class="widefat striped"><thead><tr><th>Judul</th><th>Status</th><th>Jadwal</th><th>Aksi</th></tr></thead><tbody>';
    if (!$posts) { echo '<tr><td colspan="4">Belum ada artikel support.</td></tr>'; }
    foreach ($posts as $post) {
        $scheduled = get_post_meta($post->ID, '_lpseo_scheduled_for', true);
        echo '<tr><td><strong>' . esc_html($post->post_title) . '</strong></td><td>' . esc_html($post->post_status) . '</td><td>' . esc_html(is_string($scheduled) ? $scheduled : '—') . '</td><td>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lpseo-post-actions"><input type="hidden" name="action" value="lpseo_post_action">';
        wp_nonce_field('lpseo_post_action');
        echo '<input type="hidden" name="lp_id" value="' . (int) $page->ID . '"><input type="hidden" name="post_id" value="' . (int) $post->ID . '">';
        echo '<button class="button" name="post_op" value="draft">Draf</button> ';
        echo '<button class="button" name="post_op" value="publish">Terbitkan</button> ';
        echo '<input type="datetime-local" name="schedule_date" aria-label="Jadwal terbit"> <button class="button" name="post_op" value="schedule">Jadwalkan</button> ';
        echo '<a class="button" href="' . esc_url(get_edit_post_link($post->ID, 'raw')) . '">Edit</a> ';
        echo '<a class="button" href="' . esc_url(get_permalink($post->ID)) . '">Lihat</a> ';
        echo '<button class="button link-delete" name="post_op" value="delete" onclick="return confirm(\'Hapus artikel ini?\')">Hapus</button>';
        echo '</form></td></tr>';
    }
    echo '</tbody></table></section>';
    echo '</div>';
}

function lpseo_list_pages() {
    echo '<div class="wrap lpseo-admin"><h1 class="wp-heading-inline">' . esc_html('Daftar Landing Page') . '</h1> ';
    echo '<a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=lpseo-create')) . '">' . esc_html('Buat Landing Page') . '</a> ';
    lpseo_cleanup_form();
    echo '<hr class="wp-header-end">';
    $notice_key = 'lpseo_cleanup_notice_' . get_current_user_id();
    $notice = get_transient($notice_key);
    if (is_string($notice)) {
        delete_transient($notice_key);
        echo '<p role="status" class="lpseo-notice">' . esc_html($notice) . '</p>';
    }
    $delete_key = 'lpseo_delete_notice_' . get_current_user_id();
    $delete_notice = get_transient($delete_key);
    if (is_string($delete_notice)) {
        delete_transient($delete_key);
        echo '<p role="status" class="lpseo-notice">' . esc_html($delete_notice) . '</p>';
    }
    $pages = lpseo_managed_pages();
    echo '<div class="lpseo-bulkbar">';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'' .
        esc_js('Hapus SEMUA LP beserta turunannya? Tindakan ini permanen.') . '\');">';
    echo '<input type="hidden" name="action" value="lpseo_delete_lps">';
    echo '<input type="hidden" name="delete_mode" value="all">';
    wp_nonce_field('lpseo_delete_lps');
    echo '<label><input type="checkbox" name="include_children" value="1" checked> ' .
        esc_html('Hapus juga halaman/artikel turunan & inquiry') . '</label> ';
    echo '<button type="submit" class="button">' . esc_html('Hapus semua LP') . '</button></form>';
    echo '</div>';
    if (!$pages) {
        echo '<p>' . esc_html('Belum ada LP. Buat halaman lalu simpan keyword target di panel Landing Page SEO.') . '</p></div>';
        return;
    }

    // Filters: category, status, language, market.
    $filters = lpseo_active_filters();
    $category_filter = $filters['category'];
    $status_filter = $filters['status'];
    $language_filter = $filters['language'];
    $market_filter = $filters['market'];
    echo '<form class="lpseo-filters" method="get" action="">';
    echo '<input type="hidden" name="page" value="lpseo-pages">';
    echo '<label>' . esc_html('Kategori') . ' <select name="category"><option value="">' . esc_html('Semua') . '</option>';
    foreach (lpseo_categories() as $key => $cat) {
        echo '<option value="' . esc_attr($key) . '"' . selected($key, $category_filter, false) . '>' . esc_html($cat['label']) . '</option>';
    }
    echo '</select></label>';
    echo '<label>' . esc_html('Status') . ' <select name="status"><option value="">' . esc_html('Semua') . '</option>';
    foreach (['draft' => 'Draft', 'pending' => 'Pending', 'future' => 'Terjadwal', 'publish' => 'Terbit', 'private' => 'Privat'] as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($key, $status_filter, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label>';
    echo '<label>' . esc_html('Bahasa') . ' <select name="language"><option value="">' . esc_html('Semua') . '</option>';
    foreach (['id-ID' => 'Indonesia', 'en-US' => 'English (US)'] as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($key, $language_filter, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label>';
    echo '<label>' . esc_html('Kota/pasar') . ' <input type="search" name="market" value="' . esc_attr($market_filter) . '"></label>';
    echo '<button type="submit" class="button">' . esc_html('Filter') . '</button>';
    echo '</form>';

    $rows = [];
    foreach ($pages as $page) {
        $brief = get_post_meta($page->ID, '_lpseo_brief', true);
        $brief = is_array($brief) ? $brief : [];
        if ($category_filter !== '' && ($brief['type'] ?? '') !== $category_filter) {
            continue;
        }
        if ($status_filter !== '' && $page->post_status !== $status_filter) {
            continue;
        }
        if ($language_filter !== '' && ($brief['language'] ?? '') !== $language_filter) {
            continue;
        }
        if ($market_filter !== '' && stripos((string) ($brief['market'] ?? ''), $market_filter) === false) {
            continue;
        }
        $rows[] = [$page, $brief];
    }

    if (!$rows) {
        echo '<p>' . esc_html('Tidak ada LP yang cocok dengan filter.') . '</p></div>';
        return;
    }

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" id="lpseo-bulk-form" onsubmit="return confirm(\'' .
        esc_js('Hapus LP terpilih beserta turunannya? Tindakan ini permanen.') . '\');">';
    echo '<input type="hidden" name="action" value="lpseo_delete_lps">';
    echo '<input type="hidden" name="delete_mode" value="selected">';
    wp_nonce_field('lpseo_delete_lps');
    echo '<div class="lpseo-bulk-actions"><label for="lpseo-bulk-action">' . esc_html('Aksi massal') . '</label> ';
    echo '<select id="lpseo-bulk-action" name="bulk_action"><option value="">' . esc_html('Pilih aksi') . '</option>' .
        '<option value="delete">' . esc_html('Hapus LP terpilih + turunan') . '</option></select> ';
    echo '<label><input type="checkbox" name="include_children" value="1" checked> ' .
        esc_html('Termasuk turunan & inquiry') . '</label> ';
    echo '<button type="submit" class="button">' . esc_html('Terapkan') . '</button></div>';
    echo '<table class="widefat striped lpseo-table"><thead><tr>' .
        '<th scope="col"><input type="checkbox" id="lpseo-select-all" aria-label="' . esc_attr('Pilih semua LP') . '"></th>' .
        '<th scope="col">' . esc_html('Landing page') . '</th><th scope="col">' . esc_html('Kategori') . '</th>' .
        '<th scope="col">' . esc_html('Kota') . '</th><th scope="col">' . esc_html('Bahasa') . '</th>' .
        '<th scope="col">' . esc_html('Status WordPress') . '</th><th scope="col">' . esc_html('Review') . '</th>' .
        '<th scope="col">' . esc_html('Content support') . '</th><th scope="col">' . esc_html('Aksi') . '</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        [$page, $brief] = $row;
        $approval = get_post_meta($page->ID, '_lpseo_approval', true);
        $ready = lpseo_readiness($page->ID);
        $approved = $ready !== '' && is_array($approval) && ($approval['revision'] ?? '') === $ready;
        $status_obj = get_post_status_object($page->post_status);
        echo '<tr><td><input type="checkbox" name="lp_ids[]" value="' . (int) $page->ID . '" aria-label="' .
            esc_attr('Pilih LP ' . $page->post_title) . '"></td><td><a href="' .
            esc_url(get_edit_post_link($page->ID, 'raw')) . '">' . esc_html($page->post_title) . '</a>';
        $permalink = get_permalink($page->ID);
        if (is_string($permalink) && $permalink !== '') {
            echo ' <a href="' . esc_url($permalink) . '" target="_blank" rel="noopener">' . esc_html('Lihat') . '</a>';
        }
        echo '</td><td>' . esc_html(lpseo_category($brief['type'] ?? '')['label']) . '</td>' .
            '<td>' . esc_html((string) ($brief['market'] ?? '')) . '</td>' .
            '<td>' . esc_html($brief['language'] ?? '') . '</td>' .
            '<td>' . esc_html($status_obj ? $status_obj->label : $page->post_status) . '</td>' .
            '<td>' . ($approved ? '<span class="lpseo-badge lpseo-badge-ok">' . esc_html('Disetujui') . '</span>' : '<span class="lpseo-badge lpseo-badge-wait">' . esc_html('Menunggu review') . '</span>') . '</td><td>' .
            (lpseo_can_generate_support($page->ID) ? '<span class="lpseo-badge lpseo-badge-ok">' . esc_html('Memenuhi syarat') . '</span>' : '<span class="lpseo-badge lpseo-badge-locked">' . esc_html('Terkunci') . '</span>') . '</td>';
        // One next-step button: the workspace opens on the tab that needs action.
        if (empty($brief['keyword']) || trim(wp_strip_all_tags((string) $page->post_content)) === '') {
            $lpseo_tab = 'konten';
        } elseif (!$approved) {
            $lpseo_tab = 'review';
        } elseif (!lpseo_can_generate_support($page->ID)) {
            $lpseo_tab = 'silo';
        } else {
            $lpseo_tab = 'silo';
        }
        echo '<td><a class="button button-small button-primary" href="' . esc_url(lpseo_lp_url($page->ID, $lpseo_tab)) . '">' . esc_html('Lanjutkan') . '</a> ';
        echo '<a class="button button-small" href="' . esc_url(get_edit_post_link($page->ID, 'raw')) . '">' . esc_html('Edit') . '</a> ';
        if (is_string($permalink) && $permalink !== '') {
            echo '<a class="button button-small" href="' . esc_url($permalink) . '" target="_blank" rel="noopener">' . esc_html('Lihat hasil') . '</a>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></form>';
    echo '<script>document.getElementById("lpseo-select-all").addEventListener("change",function(){' .
        'document.querySelectorAll("#lpseo-bulk-form input[name=\\"lp_ids[]\\"]").forEach(function(c){c.checked=this.checked;},this);' .
        '});</script>';
    echo '</div>';
}

/** Delete one LP and optionally everything attached to it. Returns number of deleted posts. */
function lpseo_delete_lp($lp_id, $include_children = true) {
    $lp_id = (int) $lp_id;
    if ($lp_id < 1 || !get_post($lp_id)) {
        return 0;
    }
    $ids = [$lp_id];
    if ($include_children) {
        $child_pages = get_posts([
            'post_type' => 'page', 'post_status' => 'any', 'post_parent' => $lp_id,
            'fields' => 'ids', 'numberposts' => -1, 'suppress_filters' => true,
        ]);
        $support_posts = get_posts([
            'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true,
            'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => $lp_id, 'compare' => '=', 'type' => 'NUMERIC']],
        ]);
        $inquiries = get_posts([
            'post_type' => 'lpseo_inquiry', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true,
            'meta_query' => [['key' => '_lpseo_inquiry_lp_id', 'value' => $lp_id, 'compare' => '=', 'type' => 'NUMERIC']],
        ]);
        $ids = array_merge($ids, (array) $child_pages, (array) $support_posts, (array) $inquiries);
    }
    $deleted = 0;
    foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
        if ($id > 0 && wp_delete_post($id, true)) {
            $deleted++;
        }
    }
    return $deleted;
}

/** Bulk / delete-all LP action from the list screen. */
add_action('admin_post_lpseo_delete_lps', function () {
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    check_admin_referer('lpseo_delete_lps');
    $mode = isset($_POST['delete_mode']) && sanitize_key((string) $_POST['delete_mode']) === 'all' ? 'all' : 'selected';
    $include_children = !empty($_POST['include_children']);
    $managed = array_map(static function ($page) { return (int) $page->ID; }, lpseo_managed_pages());
    if ($mode === 'all') {
        $ids = $managed;
    } else {
        if (sanitize_key((string) ($_POST['bulk_action'] ?? '')) !== 'delete') {
            wp_safe_redirect(admin_url('admin.php?page=lpseo-pages'));
            exit;
        }
        $submitted = isset($_POST['lp_ids']) && is_array($_POST['lp_ids']) ? array_map('absint', $_POST['lp_ids']) : [];
        $ids = array_values(array_intersect($managed, $submitted));
    }
    $deleted = 0;
    foreach ($ids as $lp_id) {
        if (current_user_can('edit_post', $lp_id)) {
            $deleted += lpseo_delete_lp($lp_id, $include_children);
        }
    }
    set_transient('lpseo_delete_notice_' . get_current_user_id(),
        $deleted > 0 ? sprintf('Dihapus %d post (LP dan turunannya).', $deleted) : 'Tidak ada LP yang dihapus.', 120);
    wp_safe_redirect(admin_url('admin.php?page=lpseo-pages'));
    exit;
});

/* --------------------------------------------------------------------------
 * Topic dashboard (opened by clicking one LP)
 * ------------------------------------------------------------------------ */

function lpseo_topics_action_page() {
    $lp_id = isset($_POST['lp_post_id']) && is_scalar($_POST['lp_post_id']) ? absint($_POST['lp_post_id']) : 0;
    check_admin_referer('lpseo_topics_manage_' . $lp_id);
    $post = $lp_id ? get_post($lp_id) : null;
    if (!$post || $post->post_type !== 'page' || !current_user_can('edit_post', $lp_id)) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    return $post;
}

function lpseo_topics_redirect($lp_id, $message) {
    $from = isset($_REQUEST['lpseo_from']) && is_string($_REQUEST['lpseo_from']) ? $_REQUEST['lpseo_from'] : '';
    if ($from === 'lp' && function_exists('lpseo_lp_url') && $lp_id) {
        set_transient('lpseo_lp_notice_' . get_current_user_id(), $message, 120);
        wp_safe_redirect(lpseo_lp_url($lp_id, 'silo'));
        exit;
    }
    set_transient('lpseo_topics_notice_' . get_current_user_id(), $message, 120);
    wp_safe_redirect(lpseo_topics_url($lp_id));
    exit;
}

function lpseo_topics_save($lp_id, $topics) {
    update_post_meta((int) $lp_id, '_lpseo_topics', $topics);
}

add_action('admin_post_lpseo_topics_generate', function () {
    lpseo_raise_time_limit(300);
    $post = lpseo_topics_action_page();
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    if (empty($brief['keyword'])) {
        lpseo_topics_redirect($post->ID, 'Simpan keyword target LP terlebih dahulu.');
    }
    $generated = lpseo_generate_topics($post->ID, $brief, lpseo_settings());
    if (is_wp_error($generated)) {
        lpseo_topics_redirect($post->ID, $generated->get_error_message());
    }
    $existing = get_post_meta($post->ID, '_lpseo_topics', true);
    $existing = is_array($existing) ? $existing : [];
    foreach ($generated as $topic) {
        $exists = false;
        foreach ($existing as $old) {
            if (is_array($old) && strtolower(trim((string) ($old['keyword'] ?? ''))) === strtolower(trim((string) ($topic['keyword'] ?? '')))) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $existing[] = $topic;
        }
    }
    lpseo_topics_save($post->ID, $existing);
    if (!empty($existing)) {
        set_transient('lpseo_wizard_lp_' . get_current_user_id(), (int) $post->ID, HOUR_IN_SECONDS);
        $auto = wp_nonce_url(add_query_arg([
            'action' => 'lpseo_wizard_step3', 'lp_post_id' => $post->ID, 'topic_index' => 0,
        ], admin_url('admin-post.php')), 'lpseo_wizard_3_' . $post->ID);
        wp_safe_redirect(lpseo_clean_url($auto));
        exit;
    }
    lpseo_topics_redirect($post->ID, count($generated) . ' ide topik SILO dibuat oleh AI.');
});

add_action('admin_post_lpseo_topic_add', function () {
    $post = lpseo_topics_action_page();
    $title = isset($_POST['topic_title']) && is_string($_POST['topic_title']) ? sanitize_text_field($_POST['topic_title']) : '';
    $keyword = isset($_POST['topic_keyword']) && is_string($_POST['topic_keyword']) ? sanitize_text_field($_POST['topic_keyword']) : '';
    $funnel = isset($_POST['topic_funnel']) && is_string($_POST['topic_funnel']) ? $_POST['topic_funnel'] : 'tofu';
    if ($title === '' || $keyword === '') {
        lpseo_topics_redirect($post->ID, 'Judul dan kata kunci topik harus diisi.');
    }
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $primary = isset($brief['keyword']) && is_string($brief['keyword']) ? $brief['keyword'] : '';
    $normalize = static function ($v) { return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $v))); };
    if ($primary !== '' && $normalize($keyword) === $normalize($primary)) {
        lpseo_topics_redirect($post->ID, 'Kata kunci topik tidak boleh sama dengan keyword utama SILO.');
    }
    $topics = get_post_meta($post->ID, '_lpseo_topics', true);
    $topics = is_array($topics) ? $topics : [];
    foreach ($topics as $old) {
        if (is_array($old) && $normalize($old['keyword'] ?? '') === $normalize($keyword)) {
            lpseo_topics_redirect($post->ID, 'Topik dengan kata kunci itu sudah ada.');
        }
    }
    $topics[] = [
        'title' => $title, 'keyword' => $keyword,
        'funnel' => in_array($funnel, ['tofu', 'mofu', 'bofu'], true) ? $funnel : 'tofu',
        'angle' => '', 'source' => 'manual', 'status' => 'idea',
    ];
    lpseo_topics_save($post->ID, $topics);
    lpseo_topics_redirect($post->ID, 'Topik ditambahkan.');
});

add_action('admin_post_lpseo_topic_status', function () {
    $post = lpseo_topics_action_page();
    $index = isset($_POST['topic_index']) && is_scalar($_POST['topic_index']) ? absint($_POST['topic_index']) : -1;
    $status = isset($_POST['topic_status']) && is_string($_POST['topic_status']) ? $_POST['topic_status'] : '';
    $topics = get_post_meta($post->ID, '_lpseo_topics', true);
    $topics = is_array($topics) ? $topics : [];
    if (!isset($topics[$index]) || !is_array($topics[$index]) || !in_array($status, ['approved', 'rejected', 'idea'], true)) {
        lpseo_topics_redirect($post->ID, 'Topik tidak ditemukan.');
    }
    $topics[$index]['status'] = $status;
    lpseo_topics_save($post->ID, $topics);
    lpseo_topics_redirect($post->ID, 'Status topik diperbarui.');
});

add_action('admin_post_lpseo_topic_delete', function () {
    $post = lpseo_topics_action_page();
    $index = isset($_POST['topic_index']) && is_scalar($_POST['topic_index']) ? absint($_POST['topic_index']) : -1;
    $topics = get_post_meta($post->ID, '_lpseo_topics', true);
    $topics = is_array($topics) ? $topics : [];
    if (!isset($topics[$index])) {
        lpseo_topics_redirect($post->ID, 'Topik tidak ditemukan.');
    }
    unset($topics[$index]);
    lpseo_topics_save($post->ID, array_values($topics));
    lpseo_topics_redirect($post->ID, 'Topik dihapus.');
});

add_action('admin_post_lpseo_topic_draft', function () {
    lpseo_raise_time_limit(300);
    $post = lpseo_topics_action_page();
    $index = isset($_POST['topic_index']) && is_scalar($_POST['topic_index']) ? absint($_POST['topic_index']) : -1;
    $topics = get_post_meta($post->ID, '_lpseo_topics', true);
    $topics = is_array($topics) ? $topics : [];
    if (!isset($topics[$index]) || !is_array($topics[$index])) {
        lpseo_topics_redirect($post->ID, 'Topik tidak ditemukan.');
    }
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $draft = lpseo_generate_support_article($post->ID, $brief, lpseo_settings(), $topics[$index]);
    if (is_wp_error($draft)) {
        lpseo_topics_redirect($post->ID, $draft->get_error_message());
    }
    $scheduled = function_exists('lpseo_schedule_support_post') ? lpseo_schedule_support_post($draft, $index) : false;
    $topics[$index]['status'] = 'used';
    $topics[$index]['draft_id'] = (int) $draft;
    if ($scheduled) {
        $topics[$index]['scheduled_for'] = $scheduled;
    }
    lpseo_topics_save($post->ID, $topics);
    lpseo_topics_redirect($post->ID, 'Draf artikel dibuat. Status topik: Terpakai.');
});

function lpseo_topics_page() {
    $lp_id = isset($_GET['lp_post_id']) && is_scalar($_GET['lp_post_id']) ? absint($_GET['lp_post_id']) : 0;
    $post = $lp_id ? get_post($lp_id) : null;
    if (!$post || $post->post_type !== 'page' || !current_user_can('edit_post', $lp_id)) {
        wp_die(esc_html('LP tidak ditemukan atau akses ditolak.'), '', ['response' => 403]);
    }
    $brief = get_post_meta($lp_id, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $topics = get_post_meta($lp_id, '_lpseo_topics', true);
    $topics = is_array($topics) ? array_values($topics) : [];
    $nonce = wp_create_nonce('lpseo_topics_manage_' . $lp_id);
    $tab = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'ide';
    $tabs = ['ide' => 'Ide', 'approved' => 'Disetujui', 'used' => 'Terpakai', 'rejected' => 'Ditolak', 'all' => 'Semua'];
    if (!isset($tabs[$tab])) {
        $tab = 'ide';
    }

    echo '<div class="wrap lpseo-admin lpseo-topics-page">';
    echo '<h1>' . esc_html('Topik — ' . $post->post_title) . '</h1>';
    echo '<p class="lpseo-hint">' . esc_html('SILO keyword utama: ' . ($brief['keyword'] ?? '-') . '. Ide AI memakai semantic keyword & entitas, tidak mengulang/menduplikasi keyword utama.') . '</p>';
    echo '<p><a class="button" href="' . esc_url(get_edit_post_link($lp_id, 'raw')) . '">' . esc_html('Kembali ke LP') . '</a></p>';

    $notice_key = 'lpseo_topics_notice_' . get_current_user_id();
    $notice = get_transient($notice_key);
    if (is_string($notice)) {
        delete_transient($notice_key);
        echo '<p role="status" class="lpseo-notice">' . esc_html($notice) . '</p>';
    }

    echo '<form class="lpseo-topic-add" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="lpseo_topic_add"><input type="hidden" name="lp_post_id" value="' . (int) $lp_id . '">';
    wp_nonce_field('lpseo_topics_manage_' . $lp_id);
    echo '<label>' . esc_html('Judul topik manual') . ' <input type="text" name="topic_title" class="regular-text" placeholder="mis. Panduan lengkap optimasi Core Web Vitals"></label>';
    echo '<label>' . esc_html('Kata kunci utama') . ' <input type="text" name="topic_keyword" class="regular-text" placeholder="mis. core web vitals"></label>';
    echo '<label>' . esc_html('Funnel') . ' <select name="topic_funnel"><option value="tofu">TOFU</option><option value="mofu">MOFU</option><option value="bofu">BOFU</option></select></label>';
    submit_button('Tambah Topik', 'primary', 'submit', false);
    echo '</form>';

    echo '<form class="lpseo-topic-generate" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="lpseo_topics_generate"><input type="hidden" name="lp_post_id" value="' . (int) $lp_id . '">';
    wp_nonce_field('lpseo_topics_manage_' . $lp_id);
    submit_button('Generate ide topik dengan AI', 'secondary', 'submit', false);
    echo '</form>';

    echo '<nav class="lpseo-topic-tabs" aria-label="' . esc_attr('Filter status topik') . '">';
    foreach ($tabs as $key => $label) {
        $url = lpseo_clean_url(add_query_arg(['page' => 'lpseo-topics', 'lp_post_id' => $lp_id, 'status' => $key], admin_url('admin.php')));
        echo '<a class="' . ($key === $tab ? 'current' : '') . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a> ';
    }
    echo '</nav>';

    echo '<div class="lpseo-topic-list">';
    $shown = 0;
    foreach ($topics as $index => $topic) {
        if (!is_array($topic)) {
            continue;
        }
        $status = isset($topic['status']) && is_string($topic['status']) ? $topic['status'] : 'idea';
        if ($tab !== 'all' && $status !== $tab) {
            continue;
        }
        $shown++;
        $funnel = isset($topic['funnel']) && is_string($topic['funnel']) ? strtoupper($topic['funnel']) : 'TOFU';
        $source = ($topic['source'] ?? '') === 'ai' ? 'ai' : 'manual';
        echo '<article class="lpseo-topic">';
        echo '<div><strong>' . esc_html((string) ($topic['title'] ?? '')) . '</strong> <span class="lpseo-funnel lpseo-funnel-' . esc_attr(strtolower($funnel)) . '">' . esc_html($funnel) . '</span>';
        echo '<p class="lpseo-hint">ide · ' . esc_html((string) ($topic['keyword'] ?? '')) . ' · ' . esc_html($source) . '</p></div>';
        echo '<div class="lpseo-topic-actions">';
        foreach ([['approved', 'Approve'], ['rejected', 'Tolak'], ['idea', 'Ide']] as $state) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lpseo_topic_status"><input type="hidden" name="lp_post_id" value="' . (int) $lp_id . '"><input type="hidden" name="topic_index" value="' . (int) $index . '"><input type="hidden" name="topic_status" value="' . esc_attr($state[0]) . '">';
            wp_nonce_field('lpseo_topics_manage_' . $lp_id);
            echo '<button class="button button-small">' . esc_html($state[1]) . '</button></form>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lpseo_topic_draft"><input type="hidden" name="lp_post_id" value="' . (int) $lp_id . '"><input type="hidden" name="topic_index" value="' . (int) $index . '">';
        wp_nonce_field('lpseo_topics_manage_' . $lp_id);
        echo '<button class="button button-small button-primary">' . esc_html('Generate') . '</button></form>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lpseo_topic_delete"><input type="hidden" name="lp_post_id" value="' . (int) $lp_id . '"><input type="hidden" name="topic_index" value="' . (int) $index . '">';
        wp_nonce_field('lpseo_topics_manage_' . $lp_id);
        echo '<button class="button button-small">' . esc_html('Hapus') . '</button></form>';
        echo '</div></article>';
    }
    if (!$shown) {
        echo '<p>' . esc_html('Belum ada topik pada filter ini. Klik “Generate ide topik dengan AI” atau tambah manual.') . '</p>';
    }
    echo '</div></div>';
}

function lpseo_active_filters() {
    $get = static function ($key) {
        return isset($_GET[$key]) && is_scalar($_GET[$key]) ? sanitize_text_field(wp_unslash((string) $_GET[$key])) : '';
    };
    return [
        'category' => $get('category'), 'status' => $get('status'),
        'language' => $get('language'), 'market' => $get('market'),
    ];
}

/* --------------------------------------------------------------------------
 * Settings
 * ------------------------------------------------------------------------ */

add_action('admin_init', function () {
    register_setting('lpseo', 'lpseo_settings', ['sanitize_callback' => function ($input) {
        $input = is_array($input) ? $input : [];
        $old = lpseo_settings();
        // Start from saved settings: only fields rendered on the active tab are
        // submitted, so all other tabs must survive a save untouched.
    $settings = $old;
        $has = static function ($key) use ($input) { return array_key_exists($key, $input); };
        $text = static function ($key) use ($input, $settings, $has) {
            return $has($key) && is_string($input[$key]) ? sanitize_text_field($input[$key]) : ($settings[$key] ?? '');
        };
        $area = static function ($key) use ($input, $settings, $has) {
            return $has($key) && is_string($input[$key]) ? sanitize_textarea_field($input[$key]) : ($settings[$key] ?? '');
        };
        $framework = $has('default_framework') ? sanitize_key((string) $input['default_framework']) : ($settings['default_framework'] ?? 'aida');
        $settings['default_framework'] = function_exists('lpseo_frameworks') && isset(lpseo_frameworks()[$framework]) ? $framework : 'aida';
        $bool = static function ($key, $default = 0) use ($input, $settings, $has) {
            if ($has($key)) { return absint($input[$key]) ? 1 : 0; }
            return array_key_exists($key, $settings) ? ((int) $settings[$key] ? 1 : 0) : $default;
        };
        foreach (['gemini_model', 'router_model', 'image_model', 'image_size', 'brand', 'turnstile_site_key'] as $key) {
            $settings[$key] = $text($key);
        }
        $settings['theme'] = $has('theme') && $input['theme'] === 'dark' ? 'dark' : ($settings['theme'] ?? 'light');
        foreach (['bg_color', 'text_color', 'accent_color'] as $key) {
            if ($has($key)) { $settings[$key] = sanitize_hex_color($input[$key]); }
        }
        foreach (['keyword_prompt', 'semantic_keywords', 'entities', 'brief', 'inquiry_fields',
            'inquiry_success_text', 'inquiry_success_text_en', 'default_price_cards', 'master_offers'] as $key) {
            $settings[$key] = $area($key);
        }
        foreach (['inquiry_title', 'inquiry_button_text', 'inquiry_intro',
            'inquiry_label_name', 'inquiry_label_email', 'inquiry_label_phone', 'inquiry_label_message',
            'inquiry_title_en', 'inquiry_button_text_en', 'inquiry_intro_en',
            'inquiry_label_name_en', 'inquiry_label_email_en', 'inquiry_label_phone_en', 'inquiry_label_message_en'] as $key) {
            $settings[$key] = $text($key);
        }
        $settings['inquiry_notify_email'] = $has('inquiry_notify_email') && is_string($input['inquiry_notify_email'])
            ? sanitize_email($input['inquiry_notify_email']) : ($settings['inquiry_notify_email'] ?? '');
        $settings['inquiry_rate_limit'] = $has('inquiry_rate_limit')
            ? min(20, max(1, absint($input['inquiry_rate_limit']))) : ($settings['inquiry_rate_limit'] ?? 5);
        $settings['inquiry_rate_window'] = $has('inquiry_rate_window')
            ? min(86400, max(60, absint($input['inquiry_rate_window']))) : ($settings['inquiry_rate_window'] ?? 3600);
        $settings['posts_per_day'] = $has('posts_per_day')
            ? min(4, max(1, absint($input['posts_per_day']))) : ($settings['posts_per_day'] ?? 1);
        $settings['ai_timeout'] = $has('ai_timeout')
            ? min(55, max(10, absint($input['ai_timeout']))) : ($settings['ai_timeout'] ?? 45);
        $language = $has('inquiry_language') ? sanitize_key($input['inquiry_language']) : ($settings['inquiry_language'] ?? 'auto');
        $settings['inquiry_language'] = in_array($language, ['auto', 'id-ID', 'en-US'], true) ? $language : 'auto';
        $geo = $has('inquiry_geo_provider') ? sanitize_key($input['inquiry_geo_provider']) : ($settings['inquiry_geo_provider'] ?? 'auto');
        $settings['inquiry_geo_provider'] = in_array($geo, ['auto', 'cloudflare', 'ipapi', 'none'], true) ? $geo : 'auto';
        foreach (['inquiry_enabled' => 1, 'inquiry_trust_cf' => 0, 'turnstile_enabled' => 0, 'schedule_enabled' => 0,
            'antislop_enabled' => 1, 'auto_topics_enabled' => 1, 'auto_intent_enabled' => 1,
            'auto_content_enabled' => 1, 'auto_image_enabled' => 0] as $key => $default) {
            $settings[$key] = $bool($key, $default);
        }
        $new_secret = $text('turnstile_secret_key');
        // Blank password field keeps the saved secret; never echo it back.
        $settings['turnstile_secret_key'] = $new_secret !== '' ? $new_secret : ($settings['turnstile_secret_key'] ?? '');
        $tag = $text('amazon_affiliate_tag');
        $settings['amazon_affiliate_tag'] = preg_match('/^[A-Za-z0-9_-]*$/', $tag) ? $tag : '';
        foreach (['gemini', 'router'] as $provider) {
            $key = $provider . '_key';
            $new_key = $has($key) && is_string($input[$key]) ? sanitize_text_field($input[$key]) : '';
            $settings[$key] = !empty($input[$provider . '_clear']) ? '' :
                ($new_key ?: ($settings[$key] ?? ''));
        }
        $settings['router_url'] = $has('router_url') && is_string($input['router_url'])
            ? esc_url_raw($input['router_url'], ['https']) : ($settings['router_url'] ?? '');
        if ($has('brands')) {
            $settings['brands'] = [];
            $lines = preg_split('/\R/u', is_string($input['brands']) ? sanitize_textarea_field($input['brands']) : '');
            foreach ((is_array($lines) ? $lines : []) as $brand) {
                $brand = trim($brand);
                if ($brand !== '') { $settings['brands'][md5($brand)] = $brand; }
            }
        }
        return $settings;
    }]);
});

function lpseo_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $settings = lpseo_settings();
    $tabs = [
        'umum' => 'Umum & Tampilan', 'ai' => 'AI & Gambar', 'keyword' => 'Keyword & SILO',
        'inquiry' => 'Form Inquiry', 'amazon' => 'Amazon & Lainnya',
    ];
    $active_tab = isset($_GET['tab']) ? sanitize_key((string) $_GET['tab']) : 'umum';
    if (!isset($tabs[$active_tab])) { $active_tab = 'umum'; }
    echo '<div class="wrap lpseo-admin"><h1>' . esc_html('LP SEO Generator') . '</h1>';
    echo '<p class="lpseo-admin-intro">' . esc_html('Pengaturan dikelompokkan per fitur. API key tidak pernah ditampilkan.') . '</p>';
    echo '<nav class="lpseo-settings-tabs" aria-label="' . esc_attr('Tab pengaturan') . '">';
    foreach ($tabs as $tab_key => $tab_label) {
        $url = add_query_arg(['page' => 'lpseo-settings', 'tab' => $tab_key], admin_url('admin.php'));
        echo '<a class="' . esc_attr($tab_key === $active_tab ? 'active' : '') . '" href="' . esc_url($url) . '"' .
            ($tab_key === $active_tab ? ' aria-current="page"' : '') . '>' . esc_html($tab_label) . '</a>';
    }
    echo '</nav>';
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('lpseo');
    echo '<table class="form-table lpseo-settings-table" role="presentation">';
    $fields = [
        'theme' => ['Tampilan LP default', ['light' => 'Terang (light)', 'dark' => 'Gelap (dark)']],
        'default_framework' => ['Framework konten default untuk LP baru', function_exists('lpseo_framework_options') ? lpseo_framework_options() : ['aida' => 'AIDA']],
        'antislop_enabled' => ['Anti-slop writing rules pada prompt AI', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'bg_color' => ['Warna latar LP', 'color'], 'text_color' => ['Warna teks LP', 'color'],
        'accent_color' => ['Warna aksen / CTA LP', 'color'],
        'keyword_prompt' => ['Prompt riset keyword & outline (dipakai AI)', 'textarea'],
        'semantic_keywords' => ['Semantic keyword global (opsional; satu per baris)', 'textarea', 'Otomatis dibuat dari keyword LP bila kosong'],
        'entities' => ['Entitas keyword / area global (opsional; satu per baris)', 'textarea', 'Otomatis dibuat dari keyword LP bila kosong'],
        'inquiry_enabled' => ['Aktifkan form inquiry di semua LP', ['0' => 'Nonaktif', '1' => 'Aktif']],
        'inquiry_language' => ['Bahasa form inquiry', [
            'auto' => 'Otomatis (ikuti bahasa LP)', 'id-ID' => 'Indonesia', 'en-US' => 'English',
        ]],
        'inquiry_title' => ['Judul form inquiry (ID)', 'text'],
        'inquiry_intro' => ['Pembuka form inquiry (ID)', 'text'],
        'inquiry_button_text' => ['Teks tombol kirim inquiry (ID)', 'text'],
        'inquiry_success_text' => ['Pesan sukses inquiry (ID)', 'textarea'],
        'inquiry_label_name' => ['Label field Nama (ID)', 'text'],
        'inquiry_label_email' => ['Label field Email (ID)', 'text'],
        'inquiry_label_phone' => ['Label field Telepon (ID)', 'text'],
        'inquiry_label_message' => ['Label field Pesan (ID)', 'text'],
        'inquiry_title_en' => ['Inquiry form title (EN)', 'text'],
        'inquiry_intro_en' => ['Inquiry form intro (EN)', 'text'],
        'inquiry_button_text_en' => ['Inquiry submit button (EN)', 'text'],
        'inquiry_success_text_en' => ['Inquiry success message (EN)', 'textarea'],
        'inquiry_label_name_en' => ['Name field label (EN)', 'text'],
        'inquiry_label_email_en' => ['Email field label (EN)', 'text'],
        'inquiry_label_phone_en' => ['Phone field label (EN)', 'text'],
        'inquiry_label_message_en' => ['Message field label (EN)', 'text'],
        'inquiry_fields' => ['Field form (name, email, phone, message — satu per baris)', 'textarea'],
        'inquiry_notify_email' => ['Email notifikasi inquiry (kosongkan untuk tidak mengirim)', 'text'],
        'inquiry_rate_limit' => ['Maksimal inquiry per IP per jendela', 'text'],
        'inquiry_rate_window' => ['Jendela throttle IP (detik)', 'text'],
        'inquiry_geo_provider' => ['Sumber deteksi kota/IP', [
            'auto' => 'Otomatis (Cloudflare dulu, lalu IP API)', 'cloudflare' => 'Cloudflare saja',
            'ipapi' => 'IP API saja', 'none' => 'Nonaktif',
        ]],
        'inquiry_trust_cf' => ['Percaya header IP Cloudflare (CF-Connecting-IP)', ['0' => 'Tidak', '1' => 'Ya']],
        'turnstile_enabled' => ['Cloudflare Turnstile pada form inquiry', ['0' => 'Nonaktif', '1' => 'Aktif']],
        'turnstile_site_key' => ['Turnstile site key', 'text'],
        'turnstile_secret_key' => ['Turnstile secret key', 'password'],
        'schedule_enabled' => ['Jadwalkan artikel otomatis', ['0' => 'Tidak (simpan sebagai draf)', '1' => 'Ya (terbit terjadwal)']],
        'posts_per_day' => ['Jumlah post per hari', 'text'],
        'brand' => ['Brand utama (dipakai LP bila brand khusus kosong)', 'text'],
        'default_price_cards' => ['Paket & harga default (Nama | Harga | Deskripsi | Fitur)', 'textarea', 'Satu paket per baris; harga hanya jika benar-benar disepakati'],
        'master_offers' => ['Master jasa/produk (disimpan otomatis dari form Kategori Bisnis)', 'hidden', ''],
        'brief' => ['Brief brand global', 'textarea'], 'brands' => ['Brand tersimpan (satu nama per baris)', 'textarea'],
        'gemini_model' => ['Model Gemini', 'text'], 'gemini_key' => ['API key Gemini', 'password'],
        'router_url' => ['Base URL HTTPS 9Router (termasuk /v1 jika diperlukan)', 'url'],
        'router_model' => ['Model 9Router', 'text'], 'router_key' => ['API key 9Router', 'password'],
        'ai_timeout' => ['Batas waktu request AI (detik, 10–55)', 'text'],
        'auto_topics_enabled' => ['Otomatis: generate topik support', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'auto_intent_enabled' => ['Otomatis: pemahaman target keyword', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'auto_content_enabled' => ['Otomatis: buat konten artikel', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'auto_image_enabled' => ['Otomatis: buat gambar artikel', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'image_model' => ['Model gambar 9Router (mis. gemini/gemini-3-pro-image-preview)', 'text'],
        'image_size' => ['Ukuran gambar (mis. 1024x1024)', 'text'],
        'amazon_affiliate_tag' => ['Kode afiliasi Amazon (tag)', 'text'],
    ];
    $tab_map = [
        'umum' => ['theme', 'bg_color', 'text_color', 'accent_color', 'brand', 'brief', 'brands', 'default_price_cards', 'master_offers', 'antislop_enabled'],
        'ai' => ['gemini_model', 'gemini_key', 'router_url', 'router_model', 'router_key', 'ai_timeout', 'image_model', 'image_size',
            'auto_topics_enabled', 'auto_intent_enabled', 'auto_content_enabled', 'auto_image_enabled'],
        'keyword' => ['keyword_prompt', 'semantic_keywords', 'entities', 'schedule_enabled', 'posts_per_day'],
        'inquiry' => array_values(array_filter(array_keys($fields), static function ($key) {
            return strpos($key, 'inquiry_') === 0 || strpos($key, 'turnstile_') === 0;
        })),
        'amazon' => ['amazon_affiliate_tag'],
    ];
    $visible_keys = isset($tab_map[$active_tab]) ? $tab_map[$active_tab] : $tab_map['umum'];
    echo '<div class="lpseo-settings-panel">';
    foreach ($fields as $key => $definition) {
        if (!in_array($key, $visible_keys, true)) { continue; }
        $value = $settings[$key] ?? '';
        if (is_bool($value)) { $value = $value ? '1' : '0'; }
        if (is_int($value) || is_float($value)) { $value = (string) $value; }
        $color_defaults = ['bg_color' => '#F8FAFC', 'text_color' => '#0F172A', 'accent_color' => '#A16207'];
        if (isset($color_defaults[$key]) && ($value === '' || !is_string($value))) { $value = $color_defaults[$key]; }
        $keyword_prompt_default = "You are the keyword strategist for a local SEO landing page. From TARGET_KEYWORD and MARKET, produce:\n" .
            "1) semantic_keywords: 8-12 buyer-intent variants (cara memilih, biaya, checklist, untuk UMKM, terbaik) without duplicates;\n" .
            "2) entities: brand, city and nearby areas, service category;\n" .
            "3) outline: one differentiated buyer-intent heading per LP section in the validated section order, keyword-aware and tied to the offer facts;\n" .
            "Return JSON: {\"semantic_keywords\":[],\"entities\":[],\"outline\":[]}.\n" .
            "Headings must vary per keyword and offer; never reuse one skeleton for every keyword. Never invent prices, testimonials, certifications or addresses. Use the LP language.";
        $inquiry_defaults = [
            'keyword_prompt' => $keyword_prompt_default,
            'inquiry_enabled' => '1', 'inquiry_language' => 'auto',
            'inquiry_title' => 'Minta penawaran', 'inquiry_intro' => 'Ceritakan kebutuhan Anda. Kami akan membalas melalui kontak yang Anda berikan.',
            'inquiry_fields' => "name\nemail\nphone\nmessage", 'inquiry_button_text' => 'Kirim inquiry',
            'inquiry_success_text' => 'Pesan Anda sudah kami terima. Kami akan menghubungi Anda melalui kontak yang diberikan.',
            'inquiry_label_name' => 'Nama', 'inquiry_label_email' => 'Email',
            'inquiry_label_phone' => 'WhatsApp / Telepon', 'inquiry_label_message' => 'Pesan',
            'inquiry_title_en' => 'Request a quote', 'inquiry_intro_en' => 'Tell us what you need. We will reply using the contact details you provide.',
            'inquiry_button_text_en' => 'Send inquiry',
            'inquiry_success_text_en' => 'Thank you. We have received your message and will contact you soon.',
            'inquiry_label_name_en' => 'Name', 'inquiry_label_email_en' => 'Email',
            'inquiry_label_phone_en' => 'WhatsApp / Phone', 'inquiry_label_message_en' => 'Message',
            'inquiry_rate_limit' => '5', 'inquiry_rate_window' => '3600', 'inquiry_geo_provider' => 'auto',
        ];
        if (!array_key_exists($key, $settings) && isset($inquiry_defaults[$key])) { $value = $inquiry_defaults[$key]; }
        if ($key === 'brands') {
            $value = implode("\n", isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : []);
        }
        if ($key === 'image_model' && function_exists('lpseo_image_models') && lpseo_image_models()) {
            echo '<tr><th scope="row"><label for="lpseo_settings_image_model">' . esc_html($definition[0]) . '</label></th><td>';
            echo '<select id="lpseo_settings_image_model" name="lpseo_settings[image_model]">';
            foreach (lpseo_image_models() as $model_id) {
                echo '<option value="' . esc_attr($model_id) . '"' . selected($model_id, (string) $value, false) . '>' . esc_html($model_id) . '</option>';
            }
            echo '</select><p class="lpseo-hint">' . esc_html('Daftar dari /v1/models/image. Model teks tidak menghasilkan gambar.') . '</p></td></tr>';
        } elseif ($key === 'router_model' && function_exists('lpseo_text_models') && lpseo_text_models()) {
            lpseo_input('lpseo_settings', $key, [$definition[0], 'text', 'ag/claude-sonnet-5-5', 'lpseo_router_models'], is_string($value) ? $value : '');
            echo '<tr><th scope="row"></th><td><datalist id="lpseo_router_models">';
            foreach (lpseo_text_models() as $model_id) {
                echo '<option value="' . esc_attr($model_id) . '"></option>';
            }
            echo '</datalist><span class="lpseo-hint">' . esc_html(count(lpseo_text_models()) . ' model dari /v1/models (termasuk Claude, mis. ag/claude-sonnet-5-5). Ketik untuk mencari.') . '</span></td></tr>';
        } else {
            lpseo_input('lpseo_settings', $key, $definition, $definition[1] === 'password' ? '' : (is_string($value) ? $value : ''));
        }
        if ($definition[1] === 'password') {
            $provider = substr($key, 0, -4);
            $has = isset($settings[$key]) && is_string($settings[$key]) && $settings[$key] !== '';
            $env_const = 'LPSEO_' . strtoupper($provider) . '_KEY';
            $env_set = (defined($env_const) && constant($env_const) !== '') || (is_string(getenv($env_const)) && getenv($env_const) !== '');
            echo '<tr><th scope="row"></th><td><span class="lpseo-hint">' .
                ($has ? esc_html('API key tersimpan. Kosongkan input untuk mempertahankannya.') : esc_html('API key belum tersimpan.')) .
                ($env_set ? ' ' . esc_html('Kunci juga tersedia dari environment/constant ' . $env_const . '.') : '') .
                ' <label><input type="checkbox" name="lpseo_settings[' . esc_attr($provider) . '_clear]" value="1"> ' . esc_html('Hapus API key') . '</label></span></td></tr>';
        }
    }
    echo '</table></div>';
    submit_button();
    echo '</form></div>';
}

function lpseo_input($group, $key, $definition, $value) {
    [$label, $type] = $definition;
    $id = esc_attr($group . '_' . $key);
    $name = esc_attr($group . '[' . $key . ']');
    $value = is_string($value) ? $value : '';
    echo '<tr><th scope="row"><label for="' . $id . '">' . esc_html($label) . '</label></th><td>';
    $placeholder = isset($definition[2]) && is_string($definition[2]) ? ' placeholder="' . esc_attr($definition[2]) . '"' : '';
    if (is_array($type)) {
        echo '<select id="' . $id . '" name="' . $name . '">';
        foreach ($type as $option => $caption) {
            echo '<option value="' . esc_attr($option) . '"' . selected((string) $option, $value, false) . '>' . esc_html($caption) . '</option>';
        }
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea class="large-text" rows="5" id="' . $id . '" name="' . $name . '"' . $placeholder . '>' . esc_textarea($value) . '</textarea>';
    } elseif ($type === 'color') {
        echo '<input type="color" id="' . $id . '" name="' . $name . '" value="' . esc_attr($value !== '' ? $value : '#F8FAFC') . '" class="lpseo-color">';
    } elseif ($type === 'password') {
        echo '<input class="regular-text" id="' . $id . '" name="' . $name . '" type="password" value="" autocomplete="new-password" spellcheck="false">';
    } elseif ($type === 'url') {
        echo '<input class="regular-text" id="' . $id . '" name="' . $name . '" type="url" value="' . esc_attr($value) . '" autocomplete="off" spellcheck="false">';
    } elseif ($type === 'hidden') {
        echo '<input type="hidden" id="' . $id . '" name="' . $name . '" value="' . esc_attr($value) . '">';
    } else {
        $list = isset($definition[3]) && is_string($definition[3]) ? ' list="' . esc_attr($definition[3]) . '"' : '';
        echo '<input class="regular-text" id="' . $id . '" name="' . $name . '" type="' . esc_attr($type) .
            '" value="' . esc_attr($value) . '"' . $placeholder . $list . ' autocomplete="off">';
    }
    echo '</td></tr>';
}

/* --------------------------------------------------------------------------
 * Brief meta box + editor
 * ------------------------------------------------------------------------ */

add_action('add_meta_boxes_page', function () {
    add_meta_box('lpseo-brief', 'Landing Page SEO', 'lpseo_brief_box', 'page', 'normal', 'high');
});

function lpseo_brief_box($post) {
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $settings = lpseo_settings();
    wp_nonce_field('lpseo_save', 'lpseo_nonce');
    echo '<div class="lpseo-admin lpseo-metabox">';
    echo '<p class="lpseo-hint">' . esc_html('Gunakan field Parent dan Slug WordPress untuk menentukan cabang URL (mis. /jasa/website/solo/). Simpan halaman sebelum membuat draft atau menyetujui versi. Persetujuan terkunci ke versi; mengubah isi, judul, URL, brand, CTA, atau gambar membatalkan kelayakan otomatis.') . '</p>';
    // "Generate" button: AI suggestions to fill empty form fields (does not save, does not overwrite).
    echo '<p class="lpseo-suggest"><button type="button" class="button button-secondary" id="lpseo-suggest">' . esc_html('Generate saran untuk form') . '</button> ' .
        '<span class="lpseo-hint">' . esc_html('Membuat saran dengan AI untuk field kosong; tidak menyimpan dan tidak menimpa input Anda. Perlu konfigurasi provider di Pengaturan.') . '</span> ' .
        '<span class="lpseo-suggest-status" role="status" aria-live="polite"></span></p>';
    echo '<table class="form-table" role="presentation">';
    $fields = lpseo_fields();
    $brands = ['' => 'Gunakan nama brand khusus LP'] + (isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : []);
    $selected_brand = isset($brief['brand_profile']) && is_string($brief['brand_profile']) ? $brief['brand_profile'] : '';
    if ($selected_brand !== '' && !isset($brands[$selected_brand])) {
        $brands[$selected_brand] = 'Profil sudah dihapus. Pilih brand pengganti.';
    }
    $fields['brand_profile'] = ['Profil brand', $brands];
    $price_fields = lpseo_price_card_fields();
    foreach ($fields as $key => $definition) {
        if (isset($price_fields[$key])) {
            continue;
        }
        $value = $brief[$key] ?? (is_array($definition[1]) ? array_key_first($definition[1]) : '');
        lpseo_input('lpseo_brief', $key, $definition, is_string($value) ? $value : '');
    }
    echo '</table>';
    // Price cards: choose 1-4, AI turns supplied package data into card copy.
    echo '<details class="lpseo-category lpseo-price-cards"' . (isset($brief['pricing_count']) ? ' open' : '') . '><summary><strong>' . esc_html('Price card (1–4 paket)') . '</strong></summary>';
    echo '<p class="lpseo-hint">' . esc_html('Isi nama, harga, ringkasan, dan fitur per paket. AI menyusun copy kartu; harga tidak dikarang.') . '</p>';
    echo '<table class="form-table" role="presentation">';
    foreach ($price_fields as $key => $definition) {
        $value = $brief[$key] ?? '';
        lpseo_input('lpseo_brief', $key, $definition, is_string($value) ? $value : '');
    }
    echo '</table></details>';
    echo '<h3>' . esc_html('Data per kategori penawaran') . '</h3>';
    $active_type = $brief['type'] ?? 'service';
    foreach (lpseo_categories() as $type => $category) {
        $open = $type === $active_type ? ' open' : '';
        echo '<details class="lpseo-category"' . $open . '><summary><strong>' . esc_html($category['label']) . '</strong></summary><table class="form-table" role="presentation">';
        foreach ($category['facts'] as $key => $label) {
            $fact = $brief['category_inputs'][$type][$key] ?? '';
            lpseo_input('lpseo_brief', $type . '_' . $key, [$label, 'textarea'], is_string($fact) ? $fact : '');
        }
        echo '</table></details>';
    }

    $notice_key = 'lpseo_notice_' . get_current_user_id() . '_' . $post->ID;
    $notice = get_transient($notice_key);
    if (is_string($notice)) {
        delete_transient($notice_key);
        echo '<p role="status" class="lpseo-notice"><strong>' . esc_html($notice) . '</strong></p>';
    }
    if (empty($brief['keyword'])) {
        echo '</div>';
        return;
    }

    lpseo_review_panel($post, $brief);
    echo '</div>';
}

function lpseo_review_panel($post, array $brief) {
    $approval = get_post_meta($post->ID, '_lpseo_approval', true);
    $revision = lpseo_readiness($post->ID);
    $approved = $revision !== '' && is_array($approval) && ($approval['revision'] ?? '') === $revision;
    $can_publish = current_user_can('publish_pages');

    echo '<div class="lpseo-review">';
    echo '<p class="lpseo-review-state ' . ($approved ? 'is-approved' : 'is-pending') . '"><strong>' .
        ($approved ? esc_html('Versi ini disetujui.') : esc_html('Versi ini belum disetujui.')) . '</strong> ' .
        (lpseo_can_generate_support($post->ID) ? esc_html('Syarat LP untuk CSP terpenuhi.') : esc_html('CSP membutuhkan LP terbit dengan versi yang disetujui.')) . '</p>';
    echo '<p class="lpseo-hint">' . esc_html('Preview dan edit isi halaman sebelum menyetujui. Generate AI mengganti isi draft yang tersimpan; approval tidak akan otomatis bertahan.') . '</p>';

    echo '<p class="lpseo-hint">' . esc_html('Anda hanya mengisi data (keyword, kota, brand, penawaran, fakta, CTA, harga). Klik Generate LP — AI yang menyusun dan menulis copy tiap bagian.') . '</p>';
    if (($brief['offer'] ?? '') !== '') {
        lpseo_action_link($post, 'generate', 'Generate LP (AI menulis copy)', lpseo_editor_revision($post));
    } else {
        echo '<p class="lpseo-hint">' . esc_html('Simpan keyword, brand, dan brief penawaran dulu untuk mengaktifkan Generate LP.') . '</p>';
    }
    if (function_exists('lpseo_generate_image')) {
        lpseo_action_link($post, 'generate_image', 'Generate gambar AI', lpseo_editor_revision($post));
        echo '<span class="lpseo-hint">' . esc_html('Gambar dibuat via 9Router lalu dipasang sebagai gambar unggulan. Perlu model+gambar di Pengaturan.') . '</span>';
    }
    if ($revision !== '' && !$approved && $can_publish) {
        lpseo_action_link($post, 'approve', 'Setujui versi LP ini', $revision);
    }
    if ($approved && $can_publish) {
        lpseo_action_link($post, 'revoke', 'Cabut persetujuan', $revision);
    }
    // AI-written content support (child drafts) only after LP approval.
    if (lpseo_can_generate_support($post->ID) && function_exists('lpseo_support_topics')) {
        echo '<p><strong>' . esc_html('Content support — buat draf artikel AI') . '</strong></p>';
        echo '<a class="button" href="' . esc_url(lpseo_topics_url($post->ID)) . '">' . esc_html('Buka dashboard topik / Generate topik') . '</a> ';
        foreach (lpseo_support_topics($brief, $post->ID) as $lpseo_index => $lpseo_topic) {
            $lpseo_url = add_query_arg([
                'action' => 'lpseo_support_draft', 'page_id' => $post->ID,
                'revision' => $revision, 'topic' => $lpseo_index,
            ], admin_url('admin-post.php'));
            $lpseo_url = lpseo_clean_url(wp_nonce_url($lpseo_url, 'lpseo_support_draft_' . $post->ID . '_' . $revision));
            echo '<a class="button" href="' . esc_url($lpseo_url) . '">' .
                esc_html('Buat draf ' . strtoupper($lpseo_topic['funnel']) . ': ' . ($lpseo_topic['title'] ?? '')) . '</a> ';
        }
        echo '<span class="lpseo-hint">' . esc_html('Draf anak disimpan di bawah LP; tidak otomatis terbit.') . '</span>';
    }

    // Approval audit detail.
    if ($approved && is_array($approval)) {
        $who = '';
        $user_id = isset($approval['user_id']) ? (int) $approval['user_id'] : 0;
        if ($user_id && function_exists('get_userdata')) {
            $user = get_userdata($user_id);
            $who = $user ? (isset($user->display_name) ? (string) $user->display_name : (string) $user->user_login) : '';
        }
        echo '<p class="lpseo-hint">' . esc_html('Disetujui');
        if ($who !== '') {
            echo ' ' . esc_html('oleh') . ' <strong>' . esc_html($who) . '</strong>';
        }
        if (!empty($approval['approved_at']) && is_string($approval['approved_at'])) {
            echo ' ' . esc_html('pada') . ' ' . esc_html($approval['approved_at']);
        }
        if (!empty($approval['note']) && is_string($approval['note'])) {
            echo ' — ' . esc_html($approval['note']);
        }
        echo '</p>';
    }

    lpseo_audit_list($post->ID);
    echo '</div>';
}

function lpseo_audit_list($post_id) {
    $log = get_post_meta($post_id, '_lpseo_approval_log', true);
    if (!is_array($log) || !$log) {
        return;
    }
    echo '<details class="lpseo-audit"><summary>' . esc_html('Riwayat review (audit)') . '</summary><ol>';
    foreach (array_slice($log, -10) as $event) {
        if (!is_array($event)) {
            continue;
        }
        $who = '';
        $user_id = isset($event['user_id']) ? (int) $event['user_id'] : 0;
        if ($user_id && function_exists('get_userdata')) {
            $user = get_userdata($user_id);
            $who = $user ? (isset($user->display_name) ? (string) $user->display_name : (string) $user->user_login) : '';
        }
        $label = ($event['event'] ?? '') === 'approved' ? 'Disetujui' : (($event['event'] ?? '') === 'revoked' ? 'Dicabut' : 'Perubahan');
        echo '<li><strong>' . esc_html($label) . '</strong>';
        if ($who !== '') {
            echo ' ' . esc_html($who);
        }
        if (!empty($event['time']) && is_string($event['time'])) {
            echo ' <span class="lpseo-hint">' . esc_html($event['time']) . '</span>';
        }
        if (!empty($event['note']) && is_string($event['note'])) {
            echo ' — ' . esc_html($event['note']);
        }
        echo '</li>';
    }
    echo '</ol></details>';
}

function lpseo_record_audit($post_id, $event, $revision, $note = '') {
    $log = get_post_meta($post_id, '_lpseo_approval_log', true);
    if (!is_array($log)) {
        $log = [];
    }
    $log[] = [
        'event' => $event,
        'revision' => is_string($revision) ? $revision : '',
        'user_id' => get_current_user_id(),
        'time' => gmdate('c'),
        'note' => is_string($note) ? $note : '',
    ];
    update_post_meta($post_id, '_lpseo_approval_log', $log);
}

/* --------------------------------------------------------------------------
 * Save brief
 * ------------------------------------------------------------------------ */

/** Create/reuse the parent chain `jasa/website` so the LP URL is /jasa/website/solo/. */
function lpseo_ensure_parent_page($path, $parent_id = 0) {
    if (!is_string($path) || trim($path) === '') {
        return (int) $parent_id;
    }
    $parts = explode('/', trim($path, '/'));
    $id = (int) $parent_id;
    foreach ($parts as $part) {
        $slug = sanitize_title($part);
        if ($slug === '') {
            continue;
        }
        $label = ucwords(str_replace('-', ' ', $slug));
        // Match by title OR slug, including WP's `-2`, `-3` unique-slug suffixes.
        $siblings = get_posts([
            'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1,
            'post_parent' => $id, 'suppress_filters' => true,
        ]);
        $found = 0;
        foreach ($siblings as $candidate) {
            // Never adopt a generated LP as a structural parent: that would nest
            // the new LP under another LP and produce ?page_id=... URLs.
            if (get_post_meta($candidate->ID, '_lpseo_brief', true)) { continue; }
            $candidate_title = strtolower(trim((string) $candidate->post_title));
            $candidate_slug = strtolower(trim((string) $candidate->post_name));
            if ($candidate_title === strtolower($label) || preg_match('/^' . preg_quote($slug, '/') . '(?:-\d+)?$/', $candidate_slug)) {
                $found = (int) $candidate->ID;
                update_post_meta($found, '_lpseo_parent_page', 1);
                break;
            }
        }
        if ($found) {
            $id = $found;
            continue;
        }
        $new_id = wp_insert_post([
            'post_title' => $label, 'post_name' => $slug, 'post_type' => 'page',
            'post_status' => 'publish', 'post_parent' => $id,
        ], true);
        if (is_wp_error($new_id)) {
            return 0;
        }
        // Mark structural parent pages so they are never listed/edited as LPs.
        update_post_meta((int) $new_id, '_lpseo_parent_page', 1);
        $id = (int) $new_id;
    }
    return $id;
}

/** Apply hierarchical slug + parent from the brief (without recursion). */
function lpseo_apply_url_structure($post_id, array $brief) {
    if (!empty($GLOBALS['lpseo_applying_url'])) {
        return;
    }
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    $parent_path = isset($brief['parent_path']) && is_string($brief['parent_path']) ? trim($brief['parent_path'], '/') : '';
    $slug = isset($brief['slug']) && is_string($brief['slug']) ? trim($brief['slug']) : '';
    // Strip a trailing market segment: the market is the LP slug, not a parent.
    $market_slug = isset($brief['market']) && is_string($brief['market']) && trim($brief['market']) !== ''
        ? sanitize_title($brief['market']) : '';
    if ($parent_path !== '' && $market_slug !== '') {
        $parts = array_values(array_filter(explode('/', $parent_path), 'strlen'));
        if (end($parts) === $market_slug) { array_pop($parts); }
        $parent_path = implode('/', $parts);
    }
    // Defaults for a service LP: /jasa/website/<market>/
    if ($parent_path === '' && function_exists('lpseo_derive_parent_path')) {
        $parent_path = lpseo_derive_parent_path($brief['keyword'] ?? '', $brief['market'] ?? '', $type);
    } elseif ($parent_path === '' && $type === 'service') {
        $parent_path = 'jasa/website';
    }
    if ($slug === '' && !empty($brief['market']) && is_string($brief['market'])) {
        $slug = sanitize_title($brief['market']);
    }
    // Guard the whole operation: wp_insert_post/wp_update_post fire save_post_page.
    $GLOBALS['lpseo_applying_url'] = true;
    $update = [];
    if ($parent_path !== '') {
        $parent_id = lpseo_ensure_parent_page($parent_path);
        if ($parent_id) {
            $update['post_parent'] = $parent_id;
        }
    }
    if ($slug !== '') {
        $update['post_name'] = sanitize_title($slug);
    }
    if ($update) {
        wp_update_post(wp_slash(array_merge(['ID' => $post_id], $update)));
    }
    unset($GLOBALS['lpseo_applying_url']);
}

add_action('save_post_page', function ($post_id) {
    if (!empty($GLOBALS['lpseo_applying_url']) || get_post_meta($post_id, '_lpseo_parent_page', true)) {
        return;
    }
    if (!isset($_POST['lpseo_nonce'], $_POST['lpseo_brief']) ||
        !is_string($_POST['lpseo_nonce']) || !is_array($_POST['lpseo_brief']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['lpseo_nonce'])), 'lpseo_save') ||
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
        return;
    }
    $input = wp_unslash($_POST['lpseo_brief']);
    if (!isset($input['keyword']) || !is_string($input['keyword']) || trim($input['keyword']) === '') {
        delete_post_meta($post_id, '_lpseo_brief');
        delete_post_meta($post_id, '_lpseo_approval');
        return;
    }
    $brief = [];
    foreach (lpseo_fields() as $key => $definition) {
        $value = isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
        $type = $definition[1];
        if (is_array($type)) {
            $brief[$key] = isset($type[$value]) ? $value : array_key_first($type);
        } elseif ($type === 'url') {
            $brief[$key] = esc_url_raw($value, lpseo_allowed_url_schemes());
        } elseif ($type === 'textarea') {
            $brief[$key] = sanitize_textarea_field($value);
        } else {
            $brief[$key] = sanitize_text_field($value);
        }
    }
    $brief['keyword'] = sanitize_text_field(trim($brief['keyword']));
    $brief['brand_profile'] = sanitize_key(is_string($input['brand_profile'] ?? null) ? $input['brand_profile'] : '');
    $category_inputs = [];
    foreach (lpseo_categories() as $type => $category) {
        foreach ($category['facts'] as $key => $label) {
            $value = $input[$type . '_' . $key] ?? '';
            if (is_string($value) && trim($value) !== '') {
                $category_inputs[$type][$key] = sanitize_textarea_field($value);
            }
        }
    }
    // Keyword that sanitizes to empty cannot form an LP.
    if ($brief['keyword'] === '') {
        delete_post_meta($post_id, '_lpseo_brief');
        delete_post_meta($post_id, '_lpseo_approval');
        return;
    }
    $brief['category_inputs'] = $category_inputs;
    $brief['category_facts'] = $category_inputs[$brief['type']] ?? [];
    // Amazon affiliate tag: only safe token characters.
    if (isset($brief['amazon_affiliate_tag']) && !preg_match('/^[A-Za-z0-9_-]*$/', $brief['amazon_affiliate_tag'])) {
        $brief['amazon_affiliate_tag'] = '';
    }
    update_post_meta($post_id, '_lpseo_brief', wp_slash($brief));
    lpseo_apply_url_structure($post_id, $brief);
});

/* --------------------------------------------------------------------------
 * Admin-post actions: generate, approve, revoke
 * ------------------------------------------------------------------------ */

add_action('admin_post_lpseo_generate', function () {
    lpseo_raise_time_limit(300);
    $post = lpseo_action_page('generate');
    $revision = lpseo_editor_revision($post);
    if (!hash_equals($revision, lpseo_action_revision()) || !in_array($post->post_status, ['draft', 'pending', 'publish'], true)) {
        lpseo_return_to_editor($post, 'Versi halaman berubah. Buka ulang editor untuk generate.');
    }
    $brief = get_post_meta($post->ID, '_lpseo_brief', true);
    $brief = is_array($brief) ? $brief : [];
    $settings = lpseo_settings();
    if (empty($brief['keyword']) || empty($brief['offer']) || lpseo_brand($brief, $settings) === '') {
        lpseo_return_to_editor($post, 'Simpan keyword, brand, dan brief penawaran terlebih dahulu.');
    }
    $content = lpseo_generate_page($brief, $settings);
    if (is_wp_error($content)) {
        lpseo_return_to_editor($post, $content->get_error_message());
    }
    $source = isset($GLOBALS['lpseo_last_generation_source']) ? $GLOBALS['lpseo_last_generation_source'] : 'ai';
    update_post_meta($post->ID, '_lpseo_generation_source', $source);
    $fresh = get_post($post->ID);
    if (!$fresh || !hash_equals($revision, lpseo_editor_revision($fresh))) {
        lpseo_return_to_editor($post, 'Draft berubah saat AI bekerja. Perubahan draft dipertahankan.');
    }
    $result = wp_update_post(wp_slash(['ID' => $post->ID, 'post_content' => $content]), true);
    if (is_wp_error($result)) {
        lpseo_return_to_editor($post, 'Gagal menyimpan draft AI.');
    }
    // Optional automatic hero image when image model is configured.
    if (!has_post_thumbnail($post->ID) && !empty($settings['image_model'])) {
        $image_id = lpseo_generate_image($post->ID, $brief, $settings);
        if (!is_wp_error($image_id)) {
            set_post_thumbnail($post->ID, (int) $image_id);
        }
    }
    delete_post_meta($post->ID, '_lpseo_approval');
    lpseo_return_to_editor($post, $source === 'local'
        ? 'Draft tersimpan dari data brief (provider AI belum aktif). Isi pengaturan provider lalu Generate LP ulang untuk copy AI.'
        : 'Draft AI tersimpan. Buka Preview dan periksa kontennya.');
});

add_action('admin_post_lpseo_approve', function () {
    $post = lpseo_action_page('approve');
    if (!current_user_can('publish_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $revision = lpseo_readiness($post->ID);
    if ($revision === '' || !hash_equals($revision, lpseo_action_revision())) {
        lpseo_return_to_editor($post, 'LP belum lengkap atau versi berubah. Simpan dan review ulang.');
    }
    $note = lpseo_action_note();
    update_post_meta($post->ID, '_lpseo_approval', [
        'revision' => $revision,
        'user_id' => get_current_user_id(),
        'approved_at' => gmdate('c'),
        'note' => $note,
    ]);
    lpseo_record_audit($post->ID, 'approved', $revision, $note);
    lpseo_return_to_editor($post, 'Versi LP ini telah disetujui.');
});

add_action('admin_post_lpseo_revoke', function () {
    $post = lpseo_action_page('revoke');
    if (!current_user_can('publish_pages')) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    $revision = lpseo_readiness($post->ID);
    if ($revision === '' || !hash_equals($revision, lpseo_action_revision())) {
        lpseo_return_to_editor($post, 'Versi berubah. Buka ulang editor untuk mencabut persetujuan.');
    }
    $note = lpseo_action_note();
    delete_post_meta($post->ID, '_lpseo_approval');
    lpseo_record_audit($post->ID, 'revoked', $revision, $note);
    lpseo_return_to_editor($post, 'Persetujuan versi LP dicabut.');
});

/* --------------------------------------------------------------------------
 * AJAX: "Generate" button -> AI suggestions for the brief form
 * ------------------------------------------------------------------------ */

add_action('wp_ajax_lpseo_suggest', function () {
    if (!current_user_can('edit_pages')) {
        wp_send_json_error(['message' => 'Akses ditolak.'], 403);
    }
    check_ajax_referer('lpseo_suggest', '_ajax_nonce');
    $post_id = isset($_POST['post_id']) && is_scalar($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    if ($post_id && !current_user_can('edit_post', $post_id)) {
        wp_send_json_error(['message' => 'Akses ditolak.'], 403);
    }
    $raw = isset($_POST['lpseo_brief']) && is_array($_POST['lpseo_brief']) ? wp_unslash($_POST['lpseo_brief']) : [];
    $brief = [];
    foreach (['keyword', 'market', 'brand', 'offer', 'type', 'framework', 'business_category', 'language', 'provider', 'cta', 'seo_title', 'seo_description',
        'local_area', 'local_business_type', 'local_case', 'local_price', 'local_contact'] as $key) {
        $value = $raw[$key] ?? '';
        $brief[$key] = is_string($value) ? $value : '';
    }
    $post_title = '';
    if ($post_id) {
        $post = get_post($post_id);
        if ($post && isset($post->post_title)) {
            $post_title = (string) $post->post_title;
        }
    }
    $suggestion = lpseo_suggest_brief($brief, lpseo_settings(), $post_title);
    if (is_wp_error($suggestion)) {
        wp_send_json_error(['message' => $suggestion->get_error_message()], 400);
    }
    wp_send_json_success($suggestion);
});

/** Run keyword intelligence as soon as the first keyword is entered. */
add_action('wp_ajax_lpseo_keyword_intel', function () {
    if (!current_user_can('edit_pages')) {
        wp_send_json_error(['message' => 'Akses ditolak.'], 403);
    }
    check_ajax_referer('lpseo_suggest', '_ajax_nonce');
    $keyword = isset($_POST['keyword']) && is_string($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
    if ($keyword === '') {
        wp_send_json_error(['message' => 'Keyword belum diisi.'], 400);
    }
    $brief = [
        'keyword' => $keyword,
        'market' => isset($_POST['market']) && is_string($_POST['market']) ? sanitize_text_field(wp_unslash($_POST['market'])) : '',
        'type' => isset($_POST['type']) && is_string($_POST['type']) ? sanitize_key($_POST['type']) : 'service',
        'language' => isset($_POST['language']) && is_string($_POST['language']) ? sanitize_key($_POST['language']) : 'id-ID',
        'framework' => isset($_POST['framework']) && is_string($_POST['framework']) ? sanitize_key($_POST['framework']) : 'aida',
        'business_category' => isset($_POST['business_category']) && is_string($_POST['business_category']) ? sanitize_key($_POST['business_category']) : '',
    ];
    $intel = lpseo_keyword_intel($brief, lpseo_settings());
    if (!$intel) {
        wp_send_json_error(['message' => 'Keyword tidak valid.'], 400);
    }
    $parent_path = lpseo_derive_parent_path($brief['keyword'], $brief['market'], $brief['type']);
    $duplicate = lpseo_find_duplicate_lp(
        $brief['keyword'], $brief['market'], $parent_path, sanitize_title($brief['market']));
    $intel['duplicate'] = $duplicate ?: null;
    wp_send_json_success($intel);
});

function lpseo_action_note() {
    if (!isset($_GET['note']) || !is_string($_GET['note'])) {
        return '';
    }
    return sanitize_textarea_field(wp_unslash($_GET['note']));
}

function lpseo_action_revision() {
    return isset($_GET['revision']) && is_string($_GET['revision']) ? sanitize_key($_GET['revision']) : '';
}

function lpseo_action_page($action) {
    $id = isset($_GET['page_id']) && is_scalar($_GET['page_id']) ? absint($_GET['page_id']) : 0;
    check_admin_referer('lpseo_' . $action . '_' . $id . '_' . lpseo_action_revision());
    $post = get_post($id);
    if (!$id || !$post || $post->post_type !== 'page' || !current_user_can('edit_post', $id)) {
        wp_die(esc_html('Akses ditolak.'), '', ['response' => 403]);
    }
    return $post;
}

function lpseo_editor_revision($post) {
    return hash('sha256', serialize([
        $post->post_status, $post->post_modified_gmt, $post->post_content, $post->post_title,
        get_post_meta($post->ID, '_lpseo_brief', true),
    ]));
}

function lpseo_topics_url($post_id) {
    return lpseo_clean_url(add_query_arg(['page' => 'lpseo-topics', 'lp_post_id' => (int) $post_id], admin_url('admin.php')));
}

function lpseo_action_url($post, $action, $revision, $extra = []) {
    $args = array_merge([
        'action' => 'lpseo_' . $action, 'page_id' => $post->ID, 'revision' => $revision,
    ], $extra);
    $url = add_query_arg($args, admin_url('admin-post.php'));
    return lpseo_clean_url(wp_nonce_url($url, 'lpseo_' . $action . '_' . $post->ID . '_' . $revision));
}

function lpseo_action_link($post, $action, $label, $revision) {
    echo '<a class="button lpseo-action" href="' . esc_url(lpseo_action_url($post, $action, $revision)) . '">' . esc_html($label) . '</a> ';
}

function lpseo_return_to_editor($post, $message) {
    set_transient('lpseo_notice_' . get_current_user_id() . '_' . $post->ID, $message, 120);
    wp_safe_redirect(get_edit_post_link($post->ID, 'raw'));
    exit;
}
