<?php
/** Preserve WordPress menu filters and emit real submenu disclosure controls. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Views;
defined('ABSPATH') || exit;
final class MenuWalker extends \Walker_Nav_Menu {
	private array $panels = array();
	private string $prefix;
	public function __construct() {
		parent::__construct();
		$this->prefix = wp_unique_id('es-nav-');
	}
	public function start_el(&$output, $item, $depth = 0, $args = null, $current_object_id = 0) {
		$markup = '';
		parent::start_el($markup, $item, $depth, $args, $current_object_id);
		$output .= str_replace('id="menu-item-' . $item->ID . '"', 'id="' . esc_attr($this->prefix . 'item-' . $item->ID) . '"', $markup);
		if (in_array('menu-item-has-children', (array) $item->classes, true)) {
			$id = wp_unique_id('es-submenu-');
			$this->panels[$depth] = $id;
			/* translators: %s: menu item title. */
			$output .= '<button type="button" class="es-submenu-toggle" data-es-submenu-toggle aria-expanded="false" aria-controls="' . esc_attr($id) . '" aria-label="' . esc_attr(sprintf(__('زیرمنوی %s', 'erfansanat-pro'), wp_strip_all_tags($item->title))) . '">⌄</button>';
		}
	}
	public function start_lvl(&$output, $depth = 0, $args = null) {
		$markup = '';
		parent::start_lvl($markup, $depth, $args);
		$output .= preg_replace('/<ul\b/', '<ul id="' . esc_attr($this->panels[$depth] ?? wp_unique_id('es-submenu-')) . '"', $markup, 1);
	}
}
