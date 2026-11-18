<?php
/**
 * Project card — static-mirror card-light skin, plus opt-in compact/editorial.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Core\Ux;
use ErfanSanatPro\Core\ViewCounter;
use ErfanSanatPro\Support\Meta;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$style     = Ux::cardStyle('projects');
$imgClass  = $style === 'compact'
    ? 'h-full w-full object-cover'
    : 'h-full w-full object-cover transition-transform duration-[1.2s] group-hover:scale-110';
$thumb     = Ux::thumbnail($id, 'esp-card', $imgClass, $title);
$city      = esp_bool('projects.show_city', true) ? get_the_term_list($id, 'city', '', '، ') : '';
$type      = esp_bool('projects.show_type', true) ? get_the_term_list($id, 'project_type', '', '، ') : '';
$excerptN  = max(8, min(80, esp_int('projects.excerpt_length', 22)));
$excerpt   = wp_trim_words(wp_strip_all_tags((string) get_post_field('post_excerpt', $id) ?: (string) get_post_field('post_content', $id)), $excerptN);

$meta = static function () use ($type, $city, $id): void {
    if (is_string($type) && $type !== '') {
        echo '<span>' . wp_kses_post($type) . '</span>';
    }
    if (is_string($city) && $city !== '') {
        echo '<span class="mr-2">' . wp_kses_post($city) . '</span>';
    }
    if (esp_bool('projects.card_show_year', false)) {
        echo '<span class="mr-2">' . esc_html(get_the_date('Y', $id)) . '</span>';
    }
    if (esp_bool('projects.show_finish_time', true)) {
        $finish = (string) Meta::get($id, 'finish-pro-time');
        if ($finish !== '') {
            echo '<span class="mr-2">' . esc_html($finish) . '</span>';
        }
    }
    if (esp_bool('projects.show_views', false)) {
        echo '<span>' . esc_html((string) ViewCounter::total($id)) . '</span>';
    }
};

if ($style === 'compact' || $style === 'editorial') {
    $mod = $style === 'compact' ? 'esp-card-ui--compact' : 'esp-card-ui--editorial';
    ?>
<article class="esp-card-ui <?php echo esc_attr($mod); ?>">
    <a href="<?php echo esc_url((string) $permalink); ?>" class="esp-card-ui__link">
        <div class="esp-card-ui__media">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="esp-card-ui__body">
            <h3 class="text-[15px] font-extrabold leading-6 text-slate-900"><?php echo esc_html($title); ?></h3>
            <p class="text-[12px] font-semibold text-slate-500"><?php $meta(); ?></p>
            <?php
            if ($excerpt !== '') {
                echo '<p class="line-clamp-2 text-[12.5px] leading-6 text-slate-500">' . esc_html($excerpt) . '</p>';
            }
            ?>
        </div>
    </a>
</article>
    <?php
    return;
}
?>
<article>
    <a href="<?php echo esc_url((string) $permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem]">
        <div class="relative h-52 overflow-hidden">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="flex flex-1 flex-col gap-2 p-5">
            <h3 class="text-[15px] font-extrabold leading-6 text-slate-900"><?php echo esc_html($title); ?></h3>
            <p class="text-[12px] font-semibold text-slate-500">
                <?php $meta(); ?>
            </p>
            <?php
            if ($excerpt !== '') {
                echo '<p class="line-clamp-2 text-[12.5px] leading-6 text-slate-500">' . esc_html($excerpt) . '</p>';
            }
            ?>
        </div>
    </a>
</article>
