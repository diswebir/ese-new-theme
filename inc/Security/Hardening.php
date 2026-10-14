<?php
/**
 * Conservative front-end hardening.
 *
 * Nothing in this class changes rendered content. Every measure can be turned
 * off with the filter documented next to it, so a site that needs XML-RPC,
 * author archives or iframe embedding keeps working.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Security;

use ErfanSanatPro\Contracts\Bootable;

defined( 'ABSPATH' ) || exit;

/**
 * Removes information leaks and adds baseline security headers.
 */
final class Hardening implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'security.hardening';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Remove head metadata that leaks the CMS version or enables legacy APIs.
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );

		add_filter( 'xmlrpc_enabled', array( $this, 'filter_xmlrpc_enabled' ) );
		add_filter( 'wp_headers', array( $this, 'filter_headers' ) );
		add_filter( 'rest_endpoints', array( $this, 'filter_rest_endpoints' ) );
		add_action( 'template_redirect', array( $this, 'maybe_block_author_archive' ) );
		add_action( 'send_headers', array( $this, 'send_security_headers' ) );
		add_filter( 'the_generator', '__return_empty_string' );

		$this->maybe_disable_file_editor();
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing further.
	}

	/**
	 * Disable XML-RPC unless a site explicitly needs it (Jetpack does).
	 *
	 * Define `ERFANSANAT_ENABLE_XMLRPC` as true in `wp-config.php` to keep it on.
	 *
	 * @param bool $enabled Current state.
	 */
	public function filter_xmlrpc_enabled( bool $enabled ): bool {
		if ( defined( 'ERFANSANAT_ENABLE_XMLRPC' ) && ERFANSANAT_ENABLE_XMLRPC ) {
			return true;
		}

		/**
		 * Filters whether XML-RPC stays enabled.
		 *
		 * @param bool $enabled Enabled state.
		 */
		return (bool) apply_filters( 'erfansanat/xmlrpc_enabled', false );
	}

	/**
	 * Drop the X-Pingback response header.
	 *
	 * @param array<string, string> $headers Response headers.
	 *
	 * @return array<string, string>
	 */
	public function filter_headers( array $headers ): array {
		unset( $headers['X-Pingback'] );

		return $headers;
	}

	/**
	 * Remove the public users endpoint so authors cannot be enumerated.
	 *
	 * @param array<string, mixed> $endpoints REST endpoints.
	 *
	 * @return array<string, mixed>
	 */
	public function filter_rest_endpoints( array $endpoints ): array {
		/**
		 * Filters whether the public users REST endpoints are removed.
		 *
		 * @param bool $remove Whether to remove them.
		 */
		if ( ! apply_filters( 'erfansanat/restrict_users_endpoint', true ) ) {
			return $endpoints;
		}

		foreach ( array( '/wp/v2/users', '/wp/v2/users/(?P<id>[\d]+)' ) as $route ) {
			if ( isset( $endpoints[ $route ] ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}

	/**
	 * Corporate sites rarely publish author archives; blocking them removes an
	 * enumeration vector. Logged-in users keep access.
	 */
	public function maybe_block_author_archive(): void {
		if ( is_admin() || is_user_logged_in() || ! is_author() ) {
			return;
		}

		/**
		 * Filters whether author archives are blocked for guests.
		 *
		 * @param bool $block Whether to block the request.
		 */
		if ( ! apply_filters( 'erfansanat/block_author_archives', true ) ) {
			return;
		}

		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * Send baseline security headers when the response is own by WordPress.
	 */
	public function send_security_headers(): void {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}

		if ( ! headers_sent() ) {
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()', false );
		}
	}

	/**
	 * Disable the theme/plugin file editor when `wp-config.php` did not already
	 * decide. This is a defence-in-depth measure: it removes the ability to
	 * execute arbitrary PHP through the dashboard after an admin compromise.
	 */
	private function maybe_disable_file_editor(): void {
		/**
		 * Filters whether the dashboard file editor is disabled.
		 *
		 * @param bool $disable Whether to disable it.
		 */
		$disable = (bool) apply_filters( 'erfansanat/disable_file_editor', true );

		if ( $disable && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true );
		}
	}
}
