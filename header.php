<?php
/**
 * The header template for Erfan Sanat theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php
    $hreflangEnabled = function_exists('es_is_on') ? es_is_on('hreflang_enable', true) : true;
    $externalSeoActive = class_exists('\ErfanSanat\Theme\SEO\MetaManager')
        && \ErfanSanat\Theme\SEO\MetaManager::isExternalSeoActive();
    $isNoindexPage = (class_exists('\ErfanSanat\Theme\SEO\MetaManager') && method_exists('\ErfanSanat\Theme\SEO\MetaManager', 'isNoindexRequest') && \ErfanSanat\Theme\SEO\MetaManager::isNoindexRequest())
        || is_404()
        || is_search()
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page());

    if ($hreflangEnabled && !$externalSeoActive && !$isNoindexPage && apply_filters('erfansanat_enable_hreflang', true)) {
        $hrefFa = '';
        $hrefEn = '';
        $hrefAr = '';

        if (is_singular()) {
            $postId = get_the_ID();
            $hrefFa = (string) get_post_meta($postId, 'hrefmeta_fa', true);
            $hrefEn = (string) get_post_meta($postId, 'hrefmeta_en', true);
            $hrefAr = (string) get_post_meta($postId, 'hrefmeta_ar', true);
            if (empty($hrefFa)) {
                $hrefFa = get_permalink($postId) ?: '';
            }
        } elseif (is_tax() || is_category() || is_tag()) {
            $termId = get_queried_object_id();
            if ($termId) {
                $hrefFa = (string) get_term_meta($termId, 'hrefmeta_fa', true);
                $hrefEn = (string) get_term_meta($termId, 'hrefmeta_en', true);
                $hrefAr = (string) get_term_meta($termId, 'hrefmeta_ar', true);
                if (empty($hrefFa)) {
                    $termLink = get_term_link($termId);
                    if (!is_wp_error($termLink)) {
                        $hrefFa = $termLink;
                    }
                }
            }
        } elseif (is_front_page()) {
            $hrefFa = home_url('/');
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $hrefFa = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
        } elseif (is_post_type_archive('projects')) {
            $hrefFa = get_post_type_archive_link('projects') ?: home_url('/projects/');
        } elseif (is_home()) {
            $hrefFa = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
        } else {
            global $wp;
            $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
            $hrefFa = home_url($req ? '/' . $req . '/' : '/');
        }

        // Preserve pagination on non-singular archives so hreflang matches canonical
        if (!is_singular() && $hrefFa !== '') {
            $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
            if ($paged > 1) {
                $hrefFa = trailingslashit(strtok($hrefFa, '?')) . 'page/' . $paged . '/';
            }
        }

        // SEO-01: only absolute http(s) URLs are valid hreflang targets, and a
        // target that the theme itself marks noindex must not be advertised.
        $filterAlternate = static function (string $url): string {
            $url = trim($url);
            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                return '';
            }
            $path = (string) parse_url($url, PHP_URL_PATH);
            if (preg_match('#^/(en|ar)(/|$)#i', $path)) {
                return '';
            }
            // No live en/ar version on this host (legacy paths 301 to fa);
            // only a genuinely external language site may be advertised.
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $homeHost = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
            if ($host === $homeHost && preg_match('#^/(en|ar)(/|$)#i', $path)) {
                return '';
            }

            return $url;
        };

        $hrefFa = $filterAlternate($hrefFa);
        $hrefEn = $filterAlternate($hrefEn);
        $hrefAr = $filterAlternate($hrefAr);
        $homeHost = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
        foreach (['hrefEn', 'hrefAr'] as $altVar) {
            if ($$altVar !== '' && strtolower((string) parse_url($$altVar, PHP_URL_HOST)) === $homeHost) {
                $$altVar = '';
            }
        }

        // Only emit hreflang cluster when at least one alternate language URL exists
        if (!empty($hrefEn) || !empty($hrefAr)) {
            if (!empty($hrefFa)) {
                echo '<link rel="alternate" hreflang="fa" href="' . esc_url($hrefFa) . "\" />\n";
                echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($hrefFa) . "\" />\n";
            }
            if (!empty($hrefEn)) {
                echo '<link rel="alternate" hreflang="en" href="' . esc_url($hrefEn) . "\" />\n";
            }
            if (!empty($hrefAr)) {
                echo '<link rel="alternate" hreflang="ar" href="' . esc_url($hrefAr) . "\" />\n";
            }
        }
    }
    ?>
    <?php wp_head(); ?>
</head>
<?php
$esIsCanvas = function_exists('is_page_template') && is_page_template('elementor_canvas');
?>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="es-skip-link screen-reader-text" href="#main-content"><?php esc_html_e('پرش به محتوای اصلی', 'erfansanat'); ?></a>

<div id="root">
    <div id="site-wrapper" class="relative min-h-screen overflow-x-clip selection:bg-emerald-600 selection:text-white">
        <?php if (!$esIsCanvas) : ?>
        <!-- Background light grids & ambient gradient blur blobs -->
        <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
            <?php if (!function_exists('es_is_on') || es_is_on('ambient_blobs', true)) : ?>
            <div data-es-ambient-blobs="true" class="es-ambient-blobs-layer pointer-events-none absolute inset-0">
                <div class="es-ambient-blob es-ambient-blob--1 absolute -top-36 right-[5%] h-[36rem] w-[36rem] rounded-full bg-[radial-gradient(circle,rgba(167,243,208,0.38)_0%,transparent_70%)]"></div>
                <div class="es-ambient-blob es-ambient-blob--2 absolute top-[32%] -left-32 h-[32rem] w-[32rem] rounded-full bg-[radial-gradient(circle,rgba(204,251,241,0.45)_0%,transparent_70%)]"></div>
                <div class="es-ambient-blob es-ambient-blob--3 absolute bottom-[10%] right-[18%] h-[34rem] w-[34rem] rounded-full bg-[radial-gradient(circle,rgba(220,252,231,0.5)_0%,transparent_70%)]"></div>
            </div>
            <?php endif; ?>
            <?php
            $esUseGlobalDotGrid = (!function_exists('es_is_on') || es_is_on('grid_overlay', true))
                && !(function_exists('is_front_page') && is_front_page());
            if ($esUseGlobalDotGrid) :
            ?>
            <div class="light-dot-grid absolute inset-0 opacity-60"></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="relative">
            <?php
            if (!$esIsCanvas && (!function_exists('es_elementor_do_location') || !es_elementor_do_location('header'))) {
                get_template_part('template-parts/header/site-header');
            }
            ?>
