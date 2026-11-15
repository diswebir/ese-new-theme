<?php
/**
 * Global template tags.
 *
 * Thin, `function_exists()`-guarded wrappers around the classes in `inc/`.
 * Templates call these; the classes own the logic. This is the classic
 * WordPress split and keeps `templates/` free of namespaces.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'erfan_company' ) ) {
	/**
	 * Company identity (NAP + socials). The single source of contact truth.
	 *
	 * @param string $key     Optional single key.
	 * @param mixed  $default Fallback when the key is missing.
	 * @return mixed
	 */
	function erfan_company( string $key = '', $default = '' ) {
		$phone = (string) erfan_option( 'company_phone', '031-91091011' );

		$data = array(
			'name'        => (string) erfan_option( 'company_name', get_bloginfo( 'name' ) ),
			'legal_name'  => (string) erfan_option( 'company_legal_name', 'شرکت عرفان صنعت اصفهان' ),
			'phone'       => $phone,
			'phone_raw'   => (string) preg_replace( '/[^0-9+]/', '', $phone ),
			'mobile'      => (string) erfan_option( 'company_mobile', '' ),
			'whatsapp'    => (string) erfan_option( 'company_whatsapp', '' === (string) erfan_option( 'company_mobile', '' ) ? $phone : (string) erfan_option( 'company_mobile', '' ) ),
			'email'       => (string) erfan_option( 'company_email', (string) get_option( 'admin_email' ) ),
			'address'     => (string) erfan_option( 'company_address', '' ),
			'postal_code' => (string) erfan_option( 'company_postal_code', '' ),
			'hours'       => (string) erfan_option( 'company_hours', __( 'شنبه تا پنج‌شنبه، ۸:۰۰ تا ۱۷:۰۰', 'erfansanat' ) ),
			'map_embed'   => (string) erfan_option( 'company_map_embed', '' ),
			'catalog_url' => (string) erfan_option( 'catalog_url', '' ),
			'instagram'   => (string) erfan_option( 'company_instagram', '' ),
			'telegram'    => (string) erfan_option( 'company_telegram', '' ),
			'linkedin'    => (string) erfan_option( 'company_linkedin', '' ),
		);

		/**
		 * Filters the company identity array.
		 *
		 * @param array $data Identity data.
		 */
		$data = (array) apply_filters( 'erfan_sanat/company', $data );
		$data['socials'] = erfan_social_links();

		if ( '' === $key ) {
			return $data;
		}

		return array_key_exists( $key, $data ) ? $data[ $key ] : $default;
	}
}

if ( ! function_exists( 'erfan_company_info' ) ) {
	/**
	 * Backwards-compatible alias of `erfan_company()`.
	 *
	 * @param string $key     Optional single key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	function erfan_company_info( string $key = '', $default = '' ) {
		return erfan_company( $key, $default );
	}
}

if ( ! function_exists( 'erfan_social_links' ) ) {
	/**
	 * Social profile URLs, keyed by network (empty ones removed).
	 *
	 * @return array<string, string>
	 */
	function erfan_social_links(): array {
		$links = array(
			'instagram' => (string) erfan_company( 'instagram' ),
			'telegram'  => (string) erfan_company( 'telegram' ),
			'linkedin'  => (string) erfan_company( 'linkedin' ),
			'whatsapp'  => erfan_whatsapp_link(),
		);

		/**
		 * Filters the social links.
		 *
		 * @param array<string, string> $links Network => URL.
		 */
		return array_filter( (array) apply_filters( 'erfan_sanat/social_links', $links ) );
	}
}

if ( ! function_exists( 'erfan_popular_searches' ) ) {
	/**
	 * Popular search chips, from the Customizer with a sane fallback.
	 *
	 * @return string[]
	 */
	function erfan_popular_searches(): array {
		$terms = erfan_option_list( 'popular_searches' );

		if ( ! $terms ) {
			$terms = array( 'درخت', '۴۸ پره', 'درخت نوری', 'سوزنی', 'کندو', 'ریسه', 'نرم‌افزار', 'سان لایت', 'پل', 'بلوطی' );
		}

		/**
		 * Filters the popular searches.
		 *
		 * @param string[] $terms Terms.
		 */
		return array_values( (array) apply_filters( 'erfan_sanat/popular_searches', $terms ) );
	}
}

if ( ! function_exists( 'erfan_post_meta_line' ) ) {
	/**
	 * Meta line under a post/project title.
	 *
	 * @param int|null $post_id Post ID.
	 */
	function erfan_post_meta_line( ?int $post_id = null ): string {
		$post_id = $post_id ?? (int) get_the_ID();

		return \ErfanSanat\Content\Single::meta_line( $post_id );
	}
}

if ( ! function_exists( 'erfan_is_inquiry_only' ) ) {
	/**
	 * Whether a product can only be quoted (no direct online checkout).
	 *
	 * True when the product carries `erfan_inquiry_only`, when WooCommerce has
	 * no price for it, or when its category is listed in the
	 * `inquiry_only_categories` theme option.
	 *
	 * @param int $product_id Product ID.
	 */
	function erfan_is_inquiry_only( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		$flag = strtolower( trim( (string) get_post_meta( $product_id, 'erfan_inquiry_only', true ) ) );

		$inquiry = in_array( $flag, array( '1', 'true', 'yes', 'on' ), true );

		if ( ! $inquiry && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );

			if ( $product instanceof \WC_Product ) {
				$price = $product->get_price();

				if ( '' === (string) $price || null === $price ) {
					$inquiry = true;
				}
			}
		}

		if ( ! $inquiry ) {
			$categories = erfan_option_list( 'inquiry_only_categories' );

			if ( $categories && has_term( $categories, 'product_cat', $product_id ) ) {
				$inquiry = true;
			}
		}

		/**
		 * Filters whether a product is quote-only.
		 *
		 * @param bool $inquiry    Whether the product requires a quote.
		 * @param int  $product_id Product ID.
		 */
		return (bool) apply_filters( 'erfan_sanat/product/inquiry_only', $inquiry, $product_id );
	}
}

if ( ! function_exists( 'erfan_quote_url' ) ) {
	/**
	 * Quote / pre-invoice URL, optionally pre-selecting a product.
	 *
	 * @param int $product_id Product ID.
	 */
	function erfan_quote_url( int $product_id = 0 ): string {
		$base = trim( (string) erfan_option( 'quote_page_url', '' ) );

		if ( '' === $base ) {
			$page = get_page_by_path( 'pishfactor' );

			$base = $page instanceof \WP_Post ? (string) get_permalink( $page ) : home_url( '/shop/' );
		}

		if ( $product_id > 0 ) {
			$base = add_query_arg( 'product', $product_id, $base );
		}

		/**
		 * Filters the quote form URL.
		 *
		 * @param string $base       URL.
		 * @param int    $product_id Product ID.
		 */
		return (string) apply_filters( 'erfan_sanat/quote_url', $base, $product_id );
	}
}

if ( ! function_exists( 'erfan_price_html' ) ) {
	/**
	 * Price markup, or the «استعلام قیمت» state for quote-only products.
	 *
	 * @param int  $product_id Product ID.
	 * @param bool $with_wrapper Wrap in a `.price` element.
	 */
	function erfan_price_html( int $product_id, bool $with_wrapper = true ): string {
		if ( erfan_is_inquiry_only( $product_id ) ) {
			$html = sprintf(
				'<span class="price price--inquiry">%s</span>',
				esc_html__( 'استعلام قیمت', 'erfansanat' )
			);

			return $with_wrapper ? '<div class="price-wrap">' . $html . '</div>' : $html;
		}

		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product ) {
			return '';
		}

		$html = (string) $product->get_price_html();

		if ( '' === $html ) {
			return '';
		}

		return $with_wrapper ? '<div class="price-wrap">' . $html . '</div>' : $html;
	}
}

if ( ! function_exists( 'erfan_product_repeaters' ) ) {
	/**
	 * Every repeater group of a product, ready for the tabs.
	 *
	 * @param int $product_id Product ID.
	 * @return array{features: string[], specs: array<int, array{label: string, value: string}>, usages: string[], faqs: array<int, array{question: string, answer: string}>}
	 */
	function erfan_product_repeaters( int $product_id ): array {
		$data = array(
			'features' => \ErfanSanat\Data\Meta\ProductMeta::features( $product_id ),
			'specs'    => \ErfanSanat\Data\Meta\ProductMeta::specs( $product_id ),
			'usages'   => \ErfanSanat\Data\Meta\ProductMeta::usages( $product_id ),
			'faqs'     => \ErfanSanat\Data\Meta\ProductMeta::faqs( $product_id ),
		);

		/**
		 * Filters the product repeater data.
		 *
		 * @param array $data       Repeater groups.
		 * @param int   $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/repeaters', $data, $product_id );
	}
}

if ( ! function_exists( 'erfan_cart_count' ) ) {
	/**
	 * Items currently in the cart (0 without WooCommerce).
	 */
	function erfan_cart_count(): int {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0;
		}

		return (int) WC()->cart->get_cart_contents_count();
	}
}

if ( ! function_exists( 'erfan_tel_link' ) ) {
	/**
	 * `tel:` href for the company phone.
	 */
	function erfan_tel_link(): string {
		$raw = (string) erfan_company( 'phone_raw' );

		return '' !== $raw ? 'tel:' . $raw : '';
	}
}

if ( ! function_exists( 'erfan_whatsapp_link' ) ) {
	/**
	 * WhatsApp deep link, optionally pre-filled.
	 *
	 * @param string $message Message body.
	 */
	function erfan_whatsapp_link( string $message = '' ): string {
		$number = (string) preg_replace( '/[^0-9]/', '', (string) erfan_company( 'whatsapp' ) );

		if ( '' === $number ) {
			$number = (string) preg_replace( '/[^0-9]/', '', (string) erfan_company( 'phone_raw' ) );
		}

		if ( '' === $number ) {
			return '';
		}

		return 'https://wa.me/' . $number . ( '' !== $message ? '?text=' . rawurlencode( $message ) : '' );
	}
}

if ( ! function_exists( 'erfan_catalog_url' ) ) {
	/**
	 * Catalogue PDF URL (option first, then a product attachment).
	 *
	 * @param int $product_id Optional product to read `product-catalog-file` from.
	 */
	function erfan_catalog_url( int $product_id = 0 ): string {
		if ( $product_id > 0 ) {
			$url = \ErfanSanat\Data\Meta\ProductMeta::catalog_url( $product_id );

			if ( '' !== $url ) {
				return $url;
			}
		}

		$configured = (string) erfan_company( 'catalog_url' );

		if ( '' !== $configured ) {
			return $configured;
		}

		return home_url( '/wp-content/uploads/2024/07/Catalog-Erfansanat.pdf' );
	}
}

if ( ! function_exists( 'erfan_views' ) ) {
	/**
	 * Formatted view counter.
	 *
	 * @param int|null $post_id Post ID.
	 */
	function erfan_views( ?int $post_id = null ): string {
		return \ErfanSanat\Core\TemplateTags::views( $post_id );
	}
}

if ( ! function_exists( 'erfan_project_specs' ) ) {
	/**
	 * Project specification rows.
	 *
	 * @param int $project_id Project ID.
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	function erfan_project_specs( int $project_id ): array {
		return \ErfanSanat\Core\TemplateTags::project_specs( $project_id );
	}
}

if ( ! function_exists( 'erfan_product_specs' ) ) {
	/**
	 * Product identification rows.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	function erfan_product_specs( int $product_id ): array {
		return \ErfanSanat\Core\TemplateTags::product_specs( $product_id );
	}
}

if ( ! function_exists( 'erfan_product_badges' ) ) {
	/**
	 * Product badges.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{type: string, label: string}>
	 */
	function erfan_product_badges( int $product_id ): array {
		return \ErfanSanat\Core\TemplateTags::product_badges( $product_id );
	}
}

if ( ! function_exists( 'erfan_price' ) ) {
	/**
	 * Price markup (or the "استعلام قیمت" state).
	 *
	 * @param int $product_id Product ID.
	 */
	function erfan_price( int $product_id ): string {
		return erfan_price_html( $product_id );
	}
}

if ( ! function_exists( 'erfan_pagination' ) ) {
	/**
	 * Archive pagination.
	 *
	 * @param array<string, mixed> $args Overrides.
	 */
	function erfan_pagination( array $args = array() ): void {
		\ErfanSanat\Core\TemplateTags::pagination( $args );
	}
}

if ( ! function_exists( 'erfan_section_header' ) ) {
	/**
	 * Section heading block markup.
	 *
	 * @param array<string, mixed> $args Section arguments.
	 */
	function erfan_section_header( array $args ): string {
		return \ErfanSanat\Core\TemplateTags::section_header( $args );
	}
}

if ( ! function_exists( 'erfan_share_links' ) ) {
	/**
	 * Share targets for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array{key: string, label: string, url: string}>
	 */
	function erfan_share_links( int $post_id ): array {
		return \ErfanSanat\Core\TemplateTags::share_links( $post_id );
	}
}

if ( ! function_exists( 'erfan_term_thumbnail_url' ) ) {
	/**
	 * Term thumbnail URL (`thumbnail` term meta, WooCommerce fallback).
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $size     Image size.
	 * @param string $taxonomy Taxonomy.
	 */
	function erfan_term_thumbnail_url( int $term_id, string $size = 'erfan-card', string $taxonomy = '' ): string {
		return \ErfanSanat\Core\TemplateTags::term_thumbnail( $term_id, $size, $taxonomy );
	}
}

if ( ! function_exists( 'erfan_related_products' ) ) {
	/**
	 * Products attached to a project (`mortabet_mahsole_2`).
	 *
	 * @param int $project_id Project ID.
	 * @param int $limit      Maximum products.
	 * @return \WP_Post[]
	 */
	function erfan_related_products( int $project_id, int $limit = 8 ): array {
		return \ErfanSanat\Data\Meta\ProjectMeta::related_products( $project_id, $limit );
	}
}

if ( ! function_exists( 'erfan_related_projects' ) ) {
	/**
	 * Projects a product was used in (`project-ids`).
	 *
	 * @param int $product_id Product ID.
	 * @param int $limit      Maximum projects.
	 * @return \WP_Post[]
	 */
	function erfan_related_projects( int $product_id, int $limit = 6 ): array {
		return \ErfanSanat\Data\Meta\ProductMeta::related_projects( $product_id, $limit );
	}
}

if ( ! function_exists( 'erfan_product_features' ) ) {
	/**
	 * `product-feature` repeater values.
	 *
	 * @param int $product_id Product ID.
	 * @return string[]
	 */
	function erfan_product_features( int $product_id ): array {
		return \ErfanSanat\Data\Meta\ProductMeta::features( $product_id );
	}
}

if ( ! function_exists( 'erfan_product_usages' ) ) {
	/**
	 * `usage_product` repeater values.
	 *
	 * @param int $product_id Product ID.
	 * @return string[]
	 */
	function erfan_product_usages( int $product_id ): array {
		return \ErfanSanat\Data\Meta\ProductMeta::usages( $product_id );
	}
}

if ( ! function_exists( 'erfan_product_faqs' ) ) {
	/**
	 * `faq` repeater values.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{question: string, answer: string}>
	 */
	function erfan_product_faqs( int $product_id ): array {
		return \ErfanSanat\Data\Meta\ProductMeta::faqs( $product_id );
	}
}

if ( ! function_exists( 'erfan_term_faqs' ) ) {
	/**
	 * FAQ rows attached to a term.
	 *
	 * @param int $term_id Term ID.
	 * @return array<int, array{question: string, answer: string}>
	 */
	function erfan_term_faqs( int $term_id ): array {
		return \ErfanSanat\Data\Meta\TermMeta::faqs( $term_id );
	}
}

if ( ! function_exists( 'erfan_language_links' ) ) {
	/**
	 * Language switcher built from the stored hreflang URLs.
	 *
	 * @return array<string, string>
	 */
	function erfan_language_links(): array {
		$links = \ErfanSanat\Seo\Hreflang::links();

		unset( $links['x-default'] );

		$labels = array(
			'fa' => 'فارسی',
			'en' => 'English',
			'ar' => 'العربية',
		);

		$out = array();

		foreach ( $links as $locale => $url ) {
			$out[ $labels[ $locale ] ?? strtoupper( (string) $locale ) ] = (string) $url;
		}

		return $out;
	}
}

if ( ! function_exists( 'erfan_sort_options' ) ) {
	/**
	 * Sort options for a filterable archive.
	 *
	 * @param string $context `projects` or `product`.
	 * @return array<string, string>
	 */
	function erfan_sort_options( string $context = 'projects' ): array {
		if ( 'product' === $context ) {
			$options = array(
				'date'       => __( 'جدیدترین', 'erfansanat' ),
				'price'      => __( 'ارزان‌ترین', 'erfansanat' ),
				'price-desc' => __( 'گران‌ترین', 'erfansanat' ),
				'total_sales' => __( 'پرفروش‌ترین', 'erfansanat' ),
				'popularity' => __( 'محبوب‌ترین', 'erfansanat' ),
				'views'      => __( 'پربازدیدترین', 'erfansanat' ),
			);
		} else {
			$options = array(
				'newest' => __( 'جدیدترین', 'erfansanat' ),
				'oldest' => __( 'قدیمی‌ترین', 'erfansanat' ),
				'views'  => __( 'پربازدیدترین', 'erfansanat' ),
				'title'  => __( 'بر اساس حروف الفبا', 'erfansanat' ),
			);
		}

		/**
		 * Filters the archive sort options.
		 *
		 * @param array<string, string> $options Sort options.
		 * @param string                $context Context name.
		 */
		return (array) apply_filters( 'erfan_sanat/sort_options', $options, $context );
	}
}

if ( ! function_exists( 'erfan_reading_time_label' ) ) {
	/**
	 * Reading time as a Persian label.
	 *
	 * @param int|null $post_id Post ID.
	 */
	function erfan_reading_time_label( ?int $post_id = null ): string {
		return sprintf(
			/* translators: %s: number of minutes. */
			__( '%s دقیقه مطالعه', 'erfansanat' ),
			erfan_number( erfan_reading_time( $post_id ) )
		);
	}
}

if ( ! function_exists( 'erfan_search_form' ) ) {
	/**
	 * Search form markup (the theme prints its own, matching the live design).
	 *
	 * @param array<string, mixed> $args Overrides.
	 */
	function erfan_search_form( array $args = array() ): void {
		get_template_part( 'templates/parts/search-form', null, $args );
	}
}

if ( ! function_exists( 'erfan_menu' ) ) {
	/**
	 * Render a registered menu location.
	 *
	 * @param string               $location Menu location.
	 * @param array<string, mixed> $args     Walker arguments.
	 */
	function erfan_menu( string $location, array $args = array() ): void {
		\ErfanSanat\Setup\Menus::render( $location, $args );
	}
}

if ( ! function_exists( 'erfan_slider_images' ) ) {
	/**
	 * Gallery images for a project (featured image first).
	 *
	 * @param int $project_id Project ID.
	 * @return int[]
	 */
	function erfan_slider_images( int $project_id ): array {
		return \ErfanSanat\Data\Meta\ProjectMeta::gallery( $project_id );
	}
}

if ( ! function_exists( 'erfan_product_gallery' ) ) {
	/**
	 * Gallery images for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return int[]
	 */
	function erfan_product_gallery( int $product_id ): array {
		return \ErfanSanat\Data\Meta\ProductMeta::gallery( $product_id );
	}
}

if ( ! function_exists( 'erfan_provinces' ) ) {
	/**
	 * Iranian provinces for the lead forms.
	 *
	 * @return string[]
	 */
	function erfan_provinces(): array {
		$provinces = array(
			'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'اصفهان', 'البرز', 'ایلام', 'بوشهر', 'تهران',
			'چهارمحال و بختیاری', 'خراسان جنوبی', 'خراسان رضوی', 'خراسان شمالی', 'خوزستان', 'زنجان',
			'سمنان', 'سیستان و بلوچستان', 'فارس', 'قزوین', 'قم', 'کردستان', 'کرمان', 'کرمانشاه',
			'کهگیلویه و بویراحمد', 'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان',
			'همدان', 'یزد',
		);

		/**
		 * Filters the province list.
		 *
		 * @param string[] $provinces Provinces.
		 */
		return (array) apply_filters( 'erfan_sanat/provinces', $provinces );
	}
}

if ( ! function_exists( 'erfan_province_select' ) ) {
	/**
	 * Province `<select>` control used by the order / quote forms.
	 *
	 * @param string $name        Field name.
	 * @param string $selected    Selected value.
	 * @param string $placeholder Empty option label.
	 * @param bool   $required    Whether the field is required.
	 */
	function erfan_province_select( string $name = 'province', string $selected = '', string $placeholder = '', bool $required = true ): void {
		$id = 'erfan-' . sanitize_html_class( $name );

		printf(
			'<label class="field__label" for="%1$s">%2$s%3$s</label>',
			esc_attr( $id ),
			esc_html__( 'استان', 'erfansanat' ),
			$required ? ' <span class="required" aria-hidden="true">*</span>' : ''
		);

		printf(
			'<select id="%1$s" name="%2$s"%3$s>',
			esc_attr( $id ),
			esc_attr( $name ),
			$required ? ' required' : ''
		);

		printf( '<option value="">%s</option>', esc_html( '' !== $placeholder ? $placeholder : __( 'انتخاب کنید', 'erfansanat' ) ) );

		foreach ( erfan_provinces() as $province ) {
			printf(
				'<option value="%1$s"%2$s>%1$s</option>',
				esc_attr( $province ),
				selected( $selected, $province, false )
			);
		}

		echo '</select>';
	}
}

if ( ! function_exists( 'erfan_product_quote_button' ) ) {
	/**
	 * Quote / buy button pair for a product card.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $style      Button style modifier.
	 */
	function erfan_product_quote_button( int $product_id, string $style = 'accent' ): void {
		$label = erfan_is_inquiry_only( $product_id )
			? __( 'استعلام قیمت', 'erfansanat' )
			: __( 'مشاهده و خرید', 'erfansanat' );

		printf(
			'<a class="btn btn--%1$s btn--sm" href="%2$s">%3$s<span>%4$s</span></a>',
			esc_attr( $style ),
			esc_url( (string) get_permalink( $product_id ) ),
			erfan_icon( 'eye', array( 'size' => 16 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $label )
		);
	}
}

if ( ! function_exists( 'erfan_quote_link' ) ) {
	/**
	 * Pre-invoice / quote form URL, optionally pre-selecting a product.
	 *
	 * @param int $product_id Product ID.
	 */
	function erfan_quote_link( int $product_id = 0 ): string {
		return erfan_quote_url( $product_id );
	}
}
