<?php
/**
 * Front page data.
 *
 * Builds every section of the homepage as a plain array, so `front-page.php`
 * (and the static design preview built by `tools/preview.mjs`) render exactly
 * the same markup with exactly the same data.
 *
 * The fallback content mirrors the live site's own structure: the same six
 * hero product families, the same three category tiles and the same six trust
 * badges. Nothing is invented that the business does not already publish.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Homepage sections.
 */
final class FrontPage {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'erfan_sanat/front/hero_types', array( $this, 'render_hero_types' ) );
		add_action( 'erfan_sanat/front/trust_badges', array( $this, 'render_trust_badges' ) );
	}

	/**
	 * Hero product-family links. Resolved against real terms when they exist.
	 *
	 * @return array<int, array{label: string, icon: string, url: string}>
	 */
	public static function hero_types(): array {
		$defaults = array(
			array(
				'label'    => 'ریسه بلوطی',
				'icon'     => 'cable',
				'taxonomy' => 'product_cat',
				'slug'     => 'hazelnut-thread',
			),
			array(
				'label'    => 'ریسه فندقی',
				'icon'     => 'sparkle',
				'taxonomy' => 'product_cat',
				'slug'     => 'strings-and-lighting-decorations',
			),
			array(
				'label'    => 'تونل نوری',
				'icon'     => 'tunnel',
				'taxonomy' => Schema::TAX_PROJECT_TYPE,
				'slug'     => 'نور-تونل',
			),
			array(
				'label'    => 'درخت نوری',
				'icon'     => 'tree',
				'taxonomy' => 'product_cat',
				'slug'     => 'light-tree',
			),
			array(
				'label'    => 'گوی نورانی',
				'icon'     => 'globe',
				'taxonomy' => Schema::TAX_PROJECT_TYPE,
				'slug'     => 'ball-of-light',
			),
			array(
				'label'    => 'خورشید نما',
				'icon'     => 'sun',
				'taxonomy' => Schema::TAX_PROJECT_TYPE,
				'slug'     => 'sun-facing',
			),
		);

		$types = array();

		foreach ( $defaults as $type ) {
			$url  = '';
			$term = taxonomy_exists( $type['taxonomy'] )
				? get_term_by( 'slug', $type['slug'], $type['taxonomy'] )
				: false;

			if ( $term instanceof \WP_Term ) {
				$url = (string) get_term_link( $term );
			}

			if ( '' === $url ) {
				$url = 'product_cat' === $type['taxonomy']
					? erfan_archive_url( 'shop' )
					: erfan_archive_url( 'projects' );
			}

			$types[] = array(
				'label' => $type['label'],
				'icon'  => $type['icon'],
				'url'   => $url,
			);
		}

		/**
		 * Filters the hero product-family links.
		 *
		 * @param array $types Links.
		 */
		return (array) apply_filters( 'erfan_sanat/front/hero_types', $types );
	}

	/**
	 * Trust badges. The last item carries the phone CTA.
	 *
	 * @return array<int, array{icon: string, title: string, text: string, url?: string, cta?: string}>
	 */
	public static function trust_badges(): array {
		$badges = array(
			array(
				'icon'  => 'headset',
				'title' => 'پشتیبانی و مشاورهٔ تخصصی',
				'text'  => 'کارشناسان نورپردازی از انتخاب تجهیزات تا اجرا کنار شما هستند.',
			),
			array(
				'icon'  => 'tag',
				'title' => 'قیمت رقابتی و شفاف',
				'text'  => 'فروش مستقیم از کارخانه، بدون واسطه و بدون هزینهٔ پنهان.',
			),
			array(
				'icon'  => 'eye',
				'title' => 'نظارت و کنترل کیفی',
				'text'  => 'هر سفارش پیش از ارسال، مرحله‌به‌مرحله کنترل کیفیت می‌شود.',
			),
			array(
				'icon'  => 'shield',
				'title' => 'گارانتی و خدمات پس از فروش',
				'text'  => 'گارانتی رسمی محصولات همراه با پشتیبانی فنی بلندمدت.',
			),
			array(
				'icon'  => 'certificate',
				'title' => 'استانداردها و مجوزهای بین‌المللی',
				'text'  => 'محصولات دارای گواهی‌های ثبت‌شده و شناسهٔ ملی کالا.',
			),
			array(
				'icon'  => 'hard-hat',
				'title' => 'مهندسان و تیم اجرایی مجرب',
				'text'  => 'طراحی، تأمین و اجرای پروژه‌های نورپردازی شهری در سراسر ایران.',
			),
		);

		/**
		 * Filters the homepage trust badges.
		 *
		 * @param array $badges Badges.
		 */
		return (array) apply_filters( 'erfan_sanat/front/trust_badges', $badges );
	}

	/**
	 * Render the hero product-family links.
	 */
	public function render_hero_types(): void {
		$types = self::hero_types();

		printf( '<ul class="hero__types-list">' );

		foreach ( $types as $type ) {
			printf(
				'<li class="hero__type"><a class="hero__type-link" href="%1$s">%2$s<span class="hero__type-label">%3$s</span></a></li>',
				esc_url( (string) $type['url'] ),
				erfan_icon( (string) $type['icon'], array( 'size' => 24 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is generated internally.
				esc_html( (string) $type['label'] )
			);
		}

		echo '</ul>';
	}

	/**
	 * Render the trust badges.
	 */
	public function render_trust_badges(): void {
		$badges = self::trust_badges();

		echo '<ul class="badges">';

		foreach ( $badges as $badge ) {
			printf(
				'<li class="badge"><span class="badge__icon">%1$s</span><span class="badge__body"><strong class="badge__title">%2$s</strong><span class="badge__text">%3$s</span></span></li>',
				erfan_icon( (string) $badge['icon'], array( 'size' => 28 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( (string) $badge['title'] ),
				esc_html( (string) $badge['text'] )
			);
		}

		echo '</ul>';
	}

	/**
	 * Featured products section data.
	 *
	 * @return array<int, \WP_Post>
	 */
	public static function featured_products(): array {
		$posts = array();

		if ( ! post_type_exists( 'product' ) ) {
			return array();
		}

		$limit = 8;
		$ids   = \ErfanSanat\Data\Meta\ProjectMeta::to_ids( erfan_option( 'home_featured_products', array() ) );

		if ( $ids ) {
			$posts = get_posts(
				array(
					'post_type'      => 'product',
					'post__in'       => $ids,
					'orderby'        => 'post__in',
					'posts_per_page' => $limit,
					'post_status'    => 'publish',
				)
			);
		}

		if ( ! $posts ) {
			$posts = get_posts(
				array(
					'post_type'      => 'product',
					'posts_per_page' => $limit,
					'post_status'    => 'publish',
					'orderby'        => 'meta_value_num',
					'meta_key'       => 'number-viewc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				)
			);
		}

		/**
		 * Filters the homepage featured products.
		 *
		 * @param \WP_Post[] $posts Products.
		 */
		return (array) apply_filters( 'erfan_sanat/front/featured_products', $posts );
	}

	/**
	 * Project grid data.
	 *
	 * @param int $limit Number of projects.
	 * @return array<int, \WP_Post>
	 */
	public static function projects( int $limit = 8 ): array {
		if ( ! post_type_exists( Schema::POST_TYPE_PROJECT ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => Schema::POST_TYPE_PROJECT,
				'posts_per_page' => $limit,
				'post_status'    => 'publish',
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
			)
		);
	}

	/**
	 * City terms for the marquee (falls back to the configured city list).
	 *
	 * @return string[]
	 */
	public static function cities(): array {
		if ( taxonomy_exists( Schema::TAX_CITY ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => Schema::TAX_CITY,
					'hide_empty' => false,
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 40,
				)
			);

			if ( ! is_wp_error( $terms ) && $terms ) {
				return wp_list_pluck( $terms, 'name' );
			}
		}

		return array_values( erfan_option_list( 'home_cities' ) );
	}

	/**
	 * Latest posts.
	 *
	 * @param int $limit Number of posts.
	 * @return array<int, \WP_Post>
	 */
	public static function posts( int $limit = 4 ): array {
		return get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => $limit,
				'post_status'    => 'publish',
				'ignore_sticky_posts' => true,
			)
		);
	}

	/**
	 * Category tiles (product_cat + project_type) for the mid-page band.
	 *
	 * @param int $limit Terms per taxonomy.
	 * @return array<int, array{term: \WP_Term, url: string, image: string, count: int}>
	 */
	public static function category_tiles( int $limit = 6 ): array {
		$tiles = array();

		foreach ( array( 'product_cat', Schema::TAX_PROJECT_TYPE ) as $taxonomy ) {
			$tiles = array_merge( $tiles, \ErfanSanat\Core\TemplateTags::term_tiles( $taxonomy, $limit ) );
		}

		return $tiles;
	}

	/**
	 * Counter stats band.
	 *
	 * @return array<int, array{value: string, label: string, icon: string}>
	 */
	public static function stats(): array {
		$projects = (int) wp_count_posts( Schema::POST_TYPE_PROJECT )->publish;
		$products = post_type_exists( 'product' ) ? (int) wp_count_posts( 'product' )->publish : 0;

		$stats = array(
			array(
				'value' => erfan_number( max( $projects, 1 ) ) . '+',
				'label' => 'پروژهٔ اجراشده',
				'icon'  => 'layers',
			),
			array(
				'value' => erfan_number( max( $products, 1 ) ) . '+',
				'label' => 'محصول تخصصی نورپردازی',
				'icon'  => 'box',
			),
			array(
				'value' => erfan_number( count( self::cities() ) ) . '+',
				'label' => 'شهر در سراسر ایران',
				'icon'  => 'map',
			),
			array(
				'value' => '۲۴ ماه',
				'label' => 'گارانتی محصولات',
				'icon'  => 'shield',
			),
		);

		/**
		 * Filters the homepage stats band.
		 *
		 * @param array $stats Stats.
		 */
		return (array) apply_filters( 'erfan_sanat/front/stats', $stats );
	}

	/**
	 * Section heading data used by `templates/front-page.php`.
	 *
	 * @param string $key Section key.
	 * @return array<string, string>
	 */
	public static function section( string $key ): array {
		$sections = array(
			'projects' => array(
				'eyebrow' => 'نمونه کارها',
				'title'   => 'پروژه‌های نورپردازی شهری',
				'text'    => 'گزیده‌ای از پروژه‌هایی که در شهرهای مختلف ایران طراحی، تأمین و اجرا کرده‌ایم.',
				'link'    => erfan_archive_url( 'projects' ),
				'label'   => 'مشاهدهٔ همهٔ پروژه‌ها',
			),
			'products' => array(
				'eyebrow' => 'محصولات دانش‌بنیان',
				'title'   => 'المان‌های شهری اختصاصی',
				'text'    => 'محصولاتی که برای مقاومت در فضای باز، صرفه‌جویی انرژی و دوام چندساله طراحی شده‌اند.',
				'link'    => erfan_archive_url( 'shop' ),
				'label'   => 'ورود به فروشگاه',
			),
			'categories' => array(
				'eyebrow' => 'دسته‌بندی‌ها',
				'title'   => 'دسته‌بندی پروژه‌ها و محصولات',
				'text'    => 'بر اساس نوع المان یا کاربرد پروژه، سریع‌تر به گزینهٔ مناسب برسید.',
				'link'    => '',
				'label'   => '',
			),
			'projects_list' => array(
				'eyebrow' => 'آرشیو پروژه‌ها',
				'title'   => 'پروژه‌های بیشتر',
				'text'    => 'همهٔ پروژه‌ها با جزئیات نوع المان، شهر اجرا و محصولات استفاده‌شده.',
				'link'    => erfan_archive_url( 'projects' ),
				'label'   => 'مشاهدهٔ آرشیو کامل',
			),
			'blog' => array(
				'eyebrow' => 'مجلهٔ تخصصی',
				'title'   => 'مقالات و راهنمای نورپردازی',
				'text'    => 'آموزش، مقایسه و بررسی فنی برای انتخاب درست تجهیزات روشنایی.',
				'link'    => erfan_archive_url( 'blog' ),
				'label'   => 'همهٔ مقالات',
			),
		);

		/**
		 * Filters the homepage section headings.
		 *
		 * @param array  $sections Sections.
		 * @param string $key      Requested key.
		 */
		$sections = (array) apply_filters( 'erfan_sanat/front/sections', $sections, $key );

		return (array) ( $sections[ $key ] ?? array() );
	}
}
