<?php
defined('ABSPATH') || exit;

$lpseo_brief = get_post_meta(get_the_ID(), '_lpseo_brief', true);
$lpseo_brief = is_array($lpseo_brief) ? $lpseo_brief : [];
$lpseo_english = ($lpseo_brief['language'] ?? '') === 'en-US';
$lpseo_type = isset($lpseo_brief['type']) && is_string($lpseo_brief['type']) ? $lpseo_brief['type'] : 'service';
$lpseo_category = lpseo_category($lpseo_type);
$lpseo_settings = lpseo_settings();
$lpseo_brand = lpseo_brand($lpseo_brief, $lpseo_settings);
$lpseo_cta = lpseo_resolve_cta($lpseo_brief, $lpseo_settings);
$lpseo_cta_rel = $lpseo_type === 'amazon' ? ' rel="sponsored noopener" target="_blank"' : '';

// Offer/Penawaran label keyed to first category section.
$lpseo_offer_section = array_key_first($lpseo_category['sections']);
$lpseo_labels = $lpseo_english
    ? ['service' => 'Offer', 'pricing' => 'Pricing', 'faq' => 'FAQ', 'contact' => 'Contact']
    : ['service' => 'Penawaran', 'pricing' => 'Harga', 'faq' => 'FAQ', 'contact' => 'Hubungi Kami'];
$lpseo_labels = [$lpseo_offer_section => $lpseo_english ? 'Offer' : 'Penawaran'] + $lpseo_labels;

$lpseo_products = [];
if ($lpseo_type === 'amazon') {
    $lpseo_catalog = $lpseo_brief['category_facts']['catalog'] ?? '';
    $lpseo_products = lpseo_amazon_products(is_string($lpseo_catalog) ? $lpseo_catalog : '');
    $lpseo_products = is_wp_error($lpseo_products) ? [] : $lpseo_products;
}

$lpseo_content = get_the_content();
$lpseo_lang = ($lpseo_brief['language'] ?? '') !== '' ? $lpseo_brief['language'] : get_bloginfo('language');

// Mini-site nav. Home -> LP. Blog shown only when CSP listing exists (not yet).
$lpseo_links = [($lpseo_english ? 'Home' : 'Beranda') => get_permalink()];
foreach ($lpseo_labels as $lpseo_section => $lpseo_label) {
    if (strpos($lpseo_content, 'id="lpseo-' . $lpseo_section . '"') !== false) {
        $lpseo_links[$lpseo_label] = '#lpseo-' . $lpseo_section;
    }
}
if ($lpseo_products) {
    $lpseo_links[$lpseo_english ? 'Products' : 'Produk'] = '#lpseo-products';
}

// Avoid duplicate <title>/canonical from core; plugin emits SEO once.
// When an active SEO plugin is present, defer title + metadata to it.
$lpseo_seo_plugin = lpseo_seo_plugin_active();
if (!$lpseo_seo_plugin) {
    remove_action('wp_head', '_wp_render_title_tag', 1);
}
?><!doctype html>
<html lang="<?php echo esc_attr($lpseo_lang); ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!$lpseo_seo_plugin) : ?><title><?php echo esc_html(wp_get_document_title()); ?></title><?php endif; ?>
<?php wp_head(); ?>
</head>
<body <?php body_class('lpseo-document'); ?>>
<?php wp_body_open(); ?>
<a class="lpseo-skip" href="#lpseo-main"><?php echo esc_html($lpseo_english ? 'Skip to content' : 'Lewati ke konten'); ?></a>
<?php while (have_posts()) : the_post(); ?>
    <div class="lpseo-page" id="lpseo-main">
        <nav aria-label="<?php echo esc_attr($lpseo_english ? 'Landing page menu' : 'Menu landing page'); ?>">
            <?php foreach ($lpseo_links as $lpseo_label => $lpseo_url) : ?>
                <a href="<?php echo esc_url($lpseo_url); ?>"><?php echo esc_html($lpseo_label); ?></a>
            <?php endforeach; ?>
        </nav>
        <header class="lpseo-lead">
            <div>
                <?php if ($lpseo_brand !== '') : ?><p class="lpseo-brand"><?php echo esc_html($lpseo_brand); ?></p><?php endif; ?>
                <h1><?php the_title(); ?></h1>
                <?php if (!empty($lpseo_brief['market'])) : ?><p class="lpseo-meta"><?php echo esc_html((string) $lpseo_brief['market']); ?></p><?php endif; ?>
                <?php if ($lpseo_type === 'amazon') : ?>
                    <p class="lpseo-disclosure"><?php echo esc_html($lpseo_english ? 'As an Amazon Associate I earn from qualifying purchases.' : 'Sebagai Amazon Associate, saya memperoleh komisi dari pembelian yang memenuhi syarat.'); ?></p>
                <?php endif; ?>
                <?php if ($lpseo_cta !== '') : ?>
                    <p class="lpseo-hero-cta"><a class="lpseo-cta"<?php echo $lpseo_cta_rel; ?> href="<?php echo esc_url($lpseo_cta); ?>"><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?></a></p>
                <?php endif; ?>
            </div>
            <?php
            if (has_post_thumbnail()) {
                $lpseo_thumb = get_the_post_thumbnail(get_the_ID(), 'large', ['class' => 'lpseo-cover']);
                echo $lpseo_thumb ? wp_kses_post($lpseo_thumb) : '';
            }
            ?>
        </header>
        <main id="lpseo-content">
            <?php the_content(); ?>
            <?php
            if (strpos($lpseo_content, 'lpseo-price-cards') === false) {
                $lpseo_cards = lpseo_price_cards_html($lpseo_brief);
                if ($lpseo_cards !== '') {
                    echo $lpseo_cards; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
                }
            }
            ?>
            <?php if ($lpseo_products) : ?>
                <section id="lpseo-products" class="lpseo-section" aria-labelledby="lpseo-products-title">
                    <h2 id="lpseo-products-title"><?php echo esc_html($lpseo_english ? 'Compare the products' : 'Bandingkan produk'); ?></h2>
                    <div class="lpseo-products">
                        <?php foreach ($lpseo_products as $lpseo_product) : ?>
                            <article>
                                <h3><?php echo esc_html($lpseo_product['name']); ?></h3>
                                <p><?php echo esc_html($lpseo_product['facts']); ?></p>
                                <a class="lpseo-cta" rel="sponsored noopener" target="_blank" href="<?php echo esc_url($lpseo_product['url']); ?>"><?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?></a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
        <footer class="lpseo-footer">
            <div><strong><?php echo esc_html($lpseo_brand); ?></strong>
                <p><?php echo esc_html($lpseo_brief['keyword'] ?? ''); ?></p>
            </div>
            <div>
                <?php foreach (array_slice($lpseo_links, 1, 3, true) as $lpseo_label => $lpseo_url) : ?>
                    <p><a href="<?php echo esc_url($lpseo_url); ?>"><?php echo esc_html($lpseo_label); ?></a></p>
                <?php endforeach; ?>
            </div>
            <?php if ($lpseo_cta !== '') : ?>
                <div><a class="lpseo-cta"<?php echo $lpseo_cta_rel; ?> href="<?php echo esc_url($lpseo_cta); ?>">
                    <?php echo esc_html($lpseo_category['cta'][$lpseo_english ? 1 : 0]); ?>
                </a></div>
            <?php endif; ?>
            <a class="lpseo-site-home" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($lpseo_english ? 'Main website' : 'Situs utama'); ?></a>
        </footer>
    </div>
<?php endwhile; ?>
<?php wp_footer(); ?>
</body>
</html>
