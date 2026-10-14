<?php
/**
 * JetEngine coexistence guard.
 *
 * The theme registers the `projects` post type, its taxonomies and the whole
 * meta layer natively. During the migration window JetEngine may still be
 * active, and a duplicate `register_post_type()` call would silently override
 * rewrites, capabilities and the admin menu.
 *
 * This service makes ownership explicit and deterministic:
 *   - only one component registers a given post type / taxonomy,
 *   - the theme takes over automatically as soon as JetEngine stops doing it,
 *   - rewrite rules are flushed exactly once per ownership change.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Compatibility;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Detects JetEngine and arbitrates content registration.
 */
final class JetEngine implements Bootable {

	/**
	 * Option holding who currently owns the content registration.
	 */
	public const OPTION_OWNER = 'erfansanat_content_owner';

	/**
	 * Owner value when JetEngine registered the content types.
	 */
	public const OWNER_JET_ENGINE = 'jetengine';

	/**
	 * Owner value when the theme registered the content types.
	 */
	public const OWNER_THEME = 'theme';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'compat.jetengine';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Runs after every other registration callback on `init`.
		add_action( 'init', array( $this, 'sync_ownership' ), 99 );

		if ( self::is_active() ) {
			add_action( 'admin_notices', array( $this, 'print_migration_notice' ) );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Ownership is synchronised on `init`.
	}

	/**
	 * Whether JetEngine (or JetEngine's CPT module) is currently active.
	 */
	public static function is_active(): bool {
		return defined( 'JET_ENGINE_VERSION' )
			|| class_exists( '\Jet_Engine' )
			|| function_exists( 'jet_engine' );
	}

	/**
	 * Whether the content types have been registered by someone else before the
	 * theme had the chance to register them.
	 *
	 * Must be called on `init` priority > 10 (the theme registers at 11).
	 *
	 * @param string $post_type Post type slug.
	 */
	public static function is_registered_elsewhere( string $post_type ): bool {
		return post_type_exists( $post_type );
	}

	/**
	 * Whether the theme may register a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public static function may_register_taxonomy( string $taxonomy ): bool {
		return ! taxonomy_exists( $taxonomy );
	}

	/**
	 * Whether the theme should register its own meta boxes.
	 *
	 * When JetEngine still owns the content types, its own meta boxes are
	 * already rendering these keys; the theme stays out of the way until the
	 * plugin is deactivated.
	 */
	public static function theme_owns_meta_boxes(): bool {
		if ( ! self::is_active() ) {
			return true;
		}

		/**
		 * Filters whether the theme renders its own meta boxes while JetEngine
		 * is active.
		 *
		 * @param bool $owns Whether the theme owns the meta boxes.
		 */
		return (bool) apply_filters( 'erfansanat/theme_owns_meta_boxes', false );
	}

	/**
	 * Store the current owner and flush rewrite rules when it changes.
	 *
	 * Without this, permalinks of `projects` 404 for one request after
	 * JetEngine is deactivated (or reactivated) because the persisted rewrite
	 * rules no longer match the registered arguments.
	 */
	public function sync_ownership(): void {
		$owner    = self::is_registered_elsewhere( Schema::POST_TYPE_PROJECT ) && self::is_active() ? self::OWNER_JET_ENGINE : self::OWNER_THEME;
		$previous = (string) get_option( self::OPTION_OWNER, '' );

		if ( $previous === $owner ) {
			return;
		}

		update_option( self::OPTION_OWNER, $owner, false );
		flush_rewrite_rules( false );

		/**
		 * Fires when ownership of the theme content types changed.
		 *
		 * @param string $owner    New owner.
		 * @param string $previous Previous owner.
		 */
		do_action( 'erfansanat/content_owner_changed', $owner, $previous );
	}

	/**
	 * Tell the administrator exactly what still needs to be deactivated.
	 */
	public function print_migration_notice(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && ! in_array( $screen->base, array( 'dashboard', 'plugins', 'edit' ), true ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'عرفان صنعت پرو:', 'erfansanat-pro' ),
			esc_html__(
				'افزونه JetEngine فعال است. نوع محتوا «پروژه‌ها»، تاکسونومی‌ها و متاباکس‌ها در حال حاضر توسط JetEngine مدیریت می‌شوند و قالب به‌صورت خودکار کنار می‌رود تا داده‌ای دو بار رندر نشود. برای فعال شدن کامل لایه بومی قالب، پس از اطمینان از پشتیبان‌گیری، JetEngine را غیرفعال کنید؛ همه کلیدهای متا بدون تغییر باقی می‌مانند.',
				'erfansanat-pro'
			)
		);
	}
}
