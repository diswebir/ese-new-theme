<?php
/**
 * Theme supports, menus, WooCommerce, image sizes.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Admin\ContentImport;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Setup
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('after_setup_theme', [$this, 'setup']);
        add_action('after_setup_theme', [$this, 'contentWidth'], 0);
        add_action('widgets_init', [$this, 'widgets']);
        add_action('after_switch_theme', [$this, 'onSwitch']);
        add_action('before_woocommerce_init', [$this, 'declareWooCompatibility']);
    }

    public function setup(): void
    {
        load_theme_textdomain(
            ERFAN_SANAT_PRO_TEXTDOMAIN,
            ERFAN_SANAT_PRO_DIR . 'languages'
        );

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('automatic-feed-links');
        add_theme_support('customize-selective-refresh-widgets');
        add_theme_support('align-wide');
        add_theme_support('responsive-embeds');
        add_theme_support('custom-logo', [
            'height'      => 120,
            'width'       => 360,
            'flex-height' => true,
            'flex-width'  => true,
        ]);
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
            'navigation-widgets',
        ]);

        add_theme_support('woocommerce');

        remove_theme_support('block-templates');
        remove_theme_support('block-template-parts');
        remove_theme_support('core-block-patterns');

        register_nav_menus([
            'main-mega-menu' => __('منوی اصلی مگا منو', 'erfansanat-pro'),
            'فهرست موبایل'   => __('فهرست موبایل', 'erfansanat-pro'),
            'landing'        => __('منوی لندینگ', 'erfansanat-pro'),
        ]);

        add_image_size('esp-card', 800, 600, true);
        add_image_size('esp-project-hero', 1600, 900, true);
        add_image_size('esp-product-gallery', 900, 900, true);
        add_image_size('esp-admin-thumb', 160, 160, true);

        $stored = (string) get_option('esp_theme_version', '');
        if ($stored !== ERFAN_SANAT_PRO_VERSION) {
            update_option('esp_theme_version', ERFAN_SANAT_PRO_VERSION, false);
            add_action('init', static function (): void {
                flush_rewrite_rules(false);
            }, 99);
            add_action('admin_init', static function (): void {
                $flag = 'esp_seeded_' . ERFAN_SANAT_PRO_VERSION;
                if (get_option($flag)) {
                    return;
                }
                ContentImport::instance()->run([
                    'images'    => false,
                    'pages'     => true,
                    'woo'       => true,
                    'reading'   => true,
                    'menus'     => true,
                    'overwrite' => false,
                ]);
                update_option($flag, time(), false);
            });
        }
    }

    public function contentWidth(): void
    {
        $GLOBALS['content_width'] = max(960, min(1600, Options::int('appearance.container', 1280)));
    }

    public function widgets(): void
    {
        $areas = [
            'footer-1' => __('فوتر — ستون ۱', 'erfansanat-pro'),
            'footer-2' => __('فوتر — ستون ۲', 'erfansanat-pro'),
            'footer-3' => __('فوتر — ستون ۳', 'erfansanat-pro'),
            'shop'     => __('سایدبار فروشگاه', 'erfansanat-pro'),
            'blog'     => __('سایدبار بلاگ', 'erfansanat-pro'),
        ];

        foreach ($areas as $id => $name) {
            register_sidebar([
                'name'          => $name,
                'id'            => $id,
                'description'   => $name,
                'before_widget' => '<section id="%1$s" class="widget %2$s">',
                'after_widget'  => '</section>',
                'before_title'  => '<h3 class="widget-title">',
                'after_title'   => '</h3>',
            ]);
        }
    }

    public function onSwitch(): void
    {
        ContentImport::instance()->run([
            'images'    => false,
            'pages'     => true,
            'woo'       => true,
            'reading'   => true,
            'menus'     => true,
            'overwrite' => false,
        ]);
    }

    public function declareWooCompatibility(): void
    {
        if (!class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            return;
        }

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            ERFAN_SANAT_PRO_FILE,
            true
        );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'cart_checkout_blocks',
            ERFAN_SANAT_PRO_FILE,
            false
        );
    }
}
