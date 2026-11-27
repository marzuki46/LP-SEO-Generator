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
    if ($framework === 'pas') {
        $sections['problem'] = 'Describe the relevant customer problem';
        $sections['impact'] = 'Explain the consequences without exaggeration';
    }
    foreach ($category['sections'] as $key => $instruction) {
        $condition = $category['optional'][$key] ?? '';
        if ($condition === '' || !empty($category_facts[$condition])) {
            $sections[$key] = $instruction;
        }
    }
    if ($framework === 'fab') {
        $sections['advantages'] = 'Connect verified features to concrete practical advantages';
    }
    $sections['benefits'] = 'Present benefits tied to the supplied facts';
    if ($type !== 'amazon') {
        $sections['pricing'] = 'Use confirmed prices only. If missing, explain how to request a quotation or check pricing.';
    }
    $sections['faq'] = 'Address genuine buying questions backed by the supplied facts';
    $sections['contact'] = 'Describe the next step without inventing contact details or links';
    return $sections;
}

