<?php
/**
 * Project Card Template Part.
 * Supports 6 selectable styles: card-1, card-2, card-3, card-6, card-9, card-10.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$projectId = $args['id'] ?? get_the_ID();
$title     = $args['title'] ?? get_the_title($projectId);
$permalink = $args['permalink'] ?? get_permalink($projectId);
$thumbId   = (empty($args['image']) && (int) $projectId > 0 && function_exists('get_post_thumbnail_id')) ? (int) get_post_thumbnail_id((int) $projectId) : 0;
$imgUrl    = $args['image'] ?? (get_the_post_thumbnail_url($projectId, 'medium_large') ?: es_asset('images/light-element.jpg'));

$cardStyle = $args['style'] ?? (function_exists('es_opt') ? (string) es_opt('project_card_style', 'card-1') : 'card-1');
$allowedStyles = ['card-1', 'card-2', 'card-3', 'card-6', 'card-9', 'card-10'];
if (!in_array($cardStyle, $allowedStyles, true)) {
    $cardStyle = 'card-1';
}
$rawHeadingTag  = (string) ($args['heading_tag'] ?? 'h3');
$projHeadingTag = in_array($rawHeadingTag, ['h2', 'h3', 'h4'], true) ? $rawHeadingTag : 'h3';

// City term
$city = $args['city'] ?? '';
if (empty($city)) {
    $cities = function_exists('get_the_terms') ? get_the_terms($projectId, 'city') : [];
    if (!empty($cities) && !is_wp_error($cities)) {
        $city = $cities[0]->name;
    } else {
        $city = __('اصفهان', 'erfansanat');
    }
}

// Project type & finish time
$projectType = $args['type'] ?? '';
if (empty($projectType)) {
    $types = function_exists('get_the_terms') ? get_the_terms($projectId, 'project_type') : [];
    if (!empty($types) && !is_wp_error($types)) {
        $projectType = $types[0]->name;
    } else {
        $projectType = __('المان‌های نوری', 'erfansanat');
    }
}

$finishTimeRaw = $args['finish_time'] ?? get_post_meta($projectId, 'finish-pro-time', true);
if (empty($finishTimeRaw)) {
    $finishTimeRaw = function_exists('get_the_date') ? get_the_date('Y', $projectId) : '1403';
}

$toFa = static function ($str): string {
    return function_exists('es_fa_num') ? es_fa_num((string) $str) : (string) $str;
};

$jalaliMonths = [
    1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
    5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
    9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
];

$dateLabel = '';
if (preg_match('/^(\d{4})\/(\d{1,2})(?:\/(\d{1,2}))?/', trim((string) $finishTimeRaw), $dm)) {
    $y = $dm[1];
    $m = (int) $dm[2];
    $monthName = $jalaliMonths[$m] ?? '';
    $dateLabel = $monthName ? ($monthName . ' ' . $toFa($y)) : sprintf(__('سال %s', 'erfansanat'), $toFa($y));
} elseif (preg_match('/^(\d{4})$/', trim((string) $finishTimeRaw), $dm)) {
    $dateLabel = sprintf(__('سال %s', 'erfansanat'), $toFa($dm[1]));
} elseif (!empty($finishTimeRaw)) {
    $dateLabel = $toFa($finishTimeRaw);
} else {
    $dateLabel = __('تکمیل‌شده', 'erfansanat');
}

$excerpt = $args['desc'] ?? (function_exists('get_the_excerpt') && $projectId ? get_the_excerpt($projectId) : '');
$excerpt = trim(preg_replace('/\s+/', ' ', strip_tags((string) $excerpt)));
if ($excerpt === '') {
    $excerpt = __('اجرای تخصصی سازه‌های نوری و نورپردازی شهری با استاندارد حفاظتی IP68.', 'erfansanat');
}

$projectCode = 'PRJ-' . $toFa($projectId ? str_pad((string) $projectId, 3, '0', STR_PAD_LEFT) : '403');
$ctaLabel    = __('مشاهده جزئیات پروژه', 'erfansanat');
$arrowSvg    = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left ese-card__ico" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>';
$renderProjImg = static function (string $extraClass = '') use ($thumbId, $imgUrl, $title): string {
    $attrs = ['alt' => (string) $title, 'loading' => 'lazy', 'decoding' => 'async'];
    if ($extraClass !== '') {
        $attrs['class'] = $extraClass;
    }
    if (function_exists('es_render_image')) {
        return es_render_image($thumbId, (string) $imgUrl, 'medium_large', $attrs);
    }
    $clsAttr = $extraClass !== '' ? ' class="' . esc_attr($extraClass) . '"' : '';
    return '<img src="' . esc_url((string) $imgUrl) . '" alt="' . esc_attr((string) $title) . '" loading="lazy" decoding="async"' . $clsAttr . ' />';
};
?>

<?php if ($cardStyle === 'card-2') : ?>
    <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--2">
        <?php echo $renderProjImg('ese-card--2__bg'); ?>
        <div class="ese-card--2__scrim" aria-hidden="true"></div>
        <div class="ese-card--2__top">
            <span class="ese-card--2__chip-glass"><?php echo esc_html($city); ?></span>
            <span class="ese-card--2__chip-dark"><?php echo esc_html($dateLabel); ?></span>
        </div>
        <div class="ese-card--2__panel">
            <div class="ese-card--2__meta">
                <span><?php echo esc_html($projectType); ?></span>
            </div>
            <<?php echo $projHeadingTag; ?> class="ese-card--2__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $projHeadingTag; ?>>
            <div class="ese-card--2__foot">
                <span><?php echo esc_html($ctaLabel); ?></span>
                <span class="ese-card--2__btn"><?php echo $arrowSvg; ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-3') : ?>
    <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--3">
        <div class="ese-card--3__media">
            <div class="ese-card--3__img-wrap">
                <?php echo $renderProjImg(); ?>
            </div>
            <span class="ese-card--3__notch"><?php echo esc_html($city); ?></span>
            <span class="ese-card--3__bottom-tab"><?php echo esc_html($dateLabel); ?></span>
        </div>
        <div class="ese-card--3__body">
            <<?php echo $projHeadingTag; ?> class="ese-card--3__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $projHeadingTag; ?>>
            <div class="ese-card--3__sub"><?php echo esc_html($projectType); ?></div>
            <div class="ese-card--3__cta">
                <span class="ese-card--3__sub"><?php echo esc_html($projectCode); ?></span>
                <span class="ese-card--3__pill"><?php echo esc_html($ctaLabel); ?> <?php echo $arrowSvg; ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-6') : ?>
    <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--6">
        <div class="ese-card--6__head">
            <span class="ese-card--6__live"><i></i><?php echo esc_html($projectType); ?></span>
            <span class="ese-card--6__id"><?php echo esc_html($projectCode); ?></span>
        </div>
        <div class="ese-card--6__media">
            <?php echo $renderProjImg(); ?>
        </div>
        <<?php echo $projHeadingTag; ?> class="ese-card--6__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $projHeadingTag; ?>>
        <div class="ese-card--6__specs">
            <div class="ese-card--6__cell"><span><?php esc_html_e('شهر اجرا', 'erfansanat'); ?></span><strong><?php echo esc_html($city); ?></strong></div>
            <div class="ese-card--6__cell"><span><?php esc_html_e('تاریخ اتمام', 'erfansanat'); ?></span><strong><?php echo esc_html($dateLabel); ?></strong></div>
        </div>
        <div class="ese-card--6__cta">
            <div class="ese-card--6__btn">
                <span><?php echo esc_html($ctaLabel); ?></span>
                <?php echo $arrowSvg; ?>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-9') : ?>
    <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--9">
        <div class="ese-card--9__media">
            <?php echo $renderProjImg(); ?>
            <span class="ese-card--9__pill-top"><?php echo esc_html($city); ?></span>
        </div>
        <div class="ese-card--9__body">
            <<?php echo $projHeadingTag; ?> class="ese-card--9__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $projHeadingTag; ?>>
            <div class="ese-card--9__sub"><?php echo esc_html($projectType); ?> · <?php echo esc_html($dateLabel); ?></div>
            <div class="ese-card--9__foot">
                <span class="ese-card--9__chip"><?php echo esc_html($ctaLabel); ?></span>
                <span class="ese-card--9__orb"><?php echo $arrowSvg; ?></span>
            </div>
        </div>
    </a>

<?php elseif ($cardStyle === 'card-10') : ?>
    <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--10">
        <div class="ese-card--10__media">
            <?php echo $renderProjImg(); ?>
            <div class="ese-card--10__curtain">
                <div class="ese-card--10__curtain-cta"><?php echo esc_html($ctaLabel); ?> <?php echo $arrowSvg; ?></div>
            </div>
        </div>
        <div class="ese-card--10__body">
            <div class="ese-card--10__top">
                <span><?php echo esc_html($projectType); ?></span>
                <span><?php echo esc_html($city); ?></span>
            </div>
            <<?php echo $projHeadingTag; ?> class="ese-card--10__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $projHeadingTag; ?>>
            <div class="ese-card--10__foot">
                <span><?php esc_html_e('تاریخ اتمام', 'erfansanat'); ?></span>
                <strong><?php echo esc_html($dateLabel); ?></strong>
            </div>
        </div>
    </a>

<?php else : ?>
    <!-- Style 1 (card-1): Architectural Clean -->
    <article class="ese-card ese-card--1 relative">
        <div class="ese-card--1__media">
            <?php echo $renderProjImg(); ?>
            <span class="ese-card--1__badge-br"><?php echo esc_html($city); ?></span>
        </div>
        <div class="ese-card--1__body">
            <div class="ese-card--1__meta">
                <span><?php echo esc_html($projectType); ?> · <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html($dateLabel); ?></time></span>
            </div>
            <<?php echo $projHeadingTag; ?> class="ese-card--1__title ese-card__line-clamp-2"><a href="<?php echo esc_url($permalink); ?>" class="after:absolute after:inset-0 after:z-10"><?php echo esc_html($title); ?></a></<?php echo $projHeadingTag; ?>>
            <p class="ese-card--1__desc ese-card__line-clamp-2"><?php echo esc_html($excerpt); ?></p>
            <div class="ese-card--1__foot">
                <span><?php echo esc_html($ctaLabel); ?></span>
                <?php echo $arrowSvg; ?>
            </div>
        </div>
    </article>
<?php endif; ?>
