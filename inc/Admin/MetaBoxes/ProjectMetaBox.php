<?php
/**
 * Project meta box.
 *
 * Mirrors the JetEngine field set one-to-one, so nothing has to be re-entered
 * after the plugin is removed:
 *
 *   گالری تصاویر  : second-image, three-image, foure-image, five-image, six-image
 *   مشخصات پروژه  : finish-pro-time, مجری/کارفرما/نشانی
 *   محصولات مرتبط : mortabet_mahsole_2 (آرایه‌ای از شناسهٔ محصولات ووکامرس)
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Admin\MetaBoxes;

use ErfanSanat\Data\Meta\ProjectMeta;
use ErfanSanat\Data\Meta\Views;

defined( 'ABSPATH' ) || exit;

/**
 * Project fields.
 */
final class ProjectMetaBox extends BaseMetaBox {

	/**
	 * Meta box id.
	 */
	public function id(): string {
		return 'project-fields';
	}

	/**
	 * Meta box title.
	 */
	public function title(): string {
		return __( 'اطلاعات پروژه (عرفان صنعت)', 'erfansanat' );
	}

	/**
	 * Post types.
	 *
	 * @return string[]
	 */
	public function post_types(): array {
		return array( 'projects' );
	}

	/**
	 * Sections.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function sections(): array {
		$posts = array(
			'key'         => 'gallery',
			'label'       => __( 'گالری تصاویر', 'erfansanat' ),
			'description' => __( 'تصویر شاخص، تصویر اصلی کارت است؛ پنج تصویر زیر گالری صفحهٔ پروژه را می‌سازند.', 'erfansanat' ),
			'fields'      => array(
				array(
					'key'     => 'second-image',
					'type'    => 'image',
					'label'   => __( 'تصویر دوم', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'three-image',
					'type'    => 'image',
					'label'   => __( 'تصویر سوم', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'foure-image',
					'type'    => 'image',
					'label'   => __( 'تصویر چهارم', 'erfansanat' ),
					'hint'    => __( 'نام این کلید در دیتابیس دقیقاً foure-image است (املای قدیمی) و تغییر نمی‌کند.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'five-image',
					'type'    => 'image',
					'label'   => __( 'تصویر پنجم', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'     => 'six-image',
					'type'    => 'image',
					'label'   => __( 'تصویر ششم', 'erfansanat' ),
					'key_note' => true,
				),
			),
		);

		$details = array(
			'key'    => 'details',
			'label'  => __( 'مشخصات پروژه', 'erfansanat' ),
			'fields' => array(
				array(
					'key'      => 'finish-pro-time',
					'type'     => 'date',
					'label'    => __( 'تاریخ تکمیل پروژه', 'erfansanat' ),
					'hint'     => __( 'تاریخ را میلادی وارد کنید؛ معادل شمسی به‌صورت خودکار محاسبه و نمایش داده می‌شود.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'   => 'project_executor',
					'type'  => 'text',
					'label' => __( 'مجری پروژه', 'erfansanat' ),
					'hint'  => __( 'در صورت خالی بودن، نام شرکت به‌صورت خودکار نمایش داده می‌شود.', 'erfansanat' ),
				),
				array(
					'key'   => 'project_customer',
					'type'  => 'text',
					'label' => __( 'کارفرما', 'erfansanat' ),
				),
				array(
					'key'   => 'project_address',
					'type'  => 'text',
					'label' => __( 'نشانی محل اجرا', 'erfansanat' ),
				),
				array(
					'key'     => 'erfan_rating',
					'type'    => 'number',
					'label'   => __( 'امتیاز پروژه (۰ تا ۵ — اختیاری)', 'erfansanat' ),
					'hint'    => __( 'برای نمایش ستاره‌ها روی کارت پروژه. عدد اعشاری مانند ۴.۵ پذیرفته می‌شود.', 'erfansanat' ),
					'store_empty' => true,
				),
			),
		);

		$related = array(
			'key'         => 'related',
			'label'       => __( 'محصولات مرتبط', 'erfansanat' ),
			'description' => __( 'محصولات به‌کاررفته در این پروژه؛ همین فهرست در بخش «محصولات مورد استفاده در این پروژه» و در پیشنهادهای محصول نمایش داده می‌شود.', 'erfansanat' ),
			'fields'      => array(
				array(
					'key'         => 'mortabet_mahsole_2',
					'type'        => 'objects',
					'object'      => 'product',
					'mode'        => 'multi',
					'label'       => __( 'محصولات مرتبط', 'erfansanat' ),
					'placeholder' => __( 'نام محصول را جست‌وجو کنید…', 'erfansanat' ),
					'key_note'    => true,
				),
				array(
					'type' => 'info',
					'text' => __( 'این فیلد در دیتابیس به‌صورت آرایه‌ای از شناسهٔ محصولات (JetEngine) ذخیره می‌شود و با نسخهٔ قبلی سایت کاملاً سازگار است.', 'erfansanat' ),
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
						/* translators: 1: view count, 2: gallery image count, 3: related products count. */
						__( 'بازدید ثبت‌شده: %1$s · تصاویر گالری: %2$s · محصولات مرتبط: %3$s', 'erfansanat' ),
						'<strong>' . esc_html( Views::formatted( (int) get_the_ID() ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( count( ProjectMeta::gallery( (int) get_the_ID() ) ) ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( count( ProjectMeta::related_products( (int) get_the_ID(), 200 ) ) ) ) . '</strong>'
					),
				),
				array(
					'key'   => 'number-viewc',
					'type'  => 'number',
					'label' => __( 'شمارندهٔ بازدید (نمایشی، قابل ویرایش دستی)', 'erfansanat' ),
					'hint'  => __( 'شمارنده به‌صورت خودکار هم افزایش می‌یابد و تغییر آن فقط برای اصلاح مقادیر قدیمی است.', 'erfansanat' ),
					'key_note' => true,
				),
				array(
					'key'      => 'number2-viewc',
					'type'     => 'number',
					'label'    => __( 'شمارندهٔ ثانویهٔ بازدید', 'erfansanat' ),
					'hint'     => __( 'برای سازگاری با قالب قبلی نگه داشته شده و همراه شمارندهٔ اصلی به‌روزرسانی می‌شود.', 'erfansanat' ),
					'key_note' => true,
				),
			),
		);

		return array( $posts, $details, $related, $stats );
	}

	/**
	 * Refresh the mirrored view counter when it is edited manually.
	 *
	 * @param int $post_id Saved project.
	 */
	protected function after_save( int $post_id ): void {
		$primary = get_post_meta( $post_id, 'number-viewc', true );

		if ( '' !== $primary ) {
			update_post_meta( $post_id, 'number2-viewc', absint( $primary ) );
		}
	}
}
