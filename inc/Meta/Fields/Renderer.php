<?php
/**
 * Meta field renderer.
 *
 * Turns a registry definition into accessible, fully escaped admin markup.
 * Every field type is rendered server side, so the editor works even with
 * JavaScript disabled; the admin script only enhances it (media picker,
 * relation search, repeater rows, image ordering).
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Meta\Fields;

use ErfanSanatPro\Meta\Registry;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Renders meta boxes and fields.
 */
final class Renderer {

	/**
	 * Render a complete meta box: nonce, ownership marker and every field.
	 *
	 * @param array<string, mixed> $box         Box definition.
	 * @param int                  $object_id   Post ID or term ID.
	 * @param string               $object_type `post` or `term`.
	 * @param string               $box_id      Box id, used by the save handler.
	 */
	public static function box( array $box, int $object_id, string $object_type = 'post', string $box_id = '' ): void {
		wp_nonce_field( Registry::NONCE_ACTION, Registry::NONCE_NAME );

		if ( '' !== $box_id ) {
			printf(
				'<input type="hidden" name="%1$s[%2$s]" value="1" />',
				esc_attr( Registry::BOXES_KEY ),
				esc_attr( $box_id )
			);
		}

		$description = (string) ( $box['description'] ?? '' );

		if ( '' !== $description ) {
			printf( '<p class="esp-meta-box__intro">%s</p>', esc_html( $description ) );
		}

		echo '<div class="esp-meta-grid">';

		foreach ( (array) ( $box['fields'] ?? array() ) as $meta_key => $field ) {
			self::field( (string) $meta_key, (array) $field, $object_id, $object_type );
		}

		echo '</div>';
	}

	/**
	 * Render a single field.
	 *
	 * @param string               $meta_key    Legacy meta key (also the field id).
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Post ID or term ID.
	 * @param string               $object_type `post` or `term`.
	 */
	public static function field( string $meta_key, array $field, int $object_id, string $object_type = 'post' ): void {
		$type  = (string) ( $field['type'] ?? 'text' );
		$args  = (array) ( $field['args'] ?? array() );
		$label = (string) ( $field['label'] ?? $meta_key );
		$help  = (string) ( $field['help'] ?? '' );
		$id    = 'esp-field-' . sanitize_html_class( $meta_key );

		printf(
			'<div class="esp-field esp-field--%1$s" data-field="%2$s">',
			esc_attr( $type ),
			esc_attr( $meta_key )
		);

		if ( in_array( $type, array( 'media', 'media-list', 'relation-posts', 'relation-terms', 'repeater', 'readonly' ), true ) ) {
			printf(
				'<div class="esp-field__label" id="%1$s-label">%2$s</div>',
				esc_attr( $id ),
				esc_html( $label )
			);
			printf( '<div class="esp-field__control" role="group" aria-labelledby="%s">', esc_attr( $id . '-label' ) );
		} else {
			printf(
				'<label class="esp-field__label" for="%1$s">%2$s</label><div class="esp-field__control">',
				esc_attr( $id ),
				esc_html( $label )
			);
		}

		match ( $type ) {
			'numeric'          => self::render_numeric( $id, $meta_key, $field, $object_id, $object_type ),
			'url'              => self::render_url( $id, $meta_key, $field, $object_id, $object_type ),
			'select'           => self::render_select( $id, $meta_key, $field, $object_id, $object_type ),
			'media'            => self::render_media( $id, $meta_key, $object_id, $object_type ),
			'media-list'       => self::render_media_list( $id, $meta_key, $args, $object_id, $object_type ),
			'relation-posts'   => self::render_relation_posts( $id, $meta_key, $args, $object_id, $object_type ),
			'relation-terms'   => self::render_relation_terms( $id, $meta_key, $args, $object_id, $object_type ),
			'repeater'         => self::render_repeater( $id, $meta_key, $args, $object_id, $object_type ),
			'readonly'         => self::render_readonly( $meta_key, $field, $object_id, $object_type ),
			'textarea'         => self::render_textarea( $id, $meta_key, $field, $object_id, $object_type ),
			'html'             => self::render_textarea( $id, $meta_key, $field, $object_id, $object_type, 6 ),
			default            => self::render_text( $id, $meta_key, $field, $object_id, $object_type ),
		};

		echo '</div>';

		if ( '' !== $help ) {
			printf( '<p class="esp-field__help">%s</p>', esc_html( $help ) );
		}

		echo '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Simple controls
	 * ------------------------------------------------------------------ */

	/**
	 * Single line text input.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_text( string $id, string $meta_key, array $field, int $object_id, string $object_type ): void {
		printf(
			'<input type="text" class="widefat" id="%1$s" name="%2$s" value="%3$s" data-esp-field="%4$s" />',
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( Meta::string( $object_id, $meta_key, $object_type, (string) ( $field['default'] ?? '' ) ) ),
			esc_attr( $meta_key )
		);
	}

	/**
	 * Textarea.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 * @param int                  $rows        Visible rows.
	 */
	private static function render_textarea( string $id, string $meta_key, array $field, int $object_id, string $object_type, int $rows = 3 ): void {
		printf(
			'<textarea class="widefat" rows="%1$d" id="%2$s" name="%3$s" data-esp-field="%4$s">%5$s</textarea>',
			absint( $rows ),
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $meta_key ),
			esc_textarea( Meta::string( $object_id, $meta_key, $object_type, (string) ( $field['default'] ?? '' ) ) )
		);
	}

	/**
	 * Numeric input that accepts Persian digits.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_numeric( string $id, string $meta_key, array $field, int $object_id, string $object_type ): void {
		printf(
			'<input type="text" inputmode="decimal" dir="ltr" class="widefat esp-input--numeric" id="%1$s" name="%2$s" value="%3$s" data-esp-field="%4$s" />',
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( Meta::string( $object_id, $meta_key, $object_type, (string) ( $field['default'] ?? '' ) ) ),
			esc_attr( $meta_key )
		);
	}

	/**
	 * URL input.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_url( string $id, string $meta_key, array $field, int $object_id, string $object_type ): void {
		printf(
			'<input type="url" dir="ltr" class="widefat" id="%1$s" name="%2$s" value="%3$s" placeholder="https://" data-esp-field="%4$s" />',
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( Meta::string( $object_id, $meta_key, $object_type, (string) ( $field['default'] ?? '' ) ) ),
			esc_attr( $meta_key )
		);
	}

	/**
	 * Select control.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_select( string $id, string $meta_key, array $field, int $object_id, string $object_type ): void {
		$options = (array) ( $field['options'] ?? array() );
		$current = Meta::string( $object_id, $meta_key, $object_type, (string) ( $field['default'] ?? '' ) );

		printf(
			'<select class="widefat" id="%1$s" name="%2$s" data-esp-field="%3$s">',
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $meta_key )
		);

		foreach ( $options as $value => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $value ),
				selected( $current, (string) $value, false ),
				esc_html( (string) $label )
			);
		}

		echo '</select>';
	}

	/**
	 * Read-only value (view counters).
	 *
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_readonly( string $meta_key, array $field, int $object_id, string $object_type ): void {
		$args   = (array) ( $field['args'] ?? array() );
		$format = (string) ( $args['format'] ?? 'text' );

		// Read-only fields render no input at all: they are never posted and the
		// save handler must never write them.
		$display = 'number' === $format
			? number_format_i18n( Meta::int( $object_id, $meta_key, $object_type, 0 ) )
			: Meta::string( $object_id, $meta_key, $object_type, '' );

		printf(
			'<span class="esp-readonly" data-esp-field="%1$s">%2$s</span>',
			esc_attr( $meta_key ),
			esc_html( $display )
		);
	}

	/* ---------------------------------------------------------------------
	 * Media
	 * ------------------------------------------------------------------ */

	/**
	 * Single attachment picker.
	 *
	 * @param string $id          Field id.
	 * @param string $meta_key    Meta key.
	 * @param int    $object_id   Object ID.
	 * @param string $object_type Object type.
	 */
	private static function render_media( string $id, string $meta_key, int $object_id, string $object_type ): void {
		$attachment_id = Meta::int( $object_id, $meta_key, $object_type, 0 );
		$preview       = $attachment_id > 0 ? wp_get_attachment_image( $attachment_id, 'medium', false, array( 'class' => 'esp-media__image' ) ) : '';

		printf(
			'<div class="esp-media" data-esp-media data-attachment="%1$d" id="%2$s">',
			absint( $attachment_id ),
			esc_attr( $id )
		);

		printf(
			'<div class="esp-media__preview"%1$s>%2$s</div>',
			'' === $preview ? ' hidden' : '',
			wp_kses_post( $preview )
		);

		echo '<div class="esp-media__actions">';
		printf(
			'<button type="button" class="button esp-media__select">%s</button>',
			esc_html__( 'انتخاب تصویر', 'erfansanat-pro' )
		);
		printf(
			'<button type="button" class="button-link esp-media__remove"%s>%s</button>',
			$attachment_id > 0 ? '' : ' hidden',
			esc_html__( 'حذف تصویر', 'erfansanat-pro' )
		);
		echo '</div>';

		printf(
			'<input type="hidden" class="esp-media__input" name="%1$s" value="%2$s" data-esp-field="%3$s" />',
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $attachment_id > 0 ? (string) $attachment_id : '' ),
			esc_attr( $meta_key )
		);

		echo '</div>';
	}

	/**
	 * Multiple attachment picker storing a comma separated ID string.
	 *
	 * @param string $id          Field id.
	 * @param string $meta_key    Meta key.
	 * @param int    $object_id   Object ID.
	 * @param string $object_type Object type.
	 */
	private static function render_media_list( string $id, string $meta_key, array $args, int $object_id, string $object_type ): void {
		$attachment_ids = Meta::to_ids( Meta::get( $object_id, $meta_key, $object_type, array() ) );
		$maximum        = max( 0, (int) ( $args['max'] ?? 0 ) );

		printf(
			'<div class="esp-media-list" data-esp-media-list id="%1$s" data-max="%2$d">',
			esc_attr( $id ),
			$maximum
		);

		echo '<ul class="esp-media-list__items">';

		foreach ( $attachment_ids as $attachment_id ) {
			self::media_list_item( $meta_key, $attachment_id );
		}

		echo '</ul>';

		echo '<p class="esp-media-list__actions">';
		printf(
			'<button type="button" class="button esp-media-list__add">%s</button>',
			esc_html__( 'افزودن تصویر', 'erfansanat-pro' )
		);

		if ( $maximum > 0 ) {
			printf(
				'<span class="esp-media-list__limit">%s</span>',
				esc_html(
					sprintf(
						/* translators: %s: maximum number of images. */
						__( 'حداکثر %s تصویر', 'erfansanat-pro' ),
						number_format_i18n( $maximum )
					)
				)
			);
		}
		echo '</p>';

		printf(
			'<input type="hidden" class="esp-media-list__input" name="%1$s" value="%2$s" data-esp-field="%3$s" />',
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( implode( ',', $attachment_ids ) ),
			esc_attr( $meta_key )
		);

		echo '</div>';
	}

	/**
	 * A single row of a media list. Also used as the JS clone template.
	 *
	 * @param string $meta_key      Meta key.
	 * @param int    $attachment_id Attachment ID.
	 * @param bool   $is_template   Whether this is the hidden template row.
	 */
	public static function media_list_item( string $meta_key, int $attachment_id = 0, bool $is_template = false ): void {
		$title   = $attachment_id > 0 ? (string) get_the_title( $attachment_id ) : '';
		$preview = $attachment_id > 0 ? wp_get_attachment_image( $attachment_id, 'thumbnail', false, array( 'class' => 'esp-media-list__image' ) ) : '';

		printf(
			'<li class="esp-media-list__item" data-id="%1$d"%2$s>',
			absint( $attachment_id ),
			$is_template ? ' hidden' : ''
		);

		printf( '<span class="esp-media-list__preview">%s</span>', wp_kses_post( $preview ) );
		printf( '<span class="esp-media-list__title">%s</span>', esc_html( $title ) );

		echo '<span class="esp-media-list__controls">';
		printf(
			'<button type="button" class="button-link esp-media-list__up" aria-label="%s">&uarr;</button>',
			esc_attr__( 'انتقال به بالا', 'erfansanat-pro' )
		);
		printf(
			'<button type="button" class="button-link esp-media-list__down" aria-label="%s">&darr;</button>',
			esc_attr__( 'انتقال به پایین', 'erfansanat-pro' )
		);
		printf(
			'<button type="button" class="button-link esp-media-list__remove" aria-label="%s">&times;</button>',
			esc_attr__( 'حذف', 'erfansanat-pro' )
		);
		echo '</span>';

		echo '</li>';
	}

	/* ---------------------------------------------------------------------
	 * Relations
	 * ------------------------------------------------------------------ */

	/**
	 * Multiple post relation with an AJAX search box.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $args        Field arguments.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_relation_posts( string $id, string $meta_key, array $args, int $object_id, string $object_type ): void {
		$post_type = (string) ( $args['post_type'] ?? Schema::POST_TYPE_PRODUCT );
		$ids       = Meta::ids( $object_id, $meta_key, $object_type );

		printf(
			'<div class="esp-relation" data-esp-relation data-post-type="%1$s" data-name="%2$s" id="%3$s">',
			esc_attr( $post_type ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $id )
		);

		echo '<ul class="esp-relation__items">';

		foreach ( $ids as $related_id ) {
			self::relation_item( $meta_key, $related_id );
		}

		echo '</ul>';

		printf(
			'<p class="esp-relation__search-wrap">
				<label class="screen-reader-text" for="%1$s-search">%2$s</label>
				<input type="search" class="widefat esp-relation__search" id="%1$s-search" placeholder="%3$s" autocomplete="off" />
			</p>
			<ul class="esp-relation__results" role="listbox" hidden></ul>',
			esc_attr( $id ),
			esc_html__( 'جستجوی موارد مرتبط', 'erfansanat-pro' ),
			esc_html__( 'برای جستجو تایپ کنید…', 'erfansanat-pro' )
		);

		echo '</div>';
	}

	/**
	 * A single relation chip with its hidden input.
	 *
	 * @param string $meta_key   Meta key.
	 * @param int    $related_id Related post ID.
	 * @param bool   $is_template Whether this is the JS template.
	 */
	public static function relation_item( string $meta_key, int $related_id = 0, bool $is_template = false ): void {
		$type  = $related_id > 0 ? (string) get_post_type( $related_id ) : '';
		$title = $related_id > 0 ? (string) get_the_title( $related_id ) : '';

		if ( $related_id > 0 && '' === $title ) {
			$title = sprintf( /* translators: %d: post ID. */ __( '(بدون عنوان) #%d', 'erfansanat-pro' ), $related_id );
		}

		printf(
			'<li class="esp-relation__item" data-id="%1$d" data-type="%2$s"%3$s>',
			absint( $related_id ),
			esc_attr( $type ),
			$is_template ? ' hidden' : ''
		);

		printf( '<span class="esp-relation__title">%s</span>', esc_html( $title ) );

		printf(
			'<button type="button" class="button-link esp-relation__remove" aria-label="%s">&times;</button>',
			esc_attr__( 'حذف ارتباط', 'erfansanat-pro' )
		);

		printf(
			'<input type="hidden" name="%1$s[]" value="%2$s" />',
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $related_id > 0 ? (string) $related_id : '' )
		);

		echo '</li>';
	}

	/**
	 * Term relation rendered as a native multi select.
	 *
	 * A native control keeps the field fully functional without JavaScript and
	 * stores the same array of term IDs the legacy relation field stored.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $args        Field arguments.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_relation_terms( string $id, string $meta_key, array $args, int $object_id, string $object_type ): void {
		$taxonomy = (string) ( $args['taxonomy'] ?? Schema::TAX_PROJECT_TYPE );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			printf( '<p class="esp-field__help">%s</p>', esc_html__( 'تاکسونومی مرتبط در دسترس نیست.', 'erfansanat-pro' ) );

			return;
		}

		$selected = array_map( 'strval', Meta::ids( $object_id, $meta_key, $object_type ) );
		$terms    = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);

		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}

		printf(
			'<select multiple size="8" class="widefat esp-relation__terms" id="%1$s" name="%2$s[]" data-esp-field="%3$s">',
			esc_attr( $id ),
			esc_attr( self::input_name( $meta_key ) ),
			esc_attr( $meta_key )
		);

		foreach ( $terms as $term ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $term->term_id ),
				in_array( (string) $term->term_id, $selected, true ) ? ' selected="selected"' : '',
				esc_html( $term->name )
			);
		}

		echo '</select>';

		printf(
			'<p class="esp-field__help">%s</p>',
			esc_html__( 'برای انتخاب چند مورد، کلید Ctrl (ویندوز) یا Command (مک) را نگه دارید.', 'erfansanat-pro' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Repeaters
	 * ------------------------------------------------------------------ */

	/**
	 * Repeater with JetEngine compatible naming.
	 *
	 * Inputs are named `esp_meta[key][index][subfield]` so the field is usable
	 * without JavaScript, and the save handler stores the canonical
	 * `item-0` / `item-1` structure.
	 *
	 * @param string               $id          Field id.
	 * @param string               $meta_key    Meta key.
	 * @param array<string, mixed> $args        Field arguments.
	 * @param int                  $object_id   Object ID.
	 * @param string               $object_type Object type.
	 */
	private static function render_repeater( string $id, string $meta_key, array $args, int $object_id, string $object_type ): void {
		$subfields = (array) ( $args['subfields'] ?? array() );
		$keys      = array_values(
			array_filter(
				array_map(
					static fn( mixed $subfield ): string => is_array( $subfield ) ? (string) ( $subfield['key'] ?? '' ) : '',
					$subfields
				)
			)
		);

		if ( array() === $keys ) {
			return;
		}

		$rows      = Meta::repeater( $object_id, $meta_key, $keys, $object_type );
		$next      = count( $rows );
		$is_term   = 'term' === $object_type;

		printf(
			'<div class="esp-repeater" data-esp-repeater data-meta-key="%1$s" data-next="%2$d" id="%3$s">',
			esc_attr( $meta_key ),
			absint( $next ),
			esc_attr( $id )
		);

		printf( '<div class="esp-repeater__rows" data-rows>%s</div>', '' );

		foreach ( $rows as $index => $row ) {
			self::repeater_row( $meta_key, $subfields, (int) $index, $row, false );
		}

		printf(
			'<p class="esp-repeater__actions"><button type="button" class="button button-secondary esp-repeater__add">%s</button></p>',
			esc_html__( 'افزودن ردیف', 'erfansanat-pro' )
		);

		// Hidden template cloned by the admin script.
		printf( '<template class="esp-repeater__template">' );
		self::repeater_row( $meta_key, $subfields, -1, array(), true );
		printf( '</template>' );

		echo '</div>';

		unset( $is_term );
	}

	/**
	 * A single repeater row.
	 *
	 * @param string                        $meta_key  Meta key.
	 * @param array<int, mixed>             $subfields Subfield definitions.
	 * @param int                           $index     Row index; -1 for the template.
	 * @param array<string, string>         $row       Row values.
	 * @param bool                          $is_template Whether this is the template row.
	 */
	public static function repeater_row( string $meta_key, array $subfields, int $index = 0, array $row = array(), bool $is_template = false ): void {
		$index_token = $is_template ? '__INDEX__' : (string) $index;

		printf(
			'<div class="esp-repeater__row" data-row %s>',
			$is_template ? 'hidden' : ''
		);

		echo '<span class="esp-repeater__handle" aria-hidden="true">⋮⋮</span>';

		foreach ( $subfields as $subfield ) {
			if ( ! is_array( $subfield ) ) {
				continue;
			}

			$key   = (string) ( $subfield['key'] ?? '' );
			$label = (string) ( $subfield['label'] ?? $key );
			$type  = (string) ( $subfield['type'] ?? 'text' );
			$value = (string) ( $row[ $key ] ?? '' );
			$name  = sprintf( '%s[%s][%s]', self::input_name( $meta_key ), $index_token, $key );
			$fid   = sprintf( 'esp-repeater-%s-%s-%s', sanitize_html_class( $meta_key ), $index_token, sanitize_html_class( $key ) );

			echo '<div class="esp-repeater__cell">';
			printf( '<label class="esp-repeater__label" for="%1$s">%2$s</label>', esc_attr( $fid ), esc_html( $label ) );

			if ( in_array( $type, array( 'html', 'textarea' ), true ) ) {
				printf(
					'<textarea class="widefat" rows="%1$d" id="%2$s" name="%3$s" data-subfield="%4$s">%5$s</textarea>',
					'html' === $type ? 4 : 2,
					esc_attr( $fid ),
					esc_attr( $name ),
					esc_attr( $key ),
					esc_textarea( $value )
				);
			} else {
				printf(
					'<input type="text" class="widefat" id="%1$s" name="%2$s" value="%3$s" data-subfield="%4$s" />',
					esc_attr( $fid ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $key )
				);
			}

			echo '</div>';
		}

		echo '<div class="esp-repeater__controls">';
		printf(
			'<button type="button" class="button-link esp-repeater__up" aria-label="%s">&uarr;</button>',
			esc_attr__( 'انتقال به بالا', 'erfansanat-pro' )
		);
		printf(
			'<button type="button" class="button-link esp-repeater__down" aria-label="%s">&darr;</button>',
			esc_attr__( 'انتقال به پایین', 'erfansanat-pro' )
		);
		printf(
			'<button type="button" class="button-link esp-repeater__remove" aria-label="%s">&times;</button>',
			esc_attr__( 'حذف ردیف', 'erfansanat-pro' )
		);
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Input name of a meta field inside the theme request namespace.
	 *
	 * @param string $meta_key Meta key.
	 */
	public static function input_name( string $meta_key ): string {
		return Registry::REQUEST_KEY . '[' . $meta_key . ']';
	}
}
