<?php
/**
 * Default page — mirror skin when a matching fragment exists.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Storefront::printCurrent()) {
    get_footer();
    return;
}
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)] sm:p-10'); ?>>
                <header class="mb-6">
                    <?php
                    $title = get_the_title();
                    $map   = [
                        'contact'     => 'pages.contact_title',
                        'about'       => 'pages.about_title',
                        'services'    => 'pages.services_title',
                        'faq'         => 'pages.faq_title',
                        'licenses'    => 'pages.licenses_title',
                        'recruitment' => 'pages.recruitment_title',
                        'account'     => 'pages.account_title',
                        'refund'      => 'pages.refund_title',
                    ];
                    foreach ($map as $slug => $key) {
                        if (!is_page($slug)) {
                            continue;
                        }
                        $override = esp_string($key);
                        if ($override !== '') {
                            $title = $override;
                        }
                    }
                    echo '<h1 class="text-3xl font-black tracking-tight text-slate-900 lg:text-[2.6rem]">' . esc_html($title) . '</h1>';
                    $intros = [
                        'about'    => 'pages.about_intro',
                        'services' => 'pages.services_intro',
                        'faq'      => 'pages.faq_intro',
                        'account'  => 'pages.account_intro',
                        'refund'   => 'pages.refund_intro',
                    ];
                    foreach ($intros as $slug => $key) {
                        if (!is_page($slug)) {
                            continue;
                        }
                        $intro = esp_string($key);
                        if ($intro !== '') {
                            echo '<p class="mt-3 text-slate-600">' . esc_html($intro) . '</p>';
                        }
                    }
                    ?>
                </header>
                <div class="esp-entry__content space-y-4 leading-8 text-slate-600">
                    <?php
                    the_content();
                    esp_link_pages();
                    ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
