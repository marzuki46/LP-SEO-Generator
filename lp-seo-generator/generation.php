<?php
defined('ABSPATH') || exit;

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
        'headers' => ['Authorization' => 'Bearer ' . $config['key'], 'Content-Type' => 'application/json'],
        'body' => [
            'model' => $config['model'],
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
    $response = wp_safe_remote_post($request['url'], [
        'headers' => $request['headers'],
        'body' => wp_json_encode($request['body']),
        'timeout' => 45,
        'redirection' => 0,
        'limit_response_size' => 1024 * 1024,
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
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($config['provider'] === 'gemini') {
        // Gemini can split output across several parts; concatenate text parts.
        $parts = $data['candidates'][0]['content']['parts'] ?? null;
        $answer = '';
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (isset($part['text']) && is_string($part['text'])) {
                    $answer .= $part['text'];
                }
            }
        }
    } else {
        $answer = $data['choices'][0]['message']['content'] ?? '';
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
        if (!is_array($paragraphs) || !$paragraphs) {
            return new WP_Error('format', 'Isi bagian ' . $section . ' tidak valid.');
        }
        $body = [];
        foreach ($paragraphs as $paragraph) {
            if (!is_string($paragraph) || trim($paragraph) === '') {
                return new WP_Error('format', 'Isi bagian ' . $section . ' tidak valid.');
            }
            $body[] = trim($paragraph);
        }
        $clean[$section] = ['heading' => trim($heading), 'paragraphs' => $body];
    }
    return $clean;
}

/** Render validated sections to safe HTML. AI text is escaped; structure is fixed. */
function lpseo_render_sections(array $validated, array $sections) {
    $html = '';
    foreach ($sections as $section) {
        $heading = $validated[$section]['heading'];
        $paragraphs = $validated[$section]['paragraphs'];
        $html .= '<section class="lpseo-section" id="lpseo-' . esc_attr($section) . '"><h2>' . esc_html($heading) . '</h2>';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . esc_html($paragraph) . '</p>';
        }
        $html .= "</section>\n";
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
    return '<p class="lpseo-cta-wrap"><a class="lpseo-cta"' . $rel . ' href="' . esc_url($cta) . '">' . esc_html($label) . '</a></p>';
}

/** Price card data (1-4) supplied by the user; prices are never invented. */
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

/**
 * Legacy LP generator orchestrator (kept during rollout).
 *
 * @return string|WP_Error
 */
function lpseo_generate_page(array $brief, array $settings) {
    $config = lpseo_ai_provider($brief, $settings);
    if (is_wp_error($config)) {
        return $config;
    }

    $type = isset($brief['type']) && is_string($brief['type']) ? $brief['type'] : 'service';
    if (!in_array($type, ['service', 'digital', 'physical', 'amazon'], true)) {
        $type = 'service';
    }
    $framework = isset($brief['framework']) && is_string($brief['framework']) ? $brief['framework'] : 'aida';
    if (!in_array($framework, ['aida', 'pas', 'fab'], true)) {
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
        'date' => wp_date('Y-m-d'),
    ];
    $prompt = 'Write one landing page for the supplied brief. Return only a JSON object with ' .
        'each requested section key mapped to an object containing heading (string) and paragraphs (array of strings). ' .
        'Use the requested framework, language and natural semantic variations. Write locally relevant copy only ' .
        'where the supplied facts support it. Never invent prices, testimonials, certifications, addresses, ' .
        'contact details, Amazon products, or results. Omit unsupported specifics and use a quote request ' .
        'when prices are unavailable. If price_cards are supplied, write the pricing section around exactly those ' .
        'packages; never change or add a price. Use plain text in all fields. ' . wp_json_encode($context);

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

    $html = lpseo_render_sections($validated, $sections);
    $html = lpseo_inject_price_cards($html, lpseo_price_cards_html($brief + ['type' => $type]));
    $html = lpseo_inject_cta($html, lpseo_cta_html($brief + ['type' => $type, 'language' => $language], $settings));
    return "<!-- wp:html -->\n" . $html . '<!-- /wp:html -->';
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
    foreach ($category_keys as $key) {
        $doc['category_fields'][$key] = in_array($key, ['pricing', 'proof', 'catalog'], true)
            ? '' : $str($brief['category_facts'][$key] ?? '');
    }
    $suggestion = lpseo_sanitize_suggestion($doc, $type, $category_keys, $language);
    $suggestion['source'] = 'local';
    return $suggestion;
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
        ],
        'category_field_keys' => $category_keys,
        'global_brief' => isset($settings['brief']) && is_string($settings['brief']) ? $settings['brief'] : '',
    ];

    $prompt = 'Suggest values to fill a landing-page brief form for a local SEO landing page. ' .
        'Return only a JSON object. Use the requested language. ' .
        'Suggested keys (all optional, use empty string when unknown): ' .
        'keyword (target keyword), market (city/market, empty if unknown), brand (empty if unknown), ' .
        'offer (concise verifiable scope; do NOT invent specifics), type (one of service,digital,physical,amazon; keep supplied type), ' .
        'framework (one of aida,pas,fab), seo_title, seo_description, ' .
        'and category_fields (object mapping each supplied category_field_keys key to a short suggestion or empty string). ' .
        'Suggestions are advisory for the user to verify. Never invent prices, testimonials, certifications, addresses, ' .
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
    return $suggestion;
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
        'type' => $type,
        'language' => $language === 'en-US' ? 'en-US' : 'id-ID',
        'framework' => in_array($doc['framework'] ?? '', ['aida', 'pas', 'fab'], true) ? $doc['framework'] : '',
        'category_fields' => [],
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
    return $suggestion;
}
