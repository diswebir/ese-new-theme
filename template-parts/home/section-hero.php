<?php
/**
 * Home Section: section-hero
 *
 * Fully dynamic Hero Section connected to Theme Options:
 * - Corner Notch branding (kicker, title line 1, title line 2)
 * - Quick category & project tags (hero_quick_tags)
 * - Official factory teaser video & info box (hero_video_url, hero_video_poster, hero_teaser_*)
 * - Provincial project scene switcher (hero_scenes)
 * - Bottom showcase tab title (showcase_title)
 * - 7 featured category shortcut cards (hero_category_cards)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

// 1. Visual Style & Branding Notch
$heroStyle = (string) es_opt('hero_style', 'classic');
if (!in_array($heroStyle, ['classic', 'liquid_glass'], true)) {
    $heroStyle = 'classic';
}
$isLiquidHero = ($heroStyle === 'liquid_glass');

$heroEseStyle = (string) es_opt('hero_ese_style', 'led_matrix');
if (!in_array($heroEseStyle, ['led_matrix', 'led_ese', 'classic', 'none'], true)) {
    $heroEseStyle = 'led_matrix';
}
$showCenterBrand = ($heroEseStyle !== 'none');
$isLedLogo       = ($heroEseStyle === 'led_matrix');
$isLedWord       = ($heroEseStyle === 'led_ese');
$isLedEse        = ($isLedLogo || $isLedWord);

$heroKicker   = trim((string) es_opt('hero_kicker', 'شرکت دانش‌بنیان'));
$heroTitleL1  = trim((string) es_opt('hero_title_l1', 'عرفان صنعت اصفهان'));
$heroTitleL2  = trim((string) es_opt('hero_title_l2', 'تولیدکننده تجهیزات نورپردازی شهری'));
$hasHeroNotch = ($heroKicker !== '' || $heroTitleL1 !== '' || $heroTitleL2 !== '');

// 2. Media Resolver Helper
$resolveMedia = static function(string $path, string $fallback = ''): string {
    $target = !empty($path) ? trim($path) : $fallback;
    if (empty($target)) {
        return '';
    }
    // Block unsafe protocols like javascript:, data:, vbscript:
    if (preg_match('/^(javascript|vbscript|data):/i', $target)) {
        return '';
    }
    if (ctype_digit($target) && (int) $target > 0) {
        $attId  = (int) $target;
        $attUrl = function_exists('wp_get_attachment_image_url')
            ? (string) wp_get_attachment_image_url($attId, 'full')
            : '';
        if ($attUrl === '' && function_exists('wp_get_attachment_url')) {
            $attUrl = (string) wp_get_attachment_url($attId);
        }
        if ($attUrl !== '') {
            return $attUrl;
        }
        $target = $fallback;
        if ($target === '' || ctype_digit($target)) {
            return '';
        }
    }
    if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://') || str_starts_with($target, '//') || str_starts_with($target, '/')) {
        return function_exists('es_resolve_url') ? es_resolve_url($target, $fallback) : $target;
    }
    return es_asset($target);
};

// Resolve known project and taxonomy routes against published site content.
$resolveHeroLink = static function (string $url): string {
    $url = trim($url);
    if ($url === '' || $url === '#') {
        return '';
    }
    $host = wp_parse_url($url, PHP_URL_HOST);
    if ($host && strcasecmp($host, (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) !== 0) {
        return esc_url_raw($url);
    }
    $path = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
    $homePath = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($homePath !== '' && str_starts_with($path, $homePath . '/')) {
        $path = substr($path, strlen($homePath) + 1);
    }
    if (preg_match('~^(project_type|product_cat)/([^/]+)$~D', $path, $match)) {
        $link = get_term_link(rawurldecode($match[2]), $match[1]);
        return is_string($link) ? $link : '';
    }
    if (preg_match('~^projects/(.+)$~D', $path, $match)) {
        $project = get_page_by_path($match[1], OBJECT, 'projects');
        return $project && $project->post_status === 'publish' ? (string) get_permalink($project) : '';
    }
    return es_resolve_url($url);
};

// 3. Quick Tags (Top-Left of Hero)
$heroTermUrl = static fn(string $taxonomy, string $slug): string => '/' . $taxonomy . '/' . $slug . '/';
$defaultQuickTags = [
    ['label' => __('نورپردازی شهری', 'erfansanat'), 'url' => get_post_type_archive_link('projects') ?: home_url('/projects/')],
    ['label' => __('تونل نوری', 'erfansanat'), 'url' => $heroTermUrl('project_type', 'light-tunnel')],
    ['label' => __('درخت نوری', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'light-tree')],
    ['label' => __('المان میادین', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'urban-lighting-elements')],
    ['label' => __('ریسه ضدآب IP68', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'needle-thread')],
    ['label' => __('پوینت لایت پیکسل', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'point-light')],
    ['label' => __('والواشر خطی', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'wall-washer')],
    ['label' => __('فول‌کالر هوشمند', 'erfansanat'), 'url' => $heroTermUrl('product_cat', 'hazelnut-thread')],
];
$quickTags = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('hero_quick_tags', $defaultQuickTags)
    : $defaultQuickTags;
$tagChunks = !empty($quickTags) ? array_chunk($quickTags, (int) max(1, ceil(count($quickTags) / 2))) : [];

// 4. Video & Teaser Info
$videoUrl      = (string) es_opt('hero_video_url', '');
if ($videoUrl === 'images/hero-video.mp4' && !file_exists(get_theme_file_path('assets/images/hero-video.mp4'))) {
    $videoUrl = '';
}
$videoPoster   = (string) es_opt('hero_video_poster', 'images/hero.jpg');
$teaserTitle          = (string) es_opt('hero_teaser_title', __('تیزر رسمی خط تولید و پروژه‌های عرفان صنعت اصفهان', 'erfansanat'));
$teaserBtnText        = (string) es_opt('hero_teaser_btn_text', __('درباره کارخانه', 'erfansanat'));
$teaserBtnUrl         = (string) es_opt('hero_teaser_btn_url', '/about/');
$resolvedTeaserBtnUrl = function_exists('es_resolve_url') ? es_resolve_url($teaserBtnUrl, '/about/') : $teaserBtnUrl;

// 5. Scenes & Province Switcher (respect explicit empty array when all rows are deleted in Theme Options)
$allHeroOptions      = function_exists('es_option') ? es_option() : [];
$scenesExplicitlySet = is_array($allHeroOptions) && array_key_exists('hero_scenes', $allHeroOptions);
$scenes              = es_opt('hero_scenes', null);
if (is_string($scenes)) {
    $scenes = json_decode($scenes, true);
}
if (!is_array($scenes)) {
    $scenes = [];
}
if (!$scenesExplicitlySet && empty($scenes)) {
    $scenes = [
        [
            'tab_label' => __('البرز', 'erfansanat'),
            'title'     => __('تونل نوری نیم‌آرک پارک جهان‌نما', 'erfansanat'),
            'cta_text'  => __('مشاهده پروژه', 'erfansanat'),
            'url'       => '/projects/half-arch-tunnel-alborz/',
            'image'     => 'images/light-tunnel.jpg',
        ],
        [
            'tab_label' => __('اصفهان', 'erfansanat'),
            'title'     => __('آذین‌بندی نوری میدان و بلوار شهدا اصفهان', 'erfansanat'),
            'cta_text'  => __('مشاهده پروژه', 'erfansanat'),
            'url'       => '/projects/esfahan-shohada-square/',
            'image'     => 'images/sun-light.jpg',
        ],
        [
            'tab_label' => __('خراسان رضوی', 'erfansanat'),
            'title'     => __('درختان نوری هوشمند آرتام مشهد', 'erfansanat'),
            'cta_text'  => __('مشاهده پروژه', 'erfansanat'),
            'url'       => '/projects/artam-tree-midan/',
            'image'     => 'images/light-tree.jpg',
        ],
        [
            'tab_label' => __('خوزستان', 'erfansanat'),
            'title'     => __('المان حجمی و نیم‌هرم نوری اهواز', 'erfansanat'),
            'cta_text'  => __('مشاهده پروژه', 'erfansanat'),
            'url'       => '/projects/ahvaz-semi-pyramid-light/',
            'image'     => 'images/light-sphere.jpg',
        ],
    ];
}

// 6. Bottom Showcase Tab Title
$showcaseTitle = (string) es_opt('showcase_title', __('محصولات نورپردازی شهری', 'erfansanat'));

// 7. Category Shortcut Cards
$heroCatUrl = static function (string $slug): string {
    $link = function_exists('get_term_link') ? get_term_link($slug, 'product_cat') : '';
    return (!is_wp_error($link) && is_string($link) && $link !== '') ? $link : (function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/'));
};
$defaultCategoryCards = [
    [
        'icon'     => 'cpu',
        'title'    => __('پوینت لایت پیکسل', 'erfansanat'),
        'subtitle' => __('۴ و ۶ سانتی پلی‌کربنات', 'erfansanat'),
        'badge'    => __('۱۲ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('point-light'),
    ],
    [
        'icon'     => 'sparkles',
        'title'    => __('ریسه سوزنی IP68', 'erfansanat'),
        'subtitle' => __('تزریق مستقیم ضدآب', 'erfansanat'),
        'badge'    => __('۸ رنگ', 'erfansanat'),
        'url'      => $heroCatUrl('needle-thread'),
    ],
    [
        'icon'     => 'trees',
        'title'    => __('درخت نوری هوشمند', 'erfansanat'),
        'subtitle' => __('مدل‌های دلسا و آرتام', 'erfansanat'),
        'badge'    => __('۱۰ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('light-tree'),
    ],
    [
        'icon'     => 'lightbulb',
        'title'    => __('ریسه بلوطی و فندقی', 'erfansanat'),
        'subtitle' => __('هفت‌رنگ و فول‌کالر', 'erfansanat'),
        'badge'    => __('۱۴ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('acorn-thread'),
    ],
    [
        'icon'     => 'waves',
        'title'    => __('والواشر و لینیرلایت', 'erfansanat'),
        'subtitle' => __('نورپردازی نمای ساختمان و پل', 'erfansanat'),
        'badge'    => __('۱۸ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('wall-washer'),
    ],
    [
        'icon'     => 'sun',
        'title'    => __('المان خورشیدنما', 'erfansanat'),
        'subtitle' => __('۳۲ و ۴۸ پره فول‌کالر', 'erfansanat'),
        'badge'    => __('۶ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('sun-light-elements'),
    ],
    [
        'icon'     => 'flame',
        'title'    => __('لوستر و المان شهری', 'erfansanat'),
        'subtitle' => __('آذین‌بندی بلوار و میادین', 'erfansanat'),
        'badge'    => __('۱۵ مدل', 'erfansanat'),
        'url'      => $heroCatUrl('light-chandelier'),
    ],
];
$categoryCards = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('hero_category_cards', $defaultCategoryCards)
    : $defaultCategoryCards;

// 8. Lucide Icon Renderer for Category Cards
$renderHeroIcon = static function(string $iconName): string {
    return match ($iconName) {
        'cpu' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cpu h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M12 20v2"></path><path d="M12 2v2"></path><path d="M17 20v2"></path><path d="M17 2v2"></path><path d="M2 12h2"></path><path d="M2 17h2"></path><path d="M2 7h2"></path><path d="M20 12h2"></path><path d="M20 17h2"></path><path d="M20 7h2"></path><path d="M7 20v2"></path><path d="M7 2v2"></path><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="8" y="8" width="8" height="8" rx="1"></rect></svg>',
        'sparkles' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>',
        'trees' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trees h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"></path><path d="M7 16v6"></path><path d="M13 19v3"></path><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5"></path></svg>',
        'lightbulb' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lightbulb h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"></path><path d="M9 18h6"></path><path d="M10 22h4"></path></svg>',
        'waves' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-waves h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path></svg>',
        'sun' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sun h-6 w-6 stroke-[1.75]" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>',
        'flame' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-flame h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M12 3q1 4 4 6.5t3 5.5a1 1 0 0 1-14 0 5 5 0 0 1 1-3 1 1 0 0 0 5 0c0-2-1.5-3-1.5-5q0-2 2.5-4"></path></svg>',
        'landmark' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-landmark h-6 w-6 stroke-[1.75]" aria-hidden="true"><line x1="2" x2="22" y1="22" y2="22"></line><line x1="6" x2="6" y1="18"></line><line x1="10" x2="10" y1="18"></line><line x1="14" x2="14" y1="18"></line><line x1="18" x2="18" y1="18"></line><polygon points="12 2 20 7 4 7"></polygon><line x1="4" x2="20" y1="11"></line></svg>',
        'zap' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-zap h-6 w-6 stroke-[1.75]" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
        'shield' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield h-6 w-6 stroke-[1.75]" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path></svg>',
        default => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cpu h-6 w-6 stroke-[1.75]" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="8" y="8" width="8" height="8" rx="1"></rect></svg>',
    };
};
?>
<section id="home" aria-label="<?php esc_attr_e('بخش آغازین - طرح خانه ۱ (نوتچ معماری و دسته‌بندی‌ها)', 'erfansanat'); ?>" class="relative pt-18 pb-10 sm:pt-32 sm:pb-12 lg:pt-36 lg:pb-14">
  <?php if ($heroTitleL1 === '') : ?>
    <h1 class="sr-only"><?php echo esc_html($heroTitleL2 !== '' ? $heroTitleL2 : (string) get_bloginfo('name')); ?></h1>
  <?php endif; ?>
  <div class="mx-auto max-w-[1300px] px-4 sm:px-6 lg:px-8">
    <div data-home1-hero-frame="true" data-hero-style="<?php echo esc_attr($heroStyle); ?>" class="relative rounded-[2.25rem] bg-[#f6f8f7] sm:rounded-[2.75rem] <?php echo $isLiquidHero ? 'ese-hero-style--liquid' : 'ese-hero-style--classic'; ?>">
      <div class="relative h-[470px] w-full rounded-[2.25rem] sm:h-[540px] sm:rounded-[2.75rem] lg:h-[590px]">

        <!-- Background Scenes Images & Video -->
        <div id="es-home1-scene-stage" class="pointer-events-none absolute inset-0 overflow-hidden rounded-[2.25rem] bg-slate-950 sm:rounded-[2.75rem]">
          <!-- Scene 0: Master Teaser Poster -->
          <?php
          $posterId  = is_numeric($videoPoster) ? (int) $videoPoster : 0;
          $posterUrl = $resolveMedia($videoPoster, 'images/hero.jpg');
          $scene0Cls = 'pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-center transition-all duration-700 ease-out z-10 scale-105 opacity-100';
          $scene0Attrs = [
              'alt'                  => $teaserTitle,
              'loading'              => false,
              'fetchpriority'        => 'high',
              'decoding'             => 'sync',
              'sizes'                => '(max-width: 1300px) calc(100vw - 2rem), 1236px',
              'data-home1-scene-img' => '0',
              'class'                => $scene0Cls,
          ];
          if ($posterId === 0 && function_exists('es_asset') && defined('ERFAN_SANAT_DIR')) {
              $normalizedPoster = ltrim(preg_replace('#^assets/#', '', trim((string) $videoPoster)) ?? '', '/');
              if ($normalizedPoster === '' || in_array($normalizedPoster, ['images/hero.webp', 'images/hero.jpg'], true)) {
                  $heroVariants = [];
                  foreach ([640 => 'images/hero-640w.webp', 960 => 'images/hero.webp', 1280 => 'images/hero-1280w.webp'] as $w => $rel) {
                      if (is_file(ERFAN_SANAT_DIR . '/assets/' . $rel)) {
                          $heroVariants[] = es_asset($rel) . ' ' . $w . 'w';
                      }
                  }
                  if (count($heroVariants) >= 2) {
                      $scene0Attrs['srcset'] = implode(', ', $heroVariants);
                  }
              }
          }
          if (function_exists('es_render_image')) {
              echo es_render_image($posterId, $posterUrl, '1536x1536', $scene0Attrs);
          } else {
              echo '<img src="' . esc_url($posterUrl) . '" alt="' . esc_attr($teaserTitle) . '" fetchpriority="high" decoding="sync" data-home1-scene-img="0" class="' . esc_attr($scene0Cls) . '"/>';
          }
          ?>
          
          <!-- Scene 1..N: Province & Project Backgrounds -->
          <?php foreach ($scenes as $sIdx => $scene): 
              $rawSceneImg = (string) ($scene['image'] ?? '');
              $sImgId      = is_numeric($rawSceneImg) ? (int) $rawSceneImg : 0;
              $sImg        = $resolveMedia($rawSceneImg, 'images/hero.jpg');
              $sTitle      = (string) ($scene['title'] ?? '');
              $sceneNCls   = 'pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-center transition-all duration-700 ease-out z-0 scale-100 opacity-0';
              $transparentPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
              echo '<img src="' . $transparentPx . '" data-scene-src="' . esc_url($sImg) . '" alt="' . esc_attr($sTitle) . '" decoding="async" width="1600" height="900" data-home1-scene-img="' . esc_attr((string) ($sIdx + 1)) . '" class="' . esc_attr($sceneNCls) . '"/>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed transparent-pixel data URI literal
          endforeach; ?>

          <!-- Inline Background Video -->
          <?php
          $resolvedHeroVideo = $resolveMedia($videoUrl, '');
          $hasSceneVideo = false;
          foreach ($scenes as $sceneCheck) {
              if (!empty($sceneCheck['video'])) {
                  $hasSceneVideo = true;
                  break;
              }
          }
          if ($resolvedHeroVideo !== '' || $hasSceneVideo) :
          ?>
<video poster="<?php echo esc_url($resolveMedia($videoPoster, 'images/hero.webp')); ?>" muted loop playsinline preload="none" data-home1-inline-video="true" data-default-video="<?php echo esc_url($resolvedHeroVideo); ?>" class="absolute inset-0 h-full w-full object-cover object-center transition-opacity duration-700 ease-out z-0 opacity-0 pointer-events-none"></video>
          <?php endif; ?>
        </div>

        <!-- Atmospheric Glow & Vignette -->
        <div data-home1-atmosphere="true" class="pointer-events-none absolute inset-0 overflow-hidden rounded-[2.25rem] transition-opacity duration-500 sm:rounded-[2.75rem] opacity-100">
          <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/25 to-slate-950/45"></div>
          <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_52%,rgba(16,185,129,0.22),transparent_62%)]"></div>
        </div>

        <!-- Video Fullscreen Floating Controls -->
        <div data-home1-video-controls="true" class="absolute top-5 left-5 z-30 flex items-center gap-2 transition-all duration-500 pointer-events-none -translate-y-3 opacity-0">
          <button type="button" data-home1-video-close="true" class="inline-flex items-center gap-2 rounded-2xl border border-white/30 bg-slate-950/75 px-4 py-2.5 text-xs font-black text-white shadow-xl backdrop-blur-xl transition-all hover:border-emerald-400 hover:bg-slate-900 cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pause h-3.5 w-3.5 text-emerald-400" aria-hidden="true"><rect x="14" y="3" width="5" height="18" rx="1"></rect><rect x="5" y="3" width="5" height="18" rx="1"></rect></svg>
            <span><?php esc_html_e('توقف ویدیو و بازگشت به نمای طرح', 'erfansanat'); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4 text-slate-300" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
          </button>
          <button type="button" data-home1-video-mute="true" aria-pressed="false" aria-label="<?php esc_attr_e('قطع یا وصل صدای ویدیو', 'erfansanat'); ?>" class="grid h-10 w-10 place-items-center rounded-2xl border border-white/30 bg-slate-950/75 text-white shadow-xl backdrop-blur-xl transition-all hover:border-emerald-400 hover:bg-slate-900 cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-home1-icon-unmuted="true" class="lucide lucide-volume2 lucide-volume-2 h-4 w-4 text-emerald-400" aria-hidden="true"><path d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"></path><path d="M16 9a5 5 0 0 1 0 6"></path><path d="M19.364 18.364a9 9 0 0 0 0-12.728"></path></svg>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-home1-icon-muted="true" class="lucide lucide-volume-x hidden h-4 w-4 text-slate-300" aria-hidden="true"><path d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"></path><line x1="22" x2="16" y1="9" y2="15"></line><line x1="16" x2="22" y1="9" y2="15"></line></svg>
          </button>
        </div>

        <!-- Top-Right Architectural Branding Notch (Organic S-Curve Glassmorphism) -->
        <?php if ($hasHeroNotch) : ?>
        <div data-home1-overlay-item="true" class="ese-hero-glass-wrap absolute top-0 right-0 z-20 transition-all duration-500 translate-x-0 translate-y-0 opacity-100">
          <div class="ese-hero-glass-notch">
            <div class="ese-hero-glass-notch__bg" aria-hidden="true"></div>
            <div class="ese-hero-glass-notch__rim" aria-hidden="true"></div>
            <?php if ($isLiquidHero) : ?>
              <svg class="ese-hero-liquid-svg" aria-hidden="true" overflow="visible">
                <path class="ese-hero-liquid-svg__rim" data-hero-liquid-edge="true"></path>
                <path class="ese-hero-liquid-svg__comet-glow" data-hero-liquid-edge="true" pathLength="100"></path>
                <path class="ese-hero-liquid-svg__comet" data-hero-liquid-edge="true" pathLength="100"></path>
              </svg>
            <?php endif; ?>
            <svg viewBox="0 0 36 36" aria-hidden="true" class="ese-hero-glass-fillet ese-hero-glass-fillet--left"><path d="M 0,0.6 C 19.88,0.6 35.4,16.12 35.4,36" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="1.25"></path></svg>
            <svg viewBox="0 0 36 36" aria-hidden="true" class="ese-hero-glass-fillet ese-hero-glass-fillet--bottom"><path d="M 0,0.6 C 19.88,0.6 35.4,16.12 35.4,36" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="1.25"></path></svg>

            <div class="ese-hero-glass-notch__inner">
              <?php if ($heroKicker !== '') : ?>
                <div class="ese-hero-glass-kicker">
                  <?php if ($isLiquidHero) : ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="ese-hero-liquid-kicker__icon" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path></svg>
                  <?php else : ?>
                    <span class="ese-hero-glass-kicker__dot" aria-hidden="true"></span>
                  <?php endif; ?>
                  <span class="truncate"><?php echo esc_html($heroKicker); ?></span>
                </div>
              <?php endif; ?>

              <?php if ($heroTitleL1 !== '') : ?>
                <h1 class="ese-hero-glass-title">
                  <?php echo esc_html($heroTitleL1); ?>
                </h1>
              <?php endif; ?>

              <?php if ($heroTitleL2 !== '') : ?>
                <div class="ese-hero-glass-pill">
                  <span aria-hidden="true" class="ese-hero-glass-pill__bar"></span>
                  <span class="ese-hero-glass-pill__text">
                    <?php echo esc_html($heroTitleL2); ?>
                  </span>
                  <span class="ese-hero-glass-pill__badge">ESE</span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Top-Left Quick Tags (Desktop) -->
        <?php if (!empty($quickTags)): ?>
          <div data-home1-overlay-item="true" class="absolute left-4 top-28 z-20 hidden max-w-[540px] flex-col gap-2 transition-all duration-500 md:top-6 md:left-6 md:flex lg:left-7 lg:top-7 translate-x-0 translate-y-0 opacity-100">
            <?php foreach ($tagChunks as $chunk): ?>
              <div class="flex flex-wrap items-center justify-end gap-1.5">
                <?php foreach ($chunk as $tag): 
                    $tLabel = $tag['label'] ?? '';
                    $tUrl = $resolveHeroLink((string) ($tag['url'] ?? ''));
                    if (empty($tLabel)) continue;
                ?>
                  <?php $tagElement = $tUrl !== '' ? 'a' : 'span'; ?>
                  <<?php echo $tagElement; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'span') ?><?php if ($tUrl !== '') : ?> href="<?php echo esc_url($tUrl); ?>"<?php endif; ?> class="rounded-xl border border-white/30 bg-slate-950/35 px-3.5 py-1.5 text-[11.5px] font-bold text-white backdrop-blur-md transition-all duration-200 hover:border-white hover:bg-white hover:text-slate-950">
                    <?php echo esc_html($tLabel); ?>
                  </<?php echo $tagElement; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'span') ?>>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Center Brand Typography & Video Play Trigger -->
        <div data-home1-overlay-item="true" class="absolute inset-0 z-10 flex items-center justify-center transition-all duration-500 scale-100 opacity-100">
          <div class="relative flex items-center justify-center">
            <?php if ($showCenterBrand) : ?>
            <div dir="ltr"<?php if ($isLedEse) : ?> data-hero-ese-led="true" data-hero-ese-variant="<?php echo $isLedLogo ? 'logo' : 'word'; ?>" role="img" aria-label="<?php echo $isLedLogo ? 'ESE RFAN' : 'ESE'; ?>"<?php endif; ?> class="pointer-events-none absolute bottom-[62%] left-1/2 -translate-x-1/2 select-none ps-[0.16em] font-mono text-[68px] xs:text-[84px] leading-none font-black tracking-[0.16em] text-white/95 drop-shadow-[0_18px_42px_rgba(0,0,0,0.7)] sm:text-[124px] lg:text-[148px]<?php echo $isLedEse ? ' ese-hero-ese--led' : ''; ?><?php echo $isLedLogo ? ' ese-hero-ese--logo' : ''; ?>">
              <?php if ($isLedEse) : ?>
                <span class="ese-hero-ese__fallback">ESE</span>
                <?php if ($isLedLogo) : ?>
                  <svg class="ese-hero-ese__prepaint" xmlns="http://www.w3.org/2000/svg" viewBox="-0.5 -0.5 88 28" fill="none" aria-hidden="true"><path d="M46 0H68.01M39 1H73.01M33 2H75.01M28 3H77.01M24 4H47.01M67 4H79.01M21 5H39.01M72 5H79.01M17 6H33.01M75 6H80.01M14 7H28.01M77 7H80.01M12 8H24.01M77 8H80.01M11 9H29.01M34 9H49.01M78 9H79.01M10 10H29.01M33 10H48.01M78 10H79.01M10 11H29.01M33 11H38.01M78 11H78.01M13 12H18.01M33 12H38.01M77 12H77.01M13 13H18.01M20 13H25.01M32 13H47.01M76 13H76.01M13 14H17.01M20 14H25.01M32 14H47.01M75 14H75.01M12 15H17.01M20 15H24.01M42 15H47.01M12 16H17.01M41 16H46.01M8 17H26.01M29 17H46.01M7 18H26.01M28 18H46.01M7 19H25.01M28 19H45.01" stroke="#020617" stroke-opacity=".92" stroke-width="1.14" stroke-linecap="round" stroke-dasharray=".01 .99"/><path d="M52 9H70.01M51 10H70.01M51 11H70.01M55 12H59.01M54 13H59.01M61 13H65.01M3 14H3.01M54 14H58.01M60 14H65.01M2 15H3.01M53 15H58.01M60 15H64.01M2 16H2.01M53 16H58.01M69 16H72.01M74 16H77.01M80 16H80.01M83 16H84.01M86 16H87.01M1 17H2.01M49 17H67.01M69 17H72.01M74 17H76.01M79 17H80.01M83 17H86.01M0 18H2.01M48 18H67.01M69 18H71.01M74 18H76.01M78 18H81.01M83 18H83.01M85 18H86.01M0 19H3.01M48 19H69.01M71 19H74.01M77 19H78.01M80 19H83.01M86 19H86.01M0 20H4.01M56 20H68.01M0 21H6.01M51 21H66.01M1 22H9.01M45 22H63.01M2 23H15.01M36 23H60.01M3 24H55.01M6 25H51.01M9 26H45.01M13 27H37.01" stroke="#020617" stroke-opacity=".92" stroke-width="1.14" stroke-linecap="round" stroke-dasharray=".01 .99"/><path d="M46 0H68.01M39 1H73.01M33 2H75.01M28 3H77.01M24 4H47.01M67 4H79.01M21 5H39.01M72 5H79.01M17 6H33.01M75 6H80.01M14 7H28.01M77 7H80.01M12 8H24.01M77 8H80.01M11 9H29.01M34 9H49.01M78 9H79.01M10 10H29.01M33 10H48.01M78 10H79.01M10 11H29.01M33 11H38.01M78 11H78.01M13 12H18.01M33 12H38.01M77 12H77.01M13 13H18.01M20 13H25.01M32 13H47.01M76 13H76.01M13 14H17.01M20 14H25.01M32 14H47.01M75 14H75.01M12 15H17.01M20 15H24.01M42 15H47.01M12 16H17.01M41 16H46.01M8 17H26.01M29 17H46.01M7 18H26.01M28 18H46.01M7 19H25.01M28 19H45.01" stroke="#00e866" stroke-width=".66" stroke-linecap="round" stroke-dasharray=".01 .99"/><path d="M52 9H70.01M51 10H70.01M51 11H70.01M55 12H59.01M54 13H59.01M61 13H65.01M3 14H3.01M54 14H58.01M60 14H65.01M2 15H3.01M53 15H58.01M60 15H64.01M2 16H2.01M53 16H58.01M69 16H72.01M74 16H77.01M80 16H80.01M83 16H84.01M86 16H87.01M1 17H2.01M49 17H67.01M69 17H72.01M74 17H76.01M79 17H80.01M83 17H86.01M0 18H2.01M48 18H67.01M69 18H71.01M74 18H76.01M78 18H81.01M83 18H83.01M85 18H86.01M0 19H3.01M48 19H69.01M71 19H74.01M77 19H78.01M80 19H83.01M86 19H86.01M0 20H4.01M56 20H68.01M0 21H6.01M51 21H66.01M1 22H9.01M45 22H63.01M2 23H15.01M36 23H60.01M3 24H55.01M6 25H51.01M9 26H45.01M13 27H37.01" stroke="#f1f5f9" stroke-width=".66" stroke-linecap="round" stroke-dasharray=".01 .99"/></svg>
                <?php endif; ?>
                <canvas class="ese-hero-ese__canvas" aria-hidden="true"></canvas>
              <?php else : ?>
                ESE
              <?php endif; ?>
            </div>
            <?php endif; ?>
            <button type="button" data-home1-play-trigger="true" aria-label="<?php esc_attr_e('پخش کامل تیزر ویدیویی شرکت در همین بخش', 'erfansanat'); ?>" class="group relative z-10 flex h-24 w-24 items-center justify-center rounded-full border border-white/45 bg-slate-950/60 text-white shadow-[0_16px_45px_rgba(0,0,0,0.55),0_0_50px_rgba(16,185,129,0.45)] backdrop-blur-xl transition-transform duration-300 hover:scale-105 sm:h-28 sm:w-28 cursor-pointer<?php echo $isLiquidHero ? ' ese-hero-play--liquid' : ''; ?><?php echo $resolvedHeroVideo === '' ? ' hidden' : ''; ?>">
              <?php if ($isLiquidHero) : ?>
                <span class="ese-hero-play-ripple" aria-hidden="true"></span>
                <span class="ese-hero-play-ripple ese-hero-play-ripple--d2" aria-hidden="true"></span>
                <span class="ese-hero-play-ripple ese-hero-play-ripple--d3" aria-hidden="true"></span>
              <?php else : ?>
                <svg viewBox="0 0 100 100" dir="ltr" class="pointer-events-none absolute inset-0 m-auto h-[calc(100%-12px)] w-[calc(100%-12px)] animate-[spin_36s_linear_infinite]">
                  <defs><path id="eseCircleTextPath" d="M 50, 50 m -37, 0 a 37,37 0 1,1 74,0 a 37,37 0 1,1 -74,0"></path></defs>
                  <text dir="ltr" direction="ltr" class="fill-white/95 font-mono text-[8.2px] font-bold tracking-[2.1px] uppercase"><textPath href="#eseCircleTextPath" startOffset="0%">ERFAN SANAT ESFAHAN • PLAY VIDEO •</textPath></text>
                </svg>
              <?php endif; ?>
              <span class="grid h-11 w-11 place-items-center rounded-full border border-white/45 bg-emerald-500 text-slate-950 shadow-[0_0_25px_rgba(16,185,129,0.75)] transition-transform duration-300 group-hover:scale-110 sm:h-12 sm:w-12<?php echo $isLiquidHero ? ' ese-hero-play__core' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-play h-5 w-5 translate-x-[1px] fill-current" aria-hidden="true"><path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"></path></svg>
              </span>
            </button>
          </div>
        </div>

        <!-- Bottom-Right Teaser Info Badge (Desktop) -->
        <div data-home1-overlay-item="true" class="absolute right-5 bottom-16 z-20 hidden items-center gap-2 transition-all duration-500 lg:flex translate-y-0 opacity-100">
          <a href="<?php echo esc_url($resolvedTeaserBtnUrl); ?>" data-home1-scene-link="true" class="inline-flex items-center gap-2 rounded-2xl border border-white/25 bg-slate-950/65 px-3.5 py-2 text-xs font-extrabold text-white backdrop-blur-xl transition-colors hover:border-emerald-400 hover:bg-slate-950/85">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin h-3.5 w-3.5 text-emerald-400" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
            <span data-home1-scene-title="true"><?php echo esc_html($teaserTitle); ?></span>
            <span class="text-white/40" data-home1-link-decoration>·</span>
            <span data-home1-scene-cta="true" class="text-emerald-300"><?php echo esc_html($teaserBtnText); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5 text-emerald-300" data-home1-link-decoration aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
          </a>
        </div>

        <!-- Bottom-Left Scene Switcher Tabs (Mobile & Desktop) -->
        <?php if (!empty($scenes)) : ?>
        <div data-home1-overlay-item="true" class="absolute inset-x-2 bottom-12 z-20 flex items-center justify-start sm:justify-center gap-1 overflow-x-auto no-scrollbar rounded-2xl border border-white/25 bg-slate-950/70 p-1.5 backdrop-blur-xl transition-all duration-500 lg:inset-x-auto lg:bottom-16 lg:left-5 lg:justify-start lg:gap-1.5 translate-y-0 opacity-100" role="tablist" aria-label="<?php esc_attr_e('انتخاب تیزر معرفی شرکت یا پروژه‌های استانی', 'erfansanat'); ?>">
          <!-- Button 0: Master Company Teaser -->
          <a href="<?php echo esc_url($resolvedTeaserBtnUrl); ?>" role="tab" aria-controls="es-home1-scene-stage" aria-selected="true" data-home1-scene-btn="0" data-scene-title="<?php echo esc_attr($teaserTitle); ?>" data-scene-href="<?php echo esc_url($resolvedTeaserBtnUrl); ?>" data-scene-cta="<?php echo esc_attr($teaserBtnText); ?>" data-scene-video="<?php echo esc_url($resolvedHeroVideo); ?>" data-scene-poster="<?php echo esc_url($resolveMedia($videoPoster, 'images/hero.webp')); ?>" data-scene-is-video="<?php echo $resolvedHeroVideo !== '' ? 'true' : 'false'; ?>" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-[11px] font-extrabold no-underline transition-all cursor-pointer whitespace-nowrap bg-emerald-500 text-slate-950 shadow-xs">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-play h-3 w-3 fill-current" aria-hidden="true"><path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"></path></svg>
            <span><?php esc_html_e('معرفی شرکت', 'erfansanat'); ?></span>
          </a>

          <!-- Buttons 1..N: Province & Project Scenes -->
          <?php foreach ($scenes as $sIdx => $scene): 
              $tabLabel = !empty($scene['tab_label'])
                  ? $scene['tab_label']
                  : sprintf(__('صحنه %s', 'erfansanat'), function_exists('es_fa_num') ? es_fa_num($sIdx + 1) : ($sIdx + 1));
              $sTitle   = $scene['title'] ?? '';
              $sCta     = !empty($scene['cta_text']) ? $scene['cta_text'] : __('مشاهده پروژه', 'erfansanat');
              $sUrl = $resolveHeroLink((string) ($scene['url'] ?? ''));
              $sVid     = $resolveMedia((string) ($scene['video'] ?? ''), '');
              $sPoster  = $resolveMedia((string) ($scene['image'] ?? ''), '');
          ?>
            <button type="button" role="tab" aria-controls="es-home1-scene-stage" aria-selected="false" data-home1-scene-btn="<?php echo esc_attr($sIdx + 1); ?>" data-scene-title="<?php echo esc_attr($sTitle); ?>" data-scene-href="<?php echo esc_url($sUrl); ?>" data-scene-cta="<?php echo esc_attr($sCta); ?>" data-scene-video="<?php echo esc_url($sVid); ?>" data-scene-poster="<?php echo esc_url($sPoster); ?>" data-scene-is-video="<?php echo $sVid !== '' ? 'true' : 'false'; ?>" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-[11px] font-extrabold no-underline transition-all cursor-pointer whitespace-nowrap text-white/85 hover:bg-white/10 hover:text-white">
              <span><?php echo esc_html($tabLabel); ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Bottom Decorative Showcase Tab Notch -->
        <div class="absolute inset-x-0 -bottom-px z-30 flex justify-center">
          <div data-home1-bottom-tab="true" class="relative rounded-t-[1.15rem] bg-[#f6f8f7] px-8 pt-3 pb-1.5 text-center transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] sm:rounded-t-[1.35rem] sm:px-14 sm:pt-3.5 sm:pb-2 translate-y-0">
            <svg viewBox="0 0 106 100" preserveAspectRatio="none" aria-hidden="true" data-home1-bottom-fillet="true" class="ese-bottom-fillet ese-bottom-fillet--left pointer-events-none absolute -left-[13px] sm:-left-[17px] bottom-0 h-[14px] w-[14px] sm:h-[18px] sm:w-[18px] text-[#f6f8f7] transition-opacity duration-500 opacity-100"><path d="M 100 0 C 52 0, 48 100, 0 100 L 100 100 Z" fill="currentColor"></path><rect x="99" y="0" width="7" height="100" fill="currentColor"></rect></svg>
            <svg viewBox="-6 0 106 100" preserveAspectRatio="none" aria-hidden="true" data-home1-bottom-fillet="true" class="ese-bottom-fillet ese-bottom-fillet--right pointer-events-none absolute -right-[13px] sm:-right-[17px] bottom-0 h-[14px] w-[14px] sm:h-[18px] sm:w-[18px] text-[#f6f8f7] transition-opacity duration-500 opacity-100"><path d="M 0 0 C 48 0, 52 100, 100 100 L 0 100 Z" fill="currentColor"></path><rect x="-6" y="0" width="7" height="100" fill="currentColor"></rect></svg>
            <div class="relative inline-block px-3">
              <span aria-hidden="true" class="absolute inset-x-1 bottom-1 h-3 rounded-md bg-emerald-200/75"></span>
              <h2 class="relative text-[15px] font-black text-slate-900 sm:text-lg lg:text-[20px]">
                <?php echo esc_html($showcaseTitle); ?>
              </h2>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- 7 Featured Category Shortcut Cards -->
    <?php if (!empty($categoryCards)): ?>
      <div id="home1-categories" data-home1-categories-grid="true" class="relative z-20 -mt-px grid grid-cols-2 gap-3 bg-[#f6f8f7] pt-7 transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] sm:grid-cols-4 lg:grid-cols-7 lg:gap-3.5 translate-y-0 pb-0">
        <?php foreach ($categoryCards as $card): 
            $cIcon     = $card['icon'] ?? 'cpu';
            $cTitle    = $card['title'] ?? '';
            $cSubtitle = $card['subtitle'] ?? '';
            $cBadge    = $card['badge'] ?? '';
            $cUrl      = function_exists('es_resolve_url') ? es_resolve_url((string) ($card['url'] ?? '#'), '#') : ($card['url'] ?? '#');
            if (empty($cTitle)) continue;
        ?>
          <a href="<?php echo esc_url($cUrl); ?>" class="card-light group relative flex flex-col items-center justify-between rounded-2xl px-3 py-5 text-center col-span-1 last:col-span-2 sm:last:col-span-1">
            <div class="grid h-13 w-13 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50/60 text-emerald-700 transition-colors duration-300 group-hover:bg-emerald-600 group-hover:text-white">
              <?php echo $renderHeroIcon($cIcon); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from $renderHeroIcon() ?>
            </div>
            <div class="mt-3.5">
              <h3 class="text-[12.5px] font-extrabold text-slate-900 transition-colors group-hover:text-emerald-700">
                <?php echo esc_html($cTitle); ?>
              </h3>
              <?php if (!empty($cSubtitle)): ?>
                <div class="mt-1 text-[10.5px] font-medium text-slate-500">
                  <?php echo esc_html($cSubtitle); ?>
                </div>
              <?php endif; ?>
            </div>
            <?php if (!empty($cBadge)): ?>
              <div class="mt-3 inline-flex items-center gap-1 border-t border-slate-100 pt-2 text-[10.5px] font-bold text-emerald-700 tabular-nums">
                <span><?php echo esc_html($cBadge); ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3 w-3" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
              </div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>
