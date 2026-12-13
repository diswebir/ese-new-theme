<?php
/**
 * FAQ Page Section: Categorized Accordions Directory
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$faqData           = function_exists('es_get_faq_page_data') ? es_get_faq_page_data() : ['categories' => [], 'total_items' => 0];
$categories        = $faqData['categories'] ?? [];
$totalItems        = (int) ($faqData['total_items'] ?? 0);
$layout            = (string) es_opt('faq_page_layout', 'sidebar');
if (!in_array($layout, ['sidebar', 'tabs'], true)) {
    $layout = 'sidebar';
}
$catFilterEnabled  = !function_exists('es_is_on') || es_is_on('faq_page_category_filter_enabled', true);
$expandAllEnabled  = !function_exists('es_is_on') || es_is_on('faq_page_expand_all_enabled', true);
$firstOpen         = !function_exists('es_is_on') || es_is_on('faq_page_first_open', true);
$singleOpen        = function_exists('es_is_on') && es_is_on('faq_page_single_open', false);
$copyLinkEnabled   = !function_exists('es_is_on') || es_is_on('faq_page_copy_link_enabled', true);
$emptyTitle        = (string) es_opt('faq_page_empty_title', __('نتیجه‌ای برای جستجوی شما یافت نشد', 'erfansanat'));
$emptyDesc         = (string) es_opt('faq_page_empty_desc', __('واژه دیگری را امتحان کنید یا مستقیماً با کارشناسان فنی عرفان صنعت تماس بگیرید.', 'erfansanat'));
$totalItemsFa      = function_exists('es_fa_num') ? es_fa_num((string) $totalItems) : (string) $totalItems;
?>
<section
    id="es-faq-directory"
    class="es-faq-directory mx-auto max-w-[1300px] px-5 py-10 lg:px-8 lg:py-14"
    data-faq-directory="true"
    data-faq-layout="<?php echo esc_attr($layout); ?>"
    data-faq-single-open="<?php echo $singleOpen ? '1' : '0'; ?>"
    data-faq-first-open="<?php echo $firstOpen ? '1' : '0'; ?>"
>
    <div class="es-faq-shell <?php echo ($layout === 'sidebar' && $catFilterEnabled && count($categories) > 1) ? 'es-faq-shell--sidebar' : 'es-faq-shell--tabs'; ?>">

        <?php if ($catFilterEnabled && !empty($categories)) : ?>
            <aside class="es-faq-nav-wrap" aria-label="<?php esc_attr_e('دسته‌بندی سوالات متداول', 'erfansanat'); ?>">
                <div class="es-faq-nav-card">
                    <div class="es-faq-nav-title"><?php esc_html_e('دسته‌بندی موضوعی', 'erfansanat'); ?></div>
                    <div class="es-faq-cat-list" role="tablist" aria-label="<?php esc_attr_e('فیلتر دسته‌بندی سوالات', 'erfansanat'); ?>">
                        <button
                            type="button"
                            role="tab"
                            aria-selected="true"
                            class="es-faq-cat-btn is-active"
                            data-faq-cat="all"
                        >
                            <span class="es-faq-cat-label"><?php esc_html_e('همه پرسش‌ها', 'erfansanat'); ?></span>
                            <span class="es-faq-cat-count"><?php echo esc_html($totalItemsFa); ?></span>
                        </button>

                        <?php foreach ($categories as $catKey => $catData) :
                            $catCountFa = function_exists('es_fa_num') ? es_fa_num((string) $catData['count']) : (string) $catData['count'];
                        ?>
                            <button
                                type="button"
                                role="tab"
                                aria-selected="false"
                                class="es-faq-cat-btn"
                                data-faq-cat="<?php echo esc_attr($catKey); ?>"
                            >
                                <span class="es-faq-cat-label"><?php echo esc_html($catData['title']); ?></span>
                                <span class="es-faq-cat-count"><?php echo esc_html($catCountFa); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="es-faq-nav-support">
                        <div class="es-faq-nav-support__title"><?php esc_html_e('پشتیبانی فنی مستقیم', 'erfansanat'); ?></div>
                        <p class="es-faq-nav-support__desc"><?php esc_html_e('پاسخ سوال خود را پیدا نکردید؟ با کارشناسان کارخانه تماس بگیرید.', 'erfansanat'); ?></p>
                        <a href="#faq-contact" class="es-faq-nav-support__btn">
                            <span><?php esc_html_e('ارتباط با کارشناسان', 'erfansanat'); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                        </a>
                    </div>
                </div>
            </aside>
        <?php endif; ?>

        <div class="es-faq-main">
            <div class="es-faq-toolbar">
                <div class="es-faq-toolbar-meta">
                    <span class="es-faq-toolbar-heading" data-faq-active-title><?php esc_html_e('همه پرسش‌ها و پاسخ‌ها', 'erfansanat'); ?></span>
                    <span class="es-faq-toolbar-count" data-faq-visible-count="<?php echo esc_attr((string) $totalItems); ?>">
                        <?php echo esc_html($totalItemsFa); ?> <?php esc_html_e('مورد', 'erfansanat'); ?>
                    </span>
                </div>

                <?php if ($expandAllEnabled) : ?>
                    <button type="button" class="es-faq-toggle-all-btn" data-faq-toggle-all="true" data-state="collapsed">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                        <span data-faq-toggle-all-label><?php esc_html_e('باز کردن همه', 'erfansanat'); ?></span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="es-faq-groups">
                <?php
                $renderedIndex = 0;
                foreach ($categories as $catKey => $catData) :
                    $catCountFa = function_exists('es_fa_num') ? es_fa_num((string) $catData['count']) : (string) $catData['count'];
                ?>
                    <div class="es-faq-group" data-faq-group="<?php echo esc_attr($catKey); ?>">
                        <div class="es-faq-group-header">
                            <h2 class="es-faq-group-title">
                                <span class="es-faq-group-dot" aria-hidden="true"></span>
                                <span><?php echo esc_html($catData['title']); ?></span>
                            </h2>
                            <span class="es-faq-group-badge"><?php echo esc_html($catCountFa); ?> <?php esc_html_e('پرسش', 'erfansanat'); ?></span>
                        </div>

                        <div class="es-faq-list">
                            <?php foreach ($catData['items'] as $item) :
                                $renderedIndex++;
                                $isOpen     = ($firstOpen && $renderedIndex === 1);
                                $itemId     = $item['id'];
                                $btnId      = 'faq-btn-' . sanitize_key($itemId);
                                $panelId    = 'faq-panel-' . sanitize_key($itemId);
                                $numFa      = function_exists('es_fa_num') ? es_fa_num((string) $item['index']) : (string) $item['index'];
                                $searchBlob = $item['category'] . ' ' . $item['q'] . ' ' . $item['a'];
                            ?>
                                <article
                                    id="<?php echo esc_attr($itemId); ?>"
                                    class="es-gen-faq-item es-faq-item<?php echo $isOpen ? ' is-open' : ''; ?>"
                                    data-faq-item-cat="<?php echo esc_attr($catKey); ?>"
                                    data-faq-search-text="<?php echo esc_attr($searchBlob); ?>"
                                >
                                    <h3 class="es-faq-q-heading">
                                        <button
                                            type="button"
                                            id="<?php echo esc_attr($btnId); ?>"
                                            aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>"
                                            aria-controls="<?php echo esc_attr($panelId); ?>"
                                            class="es-gen-faq-btn es-faq-trigger"
                                        >
                                            <span class="es-faq-q-wrap">
                                                <span class="es-faq-q-num" aria-hidden="true"><?php echo esc_html($numFa); ?></span>
                                                <span class="es-faq-q-text"><?php echo esc_html($item['q']); ?></span>
                                            </span>
                                            <span class="es-faq-icon" aria-hidden="true">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                            </span>
                                        </button>
                                    </h3>

                                    <div
                                        id="<?php echo esc_attr($panelId); ?>"
                                        role="region"
                                        aria-labelledby="<?php echo esc_attr($btnId); ?>"
                                        class="es-gen-faq-body es-faq-panel<?php echo $isOpen ? ' is-open' : ''; ?>"
                                    >
                                        <div class="es-faq-panel-inner">
                                            <div class="es-faq-answer">
                                                <p><?php echo wp_kses(nl2br(esc_html($item['a'])), ['br' => []]); ?></p>
                                            </div>
                                            <?php if ($copyLinkEnabled) : ?>
                                                <div class="es-faq-item-actions">
                                                    <button
                                                        type="button"
                                                        class="es-faq-copy-btn"
                                                        data-faq-copy-link="#<?php echo esc_attr($itemId); ?>"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                                        <span><?php esc_html_e('کپی لینک مستقیم', 'erfansanat'); ?></span>
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="es-faq-empty-state" class="es-faq-empty" hidden>
                <div class="es-faq-empty-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M8 11h6"/></svg>
                </div>
                <h3 class="es-faq-empty-title"><?php echo esc_html($emptyTitle); ?></h3>
                <p class="es-faq-empty-desc"><?php echo esc_html($emptyDesc); ?></p>
                <div class="es-faq-empty-actions">
                    <button type="button" class="es-faq-reset-btn" data-faq-reset-filters="true">
                        <?php esc_html_e('پاک کردن جستجو و نمایش همه سوالات', 'erfansanat'); ?>
                    </button>
                    <a href="<?php echo esc_url(function_exists('es_get_page_url') ? es_get_page_url('contact', '/contact/') : home_url('/contact/')); ?>" class="es-faq-empty-contact">
                        <?php esc_html_e('تماس با کارشناسان', 'erfansanat'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
