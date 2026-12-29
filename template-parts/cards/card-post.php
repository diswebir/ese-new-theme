<?php
/**
 * Blog Post Card Template Part - Reusable modular blog post card.
 * Supports 7 selectable styles: classic, card-1, card-2, card-3, card-6, card-9, card-10.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$postId    = isset($args['id']) ? (int) $args['id'] : (function_exists('get_the_ID') ? (int) get_the_ID() : 0);
$title     = $args['title'] ?? ($postId > 0 && function_exists('get_the_title') ? get_the_title($postId) : '');
$permalink = $args['permalink'] ?? ($postId > 0 && function_exists('get_permalink') ? get_permalink($postId) : '#');
$thumbId   = (empty($args['image']) && $postId > 0 && function_exists('get_post_thumbnail_id')) ? (int) get_post_thumbnail_id($postId) : 0;
$imgUrl    = $args['image'] ?? (($postId > 0 && function_exists('get_the_post_thumbnail_url') ? get_the_post_thumbnail_url($postId, 'medium_large') : '') ?: es_asset('images/light-tunnel.jpg'));

$cardStyle = $args['style'] ?? (function_exists('es_opt') ? (string) es_opt('post_card_style', 'classic') : 'classic');
$allowedStyles = ['classic', 'card-1', 'card-2', 'card-3', 'card-6', 'card-9', 'card-10'];
if (!in_array($cardStyle, $allowedStyles, true)) {
    $cardStyle = 'classic';
}

// Visibility toggles from Theme Options
$showCategory = !function_exists('es_is_on') || es_is_on('post_card_show_category', true);
$showDate     = !function_exists('es_is_on') || es_is_on('post_card_show_date', true);
$showReadTime = !function_exists('es_is_on') || es_is_on('post_card_show_read_time', true);
$showExcerpt  = !function_exists('es_is_on') || es_is_on('post_card_show_excerpt', true);
$showAuthor   = !function_exists('es_is_on') || es_is_on('post_card_show_author', true);

// Category
$catName = $args['category'] ?? '';
if ($catName === '') {
    $categories = ($postId > 0 && function_exists('get_the_category')) ? get_the_category($postId) : [];
    $catName    = (!empty($categories) && !is_wp_error($categories)) ? $categories[0]->name : __('مجله علمی', 'erfansanat');
}

// Date & reading time (Persian/UTF-8 safe)
$date = $args['date'] ?? '';
if ($date === '') {
    if ($postId > 0) {
        $ts   = function_exists('get_post_time') ? get_post_time('U', true, $postId) : time();
        $date = function_exists('es_persian_date')
            ? es_persian_date($ts)
            : (function_exists('get_the_date') ? get_the_date('j F Y', $postId) : '۱۴۰۳');
    } else {
        $date = function_exists('es_persian_date') ? es_persian_date(time()) : '۱۴۰۳';
    }
}

$content = ($postId > 0 && function_exists('get_post_field')) ? (string) get_post_field('post_content', $postId) : '';
if (isset($args['read_time']) && (string) $args['read_time'] !== '') {
    $readTimeLabel = (string) $args['read_time'];
} else {
    $plainText     = trim(wp_strip_all_tags($content));
    $charCount     = mb_strlen($plainText, 'UTF-8');
    $readMinutes   = max(1, (int) ceil($charCount / 700));
    $faMinutes     = function_exists('es_fa_num') ? es_fa_num($readMinutes) : (string) $readMinutes;
    $readTimeLabel = sprintf(__('%s دقیقه مطالعه', 'erfansanat'), $faMinutes);
}

$excerpt = $args['excerpt'] ?? ($postId > 0 && function_exists('get_the_excerpt') ? get_the_excerpt($postId) : '');
if (empty($excerpt) && $content !== '') {
    $excerpt = wp_trim_words(wp_strip_all_tags($content), 25, '...');
}

$authorName = $args['author'] ?? '';
if ($authorName === '') {
    $authorId   = ($postId > 0 && function_exists('get_post_field')) ? (int) get_post_field('post_author', $postId) : 0;
    $authorName = ($authorId > 0 && function_exists('get_the_author_meta')) ? (string) get_the_author_meta('display_name', $authorId) : '';
    if ($authorName === '') {
        $authorName = __('کارشناسان فنی عرفان صنعت', 'erfansanat');
    }
}

$isFeatured    = !empty($args['featured']);
$featuredClass = $isFeatured ? ' ese-blog-card--featured' : '';
$isSticky      = ($postId > 0 && function_exists('is_sticky')) ? is_sticky($postId) : false;
$toFa          = static fn ($v): string => function_exists('es_fa_num') ? es_fa_num((string) $v) : (string) $v;
$postCode      = 'ART-' . $toFa($postId > 0 ? str_pad((string) $postId, 3, '0', STR_PAD_LEFT) : '101');
$badgeOrCode   = $isSticky ? __('★ ویژه', 'erfansanat') : $postCode;
$ctaLabel      = __('ادامه مطلب', 'erfansanat');
$arrowSvg      = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left ese-card__ico" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>';
$renderImg     = static function (string $extraClass = '') use ($thumbId, $imgUrl, $title): string {
    $attrs = ['alt' => $title, 'loading' => 'lazy', 'decoding' => 'async'];
    if ($extraClass !== '') {
        $attrs['class'] = $extraClass;
    }
    if (function_exists('es_render_image')) {
        return es_render_image($thumbId, (string) $imgUrl, 'medium_large', $attrs);
    }
    $clsAttr = $extraClass !== '' ? ' class="' . esc_attr($extraClass) . '"' : '';
    return '<img src="' . esc_url((string) $imgUrl) . '"' . (function_exists('es_image_size_attributes') ? es_image_size_attributes((string) $imgUrl) : '') . ' alt="' . esc_attr($title) . '" loading="lazy" decoding="async"' . $clsAttr . ' />';
};
$excerptHtml = ($showExcerpt && !empty($excerpt))
    ? '<p class="ese-card--1__desc ese-card__line-clamp-2">' . esc_html($excerpt) . '</p>'
    : '';
$dateReadMeta = implode(' · ', array_filter([
    $showDate ? $date : '',
    $showReadTime ? $readTimeLabel : '',
]));
?>

<?php if ($cardStyle === 'card-2') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-2" class="ese-card ese-card--2<?php echo esc_attr($featuredClass); ?>">
        <?php echo $renderImg('ese-card--2__bg'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
        <div class="ese-card--2__scrim" aria-hidden="true"></div>
        <div class="ese-card--2__top">
            <?php if ($showCategory) : ?>
                <span class="ese-card--2__chip-glass"><?php echo esc_html($catName); ?></span>
            <?php else : ?>
                <span></span>
            <?php endif; ?>
            <?php if ($showDate) : ?>
                <span class="ese-card--2__chip-dark"><?php echo esc_html($date); ?></span>
            <?php endif; ?>
        </div>
        <div class="ese-card--2__panel">
            <?php if ($showReadTime || $showAuthor) : ?>
                <div class="ese-card--2__meta">
                    <?php if ($showReadTime) : ?>
                        <span><?php echo esc_html($readTimeLabel); ?></span>
                    <?php endif; ?>
                    <?php if ($showAuthor) : ?>
                        <span class="ese-card__truncate"><?php echo esc_html($authorName); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <h3 class="ese-card--2__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
            <?php if ($isFeatured && $showExcerpt && !empty($excerpt)) : ?>
                <p class="mt-1.5 line-clamp-2 text-[12px] leading-6 text-slate-600"><?php echo esc_html($excerpt); ?></p>
            <?php endif; ?>
            <div class="ese-card--2__foot">
                <span><?php echo esc_html($ctaLabel); ?></span>
                <span class="ese-card--2__btn"><?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-3') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-3" class="ese-card ese-card--3<?php echo esc_attr($featuredClass); ?>">
        <div class="ese-card--3__media">
            <div class="ese-card--3__img-wrap">
                <?php echo $renderImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            </div>
            <?php if ($showCategory) : ?>
                <span class="ese-card--3__notch"><?php echo esc_html($catName); ?></span>
            <?php endif; ?>
            <?php if ($showDate) :
                $bottomTabText = $date;
                $bottomTabDir  = 'rtl';
                include __DIR__ . '/card-3-bottom-tab.php';
            endif; ?>
        </div>
        <div class="ese-card--3__body">
            <h3 class="ese-card--3__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
            <?php if ($showAuthor || $showReadTime) : ?>
                <div class="ese-card--3__sub">
                    <?php
                    $parts = array_filter([
                        $showAuthor ? $authorName : '',
                        $showReadTime ? $readTimeLabel : '',
                    ]);
                    echo esc_html(implode(' · ', $parts));
                    ?>
                </div>
            <?php endif; ?>
            <?php echo $isFeatured ? $excerptHtml : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html() above ?>
            <div class="ese-card--3__cta">
                <span class="ese-card--3__sub"><?php echo esc_html($badgeOrCode); ?></span>
                <span class="ese-card--3__pill"><?php echo esc_html($ctaLabel); ?> <?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-6') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-6" class="ese-card ese-card--6<?php echo esc_attr($featuredClass); ?>">
        <div class="ese-card--6__head">
            <?php if ($showCategory) : ?>
                <span class="ese-card--6__live"><i></i><?php echo esc_html($catName); ?></span>
            <?php else : ?>
                <span></span>
            <?php endif; ?>
            <span class="ese-card--6__id"><?php echo esc_html($badgeOrCode); ?></span>
        </div>
        <div class="ese-card--6__media">
            <?php echo $renderImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
        </div>
        <h3 class="ese-card--6__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
        <?php echo $isFeatured ? $excerptHtml : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html() above ?>
        <?php if ($showDate || $showReadTime) :
            $specCount = ($showDate ? 1 : 0) + ($showReadTime ? 1 : 0);
        ?>
            <div class="ese-card--6__specs<?php echo $specCount === 1 ? ' ese-card--6__specs--single' : ''; ?>">
                <?php if ($showDate) : ?>
                    <div class="ese-card--6__cell"><span><?php esc_html_e('تاریخ انتشار', 'erfansanat'); ?></span><strong><?php echo esc_html($date); ?></strong></div>
                <?php endif; ?>
                <?php if ($showReadTime) : ?>
                    <div class="ese-card--6__cell"><span><?php esc_html_e('زمان مطالعه', 'erfansanat'); ?></span><strong><?php echo esc_html($readTimeLabel); ?></strong></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="ese-card--6__cta">
            <div class="ese-card--6__btn">
                <?php if ($showAuthor) : ?>
                    <span><?php echo esc_html($authorName); ?></span>
                    <span style="display:inline-flex;align-items:center;gap:4px;"><?php echo esc_html($ctaLabel); ?> <?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                <?php else : ?>
                    <span><?php echo esc_html($ctaLabel); ?></span>
                    <?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?>
                <?php endif; ?>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-9') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-9" class="ese-card ese-card--9<?php echo esc_attr($featuredClass); ?>">
        <div class="ese-card--9__media">
            <?php echo $renderImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <?php if ($showCategory) : ?>
                <span class="ese-card--9__pill-top"><?php echo esc_html($catName); ?></span>
            <?php endif; ?>
        </div>
        <div class="ese-card--9__body">
            <h3 class="ese-card--9__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
            <?php if ($dateReadMeta !== '') : ?>
                <div class="ese-card--9__sub"><?php echo esc_html($dateReadMeta); ?></div>
            <?php endif; ?>
            <?php echo $isFeatured ? $excerptHtml : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html() above ?>
            <div class="ese-card--9__foot">
                <span class="ese-card--9__chip"><?php echo esc_html($showAuthor ? $authorName : $ctaLabel); ?></span>
                <span class="ese-card--9__orb"><?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-10') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-10" class="ese-card ese-card--10<?php echo esc_attr($featuredClass); ?>">
        <div class="ese-card--10__media">
            <?php echo $renderImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <div class="ese-card--10__curtain">
                <div class="ese-card--10__curtain-cta"><?php esc_html_e('مطالعه مقاله', 'erfansanat'); ?> <?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></div>
            </div>
        </div>
        <div class="ese-card--10__body">
            <?php if ($showCategory || $showReadTime) : ?>
                <div class="ese-card--10__top">
                    <span><?php echo $showCategory ? esc_html($catName) : ''; ?></span>
                    <span><?php echo $showReadTime ? esc_html($readTimeLabel) : ''; ?></span>
                </div>
            <?php endif; ?>
            <h3 class="ese-card--10__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
            <?php echo $isFeatured ? $excerptHtml : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html() above ?>
            <div class="ese-card--10__foot">
                <span><?php echo $showAuthor ? esc_html($authorName) : esc_html($ctaLabel); ?></span>
                <?php if ($showDate) : ?>
                    <strong><?php echo esc_html($date); ?></strong>
                <?php endif; ?>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-1') : ?>
    <a href="<?php echo esc_url($permalink); ?>" data-post-card-style="card-1" class="ese-card ese-card--1<?php echo esc_attr($featuredClass); ?>">
        <div class="ese-card--1__media">
            <?php echo $renderImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <?php if ($showCategory) : ?>
                <span class="ese-card--1__badge-br ese-card__truncate"><?php echo esc_html($catName); ?></span>
            <?php endif; ?>
            <?php if ($isSticky) : ?>
                <span class="ese-card--1__badge-tl">★ <?php esc_html_e('ویژه', 'erfansanat'); ?></span>
            <?php endif; ?>
        </div>
        <div class="ese-card--1__body">
            <?php if ($showDate || $showReadTime) : ?>
                <div class="ese-card--1__meta">
                    <span><?php echo $showDate ? esc_html($date) : ''; ?></span>
                    <span><?php echo $showReadTime ? esc_html($readTimeLabel) : ''; ?></span>
                </div>
            <?php endif; ?>
            <h3 class="ese-card--1__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></h3>
            <?php echo $excerptHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html() above ?>
            <div class="ese-card--1__foot">
                <span><?php echo $showAuthor ? esc_html($authorName) : ''; ?></span>
                <span style="display:inline-flex;align-items:center;gap:4px;"><?php echo esc_html($ctaLabel); ?> <?php echo $arrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
            </div>
        </div>
    </a>

<?php else : ?>
    <!-- Classic Style (default): Reference Light Blog Card -->
    <article data-post-card-style="classic" class="card-light group relative flex h-full flex-col overflow-hidden rounded-[1.5rem]<?php echo esc_attr($featuredClass); ?>">
        <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-slate-900">
            <?php echo $renderImg('absolute inset-0 h-full w-full object-cover object-center transition-transform duration-[1.1s] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <?php if ($showCategory) : ?>
                <span class="absolute right-4 top-4 rounded-full bg-emerald-950/80 px-3.5 py-1.5 text-[11px] font-bold text-emerald-100 backdrop-blur-md">
                    <?php echo esc_html($catName); ?>
                </span>
            <?php endif; ?>
            <?php if ($isSticky) : ?>
                <span class="absolute left-4 top-4 rounded-full bg-emerald-600 px-3 py-1.5 text-[10.5px] font-bold text-white shadow-lg">★ <?php esc_html_e('ویژه', 'erfansanat'); ?></span>
            <?php endif; ?>
            <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-emerald-950/70 to-transparent"></div>
        </div>

        <div class="flex flex-1 flex-col gap-3.5 p-6">
            <?php if ($showDate || $showReadTime) : ?>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11.5px] font-semibold text-slate-500 tabular-nums">
                    <?php if ($showDate) : ?>
                        <span class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-days h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                                <path d="M8 2v4"></path>
                                <path d="M16 2v4"></path>
                                <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                                <path d="M3 10h18"></path>
                                <path d="M8 14h.01"></path>
                                <path d="M12 14h.01"></path>
                                <path d="M16 14h.01"></path>
                                <path d="M8 18h.01"></path>
                                <path d="M12 18h.01"></path>
                                <path d="M16 18h.01"></path>
                            </svg>
                            <?php $postDateIso = ($postId > 0 && function_exists('get_the_date')) ? (string) get_the_date('c', $postId) : ''; ?>
                            <?php if ($postDateIso !== '') : ?>
                                <time datetime="<?php echo esc_attr($postDateIso); ?>"><?php echo esc_html($date); ?></time>
                            <?php else : ?>
                                <span><?php echo esc_html($date); ?></span>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($showReadTime) : ?>
                        <span class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock-3 h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                                <path d="M12 6v6h4"></path>
                                <circle cx="12" cy="12" r="10"></circle>
                            </svg>
                            <?php echo esc_html($readTimeLabel); ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h3 class="line-clamp-2 text-right text-[16.5px] font-extrabold leading-8 text-slate-900 transition-colors group-hover:text-emerald-700">
                <a href="<?php echo esc_url($permalink); ?>" class="after:absolute after:inset-0 after:z-10"><?php echo esc_html($title); ?></a>
            </h3>

            <?php if ($showExcerpt && !empty($excerpt)) : ?>
                <p class="line-clamp-3 text-right text-[13px] leading-7 text-slate-600">
                    <?php echo esc_html($excerpt); ?>
                </p>
            <?php endif; ?>

            <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4">
                <?php if ($showAuthor) : ?>
                    <span class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                            <circle cx="12" cy="8" r="5"></circle>
                            <path d="M20 21a8 8 0 0 0-16 0"></path>
                        </svg>
                        <?php echo esc_html($authorName); ?>
                    </span>
                <?php else : ?>
                    <span></span>
                <?php endif; ?>
                <span class="flex items-center gap-1.5 text-[12.5px] font-bold text-emerald-700">
                    <?php echo esc_html($ctaLabel); ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform duration-400 group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </span>
            </div>
        </div>
    </article>
<?php endif; ?>
