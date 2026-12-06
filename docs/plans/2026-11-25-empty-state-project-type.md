# Empty State — Project Type Archive Improvement Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** بهبود طراحی empty state در صفحات taxonomy `project_type` و بقیه archive پروژه‌ها وقتی هیچ پروژه‌ای یافت نشد — کادر باید فضای کامل ستون محتوا را پر کند و طراحی جذاب‌تری داشته باشد.

**Architecture:** Empty state فعلی در `archive-projects.php` (خطوط ۵۱۷–۵۵۵) یک کارت کوچک با `max-w-xl mx-auto` است که فضای ستون محتوا (`lg:col-span-8 xl:col-span-9`) را پر نمی‌کند. راه‌حل: حذف محدودیت عرض، اضافه کردن طراحی full-width با بخش‌های اطلاعاتی (لینک به taxonomy‌های دیگر، پیشنهاد فیلتر، CTAs) که کل ناحیه را پر کند.

**Tech Stack:** PHP, Tailwind CSS (utility classes), Inline SVG icons, WordPress template functions

**Spec:** تصویر آپلودشده از کاربر — کادر خالی و کوچک که باید به یک layout پر و زیبا تبدیل شود

## Global Constraints

- همه متن‌ها به فارسی و با `esc_html_e()` یا `esc_html()` escape شوند
- از `get_post_type_archive_link('projects')` برای لینک بازگشت استفاده شود
- از متغیرهای موجود در scope فایل استفاده شود: `$currentTerm`, `$rawTermTitle`, `$hasActiveFilters`, `$projectTypes`, `$cities`, `$topProjectTypes`, `$topCities`
- کلاس‌های Tailwind فقط از همان پالت موجود در فایل استفاده کنند (emerald, slate, white, rose)
- RTL layout حفظ شود (`dir="rtl"`)

---

### Task 1: بازطراحی Empty State در archive-projects.php

**Files:**
- Modify: `archive-projects.php:517-554`

**Interfaces:**
- Consumes: `$currentTerm` (WP_Term|null), `$rawTermTitle` (string), `$hasActiveFilters` (bool), `$topProjectTypes` (array), `$topCities` (array), `$projectTypes` (array), `$cities` (array)
- Produces: یک full-width empty state HTML block که جایگزین کادر کوچک فعلی می‌شود

---

- [x] **Step 1: کد فعلی empty state را شناسایی کن**

  در `archive-projects.php` خطوط ۵۱۷ تا ۵۵۵ را پیدا کن:
  ```php
  <?php else : ?>
      <div class="py-6 sm:py-10">
          <div class="mx-auto max-w-xl rounded-3xl ...">
  ```
  این کادر با `max-w-xl` و `mx-auto` فضا را پر نمی‌کند.

- [x] **Step 2: بلوک empty state جدید را بنویس**

  کد زیر را جایگزین کن — یک layout full-width با چند بخش:

  ```php
  <?php else : ?>
  <div class="w-full space-y-6">

      <!-- Hero Empty Banner -->
      <div class="relative w-full overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
          <!-- Decorative background -->
          <div class="pointer-events-none absolute inset-0" aria-hidden="true">
              <div class="absolute inset-0" style="background-image:radial-gradient(900px 400px at 50% -10%, rgba(16,185,129,0.07), transparent 60%)"></div>
              <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-emerald-100/40 blur-[90px]"></div>
              <div class="absolute -left-20 bottom-0 h-64 w-64 rounded-full bg-teal-50/60 blur-[90px]"></div>
          </div>

          <div class="relative z-10 flex flex-col items-center justify-center px-6 py-16 text-center sm:py-20 lg:py-24">
              <!-- Icon -->
              <div class="mb-6 inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500 shadow-inner ring-8 ring-emerald-50/60">
                  <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 8 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>
                      <path d="M12 11v6"/><path d="M9 14h6"/>
                  </svg>
              </div>

              <!-- Title -->
              <h2 class="text-2xl font-black text-slate-900 sm:text-3xl">
                  <?php if ($currentTerm) : ?>
                      پروژه‌ای در دسته «<span class="text-emerald-700"><?php echo esc_html($rawTermTitle); ?></span>» یافت نشد
                  <?php else : ?>
                      <?php esc_html_e('پروژه‌ای در این بخش یافت نشد', 'erfansanat'); ?>
                  <?php endif; ?>
              </h2>
              <p class="mt-3 max-w-lg text-sm font-semibold leading-7 text-slate-500 sm:text-base">
                  <?php esc_html_e('در حال حاضر هیچ پروژه‌ای تحت این فیلتر یا دسته‌بندی ثبت نشده است. فیلترهای دیگر را امتحان کنید یا به آرشیو کامل پروژه‌ها بازگردید.', 'erfansanat'); ?>
              </p>

              <!-- Action Buttons -->
              <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                  <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"
                     class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-black text-white shadow-sm transition-all hover:bg-emerald-800 hover:shadow-md">
                      <span><?php esc_html_e('مشاهده همه پروژه‌ها', 'erfansanat'); ?></span>
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 rotate-180" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                  </a>
                  <?php if ($hasActiveFilters) : ?>
                      <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"
                         class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm font-extrabold text-rose-700 transition-colors hover:bg-rose-100">
                          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                          <span><?php esc_html_e('حذف فیلترهای فعال', 'erfansanat'); ?></span>
                      </a>
                  <?php endif; ?>
              </div>
          </div>
      </div>

      <!-- Suggested Project Types -->
      <?php if (!empty($topProjectTypes) && count($topProjectTypes) >= 2) : ?>
      <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
          <div class="mb-4 flex items-center gap-2">
              <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
              </span>
              <h3 class="text-sm font-black text-slate-900"><?php esc_html_e('پیشنهاد: سایر دسته‌بندی‌های پروژه', 'erfansanat'); ?></h3>
          </div>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
              <?php foreach ($topProjectTypes as $pType) :
                  $isCurrentActive = ($currentTerm && $currentTerm->term_id === $pType->term_id);
                  if ($isCurrentActive) continue;
              ?>
                  <a href="<?php echo esc_url(get_term_link($pType)); ?>"
                     class="group flex flex-col items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50/60 px-3 py-4 text-center text-xs font-bold text-slate-700 transition-all hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-800 hover:shadow-xs">
                      <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white shadow-xs ring-1 ring-slate-100 group-hover:ring-emerald-200 transition-all">
                          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                      </span>
                      <span class="leading-tight"><?php echo esc_html($pType->name); ?></span>
                      <span class="rounded-md bg-white px-2 py-0.5 text-[10px] font-black text-slate-400 ring-1 ring-slate-100">
                          <?php echo (int) $pType->count; ?> پروژه
                      </span>
                  </a>
              <?php endforeach; ?>
          </div>
      </div>
      <?php endif; ?>

      <!-- Suggested Cities -->
      <?php if (!empty($topCities)) : ?>
      <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
          <div class="mb-4 flex items-center gap-2">
              <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              </span>
              <h3 class="text-sm font-black text-slate-900"><?php esc_html_e('پروژه‌ها را بر اساس استان و شهر ببینید', 'erfansanat'); ?></h3>
          </div>
          <div class="flex flex-wrap gap-2">
              <?php foreach ($topCities as $topC) : ?>
                  <a href="<?php echo esc_url(get_term_link($topC)); ?>"
                     class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 transition-all hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-500" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                      <?php echo esc_html($topC->name); ?>
                      <span class="rounded bg-white px-1.5 py-0.5 text-[10px] font-black text-slate-400 ring-1 ring-slate-100"><?php echo (int) $topC->count; ?></span>
                  </a>
              <?php endforeach; ?>
          </div>
      </div>
      <?php endif; ?>

  </div>
  <?php endif; ?>
  ```

- [x] **Step 3: کد فعلی را پیدا و جایگزین کن**

  در `archive-projects.php` بلوک `else` فعلی از `<?php else : ?>` تا `<?php endif; ?>` (خطوط ۵۱۷–۵۵۵) را با کد Step 2 جایگزین کن.

- [x] **Step 4: بررسی بصری**

  مرورگر را باز کن و `http://ese-new-theme.test/project_type/light-tunnel/` را چک کن. تأیید کن که:
  - empty state کل عرض ستون محتوا را پر می‌کند
  - بخش پیشنهادات taxonomy دیگر نمایش دارد
  - بخش شهرها نمایش دارد
  - دکمه‌ها کار می‌کنند (لینک به آرشیو کامل)

- [x] **Step 5: Commit**

  ```bash
  git add archive-projects.php
  git commit -m "feat: redesign empty state for project archive — full-width layout with suggested filters"
  ```

---

## Self-Review

**Spec coverage:**
- ✅ کادر خالی کوچک → layout پر و full-width  
- ✅ طراحی بهتر: hero banner با decorative gradient، icon بزرگ‌تر، تایتل واضح
- ✅ پیشنهاد taxonomy‌های دیگر (project_type)
- ✅ پیشنهاد فیلتر شهر
- ✅ CTAs واضح (همه پروژه‌ها + حذف فیلتر)
- ✅ RTL سازگار

**Placeholder scan:** هیچ TBD یا TODO ای وجود ندارد.

**Type consistency:** همه متغیرها از scope فایل اصلی استفاده می‌کنند — `$currentTerm`, `$rawTermTitle`, `$hasActiveFilters`, `$topProjectTypes`, `$topCities` همگی از خطوط ۱۲–۵۶ تعریف شده‌اند.
