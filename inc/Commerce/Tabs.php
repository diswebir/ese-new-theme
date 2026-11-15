<?php
/**
 * Product tabs — native replacement for JetTabs.
 *
 * Tabs are driven by the theme templates (`woocommerce/single-product/tabs/`)
 * and are server-rendered, so they work without JavaScript; the JS layer only
 * adds animated switching, deep-linking and lazy AJAX loading for heavy panels.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and orders the single-product tab panels.
 */
final class Tabs implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ), 20 );

		/* The theme renders reviews through its own tab template. */
		add_filter( 'woocommerce_product_reviews_tab_title', array( $this, 'reviews_title' ) );
	}

	/**
	 * Replace the default tab set with the live-site structure:
	 * بررسی تخصصی | مشخصات و کاربرد | گالری تصاویر | دیدگاه‌ها
	 *
	 * @param array<string, mixed> $tabs Existing tabs.
	 * @return array<string, mixed>
	 */
	public function tabs( array $tabs ): array {
		$product_id = (int) get_the_ID();

		/* Re-key Woo's description tab as "بررسی تخصصی". */
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title']    = __( 'بررسی تخصصی', 'erfansanat' );
			$tabs['description']['priority'] = 10;
		}

		$tabs['specs'] = array(
			'title'    => __( 'مشخصات و کاربرد', 'erfansanat' ),
			'priority' => 20,
			'callback' => array( $this, 'panel_specs' ),
		);

		$gallery = ProductMeta::gallery( $product_id );

		if ( count( $gallery ) > 1 ) {
			$tabs['gallery'] = array(
				'title'    => __( 'گالری تصاویر', 'erfansanat' ),
				'priority' => 30,
				'callback' => array( $this, 'panel_gallery' ),
			);
		}

		if ( isset( $tabs['reviews'] ) ) {
			$tabs['reviews']['priority'] = 40;
			$tabs['reviews']['title']    = __( 'دیدگاه‌ها', 'erfansanat' );
		}

		/* FAQ block (product repeater) becomes its own tab when present. */
		if ( ProductMeta::faqs( $product_id ) ) {
			$tabs['faq'] = array(
				'title'    => __( 'سؤالات متداول', 'erfansanat' ),
				'priority' => 35,
				'callback' => array( $this, 'panel_faq' ),
			);
		}

		/**
		 * Filters the product tab set.
		 *
		 * @param array $tabs       Tabs.
		 * @param int   $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/tabs', $tabs, $product_id );
	}

	/**
	 * Review tab title (count aware).
	 *
	 * @param string $title Current title.
	 */
	public function reviews_title( string $title ): string {
		$count = (int) get_comments_number();

		if ( $count > 0 ) {
			return sprintf(
				/* translators: 1: base label, 2: review count. */
				__( '%1$s (%2$s)', 'erfansanat' ),
				__( 'دیدگاه‌ها', 'erfansanat' ),
				erfan_number( $count )
			);
		}

		return __( 'دیدگاه‌ها', 'erfansanat' );
	}

	/**
	 * "مشخصات و کاربرد" panel: identification table, features, usage list.
	 */
	public function panel_specs(): void {
		$product_id = (int) get_the_ID();
		$data       = erfan_product_repeaters( $product_id );
		$specs      = ProductMeta::spec_rows( $product_id );
		$terms      = ProductMeta::usage_terms( $product_id );

		echo '<div class="grid gap-10 lg:grid-cols-2">';

		/* Identification table (کد ملی کالا، GS1، HS، ISIC، CPC). */
		echo '<div>';

		if ( $specs ) {
			echo '<h3 class="h4 mb-4">' . esc_html__( 'شناسه‌های کالا', 'erfansanat' ) . '</h3>';
			echo '<div class="overflow-hidden rounded-lg border border-border"><table class="w-full text-sm"><tbody>';

			foreach ( $specs as $row ) {
				printf(
					'<tr class="border-b border-border last:border-0"><th scope="row" class="w-1/2 bg-surface-muted px-4 py-3 text-right font-medium text-content">%1$s</th><td class="px-4 py-3 font-semibold text-ink-900"><span class="erfan-copy" data-copy-text="%2$s">%2$s</span></td></tr>',
					esc_html( $row['label'] ),
					esc_html( $row['value'] )
				);
			}

			echo '</tbody></table></div>';
		}

		echo '</div><div>';

		/* Product features repeater (`product-feature`). */
		if ( $data['features'] ) {
			echo '<h3 class="h4 mb-4">' . esc_html__( 'ویژگی‌های کلیدی', 'erfansanat' ) . '</h3>';
			echo '<ul class="space-y-2">';

			foreach ( $data['features'] as $feature ) {
				echo '<li class="flex gap-2 text-content">' . erfan_icon( 'check', array( 'size' => 18 ) ) . '<span>' . esc_html( $feature ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			echo '</ul>';
		}

		/* Structured spec repeater (`product-feature2_copy`). */
		if ( $data['specs'] ) {
			echo '<h3 class="h4 mb-4 mt-8">' . esc_html__( 'مشخصات فنی', 'erfansanat' ) . '</h3>';
			echo '<div class="overflow-hidden rounded-lg border border-border"><table class="w-full text-sm"><tbody>';

			foreach ( $data['specs'] as $spec ) {
				printf(
					'<tr class="border-b border-border last:border-0"><th scope="row" class="w-1/2 bg-surface-muted px-4 py-3 text-right font-medium text-content">%s</th><td class="px-4 py-3 text-ink-900">%s</td></tr>',
					esc_html( $spec['label'] ),
					esc_html( $spec['value'] )
				);
			}

			echo '</tbody></table></div>';
		}

		/* Usage repeater (`usage_product`) + usage_countr terms. */
		if ( $data['usages'] || $terms ) {
			echo '<h3 class="h4 mb-4 mt-8">' . esc_html__( 'کاربردها', 'erfansanat' ) . '</h3>';

			if ( $terms ) {
				echo '<div class="mb-4 flex flex-wrap gap-2">';

				foreach ( $terms as $term ) {
					printf(
						'<a class="chip" href="%s">%s</a>',
						esc_url( (string) get_term_link( $term ) ),
						esc_html( $term->name )
					);
				}

				echo '</div>';
			}

			if ( $data['usages'] ) {
				echo '<ul class="list-inside list-disc space-y-1 text-content">';

				foreach ( $data['usages'] as $usage ) {
					echo '<li>' . esc_html( $usage ) . '</li>';
				}

				echo '</ul>';
			}
		}

		echo '</div></div>';
	}

	/**
	 * Gallery panel: every image at full size, in a lightbox-enabled grid.
	 */
	public function panel_gallery(): void {
		$gallery = ProductMeta::gallery( (int) get_the_ID() );

		echo '<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">';

		foreach ( $gallery as $image_id ) {
			$full = wp_get_attachment_image_url( $image_id, 'full' );

			if ( ! $full ) {
				continue;
			}

			printf(
				'<a class="media-frame" href="%1$s" data-lightbox-item data-caption="%2$s"><img src="%3$s" alt="%2$s" width="480" height="480" loading="lazy" decoding="async"></a>',
				esc_url( (string) $full ),
				esc_attr( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ),
				esc_url( (string) wp_get_attachment_image_url( $image_id, 'erfan-product-card' ) )
			);
		}

		echo '</div>';
	}

	/**
	 * FAQ panel (product repeater `faq`).
	 */
	public function panel_faq(): void {
		$faqs = ProductMeta::faqs( (int) get_the_ID() );

		echo '<div class="accordion" data-accordion>';

		foreach ( $faqs as $index => $faq ) {
			printf(
				'<div class="accordion__item" data-accordion-item>
					<h3 class="accordion__heading">
						<button type="button" class="accordion__trigger" data-accordion-trigger aria-expanded="%1$s" aria-controls="faq-panel-%2$d" id="faq-trigger-%2$d">
							<span>%3$s</span>%4$s
						</button>
					</h3>
					<div class="accordion__panel" id="faq-panel-%2$d" role="region" aria-labelledby="faq-trigger-%2$d" data-accordion-panel %5$s>
						<div class="prose prose--sm">%6$s</div>
					</div>
				</div>',
				$index === 0 ? 'true' : 'false',
				(int) $index,
				esc_html( (string) $faq['question'] ),
				erfan_icon( 'chevron-down', array( 'size' => 20 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$index === 0 ? '' : 'hidden',
				wp_kses_post( wpautop( (string) $faq['answer'] ) )
			);
		}

		echo '</div>';
	}
}
