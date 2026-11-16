const fs = require('fs');

// 1. section-projects-filter.php
let pFilter = fs.readFileSync('template-parts/home/section-projects-filter.php', 'utf8');
pFilter = pFilter.replace(
    '<span>نمونه‌کارهای شاخص</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'projects_filter_kicker\', \'نمونه‌کارهای شاخص\') : \'نمونه‌کارهای شاخص\'); ?></span>'
);
pFilter = pFilter.replace(
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">پروژه‌های <span class="text-emerald-700">نورپردازی شهری</span></h2>',
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'projects_filter_title\', \'پروژه‌های <span class="text-emerald-700">نورپردازی شهری</span>\') : \'پروژه‌های <span class="text-emerald-700">نورپردازی شهری</span>\'); ?></h2>'
);
pFilter = pFilter.replace(
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">اجرای تخصصی پروژه‌های نورپردازی برای شهرداری‌ها و سازمان‌های زیباسازی؛ تلفیق مهندسی سازه، استاندارد حفاظتی IP68 و زیبایی‌شناسی شهری.</p>',
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'projects_filter_desc\', \'اجرای تخصصی پروژه‌های نورپردازی برای شهرداری‌ها و سازمان‌های زیباسازی؛ تلفیق مهندسی سازه، استاندارد حفاظتی IP68 و زیبایی‌شناسی شهری.\') : \'اجرای تخصصی پروژه‌های نورپردازی برای شهرداری‌ها و سازمان‌های زیباسازی؛ تلفیق مهندسی سازه، استاندارد حفاظتی IP68 و زیبایی‌شناسی شهری.\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-projects-filter.php', pFilter, 'utf8');

// 2. section-projects-grid.php
let pGrid = fs.readFileSync('template-parts/home/section-projects-grid.php', 'utf8');
pGrid = pGrid.replace(
    '<span><?php esc_html_e(\'آرشیو تفکیکی پروژه‌های اجرایی\', \'erfansanat\'); ?></span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'urban_kicker\', \'آرشیو تفکیکی پروژه‌های اجرایی\') : \'آرشیو تفکیکی پروژه‌های اجرایی\'); ?></span>'
);
pGrid = pGrid.replace(
    /<\?php esc_html_e\('نمونه‌کارهای اجراشده در', 'erfansanat'\); \?> <span class="text-emerald-700"><\?php esc_html_e\('کلان‌شهرهای کشور', 'erfansanat'\); \?><\/span>/,
    '<?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'urban_title\', \'نمونه‌کارهای اجراشده در <span class="text-emerald-700">کلان‌شهرهای کشور</span>\') : \'نمونه‌کارهای اجراشده در <span class="text-emerald-700">کلان‌شهرهای کشور</span>\'); ?>'
);
fs.writeFileSync('template-parts/home/section-projects-grid.php', pGrid, 'utf8');

// 3. section-features.php
let pFeat = fs.readFileSync('template-parts/home/section-features.php', 'utf8');
pFeat = pFeat.replace(
    '<span>اصالت و هویت صنعتی کارخانه</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'features_kicker\', \'اصالت و هویت صنعتی کارخانه\') : \'اصالت و هویت صنعتی کارخانه\'); ?></span>'
);
pFeat = pFeat.replace(
    '<h3 class="mt-4 text-xl font-black leading-snug text-white sm:text-2xl [text-wrap:balance]">مرجع بومی‌سازی سازه‌های نوری و تجهیزات روشنایی شهری در ایران</h3>',
    '<h3 class="mt-4 text-xl font-black leading-snug text-white sm:text-2xl [text-wrap:balance]"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'features_title\', \'مرجع بومی‌سازی سازه‌های نوری و تجهیزات روشنایی شهری در ایران\') : \'مرجع بومی‌سازی سازه‌های نوری و تجهیزات روشنایی شهری در ایران\'); ?></h3>'
);
pFeat = pFeat.replace(
    '<p class="mt-3 text-right text-xs leading-7 font-medium text-emerald-50/90 sm:text-[13.5px] sm:leading-7">شرکت دانش‌بنیان عرفان صنعت اصفهان با بهره‌گیری از خطوط تمام‌اتوماتیک تزریق پلیمر، واحد قالب‌سازی دقیق و آزمایشگاه کنترل کیفیت، محصولات خود را با استاندارد حفاظتی واقعی IP68 و کدهای رسمی سامانه ستاد و ایران‌کد (GS1) تولید و به سراسر کشور عرضه می‌نماید.</p>',
    '<p class="mt-3 text-right text-xs leading-7 font-medium text-emerald-50/90 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'features_desc\', \'شرکت دانش‌بنیان عرفان صنعت اصفهان با بهره‌گیری از خطوط تمام‌اتوماتیک تزریق پلیمر، واحد قالب‌سازی دقیق و آزمایشگاه کنترل کیفیت، محصولات خود را با استاندارد حفاظتی واقعی IP68 و کدهای رسمی سامانه ستاد و ایران‌کد (GS1) تولید و به سراسر کشور عرضه می‌نماید.\') : \'شرکت دانش‌بنیان عرفان صنعت اصفهان با بهره‌گیری از خطوط تمام‌اتوماتیک تزریق پلیمر، واحد قالب‌سازی دقیق و آزمایشگاه کنترل کیفیت، محصولات خود را با استاندارد حفاظتی واقعی IP68 و کدهای رسمی سامانه ستاد و ایران‌کد (GS1) تولید و به سراسر کشور عرضه می‌نماید.\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-features.php', pFeat, 'utf8');

// 4. section-timeline.php
let pTime = fs.readFileSync('template-parts/home/section-timeline.php', 'utf8');
pTime = pTime.replace(
    '<span>مسیر رشد و تکامل صنعتی</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'timeline_kicker\', \'مسیر رشد و تکامل صنعتی\') : \'مسیر رشد و تکامل صنعتی\'); ?></span>'
);
pTime = pTime.replace(
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">تاریخچه و دستاوردهای <span class="text-emerald-700">عرفان صنعت اصفهان (۱۳۸۰ تا ۱۴۰۵)</span></h2>',
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'timeline_title\', \'تاریخچه و دستاوردهای <span class="text-emerald-700">عرفان صنعت اصفهان (۱۳۸۰ تا ۱۴۰۵)</span>\') : \'تاریخچه و دستاوردهای <span class="text-emerald-700">عرفان صنعت اصفهان (۱۳۸۰ تا ۱۴۰۵)</span>\'); ?></h2>'
);
pTime = pTime.replace(
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">بیش از دو دهه مهندسی و بومی‌سازی؛ از تاسیس کارخانه در سال ۱۳۸۰ تا عبور از ۸۵۰ پروژه شهری و ورود به صنعت نیروگاه‌های خورشیدی با برند «سانیرما» در سال ۱۴۰۵</p>',
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'timeline_desc\', \'بیش از دو دهه مهندسی و بومی‌سازی؛ از تاسیس کارخانه در سال ۱۳۸۰ تا عبور از ۸۵۰ پروژه شهری و ورود به صنعت نیروگاه‌های خورشیدی با برند «سانیرما» در سال ۱۴۰۵\') : \'بیش از دو دهه مهندسی و بومی‌سازی؛ از تاسیس کارخانه در سال ۱۳۸۰ تا عبور از ۸۵۰ پروژه شهری و ورود به صنعت نیروگاه‌های خورشیدی با برند «سانیرما» در سال ۱۴۰۵\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-timeline.php', pTime, 'utf8');

// 5. section-products-featured.php
let pFeatProd = fs.readFileSync('template-parts/home/section-products-featured.php', 'utf8');
pFeatProd = pFeatProd.replace(
    '<span><?php esc_html_e(\'تولیدات تخصصی کارخانه\', \'erfansanat\'); ?></span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'featured_kicker\', \'تولیدات تخصصی کارخانه\') : \'تولیدات تخصصی کارخانه\'); ?></span>'
);
pFeatProd = pFeatProd.replace(
    /<\?php esc_html_e\('منتخب محصولات', 'erfansanat'\); \?> <span class="text-emerald-700"><\?php esc_html_e\('عرفان صنعت اصفهان', 'erfansanat'\); \?><\/span>/,
    '<?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'featured_title\', \'منتخب محصولات <span class="text-emerald-700">عرفان صنعت اصفهان</span>\') : \'منتخب محصولات <span class="text-emerald-700">عرفان صنعت اصفهان</span>\'); ?>'
);
pFeatProd = pFeatProd.replace(
    /<\?php esc_html_e\('تولید صنعتی تجهیزات نورپردازی شهری با عایق‌بندی تزریق مستقیم، بدنه پلی‌کربنات نشکن و کنترلرهای مرکزی بی‌سیم\.', 'erfansanat'\); \?>/,
    '<?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'featured_desc\', \'تولید صنعتی تجهیزات نورپردازی شهری با عایق‌بندی تزریق مستقیم، بدنه پلی‌کربنات نشکن و کنترلرهای مرکزی بی‌سیم.\') : \'تولید صنعتی تجهیزات نورپردازی شهری با عایق‌بندی تزریق مستقیم، بدنه پلی‌کربنات نشکن و کنترلرهای مرکزی بی‌سیم.\'); ?>'
);
fs.writeFileSync('template-parts/home/section-products-featured.php', pFeatProd, 'utf8');

// 6. section-products-catalog.php
let pCat = fs.readFileSync('template-parts/home/section-products-catalog.php', 'utf8');
pCat = pCat.replace(
    '<span>مرجع مشخصات فنی · کدهای سامانه ستاد · کد ملی کالا GS1</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'catalog_kicker\', \'مرجع مشخصات فنی · کدهای سامانه ستاد · کد ملی کالا GS1\') : \'مرجع مشخصات فنی · کدهای سامانه ستاد · کد ملی کالا GS1\'); ?></span>'
);
pCat = pCat.replace(
    '<h3 class="mt-2.5 text-xl font-black text-white sm:text-2xl">کاتالوگ جامع محصولات عرفان صنعت اصفهان (ویرایش ۱۴۰۴)</h3>',
    '<h3 class="mt-2.5 text-xl font-black text-white sm:text-2xl"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'catalog_title\', \'کاتالوگ جامع محصولات عرفان صنعت اصفهان (ویرایش ۱۴۰۴)\') : \'کاتالوگ جامع محصولات عرفان صنعت اصفهان (ویرایش ۱۴۰۴)\'); ?></h3>'
);
pCat = pCat.replace(
    '<p class="mt-2.5 max-w-2xl text-right text-xs leading-7 font-medium text-emerald-50/90 sm:text-[13.5px] sm:leading-7">مشخصات فنی کامل، ابعاد سازه، توان مصرفی، درجه حفاظت IP68 و راهنمای نصب بیش از ۱۲۵ محصول تخصصی نورپردازی شهری در کاتالوگ رسمی کارخانه گردآوری شده است.</p>',
    '<p class="mt-2.5 max-w-2xl text-right text-xs leading-7 font-medium text-emerald-50/90 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'catalog_desc\', \'مشخصات فنی کامل، ابعاد سازه، توان مصرفی، درجه حفاظت IP68 و راهنمای نصب بیش از ۱۲۵ محصول تخصصی نورپردازی شهری در کاتالوگ رسمی کارخانه گردآوری شده است.\') : \'مشخصات فنی کامل، ابعاد سازه، توان مصرفی، درجه حفاظت IP68 و راهنمای نصب بیش از ۱۲۵ محصول تخصصی نورپردازی شهری در کاتالوگ رسمی کارخانه گردآوری شده است.\'); ?></p>'
);
pCat = pCat.replace(
    '<span>مشاهده و دریافت کاتالوگ محصولات</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'catalog_btn_text\', \'مشاهده و دریافت کاتالوگ محصولات\') : \'مشاهده و دریافت کاتالوگ محصولات\'); ?></span>'
);
fs.writeFileSync('template-parts/home/section-products-catalog.php', pCat, 'utf8');

// 7. section-services.php
let pServ = fs.readFileSync('template-parts/home/section-services.php', 'utf8');
pServ = pServ.replace(
    '<span>خدمات مهندسی و اجرایی</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'services_kicker\', \'خدمات مهندسی و اجرایی\') : \'خدمات مهندسی و اجرایی\'); ?></span>'
);
pServ = pServ.replace(
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">خدمات تخصصی <span class="text-emerald-700">نورپردازی شهری</span></h2>',
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'services_title\', \'خدمات تخصصی <span class="text-emerald-700">نورپردازی شهری</span>\') : \'خدمات تخصصی <span class="text-emerald-700">نورپردازی شهری</span>\'); ?></h2>'
);
pServ = pServ.replace(
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">از طراحی سه‌بعدی تا تولید صنعتی و اجرای کامل در محل؛ راهکارهای جامع برای شهرداری‌ها و سازمان‌های عمرانی</p>',
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'services_desc\', \'از طراحی سه‌بعدی تا تولید صنعتی و اجرای کامل در محل؛ راهکارهای جامع برای شهرداری‌ها و سازمان‌های عمرانی\') : \'از طراحی سه‌بعدی تا تولید صنعتی و اجرای کامل در محل؛ راهکارهای جامع برای شهرداری‌ها و سازمان‌های عمرانی\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-services.php', pServ, 'utf8');

// 8. section-standards.php
let pStand = fs.readFileSync('template-parts/home/section-standards.php', 'utf8');
pStand = pStand.replace(
    '<span>مزیت‌های رقابتی کارخانه</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'standards_kicker\', \'مزیت‌های رقابتی کارخانه\') : \'مزیت‌های رقابتی کارخانه\'); ?></span>'
);
pStand = pStand.replace(
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">استانداردهای <span class="text-emerald-700">کیفیت و ماندگاری</span></h2>',
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'standards_title\', \'استانداردهای <span class="text-emerald-700">کیفیت و ماندگاری</span>\') : \'استانداردهای <span class="text-emerald-700">کیفیت و ماندگاری</span>\'); ?></h2>'
);
pStand = pStand.replace(
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">تجهیزات نورپردازی شهری سرمایه‌گذاری بلندمدت هستند؛ هر محصول عرفان صنعت برای سال‌ها کارکرد مداوم در فضای باز مهندسی شده است.</p>',
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'standards_desc\', \'تجهیزات نورپردازی شهری سرمایه‌گذاری بلندمدت هستند؛ هر محصول عرفان صنعت برای سال‌ها کارکرد مداوم در فضای باز مهندسی شده است.\') : \'تجهیزات نورپردازی شهری سرمایه‌گذاری بلندمدت هستند؛ هر محصول عرفان صنعت برای سال‌ها کارکرد مداوم در فضای باز مهندسی شده است.\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-standards.php', pStand, 'utf8');

// 9. section-clients.php
let pClient = fs.readFileSync('template-parts/home/section-clients.php', 'utf8');
pClient = pClient.replace(
    '<span>شبکه گسترده کارفرمایان</span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'clients_kicker\', \'شبکه گسترده کارفرمایان\') : \'شبکه گسترده کارفرمایان\'); ?></span>'
);
pClient = pClient.replace(
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">مشتریان و سازمان‌های <span class="text-emerald-700">همکار عرفان صنعت</span></h2>',
    '<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'clients_title\', \'مشتریان و سازمان‌های <span class="text-emerald-700">همکار عرفان صنعت</span>\') : \'مشتریان و سازمان‌های <span class="text-emerald-700">همکار عرفان صنعت</span>\'); ?></h2>'
);
pClient = pClient.replace(
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">افتخار همراهی با بیش از ۱۸۰ شهرداری، سازمان زیباسازی و پیمانکار عمرانی در سراسر کشور</p>',
    '<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'clients_desc\', \'افتخار همراهی با بیش از ۱۸۰ شهرداری، سازمان زیباسازی و پیمانکار عمرانی در سراسر کشور\') : \'افتخار همراهی با بیش از ۱۸۰ شهرداری، سازمان زیباسازی و پیمانکار عمرانی در سراسر کشور\'); ?></p>'
);
fs.writeFileSync('template-parts/home/section-clients.php', pClient, 'utf8');

// 10. section-blog-preview.php
let pBlog = fs.readFileSync('template-parts/home/section-blog-preview.php', 'utf8');
pBlog = pBlog.replace(
    '<span><?php esc_html_e(\'دانشنامه و مجله فنی\', \'erfansanat\'); ?></span>',
    '<span><?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'blog_kicker\', \'دانشنامه و مجله فنی\') : \'دانشنامه و مجله فنی\'); ?></span>'
);
pBlog = pBlog.replace(
    /<\?php esc_html_e\('جدیدترین مقالات و', 'erfansanat'\); \?> <span class="text-emerald-700"><\?php esc_html_e\('راهنماهای تخصصی نورپردازی', 'erfansanat'\); \?><\/span>/,
    '<?php echo wp_kses_post(function_exists(\'es_opt\') ? es_opt(\'blog_title\', \'جدیدترین مقالات و <span class="text-emerald-700">راهنماهای تخصصی نورپردازی</span>\') : \'جدیدترین مقالات و <span class="text-emerald-700">راهنماهای تخصصی نورپردازی</span>\'); ?>'
);
pBlog = pBlog.replace(
    /<\?php esc_html_e\('بررسی فنی تجهیزات LED، استانداردهای حفاظتی IP68 و راهنمای خرید المان‌های نوری شهری', 'erfansanat'\); \?>/,
    '<?php echo esc_html(function_exists(\'es_opt\') ? es_opt(\'blog_desc\', \'بررسی فنی تجهیزات LED، استانداردهای حفاظتی IP68 و راهنمای خرید المان‌های نوری شهری\') : \'بررسی فنی تجهیزات LED، استانداردهای حفاظتی IP68 و راهنمای خرید المان‌های نوری شهری\'); ?>'
);
pBlog = pBlog.replace(
    "'posts_per_page' => 4,",
    "'posts_per_page' => function_exists('es_opt') ? max(1, (int) es_opt('blog_count', 4)) : 4,"
);
fs.writeFileSync('template-parts/home/section-blog-preview.php', pBlog, 'utf8');

// 11. section-about-intro.php: update industrial city text
let pAbout = fs.readFileSync('template-parts/home/section-about-intro.php', 'utf8');
pAbout = pAbout.replace(
    'شهرک صنعتی جی اصفهان',
    'شهرک صنعتی برق و الکترونیک اصفهان'
);
fs.writeFileSync('template-parts/home/section-about-intro.php', pAbout, 'utf8');

console.log('Successfully bound home section templates to es_opt!');
