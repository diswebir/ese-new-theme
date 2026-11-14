<?php
/**
 * Open Graph tags and Organization JSON-LD from theme options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Seo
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
        add_action('wp_head', [$this, 'printOpenGraph'], 5);
        add_action('wp_head', [$this, 'printJsonLd'], 6);
    }

    public function printOpenGraph(): void
    {
        $title = wp_get_document_title();
        $url   = $this->canonical();
        $desc  = $this->description();
        $image = $this->image();

        echo '<meta property="og:locale" content="fa_IR" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr($this->ogType()) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url($url) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($this->siteName()) . '" />' . "\n";
        if ($desc !== '') {
            echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
        }
        if ($image !== '') {
            echo '<meta property="og:image" content="' . esc_url($image) . '" />' . "\n";
            echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
            echo '<meta name="twitter:image" content="' . esc_url($image) . '" />' . "\n";
        }
    }

    public function printJsonLd(): void
    {
        if (!Options::bool('seo.jsonld', true)) {
            return;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $this->siteName(),
            'url'      => home_url('/'),
        ];

        $en = Options::string('brand.site_name_en');
        if ($en !== '') {
            $data['alternateName'] = $en;
        }

        $logo = Options::int('brand.logo', 0);
        if ($logo > 0) {
            $src = wp_get_attachment_image_url($logo, 'full');
            if (is_string($src) && $src !== '') {
                $data['logo'] = $src;
            }
        }

        $phone = Options::string('contact.phone');
        if ($phone === '') {
            $phone = Options::string('contact.mobile');
        }
        if ($phone !== '') {
            $data['telephone'] = $phone;
        }

        $email = Options::string('contact.email');
        if ($email !== '') {
            $data['email'] = $email;
        }

        $address = Options::string('contact.address');
        if ($address !== '') {
            $data['address'] = [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $address,
                'addressCountry'  => 'IR',
            ];
        }

        $sameAs = [];
        foreach (['whatsapp', 'telegram', 'instagram', 'linkedin', 'aparat', 'youtube', 'x'] as $key) {
            $url = Options::string('contact.' . $key);
            if ($url !== '') {
                $sameAs[] = $url;
            }
        }
        if ($sameAs !== []) {
            $data['sameAs'] = $sameAs;
        }

        $json = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || $json === '') {
            return;
        }

        echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }

    private function siteName(): string
    {
        $name = Options::string('brand.site_name_fa');

        return $name !== '' ? $name : get_bloginfo('name');
    }

    private function ogType(): string
    {
        if (is_singular('product')) {
            return 'product';
        }
        if (is_singular()) {
            return 'article';
        }

        return 'website';
    }

    private function canonical(): string
    {
        if (is_singular()) {
            $link = get_permalink();
            return is_string($link) ? $link : home_url('/');
        }

        $url = home_url(add_query_arg([]));

        return is_string($url) ? $url : home_url('/');
    }

    private function description(): string
    {
        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
                $text = wp_strip_all_tags($excerpt);
                $text = preg_replace('/\s+/', ' ', $text) ?: $text;

                return wp_html_excerpt(trim($text), 180, '…');
            }
        }

        $tagline = Options::string('brand.tagline');
        if ($tagline !== '') {
            return $tagline;
        }

        $about = Options::string('brand.about_short');
        if ($about !== '') {
            return wp_html_excerpt($about, 180, '…');
        }

        return wp_strip_all_tags((string) get_bloginfo('description'));
    }

    private function image(): string
    {
        if (is_singular()) {
            $id = (int) get_post_thumbnail_id();
            if ($id > 0) {
                $src = wp_get_attachment_image_url($id, 'full');
                if (is_string($src) && $src !== '') {
                    return $src;
                }
            }
        }

        $og = Options::int('seo.og_image', 0);
        if ($og > 0) {
            $src = wp_get_attachment_image_url($og, 'full');
            if (is_string($src) && $src !== '') {
                return $src;
            }
        }

        $logo = Options::int('brand.logo', 0);
        if ($logo > 0) {
            $src = wp_get_attachment_image_url($logo, 'full');
            if (is_string($src) && $src !== '') {
                return $src;
            }
        }

        return '';
    }
}
