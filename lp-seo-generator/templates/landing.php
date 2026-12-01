<?php
defined('ABSPATH') || exit;

$lpseo_brief = get_post_meta(get_the_ID(), '_lpseo_brief', true);
$lpseo_brief = is_array($lpseo_brief) ? $lpseo_brief : [];
$lpseo_settings = lpseo_settings();
$lpseo_english = ($lpseo_brief['language'] ?? '') === 'en-US';
$lpseo_type = isset($lpseo_brief['type']) && is_string($lpseo_brief['type']) ? $lpseo_brief['type'] : 'service';
$lpseo_category = lpseo_category($lpseo_type);
$lpseo_brand = lpseo_brand($lpseo_brief, $lpseo_settings);
$lpseo_cta = lpseo_resolve_cta($lpseo_brief, $lpseo_settings);
if ($lpseo_cta === '' && function_exists('lpseo_inquiry_is_enabled') && lpseo_inquiry_is_enabled(get_the_ID())) {
    $lpseo_cta = '#lpseo-inquiry';
}
$lpseo_cta_rel = $lpseo_type === 'amazon' ? ' rel="sponsored noopener" target="_blank"' : '';
$lpseo_cover_alt = trim((string) ($lpseo_brief['keyword'] ?? '')) . ($lpseo_brand !== '' ? ' — ' . $lpseo_brand : '');
$lpseo_theme = isset($lpseo_brief['theme']) && in_array($lpseo_brief['theme'], ['light', 'dark'], true)
    ? $lpseo_brief['theme'] : (($lpseo_settings['theme'] ?? 'light') === 'dark' ? 'dark' : 'light');
$lpseo_lang = ($lpseo_brief['language'] ?? '') !== '' ? $lpseo_brief['language'] : get_bloginfo('language');

// Optional global brand colors from Settings. Derived surfaces keep contrast consistent.
$lpseo_css_vars = [];
$lpseo_bg = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($lpseo_settings['bg_color'] ?? '')) ? (string) $lpseo_settings['bg_color'] : '';
$lpseo_ink = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($lpseo_settings['text_color'] ?? '')) ? (string) $lpseo_settings['text_color'] : '';
$lpseo_accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($lpseo_settings['accent_color'] ?? '')) ? (string) $lpseo_settings['accent_color'] : '';
if ($lpseo_bg !== '') {
    $lpseo_css_vars['--lp-bg'] = $lpseo_bg;
    $lpseo_css_vars['--lp-surface'] = lpseo_mix_hex($lpseo_bg, '#FFFFFF', 0.35) ?: $lpseo_bg;
    $lpseo_css_vars['--lp-soft'] = lpseo_mix_hex($lpseo_bg, $lpseo_ink !== '' ? $lpseo_ink : '#0F172A', 0.07) ?: $lpseo_bg;
}
if ($lpseo_ink !== '') {
    $lpseo_css_vars['--lp-ink'] = $lpseo_ink;
    $lpseo_css_vars['--lp-muted'] = lpseo_mix_hex($lpseo_ink, $lpseo_bg !== '' ? $lpseo_bg : '#FFFFFF', 0.28) ?: $lpseo_ink;
}
if ($lpseo_accent !== '') {
    $lpseo_css_vars['--lp-accent'] = $lpseo_accent;
    $lpseo_css_vars['--lp-accent-ink'] = lpseo_readable_ink($lpseo_accent);
    $lpseo_css_vars['--lp-focus'] = $lpseo_accent;
}
$lpseo_style_attr = '';
if ($lpseo_css_vars) {
    $lpseo_style_parts = [];
    foreach ($lpseo_css_vars as $lpseo_var => $lpseo_value) {
        $lpseo_style_parts[] = $lpseo_var . ':' . $lpseo_value;
    }
    $lpseo_style_attr = ' style="' . esc_attr(implode(';', $lpseo_style_parts)) . '"';
}

$lpseo_str = static function ($v) { return is_string($v) ? trim($v) : ''; };
$lpseo_facts = isset($lpseo_brief['category_facts']) && is_array($lpseo_brief['category_facts']) ? $lpseo_brief['category_facts'] : [];
$lpseo_offer = $lpseo_str($lpseo_brief['offer'] ?? '');
$lpseo_market = $lpseo_str($lpseo_brief['market'] ?? '');
$lpseo_scope = $lpseo_str($lpseo_facts['scope'] ?? '') !== '' ? $lpseo_str($lpseo_facts['scope'] ?? '') : $lpseo_offer;
$lpseo_coverage = $lpseo_str($lpseo_facts['coverage'] ?? '') !== '' ? $lpseo_str($lpseo_facts['coverage'] ?? '') : $lpseo_market;
$lpseo_process = $lpseo_str($lpseo_facts['process'] ?? '');

// Small inline SVG set (no emoji, consistent stroke).
$lpseo_icon_check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
$lpseo_icon_pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>';
$lpseo_icon_chat = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-7a8 8 0 1 1 18-4Z"/></svg>';
$lpseo_icon_arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';

$lpseo_labels = $lpseo_english
    ? ['service' => 'Services', 'pricing' => 'Packages', 'faq' => 'FAQ', 'contact' => 'Contact']
    : ['service' => 'Layanan', 'pricing' => 'Paket', 'faq' => 'FAQ', 'contact' => 'Hubungi Kami'];
$lpseo_offer_section = array_key_first($lpseo_category['sections']);
$lpseo_labels = [$lpseo_offer_section => $lpseo_english ? 'Services' : 'Layanan'] + $lpseo_labels;

$lpseo_products = [];
if ($lpseo_type === 'amazon') {
    $lpseo_catalog = $lpseo_brief['category_facts']['catalog'] ?? '';
    $lpseo_products = lpseo_amazon_products(is_string($lpseo_catalog) ? $lpseo_catalog : '');
    $lpseo_products = is_wp_error($lpseo_products) ? [] : $lpseo_products;
}

$lpseo_content = get_the_content();
$lpseo_related = class_exists('LPSEO\\Support\\SupportService')
    ? \LPSEO\Support\SupportService::relatedForLp(get_the_ID(), 6) : [];
$lpseo_links = [($lpseo_english ? 'Home' : 'Beranda') => get_permalink()];
foreach ($lpseo_labels as $lpseo_section => $lpseo_label) {
    if (strpos($lpseo_content, 'id="lpseo-' . $lpseo_section . '"') !== false) {
        $lpseo_links[$lpseo_label] = '#lpseo-' . $lpseo_section;
    }
}
if ($lpseo_products) {
    $lpseo_links[$lpseo_english ? 'Products' : 'Produk'] = '#lpseo-products';
}
$lpseo_links[$lpseo_english ? 'Blog' : 'Blog'] = '#lpseo-related';
$lpseo_local_area = $lpseo_str($lpseo_brief['local_area'] ?? '');
$lpseo_business_type = $lpseo_str($lpseo_brief['local_business_type'] ?? '');
$lpseo_region = function_exists('lpseo_region_areas') ? lpseo_region_areas($lpseo_market) : ['title' => '', 'items' => []];
$lpseo_footer_pitch = $lpseo_english
    ? 'A clear, practical path to move from research to the next confident step.'
    : 'Bantu bisnis Anda tampil lebih jelas, dipercaya, dan mudah dihubungi oleh calon pelanggan.';
if ($lpseo_local_area !== '' || $lpseo_market !== '' || $lpseo_business_type !== '') {
    $lpseo_links[$lpseo_english ? 'Area' : 'Wilayah'] = '#lpseo-region-list';
}

$lpseo_seo_plugin = lpseo_seo_plugin_active();
if (!$lpseo_seo_plugin) {
    remove_action('wp_head', '_wp_render_title_tag', 1);
}
?>
<!doctype html>
<html lang="<?php echo esc_attr($lpseo_lang); ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!$lpseo_seo_plugin) : ?><title><?php echo esc_html(wp_get_document_title()); ?></title><?php endif; ?>
<?php wp_head(); ?>
</head>
<body <?php body_class('lpseo-document lpseo-theme-' . esc_attr($lpseo_theme)); ?><?php echo $lpseo_style_attr; ?>>
<?php wp_body_open(); ?>
<a class="lpseo-skip" href="#lpseo-main"><?php echo esc_html($lpseo_english ? 'Skip to content' : 'Lewati ke konten'); ?></a>
<?php while (have_posts()) : the_post(); ?>
<div class="lpseo-top">
  <div class="lpseo-top-inner">
    <span class="lpseo-wordmark"><?php echo $lpseo_icon_check; ?><?php echo esc_html($lpseo_brand !== '' ? $lpseo_brand : get_bloginfo('name')); ?></span>
    <nav class="lpseo-nav" aria-label="<?php echo esc_attr($lpseo_english ? 'Landing page menu' : 'Menu landing page'); ?>">
      <?php foreach ($lpseo_links as $lpseo_label => $lpseo_url) : ?>
        <a href="<?php echo esc_url($lpseo_url); ?>"><?php echo esc_html($lpseo_label); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($lpseo_cta !== '') : ?>
      <a class="lpseo-cta" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>>
        <?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?> <?php echo $lpseo_icon_arrow; ?>
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="lpseo-page" id="lpseo-main">
  <header class="lpseo-lead">
    <div>
      <p class="lpseo-eyebrow"><?php echo esc_html($lpseo_market !== '' ? $lpseo_market : ($lpseo_english ? 'Local service' : 'Layanan lokal')); ?></p>
      <h1><?php the_title(); ?></h1>
      <p class="lpseo-lead-outcome"><?php echo esc_html($lpseo_english
          ? 'A clear offer for buyers who want to understand the scope, the process, and the next step before asking for a quote.'
          : 'Penawaran yang jelas untuk pembaca yang ingin memahami lingkup, proses, dan langkah berikutnya sebelum meminta penawaran.'); ?></p>
      <p class="lpseo-lead-desc"><?php echo esc_html($lpseo_offer !== '' ? $lpseo_offer : $lpseo_str($lpseo_brief['keyword'] ?? '')); ?></p>
      <?php if ($lpseo_type === 'amazon') : ?>
        <p class="lpseo-disclosure"><?php echo esc_html($lpseo_english ? 'As an Amazon Associate I earn from qualifying purchases.' : 'Sebagai Amazon Associate, saya memperoleh komisi dari pembelian yang memenuhi syarat.'); ?></p>
      <?php endif; ?>
      <div class="lpseo-trust">
        <?php if ($lpseo_scope !== '') : ?><span><?php echo $lpseo_icon_check; ?><?php echo esc_html($lpseo_english ? 'Clear scope' : 'Lingkup jelas'); ?></span><?php endif; ?>
        <?php if ($lpseo_coverage !== '') : ?><span><?php echo $lpseo_icon_pin; ?><?php echo esc_html($lpseo_coverage); ?></span><?php endif; ?>
        <?php if ($lpseo_cta !== '') : ?><span><?php echo $lpseo_icon_chat; ?><?php echo esc_html($lpseo_english ? 'Easy quote request' : 'Mudah minta penawaran'); ?></span><?php endif; ?>
      </div>
      <?php if ($lpseo_cta !== '') : ?>
        <div class="lpseo-hero-actions">
          <a class="lpseo-cta" aria-label="<?php echo esc_attr($lpseo_english ? 'Request a quote — main call to action' : 'Minta penawaran — ajakan utama'); ?>" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>>
            <?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?> <?php echo $lpseo_icon_arrow; ?>
          </a>
          <?php if (strpos($lpseo_content, 'id="lpseo-pricing"') !== false) : ?>
            <a class="lpseo-cta lpseo-btn-ghost" href="#lpseo-pricing"><?php echo esc_html($lpseo_english ? 'See the offer' : 'Lihat penawaran'); ?></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php if (has_post_thumbnail()) { echo wp_kses_post(get_the_post_thumbnail(get_the_ID(), 'large', ['class' => 'lpseo-cover', 'alt' => $lpseo_cover_alt])); } ?>
  </header>

  <?php if ($lpseo_scope !== '' || $lpseo_coverage !== '' || $lpseo_process !== '') : ?>
  <section class="lpseo-proof" aria-label="<?php echo esc_attr($lpseo_english ? 'At a glance' : 'Ringkasan layanan'); ?>">
    <article><?php echo $lpseo_icon_check; ?><div><strong class="lpseo-proof-label"><?php echo esc_html($lpseo_english ? 'Scope' : 'Lingkup'); ?></strong><p><?php echo esc_html($lpseo_scope); ?></p></div></article>
    <article><?php echo $lpseo_icon_pin; ?><div><strong class="lpseo-proof-label"><?php echo esc_html($lpseo_english ? 'Coverage' : 'Area'); ?></strong><p><?php echo esc_html($lpseo_coverage); ?></p></div></article>
    <?php if ($lpseo_process !== '') : ?><article><?php echo $lpseo_icon_chat; ?><div><strong class="lpseo-proof-label"><?php echo esc_html($lpseo_english ? 'Process' : 'Proses'); ?></strong><p><?php echo esc_html($lpseo_process); ?></p></div></article><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($lpseo_local_area !== '' || $lpseo_market !== '' || $lpseo_business_type !== '') : ?>
  <section class="lpseo-region" id="lpseo-region" aria-labelledby="lpseo-region-title">
    <div><p class="lpseo-eyebrow"><?php echo esc_html($lpseo_english ? 'Local context' : 'Konteks wilayah'); ?></p><h2 id="lpseo-region-title"><?php echo esc_html($lpseo_english ? 'Serving the right area' : 'Wilayah dan konteks layanan'); ?></h2></div>
    <div class="lpseo-region-grid">
      <?php if ($lpseo_market !== '') : ?><div><span><?php echo esc_html($lpseo_english ? 'Target market' : 'Pasar target'); ?></span><strong><?php echo esc_html($lpseo_market); ?></strong></div><?php endif; ?>
      <?php if ($lpseo_local_area !== '') : ?><div><span><?php echo esc_html($lpseo_english ? 'Coverage area' : 'Area/kawasan'); ?></span><strong><?php echo esc_html($lpseo_local_area); ?></strong></div><?php endif; ?>
      <?php if ($lpseo_business_type !== '') : ?><div><span><?php echo esc_html($lpseo_english ? 'For businesses like' : 'Cocok untuk'); ?></span><strong><?php echo esc_html($lpseo_business_type); ?></strong></div><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>
  <?php if (!empty($lpseo_region['items'])) : ?>
  <section class="lpseo-region-list" aria-labelledby="lpseo-region-list-title">
    <div class="lpseo-section-heading"><div><p class="lpseo-eyebrow"><?php echo esc_html($lpseo_english ? 'Coverage map' : 'Cakupan wilayah'); ?></p><h2 id="lpseo-region-list-title"><?php echo esc_html($lpseo_region['title']); ?></h2></div><span class="lpseo-region-count"><?php echo esc_html(count($lpseo_region['items']) . ' ' . ($lpseo_region['mode'] === 'districts' ? ($lpseo_english ? 'districts' : 'kecamatan') : ($lpseo_english ? 'areas' : 'wilayah'))); ?></span></div>
    <div class="lpseo-region-cards">
      <?php foreach ($lpseo_region['items'] as $lpseo_region_item) : ?><span class="lpseo-region-card"><?php echo esc_html($lpseo_region_item); ?></span><?php endforeach; ?>
    </div>
    <p class="lpseo-region-note"><?php echo esc_html($lpseo_english ? 'Coverage is based on the selected market. Confirm the final service area before publishing.' : 'Cakupan mengikuti pasar yang dipilih. Pastikan area layanan final sebelum menerbitkan LP.'); ?></p>
  </section>
  <?php endif; ?>

  <main id="lpseo-content">
    <?php the_content(); ?>
    <?php
    if (strpos($lpseo_content, 'lpseo-price-cards') === false) {
        $lpseo_cards = lpseo_price_cards_html($lpseo_brief);
        if ($lpseo_cards !== '') { echo $lpseo_cards; }
    }
    ?>
    <?php if ($lpseo_products) : ?>
      <section id="lpseo-products" class="lpseo-section" aria-labelledby="lpseo-products-title">
        <h2 id="lpseo-products-title"><?php echo esc_html($lpseo_english ? 'Compare the products' : 'Bandingkan produk'); ?></h2>
        <div class="lpseo-products">
          <?php foreach ($lpseo_products as $lpseo_product) : ?>
            <article><h3><?php echo esc_html($lpseo_product['name']); ?></h3><p><?php echo esc_html($lpseo_product['facts']); ?></p>
              <a class="lpseo-cta" rel="sponsored noopener" target="_blank" href="<?php echo esc_url($lpseo_product['url']); ?>"><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?></a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <section class="lpseo-section lpseo-section-related" id="lpseo-related" aria-labelledby="lpseo-related-title">
    <div class="lpseo-section-heading"><div><p class="lpseo-eyebrow"><?php echo esc_html($lpseo_english ? 'From the blog' : 'Dari blog'); ?></p><h2 id="lpseo-related-title"><?php echo esc_html($lpseo_english ? 'Guides to help you decide' : 'Panduan untuk membantu Anda memilih'); ?></h2></div><?php if ($lpseo_related) : ?><a class="lpseo-section-link" href="#lpseo-related"><?php echo esc_html($lpseo_english ? 'View all guides' : 'Lihat semua panduan'); ?> <?php echo $lpseo_icon_arrow; ?></a><?php endif; ?></div>
    <?php if (!$lpseo_related) : ?><p class="lpseo-support-empty"><?php echo esc_html($lpseo_english ? 'Support guides will appear here after the first SILO topics are published.' : 'Artikel support akan tampil di sini setelah topik SILO pertama diterbitkan.'); ?></p><?php endif; ?>
    <div class="lpseo-support-cards">
      <?php foreach ($lpseo_related as $lpseo_post) : ?>
        <article class="lpseo-support-card"><span class="lpseo-support-card-label"><?php echo esc_html($lpseo_english ? 'Support guide' : 'Artikel pendukung'); ?></span><h3><a href="<?php echo esc_url(get_permalink($lpseo_post)); ?>"><?php echo esc_html(get_the_title($lpseo_post)); ?></a></h3><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $lpseo_post)), 20)); ?></p><a class="lpseo-card-more" href="<?php echo esc_url(get_permalink($lpseo_post)); ?>"><?php echo esc_html($lpseo_english ? 'Read guide' : 'Baca panduan'); ?> <?php echo $lpseo_icon_arrow; ?></a></article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php if ($lpseo_cta !== '') : ?>
  <section class="lpseo-final">
    <h2><?php echo esc_html($lpseo_english ? 'Ready to get started?' : 'Siap lanjut?'); ?></h2>
    <p><?php echo esc_html($lpseo_english ? 'Tell us what you need and we will prepare a clear quote.' : 'Ceritakan kebutuhan Anda, kami siapkan penawaran yang jelas.'); ?></p>
    <a class="lpseo-cta" aria-label="<?php echo esc_attr($lpseo_english ? 'Request a quote — final section' : 'Minta penawaran — bagian akhir'); ?>" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>>
      <?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?> <?php echo $lpseo_icon_arrow; ?>
    </a>
  </section>
  <?php endif; ?>

  <?php echo lpseo_inquiry_form_html(get_the_ID()); ?>

  <footer class="lpseo-footer" aria-label="<?php echo esc_attr($lpseo_english ? 'Site footer' : 'Footer situs'); ?>">
    <div class="lpseo-footer-brand">
      <span class="lpseo-footer-kicker"><?php echo esc_html($lpseo_english ? 'A focused offer by' : 'Penawaran dari'); ?></span>
      <strong><?php echo esc_html($lpseo_brand !== '' ? $lpseo_brand : get_bloginfo('name')); ?></strong>
      <p><?php echo esc_html($lpseo_brief['keyword'] ?? ''); ?></p>
      <p class="lpseo-footer-pitch"><?php echo esc_html($lpseo_footer_pitch); ?></p>
    </div>
    <nav class="lpseo-footer-nav" aria-label="<?php echo esc_attr($lpseo_english ? 'Footer navigation' : 'Navigasi footer'); ?>">
      <span class="lpseo-footer-heading"><?php echo esc_html($lpseo_english ? 'Explore' : 'Jelajahi'); ?></span>
      <?php foreach (array_slice($lpseo_links, 1, 3, true) as $lpseo_label => $lpseo_url) : ?>
        <p><a href="<?php echo esc_url($lpseo_url); ?>"><?php echo esc_html($lpseo_label); ?></a></p>
      <?php endforeach; ?>
    </nav>
    <div class="lpseo-footer-action">
      <span class="lpseo-footer-heading"><?php echo esc_html($lpseo_english ? 'Continue' : 'Lanjutkan'); ?></span>
      <?php if ($lpseo_cta !== '') : ?><a class="lpseo-footer-cta" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?> <?php echo $lpseo_icon_arrow; ?></a><?php endif; ?>
      <a class="lpseo-footer-home" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($lpseo_english ? 'Main website' : 'Situs utama'); ?></a>
    </div>
    <div class="lpseo-footer-bottom"><a href="<?php echo esc_url(home_url('/')); ?>">© <?php echo esc_html(gmdate('Y')); ?> <?php echo esc_html($lpseo_brand !== '' ? $lpseo_brand : get_bloginfo('name')); ?></a><span><?php echo esc_html($lpseo_english ? 'Clear information. Confident next steps.' : 'Informasi jelas. Langkah berikutnya lebih yakin.'); ?></span></div>
  </footer>
</div>

<div class="lpseo-sticky" role="region" aria-label="<?php echo esc_attr($lpseo_english ? 'Quick navigation bar' : 'Bilah navigasi cepat'); ?>">
  <nav class="lpseo-sticky-links" aria-label="<?php echo esc_attr($lpseo_english ? 'Quick section links' : 'Tautan bagian cepat'); ?>">
    <?php foreach (array_slice($lpseo_links, 0, 4, true) as $lpseo_label => $lpseo_url) : ?>
      <a href="<?php echo esc_url($lpseo_url); ?>"><?php echo esc_html($lpseo_label); ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($lpseo_cta !== '') : ?>
    <a class="lpseo-cta" aria-label="<?php echo esc_attr($lpseo_english ? 'Request a quote — sticky bar' : 'Minta penawaran — bilah bawah'); ?>" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?></a>
  <?php endif; ?>
</div>
<?php endwhile; ?>
<?php wp_footer(); ?>
</body>
</html>
