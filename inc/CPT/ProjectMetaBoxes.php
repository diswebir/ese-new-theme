<?php
/**
 * Project meta boxes: gallery, details and related products.
 *
 * All five gallery keys, `finish-pro-time` and the legacy relation array
 * `mortabet_mahsole_2` keep their exact names and storage shapes.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaBox;

defined('ABSPATH') || exit;

/**
 * Native replacement for the JetEngine project meta boxes.
 */
final class ProjectMetaBoxes extends MetaBox {

	/**
	 * Post types handled by this box group.
	 *
	 * @return array<int, string>
	 */
	protected function post_types(): array {
		return array( Keys::POST_TYPE_PROJECTS );
	}

	/**
	 * Box definitions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function boxes(): array {
		return array(
			array(
				'id'          => 'erfansanat-project-gallery',
				'title'       => __('گالری تصاویر پروژه', 'erfansanat-pro'),
				'context'     => 'normal',
				'priority'    => 'high',
				'description' => __('تصاویر گالری پروژه، دقیقاً روی همان کلیدهای متای پیشین ذخیره می‌شوند (second-image تا six-image).', 'erfansanat-pro'),
				'fields'      => $this->gallery_fields(),
			),
			array(
				'id'      => 'erfansanat-project-details',
				'title'   => __('جزئیات پروژه', 'erfansanat-pro'),
				'context' => 'side',
				'priority' => 'default',
				'fields'  => $this->detail_fields(),
			),
			array(
				'id'          => 'erfansanat-project-products',
				'title'       => __('محصولات مرتبط پروژه', 'erfansanat-pro'),
				'context'     => 'normal',
				'priority'    => 'default',
				'description' => __('محصولاتی که در این پروژه استفاده شده‌اند؛ در قالب به‌صورت خودکار در صفحه پروژه نمایش داده می‌شوند.', 'erfansanat-pro'),
				'fields'      => $this->related_product_fields(),
			),
		);
	}

	/**
	 * The five legacy gallery image slots.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function gallery_fields(): array {
		return array(
			array(
				'key'   => Keys::PROJECT_IMAGE_2,
				'type'  => 'media',
				'label' => __('تصویر دوم گالری', 'erfansanat-pro'),
				'width' => 'third',
			),
			array(
				'key'   => Keys::PROJECT_IMAGE_3,
				'type'  => 'media',
				'label' => __('تصویر سوم گالری', 'erfansanat-pro'),
				'width' => 'third',
			),
			array(
				'key'         => Keys::PROJECT_IMAGE_4,
				'type'        => 'media',
				'label'       => __('تصویر چهارم گالری', 'erfansanat-pro'),
				'description' => __('کلید متا: foure-image (املای ثبت‌شده در پایگاه داده دست‌نخورده باقی می‌ماند).', 'erfansanat-pro'),
				'width'       => 'third',
			),
			array(
				'key'   => Keys::PROJECT_IMAGE_5,
				'type'  => 'media',
				'label' => __('تصویر پنجم گالری', 'erfansanat-pro'),
				'width' => 'third',
			),
			array(
				'key'   => Keys::PROJECT_IMAGE_6,
				'type'  => 'media',
				'label' => __('تصویر ششم گالری', 'erfansanat-pro'),
				'width' => 'third',
			),
		);
	}

	/**
	 * Project detail fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function detail_fields(): array {
		return array(
			array(
				'key'         => Keys::PROJECT_FINISH_TIME,
				'type'        => 'text',
				'label'       => __('زمان اتمام پروژه', 'erfansanat-pro'),
				'description' => __('متن آزاد؛ نمونه: «تیر ۱۴۰۳» یا «۶ ماه».', 'erfansanat-pro'),
				'width'       => 'full',
			),
		);
	}

	/**
	 * Related product picker (legacy `mortabet_mahsole_2` relation array).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function related_product_fields(): array {
		return array(
			array(
				'key'         => Keys::PROJECT_RELATED_PRODUCTS,
				'type'        => 'posts',
				'post_type'   => 'product',
				'label'       => __('محصولات مرتبط', 'erfansanat-pro'),
				'description' => __('نام محصول را جستجو و انتخاب کنید؛ مقادیر به‌صورت آرایه شناسه‌های محصول ذخیره می‌شوند.', 'erfansanat-pro'),
				'width'       => 'full',
			),
		);
	}
}
