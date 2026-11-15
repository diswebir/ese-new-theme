<?php
/**
 * Document head: titles, descriptions, canonicals, Open Graph, Twitter cards
 * and robots directives.
 *
 * Replaces the previous site's SEO-plugin behaviour with logic tailored to this
 * content model (projects, products, taxonomy landing pages) — no plugin, no
 * duplicated tags.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Seo;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\TermMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Meta tag layer.
 */
final class Meta implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_filter( 'document_title_parts', array( $this, 'title_parts' ), 20 );
		add_filter( 'document_title_separator', array( $this, 'title_separator' ) );
		add_action( 'wp_head', array( $this, 'tags' ), 2 );
		add_action( 'wp_head', array( $this, 'verification' ), 3 );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
	}

	/**
	 * Build the title from the configured template.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function title_parts( array $parts ): array {
		$template = (string) erfan_option( 'seo_title_template', '%title% | %sitename%' );

		if ( '' === trim( $template ) || is_admin() ) {
			return $parts;
		}

		$title = self::page_title( $parts );

		$replacements = array(
			'%title%'    => $title,
			'%sitename%' => (string) get_bloginfo( 'name' ),
			'%tagline%'  => (string) get_bloginfo( 'description' ),
			'%sep%'      => (string) apply_filters( 'document_title_separator', '|' ),
		);

		$rendered = trim( strtr( $template, $replacements ) );

		if ( '' === $rendered ) {
			return $parts;
		}

		return array( 'title' => $rendered );
	}

	/**
	 * Separator used between title parts.
	 *
	 * @param string $separator Default separator.
	 */
	public function title_separator( string $separator ): string {
		return '|';
	}

	/**
	 * Resolve the leading part of the document title.
	 *
	 * @param array<string, string> $parts Title parts provided by WordPress.
	 */
	private static function page_title( array $parts ): string {
		if ( is_front_page() ) {
			return (string) get_bloginfo( 'name' );
		}

		if ( is_singular() ) {
			return (string) get_the_title();
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				return $term->name;
			}
		}

		if ( is_search() ) {
			return sprintf(
				/* translators: %s: search query. */
				__( 'نتایج جست‌وجو برای %s', 'erfansanat' ),
				get_search_query()
			);
		}

		if ( is_404() ) {
			return __( 'صفحه یافت نشد', 'erfansanat' );
		}

		return (string) ( $parts['title'] ?? get_bloginfo( 'name' ) );
	}

	/**
	 * Meta description for the current request.
	 */
	public static function description(): string {
		if ( is_singular() ) {
			$post_id = (int) get_the_ID();
			$excerpt = (string) get_the_excerpt( $post_id );

			if ( '' === trim( $excerpt ) ) {
				$excerpt = (string) get_post_field( 'post_content', $post_id );
				$excerpt = wp_strip_all_tags( strip_shortcodes( $excerpt ) );
			}

			if ( 'product' === get_post_type( $post_id ) ) {
				$subtitle = ProductMeta::subtitle( $post_id );

				if ( '' !== $subtitle ) {
					$excerpt = $subtitle . ' — ' . $excerpt;
				}
			}

			return erfan_excerpt( $excerpt, 30 );
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$description = erfan_excerpt( (string) $term->description, 30 );

				if ( '' !== $description ) {
					return $description;
				}

				return sprintf(
					/* translators: %s: term name. */
					__( '%s — عرفان صنعت اصفهان، طراح و سازندهٔ تجهیزات نورپردازی شهری.', 'erfansanat' ),
					$term->name
				);
			}
		}

		if ( is_post_type_archive( 'projects' ) ) {
			return __( 'پروژه‌های اجراشدهٔ نورپردازی شهری توسط عرفان صنعت اصفهان؛ تونل نوری، درخت نوری، گوی نورانی و المان‌های نوری در ۳۱ استان.', 'erfansanat' );
		}

		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			return __( 'فروش تجهیزات نورپردازی شهری: ریسه‌های نورپردازی، المان‌های حجمی، پوینت لایت و پیکسل؛ قیمت کارخانه و مشاورهٔ فنی.', 'erfansanat' );
		}

		$fallback = (string) erfan_option( 'seo_description_fallback', '' );

		if ( '' !== $fallback ) {
			return erfan_excerpt( $fallback, 30 );
		}

		return erfan_excerpt( (string) get_bloginfo( 'description' ), 30 );
	}

	/**
	 * Open Graph image for the current request.
	 */
	public static function image(): string {
		if ( is_singular() ) {
			$post_id = (int) get_the_ID();
			$thumb   = (int) get_post_thumbnail_id( $post_id );

			if ( $thumb <= 0 && 'product' === get_post_type( $post_id ) ) {
				$gallery = ProductMeta::gallery( $post_id );
				$thumb   = (int) ( $gallery[0] ?? 0 );
			}

			if ( $thumb <= 0 && 'projects' === get_post_type( $post_id ) ) {
				$gallery = \ErfanSanat\Data\Meta\ProjectMeta::gallery( $post_id );
				$thumb   = (int) ( $gallery[0] ?? 0 );
			}

			if ( $thumb > 0 ) {
				$url = wp_get_attachment_image_url( $thumb, 'erfan-hero' );

				if ( $url ) {
					return (string) $url;
				}
			}
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$term_thumb = TermMeta::thumbnail_id( (int) $term->term_id, $term->taxonomy );

				if ( $term_thumb > 0 ) {
					$url = wp_get_attachment_image_url( $term_thumb, 'erfan-hero' );

					if ( $url ) {
						return (string) $url;
					}
				}
			}
		}

		$configured = (string) erfan_option( 'og_default_image', '' );

		if ( ctype_digit( $configured ) ) {
			$url = wp_get_attachment_image_url( (int) $configured, 'erfan-hero' );

			return $url ? (string) $url : '';
		}

		return $configured;
	}

	/**
	 * Print the head tags.
	 */
	public function tags(): void {
		$title       = wp_get_document_title();
		$description = self::description();
		$image       = self::image();
		$canonical   = self::canonical();
		$type        = is_singular( array( 'post', 'projects' ) ) ? 'article' : 'website';

		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );

		printf( '<meta property="og:locale" content="%s">' . "\n", esc_attr( str_replace( '-', '_', (string) get_locale() ) ) );
		printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $canonical ) );
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( (string) get_bloginfo( 'name' ) ) );

		if ( '' !== $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
			printf( '<meta property="og:image:width" content="1200">' . "\n" );
			printf( '<meta property="og:image:height" content="675">' . "\n" );
		}

		if ( is_singular() ) {
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( (string) get_the_date( DATE_W3C ) ) );
			printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( (string) get_the_modified_date( DATE_W3C ) ) );
		}

		printf( '<meta name="twitter:card" content="%s">' . "\n", '' !== $image ? 'summary_large_image' : 'summary' );
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );

		if ( '' !== $image ) {
			printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
		}

		$this->pagination_links();
	}

	/**
	 * rel=prev/next for paginated archives and singulars.
	 */
	private function pagination_links(): void {
		global $wp_query;

		if ( ! isset( $wp_query->max_num_pages ) || $wp_query->max_num_pages < 2 ) {
			return;
		}

		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

		if ( $paged > 1 ) {
			printf( '<link rel="prev" href="%s">' . "\n", esc_url( self::page_url( $paged - 1 ) ) );
		}

		if ( $paged < (int) $wp_query->max_num_pages ) {
			printf( '<link rel="next" href="%s">' . "\n", esc_url( self::page_url( $paged + 1 ) ) );
		}
	}

	/**
	 * Paginated URL helper.
	 *
	 * @param int $page Page number.
	 */
	private static function page_url( int $page ): string {
		if ( is_singular() ) {
			return (string) get_permalink() . ( $page > 1 ? 'page/' . $page . '/' : '' );
		}

		$base = is_tax() || is_category() || is_tag() ? (string) get_term_link( get_queried_object() ) : self::canonical();

		return $page > 1 ? (string) trailingslashit( $base ) . 'page/' . $page . '/' : $base;
	}

	/**
	 * Canonical URL for the current request.
	 */
	public static function canonical(): string {
		if ( is_front_page() ) {
			return home_url( '/' );
		}

		if ( is_singular() ) {
			return (string) get_permalink();
		}

		if ( is_post_type_archive() ) {
			return (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				return (string) get_term_link( $term );
			}
		}

		if ( is_home() ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );

			return $page_for_posts > 0 ? (string) get_permalink( $page_for_posts ) : home_url( '/' );
		}

		if ( is_search() ) {
			return (string) get_search_link();
		}

		global $wp;
		$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';

		return '' !== $path ? home_url( user_trailingslashit( $path ) ) : home_url( '/' );
	}

	/**
	 * Search-console verification tags.
	 */
	public function verification(): void {
		$codes = array(
			'google-site-verification' => (string) erfan_option( 'google_verification', '' ),
		);

		/**
		 * Filters the verification meta tags.
		 *
		 * @param array<string, string> $codes Name => content.
		 */
		foreach ( (array) apply_filters( 'erfan_sanat/seo/verification', $codes ) as $name => $code ) {
			if ( '' === trim( (string) $code ) ) {
				continue;
			}

			printf( '<meta name="%s" content="%s">' . "\n", esc_attr( (string) $name ), esc_attr( (string) $code ) );
		}
	}

	/**
	 * Robots directives.
	 *
	 * Thin, duplicate and internal pages are excluded; everything else is
	 * indexable with large image previews (the shop needs rich results).
	 *
	 * @param array<string, mixed> $robots Robots directives.
	 * @return array<string, mixed>
	 */
	public function robots( array $robots ): array {
		if ( is_search() || is_404() || is_paged() && is_home() ) {
			unset( $robots['index'], $robots['follow'] );
			$robots['noindex']  = true;
			$robots['follow']   = true;
		} else {
			$robots['index']              = true;
			$robots['follow']             = true;
			$robots['max-image-preview']  = 'large';
			$robots['max-snippet']        = -1;
			$robots['max-video-preview']  = -1;
		}

		if ( is_singular() && (string) get_post_meta( (int) get_the_ID(), 'erfan_noindex', true ) === 'true' ) {
			unset( $robots['index'] );
			$robots['noindex'] = true;
		}

		return $robots;
	}
}
