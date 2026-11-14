<?php
/**
 * Shortcodes (replaces JetTabs / JetElements widgets).
 *
 *   [erfan_lead_form type="quote|contact|newsletter"]
 *   [erfan_projects limit="8" type="" city="" columns="4" ids="" title=""]
 *   [erfan_products ids="" cat="" limit="8" columns="4" title=""]
 *   [erfan_faq product_cat="" product="" limit="8" title=""]
 *   [erfan_button href="" label="" style="" size="" icon="" target=""]
 *   [erfan_contact]
 *   [erfan_catalog]
 *   [erfan_trust_badges]
 *   [erfan_phone link="1"]
 *   [erfan_year]
 *   [erfan_breadcrumbs]
 *   [erfan_accordion]…[/erfan_accordion]  (+ [erfan_accordion_item title="" open="1"])
 *
 * Every shortcode renders through `templates/parts/*`, so the markup matches the
 * theme exactly and can be overridden by a child theme.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\UI;

use ErfanSanat\Content\FrontPage;
use ErfanSanat\Core\Module;
use ErfanSanat\Core\View;
use ErfanSanat\Data\Meta\ProjectMeta;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode registration and callbacks.
 */
final class Shortcodes implements Module {

	/**
	 * Shortcodes owned by this class.
	 *
	 * @var string[]
	 */
	private const TAGS = array( 'erfan_lead_form', 'erfan_projects', 'erfan_products', 'erfan_faq', 'erfan_button', 'erfan_contact', 'erfan_catalog', 'erfan_trust_badges', 'erfan_phone', 'erfan_year', 'erfan_accordion', 'erfan_accordion_item' );

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		foreach ( self::TAGS as $tag ) {
			add_shortcode( $tag, array( $this, 'render_' . str_replace( 'erfan_', '', $tag ) ) );
		}
	}

	/**
	 * Attribute defaults shared by the lead form variants.
	 *
	 * @return array<string, string>
	 */
	private static function form_defaults(): array {
		return array(
			'type'      => 'quote',
			'title'     => '',
			'subtitle'  => '',
			'button'    => '',
			'product'   => '',
			'project'   => '',
			'compact'   => '',
			'class'     => '',
		);
	}

	/**
	 * `[erfan_lead_form]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_lead_form( $atts = array() ): string {
		$atts = shortcode_atts(
			array_merge(
				self::form_defaults(),
				array(
					'title'    => __( 'استعلام قیمت و مشاورهٔ تخصصی', 'erfansanat' ),
					'subtitle' => __( 'فرم زیر را پر کنید؛ کارشناسان ما در سریع‌ترین زمان با شما تماس می‌گیرند.', 'erfansanat' ),
				)
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_lead_form'
		);

		$type = in_array( $atts['type'], array( 'quote', 'contact', 'newsletter' ), true ) ? (string) $atts['type'] : 'quote';

		return View::render(
			'parts/form-lead',
			array(
				'type'       => $type,
				'title'      => (string) $atts['title'],
				'subtitle'   => (string) $atts['subtitle'],
				'button'     => (string) $atts['button'],
				'product_id' => absint( $atts['product'] ),
				'project_id' => absint( $atts['project'] ),
				'compact'    => (bool) $atts['compact'],
				'class'      => (string) $atts['class'],
			)
		);
	}

	/**
	 * `[erfan_projects]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_projects( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'limit'   => 8,
				'columns' => 4,
				'type'    => '',
				'city'    => '',
				'ids'     => '',
				'title'   => '',
				'link'    => '1',
				'card'    => 'vertical',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_projects'
		);

		$ids = ProjectMeta::to_ids( (string) $atts['ids'] );

		$args = array(
			'post_type'      => Schema::POST_TYPE_PROJECT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 24, absint( $atts['limit'] ) ) ),
			'no_found_rows'  => true,
		);

		if ( $ids ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		}

		$tax_query = array();

		foreach ( array( Schema::TAX_PROJECT_TYPE => 'type', Schema::TAX_CITY => 'city' ) as $taxonomy => $key ) {
			if ( '' === (string) $atts[ $key ] ) {
				continue;
			}

			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => is_numeric( $atts[ $key ] ) ? 'term_id' : 'slug',
				'terms'    => is_numeric( $atts[ $key ] ) ? absint( $atts[ $key ] ) : sanitize_title( (string) $atts[ $key ] ),
			);
		}

		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		/**
		 * Filters the shortcode project query.
		 *
		 * @param array $args Query arguments.
		 * @param array $atts Shortcode attributes.
		 */
		$query = new \WP_Query( (array) apply_filters( 'erfan_sanat/shortcode/projects/query', $args, $atts ) );

		if ( ! $query->have_posts() ) {
			return '';
		}

		return View::render(
			'parts/section-projects-embed',
			array(
				'title'   => (string) $atts['title'],
				'columns' => max( 1, min( 4, absint( $atts['columns'] ) ) ),
				'card'    => (string) $atts['card'],
				'link'    => (bool) $atts['link'],
				'query'   => $query,
			)
		);
	}

	/**
	 * `[erfan_products]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_products( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'ids'     => '',
				'cat'     => '',
				'limit'   => 8,
				'columns' => 4,
				'title'   => '',
				'link'    => '1',
				'slider'  => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_products'
		);

		if ( ! post_type_exists( 'product' ) ) {
			return '';
		}

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 24, absint( $atts['limit'] ) ) ),
			'no_found_rows'  => true,
		);

		$ids = ProjectMeta::to_ids( (string) $atts['ids'] );

		if ( $ids ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		} elseif ( '' !== (string) $atts['cat'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => is_numeric( $atts['cat'] ) ? 'term_id' : 'slug',
					'terms'    => is_numeric( $atts['cat'] ) ? absint( $atts['cat'] ) : sanitize_title( (string) $atts['cat'] ),
				),
			);
		}

		/**
		 * Filters the shortcode product query.
		 *
		 * @param array $args Query arguments.
		 * @param array $atts Shortcode attributes.
		 */
		$query = new \WP_Query( (array) apply_filters( 'erfan_sanat/shortcode/products/query', $args, $atts ) );

		if ( ! $query->have_posts() ) {
			return '';
		}

		return View::render(
			'parts/section-products-embed',
			array(
				'title'   => (string) $atts['title'],
				'columns' => max( 1, min( 4, absint( $atts['columns'] ) ) ),
				'slider'  => (bool) $atts['slider'],
				'link'    => (bool) $atts['link'],
				'query'   => $query,
			)
		);
	}

	/**
	 * `[erfan_faq]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_faq( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_cat' => '',
				'product'     => '',
				'limit'       => 12,
				'title'       => __( 'پرسش‌های متداول', 'erfansanat' ),
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_faq'
		);

		$items = array();

		if ( '' !== (string) $atts['product'] ) {
			$product_id = absint( $atts['product'] );

			if ( 0 === $product_id ) {
				$found = get_page_by_path( sanitize_title( (string) $atts['product'] ), OBJECT, 'product' );
				$product_id = $found instanceof \WP_Post ? (int) $found->ID : 0;
			}

			$items = \ErfanSanat\Data\Meta\ProductMeta::faqs( $product_id );
		} elseif ( '' !== (string) $atts['product_cat'] ) {
			$term = is_numeric( $atts['product_cat'] )
				? get_term( absint( $atts['product_cat'] ), 'product_cat' )
				: get_term_by( 'slug', sanitize_title( (string) $atts['product_cat'] ), 'product_cat' );

			if ( $term instanceof \WP_Term ) {
				$items = \ErfanSanat\Data\Meta\TermMeta::faqs( (int) $term->term_id );
			}
		} else {
			/* Fall back to the FAQs of the currently queried object. */
			if ( is_singular() ) {
				$items = \ErfanSanat\Data\Meta\ProductMeta::faqs( (int) get_the_ID() );
			}

			if ( ! $items && is_tax( 'product_cat' ) ) {
				$term = get_queried_object();

				if ( $term instanceof \WP_Term ) {
					$items = \ErfanSanat\Data\Meta\TermMeta::faqs( (int) $term->term_id );
				}
			}
		}

		if ( ! $items ) {
			return '';
		}

		return View::render(
			'parts/faq-list',
			array(
				'items' => array_slice( $items, 0, max( 1, absint( $atts['limit'] ) ) ),
				'title' => (string) $atts['title'],
			)
		);
	}

	/**
	 * `[erfan_button]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_button( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'href'   => '#',
				'label'  => __( 'بیشتر بدانید', 'erfansanat' ),
				'style'  => 'accent',
				'size'   => '',
				'icon'   => '',
				'target' => '',
				'block'  => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_button'
		);

		$classes = array( 'btn', 'btn--' . sanitize_html_class( (string) $atts['style'] ) );

		if ( '' !== (string) $atts['size'] ) {
			$classes[] = 'btn--' . sanitize_html_class( (string) $atts['size'] );
		}

		if ( (bool) $atts['block'] ) {
			$classes[] = 'btn--block';
		}

		return sprintf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span></a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_url( (string) $atts['href'] ),
			'_blank' === (string) $atts['target'] ? ' target="_blank" rel="noopener noreferrer"' : '',
			'' !== (string) $atts['icon'] ? erfan_icon( (string) $atts['icon'], array( 'size' => 18 ) ) : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( (string) $atts['label'] )
		);
	}

	/**
	 * `[erfan_contact]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_contact( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'title'    => __( 'راه‌های ارتباطی', 'erfansanat' ),
				'subtitle' => '',
				'form'     => '1',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_contact'
		);

		return View::render(
			'parts/contact-block',
			array(
				'title'    => (string) $atts['title'],
				'subtitle' => (string) $atts['subtitle'],
				'form'     => (bool) $atts['form'],
			)
		);
	}

	/**
	 * `[erfan_catalog]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_catalog( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'label' => __( 'دریافت کاتالوگ محصولات (PDF)', 'erfansanat' ),
				'class' => 'btn--outline',
				'product' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_catalog'
		);

		$url = erfan_catalog_url( absint( $atts['product'] ) );

		if ( '' === $url ) {
			return '';
		}

		return sprintf(
			'<a class="btn %1$s" href="%2$s" target="_blank" rel="noopener noreferrer" download>%3$s<span>%4$s</span></a>',
			esc_attr( (string) $atts['class'] ),
			esc_url( $url ),
			erfan_icon( 'download', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( (string) $atts['label'] )
		);
	}

	/**
	 * `[erfan_trust_badges]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_trust_badges( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'columns' => 3,
				'limit'   => 6,
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_trust_badges'
		);

		$badges = array_slice( FrontPage::trust_badges(), 0, max( 1, absint( $atts['limit'] ) ) );

		return View::render(
			'parts/trust-badges',
			array(
				'badges'  => $badges,
				'columns' => max( 1, min( 4, absint( $atts['columns'] ) ) ),
			)
		);
	}

	/**
	 * `[erfan_phone]`
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_phone( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'link'  => '1',
				'label' => '',
				'icon'  => '1',
				'class' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_phone'
		);

		$phone = erfan_fa_digits( (string) erfan_company( 'phone' ) );
		$label = '' !== (string) $atts['label'] ? (string) $atts['label'] : $phone;

		$inner = ( (bool) $atts['icon'] ? erfan_icon( 'phone', array( 'size' => 18 ) ) : '' )
			. '<span class="phone__number">' . esc_html( $label ) . '</span>';

		if ( ! (bool) $atts['link'] ) {
			return '<span class="phone ' . esc_attr( (string) $atts['class'] ) . '">' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		return sprintf(
			'<a class="phone %1$s" href="%2$s" dir="ltr">%3$s</a>',
			esc_attr( (string) $atts['class'] ),
			esc_url( (string) erfan_tel_link() ),
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}

	/**
	 * `[erfan_year]` — current Jalali year.
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render_year( $atts = array() ): string {
		$atts = shortcode_atts(
			array( 'jalali' => '1' ),
			is_array( $atts ) ? $atts : array(),
			'erfan_year'
		);

		return (bool) $atts['jalali'] ? erfan_jalali_year() : (string) gmdate( 'Y' );
	}

	/**
	 * `[erfan_accordion]` — wrapper.
	 *
	 * @param array<string, mixed>|string $atts    Attributes.
	 * @param string|null                 $content Inner shortcodes.
	 */
	public function render_accordion( $atts = array(), $content = null ): string {
		$atts = shortcode_atts(
			array(
				'title'   => '',
				'open'    => '0',
				'icon'    => 'plus',
				'class'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_accordion'
		);

		$content = do_shortcode( (string) $content );

		return sprintf(
			'<div class="accordion %1$s" data-accordion%2$s>%3$s%4$s</div>',
			esc_attr( (string) $atts['class'] ),
			'1' === (string) $atts['open'] ? ' data-accordion-open' : '',
			'' !== (string) $atts['title']
				? '<p class="accordion__title">' . esc_html( (string) $atts['title'] ) . '</p>'
				: '',
			$content
		);
	}

	/**
	 * `[erfan_accordion_item]` — one panel.
	 *
	 * @param array<string, mixed>|string $atts    Attributes.
	 * @param string|null                 $content Panel content.
	 */
	public function render_accordion_item( $atts = array(), $content = null ): string {
		$atts = shortcode_atts(
			array(
				'title' => __( 'عنوان', 'erfansanat' ),
				'open'  => '0',
				'id'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'erfan_accordion_item'
		);

		$is_open = (bool) $atts['open'];
		$id      = '' !== (string) $atts['id'] ? sanitize_html_class( (string) $atts['id'] ) : wp_unique_id( 'accordion-panel-' );

		return sprintf(
			'<div class="accordion__item%1$s">
				<button class="accordion__trigger" type="button" aria-expanded="%2$s" aria-controls="%3$s" id="%3$s-trigger">
					<span class="accordion__label">%4$s</span>
					%5$s
				</button>
				<div class="accordion__panel" id="%3$s" role="region" aria-labelledby="%3$s-trigger"%6$s>
					<div class="accordion__content prose">%7$s</div>
				</div>
			</div>',
			$is_open ? ' is-open' : '',
			$is_open ? 'true' : 'false',
			esc_attr( $id ),
			esc_html( (string) $atts['title'] ),
			erfan_icon( 'chevron-down', array( 'size' => 20, 'class' => 'accordion__icon' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$is_open ? '' : ' hidden',
			do_shortcode( wpautop( (string) $content ) )
		);
	}
}
