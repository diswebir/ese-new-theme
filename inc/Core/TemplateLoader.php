<?php
/**
 * Template loader.
 *
 * The theme keeps the classic hierarchy at the theme root (`single-projects.php`,
 * `archive-projects.php`, `front-page.php`, …) exactly as the brief requires, and
 * additionally allows the same templates to live in `templates/` so a child theme
 * can override them without file-name collisions.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves which PHP file renders the current request.
 */
final class TemplateLoader implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );

		/* Classic page templates live in `page-templates/`. */
		add_filter( 'theme_page_templates', array( $this, 'page_templates' ) );
	}

	/**
	 * Prefer a `templates/` copy when one exists for the resolved file.
	 *
	 * @param string $template Absolute path chosen by WordPress.
	 */
	public function template_include( string $template ): string {
		$stylesheet = trailingslashit( get_stylesheet_directory() );
		$root       = trailingslashit( get_template_directory() );

		$relative = '';

		if ( 0 === strpos( $template, $stylesheet ) ) {
			$relative = substr( $template, strlen( $stylesheet ) );
		} elseif ( 0 === strpos( $template, $root ) ) {
			$relative = substr( $template, strlen( $root ) );
		}

		if ( '' === $relative ) {
			return $template;
		}

		$candidates = array(
			$stylesheet . 'templates/' . $relative,
			$root . 'templates/' . $relative,
		);

		/**
		 * Filters the candidate override paths.
		 *
		 * @param string[] $candidates Absolute paths.
		 * @param string   $relative   Theme-relative template name.
		 */
		foreach ( (array) apply_filters( 'erfan_sanat/template_candidates', $candidates, $relative ) as $candidate ) {
			if ( is_readable( (string) $candidate ) ) {
				return (string) $candidate;
			}
		}

		return $template;
	}

	/**
	 * Register the theme's classic page templates.
	 *
	 * @param array<string, string> $templates Page templates.
	 * @return array<string, string>
	 */
	public function page_templates( array $templates ): array {
		$templates['page-templates/landing.php']    = __( 'صفحهٔ فرود (بدون هدر و فوتر سایت)', 'erfansanat' );
		$templates['page-templates/full-width.php'] = __( 'تمام‌عرض (بدون نوار کناری)', 'erfansanat' );

		return $templates;
	}
}
