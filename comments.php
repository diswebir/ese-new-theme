<?php
/**
 * The template for displaying comments.
 *
 * Fully accessible, RTL-compliant, and styled with Erfan Sanat Tailwind design system.
 * Eliminates WordPress Core deprecation warning.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

/*
 * If the current post is protected by a password and
 * the visitor has not yet entered the password we will
 * return early without loading the comments.
 */
if (post_password_required()) {
    return;
}

if (!have_comments() && !comments_open()) {
    return;
}

$commentsCount   = (int) get_comments_number();
$faCommentsCount = function_exists('es_fa_num') ? es_fa_num($commentsCount) : (string) $commentsCount;
$ratingStats     = function_exists('es_get_post_rating_stats') ? es_get_post_rating_stats((int) get_the_ID()) : ['average' => 0.0, 'count' => 0];
$hasRatings      = $ratingStats['count'] > 0 && $ratingStats['average'] > 0;
$avgRatingFa     = $hasRatings ? (function_exists('es_fa_num') ? es_fa_num(number_format($ratingStats['average'], 1)) : number_format($ratingStats['average'], 1)) : '';
$ratingCountFa   = $hasRatings ? (function_exists('es_fa_num') ? es_fa_num((string) $ratingStats['count']) : (string) $ratingStats['count']) : '';
?>

<div id="comments" class="comments-area mt-12 space-y-8 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs">

    <?php if (have_comments()) : ?>
        <!-- Comments Header with Counter & Average Rating -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                </span>
                <div>
                    <h3 class="text-lg font-black text-slate-900 sm:text-xl">
                        <?php
                        if ($commentsCount === 1) {
                            esc_html_e('۱ نظر برای این مطلب ثبت شده است', 'erfansanat');
                        } else {
                            printf(
                                /* translators: %s: number of comments */
                                esc_html__('%s دیدگاه و پرسش کاربران', 'erfansanat'),
                                '<span class="font-mono text-emerald-700">' . esc_html($faCommentsCount) . '</span>'
                            );
                        }
                        ?>
                    </h3>
                    <p class="text-xs font-semibold text-slate-400 mt-0.5">
                        <?php esc_html_e('نظرات، تجربیات و سوالات تخصصی در مورد این بخش', 'erfansanat'); ?>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <?php if ($hasRatings) : ?>
                    <div class="inline-flex items-center gap-2 rounded-xl bg-amber-50/70 px-3 py-2 text-xs font-extrabold text-amber-800" aria-label="<?php echo esc_attr(sprintf('میانگین امتیاز %s از ۵ بر اساس %s رأی', $avgRatingFa, $ratingCountFa)); ?>">
                        <div class="flex items-center gap-0.5">
                            <?php
                            $roundedAvg = (int) round($ratingStats['average']);
                            for ($s = 1; $s <= 5; $s++) :
                                $isFilled = ($s <= $roundedAvg);
                            ?>
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="<?php echo $isFilled ? '#f59e0b' : 'none'; ?>" stroke="<?php echo $isFilled ? '#f59e0b' : '#cbd5e1'; ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            <?php endfor; ?>
                        </div>
                        <span class="tabular-nums"><?php echo esc_html($avgRatingFa . ' از ۵'); ?></span>
                        <span class="text-[11px] font-bold text-amber-700/80 tabular-nums">(<?php echo esc_html($ratingCountFa . ' رأی'); ?>)</span>
                    </div>
                <?php endif; ?>

                <?php if (comments_open()) : ?>
                    <a href="#respond" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 border border-emerald-200/80 px-4 py-2 text-xs font-extrabold text-emerald-800 transition-colors hover:bg-emerald-600 hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
                        <span><?php esc_html_e('ثبت دیدگاه جدید', 'erfansanat'); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comments List -->
        <ol class="comment-list divide-y divide-slate-100 space-y-6">
            <?php
            wp_list_comments([
                'style'       => 'ol',
                'short_ping'  => true,
                'avatar_size' => 48,
                'format'      => 'html5',
            ]);
            ?>
        </ol>

        <!-- Comments Pagination -->
        <?php if (get_comment_pages_count() > 1 && get_option('page_comments')) : ?>
            <nav class="comment-navigation flex items-center justify-between border-t border-slate-100 pt-5 text-xs font-extrabold text-slate-700" role="navigation" aria-label="<?php esc_attr_e('صفحه‌بندی دیدگاه‌ها', 'erfansanat'); ?>">
                <div class="nav-previous">
                    <?php previous_comments_link(esc_html__('&rarr; دیدگاه‌های قبلی', 'erfansanat')); ?>
                </div>
                <div class="nav-next">
                    <?php next_comments_link(esc_html__('دیدگاه‌های بعدی &larr;', 'erfansanat')); ?>
                </div>
            </nav>
        <?php endif; ?>

    <?php elseif (comments_open()) : ?>
        <!-- Empty Comments State -->
        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center">
            <span class="mx-auto mb-2 grid h-10 w-10 place-items-center rounded-xl bg-slate-100 text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </span>
            <p class="text-xs font-bold text-slate-600">
                <?php esc_html_e('هنوز دیدگاهی برای این مطلب ثبت نشده است. اولین نفری باشید که دیدگاه خود را به اشتراک می‌گذارد.', 'erfansanat'); ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- Notice if comments are closed -->
    <?php if (!comments_open() && $commentsCount > 0 && post_type_supports(get_post_type(), 'comments')) : ?>
        <p class="no-comments rounded-2xl bg-slate-50 p-4 text-center text-xs font-bold text-slate-500">
            <?php esc_html_e('امکان ثبت دیدگاه جدید برای این مطلب بسته شده است.', 'erfansanat'); ?>
        </p>
    <?php endif; ?>

    <!-- Comment Form -->
    <?php if (comments_open()) : ?>
        <div id="respond-wrapper" class="pt-4">
            <?php
            $commenter     = wp_get_current_commenter();
            $req           = get_option('require_name_email');
            $aria_req      = ($req ? " aria-required='true' required" : '');
            $author_field  = '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 mb-4">' .
                '<div>' .
                '<label for="author" class="block text-xs font-extrabold text-slate-700 mb-1.5">' . esc_html__('نام و نام خانوادگی', 'erfansanat') . ($req ? ' <span class="text-rose-600">*</span>' : '') . '</label>' .
                '<input id="author" name="author" type="text" value="' . esc_attr($commenter['comment_author']) . '" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all" placeholder="' . esc_attr__('مثال: علی احمدی', 'erfansanat') . '"' . $aria_req . ' />' .
                '</div>';

            $email_field = '<div>' .
                '<label for="email" class="block text-xs font-extrabold text-slate-700 mb-1.5">' . esc_html__('پست الکترونیک (ایمیل)', 'erfansanat') . ($req ? ' <span class="text-rose-600">*</span>' : '') . '</label>' .
                '<input id="email" name="email" type="email" value="' . esc_attr($commenter['comment_author_email']) . '" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all" placeholder="' . esc_attr__('name@example.com', 'erfansanat') . '" dir="ltr"' . $aria_req . ' />' .
                '</div>' .
                '</div>';

            $cookies_field = '<div class="comment-form-cookies-consent flex items-center gap-2 mb-4">' .
                '<input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"' . (empty($commenter['comment_author_email']) ? '' : ' checked="checked"') . ' />' .
                '<label for="wp-comment-cookies-consent" class="text-xs font-semibold text-slate-600 cursor-pointer">' . esc_html__('ذخیره نام و ایمیل من در مرورگر برای دفعات بعد', 'erfansanat') . '</label>' .
                '</div>';

            $ratingLabels = [
                1 => 'ضعیف',
                2 => 'متوسط',
                3 => 'خوب',
                4 => 'خیلی خوب',
                5 => 'عالی و کاربردی',
            ];
            $faDigitsMap = ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵'];

            $ratingPickerHtml = '<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-4 py-3">' .
                '<div class="flex flex-wrap items-center gap-3">' .
                '<span class="text-xs font-extrabold text-slate-700">' . esc_html__('امتیاز شما به این مطلب:', 'erfansanat') . '</span>' .
                '<input type="hidden" id="es-comment-rating-input" name="rating" value="5" />' .
                '<div id="es-comment-star-group" class="inline-flex items-center gap-1" role="radiogroup" aria-label="' . esc_attr__('انتخاب امتیاز از ۱ تا ۵ ستاره', 'erfansanat') . '">';

            for ($r = 1; $r <= 5; $r++) {
                $faR = $faDigitsMap[(string) $r];
                $fullLbl = $faR . ' از ۵ — ' . $ratingLabels[$r];
                $isChecked = ($r === 5) ? 'true' : 'false';
                $ratingPickerHtml .= '<button type="button" role="radio" aria-checked="' . $isChecked . '" class="es-comment-star-btn inline-flex items-center justify-center p-1 border-0 bg-transparent transition-transform duration-150 hover:scale-115 focus:outline-none cursor-pointer" data-star-value="' . $r . '" data-star-label="' . esc_attr($fullLbl) . '" aria-label="' . esc_attr($fullLbl) . '">' .
                    '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="#f59e0b" stroke="#f59e0b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="es-star-icon h-6 w-6 transition-colors duration-150" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>' .
                    '</button>';
            }
            $ratingPickerHtml .= '</div></div>' .
                '<span id="es-comment-rating-label" class="text-xs font-extrabold text-amber-600 tabular-nums">۵ از ۵ — عالی و کاربردی</span>' .
                '</div>';

            comment_form([
                'title_reply'          => esc_html__('دیدگاه یا پرسش فنی خود را مطرح کنید', 'erfansanat'),
                'title_reply_to'       => esc_html__('پاسخ به دیدگاه %s', 'erfansanat'),
                'title_reply_before'   => '<h4 id="reply-title" class="comment-reply-title text-base sm:text-lg font-black text-slate-900 mb-3 flex items-center gap-2">',
                'title_reply_after'    => '</h4>',
                'cancel_reply_link'    => esc_html__('انصراف از پاسخ', 'erfansanat'),
                'cancel_reply_before'  => ' <span class="text-xs font-bold text-rose-600 hover:underline mr-2">',
                'cancel_reply_after'   => '</span>',
                'comment_notes_before' => '<p class="text-xs font-medium text-slate-500 mb-4">' . esc_html__('نشانی ایمیل شما منتشر نخواهد شد. بخش‌های موردنیاز علامت‌گذاری شده‌اند.', 'erfansanat') . '</p>',
                'comment_field'        => $ratingPickerHtml . '<div class="mb-4">' .
                    '<label for="comment" class="block text-xs font-extrabold text-slate-700 mb-1.5">' . esc_html__('متن دیدگاه یا سوال فنی', 'erfansanat') . ' <span class="text-rose-600">*</span></label>' .
                    '<textarea id="comment" name="comment" rows="5" class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 p-4 text-xs font-medium leading-6 text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all" placeholder="' . esc_attr__('پرسش، نظر یا تجربه خود را در خصوص این موضوع بنویسید...', 'erfansanat') . '" required></textarea>' .
                    '</div>',
                'fields'               => [
                    'author'  => $author_field,
                    'email'   => $email_field,
                    'cookies' => $cookies_field,
                ],
                'class_submit'         => 'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs sm:text-sm font-black text-white shadow-md shadow-emerald-700/25 transition-all hover:from-emerald-800 hover:to-emerald-800 hover:shadow-lg cursor-pointer',
                'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s"><span>%4$s</span><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg></button>',
                'submit_field'         => '<div class="form-submit mt-2">%1$s %2$s</div>',
            ]);
            ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var starGroup = document.getElementById('es-comment-star-group');
                var starBtns = document.querySelectorAll('.es-comment-star-btn');
                var ratingInput = document.getElementById('es-comment-rating-input');
                var ratingLabel = document.getElementById('es-comment-rating-label');
                if (!starBtns.length || !ratingInput) return;

                var selectedVal = parseInt(ratingInput.value, 10) || 5;
                var selectedLabel = ratingLabel ? ratingLabel.textContent : '';

                function paintStars(val, labelText) {
                    if (ratingLabel && labelText) {
                        ratingLabel.textContent = labelText;
                    }
                    starBtns.forEach(function(btn) {
                        var btnVal = parseInt(btn.getAttribute('data-star-value'), 10);
                        var svg = btn.querySelector('.es-star-icon');
                        if (!svg) return;
                        if (btnVal <= val) {
                            svg.setAttribute('fill', '#f59e0b');
                            svg.setAttribute('stroke', '#f59e0b');
                        } else {
                            svg.setAttribute('fill', 'none');
                            svg.setAttribute('stroke', '#cbd5e1');
                        }
                    });
                }

                starBtns.forEach(function(btn) {
                    btn.addEventListener('mouseenter', function() {
                        paintStars(
                            parseInt(btn.getAttribute('data-star-value'), 10),
                            btn.getAttribute('data-star-label')
                        );
                    });

                    btn.addEventListener('click', function() {
                        selectedVal = parseInt(btn.getAttribute('data-star-value'), 10);
                        selectedLabel = btn.getAttribute('data-star-label') || '';
                        ratingInput.value = selectedVal;
                        starBtns.forEach(function(b) {
                            b.setAttribute('aria-checked', parseInt(b.getAttribute('data-star-value'), 10) === selectedVal ? 'true' : 'false');
                        });
                        paintStars(selectedVal, selectedLabel);
                    });
                });

                if (starGroup) {
                    starGroup.addEventListener('mouseleave', function() {
                        paintStars(selectedVal, selectedLabel);
                    });
                }
            });
            </script>
        </div>
    <?php endif; ?>

</div>
