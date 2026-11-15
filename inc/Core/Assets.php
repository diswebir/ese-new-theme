<?php
/**
 * Asset registration and conditional frontend/admin enqueueing.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;

defined('ABSPATH') || exit;

/**
 * Enqueues the compiled Tailwind bundle, Swiper and the vanilla theme script.
 */
final class Assets implements Bootable {

	/** Compiled Tailwind stylesheet handle. */
	public const HANDLE_THEME = 'erfansanat-pro-theme';

	/** Classic theme stylesheet handle (carries overrides for child themes). */
	public const HANDLE_STYLE = 'erfansanat-pro-style';

	/** Swiper stylesheet handle. */
	public const HANDLE_SWIPER_CSS = 'erfansanat-pro-swiper';

	/** Swiper script handle. */
	public const HANDLE_SWIPER_JS = 'erfansanat-pro-swiper-js';

	/** Frontend behaviour script handle. */
	public const HANDLE_THEME_JS = 'erfansanat-pro-theme-js';

	/** Admin field UI stylesheet handle. */
	public const HANDLE_ADMIN_CSS = 'erfansanat-pro-admin';

	/** Admin field UI script handle. */
	public const HANDLE_ADMIN_JS = 'erfansanat-pro-admin';

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20);
		add_action('admin_enqueue_scripts', array( $this, 'enqueue_admin' ));
	}

	/**
	 * Frontend assets.
	 */
	public function enqueue_frontend(): void {
		wp_enqueue_style(
			self::HANDLE_THEME,
			$this->asset_uri('assets/css/theme.css'),
			array(),
			$this->asset_version('assets/css/theme.css')
		);

		/*
		 * The classic `style.css` is enqueued after the compiled bundle so a
		 * child theme — or a site owner using the Additional CSS panel — can
		 * override Tailwind output without touching the build pipeline.
		 */
		wp_enqueue_style(
			self::HANDLE_STYLE,
			get_stylesheet_uri(),
			array( self::HANDLE_THEME ),
			$this->asset_version('style.css', ERFANSANAT_PRO_VERSION)
		);

		if ($this->needs_slider()) {
			wp_enqueue_style(
				self::HANDLE_SWIPER_CSS,
				$this->asset_uri('assets/vendor/swiper/swiper-bundle.min.css'),
				array(),
				$this->asset_version('assets/vendor/swiper/swiper-bundle.min.css')
			);

			wp_enqueue_script(
				self::HANDLE_SWIPER_JS,
				$this->asset_uri('assets/vendor/swiper/swiper-bundle.min.js'),
				array(),
				$this->asset_version('assets/vendor/swiper/swiper-bundle.min.js'),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		wp_enqueue_script(
			self::HANDLE_THEME_JS,
			$this->asset_uri('assets/js/theme.js'),
			$this->needs_slider() ? array( self::HANDLE_SWIPER_JS ) : array(),
			$this->asset_version('assets/js/theme.js'),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(self::HANDLE_THEME_JS, 'erfansanatPublic', $this->public_config());
		if (is_front_page()) {
			wp_enqueue_script('erfansanat-reference', $this->asset_uri('assets/js/reference.js'), array(self::HANDLE_THEME_JS), $this->asset_version('assets/js/reference.js'), array('in_footer' => true, 'strategy' => 'defer'));
		}
	}

	/**
	 * Admin field UI assets, loaded only on the screens that render our fields.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_admin( string $hook_suffix ): void {
		if (! $this->is_field_screen($hook_suffix)) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			self::HANDLE_ADMIN_CSS,
			$this->asset_uri('assets/css/admin.css'),
			array(),
			$this->asset_version('assets/css/admin.css')
		);

		wp_enqueue_script(
			self::HANDLE_ADMIN_JS,
			$this->asset_uri('assets/js/admin.js'),
			array( 'media-editor' ),
			$this->asset_version('assets/js/admin.js'),
			true
		);

		wp_localize_script(self::HANDLE_ADMIN_JS, 'erfansanatAdmin', $this->admin_config());
	}

	/**
	 * Is the current admin screen one of our meta box screens?
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	private function is_field_screen( string $hook_suffix ): bool {
		if (in_array($hook_suffix, array( 'post.php', 'post-new.php' ), true)) {
			$screen    = function_exists('get_current_screen') ? get_current_screen() : null;
			$post_type = $screen instanceof \WP_Screen ? (string) $screen->post_type : '';

			if ('' === $post_type && isset($_GET['post_type'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen detection only.
				$post_type = sanitize_key(wp_unslash($_GET['post_type'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}

			/**
			 * Filters the post types that load the native field UI assets.
			 *
			 * @param array<int, string> $post_types Post type slugs.
			 */
			$post_types = (array) apply_filters('erfansanat_pro/assets/admin_post_types', Keys::shared_post_types());

			return in_array($post_type, $post_types, true);
		}

		if (in_array($hook_suffix, array( 'edit-tags.php', 'term.php' ), true)) {
			$screen   = function_exists('get_current_screen') ? get_current_screen() : null;
			$taxonomy = $screen instanceof \WP_Screen ? (string) $screen->taxonomy : '';

			if ('' === $taxonomy && isset($_GET['taxonomy'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen detection only.
				$taxonomy = sanitize_key(wp_unslash($_GET['taxonomy'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}

			/**
			 * Filters the taxonomies that load the native field UI assets.
			 *
			 * @param array<int, string> $taxonomies Taxonomy slugs.
			 */
			$taxonomies = (array) apply_filters('erfansanat_pro/assets/admin_taxonomies', Keys::shared_taxonomies());

			return in_array($taxonomy, $taxonomies, true);
		}

		return false;
	}

	/**
	 * Determine whether the current view renders a Swiper slider.
	 */
	private function needs_slider(): bool {
		$needs = is_singular('projects');

		/**
		 * Filters whether Swiper should be enqueued for the current request.
		 *
		 * @param bool $needs Whether a slider is expected on this view.
		 */
		return (bool) apply_filters('erfansanat_pro/assets/needs_slider', $needs);
	}

	/**
	 * Data passed to the frontend script.
	 *
	 * @return array<string, mixed>
	 */
	private function public_config(): array {
		$view_ping = null;

		if (is_singular()) {
			$post = get_queried_object();

			if ($post instanceof \WP_Post) {
				$view_ping = array(
					'id'   => (int) $post->ID,
					'type' => 'post',
				);
			}
		} elseif (is_tax() || is_category() || is_tag()) {
			$term = get_queried_object();

			if ($term instanceof \WP_Term) {
				$view_ping = array(
					'id'   => (int) $term->term_id,
					'type' => 'term',
				);
			}
		}

		return array(
			'ajaxUrl'  => admin_url('admin-ajax.php'),
			'homeUrl'  => home_url('/'),
			'nonce'    => wp_create_nonce('erfansanat_public'),
			'isRtl'    => is_rtl(),
			'viewPing' => $view_ping,
			'strings'  => array(
				'historyStep' => __('گام %1$s از %2$s (سال %3$s)', 'erfansanat-pro'),
				'menuOpen'  => __('باز کردن منو', 'erfansanat-pro'),
				'menuClose' => __('بستن منو', 'erfansanat-pro'),
			),
		);
	}

	/**
	 * Data passed to the admin field script.
	 *
	 * @return array<string, mixed>
	 */
	private function admin_config(): array {
		return array(
			'ajaxUrl'  => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('erfansanat_admin'),
			'fonts'    => array(
				'persianDigits' => true,
			),
			'strings'  => array(
				'selectImage'   => __('انتخاب تصویر', 'erfansanat-pro'),
				'selectImages'  => __('انتخاب تصاویر', 'erfansanat-pro'),
				'selectFile'    => __('انتخاب فایل', 'erfansanat-pro'),
				'remove'        => __('حذف', 'erfansanat-pro'),
				'addRow'        => __('افزودن ردیف', 'erfansanat-pro'),
				'removeRow'     => __('حذف ردیف', 'erfansanat-pro'),
				'confirmRemove' => __('آیا از حذف این ردیف مطمئن هستید؟', 'erfansanat-pro'),
				'searching'     => __('در حال جستجو…', 'erfansanat-pro'),
				'noResults'     => __('موردی یافت نشد.', 'erfansanat-pro'),
				'rowLabel'      => __('ردیف', 'erfansanat-pro'),
			),
		);
	}

	/**
	 * Build a theme asset URL.
	 *
	 * @param string $relative_path Path relative to the theme root.
	 */
	private function asset_uri( string $relative_path ): string {
		return ERFANSANAT_PRO_URI . ltrim($relative_path, '/');
	}

	/**
	 * Cache busting version for an asset: file mtime when available.
	 *
	 * @param string $relative_path Path relative to the theme root.
	 * @param string $fallback      Version string used when the file is missing.
	 */
	private function asset_version( string $relative_path, string $fallback = ERFANSANAT_PRO_VERSION ): string {
		$path = ERFANSANAT_PRO_DIR . ltrim($relative_path, '/');

		if (is_readable($path)) {
			$mtime = filemtime($path);

			if (false !== $mtime) {
				return (string) $mtime;
			}
		}

		return $fallback;
	}
}
