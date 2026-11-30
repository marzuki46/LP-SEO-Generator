<?php
namespace LPSEO\Generation;

if (!defined('ABSPATH')) { exit; }

/** Enforces landing-page copy quality instead of chasing a raw word count. */
final class QualityGate
{
    const MIN_WORDS = 450;
    const TARGET_WORDS = 650;
    const MAX_PARAGRAPH_WORDS = 35;
    const MIN_FAQ = 6;

    /** @return array{ok:bool,words:int,errors:array} */
    public static function check(array $document)
    {
        $words = 0; $errors = []; $faq = 0;
        foreach ($document as $section => $entry) {
            if (!is_array($entry)) { continue; }
            $texts = [];
            foreach ((array) ($entry['paragraphs'] ?? []) as $p) {
                if (!is_string($p)) { continue; }
                $texts[] = $p;
                $n = str_word_count($p);
                if ($n > self::MAX_PARAGRAPH_WORDS) {
                    $errors[] = 'Paragraf ' . $section . ' terlalu panjang (' . $n . ' kata).';
                }
            }
            foreach ((array) ($entry['bullets'] ?? []) as $b) { if (is_string($b)) { $texts[] = $b; } }
            foreach ((array) ($entry['items'] ?? []) as $item) {
                if (!is_array($item)) { continue; }
                $texts[] = (string) ($item['title'] ?? '');
                $texts[] = (string) ($item['description'] ?? '');
                foreach ((array) ($item['bullets'] ?? []) as $b) { if (is_string($b)) { $texts[] = $b; } }
                if ($section === 'faq') { $faq++; }
            }
            $words += str_word_count(implode(' ', $texts));
        }
        if ($words < self::MIN_WORDS) { $errors[] = 'Copy terlalu pendek (' . $words . ' kata).'; }
        if ($words > 900) { $errors[] = 'Copy terlalu panjang untuk LP (' . $words . ' kata).'; }
        if ($faq > 0 && $faq < self::MIN_FAQ) { $errors[] = 'FAQ minimal ' . self::MIN_FAQ . ' pertanyaan.'; }
        return ['ok' => !$errors, 'words' => $words, 'errors' => $errors];
    }
}
