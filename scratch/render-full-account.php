<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

wp_set_current_user(7);

ob_start();
get_header();
?>
<main id="primary" class="site-main min-h-screen pt-28 lg:pt-34 pb-16 bg-slate-50/60">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <?php
        echo do_shortcode('[woocommerce_my_account]');
        ?>
    </div>
</main>
<?php
get_footer();
$html = ob_get_clean();

file_put_contents(__DIR__ . '/account-rendered-full.html', $html);
echo "Full HTML saved. Size: " . strlen($html) . " bytes\n";
