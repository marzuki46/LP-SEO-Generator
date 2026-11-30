<?php
namespace LPSEO\Generation;

if (!defined('ABSPATH')) { exit; }

/** Maps legacy section keys to typed, conversion-focused renderers. */
final class SectionRenderer
{
    private const TYPES = [
        'hero' => 'hero', 'service' => 'offer', 'deliverables' => 'offer',
        'specifications' => 'offer', 'criteria' => 'checklist',
        'problem' => 'pain', 'impact' => 'pain', 'process' => 'process',
        'advantages' => 'proof', 'benefits' => 'benefits', 'pricing' => 'pricing',
        'area' => 'area', 'proof' => 'proof', 'faq' => 'faq',
        'contact' => 'final_cta', 'products' => 'offer', 'care' => 'checklist',
    ];

    public static function type($section)
    {
        return self::TYPES[$section] ?? 'generic';
    }

    /** Render one validated section. AI text is always escaped. */
    public static function render($section, array $entry)
    {
        $type = self::type($section);
        $heading = isset($entry['heading']) ? (string) $entry['heading'] : '';
        $html = '<section class="lpseo-section lpseo-section-' . esc_attr($section) .
            ' lpseo-block-' . esc_attr($type) . '" id="lpseo-' . esc_attr($section) . '">';
        if ($type !== 'hero' && $heading !== '') {
            $html .= '<h2>' . esc_html($heading) . '</h2>';
        }
        $html .= self::body($type, $entry);
        return $html . "</section>\n";
    }

    private static function body($type, array $entry)
    {
        $paragraphs = isset($entry['paragraphs']) && is_array($entry['paragraphs']) ? $entry['paragraphs'] : [];
        $bullets = isset($entry['bullets']) && is_array($entry['bullets']) ? $entry['bullets'] : [];
        $items = isset($entry['items']) && is_array($entry['items']) ? $entry['items'] : [];
        $html = '';

        if ($type === 'faq') {
            if ($items) {
                $html .= '<div class="lpseo-faq-list">';
                foreach ($items as $item) {
                    $q = isset($item['title']) ? (string) $item['title'] : '';
                    $a = isset($item['description']) ? (string) $item['description'] : '';
                    if ($q === '' || $a === '') { continue; }
                    $html .= '<details><summary>' . esc_html($q) . '</summary><p>' . esc_html($a) . '</p></details>';
                }
                $html .= '</div>';
            }
            foreach ($paragraphs as $paragraph) { $html .= '<p>' . esc_html($paragraph) . '</p>'; }
            return $html;
        }

        if ($type === 'process' && $bullets) {
            $html .= '<ol class="lpseo-steps">';
            foreach ($bullets as $bullet) { $html .= '<li>' . esc_html($bullet) . '</li>'; }
            return $html . '</ol>';
        }

        if ($type === 'pain' || $type === 'checklist') {
            $html .= '<ul class="lpseo-bullets lpseo-bullets-' . esc_attr($type) . '">';
            foreach ($bullets as $bullet) { $html .= '<li>' . esc_html($bullet) . '</li>'; }
            $html .= '</ul>';
            foreach ($paragraphs as $paragraph) { $html .= '<p>' . esc_html($paragraph) . '</p>'; }
            return $html;
        }

        if ($items) {
            $html .= '<div class="lpseo-offer-cards">';
            foreach ($items as $item) {
                $html .= '<article class="lpseo-offer-card"><h3>' . esc_html((string) ($item['title'] ?? '')) . '</h3>';
                if (!empty($item['description'])) { $html .= '<p>' . esc_html((string) $item['description']) . '</p>'; }
                if (!empty($item['bullets']) && is_array($item['bullets'])) {
                    $html .= '<ul>';
                    foreach ($item['bullets'] as $bullet) { $html .= '<li>' . esc_html((string) $bullet) . '</li>'; }
                    $html .= '</ul>';
                }
                $html .= '</article>';
            }
            $html .= '</div>';
        }

        if ($bullets) {
            $html .= '<ul class="lpseo-bullets">';
            foreach ($bullets as $bullet) { $html .= '<li>' . esc_html($bullet) . '</li>'; }
            $html .= '</ul>';
        }
        foreach ($paragraphs as $paragraph) { $html .= '<p>' . esc_html($paragraph) . '</p>'; }
        return $html;
    }
}
