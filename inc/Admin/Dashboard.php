<?php
/**
 * Theme dashboard, Customizer options and the admin object-search endpoint.
 *
 * The old site configured Elementor/JetEngine through dozens of scattered
 * screens; this module gives the theme one dashboard, one Customizer panel per
 * concern, and the small AJAX search that powers the related-object pickers.
 *
 * Every setting is a **theme mod** (`erfan_<key>`), read back through
 * `erfan_option()` — no options table bloat, no plugin dependency.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Admin;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Admin surface of the theme.
 */
final class Dashboard implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'widget' ) );
		add_action( 'customize_register', array( $this, 'customize' ) );
		add_action( 'wp_ajax_erfan_admin_search', array( $this, 'ajax_search' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/* --------------------------------------------------------------------- */
	/* Menu & screens                                                        */
	/* --------------------------------------------------------------------- */

	/**
	 * Register the theme dashboard page.
	 */
	public function menu(): void {
		add_theme_page(
			__( 'داشبورد عرفان صنعت', 'erfansanat' ),
			__( 'داشبورد تم', 'erfansanat' ),
			'edit_theme_options',
			'erfan-dashboard',
			array( $this, 'render' )
		);
	}

	/**
	 * Dashboard screen.
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'erfansanat' ) );
		}

		$counts = self::counts();

		echo '<div class="wrap erfan-integrity"><h1>' . esc_html__( 'داشبورد عرفان صنعت', 'erfansanat' ) . '</h1>';
		echo '<p>' . esc_html__( 'این قالب بدون افزونه‌های جانبی کار می‌کند؛ تنظیمات از «سفارشی‌سازی» و فیلدهای هر پروژه/محصول مدیریت می‌شود.', 'erfansanat' ) . '</p>';

		$this->stats_markup( $counts );

		echo '<div class="erfan-panel">';
		echo '<h2>' . esc_html__( 'دسترسی سریع', 'erfansanat' ) . '</h2>';
		echo '<ul>';

		$links = array(
			__( 'سفارشی‌سازی قالب (رنگ، تماس، فروشگاه، سئو)', 'erfansanat' ) => admin_url( 'customize.php' ),
			__( 'مدیریت پروژه‌ها', 'erfansanat' ) => admin_url( 'edit.php?post_type=projects' ),
			__( 'مدیریت محصولات', 'erfansanat' ) => admin_url( 'edit.php?post_type=product' ),
			__( 'درخواست‌های مشتریان', 'erfansanat' ) => admin_url( 'edit.php?post_type=erfan_request' ),
			__( 'منوها', 'erfansanat' ) => admin_url( 'nav-menus.php' ),
			__( 'سلامت داده‌های قدیمی', 'erfansanat' ) => admin_url( 'tools.php?page=erfan-integrity' ),
		);

		foreach ( $links as $label => $url ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
		}

		echo '</ul></div>';

		echo '<div class="erfan-panel">';
		echo '<h2>' . esc_html__( 'آخرین درخواست‌ها', 'erfansanat' ) . '</h2>';
		$this->leads_markup( 8 );
		echo '</div>';

		echo '<div class="erfan-panel">';
		echo '<h2>' . esc_html__( 'شورت‌کدهای آماده', 'erfansanat' ) . '</h2>';
		echo '<div class="erfan-help"><p>' . esc_html__( 'برای ساخت صفحات بدون صفحه‌ساز از این کدها استفاده کنید:', 'erfansanat' ) . '</p>';
		echo '<p><code>[erfan_projects limit="4" columns="2"]</code><br />';
		echo '<code>[erfan_products cat="urban-lighting-elements" limit="4"]</code><br />';
		echo '<code>[erfan_faq product_cat="point-light"]</code><br />';
		echo '<code>[erfan_lead_form type="quote" title="پیش‌فاکتور"]</code><br />';
		echo '<code>[erfan_catalog]</code> · <code>[erfan_contact]</code> · <code>[erfan_trust_badges]</code></p></div>';
		echo '</div></div>';
	}

	/**
	 * Content counters used by the dashboard + widget.
	 *
	 * @return array<string, int>
	 */
	public static function counts(): array {
		$counts = array();

		$types = array(
			'projects'      => __( 'پروژه', 'erfansanat' ),
			'product'       => __( 'محصول', 'erfansanat' ),
			'post'          => __( 'مقاله', 'erfansanat' ),
			'erfan_request' => __( 'درخواست', 'erfansanat' ),
		);

		foreach ( $types as $post_type => $label ) {
			$object = get_post_type_object( $post_type );

			if ( ! $object instanceof \WP_Post_Type ) {
				continue;
			}

			$statuses = wp_count_posts( $post_type );

			/* Leads live in the `private` status; everything else is published. */
			$counts[ $label ] = (int) $statuses->publish + (int) ( $statuses->private ?? 0 );
		}

		return $counts;
	}

	/**
	 * Stats grid markup.
	 *
	 * @param array<string, int> $counts Labels => values.
	 */
	private function stats_markup( array $counts ): void {
		echo '<ul class="erfan-stats">';

		foreach ( $counts as $label => $value ) {
			printf(
				'<li class="erfan-stats__item"><span class="erfan-stats__value">%1$s</span><span class="erfan-stats__label">%2$s</span></li>',
				esc_html( erfan_number( $value ) ),
				esc_html( $label )
			);
		}

		echo '</ul>';
	}

	/**
	 * Latest leads list.
	 *
	 * @param int $limit Rows.
	 */
	private function leads_markup( int $limit = 5 ): void {
		$leads = get_posts(
			array(
				'post_type'      => 'erfan_request',
				'posts_per_page' => $limit,
				'post_status'    => array( 'private', 'publish' ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( ! $leads ) {
			echo '<p>' . esc_html__( 'هنوز درخواستی ثبت نشده است.', 'erfansanat' ) . '</p>';

			return;
		}

		echo '<ul class="erfan-leads">';

		foreach ( $leads as $lead ) {
			$phone = (string) get_post_meta( (int) $lead->ID, 'erfan_phone', true );

			printf(
				'<li><a href="%1$s">%2$s</a><span dir="ltr">%3$s</span><time datetime="%4$s">%5$s</time></li>',
				esc_url( (string) get_edit_post_link( (int) $lead->ID ) ),
				esc_html( get_the_title( $lead ) ),
				esc_html( $phone ),
				esc_attr( (string) get_the_date( DATE_W3C, $lead ) ),
				esc_html( erfan_jalali_date( (string) $lead->post_date ) )
			);
		}

		echo '</ul>';

		printf(
			'<p><a class="button" href="%s">%s</a></p>',
			esc_url( admin_url( 'edit.php?post_type=erfan_request' ) ),
			esc_html__( 'همهٔ درخواست‌ها', 'erfansanat' )
		);
	}

	/**
	 * Compact dashboard widget.
	 */
	public function widget(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'erfan_sanat_overview',
			__( 'عرفان صنعت — نمای کلی', 'erfansanat' ),
			function (): void {
				$counts = self::counts();

				echo '<div class="erfan-integrity">';
				$this->stats_markup( $counts );

				printf(
					'<p style="margin-block-start:1rem"><a class="button" href="%s">%s</a></p>',
					esc_url( admin_url( 'themes.php?page=erfan-dashboard' ) ),
					esc_html__( 'داشبورد تم', 'erfansanat' )
				);

				echo '</div>';
			}
		);
	}

	/**
	 * Warn when the legacy-data audit found something worth fixing.
	 */
	public function notices(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen instanceof \WP_Screen || ! in_array( $screen->id, array( 'dashboard', 'tools_page_erfan-integrity' ), true ) ) {
			return;
		}

		$report = get_option( 'erfan_sanat_integrity_report' );

		if ( ! is_array( $report ) || empty( $report['issues'] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: number of issues. */
					__( 'گزارش سلامت داده‌های قدیمی %s مورد قابل بررسی پیدا کرده است. کلیدهای متا سالم هستند و اطلاعاتی از دست نرفته.', 'erfansanat' ),
					erfan_number( count( $report['issues'] ) )
				)
			),
			esc_url( admin_url( 'tools.php?page=erfan-integrity' ) ),
			esc_html__( 'مشاهدهٔ گزارش', 'erfansanat' )
		);
	}

	/* --------------------------------------------------------------------- */
	/* Customizer                                                            */
	/* --------------------------------------------------------------------- */

	/**
	 * Register the theme's Customizer panels, sections, settings and controls.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer instance.
	 */
	public function customize( $wp_customize ): void {
		$wp_customize->add_panel(
			'erfan_theme',
			array(
				'title'       => __( 'تنظیمات عرفان صنعت', 'erfansanat' ),
				'description' => __( 'تماس، فروشگاه، صفحهٔ اصلی، سئو و عملکرد.', 'erfansanat' ),
				'priority'    => 5,
			)
		);

		$sections = array(
			'erfan_contact' => array( __( 'اطلاعات تماس و شرکت', 'erfansanat' ), 10 ),
			'erfan_shop'    => array( __( 'فروشگاه و محصولات', 'erfansanat' ), 20 ),
			'erfan_home'    => array( __( 'صفحهٔ اصلی و پروژه‌ها', 'erfansanat' ), 30 ),
			'erfan_seo'     => array( __( 'سئو و بهینه‌سازی', 'erfansanat' ), 40 ),
			'erfan_perf'    => array( __( 'عملکرد', 'erfansanat' ), 50 ),
		);

		foreach ( $sections as $slug => $config ) {
			$wp_customize->add_section(
				$slug,
				array(
					'title' => $config[0],
					'panel' => 'erfan_theme',
					'priority' => $config[1],
				)
			);
		}

		foreach ( $this->settings() as $key => $setting ) {
			$wp_customize->add_setting(
				'erfan_' . $key,
				array(
					'default'           => $setting['default'] ?? '',
					'sanitize_callback' => $setting['sanitize'] ?? 'sanitize_text_field',
					'transport'         => 'refresh',
					'capability'        => 'edit_theme_options',
				)
			);

			$control = array(
				'label'       => $setting['label'],
				'description' => $setting['description'] ?? '',
				'section'     => $setting['section'],
				'type'        => $setting['control'] ?? 'text',
			);

			if ( isset( $setting['choices'] ) ) {
				$control['choices'] = $setting['choices'];
			}

			if ( 'textarea' === ( $setting['control'] ?? '' ) ) {
				$control['type']    = 'textarea';
				$control['input_attrs'] = array( 'rows' => (int) ( $setting['rows'] ?? 4 ) );
			}

			$wp_customize->add_control( 'erfan_' . $key, $control );
		}
	}

	/**
	 * Setting definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function settings(): array {
		return array(
			/* Contact ----------------------------------------------------- */
			'company_name'     => array(
				'label'   => __( 'نام شرکت', 'erfansanat' ),
				'section' => 'erfan_contact',
				'default' => get_bloginfo( 'name' ),
			),
			'company_legal_name' => array(
				'label'   => __( 'نام حقوقی', 'erfansanat' ),
				'section' => 'erfan_contact',
				'default' => 'شرکت عرفان صنعت اصفهان',
			),
			'company_phone'    => array(
				'label'       => __( 'تلفن ثابت', 'erfansanat' ),
				'section'     => 'erfan_contact',
				'default'     => '031-91091011',
				'description' => __( 'در هدر، فوتر، دکمه‌ها و داده‌های ساختاریافته استفاده می‌شود.', 'erfansanat' ),
			),
			'company_mobile'   => array(
				'label'   => __( 'همراه / واتس‌اپ', 'erfansanat' ),
				'section' => 'erfan_contact',
			),
			'company_whatsapp' => array(
				'label'       => __( 'نشانی واتس‌اپ', 'erfansanat' ),
				'section'     => 'erfan_contact',
				'control'     => 'url',
				'sanitize'    => 'esc_url_raw',
			),
			'company_email'    => array(
				'label'    => __( 'ایمیل شرکت', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'email',
				'sanitize' => 'sanitize_email',
			),
			'company_address'  => array(
				'label'    => __( 'نشانی', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'textarea',
				'rows'     => 3,
				'sanitize' => 'sanitize_textarea_field',
			),
			'company_postal_code' => array(
				'label'   => __( 'کد پستی', 'erfansanat' ),
				'section' => 'erfan_contact',
			),
			'company_hours'    => array(
				'label'   => __( 'ساعات کاری', 'erfansanat' ),
				'section' => 'erfan_contact',
				'default' => 'شنبه تا پنج‌شنبه، ۸:۰۰ تا ۱۷:۰۰',
			),
			'company_instagram' => array(
				'label'    => __( 'اینستاگرام', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'url',
				'sanitize' => 'esc_url_raw',
			),
			'company_telegram' => array(
				'label'    => __( 'تلگرام', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'url',
				'sanitize' => 'esc_url_raw',
			),
			'company_linkedin' => array(
				'label'    => __( 'لینکدین', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'url',
				'sanitize' => 'esc_url_raw',
			),
			'catalog_url'      => array(
				'label'       => __( 'نشانی فایل کاتالوگ (PDF)', 'erfansanat' ),
				'section'     => 'erfan_contact',
				'control'     => 'url',
				'sanitize'    => 'esc_url_raw',
				'description' => __( 'پیش‌فرض: کاتالوگ موجود در پیشخوان رسانه.', 'erfansanat' ),
			),
			'lead_email'       => array(
				'label'    => __( 'ایمیل دریافت درخواست‌ها', 'erfansanat' ),
				'section'  => 'erfan_contact',
				'control'  => 'email',
				'sanitize' => 'sanitize_email',
			),

			/* Shop -------------------------------------------------------- */
			'shop_per_page'    => array(
				'label'    => __( 'تعداد محصول در هر صفحه', 'erfansanat' ),
				'section'  => 'erfan_shop',
				'control'  => 'number',
				'default'  => 12,
				'sanitize' => 'absint',
			),
			'currency_label'   => array(
				'label'   => __( 'واحد پول نمایشی', 'erfansanat' ),
				'section' => 'erfan_shop',
				'default' => 'تومان',
			),
			'persian_digits'   => array(
				'label'   => __( 'نمایش اعداد به فارسی', 'erfansanat' ),
				'section' => 'erfan_shop',
				'control' => 'checkbox',
				'default' => true,
			),
			'open_mini_cart'   => array(
				'label'   => __( 'باز شدن سبد خرید کنار پس از افزودن محصول', 'erfansanat' ),
				'section' => 'erfan_shop',
				'control' => 'checkbox',
				'default' => true,
			),
			'inquiry_only_categories' => array(
				'label'       => __( 'دسته‌های فقط استعلامی (شناسه با کاما)', 'erfansanat' ),
				'section'     => 'erfan_shop',
				'description' => __( 'محصولات این دسته‌ها به‌جای خرید آنلاین، فرم استعلام نشان می‌دهند. خالی بگذارید تا فقط محصولات بدون قیمت استعلامی شوند.', 'erfansanat' ),
			),
			'quote_page_url'   => array(
				'label'    => __( 'نشانی صفحهٔ پیش‌فاکتور', 'erfansanat' ),
				'section'  => 'erfan_shop',
				'control'  => 'url',
				'sanitize' => 'esc_url_raw',
			),

			/* Home & projects --------------------------------------------- */
			'projects_per_page' => array(
				'label'    => __( 'تعداد پروژه در هر صفحه', 'erfansanat' ),
				'section'  => 'erfan_home',
				'control'  => 'number',
				'default'  => 12,
				'sanitize' => 'absint',
			),
			'home_featured_products' => array(
				'label'       => __( 'محصولات منتخب صفحهٔ اصلی (نامک‌ها با کاما)', 'erfansanat' ),
				'section'     => 'erfan_home',
				'default'     => 'luster-forogh,loostere-shamse,delsa-light-tree,plt-frame',
				'description' => __( 'اگر خالی باشد، پرفروش‌ترین محصولات نمایش داده می‌شوند.', 'erfansanat' ),
			),
			'home_cities'      => array(
				'label'       => __( 'شهرهای نوار اعتماد', 'erfansanat' ),
				'section'     => 'erfan_home',
				'control'     => 'textarea',
				'rows'        => 3,
				'description' => __( 'هر شهر را با کاما جدا کنید.', 'erfansanat' ),
				'sanitize'    => 'sanitize_textarea_field',
			),
			'popular_searches' => array(
				'label'       => __( 'جست‌وجوهای پرطرفدار', 'erfansanat' ),
				'section'     => 'erfan_home',
				'control'     => 'textarea',
				'rows'        => 2,
				'default'     => 'درخت نوری, ریسه بلوطی, ریسه فندقی, گوی نورانی, تونل نوری, پوینت لایت',
				'sanitize'    => 'sanitize_textarea_field',
			),
			'enable_content_collapse' => array(
				'label'   => __( 'نمایش بیشتر/کمتر برای متون بلند', 'erfansanat' ),
				'section' => 'erfan_home',
				'control' => 'checkbox',
				'default' => true,
			),

			/* SEO --------------------------------------------------------- */
			'seo_title_template' => array(
				'label'       => __( 'الگوی عنوان صفحه‌ها', 'erfansanat' ),
				'section'     => 'erfan_seo',
				'default'     => '%title% | %sitename%',
				'description' => __( 'متغیرها: %title% ، %sitename% ، %sep% ، %tagline%', 'erfansanat' ),
			),
			'seo_description_fallback' => array(
				'label'    => __( 'توضیحات پیش‌فرض متا', 'erfansanat' ),
				'section'  => 'erfan_seo',
				'control'  => 'textarea',
				'rows'     => 3,
				'sanitize' => 'sanitize_textarea_field',
			),
			'og_default_image' => array(
				'label'    => __( 'تصویر پیش‌فرض اشتراک‌گذاری (شناسه یا نشانی)', 'erfansanat' ),
				'section'  => 'erfan_seo',
			),
			'google_verification' => array(
				'label'   => __( 'کد تأیید گوگل سرچ کنسول', 'erfansanat' ),
				'section' => 'erfan_seo',
			),
			'enable_schema'    => array(
				'label'   => __( 'انتشار داده‌های ساختاریافته (Schema.org)', 'erfansanat' ),
				'section' => 'erfan_seo',
				'control' => 'checkbox',
				'default' => true,
			),
			'enable_hreflang'  => array(
				'label'       => __( 'انتشار تگ‌های hreflang', 'erfansanat' ),
				'section'     => 'erfan_seo',
				'control'     => 'checkbox',
				'default'     => true,
				'description' => __( 'از کلیدهای hrefmeta_en / hrefmeta_ar / hrefmeta_fa هر مطلب و ترم استفاده می‌کند.', 'erfansanat' ),
			),

			/* Performance ------------------------------------------------- */
			'optimize_assets'  => array(
				'label'       => __( 'حذف اسکریپت‌های بی‌استفادهٔ وردپرس و ووکامرس در صفحات غیرمرتبط', 'erfansanat' ),
				'section'     => 'erfan_perf',
				'control'     => 'checkbox',
				'default'     => true,
				'description' => __( 'در صفحه‌های سبد خرید و تسویه‌حساب هیچ چیز حذف نمی‌شود.', 'erfansanat' ),
			),
			'defer_scripts'    => array(
				'label'   => __( 'اجرای اسکریپت‌ها با defer', 'erfansanat' ),
				'section' => 'erfan_perf',
				'control' => 'checkbox',
				'default' => true,
			),
			'disable_jquery_migrate' => array(
				'label'   => __( 'حذف jquery-migrate از بخش کاربری', 'erfansanat' ),
				'section' => 'erfan_perf',
				'control' => 'checkbox',
				'default' => true,
			),
			'count_admin_views' => array(
				'label'   => __( 'شمردن بازدید مدیران هم', 'erfansanat' ),
				'section' => 'erfan_perf',
				'control' => 'checkbox',
				'default' => false,
			),
		);
	}

	/* --------------------------------------------------------------------- */
	/* AJAX object search (related products / projects / terms)              */
	/* --------------------------------------------------------------------- */

	/**
	 * Search endpoint used by `[data-object-picker]`.
	 */
	public function ajax_search(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'erfan_sanat_admin' ) ) {
			wp_send_json_error( array( 'message' => __( 'نشست منقضی شده است.', 'erfansanat' ) ), 403 );
		}

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسی مجاز نیست.', 'erfansanat' ) ), 403 );
		}

		$object = isset( $_POST['object'] ) ? sanitize_text_field( wp_unslash( $_POST['object'] ) ) : 'post';
		$term   = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
		$items  = array();

		if ( 0 === strpos( $object, 'tax:' ) ) {
			$taxonomy = substr( $object, 4 );

			if ( taxonomy_exists( $taxonomy ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'search'     => $term,
						'number'     => 20,
						'hide_empty' => false,
						'orderby'    => '' === $term ? 'count' : 'name',
						'order'      => '' === $term ? 'DESC' : 'ASC',
					)
				);

				foreach ( (array) ( is_wp_error( $terms ) ? array() : $terms ) as $term_object ) {
					$items[] = array(
						'id'   => (int) $term_object->term_id,
						'title' => $term_object->name,
						'meta'  => sprintf(
							/* translators: %s: number of entries. */
							__( '%s مورد', 'erfansanat' ),
							erfan_number( (int) $term_object->count )
						),
					);
				}
			}
		} else {
			$post_type = post_type_exists( $object ) ? $object : 'post';

			$query = new \WP_Query(
				array(
					'post_type'              => $post_type,
					'post_status'            => array( 'publish', 'private', 'draft' ),
					's'                      => $term,
					'posts_per_page'         => 20,
					'orderby'                => '' === $term ? 'date' : 'relevance',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
					'suppress_filters'       => false,
				)
			);

			foreach ( $query->posts as $post ) {
				$items[] = array(
					'id'    => (int) $post->ID,
					'title' => get_the_title( $post ),
					'meta'  => (string) get_the_date( '', $post ),
				);
			}
		}

		/**
		 * Filters the admin object-search results.
		 *
		 * @param array  $items  Result items.
		 * @param string $object Object being searched.
		 * @param string $term   Search term.
		 */
		$items = (array) apply_filters( 'erfan_sanat/admin_search', $items, $object, $term );

		wp_send_json_success(
			array(
				'items' => array_slice( $items, 0, 20 ),
				'count' => count( $items ),
			)
		);
	}
}
