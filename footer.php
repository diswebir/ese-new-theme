<?php
/**
 * The footer template for Erfan Sanat theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$esIsCanvas = function_exists('is_page_template') && is_page_template('elementor_canvas');
if (!$esIsCanvas && (!function_exists('es_elementor_do_location') || !es_elementor_do_location('footer'))) {
    get_template_part('template-parts/footer/site-footer');
}
?>
        </div><!-- /.relative.z-10 -->
    </div><!-- /#site-wrapper -->
</div><!-- /#root -->

<?php
get_template_part('template-parts/global/site-report-widget');
wp_footer();
?>
</body>
</html>
