<?php
/**
 * Project Card Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$projectId = $args['id'] ?? get_the_ID();
$title     = $args['title'] ?? get_the_title($projectId);
$permalink = $args['permalink'] ?? get_permalink($projectId);
$imgUrl    = $args['image'] ?? (get_the_post_thumbnail_url($projectId, 'medium_large') ?: es_asset('images/light-element.jpg'));

// City term
$city = $args['city'] ?? '';
if (empty($city)) {
    $cities = get_the_terms($projectId, 'city');
    if (!empty($cities) && !is_wp_error($cities)) {
        $city = $cities[0]->name;
    } else {
        $city = __('اصفهان', 'erfansanat');
    }
}

// Project type & finish time
$projectType = $args['type'] ?? '';
if (empty($projectType)) {
    $types = get_the_terms($projectId, 'project_type');
    if (!empty($types) && !is_wp_error($types)) {
        $projectType = $types[0]->name;
    } else {
        $projectType = __('المان‌های نوری', 'erfansanat');
    }
}

$finishTimeRaw = $args['finish_time'] ?? get_post_meta($projectId, 'finish-pro-time', true);
if (empty($finishTimeRaw)) {
    $finishTimeRaw = get_the_date('Y', $projectId);
}

// Convert English digits to Persian digits
$toFa = function($str) {
    return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string)$str);
};

$jalaliMonths = [
    1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
    5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
    9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
];

$dateLabel = '';
if (preg_match('/^(\d{4})\/(\d{1,2})(?:\/(\d{1,2}))?/', trim((string)$finishTimeRaw), $dm)) {
    $y = $dm[1];
    $m = (int)$dm[2];
    $monthName = $jalaliMonths[$m] ?? '';
    $dateLabel = $monthName ? ($monthName . ' ' . $toFa($y)) : sprintf(__('سال %s', 'erfansanat'), $toFa($y));
} elseif (preg_match('/^(\d{4})$/', trim((string)$finishTimeRaw), $dm)) {
    $dateLabel = sprintf(__('سال %s', 'erfansanat'), $toFa($dm[1]));
} elseif (!empty($finishTimeRaw)) {
    $dateLabel = $toFa($finishTimeRaw);
} else {
    $dateLabel = __('تکمیل‌شده', 'erfansanat');
}
?>

<a href="<?php echo esc_url($permalink); ?>" class="card-light group flex h-full flex-col justify-between rounded-2xl p-3">
    <div>
        <div class="relative aspect-[4/3] w-full overflow-hidden rounded-xl bg-slate-900">
            <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-transparent to-transparent"></div>
            <span class="absolute bottom-2.5 right-2.5 rounded-md bg-slate-950/55 px-2 py-0.5 text-[10.5px] font-extrabold text-white backdrop-blur-xs">
                <?php echo esc_html($city); ?>
            </span>
        </div>
        <div class="mt-3 px-1">
            <div class="text-[11px] font-bold text-emerald-700 tabular-nums">
                <?php echo esc_html($projectType); ?> · <?php echo esc_html($dateLabel); ?>
            </div>
            <h4 class="mt-1 line-clamp-2 min-h-[2.5rem] text-right text-xs sm:text-[13px] leading-5 font-extrabold text-slate-900 transition-colors group-hover:text-emerald-700">
                <?php echo esc_html($title); ?>
            </h4>
        </div>
    </div>
    <div class="mt-3 flex items-center justify-between border-t border-slate-100 px-1 pt-2.5 text-[11px] font-bold text-slate-500 group-hover:text-emerald-700">
        <span><?php esc_html_e('مشاهده جزئیات پروژه', 'erfansanat'); ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
    </div>
</a>
