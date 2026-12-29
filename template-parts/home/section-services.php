<?php
/**
 * Home Section: section-services
 *
 * Interactive light-premium services slider (tab list + auto-advancing preview).
 * Fully controlled from the theme options panel:
 *   - services_kicker / services_title / services_desc  (section header)
 *   - services_autoplay / services_autoplay_speed       (slider behavior)
 *   - services_items[] (title, icon, desc, image)        (slider content repeater)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$svc_kicker   = function_exists('es_opt') ? (string) es_opt('services_kicker', __('زنجیره ارزش کامل', 'erfansanat')) : __('زنجیره ارزش کامل', 'erfansanat');
$svc_title    = function_exists('es_opt') ? (string) es_opt('services_title', __('خدمات مهندسی، مشاوره، طراحی و اجرای پروژه‌ها', 'erfansanat')) : __('خدمات مهندسی، مشاوره، طراحی و اجرای پروژه‌ها', 'erfansanat');
$svc_desc     = function_exists('es_opt') ? (string) es_opt('services_desc', __('از طراحی اولیه و محاسبات لوکس نوری تا تامین اقلام، نصب در محل و گارانتی بلندمدت.', 'erfansanat')) : __('از طراحی اولیه و محاسبات لوکس نوری تا تامین اقلام، نصب در محل و گارانتی بلندمدت.', 'erfansanat');
$svc_rawitems = function_exists('es_opt') ? es_opt('services_items', null) : null;

$svc_autoplay = function_exists('es_opt') ? es_opt('services_autoplay', '1') : '1';
$svc_autoplay = ($svc_autoplay === '1' || $svc_autoplay === 1 || $svc_autoplay === true) ? '1' : '0';
$svc_interval = (int) (function_exists('es_opt') ? es_opt('services_autoplay_speed', 5000) : 5000);
if ($svc_interval < 3000) {
	$svc_interval = 3000;
}
if ($svc_interval > 12000) {
	$svc_interval = 12000;
}

/* Persian digit converter for counters/indices */
$svc_fa = static function ($num): string {
	return strtr((string) $num, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
};

/* Inline SVG icon map (lucide paths), fallback: landmark */
$svc_icons = [
	'landmark'  => '<path d="M10 18v-7"></path><path d="M11.12 2.198a2 2 0 0 1 1.76.006l7.866 3.847c.476.233.31.949-.22.949H3.474c-.53 0-.695-.716-.22-.949z"></path><path d="M14 18v-7"></path><path d="M18 18v-7"></path><path d="M3 22h18"></path><path d="M6 18v-7"></path>',
	'milestone' => '<path d="M12 13v8"></path><path d="M12 3v3"></path><path d="M4 6a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h13a2 2 0 0 0 1.152-.365l3.424-2.317a1 1 0 0 0 0-1.635l-3.424-2.318A2 2 0 0 0 17 6z"></path>',
	'waypoints' => '<circle cx="12" cy="4.5" r="2.5"></circle><path d="m10.2 6.3-3.9 3.9"></path><circle cx="4.5" cy="12" r="2.5"></circle><path d="M7 12h10"></path><circle cx="19.5" cy="12" r="2.5"></circle><path d="m13.8 17.7 3.9-3.9"></path><circle cx="12" cy="19.5" r="2.5"></circle>',
	'sparkles'  => '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle>',
	'building'  => '<path d="M10 12h4"></path><path d="M10 8h4"></path><path d="M14 21v-3a2 2 0 0 0-4 0v3"></path><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"></path>',
	'sun'       => '<circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path>',
	'zap'       => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>',
];

$svc_icon_svg = static function (string $key, string $classes) use ($svc_icons): string {
	$inner = $svc_icons[$key] ?? $svc_icons['landmark'];
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="' . esc_attr($classes) . '" aria-hidden="true">' . $inner . '</svg>';
};

$defaultServices = [
	['title' => __('نورپردازی میادین شهری', 'erfansanat'), 'icon' => 'landmark', 'desc' => __('خلق نقطه کانونی بصری در قلب شهر با المان‌های حجمی و سازه‌های نوری شاخص', 'erfansanat'), 'image' => 'images/light-sphere.jpg'],
	['title' => __('نورپردازی خیابان و بلوار', 'erfansanat'), 'icon' => 'milestone', 'desc' => __('آذین‌بندی و روشنایی یکنواخت مسیرهای شهری با لوسترهای ستون و ریسه‌های IP68', 'erfansanat'), 'image' => 'images/hero.jpg'],
	['title' => __('نورپردازی پل و تقاطع‌ها', 'erfansanat'), 'icon' => 'waypoints', 'desc' => __('نمای نورانی پل‌های سواره و پیاده با پوینت‌لایت‌های پیکسلی و والواشرهای خطی', 'erfansanat'), 'image' => 'images/string-lights.jpg'],
	['title' => __('طراحی و ساخت المان‌های شهری', 'erfansanat'), 'icon' => 'sparkles', 'desc' => __('ساخت تونل‌های نوری و درختان هوشمند با هویت بصری اختصاصی برای هر شهر', 'erfansanat'), 'image' => 'images/light-element.jpg'],
	['title' => __('نورپردازی نمای ابنیه و ساختمان', 'erfansanat'), 'icon' => 'building', 'desc' => __('روشنایی معماری نمای ساختمان‌های اداری، تاریخی و مراکز عمومی شهر', 'erfansanat'), 'image' => 'images/chandelier.jpg'],
];

/* Normalize repeater rows into a predictable shape */
$svc_normalize = static function (array $rows) use ($svc_icons): array {
	$out = [];
	foreach ($rows as $row) {
		if (!is_array($row) || empty($row['title'])) {
			continue;
		}
		$rawImg = trim((string) ($row['image'] ?? ''));
		$img    = '';
		if ($rawImg !== '') {
			if (ctype_digit($rawImg) && (int) $rawImg > 0 && function_exists('wp_get_attachment_image_url')) {
				$attUrl = wp_get_attachment_image_url((int) $rawImg, 'large');
				$img    = is_string($attUrl) ? $attUrl : '';
			} elseif (preg_match('#^(https?:)?//#i', $rawImg)) {
				$img = $rawImg;
			} elseif (str_starts_with($rawImg, '/')) {
				$img = function_exists('home_url') ? home_url($rawImg) : $rawImg;
			} elseif (!preg_match('/^(javascript|vbscript|data):/i', $rawImg)) {
				$rel = ltrim((string) (preg_replace('#^assets/#', '', $rawImg) ?? $rawImg), '/');
				$img = function_exists('es_asset') ? es_asset($rel) : $rel;
			}
		}
		$out[] = [
			'title' => (string) $row['title'],
			'desc'  => isset($row['desc']) ? (string) $row['desc'] : '',
			'icon'  => isset($row['icon']) && isset($svc_icons[$row['icon']]) ? (string) $row['icon'] : 'landmark',
			'image' => $img,
		];
	}
	return $out;
};

$svc_resolved = function_exists('es_resolve_repeater_rows')
	? es_resolve_repeater_rows('services_items', $defaultServices)
	: (is_array($svc_rawitems) ? array_values($svc_rawitems) : $defaultServices);
$svc_items = $svc_normalize($svc_resolved);

if (empty($svc_items)) {
	return;
}

$svc_total = count($svc_items);
?>
<section id="services" class="es-svc relative z-10 scroll-mt-20" data-services-section="true" data-autoplay="<?php echo esc_attr($svc_autoplay); ?>" data-interval="<?php echo esc_attr((string) $svc_interval); ?>" style="<?php echo '1' === $svc_autoplay ? esc_attr('--es-svc-interval:' . $svc_interval . 'ms;') : ''; ?>">
	<div class="es-svc__shell">
		<div class="es-svc__card">
			<div class="es-svc__head">
				<span class="es-svc__kicker"><i aria-hidden="true"></i><span><?php echo esc_html($svc_kicker); ?></span></span>
				<h2 class="es-svc__title"><?php echo wp_kses_post($svc_title); ?></h2>
				<p class="es-svc__desc"><?php echo esc_html($svc_desc); ?></p>
			</div>

			<?php if ($svc_total > 0) : ?>
			<div class="es-svc__body">
				<div class="es-svc__tabs" data-services-tabs="true" role="tablist" aria-label="<?php echo esc_attr($svc_kicker); ?>">
					<?php foreach ($svc_items as $i => $item) : ?>
						<button type="button" class="es-svc__tab<?php echo 0 === $i ? ' is-active' : ''; ?>" data-service-tab="true" aria-controls="es-svc-view" data-index="<?php echo esc_attr((string) $i); ?>" data-img="<?php echo esc_url($item['image']); ?>" data-title="<?php echo esc_attr($item['title']); ?>" data-desc="<?php echo esc_attr($item['desc']); ?>" role="tab" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>">
							<span class="es-svc__num" aria-hidden="true"><?php echo esc_html($svc_fa($i + 1)); ?></span>
							<span class="es-svc__tabmain">
								<span class="es-svc__tt"><?php echo $svc_icon_svg($item['icon'], 'es-svc__ttico'); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG map ?><span><?php echo esc_html($item['title']); ?></span></span>
								<span class="es-svc__dd"><?php echo esc_html($item['desc']); ?></span>
							</span>
							<span class="es-svc__prog" aria-hidden="true"><i></i></span>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="es-svc__view" id="es-svc-view">
					<?php
					$svcImgA          = (string) ($svc_items[0]['image'] ?? '');
					$svcImgB          = (string) ($svc_items[min(1, $svc_total - 1)]['image'] ?? '');
					$svcTransparentPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
					?>
					<img class="es-svc__img<?php echo $svcImgA !== '' ? ' is-active' : ''; ?>" data-service-img-a="true"<?php echo $svcImgA !== '' ? ' src="' . esc_url($svcImgA) . '"' : ''; ?> alt="<?php echo esc_attr($svc_items[0]['title']); ?>" loading="lazy" decoding="async"<?php echo ($svcImgA !== '' && function_exists('es_image_size_attributes')) ? es_image_size_attributes($svcImgA) : ''; ?> />
					<img class="es-svc__img" data-service-img-b="true" src="<?php echo $svcTransparentPx; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed transparent-pixel data URI literal ?>"<?php echo $svcImgB !== '' ? ' data-src="' . esc_url($svcImgB) . '"' : ''; ?> alt="" loading="lazy" decoding="async" />
					<div class="es-svc__grad" aria-hidden="true"></div>
					<span class="es-svc__count" data-service-count="true"><?php echo esc_html($svc_fa(1) . ' / ' . $svc_fa($svc_total)); ?></span>
					<div class="es-svc__cap" data-service-cap="true">
						<span class="es-svc__capico">
							<?php foreach ($svc_items as $i => $item) : ?>
								<span class="es-svc__capicoimg-wrap<?php echo 0 === $i ? ' is-active' : ''; ?>" data-service-cap-icon="<?php echo esc_attr((string) $i); ?>"><?php echo $svc_icon_svg($item['icon'], 'es-svc__capicoimg'); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG map ?></span>
							<?php endforeach; ?>
						</span>
						<div class="es-svc__capmain">
							<h3 class="es-svc__captitle" data-service-cap-title="true"><?php echo esc_html($svc_items[0]['title']); ?></h3>
							<p class="es-svc__capdesc" data-service-cap-desc="true"><?php echo esc_html($svc_items[0]['desc']); ?></p>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<?php if ('1' === $svc_autoplay && $svc_total > 1) : ?>
				<p class="es-svc__note"><span class="es-svc__pulse" aria-hidden="true"></span><?php esc_html_e('اسلاید خودکار فعال است — با نگه‌داشتن ماوس روی بخش خدمات متوقف می‌شود', 'erfansanat'); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>
