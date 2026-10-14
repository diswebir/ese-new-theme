<?php
/**
 * Declarative registry of every editable legacy meta field.
 *
 * One definition drives three consumers: the meta box renderer, the save
 * handler and the REST registration. Field ids are the literal legacy meta
 * keys, so a definition can never drift away from the database contract.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Meta;

use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Meta box and field definitions.
 */
final class Registry {

	/**
	 * Nonce action used by every theme meta box.
	 */
	public const NONCE_ACTION = 'esp_save_meta';

	/**
	 * Nonce field name.
	 */
	public const NONCE_NAME = 'esp_meta_nonce';

	/**
	 * Request key holding the submitted meta values.
	 */
	public const REQUEST_KEY = 'esp_meta';

	/**
	 * Request key holding the list of rendered meta boxes.
	 */
	public const BOXES_KEY = 'esp_meta_boxes';

	/**
	 * Cached box definitions.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $boxes = null;

	/**
	 * Every meta box, keyed by box id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function boxes(): array {
		if ( null !== self::$boxes ) {
			return self::$boxes;
		}

		self::$boxes = array(
			/* ----------------------------------------------------------------
			 * Products
			 * ------------------------------------------------------------- */
			'esp-product-identifiers' => array(
				'title'    => __( 'شناسه‌ها و اطلاعات فنی محصول', 'erfansanat-pro' ),
				'context'  => 'normal',
				'priority' => 'high',
				'screens'  => array( Schema::POST_TYPE_PRODUCT ),
				'fields'   => array(
					Schema::M_PRODUCT_GS1           => array(
						'label' => __( 'شناسه GS1 / GTIN', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_NATIONAL_CODE => array(
						'label' => __( 'کد ملی کالا', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_HS            => array(
						'label' => __( 'کد تعرفه گمرکی (HS)', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_ISIC          => array(
						'label' => __( 'کد ISIC', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_CPC           => array(
						'label' => __( 'کد CPC', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_PRODUCT_ID    => array(
						'label' => __( 'شناسه محصول', 'erfansanat-pro' ),
						'type'  => 'text',
					),
					Schema::M_PRODUCT_SUBTITLE      => array(
						'label' => __( 'زیرعنوان محصول', 'erfansanat-pro' ),
						'type'  => 'text',
						'help'  => __( 'زیر عنوان اصلی در صفحه محصول نمایش داده می‌شود.', 'erfansanat-pro' ),
					),
					Schema::M_PRODUCT_EN_TITLE      => array(
						'label' => __( 'عنوان انگلیسی', 'erfansanat-pro' ),
						'type'  => 'text',
						'help'  => __( 'در کاتالوگ، فاکتور و برچسب hreflang استفاده می‌شود.', 'erfansanat-pro' ),
					),
				),
			),
			'esp-product-sales'       => array(
				'title'    => __( 'فروش، قیمت‌گذاری و ارتباط‌ها', 'erfansanat-pro' ),
				'context'  => 'normal',
				'priority' => 'high',
				'screens'  => array( Schema::POST_TYPE_PRODUCT ),
				'fields'   => array(
					Schema::M_PRODUCT_TRUE_SALE       => array(
						'label'   => __( 'وضعیت فروش', 'erfansanat-pro' ),
						'type'    => 'select',
						'default' => 'true',
						'options' => array(
							'true'  => __( 'قابل فروش آنلاین (نمایش قیمت و دکمه خرید)', 'erfansanat-pro' ),
							'false' => __( 'فقط استعلام قیمت (بدون نمایش قیمت)', 'erfansanat-pro' ),
						),
						'help'    => __( 'کلید متای true_sale — مقدار دقیق true یا false ذخیره می‌شود.', 'erfansanat-pro' ),
					),
					Schema::M_PRODUCT_BEFORE_SALE     => array(
						'label' => __( 'قیمت پیشین (قبل از تخفیف)', 'erfansanat-pro' ),
						'type'  => 'numeric',
						'help'  => __( 'برای نمایش قیمت خط‌خورده و محاسبه درصد تخفیف. فقط عدد وارد کنید.', 'erfansanat-pro' ),
					),
					Schema::M_PRODUCT_CATALOG_FILE    => array(
						'label' => __( 'فایل کاتالوگ (PDF)', 'erfansanat-pro' ),
						'type'  => 'url',
						'help'  => __( 'نشانی کامل فایل؛ در دکمه «دانلود کاتالوگ» استفاده می‌شود.', 'erfansanat-pro' ),
					),
					Schema::M_PRODUCT_GALLERY         => array(
						'label' => __( 'گالری تصاویر', 'erfansanat-pro' ),
						'type'  => 'media-list',
						'args'  => array( 'max' => 8 ),
						'help'  => __( 'تصاویر با شناسه در متای galerry_produ ذخیره می‌شوند و به همین ترتیب نمایش داده می‌شوند.', 'erfansanat-pro' ),
					),
					Schema::M_PRODUCT_PROJECT_IDS     => array(
						'label' => __( 'پروژه‌های مرتبط', 'erfansanat-pro' ),
						'type'  => 'relation-posts',
						'args'  => array( 'post_type' => Schema::POST_TYPE_PROJECT ),
					),
					Schema::M_PRODUCT_USAGE_COUNTRY   => array(
						'label' => __( 'کاربردها / صنایع', 'erfansanat-pro' ),
						'type'  => 'relation-terms',
						'args'  => array( 'taxonomy' => Schema::TAX_PROJECT_TYPE ),
						'help'  => __( 'این کاربردها در صفحه محصول نمایش داده می‌شوند و به عنوان فیلتر فروشگاه استفاده می‌شوند.', 'erfansanat-pro' ),
					),
				),
			),
			'esp-product-content'     => array(
				'title'    => __( 'ویژگی‌ها، مشخصات و پرسش‌های متداول', 'erfansanat-pro' ),
				'context'  => 'normal',
				'priority' => 'default',
				'screens'  => array( Schema::POST_TYPE_PRODUCT ),
				'fields'   => array(
					Schema::M_PRODUCT_FEATURE   => array(
						'label'      => __( 'ویژگی‌های کلیدی', 'erfansanat-pro' ),
						'type'       => 'repeater',
						'args'       => array(
							'subfields' => array(
								array(
									'key'   => Schema::SF_FEATURE,
									'label' => __( 'ویژگی', 'erfansanat-pro' ),
									'type'  => 'textarea',
								),
							),
						),
					),
					Schema::M_PRODUCT_FEATURE_2 => array(
						'label' => __( 'مشخصات فنی (عنوان / مقدار)', 'erfansanat-pro' ),
						'type'  => 'repeater',
						'args'  => array(
							'subfields' => array(
								array(
									'key'   => Schema::SF_FEATURE,
									'label' => __( 'عنوان', 'erfansanat-pro' ),
									'type'  => 'text',
								),
								array(
									'key'   => Schema::SF_FEATURE_VALUE,
									'label' => __( 'مقدار', 'erfansanat-pro' ),
									'type'  => 'text',
								),
							),
						),
					),
					Schema::M_PRODUCT_USAGE     => array(
						'label' => __( 'کاربردهای محصول', 'erfansanat-pro' ),
						'type'  => 'repeater',
						'args'  => array(
							'subfields' => array(
								array(
									'key'   => Schema::SF_USAGE,
									'label' => __( 'کاربرد', 'erfansanat-pro' ),
									'type'  => 'textarea',
								),
							),
						),
					),
					Schema::M_FAQ               => array(
						'label' => __( 'پرسش‌های متداول', 'erfansanat-pro' ),
						'type'  => 'repeater',
						'args'  => array(
							'subfields' => array(
								array(
									'key'   => Schema::SF_QUESTION,
									'label' => __( 'پرسش', 'erfansanat-pro' ),
									'type'  => 'text',
								),
								array(
									'key'   => Schema::SF_ANSWER,
									'label' => __( 'پاسخ', 'erfansanat-pro' ),
									'type'  => 'html',
								),
							),
						),
					),
				),
			),

			/* ----------------------------------------------------------------
			 * Projects
			 * ------------------------------------------------------------- */
			'esp-project-gallery'     => array(
				'title'    => __( 'تصاویر پروژه', 'erfansanat-pro' ),
				'context'  => 'normal',
				'priority' => 'high',
				'screens'  => array( Schema::POST_TYPE_PROJECT ),
				'description' => __( 'تصویر شاخص از جعبه «تصویر شاخص» انتخاب می‌شود و اولین تصویر گالری است. تصاویر زیر به ترتیب در گالری نمایش داده می‌شوند.', 'erfansanat-pro' ),
				'fields'   => array(
					'second-image' => array(
						'label' => __( 'تصویر دوم', 'erfansanat-pro' ),
						'type'  => 'media',
					),
					'three-image'  => array(
						'label' => __( 'تصویر سوم', 'erfansanat-pro' ),
						'type'  => 'media',
					),
					'foure-image'  => array(
						'label' => __( 'تصویر چهارم', 'erfansanat-pro' ),
						'type'  => 'media',
						'help'  => __( 'کلید متا دقیقاً foure-image است (سازگاری با داده‌های قبلی).', 'erfansanat-pro' ),
					),
					'five-image'   => array(
						'label' => __( 'تصویر پنجم', 'erfansanat-pro' ),
						'type'  => 'media',
					),
					'six-image'    => array(
						'label' => __( 'تصویر ششم', 'erfansanat-pro' ),
						'type'  => 'media',
					),
				),
			),
			'esp-project-details'     => array(
				'title'    => __( 'جزئیات پروژه', 'erfansanat-pro' ),
				'context'  => 'normal',
				'priority' => 'high',
				'screens'  => array( Schema::POST_TYPE_PROJECT ),
				'fields'   => array(
					Schema::M_PROJECT_FINISH_TIME       => array(
						'label' => __( 'زمان تحویل / مدت اجرا', 'erfansanat-pro' ),
						'type'  => 'text',
						'help'  => __( 'مثال: ۴۵ روز کاری', 'erfansanat-pro' ),
					),
					Schema::M_PROJECT_RELATED_PRODUCTS  => array(
						'label' => __( 'محصولات مرتبط پروژه', 'erfansanat-pro' ),
						'type'  => 'relation-posts',
						'args'  => array( 'post_type' => Schema::POST_TYPE_PRODUCT ),
						'help'  => __( 'این محصولات در صفحه پروژه و در صفحه محصول (بخش پروژه‌های مرتبط) نمایش داده می‌شوند.', 'erfansanat-pro' ),
					),
				),
			),

			/* ----------------------------------------------------------------
			 * Shared: hreflang + view counters
			 * ------------------------------------------------------------- */
			'esp-hreflang'            => array(
				'title'       => __( 'نشانی‌های چندزبانه (hreflang)', 'erfansanat-pro' ),
				'context'     => 'side',
				'priority'    => 'default',
				'screens'     => array( 'post', 'page', Schema::POST_TYPE_PROJECT, Schema::POST_TYPE_PRODUCT ),
				'description' => __( 'نشانی معادل این محتوا در زبان‌های دیگر. در تگ‌های alternate صفحه و در سوییچر زبان استفاده می‌شود.', 'erfansanat-pro' ),
				'fields'      => array(
					'hrefmeta_fa' => array(
						'label' => __( 'نشانی فارسی', 'erfansanat-pro' ),
						'type'  => 'url',
					),
					'hrefmeta_en' => array(
						'label' => __( 'نشانی انگلیسی', 'erfansanat-pro' ),
						'type'  => 'url',
					),
					'hrefmeta_ar' => array(
						'label' => __( 'نشانی عربی', 'erfansanat-pro' ),
						'type'  => 'url',
					),
				),
			),
			'esp-views'               => array(
				'title'       => __( 'آمار بازدید', 'erfansanat-pro' ),
				'context'     => 'side',
				'priority'    => 'default',
				'screens'     => array( 'post', 'page', Schema::POST_TYPE_PROJECT, Schema::POST_TYPE_PRODUCT ),
				'description' => __( 'این شمارنده‌ها به صورت خودکار توسط قالب افزایش می‌یابند و از این فرم قابل ویرایش نیستند.', 'erfansanat-pro' ),
				'fields'      => array(
					Schema::M_VIEWS   => array(
						'label'    => __( 'بازدید کل', 'erfansanat-pro' ),
						'type'     => 'readonly',
						'savable'  => false,
						'args'     => array( 'format' => 'number' ),
					),
					Schema::M_VIEWS_2 => array(
						'label'    => __( 'شمارنده دوم (سازگاری)', 'erfansanat-pro' ),
						'type'     => 'readonly',
						'savable'  => false,
						'args'     => array( 'format' => 'number' ),
					),
				),
			),
		);

		/**
		 * Filters the meta box registry.
		 *
		 * @param array<string, array<string, mixed>> $boxes Meta box definitions.
		 */
		self::$boxes = (array) apply_filters( 'erfansanat/meta/boxes', self::$boxes );

		return self::$boxes;
	}

	/**
	 * Boxes that render for a given screen, keyed by box id.
	 *
	 * @param string $screen Post type or `product_cat`, `city`, `project_type` for term screens.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function boxes_for( string $screen ): array {
		$matched = array();

		foreach ( self::boxes() as $box_id => $box ) {
			$screens = (array) ( $box['screens'] ?? array() );

			if ( in_array( $screen, $screens, true ) ) {
				$matched[ $box_id ] = $box;
			}
		}

		return $matched;
	}

	/**
	 * The savable fields of a box.
	 *
	 * @param array<string, mixed> $box Box definition.
	 *
	 * @return array<string, array<string, mixed>> Field definitions keyed by meta key.
	 */
	public static function savable_fields( array $box ): array {
		$fields = array();

		foreach ( (array) ( $box['fields'] ?? array() ) as $meta_key => $field ) {
			if ( false === ( $field['savable'] ?? true ) ) {
				continue;
			}

			$fields[ $meta_key ] = $field;
		}

		return $fields;
	}

	/**
	 * Every meta key the theme can write, mapped to its field type.
	 *
	 * @return array<string, string>
	 */
	public static function meta_key_types(): array {
		$types = array();

		foreach ( self::boxes() as $box ) {
			foreach ( (array) ( $box['fields'] ?? array() ) as $meta_key => $field ) {
				$types[ $meta_key ] = (string) ( $field['type'] ?? 'text' );
			}
		}

		return $types;
	}

	/**
	 * Term meta fields, keyed by taxonomy then meta key.
	 *
	 * `product_cat` keeps its legacy `thumbnail` and `faq` term meta; the three
	 * project taxonomies receive the shared hreflang keys and the read-only
	 * view counters.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function term_fields(): array {
		$shared = array(
			'hrefmeta_fa'     => array(
				'label' => __( 'نشانی فارسی', 'erfansanat-pro' ),
				'type'  => 'url',
			),
			'hrefmeta_en'     => array(
				'label' => __( 'نشانی انگلیسی', 'erfansanat-pro' ),
				'type'  => 'url',
			),
			'hrefmeta_ar'     => array(
				'label' => __( 'نشانی عربی', 'erfansanat-pro' ),
				'type'  => 'url',
			),
			Schema::M_VIEWS   => array(
				'label'   => __( 'بازدید کل', 'erfansanat-pro' ),
				'type'    => 'readonly',
				'savable' => false,
				'args'    => array( 'format' => 'number' ),
			),
			Schema::M_VIEWS_2 => array(
				'label'   => __( 'شمارنده دوم (سازگاری)', 'erfansanat-pro' ),
				'type'    => 'readonly',
				'savable' => false,
				'args'    => array( 'format' => 'number' ),
			),
		);

		$fields = array(
			Schema::TAX_PRODUCT_CAT => array_merge(
				array(
					'thumbnail' => array(
						'label' => __( 'تصویر دسته‌بندی', 'erfansanat-pro' ),
						'type'  => 'media',
						'help'  => __( 'در متای thumbnail ذخیره می‌شود و در کارت دسته و مگامنو استفاده می‌شود.', 'erfansanat-pro' ),
					),
					Schema::M_FAQ => array(
						'label' => __( 'پرسش‌های متداول دسته', 'erfansanat-pro' ),
						'type'  => 'repeater',
						'args'  => array(
							'subfields' => array(
								array(
									'key'   => Schema::SF_QUESTION,
									'label' => __( 'پرسش', 'erfansanat-pro' ),
									'type'  => 'text',
								),
								array(
									'key'   => Schema::SF_ANSWER,
									'label' => __( 'پاسخ', 'erfansanat-pro' ),
									'type'  => 'html',
								),
							),
						),
					),
				),
				$shared
			),
			Schema::TAX_PROJECT_TYPE => $shared,
			Schema::TAX_CITY         => $shared,
		);

		/**
		 * Filters the term meta field registry.
		 *
		 * @param array<string, array<string, array<string, mixed>>> $fields Term fields by taxonomy.
		 */
		return (array) apply_filters( 'erfansanat/meta/term_fields', $fields );
	}

	/**
	 * Term meta fields of a single taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function term_fields_for( string $taxonomy ): array {
		$fields = self::term_fields();

		return (array) ( $fields[ $taxonomy ] ?? array() );
	}

	/**
	 * Reset the cached definitions (used by tests and by the filter driven
	 * integrations).
	 */
	public static function flush(): void {
		self::$boxes = null;
	}
}
