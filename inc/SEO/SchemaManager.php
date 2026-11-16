<?php
/**
 * SEO & Schema Manager Module.
 * Generates lightweight, compliant JSON-LD structured data for Google & SEOPress.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class SchemaManager {

    /**
     * Initialize SchemaManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register hooks.
     */
    public function registerHooks(): void {
        add_action('wp_head', [$this, 'outputJsonLdSchemas'], 20);
    }

    /**
     * Output JSON-LD Schemas in head.
     */
    public function outputJsonLdSchemas(): void {
        $schemas = [];

        // 1. Organization Schema
        $schemas[] = $this->getOrganizationSchema();

        // 2. Website & SearchAction Schema (homepage)
        if (is_front_page() || is_home()) {
            $schemas[] = $this->getWebsiteSchema();
        }

        // 3. Product Schema on Single Product
        if (function_exists('is_product') && is_product()) {
            $productSchema = $this->getProductSchema();
            if ($productSchema) {
                $schemas[] = $productSchema;
            }
        }

        // 4. BreadcrumbList Schema on Singular & Archive pages
        if (!is_front_page()) {
            $breadcrumbSchema = $this->getBreadcrumbSchema();
            if ($breadcrumbSchema) {
                $schemas[] = $breadcrumbSchema;
            }
        }

        foreach ($schemas as $schema) {
            if (!empty($schema)) {
                echo "\n<!-- JSON-LD Structured Data: Erfan Sanat -->\n";
                echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "</script>\n";
            }
        }
    }

    /**
     * Get Organization Schema.
     *
     * @return array<string, mixed>
     */
    protected function getOrganizationSchema(): array {
        $name    = function_exists('es_option') ? es_option('site_title', 'عرفان صنعت اصفهان') : get_bloginfo('name');
        $phone   = function_exists('es_option') ? es_option('phone_sales', '09137976915') : '';
        $email   = function_exists('es_option') ? es_option('email_contact', 'info@erfansanat.com') : '';
        $address = function_exists('es_option') ? es_option('address_factory', 'اصفهان، شهرک صنعتی برق و الکترونیک') : '';

        return [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $name,
            'url'      => home_url('/'),
            'logo'     => function_exists('es_option') ? es_option('site_logo', home_url('/assets/images/logo.png')) : home_url('/assets/images/logo.png'),
            'contactPoint' => [
                '@type'       => 'ContactPoint',
                'telephone'   => $phone,
                'contactType' => 'customer service',
                'areaServed'  => 'IR',
                'availableLanguage' => ['Persian', 'English', 'Arabic'],
            ],
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $address,
                'addressLocality' => 'Isfahan',
                'addressCountry'  => 'IR',
            ],
        ];
    }

    /**
     * Get WebSite Schema with Sitelinks Searchbox.
     *
     * @return array<string, mixed>
     */
    protected function getWebsiteSchema(): array {
        return [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => get_bloginfo('name'),
            'url'      => home_url('/'),
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => home_url('/?s={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Get Product Schema.
     *
     * @return array<string, mixed>|null
     */
    protected function getProductSchema(): ?array {
        global $product;
        if (!is_a($product, 'WC_Product')) {
            $product = wc_get_product(get_the_ID());
        }

        if (!$product) {
            return null;
        }

        $image = wp_get_attachment_image_url($product->get_image_id(), 'full') ?: '';

        return [
            '@context'    => 'https://schema.org/',
            '@type'       => 'Product',
            'name'        => $product->get_name(),
            'image'       => $image ? [$image] : [],
            'description' => wp_strip_all_tags($product->get_short_description() ?: $product->get_description()),
            'sku'         => $product->get_sku() ?: (string) $product->get_id(),
            'brand'       => [
                '@type' => 'Brand',
                'name'  => 'عرفان صنعت اصفهان',
            ],
            'offers'      => [
                '@type'         => 'Offer',
                'url'           => get_permalink($product->get_id()),
                'priceCurrency' => 'IRR',
                'price'         => $product->get_price() ?: '0',
                'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ];

        // Append aggregateRating only when real reviews exist
        if ($product->get_rating_count() > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => number_format((float) $product->get_average_rating(), 1),
                'reviewCount' => $product->get_rating_count(),
                'bestRating'  => '5',
                'worstRating' => '1',
            ];
        }

        return $schema;
    }

    /**
     * Get BreadcrumbList Schema.
     *
     * @return array<string, mixed>|null
     */
    protected function getBreadcrumbSchema(): ?array {
        $itemList = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'صفحه اصلی',
                'item'     => home_url('/'),
            ],
        ];

        $pos = 2;

        if (is_singular('product')) {
            $terms = get_the_terms(get_the_ID(), 'product_cat');
            if (!empty($terms) && !is_wp_error($terms)) {
                $mainTerm = $terms[0];
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos++,
                    'name'     => $mainTerm->name,
                    'item'     => get_term_link($mainTerm),
                ];
            }
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => get_the_title(),
                'item'     => get_permalink(),
            ];
        } elseif (is_singular('projects')) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'پروژه‌ها',
                'item'     => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            ];
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => get_the_title(),
                'item'     => get_permalink(),
            ];
        } elseif (is_singular('post')) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => get_permalink(get_option('page_for_posts')) ?: home_url('/blog/'),
            ];
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => get_the_title(),
                'item'     => get_permalink(),
            ];
        } elseif (is_page()) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => get_the_title(),
                'item'     => get_permalink(),
            ];
        }

        if (count($itemList) <= 1) {
            return null;
        }

        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $itemList,
        ];
    }
}
