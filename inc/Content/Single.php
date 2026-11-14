<?php
/**
 * Single post / search presentation.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Blog and search helpers.
 */
final class Single implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_filter( 'excerpt_length', array( $this, 'excerpt_length' ), 20 );
		add_filter( 'the_content', array( $this, 'content_headings' ), 12 );
		add_filter( 'the_password_form', array( $this, 'password_form' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Excerpt length (28 words, as designed).
	 *
	 * @param int $length Default length.
	 */
	public function excerpt_length( int $length ): int {
		return is_admin() ? $length : 28;
	}

	/**
	 * Give `<h2>` headings stable ids so the table of contents links resolve.
	 *
	 * @param string $content Post content.
	 */
	public function content_headings( string $content ): string {
		if ( is_admin() || is_feed() || ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		return self::add_heading_ids( $content );
	}

	/**
	 * Persian password form.
	 *
	 * @param string $output Default form.
	 */
	public function password_form( string $output ): string {
		return sprintf(
			'<form class="post-password-form" action="%1$s" method="post">
				<p class="post-password-form__text">%2$s</p>
				<label class="field" for="pwbox-%3$d">
					<span class="field__label">%4$s</span>
					<input class="field__input" name="post_password" id="pwbox-%3$d" type="password" spellcheck="false" required>
				</label>
				<button class="btn btn--accent" type="submit">%5$s</button>
			</form>',
			esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ),
			esc_html__( 'این مطلب محافظت‌شده است. برای مشاهده، رمز عبور را وارد کنید.', 'erfansanat' ),
			(int) get_the_ID(),
			esc_html__( 'رمز عبور', 'erfansanat' ),
			esc_html__( 'نمایش مطلب', 'erfansanat' )
		);
	}

	/**
	 * Body classes for blog/search views.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( is_search() ) {
			$classes[] = 'is-search-results';
		}

		if ( is_singular( 'post' ) ) {
			$classes[] = 'is-post-single';
		}

		if ( is_singular( 'page' ) ) {
			$classes[] = 'is-page';
		}

		return $classes;
	}

	/**
	 * Reading time in Persian, from the rendered content.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function reading_time( int $post_id ): string {
		$text  = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
		$words = (int) preg_match_all( '/[^\s]+/u', $text );

		/* Persian reading pace is roughly 180 words per minute. */
		$minutes = max( 1, (int) ceil( $words / 180 ) );

		return sprintf(
			/* translators: %s: number of minutes. */
			__( '%s دقیقه مطالعه', 'erfansanat' ),
			erfan_number( $minutes )
		);
	}

	/**
	 * Meta line under a post title: date · reading time · views.
	 *
	 * @param int  $post_id   Post ID.
	 * @param bool $with_views Whether to include the view count.
	 */
	public static function meta_line( int $post_id, bool $with_views = true ): string {
		$parts = array(
			'<time class="post-meta__date" datetime="' . esc_attr( (string) get_the_date( 'c', $post_id ) ) . '">' . esc_html( erfan_jalali_date( (string) get_post_field( 'post_date', $post_id ), 'j F Y' ) ) . '</time>',
			'<span class="post-meta__reading">' . esc_html( self::reading_time( $post_id ) ) . '</span>',
		);

		if ( $with_views ) {
			$parts[] = '<span class="post-meta__views">' . esc_html(
				sprintf(
					/* translators: %s: number of views. */
					__( 'بازدید : %s', 'erfansanat' ),
					erfan_views( $post_id )
				)
			) . '</span>';
		}

		$author_id = (int) get_post_field( 'post_author', $post_id );
		$author    = $author_id > 0 ? get_the_author_meta( 'display_name', $author_id ) : '';

		if ( '' !== (string) $author ) {
			$parts[] = '<span class="post-meta__author">' . esc_html( (string) $author ) . '</span>';
		}

		return '<div class="post-meta">' . implode( '<span class="post-meta__sep" aria-hidden="true">·</span>', $parts ) . '</div>';
	}

	/**
	 * Table of contents built from `<h2>` headings.
	 *
	 * @param string $content Post content.
	 * @return string Empty string when the post has fewer than three headings.
	 */
	public static function table_of_contents( string $content ): string {
		if ( ! preg_match_all( '#<h2[^>]*>(.*?)</h2>#is', $content, $matches ) || count( $matches[1] ) < 3 ) {
			return '';
		}

		$items = array();

		foreach ( $matches[1] as $index => $heading ) {
			$label = trim( wp_strip_all_tags( $heading ) );

			if ( '' === $label ) {
				continue;
			}

			$items[] = array(
				'id'    => 'heading-' . ( $index + 1 ),
				'label' => $label,
			);
		}

		if ( count( $items ) < 3 ) {
			return '';
		}

		$html = '<nav class="toc" aria-label="' . esc_attr__( 'فهرست مطالب', 'erfansanat' ) . '">';
		$html .= '<p class="toc__title">' . esc_html__( 'در این مطلب می‌خوانید', 'erfansanat' ) . '</p><ol class="toc__list">';

		foreach ( $items as $item ) {
			$html .= sprintf(
				'<li class="toc__item"><a class="toc__link" href="#%1$s">%2$s</a></li>',
				esc_attr( $item['id'] ),
				esc_html( $item['label'] )
			);
		}

		return $html . '</ol></nav>';
	}

	/**
	 * Inject heading anchors so the table of contents targets resolve.
	 *
	 * Scoped to singular posts; safe for cached content.
	 *
	 * @param string $content Post content.
	 */
	public static function add_heading_ids( string $content ): string {
		if ( ! is_singular( array( 'post', 'page' ) ) ) {
			return $content;
		}

		$index = 0;

		return (string) preg_replace_callback(
			'#<h2([^>]*)>#i',
			static function ( array $matches ) use ( &$index ): string {
				$index++;

				$attributes = (string) $matches[1];

				if ( preg_match( '/\sid=/i', $attributes ) ) {
					return '<h2' . $attributes . '>';
				}

				return '<h2 id="heading-' . $index . '"' . $attributes . '>';
			},
			$content
		);
	}

	/**
	 * Related posts for a blog entry (same category first).
	 *
	 * @param int $post_id Post ID.
	 * @param int $limit   Number of posts.
	 * @return array<int, \WP_Post>
	 */
	public static function related_posts( int $post_id, int $limit = 3 ): array {
		$categories = wp_get_post_categories( $post_id );

		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => $limit,
				'post_status'         => 'publish',
				'post__not_in'        => array( $post_id ),
				'ignore_sticky_posts' => true,
				'category__in'        => $categories,
			)
		);

		if ( ! $posts ) {
			$posts = get_posts(
				array(
					'post_type'      => 'post',
					'posts_per_page' => $limit,
					'post_status'    => 'publish',
					'post__not_in'   => array( $post_id ),
				)
			);
		}

		/**
		 * Filters the related blog posts.
		 *
		 * @param \WP_Post[] $posts   Posts.
		 * @param int        $post_id Post ID.
		 */
		return (array) apply_filters( 'erfan_sanat/single/related_posts', $posts, $post_id );
	}

	/**
	 * Search result summary text.
	 */
	public static function search_summary(): string {
		global $wp_query;

		$found = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;

		if ( 0 === $found ) {
			return sprintf(
				/* translators: %s: search term. */
				__( 'نتیجه‌ای برای «%s» یافت نشد.', 'erfansanat' ),
				get_search_query()
			);
		}

		return sprintf(
			/* translators: 1: number of results, 2: search term. */
			__( '%1$s نتیجه برای «%2$s»', 'erfansanat' ),
			erfan_number( $found ),
			get_search_query()
		);
	}
}
