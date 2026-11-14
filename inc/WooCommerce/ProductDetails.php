<?php
/** Front-end presentation for the site's legacy WooCommerce product metadata.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\WooCommerce;

use WP_Post;
use WP_Term;

final class ProductDetails {
	/** @var list<int> Published project IDs in the product relationship order. */
	private array $related_project_ids = array();

	public function __construct() {
		add_filter( 'woocommerce_product_tabs', array( $this, 'register_product_tabs' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_subtitle' ), 6 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_catalog_link' ), 35 );
	}

	/** Add data-backed tabs without replacing WooCommerce's native product content. */
	public function register_product_tabs( array $tabs ): array {
		$product_id = get_the_ID();
		if ( $product_id <= 0 ) {
			return $tabs;
		}

		$technical_rows = $this->get_technical_rows( $product_id );
		$features       = $this->get_simple_features( $product_id );
		$feature_values = $this->get_repeater_rows( $product_id, 'product-feature2_copy', array( 'add-new-feature', 'vaule_of_variable' ) );
		$usage_rows     = $this->get_repeater_rows( $product_id, 'usage_product', array( 'add-new-usage' ) );
		$usage_terms    = $this->get_usage_terms( $product_id );
		$gallery_ids    = $this->get_custom_gallery_ids( $product_id );
		$faq_rows       = $this->get_faq_rows( $product_id );
		$this->related_project_ids = $this->get_related_project_ids( $product_id );

		if ( ! empty( $technical_rows ) || ! empty( $features ) || ! empty( $feature_values ) || ! empty( $usage_rows ) || ! empty( $usage_terms ) || $this->get_catalog_url( $product_id ) ) {
			$tabs['es_specifications'] = array(
				'title'    => __( 'مشخصات و کاربرد', 'erfansanat-pro' ),
				'priority' => 12,
				'callback' => array( $this, 'render_specifications_tab' ),
			);
		}

		if ( ! empty( $gallery_ids ) ) {
			$tabs['es_gallery'] = array(
				'title'    => __( 'گالری محصول', 'erfansanat-pro' ),
				'priority' => 18,
				'callback' => array( $this, 'render_gallery_tab' ),
			);
		}

		if ( ! empty( $this->related_project_ids ) ) {
			$tabs['es_related_projects'] = array(
				'title'    => __( 'پروژه‌های مرتبط', 'erfansanat-pro' ),
				'priority' => 24,
				'callback' => array( $this, 'render_related_projects_tab' ),
			);
		}

		if ( ! empty( $faq_rows ) ) {
			$tabs['es_faq'] = array(
				'title'    => __( 'پرسش‌های متداول', 'erfansanat-pro' ),
				'priority' => 32,
				'callback' => array( $this, 'render_faq_tab' ),
			);
		}

		return $tabs;
	}

	/** Display the optional legacy product subtitle below WooCommerce's title. */
	public function render_subtitle(): void {
		$subtitle = $this->get_text_meta( get_the_ID(), 'zireonvan' );
		if ( '' === $subtitle ) {
			return;
		}

		echo '<p class="es-product-subtitle">' . esc_html( $subtitle ) . '</p>';
	}

	/** Keep the product's catalog download close to the purchase controls. */
	public function render_catalog_link(): void {
		$url = $this->get_catalog_url( get_the_ID() );
		if ( '' === $url ) {
			return;
		}

		printf(
			'<a class="es-product-catalog" href="%1$s" target="_blank" rel="noopener noreferrer"><span>%2$s</span><span aria-hidden="true">↗</span></a>',
			esc_url( $url ),
			esc_html__( 'دریافت کاتالوگ محصول', 'erfansanat-pro' )
		);
	}

	/** Render only the populated, public-facing compatibility fields. */
	public function render_specifications_tab( string $key = '', array $tab = array() ): void {
		$product_id    = get_the_ID();
		$technical_rows = $this->get_technical_rows( $product_id );
		$features       = $this->get_simple_features( $product_id );
		$feature_values = $this->get_repeater_rows( $product_id, 'product-feature2_copy', array( 'add-new-feature', 'vaule_of_variable' ) );
		$usage_rows     = $this->get_repeater_rows( $product_id, 'usage_product', array( 'add-new-usage' ) );
		$usage_terms    = $this->get_usage_terms( $product_id );

		?>
		<div class="es-product-detail-tabs es-product-specifications">
			<?php if ( ! empty( $technical_rows ) ) : ?>
				<h2><?php esc_html_e( 'مشخصات فنی', 'erfansanat-pro' ); ?></h2>
				<table class="es-product-specs"><tbody>
					<?php foreach ( $technical_rows as $row ) : ?>
						<tr><th scope="row"><?php echo esc_html( $row['label'] ); ?></th><td><?php echo esc_html( $row['value'] ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table>
			<?php endif; ?>

			<?php if ( ! empty( $feature_values ) ) : ?>
				<h2 class="mt-8"><?php esc_html_e( 'ویژگی‌ها و مقادیر', 'erfansanat-pro' ); ?></h2>
				<dl class="es-product-feature-table">
					<?php foreach ( $feature_values as $row ) : ?>
						<?php if ( '' === $row['add-new-feature'] && '' === $row['vaule_of_variable'] ) { continue; } ?>
						<div><?php if ( '' !== $row['add-new-feature'] ) : ?><dt><?php echo esc_html( $row['add-new-feature'] ); ?></dt><?php endif; ?><?php if ( '' !== $row['vaule_of_variable'] ) : ?><dd><?php echo esc_html( $row['vaule_of_variable'] ); ?></dd><?php endif; ?></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>

			<?php if ( ! empty( $features ) ) : ?>
				<h2 class="mt-8"><?php esc_html_e( 'ویژگی‌های محصول', 'erfansanat-pro' ); ?></h2>
				<ul class="es-product-features list-none p-0">
					<?php foreach ( $features as $feature ) : ?><li><?php echo esc_html( $feature ); ?></li><?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! empty( $usage_terms ) || ! empty( $usage_rows ) ) : ?>
				<h2 class="mt-8"><?php esc_html_e( 'موارد استفاده', 'erfansanat-pro' ); ?></h2>
				<?php if ( ! empty( $usage_terms ) ) : ?>
					<ul class="es-product-features list-none p-0">
						<?php foreach ( $usage_terms as $term_name ) : ?><li><?php echo esc_html( $term_name ); ?></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $usage_rows ) ) : ?>
					<ul class="es-product-features list-none p-0">
						<?php foreach ( $usage_rows as $row ) : ?>
							<?php if ( '' !== $row['add-new-usage'] ) : ?><li><?php echo esc_html( $row['add-new-usage'] ); ?></li><?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Render the legacy comma-separated image IDs as a gallery. */
	public function render_gallery_tab( string $key = '', array $tab = array() ): void {
		$gallery_ids = $this->get_custom_gallery_ids( get_the_ID() );
		if ( empty( $gallery_ids ) ) {
			return;
		}
		?>
		<div class="es-product-detail-tabs">
			<h2><?php esc_html_e( 'گالری محصول', 'erfansanat-pro' ); ?></h2>
			<div class="es-product-extra-gallery">
				<?php foreach ( $gallery_ids as $attachment_id ) : ?>
					<?php $image_url = wp_get_attachment_image_url( $attachment_id, 'full' ); ?>
					<?php if ( ! is_string( $image_url ) || '' === $image_url ) { continue; } ?>
					<a href="<?php echo esc_url( $image_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'نمایش تصویر %s', 'erfansanat-pro' ), get_the_title() ) ); ?>">
						<?php echo wp_get_attachment_image( $attachment_id, 'woocommerce_thumbnail', false, array( 'alt' => get_the_title(), 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/** Render related projects while preserving the ordered project ID list. */
	public function render_related_projects_tab( string $key = '', array $tab = array() ): void {
		if ( empty( $this->related_project_ids ) ) {
			return;
		}
		?>
		<div class="es-product-detail-tabs">
			<h2><?php esc_html_e( 'پروژه‌های مرتبط با این محصول', 'erfansanat-pro' ); ?></h2>
			<div class="es-product-projects">
				<?php foreach ( $this->related_project_ids as $project_id ) : ?>
					<?php $project = get_post( $project_id ); ?>
					<?php if ( ! $project instanceof WP_Post ) { continue; } ?>
					<a href="<?php echo esc_url( get_permalink( $project ) ); ?>"><?php echo esc_html( get_the_title( $project ) ); ?><span class="mr-2" aria-hidden="true">←</span></a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/** Render product and product-category FAQs using the legacy repeater shape. */
	public function render_faq_tab( string $key = '', array $tab = array() ): void {
		$faq_rows = $this->get_faq_rows( get_the_ID() );
		if ( empty( $faq_rows ) ) {
			return;
		}
		?>
		<div class="es-product-detail-tabs">
			<h2><?php esc_html_e( 'پرسش‌های متداول', 'erfansanat-pro' ); ?></h2>
			<div class="es-product-faq">
				<?php foreach ( $faq_rows as $row ) : ?>
					<details>
						<summary><?php echo esc_html( $row['name_question'] ); ?></summary>
						<div class="es-product-faq__answer"><?php echo wp_kses_post( wpautop( esc_html( $row['answer_question'] ) ) ); ?></div>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * @return list<array{label:string,value:string}>
	 */
	private function get_technical_rows( int $product_id ): array {
		$labels = array(
			'product_id'    => __( 'شناسه محصول', 'erfansanat-pro' ),
			'gs1_id'        => __( 'شناسه GS1', 'erfansanat-pro' ),
			'national_code' => __( 'کد ملی محصول', 'erfansanat-pro' ),
			'hs_id'         => __( 'کد تعرفه HS', 'erfansanat-pro' ),
			'isic_id'       => __( 'کد ISIC', 'erfansanat-pro' ),
			'cpc_id'        => __( 'کد CPC', 'erfansanat-pro' ),
			'english_titl'  => __( 'نام انگلیسی', 'erfansanat-pro' ),
			'before-sale-c' => __( 'قیمت پیش از فروش', 'erfansanat-pro' ),
		);
		$rows = array();

		foreach ( $labels as $meta_key => $label ) {
			$value = $this->get_text_meta( $product_id, $meta_key );
			if ( '' !== $value ) {
				$rows[] = array( 'label' => $label, 'value' => $value );
			}
		}

		$sale_flag = $this->get_text_meta( $product_id, 'true_sale' );
		if ( in_array( $sale_flag, array( 'true', 'false' ), true ) ) {
			$rows[] = array(
				'label' => __( 'وضعیت فروش ویژه', 'erfansanat-pro' ),
				'value' => 'true' === $sale_flag ? __( 'فعال', 'erfansanat-pro' ) : __( 'غیرفعال', 'erfansanat-pro' ),
			);
		}

		return $rows;
	}

	/** @return list<string> */
	private function get_simple_features( int $product_id ): array {
		$features = $this->get_repeater_rows( $product_id, 'product-feature', array( 'add-new-feature' ) );
		$values   = array();
		foreach ( $features as $row ) {
			if ( '' !== $row['add-new-feature'] ) {
				$values[] = $row['add-new-feature'];
			}
		}
		return $values;
	}

	/**
	 * Read and normalize the site's JetEngine-compatible associative repeater rows.
	 *
	 * @param list<string> $field_keys Expected row field keys.
	 * @return list<array<string,string>>
	 */
	private function get_repeater_rows( int $post_id, string $meta_key, array $field_keys ): array {
		$value = get_post_meta( $post_id, $meta_key, true );
		if ( ! is_array( $value ) ) {
			return array();
		}

		$rows = array();
		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$row = array();
			foreach ( $field_keys as $field_key ) {
				$field_value       = $item[ $field_key ] ?? '';
				$row[ $field_key ] = is_scalar( $field_value ) ? trim( (string) $field_value ) : '';
			}
			if ( array_filter( $row, static fn( string $field_value ): bool => '' !== $field_value ) ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/** @return list<string> */
	private function get_usage_terms( int $product_id ): array {
		$term_ids = $this->normalize_ids( get_post_meta( $product_id, 'usage_countr', true ) );
		if ( empty( $term_ids ) || ! taxonomy_exists( 'project_type' ) ) {
			return array();
		}

		$names = array();
		foreach ( $term_ids as $term_id ) {
			$term = get_term( $term_id, 'project_type' );
			if ( $term instanceof WP_Term ) {
				$names[] = $term->name;
			}
		}
		return array_values( array_unique( $names ) );
	}

	/** @return list<int> */
	private function get_custom_gallery_ids( int $product_id ): array {
		$raw_value = get_post_meta( $product_id, 'galerry_produ', true );
		$ids       = $this->normalize_ids( $raw_value );
		$ids       = array_values(
			array_filter(
				$ids,
				static function ( int $attachment_id ): bool {
					return wp_attachment_is_image( $attachment_id );
				}
			)
		);
		return $ids;
	}

	/** @return list<int> */
	private function get_related_project_ids( int $product_id ): array {
		if ( ! post_type_exists( 'projects' ) ) {
			return array();
		}
		$requested_ids = $this->normalize_ids( get_post_meta( $product_id, 'project-ids', true ) );
		if ( empty( $requested_ids ) ) {
			return array();
		}

		$published_ids = get_posts(
			array(
				'post_type'              => 'projects',
				'post_status'            => 'publish',
				'post__in'               => $requested_ids,
				'orderby'                => 'post__in',
				'numberposts'            => count( $requested_ids ),
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return array_values( array_filter( array_map( 'absint', $published_ids ) ) );
	}

	/** @return list<array{name_question:string,answer_question:string}> */
	private function get_faq_rows( int $product_id ): array {
		$faq_rows = $this->get_repeater_rows( $product_id, 'faq', array( 'name_question', 'answer_question' ) );
		if ( taxonomy_exists( 'product_cat' ) ) {
			$categories = get_the_terms( $product_id, 'product_cat' );
			if ( is_array( $categories ) ) {
				foreach ( $categories as $category ) {
					if ( ! $category instanceof WP_Term ) {
						continue;
					}
					$faq_rows = array_merge(
						$faq_rows,
						$this->normalize_repeater_value(
							get_term_meta( $category->term_id, 'faq', true ),
							array( 'name_question', 'answer_question' )
						)
					);
				}
			}
		}

		$unique_rows = array();
		$seen        = array();
		foreach ( $faq_rows as $row ) {
			$question = trim( $row['name_question'] );
			$answer   = trim( $row['answer_question'] );
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$signature = md5( $question . "\0" . $answer );
			if ( isset( $seen[ $signature ] ) ) {
				continue;
			}
			$seen[ $signature ] = true;
			$unique_rows[]     = array( 'name_question' => $question, 'answer_question' => $answer );
		}

		return $unique_rows;
	}

	/**
	 * Normalize repeater arrays from both post meta and term meta.
	 *
	 * @param mixed       $value Stored repeater value.
	 * @param list<string> $field_keys Expected row fields.
	 * @return list<array<string,string>>
	 */
	private function normalize_repeater_value( $value, array $field_keys ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$rows = array();
		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$row = array();
			foreach ( $field_keys as $field_key ) {
				$field_value       = $item[ $field_key ] ?? '';
				$row[ $field_key ] = is_scalar( $field_value ) ? trim( (string) $field_value ) : '';
			}
			if ( array_filter( $row, static fn( string $field_value ): bool => '' !== $field_value ) ) {
				$rows[] = $row;
			}
		}
		return $rows;
	}

	/** @return list<int> */
	private function normalize_ids( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,]+/', trim( $value ) );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $candidate ) {
			$is_positive_integer = is_int( $candidate ) && $candidate > 0;
			$is_numeric_string  = is_string( $candidate ) && ctype_digit( trim( $candidate ) );
			if ( $is_positive_integer || $is_numeric_string ) {
				$id = absint( $candidate );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	private function get_text_meta( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	private function get_catalog_url( int $post_id ): string {
		$value = $this->get_text_meta( $post_id, 'product-catalog-file' );
		return '' !== $value ? esc_url_raw( $value, array( 'http', 'https' ) ) : '';
	}
}
