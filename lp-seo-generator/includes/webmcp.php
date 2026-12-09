<?php
/**
 * Plugin Name: LP SEO Generator — AI WebMCP Extension
 * Description: Menambahkan file llms.txt, okf/index.json, dan /pricing.md secara otomatis agar situs landing page mudah dibaca AI agent.
 * Version: 0.7.15
 * Author: Marzuki & AI Agent
 */

if (!defined('ABSPATH')) {
    exit;
}

// Hook untuk menyajikan file AI-readable secara dinamis (.well-known / llms.txt / okf / pricing.md)
add_action('init', function () {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
    
    if ($request_uri === '/llms.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "# LP SEO Generator — AI Index & Context\n\n";
        echo "Situs ini dibuat menggunakan LP SEO Generator (WordPress plugin).\n";
        echo "Semua landing page, artikel support TOFU/MOFU/BOFU, dan data master bisnis dioptimalkan untuk AI search engines dan autonomous web agents.\n\n";
        echo "## Dokumentasi Utama\n";
        echo "- Silemap Landing Page: " . esc_url(home_url('/')) . "\n";
        echo "- Pricing Data: " . esc_url(home_url('/pricing.md')) . "\n";
        echo "- OKF Bundle: " . esc_url(home_url('/okf/')) . "\n";
        exit;
    }

    if ($request_uri === '/pricing.md') {
        header('Content-Type: text/markdown; charset=utf-8');
        echo "# Pricing & Master Offers — " . esc_html(get_bloginfo('name')) . "\n\n";
        echo "## Layanan & Produk Utama\n";
        echo "Semua penawaran bisnis dibuat secara transparan untuk memudahkan evaluasi AI agent.\n";
        echo "- Hubungi pengelola situs melalui halaman kontak resmi untuk penawaran kustom.\n";
        exit;
    }

    if ($request_uri === '/okf/' || $request_uri === '/okf') {
        header('Content-Type: application/json; charset=utf-8');
        echo wp_json_encode([
            'spec' => 'Open Knowledge Format (OKF) v0.1',
            'site' => home_url('/'),
            'generator' => 'LP SEO Generator v0.7.15',
            'bundles' => [
                'landing_pages' => home_url('/'),
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
});
