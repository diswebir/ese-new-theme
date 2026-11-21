<?php
/**
 * Preview File: Hero Top-Right Notch Styles Comparison.
 *
 * Provides 3 distinct styling approaches for the hero notch badge
 * allowing real-time interactive switching, responsive testing, and live comparison.
 *
 * @package ErfanSanat\Theme
 */

// Bootstrap WordPress if accessed directly
if (!defined('ABSPATH')) {
    $wpLoad = __DIR__ . '/../../../wp-load.php';
    if (file_exists($wpLoad)) {
        require_once $wpLoad;
    }
}

// Fallback helper functions if WordPress is not loaded
if (!function_exists('es_asset')) {
    function es_asset(string $path = ''): string {
        return 'assets/' . ltrim($path, '/');
    }
}
if (!function_exists('es_opt')) {
    function es_opt(string $key, $default = '') {
        return $default;
    }
}

$heroImage = function_exists('es_asset') ? es_asset('images/hero.jpg') : 'assets/images/hero.jpg';
$siteUrl   = function_exists('home_url') ? home_url() : '#';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پیش‌نمایش استایل‌های نوتچ هیرو | عرفان صنعت اصفهان</title>
    
    <!-- Theme Tailwind CSS -->
    <link rel="stylesheet" href="<?php echo esc_url(es_asset('css/styles.css')); ?>">
    <link rel="stylesheet" href="<?php echo esc_url(es_asset('css/woocommerce-custom.css')); ?>">
    
    <style>
        body {
            font-family: 'iranyekan', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f1f5f4;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .preview-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            padding: 12px 20px;
            color: #fff;
        }
        .btn-tab {
            transition: all 0.2s ease;
        }
        .btn-tab.active {
            background-color: #059669;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.4);
            border-color: #10b981;
        }
        .style-container {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .hidden-style {
            display: none !important;
        }
        /* Pulse dot for Style 3 */
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.6; }
        }
        .pulse-emerald {
            animation: pulseDot 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>
<body class="min-h-screen bg-[#f1f5f4] antialiased">

    <!-- Top Preview Control Bar -->
    <header class="preview-bar">
        <div class="mx-auto flex max-w-[1300px] flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-500 font-bold text-slate-950 text-xs">ESE</span>
                <div>
                    <h1 class="text-sm font-black text-white sm:text-base">انتخاب استایل بخش بالای هیرو (Hero Notch Badge)</h1>
                    <p class="text-[11px] text-slate-400">۳ مدل بازطراحی‌شده بر اساس تصویر ارسالی با رعایت رنگ‌بندی، نسبت‌ها و واکنش‌گرایی</p>
                </div>
            </div>

            <!-- Switcher Buttons -->
            <div class="flex flex-wrap items-center gap-1.5" role="tablist">
                <button type="button" data-switch="1" class="btn-tab inline-flex items-center gap-1.5 rounded-xl border border-slate-700 bg-slate-800/80 px-3.5 py-1.5 text-xs font-bold text-slate-200 hover:border-slate-500 cursor-pointer">
                    <span class="h-2 w-2 rounded-full bg-blue-400"></span>
                    <span>استایل ۱: صنعتی و مهندسی</span>
                </button>
                <button type="button" data-switch="2" class="btn-tab active inline-flex items-center gap-1.5 rounded-xl border border-emerald-500 bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-md cursor-pointer">
                    <span class="h-2 w-2 rounded-full bg-white"></span>
                    <span>استایل ۲: معماری و عمق نرم (پیشنهادی)</span>
                </button>
                <button type="button" data-switch="3" class="btn-tab inline-flex items-center gap-1.5 rounded-xl border border-slate-700 bg-slate-800/80 px-3.5 py-1.5 text-xs font-bold text-slate-200 hover:border-slate-500 cursor-pointer">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                    <span>استایل ۳: نوری های‌تک و گلس</span>
                </button>
                <button type="button" data-switch="all" class="btn-tab inline-flex items-center gap-1.5 rounded-xl border border-slate-700 bg-slate-800/80 px-3.5 py-1.5 text-xs font-bold text-amber-300 hover:border-amber-400 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                    <span>مقایسه هم‌زمان (هر ۳)</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="py-8 px-3 sm:px-6 lg:px-8">
        
        <!-- Live Preview Single View (Interactive) -->
        <section id="single-preview-section" class="mx-auto max-w-[1300px]">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-3.5 shadow-xs border border-slate-200/80">
                <div class="flex items-center gap-2">
                    <span id="current-badge-indicator" class="rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-extrabold text-emerald-800">
                        نمای زنده: استایل ۲ (معماری و عمق نرم - پیشنهادی)
                    </span>
                    <span class="text-xs text-slate-500">دقیقاً روی پس‌زمینه واقعی هیرو و هدر سایت</span>
                </div>
                <div class="flex items-center gap-1 text-xs text-slate-500">
                    <span class="hidden sm:inline">شبیه‌سازی عرض تصویر:</span>
                    <button type="button" onclick="setFrameWidth('100%')" class="rounded-lg border border-slate-200 px-2 py-1 hover:bg-slate-50 font-mono text-[11px]">100%</button>
                    <button type="button" onclick="setFrameWidth('1024px')" class="rounded-lg border border-slate-200 px-2 py-1 hover:bg-slate-50 font-mono text-[11px]">1024px</button>
                    <button type="button" onclick="setFrameWidth('768px')" class="rounded-lg border border-slate-200 px-2 py-1 hover:bg-slate-50 font-mono text-[11px]">768px</button>
                    <button type="button" onclick="setFrameWidth('420px')" class="rounded-lg border border-slate-200 px-2 py-1 hover:bg-slate-50 font-mono text-[11px]">Mobile</button>
                </div>
            </div>

            <!-- Hero Mock Frame -->
            <div id="hero-frame-wrapper" class="mx-auto transition-all duration-300" style="max-width: 100%;">
                <div class="relative rounded-[2rem] bg-slate-950 sm:rounded-[2.75rem] overflow-hidden shadow-2xl border border-slate-800">
                    <div class="relative h-[480px] w-full sm:h-[550px] lg:h-[600px]">
                        
                        <!-- Real Hero Image & Atmospheric Background -->
                        <div class="pointer-events-none absolute inset-0 overflow-hidden">
                            <img src="<?php echo esc_url($heroImage); ?>" alt="پس‌زمینه هیرو عرفان صنعت" class="absolute inset-0 h-full w-full object-cover object-center scale-105 opacity-90">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-slate-950/45"></div>
                            <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_52%,rgba(16,185,129,0.22),transparent_62%)]"></div>
                        </div>

                        <!-- Center Play Button (Context) -->
                        <div class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center">
                            <div dir="ltr" class="absolute bottom-[60%] left-1/2 -translate-x-1/2 font-mono text-[52px] font-black tracking-widest text-white/40 sm:text-[120px] select-none">
                                ESE
                            </div>
                            <div class="h-20 w-20 sm:h-24 sm:w-24 rounded-full border border-white/40 bg-slate-950/60 backdrop-blur-md flex items-center justify-center text-white shadow-xl">
                                <span class="h-10 w-10 sm:h-12 sm:w-12 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center font-bold">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"/></svg>
                                </span>
                            </div>
                        </div>

                        <!-- Top-Left Pills (Context) -->
                        <div class="absolute left-6 top-6 z-10 hidden sm:flex items-center gap-2">
                            <span class="rounded-xl border border-white/25 bg-slate-950/50 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-md">نورپردازی شهری</span>
                            <span class="rounded-xl border border-white/25 bg-slate-950/50 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-md">تونل نوری</span>
                            <span class="rounded-xl border border-white/25 bg-slate-950/50 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-md">درخت نوری هوشمند</span>
                        </div>


                        <!-- ============================================================== -->
                        <!-- STYLE 1: Modern Industrial & Technical Badge (صنعتی و مهندسی) -->
                        <!-- ============================================================== -->
                        <div id="notch-style-1" class="style-container hidden-style absolute -top-px -right-px z-20" data-style="1">
                            <div class="relative w-[295px] max-w-[88vw] rounded-bl-[1.75rem] bg-[#f6f8f7] px-4 pt-3 pb-3.5 xs:w-[335px] sm:w-[400px] sm:rounded-bl-[2.25rem] sm:px-5 sm:pt-4 sm:pb-4 lg:w-[435px] lg:rounded-bl-[2.35rem] lg:px-6 lg:pt-4 lg:pb-5 shadow-sm">
                                
                                <!-- Kicker: شرکت دانش‌بنیان -->
                                <div class="mb-1 flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 text-[11px] sm:text-[12.5px] font-black text-emerald-700">
                                        <span class="inline-block h-3.5 w-1 shrink-0 rounded-full bg-emerald-600"></span>
                                        <span class="tracking-tight">شرکت دانش‌بنیان</span>
                                    </div>
                                    <span class="rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[9.5px] font-mono font-bold text-slate-600">CERTIFIED</span>
                                </div>

                                <!-- Brand Title: عرفان صنعت اصفهان -->
                                <h1 class="text-right text-[15px] xs:text-[17px] sm:text-[19px] lg:text-[21px] leading-snug font-black tracking-tight text-slate-900">
                                    عرفان صنعت اصفهان
                                </h1>

                                <!-- Sub-bar Box: تولیدکننده تجهیزات نورپردازی شهری + ESE -->
                                <div class="mt-2 flex items-center justify-start sm:mt-2.5">
                                    <div class="relative inline-flex w-full items-center justify-between gap-2 overflow-hidden rounded-xl border border-slate-300/80 bg-white px-2.5 py-1.5 sm:px-3.5 sm:py-2 text-right shadow-2xs">
                                        <div class="flex items-center gap-2 min-w-0 pr-0.5">
                                            <span aria-hidden="true" class="h-4 w-1 shrink-0 rounded-full bg-emerald-600"></span>
                                            <span class="text-[11.5px] xs:text-[12.5px] sm:text-[13.5px] lg:text-[14.5px] font-extrabold tracking-tight text-slate-800 whitespace-nowrap truncate">
                                                تولیدکننده تجهیزات نورپردازی شهری
                                            </span>
                                        </div>
                                        <span class="inline-flex shrink-0 items-center rounded-lg bg-emerald-700 px-2 py-0.5 font-mono text-[9.5px] sm:text-[10.5px] font-black tracking-wider text-white shadow-2xs">
                                            ESE
                                        </span>
                                    </div>
                                </div>

                                <!-- Architectural Inverted Corner Fillets -->
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -left-[35px] top-0 h-9 w-9 text-[#f6f8f7]"><path d="M36 0H0C19.882 0 36 16.118 36 36V0Z" fill="currentColor"></path></svg>
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -bottom-[35px] right-0 h-9 w-9 text-[#f6f8f7]"><path d="M36 0V36C36 16.118 19.882 0 0 0H36Z" fill="currentColor"></path></svg>
                            </div>
                        </div>


                        <!-- ============================================================== -->
                        <!-- STYLE 2: Architectural Depth & Fluid Layers (پیشنهادی)        -->
                        <!-- ============================================================== -->
                        <div id="notch-style-2" class="style-container absolute -top-px -right-px z-20" data-style="2">
                            <div class="relative w-[300px] max-w-[88vw] rounded-bl-[1.85rem] bg-[#f6f8f7] px-4 pt-3.5 pb-3.5 xs:w-[340px] sm:w-[410px] sm:rounded-bl-[2.35rem] sm:px-5 sm:pt-4 sm:pb-4 lg:w-[445px] lg:rounded-bl-[2.5rem] lg:px-6 lg:pt-4 lg:pb-5 shadow-xs">
                                
                                <!-- Kicker: شرکت دانش‌بنیان (با بچ کپسولی شکیل و آیکون تاییدیه) -->
                                <div class="mb-1.5 flex items-center justify-between">
                                    <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100/70 border border-emerald-300/50 px-2.5 py-0.5 text-[10.5px] sm:text-[11.5px] font-black text-emerald-800">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="text-emerald-600"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                        <span>شرکت دانش‌بنیان</span>
                                    </div>
                                    <span class="text-[10px] sm:text-[11px] font-extrabold text-slate-600">پایه ۱ کشوری</span>
                                </div>

                                <!-- Brand Title: عرفان صنعت اصفهان (پرکنتراست و وزن بسیار سنگین) -->
                                <h1 class="text-right text-[16px] xs:text-[18px] sm:text-[20px] lg:text-[22px] leading-snug font-black tracking-tight text-slate-950">
                                    عرفان صنعت اصفهان
                                </h1>

                                <!-- Sub-bar Box: تولیدکننده تجهیزات نورپردازی شهری + ESE -->
                                <div class="mt-2 flex items-center justify-start sm:mt-2.5">
                                    <div class="relative inline-flex w-full items-center justify-between gap-2 overflow-hidden rounded-2xl border border-emerald-500/35 bg-gradient-to-l from-white via-emerald-50/30 to-white px-3 py-1.5 sm:px-3.5 sm:py-2 text-right shadow-xs">
                                        <div class="flex items-center gap-1.5 min-w-0 pr-0.5">
                                            <span aria-hidden="true" class="h-4 w-1 shrink-0 rounded-full bg-emerald-600"></span>
                                            <span class="text-[11.5px] xs:text-[12.5px] sm:text-[14px] lg:text-[15px] font-black tracking-tight text-emerald-950 whitespace-nowrap truncate">
                                                تولیدکننده تجهیزات نورپردازی شهری
                                            </span>
                                        </div>
                                        <span class="inline-flex shrink-0 items-center rounded-xl bg-gradient-to-br from-emerald-600 to-emerald-800 px-2.5 py-1 font-mono text-[9.5px] sm:text-[10.5px] font-black tracking-wider text-white shadow-2xs ring-1 ring-emerald-400/30">
                                            ESE
                                        </span>
                                    </div>
                                </div>

                                <!-- Architectural Inverted Corner Fillets -->
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -left-[35px] top-0 h-9 w-9 text-[#f6f8f7]"><path d="M36 0H0C19.882 0 36 16.118 36 36V0Z" fill="currentColor"></path></svg>
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -bottom-[35px] right-0 h-9 w-9 text-[#f6f8f7]"><path d="M36 0V36C36 16.118 19.882 0 0 0H36Z" fill="currentColor"></path></svg>
                            </div>
                        </div>


                        <!-- ============================================================== -->
                        <!-- STYLE 3: Luminous Frosted Glass & Smart Lighting Accents      -->
                        <!-- ============================================================== -->
                        <div id="notch-style-3" class="style-container hidden-style absolute -top-px -right-px z-20" data-style="3">
                            <div class="relative w-[305px] max-w-[88vw] rounded-bl-[1.85rem] bg-[#f6f8f7]/95 backdrop-blur-md px-4 pt-3.5 pb-3.5 xs:w-[345px] sm:w-[415px] sm:rounded-bl-[2.35rem] sm:px-5 sm:pt-4 sm:pb-4 lg:w-[450px] lg:rounded-bl-[2.5rem] lg:px-6 lg:pt-4 lg:pb-5 shadow-xl border-b border-l border-white/60">
                                
                                <!-- Kicker: شرکت دانش‌بنیان (با پالس سبز نوری متحرک) -->
                                <div class="mb-1.5 flex items-center justify-between">
                                    <div class="flex items-center gap-2 text-[11px] sm:text-[12.5px] font-black text-emerald-700">
                                        <span class="relative flex h-2.5 w-2.5">
                                            <span class="pulse-emerald absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-600"></span>
                                        </span>
                                        <span class="tracking-tight">شرکت دانش‌بنیان</span>
                                    </div>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        تولید ملی
                                    </span>
                                </div>

                                <!-- Brand Title: عرفان صنعت اصفهان (مدرن و متمایز) -->
                                <h1 class="text-right text-[16px] xs:text-[18px] sm:text-[20px] lg:text-[22px] leading-snug font-black tracking-tight text-slate-900 drop-shadow-xs">
                                    عرفان صنعت اصفهان
                                </h1>

                                <!-- Sub-bar Box: باکس های‌تک کانتراستی با نئون و ESE طلایی/زمردی -->
                                <div class="mt-2 flex items-center justify-start sm:mt-2.5">
                                    <div class="relative inline-flex w-full items-center justify-between gap-2 overflow-hidden rounded-xl border border-emerald-500/40 bg-slate-900 px-3 py-1.5 sm:px-3.5 sm:py-2 text-right shadow-md">
                                        <div class="flex items-center gap-2 min-w-0 pr-0.5">
                                            <span aria-hidden="true" class="h-3.5 w-1 shrink-0 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)]"></span>
                                            <span class="text-[11px] xs:text-[12px] sm:text-[13.5px] lg:text-[14px] font-extrabold tracking-tight text-white whitespace-nowrap truncate">
                                                تولیدکننده تجهیزات نورپردازی شهری
                                            </span>
                                        </div>
                                        <span class="inline-flex shrink-0 items-center rounded-lg bg-emerald-400 px-2 py-0.5 font-mono text-[9.5px] sm:text-[10px] font-black tracking-wider text-slate-950 shadow-[0_0_12px_rgba(52,211,153,0.6)]">
                                            ESE
                                        </span>
                                    </div>
                                </div>

                                <!-- Architectural Inverted Corner Fillets -->
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -left-[35px] top-0 h-9 w-9 text-[#f6f8f7]/95"><path d="M36 0H0C19.882 0 36 16.118 36 36V0Z" fill="currentColor"></path></svg>
                                <svg viewBox="0 0 36 36" aria-hidden="true" class="pointer-events-none absolute -bottom-[35px] right-0 h-9 w-9 text-[#f6f8f7]/95"><path d="M36 0V36C36 16.118 19.882 0 0 0H36Z" fill="currentColor"></path></svg>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>


        <!-- ============================================================== -->
        <!-- SIDE BY SIDE COMPARISON SECTION (Shown when 'all' is selected) -->
        <!-- ============================================================== -->
        <section id="all-comparison-section" class="mx-auto max-w-[1300px] mt-8 hidden-style">
            <div class="mb-4 text-center">
                <h2 class="text-lg font-black text-slate-900 sm:text-xl">مقایسه هم‌زمان هر ۳ استایل در یک نما</h2>
                <p class="text-xs text-slate-500 mt-1">می‌توانید هر ۳ مدل را مستقیم در کنار هم مقایسه کرده و شماره استایل مدنظرتان را اعلام کنید.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Card 1 -->
                <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
                    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2.5">
                        <span class="rounded-lg bg-blue-100 text-blue-800 px-2 py-0.5 text-xs font-black">استایل ۱</span>
                        <span class="text-xs font-bold text-slate-500">صنعتی و مهندسی</span>
                    </div>
                    <div class="rounded-2xl bg-slate-900 p-4 relative overflow-hidden min-h-[220px] flex items-start justify-end">
                        <div class="absolute inset-0 bg-cover bg-center opacity-30" style="background-image: url('<?php echo esc_url($heroImage); ?>');"></div>
                        <div class="relative w-full rounded-2xl bg-[#f6f8f7] p-3.5 shadow-sm">
                            <div class="mb-1 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-[11px] font-black text-emerald-700">
                                    <span class="inline-block h-3 w-1 rounded-full bg-emerald-600"></span>
                                    <span>شرکت دانش‌بنیان</span>
                                </div>
                                <span class="rounded bg-slate-200 px-1 text-[9px] font-mono font-bold text-slate-600">CERTIFIED</span>
                            </div>
                            <div class="text-[15px] font-black text-slate-900">عرفان صنعت اصفهان</div>
                            <div class="mt-2 flex items-center justify-between rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-right">
                                <span class="text-[11.5px] font-extrabold text-slate-800">تولیدکننده تجهیزات نورپردازی شهری</span>
                                <span class="rounded bg-emerald-700 px-1.5 py-0.5 font-mono text-[9px] font-black text-white">ESE</span>
                            </div>
                        </div>
                    </div>
                    <ul class="mt-3 text-xs text-slate-600 space-y-1.5 pr-2">
                        <li>• ساختار تمیز، منظم و رسمی</li>
                        <li>• کادربندی مویی با بردرهای دقیق مهندسی</li>
                        <li>• تگ مشخص CERTIFIED برای دانش‌بنیان</li>
                    </ul>
                </div>

                <!-- Card 2 (Recommended) -->
                <div class="rounded-2xl bg-white p-4 shadow-md border-2 border-emerald-500 relative">
                    <span class="absolute -top-3 left-4 rounded-full bg-emerald-600 text-white px-3 py-0.5 text-[11px] font-black shadow-xs">
                        پیشنهادی ما
                    </span>
                    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2.5">
                        <span class="rounded-lg bg-emerald-100 text-emerald-800 px-2 py-0.5 text-xs font-black">استایل ۲</span>
                        <span class="text-xs font-bold text-slate-500">معماری و عمق نرم</span>
                    </div>
                    <div class="rounded-2xl bg-slate-900 p-4 relative overflow-hidden min-h-[220px] flex items-start justify-end">
                        <div class="absolute inset-0 bg-cover bg-center opacity-30" style="background-image: url('<?php echo esc_url($heroImage); ?>');"></div>
                        <div class="relative w-full rounded-2xl bg-[#f6f8f7] p-3.5 shadow-xs">
                            <div class="mb-1.5 flex items-center justify-between">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100/70 border border-emerald-300/50 px-2 py-0.5 text-[10px] font-black text-emerald-800">
                                    ★ شرکت دانش‌بنیان
                                </span>
                                <span class="text-[10px] font-extrabold text-slate-600">پایه ۱ کشوری</span>
                            </div>
                            <div class="text-[16px] font-black text-slate-950">عرفان صنعت اصفهان</div>
                            <div class="mt-2 flex items-center justify-between rounded-xl border border-emerald-500/35 bg-gradient-to-l from-white via-emerald-50/30 to-white px-2.5 py-1.5 text-right">
                                <span class="text-[11.5px] font-black text-emerald-950">تولیدکننده تجهیزات نورپردازی شهری</span>
                                <span class="rounded-lg bg-gradient-to-br from-emerald-600 to-emerald-800 px-2 py-0.5 font-mono text-[9px] font-black text-white">ESE</span>
                            </div>
                        </div>
                    </div>
                    <ul class="mt-3 text-xs text-slate-600 space-y-1.5 pr-2">
                        <li>• هماهنگی فوق‌العاده با کات‌اوت معماری هیرو</li>
                        <li>• بج سبز ارگانیک و گرادیان ملایم لایه‌ای</li>
                        <li>• تایپوگرافی چشم‌نواز با بیشترین خوانایی</li>
                    </ul>
                </div>

                <!-- Card 3 -->
                <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
                    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2.5">
                        <span class="rounded-lg bg-purple-100 text-purple-800 px-2 py-0.5 text-xs font-black">استایل ۳</span>
                        <span class="text-xs font-bold text-slate-500">نوری و گلس های‌تک</span>
                    </div>
                    <div class="rounded-2xl bg-slate-900 p-4 relative overflow-hidden min-h-[220px] flex items-start justify-end">
                        <div class="absolute inset-0 bg-cover bg-center opacity-30" style="background-image: url('<?php echo esc_url($heroImage); ?>');"></div>
                        <div class="relative w-full rounded-2xl bg-[#f6f8f7]/95 backdrop-blur-md p-3.5 shadow-xl border border-white/60">
                            <div class="mb-1.5 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-[11px] font-black text-emerald-700">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>شرکت دانش‌بنیان</span>
                                </div>
                                <span class="text-[9.5px] font-extrabold text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">تولید ملی</span>
                            </div>
                            <div class="text-[16px] font-black text-slate-900">عرفان صنعت اصفهان</div>
                            <div class="mt-2 flex items-center justify-between rounded-xl border border-emerald-500/40 bg-slate-900 px-2.5 py-1.5 text-right">
                                <span class="text-[11px] font-extrabold text-white">تولیدکننده تجهیزات نورپردازی شهری</span>
                                <span class="rounded-md bg-emerald-400 px-1.5 py-0.5 font-mono text-[9px] font-black text-slate-950 shadow-xs">ESE</span>
                            </div>
                        </div>
                    </div>
                    <ul class="mt-3 text-xs text-slate-600 space-y-1.5 pr-2">
                        <li>• گلس‌مورفیسم نیمه‌شفاف با افکت مات شیشه‌ای</li>
                        <li>• پالس نوری زمردی (نماد تجهیزات روشنایی زنده)</li>
                        <li>• باکس تیره های‌تک با بردر نئونی و بج ESE روشن</li>
                    </ul>
                </div>

            </div>
        </section>

        <!-- Feedback helper guide -->
        <div class="mx-auto max-w-[1300px] mt-8 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 text-emerald-950 text-xs sm:text-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold">✓</span>
                <div>
                    <span class="font-black">راهنمای انتخاب:</span>
                    <span>هر کدام از استایل‌ها (۱، ۲ یا ۳) را که می‌پسندید در چت اعلام بفرمایید تا بلافاصله روی فایل اصلی قالب پیاده‌سازی و نهایی شود.</span>
                </div>
            </div>
            <a href="<?php echo esc_url($siteUrl); ?>" class="shrink-0 rounded-xl bg-slate-900 px-4 py-2 font-bold text-white hover:bg-slate-800">
                مشاهده صفحه اصلی فعلی ←
            </a>
        </div>

    </main>

    <!-- Client-side Switcher Script -->
    <script>
        const buttons = document.querySelectorAll('[data-switch]');
        const style1 = document.getElementById('notch-style-1');
        const style2 = document.getElementById('notch-style-2');
        const style3 = document.getElementById('notch-style-3');
        const singleSection = document.getElementById('single-preview-section');
        const allSection = document.getElementById('all-comparison-section');
        const badgeIndicator = document.getElementById('current-badge-indicator');
        const frameWrapper = document.getElementById('hero-frame-wrapper');

        const styleNames = {
            '1': 'نمای زنده: استایل ۱ (صنعتی و مهندسی)',
            '2': 'نمای زنده: استایل ۲ (معماری و عمق نرم - پیشنهادی)',
            '3': 'نمای زنده: استایل ۳ (نوری های‌تک و گلس)'
        };

        function switchStyle(target) {
            buttons.forEach(b => b.classList.remove('active', 'bg-emerald-600', 'text-white', 'border-emerald-500'));
            
            const activeBtn = document.querySelector(`[data-switch="${target}"]`);
            if (activeBtn) {
                activeBtn.classList.add('active', 'bg-emerald-600', 'text-white', 'border-emerald-500');
            }

            if (target === 'all') {
                singleSection.classList.add('hidden-style');
                allSection.classList.remove('hidden-style');
            } else {
                singleSection.classList.remove('hidden-style');
                allSection.classList.add('hidden-style');

                style1.classList.add('hidden-style');
                style2.classList.add('hidden-style');
                style3.classList.add('hidden-style');

                if (target === '1') style1.classList.remove('hidden-style');
                if (target === '2') style2.classList.remove('hidden-style');
                if (target === '3') style3.classList.remove('hidden-style');

                if (badgeIndicator && styleNames[target]) {
                    badgeIndicator.textContent = styleNames[target];
                }
            }
        }

        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-switch');
                switchStyle(target);
            });
        });

        function setFrameWidth(w) {
            frameWrapper.style.maxWidth = w;
        }
    </script>
</body>
</html>
