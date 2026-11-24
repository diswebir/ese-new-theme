<?php
/**
 * Single Product Custom Reviews Template Part.
 *
 * Replaces unstyled default comments with a bespoke 2-column reviews interface
 * matching the Erfan Sanat design system.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

// Fetch WooCommerce rating data
$ratingCount   = $product ? $product->get_rating_count() : 0;
$averageRating = $product ? (float) $product->get_average_rating() : 0.0;
$hasRatings    = $ratingCount > 0 && $averageRating > 0;

$ratingDisplay   = $hasRatings ? number_format($averageRating, 1) : '-';
$ratingDisplayFa = ($hasRatings && function_exists('es_fa_num')) ? es_fa_num($ratingDisplay) : ($hasRatings ? $ratingDisplay : '-');
$reviewsCountDisplayFa = function_exists('es_fa_num') ? es_fa_num($ratingCount) : (string) $ratingCount;

// Fetch approved comments
$comments = get_comments([
    'post_id' => $productId,
    'status'  => 'approve',
    'type'    => 'review',
]);

// If WooCommerce reviews are empty, check all approved comments
if (empty($comments)) {
    $comments = get_comments([
        'post_id' => $productId,
        'status'  => 'approve',
    ]);
}
?>

<div class="grid items-start gap-8 lg:grid-cols-12">
    <!-- Right Column: Rating Summary & Reviews List -->
    <div class="space-y-5 lg:col-span-7">
        <!-- Rating Header Card -->
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 sm:px-5">
            <div class="flex items-center gap-3.5">
                <div class="grid h-13 w-13 place-items-center rounded-2xl bg-emerald-700 text-lg font-black text-white tabular-nums">
                    <?php echo esc_html($ratingDisplayFa); ?>
                </div>
                <div>
                    <div class="flex items-center gap-1" aria-label="<?php echo $hasRatings ? ('میانگین امتیاز ' . esc_attr($ratingDisplayFa) . ' از ۵') : 'بدون امتیاز ثبت‌شده'; ?>">
                        <?php
                        $roundedScore = $hasRatings ? (int) round($averageRating) : 0;
                        for ($s = 1; $s <= 5; $s++) :
                            $filled = ($s <= $roundedScore && $hasRatings);
                        ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $filled ? 'fill-amber-400 text-amber-400' : 'text-slate-200'; ?>" aria-hidden="true">
                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                            </svg>
                        <?php endfor; ?>
                    </div>
                    <div class="mt-1 text-xs font-bold text-slate-600">
                        <?php if ($hasRatings) : ?>
                            میانگین امتیاز خریداران برای <?php the_title(); ?>
                        <?php else : ?>
                            هنوز امتیازی برای این محصول ثبت نشده است.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <span class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-extrabold text-emerald-800 tabular-nums">
                <?php echo esc_html($reviewsCountDisplayFa . ' دیدگاه ثبت‌شده'); ?>
            </span>
        </div>

        <!-- Reviews List -->
        <div class="space-y-3.5">
            <?php if (!empty($comments)) : ?>
                <?php foreach ($comments as $comment) :
                    $commentRating = (int) get_comment_meta($comment->comment_ID, 'rating', true);
                    $commentOrg = get_comment_meta($comment->comment_ID, 'comment_org', true);
                    $commentDate = get_comment_date('Y/m/d', $comment);
                ?>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <div class="text-sm font-black text-slate-900"><?php echo esc_html($comment->comment_author); ?></div>
                                <div class="mt-0.5 text-[11px] font-bold text-emerald-700">
                                    <?php echo esc_html(!empty($commentOrg) ? $commentOrg : 'خریدار تأیید شده / پروژه شهری'); ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-0.5" aria-label="امتیاز <?php echo esc_attr($commentRating); ?> از ۵">
                                    <?php for ($star = 1; $star <= 5; $star++) : ?>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 <?php echo ($star <= $commentRating) ? 'fill-amber-400 text-amber-400' : 'text-slate-200'; ?>" aria-hidden="true">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                        </svg>
                                    <?php endfor; ?>
                                </div>
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10.5px] font-bold text-slate-500 tabular-nums">
                                    <?php echo esc_html($commentDate); ?>
                                </span>
                            </div>
                        </div>
                        <p class="mt-3 text-[13px] font-medium leading-7 text-slate-600">
                            <?php echo esc_html($comment->comment_content); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center shadow-2xs">
                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-900">هنوز دیدگاهی ثبت نشده است</h3>
                    <p class="mt-1 text-xs text-slate-500 leading-relaxed max-w-sm mx-auto">
                        هنوز دیدگاهی برای این کالا ثبت نشده است. اولین نفری باشید که تجربه خود را با سایر خریداران به اشتراک می‌گذارد.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Left Column: Review Submission Form -->
    <div class="lg:col-span-5">
        <?php if (comments_open($productId)) : ?>
            <form action="<?php echo esc_url(site_url('/wp-comments-post.php')); ?>" method="post" id="es-product-review-form" class="rounded-3xl border border-emerald-200/80 bg-emerald-50/35 p-5 sm:p-6">
                <input type="hidden" name="comment_post_ID" value="<?php echo esc_attr($productId); ?>" />
                <input type="hidden" name="comment_parent" value="0" />
                <?php wp_nonce_field('comment_nonce', '_wpnonce', false); ?>

                <div class="mb-4 border-b border-emerald-100/80 pb-3.5">
                    <h3 class="flex items-center gap-2 text-base font-black text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/></svg>
                        <span>ثبت نظر و امتیاز شما</span>
                    </h3>
                    <p class="mt-1 text-xs font-medium text-slate-500">
                        تجربه یا دیدگاه خود درباره این محصول را با سایر خریداران به اشتراک بگذارید
                    </p>
                </div>

                <!-- Star Rating Picker -->
                <div class="mb-4 rounded-2xl border border-emerald-200/70 bg-white p-3.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-slate-700">امتیاز شما:</span>
                        <span id="es-review-rating-label" class="font-extrabold text-amber-600 tabular-nums">۵ از ۵ ستاره (عالی و درجه یک)</span>
                    </div>
                    <input type="hidden" id="es-review-rating-input" name="rating" value="5" />
                    <div class="mt-2.5 flex items-center justify-center gap-2" role="radiogroup" aria-label="انتخاب تعداد ستاره از ۱ تا ۵">
                        <?php
                        $ratingLabels = [
                            1 => '۱ از ۵ ستاره (ضعیف)',
                            2 => '۲ از ۵ ستاره (متوسط)',
                            3 => '۳ از ۵ ستاره (خوب)',
                            4 => '۴ از ۵ ستاره (خیلی خوب)',
                            5 => '۵ از ۵ ستاره (عالی و درجه یک)',
                        ];
                        for ($r = 1; $r <= 5; $r++) :
                            $rFa = function_exists('es_fa_num') ? es_fa_num($r) : (string) $r;
                        ?>
                            <button type="button" class="group/star flex flex-col items-center gap-1 rounded-xl border border-amber-300 bg-amber-50/60 px-2.5 py-2 transition-all hover:border-amber-300 hover:bg-amber-50/60 cursor-pointer es-review-star-btn" data-star-value="<?php echo $r; ?>" data-star-label="<?php echo esc_attr($ratingLabels[$r]); ?>" aria-label="<?php echo esc_attr($ratingLabels[$r]); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 transition-transform group-hover/star:scale-110 fill-amber-400 text-amber-400 es-star-icon" aria-hidden="true">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                                <span class="text-[10px] font-black text-slate-600 tabular-nums"><?php echo esc_html($rFa); ?></span>
                            </button>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="space-y-3">
                    <?php if (!is_user_logged_in()) : ?>
                        <div>
                            <label class="mb-1 block text-xs font-extrabold text-slate-700" for="author">نام و نام خانوادگی *</label>
                            <input type="text" id="author" name="author" required placeholder="مثلاً: مهندس رضا محمدی" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-extrabold text-slate-700" for="email">ایمیل یا شماره تماس *</label>
                            <input type="text" id="email" name="email" required placeholder="برای پیگیری دیدگاه و پاسخ کارشناسان" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none" />
                        </div>
                    <?php endif; ?>

                    <div>
                        <label class="mb-1 block text-xs font-extrabold text-slate-700" for="comment_org">مجموعه یا شهر (اختیاری)</label>
                        <input type="text" id="comment_org" name="comment_org" placeholder="مثلاً: شهرداری اصفهان / پیمانکار پروژه" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-extrabold text-slate-700" for="comment">متن دیدگاه شما *</label>
                        <textarea id="comment" name="comment" rows="3" required placeholder="نظر خود را درباره کیفیت، نوردهی یا تجربه خرید این محصول بنویسید..." class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-xs leading-6 font-semibold text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none"></textarea>
                    </div>

                    <button type="submit" class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-xs sm:text-sm font-black text-white shadow-md transition-all duration-300 hover:from-emerald-800 hover:via-emerald-700 hover:to-emerald-800 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 shrink-0 transition-transform duration-300 group-hover:scale-110" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>ثبت نظر و امتیاز</span>
                    </button>
                </div>
            </form>
        <?php else : ?>
            <div class="rounded-3xl border border-slate-200 bg-slate-50/70 p-6 text-center">
                <p class="text-xs font-extrabold text-slate-600">ارسال دیدگاه برای این کالا در حال حاضر بسته شده است.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
