<?php
/**
 * Template tags.
 *
 * Presentation helpers used by the templates. Each one encodes a decision that
 * must stay identical everywhere it appears (badge rules, spec rows, pagination
 * markup, quote buttons) so the markup in `templates/` stays readable.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\ProjectMeta;
use ErfanSanat\Data\Meta\TermMeta;
use ErfanSanat\Data\Meta\Views;

defined( 'ABSPATH' ) || exit;

/**
 * Reusable markup fragments + view models.
 */
final class TemplateTags implements Module {

	/**
	 * Attach hooks.
	 *
	 * TemplateTags is a pure helper layer: the global `erfan_*` functions in
	 * `inc/template-tags.php` delegate here, so there is nothing to hook.
	 */
	public function register(): void {
	}

	/**
	 * Project specification rows (نوع پروژه، محل اجرا، تاریخ تکمیل، مجری…).
	 *
	 * @param int $project_id Project ID.
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	public static function project_specs( int $project_id ): array {
		return ProjectMeta::spec_rows( $project_id );
	}

	/**
	 * Product identification + technical rows.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	public static function product_specs( int $product_id ): array {
		return ProductMeta::spec_rows( $product_id );
	}

	/**
	 * Product badges (فروش ویژه، جدید، استعلامی، ناموجود).
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{type: string, label: string}>
	 */
	public static function product_badges( int $product_id ): array {
		return \ErfanSanat\Commerce\Products::badge_data( $product_id );
	}

	/**
	 * Formatted view counter.
	 *
	 * @param int|null $post_id Post ID.
	 */
	public static function views( ?int $post_id = null ): string {
		return Views::formatted( $post_id );
	}

	/**
	 * Share targets for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array{key: string, label: string, url: string}>
	 */
	public static function share_links( int $post_id ): array {
		$url   = rawurlencode( (string) get_permalink( $post_id ) );
		$title = rawurlencode( (string) get_the_title( $post_id ) );

		$links = array(
			array(
				'key'   => 'whatsapp',
				'label' => __( 'واتس‌اپ', 'erfansanat' ),
				'url'   => 'https://api.whatsapp.com/send?text=' . $title . '%20' . $url,
			),
			array(
				'key'   => 'telegram',
				'label' => __( 'تلگرام', 'erfansanat' ),
				'url'   => 'https://t.me/share/url?url=' . $url . '&text=' . $title,
			),
			array(
				'key'   => 'linkedin',
				'label' => __( 'لینکدین', 'erfansanat' ),
				'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
			),
			array(
				'key'   => 'mail',
				'label' => __( 'ایمیل', 'erfansanat' ),
				'url'   => 'mailto:?subject=' . $title . '&body=' . $url,
			),
		);

		/**
		 * Filters the share links.
		 *
		 * @param array $links Links.
		 * @param int   $post_id Post ID.
		 */
		return (array) apply_filters( 'erfan_sanat/share_links', $links, $post_id );
	}

	/**
	 * Pagination for the current (or a given) query.
	 *
	 * @param array<string, mixed> $args Overrides for `paginate_links()`.
	 */
	public static function pagination( array $args = array() ): void {
		global $wp_query;

		$total = isset( $wp_query->max_num_pages ) ? (int) $wp_query->max_num_pages : 1;

		if ( $total < 2 ) {
			return;
		}

		$current = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

		$links = paginate_links(
			array_merge(
				array(
					'total'     => $total,
					'current'   => $current,
					'mid_size'  => 1,
					'end_size'  => 1,
					'type'      => 'array',
					'prev_text' => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html__( 'صفحهٔ قبلی', 'erfansanat' ) . '</span>',
					'next_text' => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html__( 'صفحهٔ بعدی', 'erfansanat' ) . '</span>',
				),
				$args
			)
		);

		if ( ! is_array( $links ) || ! $links ) {
			return;
		}

		echo '<nav class="pagination" aria-label="' . esc_attr__( 'صفحه‌بندی', 'erfansanat' ) . '">';

		foreach ( $links as $link ) {
			echo wp_kses_post( $link );
		}

		echo '</nav>';
	}

	/**
	 * Section heading block (eyebrow + title + lead + optional link).
	 *
	 * @param array<string, mixed> $args Section arguments.
	 * @return string
	 */
	public static function section_header( array $args ): string {
		return View::render( 'parts/section-header', $args );
	}

	/**
	 * Term thumbnail URL.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $size     Image size.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function term_thumbnail( int $term_id, string $size = 'erfan-card', string $taxonomy = '' ): string {
		$attachment_id = TermMeta::thumbnail_id( $term_id, $taxonomy );

		if ( $attachment_id <= 0 ) {
			return '';
		}

		return (string) wp_get_attachment_image_url( $attachment_id, $size );
	}

	/**
	 * Category tiles for the shop/category landing pages.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @param int    $limit    Maximum terms.
	 * @return array<int, array{term: \WP_Term, url: string, image: string, count: int}>
	 */
	public static function term_tiles( string $taxonomy = 'product_cat', int $limit = 12 ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => $limit,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$tiles = array();

		foreach ( $terms as $term ) {
			$tiles[] = array(
				'term'  => $term,
				'url'   => (string) get_term_link( $term ),
				'image' => self::term_thumbnail( (int) $term->term_id, 'erfan-card', $taxonomy ),
				'count' => (int) $term->count,
			);
		}

		return $tiles;
	}

	/**
	 * Reading time, Persian.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function reading_time( int $post_id ): string {
		return \ErfanSanat\Content\Single::reading_time( $post_id );
	}

	/**
	 * Sanitised inline SVG for an icon (already escaped at source).
	 *
	 * @param string               $name       Icon name.
	 * @param array<string, mixed> $attributes Icon attributes.
	 */
	public static function icon( string $name, array $attributes = array() ): string {
		return erfan_icon( $name, $attributes );
	}

	/**
	 * The lead-inquiry URL for a product (or the generic form).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function quote_url( int $product_id = 0 ): string {
		return erfan_quote_url( $product_id );
	}

	/**
	 * `tel:` link for the company phone.
	 */
	public static function phone_link(): string {
		$phone = (string) erfan_company( 'phone_raw' );

		return '' !== $phone ? 'tel:' . $phone : '';
	}

	/**
	 * WhatsApp deep link with a pre-filled message.
	 *
	 * @param string $message Message body.
	 */
	public static function whatsapp_url( string $message = '' ): string {
		$number = preg_replace( '/[^0-9]/', '', (string) erfan_company( 'whatsapp' ) );

		if ( '' === (string) $number ) {
			$number = preg_replace( '/[^0-9]/', '', (string) erfan_company( 'phone_raw' ) );
		}

		if ( '' === (string) $number ) {
			return '';
		}

		return 'https://wa.me/' . $number . ( '' !== $message ? '?text=' . rawurlencode( $message ) : '' );
	}

	/**
	 * Estimated content height class for collapsible sections.
	 *
	 * @param string $content Raw HTML.
	 */
	public static function is_long_content( string $content ): bool {
		return mb_strlen( wp_strip_all_tags( $content ) ) > 2400;
	}

	/**
	 * Whether the current request is a project taxonomy landing page.
	 */
	public static function is_project_taxonomy(): bool {
		return is_tax( array( 'project_type', 'city' ) );
	}
}
