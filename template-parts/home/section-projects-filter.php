<?php
/**
 * Home Section: section-projects-filter
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultShowcaseCards = [
    [
        'num'   => '۰۱',
        'badge' => __('کمانی · نیم‌آرک · ۹۰ درجه · مربعی', 'erfansanat'),
        'title' => __('تونل نوری شهری', 'erfansanat'),
        'desc'  => __('مسیرهای عبوری با جلوه‌ای چشم‌نواز؛ از ورودی بوستان‌ها تا جشنواره‌های شهری با سازه‌های فولادی و پلی‌کربنات ضدضربه', 'erfansanat'),
        'url'   => '/projects/half-arch-tunnel-alborz/',
        'image' => 'images/light-tunnel.jpg',
    ],
    [
        'num'   => '۰۲',
        'badge' => __('المان حجمی سه‌بعدی · فول‌کالر', 'erfansanat'),
        'title' => __('گوی و المان حجمی نورانی', 'erfansanat'),
        'desc'  => __('کره‌ها و حجم‌های نوری درخشان در نقطه کانونی میادین و فضاهای باز شهری', 'erfansanat'),
        'url'   => '/projects/esfahan-shohada-square/',
        'image' => 'images/light-sphere.jpg',
    ],
    [
        'num'   => '۰۳',
        'badge' => __('سازه‌های نوری اختصاصی · استاندارد IP68', 'erfansanat'),
        'title' => __('درخت و المان نوری هوشمند', 'erfansanat'),
        'desc'  => __('طراحی و ساخت المان‌های نوری منحصربه‌فرد با هویت بصری ماندگار برای شهرداری‌ها', 'erfansanat'),
        'url'   => '/projects/artam-tree-midan/',
        'image' => 'images/light-element.jpg',
    ],
];

$allOptions         = function_exists('es_option') ? es_option() : [];
$cardsExplicitlySet = is_array($allOptions) && array_key_exists('projects_filter_cards', $allOptions);
$showcaseCards      = function_exists('es_opt') ? es_opt('projects_filter_cards', null) : $defaultShowcaseCards;
if (is_string($showcaseCards)) {
    $decodedCards  = json_decode($showcaseCards, true);
    $showcaseCards = is_array($decodedCards) ? $decodedCards : [];
}
if (!is_array($showcaseCards)) {
    $showcaseCards = [];
}
if (!$cardsExplicitlySet && empty($showcaseCards)) {
    $showcaseCards = $defaultShowcaseCards;
}

$resolveShowcaseUrl = static function (string $rawUrl): string {
    $trimmed = trim($rawUrl);
    if ($trimmed === '') {
        return '';
    }
    if (function_exists('es_resolve_url')) {
        return es_resolve_url($trimmed, '');
    }
    if (preg_match('#^(https?:)?//#i', $trimmed)) {
        return $trimmed;
    }
    return home_url('/' . ltrim($trimmed, '/'));
};

$renderShowcaseImage = static function (string $rawImage, string $alt, string $fallbackRel): string {
    $raw        = trim($rawImage);
    $fallback   = function_exists('es_asset') ? es_asset($fallbackRel) : $fallbackRel;
    $attId      = (ctype_digit($raw) && (int) $raw > 0) ? (int) $raw : 0;
    $imgAttrs   = [
        'alt'     => $alt,
        'loading' => 'lazy',
        'class'   => 'absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105',
    ];

    if ($attId > 0) {
        if (function_exists('es_render_image')) {
            return es_render_image($attId, $fallback, 'large', $imgAttrs);
        }
        if (function_exists('wp_get_attachment_image_url')) {
            $attUrl = (string) wp_get_attachment_image_url($attId, 'large');
            if ($attUrl !== '') {
                return '<img src="' . esc_url($attUrl) . '"' . es_image_size_attributes($attUrl) . ' alt="' . esc_attr($alt) . '" loading="lazy" class="' . esc_attr($imgAttrs['class']) . '"/>';
            }
        }
    }

    $resolvedUrl = $fallback;
    if ($raw !== '' && $attId === 0) {
        if (preg_match('/^(javascript|vbscript|data):/i', $raw)) {
            $resolvedUrl = $fallback;
        } elseif (preg_match('#^(https?:)?//#i', $raw)) {
            $resolvedUrl = $raw;
        } elseif (str_starts_with($raw, '/') && !str_starts_with($raw, '//')) {
            $resolvedUrl = home_url($raw);
        } else {
            $rel         = ltrim((string) (preg_replace('#^assets/#', '', $raw) ?? $raw), '/');
            $resolvedUrl = function_exists('es_asset') ? es_asset($rel) : $rel;
        }
    }

    return '<img src="' . esc_url($resolvedUrl) . '"' . es_image_size_attributes($resolvedUrl) . ' alt="' . esc_attr($alt) . '" loading="lazy" class="' . esc_attr($imgAttrs['class']) . '"/>';
};

$renderShowcaseCard = static function (array $card, int $idx, string $variant = 'grid') use ($resolveShowcaseUrl, $renderShowcaseImage, $defaultShowcaseCards): string {
    $fallbackCard = $defaultShowcaseCards[$idx] ?? $defaultShowcaseCards[0];
    $numRaw       = trim((string) ($card['num'] ?? ''));
    if ($numRaw === '') {
        $padded = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
        $numRaw = function_exists('es_fa_num') ? es_fa_num($padded) : $padded;
    }
    $badge      = trim((string) ($card['badge'] ?? ''));
    $title      = trim((string) ($card['title'] ?? ''));
    $desc       = trim((string) ($card['desc'] ?? ''));
    $href       = $resolveShowcaseUrl((string) ($card['url'] ?? ''));
    $fallbackIm = (string) ($fallbackCard['image'] ?? 'images/light-tunnel.jpg');
    $imgHtml    = $renderShowcaseImage((string) ($card['image'] ?? ''), $title, $fallbackIm);

    $variantStyles = [
        'lead' => [
            'minH'  => 'min-h-[340px] sm:min-h-[420px] lg:min-h-[540px]',
            'title' => 'font-black tracking-tight text-white text-xl sm:text-2xl lg:text-3xl',
            'desc'  => 'max-w-lg text-xs sm:text-[13px] font-medium leading-6 text-slate-200/90',
        ],
        'side' => [
            'minH'  => 'min-h-[235px] sm:min-h-[258px]',
            'title' => 'font-black tracking-tight text-white text-lg sm:text-xl',
            'desc'  => 'text-xs sm:text-[13px] font-medium leading-6 text-slate-200/90',
        ],
        'panoramic' => [
            'minH'  => 'min-h-[280px] sm:min-h-[340px] lg:min-h-[380px]',
            'title' => 'font-black tracking-tight text-white text-xl sm:text-2xl lg:text-3xl',
            'desc'  => 'max-w-2xl text-xs sm:text-[13px] font-medium leading-6 text-slate-200/90',
        ],
        'medium' => [
            'minH'  => 'min-h-[260px] sm:min-h-[310px] lg:min-h-[360px]',
            'title' => 'font-black tracking-tight text-white text-xl sm:text-2xl',
            'desc'  => 'max-w-lg text-xs sm:text-[13px] font-medium leading-6 text-slate-200/90',
        ],
        'grid' => [
            'minH'  => 'min-h-[250px] sm:min-h-[280px] lg:min-h-[300px]',
            'title' => 'font-black tracking-tight text-white text-lg sm:text-xl',
            'desc'  => 'text-xs sm:text-[13px] font-medium leading-6 text-slate-200/90',
        ],
    ];
    $styleCfg = $variantStyles[$variant] ?? $variantStyles['grid'];
    $cardMinH = $styleCfg['minH'];
    $titleCls = $styleCfg['title'];
    $descCls  = $styleCfg['desc'];

    $cardCls = 'card-glow group relative block h-full w-full overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-950 ' . $cardMinH;
    $tagName = $href !== '' ? 'a' : 'div';
    $hrefAttr = $href !== '' ? ' href="' . esc_url($href) . '"' : '';

    ob_start();
    ?>
    <<?php echo $tagName . $hrefAttr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?> class="<?php echo esc_attr($cardCls); ?>">
        <?php echo $imgHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderShowcaseImage() (es_render_image/esc_url/esc_attr) ?>
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/35 to-slate-950/15"></div>
        <div class="absolute inset-x-0 top-0 flex items-center justify-between p-5 sm:p-6">
            <?php if ($href !== '') : ?>
            <span class="grid h-10 w-10 place-items-center rounded-2xl border border-white/25 bg-slate-950/60 text-white backdrop-blur-md transition-colors duration-300 group-hover:border-emerald-400 group-hover:bg-emerald-600"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4.5 w-4.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg></span>
            <?php else : ?>
            <span></span>
            <?php endif; ?>
            <?php if ($numRaw !== '') : ?>
            <span class="text-sm font-black tracking-wider text-white/75 tabular-nums"><?php echo esc_html($numRaw); ?></span>
            <?php endif; ?>
        </div>
        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-1.5 p-5 sm:p-7">
            <?php if ($badge !== '') : ?>
            <span class="text-xs font-bold text-emerald-300"><?php echo esc_html($badge); ?></span>
            <?php endif; ?>
            <?php if ($title !== '') : ?>
            <h3 class="<?php echo esc_attr($titleCls); ?>"><?php echo esc_html($title); ?></h3>
            <?php endif; ?>
            <?php if ($desc !== '') : ?>
            <p class="<?php echo esc_attr($descCls); ?>"><?php echo esc_html($desc); ?></p>
            <?php endif; ?>
        </div>
    </<?php echo $tagName; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?>>
    <?php
    return trim((string) ob_get_clean());
};

$formatAnimDelay = static function (int $idx): string {
    $delay = number_format(0.05 + ($idx * 0.05), 2, '.', '');
    return str_contains($delay, '.') ? rtrim(rtrim($delay, '0'), '.') : $delay;
};

$kickerText = function_exists('es_opt') ? (string) es_opt('projects_filter_kicker', __('کارنامه اجرایی در سراسر ایران', 'erfansanat')) : __('کارنامه اجرایی در سراسر ایران', 'erfansanat');
$titleText  = function_exists('es_opt') ? (string) es_opt('projects_filter_title', __('پروژه‌های شاخص نورپردازی شهری و المان‌های نوری', 'erfansanat')) : __('پروژه‌های شاخص نورپردازی شهری و المان‌های نوری', 'erfansanat');
$descText   = function_exists('es_opt') ? (string) es_opt('projects_filter_desc', __('اجرای بیش از ۵۰۰ پروژه شاخص نورپردازی پل‌ها، میادین، بوستان‌ها و معابر در کلان‌شهرهای کشور.', 'erfansanat')) : __('اجرای بیش از ۵۰۰ پروژه شاخص نورپردازی پل‌ها، میادین، بوستان‌ها و معابر در کلان‌شهرهای کشور.', 'erfansanat');
$validCards = array_values(array_filter($showcaseCards, 'is_array'));
$cardCount  = count($validCards);
?>
<section id="projects" class="relative z-10 mx-auto max-w-[1300px] scroll-mt-24 px-4 pt-12 pb-8 sm:px-6 sm:pt-16 sm:pb-10 lg:px-8">
    <div class="flex max-w-2xl flex-col gap-3 items-center text-center mx-auto">
        <?php if (trim($kickerText) !== '') : ?>
        <div data-custom="0">
            <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html($kickerText); ?></span>
            </div>
        </div>
        <?php endif; ?>
        <?php if (trim($titleText) !== '') : ?>
        <div data-custom="0.06">
            <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post($titleText); ?></h2>
        </div>
        <?php endif; ?>
        <?php if (trim($descText) !== '') : ?>
        <div data-custom="0.12">
            <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($descText); ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($cardCount === 1) : ?>
    <div data-projects-layout="single" data-projects-count="1" class="mt-8 sm:mt-10 grid gap-4 sm:gap-5 lg:grid-cols-5 lg:items-stretch">
        <div class="flex h-full flex-col lg:col-span-5" data-custom="0.05">
            <?php echo $renderShowcaseCard($validCards[0], 0, 'lead'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
    </div>
    <?php elseif ($cardCount === 2) : ?>
    <div data-projects-layout="duo" data-projects-count="2" class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:items-stretch">
        <?php foreach ($validCards as $cIdx => $cardItem) : ?>
        <div class="flex h-full flex-col" data-custom="<?php echo esc_attr($formatAnimDelay($cIdx)); ?>">
            <?php echo $renderShowcaseCard($cardItem, $cIdx, 'medium'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php elseif ($cardCount === 3) : ?>
    <div data-projects-layout="bento-3" data-projects-count="3" class="mt-8 sm:mt-10 grid gap-4 sm:gap-5 lg:grid-cols-5 lg:items-stretch">
        <div class="flex h-full flex-col lg:col-span-3" data-custom="0.05">
            <?php echo $renderShowcaseCard($validCards[0], 0, 'lead'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <div class="flex h-full flex-col gap-4 sm:gap-5 lg:col-span-2">
            <?php for ($i = 1; $i < 3; $i++) : ?>
            <div class="flex flex-1 flex-col" data-custom="<?php echo esc_attr($formatAnimDelay($i)); ?>">
                <?php echo $renderShowcaseCard($validCards[$i], $i, 'side'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php elseif ($cardCount === 4 || ($cardCount >= 6 && $cardCount % 3 === 1)) :
        $layoutTag = ($cardCount === 4) ? 'mosaic-4' : 'mosaic-1-plus-3n';
    ?>
    <div data-projects-layout="<?php echo esc_attr($layoutTag); ?>" data-projects-count="<?php echo esc_attr((string) $cardCount); ?>" class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 lg:items-stretch">
        <div class="flex h-full flex-col sm:col-span-2 lg:col-span-3" data-custom="0.05">
            <?php echo $renderShowcaseCard($validCards[0], 0, 'panoramic'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php for ($i = 1; $i < $cardCount; $i++) : ?>
        <div class="flex h-full flex-col" data-custom="<?php echo esc_attr($formatAnimDelay($i)); ?>">
            <?php echo $renderShowcaseCard($validCards[$i], $i, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php endfor; ?>
    </div>
    <?php elseif ($cardCount === 5 || ($cardCount >= 6 && $cardCount % 3 === 2)) :
        $layoutTag = ($cardCount === 5) ? 'split-5' : 'split-2-plus-3n';
    ?>
    <div data-projects-layout="<?php echo esc_attr($layoutTag); ?>" data-projects-count="<?php echo esc_attr((string) $cardCount); ?>" class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-6 lg:items-stretch">
        <?php for ($i = 0; $i < 2; $i++) : ?>
        <div class="flex h-full flex-col lg:col-span-3" data-custom="<?php echo esc_attr($formatAnimDelay($i)); ?>">
            <?php echo $renderShowcaseCard($validCards[$i], $i, 'medium'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php endfor; ?>
        <?php for ($i = 2; $i < $cardCount; $i++) : ?>
        <div class="flex h-full flex-col lg:col-span-2" data-custom="<?php echo esc_attr($formatAnimDelay($i)); ?>">
            <?php echo $renderShowcaseCard($validCards[$i], $i, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php endfor; ?>
    </div>
    <?php elseif ($cardCount >= 6) : ?>
    <div data-projects-layout="grid-3n" data-projects-count="<?php echo esc_attr((string) $cardCount); ?>" class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 lg:items-stretch">
        <?php foreach ($validCards as $cIdx => $cardItem) : ?>
        <div class="flex h-full flex-col" data-custom="<?php echo esc_attr($formatAnimDelay($cIdx)); ?>">
            <?php echo $renderShowcaseCard($cardItem, $cIdx, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card markup from $renderShowcaseCard(), which escapes every value ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
