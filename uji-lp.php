<?php
// Contract tests with WordPress API substitutes. Run: php uji-lp.php
define('ABSPATH', __DIR__);
class WP_Error {
    public $code;
    public function __construct($code, $message) { $this->code = $code; }
}
function add_filter(...$args) {}
function register_activation_hook(...$args) {}
function add_action(...$args) {}
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function wp_http_validate_url($url) { return $url; }
function wp_date($format) { return gmdate($format); }
function wp_json_encode($value) { return json_encode($value, JSON_THROW_ON_ERROR); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code($response) { return $response['status']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html__($text, $domain = 'default') { return esc_html($text); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function get_post($id) { return $GLOBALS['page']; }
function get_post_status($id) { return get_post($id)->post_status; }
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$key] = $value; return true; }
function get_current_user_id() { return 1; }
function get_option($key, $default) { return $GLOBALS['option'][$key] ?? []; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function wp_trim_words($text, $num_words = 55, $more = null) { return $text; }
function sanitize_text_field($value) { return trim((string) $value); }
function esc_url_raw($value, $protocols = null) { return (string) $value; }
function wp_kses_post($value) { return (string) $value; }
function sanitize_textarea_field($value) { return trim((string) $value); }
function get_post_field($field, $id) { return ''; }
function get_post_thumbnail_id($id) { return 0; }
function sanitize_title($value) { return strtolower(str_replace(' ', '-', $value)); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string) $value)); }
function sanitize_email($value) { $v = trim((string) $value); return strpos($v, '@') !== false ? strtolower($v) : ''; }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : false; }
function absint($value) { return abs((int) $value); }
function wp_slash($value) { return $value; }
function wp_hash($value) { return md5((string) $value); }
function wp_create_nonce($action) { return 'nonce'; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'nonce' ? 1 : false; }
function wp_nonce_field($action) { return '<input type="hidden" name="_wpnonce" value="nonce">'; }
function check_admin_referer($action) { return true; }
function wp_safe_redirect($url) { $GLOBALS['redirect'] = $url; }
function wp_enqueue_script(...$args) {}
function register_post_type(...$args) {}
function add_shortcode(...$args) {}
function current_user_can($cap) { return true; }
function wp_die($message = '') { throw new RuntimeException((string) $message); }
function admin_url($path = '') { return 'https://example.test/wp-admin/' . ltrim((string) $path, '/'); }
function home_url($path = '') { return 'https://example.test/' . ltrim((string) $path, '/'); }
function get_permalink($id = 0) { return 'https://example.test/lp/' . (int) $id . '/'; }
function get_the_title($id = 0) { return 'LP fixture'; }
function get_the_time($format, $post = null) { return '2026-11-30 10:00'; }
function get_posts($args = []) { return $GLOBALS['posts_override'] ?? []; }
function wp_delete_post($id, $force = false) { $GLOBALS['deleted'][] = (int) $id; return true; }
function selected($a, $b, $echo = true) { $out = (string) $a === (string) $b ? " selected='selected'" : ''; if ($echo) { echo $out; } return $out; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $expire) { $GLOBALS['transients'][$key] = $value; return true; }
function wp_safe_remote_get($url, $args = []) { return new WP_Error('http', 'offline'); }
function wp_mail($to, $subject, $message, $headers = []) { $GLOBALS['mail'][] = compact('to', 'subject', 'message', 'headers'); return true; }
if (!defined('DAY_IN_SECONDS')) { define('DAY_IN_SECONDS', 86400); }
function get_page_uri($parent) { return 'jasa/website'; }
function wp_safe_remote_post($url, $request) {
    $GLOBALS['requests']++;
    $payload = json_decode($request['body'], true);
    $gemini = isset($payload['contents']);
    $prompt = $gemini ? $payload['contents'][0]['parts'][0]['text'] : $payload['messages'][0]['content'];
    // Prompts include an inline schema example before the JSON context.
    $brief_marker = strpos($prompt, 'BRIEF_JSON=');
    $expand_marker = strpos($prompt, 'CONTEXT_JSON=');
    $marker = $brief_marker !== false ? $brief_marker : $expand_marker;
    $marker_name = $brief_marker !== false ? 'BRIEF_JSON=' : 'CONTEXT_JSON=';
    $json_part = $marker !== false ? substr($prompt, $marker + strlen($marker_name)) : substr($prompt, strpos($prompt, '{'));
    $context = json_decode($json_part, true);
    if (!is_array($context)) {
        $context = ['section_instructions' => ['hero' => 'hero', 'contact' => 'contact']];
    }
    if ($expand_marker !== false) {
        $GLOBALS['expand_context'] = $context; // keep main generation context intact
    } else {
        $GLOBALS['context'] = $context;
    }
    $GLOBALS['provider_url'] = $url;
    $mock_sections = isset($context['section_instructions']) && is_array($context['section_instructions'])
        ? array_keys($context['section_instructions']) : ['hero', 'contact'];
    $result = array_fill_keys($mock_sections, [
        'heading' => 'Heading', 'paragraphs' => ['<script>unsafe</script>'],
    ]);
    if ($GLOBALS['bad_response']) {
        unset($result['faq']);
    }
    $content = wp_json_encode($result);
    $body = $gemini ? ['candidates' => [['content' => ['parts' => [['text' => $content]]]]]] :
        ['choices' => [['message' => ['content' => $content]]]];
    return ['status' => 200, 'body' => wp_json_encode($body)];
}

function expect($condition, $label) {
    if (!$condition) { throw new RuntimeException($label); }
}

require __DIR__ . '/lp-seo-generator/lp-seo-generator.php';
$settings = ['gemini_key' => 'test', 'router_key' => 'test', 'gemini_model' => 'fixture', 'router_model' => 'fixture',
    'router_url' => 'https://router.example/v1', 'brief' => 'Global fixture'];
$base = ['keyword' => 'Website Solo', 'market' => 'Solo', 'brand' => 'Fixture', 'offer' => 'Offer facts',
    'cta' => 'https://example.com/contact', 'category_facts' => [
        'coverage' => 'Solo', 'requirements' => 'Browser', 'shipping' => 'Pickup', 'care' => 'Dust weekly',
        'catalog' => "Item A | https://www.amazon.com/dp/B000000001?tag=fixture | Verified A\nItem B | https://www.amazon.com/dp/B000000002 | Verified B",
    ]];
$expected = ['service' => 'process', 'digital' => 'delivery', 'physical' => 'specifications', 'amazon' => 'shortlist'];
$requests = 0;
$bad_response = false;
foreach ($expected as $type => $module) {
    foreach (['aida', 'pas', 'fab', 'local_authority', 'lead_gen', 'product_showcase', 'silo_hub'] as $framework) {
        foreach (['id-ID', 'en-US'] as $language) {
            $provider = $language === 'id-ID' ? 'gemini' : 'router';
            $brief = $base + compact('type', 'framework', 'language', 'provider');
            $result = lpseo_generate_page($brief, $settings);
            if (!(is_string($result) && strpos($result, 'id="lpseo-' . $module . '"') !== false)) {
                preg_match_all('/id="lpseo-([^"]+)"/', is_string($result) ? $result : '', $foundIds);
                throw new RuntimeException("Module: $type/$framework/$language found=" . implode(',', $foundIds[1]) . ' result=' . substr(is_string($result) ? $result : '', 0, 200));
            }
            expect(strpos($result, '<script>') === false, 'AI HTML escaped');
            expect((strpos($result, 'id="lpseo-problem"') !== false) === in_array($framework, ['pas', 'lead_gen'], true), 'Problem framework modules');
            expect((strpos($result, 'id="lpseo-advantages"') !== false) === in_array($framework, ['fab', 'product_showcase'], true), 'Feature framework modules');
            expect((strpos($result, 'id="lpseo-proof"') !== false) === in_array($framework, ['local_authority', 'lead_gen', 'silo_hub'], true), 'Authority framework modules');
            expect((strpos($result, 'id="lpseo-pricing"') !== false) === ($type !== 'amazon'), 'Pricing rules');
            expect(strpos($result, lpseo_category($type)['cta'][$language === 'en-US' ? 1 : 0]) !== false, 'Localized CTA');
            expect($context['market'] === 'Solo' && $context['global_brief'] === 'Global fixture', 'Generation context');
            expect($provider === 'gemini' ? strpos($provider_url, ':generateContent') !== false : $provider_url === 'https://router.example/v1/chat/completions', 'Provider endpoint');
            if ($type === 'amazon') {
                expect(count($context['category_facts']['catalog']) === 2, 'Multiple verified products');
                expect(!isset($context['category_facts']['catalog'][0]['url']), 'Affiliate URL stays outside prompt');
            }
        }
    }
    echo strtoupper($type), " OK (7 frameworks × 2 languages)\n";
}
expect(is_wp_error(lpseo_amazon_products('Bad | https://amazon.com.example.org/ | Fact')), 'Reject invalid Amazon host');
expect(count(lpseo_amazon_products($base['category_facts']['catalog'])) === 2, 'Parse curated Amazon products');
$brief['category_facts']['catalog'] = '';
expect(is_wp_error(lpseo_generate_page($brief, $settings)) && $requests === 112, 'Missing catalog blocks API call');
$brief['type'] = 'physical';
unset($brief['category_facts']['care'], $brief['category_facts']['shipping']);
$optional_plan = lpseo_section_plan($brief);
expect(!isset($optional_plan['care']) && !isset($optional_plan['shipping']), 'Missing optional facts suppress sections');
$bad_response = true;
expect(is_wp_error(lpseo_generate_page($brief, $settings)), 'Incomplete AI response rejected');
echo "Input and provider error cases OK\n";

$page = (object) ['post_type' => 'page', 'post_status' => 'draft', 'post_parent' => 2, 'post_title' => 'Website Solo',
    'post_name' => 'solo', 'post_content' => '<p>Offer</p>', 'post_excerpt' => ''];
$meta = ['_lpseo_brief' => $brief];
$meta['_lpseo_approval'] = ['revision' => lpseo_readiness(1)];
expect(!lpseo_can_generate_support(1), 'Draft LP is locked');
$page->post_status = 'publish';
expect(lpseo_can_generate_support(1), 'Published approved LP is eligible');
$page->post_content .= ' edit';
expect(!lpseo_can_generate_support(1), 'Stale approval blocks CSP');
echo "Approval rules OK\n";

/* LP-02 separation: provider / schema validator / renderer + robust JSON. */
expect(is_wp_error(lpseo_decode_json_object('not json at all')), 'Invalid JSON rejected');
expect(is_wp_error(lpseo_decode_json_object('[1,2,3]')), 'JSON array rejected');
expect(is_wp_error(lpseo_decode_json_object('{"schema_version":99}')), 'Unsupported schema_version rejected');
$ok = lpseo_decode_json_object('```json {"hero":{"heading":"H","paragraphs":["p"]}} ```');
expect(is_array($ok) && $ok['hero']['heading'] === 'H', 'Fenced JSON parsed');
$sections = ['hero', 'faq'];
expect(is_wp_error(lpseo_schema_validate(['hero' => ['heading' => 'H', 'paragraphs' => ['p']]], $sections)), 'Missing section rejected');
expect(is_wp_error(lpseo_schema_validate(['hero' => ['heading' => '', 'paragraphs' => ['p']], 'faq' => ['heading' => 'F', 'paragraphs' => ['q']]], $sections)), 'Empty heading rejected');
expect(is_wp_error(lpseo_schema_validate(['hero' => ['heading' => 'H', 'paragraphs' => []], 'faq' => ['heading' => 'F', 'paragraphs' => ['q']]], $sections)), 'Empty paragraphs rejected');
expect(is_wp_error(lpseo_schema_validate(['hero' => ['heading' => 'H', 'paragraphs' => ['<b>x</b>', '']], 'faq' => ['heading' => 'F', 'paragraphs' => ['q']]], $sections)), 'Blank paragraph rejected');
$valid = lpseo_schema_validate(['hero' => ['heading' => 'H', 'paragraphs' => ['<script>x</script>']], 'faq' => ['heading' => 'F', 'paragraphs' => ['q']]], $sections);
expect(is_array($valid) && $valid['hero']['paragraphs'][0] === '<script>x</script>', 'Schema normalized');
$rendered = lpseo_render_sections($valid, $sections);
expect(strpos($rendered, '<script>') === false && strpos($rendered, '&lt;script&gt;') !== false, 'Renderer escapes AI HTML');
/* Provider validation. */
expect(is_wp_error(lpseo_ai_provider(['provider' => 'unknown'], $settings)), 'Unknown provider rejected');
expect(is_wp_error(lpseo_ai_provider(['provider' => 'gemini'], ['gemini_model' => 'x'])), 'Missing key rejected');
expect(is_wp_error(lpseo_ai_provider(['provider' => 'router'], ['router_model' => 'x', 'router_key' => 'k', 'router_url' => 'http://insecure.example/v1'])), 'Router requires HTTPS');
expect(is_wp_error(lpseo_ai_provider(['provider' => 'router'], ['router_model' => 'x', 'router_key' => 'k', 'router_url' => 'https://router.example/v1?x=1'])), 'Router URL query rejected');
expect(is_wp_error(lpseo_ai_provider(['provider' => 'router'], ['router_model' => 'x', 'router_key' => 'k', 'router_url' => 'https://user:pass@router.example/v1'])), 'Router URL credentials rejected');
$cfg = lpseo_ai_provider(['provider' => 'router'], ['router_model' => 'm', 'router_key' => 'k', 'router_url' => 'https://router.example/v1']);
expect(is_array($cfg) && $cfg['url'] === 'https://router.example/v1/chat/completions', 'Router endpoint');
/* CTA localization + injection. */
$cta = lpseo_cta_html(['cta' => 'https://example.com/c', 'type' => 'service', 'language' => 'en-US']);
expect(strpos($cta, 'Request a quote') !== false, 'Localized CTA en');
expect(strpos(lpseo_cta_html(['cta' => 'https://example.com/c', 'type' => 'service', 'language' => 'id-ID']), 'Minta penawaran') !== false, 'Localized CTA id');
expect(lpseo_cta_html(['cta' => '']) === '', 'No CTA without URL');
$injected = lpseo_inject_cta('<section id="a"><h2>x</h2></section><section id="b"><h2>y</h2></section>', '<p>B</p>');
expect(strpos($injected, '<section id="a"><h2>x</h2><p>B</p></section>') !== false, 'CTA in first section');
expect(strpos($injected, '<section id="b"><h2>y</h2><p>B</p></section>') !== false, 'CTA in last section');
/* Amazon hardening. */
expect(is_wp_error(lpseo_amazon_products('A | https://user:pass@www.amazon.com/dp/B000000001 | fact')), 'Reject URL credentials');
expect(is_wp_error(lpseo_amazon_products('A | https://www.amazon.com:443/dp/B000000001 | fact')), 'Reject explicit port');
expect(is_wp_error(lpseo_amazon_products(['not', 'a', 'string'])), 'Reject non-string catalog');
echo "LP-02 provider/validator/renderer separation OK\n";

/* LP-03 SEO: title/description from brief, fallback safe. */
$GLOBALS['meta']['_lpseo_brief']['seo_title'] = 'Custom SEO title';
$GLOBALS['meta']['_lpseo_brief']['seo_description'] = 'Custom description.';
expect(lpseo_seo_title_text(1) === 'Custom SEO title', 'SEO title from brief');
expect(lpseo_seo_description_text(1) === 'Custom description.', 'SEO description from brief');
unset($GLOBALS['meta']['_lpseo_brief']['seo_title'], $GLOBALS['meta']['_lpseo_brief']['seo_description']);
expect(lpseo_seo_title_text(1) === 'Website Solo', 'SEO title falls back to page title');
expect(lpseo_seo_description_text(1) !== '', 'SEO description falls back to offer');
echo "SEO metadata OK\n";

/* LP-04 approval audit trail (append-only) + revoke support. */
$GLOBALS['meta']['_lpseo_approval_log'] = [];
lpseo_record_audit(1, 'approved', 'revA', 'looks good');
lpseo_record_audit(1, 'revoked', 'revA', 'needs edit');
$log = $GLOBALS['meta']['_lpseo_approval_log'];
expect(is_array($log) && count($log) === 2, 'Audit appended');
expect($log[0]['event'] === 'approved' && $log[1]['event'] === 'revoked', 'Audit events ordered');
expect($log[0]['user_id'] === 1 && $log[0]['note'] === 'looks good' && $log[0]['revision'] === 'revA', 'Audit fields');
echo "Approval audit OK\n";

/* "Generate" button: sanitize AI suggestion, never trust provider output. */
$sug = lpseo_sanitize_suggestion([
    'keyword' => '<script>x</script> jasa website solo',
    'offer' => '  Buat website usaha lokal  ',
    'framework' => 'nonsense',
    'type' => 'unknown',
    'pricing' => 'Rp 999', 'category_fields' => ['pricing' => 'Rp 999', 'proof' => 'fake', 'coverage' => 'Solo', 'scope' => 'web'],
], 'service', ['pricing', 'proof', 'coverage', 'scope'], 'id-ID');
expect($sug['keyword'] === '<script>x</script> jasa website solo', 'Suggestion keyword sanitized');
expect($sug['offer'] === 'Buat website usaha lokal', 'Suggestion offer trimmed');
expect($sug['framework'] === '', 'Unknown framework dropped');
expect($sug['type'] === 'service', 'Unknown type not applied');
expect($sug['category_fields']['pricing'] === '', 'No invented pricing');
expect($sug['category_fields']['proof'] === '', 'No invented proof');
expect($sug['category_fields']['coverage'] === 'Solo', 'Category suggestion kept');
expect($sug['language'] === 'id-ID', 'Suggestion language');
echo "Form generate suggestion sanitize OK\n";

/* GitHub updater manifest sanitization. */
$m = lpseo_sanitize_update_manifest(['version' => '0.4.0', 'package' => 'https://github.com/marzuki46/LP-SEO-Generator/releases/download/v0.4.0/lp-seo-generator-0.4.0.zip', 'homepage' => 'https://github.com/marzuki46/LP-SEO-Generator']);
expect(is_array($m) && $m['version'] === '0.4.0' && strpos($m['package'], 'https://') === 0, 'Update manifest valid');
expect(lpseo_sanitize_update_manifest(['version' => '0.4', 'package' => 'https://x/y.zip']) === [], 'Reject non-semver version');
expect(lpseo_sanitize_update_manifest(['version' => '0.4.0', 'package' => 'http://x/y.zip']) === [], 'Reject non-HTTPS package');
expect(lpseo_sanitize_update_manifest(['version' => '0.4.0']) === [], 'Reject missing package');
echo "GitHub updater manifest OK\n";

/* v0.4: CTA source, brand settings, AI image + support article. */
expect(lpseo_resolve_cta(['cta_source' => 'whatsapp', 'whatsapp_number' => '+62 812-3456-7890', 'whatsapp_message' => 'Halo']) === 'https://wa.me/6281234567890?text=Halo', 'WhatsApp CTA');
expect(lpseo_resolve_cta(['type' => 'service', 'cta_source' => 'url', 'cta' => 'https://x.test/c']) === 'https://x.test/c', 'Manual URL CTA');
$amz = lpseo_resolve_cta([
    'type' => 'amazon', 'amazon_affiliate_tag' => 'marzuki-21',
    'category_facts' => ['catalog' => "Item A | https://www.amazon.com/dp/B000000001 | Verified A"],
]);
expect(strpos($amz, 'tag=marzuki-21') !== false, 'Amazon affiliate tag CTA');
expect(lpseo_brand(['brand' => ''], ['brand' => 'Marzuki Studio']) === 'Marzuki Studio', 'Brand from main settings');
expect(lpseo_brand(['brand' => 'Lokal'], ['brand' => 'Marzuki Studio']) === 'Lokal', 'Per-LP brand overrides main');
$png = "\x89PNG\r\n\x1a\n" . str_repeat('x', 20);
expect(lpseo_image_mime($png) === 'image/png' && lpseo_image_mime('not-an-image') === '', 'Image byte validation');
expect(strpos(lpseo_image_prompt(['keyword' => 'Website Solo', 'market' => 'Solo', 'offer' => 'Jasa web'], []), 'Website Solo') !== false, 'Image prompt from brief');
$topics = lpseo_support_topics(['keyword' => 'jasa website', 'market' => 'Solo']);
expect(count($topics) === 3 && $topics[0]['funnel'] === 'tofu' && $topics[2]['funnel'] === 'bofu', 'Support topic plan');
$article = lpseo_support_validate(['schema_version' => 1, 'title' => 'Judul', 'intro' => 'Pembuka',
    'sections' => [['heading' => 'H2', 'paragraphs' => ['<script>x</script>']]], 'conclusion' => 'Simpulan'], 'Fallback');
expect(is_array($article) && $article['title'] === 'Judul', 'Support article validated');
expect(is_wp_error(lpseo_support_validate(['intro' => 'x'], 'Fallback')), 'Support article incomplete rejected');
echo "v0.4 CTA/brand/image/support OK\n";

/* v0.4.2: price cards + topic generation. */
$cards = [
    'type' => 'service', 'pricing_count' => '2',
    'price_1_title' => 'Paket Dasar', 'price_1_price' => 'Rp 500rb', 'price_1_desc' => 'Website sederhana',
    'price_1_features' => "1 halaman\nForm kontak",
    'price_2_title' => 'Paket Bisnis', 'price_2_price' => 'Rp 1jt', 'price_2_desc' => 'Website lengkap', 'price_2_features' => '5 halaman',
];
expect(count(lpseo_price_cards_data($cards)) === 2, 'Price card count');
$card_html = lpseo_price_cards_html($cards);
expect(strpos($card_html, 'Paket Dasar') !== false && strpos($card_html, '<li>Form kontak</li>') !== false, 'Price card rendered');
expect(strpos($card_html, 'Paket 3') === false, 'Unselected price card hidden');
$injected = lpseo_inject_price_cards('<section id="lpseo-pricing"><h2>Harga</h2></section>', '<div class="lpseo-price-cards">x</div>');
expect(strpos($injected, '<h2>Harga</h2><div class="lpseo-price-cards">x</div></section>') !== false, 'Price cards inside pricing');
$valid_topics = lpseo_topics_validate(['topics' => [
    ['funnel' => 'tofu', 'keyword' => 'cara pilih web solo', 'title' => 'Cara Pilih Web', 'angle' => 'edukasi'],
    ['funnel' => 'bofu', 'keyword' => 'penawaran web solo', 'title' => 'Penawaran Web'],
]]);
expect(is_array($valid_topics) && count($valid_topics) === 2, 'AI topics validated');
expect(is_wp_error(lpseo_topics_validate(['topics' => [['funnel' => 'x', 'title' => 'A', 'keyword' => 'b']]])), 'Invalid funnel rejected');
$dedup = lpseo_topics_validate(['topics' => [
    ['funnel' => 'tofu', 'title' => 'A', 'keyword' => 'jasa website solo'],
    ['funnel' => 'mofu', 'title' => 'B', 'keyword' => 'jasa website solo'],
    ['funnel' => 'bofu', 'title' => 'C', 'keyword' => 'cara pilih jasa website'],
]], 'jasa website solo');
expect(is_array($dedup) && count($dedup) === 1 && $dedup[0]['keyword'] === 'cara pilih jasa website', 'SILO topic dedupe/primary rejection');
expect($dedup[0]['source'] === 'ai' && $dedup[0]['status'] === 'idea', 'AI topic marked idea');
echo "v0.4.2 price cards/topics OK\n";

/* v0.4.3: local generation + filled suggestions + duplicate-parent safety. */
$local = lpseo_generate_page([
    'type' => 'service', 'framework' => 'aida', 'language' => 'id-ID', 'provider' => 'gemini',
    'keyword' => 'Jasa Pembuatan Website Solo', 'market' => 'Surakarta',
    'offer' => 'Buat website usaha lokal', 'brand' => 'Marzuki Studio',
    'category_facts' => ['coverage' => 'Surakarta', 'process' => 'Diskusi, desain, terbit'],
], []);
expect(is_string($local) && strpos($local, 'id="lpseo-service"') !== false && strpos($local, 'Buat website usaha lokal') !== false, 'Local LP draft has content');
expect(strpos($local, 'id="lpseo-hero"') === false, 'Template owns the single hero');
expect(isset($GLOBALS['lpseo_last_generation_source']) && $GLOBALS['lpseo_last_generation_source'] === 'local', 'Local generation marked');
$sug2 = lpseo_suggest_fallback([
    'type' => 'service', 'framework' => 'aida', 'language' => 'id-ID',
    'keyword' => 'Jasa Pembuatan Website Solo', 'market' => 'Surakarta', 'offer' => 'Buat website usaha lokal',
], [], 'Jasa Pembuatan Website Solo');
expect($sug2['category_fields']['service_scope'] ?? $sug2['category_fields']['scope'] ?? '' !== '', 'Fallback fills scope');
expect(isset($sug2['category_fields']['coverage']) && $sug2['category_fields']['coverage'] !== '', 'Fallback fills coverage');
expect(isset($sug2['category_fields']['process']) && $sug2['category_fields']['process'] !== '', 'Fallback fills process');
expect(isset($sug2['category_fields']['pricing']) && $sug2['category_fields']['pricing'] !== '', 'Fallback fills pricing');
echo "v0.4.3 local generation/filled form OK\n";

/* v0.5.0: concise LP copy with a quality gate, not a 1000-word article. */
$GLOBALS['bad_response'] = false;
$long = lpseo_generate_page(['type' => 'service', 'framework' => 'aida', 'language' => 'id-ID', 'provider' => 'gemini',
    'keyword' => 'jasa seo lokal surabaya', 'market' => 'Surabaya', 'offer' => 'Jasa SEO untuk UMKM'], $settings);
$long_words = is_string($long) ? str_word_count(strip_tags($long)) : 0;
expect(is_string($long) && $long_words >= 440 && $long_words <= 900, 'LP copy is concise (' . $long_words . ' words)');
expect(strpos((string) $long, 'Dalam praktiknya') === false, 'No article-style boilerplate');
echo "Concise LP copy OK\n";

/* v0.4.26: semantic/entity terms and readable custom colors. */
$geo_terms = lpseo_term_sets(['keyword' => 'jasa seo solo', 'market' => 'Solo'], []);
foreach (['Surakarta', 'Karanganyar', 'Sragen', 'Sukoharjo', 'Wonogiri', 'Boyolali', 'Klaten'] as $geo) {
    expect(in_array($geo, $geo_terms['entities'], true), 'Solo geo entity: ' . $geo);
}
$geo_html = lpseo_append_terms_section('<section id="a">copy</section>', $geo_terms);
expect(strpos($geo_html, 'id="lpseo-area"') !== false && strpos($geo_html, 'Karanganyar') !== false, 'Missing terms appended to LP');
$support_html = lpseo_support_render(['intro' => 'x', 'sections' => [], 'conclusion' => 'y'], '', '', '', '', $geo_terms);
expect(strpos($support_html, 'Area layanan dan entitas terkait') !== false && strpos($support_html, 'Klaten') !== false, 'Support article carries entities');
expect(lpseo_readable_ink('#FFFFFF') === '#0B1220' && lpseo_readable_ink('#111111') === '#FFFFFF', 'Accent ink contrast');
expect(lpseo_mix_hex('#000000', '#FFFFFF', 0.5) === '#808080', 'Color mixing for derived surfaces');
echo "Semantic entities + custom color contrast OK\n";

/* Support content must contextualize to the LP and never expose the root domain. */
$root_free_support = lpseo_support_render(
    ['intro' => 'x', 'sections' => [], 'conclusion' => 'y'],
    'https://example.test/',
    'Fixture',
    'https://example.test/jasa/website/solo/',
    'jasa website solo',
    $geo_terms
);
expect(strpos($root_free_support, 'href="https://example.test/"') === false, 'Support article never links root domain');
expect(strpos($root_free_support, 'href="https://example.test/jasa/website/solo/"') !== false, 'Support article brand/contextual link targets LP');
echo "Support root-domain isolation OK\n";

/* v0.4.27: inquiry form, Cloudflare detection and hardening helpers. */
$GLOBALS['option']['lpseo_settings'] = [
    'turnstile_enabled' => 1, 'turnstile_site_key' => 'site-key', 'turnstile_secret_key' => 'secret-key',
    'inquiry_trust_cf' => 1, 'inquiry_geo_provider' => 'cloudflare', 'inquiry_enabled' => 1,
];
$_SERVER['HTTP_CF_CONNECTING_IP'] = '8.8.8.8';
$_SERVER['HTTP_CF_IPCITY'] = 'Surakarta';
expect(lpseo_inquiry_client_ip() === '8.8.8.8', 'Cloudflare IP trusted when enabled');
expect(lpseo_inquiry_city('8.8.8.8', lpseo_inquiry_ip_hash('8.8.8.8')) === 'Surakarta', 'Cloudflare city detected');
$inquiry_form = lpseo_inquiry_form_html(74);
expect(strpos($inquiry_form, 'name="lpseo_lp_id" value="74"') !== false, 'Inquiry form records LP id');
expect(strpos($inquiry_form, 'cf-turnstile') !== false && strpos($inquiry_form, 'site-key') !== false, 'Turnstile widget rendered');
expect(strpos($inquiry_form, 'lpseo_website') !== false, 'Honeypot present');
expect(strpos($inquiry_form, 'required') !== false, 'Required fields marked');
expect(strpos(lpseo_inquiry_notice('error', 'rate')[1], 'Terlalu banyak') !== false, 'Throttle error message');
$GLOBALS['option']['lpseo_settings']['turnstile_enabled'] = 0;
expect(lpseo_inquiry_verify_turnstile('', '') === true, 'Turnstile disabled allows submit');
unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_CF_IPCITY']);
$GLOBALS['option']['lpseo_settings'] = [];
echo "Inquiry form + Cloudflare hardening OK\n";

/* v0.4.27: LP deletion helper removes the LP and its descendants. */
$GLOBALS['deleted'] = [];
$GLOBALS['posts_override'] = [11, 12, 13];
expect(lpseo_delete_lp(74, true) === 4, 'Delete LP plus descendants');
expect(in_array(74, $GLOBALS['deleted'], true) && in_array(13, $GLOBALS['deleted'], true), 'Delete includes LP and child');
$GLOBALS['posts_override'] = [];
expect(lpseo_delete_lp(0, true) === 0, 'Invalid LP deletion rejected');
echo "LP bulk delete helper OK\n";

/* v0.4.28: bilingual inquiry strings and per-LP language resolution. */
$GLOBALS['option']['lpseo_settings'] = ['inquiry_language' => 'auto'];
$GLOBALS['meta']['_lpseo_brief'] = ['language' => 'en-US'];
expect(lpseo_inquiry_language(7) === 'en-US', 'Inquiry follows LP language');
$GLOBALS['option']['lpseo_settings']['inquiry_language'] = 'id-ID';
expect(lpseo_inquiry_language(7) === 'id-ID', 'Global inquiry language overrides LP');
expect(lpseo_inquiry_strings(7)['button'] === 'Kirim inquiry', 'Indonesian inquiry strings');
$GLOBALS['option']['lpseo_settings']['inquiry_language'] = 'auto';
$en_strings = lpseo_inquiry_strings(7);
expect($en_strings['title'] === 'Request a quote' && $en_strings['button'] === 'Send inquiry', 'English inquiry strings');
$en_form = lpseo_inquiry_form_html(7);
expect(strpos($en_form, 'Request a quote') !== false && strpos($en_form, 'Send inquiry') !== false, 'English form rendered');
expect(strpos(lpseo_inquiry_notice('error', 'rate', 7)[1], 'Too many') !== false, 'English error message');
expect(strpos(lpseo_inquiry_notice('success', '', 7)[1], 'Thank you') !== false, 'English success message');
$GLOBALS['option']['lpseo_settings'] = [];
echo "Bilingual inquiry form OK\n";

/* v0.4.29: keyword intelligence before outlines and full copy. */
$intel = lpseo_keyword_intel(['keyword' => 'jasa seo solo', 'market' => '', 'type' => 'service', 'language' => 'id-ID'], []);
expect($intel['market'] === 'Solo', 'Market detected from first keyword');
expect(in_array('Surakarta', $intel['entity_list'], true) && in_array('Klaten', $intel['entity_list'], true), 'Geo entities generated from keyword');
expect(strpos($intel['lp_outline'], 'Janji nilai') !== false && strpos($intel['lp_outline'], 'Pertanyaan pembeli') !== false, 'LP outline generated before copy');
expect(strpos($intel['support_outline'], 'TOFU') !== false && strpos($intel['support_outline'], 'BOFU') !== false, 'Support outline generated before copy');
$suggestion = lpseo_suggest_fallback(['keyword' => 'jasa seo solo', 'market' => '', 'type' => 'service', 'language' => 'id-ID'], []);
expect(strpos($suggestion['semantic_keywords'], 'cara memilih') !== false, 'Suggestion fills semantic keywords');
expect(strpos($suggestion['lp_outline'], 'Janji nilai') !== false, 'Suggestion fills LP outline');
echo "Keyword intelligence + outline OK\n";

/* v0.4.31: parent path must not include the market slug. */
expect(lpseo_derive_parent_path('jasa pembuatan website Malang', 'Malang') === 'jasa/website',
    'Parent path excludes market');
expect(lpseo_derive_parent_path('jasa seo lokal Surakarta', 'Surakarta') === 'jasa/seo',
    'Parent path from service keyword');
echo "Parent path regression OK\n";

/* v0.5.0: OOP services and analysis fixes. */
$lp_kw = LPSEO\Domain\KeywordResearch::lpKeywords('jasa seo solo', 'Solo', 'id-ID');
$support_kw = LPSEO\Domain\KeywordResearch::supportKeywords('jasa seo solo', 'Solo', 'id-ID');
expect(in_array('harga seo solo', $lp_kw, true) && !in_array('cara memilih seo solo', $lp_kw, true), 'LP keywords stay transactional');
expect(in_array('cara memilih seo solo', $support_kw, true) && !in_array('harga seo solo', $support_kw, true), 'Support keywords stay informational');
$faq_html = '<section id="lpseo-faq"><details><summary>Apakah bisa? </summary><p> Ya, bisa. </p></details>' .
    '<details><summary>Berapa biayanya?</summary><p>Sesuai kebutuhan.</p></details></section>';
$faq = lpseo_faq_from_content($faq_html);
expect(count($faq) === 2 && $faq[0]['name'] === 'Apakah bisa?', 'FAQ schema reads real Q&A pairs');
$gate = LPSEO\Generation\QualityGate::check(['faq' => ['items' => array_fill(0, 6, ['title' => 'Q', 'description' => 'A']), 'paragraphs' => []]]);
expect(is_array($gate) && isset($gate['ok']), 'Quality gate available');
echo "OOP services + LP analysis fixes OK\n";

/* v0.5.3: transactional keyword variants respect the offer category. */
$digital_kw = LPSEO\Domain\KeywordResearch::lpKeywords('template invoice digital', 'Indonesia', 'id-ID', 'digital');
$physical_kw = LPSEO\Domain\KeywordResearch::lpKeywords('kopi arabika gayo', 'Indonesia', 'id-ID', 'physical');
$amazon_kw = LPSEO\Domain\KeywordResearch::lpKeywords('standing desk home office', 'US', 'en-US', 'amazon');
expect(in_array('produk digital template invoice Indonesia', $digital_kw, true), 'Digital variants use product intent');
expect(in_array('produk kopi arabika gayo Indonesia', $physical_kw, true), 'Physical variants use product intent');
expect(in_array('best standing desk home office US', $amazon_kw, true), 'Amazon variants use review intent');
expect(!in_array('jasa template invoice digital Indonesia', $digital_kw, true), 'Non-service variants do not inject jasa');
echo "Category-aware keyword variants OK\n";

/* v0.5.6: regional coverage cards use explicit district/surrounding-area maps. */
$wonogiri_regions = lpseo_region_areas('Wonogiri');
$solo_regions = lpseo_region_areas('Solo');
expect(count($wonogiri_regions['items']) === 25 && in_array('Pracimantoro', $wonogiri_regions['items'], true), 'Wonogiri district coverage map');
expect(count($solo_regions['items']) === 7 && in_array('Kabupaten Karanganyar', $solo_regions['items'], true), 'Solo surrounding coverage map');
$intro = lpseo_local_intro(['keyword' => 'jasa pembuatan website Wonogiri', 'market' => 'Wonogiri', 'language' => 'id-ID']);
expect(strpos($intro, 'jasa pembuatan website Wonogiri') !== false && strpos($intro, 'Baturetno') !== false, 'Natural regional SEO intro');
echo "Regional coverage maps OK\n";

/* v0.5.1: duplicate LP must be refused with a clear reason. */
$GLOBALS['posts_override'] = [(object) ['ID' => 7, 'post_name' => 'solo', 'post_title' => 'jasa website solo']];
$GLOBALS['meta']['_lpseo_brief'] = [
    'keyword' => 'jasa website solo', 'market' => 'Solo', 'parent_path' => 'jasa/website', 'slug' => 'solo',
];
$dup_keyword = lpseo_find_duplicate_lp('JASA WEBSITE SOLO', 'solo', 'jasa/website', 'solo');
expect(is_array($dup_keyword) && $dup_keyword['type'] === 'keyword' && $dup_keyword['id'] === 7, 'Duplicate keyword detected');
$dup_url = lpseo_find_duplicate_lp('jasa seo solo', 'Solo', 'jasa/website', 'solo');
expect(is_array($dup_url) && $dup_url['type'] === 'url', 'Duplicate URL slot detected');
expect(lpseo_find_duplicate_lp('jasa seo surabaya', 'Surabaya', 'jasa/seo', 'surabaya') === [], 'Different city allowed');
$GLOBALS['posts_override'] = [];
echo "Duplicate LP guard OK\n";
