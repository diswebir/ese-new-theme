<?php
/**
 * Project card — static-mirror card-light skin.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Core\ViewCounter;
use ErfanSanatPro\Support\Meta;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$thumb     = get_the_post_thumbnail($id, 'esp-card', [
    'class' => 'h-full w-full object-cover transition-transform duration-[1.2s] group-hover:scale-110',
]);
$city      = get_the_term_list($id, 'city', '', '، ');
?>
<article>
    <a href="<?php echo esc_url((string) $permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem]">
        <div class="relative h-52 overflow-hidden">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="flex flex-1 flex-col gap-2 p-5">
            <h3 class="text-[15px] font-extrabold leading-6 text-slate-900"><?php echo esc_html($title); ?></h3>
            <p class="text-[12px] font-semibold text-slate-500">
                <?php
                if (is_string($city) && $city !== '') {
                    echo wp_kses_post($city);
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
                ?>
            </p>
        </div>
    </a>
</article>
