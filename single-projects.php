<?php
/**
 * Single Project Template (CPT projects).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
    the_post();

    $projectId = get_the_ID();

    // Increment view counter: number2-viewc
    $currentViews = (int) get_post_meta($projectId, 'number2-viewc', true);
    update_post_meta($projectId, 'number2-viewc', $currentViews + 1);

    // Metadata
    $finishYear = get_post_meta($projectId, 'finish-pro-time', true);

    // Taxonomies
    $cityTerms = get_the_terms($projectId, 'city');
    $cityObj   = (!empty($cityTerms) && !is_wp_error($cityTerms)) ? $cityTerms[0] : null;

    $typeTerms = get_the_terms($projectId, 'project_type');
    $typeObj   = (!empty($typeTerms) && !is_wp_error($typeTerms)) ? $typeTerms[0] : null;

    // Collect gallery images
    $galleryUrls = [];
    $thumbId = get_post_thumbnail_id($projectId);
    if ($thumbId) {
        $galleryUrls[] = wp_get_attachment_image_url($thumbId, 'full');
    }

    $galleryKeys = ['second-image', 'three-image', 'foure-image', 'five-image', 'six-image'];
    foreach ($galleryKeys as $key) {
        $val = get_post_meta($projectId, $key, true);
        if (!empty($val)) {
            if (is_numeric($val)) {
                $url = wp_get_attachment_image_url((int) $val, 'full');
                if ($url) $galleryUrls[] = $url;
            } elseif (is_string($val) && filter_var($val, FILTER_VALIDATE_URL)) {
                $galleryUrls[] = $val;
            }
        }
    }

    if (empty($galleryUrls)) {
        $galleryUrls[] = es_asset('images/project-banner.jpg');
    }

    $mainImgUrl = $galleryUrls[0];

    // Used Products (mortabet_mahsole_2)
    $rawUsedProds = get_post_meta($projectId, 'mortabet_mahsole_2', true);
    $usedProdIds  = [];
    if (!empty($rawUsedProds)) {
        $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawUsedProds);
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (is_numeric($item)) {
                    $usedProdIds[] = (int) $item;
                } elseif (is_array($item) && isset($item['id'])) {
                    $usedProdIds[] = (int) $item['id'];
                }
            }
        }
    }
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner & Breadcrumbs -->
    <section class="relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-10 pt-28 lg:pb-12 lg:pt-34">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(900px 420px at 80% 0%, rgba(0,177,64,0.09), transparent 62%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-45"></div>
            <div class="absolute -left-24 top-10 h-64 w-64 rounded-full bg-emerald-200/40 blur-[100px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
            <!-- Breadcrumbs -->
            <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    صفحه اصلی
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">پروژه‌های نورپردازی شهری</a>
                </span>
                <?php if ($cityObj) : ?>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <a href="<?php echo esc_url(get_term_link($cityObj)); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700"><?php echo esc_html($cityObj->name); ?></a>
                    </span>
                <?php endif; ?>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php the_title(); ?></span>
                </span>
            </nav>

            <div class="pt-6">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <?php if ($cityObj) : ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-3.5 py-1 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            <span><?php echo esc_html($cityObj->name); ?></span>
                        </span>
                    <?php endif; ?>

                    <?php if ($typeObj) : ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1 text-[12px] font-extrabold text-slate-700 shadow-2xs">
                            <span><?php echo esc_html($typeObj->name); ?></span>
                        </span>
                    <?php endif; ?>

                    <?php if (!empty($finishYear)) : ?>
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-3.5 py-1 font-mono text-[11.5px] font-bold text-slate-500 shadow-2xs">
                            سال اجرا: <?php echo esc_html($finishYear); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.5rem] lg:text-[2.8rem]">
                    <?php the_title(); ?>
                </h1>
            </div>
        </div>
    </section>

    <!-- Section 2: Gallery & Project Overview -->
    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
        <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">

            <!-- Gallery (Col 7) -->
            <div class="space-y-4 lg:col-span-7">
                <div class="relative aspect-[16/10] w-full overflow-hidden rounded-3xl border border-slate-200/90 bg-slate-900 shadow-md">
                    <img id="es-proj-main-img" src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover transition-transform duration-500 hover:scale-105" />
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent pointer-events-none"></div>
                </div>

                <?php if (count($galleryUrls) > 1) : ?>
                    <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
                        <?php foreach ($galleryUrls as $idx => $gUrl) : ?>
                            <button type="button" class="relative aspect-square overflow-hidden rounded-xl border <?php echo ($idx === 0) ? 'border-emerald-500 border-2' : 'border-slate-200'; ?> bg-slate-900 cursor-pointer es-proj-thumb-btn" data-img-url="<?php echo esc_url($gUrl); ?>">
                                <img src="<?php echo esc_url($gUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover">
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const mainImg = document.getElementById('es-proj-main-img');
                        const btns = document.querySelectorAll('.es-proj-thumb-btn');
                        btns.forEach(btn => {
                            btn.addEventListener('click', function() {
                                btns.forEach(b => {
                                    b.classList.remove('border-emerald-500', 'border-2');
                                    b.classList.add('border-slate-200', 'border');
                                });
                                this.classList.remove('border-slate-200', 'border');
                                this.classList.add('border-emerald-500', 'border-2');
                                if (mainImg && this.dataset.imgUrl) {
                                    mainImg.src = this.dataset.imgUrl;
                                }
                            });
                        });
                    });
                    </script>
                <?php endif; ?>
            </div>

            <!-- Project Meta & Consultation Box (Col 5) -->
            <div class="space-y-6 lg:col-span-5">
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs space-y-5">
                    <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><rect width="18" height="18" x="3" y="3" rx="2"></rect><path d="m9 12 2 2 4-4"></path></svg>
                        <span>شناسنامه و مشخصات اجرایی پروژه</span>
                    </h2>

                    <div class="space-y-3.5 text-xs">
                        <?php if ($cityObj) : ?>
                            <div class="flex items-center justify-between border-b border-slate-50 pb-2.5">
                                <span class="font-bold text-slate-500">شهر / منطقه اجرا:</span>
                                <span class="font-extrabold text-slate-900"><?php echo esc_html($cityObj->name); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($typeObj) : ?>
                            <div class="flex items-center justify-between border-b border-slate-50 pb-2.5">
                                <span class="font-bold text-slate-500">نوع سازه و نورپردازی:</span>
                                <span class="font-extrabold text-slate-900"><?php echo esc_html($typeObj->name); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($finishYear)) : ?>
                            <div class="flex items-center justify-between border-b border-slate-50 pb-2.5">
                                <span class="font-bold text-slate-500">سال تحویل نهایی:</span>
                                <span class="font-mono font-extrabold text-slate-900"><?php echo esc_html($finishYear); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between border-b border-slate-50 pb-2.5">
                            <span class="font-bold text-slate-500">مجری و تولیدکننده:</span>
                            <span class="font-extrabold text-emerald-800">عرفان صنعت اصفهان (ESE)</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-500">میزان بازدید:</span>
                            <span class="font-mono text-slate-600"><?php echo (int) $currentViews; ?> مرتبه</span>
                        </div>
                    </div>

                    <!-- Consultation Link -->
                    <div class="pt-2">
                        <a href="tel:03191091011" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            <span>مشاوره و استعلام پروژه مشابه</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Section 3: Project Content & Details -->
    <section class="mx-auto max-w-6xl px-5 pb-14 lg:px-8">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs">
            <h2 class="text-xl font-black text-slate-900 mb-4">
                توضیحات و شرح فنی اجرای پروژه
            </h2>
            <div class="text-[14.5px] leading-9 text-slate-600 space-y-4">
                <?php
                $content = get_the_content();
                if (!empty(trim($content))) {
                    the_content();
                } else {
                    echo '<p>طراحی، مدلسازی سه‌بعدی، ساخت سازه و نصب تجهیزات الکترونیکی و نوری این پروژه توسط تیم مهندسی شرکت عرفان صنعت اصفهان با بالاترین استانداردهای ایمنی و پایداری در برابر شرایط محیطی به انجام رسیده است.</p>';
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Section 4: Used WooCommerce Products (mortabet_mahsole_2) -->
    <?php if (!empty($usedProdIds)) :
        $usedProdsQuery = new \WP_Query([
            'post_type'      => 'product',
            'post__in'       => $usedProdIds,
            'posts_per_page' => -1,
            'orderby'        => 'post__in',
        ]);

        if ($usedProdsQuery->have_posts()) :
    ?>
        <section id="used-products" class="mx-auto max-w-6xl scroll-mt-28 px-5 pb-14 lg:px-8">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">
                        محصولات و تجهیزات استفاده‌شده در این پروژه
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">تجهیزات تولیدی عرفان صنعت که در اجرای این پروژه به‌کار رفته‌اند</p>
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                while ($usedProdsQuery->have_posts()) :
                    $usedProdsQuery->the_post();
                    get_template_part('template-parts/cards/card-product');
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
    <?php
        endif;
    endif;
    ?>

    <!-- Section 5: Other Projects -->
    <?php
    $otherProjsQuery = new \WP_Query([
        'post_type'      => 'projects',
        'posts_per_page' => 3,
        'post__not_in'   => [$projectId],
        'post_status'    => 'publish',
    ]);

    if ($otherProjsQuery->have_posts()) :
    ?>
        <section class="border-t border-slate-200/80 bg-white py-14">
            <div class="mx-auto max-w-6xl px-5 lg:px-8">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">سایر پروژه‌های شاخص عرفان صنعت</h2>
                        <p class="mt-1 text-xs text-slate-500">کارنامه درخشان در بیش از ۱۰۰ شهر کشور</p>
                    </div>
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center gap-1.5 text-xs font-black text-emerald-700 hover:text-emerald-800">
                        <span>مشاهده همه پروژه‌ها</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </a>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    while ($otherProjsQuery->have_posts()) :
                        $otherProjsQuery->the_post();
                        get_template_part('template-parts/cards/card-project');
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php
endwhile;

get_footer();
