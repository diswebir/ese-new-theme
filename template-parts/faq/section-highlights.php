<?php
/**
 * FAQ Page Section: Quick Topic Highlights Strip
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$faqData    = function_exists('es_get_faq_page_data') ? es_get_faq_page_data() : ['categories' => []];
$categories = $faqData['categories'] ?? [];
$mode       = (string) es_opt('faq_page_highlights_mode', 'auto');
$customRows = function_exists('es_rows') ? es_rows('faq_page_highlights_items') : [];

// Index custom highlight descriptions by category_target and position
$descByTarget = [];
$descByIndex  = [];
foreach ($customRows as $idx => $row) {
    if (!is_array($row)) {
        continue;
    }
    $target = trim((string) ($row['category_target'] ?? ''));
    $desc   = trim((string) ($row['desc'] ?? ''));
    if ($target !== '' && $desc !== '') {
        $descByTarget[$target] = $desc;
    }
    if ($desc !== '') {
        $descByIndex[$idx] = $desc;
    }
}

$catKeyByTitle = [];
foreach ($categories as $catKey => $cat) {
    $catKeyByTitle[$cat['title']] = $catKey;
}

$cards = [];
if ($mode === 'custom' && !empty($customRows)) {
    foreach ($customRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $title  = trim((string) ($row['title'] ?? ''));
        $desc   = trim((string) ($row['desc'] ?? ''));
        $target = trim((string) ($row['category_target'] ?? ''));
        if ($title === '' && $desc === '') {
            continue;
        }
        $catKey = $catKeyByTitle[$target] ?? ($catKeyByTitle[$title] ?? 'all');
        $count  = isset($categories[$catKey]) ? (int) $categories[$catKey]['count'] : 0;
        $cards[] = [
            'title'   => $title ?: $target,
            'desc'    => $desc,
            'cat_key' => $catKey,
            'count'   => $count,
        ];
    }
} else {
    $pos = 0;
    foreach ($categories as $catKey => $cat) {
        $catTitle = $cat['title'];
        $desc     = $descByTarget[$catTitle] ?? ($descByIndex[$pos] ?? '');
        $cards[]  = [
            'title'   => $catTitle,
            'desc'    => $desc,
            'cat_key' => $catKey,
            'count'   => (int) $cat['count'],
        ];
        $pos++;
    }
}

if (empty($cards)) {
    return;
}
?>
<section class="es-faq-highlights mx-auto max-w-[1300px] px-5 pt-10 lg:px-8">
    <div class="es-faq-highlights-wrap">
        <div class="es-faq-highlights-grid">
            <?php foreach ($cards as $card) :
                $countFa = $card['count'] > 0
                    ? (function_exists('es_fa_num') ? es_fa_num((string) $card['count']) : (string) $card['count'])
                    : '';
            ?>
                <button type="button" class="es-faq-topic-card" data-faq-jump-cat="<?php echo esc_attr($card['cat_key']); ?>">
                    <span class="es-faq-topic-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                    </span>
                    <span class="es-faq-topic-content">
                        <span class="es-faq-topic-head">
                            <span class="es-faq-topic-title"><?php echo esc_html($card['title']); ?></span>
                            <?php if ($countFa !== '') : ?>
                                <span class="es-faq-topic-count"><?php echo esc_html($countFa); ?> <?php esc_html_e('سوال', 'erfansanat'); ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if ($card['desc'] !== '') : ?>
                            <span class="es-faq-topic-desc"><?php echo esc_html($card['desc']); ?></span>
                        <?php endif; ?>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>
