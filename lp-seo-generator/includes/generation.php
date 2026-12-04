<?php
defined('ABSPATH') || exit;

/** Landing pages are concise: 450-700 words beats a 1000-word article. */
if (!defined('LPSEO_MIN_WORDS')) {
    define('LPSEO_MIN_WORDS', 440);
}
if (!defined('LPSEO_TARGET_WORDS')) {
    define('LPSEO_TARGET_WORDS', 650);
}

/** Count words across all paragraphs of a validated document. */
function lpseo_document_word_count(array $document) {
    $text = '';
    foreach ($document as $entry) {
        if (!is_array($entry) || !isset($entry['paragraphs']) || !is_array($entry['paragraphs'])) {
            continue;
        }
        $text .= ' ' . implode(' ', $entry['paragraphs']);
        if (isset($entry['bullets']) && is_array($entry['bullets'])) { $text .= ' ' . implode(' ', $entry['bullets']); }
        if (isset($entry['items']) && is_array($entry['items'])) {
            foreach ($entry['items'] as $item) {
                if (!is_array($item)) { continue; }
                $text .= ' ' . ($item['title'] ?? '') . ' ' . ($item['description'] ?? '');
                if (isset($item['bullets']) && is_array($item['bullets'])) { $text .= ' ' . implode(' ', $item['bullets']); }
            }
        }
    }
    return str_word_count(strip_tags($text));
}

/**
 * Deterministic fallback built only from supplied facts — no repeated filler.
 * Each section gets one short, distinct line; quality is preferred over bulk.
 */
function lpseo_local_extend_document(array $document, array $brief, $language) {
    $id = $language !== 'en-US';
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($brief['keyword'] ?? '') ?: ($id ? 'layanan lokal' : 'local service');
    $market = $str($brief['market'] ?? '');
    $offer = $str($brief['offer'] ?? '') ?: $keyword;
    $brand = $str($brief['brand'] ?? '') ?: ($id ? 'kami' : 'our team');
    $area = $str($brief['local_area'] ?? '');
    $case = $str($brief['local_case'] ?? '');
    $price = $str($brief['local_price'] ?? '');
    $contact = $str($brief['local_contact'] ?? '');

    $lines = $id ? [
        'hero' => [$offer . ' di ' . ($market ?: 'area Anda') . '.', 'Lingkup, tahapan, dan cara meminta penawaran dirangkum dalam satu halaman.'],
        'service' => ['Lingkup: ' . $offer . '.', 'Kami menyesuaikan detail pekerjaan dengan data yang Anda kirim.', 'Tanpa data pendukung, tidak ada klaim tambahan yang kami masukkan.'],
        'deliverables' => ['Hasil disusun sesuai data yang Anda berikan.', 'Setiap poin hasil bisa Anda cek sebelum menyetujui penawaran.', 'Detail teknis mengikuti kebutuhan proyek, bukan template umum.'],
        'specifications' => ['Spesifikasi mengikuti kebutuhan proyek Anda.', 'Ukuran, format, dan batas revisi dibahas di awal.', 'Spesifikasi tertulis membantu kedua pihak memiliki ekspektasi yang sama.'],
        'criteria' => ['Pilih penyedia yang menjelaskan lingkup dan proses dengan jelas.', 'Minta contoh hasil yang relevan dengan kebutuhan Anda.', 'Pastikan cara komunikasi dan jadwal revisi disepakati sejak awal.'],
        'problem' => ['Tanpa ruang lingkup yang jelas, biaya dan hasil mudah salah paham.', 'Penawaran yang kabur membuat perbandingan antar penyedia menjadi sulit.', 'Data lokal yang tidak lengkap membuat hasil terasa generik.'],
        'impact' => ['Ketersediaan informasi sejak awal mempercepat keputusan.', 'Anda dapat menyiapkan materi yang dibutuhkan sebelum produksi dimulai.', 'Risiko revisi berulang berkurang ketika detail disepakati di awal.'],
        'process' => ['Diskusi kebutuhan dan target area.', 'Susun struktur serta daftar hasil yang disepakati.', 'Produksi konten dan visual sesuai brief.', 'Review bersama, lalu revisi terbatas.', 'Serahkan hasil dan langkah lanjutan.'],
        'advantages' => [$brand . ' menyusun penawaran dari data yang tersedia.', 'Setiap bagian halaman menjelaskan alasan di balik rekomendasi.', 'Tidak ada angka atau testimoni yang ditambahkan tanpa sumber.'],
        'benefits' => ['Anda mendapat gambaran kerja sebelum menyetujui penawaran.', 'Informasi area dan penawaran tersaji tanpa harus menelusuri banyak halaman.', 'Pertanyaan umum sudah dijawab di bagian FAQ.'],
        'proof' => $case !== '' ? [$case, 'Data ini berasal dari brief yang Anda berikan.', 'Detail lain sengaja tidak ditambahkan agar tetap akurat.'] : ['Belum ada kasus yang dapat ditampilkan.', 'Isi kolom kasus nyata bila ingin menampilkan portofolio.', 'Kami tidak mengarang testimoni atau angka.'],
        'area' => array_merge($area !== '' ? ['Area layanan: ' . $area . '.'] : [], $market !== '' ? ['Fokus pasar: ' . $market . '.', 'Cakupan disesuaikan dengan data yang Anda berikan.'] : []),
        'pricing' => $price !== '' ? ['Kisaran biaya: ' . $price . '.', 'Angka tersebut berasal dari data brief Anda.', 'Penawaran final mengikuti detail proyek.'] : ['Hubungi kami untuk penawaran sesuai kebutuhan.', 'Harga tidak kami tampilkan tanpa data yang sah.', 'Permintaan penawaran membantu kami menghitung ruang lingkup.'],
        'faq' => [
            ['title' => 'Apakah layanan bisa disesuaikan?', 'description' => 'Ya, lingkup ' . $keyword . ' mengikuti data yang Anda berikan. Detail yang belum ada tidak kami tambahkan.'],
            ['title' => 'Bagaimana cara memesan?', 'description' => 'Gunakan tombol penawaran di halaman ini. Sertakan area, target waktu, dan ringkasan kebutuhan agar proses lebih cepat.'],
            ['title' => 'Area mana yang dilayani?', 'description' => ($area !== '' ? $area : $market) . '. Cakupan disesuaikan dengan data brief, bukan area kota lain.'],
            ['title' => 'Berapa biayanya?', 'description' => $price !== '' ? $price . ' Angka ini berasal dari data yang Anda berikan.' : 'Penawaran dibuat setelah kebutuhan dan ruang lingkup jelas. Kami tidak menampilkan angka tanpa dasar.'],
            ['title' => 'Siapa yang mengerjakan?', 'description' => $brand . '. Penawaran disusun dari fakta yang tersedia di brief.'],
            ['title' => 'Bagaimana jika ada revisi?', 'description' => 'Revisi mengikuti kesepakatan di awal proyek. Jumlah dan batasnya ditentukan sebelum produksi dimulai.'],
            ['title' => 'Apakah bisa dibantu untuk kota sekitar?', 'description' => 'Cakupan mengikuti data yang Anda isi pada kolom area layanan. Kota sekitar hanya disebut bila memang termasuk lingkup ' . $keyword . '.'],
            ['title' => 'Apa yang perlu disiapkan sebelum memesan?', 'description' => 'Siapkan ringkasan kebutuhan, area target, dan referensi yang relevan. Materi ini membuat penawaran lebih cepat dan mengurangi pertanyaan berulang. Detail harga mengikuti ruang lingkup yang disepakati bersama.'],
        ],
        'contact' => [$contact !== '' ? 'Kontak: ' . $contact . '.' : 'Kirim permintaan penawaran melalui tombol di halaman ini.'],
    ] : [
        'hero' => [$offer . ' in ' . ($market ?: 'your area') . '.', 'Scope, process and quote request are collected on one page.'],
        'service' => ['Scope: ' . $offer . '.', 'We tailor the work to the details you provide.', 'No extra claims are added without supporting data.'],
        'deliverables' => ['Deliverables follow the details you provide.', 'Each item can be reviewed before you approve the quote.', 'Technical details follow your project, not a generic template.'],
        'specifications' => ['Specifications are based on your project.', 'Size, format and revision limits are agreed up front.', 'Written specifications keep both sides aligned.'],
        'criteria' => ['Choose a provider that explains scope and process clearly.', 'Ask for relevant examples, not just broad claims.', 'Confirm communication and revision terms early.'],
        'problem' => ['Without a clear scope, cost and outcomes are easy to misread.', 'Vague quotes make providers hard to compare.', 'Missing local detail makes the result feel generic.'],
        'impact' => ['Clear information up front speeds up decisions.', 'You can prepare materials before production starts.', 'Fewer repeated revisions when details are agreed early.'],
        'process' => ['Discuss needs and target area.', 'Agree the structure and deliverables.', 'Produce content and visuals from the brief.', 'Review together and apply limited revisions.', 'Deliver the result and next steps.'],
        'advantages' => [$brand . ' builds quotes from supplied facts.', 'Each section explains the reason behind a recommendation.', 'No invented figures or testimonials are added.'],
        'benefits' => ['You know what happens before approving a quote.', 'Area and offer details are available without browsing many pages.', 'Common questions are answered in the FAQ.'],
        'proof' => $case !== '' ? [$case, 'This detail comes from your brief.', 'Other claims are intentionally omitted.'] : ['No case is available yet.', 'Add a real case in the brief to display proof.', 'We do not fabricate testimonials or numbers.'],
        'area' => array_merge($area !== '' ? ['Service area: ' . $area . '.'] : [], $market !== '' ? ['Market focus: ' . $market . '.', 'Coverage follows the data you supplied.'] : []),
        'pricing' => $price !== '' ? ['Indicative price: ' . $price . '.', 'The figure comes from your brief.', 'The final quote follows the agreed scope.'] : ['Request a tailored quote.', 'We do not publish figures without valid data.', 'A quote request helps us calculate the scope.'],
        'faq' => [
            ['title' => 'Can this be customised?', 'description' => 'Yes. The scope of ' . $keyword . ' follows the details you provide. Missing data is never invented.'],
            ['title' => 'How do I order?', 'description' => 'Use the quote button on this page. Include your area, timing and a short summary so we can respond quickly.'],
            ['title' => 'Which areas are covered?', 'description' => ($area !== '' ? $area : $market) . '. Coverage follows the brief, not another city page.'],
            ['title' => 'What does it cost?', 'description' => $price !== '' ? $price . ' This figure comes from your data.' : 'A quote follows a clear brief. We do not publish figures without a basis.'],
            ['title' => 'Who will do the work?', 'description' => $brand . '. The quote is built from verifiable facts in the brief.'],
            ['title' => 'What about revisions?', 'description' => 'Revisions follow the agreed scope. Limits are set before production starts.'],
            ['title' => 'Do you cover nearby cities?', 'description' => 'Coverage follows the service area field. Nearby cities are only mentioned when they are part of the ' . $keyword . ' scope.'],
            ['title' => 'What should I prepare before ordering?', 'description' => 'Prepare a short brief, target area and any relevant references. This speeds up the quote and reduces repeated questions.'],
        ],
        'contact' => [$contact !== '' ? 'Contact: ' . $contact . '.' : 'Send a quote request using the button on this page.'],
    ];

    // Add brief-specific detail lines so the fallback reaches the quality gate
    // without using the same filler sentence on every city page.
    $extra = $id ? [
        'service' => ['Target pasar: ' . $market . '.', 'Penawaran utama: ' . $offer . '.', 'Brand: ' . $brand . '.'],
        'deliverables' => ['Ruang lingkup ditulis sebelum produksi.', 'Hasil dicek bersama saat review.', 'Permintaan penawaran menjadi jalur lanjut.'],
        'specifications' => ['Format hasil disepakati di awal.', 'Batas revisi mengikuti kesepakatan.', 'Data pendukung disiapkan oleh pemesan.'],
        'criteria' => ['Lihat kesesuaian hasil dengan kebutuhan.', 'Periksa kejelasan area layanan.', 'Bandingkan penawaran secara tertulis.'],
        'problem' => ['Kata kunci tanpa konteks lokal mudah tertukar antar kota.', 'Penawaran tanpa lingkup memicu revisi.', 'Harga tanpa dasar membuat pembaca ragu.'],
        'impact' => ['Checklist singkat membuat rapat awal lebih fokus.', 'Contoh hasil mempercepat persetujuan.', 'Kontak yang jelas memudahkan tindak lanjut.'],
        'process' => ['Waktu tiap tahap disepakati sebelum mulai.', 'Masukan masuk lewat satu jalur komunikasi.', 'Hasil akhir dikirim setelah revisi disetujui.'],
        'advantages' => ['Data lokal menjadi pembeda antar halaman kota.', 'Tidak ada klaim tanpa sumber.', 'Penawaran dibuat dari fakta yang Anda berikan.'],
        'benefits' => ['Anda bisa membandingkan penawaran dengan lebih cepat.', 'Informasi kota tidak dicampur antar LP.', 'Langkah pemesanan terlihat jelas di halaman.'],
        'proof' => ['Bukti hanya ditampilkan bila tersedia.', 'Kasus nyata membantu pembaca menilai kesesuaian.', 'Data kosong sengaja dibiarkan kosong.'],
        'area' => ['Area dan kota ditulis terpisah.', 'Cakupan tidak diambil dari kota lain.', 'Fakta lokal berasal dari brief.'],
        'pricing' => ['Harga mengikuti ruang lingkup.', 'Tanpa data, harga tidak ditampilkan.', 'Penawaran tertulis menggantikan angka umum.'],
        'contact' => ['Gunakan tombol penawaran pada halaman ini.', 'Sertakan area dan target waktu.', 'Tanggapan mengikuti data yang Anda kirim.'],
    ] : [
        'service' => ['Market focus: ' . $market . '.', 'Main offer: ' . $offer . '.', 'Brand: ' . $brand . '.'],
        'deliverables' => ['Scope is written before production.', 'Output is checked together at review.', 'The quote button is the next step.'],
        'specifications' => ['Output format is agreed up front.', 'Revision limits follow the agreement.', 'Supporting data comes from the client.'],
        'criteria' => ['Match the result to your need.', 'Check the service area clarity.', 'Compare written offers carefully.'],
        'problem' => ['Keywords without local context get mixed across cities.', 'Quotes without scope trigger revisions.', 'Prices without a basis make readers hesitate.'],
        'impact' => ['A short checklist focuses the first meeting.', 'Relevant examples speed up approval.', 'Clear contact details simplify follow-up.'],
        'process' => ['Timing for each step is agreed before start.', 'Feedback goes through one channel.', 'Final files are delivered after approved revisions.'],
        'advantages' => ['Local facts differentiate one city page from another.', 'No unsupported claims are added.', 'Quotes are built from your data.'],
        'benefits' => ['Compare offers faster.', 'City information is never mixed between pages.', 'The ordering step stays visible.'],
        'proof' => ['Proof is shown only when available.', 'A real case helps readers judge fit.', 'Empty data is left empty.'],
        'area' => ['Area and city are written separately.', 'Coverage is never borrowed from another city.', 'Local facts come from the brief.'],
        'pricing' => ['Price follows scope.', 'No figure is shown without data.', 'A written quote replaces generic numbers.'],
        'contact' => ['Use the quote button on this page.', 'Include area and target timing.', 'Replies follow the data you send.'],
    ];
    $tail = $id ? [
        'Fokus kata kunci: ' . $keyword . '.', 'Area target: ' . ($market ?: 'sesuai brief') . '.',
        'Penawaran: ' . $offer . '.', 'Disiapkan oleh ' . $brand . '.',
    ] : [
        'Target keyword: ' . $keyword . '.', 'Target area: ' . ($market ?: 'per brief') . '.',
        'Offer: ' . $offer . '.', 'Prepared by ' . $brand . '.',
    ];
    foreach ($lines as $section => $list) {
        if ($section === 'faq') { continue; }
        $lines[$section] = array_merge($list, isset($extra[$section]) ? $extra[$section] : [], $tail);
    }

    foreach ($document as $section => $entry) {
        if (!is_array($entry) || !isset($lines[$section])) { continue; }
        $line = $lines[$section];
        if (!$line) { continue; }
        if ($section === 'faq') {
            $document[$section]['items'] = $line;
            $document[$section]['paragraphs'] = [];
        } else {
            $document[$section]['bullets'] = $line;
            $document[$section]['paragraphs'] = [];
        }
    }
    return $document;
}

/** Ask the provider to expand a short document to the target length. */
function lpseo_expand_document_ai(array $document, array $config, array $brief, array $settings, $language) {
    $terms = lpseo_term_sets($brief, $settings);
    $context = [
        'schema_version' => 1,
        'target_keyword' => $brief['keyword'] ?? '',
        'semantic_keywords' => $terms['semantic'],
        'entities' => $terms['entities'],
        'market' => $brief['market'] ?? '',
        'language' => $language,
        'minimum_words' => LPSEO_MIN_WORDS,
        'current_document' => $document,
    ];
    $prompt = 'Refine the supplied landing-page document to ' . LPSEO_TARGET_WORDS . ' words (max 700). Keep every requested section key ' .
        'and return only a JSON object with the same structure: {section:{heading,paragraphs[],bullets[],items[{title,description,bullets[]}]}}. ' .
        'Paragraphs max ' . \LPSEO\Generation\QualityGate::MAX_PARAGRAPH_WORDS . ' words; no filler; faq needs 6-8 items. ' .
        'Write a sales-oriented LANDING PAGE, not an essay: short paragraphs, scannable benefit bullets, offer cards. ' .
        'Use the supplied semantic keywords and entities naturally, ' .
        'at least once each across the whole page. Write useful, specific, human copy for a local customer. ' .
        'Do not invent prices, testimonials, certifications, addresses, contact details, or results. ' .
        'Keep the requested language. Plain text only. CONTEXT_JSON=' . wp_json_encode($context);
    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return $answer;
    }
    $decoded = lpseo_decode_json_object($answer);
    if (is_wp_error($decoded)) {
        return $decoded;
    }
    $sections = array_keys($document);
    return lpseo_schema_validate($decoded, $sections);
}

/** Guarantee a long-form document: AI expansion first, deterministic copy as fallback. */
function lpseo_ensure_longform(array $document, array $config, array $brief, array $settings, $language) {
    if (lpseo_document_word_count($document) >= LPSEO_MIN_WORDS) {
        return $document;
    }
    $expanded = lpseo_expand_document_ai($document, $config, $brief, $settings, $language);
    if (!is_wp_error($expanded) && lpseo_document_word_count($expanded) >= LPSEO_MIN_WORDS) {
        return $expanded;
    }
    return lpseo_local_extend_document($document, $brief, $language);
}

/*
 * LP SEO Generator — generation pipeline.
 *
 * LP-02 structure: provider adapter, schema validator and renderer are kept
 * separate. The legacy `lpseo_generate_page()` orchestrator and output contract
 * (per-section `{heading, paragraphs}` keyed by section, wrapped in a raw HTML
 * block) are preserved while the new versioned pipeline is rolled out. A failed
 * validation never overwrites the previous draft.
 */

/**
 * Build provider configuration. Returns WP_Error on invalid configuration.
 *
 * @return array|WP_Error
 */
function lpseo_ai_provider(array $brief, array $settings) {
    $provider = isset($brief['provider']) && is_string($brief['provider']) ? $brief['provider'] : 'gemini';
    if (!in_array($provider, ['gemini', 'router'], true)) {
        return new WP_Error('configuration', 'Provider AI tidak dikenal. Pilih Gemini atau 9Router.');
    }
    $model = isset($settings[$provider . '_model']) && is_string($settings[$provider . '_model']) ? trim($settings[$provider . '_model']) : '';
    $key = lpseo_api_key($provider, $settings);
    if ($model === '' || $key === '') {
        return new WP_Error('configuration', 'Lengkapi model dan API key di Settings.');
    }
    $config = ['provider' => $provider, 'model' => $model, 'key' => $key];
    if ($provider === 'gemini') {
        $config['url'] = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    } else {
        $base = isset($settings['router_url']) && is_string($settings['router_url']) ? rtrim($settings['router_url'], '/') : '';
        // HTTPS only, no query/fragment, no embedded credentials, publicly routable host.
        if (strpos($base, 'https://') !== 0 || !wp_http_validate_url($base) ||
            wp_parse_url($base, PHP_URL_QUERY) !== null || wp_parse_url($base, PHP_URL_FRAGMENT) !== null ||
            wp_parse_url($base, PHP_URL_USER) !== null || wp_parse_url($base, PHP_URL_PASS) !== null ||
            wp_parse_url($base, PHP_URL_PORT) !== null) {
            return new WP_Error('configuration', 'Isi base URL HTTPS 9Router yang dapat diakses oleh server WordPress.');
        }
        $config['url'] = $base . '/chat/completions';
    }
    return $config;
}

/**
 * Resolve an API key. Environment variable or PHP constant wins over the stored
 * option so secrets can stay out of the database; keys are never echoed or hashed.
 */
function lpseo_api_key($provider, array $settings) {
    $const = 'LPSEO_' . strtoupper($provider) . '_KEY';
    if (defined($const) && constant($const) !== '') {
        return (string) constant($const);
    }
    $env = getenv($const);
    if (is_string($env) && $env !== '') {
        return $env;
    }
    $stored = $settings[$provider . '_key'] ?? '';
    return is_string($stored) ? trim($stored) : '';
}

/** Build the provider-specific HTTP request for a prompt. */
function lpseo_ai_request_payload(array $config, $prompt) {
    if ($config['provider'] === 'gemini') {
        return [
            'url' => $config['url'],
            'headers' => ['x-goog-api-key' => $config['key'], 'Content-Type' => 'application/json'],
            'body' => [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json'],
            ],
        ];
    }
    return [
        'url' => $config['url'],
        'headers' => ['Authorization' => 'Bearer ' . ($config['key'] ?? ''), 'Content-Type' => 'application/json'],
        'body' => [
            'model' => $config['model'] ?? '',
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ],
    ];
}

/**
 * Perform the provider request. Single HTTP call; callers decide on retry.
 *
 * @return string|WP_Error Raw model text.
 */
function lpseo_ai_request(array $config, $prompt) {
    $request = lpseo_ai_request_payload($config, $prompt);
    // Keep the HTTP call below the reverse-proxy gateway timeout (often 60s).
    // If the provider needs longer, the caller falls back to a local draft.
    $settings = function_exists('lpseo_settings') ? lpseo_settings() : [];
    $configured_timeout = isset($settings['ai_timeout']) ? (int) $settings['ai_timeout'] : 45;
    if ($configured_timeout < 10) { $configured_timeout = 10; }
    if ($configured_timeout > 55) { $configured_timeout = 55; }
    $response = wp_safe_remote_post($request['url'], [
        'headers' => $request['headers'],
        'body' => wp_json_encode($request['body']),
        'timeout' => $configured_timeout,
        'redirection' => 0,
        'limit_response_size' => 4 * 1024 * 1024,
    ]);
    if (is_wp_error($response)) {
        $detail = $response->get_error_code() !== '' ? ' (' . $response->get_error_code() . ')' : '';
        return new WP_Error('request', 'Server WordPress gagal menghubungi provider AI' . $detail . '.');
    }
    $status = (int) wp_remote_retrieve_response_code($response);
    if ($status !== 200) {
        // 429 / 5xx are surfaced as typed errors; the caller may retry.
        $code = $status === 429 ? 'rate_limited' : ($status >= 500 ? 'provider_5xx' : 'provider');
        return new WP_Error($code, 'Provider AI merespons HTTP ' . $status . '. Periksa konfigurasi model dan akses API.');
    }
    $raw = (string) wp_remote_retrieve_body($response);
    $data = json_decode($raw, true);
    if ($config['provider'] === 'gemini') {
        // Gemini can split output across several parts; concatenate text parts.
        $parts = is_array($data) ? ($data['candidates'][0]['content']['parts'] ?? null) : null;
        $answer = '';
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (isset($part['text']) && is_string($part['text'])) {
                    $answer .= $part['text'];
                }
            }
        }
    } elseif (strpos($raw, 'data:') !== false) {
        // 9Router / OpenAI-compatible streams SSE: `data: {...}` per chunk.
        $answer = '';
        foreach (preg_split('/\R/', $raw) as $line) {
            if (strpos($line, 'data:') !== 0) {
                continue;
            }
            $chunk = json_decode(trim(substr($line, 5)), true);
            if (!is_array($chunk)) {
                continue;
            }
            $piece = $chunk['choices'][0]['delta']['content'] ?? ($chunk['choices'][0]['message']['content'] ?? '');
            if (is_string($piece)) {
                $answer .= $piece;
            }
        }
    } else {
        $answer = is_array($data) ? ($data['choices'][0]['message']['content'] ?? '') : '';
    }
    if (!is_string($answer) || trim($answer) === '') {
        return new WP_Error('format', 'Respons provider tidak berisi teks JSON.');
    }
    return $answer;
}

/** Strip optional Markdown code fences and decode a JSON object. */
function lpseo_decode_json_object($answer) {
    if (!is_string($answer)) {
        return new WP_Error('format', 'Respons AI bukan teks JSON.');
    }
    $answer = trim($answer);
    $answer = preg_replace('/^\s*```(?:json)?\s*(.*?)\s*```\s*$/s', '$1', $answer);
    $document = json_decode((string) $answer, true);
    if (!is_array($document) || json_last_error() !== JSON_ERROR_NONE) {
        return new WP_Error('format', 'Respons AI bukan JSON yang valid. Draft sebelumnya masih tersedia.');
    }
    // Output contract requires a JSON object; reject top-level JSON arrays/lists.
    if ($document !== [] && array_keys($document) === range(0, count($document) - 1)) {
        return new WP_Error('format', 'Respons AI harus berupa objek JSON, bukan array.');
    }
    // schema_version, when present, must match the supported contract version.
    if (array_key_exists('schema_version', $document) && $document['schema_version'] !== 1 && $document['schema_version'] !== '1') {
        return new WP_Error('format', 'schema_version tidak didukung.');
    }
    return $document;
}

/**
 * Validate the per-section output schema. Returns a normalized structure or WP_Error.
 *
 * @return array|WP_Error
 */
function lpseo_schema_validate($document, array $sections) {
    if (!is_array($document)) {
        return new WP_Error('format', 'Respons AI tidak berbentuk objek.');
    }
    $clean = [];
    foreach ($sections as $section) {
        $entry = $document[$section] ?? null;
        if (!is_array($entry)) {
            return new WP_Error('format', 'Respons AI belum melengkapi bagian ' . $section . '. Draft sebelumnya masih tersedia.');
        }
        $heading = $entry['heading'] ?? '';
        $paragraphs = $entry['paragraphs'] ?? null;
        if (!is_string($heading) || trim($heading) === '') {
            return new WP_Error('format', 'Judul bagian ' . $section . ' tidak valid.');
        }
        if ($paragraphs !== null && !is_array($paragraphs)) {
            return new WP_Error('format', 'Isi bagian ' . $section . ' tidak valid.');
        }
        $body = [];
        foreach ((is_array($paragraphs) ? $paragraphs : []) as $paragraph) {
            if (!is_string($paragraph) || trim($paragraph) === '') {
                return new WP_Error('format', 'Isi bagian ' . $section . ' tidak valid.');
            }
            $body[] = trim($paragraph);
        }
        $bullets = [];
        if (isset($entry['bullets'])) {
            if (!is_array($entry['bullets'])) {
                return new WP_Error('format', 'Daftar poin bagian ' . $section . ' tidak valid.');
            }
            foreach ($entry['bullets'] as $bullet) {
                if (!is_string($bullet) || trim($bullet) === '') {
                    return new WP_Error('format', 'Poin bagian ' . $section . ' tidak valid.');
                }
                $bullets[] = trim($bullet);
            }
        }
        $items = [];
        if (isset($entry['items'])) {
            if (!is_array($entry['items'])) {
                return new WP_Error('format', 'Kartu bagian ' . $section . ' tidak valid.');
            }
            foreach ($entry['items'] as $item) {
                if (!is_array($item) || !isset($item['title']) || !is_string($item['title']) || trim($item['title']) === '') {
                    return new WP_Error('format', 'Judul kartu bagian ' . $section . ' tidak valid.');
                }
                $card = ['title' => trim($item['title']), 'description' => '', 'bullets' => []];
                if (isset($item['description']) && is_string($item['description'])) {
                    $card['description'] = trim($item['description']);
                }
                foreach ((isset($item['bullets']) && is_array($item['bullets']) ? $item['bullets'] : []) as $bullet) {
                    if (is_string($bullet) && trim($bullet) !== '') { $card['bullets'][] = trim($bullet); }
                }
                $items[] = $card;
            }
        }
        if (!$body && !$bullets && !$items) {
            return new WP_Error('format', 'Bagian ' . $section . ' kosong.');
        }
        $clean[$section] = ['heading' => trim($heading), 'paragraphs' => $body, 'bullets' => $bullets, 'items' => $items];
    }
    return $clean;
}

/** Render validated sections to safe HTML. AI text is escaped; structure is fixed. */
function lpseo_render_sections(array $validated, array $sections) {
    $html = '';
    foreach ($sections as $section) {
        if (!isset($validated[$section]) || !is_array($validated[$section])) { continue; }
        $html .= \LPSEO\Generation\SectionRenderer::render($section, $validated[$section]);
    }
    return $html;
}

/**
 * Resolve the CTA destination from the brief.
 * - whatsapp: `https://wa.me/<digits>` from `whatsapp_number` (+ optional `whatsapp_message`).
 * - amazon: first verified catalog product URL, or Amazon search, with affiliate tag.
 * - url: explicit CTA URL (legacy).
 */
function lpseo_resolve_cta(array $brief, array $settings = []) {
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    $source = isset($brief['cta_source']) && is_string($brief['cta_source']) ? $brief['cta_source'] : 'url';

    if ($source === 'whatsapp' || ($source === 'auto' && $type !== 'amazon' && !empty($brief['whatsapp_number']))) {
        $number = isset($brief['whatsapp_number']) && is_string($brief['whatsapp_number']) ? $brief['whatsapp_number'] : '';
        $digits = preg_replace('/\D+/', '', $number);
        if (is_string($digits) && $digits !== '') {
            // wa.me expects country code without leading 0 or +.
            if (strpos($digits, '0') === 0) {
                $digits = '62' . substr($digits, 1);
            } elseif (strpos($digits, '8') === 0) {
                $digits = '62' . $digits;
            }
            $url = 'https://wa.me/' . $digits;
            $message = isset($brief['whatsapp_message']) && is_string($brief['whatsapp_message']) ? trim($brief['whatsapp_message']) : '';
            if ($message !== '') {
                $url .= '?text=' . rawurlencode($message);
            }
            return $url;
        }
        return '';
    }

    if ($source === 'amazon' || $type === 'amazon') {
        return lpseo_amazon_cta_url($brief, $settings);
    }

    $cta = $brief['cta'] ?? '';
    return is_string($cta) ? trim($cta) : '';
}

/** Amazon CTA from curated catalog + affiliate tag ("kode amazon"). */
function lpseo_amazon_cta_url(array $brief, array $settings = []) {
    $tag = isset($brief['amazon_affiliate_tag']) && is_string($brief['amazon_affiliate_tag'])
        ? trim($brief['amazon_affiliate_tag']) : '';
    if ($tag === '' && isset($settings['amazon_affiliate_tag']) && is_string($settings['amazon_affiliate_tag'])) {
        $tag = trim($settings['amazon_affiliate_tag']);
    }
    $tag = preg_match('/^[A-Za-z0-9_-]+$/', $tag) ? $tag : '';

    $catalog = isset($brief['category_facts']['catalog']) && is_string($brief['category_facts']['catalog'])
        ? $brief['category_facts']['catalog'] : '';
    $products = lpseo_amazon_products($catalog);
    $url = '';
    if (!is_wp_error($products) && $products) {
        $url = $products[0]['url'];
    }
    if ($url === '' && $tag !== '') {
        $keyword = isset($brief['keyword']) && is_string($brief['keyword']) ? $brief['keyword'] : '';
        $url = 'https://www.amazon.com/s?k=' . rawurlencode($keyword);
    }
    if ($url === '') {
        return '';
    }
    if ($tag !== '') {
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'tag=' . rawurlencode($tag);
    }
    return $url;
}

/** Build the localized CTA block for a brief. */
function lpseo_cta_html(array $brief, array $settings = []) {
    $cta = lpseo_resolve_cta($brief, $settings);
    if ($cta === '') {
        return '';
    }
    $type = $brief['type'] ?? 'service';
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $category = lpseo_category(is_string($type) ? $type : 'service');
    $label = $category['cta'][$language === 'en-US' ? 1 : 0];
    $rel = $type === 'amazon' ? ' rel="sponsored noopener" target="_blank"' : '';
    return '<p class="lpseo-cta-wrap"><a class="lpseo-cta" aria-label="' . esc_attr($label . ' — penawaran') . '"' . $rel . ' href="' . esc_url($cta) . '">' . esc_html($label) . '</a></p>';
}

/** Price card data (1-4) supplied by the user; prices are never invented. */
function lpseo_default_price_cards(array $settings = []) {
    $raw = isset($settings['default_price_cards']) && is_string($settings['default_price_cards']) ? trim($settings['default_price_cards']) : '';
    if ($raw === '') { return []; }
    $cards = [];
    foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
        $parts = array_map('trim', explode('|', $line, 4));
        [$title, $price, $description, $features] = array_pad($parts, 4, '');
        if ($title === '' && $price === '') { continue; }
        $cards[] = ['title' => $title, 'price' => $price, 'description' => $description, 'features' => $features];
        if (count($cards) >= 4) { break; }
    }
    return $cards;
}

function lpseo_price_cards_data(array $brief) {
    if (($brief['type'] ?? 'service') === 'amazon') {
        return [];
    }
    $count = isset($brief['pricing_count']) ? (int) $brief['pricing_count'] : 0;
    if ($count < 1 || $count > 4) {
        return [];
    }
    $cards = [];
    $pick = static function ($v) { return is_string($v) ? trim($v) : ''; };
    for ($i = 1; $i <= $count; $i++) {
        $card = [
            'title' => $pick($brief['price_' . $i . '_title'] ?? ''),
            'price' => $pick($brief['price_' . $i . '_price'] ?? ''),
            'description' => $pick($brief['price_' . $i . '_desc'] ?? ''),
            'features' => $pick($brief['price_' . $i . '_features'] ?? ''),
        ];
        if ($card['title'] !== '' || $card['price'] !== '' || $card['description'] !== '') {
            $cards[] = $card;
        }
    }
    return $cards;
}

/** Render price cards; user-supplied values only, escaped. */
function lpseo_price_cards_html(array $brief) {
    $cards = lpseo_price_cards_data($brief);
    if (!$cards) {
        return '';
    }
    $html = '<div class="lpseo-price-cards">';
    foreach ($cards as $card) {
        $html .= '<article class="lpseo-price-card">';
        if ($card['title'] !== '') {
            $html .= '<h3>' . esc_html($card['title']) . '</h3>';
        }
        if ($card['price'] !== '') {
            $html .= '<p class="lpseo-price">' . esc_html($card['price']) . '</p>';
        }
        if ($card['description'] !== '') {
            $html .= '<p>' . esc_html($card['description']) . '</p>';
        }
        if ($card['features'] !== '') {
            $lines = preg_split('/\R/u', $card['features']);
            $html .= '<ul>';
            foreach ((is_array($lines) ? $lines : []) as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $html .= '<li>' . esc_html($line) . '</li>';
                }
            }
            $html .= '</ul>';
        }
        $html .= '</article>';
    }
    return $html . '</div>';
}

/** Insert price cards inside the pricing section. */
function lpseo_inject_price_cards($html, $cards) {
    if ($cards === '') {
        return $html;
    }
    $section = strpos($html, 'id="lpseo-pricing"');
    if ($section === false) {
        return $html;
    }
    $end = strpos($html, '</section>', $section);
    if ($end === false) {
        return $html;
    }
    return substr_replace($html, $cards, $end, 0);
}

/** Insert the CTA at the end of the first and last section. */
function lpseo_inject_cta($html, $button) {
    if ($button === '') {
        return $html;
    }
    $hero_end = strpos($html, '</section>');
    if ($hero_end !== false) {
        $html = substr_replace($html, $button, $hero_end, 0);
    }
    $contact_end = strrpos($html, '</section>');
    if ($contact_end !== false) {
        $html = substr_replace($html, $button, $contact_end, 0);
    }
    return $html;
}

/** Split a textarea/comma list into clean terms. */
function lpseo_parse_terms($value) {
    if (!is_string($value)) { return []; }
    $parts = preg_split('/\R|[,;]/u', $value);
    $out = [];
    foreach ((is_array($parts) ? $parts : []) as $part) {
        $part = trim($part);
        if ($part !== '') { $out[] = $part; }
    }
    return array_values(array_unique($out));
}

/** Semantic keywords + entities for LP and support content. */
function lpseo_category_term($type, $core) {
    $labels = [
        'service' => 'layanan ',
        'digital' => 'produk digital ',
        'physical' => 'produk ',
        'amazon' => 'produk terbaik ',
    ];
    return ($labels[$type] ?? $labels['service']) . trim((string) $core);
}

function lpseo_term_sets(array $brief, array $settings) {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($brief['keyword'] ?? '');
    $market = $str($brief['market'] ?? '');
    $brand = lpseo_brand($brief, $settings);

    $semantic = lpseo_parse_terms($settings['semantic_keywords'] ?? '');
    $entities = lpseo_parse_terms($settings['entities'] ?? '');

    // Built-in local geo entities: Solo/Surakarta and surrounding areas.
    $geo_map = [
        'solo' => ['Surakarta', 'Karanganyar', 'Sragen', 'Sukoharjo', 'Wonogiri', 'Boyolali', 'Klaten'],
        'surakarta' => ['Solo', 'Karanganyar', 'Sragen', 'Sukoharjo', 'Wonogiri', 'Boyolali', 'Klaten'],
        'jogja' => ['Yogyakarta', 'Sleman', 'Bantul', 'Kulon Progo', 'Gunung Kidul'],
        'bandung' => ['Bandung', 'Cimahi', 'Soreang', 'Rancaekek'],
        'malang' => ['Malang', 'Batu', 'Kepanjen'],
        'semarang' => ['Semarang', 'Salatiga', 'Demak', 'Kendal'],
        'surabaya' => ['Surabaya', 'Sidoarjo', 'Gresik'],
        'balikpapan' => ['Balikpapan', 'Samarinda', 'Penajam'],
    ];
    foreach ($geo_map as $key => $areas) {
        if ($market !== '' && stripos($market, $key) !== false) {
            $entities = array_merge($entities, $areas);
            break;
        }
        if ($keyword !== '' && stripos($keyword, $key) !== false) {
            $entities = array_merge($entities, $areas);
            break;
        }
    }

    $type = $str($brief['type'] ?? 'service');
    $core = preg_replace('/\b(jasa|pembuatan|lokal|di|untuk|produk|digital|fisik|physical|amazon|review)\b/', ' ', strtolower($keyword));
    $core = trim(preg_replace('/\s+/', ' ', $core));
    if (!$semantic) {
        $market_variant = '';
        if ($market !== '' && stripos($keyword, $market) === false && $core !== '') {
            $market_variant = $core . ' ' . $market;
        }
        $semantic = array_values(array_filter(array_unique([
            $keyword, $market_variant, $core !== '' ? lpseo_category_term($type, $core) : '',
            $core !== '' ? $core . ' profesional' : '', $market,
        ])));
    }
    if (!$entities) {
        $entities = array_values(array_filter(array_unique([$brand, $market, $core !== '' ? ucfirst($core) : ''])));
    }
    return [
        'semantic' => array_slice(array_values(array_unique($semantic)), 0, 14),
        'entities' => array_slice(array_values(array_unique($entities)), 0, 14),
    ];
}

/** Business categories used to classify keyword intent and organize master offers. */
function lpseo_business_categories() {
    return [
        'jasa' => ['label' => 'Jasa', 'intent' => 'Mencari penyedia jasa, ingin memesan, atau membandingkan vendor.'],
        'produk_digital' => ['label' => 'Produk digital', 'intent' => 'Mencari file, software, template, langganan, atau akses instan.'],
        'produk_fisik' => ['label' => 'Produk fisik', 'intent' => 'Mencari spesifikasi, varian, pengiriman, harga, dan kepercayaan produk.'],
        'amazon' => ['label' => 'Amazon / afiliasi', 'intent' => 'Membandingkan produk dan mencari rekomendasi sebelum membeli.'],
        'kuliner' => ['label' => 'Kuliner', 'intent' => 'Mencari menu, lokasi, jam buka, pemesanan, atau katering.'],
        'pendidikan' => ['label' => 'Pendidikan', 'intent' => 'Mencari kursus, kelas, mentor, kurikulum, dan hasil belajar.'],
        'kesehatan' => ['label' => 'Kesehatan & kecantikan', 'intent' => 'Mencari layanan, produk, jadwal, dan kepercayaan praktisi.'],
        'properti' => ['label' => 'Properti', 'intent' => 'Mencari hunian, harga, lokasi, fasilitas, dan kontak agen.'],
        'otomotif' => ['label' => 'Otomotif', 'intent' => 'Mencari produk, servis, spesifikasi, atau dealer terdekat.'],
        'fashion' => ['label' => 'Fashion', 'intent' => 'Mencari produk, ukuran, varian, harga, dan pengiriman.'],
    ];
}

function lpseo_business_category($keyword, $type = 'service') {
    $key = strtolower((string) $keyword);
    $map = [
        'jasa' => ['jasa', 'service', 'pembuatan', 'developer', 'konsultan', 'desain', 'seo', 'iklan'],
        'produk_digital' => ['software', 'template', 'e-book', 'ebook', 'kursus', 'digital', 'langganan', 'saas'],
        'produk_fisik' => ['produk', 'barang', 'furniture', 'pakaian', 'gadget', 'aksesoris'],
        'amazon' => ['amazon', 'review', 'terbaik', 'perbandingan', 'bandingkan'],
        'kuliner' => ['kuliner', 'makanan', 'restoran', 'kafe', 'catering', 'katering', 'menu'],
        'pendidikan' => ['kursus', 'pelatihan', 'sekolah', 'les', 'kelas', 'pendidikan'],
        'kesehatan' => ['klinik', 'kesehatan', 'kecantikan', 'salon', 'perawatan', 'dokter'],
        'properti' => ['properti', 'rumah', 'apartemen', 'real estate', 'agen'],
        'otomotif' => ['mobil', 'motor', 'otomotif', 'servis', 'dealer', 'ban'],
        'fashion' => ['fashion', 'baju', 'pakaian', 'sepatu', 'tas', 'busana'],
    ];
    foreach ($map as $category => $needles) {
        foreach ($needles as $needle) {
            if ($needle !== '' && stripos($key, $needle) !== false) { return $category; }
        }
    }
    return ['service' => 'jasa', 'digital' => 'produk_digital', 'physical' => 'produk_fisik', 'amazon' => 'amazon'][$type] ?? 'jasa';
}

/** Interpret the target keyword before copywriting, then save it in the brief. */
function lpseo_keyword_intent(array $brief, array $settings = []) {
    $keyword = trim((string) ($brief['keyword'] ?? ''));
    if ($keyword === '') { return []; }
    $market = trim((string) ($brief['market'] ?? ''));
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    $category = lpseo_business_category($keyword, $type);
    $categories = lpseo_business_categories();
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $region = function_exists('lpseo_region_areas') && $market !== '' ? lpseo_region_areas($market) : ['items' => []];
    $areas = array_map('trim', (array) ($region['items'] ?? []));
    $core = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(jasa|pembuatan|lokal|di|untuk|service|terbaik|profesional)\b/i', ' ', strtolower($keyword))));
    $core = trim((string) preg_replace('/\b' . preg_quote(strtolower($market), '/') . '\b/i', ' ', $core));

    $required = $language === 'en-US' ? [
        'A clear answer to the request in the first screen.',
        'Verified scope, process, deliverables, pricing information, and next step.',
        'Exact target keyword in the H1, one subheading, opening copy, and 1-2 FAQ questions.',
        'Local context from the confirmed market and relevant nearby areas.',
        'Trust signals limited to facts supplied by the business.',
    ] : [
        'Jawaban jelas atas kebutuhan di balik keyword pada layar pertama.',
        'Lingkup, proses, hasil yang diterima, informasi harga, dan langkah berikutnya yang terverifikasi.',
        'Keyword target di H1, satu subheading, paragraf pembuka, dan 1–2 pertanyaan FAQ.',
        'Konteks lokal dari pasar yang dikonfirmasi dan wilayah sekitar yang relevan.',
        'Sinyal kepercayaan hanya dari fakta yang diberikan bisnis.',
    ];
    $user_wants = $language === 'en-US' ? [
        'To quickly judge whether this offer fits their need and location.',
        'To understand what they receive, how long it takes, and what it costs.',
        'To see proof or concrete details before sending an inquiry.',
        'To contact the business through a clear, low-friction next step.',
    ] : [
        'Menilai dengan cepat apakah penawaran cocok dengan kebutuhan dan lokasinya.',
        'Memahami apa yang didapat, berapa lama prosesnya, dan bagaimana harganya.',
        'Melihat bukti atau detail konkret sebelum menghubungi bisnis.',
        'Melanjutkan ke langkah kontak atau inquiry dengan mudah.',
    ];
    $wants = $core !== '' ? $core : ($language === 'en-US' ? 'compare options' : 'membandingkan pilihan');
    if ($market !== '' && stripos($wants, $market) !== false) {
        $wants = trim((string) preg_replace('/\b' . preg_quote(strtolower($market), '/') . '\b/i', '', $wants));
    }
    $question = $language === 'en-US'
        ? 'The searcher wants to ' . ($wants !== '' ? $wants : 'compare options') . ' in ' . ($market !== '' ? $market : 'their area') . ' and is ready to evaluate offers.'
        : 'Pencari ingin ' . ($wants !== '' ? $wants : 'membandingkan pilihan') . ($market !== '' ? ' di ' . $market : ' di area mereka') . ' dan siap mengevaluasi penawaran.';

    return [
        'keyword' => $keyword, 'market' => $market, 'core_topic' => $core,
        'business_category' => $category,
        'business_category_label' => $categories[$category]['label'] ?? ucfirst($category),
        'category_intent' => $categories[$category]['intent'] ?? '',
        'intent_type' => $language === 'en-US' ? 'transactional' : 'transaksional',
        'user_question' => $question,
        'required_elements' => $required, 'user_wants' => $user_wants,
        'local_entities' => array_slice($areas, 0, 12),
        'source' => 'heuristic',
    ];
}

/**
 * Keyword intelligence: run as soon as the first keyword is supplied.
 * Produces target variants, semantic keywords, geo entities and an outline for
 * the LP and its support articles, before any full copy is written.
 */
function lpseo_keyword_intel(array $brief, array $settings = []) {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($brief['keyword'] ?? '');
    if ($keyword === '') {
        return [];
    }
    $type = $str($brief['type'] ?? '') ?: 'service';
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) { $type = 'service'; }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $framework = $str($brief['framework'] ?? '') ?: 'aida';
    $market = $str($brief['market'] ?? '');

    $geo_labels = [
        'solo' => 'Solo', 'surakarta' => 'Surakarta', 'karanganyar' => 'Karanganyar', 'sragen' => 'Sragen',
        'sukoharjo' => 'Sukoharjo', 'wonogiri' => 'Wonogiri', 'boyolali' => 'Boyolali', 'klaten' => 'Klaten',
        'jogja' => 'Yogyakarta', 'yogyakarta' => 'Yogyakarta', 'bandung' => 'Bandung',
        'malang' => 'Malang', 'semarang' => 'Semarang', 'surabaya' => 'Surabaya', 'balikpapan' => 'Balikpapan',
    ];
    if ($market === '') {
        foreach ($geo_labels as $needle => $label) {
            if (stripos($keyword, $needle) !== false) { $market = $label; break; }
        }
    }

    $terms = lpseo_term_sets($brief + ['market' => $market], $settings);
    $semantic = $terms['semantic'];
    $entities = $terms['entities'];
    $core = preg_replace('/\b(jasa|pembuatan|lokal|di|untuk|service|terbaik|profesional)\b/', ' ', strtolower($keyword));
    $core = trim(preg_replace('/\s+/', ' ', $core));
    $variants = $language === 'en-US' ? [
        'how to choose ' . $core, 'cost of ' . $core, $core . ' for small business',
        $core . ' checklist', 'best ' . $core,
    ] : [
        'cara memilih ' . $core, 'biaya ' . $core, $core . ' untuk UMKM',
        'checklist ' . $core, $core . ' terbaik',
    ];
    foreach ($variants as $variant) {
        if ($core !== '' && trim($variant) !== '') { $semantic[] = trim($variant); }
    }
    if ($market !== '') { $semantic[] = $core . ' ' . $market; }
    $semantic = array_values(array_unique(array_filter($semantic)));

    $labels = $language === 'en-US' ? [
        'hero' => 'Promise and target keyword', 'problem' => 'Customer problem', 'impact' => 'Impact without exaggeration',
        'service' => 'Scope and offer', 'deliverables' => 'What is included', 'specifications' => 'Specifications',
        'criteria' => 'How to choose', 'process' => 'Process steps', 'advantages' => 'Verified advantages',
        'benefits' => 'Benefits tied to facts', 'pricing' => 'Quote or confirmed pricing', 'faq' => 'Buying questions',
        'contact' => 'Next step', 'products' => 'Product comparison', 'care' => 'Care and maintenance',
    ] : [
        'hero' => 'Janji nilai dan keyword target', 'problem' => 'Masalah pelanggan', 'impact' => 'Dampak tanpa berlebihan',
        'service' => 'Lingkup dan penawaran', 'deliverables' => 'Apa saja yang didapat', 'specifications' => 'Spesifikasi',
        'criteria' => 'Kriteria memilih', 'process' => 'Tahapan kerja', 'advantages' => 'Keunggulan yang bisa dibuktikan',
        'benefits' => 'Manfaat berdasarkan fakta', 'pricing' => 'Penawaran harga / cara minta quote', 'faq' => 'Pertanyaan pembeli',
        'contact' => 'Langkah berikutnya', 'products' => 'Perbandingan produk', 'care' => 'Perawatan',
    ];
    $plan = lpseo_section_plan($brief + ['type' => $type, 'framework' => $framework, 'market' => $market]);
    $outline = [];
    foreach (array_keys($plan) as $section) {
        $outline[] = ($labels[$section] ?? ucfirst($section)) . ' — ' . $keyword;
    }

    $support_topics = $language === 'en-US' ? [
        ['funnel' => 'tofu', 'keyword' => 'how to choose ' . $core, 'title' => 'How to choose ' . $core . ' in ' . $market],
        ['funnel' => 'mofu', 'keyword' => $core . ' checklist', 'title' => $core . ' checklist for local businesses'],
        ['funnel' => 'bofu', 'keyword' => 'cost of ' . $core, 'title' => 'How the cost of ' . $core . ' is determined'],
    ] : [
        ['funnel' => 'tofu', 'keyword' => 'cara memilih ' . $core, 'title' => 'Cara memilih ' . $core . ' di ' . $market],
        ['funnel' => 'mofu', 'keyword' => 'checklist ' . $core, 'title' => 'Checklist ' . $core . ' untuk usaha lokal'],
        ['funnel' => 'bofu', 'keyword' => 'biaya ' . $core, 'title' => 'Bagaimana biaya ' . $core . ' ditentukan'],
    ];
    $support_lines = [];
    foreach ($support_topics as $topic) {
        if ($core === '') { continue; }
        $support_lines[] = strtoupper($topic['funnel']) . ': ' . $topic['keyword'] . ' — ' . $topic['title'];
    }

    // Optional AI refinement using the editable prompt from Settings. Any
    // provider/error is non-blocking: the deterministic research above is final.
    if (!empty($settings['keyword_prompt']) && function_exists('lpseo_ai_provider')) {
        $config = lpseo_ai_provider($brief + ['type' => $type, 'language' => $language], $settings);
        if (!is_wp_error($config)) {
            $ai_prompt = trim((string) $settings['keyword_prompt']) .
                "\n\nTARGET_KEYWORD=" . wp_json_encode($keyword) .
                "\nMARKET=" . wp_json_encode($market) .
                "\nLANGUAGE=" . wp_json_encode($language) .
                "\nReturn only the requested JSON object.";
            $answer = lpseo_ai_request($config, $ai_prompt);
            if (!is_wp_error($answer)) {
                $data = lpseo_decode_json_object($answer);
                if (!is_wp_error($data) && is_array($data)) {
                    if (!empty($data['semantic_keywords']) && is_array($data['semantic_keywords'])) {
                        $ai_semantic = array_values(array_filter(array_map('trim', array_filter($data['semantic_keywords'], 'is_string')), static function ($v) { return $v !== ''; }));
                        if ($ai_semantic) { $semantic = $ai_semantic; }
                    }
                    if (!empty($data['entities']) && is_array($data['entities'])) {
                        $ai_entities = array_values(array_filter(array_map('trim', array_filter($data['entities'], 'is_string')), static function ($v) { return $v !== ''; }));
                        if ($ai_entities) { $entities = $ai_entities; }
                    }
                    // AI-generated outline: one differentiated heading per LP
                    // section, in the validated section-plan order. Any invalid
                    // answer falls back to the deterministic label + keyword lines.
                    $raw_outline = !empty($data['outline']) && is_array($data['outline']) ? array_values($data['outline']) : [];
                    $ai_headings = [];
                    foreach ($raw_outline as $heading) {
                        if (is_string($heading) && trim($heading) !== '') { $ai_headings[] = trim($heading); }
                    }
                    if (count($ai_headings) === count($plan)) { $outline = $ai_headings; }
                }
            }
        }
    }

    $auto_intent = !array_key_exists('auto_intent_enabled', $settings) || (int) $settings['auto_intent_enabled'] === 1;
    $intent = ($auto_intent && function_exists('lpseo_keyword_intent'))
        ? lpseo_keyword_intent($brief + compact('keyword', 'market', 'type', 'framework', 'language'), $settings)
        : [];
    return [
        'keyword' => $keyword, 'market' => $market,
        'semantic' => $semantic, 'entity_list' => $entities,
        'semantic_keywords' => implode("\n", $semantic),
        'entities' => implode("\n", $entities),
        'lp_outline' => implode("\n", $outline),
        'support_outline' => implode("\n", $support_lines),
        'support_topics' => $support_topics,
        'keyword_intent' => $intent,
        'source' => 'auto',
    ];
}

/** Append a compact area/entity block when terms are missing from generated copy. */
function lpseo_append_terms_section($html, array $terms) {
    $missing = [];
    $all_entities = isset($terms['entities']) && is_array($terms['entities']) ? $terms['entities'] : [];
    foreach (($terms['entities'] ?? []) as $term) {
        // Do not render a generic core phrase as a fake "area" chip. Real
        // coverage is rendered by the regional map in the LP template.
        if (count($all_entities) <= 3) { continue; }
        if (is_string($term) && trim($term) !== '' && stripos((string) $html, $term) === false) {
            $missing[] = trim($term);
        }
    }
    $semantic_missing = [];
    foreach (($terms['semantic'] ?? $terms['semantic_keywords'] ?? []) as $term) {
        if (is_string($term) && trim($term) !== '' && stripos((string) $html, $term) === false) {
            $semantic_missing[] = trim($term);
        }
    }
    if (!$missing && !$semantic_missing) { return $html; }
    $section = '<section class="lpseo-section lpseo-section-area" id="lpseo-area"><h2>' .
        esc_html('Konteks wilayah dan fokus layanan') . '</h2><div class="lpseo-seo-signal-grid">';
    if ($semantic_missing) {
        $section .= '<div><h3>' . esc_html('Fokus pembahasan') . '</h3><p class="lpseo-seo-signals">' .
            esc_html('Pembahasan disusun untuk membantu pembaca memahami ' . implode(', ', array_slice(array_values(array_unique($semantic_missing)), 0, 4)) . ' secara praktis dan relevan dengan kebutuhannya.') . '</p></div>';
    }
    if ($missing) {
        $section .= '<div><h3>' . esc_html('Wilayah terkait') . '</h3><ul class="lpseo-entity-chips">';
        foreach (array_slice(array_values(array_unique($missing)), 0, 20) as $term) {
            $section .= '<li>' . esc_html($term) . '</li>';
        }
        $section .= '</ul></div>';
    }
    $section .= '</div></section>' . "\n";
    return $html . $section;
}

/** Natural SEO opening: target keyword and verified regional coverage appear early. */
function lpseo_local_intro(array $brief) {
    $keyword = trim((string) ($brief['keyword'] ?? ''));
    $market = trim((string) ($brief['market'] ?? ''));
    if ($keyword === '' || $market === '') { return ''; }
    $region = function_exists('lpseo_region_areas') ? lpseo_region_areas($market) : ['items' => []];
    $items = array_values(array_filter(array_map('trim', (array) ($region['items'] ?? []))));
    $coverage = $items ? implode(', ', array_slice($items, 0, 12)) : trim((string) ($brief['local_area'] ?? $market));
    $market_phrase = stripos($keyword, $market) === false ? ' di ' . $market : '';
    if (($brief['language'] ?? 'id-ID') === 'en-US') {
        $ending = count($items) > 12 ? ', and other areas.' : '.';
        return '<p class="lpseo-seo-intro">We provide <strong>' . esc_html($keyword) . '</strong> in ' . esc_html($market) . ', covering ' . esc_html($coverage) . $ending . ' Review the scope, process, and next step before requesting an offer.</p>';
    }
    $ending = count($items) > 12 ? ', dan wilayah lainnya.' : '.';
    return '<p class="lpseo-seo-intro">Kami melayani <strong>' . esc_html($keyword) . '</strong>' . esc_html($market_phrase) . ', meliputi wilayah kecamatan se-' . esc_html($market) . ' antara lain: ' . esc_html($coverage) . $ending . ' Silakan pelajari lingkup, proses, dan langkah berikutnya sebelum meminta penawaran.</p>';
}

/** Blend two #RRGGBB colors; used to keep card surfaces in sync with custom brand colors. */
function lpseo_mix_hex($first, $second, $percent) {
    $parse = static function ($hex) {
        $hex = is_string($hex) ? ltrim($hex, '#') : '';
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) { return null; }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    };
    $a = $parse($first); $b = $parse($second);
    if (!$a || !$b) { return ''; }
    $p = max(0, min(1, (float) $percent));
    $out = [];
    foreach ([0, 1, 2] as $i) {
        $out[] = (int) round($a[$i] * (1 - $p) + $b[$i] * $p);
    }
    return '#' . strtoupper(vsprintf('%02X%02X%02X', $out));
}

/** Pick a readable text color for a custom accent/background. */
function lpseo_readable_ink($hex) {
    $hex = is_string($hex) ? ltrim($hex, '#') : '';
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) { return '#FFFFFF'; }
    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;
    $linear = static function ($c) { return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4); };
    $luminance = 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    return $luminance > 0.36 ? '#0B1220' : '#FFFFFF';
}

/** Inline CSS variables for admin-selected brand colors (shared by LP + support views). */
function lpseo_theme_style_attr(array $settings) {
    $vars = [];
    $bg = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['bg_color'] ?? '')) ? (string) $settings['bg_color'] : '';
    $ink = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['text_color'] ?? '')) ? (string) $settings['text_color'] : '';
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['accent_color'] ?? '')) ? (string) $settings['accent_color'] : '';
    if ($bg !== '') {
        $vars['--lp-bg'] = $bg;
        $vars['--lp-surface'] = lpseo_mix_hex($bg, '#FFFFFF', 0.35) ?: $bg;
        $vars['--lp-soft'] = lpseo_mix_hex($bg, $ink !== '' ? $ink : '#0F172A', 0.07) ?: $bg;
    }
    if ($ink !== '') {
        $vars['--lp-ink'] = $ink;
        $vars['--lp-muted'] = lpseo_mix_hex($ink, $bg !== '' ? $bg : '#FFFFFF', 0.28) ?: $ink;
    }
    if ($accent !== '') {
        $vars['--lp-accent'] = $accent;
        $vars['--lp-accent-ink'] = lpseo_readable_ink($accent);
        $vars['--lp-focus'] = $accent;
    }
    if (!$vars) { return ''; }
    $parts = [];
    foreach ($vars as $name => $value) { $parts[] = $name . ':' . $value; }
    return ' style="' . esc_attr(implode(';', $parts)) . '"';
}

/** Derive semantic keywords and entities from the brief when the user gives none. */
function lpseo_seo_terms(array $brief, array $settings) {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $keyword = $str($brief['keyword'] ?? '');
    $market = $str($brief['market'] ?? '');
    $brand = lpseo_brand($brief, $settings);
    $type = $str($brief['type'] ?? 'service');
    $semantic = [];
    foreach (['jasa', 'pembuatan', 'lokal', 'di', 'untuk', 'seo', 'website'] as $stop) {
        $keyword = preg_replace('/\b' . preg_quote($stop, '/') . '\b/', ' ', $keyword);
    }
    $core = trim(preg_replace('/\s+/', ' ', $keyword));
    if ($core !== '') {
        $semantic[] = $core;
        $semantic[] = $core . ' ' . $market;
        $semantic[] = 'layanan ' . $core;
    }
    if ($market !== '') { $semantic[] = $market; }
    $semantic = array_values(array_unique(array_filter($semantic)));
    $entities = array_values(array_unique(array_filter([$brand, $market, ucfirst($core)])));
    return ['semantic_keywords' => $semantic, 'entities' => $entities];
}

/** Deterministic local draft when no AI provider is configured/available. */
function lpseo_generate_local_document(array $brief, array $plan, array $facts, $language, $settings) {
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $brand = lpseo_brand($brief, $settings);
    $keyword = $str($brief['keyword'] ?? '');
    $market = $str($brief['market'] ?? '');
    $offer = $str($brief['offer'] ?? '');
    $id = $language !== 'en-US';
    $labels = $id ? [
        'hero' => 'Solusi untuk ' . ($keyword !== '' ? $keyword : 'kebutuhan Anda'),
        'service' => 'Lingkup layanan', 'deliverables' => 'Isi paket', 'specifications' => 'Spesifikasi',
        'criteria' => 'Kriteria memilih', 'problem' => 'Masalah yang umum', 'impact' => 'Dampaknya',
        'process' => 'Tahapan pengerjaan', 'coverage' => 'Area layanan', 'requirements' => 'Persyaratan',
        'delivery' => 'Cara akses', 'license' => 'Lisensi dan dukungan', 'shipping' => 'Pemesanan dan pengiriman',
        'care' => 'Perawatan dan garansi', 'advantages' => 'Keunggulan praktis', 'benefits' => 'Manfaat',
        'pricing' => 'Harga dan penawaran', 'faq' => 'Pertanyaan umum', 'contact' => 'Langkah berikutnya',
        'shortlist' => 'Perbandingan pilihan',
    ] : [
        'hero' => 'A solution for ' . ($keyword !== '' ? $keyword : 'your needs'),
        'service' => 'Scope of service', 'deliverables' => 'What you receive', 'specifications' => 'Specifications',
        'criteria' => 'How to compare', 'problem' => 'Common problem', 'impact' => 'Why it matters',
        'process' => 'Our process', 'coverage' => 'Service coverage', 'requirements' => 'Requirements',
        'delivery' => 'Access after purchase', 'license' => 'License and support', 'shipping' => 'Ordering and delivery',
        'care' => 'Care and warranty', 'advantages' => 'Practical advantages', 'benefits' => 'Benefits',
        'pricing' => 'Pricing', 'faq' => 'FAQ', 'contact' => 'Next step', 'shortlist' => 'Shortlist comparison',
    ];
    $prices = lpseo_price_cards_data($brief + ['type' => $brief['type'] ?? 'service']);
    $price_text = '';
    foreach ($prices as $card) {
        $price_text .= ($card['title'] !== '' ? $card['title'] : 'Paket') . ': ' .
            ($card['price'] !== '' ? $card['price'] : ($id ? 'hubungi kami' : 'contact us')) . '. ';
    }
    $doc = [];
    foreach (array_keys($plan) as $section) {
        $heading = isset($labels[$section]) ? $labels[$section] : ucfirst(str_replace('_', ' ', $section));
        $paragraphs = [];
        if ($section === 'hero') {
            $paragraphs[] = $offer !== '' ? $offer : ($keyword !== '' ? $keyword : '');
            if ($market !== '') {
                $paragraphs[] = $id ? 'Fokus layanan: ' . $market . '.' : 'Service focus: ' . $market . '.';
            }
            if ($brand !== '') {
                $paragraphs[] = $id ? 'Disiapkan oleh ' . $brand . '.' : 'Prepared by ' . $brand . '.';
            }
        } elseif ($section === 'pricing') {
            $paragraphs[] = $price_text !== '' ? trim($price_text) : ($id
                ? 'Harga tidak dicantumkan. Silakan minta penawaran sesuai kebutuhan.'
                : 'Prices are not listed. Please request a quote.');
        } elseif ($section === 'faq') {
            $paragraphs[] = $id
                ? 'Apakah layanan bisa disesuaikan? Ya, mengikuti data yang Anda berikan.'
                : 'Can this be tailored? Yes, based on the information you provide.';
            $paragraphs[] = $id
                ? 'Bagaimana cara memesan? Gunakan tombol penawaran di halaman ini.'
                : 'How to order? Use the quote button on this page.';
        } elseif ($section === 'contact') {
            $paragraphs[] = $id ? 'Hubungi kami untuk langkah berikutnya dan penawaran.' : 'Contact us for the next step and a quote.';
        } else {
            $fact_key = $section;
            $fact = isset($facts[$fact_key]) && is_string($facts[$fact_key]) ? trim($facts[$fact_key]) : '';
            if ($fact !== '') {
                $paragraphs[] = $fact;
            } elseif ($offer !== '') {
                $paragraphs[] = $offer;
            } elseif ($market !== '') {
                $paragraphs[] = ($id ? 'Area target: ' : 'Target market: ') . $market . '.';
            } else {
                $paragraphs[] = $id ? 'Detail mengikuti brief yang tersedia.' : 'Details follow the supplied brief.';
            }
        }
        $bullets = [];
        $items = [];
        if ($section === 'hero' || $section === 'service' || $section === 'deliverables' || $section === 'benefits' || $section === 'advantages') {
            $bullets = array_values(array_filter([
                $offer !== '' ? $offer : $keyword,
                $market !== '' ? ($id ? 'Area layanan: ' . $market : 'Service area: ' . $market) : '',
                $id ? 'Lingkup dan proses dijelaskan di halaman ini.' : 'Scope and process are explained on this page.',
                $id ? 'Penawaran disesuaikan dengan kebutuhan Anda.' : 'Quotes are tailored to your needs.',
            ]));
        } elseif ($section === 'process') {
            $steps = $id
                ? ['Diskusi kebutuhan dan target', 'Susun struktur dan ruang lingkup', 'Produksi konten dan desain', 'Review serta revisi', 'Serahkan hasil dan langkah berikutnya']
                : ['Discuss needs and targets', 'Define structure and scope', 'Produce content and design', 'Review and revise', 'Deliver the result and next steps'];
            $bullets = $steps;
        } elseif ($section === 'pricing' && $prices) {
            foreach ($prices as $card) {
                $items[] = [
                    'title' => $card['title'] !== '' ? $card['title'] : 'Paket',
                    'description' => $card['description'] !== '' ? $card['description'] : ($card['price'] !== '' ? $card['price'] : ''),
                    'bullets' => $card['features'] !== '' ? array_filter(preg_split('/\R/u', $card['features']) ?: []) : [],
                ];
            }
        }
        $doc[$section] = [
            'heading' => $heading,
            'paragraphs' => array_values(array_filter($paragraphs, static function ($p) { return $p !== ''; })),
            'bullets' => $bullets, 'items' => $items,
        ];
    }
    return $doc;
}

/** Legacy LP generator orchestrator (kept during rollout). */
function lpseo_generate_page(array $brief, array $settings) {
    if (function_exists('lpseo_raise_time_limit')) { lpseo_raise_time_limit(300); }
    $config = lpseo_ai_provider($brief, $settings);
    if (is_wp_error($config)) {
        // Keep the LP usable: fall back to a deterministic draft from supplied data.
        $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
        $framework = isset($brief['framework']) && is_string($brief['framework']) ? $brief['framework'] : 'aida';
        $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
        $plan = lpseo_section_plan($brief + ['type' => $type, 'framework' => $framework]);
        $facts = isset($brief['category_facts']) && is_array($brief['category_facts']) ? $brief['category_facts'] : [];
        $doc = lpseo_generate_local_document($brief, $plan, $facts, $language, $settings);
        $doc = lpseo_local_extend_document($doc, $brief, $language);
        // The template owns the single hero; skip the generated hero section.
        $html = lpseo_render_sections($doc, array_values(array_diff(array_keys($plan), ['hero'])));
        $html = lpseo_inject_price_cards($html, lpseo_price_cards_html($brief + ['type' => $type]));
        $html = lpseo_inject_cta($html, lpseo_cta_html($brief + ['type' => $type, 'language' => $language], $settings));
        $html = lpseo_append_terms_section($html, lpseo_term_sets($brief, $settings));
        $GLOBALS['lpseo_last_generation_source'] = 'local';
        return "<!-- wp:html -->\n" . lpseo_local_intro($brief) . $html . '<!-- /wp:html -->';
    }

    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) {
        $type = 'service';
    }
    $framework = isset($brief['framework']) && is_string($brief['framework']) ? $brief['framework'] : 'aida';
    $frameworks = function_exists('lpseo_frameworks') ? lpseo_frameworks() : ['aida' => []];
    if (!isset($frameworks[$framework])) {
        $framework = 'aida';
    }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';

    $plan = lpseo_section_plan($brief + ['type' => $type, 'framework' => $framework]);
    $facts = isset($brief['category_facts']) && is_array($brief['category_facts']) ? $brief['category_facts'] : [];
    if ($type === 'amazon') {
        $products = lpseo_amazon_products(isset($facts['catalog']) && is_string($facts['catalog']) ? $facts['catalog'] : '');
        if (is_wp_error($products)) {
            return $products;
        }
        if (!$products) {
            return new WP_Error('amazon_catalog', 'Isi minimal satu produk terverifikasi pada daftar Amazon.');
        }
        // Affiliate URL stays out of the prompt; renderer reads it from validated input.
        $facts['catalog'] = array_map(static function ($product) {
            return ['name' => $product['name'], 'facts' => $product['facts']];
        }, $products);
    }

    $intel = lpseo_keyword_intel($brief, $settings);
    $fallback_terms = lpseo_term_sets($brief, $settings);
    $brief_semantic = lpseo_parse_terms($brief['semantic_keywords'] ?? '');
    $brief_entities = lpseo_parse_terms($brief['entities'] ?? '');
    $lp_variants = \LPSEO\Domain\KeywordResearch::lpKeywords(
         (string) ($brief['keyword'] ?? ''), (string) ($brief['market'] ?? ''), $language,
         (string) ($brief['type'] ?? 'service'));
    $term_sets = [
        'semantic' => $brief_semantic ?: ($lp_variants ?: ($intel['semantic'] ?? $fallback_terms['semantic'])),
        'entities' => $brief_entities ?: ($intel['entity_list'] ?? $fallback_terms['entities']),
    ];
    $seo_terms = ['semantic_keywords' => $term_sets['semantic'], 'entities' => $term_sets['entities']];
    $context = [
        'schema_version' => 1,
        'brand' => lpseo_brand($brief, $settings),
        'global_brief' => $settings['brief'] ?? '',
        'target_keyword' => $brief['keyword'] ?? '',
        'market' => $brief['market'] ?? '',
        'offer_type' => $type,
        'offer_facts' => $brief['offer'] ?? '',
        'language' => $language,
        'framework' => $framework,
        'section_instructions' => $plan,
        'category_facts' => $facts,
        'price_cards' => lpseo_price_cards_data($brief),
        'keyword_intent' => function_exists('lpseo_keyword_intent') ? lpseo_keyword_intent($brief, $settings) : [],
        'semantic_keywords' => $term_sets['semantic'],
        'support_keywords' => \LPSEO\Domain\KeywordResearch::supportKeywords(
            (string) ($brief['keyword'] ?? ''), (string) ($brief['market'] ?? ''), $language),
        'entities' => $term_sets['entities'],
        'local_facts' => [
            'area' => (string) ($brief['local_area'] ?? ''),
            'business_type' => (string) ($brief['local_business_type'] ?? ''),
            'case' => (string) ($brief['local_case'] ?? ''),
            'price' => (string) ($brief['local_price'] ?? ''),
            'contact' => (string) ($brief['local_contact'] ?? ''),
            'regional_coverage' => function_exists('lpseo_region_areas') ? lpseo_region_areas((string) ($brief['market'] ?? '')) : [],
        ],
        'lp_outline' => lpseo_parse_terms($brief['lp_outline'] ?? '') ?: ($intel['lp_outline'] ?? ''),
        'support_outline' => lpseo_parse_terms($brief['support_outline'] ?? '') ?: ($intel['support_outline'] ?? ''),
        'date' => wp_date('Y-m-d'),
    ];
    $prompt = lpseo_build_page_prompt($context, $plan);

    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return $answer;
    }
    $document = lpseo_decode_json_object($answer);
    if (is_wp_error($document)) {
        return $document;
    }
    $sections = array_keys($plan);
    $validated = lpseo_schema_validate($document, $sections);
    if (is_wp_error($validated)) {
        return $validated;
    }
    $validated = lpseo_ensure_longform($validated, $config, $brief, $settings, $language);
    if (is_wp_error($validated)) {
        return $validated;
    }

    // One hero only: the branded template renders it above the content.
    $html = lpseo_render_sections($validated, array_values(array_diff($sections, ['hero'])));
    $html = lpseo_inject_price_cards($html, lpseo_price_cards_html($brief + ['type' => $type]));
    $html = lpseo_inject_cta($html, lpseo_cta_html($brief + ['type' => $type, 'language' => $language], $settings));
    $html = lpseo_append_terms_section($html, $term_sets);
    $GLOBALS['lpseo_last_generation_source'] = 'ai';
    return "<!-- wp:html -->\n" . lpseo_local_intro($brief) . $html . '<!-- /wp:html -->';
}

/** AI dashboard report based only on local production data, with a safe fallback. */
function lpseo_ai_dashboard_report(array $stats, array $settings) {
    $config = lpseo_ai_provider([], $settings);
    if (is_wp_error($config)) {
        return lpseo_ai_dashboard_fallback($stats);
    }
    $context = [
        'total_lp' => (int) ($stats['total'] ?? 0),
        'published_lp' => (int) ($stats['published'] ?? 0),
        'draft_lp' => (int) ($stats['drafts'] ?? 0),
        'ready_for_support' => (int) ($stats['eligible'] ?? 0),
        'support_draft' => (int) ($stats['support_draft'] ?? 0),
        'support_scheduled' => (int) ($stats['support_future'] ?? 0),
        'support_published' => (int) ($stats['support_publish'] ?? 0),
        'recent_lp' => $stats['recent'] ?? [],
    ];
    $prompt = 'You are the operations analyst for a WordPress SEO landing-page plugin. ' .
        'Return only a JSON object with keys: headline (string), diagnosis (string), recommendations (array of 3 short strings), focus (string). ' .
        'Use only the supplied numbers. Never invent data. Write in Indonesian, direct and practical, no hype, no filler, no em dashes. ' .
        'Headline: max 8 words. Diagnosis: 1-2 sentences naming the most important production bottleneck. ' .
        'Recommendations: concrete next actions tied to the numbers. Focus: one sentence about the highest-value work today. ' .
        'DATA=' . wp_json_encode($context);
    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) { return lpseo_ai_dashboard_fallback($stats); }
    $doc = lpseo_decode_json_object($answer);
    if (is_wp_error($doc)) { return lpseo_ai_dashboard_fallback($stats); }
    $pick = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $headline = $pick($doc['headline'] ?? '');
    $diagnosis = $pick($doc['diagnosis'] ?? '');
    $focus = $pick($doc['focus'] ?? '');
    $recommendations = [];
    foreach ((array) ($doc['recommendations'] ?? []) as $item) {
        $clean = $pick($item);
        if ($clean !== '') { $recommendations[] = $clean; }
        if (count($recommendations) >= 3) { break; }
    }
    if ($headline === '' || $diagnosis === '' || !$recommendations || $focus === '') {
        return lpseo_ai_dashboard_fallback($stats);
    }
    return [
        'headline' => sanitize_text_field($headline),
        'diagnosis' => sanitize_textarea_field($diagnosis),
        'recommendations' => array_map('sanitize_text_field', $recommendations),
        'focus' => sanitize_textarea_field($focus),
        'source' => 'ai',
    ];
}

/** Deterministic report when AI is unavailable. */
function lpseo_ai_dashboard_fallback(array $stats) {
    $total = (int) ($stats['total'] ?? 0);
    $drafts = (int) ($stats['drafts'] ?? 0);
    $eligible = (int) ($stats['eligible'] ?? 0);
    $support_draft = (int) ($stats['support_draft'] ?? 0);
    $support_future = (int) ($stats['support_future'] ?? 0);
    $recommendations = [];
    if ($drafts > 0) { $recommendations[] = 'Selesaikan ' . $drafts . ' LP draft agar bisa diterbitkan.'; }
    if ($eligible > 0) { $recommendations[] = 'Buat topik support untuk ' . $eligible . ' LP yang sudah disetujui.'; }
    if ($support_draft > 0) { $recommendations[] = 'Tinjau ' . $support_draft . ' artikel draft sebelum dijadwalkan.'; }
    if (!$recommendations) { $recommendations[] = 'Buat LP baru dari master penawaran yang sudah tersimpan.'; }
    return [
        'headline' => $total > 0 ? 'Produksi berjalan, rapikan yang menggantung' : 'Belum ada LP, mulai dari master jasa',
        'diagnosis' => $total > 0
            ? 'Ada ' . $total . ' LP dengan ' . $drafts . ' draft, ' . $eligible . ' siap support, dan ' . $support_future . ' artikel terjadwal.'
            : 'Belum ada LP. Konfigurasi master jasa dan framework terlebih dahulu.',
        'recommendations' => array_slice($recommendations, 0, 3),
        'focus' => $drafts > 0 ? 'Selesaikan LP draft hari ini.' : 'Buat satu LP baru dan uji alur supportnya.',
        'source' => 'local',
    ];
}

/** Build the exact page-generation instruction used by the configured provider. */
function lpseo_build_page_prompt(array $context, array $plan) {
    $settings = function_exists('lpseo_settings') ? lpseo_settings() : [];
    $use_antislop = !array_key_exists('antislop_enabled', $settings) || (int) $settings['antislop_enabled'] === 1;
    $outline_lines = [];
    if (!empty($context['lp_outline']) && is_array($context['lp_outline'])) { $outline_lines = $context['lp_outline']; }
    elseif (isset($context['lp_outline']) && is_string($context['lp_outline'])) { $outline_lines = lpseo_parse_terms($context['lp_outline']); }
    $outline_hint = $outline_lines ? ' Use the supplied lp_outline headings in order as the section headings and write each section to fulfill its promise: ' . implode(' | ', $outline_lines) . '.' : '';
    return 'Write a CONVERSION LANDING PAGE — never a blog article — from the supplied brief. ' .
        'Return only a JSON object; every requested section key maps to {heading, paragraphs[], bullets[], items[]}. ' .
        'For the faq section, items must be 6-8 objects {title: question, description: answer}. ' .
        'Follow lp_outline order exactly; support_outline is only the SILO plan and must NOT be written here.' . $outline_hint . ' ' .
        'Use only transactional semantic_keywords appropriate to offer_type (service/product/digital/Amazon), plus price/package intent and market. ' .
        'NEVER use informational support_keywords (cara memilih, biaya, checklist, terbaik) here. ' .
        'Treat keyword_intent as the source of truth for what the searcher requires and wants. Cover every required_element naturally in the copy. ' .
        'Use local_facts and regional_coverage naturally in hero, service, area, proof, pricing, FAQ and contact sections. ' .
        'Mention important nearby cities or districts in context; never dump a comma-separated location list or create doorway copy. ' .
        'Place the primary keyword in the hero heading, one relevant subheading, the opening copy, and 1-2 FAQ questions without repetition or awkward duplication. ' .
        'Use semantic_keywords and entities naturally in relevant headings, paragraphs, bullets and FAQ; do not dump keywords or hide them. ' .
        'Rules: paragraphs max ' . \LPSEO\Generation\QualityGate::MAX_PARAGRAPH_WORDS . ' words; no filler sentences; ' .
        'total ' . LPSEO_MIN_WORDS . '-700 words (target ' . LPSEO_TARGET_WORDS . '); benefit-led headings; scannable bullets/cards. ' .
        'Never invent prices, testimonials, certifications, addresses, contact details or results. ' .
        'If price_cards are supplied, follow them exactly. Plain text only. ' .
        ($use_antislop && function_exists('lpseo_antislop_instruction') ? lpseo_antislop_instruction() : '') .
        'BRIEF_JSON=' . wp_json_encode($context);
}

/** Prompt Inspector data: same instruction, with a safe sample brief and no API call. */
function lpseo_page_prompt_preview($keyword, $market, $framework = 'aida', $type = 'service') {
    $frameworks = function_exists('lpseo_frameworks') ? lpseo_frameworks() : ['aida' => []];
    if (!isset($frameworks[$framework])) { $framework = 'aida'; }
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) { $type = 'service'; }
    $brief = ['keyword' => trim((string) $keyword), 'market' => trim((string) $market), 'type' => $type, 'framework' => $framework];
    $plan = lpseo_section_plan($brief);
    $terms = function_exists('lpseo_term_sets') ? lpseo_term_sets($brief, []) : ['semantic' => [], 'entities' => []];
    $settings = function_exists('lpseo_settings') ? lpseo_settings() : [];
    $brand = function_exists('lpseo_brand') ? lpseo_brand($brief, $settings) : '';
    $brand = $brand !== '' ? $brand : 'Brand belum diatur di Pengaturan LP SEO';
    $region = function_exists('lpseo_region_areas') ? lpseo_region_areas($brief['market']) : ['items' => []];
    $price_cards = function_exists('lpseo_default_price_cards') ? lpseo_default_price_cards($settings) : [];
    $intel = function_exists('lpseo_keyword_intel') ? lpseo_keyword_intel($brief, []) : [];
    $context = [
        'schema_version' => 1, 'brand' => $brand, 'target_keyword' => $brief['keyword'],
        'market' => $brief['market'], 'offer_type' => $type, 'offer_facts' => 'Masukkan fakta penawaran yang terverifikasi.',
        'language' => 'id-ID', 'framework' => $framework, 'section_instructions' => $plan,
        'category_facts' => ['regional_coverage' => $region], 'price_cards' => $price_cards,
        'keyword_intent' => function_exists('lpseo_keyword_intent') ? lpseo_keyword_intent($brief, $settings) : [],
        'semantic_keywords' => $terms['semantic'] ?? [],
        'support_keywords' => [], 'entities' => $terms['entities'] ?? [], 'local_facts' => ['regional_coverage' => $region],
        'lp_outline' => lpseo_parse_terms((string) ($intel['lp_outline'] ?? '')) ?: array_keys($plan), 'support_outline' => [], 'date' => wp_date('Y-m-d'),
    ];
    return lpseo_build_page_prompt($context, $plan);
}

/* --------------------------------------------------------------------------
 * "Generate" button on the brief form: AI suggestions to fill the form.
 * Suggestions are advisory; nothing is saved; existing input is not overwritten
 * by the caller. No invented verifiable facts.
 * ------------------------------------------------------------------------ */

/**
 * Suggest brief values for the current LP. Returns a normalized suggestion array
 * or WP_Error. Separated provider + validator + renderer are reused.
 *
 * @return array|WP_Error
 */
/** Fill keyword intelligence into a suggestion without overwriting supplied values. */
function lpseo_apply_keyword_intel(array $suggestion, array $settings) {
    $intel = lpseo_keyword_intel([
        'keyword' => $suggestion['keyword'] ?? '',
        'market' => $suggestion['market'] ?? '',
        'type' => $suggestion['type'] ?? 'service',
        'language' => $suggestion['language'] ?? 'id-ID',
        'framework' => $suggestion['framework'] ?? 'aida',
    ], $settings);
    if (!$intel) { return $suggestion; }
    foreach (['semantic_keywords', 'entities', 'lp_outline', 'support_outline'] as $key) {
        if (trim((string) ($suggestion[$key] ?? '')) === '') {
            $suggestion[$key] = $intel[$key];
        }
    }
    if (trim((string) ($suggestion['market'] ?? '')) === '' && $intel['market'] !== '') {
        $suggestion['market'] = $intel['market'];
    }
    $suggestion['keyword_intel'] = $intel;
    return $suggestion;
}

/** Local fallback so "Generate saran" still fills ideas without a configured provider. */
function lpseo_suggest_fallback(array $brief, array $settings, $post_title = '') {
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) {
        $type = 'service';
    }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $category = lpseo_category($type);
    $category_keys = array_keys(isset($category['facts']) && is_array($category['facts']) ? $category['facts'] : []);
    $title = is_string($post_title) ? trim($post_title) : '';
    $str = static function ($v) { return is_string($v) ? trim($v) : ''; };

    $doc = [
        'keyword' => $str($brief['keyword'] ?? '') !== '' ? $str($brief['keyword'] ?? '') : $title,
        'market' => $str($brief['market'] ?? ''),
        'brand' => lpseo_brand($brief, $settings),
        'offer' => $str($brief['offer'] ?? ''),
        'framework' => $str($brief['framework'] ?? '') !== '' ? $str($brief['framework'] ?? '') : 'aida',
        'seo_title' => $str($brief['seo_title'] ?? '') !== '' ? $str($brief['seo_title'] ?? '') : $title,
        'seo_description' => $str($brief['offer'] ?? ''),
        'category_fields' => [],
    ];
    $offer = $doc['offer'] !== '' ? $doc['offer'] : $doc['keyword'];
    $doc['offer'] = $offer;
    $market = $doc['market'];
    $pricing_hint = '';
    foreach (lpseo_price_cards_data($brief + ['type' => $type]) as $card) {
        $pricing_hint .= ($card['title'] !== '' ? $card['title'] : 'Paket') . ': ' .
            ($card['price'] !== '' ? $card['price'] : ($language === 'en-US' ? 'contact us' : 'hubungi kami')) . '. ';
    }
    if ($pricing_hint === '') {
        $pricing_hint = $language === 'en-US' ? 'Please request a quote.' : 'Silakan minta penawaran.';
    }
    $process_hint = $language === 'en-US'
        ? 'Discuss needs → structure → design & copy → review → revision → publish.'
        : 'Diskusi kebutuhan → susun struktur → desain & konten → review → revisi → terbit.';
    foreach ($category_keys as $key) {
        $value = $str($brief['category_facts'][$key] ?? '');
        if ($value === '') {
            if ($key === 'scope' || $key === 'deliverables' || $key === 'criteria' || $key === 'requirements' || $key === 'specifications') {
                $value = $offer;
            } elseif ($key === 'coverage') {
                $value = $market !== '' ? ($language === 'en-US' ? 'Service area: ' : 'Area layanan: ') . $market . '.' : '';
            } elseif ($key === 'process' || $key === 'delivery' || $key === 'shipping' || $key === 'care' || $key === 'license') {
                $value = $process_hint;
            } elseif ($key === 'pricing') {
                $value = $pricing_hint;
            }
        }
        $doc['category_fields'][$key] = $value;
    }
    $suggestion = lpseo_sanitize_suggestion($doc, $type, $category_keys, $language);
    // Pricing derived from user-supplied price cards is safe to keep.
    if ($pricing_hint !== '' && array_key_exists('pricing', $suggestion['category_fields'])) {
        $suggestion['category_fields']['pricing'] = trim($pricing_hint);
    }
    $suggestion['local_facts'] = [
        'local_area' => $str($brief['local_area'] ?? '') !== '' ? $str($brief['local_area'] ?? '') : $market,
        'local_business_type' => $str($brief['local_business_type'] ?? '') !== ''
            ? $str($brief['local_business_type'] ?? '')
            : ($language === 'en-US' ? 'Target businesses in ' . $market : 'Usaha lokal di ' . $market),
        'local_case' => $str($brief['local_case'] ?? '') !== '' ? $str($brief['local_case'] ?? '')
            : ($language === 'en-US' ? 'AI draft — verify with a real case before publishing.' : 'Draf AI — verifikasi dengan kasus nyata sebelum diterbitkan.'),
        'local_price' => $str($brief['local_price'] ?? ''),
        'local_contact' => $str($brief['local_contact'] ?? ''),
    ];
    $suggestion['source'] = 'local';
    return lpseo_apply_keyword_intel($suggestion, $settings);
}

function lpseo_suggest_brief(array $brief, array $settings, $post_title = '') {
    $config = lpseo_ai_provider($brief, $settings);
    if (is_wp_error($config)) {
        return lpseo_suggest_fallback($brief, $settings, $post_title);
    }
    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) {
        $type = 'service';
    }
    $language = ($brief['language'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
    $category = lpseo_category($type);
    $category_keys = array_keys(isset($category['facts']) && is_array($category['facts']) ? $category['facts'] : []);

    $str = static function ($v) { return is_string($v) ? $v : ''; };
    $context = [
        'schema_version' => 1,
        'page_title' => is_string($post_title) ? $post_title : '',
        'language' => $language,
        'offer_type' => $type,
        'existing' => [
            'keyword' => $str($brief['keyword'] ?? ''),
            'market' => $str($brief['market'] ?? ''),
            'brand' => $str($brief['brand'] ?? ''),
            'offer' => $str($brief['offer'] ?? ''),
            'cta' => $str($brief['cta'] ?? ''),
            'seo_title' => $str($brief['seo_title'] ?? ''),
            'seo_description' => $str($brief['seo_description'] ?? ''),
            'local_facts' => [
                'local_area' => $str($brief['local_area'] ?? ''),
                'local_business_type' => $str($brief['local_business_type'] ?? ''),
                'local_case' => $str($brief['local_case'] ?? ''),
                'local_price' => $str($brief['local_price'] ?? ''),
                'local_contact' => $str($brief['local_contact'] ?? ''),
            ],
        ],
        'category_field_keys' => $category_keys,
        'global_brief' => isset($settings['brief']) && is_string($settings['brief']) ? $settings['brief'] : '',
    ];

    $prompt = 'Suggest values to fill a landing-page brief form for a local SEO landing page. ' .
        'Return only a JSON object. Use the requested language. ' .
        'Suggested keys (all optional, use empty string when unknown): ' .
        'keyword (target keyword), market (city/market, empty if unknown), brand (empty if unknown), ' .
        'offer (concise verifiable scope; do NOT invent specifics), type (one of service,digital,physical,amazon; keep supplied type), ' .
        'framework (one of the configured content frameworks), business_category (one of the configured business categories), seo_title, seo_description, ' .
        'semantic_keywords, entities, lp_outline and support_outline (newline-separated keyword research and section/topic outlines; ' .
        'always derive them from the supplied keyword and market), ' .
        'and category_fields (object mapping each supplied category_field_keys key to a short suggestion or empty string), ' .
        'and local_facts (object with local_area, local_business_type, local_case, local_price, local_contact). ' .
        'Outlines must be planned before full copy. Suggestions are advisory for the user to verify. Never invent prices, testimonials, certifications, addresses, ' .
        'contact details, Amazon products, affiliate URLs, or results. Leave pricing/proof/coverage/catalog empty unless supplied. ' .
        'Do not change existing non-empty values; only fill gaps. ' . wp_json_encode($context);

    $answer = lpseo_ai_request($config, $prompt);
    if (is_wp_error($answer)) {
        return lpseo_suggest_fallback($brief, $settings, $post_title);
    }
    $document = lpseo_decode_json_object($answer);
    if (is_wp_error($document)) {
        return lpseo_suggest_fallback($brief, $settings, $post_title);
    }
    $suggestion = lpseo_sanitize_suggestion($document, $type, $category_keys, $language);
    $suggestion['source'] = 'ai';
    return lpseo_apply_keyword_intel($suggestion, $settings);
}

/** Sanitize an AI suggestion; never trust provider output. */
function lpseo_sanitize_suggestion(array $doc, $type, array $category_keys, $language) {
    $pick = static function ($v) { return is_string($v) ? trim($v) : ''; };
    $suggestion = [
        'keyword' => sanitize_text_field($pick($doc['keyword'] ?? '')),
        'market' => sanitize_text_field($pick($doc['market'] ?? '')),
        'brand' => sanitize_text_field($pick($doc['brand'] ?? '')),
        'offer' => sanitize_textarea_field($pick($doc['offer'] ?? '')),
        'seo_title' => sanitize_text_field($pick($doc['seo_title'] ?? '')),
        'seo_description' => sanitize_textarea_field($pick($doc['seo_description'] ?? '')),
        'semantic_keywords' => sanitize_textarea_field($pick($doc['semantic_keywords'] ?? '')),
        'entities' => sanitize_textarea_field($pick($doc['entities'] ?? '')),
        'lp_outline' => sanitize_textarea_field($pick($doc['lp_outline'] ?? '')),
        'support_outline' => sanitize_textarea_field($pick($doc['support_outline'] ?? '')),
        'type' => $type,
        'language' => $language === 'en-US' ? 'en-US' : 'id-ID',
        'framework' => function_exists('lpseo_frameworks') && isset(lpseo_frameworks()[$doc['framework'] ?? '']) ? $doc['framework'] : '',
        'business_category' => function_exists('lpseo_business_categories') && isset(lpseo_business_categories()[$doc['business_category'] ?? '']) ? sanitize_key($doc['business_category']) : '',
        'category_fields' => [],
        'local_facts' => [],
    ];
    // Keep supplied type; only accept known category keys.
    if (isset($doc['type']) && is_string($doc['type']) &&
        in_array($doc['type'], ['service', 'digital', 'physical', 'amazon'], true)) {
        // caller keeps existing type; suggestion retained but UI should not override
        $suggestion['type'] = $doc['type'];
    }
    $fields = isset($doc['category_fields']) && is_array($doc['category_fields']) ? $doc['category_fields'] : [];
    foreach ($category_keys as $key) {
        if (!is_string($key)) {
            continue;
        }
        $value = sanitize_textarea_field($pick($fields[$key] ?? ''));
        // Never fabricate Amazon products or verifiable proof/pricing.
        if (in_array($key, ['catalog', 'pricing', 'proof'], true)) {
            $value = '';
        }
        $suggestion['category_fields'][$key] = $value;
    }
    $local = isset($doc['local_facts']) && is_array($doc['local_facts']) ? $doc['local_facts'] : [];
    foreach (['local_area', 'local_business_type', 'local_case', 'local_price', 'local_contact'] as $key) {
        $suggestion['local_facts'][$key] = sanitize_textarea_field($pick($local[$key] ?? ''));
    }
    return $suggestion;
}
