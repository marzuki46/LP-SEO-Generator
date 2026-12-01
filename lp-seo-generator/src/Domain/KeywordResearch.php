<?php
namespace LPSEO\Domain;

if (!defined('ABSPATH')) { exit; }

/** Separates transactional LP keywords from informational support keywords. */
final class KeywordResearch
{
    /** Transactional variants only: these belong on the money page. */
    public static function lpKeywords($keyword, $market, $language = 'id-ID', $type = 'service')
    {
        $keyword = trim((string) $keyword); $market = trim((string) $market);
        if ($keyword === '') { return []; }
        $core = preg_replace('/\b(jasa|pembuatan|lokal|di|untuk|profesional|terbaik|murah|produk|digital|fisik|physical|product|amazon|review)\b/', ' ', strtolower($keyword));
        $core = trim(preg_replace('/\s+/', ' ', $core));
        $id = $language !== 'en-US';
        $prefixes = [
            'service' => $id ? 'jasa ' : '',
            'digital' => $id ? 'produk digital ' : 'digital ',
            'physical' => $id ? 'produk ' : 'product ',
            'amazon' => $id ? 'review ' : 'best ',
        ];
        $prefix = $prefixes[$type] ?? $prefixes['service'];
        $list = [
            $keyword,
            $market !== '' ? $keyword . ' ' . $market : '',
            $core !== '' ? ($id ? 'paket ' . $core : $core . ' packages') : '',
            $core !== '' ? ($id ? 'harga ' . $core : $core . ' pricing') : '',
            $core !== '' ? ($id ? $core . ' terdekat' : $core . ' near me') : '',
            $market !== '' ? ($prefix . $core . ' ' . $market) : '',
        ];
        return array_values(array_unique(array_filter(array_map('trim', $list))));
    }

    /** Informational variants belong only in the support SILO. */
    public static function supportKeywords($keyword, $market, $language = 'id-ID')
    {
        $keyword = trim((string) $keyword); $market = trim((string) $market);
        if ($keyword === '') { return []; }
        $core = preg_replace('/\b(jasa|pembuatan|lokal|di|untuk|profesional|terbaik|murah)\b/', ' ', strtolower($keyword));
        $core = trim(preg_replace('/\s+/', ' ', $core));
        $id = $language !== 'en-US';
        $list = $id ? [
            'cara memilih ' . $core, 'biaya ' . $core, 'checklist ' . $core,
            $core . ' untuk UMKM', $core . ' terbaik', 'perbandingan ' . $core,
        ] : [
            'how to choose ' . $core, 'cost of ' . $core, $core . ' checklist',
            $core . ' for small business', 'best ' . $core, $core . ' comparison',
        ];
        return array_values(array_unique(array_filter(array_map('trim', $list))));
    }

    /** Five verifiable local facts that differentiate one city LP from another. */
    public static function localFactKeys()
    {
        return ['local_area', 'local_business_type', 'local_case', 'local_price', 'local_contact'];
    }
}
