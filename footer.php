<?php
/** Shared light footer from the main reference. @package ErfanSanatPro */
defined('ABSPATH') || exit;
?>
</main>
<?php if (\ErfanSanat\Theme\Admin\Settings::get('show_footer')) { get_template_part('template-parts/reference/footer'); } ?>
<?php if (\ErfanSanat\Theme\Admin\Settings::get('show_back_top')) : ?><button type="button" class="es-to-top fixed bottom-5 end-5 z-30" data-es-to-top hidden><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_shell_footer_1')); ?> ↑</button><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
