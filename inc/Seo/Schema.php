<?php
/**
 * Structured data (Schema.org / JSON-LD).
 *
 * A single `@graph` per request, so Google never has to reconcile competing
 * fragments:
 *
 *   Organization / LocalBusiness · WebSite + SearchAction · WebPage
 *   BreadcrumbList · Product (with GTIN, mpn, offers, ratings, properties)
 *   CreativeWork (projects) · BlogPosting (articles) · FAQPage · ItemList
 *
 * WooCommerce's own structured data is switched off when this module is active
 * so the two never contradict each other.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Seo;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\ProjectMeta;
use ErfanSanat\Data\Meta\TermMeta;
use ErfanSanat\UI\Breadcrumbs;

defined( 'ABSPATH' ) || exit;

/**
 * JSON-LD output.
 */
final class Schema implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'output' ), 5 );

		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		/* Replace WooCommerce's fragments with our unified graph. */
		add_filter( 'woocommerce_structured_data_product', array( $this, 'mute' ) );
		add_filter( 'woocommerce_structured_data_website', array( $this, 'mute' ) );
		add_filter( 'woocommerce_structured_data_breadcrumblist', array( $this, 'mute' ) );
		add_filter( 'woocommerce_structured_data_review', array( $this, 'mute' ) );
		add_filter( 'woocommerce_structured_data_order', array( $this, 'mute' ) );
	}

	/**
	 * Return an empty dataset to WooCommerce.
	 *
	 * @param mixed $data Incoming data.
	 * @return array<mixed>
	 */
	public function mute( $data ): array {
		return array();
	}

	/**
	 * Print the JSON-LD block.
	 */
	public function output(): void {
		if ( ! erfan_option( 'enable_schema', true ) ) {
			return;
		}

		$graph = self::graph();

		if ( ! $graph ) {
			return;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graph,
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			)
		);
	}

	/**
	 * Build the graph for the current request.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function graph(): array {
		$graph = array(
			self::organization(),
			self::website(),
			self::webpage(),
		);

		$breadcrumb = self::breadcrumb_list();

		if ( $breadcrumb ) {
			$graph[] = $breadcrumb;
		}

		if ( is_singular( 'product' ) ) {
			$product = self::product( (int) get_the_ID() );

			if ( $product ) {
				$graph[] = $product;
			}
		} elseif ( is_singular( 'projects' ) ) {
			$project = self::project( (int) get_the_ID() );

			if ( $project ) {
				$graph[] = $project;
			}
		} elseif ( is_singular( 'post' ) ) {
			$graph[] = self::article( (int) get_the_ID() );
		}

		$faq = self::faq_page();

		if ( $faq ) {
			$graph[] = $faq;
		}

		$list = self::item_list();

		if ( $list ) {
			$graph[] = $list;
		}

		/**
		 * Filters the structured-data graph.
		 *
		 * @param array $graph Graph nodes.
		 */
		return array_values( array_filter( (array) apply_filters( 'erfan_sanat/schema/graph', $graph ) ) );
	}

	/**
	 * Organization / LocalBusiness node.
	 *
	 * @return array<string, mixed>
	 */
	private static function organization(): array {
		$company = erfan_company();

		$node = array(
			'@type'       => '' !== (string) $company['address'] ? array( 'Organization', 'LocalBusiness' ) : 'Organization',
			'@id'         => home_url( '/#organization' ),
			'name'        => (string) $company['name'],
			'legalName'   => (string) $company['legal_name'],
			'url'         => home_url( '/' ),
			'description' => (string) get_bloginfo( 'description' ),
			'foundingDate' => '1390',
			'areaServed'  => array_map(
				static fn ( string $province ): array => array(
					'@type' => 'AdministrativeArea',
					'name'  => $province,
				),
				array_slice( erfan_provinces(), 0, 31 )
			),
			'knowsAbout'  => array(
				'نورپردازی شهری',
				'تونل نوری',
				'درخت نوری',
				'گوی نورانی',
				'ریسه‌های نورپردازی',
				'پوینت لایت و پیکسل',
				'المان‌های حجمی',
			),
		);

		$logo = (int) get_theme_mod( 'custom_logo' );

		if ( $logo > 0 ) {
			$src = wp_get_attachment_image_url( $logo, 'full' );

			if ( $src ) {
				$node['logo'] = array(
					'@type' => 'ImageObject',
					'url'   => (string) $src,
				);
			}
		}

		if ( '' !== (string) $company['phone_raw'] ) {
			$node['telephone'] = (string) $company['phone_raw'];
			$node['contactPoint'] = array(
				array(
					'@type'             => 'ContactPoint',
					'telephone'         => (string) $company['phone_raw'],
					'contactType'       => 'sales',
					'areaServed'        => 'IR',
					'availableLanguage' => array( 'fa', 'en' ),
				),
			);
		}

		if ( '' !== (string) $company['email'] && is_email( (string) $company['email'] ) ) {
			$node['email'] = (string) $company['email'];
		}

		if ( '' !== (string) $company['address'] ) {
			$node['address'] = array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => (string) $company['address'],
				'addressLocality' => 'اصفهان',
				'addressRegion'   => 'اصفهان',
				'postalCode'      => (string) $company['postal_code'],
				'addressCountry'  => 'IR',
			);
		}

		if ( '' !== (string) $company['hours'] ) {
			$node['openingHours'] = (string) $company['hours'];
		}

		$socials = array_values( array_filter( erfan_social_links() ) );

		if ( $socials ) {
			$node['sameAs'] = array_values( array_map( 'esc_url_raw', $socials ) );
		}

		$catalog = (string) $company['catalog_url'];

		if ( '' !== $catalog ) {
			$node['hasOfferCatalog'] = array(
				'@type' => 'OfferCatalog',
				'name'  => __( 'کاتالوگ تجهیزات نورپردازی', 'erfansanat' ),
				'url'   => esc_url_raw( $catalog ),
			);
		}

		return $node;
	}

	/**
	 * WebSite node with the site search action.
	 *
	 * @return array<string, mixed>
	 */
	private static function website(): array {
		$node = array(
			'@type'      => 'WebSite',
			'@id'        => home_url( '/#website' ),
			'url'        => home_url( '/' ),
			'name'       => (string) get_bloginfo( 'name' ),
			'inLanguage' => (string) get_bloginfo( 'language' ),
			'publisher'  => array( '@id' => home_url( '/#organization' ) ),
			'potentialAction' => array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => home_url( '/?s={search_term_string}' ),
					),
					'query-input' => 'required name=search_term_string',
				),
			),
		);

		return $node;
	}

	/**
	 * WebPage node.
	 *
	 * @return array<string, mixed>
	 */
	private static function webpage(): array {
		$canonical = Meta::canonical();

		$node = array(
			'@type'      => 'WebPage',
			'@id'        => $canonical . '#webpage',
			'url'        => $canonical,
			'name'       => wp_get_document_title(),
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			'inLanguage' => (string) get_bloginfo( 'language' ),
			'description' => Meta::description(),
			'breadcrumb' => array( '@id' => $canonical . '#breadcrumb' ),
		);

		$image = Meta::image();

		if ( '' !== $image ) {
			$node['primaryImageOfPage'] = array(
				'@type' => 'ImageObject',
				'url'   => $image,
			);
		}

		return $node;
	}

	/**
	 * BreadcrumbList node from the shared trail.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function breadcrumb_list(): ?array {
		$trail = Breadcrumbs::trail();

		if ( count( $trail ) < 2 ) {
			return null;
		}

		$items = array();

		foreach ( array_values( $trail ) as $index => $crumb ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => (string) $crumb['label'],
				'item'     => esc_url_raw( (string) $crumb['url'] ),
			);
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => Meta::canonical() . '#breadcrumb',
			'itemListElement' => $items,
		);
	}

	/**
	 * Product node.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>|null
	 */
	private static function product( int $product_id ): ?array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product ) {
			return null;
		}

		$gallery = ProductMeta::gallery( $product_id );
		$images  = array();

		foreach ( $gallery as $image_id ) {
			$url = wp_get_attachment_image_url( $image_id, 'erfan-product-zoom' );

			if ( $url ) {
				$images[] = (string) $url;
			}
		}

		$node = array(
			'@type'       => 'Product',
			'@id'         => (string) get_permalink( $product_id ) . '#product',
			'name'        => get_the_title( $product_id ),
			'url'         => (string) get_permalink( $product_id ),
			'description' => Meta::description(),
			'sku'         => (string) ( $product->get_sku() ?: get_post_meta( $product_id, 'product_id', true ) ),
			'mpn'         => (string) get_post_meta( $product_id, 'national_code', true ),
			'gtin'        => (string) get_post_meta( $product_id, 'gs1_id', true ),
			'brand'       => array( '@id' => home_url( '/#organization' ) ),
			'manufacturer' => array( '@id' => home_url( '/#organization' ) ),
			'category'    => wp_strip_all_tags( wc_get_product_category_list( $product_id, ' › ' ) ),
		);

		if ( $images ) {
			$node['image'] = $images;
		}

		$subtitle = ProductMeta::subtitle( $product_id );

		if ( '' !== $subtitle ) {
			$node['alternativeHeadline'] = $subtitle;
		}

		$english = (string) get_post_meta( $product_id, 'english_titl', true );

		if ( '' !== $english ) {
			$node['alternateName'] = $english;
		}

		/* Additional identifiers (HS / ISIC / CPC) as PropertyValues. */
		$properties = array();

		foreach ( array(
			'hs_id'   => __( 'کد تعرفه گمرکی (HS)', 'erfansanat' ),
			'isic_id' => __( 'کد ISIC', 'erfansanat' ),
			'cpc_id'  => __( 'کد CPC', 'erfansanat' ),
		) as $key => $label ) {
			$value = (string) get_post_meta( $product_id, $key, true );

			if ( '' !== $value ) {
				$properties[] = array(
					'@type' => 'PropertyValue',
					'name'  => $label,
					'value' => $value,
				);
			}
		}

		foreach ( ProductMeta::specs( $product_id ) as $spec ) {
			if ( '' === (string) $spec['label'] ) {
				continue;
			}

			$properties[] = array(
				'@type' => 'PropertyValue',
				'name'  => (string) $spec['label'],
				'value' => (string) $spec['value'],
			);
		}

		if ( $properties ) {
			$node['additionalProperty'] = $properties;
		}

		/* Offers — only for products that can actually be purchased online. */
		if ( ! erfan_is_inquiry_only( $product_id ) && '' !== (string) $product->get_price() ) {
			$node['offers'] = array(
				'@type'         => 'Offer',
				'url'           => (string) get_permalink( $product_id ),
				'priceCurrency' => (string) get_woocommerce_currency(),
				'price'         => (string) wc_get_price_to_display( $product ),
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition' => 'https://schema.org/NewCondition',
				'seller'        => array( '@id' => home_url( '/#organization' ) ),
				'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+1 year' ) ),
			);
		} else {
			$node['offers'] = array(
				'@type'         => 'Offer',
				'url'           => (string) get_permalink( $product_id ),
				'priceCurrency' => (string) get_woocommerce_currency(),
				'availability'  => 'https://schema.org/InStock',
				'priceSpecification' => array(
					'@type'         => 'PriceSpecification',
					'priceCurrency' => (string) get_woocommerce_currency(),
					'description'   => __( 'قیمت بر اساس متراژ و شرایط پروژه؛ استعلام بگیرید.', 'erfansanat' ),
				),
				'seller'        => array( '@id' => home_url( '/#organization' ) ),
			);
		}

		/* Aggregate rating from WooCommerce reviews. */
		$average = (float) $product->get_average_rating();
		$count   = (int) $product->get_review_count();

		if ( $average > 0 && $count > 0 ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (string) round( $average, 2 ),
				'reviewCount' => $count,
				'bestRating'  => '5',
				'worstRating' => '1',
			);
		}

		$projects = ProductMeta::related_projects( $product_id, 5 );

		if ( $projects ) {
			$node['isRelatedTo'] = array_map(
				static fn ( \WP_Post $project ): array => array(
					'@type' => 'CreativeWork',
					'name'  => get_the_title( $project ),
					'url'   => (string) get_permalink( $project ),
				),
				$projects
			);
		}

		$usages = ProductMeta::usage_terms( $product_id, 8 );

		if ( $usages ) {
			$node['audience'] = array(
				'@type'      => 'BusinessAudience',
				'name'       => implode( '، ', wp_list_pluck( $usages, 'name' ) ),
			);
		}

		return $node;
	}

	/**
	 * Project (CreativeWork) node.
	 *
	 * @param int $project_id Project ID.
	 * @return array<string, mixed>|null
	 */
	private static function project( int $project_id ): ?array {
		$gallery = ProjectMeta::gallery( $project_id );
		$images  = array();

		foreach ( $gallery as $image_id ) {
			$url = wp_get_attachment_image_url( $image_id, 'erfan-hero' );

			if ( $url ) {
				$images[] = (string) $url;
			}
		}

		$node = array(
			'@type'       => 'CreativeWork',
			'@id'         => (string) get_permalink( $project_id ) . '#project',
			'name'        => get_the_title( $project_id ),
			'url'         => (string) get_permalink( $project_id ),
			'description' => Meta::description(),
			'creator'     => array( '@id' => home_url( '/#organization' ) ),
			'dateModified' => (string) get_the_modified_date( DATE_W3C, $project_id ),
		);

		if ( $images ) {
			$node['image'] = $images;
		}

		$finish = ProjectMeta::finish_time_iso( $project_id );

		if ( '' !== $finish ) {
			$node['dateCreated'] = $finish;
		}

		$cities = get_the_terms( $project_id, 'city' );

		if ( is_array( $cities ) && $cities ) {
			$node['locationCreated'] = array(
				'@type'   => 'Place',
				'name'    => $cities[0]->name,
				'address' => array(
					'@type'           => 'PostalAddress',
					'addressLocality' => $cities[0]->name,
					'addressCountry'  => 'IR',
				),
			);
		}

		$types = get_the_terms( $project_id, 'project_type' );

		if ( is_array( $types ) && $types ) {
			$node['about']   = wp_list_pluck( $types, 'name' );
			$node['keywords'] = implode( '، ', wp_list_pluck( $types, 'name' ) );
		}

		$products = ProjectMeta::related_products( $project_id, 10 );

		if ( $products ) {
			$node['mentions'] = array_map(
				static fn ( \WP_Post $product ): array => array(
					'@type' => 'Product',
					'name'  => get_the_title( $product ),
					'url'   => (string) get_permalink( $product ),
				),
				$products
			);
		}

		return $node;
	}

	/**
	 * Blog post node.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	private static function article( int $post_id ): array {
		$image  = (int) get_post_thumbnail_id( $post_id );
		$author = (int) get_post_field( 'post_author', $post_id );

		$node = array(
			'@type'            => 'BlogPosting',
			'@id'              => (string) get_permalink( $post_id ) . '#article',
			'headline'         => get_the_title( $post_id ),
			'url'              => (string) get_permalink( $post_id ),
			'mainEntityOfPage' => array( '@id' => Meta::canonical() . '#webpage' ),
			'datePublished'    => (string) get_the_date( DATE_W3C, $post_id ),
			'dateModified'     => (string) get_the_modified_date( DATE_W3C, $post_id ),
			'description'      => Meta::description(),
			'inLanguage'       => (string) get_bloginfo( 'language' ),
			'publisher'        => array( '@id' => home_url( '/#organization' ) ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => (string) get_the_author_meta( 'display_name', $author ),
				'url'   => (string) get_author_posts_url( $author ),
			),
			'wordCount'        => str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) ),
		);

		if ( $image > 0 ) {
			$url = wp_get_attachment_image_url( $image, 'erfan-hero' );

			if ( $url ) {
				$node['image'] = array( (string) $url );
			}
		}

		$categories = get_the_category( $post_id );

		if ( is_array( $categories ) && $categories ) {
			$node['articleSection'] = $categories[0]->name;
		}

		return $node;
	}

	/**
	 * FAQPage node built from the FAQ repeaters.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function faq_page(): ?array {
		$faqs = array();

		if ( is_singular( 'product' ) ) {
			$faqs = ProductMeta::faqs( (int) get_the_ID() );
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$faqs = TermMeta::faqs( (int) $term->term_id );
			}
		}

		if ( ! $faqs ) {
			return null;
		}

		$items = array();

		foreach ( $faqs as $faq ) {
			$question = trim( wp_strip_all_tags( (string) ( $faq['question'] ?? '' ) ) );
			$answer   = trim( wp_strip_all_tags( (string) ( $faq['answer'] ?? '' ) ) );

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$items[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}

		if ( ! $items ) {
			return null;
		}

		return array(
			'@type'      => 'FAQPage',
			'@id'        => Meta::canonical() . '#faq',
			'mainEntity' => $items,
		);
	}

	/**
	 * ItemList node for archives (helps Google understand paginated listings).
	 *
	 * @return array<string, mixed>|null
	 */
	private static function item_list(): ?array {
		if ( ! is_archive() && ! is_home() && ! is_search() ) {
			return null;
		}

		$entries = array();
		$position = 1;

		while ( have_posts() && $position <= 20 ) {
			the_post();

			$entries[] = array(
				'@type'    => 'ListItem',
				'position' => $position,
				'url'      => (string) get_permalink(),
				'name'     => get_the_title(),
			);

			$position++;
		}

		rewind_posts();

		if ( ! $entries ) {
			return null;
		}

		return array(
			'@type'           => 'ItemList',
			'@id'             => Meta::canonical() . '#itemlist',
			'numberOfItems'   => count( $entries ),
			'itemListElement' => $entries,
		);
	}
}
