<?php
/**
 * Product meta box.
 *
 * Keeps every JetEngine product field editable after the plugins are removed —
 * identifiers, sale window, catalogue PDF, gallery, the three repeaters and the
 * cross-links to projects and usage terms.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Admin\MetaBoxes;

use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\Views;

defined( 'ABSPATH' ) || exit;

/**
 * Product fields.
 */
final class ProductMetaBox extends BaseMetaBox {

	/**
	 * Meta box id.
	 */
	public function id(): string {
		return 'product-fields';
	}

	/**
	 * Meta box title.
	 */
	public function title(): string {
		return __( 'اطلاعات فنی محصول (عرفان صنعت)', 'erfansanat' );
	}

	/**
	 * Post types.
	 *
	 * @return string[]
	 */
	public function post_types(): array {
		return array( 'product' );
	}

	/**
	 * Sections.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function sections(): array {
		$identifiers = array(
			'key'         => 'identifiers',
			'label'       => __( 'شناسه‌های کالا', 'erfansanat' ),
			'description' => __( 'کدهای رسمی کالا؛ این مقادیر در تب «مشخصات و کاربرد» و در داده‌های ساختاریافتهٔ گوگل استفاده می‌شوند.', 'erfansanat' ),
			'fields'      => array(
				array(
					'key'      => 'product_id',
					'type'     => 'number',
					'label'    => __( 'شناسهٔ داخلی محصول', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'national_code',
					'type'     => 'code',
					'label'    => __( 'کد ملی کالا (ایران‌کد)', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'gs1_id',
					'type'     => 'code',
					'label'    => __( 'شناسهٔ GS1', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'hs_id',
					'type'     => 'code',
					'label'    => __( 'کد تعرفه گمرکی (HS)', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'isic_id',
					'type'     => 'code',
					'label'    => __( 'کد ISIC', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'cpc_id',
					'type'     => 'code',
					'label'    => __( 'کد CPC', 'erfansanat' ),
					'key_note' => true,
				),
			),
		);

		$presentation = array(
			'key'    => 'presentation',
			'label'  => __( 'نمایش و فروش', 'erfansanat' ),
			'fields' => array(
				array(
					'key'      => 'english_titl',
					'type'     => 'text',
					'label'    => __( 'عنوان انگلیسی', 'erfansanat' ),
					'hint'     => __( 'کلید در دیتابیس english_titl است (بدون e پایانی).', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'zireonvan',
					'type'     => 'text',
					'label'    => __( 'زیرعنوان محصول', 'erfansanat' ),
					'hint'     => __( 'زیر عنوان اصلی در صفحهٔ محصول نمایش داده می‌شود.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'true_sale',
					'type'    => 'select',
					'label'   => __( 'فروش ویژه فعال است؟', 'erfansanat' ),
					'options' => array(
						'false' => __( 'خیر', 'erfansanat' ),
						'true'  => __( 'بله', 'erfansanat' ),
					),
					'hint'    => __( 'مقدار در دیتابیس به‌صورت متن «true» یا «false» ذخیره می‌شود.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'before-sale-c',
					'type'     => 'datetime',
					'label'    => __( 'پایان فروش ویژه (تاریخ و ساعت)', 'erfansanat' ),
					'hint'     => __( 'در صورت پر بودن، شمارش معکوس روی صفحهٔ محصول نمایش داده می‌شود.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'product-catalog-file',
					'type'     => 'file',
					'label'    => __( 'فایل کاتالوگ محصول (PDF)', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'galerry_produ',
					'type'     => 'gallery',
					'label'    => __( 'گالری تصاویر محصول', 'erfansanat' ),
					'hint'     => __( 'شناسهٔ تصاویر با کاما ذخیره می‌شود و با گالری پیش‌فرض ووکامرس ادغام می‌گردد.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'erfan_inquiry_only',
					'type'    => 'select',
					'label'   => __( 'فقط استعلام قیمت (خرید آنلاین غیرفعال)', 'erfansanat' ),
					'options' => array(
						'false' => __( 'خیر — طبق قیمت محصول', 'erfansanat' ),
						'true'  => __( 'بله — فقط استعلام', 'erfansanat' ),
					),
					'hint'    => __( 'کلید افزودهٔ این قالب؛ در صورت خالی بودن، محصول بدون قیمت به‌صورت خودکار استعلامی می‌شود.', 'erfansanat' ),
				),
				array(
					'key'   => 'erfan_unit_label',
					'type'  => 'text',
					'label' => __( 'واحد فروش', 'erfansanat' ),
					'hint'  => __( 'مثال: بر اساس متر طول، بر اساس عدد.', 'erfansanat' ),
				),
				array(
					'key'   => 'erfan_bulk_tiers',
					'type'  => 'textarea',
					'label' => __( 'قیمت‌های پلکانی', 'erfansanat' ),
					'hint'  => __( 'هر پله در یک خط با الگوی «تعداد:قیمت». مثال: 10:850000 و در خط بعد 50:790000', 'erfansanat' ),
					'rows'  => 3,
				),
			),
		);

		$content = array(
			'key'    => 'content',
			'label'  => __( 'ویژگی‌ها و مشخصات', 'erfansanat' ),
			'fields' => array(
				array(
					'key'       => 'product-feature',
					'type'      => 'repeater',
					'label'     => __( 'ویژگی‌های کلیدی', 'erfansanat' ),
					'subfields' => array( 'add-new-feature' => __( 'ویژگی', 'erfansanat' ) ),
					'key_note'  => true,
				),
				array(
					'key'       => 'product-feature2_copy',
					'type'      => 'repeater',
					'label'     => __( 'مشخصات فنی (عنوان / مقدار)', 'erfansanat' ),
					'subfields' => array(
						'add-new-feature'   => __( 'عنوان مشخصه', 'erfansanat' ),
						'vaule_of_variable' => __( 'مقدار', 'erfansanat' ),
					),
					'hint'      => __( 'نام فیلد مقدار در دیتابیس vaule_of_variable است (املای قدیمی).', 'erfansanat' ),
					'key_note'  => true,
				),
				array(
					'key'       => 'usage_product',
					'type'      => 'repeater',
					'label'     => __( 'کاربردهای محصول', 'erfansanat' ),
					'subfields' => array( 'add-new-usage' => __( 'کاربرد', 'erfansanat' ) ),
					'key_note'  => true,
				),
				array(
					'key'       => 'faq',
					'type'      => 'repeater',
					'label'     => __( 'سؤالات متداول محصول', 'erfansanat' ),
					'subfields' => array(
						'name_question'   => __( 'پرسش', 'erfansanat' ),
						'answer_question' => __( 'پاسخ', 'erfansanat' ),
					),
					'key_note'  => true,
				),
			),
		);

		$relations = array(
			'key'         => 'relations',
			'label'       => __( 'ارتباط با پروژه‌ها', 'erfansanat' ),
			'description' => __( 'این محصول در کدام پروژه‌ها استفاده شده و برای کدام کاربردها مناسب است.', 'erfansanat' ),
			'fields'      => array(
				array(
					'key'         => 'project-ids',
					'type'        => 'objects',
					'object'      => 'projects',
					'mode'        => 'multi',
					'label'       => __( 'پروژه‌های مرتبط', 'erfansanat' ),
					'placeholder' => __( 'نام پروژه را جست‌وجو کنید…', 'erfansanat' ),
					'key_note'    => true,
				),
				array(
					'key'         => 'usage_countr',
					'type'        => 'objects',
					'object'      => 'tax:project_type',
					'mode'        => 'multi',
					'label'       => __( 'کاربردها (نوع پروژه)', 'erfansanat' ),
					'placeholder' => __( 'نام کاربرد را جست‌وجو کنید…', 'erfansanat' ),
					'hint'        => __( 'شناسهٔ ترم‌های project_type ذخیره می‌شود و در فیلتر «فیلتر بر اساس کاربرد» استفاده می‌گردد.', 'erfansanat' ),
					'key_note'    => true,
				),
			),
		);

		$stats = array(
			'key'    => 'stats',
			'label'  => __( 'آمار', 'erfansanat' ),
			'fields' => array(
				array(
					'type' => 'info',
					'text' => sprintf(
						/* translators: 1: view count, 2: related project count, 3: gallery count. */
						__( 'بازدید ثبت‌شده: %1$s · پروژه‌های مرتبط: %2$s · تصاویر گالری: %3$s', 'erfansanat' ),
						'<strong>' . esc_html( Views::formatted( (int) get_the_ID() ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( count( ProductMeta::related_projects( (int) get_the_ID(), 100 ) ) ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( count( ProductMeta::gallery( (int) get_the_ID() ) ) ) ) . '</strong>'
					),
				),
				array(
					'key'      => 'number-viewc',
					'type'     => 'number',
					'label'    => __( 'شمارندهٔ بازدید', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'number2-viewc',
					'type'     => 'number',
					'label'    => __( 'شمارندهٔ ثانویهٔ بازدید', 'erfansanat' ),
					'key_note' => true,
				),
			),
		);

		return array( $identifiers, $presentation, $content, $relations, $stats );
	}

	/**
	 * Keep view counters in sync when edited by hand.
	 *
	 * @param int $post_id Saved product.
	 */
	protected function after_save( int $post_id ): void {
		$primary = get_post_meta( $post_id, 'number-viewc', true );

		if ( '' !== $primary ) {
			update_post_meta( $post_id, 'number2-viewc', absint( $primary ) );
		}

		/* `true_sale` is a legacy string flag; make sure it is always present. */
		if ( 'true' !== get_post_meta( $post_id, 'true_sale', true ) && 'false' !== get_post_meta( $post_id, 'true_sale', true ) ) {
			update_post_meta( $post_id, 'true_sale', 'false' );
		}
	}
}
