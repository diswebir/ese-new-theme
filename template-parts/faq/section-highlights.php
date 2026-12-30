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

$topicIcons = [
    // 0: Ordering / Procurement
    '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect width="6" height="4" x="9" y="3" rx="1"/><path d="m9 14 2 2 4-4"/></svg>',
    // 1: Lighting Products & Standards
    '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>',
    // 2: Technical Support & Warranty
    '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>',
    // 3: Company & Municipal Projects
    '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>',
];
?>
<section class="es-faq-highlights mx-auto max-w-[1300px] px-5 pt-8 lg:px-8 lg:pt-10">
    <div class="es-faq-highlights-grid">
        <?php foreach ($cards as $cardIdx => $card) :
            $countFa = $card['count'] > 0
                ? (function_exists('es_fa_num') ? es_fa_num((string) $card['count']) : (string) $card['count'])
                : '';
            $iconSvg = $topicIcons[$cardIdx % count($topicIcons)];
        ?>
            <button type="button" class="es-faq-topic-card" data-faq-jump-cat="<?php echo esc_attr($card['cat_key']); ?>">
                <span class="es-faq-topic-top">
                    <span class="es-faq-topic-icon" aria-hidden="true">
                        <?php echo $iconSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG icon from the template's own list ?>
                    </span>
                    <?php if ($countFa !== '') : ?>
                        <span class="es-faq-topic-count tabular-nums"><?php echo esc_html($countFa); ?> <?php esc_html_e('سوال', 'erfansanat'); ?></span>
                    <?php endif; ?>
                </span>
                <span class="es-faq-topic-content">
                    <span class="es-faq-topic-title"><?php echo esc_html($card['title']); ?></span>
                    <?php if ($card['desc'] !== '') : ?>
                        <span class="es-faq-topic-desc"><?php echo esc_html($card['desc']); ?></span>
                    <?php endif; ?>
                </span>
                <span class="es-faq-topic-go" aria-hidden="true">
                    <span><?php esc_html_e('مشاهده پرسش‌ها', 'erfansanat'); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                </span>
            </button>
        <?php endforeach; ?>
    </div>
</section>
