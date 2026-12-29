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

$productId    = get_the_ID();
$product      = function_exists('wc_get_product') ? wc_get_product($productId) : null;
$productTitle = get_the_title($productId);

// Fetch the newest approved product reviews (fallback to all approved comments for compatibility).
$reviewsLimit = 20;
$comments = get_comments([
    'post_id' => $productId,
    'status'  => 'approve',
    'type'    => 'review',
    'orderby' => 'comment_date_gmt',
    'order'   => 'DESC',
    'number'  => $reviewsLimit,
]);

if (empty($comments)) {
    $comments = get_comments([
        'post_id' => $productId,
        'status'  => 'approve',
        'orderby' => 'comment_date_gmt',
        'order'   => 'DESC',
        'number'  => $reviewsLimit,
    ]);
}

// Compute rated reviews accurately so visible counts & Schema.org JSON-LD stay 100% in sync
$ratedSum      = 0;
$ratedCountRaw = 0;
if (!empty($comments)) {
    foreach ($comments as $cItem) {
        $cRate = (int) get_comment_meta((int) $cItem->comment_ID, 'rating', true);
        if ($cRate >= 1 && $cRate <= 5) {
            $ratedSum += $cRate;
            $ratedCountRaw++;
        }
    }
}

$wcRatingCount = $product ? (int) $product->get_rating_count() : 0;
$wcAvgRating   = $product ? (float) $product->get_average_rating() : 0.0;

$ratingCount   = $wcRatingCount > 0 ? $wcRatingCount : $ratedCountRaw;
$averageRating = ($wcRatingCount > 0 && $wcAvgRating > 0)
    ? $wcAvgRating
    : ($ratedCountRaw > 0 ? ($ratedSum / $ratedCountRaw) : 0.0);
$hasRatings    = $ratingCount > 0 && $averageRating > 0;

// The list is capped, so the total comes from WooCommerce's stored review count when it is larger.
$wcReviewCount         = ($product && method_exists($product, 'get_review_count')) ? (int) $product->get_review_count() : 0;
$totalVisibleComments  = !empty($comments) ? max(count($comments), $wcReviewCount) : $ratingCount;
$ratingDisplay         = $hasRatings ? number_format($averageRating, 1) : '-';
$ratingDisplayFa       = ($hasRatings && function_exists('es_fa_num')) ? es_fa_num($ratingDisplay) : ($hasRatings ? $ratingDisplay : '-');
$reviewsCountDisplayFa = function_exists('es_fa_num') ? es_fa_num((string) max($ratingCount, $totalVisibleComments)) : (string) max($ratingCount, $totalVisibleComments);
?>

<section aria-labelledby="es-reviews-section-title" class="grid items-start gap-8 lg:grid-cols-12">
    <!-- Right Column: Rating Summary & Reviews List -->
    <div class="space-y-5 lg:col-span-7">
        <!-- Rating Header Card -->
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 sm:px-5">
            <div class="flex items-center gap-3.5">
                <div class="grid h-13 w-13 place-items-center rounded-2xl bg-emerald-700 text-lg font-black text-white tabular-nums" aria-hidden="true">
                    <?php echo esc_html($ratingDisplayFa); ?>
                </div>
                <div>
                    <h2 id="es-reviews-section-title" class="text-sm font-black text-slate-900">
                        <?php echo esc_html(sprintf(__('دیدگاه‌ها و امتیاز خریداران %s', 'erfansanat'), $productTitle)); ?>
                    </h2>
                    <div class="mt-1 flex items-center gap-1" role="img" aria-label="<?php echo $hasRatings ? sprintf(esc_attr__('میانگین امتیاز %s از ۵', 'erfansanat'), esc_attr($ratingDisplayFa)) : esc_attr__('بدون امتیاز ثبت‌شده', 'erfansanat'); ?>">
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
                    <p class="mt-1 text-xs font-bold text-slate-600">
                        <?php if ($hasRatings) : ?>
                            <?php echo esc_html(sprintf(__('میانگین %s از ۵ بر اساس دیدگاه‌های ثبت‌شده خریداران', 'erfansanat'), $ratingDisplayFa)); ?>
                        <?php else : ?>
                            <?php esc_html_e('نخستین امتیاز کیفی این محصول هنوز ثبت نشده است.', 'erfansanat'); ?>

                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <span class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-extrabold text-emerald-800 tabular-nums">
                <?php echo esc_html($reviewsCountDisplayFa . __(' دیدگاه ثبت‌شده', 'erfansanat')); ?>
            </span>
        </header>

        <!-- Reviews List -->
        <div class="space-y-3.5">
            <?php if (!empty($comments)) : ?>
                <?php foreach ($comments as $comment) :
                    $commentRating   = (int) get_comment_meta($comment->comment_ID, 'rating', true);
                    $commentRatingFa = ($commentRating >= 1 && function_exists('es_fa_num')) ? es_fa_num((string) $commentRating) : (string) $commentRating;
                    $commentOrg      = get_comment_meta($comment->comment_ID, 'comment_org', true);
                    $commentDate     = get_comment_date('Y/m/d', $comment);
                    $commentIsoDate  = get_comment_date('c', $comment);
                ?>
                    <article id="review-<?php echo (int) $comment->comment_ID; ?>" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <div class="text-sm font-black text-slate-900"><?php echo esc_html($comment->comment_author); ?></div>
                                <div class="mt-0.5 text-[11px] font-bold text-emerald-700">
                                    <?php
                                    $isVerifiedOwner = function_exists('wc_review_is_from_verified_owner') && wc_review_is_from_verified_owner((int) $comment->comment_ID);
                                    $authorLabel = !empty($commentOrg)
                                        ? $commentOrg
                                        : ($isVerifiedOwner ? __('خریدار تأییدشده', 'erfansanat') : __('دیدگاه کاربر', 'erfansanat'));
                                    echo esc_html($authorLabel);
                                    ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <?php if ($commentRating >= 1 && $commentRating <= 5) : ?>
                                    <div class="flex items-center gap-0.5" role="img" aria-label="<?php echo sprintf(esc_attr__('امتیاز %s از ۵', 'erfansanat'), esc_attr($commentRatingFa)); ?>">
                                        <?php for ($star = 1; $star <= 5; $star++) : ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 <?php echo ($star <= $commentRating) ? 'fill-amber-400 text-amber-400' : 'text-slate-200'; ?>" aria-hidden="true">
                                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                            </svg>
                                        <?php endfor; ?>
                                    </div>
                                <?php endif; ?>
                                <time datetime="<?php echo esc_attr($commentIsoDate); ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10.5px] font-bold text-slate-500 tabular-nums">
                                    <?php echo esc_html($commentDate); ?>
                                </time>
                            </div>
                        </header>
                        <div class="mt-3 text-[13px] font-medium leading-7 text-slate-600">
                            <p><?php echo esc_html($comment->comment_content); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center shadow-2xs">
                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-900"><?php esc_html_e('اولین نظر درباره', 'erfansanat'); ?> <?php echo esc_html($productTitle); ?> <?php esc_html_e('را ثبت کنید', 'erfansanat'); ?></h3>
                    <p class="mt-1.5 text-xs text-slate-500 leading-relaxed max-w-md mx-auto">
                        <?php esc_html_e('تجربه نصب، کیفیت روشنایی و عملکرد این محصول در پروژه خود را بنویسید تا پیمانکاران و خریداران دیگر از دیدگاه شما بهره‌مند شوند.', 'erfansanat'); ?>

                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Left Column: Review Submission Form -->
    <div class="lg:col-span-5">
        <?php
        $commentsOpen      = comments_open($productId);
        $mustLoginToReview = function_exists('get_option') && get_option('comment_registration') && !is_user_logged_in();
        $verifiedOnly      = function_exists('get_option') && get_option('woocommerce_review_rating_verification_required') === 'yes';
        $canReviewVerified = !$verifiedOnly || (
            is_user_logged_in()
            && (!function_exists('wc_customer_bought_product') || wc_customer_bought_product('', get_current_user_id(), $productId))
        );
        $ratingsEnabled = function_exists('wc_review_ratings_enabled')
            ? wc_review_ratings_enabled()
            : (!function_exists('get_option') || get_option('woocommerce_enable_review_rating', 'yes') !== 'no');
        $ratingRequired = $ratingsEnabled && (
            function_exists('wc_review_ratings_required')
                ? wc_review_ratings_required()
                : (!function_exists('get_option') || get_option('woocommerce_review_rating_required', 'yes') === 'yes')
        );
        ?>
        <?php if (!$commentsOpen) : ?>
            <div class="rounded-3xl border border-slate-200 bg-slate-50/70 p-6 text-center">
                <p class="text-xs font-extrabold text-slate-600"><?php esc_html_e('ارسال دیدگاه برای این کالا در حال حاضر بسته شده است.', 'erfansanat'); ?></p>
            </div>
        <?php elseif ($mustLoginToReview) :
            $reviewLoginUrl = function_exists('wc_get_page_permalink')
                ? wc_get_page_permalink('myaccount')
                : (function_exists('wp_login_url') ? wp_login_url((string) get_permalink($productId)) : '#');
        ?>
            <div class="rounded-3xl border border-slate-200 bg-slate-50/70 p-6 text-center space-y-3">
                <p class="text-xs font-extrabold text-slate-700"><?php esc_html_e('برای ثبت دیدگاه و امتیاز درباره این محصول، ابتدا وارد حساب کاربری خود شوید.', 'erfansanat'); ?></p>
                <a href="<?php echo esc_url($reviewLoginUrl); ?>" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-xs font-black text-white hover:bg-emerald-800 transition-colors"><?php esc_html_e('ورود / ثبت‌نام', 'erfansanat'); ?></a>
            </div>
        <?php elseif (!$canReviewVerified) : ?>
            <div class="rounded-3xl border border-slate-200 bg-slate-50/70 p-6 text-center">
                <p class="text-xs font-extrabold text-slate-600"><?php esc_html_e('فقط مشتریان واردشده که این محصول را خریداری کرده‌اند می‌توانند دیدگاه ثبت کنند.', 'erfansanat'); ?></p>
            </div>
        <?php else : ?>
            <form action="<?php echo esc_url(site_url('/wp-comments-post.php')); ?>" method="post" id="es-product-review-form" data-rating-required="<?php echo $ratingRequired ? 'true' : 'false'; ?>" class="rounded-3xl border border-emerald-200/80 bg-emerald-50/35 p-5 sm:p-6">
                <input type="hidden" name="comment_post_ID" value="<?php echo esc_attr($productId); ?>" />
                <input type="hidden" name="comment_parent" value="0" />
                <?php wp_nonce_field('comment_nonce', '_wpnonce', false); ?>

                <div class="mb-4 border-b border-emerald-100/80 pb-3.5">
                    <h3 class="flex items-center gap-2 text-base font-black text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/></svg>
                        <span><?php esc_html_e('ثبت نظر و امتیاز شما', 'erfansanat'); ?></span>
                    </h3>
                    <p class="mt-1 text-xs font-medium text-slate-500">
                        <?php esc_html_e('دیدگاه و ارزیابی فنی خود درباره', 'erfansanat'); ?> <?php echo esc_html($productTitle); ?> <?php esc_html_e('را ثبت کنید', 'erfansanat'); ?>

                    </p>
                </div>

                <?php if ($ratingsEnabled) : ?>
                    <!-- Star Rating Picker -->
                    <div id="es-review-rating-picker" class="mb-4 rounded-2xl border border-emerald-200/70 bg-white p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-extrabold text-slate-700"><?php echo $ratingRequired ? esc_html__('امتیاز شما: *', 'erfansanat') : esc_html__('امتیاز شما:', 'erfansanat'); ?></span>
                            <span id="es-review-rating-label" class="font-bold text-slate-500 tabular-nums"><?php echo $ratingRequired ? esc_html__('الزامی (انتخاب ستاره)', 'erfansanat') : esc_html__('اختیاری (انتخاب ستاره)', 'erfansanat'); ?></span>
                        </div>
                        <input type="hidden" id="es-review-rating-input" name="rating" value="" />
                        <div class="mt-2.5 flex items-center justify-center gap-2" role="radiogroup" aria-label="<?php esc_attr_e('انتخاب تعداد ستاره از ۱ تا ۵', 'erfansanat'); ?>"<?php echo $ratingRequired ? ' aria-required="true"' : ''; ?>>
                            <?php
                            $ratingLabels = [
                                1 => __('۱ از ۵ ستاره (ضعیف)', 'erfansanat'),
                                2 => __('۲ از ۵ ستاره (متوسط)', 'erfansanat'),
                                3 => __('۳ از ۵ ستاره (خوب)', 'erfansanat'),
                                4 => __('۴ از ۵ ستاره (خیلی خوب)', 'erfansanat'),
                                5 => __('۵ از ۵ ستاره (عالی و درجه یک)', 'erfansanat'),
                            ];
                            for ($r = 1; $r <= 5; $r++) :
                                $rFa = function_exists('es_fa_num') ? es_fa_num($r) : (string) $r;
                            ?>
                                <button type="button" role="radio" aria-checked="false" class="group/star flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-slate-50/60 px-2.5 py-2 transition-all hover:border-amber-300 hover:bg-amber-50/60 cursor-pointer es-review-star-btn" data-star-value="<?php echo (int) $r; ?>" data-star-label="<?php echo esc_attr($ratingLabels[$r]); ?>" aria-label="<?php echo esc_attr($ratingLabels[$r]); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 transition-transform group-hover/star:scale-110 text-slate-300 es-star-icon" aria-hidden="true">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                    <span class="text-[10px] font-black text-slate-600 tabular-nums"><?php echo esc_html($rFa); ?></span>
                                </button>
                            <?php endfor; ?>
                        </div>
                        <p id="es-review-rating-error" role="alert" class="hidden mt-2 text-center text-[11px] font-bold text-rose-700"></p>
                    </div>
                <?php endif; ?>

                <div class="space-y-3">
                    <?php if (!is_user_logged_in()) : ?>
                        <div>
                            <label class="mb-1 block text-xs font-extrabold text-slate-700" for="author"><?php esc_html_e('نام و نام خانوادگی *', 'erfansanat'); ?></label>
                            <input type="text" id="author" name="author" required autocomplete="name" placeholder="<?php esc_attr_e('مثلاً: مهندس رضا محمدی', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-extrabold text-slate-700" for="email"><?php esc_html_e('ایمیل (جهت اطلاع‌رسانی پاسخ) *', 'erfansanat'); ?></label>
                            <input type="email" id="email" name="email" required autocomplete="email" dir="ltr" placeholder="name@example.com" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 text-left placeholder:text-right placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
                        </div>
                    <?php endif; ?>

                    <div>
                        <label class="mb-1 block text-xs font-extrabold text-slate-700" for="comment_org"><?php esc_html_e('مجموعه یا شهر (اختیاری)', 'erfansanat'); ?></label>
                        <input type="text" id="comment_org" name="comment_org" autocomplete="organization" placeholder="<?php esc_attr_e('مثلاً: شهرداری اصفهان / پیمانکار پروژه', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-extrabold text-slate-700" for="comment"><?php esc_html_e('متن دیدگاه شما *', 'erfansanat'); ?></label>
                        <textarea id="comment" name="comment" rows="3" required placeholder="<?php esc_attr_e('نظر خود را درباره کیفیت، نوردهی یا تجربه خرید این محصول بنویسید...', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-xs leading-6 font-semibold text-slate-800 placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none"></textarea>
                    </div>

                    <button type="submit" class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-xs sm:text-sm font-black text-white shadow-md transition-all duration-300 hover:from-emerald-800 hover:via-emerald-700 hover:to-emerald-800 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 shrink-0 transition-transform duration-300 group-hover:scale-110" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span><?php esc_html_e('ثبت نظر و امتیاز', 'erfansanat'); ?></span>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
