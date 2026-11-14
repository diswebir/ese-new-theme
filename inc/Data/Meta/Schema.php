<?php
/**
 * Database blueprint — the single source of truth.
 *
 * Every slug and meta key below is reproduced *exactly* as it exists on the
 * production site (including historical typos such as `foure-image`,
 * `english_titl`, `galerry_produ`, `usage_countr`, `vaule_of_variable`).
 * Deactivating Elementor/JetEngine must therefore never orphan a single row.
 *
 * DO NOT "fix" these spellings. They are the storage contract.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * Declarative schema of every custom key the theme reads or writes.
 */
final class Schema {

	/* --------------------------------------------------------------------- */
	/* Post types & taxonomies                                               */
	/* --------------------------------------------------------------------- */

	public const POST_TYPE_PROJECT = 'projects';
	public const TAX_PROJECT_TYPE  = 'project_type';
	public const TAX_CITY          = 'city';

	/* --------------------------------------------------------------------- */
	/* Repeater groups (JetEngine-compatible associative arrays)             */
	/* --------------------------------------------------------------------- */

	/**
	 * Repeater definitions keyed by meta key.
	 *
	 * Storage format (identical to JetEngine):
	 *   meta_value = [
	 *     'item-0' => [ 'add-new-feature' => '…' ],
	 *     'item-1' => [ 'add-new-feature' => '…' ],
	 *   ]
	 */
	public const REPEATERS = array(
		'product-feature'      => array(
			'label'    => 'ویژگی‌های کلیدی محصول',
			'subfields' => array( 'add-new-feature' => 'ویژگی' ),
		),
		'product-feature2_copy' => array(
			'label'    => 'مشخصات فنی (کلید/مقدار)',
			'subfields' => array(
				'add-new-feature'   => 'عنوان',
				'vaule_of_variable' => 'مقدار',
			),
		),
		'usage_product'        => array(
			'label'    => 'کاربردهای محصول',
			'subfields' => array( 'add-new-usage' => 'کاربرد' ),
		),
		'faq'                  => array(
			'label'    => 'پرسش‌های متداول',
			'subfields' => array(
				'name_question' => 'پرسش',
				'answer_question' => 'پاسخ',
			),
		),
	);

	/**
	 * Repeater group attached to taxonomy terms (`product_cat`).
	 */
	public const TERM_REPEATERS = array(
		'faq' => array(
			'label'    => 'پرسش‌های متداول دسته',
			'subfields' => array(
				'name_question' => 'پرسش',
				'answer_question' => 'پاسخ',
			),
		),
	);

	/* --------------------------------------------------------------------- */
	/* Meta definitions                                                      */
	/* --------------------------------------------------------------------- */

	/**
	 * Project meta keys.
	 *
	 * `mortabet_mahsole_2` holds an array of related WooCommerce product IDs.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function project(): array {
		return array(
			'second-image'      => self::image(),
			'three-image'       => self::image(),
			'foure-image'       => self::image(),
			'five-image'        => self::image(),
			'six-image'         => self::image(),
			'finish-pro-time'   => array(
				'type'        => 'string',
				'format'      => 'datetime',
				'description' => 'تاریخ تکمیل پروژه (میلادی در دیتابیس، شمسی در رابط کاربری)',
			),
			'mortabet_mahsole_2' => array(
				'type'        => 'array',
				'format'      => 'int_array',
				'items'       => 'integer',
				'description' => 'محصولات مرتبط (شناسهٔ محصولات ووکامرس)',
			),
		);
	}

	/**
	 * Product meta keys.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function product(): array {
		return array(
			'gs1_id'              => self::code( 'شناسهٔ GS1 / بارکد جهانی' ),
			'national_code'       => self::code( 'کد ملی کالا (ایران‌کد)' ),
			'hs_id'               => self::code( 'کد تعرفه گمرکی (HS)' ),
			'isic_id'             => self::code( 'کد ISIC' ),
			'cpc_id'              => self::code( 'کد CPC' ),
			'product_id'          => array(
				'type'        => 'integer',
				'format'      => 'int',
				'description' => 'شناسهٔ داخلی محصول (نه شناسهٔ وردپرس)',
			),
			'zireonvan'           => array(
				'type'        => 'string',
				'format'      => 'text',
				'description' => 'زیرعنوان محصول',
			),
			'english_titl'        => array(
				'type'        => 'string',
				'format'      => 'text',
				'description' => 'عنوان انگلیسی (کلید بدون e پایانی)',
			),
			'before-sale-c'       => array(
				'type'        => 'string',
				'format'      => 'datetime',
				'description' => 'پایان فروش ویژه (مبنای شمارش معکوس)',
			),
			'true_sale'           => array(
				'type'        => 'string',
				'format'      => 'flag',
				'description' => 'فروش ویژه فعال؟ (متن «true» یا «false»)',
			),
			'product-catalog-file' => array(
				'type'        => 'string',
				'format'      => 'url',
				'description' => 'نشانی فایل کاتالوگ محصول (PDF)',
			),
			'galerry_produ'       => array(
				'type'        => 'string',
				'format'      => 'ids_csv',
				'description' => 'گالری تصاویر محصول (شناسه‌های پیوست با کاما)',
			),
			'project-ids'         => array(
				'type'        => 'array',
				'format'      => 'int_array',
				'items'       => 'integer',
				'description' => 'پروژه‌های مرتبط (شناسهٔ پروژه‌ها)',
			),
			'usage_countr'        => array(
				'type'        => 'array',
				'format'      => 'int_array',
				'items'       => 'integer',
				'description' => 'کاربردهای محصول (شناسهٔ ترم‌های project_type)',
			),
		);
	}

	/**
	 * Keys shared by posts, pages, products, projects and taxonomy terms.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function shared(): array {
		return array(
			'hrefmeta_en'   => array(
				'type'        => 'string',
				'format'      => 'url',
				'description' => 'نشانی نسخهٔ انگلیسی (hreflang)',
			),
			'hrefmeta_ar'   => array(
				'type'        => 'string',
				'format'      => 'url',
				'description' => 'نشانی نسخهٔ عربی (hreflang)',
			),
			'hrefmeta_fa'   => array(
				'type'        => 'string',
				'format'      => 'url',
				'description' => 'نشانی نسخهٔ فارسی (hreflang)',
			),
			'number-viewc'  => array(
				'type'        => 'integer',
				'format'      => 'int',
				'description' => 'شمارنده بازدید کل',
			),
			'number2-viewc' => array(
				'type'        => 'integer',
				'format'      => 'int',
				'description' => 'شمارنده بازدید ثانویه (سازگاری با قالب قبلی)',
			),
		);
	}

	/**
	 * Taxonomy term meta keys.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function term(): array {
		return array(
			'thumbnail' => array(
				'type'        => 'integer',
				'format'      => 'int',
				'description' => 'شناسه تصویر شاخص ترم',
			),
		);
	}

	/**
	 * Theme-only keys (additive). They extend the legacy model but never
	 * replace it, and they are safe to delete at any time.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function additive(): array {
		return array(
			'project_executor'   => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'project_customer'   => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'project_address'    => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_rating'       => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_noindex'     => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_inquiry_only' => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_unit_label'   => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_bulk_tiers'   => array(
				'type'   => 'string',
				'format' => 'textarea',
			),
			'erfan_swatch_color' => array(
				'type'   => 'string',
				'format' => 'text',
			),
			'erfan_icon'         => array(
				'type'   => 'string',
				'format' => 'text',
			),
		);
	}

	/**
	 * Every meta key the theme is aware of, grouped by object type.
	 *
	 * Repeater groups are merged in as definitions so callers never have to
	 * know whether a key is a flat field or a repeater.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function all(): array {
		$repeaters = array();

		foreach ( self::REPEATERS as $key => $definition ) {
			$repeaters[ $key ] = array(
				'type'        => 'array',
				'format'      => 'repeater',
				'subfields'   => (array) ( $definition['subfields'] ?? array() ),
				'description' => (string) ( $definition['label'] ?? '' ),
			);
		}

		$term_repeaters = array();

		foreach ( self::TERM_REPEATERS as $key => $definition ) {
			$term_repeaters[ $key ] = array(
				'type'        => 'array',
				'format'      => 'repeater',
				'subfields'   => (array) ( $definition['subfields'] ?? array() ),
				'description' => (string) ( $definition['label'] ?? '' ),
			);
		}

		$all = array(
			'project' => self::project(),
			'product' => array_merge( self::product(), $repeaters ),
			'shared'  => self::shared(),
			'term'    => array_merge( self::term(), $term_repeaters ),
			'additive' => self::additive(),
		);

		/**
		 * Filters the whole schema.
		 *
		 * @param array $all Grouped schema.
		 */
		return (array) apply_filters( 'erfan_sanat/meta_schema', $all );
	}

	/**
	 * Flat list of every known meta key.
	 *
	 * @return string[]
	 */
	public static function keys(): array {
		$keys = array();

		foreach ( self::all() as $group ) {
			$keys = array_merge( $keys, array_keys( $group ) );
		}

		return array_values( array_unique( $keys ) );
	}

	/**
	 * Definition of a meta key.
	 *
	 * @param string $key Meta key.
	 * @return array<string, mixed>
	 */
	public static function describe( string $key ): array {
		foreach ( self::all() as $group ) {
			if ( isset( $group[ $key ] ) ) {
				return (array) $group[ $key ];
			}
		}

		return array(
			'type'   => 'string',
			'format' => 'text',
		);
	}

	/**
	 * Repeater definition of a key, when it is one.
	 *
	 * @param string $key Meta key.
	 * @return array<string, mixed>|null
	 */
	public static function repeater( string $key ): ?array {
		$definition = self::REPEATERS[ $key ] ?? self::TERM_REPEATERS[ $key ] ?? null;

		return is_array( $definition ) ? $definition : null;
	}

	/**
	 * Subfields of a repeater key.
	 *
	 * @param string $key Meta key.
	 * @return array<string, string>
	 */
	public static function subfields( string $key ): array {
		$definition = self::repeater( $key );

		return (array) ( $definition['subfields'] ?? array() );
	}

	/**
	 * Storage type for `register_meta()`.
	 *
	 * @param string $key Meta key.
	 */
	public static function storage_type( string $key ): string {
		$definition = self::describe( $key );

		return match ( $definition['format'] ?? 'text' ) {
			'int'       => 'integer',
			'int_array' => 'array',
			'ids_csv'   => 'string',
			'repeater'  => 'array',
			'flag'      => 'string',
			default     => 'string',
		};
	}

	/**
	 * REST schema for a key (array items / descriptions).
	 *
	 * @param string $key Meta key.
	 * @return array<string, mixed>|false
	 */
	public static function rest_schema( string $key ) {
		$definition = self::describe( $key );
		$format     = (string) ( $definition['format'] ?? 'text' );

		if ( 'int_array' === $format ) {
			return array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			);
		}

		if ( 'ids_csv' === $format ) {
			return array(
				'type'        => 'string',
				'description' => (string) ( $definition['description'] ?? '' ),
			);
		}

		if ( 'repeater' === $format ) {
			return false;
		}

		return array(
			'type'        => 'array' === ( $definition['type'] ?? 'string' ) ? 'array' : ( $definition['type'] ?? 'string' ),
			'description' => (string) ( $definition['description'] ?? '' ),
		);
	}

	/**
	 * Sanitise a value according to the schema definition of `$key`.
	 *
	 * Unknown keys fall back to conservative plain-text sanitising, so a legacy
	 * key we have not catalogued yet still cannot inject markup.
	 *
	 * @param string $key   Meta key.
	 * @param mixed  $value Raw value.
	 * @return mixed Sanitised value.
	 */
	public static function sanitize( string $key, $value ) {
		$definition = self::describe( $key );
		$format     = (string) ( $definition['format'] ?? 'text' );

		switch ( $format ) {
			case 'int':
				return absint( $value );

			case 'int_array':
				return array_values( array_filter( array_map( 'absint', is_array( $value ) ? $value : array( $value ) ) ) );

			case 'ids_csv':
				$ids = array_filter( array_map( 'absint', explode( ',', is_array( $value ) ? implode( ',', $value ) : (string) $value ) ) );

				return implode( ',', $ids );

			case 'url':
				return esc_url_raw( trim( (string) $value ) );

			case 'flag':
				$flag = strtolower( trim( (string) is_bool( $value ) ? ( $value ? 'true' : 'false' ) : $value ) );

				return in_array( $flag, array( 'true', 'false' ), true ) ? $flag : 'false';

			case 'datetime':
				return self::sanitize_datetime( (string) $value );

			case 'repeater':
				$rows = Repeater::normalize( $value, $key, false );

				return $rows ? array_values( $rows ) : array();

			case 'textarea':
				return trim( sanitize_textarea_field( (string) $value ) );

			case 'code':
				return trim( preg_replace( '/[^A-Za-z0-9\-_.\/]/', '', (string) $value ) );

			case 'text':
			default:
				return trim( sanitize_text_field( (string) $value ) );
		}
	}

	/**
	 * Normalise a stored date into MySQL `Y-m-d H:i:s`.
	 *
	 * @param string $value Raw date.
	 */
	private static function sanitize_datetime( string $value ): string {
		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		$timestamp = strtotime( $value );

		if ( false === $timestamp ) {
			return '';
		}

		return gmdate( 'Y-m-d H:i:s', $timestamp );
	}

	/**
	 * Definition helper: a short identifier code.
	 *
	 * @param string $description Human readable label.
	 * @return array<string, mixed>
	 */
	private static function code( string $description ): array {
		return array(
			'type'        => 'string',
			'format'      => 'code',
			'description' => $description,
		);
	}

	/**
	 * Definition helper: an image attachment ID.
	 *
	 * @return array<string, mixed>
	 */
	private static function image(): array {
		return array(
			'type'        => 'integer',
			'format'      => 'int',
			'description' => 'شناسه تصویر پیوست',
		);
	}
}
