<?php
/**
 * Bind theme options into static-mirror HTML without changing the default look.
 *
 * Empty/default options are a no-op so the locked emerald skin stays pixel-identical.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Skin
{
    public static function bind(string $html): string
    {
        $html = self::fixBrokenMarkup($html);
        $html = self::bindBrand($html);
        $html = self::bindContact($html);
        $html = self::bindHeader($html);
        $html = self::bindNav($html);
        $html = self::bindFooter($html);
        $html = self::bindPages($html);
        $html = self::bindHome($html);
        $html = self::bindForms($html);
        $html = self::bindReviews($html);
        $html = self::bindCatalog($html);
        $html = self::bindSearch($html);
        $html = self::bindCart($html);
        $html = self::bindLanguage($html);
        $html = self::bindMap($html);
        $html = self::bindProduct($html);

        return $html;
    }

    private static function fixBrokenMarkup(string $html): string
    {
        $html = str_replace(['href="tel:tel:', "href='tel:tel:"], ['href="tel:', "href='tel:"], $html);
        $html = str_replace('grid-Floor', 'light-dot-grid', $html);
        $html = preg_replace('/\s+custom="[^"]*"/', '', $html) ?? $html;
        $html = preg_replace('/\srequired=""/', ' required', $html) ?? $html;
        $html = preg_replace('#<link\s+rel=["\']preload["\'][^>]*>#i', '', $html) ?? $html;

        return $html;
    }

    private static function bindBrand(string $html): string
    {
        $legal = Options::string('company.legal_name');
        if ($legal !== '') {
            $html = str_replace('شرکت دانش‌بنیان عرفان صنعت اصفهان (ESE)', esc_html($legal), $html);
        }

        $name = Options::string('brand.site_name_fa');
        if ($name !== '') {
            $html = str_replace('عرفان صنعت اصفهان', esc_html($name), $html);
        }

        $tag = Options::string('brand.tagline');
        if ($tag !== '') {
            $html = str_replace('نورپردازی شهری و المان‌های نوری', esc_html($tag), $html);
            $html = str_replace('شرکت دانش‌بنیان نورپردازی شهری و صنعتی', esc_html($tag), $html);
            $html = str_replace('شرکت دانش‌بنیان نورپردازی شهری', esc_html($tag), $html);
        }

        $iso = Options::string('company.iso_text');
        if ($iso !== '') {
            $html = str_replace('گواهینامه ISO 9001:2015 و کدهای رسمی سامانه ستاد و GS1', esc_html($iso), $html);
        }

        $year = Options::string('company.founded_year');
        if ($year !== '') {
            $html = str_replace(['۱۳۷۸', '۱۳۸۰'], esc_html($year), $html);
        }

        $ceo = Options::string('company.ceo');
        if ($ceo !== '') {
            $html = str_replace('محمدعلی قربانی', esc_html($ceo), $html);
        }

        $about = Options::string('brand.about_short');
        if ($about !== '') {
            $html = preg_replace(
                '#(<p class="text-\[13px\] leading-7 text-slate-600">)(.*?)(</p>)#s',
                '$1' . esc_html($about) . '$3',
                $html,
                1
            ) ?? $html;
        }

        $logo = Options::int('brand.logo', 0);
        if ($logo > 0) {
            $src = wp_get_attachment_image_url($logo, 'full');
            if (is_string($src) && $src !== '') {
                $alt = $name !== '' ? $name : __('عرفان صنعت اصفهان', 'erfansanat-pro');
                $img = '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" class="h-9 w-auto max-h-10 object-contain sm:h-10" />';
                $html = preg_replace(
                    '#<div class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-200 bg-emerald-50/90[^"]*">ESE</div>#',
                    $img,
                    $html,
                    1
                ) ?? $html;
                $html = preg_replace(
                    '#<div class="grid h-11 w-11 place-items-center rounded-xl border border-emerald-200 bg-emerald-50"><span class="text-sm font-black text-emerald-700">ESE</span></div>#',
                    $img,
                    $html,
                    1
                ) ?? $html;
            }
        }

        return $html;
    }

    private static function bindContact(string $html): string
    {
        $phone = Options::string('contact.phone');
        if ($phone !== '') {
            $digits = preg_replace('/\D+/', '', $phone) ?: $phone;
            $html   = str_replace(
                ['href="tel:031-91091011"', 'href="tel:03191091011"'],
                'href="tel:' . esc_attr($digits) . '"',
                $html
            );
            $html = str_replace(
                ['۰۳۱ - ۹۱۰۹۱۰۱۱', '۰۳۱-۹۱۰۹۱۰۱۱', '031-91091011'],
                esc_html($phone),
                $html
            );
        }

        $mobile = Options::string('contact.mobile');
        if ($mobile === '') {
            $mobile = Options::string('contact.sales_phone');
        }
        if ($mobile !== '') {
            $digits = preg_replace('/\D+/', '', $mobile) ?: $mobile;
            $html   = str_replace('href="tel:09137976915"', 'href="tel:' . esc_attr($digits) . '"', $html);
            $html   = str_replace(['۰۹۱۳۷۹۷۶۹۱۵', '09137976915'], esc_html($mobile), $html);
        }

        $email = Options::string('contact.email');
        if ($email !== '') {
            $html = str_replace('href="mailto:info@erfansanat.com"', 'href="mailto:' . esc_attr($email) . '"', $html);
            $html = str_replace('info@erfansanat.com', esc_html($email), $html);
        }

        $address = Options::string('contact.address');
        if ($address === '') {
            $address = Options::string('company.factory_address');
        }
        if ($address !== '') {
            $html = str_replace(
                'اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹',
                esc_html($address),
                $html
            );
            $html = str_replace(
                'خمینی‌شهر، شهرک صنعتی برق و الکترونیک',
                esc_html($address),
                $html
            );
        }

        $hours = Options::string('contact.work_hours');
        if ($hours !== '') {
            $html = str_replace('شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر', esc_html($hours), $html);
            $html = str_replace('شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰', esc_html($hours), $html);
        }

        foreach ([
            'contact.instagram' => ['https://instagram.com/', 'https://www.instagram.com/'],
            'contact.telegram'  => ['https://t.me/'],
            'contact.linkedin'  => ['https://www.linkedin.com/', 'https://linkedin.com/'],
            'contact.aparat'    => ['https://www.aparat.com/', 'https://aparat.com/'],
            'contact.youtube'   => ['https://www.youtube.com/', 'https://youtube.com/'],
            'contact.whatsapp'  => ['https://wa.me/'],
            'contact.eitaa'     => ['https://eitaa.com/'],
            'contact.x'         => ['https://x.com/', 'https://twitter.com/'],
        ] as $key => $needles) {
            $url = self::socialHref($key);
            if ($url === '') {
                continue;
            }
            foreach ($needles as $needle) {
                $html = preg_replace('#href="' . preg_quote($needle, '#') . '[^"]*"#', 'href="' . esc_url($url) . '"', $html) ?? $html;
            }
        }

        $fax = Options::string('contact.fax');
        if ($fax !== '') {
            $html = str_replace(['فکس:', 'فکس :'], 'فکس: ' . esc_html($fax), $html);
        }

        $salesMail = Options::string('contact.sales_email');
        if ($salesMail !== '' && $salesMail !== Options::string('contact.email')) {
            $html = str_replace('href="mailto:sales@erfansanat.com"', 'href="mailto:' . esc_attr($salesMail) . '"', $html);
        }

        $factory = Options::string('contact.factory_phone');
        if ($factory !== '') {
            $html = str_replace('تلفن کارخانه', esc_html__('تلفن کارخانه', 'erfansanat-pro') . ' ' . esc_html($factory), $html);
        }

        $supportH = Options::string('contact.support_hours');
        if ($supportH !== '') {
            $html = str_replace('ساعات پشتیبانی', esc_html($supportH), $html);
        }

        $en = Options::string('company.brand_en_full');
        if ($en !== '') {
            $html = str_replace('Erfan Sanat Esfahan', esc_html($en), $html);
        }

        return $html;
    }

    private static function bindHeader(string $html): string
    {
        if (
            !str_contains($html, 'data-navbar-header')
            && !str_contains($html, 'data-mobile-sidebar')
            && !str_contains($html, 'data-cart-modal')
        ) {
            return $html;
        }

        if (!Options::bool('header.sticky', true)) {
            $html = preg_replace(
                '#(<header data-navbar-header="true" class=")fixed inset-x-0 top-0 z-50#',
                '$1relative z-50',
                $html,
                1
            ) ?? $html;
        }

        $top = Options::string('header.topbar_text');
        if ($top !== '') {
            $html = str_replace('شرکت دانش‌بنیان عرفان صنعت اصفهان (ESE)', esc_html($top), $html);
        }

        $cta = Options::string('header.cta_text');
        if ($cta !== '' && $cta !== 'استعلام قیمت') {
            $html = str_replace('>استعلام قیمت<', '>' . esc_html($cta) . '<', $html);
        }

        $ctaUrl = Options::string('header.cta_url');
        if ($ctaUrl !== '') {
            $html = preg_replace(
                '#(<a href=")([^"]+)(" class="[^"]*hidden items-center gap-2 rounded-2xl bg-emerald-700[^"]*")#',
                '$1' . esc_url($ctaUrl) . '$3',
                $html,
                1
            ) ?? $html;
        }

        if (Options::bool('header.cta_newtab', false) && $ctaUrl !== '') {
            $html = preg_replace(
                '#(<a href="' . preg_quote(esc_url($ctaUrl), '#') . '" class="[^"]*bg-emerald-700[^"]*")#',
                '$1 target="_blank" rel="noopener"',
                $html,
                1
            ) ?? $html;
        }

        if (!Options::bool('header.show_topbar', true)) {
            $html = preg_replace(
                '#class="hidden border-b border-emerald-100/70 bg-emerald-50/55 text-\[11px\] text-slate-600 lg:block"#',
                'class="hidden"',
                $html,
                1
            ) ?? $html;
        }

        if (!Options::bool('header.show_search', true)) {
            $html = preg_replace(
                '#(<button type="button" data-search-modal-open="true")#',
                '$1 hidden',
                $html
            ) ?? $html;
        }

        if (!Options::bool('header.show_cart', true) || Options::bool('shop.catalog_mode', false)) {
            $html = preg_replace(
                '#(<button type="button" data-cart-modal-open="true")#',
                '$1 hidden',
                $html
            ) ?? $html;
        }

        if (!Options::bool('header.mega_menu', true)) {
            $html = preg_replace(
                '#(<div data-desktop-mega-panel="[^"]+"[^>]*)>#',
                '$1 hidden>',
                $html
            ) ?? $html;
        }

        if (!Options::bool('header.show_account', true)) {
            $html = preg_replace(
                '#<a href="[^"]*" class="[^"]*">پنل کاربری و سفارشات</a>#u',
                '',
                $html,
                1
            ) ?? $html;
        }

        $ph = Options::string('search.placeholder');
        if ($ph !== '' && $ph !== 'جستجوی محصول، پروژه یا مقاله…') {
            $html = preg_replace(
                '#placeholder="جستجوی سریع نام محصول[^"]*"#',
                'placeholder="' . esc_attr($ph) . '"',
                $html
            ) ?? $html;
            $html = str_replace(
                'placeholder="جستجو در محصولات و پروژه‌ها..."',
                'placeholder="' . esc_attr($ph) . '"',
                $html
            );
        }

        if (!Options::bool('header.show_phone', true)) {
            $html = preg_replace('#<a[^>]*href="tel:[^"]*"[^>]*>.*?</a>#su', '', $html, 1) ?? $html;
        }

        if (!Options::bool('header.show_mobile_cta', true)) {
            $html = preg_replace(
                '#(<a href="[^"]*" class="[^"]*lg:hidden[^"]*bg-emerald-700[^"]*")#',
                '$1 hidden',
                $html,
                1
            ) ?? $html;
        }

        $topLink = Options::string('header.topbar_link');
        $topTxt  = Options::string('header.topbar_link_text');
        if ($topLink !== '') {
            $html = preg_replace(
                '#href="licenses-and-honors\\.html"#',
                'href="' . esc_url($topLink) . '"',
                $html,
                1
            ) ?? $html;
        }
        if ($topTxt !== '') {
            $html = str_replace('>مجوزها و افتخارات<', '>' . esc_html($topTxt) . '<', $html);
        }

        return $html;
    }

    private static function bindFooter(string $html): string
    {
        if (!str_contains($html, '</footer>')) {
            return $html;
        }

        $copy = Options::string('footer.copyright');
        if ($copy !== '' && $copy !== '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.') {
            $copy = str_replace('{year}', (string) wp_date('Y'), $copy);
            $html = str_replace(
                '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.',
                esc_html($copy),
                $html
            );
        }

        $c2 = Options::string('footer.col2_title');
        if ($c2 !== '' && $c2 !== 'دسترسی سریع') {
            $html = preg_replace(
                '#(<h3 class="mb-4 text-sm font-extrabold text-slate-900">)دسترسی سریع(</h3>)#',
                '$1' . esc_html($c2) . '$2',
                $html,
                1
            ) ?? $html;
        }

        $c3 = Options::string('footer.col3_title');
        if ($c3 !== '' && $c3 !== 'محصولات') {
            $html = preg_replace(
                '#(<h3 class="mb-4 text-sm font-extrabold text-slate-900">)دسته‌بندی محصولات(</h3>)#',
                '$1' . esc_html($c3) . '$2',
                $html,
                1
            ) ?? $html;
        }

        if (!Options::bool('ux.back_to_top', true)) {
            $html = preg_replace(
                '#(<button type="button" data-scroll-top="true")#',
                '$1 hidden',
                $html
            ) ?? $html;
        }

        $enamad = Options::int('footer.enamad', 0);
        $sama   = Options::int('footer.samandehi', 0);
        $badges = '';
        if ($enamad > 0) {
            $badges .= wp_get_attachment_image($enamad, 'medium', false, ['class' => 'h-16 w-auto', 'alt' => __('اینماد', 'erfansanat-pro')]);
        }
        if ($sama > 0) {
            $badges .= wp_get_attachment_image($sama, 'medium', false, ['class' => 'h-16 w-auto', 'alt' => __('ساماندهی', 'erfansanat-pro')]);
        }
        $enamadUrl = Options::string('footer.enamad_url');
        $samaUrl   = Options::string('footer.samandehi_url');
        if ($enamad > 0 && $enamadUrl !== '') {
            $img = wp_get_attachment_image($enamad, 'medium', false, ['class' => 'h-16 w-auto', 'alt' => __('اینماد', 'erfansanat-pro')]);
            $badges = str_replace($img, '<a href="' . esc_url($enamadUrl) . '" rel="noopener" target="_blank">' . $img . '</a>', $badges);
        }
        if ($sama > 0 && $samaUrl !== '') {
            $img = wp_get_attachment_image($sama, 'medium', false, ['class' => 'h-16 w-auto', 'alt' => __('ساماندهی', 'erfansanat-pro')]);
            $badges = str_replace($img, '<a href="' . esc_url($samaUrl) . '" rel="noopener" target="_blank">' . $img . '</a>', $badges);
        }
        if ($badges !== '') {
            $html = str_replace(
                '</footer>',
                '<div class="esp-trust flex flex-wrap items-center justify-center gap-3 pb-6">' . $badges . '</div></footer>',
                $html
            );
        }

        $extras = self::footerSocial() . self::footerNewsletter() . self::footerLegal() . self::footerWidgets();
        if ($extras !== '') {
            $html = str_replace(
                '<div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6',
                $extras . '<div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6',
                $html
            );
        }

        if (Options::string('ux.scroll_top_position', 'left') === 'right') {
            $html = str_replace(
                'flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row',
                'flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row-reverse',
                $html
            );
        }

        $c1 = Options::string('footer.col1_title');
        if ($c1 !== '') {
            $html = preg_replace(
                '#(<div class="text-base font-extrabold text-slate-900">[^<]+</div>)#',
                '$1<div class="text-xs font-bold text-emerald-800">' . esc_html($c1) . '</div>',
                $html,
                1
            ) ?? $html;
        }

        $c4 = Options::string('footer.col4_title');
        if ($c4 !== '' && $c4 !== 'اعتماد') {
            $html = str_replace('>اعتماد<', '>' . esc_html($c4) . '<', $html);
        }

        if (!Options::bool('footer.show_knowledge_badge', true)) {
            $html = str_replace('شرکت دانش‌بنیان نورپردازی شهری و صنعتی', '', $html);
        }

        if (Options::bool('footer.show_vat', false)) {
            $bits = [];
            foreach (
                [
                    'company.national_id'    => __('شناسه ملی', 'erfansanat-pro'),
                    'company.economic_code'  => __('کد اقتصادی', 'erfansanat-pro'),
                    'company.registration_no'=> __('شماره ثبت', 'erfansanat-pro'),
                    'company.vat_id'         => __('شناسه مالیات', 'erfansanat-pro'),
                ] as $key => $label
            ) {
                $val = Options::string($key);
                if ($val !== '') {
                    $bits[] = esc_html($label) . ' ' . esc_html($val);
                }
            }
            if ($bits !== []) {
                $html = str_replace(
                    '</footer>',
                    '<p class="px-5 pb-4 text-center text-[11px] text-slate-500">' . implode(' · ', $bits) . '</p></footer>',
                    $html
                );
            }
        }

        return $html;
    }

    private static function bindPages(string $html): string
    {
        $map = [
            'pages.about_title'       => ['شرکت دانش‌بنیان — تأسیس ۱۳۷۸', 'درباره شرکت'],
            'pages.faq_title'         => ['مرکز پاسخگویی فنی و بازرگانی'],
            'pages.licenses_title'    => ['گواهینامه‌ها، استانداردها و تاییدیه‌های رسمی'],
            'pages.recruitment_title' => ['همکاری با خانواده بزرگ عرفان صنعت اصفهان'],
            'pages.refund_title'      => ['ضمانت‌نامه رسمی کارخانه دانش‌بنیان عرفان صنعت'],
            'pages.contact_title'     => ['تماس با ما؛'],
            'pages.services_title'    => ['خدمات مهندسی و اجرایی'],
        ];

        $stock = [
            'pages.about_title'       => 'درباره عرفان صنعت',
            'pages.faq_title'         => 'سؤالات متداول',
            'pages.licenses_title'    => 'مجوزها و افتخارات',
            'pages.recruitment_title' => 'همکاری با ما',
            'pages.refund_title'      => 'بازگشت کالا',
            'pages.contact_title'     => 'تماس با ما',
            'pages.services_title'    => 'خدمات مهندسی و اجرایی',
        ];

        foreach ($map as $key => $needles) {
            $val = Options::string($key);
            if ($val === '' || (isset($stock[$key]) && $val === $stock[$key])) {
                continue;
            }
            foreach ($needles as $needle) {
                if ($needle !== '') {
                    $html = str_replace($needle, esc_html($val), $html);
                }
            }
        }

        foreach (['pages.about_intro', 'pages.faq_intro', 'pages.services_intro', 'pages.refund_intro', 'pages.account_intro'] as $key) {
            $val = Options::string($key);
            if ($val === '') {
                continue;
            }
            $html = preg_replace(
                '#(<p class="mt-6 max-w-\[[^\]]+\] border-r-2 border-emerald-500/60 pr-5[^"]*">)(.*?)(</p>)#s',
                '$1' . esc_html($val) . '$3',
                $html,
                1
            ) ?? $html;
        }

        if (!Options::bool('pages.contact_show_form', true) && str_contains($html, 'data-contact-form')) {
            $html = preg_replace('#<form[^>]*data-contact-form="true"[^>]*>.*?</form>#s', '', $html, 1) ?? $html;
        }

        $faqCta = Options::string('pages.faq_cta');
        if ($faqCta !== '') {
            $html = str_replace('هنوز پاسخ نگرفتید؟ با ما تماس بگیرید', esc_html($faqCta), $html);
        }

        return $html;
    }

    private static function bindForms(string $html): string
    {
        if (!str_contains($html, 'data-contact-form')) {
            return $html;
        }

        $nonce = wp_create_nonce('esp_front');

        $html = preg_replace_callback(
            '#<form([^>]*data-contact-form="true"[^>]*)>(.*?)</form>#s',
            static function (array $m) use ($nonce): string {
                $attrs = $m[1];
                $inner = $m[2];
                $n     = 0;
                $inner = preg_replace_callback(
                    '#<input\b([^>]*)>#',
                    static function (array $im) use (&$n): string {
                        $a = $im[1];
                        if (preg_match('/\bname=/', $a)) {
                            return $im[0];
                        }
                        $type = 'text';
                        if (preg_match('/\btype="([^"]+)"/', $a, $tm)) {
                            $type = strtolower($tm[1]);
                        }
                        $name = match ($type) {
                            'tel'    => 'phone',
                            'email'  => 'email',
                            'hidden' => '',
                            'file'   => 'resume',
                            default  => ($n++ === 0 ? 'name' : 'org'),
                        };
                        if ($name === '') {
                            return $im[0];
                        }

                        $id = preg_match('/\\bid=/', $a) ? '' : ' id="esp-f-' . $name . '"';

                        return '<input name="' . $name . '"' . $id . $a . '>';
                    },
                    $inner
                ) ?? $inner;

                if (!preg_match('/<textarea[^>]*\bname=/', $inner)) {
                    $inner = preg_replace('#<textarea\b#', '<textarea name="message" id="esp-f-message"', $inner, 1) ?? $inner;
                }
                if (!preg_match('/<select[^>]*\bname=/', $inner)) {
                    $inner = preg_replace('#<select\b#', '<select name="department"', $inner, 1) ?? $inner;
                    $inner = preg_replace('#<select\b(?![^>]*\bname=)#', '<select name="experience"', $inner, 1) ?? $inner;
                }

                $isRecruit = str_contains($inner, 'name="department"') || str_contains($inner, 'واحد سازمانی');
                $action    = $isRecruit ? 'esp_recruit' : 'esp_contact';
                $hidden    = '<input type="hidden" name="action" value="' . esc_attr($action) . '" />'
                    . '<input type="hidden" name="nonce" value="' . esc_attr($nonce) . '" />'
                    . '<input type="text" name="website" class="esp-hp" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;height:0;width:0;opacity:0" />';
                $productId = absint($_GET['product'] ?? 0);
                if ($productId > 0) {
                    $hidden .= '<input type="hidden" name="product" value="' . esc_attr((string) $productId) . '" />';
                }

                if (!str_contains($attrs, 'method=')) {
                    $attrs .= ' method="post"';
                }
                if ($isRecruit && !str_contains($attrs, 'enctype=')) {
                    $attrs .= ' enctype="multipart/form-data"';
                }

                return '<form' . $attrs . '>' . $hidden . $inner . '</form>';
            },
            $html
        ) ?? $html;

        return $html;
    }

    private static function bindSearch(string $html): string
    {
        if (!str_contains($html, 'data-global-search-input')) {
            return $html;
        }

        $action = esc_url(home_url('/'));

        return preg_replace_callback(
            '#<input\b[^>]*data-global-search-input="true"[^>]*>#i',
            static function (array $m) use ($action, $html): string {
                $tag = $m[0];
                $pos = strpos($html, $tag);
                if ($pos !== false) {
                    $before = substr($html, max(0, $pos - 180), 180);
                    if (preg_match('#<form\b[^>]*>\s*$#i', $before) === 1) {
                        return $tag;
                    }
                }
                if (!preg_match('/\bname=/i', $tag)) {
                    $tag = preg_replace('/<input\b/i', '<input name="s"', $tag, 1) ?? $tag;
                }
                if (!preg_match('/\bautocomplete=/i', $tag)) {
                    $tag = preg_replace('/<input\b/i', '<input autocomplete="off"', $tag, 1) ?? $tag;
                }

                return '<form method="get" action="' . $action . '" role="search" style="display:contents">' . $tag . '</form>';
            },
            $html
        ) ?? $html;
    }

    private static function bindCart(string $html): string
    {
        if (!function_exists('WC')) {
            return $html;
        }
        $wc = WC();
        if (!is_object($wc) || !isset($wc->cart) || !$wc->cart) {
            return $html;
        }

        $count = (int) $wc->cart->get_cart_contents_count();
        $total = (float) $wc->cart->get_cart_contents_total();
        $items = $wc->cart->get_cart();

        $fa = Storefront::fa((string) $count);
        $html = preg_replace(
            '#(data-header-cart-badge="true"[^>]*>)۳#u',
            '$1' . $fa,
            $html,
            1
        ) ?? $html;

        if ($count === 0) {
            $html = preg_replace(
                '#(<[^>]*data-header-cart-badge="true"[^>]*)>#',
                '$1 hidden>',
                $html,
                1
            ) ?? $html;
        }

        if (!str_contains($html, 'data-cart-modal-items-list')) {
            return $html;
        }

        $html = preg_replace(
            '#(data-cart-modal-count="true"[^>]*>)۳ کالا#u',
            '$1' . $fa . ' کالا',
            $html,
            1
        ) ?? $html;

        $rows = '';
        foreach ($items as $key => $item) {
            $product = $item['data'] ?? null;
            if (!is_object($product) || !method_exists($product, 'get_name')) {
                continue;
            }
            $qty   = (int) ($item['quantity'] ?? 1);
            $id    = method_exists($product, 'get_id') ? (int) $product->get_id() : 0;
            $url   = $id > 0 ? (string) get_permalink($id) : '#';
            $title = (string) $product->get_name();
            $unit  = method_exists($product, 'get_price') ? (float) $product->get_price() : 0.0;
            $line  = $unit * $qty;
            $img   = '';
            if (method_exists($product, 'get_image')) {
                $img = $product->get_image('woocommerce_thumbnail', ['class' => 'h-full w-full object-cover']);
            }
            $rows .= '<div data-cart-modal-row="' . esc_attr((string) $key) . '" data-product-id="' . esc_attr((string) $id) . '" data-unit-price="' . esc_attr((string) (int) $unit) . '" data-current-qty="' . esc_attr((string) $qty) . '" class="items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-3 flex flex-col sm:flex-row sm:gap-4 sm:p-3.5">';
            $rows .= '<div class="flex w-full items-center gap-3 sm:w-auto sm:min-w-0 sm:flex-1">';
            $rows .= '<a href="' . esc_url($url) . '" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200/80 bg-white">' . $img . '</a>';
            $rows .= '<div class="min-w-0 flex-1"><a href="' . esc_url($url) . '" class="truncate block text-xs font-black text-slate-900 hover:text-emerald-700 sm:text-[13.5px]">' . esc_html($title) . '</a>';
            $rows .= '<div class="mt-1 flex items-center gap-2 text-[11px]"><span class="font-semibold text-slate-400">فی واحد:</span><span class="font-bold text-slate-700 tabular-nums">' . esc_html(self::faMoney($unit)) . '</span></div></div></div>';
            $rows .= '<div class="flex w-full items-center justify-between gap-3 sm:w-auto sm:justify-end"><span data-cart-modal-qty="' . esc_attr((string) $key) . '" class="min-w-9 px-1.5 text-center font-mono">' . esc_html(Storefront::fa((string) $qty)) . '</span>';
            $rows .= '<span data-cart-modal-row-total="' . esc_attr((string) $key) . '" class="text-xs font-black text-emerald-800">' . esc_html(self::faMoney($line)) . '</span></div></div>';
        }

        $html = preg_replace_callback(
            '#(<div data-cart-modal-items-list="true"[^>]*>).*?(<div data-cart-modal-empty)#s',
            static function (array $m) use ($rows): string {
                return $m[1] . $rows . $m[2];
            },
            $html,
            1
        ) ?? $html;

        if ($count === 0) {
            $html = preg_replace(
                '#(data-cart-modal-empty="true" class="flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center) hidden"#',
                '$1 flex"',
                $html,
                1
            ) ?? $html;
        }

        $html = preg_replace(
            '#(<button type="button" data-cart-modal-restore="true")#',
            '$1 hidden',
            $html,
            1
        ) ?? $html;

        $html = preg_replace(
            '#(<div class="rounded-2xl border border-emerald-100/90 bg-emerald-50/35 p-3.5 sm:p-4")#',
            '$1 hidden',
            $html,
            1
        ) ?? $html;

        $html = preg_replace(
            '#(data-cart-modal-total="true"[^>]*>)[^<]*#u',
            '$1' . esc_html(self::faMoney($total)),
            $html,
            1
        ) ?? $html;

        return $html;
    }

    private static function faMoney(float $n): string
    {
        $formatted = number_format($n, 0, '', ',');

        return Storefront::fa($formatted) . ' تومان';
    }

    private static function bindLanguage(string $html): string
    {
        if (!Options::bool('header.language_switcher', false) || !Options::bool('hreflang.show_switcher', true)) {
            return $html;
        }
        if (!str_contains($html, 'data-navbar-header')) {
            return $html;
        }

        $links = HreflangManager::switcherLinks();
        if (count(array_filter($links)) < 2) {
            return $html;
        }

        $out = '<nav class="esp-lang flex items-center gap-1 text-[11px] font-black" aria-label="' . esc_attr__('تغییر زبان', 'erfansanat-pro') . '">';
        foreach (['fa' => 'FA', 'en' => 'EN', 'ar' => 'AR'] as $code => $label) {
            $href = $links[$code] ?? '';
            if ($href === '') {
                continue;
            }
            $out .= '<a class="rounded-lg px-1.5 py-0.5 hover:bg-emerald-50 hover:text-emerald-800" href="' . esc_url($href) . '" hreflang="' . esc_attr($code) . '">' . esc_html($label) . '</a>';
        }
        $out .= '</nav>';

        $html = preg_replace(
            '#(<div class="flex items-center gap-3.5">)#',
            '$1' . $out,
            $html,
            1
        ) ?? $html;

        return $html;
    }

    private static function bindMap(string $html): string
    {
        if (!str_contains($html, 'factory.jpg') || !Options::bool('pages.contact_show_map', true)) {
            return $html;
        }

        $embed = Options::string('contact.map_embed');
        if ($embed === '' || !str_contains($embed, '<iframe')) {
            $lat = Options::string('contact.lat');
            $lng = Options::string('contact.lng');
            $link = Options::string('contact.map_link');
            if ($lat !== '' && $lng !== '') {
                $src = 'https://maps.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) . '&z=15&output=embed';
                $embed = '<iframe src="' . esc_url($src) . '" width="100%" height="360" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
            } elseif ($link !== '') {
                $embed = '<iframe src="' . esc_url($link) . '" width="100%" height="360" loading="lazy"></iframe>';
            } else {
                return $html;
            }
        }

        $safe = wp_kses($embed, [
            'iframe' => [
                'src'             => true,
                'width'           => true,
                'height'          => true,
                'style'           => true,
                'allowfullscreen' => true,
                'loading'         => true,
                'referrerpolicy'  => true,
                'class'           => true,
                'title'           => true,
            ],
        ]);
        if ($safe === '') {
            return $html;
        }

        return preg_replace(
            '#<img src="[^"]*factory\.jpg" alt="موقعیت کارخانه عرفان صنعت"[^>]*/?>#',
            $safe,
            $html,
            1
        ) ?? $html;
    }

    private static function bindProduct(string $html): string
    {
        if (!str_contains($html, 'data-pdp-add-to-cart')) {
            return $html;
        }
        if (!function_exists('is_product') || !is_product()) {
            return $html;
        }

        $id = (int) get_the_ID();
        if ($id <= 0) {
            return $html;
        }

        $html = str_replace(
            'data-pdp-add-to-cart="true"',
            'data-pdp-add-to-cart="true" data-product-id="' . esc_attr((string) $id) . '"',
            $html
        );

        if (Options::bool('shop.catalog_mode', false)) {
            $html = preg_replace(
                '#(<[^>]*data-pdp-add-to-cart="true"[^>]*)>#',
                '$1 hidden>',
                $html
            ) ?? $html;
        }

        return $html;
    }

    private static function bindNav(string $html): string
    {
        if (!Options::bool('header.wp_nav', false)) {
            return $html;
        }

        if (str_contains($html, 'aria-label="منوی اصلی"') && has_nav_menu('main-mega-menu')) {
            $menu = wp_nav_menu([
                'theme_location' => 'main-mega-menu',
                'container'      => false,
                'items_wrap'     => '%3$s',
                'walker'         => new MenuWalker(),
                'echo'           => false,
                'fallback_cb'    => '__return_empty_string',
                'depth'          => 2,
                'esp_variant'    => 'desktop',
            ]);
            if (is_string($menu) && trim(wp_strip_all_tags($menu)) !== '') {
                $html = preg_replace(
                    '#(<nav aria-label="منوی اصلی"[^>]*>).*?(</nav>)#s',
                    '$1' . $menu . '$2',
                    $html,
                    1
                ) ?? $html;
            }
        }

        $mobileLoc = has_nav_menu('فهرست موبایل') ? 'فهرست موبایل' : (has_nav_menu('main-mega-menu') ? 'main-mega-menu' : '');
        if ($mobileLoc !== '' && str_contains($html, 'overflow-y-auto overscroll-contain')) {
            $menu = wp_nav_menu([
                'theme_location' => $mobileLoc,
                'container'      => false,
                'items_wrap'     => '%3$s',
                'walker'         => new MenuWalker(),
                'echo'           => false,
                'fallback_cb'    => '__return_empty_string',
                'depth'          => 2,
                'esp_variant'    => 'mobile',
            ]);
            if (is_string($menu) && trim(wp_strip_all_tags($menu)) !== '') {
                $html = preg_replace(
                    '#(<div class="flex-1 space-y-2.5 overflow-y-auto overscroll-contain px-3.5 py-3.5">).*?(<div class="shrink-0 space-y-2 border-t border-slate-100 bg-slate-50 p-3.5">)#s',
                    '$1' . $menu . '$2',
                    $html,
                    1
                ) ?? $html;
            }
        }

        return $html;
    }

    private static function bindHome(string $html): string
    {
        if (
            !str_contains($html, 'data-counter-target')
            && !str_contains($html, 'منتخب محصولات')
            && !str_contains($html, 'شهر خود')
        ) {
            return $html;
        }

        $stats = Options::get('home.stats', []);
        if (is_array($stats)) {
            $stats = array_values($stats);
        }
        if (Options::bool('home.stats_enable', true) && is_array($stats) && $stats !== []) {
            $i = 0;
            $html = preg_replace_callback(
                '#data-counter-target="(\d+)"([^>]*>)([^<]*)#u',
                static function (array $m) use ($stats, &$i): string {
                    if (!isset($stats[$i]) || !is_array($stats[$i])) {
                        $i++;

                        return $m[0];
                    }
                    $item = $stats[$i];
                    $i++;
                    $raw = (string) ($item['number'] ?? '');
                    $num = preg_replace('/\D+/', '', $raw) ?: $m[1];
                    $suffix = (string) ($item['suffix'] ?? '+');
                    $display = Storefront::fa((string) $num) . $suffix;

                    return 'data-counter-target="' . esc_attr((string) $num) . '"' . $m[2] . $display;
                },
                $html
            ) ?? $html;
        }

        $pTitle = Options::string('home.products_title');
        if ($pTitle !== '' && $pTitle !== 'محصولات منتخب') {
            $html = preg_replace(
                '#منتخب محصولات <span class="text-emerald-700">عرفان صنعت اصفهان</span>#',
                esc_html($pTitle),
                $html,
                1
            ) ?? $html;
        }

        $jTitle = Options::string('home.projects_title');
        if ($jTitle !== '' && $jTitle !== 'پروژه‌های اجراشده') {
            $html = preg_replace(
                '#نمونه‌کارهای اجراشده در <span class="text-emerald-700">کلان‌شهرهای کشور</span>#',
                esc_html($jTitle),
                $html,
                1
            ) ?? $html;
        }

        $about = Options::string('home.about_title');
        if ($about !== '') {
            $html = str_replace('درباره شرکت دانش‌بنیان عرفان صنعت اصفهان', esc_html($about), $html);
        }

        $ctaTitle = Options::string('home.cta_title');
        if ($ctaTitle !== '') {
            $html = str_replace(
                'روشنایی و هویت بصری متمایز را به <span class="text-emerald-700">شهر خود</span> دعوت کنید',
                esc_html($ctaTitle),
                $html
            );
        }

        $ctaText = Options::string('home.cta_text');
        if ($ctaText !== '') {
            $html = str_replace(
                'واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.',
                esc_html($ctaText),
                $html
            );
        }

        $aboutText = Options::string('home.about_text');
        if ($aboutText !== '') {
            $html = preg_replace(
                '#(<p class="text-\[13px\] leading-7 text-slate-600">)(.*?)(</p>)#s',
                '$1' . esc_html($aboutText) . '$3',
                $html,
                1
            ) ?? $html;
        }

        $ctaBtn = Options::string('home.cta_btn');
        if ($ctaBtn !== '' && $ctaBtn !== 'تماس با ما') {
            $html = preg_replace(
                '#(id="contact"[^>]*>[\s\S]{0,2500}?>)تماس با ما<#u',
                '$1' . esc_html($ctaBtn) . '<',
                $html,
                1
            ) ?? $html;
        }

        $ctaUrl = Options::string('home.cta_url');
        if ($ctaUrl !== '') {
            $html = preg_replace(
                '#href="/contact/"#',
                'href="' . esc_url($ctaUrl) . '"',
                $html,
                1
            ) ?? $html;
        }

        $blogTitle = Options::string('home.blog_title');
        if ($blogTitle !== '' && $blogTitle !== 'آخرین مقالات') {
            $html = str_replace('ویترین مقالات کاربردی عرفان صنعت', esc_html($blogTitle), $html);
        }

        $svcTitle = Options::string('home.services_title');
        if ($svcTitle !== '') {
            $html = str_replace('خدمات مهندسی و اجرایی', esc_html($svcTitle), $html);
        }

        $contactTitle = Options::string('home.contact_title');
        if ($contactTitle !== '') {
            $html = preg_replace(
                '#(<section id="contact"[^>]*>[\s\S]{0,800}?<h2[^>]*>)(.*?)(</h2>)#u',
                '$1' . esc_html($contactTitle) . '$3',
                $html,
                1
            ) ?? $html;
        }

        if (!Options::bool('home.hero_enable', true)) {
            $html = self::hideSectionId($html, 'home');
        }
        if (!Options::bool('home.projects_enable', true)) {
            $html = self::hideSectionId($html, 'projects');
        }
        if (!Options::bool('home.about_enable', true)) {
            $html = self::hideSectionId($html, 'about');
        }
        if (!Options::bool('home.products_enable', true)) {
            $html = self::hideSectionId($html, 'products');
        }
        if (!Options::bool('home.services_enable', true)) {
            $html = self::hideSectionId($html, 'services');
        }
        if (!Options::bool('home.blog_enable', true)) {
            $html = self::hideSectionId($html, 'blog-preview');
        }
        if (!Options::bool('home.contact_enable', true)) {
            $html = self::hideSectionId($html, 'contact');
        }
        if (!Options::bool('home.stats_enable', true)) {
            $html = preg_replace('#(<[^>]*data-counter-target="[^"]*"[^>]*)>#', '$1 hidden>', $html) ?? $html;
        }
        if (!Options::bool('home.certificates_enable', true)) {
            $html = self::hideSectionAria($html, 'گواهینامه‌ها، استانداردها و تاییدیه‌های رسمی');
        }
        if (!Options::bool('home.brands_enable', true)) {
            $html = self::hideSectionAria($html, 'مشتریان و سازمان‌های همکار عرفان صنعت');
        }
        if (!Options::bool('home.map_enable', true)) {
            $html = self::hideSectionAria($html, 'موقعیت کارخانه روی نقشه و پشتیبانی فنی عرفان صنعت');
        }

        return $html;
    }

    private static function socialHref(string $key): string
    {
        $url = Options::string($key);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^(https?:|mailto:|tel:)#i', $url)) {
            return $url;
        }

        return match ($key) {
            'contact.whatsapp' => (static function () use ($url): string {
                $digits = preg_replace('/\D+/', '', $url) ?: $url;
                $href   = 'https://wa.me/' . $digits;
                $msg    = Options::string('contact.whatsapp_message');
                if ($msg !== '') {
                    $href .= '?text=' . rawurlencode($msg);
                }

                return $href;
            })(),
            'contact.telegram'  => 'https://t.me/' . ltrim($url, '@'),
            'contact.instagram' => 'https://www.instagram.com/' . ltrim($url, '@'),
            'contact.eitaa'     => 'https://eitaa.com/' . ltrim($url, '@'),
            'contact.bale'      => 'https://ble.ir/' . ltrim($url, '@'),
            'contact.rubika'    => 'https://rubika.ir/' . ltrim($url, '@'),
            'contact.x'         => 'https://x.com/' . ltrim($url, '@'),
            default             => $url,
        };
    }

    private static function footerSocial(): string
    {
        if (!Options::bool('footer.show_social', true)) {
            return '';
        }

        $map = [
            'contact.instagram' => __('اینستاگرام', 'erfansanat-pro'),
            'contact.telegram'  => __('تلگرام', 'erfansanat-pro'),
            'contact.whatsapp'  => __('واتساپ', 'erfansanat-pro'),
            'contact.linkedin'  => __('لینکدین', 'erfansanat-pro'),
            'contact.aparat'    => __('آپارات', 'erfansanat-pro'),
            'contact.youtube'   => __('یوتیوب', 'erfansanat-pro'),
            'contact.eitaa'     => __('ایتا', 'erfansanat-pro'),
            'contact.bale'      => __('بله', 'erfansanat-pro'),
            'contact.rubika'    => __('روبیکا', 'erfansanat-pro'),
            'contact.x'         => __('X', 'erfansanat-pro'),
        ];
        $out = '';
        foreach ($map as $key => $label) {
            $href = self::socialHref($key);
            if ($href === '') {
                continue;
            }
            $out .= '<a class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100" href="' . esc_url($href) . '" rel="noopener" target="_blank">' . esc_html($label) . '</a>';
        }
        if ($out === '') {
            return '';
        }

        return '<div class="esp-footer-social flex flex-wrap items-center justify-center gap-2 pb-6">' . $out . '</div>';
    }

    private static function footerNewsletter(): string
    {
        if (!Options::bool('footer.show_newsletter', false)) {
            return '';
        }

        $title = Options::string('footer.newsletter_title', __('عضویت در خبرنامه', 'erfansanat-pro'));
        $ph    = Options::string('footer.newsletter_placeholder', __('ایمیل شما', 'erfansanat-pro'));
        $note  = Options::string('footer.newsletter_privacy');

        $html  = '<form class="esp-nl mx-auto mb-6 flex max-w-md flex-col gap-2" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        $html .= '<input type="hidden" name="action" value="esp_newsletter" />';
        $html .= wp_nonce_field('esp_newsletter', 'esp_nl_nonce', true, false);
        $html .= '<input type="text" name="website" class="esp-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />';
        if ($title !== '') {
            $html .= '<label class="text-sm font-extrabold text-slate-900" for="esp-nl-email">' . esc_html($title) . '</label>';
        }
        $html .= '<div class="flex gap-2">';
        $html .= '<input id="esp-nl-email" type="email" name="email" required class="h-11 flex-1 rounded-xl border border-emerald-200 bg-white px-3 text-sm" placeholder="' . esc_attr($ph) . '" />';
        $html .= '<button type="submit" class="h-11 rounded-xl bg-emerald-700 px-4 text-xs font-black text-white">' . esc_html__('عضویت', 'erfansanat-pro') . '</button>';
        $html .= '</div>';
        if ($note !== '') {
            $html .= '<p class="text-[11px] text-slate-500">' . esc_html($note) . '</p>';
        }
        $html .= '</form>';

        return $html;
    }

    private static function footerWidgets(): string
    {
        if (!is_active_sidebar('footer-1') && !is_active_sidebar('footer-2') && !is_active_sidebar('footer-3')) {
            return '';
        }

        ob_start();
        echo '<div class="esp-footer-widgets grid gap-6 pb-10 md:grid-cols-3">';
        foreach (['footer-1', 'footer-2', 'footer-3'] as $id) {
            echo '<div class="esp-footer-widgets__col">';
            if (is_active_sidebar($id)) {
                dynamic_sidebar($id);
            }
            echo '</div>';
        }
        echo '</div>';

        return (string) ob_get_clean();
    }

    private static function bindReviews(string $html): string
    {
        if (!str_contains($html, 'data-review-form')) {
            return $html;
        }

        $id = (int) get_the_ID();
        if ($id <= 0) {
            return $html;
        }

        $nonce = wp_create_nonce('esp_front');
        $html  = str_replace('data-review-name="true"', 'name="author" id="esp-review-name" data-review-name="true"', $html);
        $html  = str_replace('data-review-org="true"', 'name="org" data-review-org="true"', $html);
        $html  = str_replace('data-review-comment="true"', 'name="comment" id="esp-review-comment" data-review-comment="true"', $html);
        $html  = str_replace(
            '<label class="mb-1 block text-xs font-extrabold text-slate-700">نام و نام خانوادگی *</label>',
            '<label for="esp-review-name" class="mb-1 block text-xs font-extrabold text-slate-700">نام و نام خانوادگی *</label>',
            $html
        );
        $html  = str_replace(
            '<label class="mb-1 block text-xs font-extrabold text-slate-700">متن دیدگاه شما *</label>',
            '<label for="esp-review-comment" class="mb-1 block text-xs font-extrabold text-slate-700">متن دیدگاه شما *</label>',
            $html
        );

        $hidden = '<input type="hidden" name="action" value="esp_review" />'
            . '<input type="hidden" name="nonce" value="' . esc_attr($nonce) . '" />'
            . '<input type="hidden" name="post_id" value="' . esc_attr((string) $id) . '" />'
            . '<input type="text" name="website" class="esp-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />';

        $html = preg_replace(
            '#<form([^>]*data-review-form="true"[^>]*)>#',
            '<form$1 method="post">' . $hidden,
            $html,
            1
        ) ?? $html;

        return $html;
    }

    private static function bindCatalog(string $html): string
    {
        if (!Options::bool('shop.catalog_mode', false)) {
            return $html;
        }

        $html = preg_replace(
            '#(<div class="text-\\[11px\\] font-semibold text-slate-400 line-through">)[^<]*تومان(</div>)#u',
            '$1$2',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#(<div class="text-\\[14px\\] font-black[^"]*">)[^<]*تومان(</div>)#u',
            '$1$2',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#(<span class="text-xs font-bold text-slate-400 line-through">)[^<]*تومان(</span>)#u',
            '$1$2',
            $html
        ) ?? $html;

        return $html;
    }

    private static function footerLegal(): string
    {
        $out = '';
        foreach ([
            'legal.privacy_url' => __('حریم خصوصی', 'erfansanat-pro'),
            'legal.terms_url'   => __('شرایط استفاده', 'erfansanat-pro'),
            'legal.refund_url'  => __('بازگشت کالا', 'erfansanat-pro'),
        ] as $key => $label) {
            $href = Options::string($key);
            if ($href === '') {
                continue;
            }
            $out .= '<a class="text-[11px] font-bold text-slate-500 hover:text-emerald-700" href="' . esc_url($href) . '">' . esc_html($label) . '</a>';
        }
        if ($out === '') {
            return '';
        }

        return '<nav class="esp-legal-links flex flex-wrap items-center justify-center gap-3 pb-4">' . $out . '</nav>';
    }

    private static function hideSectionId(string $html, string $id): string
    {
        $id = preg_quote($id, '#');

        return preg_replace(
            '#(<section\b[^>]*\bid="' . $id . '"[^>]*)(>)#i',
            '$1 hidden$2',
            $html,
            1
        ) ?? $html;
    }

    private static function hideSectionAria(string $html, string $label): string
    {
        $label = preg_quote($label, '#');

        return preg_replace(
            '#(<section\b[^>]*aria-label="' . $label . '"[^>]*)(>)#u',
            '$1 hidden$2',
            $html,
            1
        ) ?? $html;
    }

}
