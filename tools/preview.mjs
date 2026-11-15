#!/usr/bin/env node
/**
 * Erfan Sanat Pro — static design preview.
 *
 * Builds a self-contained HTML mock of the homepage in `preview-dist/` using
 * the REAL theme markup (mirrored from `header.php`, `footer.php` and
 * `templates/parts/*`), the compiled `assets/css/app.css`, the built
 * `assets/js/app.min.js` and Swiper — so the design can be reviewed without a
 * WordPress install. The output is a build artefact: it is git-ignored and
 * never shipped inside the theme zip.
 *
 * Usage:
 *   node tools/preview.mjs build            # generate preview-dist/
 *   node tools/preview.mjs serve            # build + serve on 0.0.0.0:8080
 *   node tools/preview.mjs serve --port=3000
 */

import { copyFileSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const OUT = path.join(ROOT, 'preview-dist');

const command = process.argv[2] ?? 'build';
const portArg = process.argv.find((arg) => arg.startsWith('--port='));
const PORT = portArg ? Number(portArg.split('=')[1]) : 8080;

/** Extract the icon registry from inc/UI/Icons.php (name => inner SVG). */
function loadIcons() {
	const source = readFileSync(path.join(ROOT, 'inc/UI/Icons.php'), 'utf8');
	const icons = new Map();
	const pattern = /'([a-z0-9-]+)'\s*=>\s*'((?:[^'\\]|\\.)*)'/g;

	for (const match of source.matchAll(pattern)) {
		icons.set(match[1], match[2].replace(/\\'/g, "'"));
	}

	return icons;
}

const ICONS = loadIcons();

/** Inline an icon the same way `erfan_icon()` does. */
function icon(name, size = 20) {
	const body = ICONS.get(name) ?? ICONS.get('box') ?? '';
	return `<svg class="icon" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${body}</svg>`;
}

const CITIES = ['اصفهان', 'تهران', 'مشهد', 'کرمان', 'یزد', 'شیراز', 'تبریز', 'قم', 'کرج', 'اهواز', 'رشت', 'ساری', 'زنجان', 'ارومیه', 'بندرعباس', 'کیش', 'قشم', 'اردبیل', 'سنندج', 'خرم‌آباد', 'ایلام', 'بوشهر', 'بیرجند', 'بجنورد', 'سمنان', 'شهرکرد', 'یاسوج', 'زاهدان', 'اراک', 'قزوین', 'همدان'];

const PROJECTS = [
	{ title: 'نورپردازی تونل نوری بلوار آزادی', city: 'اصفهان', type: 'تونل نوری', date: '۱۸ آبان ۱۴۰۴', rating: '۴.۸' },
	{ title: 'المان گوی نورانی میدان نقش‌جهان', city: 'اصفهان', type: 'گوی نورانی', date: '۲ مهر ۱۴۰۴', rating: '۴.۹' },
	{ title: 'درخت نوری پارک ملت', city: 'تهران', type: 'درخت نوری', date: '۱۵ شهریور ۱۴۰۴', rating: '۴.۷' },
	{ title: 'ریسه بلوطی خیابان ولیعصر', city: 'تهران', type: 'ریسه بلوطی', date: '۲۸ مرداد ۱۴۰۴', rating: '۴.۸' },
	{ title: 'خورشید نما ورودی شهر', city: 'مشهد', type: 'خورشید نما', date: '۹ مرداد ۱۴۰۴', rating: '۴.۶' },
	{ title: 'تونل نوری زیرگذر شهید رجایی', city: 'کرمان', type: 'تونل نوری', date: '۲۱ تیر ۱۴۰۴', rating: '۴.۹' },
	{ title: 'المان حجمی میدان آزادی', city: 'یزد', type: 'المان حجمی', date: '۳۰ خرداد ۱۴۰۴', rating: '۴.۷' },
	{ title: 'گوی نورانی باغ گل‌ها', city: 'شیراز', type: 'گوی نورانی', date: '۱۲ خرداد ۱۴۰۴', rating: '۴.۸' },
];

const PRODUCTS = [
	{ title: 'ریسه بلوطی فول کالر', model: 'ERF-STR-01', price: '۱۸٬۸۰۰٬۰۰۰', cat: 'ریسه‌های نورپردازی', sale: true },
	{ title: 'ریسه فندقی هفت رنگ', model: 'ERF-STR-02', price: '۶٬۳۶۹٬۰۰۰', cat: 'ریسه‌های نورپردازی' },
	{ title: 'تونل نوری LED', model: 'ERF-TUN-10', price: '۲٬۴۰۰٬۰۰۰٬۰۰۰', cat: 'المان‌های حجمی' },
	{ title: 'گوی نورانی ضدآب', model: 'ERF-BAL-05', price: '۴۵٬۰۰۰٬۰۰۰', cat: 'المان‌های شهری' },
	{ title: 'درخت نوری سوزنی', model: 'ERF-TRE-03', price: '۵٬۱۵۰٬۰۰۰', cat: 'المان‌های شهری' },
	{ title: 'خورشید نما دیواری', model: 'ERF-SUN-07', price: '۸۹٬۰۰۰٬۰۰۰', cat: 'المان‌های حجمی' },
	{ title: 'درب باز کن آریا', model: 'ERF-DOR-01', price: '۳٬۰۰۰٬۰۰۰', cat: 'تجهیزات جانبی' },
	{ title: 'پوینت لایت پیکسل', model: 'ERF-PXL-02', price: '۱۲٬۵۰۰٬۰۰۰', cat: 'پوینت لایت' },
];

const POSTS = [
	{ title: 'فیبر نوری در نورپردازی شهری خمینی‌شهر', date: '۱۲ مهر ۱۴۰۵', mins: '۶ دقیقه' },
	{ title: 'جلسه آموزشی HSE برای تیم‌های اجرایی', date: '۵ مهر ۱۴۰۵', mins: '۴ دقیقه' },
	{ title: 'ساعت و تقویم هوشمند شهری', date: '۲۸ شهریور ۱۴۰۵', mins: '۵ دقیقه' },
	{ title: 'اشتباهات رایج در نورپردازی شهری', date: '۲۰ شهریور ۱۴۰۵', mins: '۷ دقیقه' },
];

function projectCard(p) {
	return `
			<article class="card project-card">
				<a class="project-card__media card__media media-frame media-frame--16x9" href="#" aria-label="${p.title}">
					<span class="project-card__placeholder"></span>
					<span class="project-card__flags card__flags"><span class="badge badge--glass">${p.type}</span></span>
				</a>
				<div class="project-card__body card__body">
					<h3 class="project-card__title card__title h6"><a href="#">${p.title}</a></h3>
					<p class="project-card__excerpt clamp-2">طراحی، تأمین و اجرای کامل نورپردازی پروژه در ${p.city} با تجهیزات دانش‌بنیان عرفان صنعت.</p>
					<div class="project-card__meta card__meta">
						<span class="project-card__meta-item">${icon('map', 14)} ${p.city}</span>
						<span class="project-card__meta-item">${icon('calendar', 14)} ${p.date}</span>
						<span class="project-card__meta-item">${icon('star', 14)} ${p.rating}</span>
					</div>
				</div>
			</article>`;
}

function productCard(p) {
	return `
			<article class="card product-card">
				<a class="product-card__media card__media media-frame" href="#" aria-label="${p.title}">
					<span class="product-card__placeholder"></span>
					<span class="product-card__flags card__flags">
						${p.sale ? '<span class="badge badge--sale">فروش ویژه</span>' : '<span class="badge badge--new">جدید</span>'}
					</span>
				</a>
				<div class="product-card__body card__body">
					<p class="product-card__cat">${p.cat}</p>
					<h3 class="product-card__title card__title h6"><a href="#">${p.title}</a></h3>
					<p class="product-card__model label-latin">${p.model}</p>
					<div class="product-card__footer card__footer">
						<p class="product-card__price">${p.price} <span>تومان</span></p>
						<button type="button" class="btn btn--primary btn--sm" data-add-to-cart data-product-id="1">${icon('cart', 16)}<span>افزودن</span></button>
					</div>
				</div>
			</article>`;
}

function postCard(p) {
	return `
			<article class="card post-card">
				<a class="post-card__media card__media media-frame media-frame--16x9" href="#" aria-label="${p.title}">
					<span class="post-card__placeholder"></span>
				</a>
				<div class="post-card__body card__body">
					<h3 class="post-card__title card__title h6"><a href="#">${p.title}</a></h3>
					<p class="clamp-2 text-sm text-content-muted">بررسی فنی و تجربیات اجرایی تیم عرفان صنعت اصفهان در این پروژه.</p>
					<div class="card__meta flex items-center justify-between text-xs text-content-muted mt-4">
						<time datetime="2026-10-01">${p.date}</time>
						<span>${p.mins}</span>
					</div>
				</div>
			</article>`;
}

function buildHtml() {
	const badges = [
		['users', 'مشاورین متخصص', 'مشاورهٔ رایگان پیش از خرید و طراحی نورپردازی متناسب با پروژه'],
		['tag', 'قیمت منصفانه', 'قیمت مستقیم کارخانه بدون واسطه، با پیش‌فاکتور شفاف'],
		['eye', 'نظارت تخصصی', 'نظارت مهندسین ناظر بر تمام مراحل اجرا و نصب'],
		['shield', 'کنترل کیفی', 'تست و کنترل کیفی هر محصول پیش از تحویل به پروژه'],
		['award', 'مجوزهای جهانی', 'دارای استانداردها و مجوزهای بین‌المللی کیفیت'],
		['hard-hat', 'مهندسین مجرب', 'تیم اجرایی با بیش از یک دهه تجربه در پروژه‌های شهری'],
	];

	const tiles = [
		['تونل نوری', 'المان‌های نوری خطی برای ورودی شهرها و بلوارها'],
		['گوی نورانی', 'گوی‌های نورانی ضدآب برای میادین و پارک‌ها'],
		['المان نوری', 'المان‌های حجمی اختصاصی با طراحی سفارشی'],
		['ریسه بلوطی', 'ریسه‌های نورپردازی فول کالر برای خیابان‌ها'],
		['درخت نوری', 'درخت‌های نوری تزئینی برای فضاهای شهری'],
		['خورشید نما', 'المان خورشید نما برای ورودی شهرها'],
	];

	return `<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>عرفان صنعت اصفهان — پیش‌نمایش طراحی</title>
<link rel="stylesheet" href="app.css">
<link rel="stylesheet" href="swiper-bundle.min.css">
</head>
<body class="site is-rtl is-home erfan-collapse">
<a class="skip-link screen-reader-text" href="#main">پرش به محتوای اصلی</a>
<div class="site-shell">
	<div data-header-sentinel aria-hidden="true"></div>

	<div class="topbar">
		<div class="shell">
			<div class="topbar__inner flex flex-wrap items-center justify-between gap-3 py-2 text-xs">
				<ul class="topbar__list">
					<li class="topbar__item">${icon('phone', 14)} <a class="topbar__link" href="tel:03191091011" dir="ltr">031-91091011</a></li>
					<li class="topbar__item hidden sm:inline-flex">${icon('mail', 14)} <a class="topbar__link" href="mailto:info@erfansanat.com">info@erfansanat.com</a></li>
				</ul>
				<div class="topbar__inner-actions flex items-center gap-4">
					<a class="topbar__link" href="#">درباره ما</a>
					<a class="topbar__link" href="#">تماس با ما</a>
				</div>
			</div>
		</div>
	</div>

	<header class="site-header" data-header>
		<div class="shell">
			<div class="site-header__inner flex items-center gap-4 py-3">
				<div class="brand">
					<a class="brand__link" href="#" rel="home">
						<span class="brand__title">عرفان صنعت اصفهان</span>
						<span class="brand__tagline">نورپردازی شهری و المان‌های نوری</span>
					</a>
				</div>
				<nav class="main-nav" aria-label="منوی اصلی">
					<ul class="nav">
						<li class="nav__item"><a class="nav__link" href="#">خانه</a></li>
						<li class="nav__item"><a class="nav__link" href="#">پروژه‌ها</a></li>
						<li class="nav__item"><a class="nav__link" href="#">فروشگاه</a></li>
						<li class="nav__item"><a class="nav__link" href="#">مجله</a></li>
						<li class="nav__item"><a class="nav__link" href="#">تماس با ما</a></li>
					</ul>
				</nav>
				<div class="header-actions">
					<button type="button" class="icon-btn" data-search-open aria-haspopup="dialog" aria-controls="erfan-search">${icon('search', 20)}<span class="screen-reader-text">جست‌وجو</span></button>
					<a class="icon-btn" href="#">${icon('cart', 20)}<span class="cart-count" data-cart-count>۲</span><span class="screen-reader-text">سبد خرید</span></a>
					<a class="btn btn--accent btn--sm header-actions__cta hidden lg:inline-flex" href="#quote">${icon('file', 18)}<span>استعلام قیمت</span></a>
					<button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="erfan-mobile-nav">${icon('menu', 22)}<span class="screen-reader-text">منو</span></button>
				</div>
			</div>
		</div>
	</header>

	<main id="main" class="site-main">
		<div class="front-page">
			<section class="hero section">
				<div class="shell">
					<div class="hero__inner grid gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
						<div class="hero__content">
							<p class="eyebrow">طراحی، تولید و اجرای نورپردازی شهری</p>
							<h1 class="hero__title">نورپردازی شهری و المان‌های نوری اختصاصی</h1>
							<p class="hero__lead">عرفان صنعت اصفهان از سال ۱۳۹۰ تجهیزات نورپردازی شهری را طراحی، تولید و در پروژه‌های شهرداری‌ها و پیمانکاران کشور اجرا می‌کند: ریسه‌های نورپردازی، تونل و درخت نوری، گوی نورانی و المان‌های حجمی دانش‌بنیان.</p>
							<div class="hero__actions flex flex-wrap items-center gap-3">
								<a class="btn btn--accent btn--lg" href="#">${icon('layers', 18)}<span>مشاهدهٔ پروژه‌ها</span></a>
								<a class="btn btn--outline btn--lg" href="#">${icon('box', 18)}<span>فروشگاه تجهیزات</span></a>
								<a class="btn btn--ghost btn--lg" href="tel:03191091011">${icon('phone', 18)}<span dir="ltr">031-91091011</span></a>
							</div>
							<div class="hero__types mt-8">
								<p class="hero__types-title">دسته‌بندی‌های پرطرفدار</p>
								<ul class="hero__types-list">
									<li><a href="#">ریسه بلوطی</a></li>
									<li><a href="#">ریسه فندقی</a></li>
									<li><a href="#">تونل نوری</a></li>
									<li><a href="#">درخت نوری</a></li>
									<li><a href="#">گوی نورانی</a></li>
									<li><a href="#">خورشید نما</a></li>
								</ul>
							</div>
						</div>
						<div class="hero__media">
							<div class="swiper" data-slider="hero">
								<div class="swiper-wrapper">
									<div class="swiper-slide"><div class="media-frame media-frame--4x3"><span class="hero__placeholder"></span></div></div>
									<div class="swiper-slide"><div class="media-frame media-frame--4x3"><span class="hero__placeholder"></span></div></div>
									<div class="swiper-slide"><div class="media-frame media-frame--4x3"><span class="hero__placeholder"></span></div></div>
								</div>
								<div class="swiper-pagination"></div>
							</div>
						</div>
					</div>
				</div>
			</section>

			<section class="section section--tight" aria-labelledby="erfan-badges-title">
				<div class="shell">
					<h2 class="section-title h5 text-center mb-8" id="erfan-badges-title">چرا عرفان صنعت؟</h2>
					<div class="badges grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
						${badges.map(([ic, t, d]) => `<div class="badge feature"><span class="badge__icon feature__icon">${icon(ic, 22)}</span><div class="badge__body"><h3 class="feature__title">${t}</h3><p class="feature__text">${d}</p></div></div>`).join('\n\t\t\t\t\t\t')}
					</div>
				</div>
			</section>

			<section class="section" aria-labelledby="erfan-projects-title">
				<div class="shell">
					<div class="section-header">
						<p class="eyebrow">نمونه کارها</p>
						<h2 class="section-title h3" id="erfan-projects-title">پروژه‌های نورپردازی شهری</h2>
						<p class="section-lead">گزیده‌ای از پروژه‌هایی که در شهرهای مختلف ایران طراحی، تأمین و اجرا کرده‌ایم.</p>
					</div>
					<div class="projects-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
						${PROJECTS.map(projectCard).join('\n\t\t\t\t\t')}
					</div>
					<p class="mt-8 text-center"><a class="btn btn--outline btn--lg" href="#"><span>مشاهدهٔ پروژه‌های بیشتر</span>${icon('arrow-left', 16)}</a></p>
				</div>
			</section>

			<section class="section section--muted" aria-labelledby="erfan-families-title">
				<div class="shell">
					<div class="section-header">
						<p class="eyebrow">خانوادهٔ محصولات</p>
						<h2 class="section-title h3" id="erfan-families-title">محصولات پرکاربرد پروژه‌های شهری</h2>
						<p class="section-lead">ریسه بلوطی و فندقی، تونل و درخت نوری، گوی نورانی و خورشید نما.</p>
					</div>
					<div class="tiles grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
						${tiles.map(([t, d]) => `<a class="tile-card card card--interactive" href="#"><span class="tile-card__media media-frame"><span class="tile-card__placeholder"></span></span><span class="tile-card__body"><span class="tile-card__title h6">${t}</span><span class="tile-card__text clamp-2">${d}</span></span></a>`).join('\n\t\t\t\t\t\t')}
					</div>
				</div>
			</section>

			<section class="section" aria-labelledby="erfan-stats-title">
				<div class="shell">
					<h2 class="screen-reader-text" id="erfan-stats-title">آمار عرفان صنعت</h2>
					<div class="stats grid grid-cols-2 gap-6 lg:grid-cols-4">
						<div class="stat"><span class="stat__icon">${icon('layers', 24)}</span><span class="stat__value" data-count="320">۰</span><span class="stat__label">پروژهٔ اجراشده</span></div>
						<div class="stat"><span class="stat__icon">${icon('box', 24)}</span><span class="stat__value" data-count="450">۰</span><span class="stat__label">محصول تخصصی نورپردازی</span></div>
						<div class="stat"><span class="stat__icon">${icon('map', 24)}</span><span class="stat__value" data-count="31">۰</span><span class="stat__label">شهر در سراسر ایران</span></div>
						<div class="stat"><span class="stat__icon">${icon('shield', 24)}</span><span class="stat__value">۲۴ ماه</span><span class="stat__label">گارانتی محصولات</span></div>
					</div>
				</div>
			</section>

			<section class="section section--tight" aria-labelledby="erfan-products-title">
				<div class="shell">
					<div class="section-header">
						<p class="eyebrow">محصولات دانش‌بنیان</p>
						<h2 class="section-title h3" id="erfan-products-title">المان‌های شهری اختصاصی</h2>
						<p class="section-lead">محصولاتی که برای مقاومت در فضای باز، صرفه‌جویی انرژی و دوام چندساله طراحی شده‌اند.</p>
					</div>
					<div class="products-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
						${PRODUCTS.map(productCard).join('\n\t\t\t\t\t')}
					</div>
				</div>
			</section>

			<section class="section section--tight section--muted" aria-labelledby="erfan-cities-title">
				<div class="shell">
					<h2 class="section-title h5 text-center" id="erfan-cities-title">پروژه‌های ما در سراسر ایران</h2>
					<div class="marquee" data-slider="logos">
						<div class="marquee__track">
							<div class="marquee__group">${CITIES.map((c) => `<span class="marquee__item logo-tile">${c}</span>`).join('')}</div>
							<div class="marquee__group" aria-hidden="true">${CITIES.map((c) => `<span class="marquee__item logo-tile">${c}</span>`).join('')}</div>
						</div>
					</div>
				</div>
			</section>

			<section class="section" aria-labelledby="erfan-blog-title">
				<div class="shell">
					<div class="section-header">
						<p class="eyebrow">مجلهٔ تخصصی</p>
						<h2 class="section-title h3" id="erfan-blog-title">مقالات و راهنمای نورپردازی</h2>
						<p class="section-lead">آموزش، مقایسه و بررسی فنی برای انتخاب درست تجهیزات روشنایی.</p>
					</div>
					<div class="posts-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
						${POSTS.map(postCard).join('\n\t\t\t\t\t')}
					</div>
				</div>
			</section>

			<section class="cta-band section section--tight" id="quote">
				<div class="shell">
					<div class="cta-band__inner flex flex-col items-center gap-6 text-center md:flex-row md:justify-between md:text-right">
						<div class="cta-band__text">
							<p class="eyebrow">مشاورهٔ رایگان</p>
							<h2 class="cta-band__title h3">برای پروژهٔ خود استعلام قیمت بگیرید</h2>
							<p class="text-content-muted">کارشناسان ما در کمتر از یک روز کاری قیمت و زمان تحویل را اعلام می‌کنند.</p>
						</div>
						<div class="cta-band__actions flex flex-wrap items-center justify-center gap-3">
							<a class="btn btn--accent btn--lg" href="tel:03191091011">${icon('phone', 18)}<span dir="ltr">031-91091011</span></a>
							<button type="button" class="btn btn--outline btn--lg" data-overlay-open="erfan-quote">${icon('file', 18)}<span>ثبت درخواست</span></button>
						</div>
					</div>
				</div>
			</section>
		</div>
	</main>

	<footer class="site-footer">
		<div class="shell">
			<div class="site-footer__grid grid gap-10 md:grid-cols-2 lg:grid-cols-5 py-14">
				<div class="site-footer__brand lg:col-span-2">
					<p class="brand__title h4">عرفان صنعت اصفهان</p>
					<p class="site-footer__about text-sm leading-7 text-content-muted">طراحی، تولید و اجرای نورپردازی شهری و المان‌های نوری اختصاصی از سال ۱۳۹۰.</p>
					<p class="mt-4"><a class="btn btn--outline btn--sm" href="#">دانلود کاتالوگ${icon('download', 16)}</a></p>
				</div>
				<nav class="site-footer__col" aria-label="دسترسی سریع">
					<p class="site-footer__title h5">دسترسی سریع</p>
					<ul class="site-footer__list">
						<li><a href="#">پروژه‌ها</a></li>
						<li><a href="#">فروشگاه</a></li>
						<li><a href="#">مجله</a></li>
						<li><a href="#">درباره ما</a></li>
					</ul>
				</nav>
				<nav class="site-footer__col" aria-label="محصولات">
					<p class="site-footer__title h5">محصولات</p>
					<ul class="site-footer__list">
						<li><a href="#">ریسه‌های نورپردازی</a></li>
						<li><a href="#">المان‌های حجمی</a></li>
						<li><a href="#">پوینت لایت</a></li>
						<li><a href="#">المان‌های شهری</a></li>
					</ul>
				</nav>
				<div class="site-footer__col">
					<p class="site-footer__title h5">تماس</p>
					<ul class="site-footer__list">
						<li>اصفهان، شهرک صنعتی</li>
						<li><a href="tel:03191091011" dir="ltr">031-91091011</a></li>
						<li><a href="mailto:info@erfansanat.com">info@erfansanat.com</a></li>
					</ul>
				</div>
			</div>
			<div class="site-footer__bar">
				<p>© ۱۴۰۵ عرفان صنعت اصفهان — تمامی حقوق محفوظ است.</p>
			</div>
		</div>
	</footer>
</div>

<div id="erfan-quote" class="erfan-drawer erfan-drawer--quote" data-overlay role="dialog" aria-modal="true" aria-labelledby="erfan-quote-title" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop></div>
	<div class="erfan-drawer__header">
		<h2 class="erfan-drawer__title" id="erfan-quote-title">استعلام قیمت و مشاوره</h2>
		<button type="button" class="icon-btn icon-btn--plain" data-overlay-close aria-label="بستن">${icon('close', 20)}</button>
	</div>
	<div class="erfan-drawer__body">
		<form data-ajax-form data-form-type="quote" novalidate>
			<label class="field"><span class="field__label">نام و نام خانوادگی</span><input class="field__control" type="text" name="name" required></label>
			<label class="field"><span class="field__label">شماره تماس</span><input class="field__control" type="tel" name="phone" inputmode="tel" required></label>
			<label class="field"><span class="field__label">استان</span><select class="field__control" name="province" required><option value="">انتخاب کنید…</option><option>اصفهان</option><option>تهران</option></select></label>
			<label class="field"><span class="field__label">توضیحات پروژه</span><textarea class="field__control" name="message" rows="4"></textarea></label>
			<button type="submit" class="btn btn--accent btn--lg w-full">ثبت درخواست و دریافت مشاوره</button>
		</form>
	</div>
</div>

<div id="erfan-search" class="erfan-search" data-overlay role="dialog" aria-modal="true" aria-label="جست‌وجو" hidden>
	<div class="erfan-search__backdrop" data-overlay-backdrop></div>
	<div class="erfan-search__panel">
		<form class="search-form" role="search" data-live-search>
			<input class="field__control" type="search" name="s" placeholder="جست‌وجوی محصول یا پروژه…" aria-label="جست‌وجو">
			<button type="submit" class="btn btn--primary">${icon('search', 18)}<span>جست‌وجو</span></button>
		</form>
		<div data-search-results></div>
	</div>
</div>

<div id="erfan-mobile-nav" class="erfan-drawer erfan-drawer--nav" data-overlay role="dialog" aria-modal="true" aria-label="منوی موبایل" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop></div>
	<div class="erfan-drawer__header">
		<p class="erfan-drawer__title">منو</p>
		<button type="button" class="icon-btn icon-btn--plain" data-overlay-close aria-label="بستن">${icon('close', 20)}</button>
	</div>
	<div class="erfan-drawer__body">
		<nav aria-label="منوی موبایل"><ul class="nav nav--mobile"><li class="nav__item"><a class="nav__link" href="#">خانه</a></li><li class="nav__item"><a class="nav__link" href="#">پروژه‌ها</a></li><li class="nav__item"><a class="nav__link" href="#">فروشگاه</a></li><li class="nav__item"><a class="nav__link" href="#">مجله</a></li><li class="nav__item"><a class="nav__link" href="#">تماس با ما</a></li></ul></nav>
	</div>
</div>

<button type="button" class="back-to-top" data-back-to-top aria-label="بازگشت به بالا">${icon('arrow-up', 20)}</button>

<script src="swiper-bundle.min.js" defer></script>
<script src="app.min.js" defer></script>
</body>
</html>`;
}

function copyAssets() {
	mkdirSync(OUT, { recursive: true });

	const copies = [
		['assets/css/app.css', 'app.css'],
		['assets/js/app.min.js', 'app.min.js'],
		['node_modules/swiper/swiper-bundle.min.css', 'swiper-bundle.min.css'],
		['node_modules/swiper/swiper-bundle.min.js', 'swiper-bundle.min.js'],
	];

	for (const [from, to] of copies) {
		const source = path.join(ROOT, from);
		if (!existsSync(source)) {
			console.warn(`⚠ missing ${from} — run "npm install && node tools/build.mjs" first`);
			continue;
		}
		copyFileSync(source, path.join(OUT, to));
	}

	// Fonts (referenced by app.css via relative URLs).
	const fontsDir = path.join(ROOT, 'assets/fonts');
	if (existsSync(fontsDir)) {
		mkdirSync(path.join(OUT, 'fonts'), { recursive: true });
		for (const file of ['Vazirmatn-Variable.woff2', 'SpaceGrotesk-Latin-Variable.woff2']) {
			const source = path.join(fontsDir, file);
			if (existsSync(source)) {
				copyFileSync(source, path.join(OUT, 'fonts', file));
			}
		}
	}
}

function build() {
	copyAssets();
	writeFileSync(path.join(OUT, 'index.html'), buildHtml(), 'utf8');
	console.log(`✔ preview built → ${path.relative(ROOT, OUT)}/index.html`);
}

const MIME = {
	'.html': 'text/html; charset=utf-8',
	'.css': 'text/css; charset=utf-8',
	'.js': 'text/javascript; charset=utf-8',
	'.woff2': 'font/woff2',
	'.png': 'image/png',
	'.jpg': 'image/jpeg',
	'.webp': 'image/webp',
	'.svg': 'image/svg+xml',
};

function serve() {
	build();

	const server = createServer((req, res) => {
		const url = new URL(req.url ?? '/', 'http://localhost');
		let file = path.join(OUT, decodeURIComponent(url.pathname));

		if (url.pathname === '/' || !path.extname(file)) {
			file = path.join(OUT, 'index.html');
		}

		if (!file.startsWith(OUT) || !existsSync(file)) {
			res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
			res.end('Not found');
			return;
		}

		res.writeHead(200, { 'Content-Type': MIME[path.extname(file)] ?? 'application/octet-stream' });
		res.end(readFileSync(file));
	});

	server.listen(PORT, '0.0.0.0', () => {
		console.log(`✔ preview serving on http://0.0.0.0:${PORT}/`);
	});
}

if (command === 'serve') {
	serve();
} else {
	build();
}
