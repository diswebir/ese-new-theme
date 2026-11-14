<?php
/**
 * Project card.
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
$thumb     = get_the_post_thumbnail($id, 'esp-card');
$city      = get_the_term_list($id, 'city', '', '، ');
?>
<article class="esp-card-item">
    <a class="esp-card-item__media" href="<?php echo esc_url((string) $permalink); ?>">
        <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </a>
    <div class="esp-card-item__body">
        <h3><a href="<?php echo esc_url((string) $permalink); ?>"><?php echo esc_html($title); ?></a></h3>
        <p class="esp-card-item__meta">
            <?php
            if (is_string($city) && $city !== '') {
                echo wp_kses_post($city);
            }
            if (esp_bool('projects.show_finish_time', true)) {
                $finish = (string) Meta::get($id, 'finish-pro-time');
                if ($finish !== '') {
                    echo '<span>' . esc_html($finish) . '</span>';
                }
            }
            if (esp_bool('projects.show_views', false)) {
                echo '<span>' . esc_html((string) ViewCounter::total($id)) . '</span>';
            }
            ?>
        </p>
    </div>
</article>
