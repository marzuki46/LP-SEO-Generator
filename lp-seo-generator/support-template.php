<?php
/**
 * Branded template for SILO support articles. Uses the same design tokens,
 * colors, navigation and conversion components as the LP so articles feel like
 * part of the landing page instead of a standalone WordPress blog post.
 */
defined('ABSPATH') || exit;

$lpseo_support_id = (int) get_the_ID();
$lpseo_lp_id = (int) get_post_meta($lpseo_support_id, '_lpseo_lp_post_id', true);
$lpseo_brief = $lpseo_lp_id ? get_post_meta($lpseo_lp_id, '_lpseo_brief', true) : [];
$lpseo_brief = is_array($lpseo_brief) ? $lpseo_brief : [];
$lpseo_settings = lpseo_settings();
$lpseo_english = ($lpseo_brief['language'] ?? 'id-ID') === 'en-US';
$lpseo_type = isset($lpseo_brief['type']) && is_string($lpseo_brief['type']) ? $lpseo_brief['type'] : 'service';
$lpseo_category = lpseo_category($lpseo_type);
$lpseo_brand = lpseo_brand($lpseo_brief, $lpseo_settings);
$lpseo_cta = lpseo_resolve_cta($lpseo_brief, $lpseo_settings);
$lpseo_cta_rel = $lpseo_type === 'amazon' ? ' rel="sponsored noopener" target="_blank"' : '';
$lpseo_keyword = trim((string) ($lpseo_brief['keyword'] ?? ''));
$lpseo_lp_url = $lpseo_lp_id ? get_permalink($lpseo_lp_id) : home_url('/');
$lpseo_theme = isset($lpseo_brief['theme']) && in_array($lpseo_brief['theme'], ['light', 'dark'], true)
    ? $lpseo_brief['theme'] : (($lpseo_settings['theme'] ?? 'light') === 'dark' ? 'dark' : 'light');
$lpseo_lang = ($lpseo_brief['language'] ?? '') !== '' ? $lpseo_brief['language'] : get_bloginfo('language');
$lpseo_style = lpseo_theme_style_attr($lpseo_settings);
$lpseo_topic = get_post_meta($lpseo_support_id, '_lpseo_support_topic', true);
$lpseo_topic = is_array($lpseo_topic) ? $lpseo_topic : [];
$lpseo_funnel = strtoupper((string) ($lpseo_topic['funnel'] ?? 'tofu'));
$lpseo_related = $lpseo_lp_id ? get_posts([
    'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 4,
    'post__not_in' => [$lpseo_support_id], 'suppress_filters' => true,
    'meta_query' => [['key' => '_lpseo_lp_post_id', 'value' => $lpseo_lp_id, 'compare' => '=', 'type' => 'NUMERIC']],
]) : [];

$lpseo_icon_check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
$lpseo_icon_arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';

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
<body <?php body_class('lpseo-document lpseo-theme-' . esc_attr($lpseo_theme)); ?><?php echo $lpseo_style; ?>>
<?php wp_body_open(); ?>
<a class="lpseo-skip" href="#lpseo-main"><?php echo esc_html($lpseo_english ? 'Skip to content' : 'Lewati ke konten'); ?></a>
<?php while (have_posts()) : the_post(); ?>
<div class="lpseo-top">
  <div class="lpseo-top-inner">
    <span class="lpseo-wordmark"><?php echo $lpseo_icon_check; ?><?php echo esc_html($lpseo_brand !== '' ? $lpseo_brand : get_bloginfo('name')); ?></span>
    <nav class="lpseo-nav" aria-label="<?php echo esc_attr($lpseo_english ? 'Article navigation' : 'Navigasi artikel'); ?>">
      <a href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo esc_html($lpseo_english ? 'Landing page' : 'Landing page'); ?></a>
      <a href="#lpseo-article-content"><?php echo esc_html($lpseo_english ? 'Article' : 'Artikel'); ?></a>
      <?php if ($lpseo_related) : ?><a href="#lpseo-related"><?php echo esc_html($lpseo_english ? 'Related' : 'Terkait'); ?></a><?php endif; ?>
    </nav>
    <?php if ($lpseo_cta !== '') : ?>
      <a class="lpseo-cta" aria-label="<?php echo esc_attr($lpseo_english ? 'Request a quote' : 'Minta penawaran'); ?>" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>>
        <?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?> <?php echo $lpseo_icon_arrow; ?>
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="lpseo-page lpseo-support-page" id="lpseo-main">
  <nav class="lpseo-breadcrumb" aria-label="<?php echo esc_attr($lpseo_english ? 'Breadcrumb' : 'Breadcrumb'); ?>">
    <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($lpseo_english ? 'Home' : 'Beranda'); ?></a>
    <span aria-hidden="true">/</span>
    <a href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo esc_html($lpseo_keyword !== '' ? $lpseo_keyword : ($lpseo_english ? 'Landing page' : 'Landing page')); ?></a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?php the_title(); ?></span>
  </nav>

  <main id="lpseo-content" class="lpseo-support-grid">
    <article class="lpseo-article">
      <header class="lpseo-article-header">
        <?php if ($lpseo_funnel !== '') : ?>
          <p class="lpseo-eyebrow"><?php echo esc_html($lpseo_english ? 'Support article' : 'Artikel pendukung'); ?> · <?php echo esc_html($lpseo_funnel); ?></p>
        <?php endif; ?>
        <h1><?php the_title(); ?></h1>
        <p class="lpseo-lead-desc"><?php echo esc_html($lpseo_keyword !== ''
            ? ($lpseo_english ? 'Part of the ' . $lpseo_keyword . ' content cluster.' : 'Bagian dari klaster konten ' . $lpseo_keyword . '.')
            : ($lpseo_english ? 'Part of the landing page content cluster.' : 'Bagian dari klaster konten landing page.')); ?></p>
        <div class="lpseo-trust">
          <span><?php echo $lpseo_icon_check; ?><?php echo esc_html($lpseo_english ? 'SILO support' : 'Pendukung SILO'); ?></span>
          <span><?php echo $lpseo_icon_check; ?><?php echo esc_html($lpseo_english ? 'Clear next step' : 'Langkah jelas'); ?></span>
        </div>
      </header>
      <div class="lpseo-article-body" id="lpseo-article-content">
        <?php the_content(); ?>
      </div>
      <div class="lpseo-article-back">
        <a href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo $lpseo_icon_arrow; ?> <?php echo esc_html($lpseo_english ? 'Back to the main landing page' : 'Kembali ke landing page utama'); ?></a>
      </div>
    </article>

    <aside class="lpseo-support-side" aria-label="<?php echo esc_attr($lpseo_english ? 'Landing page information' : 'Informasi landing page'); ?>">
      <div class="lpseo-support-lp">
        <p class="lpseo-eyebrow"><?php echo esc_html($lpseo_english ? 'Main offer' : 'Penawaran utama'); ?></p>
        <h2><?php echo esc_html($lpseo_keyword !== '' ? $lpseo_keyword : get_the_title($lpseo_lp_id)); ?></h2>
        <p><?php echo esc_html(trim((string) ($lpseo_brief['offer'] ?? ''))); ?></p>
        <a class="lpseo-cta" href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo esc_html($lpseo_english ? 'See the offer' : 'Lihat penawaran'); ?> <?php echo $lpseo_icon_arrow; ?></a>
      </div>
      <?php if ($lpseo_related) : ?>
        <div class="lpseo-support-related" id="lpseo-related">
          <h2><?php echo esc_html($lpseo_english ? 'Related articles' : 'Artikel terkait'); ?></h2>
          <ul>
            <?php foreach ($lpseo_related as $related) : ?>
              <li><a href="<?php echo esc_url(get_permalink($related)); ?>"><?php echo esc_html(get_the_title($related)); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </aside>
  </main>

  <?php echo lpseo_inquiry_form_html($lpseo_lp_id ?: $lpseo_support_id); ?>

  <footer class="lpseo-footer">
    <div><strong><?php echo esc_html($lpseo_brand); ?></strong><p><?php echo esc_html($lpseo_keyword); ?></p></div>
    <div><a href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo esc_html($lpseo_english ? 'Main landing page' : 'Landing page utama'); ?></a></div>
    <div><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($lpseo_english ? 'Main website' : 'Situs utama'); ?></a></div>
  </footer>

  <?php if ($lpseo_cta !== '') : ?>
  <div class="lpseo-sticky" role="region" aria-label="<?php echo esc_attr($lpseo_english ? 'Quick navigation bar' : 'Bilah navigasi cepat'); ?>">
    <nav class="lpseo-sticky-links" aria-label="<?php echo esc_attr($lpseo_english ? 'Quick section links' : 'Tautan bagian cepat'); ?>">
      <a href="#lpseo-article-content"><?php echo esc_html($lpseo_english ? 'Article' : 'Artikel'); ?></a>
      <a href="#lpseo-inquiry"><?php echo esc_html($lpseo_english ? 'Inquiry' : 'Inquiry'); ?></a>
      <a href="<?php echo esc_url($lpseo_lp_url); ?>"><?php echo esc_html($lpseo_english ? 'Offer' : 'Penawaran'); ?></a>
    </nav>
    <a class="lpseo-cta" href="<?php echo esc_url($lpseo_cta); ?>"<?php echo $lpseo_cta_rel; ?>><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?></a>
  </div>
  <?php endif; ?>
</div>
<?php endwhile; ?>
<?php wp_footer(); ?>
</body>
</html>
