<?php
/**
 * Theme service map.
 *
 * The single place where the feature set of the theme is declared. Order is
 * intentional: infrastructure first, then content registration, then the
 * presentation layers that depend on them.
 *
 * Each value is either a `class-string` implementing
 * `ErfanSanatPro\Contracts\Bootable`, or a factory closure receiving the
 * service container. Filter with `erfansanat/services` to add or replace
 * services from a child theme or a site plugin.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Compatibility\JetEngine;
use ErfanSanatPro\Compatibility\WooCommerce;
use ErfanSanatPro\Filters\Projects_Filter;
use ErfanSanatPro\Hreflang\Alternate_Links;
use ErfanSanatPro\Meta\Meta_Boxes;
use ErfanSanatPro\Meta\Save_Handler;
use ErfanSanatPro\Meta\Term_Fields;
use ErfanSanatPro\PostTypes\Projects;
use ErfanSanatPro\Security\Hardening;
use ErfanSanatPro\Security\Sanitizer;
use ErfanSanatPro\Setup\Assets;
use ErfanSanatPro\Setup\Customizer;
use ErfanSanatPro\Setup\Image_Sizes;
use ErfanSanatPro\Setup\Performance;
use ErfanSanatPro\Setup\Theme_Support;
use ErfanSanatPro\Support\Ajax;
use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Views\Counter;

defined( 'ABSPATH' ) || exit;

return array(
	/* Infrastructure -------------------------------------------------- */
	'setup.theme-support'      => Theme_Support::class,
	'setup.assets'             => Assets::class,
	'setup.image-sizes'        => Image_Sizes::class,
	'setup.performance'        => Performance::class,
	'setup.customizer'         => Customizer::class,

	/* Security -------------------------------------------------------- */
	'security.sanitizer'       => Sanitizer::class,
	'security.hardening'       => Hardening::class,

	/* Data layer ------------------------------------------------------ */
	'support.ajax'             => Ajax::class,
	'compat.jetengine'         => JetEngine::class,
	'compat.woocommerce'       => WooCommerce::class,
	'post-types.projects'      => Projects::class,
	'support.project-repository' => Project_Repository::class,

	/* Meta engine ----------------------------------------------------- */
	'meta.meta-boxes'          => Meta_Boxes::class,
	'meta.save-handler'        => Save_Handler::class,
	'meta.term-fields'         => Term_Fields::class,

	/* Integrations ---------------------------------------------------- */
	'views.counter'            => Counter::class,
	'hreflang.alternate-links' => Alternate_Links::class,

	/* Presentation ---------------------------------------------------- */
	'filters.projects'         => Projects_Filter::class,
);
