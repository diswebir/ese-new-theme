<?php
/**
 * Shared Model 1 Single-Line Minimal Scrollable Breadcrumb Component.
 *
 * @package ErfanSanat\Theme
 *
 * @var array{
 *     items?: array<int, array{label: string, url?: string|null}>,
 *     class?: string
 * } $args
 */

defined('ABSPATH') || exit;

$items      = isset($args['items']) && is_array($args['items']) ? $args['items'] : [];
// One source with the BreadcrumbList schema; template-passed items only cover pages without a trail.
if (class_exists(\ErfanSanat\Theme\SEO\BreadcrumbTrail::class)) {
    $sharedTrail = \ErfanSanat\Theme\SEO\BreadcrumbTrail::forCurrentRequest();
    if ($sharedTrail !== []) {
        $items = \ErfanSanat\Theme\SEO\BreadcrumbTrail::toVisualItems($sharedTrail);
    }
}
$extraClass = isset($args['class']) ? trim((string) $args['class']) : '';
$navClass   = trim('es-breadcrumb no-scrollbar ' . $extraClass);
?>
<nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="<?php echo esc_attr($navClass); ?>">
    <ol class="flex items-center gap-1.5 list-none m-0 p-0">
        <li class="inline-flex items-center">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="es-breadcrumb__home" aria-label="<?php esc_attr_e('صفحه اصلی', 'erfansanat'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-700" aria-hidden="true">
                    <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path>
                    <path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                <span class="hidden sm:inline"><?php esc_html_e('صفحه اصلی', 'erfansanat'); ?></span>
            </a>
        </li>

        <?php foreach ($items as $item) :
            $label = isset($item['label']) ? trim(wp_strip_all_tags((string) $item['label'])) : '';
            $url   = isset($item['url']) ? trim((string) $item['url']) : '';
            if ($label === '') {
                continue;
            }
        ?>
            <li class="inline-flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"></path>
                </svg>
                <?php if ($url !== '') : ?>
                    <a href="<?php echo esc_url($url); ?>" class="es-breadcrumb__link"><?php echo esc_html($label); ?></a>
                <?php else : ?>
                    <span aria-current="page" class="es-breadcrumb__current"><?php echo esc_html($label); ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
