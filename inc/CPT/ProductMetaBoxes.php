<?php
/**
 * Product meta boxes: technical identifiers, media, repeaters and relations.
 *
 * Every key matches the legacy JetEngine schema — including the repeaters that
 * are stored as `item-N` arrays with their original subfield names.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaBox;

defined('ABSPATH') || exit;

/**
 * Native replacement for the JetEngine product meta boxes.
 */
final class ProductMetaBoxes extends MetaBox {

	/**
	 * Post types handled by this box group.
	 *
	 * @return array<int, string>
	 */
	protected function post_types(): array {
		return array( 'product' );
	}

	/**
	 * Box definitions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function boxes(): array {
		return array(
			array(
				'id' => 'erfansanat-quantity',
				'title' => __('قواعد تعداد سفارش', 'erfansanat-pro'),
				'fields' => array(
					array('key' => Keys::QUANTITY_MIN, 'type' => 'number', 'label' => __('حداقل تعداد (خالی: پیش‌فرض ووکامرس)', 'erfansanat-pro'), 'min' => 1),
					array('key' => Keys::QUANTITY_MAX, 'type' => 'number', 'label' => __('حداکثر تعداد (خالی: بدون محدودیت اضافی)', 'erfansanat-pro'), 'min' => 0),
					array('key' => Keys::QUANTITY_STEP, 'type' => 'number', 'label' => __('گام تعداد (خالی: یک)', 'erfansanat-pro'), 'min' => 1),
				),
			),
			array(
				'id'          => 'erfansanat-product-identifiers',
				'title'       => __('شناسه‌های فنی و اطلاعات محصول', 'erfansanat-pro'),
				'context'     => 'normal',
				'priority'    => 'high',
				'description' => __('کدهای استاندارد محصول در همان کلیدهای متای قبلی ذخیره می‌شوند تا جستجو، فیلتر و گزارش‌های موجود بدون تغییر باقی بمانند.', 'erfansanat-pro'),
				'fields'      => $this->identifier_fields(),
			),
			array(
				'id'      => 'erfansanat-product-media',
				'title'   => __('گالری و کاتالوگ محصول', 'erfansanat-pro'),
				'context' => 'normal',
				'priority' => 'default',
				'fields'  => $this->media_fields(),
			),
			array(
				'id'      => 'erfansanat-product-features',
				'title'   => __('ویژگی‌ها، مقادیر و کاربردهای محصول', 'erfansanat-pro'),
				'context' => 'normal',
				'priority' => 'default',
				'fields'  => $this->feature_fields(),
			),
			array(
				'id'      => 'erfansanat-product-faq',
				'title'   => __('پرسش‌های متداول محصول', 'erfansanat-pro'),
				'context' => 'normal',
				'priority' => 'default',
				'fields'  => $this->faq_fields(),
			),
			array(
				'id'      => 'erfansanat-product-relations',
				'title'   => __('پروژه‌ها و کاربردهای مرتبط', 'erfansanat-pro'),
				'context' => 'side',
				'priority' => 'default',
				'fields'  => $this->relation_fields(),
			),
		);
	}

	/**
	 * Technical identifier fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function identifier_fields(): array {
		return array(
			array(
				'key'   => Keys::PRODUCT_GS1_ID,
				'type'  => 'text',
				'label' => __('شناسه GS1', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'   => Keys::PRODUCT_NATIONAL_CODE,
				'type'  => 'text',
				'label' => __('کد ملی کالا', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'   => Keys::PRODUCT_HS_ID,
				'type'  => 'text',
				'label' => __('کد تعرفه گمرکی (HS)', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'   => Keys::PRODUCT_ISIC_ID,
				'type'  => 'text',
				'label' => __('کد ISIC', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'   => Keys::PRODUCT_CPC_ID,
				'type'  => 'text',
				'label' => __('کد CPC', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'         => Keys::PRODUCT_PRODUCT_ID,
				'type'        => 'text',
				'label'       => __('کد داخلی محصول (product_id)', 'erfansanat-pro'),
				'description' => __('کد فنی سازنده؛ با شناسه وردپرس محصول تفاوت دارد.', 'erfansanat-pro'),
				'width'       => 'third',
				'dir'         => 'ltr',
			),
			array(
				'key'   => Keys::PRODUCT_ENGLISH_TITLE,
				'type'  => 'text',
				'label' => __('عنوان انگلیسی', 'erfansanat-pro'),
				'width' => 'half',
				'dir'   => 'ltr',
			),
			array(
				'key'         => Keys::PRODUCT_SUBTITLE,
				'type'        => 'text',
				'label'       => __('زیرعنوان', 'erfansanat-pro'),
				'description' => __('توضیح یک‌خطی که زیر عنوان محصول نمایش داده می‌شود.', 'erfansanat-pro'),
				'width'       => 'half',
			),
			array(
				'key'         => Keys::PRODUCT_TRUE_SALE,
				'type'        => 'select',
				'label'       => __('وضعیت فروش (true_sale)', 'erfansanat-pro'),
				'description' => __('مقدار به‌صورت رشته «true» یا «false» ذخیره می‌شود؛ دقیقاً مثل داده‌های فعلی.', 'erfansanat-pro'),
				'width'       => 'half',
				'options'     => array(
					''      => __('تنظیم‌نشده', 'erfansanat-pro'),
					'true'  => __('فعال (true)', 'erfansanat-pro'),
					'false' => __('غیرفعال (false)', 'erfansanat-pro'),
				),
			),
			array(
				'key'         => Keys::PRODUCT_BEFORE_SALE,
				'type'        => 'textarea',
				'label'       => __('توضیح پیش از فروش (before-sale-c)', 'erfansanat-pro'),
				'description' => __('متن معرفی محصول که پیش از بخش خرید نمایش داده می‌شود. HTML مجاز است.', 'erfansanat-pro'),
				'width'       => 'full',
				'rows'        => 4,
			),
		);
	}

	/**
	 * Media and catalogue fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function media_fields(): array {
		return array(
			array(
				'key'         => Keys::PRODUCT_CATALOG_FILE,
				'type'        => 'file',
				'label'       => __('فایل کاتالوگ محصول', 'erfansanat-pro'),
				'description' => __('نشانی فایل PDF کاتالوگ؛ از کتابخانه رسانه انتخاب یا مستقیماً وارد کنید.', 'erfansanat-pro'),
				'width'       => 'full',
			),
			array(
				'key'         => Keys::PRODUCT_GALLERY,
				'type'        => 'gallery',
				'label'       => __('گالری تصاویر محصول', 'erfansanat-pro'),
				'description' => __('شناسه تصاویر به‌صورت رشته جدا‌شده با کاما در کلید galerry_produ ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
			),
		);
	}

	/**
	 * Repeater fields: features, valued features and usages.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function feature_fields(): array {
		return array(
			array(
				'key'         => Keys::REPEATER_PRODUCT_FEATURE,
				'type'        => 'repeater',
				'label'       => __('ویژگی‌های محصول', 'erfansanat-pro'),
				'description' => __('هر ویژگی یک ردیف است و در کلید product-feature با ساختار item-N ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
				'subfields'   => array(
					array(
						'key'         => Keys::SUB_FEATURE,
						'type'        => 'text',
						'label'       => __('عنوان ویژگی', 'erfansanat-pro'),
						'placeholder' => __('مثال: بدنه آلومینیومی مقاوم', 'erfansanat-pro'),
						'width'       => 'full',
					),
				),
			),
			array(
				'key'         => Keys::REPEATER_PRODUCT_FEATURE_VALUE,
				'type'        => 'repeater',
				'label'       => __('ویژگی‌های دارای مقدار', 'erfansanat-pro'),
				'description' => __('ویژگی‌هایی که یک مقدار متغیر دارند (مانند توان یا ابعاد) در کلید product-feature2_copy ذخیره می‌شوند.', 'erfansanat-pro'),
				'width'       => 'full',
				'subfields'   => array(
					array(
						'key'         => Keys::SUB_FEATURE,
						'type'        => 'text',
						'label'       => __('عنوان ویژگی', 'erfansanat-pro'),
						'placeholder' => __('مثال: توان مصرفی', 'erfansanat-pro'),
						'width'       => 'half',
					),
					array(
						'key'         => Keys::SUB_FEATURE_VALUE,
						'type'        => 'text',
						'label'       => __('مقدار', 'erfansanat-pro'),
						'placeholder' => __('مثال: ۲۰۰ وات', 'erfansanat-pro'),
						'width'       => 'half',
					),
				),
			),
			array(
				'key'         => Keys::REPEATER_PRODUCT_USAGE,
				'type'        => 'repeater',
				'label'       => __('کاربردهای محصول', 'erfansanat-pro'),
				'description' => __('هر کاربرد یک ردیف است و در کلید usage_product ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
				'subfields'   => array(
					array(
						'key'         => Keys::SUB_USAGE,
						'type'        => 'text',
						'label'       => __('عنوان کاربرد', 'erfansanat-pro'),
						'placeholder' => __('مثال: روشنایی سالن‌های صنعتی', 'erfansanat-pro'),
						'width'       => 'full',
					),
				),
			),
		);
	}

	/**
	 * FAQ repeater.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function faq_fields(): array {
		return array(
			array(
				'key'         => Keys::REPEATER_FAQ,
				'type'        => 'repeater',
				'label'       => __('پرسش و پاسخ‌ها', 'erfansanat-pro'),
				'description' => __('در کلید faq با زیرفیلدهای name_question و answer_question ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
				'subfields'   => array(
					array(
						'key'   => Keys::SUB_QUESTION,
						'type'  => 'text',
						'label' => __('پرسش', 'erfansanat-pro'),
						'width' => 'full',
					),
					array(
						'key'   => Keys::SUB_ANSWER,
						'type'  => 'textarea',
						'label' => __('پاسخ', 'erfansanat-pro'),
						'width' => 'full',
						'rows'  => 3,
					),
				),
			),
		);
	}

	/**
	 * Relation fields: related projects and usage terms.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function relation_fields(): array {
		return array(
			array(
				'key'         => Keys::PRODUCT_PROJECT_IDS,
				'type'        => 'posts',
				'post_type'   => Keys::POST_TYPE_PROJECTS,
				'label'       => __('پروژه‌های مرتبط', 'erfansanat-pro'),
				'description' => __('به‌صورت آرایه شناسه‌های پروژه ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
			),
			array(
				'key'         => Keys::PRODUCT_USAGE_TERMS,
				'type'        => 'terms',
				'taxonomy'    => Keys::TAX_PROJECT_TYPE,
				'label'       => __('کاربردها (انواع پروژه)', 'erfansanat-pro'),
				'description' => __('آرایه شناسه‌های تاکسونومی project_type؛ نمونه: صنعتی، تجاری، ورزشی.', 'erfansanat-pro'),
				'width'       => 'full',
			),
		);
	}
}
