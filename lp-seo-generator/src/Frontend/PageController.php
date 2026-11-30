<?php
namespace LPSEO\Frontend;

if (!defined('ABSPATH')) { exit; }

/** Chooses the branded LP/support template and enqueues the shared stylesheet. */
final class PageController
{
    public static function register()
    {
        add_filter('template_include', [self::class, 'resolve'], 99);
    }

    public static function resolve($template)
    {
        if (function_exists('lpseo_is_lp') && lpseo_is_lp()) {
            wp_enqueue_style('lpseo-page', \LPSEO\Plugin::asset('css/page.css'), [], LPSEO_VERSION);
            return \LPSEO\Plugin::template('landing');
        }
        if (is_singular('post')) {
            $post_id = get_queried_object_id();
            if ($post_id && (int) get_post_meta($post_id, '_lpseo_lp_post_id', true)) {
                wp_enqueue_style('lpseo-page', \LPSEO\Plugin::asset('css/page.css'), [], LPSEO_VERSION);
                return \LPSEO\Plugin::template('support');
            }
        }
        return $template;
    }
}
