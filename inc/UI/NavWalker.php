<?php
/**
 * Navigation walker.
 *
 * Produces the markup the theme's JS and CSS expect: BEM classes, ARIA
 * attributes, a caret button for sub-menus and support for a mega panel
 * (alternate menus rendered from the theme's own templates).
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\UI;

use Walker_Nav_Menu;

defined( 'ABSPATH' ) || exit;

/**
 * Classic walker with modern, accessible markup.
 */
final class NavWalker extends Walker_Nav_Menu {

	/**
	 * Menu depth currently being rendered.
	 */
	private int $current_depth = 0;

	/**
	 * Open a sub-menu level.
	 *
	 * @param string   $output Accumulated markup.
	 * @param int      $depth  Depth of the new level.
	 * @param stdClass $args   Walker arguments.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ): void {
		$this->current_depth = $depth;

		$indent = str_repeat( "\t", $depth );
		$class  = 0 === $depth ? 'nav__panel' : 'nav__panel nav__panel--sub';

		$output .= "\n{$indent}<div class=\"" . esc_attr( $class ) . "\">\n";
		$output .= "{$indent}\t<ul class=\"nav__sublist\">\n";
	}

	/**
	 * Close a sub-menu level.
	 *
	 * @param string   $output Accumulated markup.
	 * @param int      $depth  Depth being closed.
	 * @param stdClass $args   Walker arguments.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ): void {
		$indent = str_repeat( "\t", $depth );

		$output .= "{$indent}\t</ul>\n";
		$output .= "{$indent}</div>\n";
	}

	/**
	 * Render a single menu item.
	 *
	 * @param string   $output Accumulated markup.
	 * @param WP_Post  $item   Menu item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Walker arguments.
	 * @param int      $id     Item ID.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;

		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$is_current   = in_array( 'current-menu-item', $classes, true ) || in_array( 'current-menu-ancestor', $classes, true );

		$classes[] = 0 === $depth ? 'nav__item' : 'nav__item nav__item--sub';

		if ( $has_children ) {
			$classes[] = 'nav__item--has-children';
		}

		if ( $is_current ) {
			$classes[] = 'is-active';
		}

		$class_attr = implode( ' ', array_unique( array_filter( array_map( 'sanitize_html_class', $classes ) ) ) );

		$output .= sprintf( '<li class="%s"%s>', esc_attr( $class_attr ), $has_children ? ' data-has-children' : '' );

		$link_class = 0 === $depth ? 'nav__link' : 'nav__link nav__link--sub';
		$url        = esc_url( $item->url ?: '#' );
		$title      = apply_filters( 'the_title', $item->title, $item->ID );
		$target     = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel        = ! empty( $item->xfn ) ? ' rel="' . esc_attr( $item->xfn ) . '"' : '';
		$current    = $is_current ? ' aria-current="page"' : '';

		$output .= sprintf(
			'<a class="%s" href="%s"%s%s%s>%s</a>',
			esc_attr( $link_class ),
			$url,
			$target,
			$rel,
			$current,
			esc_html( $title )
		);

		/* Disclosure button: keyboard users can open sub-menus without hovering. */
		if ( $has_children && $depth < 2 ) {
			$panel_id = 'submenu-' . (int) $item->ID;

			$output .= sprintf(
				'<button type="button" class="nav__disclosure icon-btn icon-btn--plain icon-btn--sm" data-submenu-toggle aria-expanded="false" aria-controls="%s"><span class="screen-reader-text">%s</span>%s</button>',
				esc_attr( $panel_id ),
				esc_html__( 'باز کردن زیرمنو', 'erfansanat' ),
				erfan_icon( 'chevron-down', array( 'size' => 16, 'class' => 'nav__caret' ) )
			);
		}
	}

	/**
	 * Close a menu item.
	 *
	 * @param string   $output Accumulated markup.
	 * @param WP_Post  $item   Menu item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Walker arguments.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ): void {
		$output .= "</li>\n";
	}
}
