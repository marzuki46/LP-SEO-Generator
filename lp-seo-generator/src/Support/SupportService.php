<?php
namespace LPSEO\Support;

if (!defined('ABSPATH')) { exit; }

/** Keeps SILO support articles varied, local and continuously fed. */
final class SupportService
{
    /** Vary the contextual anchor so dozens of posts do not look templated. */
    public static function anchor($lp_keyword, $brand, $index = 0)
    {
        $keyword = trim((string) $lp_keyword);
        $brand = trim((string) $brand);
        $variants = [
            $keyword,
            $brand !== '' ? $brand : $keyword,
            $keyword !== '' ? preg_replace('/^(jasa|service)\s+/i', '', $keyword) : $keyword,
            $keyword !== '' ? $keyword . ' — panduan lengkap' : 'panduan lengkap',
            'layanan terkait',
            'lihat detail penawaran',
        ];
        return $variants[abs((int) $index) % count($variants)];
    }

    /** Add a city-specific angle so Solo and Surabaya articles are not twins. */
    public static function localAngle($market, $topic_keyword, $language = 'id-ID')
    {
        $market = trim((string) $market);
        $topic = trim((string) $topic_keyword);
        if ($market === '' || $topic === '') { return $topic; }
        return $language === 'en-US'
            ? $topic . ' — local context in ' . $market
            : $topic . ' — konteks lokal di ' . $market;
    }

    /** Related support posts for the hub LP (hub-to-spoke links). */
    public static function relatedForLp($lp_id, $limit = 6)
    {
        $lp_id = (int) $lp_id;
        if ($lp_id < 1) { return []; }
        return get_posts([
            'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => max(1, min(12, (int) $limit)),
            'suppress_filters' => true,
            'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => $lp_id, 'compare' => '=', 'type' => 'NUMERIC']],
        ]);
    }
}
