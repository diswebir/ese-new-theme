<?php
/**
 * Customizer settings.
 *
 * Replaces the option pages the legacy plugins provided: company contact
 * details, social profiles, the inquiry page, the catalogue and the map. All
 * values are consumed through `Support\Site_Info`.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Setup;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Site_Info;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the theme options in the Customizer.
 */
final class Customizer implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'setup.customizer';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'customize_register', array( $this, 'register_settings' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Settings are registered inside the Customizer request.
	}

	/**
	 * Register the theme panel, sections and controls.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer instance.
	 */
	public function register_settings( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_panel(
			'erfansanat',
			array(
				'title'       => __( 'تنظیمات قالب عرفان صنعت', 'erfansanat-pro' ),
				'description' => __( 'اطلاعات تماس، شبکه‌های اجتماعی و لینک‌های سراسری سایت.', 'erfansanat-pro' ),
				'priority'    => 20,
			)
		);

		$wp_customize->add_section(
			'erfansanat_contact',
			array(
				'title' => __( 'اطلاعات تماس', 'erfansanat-pro' ),
				'panel' => 'erfansanat',
			)
		);

		$this->add_text_control( $wp_customize, 'phone', __( 'تلفن ثابت', 'erfansanat-pro' ), 'erfansanat_contact' );
		$this->add_text_control( $wp_customize, 'mobile', __( 'تلفن همراه', 'erfansanat-pro' ), 'erfansanat_contact' );
		$this->add_text_control( $wp_customize, 'hours', __( 'ساعات کاری', 'erfansanat-pro' ), 'erfansanat_contact' );

		$wp_customize->add_setting(
			Site_Info::PREFIX . 'email',
			array(
				'default'           => '',
				'sanitize_callback' => static fn( mixed $value ): string => is_string( $value ) && is_email( $value ) ? $value : '',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . 'email',
			array(
				'label'   => __( 'ایمیل', 'erfansanat-pro' ),
				'section' => 'erfansanat_contact',
				'type'    => 'email',
			)
		);

		$wp_customize->add_setting(
			Site_Info::PREFIX . 'address',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . 'address',
			array(
				'label'   => __( 'نشانی', 'erfansanat-pro' ),
				'section' => 'erfansanat_contact',
				'type'    => 'textarea',
			)
		);

		$wp_customize->add_section(
			'erfansanat_social',
			array(
				'title' => __( 'شبکه‌های اجتماعی', 'erfansanat-pro' ),
				'panel' => 'erfansanat',
			)
		);

		foreach ( array( 'instagram', 'telegram', 'whatsapp', 'linkedin', 'aparat', 'youtube' ) as $network ) {
			$this->add_url_control( $wp_customize, $network, ucfirst( $network ), 'erfansanat_social' );
		}

		$wp_customize->add_section(
			'erfansanat_links',
			array(
				'title' => __( 'لینک‌های سراسری', 'erfansanat-pro' ),
				'panel' => 'erfansanat',
			)
		);

		$wp_customize->add_setting(
			Site_Info::PREFIX . 'inquiry_url',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . 'inquiry_url',
			array(
				'label'       => __( 'نشانی صفحه استعلام قیمت / تماس', 'erfansanat-pro' ),
				'section'     => 'erfansanat_links',
				'type'        => 'url',
				'description' => __( 'دکمه «استعلام قیمت» محصولات بدون فروش آنلاین به این صفحه لینک می‌شود.', 'erfansanat-pro' ),
			)
		);

		$this->add_url_control( $wp_customize, 'catalog_url', __( 'نشانی صفحه کاتالوگ', 'erfansanat-pro' ), 'erfansanat_links' );

		$wp_customize->add_setting(
			Site_Info::PREFIX . 'map_embed',
			array(
				'default'           => '',
				'sanitize_callback' => static function ( mixed $value ): string {
					if ( ! is_string( $value ) ) {
						return '';
					}

					if ( str_contains( $value, '<iframe' ) ) {
						return wp_kses(
							$value,
							array(
								'iframe' => array(
									'src'             => true,
									'width'           => true,
									'height'          => true,
									'style'           => true,
									'title'           => true,
									'loading'         => true,
									'allowfullscreen' => true,
									'referrerpolicy'  => true,
								),
							)
						);
					}

					return esc_url_raw( $value );
				},
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . 'map_embed',
			array(
				'label'       => __( 'نقشه (نشانی embed یا کد iframe)', 'erfansanat-pro' ),
				'section'     => 'erfansanat_links',
				'type'        => 'textarea',
				'description' => __( 'نشانی embed گوگل‌مپ یا کد کامل iframe را وارد کنید.', 'erfansanat-pro' ),
			)
		);
	}

	/**
	 * Register a sanitised text control.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer instance.
	 * @param string                $key          Setting key without prefix.
	 * @param string                $label        Control label.
	 * @param string                $section      Section id.
	 */
	private function add_text_control( \WP_Customize_Manager $wp_customize, string $key, string $label, string $section ): void {
		$wp_customize->add_setting(
			Site_Info::PREFIX . $key,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . $key,
			array(
				'label'   => $label,
				'section' => $section,
				'type'    => 'text',
			)
		);
	}

	/**
	 * Register a sanitised URL control.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer instance.
	 * @param string                $key          Setting key without prefix.
	 * @param string                $label        Control label.
	 * @param string                $section      Section id.
	 */
	private function add_url_control( \WP_Customize_Manager $wp_customize, string $key, string $label, string $section ): void {
		$wp_customize->add_setting(
			Site_Info::PREFIX . $key,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			Site_Info::PREFIX . $key,
			array(
				'label'   => $label,
				'section' => $section,
				'type'    => 'url',
			)
		);
	}
}
