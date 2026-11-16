<?php
/**
 * Sanirma theme bootstrap.
 *
 * @package Sanirma
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

define( 'SANIRMA_VERSION', '6.3.0' );
define( 'SANIRMA_DIR', get_template_directory() );
define( 'SANIRMA_URI', get_template_directory_uri() );

require_once SANIRMA_DIR . '/inc/icons.php';
require_once SANIRMA_DIR . '/inc/options-schema.php';
require_once SANIRMA_DIR . '/inc/options.php';
require_once SANIRMA_DIR . '/inc/fonts.php';
require_once SANIRMA_DIR . '/inc/setup.php';
require_once SANIRMA_DIR . '/inc/enqueue.php';
require_once SANIRMA_DIR . '/inc/color.php';
require_once SANIRMA_DIR . '/inc/dynamic-css.php';
require_once SANIRMA_DIR . '/inc/post-types.php';
require_once SANIRMA_DIR . '/inc/metaboxes.php';
require_once SANIRMA_DIR . '/inc/template-helpers.php';
require_once SANIRMA_DIR . '/inc/sales-team.php';
require_once SANIRMA_DIR . '/inc/nav-walker.php';
require_once SANIRMA_DIR . '/inc/forms.php';
require_once SANIRMA_DIR . '/inc/form-builder.php';
require_once SANIRMA_DIR . '/inc/cart.php';
require_once SANIRMA_DIR . '/inc/demo-content.php';
require_once SANIRMA_DIR . '/inc/seo.php';
require_once SANIRMA_DIR . '/inc/performance.php';
require_once SANIRMA_DIR . '/inc/analytics.php';
require_once SANIRMA_DIR . '/inc/woocommerce.php';

/*
 * Phase C (v6.0.0): WC-backed 4-step checkout.
 * Both files load unconditionally (soft dependency) and gate every
 * WC-specific call behind sanirma_wc_active().
 */
require_once SANIRMA_DIR . '/inc/wc-cart-adapter.php';
require_once SANIRMA_DIR . '/inc/wc-checkout-ajax.php';

if ( is_admin() ) {
        require_once SANIRMA_DIR . '/inc/admin/fields.php';
        require_once SANIRMA_DIR . '/inc/admin/dashboard.php';
        require_once SANIRMA_DIR . '/inc/admin/tools.php';
        require_once SANIRMA_DIR . '/inc/seo-metabox.php';
        require_once SANIRMA_DIR . '/inc/admin/seo-audit.php';
        require_once SANIRMA_DIR . '/inc/admin/leads.php';
}
