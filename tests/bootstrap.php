<?php
/** PHPUnit bootstrap: WP stubs + plugin under test (no WordPress installation). */
require __DIR__ . '/wp-stubs.php';
require dirname(__DIR__) . '/lp-seo-generator/lp-seo-generator.php';

$GLOBALS['lpseo_page'] = (object) [
    'ID' => 1,
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'Jasa Website Solo',
    'post_name' => 'solo',
    'post_parent' => 0,
    'post_content' => '<p>Konten.</p>',
    'post_excerpt' => '',
    'post_modified_gmt' => gmdate('Y-m-d H:i:s'),
];
$GLOBALS['lpseo_meta'] = [];
$GLOBALS['lpseo_options'] = [];
$GLOBALS['lpseo_transients'] = [];
