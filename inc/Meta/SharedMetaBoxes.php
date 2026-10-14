<?php
/**
 * Shared meta box group.
 *
 * The hreflang alternates and the two view counters are shared across posts,
 * pages, products and projects — this box is what makes them editable (and the
 * counters visible / resettable) everywhere they exist.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

defined('ABSPATH') || exit;

/**
 * Registers the multilingual + counters box for the shared post types.
 */
final class SharedMetaBoxes extends MetaBox {

	/**
	 * Post types carrying the shared meta keys.
	 *
	 * @return array<int, string>
	 */
	protected function post_types(): array {
		$post_types = array_filter(
			Keys::shared_post_types(),
			static fn( string $post_type ): bool => post_type_exists($post_type)
		);

		return array_values($post_types);
	}

	/**
	 * Box definition.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function boxes(): array {
		return array(
			array(
				'id'          => 'erfansanat-shared-meta',
				'title'       => __('چندزبانه، سئو و آمار بازدید', 'erfansanat-pro'),
				'context'     => 'side',
				'priority'    => 'default',
				'description' => __('نشانی‌های متناظر این صفحه در زبان‌های دیگر برای تگ‌های hreflang به‌صورت خودکار در سر صفحه چاپ می‌شوند.', 'erfansanat-pro'),
				'fields'      => $this->fields(),
			),
		);
	}

	/**
	 * Shared field definitions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function fields(): array {
		return array(
			array(
				'key'         => Keys::HREFLANG_EN,
				'type'        => 'url',
				'label'       => __('نشانی نسخه انگلیسی (hreflang: en)', 'erfansanat-pro'),
				'description' => __('نشانی کامل صفحه متناظر در سایت انگلیسی.', 'erfansanat-pro'),
				'width'       => 'full',
				'dir'         => 'ltr',
				'placeholder' => 'https://erfansanat.com/en/…',
			),
			array(
				'key'         => Keys::HREFLANG_AR,
				'type'        => 'url',
				'label'       => __('نشانی نسخه عربی (hreflang: ar)', 'erfansanat-pro'),
				'description' => __('نشانی کامل صفحه متناظر در سایت عربی.', 'erfansanat-pro'),
				'width'       => 'full',
				'dir'         => 'ltr',
				'placeholder' => 'https://erfansanat.com/ar/…',
			),
			array(
				'key'         => Keys::HREFLANG_FA,
				'type'        => 'url',
				'label'       => __('نشانی نسخه فارسی (hreflang: fa)', 'erfansanat-pro'),
				'description' => __('نشانی کامل نسخه فارسی؛ هم‌زمان به‌عنوان x-default نیز معرفی می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
				'dir'         => 'ltr',
				'placeholder' => 'https://erfansanat.com/…',
			),
			array(
				'key'         => 'shared-view-counters',
				'type'        => 'counters',
				'label'       => __('شمارنده بازدید', 'erfansanat-pro'),
				'description' => __('شمارنده‌ها در همان کلیدهای متای قبلی ذخیره می‌شوند تا ابزارک‌ها و گزارش‌های موجود دست‌نخورده بمانند.', 'erfansanat-pro'),
				'width'       => 'full',
				'keys'        => Keys::view_counters(),
				'labels'      => array(
					Keys::VIEW_COUNT  => __('بازدید کل (number-viewc)', 'erfansanat-pro'),
					Keys::VIEW_COUNT_2 => __('بازدید دوم (number2-viewc)', 'erfansanat-pro'),
				),
				'reset'       => true,
			),
		);
	}
}
