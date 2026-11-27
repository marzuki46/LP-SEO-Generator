<?php
/**
 * WordPress integration bootstrap. Requires the WordPress PHPUnit test suite.
 * With wp-env: `npx wp-env run tests-wordpress php -d ...` or set WP_TESTS_DIR.
 */
$_tests_dir = getenv('WP_TESTS_DIR');
if (!$_tests_dir) {
    $_tests_dir = '/tmp/wordpress-tests-lib';
}
if (!file_exists($_tests_dir . '/includes/functions.php')) {
    fwrite(STDERR, "WordPress test suite not found. Set WP_TESTS_DIR or use wp-env.\n");
    exit(1);
}
require_once $_tests_dir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', static function () {
    require dirname(__DIR__, 2) . '/lp-seo-generator/lp-seo-generator.php';
});

require $_tests_dir . '/includes/bootstrap.php';
