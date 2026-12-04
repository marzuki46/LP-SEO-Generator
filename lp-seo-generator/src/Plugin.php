<?php
/** Plugin bootstrap: legacy adapters + OOP services. */
namespace LPSEO;

if (!defined('ABSPATH')) { exit; }

final class Plugin
{
    /** Boot all services in dependency order. */
    public static function boot($plugin_file)
    {
        if (!defined('LPSEO_PLUGIN_FILE')) {
            define('LPSEO_PLUGIN_FILE', $plugin_file);
        }
        $root = dirname(__DIR__);

        // Legacy procedural adapters. New code lives in src/ classes; these
        // files delegate to them and keep the public function API stable.
        require_once $root . '/includes/categories.php';
        require_once $root . '/includes/regions.php';
        require_once $root . '/includes/anti-slop.php';
        require_once $root . '/includes/generation.php';
        require_once $root . '/includes/support.php';
        require_once $root . '/includes/inquiry.php';
        require_once $root . '/includes/admin.php';
        require_once $root . '/includes/lp-dashboard.php';
        require_once $root . '/includes/media.php';
        require_once $root . '/includes/wizard.php';
        require_once $root . '/includes/update.php';

        Frontend\PageController::register();
    }

    /** URL of a plugin asset, independent of which file calls it. */
    public static function asset($path)
    {
        return plugins_url('assets/' . ltrim($path, '/'), LPSEO_PLUGIN_FILE);
    }

    /** Absolute path to a template file. */
    public static function template($name)
    {
        return dirname(__DIR__) . '/templates/' . basename($name) . '.php';
    }
}
