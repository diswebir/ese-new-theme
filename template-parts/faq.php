<?php
/** Accessible FAQ; native details works with JavaScript disabled. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
use ErfanSanat\Theme\Meta\Keys;
defined('ABSPATH') || exit;
if ('post' === ($args['object'] ?? 'post') && post_password_required((int) ($args['id'] ?? get_the_ID()))) { return; }
$rows = Content::rows((int) ($args['id'] ?? get_the_ID()), Keys::REPEATER_FAQ, array('name_question', 'answer_question'), $args['object'] ?? 'post');
$rows = array_filter($rows, static fn(array $row): bool => '' !== trim($row['name_question']) && '' !== trim($row['answer_question']));
if (!$rows) { return; }
?>
<section class="my-10 space-y-4" aria-label="<?php esc_attr_e('پرسش‌های متداول', 'erfansanat-pro'); ?>">
<h2 class="es-section-title"><?php esc_html_e('پرسش‌های متداول', 'erfansanat-pro'); ?></h2>
<?php foreach ($rows as $row) : ?>
<details class="es-card p-5"><summary class="cursor-pointer font-bold"><?php echo esc_html($row['name_question']); ?></summary><div class="es-prose mt-4"><?php echo wp_kses_post(wpautop($row['answer_question'])); ?></div></details>
<?php endforeach; ?>
</section>
