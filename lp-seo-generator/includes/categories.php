<?php
defined('ABSPATH') || exit;

function lpseo_categories() {
    return [
        'service' => [
            'label' => 'Jasa',
            'facts' => [
                'scope' => 'Lingkup jasa dan hasil yang diterima',
                'coverage' => 'Area layanan dan fakta lokal',
                'process' => 'Tahapan dan estimasi waktu pengerjaan',
                'pricing' => 'Harga atau cara meminta penawaran',
                'proof' => 'Bukti yang boleh dikutip',
            ],
            'sections' => [
                'service' => 'Explain the scope and customer deliverables',
                'process' => 'Explain the service process and next steps using the brief',
                'coverage' => 'Explain only the confirmed coverage and local details',
            ],
            'optional' => ['coverage' => 'coverage'],
            'cta' => ['Minta penawaran', 'Request a quote'],
        ],
        'digital' => [
            'label' => 'Produk digital',
            'facts' => [
                'deliverables' => 'Isi produk dan format file atau akses',
                'requirements' => 'Kompatibilitas dan persyaratan',
                'delivery' => 'Cara akses setelah pembelian',
                'license' => 'Lisensi, pembaruan, dan dukungan',
                'pricing' => 'Harga atau pilihan paket',
            ],
            'sections' => [
                'deliverables' => 'Describe what buyers receive and their use cases',
                'requirements' => 'Explain confirmed compatibility or prerequisites',
                'delivery' => 'Explain access and license only from supplied data',
            ],
            'optional' => ['requirements' => 'requirements'],
            'cta' => ['Lihat produk digital', 'View digital product'],
        ],
        'physical' => [
            'label' => 'Produk fisik',
            'facts' => [
                'specifications' => 'Material, ukuran, spesifikasi, dan varian',
                'shipping' => 'Pengiriman, MOQ, dan waktu produksi',
                'care' => 'Cara perawatan dan garansi',
                'pricing' => 'Harga atau dasar penawaran',
            ],
            'sections' => [
                'specifications' => 'Explain confirmed materials, dimensions, and options',
                'shipping' => 'Explain confirmed ordering and logistics',
                'care' => 'Explain confirmed care and warranty terms',
            ],
            'optional' => ['shipping' => 'shipping', 'care' => 'care'],
            'cta' => ['Tanyakan produk', 'Ask about this product'],
        ],
        'amazon' => [
            'label' => 'Afiliasi Amazon',
            'facts' => [
                'catalog' => 'Daftar produk Amazon, satu per baris: Nama | URL afiliasi HTTPS | Fakta terverifikasi',
                'criteria' => 'Kriteria pembanding dan tipe pembeli',
            ],
            'sections' => [
                'criteria' => 'Explain how a buyer should compare the supplied products',
                'shortlist' => 'Explain verified tradeoffs between supplied products. Never imply hands-on testing.',
            ],
            'optional' => [],
            'cta' => ['Lihat di Amazon', 'View on Amazon'],
        ],
    ];
}

function lpseo_category($type) {
    $categories = lpseo_categories();
    return $categories[$type] ?? $categories['service'];
}

/** Content frameworks selectable per LP. The renderer remains deterministic. */
function lpseo_frameworks() {
    return [
        'aida' => ['label' => 'AIDA — perhatian sampai tindakan', 'description' => 'Alur umum: Attention, Interest, Desire, Action.'],
        'pas' => ['label' => 'PAS — masalah sampai solusi', 'description' => 'Cocok untuk menonjolkan masalah yang ingin diselesaikan.'],
        'fab' => ['label' => 'FAB — fitur sampai manfaat', 'description' => 'Cocok untuk produk dengan fitur dan keunggulan jelas.'],
        'local_authority' => ['label' => 'Local Service Authority', 'description' => 'Jasa lokal: wilayah, layanan, proses, bukti, paket, dan FAQ.'],
        'lead_gen' => ['label' => 'Lead Generation', 'description' => 'Fokus pada inquiry dengan CTA dan form di momen penting.'],
        'product_showcase' => ['label' => 'Product Showcase', 'description' => 'Produk fisik/digital: fitur, benefit, paket, dan cara memakai.'],
        'silo_hub' => ['label' => 'SEO Silo Hub', 'description' => 'LP sebagai pusat layanan dengan artikel TOFU, MOFU, dan BOFU.'],
    ];
}

function lpseo_framework_options() {
    $options = [];
    foreach (lpseo_frameworks() as $key => $framework) { $options[$key] = $framework['label']; }
    return $options;
}

/** Reusable offer catalog configured once in Settings and selected in the wizard. */
function lpseo_master_offers(array $settings = []) {
    $raw = isset($settings['master_offers']) && is_string($settings['master_offers']) ? trim($settings['master_offers']) : '';
    if ($raw === '') { return []; }
    $offers = [];
    foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
        $parts = array_map('trim', explode('|', $line, 6));
        [$name, $category, $brand, $price, $image_prompt, $brief, $phone] = array_pad($parts, 7, '');
        if ($name === '') { continue; }
        $slug = sanitize_key(sanitize_title($name));
        if ($slug === '' || isset($offers[$slug])) { continue; }
        $categories = function_exists('lpseo_business_categories') ? lpseo_business_categories() : ['jasa' => []];
        $type = ['produk_digital' => 'digital', 'produk_fisik' => 'physical', 'amazon' => 'amazon'][$category] ?? 'service';
        $offers[$slug] = [
            'name' => $name,
            'category' => isset($categories[$category]) ? $category : 'jasa',
            'brand' => $brand, 'price' => $price,
            'image_prompt' => $image_prompt, 'brief' => $brief,
            'phone' => $phone,
            'type' => $type,
        ];
    }
    return $offers;
}

function lpseo_amazon_products($catalog) {
    $products = [];
    if (!is_string($catalog)) {
        return new WP_Error('amazon_catalog', 'Periksa daftar Amazon. Setiap baris perlu nama, URL Amazon HTTPS unik, dan fakta produk.');
    }
    $lines = preg_split('/\R/u', trim($catalog));
    if (!is_array($lines)) {
        $lines = [];
    }
    foreach ($lines as $line) {
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 3));
        [$name, $url, $facts] = array_pad($parts, 3, '');
        $host = wp_parse_url($url, PHP_URL_HOST);
        if ($name === '' || $facts === '' || wp_parse_url($url, PHP_URL_SCHEME) !== 'https' ||
            !is_string($host) || !preg_match('/^(?:www\.)?(?:amazon\.(?:com|co\.uk|de|fr|it|es|ca|com\.au|co\.jp|in)|amzn\.to)$/i', $host) ||
            wp_parse_url($url, PHP_URL_USER) !== null || wp_parse_url($url, PHP_URL_PASS) !== null ||
            wp_parse_url($url, PHP_URL_PORT) !== null || isset($products[$url])) {
            return new WP_Error('amazon_catalog', 'Periksa daftar Amazon. Setiap baris perlu nama, URL Amazon HTTPS unik, dan fakta produk.');
        }
        $products[$url] = ['name' => $name, 'url' => $url, 'facts' => $facts];
    }
    return array_values($products);
}

function lpseo_section_plan(array $brief) {
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    $framework = isset($brief['framework']) && is_string($brief['framework']) ? $brief['framework'] : 'aida';
    $category_facts = isset($brief['category_facts']) && is_array($brief['category_facts']) ? $brief['category_facts'] : [];
    $category = lpseo_category($type);
    $sections = ['hero' => 'Open with a clear value proposition'];
    if ($framework === 'pas' || $framework === 'lead_gen') {
        $sections['problem'] = 'Describe the relevant customer problem';
        $sections['impact'] = 'Explain the consequences without exaggeration';
    }
    foreach ($category['sections'] as $key => $instruction) {
        $condition = $category['optional'][$key] ?? '';
        if ($condition === '' || !empty($category_facts[$condition])) {
            $sections[$key] = $instruction;
        }
    }
    if ($framework === 'fab' || $framework === 'product_showcase') {
        $sections['advantages'] = 'Connect verified features to concrete practical advantages';
    }
    if (in_array($framework, ['local_authority', 'lead_gen', 'silo_hub'], true)) {
        $sections['proof'] = 'Present verifiable proof, local context, or decision criteria';
    }
    $sections['benefits'] = 'Present benefits tied to the supplied facts';
    if ($type !== 'amazon') {
        $sections['pricing'] = 'Use confirmed prices only. If missing, explain how to request a quotation or check pricing.';
    }
    $sections['faq'] = 'Address genuine buying questions backed by the supplied facts';
    $sections['contact'] = 'Describe the next step without inventing contact details or links';
    return $sections;
}
