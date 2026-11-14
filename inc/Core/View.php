<?php
/**
 * Template (view) renderer.
 *
 * Keeps PHP templates out of class files while still letting classes stay in
 * charge of data. Views live in `templates/` and are overridable by a child
 * theme in the classic WordPress way.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Renders `templates/**\/*.php` files with an extracted context array.
 */
final class View {

	/**
	 * Render a view and echo the result.
	 *
	 * @param string               $template Relative template name, e.g. `parts/card-project`.
	 * @param array<string, mixed> $context  Data made available as local variables.
	 */
	public static function display( string $template, array $context = array() ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Views escape their own output.
		echo self::render( $template, $context );
	}

	/**
	 * Render a view and return the markup.
	 *
	 * @param string               $template Relative template name.
	 * @param array<string, mixed> $context  Data made available as local variables.
	 */
	public static function render( string $template, array $context = array() ): string {
		$file = self::locate( $template );

		if ( '' === $file ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				return sprintf( '<!-- ErfanSanat: view "%s" not found -->', esc_html( $template ) );
			}

			return '';
		}

		/**
		 * Filters the context passed to a view before it is rendered.
		 *
		 * @param array<string, mixed> $context  View context.
		 * @param string               $template Template name.
		 */
		$context = (array) apply_filters( 'erfan_view_context', $context, $template );

		$level = ob_get_level();

		ob_start();

		try {
			/*
			 * The closure keeps the extracted variables out of the global
			 * scope, so a template can never leak `$file` or `$context` into
			 * the calling code.
			 */
			( static function () use ( $file, $context ): void {
				// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Deliberate, documented view layer.
				extract( $context, EXTR_SKIP );

				include $file;
			} )();
		} catch ( \Throwable $exception ) {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				throw $exception;
			}

			error_log( sprintf( '[erfansanat] View "%s" failed: %s', $template, $exception->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		return (string) ob_get_clean();
	}

	/**
	 * Resolve a template name to an absolute file path.
	 *
	 * Lookup order (first hit wins):
	 *  1. child theme `templates/<name>`
	 *  2. parent theme `templates/<name>`
	 *  3. child theme `<name>`
	 *  4. parent theme `<name>`
	 *
	 * @param string $template Relative template name, `.php` optional.
	 */
	public static function locate( string $template ): string {
		$template = self::normalise( $template );

		if ( '' === $template ) {
			return '';
		}

		$relative = str_ends_with( $template, '.php' ) ? $template : $template . '.php';

		$candidates = array(
			trailingslashit( get_stylesheet_directory() ) . 'templates/' . $relative,
			trailingslashit( get_template_directory() ) . 'templates/' . $relative,
			trailingslashit( get_stylesheet_directory() ) . $relative,
			trailingslashit( get_template_directory() ) . $relative,
		);

		/**
		 * Filters the list of candidate paths for a view.
		 *
		 * @param string[] $candidates Absolute paths, in priority order.
		 * @param string   $template   Template name.
		 */
		$candidates = (array) apply_filters( 'erfan_view_candidates', $candidates, $template );

		foreach ( $candidates as $candidate ) {
			if ( is_string( $candidate ) && is_readable( $candidate ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Whether a view exists.
	 *
	 * @param string $template Relative template name.
	 */
	public static function exists( string $template ): bool {
		return '' !== self::locate( $template );
	}

	/**
	 * Sanitise a template name against directory traversal and odd characters.
	 *
	 * @param string $template Raw template name.
	 */
	private static function normalise( string $template ): string {
		$template = str_replace( '\\', '/', trim( $template ) );
		$template = preg_replace( '#[^A-Za-z0-9_\-/\.]#', '', $template );

		if ( ! is_string( $template ) || '' === $template ) {
			return '';
		}

		$segments = array_filter(
			explode( '/', $template ),
			static function ( string $segment ): bool {
				return '' !== $segment && '..' !== $segment && '.' !== $segment;
			}
		);

		return implode( '/', $segments );
	}
}
