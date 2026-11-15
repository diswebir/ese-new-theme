<?php
/**
 * Shared meta box engine.
 *
 * Declarative fields, JetEngine-compatible storage, WordPress-native controls:
 * the media library for images, a search picker for related objects, a
 * drag-and-drop repeater for `item-N` arrays, and Jalali-aware date inputs.
 *
 * Concrete meta boxes only describe their sections; everything below this class
 * is rendering + validation, so the resulting database rows are byte-for-byte
 * compatible with the legacy JetEngine fields.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Admin\MetaBoxes;

use ErfanSanat\Data\Meta\Repeater;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for project / product / term meta boxes.
 */
abstract class BaseMetaBox {

	/**
	 * Meta box id.
	 */
	abstract public function id(): string;

	/**
	 * Meta box title.
	 */
	abstract public function title(): string;

	/**
	 * Post types this box is attached to.
	 *
	 * @return string[]
	 */
	abstract public function post_types(): array;

	/**
	 * Sections, each optionally rendered as a tab.
	 *
	 * Field keys:
	 *   key          — meta key (exact legacy spelling)
	 *   type         — text|textarea|code|number|url|date|datetime|select|image|
	 *                  gallery|file|objects|repeater|heading|info
	 *   label, hint  — UI copy
	 *   options      — select options
	 *   subfields    — repeater subfields (subfield key => label)
	 *   object       — post type / taxonomy for `objects`
	 *   taxonomy     — taxonomy for `objects` when it is a term picker
	 *   rows         — number of textarea rows
	 *   additive     — true when the key is theme-only (not part of legacy data)
	 *
	 * @return array<int, array<string, mixed>>
	 */
	abstract protected function sections(): array;

	/**
	 * Nonce action for this box.
	 */
	protected function nonce_action(): string {
		return 'erfan_meta_' . $this->id();
	}

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register the meta box on its screens.
	 */
	public function add(): void {
		foreach ( $this->post_types() as $post_type ) {
			add_meta_box(
				'erfan-' . $this->id(),
				$this->title(),
				array( $this, 'render' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render the box.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function render( $post ): void {
		$sections = $this->sections();
		$tabs     = count( $sections ) > 1;

		wp_nonce_field( $this->nonce_action(), '_erfan_meta_nonce' );

		printf(
			'<div class="erfan-meta erfan-tabs" data-admin-tabs="%1$s" data-active="%2$s">',
			esc_attr( $this->id() ),
			esc_attr( (string) ( $sections[0]['key'] ?? 'main' ) )
		);

		if ( $tabs ) {
			echo '<div class="erfan-tabs__nav" role="tablist">';

			foreach ( $sections as $index => $section ) {
				printf(
					'<button type="button" class="erfan-tabs__button" role="tab" data-admin-tab="%1$s" id="erfan-tab-%2$s" aria-controls="erfan-panel-%2$s" aria-selected="%3$s">%4$s</button>',
					esc_attr( (string) $section['key'] ),
					esc_attr( $this->id() . '-' . $section['key'] ),
					$index === 0 ? 'true' : 'false',
					esc_html( (string) ( $section['label'] ?? '' ) )
				);
			}

			echo '</div>';
		}

		foreach ( $sections as $index => $section ) {
			printf(
				'<div class="erfan-tabs__panel" role="tabpanel" data-admin-panel="%1$s" id="erfan-panel-%2$s" aria-labelledby="erfan-tab-%2$s"%3$s>',
				esc_attr( (string) $section['key'] ),
				esc_attr( $this->id() . '-' . $section['key'] ),
				( $tabs && $index > 0 ) ? ' hidden' : ''
			);

			if ( ! empty( $section['description'] ) ) {
				printf( '<p class="erfan-meta__intro">%s</p>', esc_html( (string) $section['description'] ) );
			}

			foreach ( (array) ( $section['fields'] ?? array() ) as $field ) {
				$this->render_field( (int) $post->ID, $field );
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Render one field.
	 *
	 * @param int                  $post_id Object ID.
	 * @param array<string, mixed> $field   Field definition.
	 */
	protected function render_field( int $post_id, array $field ): void {
		$key   = (string) ( $field['key'] ?? '' );
		$type  = (string) ( $field['type'] ?? 'text' );
		$label = (string) ( $field['label'] ?? $key );
		$value = get_post_meta( $post_id, $key, true );

		if ( ! empty( $field['additive'] ) ) {
			$value = get_post_meta( $post_id, $key, true );
		}

		if ( 'info' === $type ) {
			printf( '<div class="erfan-help">%s</div>', wp_kses_post( (string) ( $field['text'] ?? '' ) ) );

			return;
		}

		echo '<div class="erfan-field">';

		if ( 'heading' !== $type ) {
			printf( '<label class="erfan-field__label" for="erfan-%1$s">%2$s</label>', esc_attr( $key ), esc_html( $label ) );
		} else {
			printf( '<h3>%s</h3>', esc_html( $label ) );
		}

		$input_id = 'erfan-' . sanitize_html_class( $key );
		$name     = $key;
		$value    = $this->decode( $value, $field );

		switch ( $type ) {
			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="%3$d">%4$s</textarea>',
					esc_attr( $input_id ),
					esc_attr( $name ),
					(int) ( $field['rows'] ?? 4 ),
					esc_textarea( (string) $value )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $input_id ), esc_attr( $name ) );

				foreach ( (array) ( $field['options'] ?? array() ) as $option_value => $option_label ) {
					printf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( (string) $option_label )
					);
				}

				echo '</select>';
				break;

			case 'url':
				printf(
					'<input type="url" id="%1$s" name="%2$s" value="%3$s" dir="ltr" placeholder="https://" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="0" step="1" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'code':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" dir="ltr" class="code" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'date':
				printf(
					'<input type="date" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				$this->render_jalali_hint( (string) $value );
				break;

			case 'datetime':
				printf(
					'<input type="datetime-local" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( str_replace( ' ', 'T', (string) $value ) )
				);
				$this->render_jalali_hint( (string) $value );
				break;

			case 'image':
				$this->render_media( $key, (string) $value, 'single' );
				break;

			case 'gallery':
				$this->render_media( $key, (string) $value, 'multi' );
				break;

			case 'file':
				$this->render_media( $key, (string) $value, 'file' );
				break;

			case 'objects':
				$this->render_objects( $key, (array) $value, $field );
				break;

			case 'repeater':
				$this->render_repeater( $key, (array) $value, $field );
				break;

			case 'text':
			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $input_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
		}

		if ( ! empty( $field['hint'] ) ) {
			printf( '<span class="erfan-field__hint">%s</span>', esc_html( (string) $field['hint'] ) );
		}

		if ( ! empty( $field['key_note'] ) ) {
			printf( '<span class="erfan-field__hint">%s <span class="erfan-field__key">%s</span></span>', esc_html__( 'کلید ذخیره‌سازی:', 'erfansanat' ), esc_html( $key ) );
		}

		echo '</div>';
	}

	/**
	 * Decode a stored value into the shape the control expects.
	 *
	 * @param mixed                $value Raw meta value.
	 * @param array<string, mixed> $field Field definition.
	 * @return mixed
	 */
	protected function decode( $value, array $field ) {
		$type = (string) ( $field['type'] ?? 'text' );

		if ( 'image' === $type ) {
			return (string) absint( $value );
		}

		if ( 'gallery' === $type ) {
			return implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $value ) ) ) );
		}

		if ( 'objects' === $type ) {
			return array_filter( array_map( 'absint', (array) $value ) );
		}

		return $value;
	}

	/**
	 * Jalali equivalent of a stored date, shown under the input.
	 *
	 * @param string $value Stored MySQL date.
	 */
	protected function render_jalali_hint( string $value ): void {
		if ( '' === $value || str_starts_with( $value, '0000' ) ) {
			return;
		}

		printf(
			'<span class="erfan-field__hint">%s</span>',
			esc_html(
				sprintf(
					/* translators: %s: Jalali date. */
					__( 'معادل شمسی: %s', 'erfansanat' ),
					erfan_jalali_date( $value )
				)
			)
		);
	}

	/**
	 * Media library picker (single image, gallery, or file URL).
	 *
	 * @param string $key   Field name.
	 * @param string $value Stored value (ID list, or URL for files).
	 * @param string $mode  `single`, `multi` or `file`.
	 */
	protected function render_media( string $key, string $value, string $mode ): void {
		$items = array();

		if ( 'file' === $mode ) {
			if ( '' !== $value ) {
				$items[] = array(
					'id'  => 0,
					'url' => $value,
				);
			}
		} else {
			foreach ( array_filter( array_map( 'absint', explode( ',', $value ) ) ) as $attachment_id ) {
				$url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );

				$items[] = array(
					'id'  => $attachment_id,
					'url' => (string) ( $url ?: '' ),
				);
			}
		}

		printf(
			'<div class="erfan-media" data-media-picker data-mode="%1$s" data-type="%2$s" data-title="%3$s" data-button="%4$s" data-prompt="%5$s">',
			esc_attr( $mode ),
			esc_attr( 'file' === $mode ? '*/*' : 'image' ),
			esc_attr( sprintf( /* translators: %s: field name. */ __( 'انتخاب برای %s', 'erfansanat' ), $key ) ),
			esc_attr__( 'استفاده از انتخاب', 'erfansanat' ),
			esc_attr__( 'شناسه یا نشانی را وارد کنید (چند مورد با کاما).', 'erfansanat' )
		);

		echo '<div class="erfan-media__preview" data-media-preview>';

		foreach ( $items as $item ) {
			printf(
				'<div class="erfan-media__item" data-id="%1$d" data-url="%2$s">',
				(int) $item['id'],
				esc_attr( (string) $item['url'] )
			);

			if ( 'file' === $mode ) {
				printf( '<span class="erfan-media__file">%s</span>', esc_html( (string) $item['url'] ) );
			} elseif ( '' !== (string) $item['url'] ) {
				printf( '<img src="%s" alt="" />', esc_url( (string) $item['url'] ) );
			} else {
				printf( '<span class="erfan-media__file">#%d</span>', (int) $item['id'] );
			}

			echo '<div class="erfan-media__actions"><button type="button" class="button-link erfan-media__remove" data-media-remove aria-label="' . esc_attr__( 'حذف', 'erfansanat' ) . '">×</button></div>';
			echo '</div>';
		}

		echo '</div>';

		echo '<div class="erfan-media__toolbar">';
		printf(
			'<button type="button" class="button button-secondary" data-media-select>%s</button>',
			esc_html( 'file' === $mode ? __( 'انتخاب فایل', 'erfansanat' ) : __( 'انتخاب تصویر از کتابخانه', 'erfansanat' ) )
		);
		printf(
			'<button type="button" class="button-link" data-media-clear%1$s>%2$s</button>',
			$items ? '' : ' hidden',
			esc_html__( 'پاک کردن', 'erfansanat' )
		);
		echo '</div>';

		printf(
			'<input type="hidden" name="%1$s" value="%2$s" data-media-input />',
			esc_attr( $key ),
			esc_attr( $value )
		);

		echo '</div>';
	}

	/**
	 * Object picker (related products / projects / terms).
	 *
	 * @param string               $key   Field name.
	 * @param int[]                $value Selected IDs.
	 * @param array<string, mixed> $field Field definition.
	 */
	protected function render_objects( string $key, array $value, array $field ): void {
		$object  = (string) ( $field['object'] ?? 'product' );
		$mode    = (string) ( $field['mode'] ?? 'multi' );
		$name    = 'multi' === $mode ? $key . '[]' : $key;

		printf(
			'<div class="erfan-picker" data-object-picker data-object="%1$s" data-mode="%2$s" data-name="%3$s" data-placeholder="%4$s">',
			esc_attr( $object ),
			esc_attr( $mode ),
			esc_attr( $name ),
			esc_attr( (string) ( $field['placeholder'] ?? __( 'نام را جست‌وجو کنید…', 'erfansanat' ) ) )
		);

		echo '<div class="erfan-picker__chips" data-object-picker-chips>';

		foreach ( array_filter( array_map( 'absint', $value ) ) as $object_id ) {
			$title = $this->object_title( $object_id, $object );

			printf(
				'<span class="erfan-picker__chip">%1$s<input type="hidden" name="%2$s" value="%3$d" /><button type="button" data-object-picker-remove aria-label="%4$s">×</button></span>',
				esc_html( $title ),
				esc_attr( $name ),
				$object_id,
				esc_attr__( 'حذف از فهرست', 'erfansanat' )
			);
		}

		echo '</div>';

		echo '<div class="erfan-picker__search">';
		printf(
			'<input type="search" id="erfan-%1$s" data-object-picker-search placeholder="%2$s" autocomplete="off" />',
			esc_attr( sanitize_html_class( $key ) ),
			esc_attr( (string) ( $field['placeholder'] ?? __( 'نام را جست‌وجو کنید…', 'erfansanat' ) ) )
		);
		printf( '<button type="button" class="button" data-object-picker-go>%s</button>', esc_html__( 'جست‌وجو', 'erfansanat' ) );
		echo '</div>';

		printf(
			'<ul class="erfan-picker__results" data-object-picker-results></ul><p class="erfan-picker__status" data-object-picker-status>%s</p></div>',
			esc_html__( 'برای جست‌وجو حداقل دو حرف وارد کنید.', 'erfansanat' )
		);
	}

	/**
	 * Repeater control (JetEngine `item-N` storage).
	 *
	 * @param string                    $key   Field name.
	 * @param array<int|string, mixed>  $value Existing rows.
	 * @param array<string, mixed>      $field Field definition.
	 */
	protected function render_repeater( string $key, array $value, array $field ): void {
		$subfields = (array) ( $field['subfields'] ?? array() );
		$rows      = array_values( $value );
		$max       = (int) ( $field['max'] ?? 50 );

		/* Always start with one visible row so the control is discoverable. */
		if ( ! $rows ) {
			$rows = array( array() );
		}

		printf(
			'<div class="erfan-repeater" data-repeater="%1$s" data-max="%2$d" data-max-message="%3$s" data-confirm-message="%4$s">',
			esc_attr( $key ),
			$max,
			esc_attr__( 'به حداکثر تعداد ردیف رسیده‌اید.', 'erfansanat' ),
			esc_attr__( 'این ردیف حذف شود؟', 'erfansanat' )
		);

		echo '<div class="erfan-repeater__rows" data-repeater-rows>';

		foreach ( $rows as $index => $row ) {
			$this->render_repeater_row( $key, $index, (array) $row, $subfields, $index > 0 );
		}

		echo '</div>';

		/* Prototype row (never submitted). */
		printf( '<template data-repeater-template>%s</template>', $this->repeater_row_markup( $key, '__INDEX__', array(), $subfields, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Authored markup.

		echo '<div class="erfan-repeater__footer">';
		printf(
			'<button type="button" class="button button-secondary" data-repeater-add>%s</button>',
			esc_html__( 'افزودن ردیف', 'erfansanat' )
		);
		printf(
			'<span class="erfan-repeater__count">%s <span class="erfan-field__key">%s</span></span>',
			esc_html__( 'کلید ذخیره‌سازی:', 'erfansanat' ),
			esc_html( $key )
		);
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render one repeater row.
	 *
	 * @param string               $key       Field name.
	 * @param int                  $index     Row index.
	 * @param array<string, mixed> $row       Row values.
	 * @param array<string, string> $subfields Subfield map.
	 * @param bool                 $collapsed Start collapsed.
	 */
	protected function render_repeater_row( string $key, int $index, array $row, array $subfields, bool $collapsed = false ): void {
		echo $this->repeater_row_markup( $key, (string) $index, $row, $subfields, $collapsed ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
	}

	/**
	 * Repeater row markup (used for existing rows and the template prototype).
	 *
	 * @param string                $key       Field name.
	 * @param string                $index     Row index, or `__INDEX__` for the prototype.
	 * @param array<string, mixed>  $row       Row values.
	 * @param array<string, string> $subfields Subfields.
	 * @param bool                  $collapsed Start collapsed.
	 */
	protected function repeater_row_markup( string $key, string $index, array $row, array $subfields, bool $collapsed = false ): string {
		$primary    = (string) array_key_first( $subfields );
		$summary    = trim( (string) ( $row[ $primary ] ?? '' ) );
		$label      = (string) ( $subfields[ $primary ] ?? __( 'ردیف', 'erfansanat' ) );
		$row_name   = $key . '[item-' . $index . ']';

		$html  = sprintf(
			'<div class="erfan-repeater__row%1$s" data-repeater-row><span class="erfan-repeater__handle" data-repeater-handle aria-hidden="true"></span><div class="erfan-repeater__body">',
			$collapsed ? '' : ' is-open'
		);

		$html .= sprintf(
			'<button type="button" class="erfan-repeater__summary" data-repeater-toggle aria-expanded="%1$s"><span data-repeater-summary data-placeholder="%2$s">%3$s</span></button>',
			$collapsed ? 'false' : 'true',
			esc_attr( $label ),
			$summary !== '' ? esc_html( $summary ) : esc_html( $label )
		);

		$html .= '<div class="erfan-repeater__fields">';

		foreach ( $subfields as $subfield => $subfield_label ) {
			$field_id = 'erfan-' . sanitize_html_class( $key . '-' . $index . '-' . $subfield );

			if ( preg_match( '/(answer|پاسخ|description|متن)/u', (string) $subfield . (string) $subfield_label ) ) {
				$html .= sprintf(
					'<label class="erfan-field__label" for="%1$s">%2$s</label><textarea id="%1$s" name="%3$s" rows="3">%4$s</textarea>',
					esc_attr( $field_id ),
					esc_html( $subfield_label ),
					esc_attr( $row_name . '[' . $subfield . ']' ),
					esc_textarea( (string) ( $row[ $subfield ] ?? '' ) )
				);
			} else {
				$html .= sprintf(
					'<label class="erfan-field__label" for="%1$s">%2$s</label><input type="text" id="%1$s" name="%3$s" value="%4$s" data-repeater-primary />',
					esc_attr( $field_id ),
					esc_html( $subfield_label ),
					esc_attr( $row_name . '[' . $subfield . ']' ),
					esc_attr( (string) ( $row[ $subfield ] ?? '' ) )
				);
			}
		}

		$html .= '</div></div><div class="erfan-repeater__actions">';
		$html .= sprintf(
			'<button type="button" class="button-link" data-repeater-remove aria-label="%s">×</button>',
			esc_attr__( 'حذف ردیف', 'erfansanat' )
		);
		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Resolve a title for a stored object reference.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $object    Post type or `tax:taxonomy`.
	 */
	protected function object_title( int $object_id, string $object ): string {
		if ( 0 === strpos( $object, 'tax:' ) ) {
			$term = get_term( $object_id, substr( $object, 4 ) );

			if ( $term instanceof \WP_Term ) {
				return $term->name;
			}

			return '#' . $object_id;
		}

		$title = get_the_title( $object_id );

		return '' !== $title ? $title : '#' . $object_id;
	}

	/**
	 * Persist every declared field.
	 *
	 * @param int           $post_id Saved post ID.
	 * @param \WP_Post|null $post    Post object.
	 */
	public function save( $post_id, $post = null ): void {
		$post_id = (int) $post_id;

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return;
		}

		if ( ! isset( $_POST['_erfan_meta_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['_erfan_meta_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, $this->nonce_action() ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( $this->sections() as $section ) {
			foreach ( (array) ( $section['fields'] ?? array() ) as $field ) {
				$key  = (string) ( $field['key'] ?? '' );
				$type = (string) ( $field['type'] ?? 'text' );

				if ( '' === $key || in_array( $type, array( 'info', 'heading' ), true ) ) {
					continue;
				}

				$this->save_field( $post_id, $key, $type, $field );
			}
		}

		$this->after_save( $post_id );
	}

	/**
	 * Save a single field.
	 *
	 * @param int                  $post_id Object ID.
	 * @param string               $key     Meta key.
	 * @param string               $type    Field type.
	 * @param array<string, mixed> $field   Field definition.
	 */
	protected function save_field( int $post_id, string $key, string $type, array $field ): void {
		if ( 'repeater' === $type ) {
			$rows = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised below.
				? wp_unslash( $_POST[ $key ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				: array();

			$normalized = Repeater::normalize( $rows, $key, true );

			if ( $normalized ) {
				Repeater::save( $post_id, $key, $normalized );
			} else {
				delete_post_meta( $post_id, $key );
			}

			return;
		}

		$raw = null !== ( $_POST[ $key ] ?? null ) ? wp_unslash( $_POST[ $key ] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per type below.

		switch ( $type ) {
			case 'image':
				$value = absint( $raw );
				break;

			case 'gallery':
				$value = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) ) );
				break;

			case 'file':
			case 'url':
				$value = esc_url_raw( (string) $raw );
				break;

			case 'objects':
				$value = array_values( array_filter( array_map( 'absint', (array) $raw ) ) );
				break;

			case 'number':
				/* Preserve decimals (e.g. `erfan_rating` accepts 4.5); integers stay integers. */
				$raw_number = trim( str_replace( '٫', '.', erfan_fa_digits_to_latin( (string) $raw ) ) );
				$value       = '' === $raw_number ? '' : (string) floatval( $raw_number );
				break;

			case 'textarea':
				$value = wp_kses_post( (string) $raw );
				break;

			case 'date':
				$value = '' !== (string) $raw ? gmdate( 'Y-m-d', (int) strtotime( (string) $raw ) ) : '';
				break;

			case 'datetime':
				$value = '' !== (string) $raw ? gmdate( 'Y-m-d H:i:s', (int) strtotime( (string) $raw ) ) : '';
				break;

			default:
				/* Legacy keys go through the schema; theme-only keys stay plain text. */
				$value = in_array( $key, Schema::keys(), true )
					? Schema::sanitize( $key, $raw )
					: sanitize_text_field( (string) $raw );
		}

		$store_empty = ! empty( $field['store_empty'] );

		if ( '' === $value || array() === $value || '0' === (string) $value ) {
			if ( ! $store_empty || '' === (string) $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}

			return;
		}

		update_post_meta( $post_id, $key, $value );
	}

	/**
	 * Hook for subclasses: refresh derived data after saving.
	 *
	 * @param int $post_id Saved post ID.
	 */
	protected function after_save( int $post_id ): void {
		/* Intentionally empty — overridden when needed. */
	}
}
