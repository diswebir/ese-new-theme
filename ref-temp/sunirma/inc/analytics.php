<?php
/**
 * Analytics: GA4 and Google Tag Manager, injected only when an ID is set.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * GA4 + GTM head snippets.
 *
 * @return void
 */
function sanirma_analytics_head() {
	if ( is_admin() || is_user_logged_in() && current_user_can( 'manage_options' ) ) {
		/* Never track logged-in administrators. */
		return;
	}

	$gtm = trim( (string) sanirma_opt( 'seo_gtm' ) );
	if ( $gtm && preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm ) ) {
		?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $gtm ); ?>');</script>
		<?php
	}

	$ga = trim( (string) sanirma_opt( 'seo_ga' ) );
	if ( $ga && preg_match( '/^(G|UA|AW)-[A-Z0-9\-]+$/i', $ga ) ) {
		?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga ); ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo esc_js( $ga ); ?>',{anonymize_ip:true});</script>
		<?php
	}
}
add_action( 'wp_head', 'sanirma_analytics_head', 4 );

/**
 * GTM noscript fallback right after <body>.
 *
 * @return void
 */
function sanirma_analytics_body() {
	$gtm = trim( (string) sanirma_opt( 'seo_gtm' ) );
	if ( ! $gtm || ! preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm ) ) {
		return;
	}
	printf(
		'<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
		esc_attr( $gtm )
	);
}
add_action( 'wp_body_open', 'sanirma_analytics_body' );

/**
 * Push a conversion event to the data layer when a lead form succeeds.
 *
 * @return void
 */
function sanirma_analytics_events() {
	if ( ! sanirma_opt( 'seo_ga' ) && ! sanirma_opt( 'seo_gtm' ) ) {
		return;
	}
	?>
	<script>
		document.addEventListener('sanirma:lead', function (e) {
			var detail = (e && e.detail) || {};
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ event: 'generate_lead', form_type: detail.type || 'contact' });
			if (typeof window.gtag === 'function') {
				window.gtag('event', 'generate_lead', { form_type: detail.type || 'contact' });
			}
		});
	</script>
	<?php
}
add_action( 'wp_footer', 'sanirma_analytics_events', 98 );
