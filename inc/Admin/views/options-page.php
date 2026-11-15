<?php
/**
 * Theme Options Admin View.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;

$options = $options ?? get_option(\ErfanSanat\Theme\Admin\ThemeOptions::OPTION_NAME, []);
$nonce = wp_create_nonce(\ErfanSanat\Theme\Admin\ThemeOptions::NONCE_ACTION);
?>

<div class="wrap erfansanat-admin-wrap" style="direction: rtl; font-family: Tahoma, Vazirmatn, sans-serif; margin-top: 20px;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; max-width: 1200px;">
        
        <!-- Header -->
        <div style="background: linear-gradient(135deg, #059669 0%, #047857 100%); padding: 24px 32px; color: #ffffff; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 700;">داشبورد و تنظیمات اختصاصی عرفان صنعت اصفهان</h1>
                <p style="margin: 6px 0 0 0; opacity: 0.9; font-size: 14px;">مدیریت کامل بخش‌های پوسته، اطلاعات هدر، فوتر، تماس و بخش‌های پویا بدون نیاز به صفحه‌ساز</p>
            </div>
            <div>
                <button type="button" id="es-save-btn" class="button button-primary" style="background: #10b981; border-color: #059669; height: 42px; padding: 0 24px; font-size: 15px; font-weight: 600; border-radius: 8px;">
                    ذخیره تغییرات
                </button>
            </div>
        </div>

        <!-- Alert Notification Bar -->
        <div id="es-notification" style="display: none; padding: 14px 24px; font-size: 14px; font-weight: 600;"></div>

        <!-- Main Form & Tabbed Interface -->
        <form id="es-options-form">
            <input type="hidden" name="action" value="erfansanat_save_options">
            <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">

            <div style="display: flex; min-height: 600px;">
                <!-- Sidebar Tabs Navigation -->
                <div style="width: 240px; background: #f8fafc; border-left: 1px solid #e2e8f0; padding: 16px 0;">
                    <ul class="es-tabs" style="margin: 0; padding: 0; list-style: none;">
                        <li><a href="#tab-general" class="es-tab-link active" style="display: block; padding: 14px 24px; color: #1e293b; text-decoration: none; font-weight: 600; border-right: 4px solid #059669; background: #ffffff;">اطلاعات عمومی و برند</a></li>
                        <li><a href="#tab-header" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">تنظیمات هدر و اعلان</a></li>
                        <li><a href="#tab-footer" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">تنظیمات فوتر و کپی‌رایت</a></li>
                        <li><a href="#tab-contact" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">اطلاعات تماس و کارخانه</a></li>
                        <li><a href="#tab-social" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">شبکه‌های اجتماعی</a></li>
                        <li><a href="#tab-custom-code" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">اسکریپت‌های سفارشی</a></li>
                    </ul>
                </div>

                <!-- Tabs Content Panels -->
                <div style="flex: 1; padding: 32px;">
                    
                    <!-- Tab 1: General -->
                    <div id="tab-general" class="es-tab-pane" style="display: block;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">اطلاعات عمومی و لوگو</h2>
                        
                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">لوگوی اصلی سایت (SVG یا PNG):</label>
                            <input type="text" name="options[site_logo]" id="es_site_logo" value="<?php echo esc_attr($options['site_logo'] ?? ''); ?>" style="width: 70%; max-width: 450px;" class="regular-text">
                            <button type="button" class="button es-upload-media" data-target="#es_site_logo">انتخاب رسانه</button>
                            <p class="description">در صورت خالی بودن، لوگوی پیش‌فرض پوسته از assets/images/ese-logo.svg بارگذاری می‌شود.</p>
                        </div>

                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">عنوان و شعار برند:</label>
                            <input type="text" name="options[brand_slogan]" value="<?php echo esc_attr($options['brand_slogan'] ?? 'وقتی کیفیت و ماندگاری مهمه'); ?>" style="width: 100%; max-width: 500px;" class="regular-text">
                        </div>
                    </div>

                    <!-- Tab 2: Header -->
                    <div id="tab-header" class="es-tab-pane" style="display: none;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">تنظیمات هدر و نوار اعلان</h2>
                        
                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">فعال‌سازی نوار اعلان بالای هدر:</label>
                            <label>
                                <input type="checkbox" name="options[enable_topbar]" value="1" <?php checked($options['enable_topbar'] ?? '1', '1'); ?>>
                                نمایش نوار اعلان در بالای تمامی صفحات
                            </label>
                        </div>

                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن نوار اعلان:</label>
                            <input type="text" name="options[topbar_text]" value="<?php echo esc_attr($options['topbar_text'] ?? 'تولیدکننده تخصصی سازه‌ها و تجهیزات نورپردازی شهری، معابر و میادین با استاندارد صنعتی'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
                        </div>
                    </div>

                    <!-- Tab 3: Footer -->
                    <div id="tab-footer" class="es-tab-pane" style="display: none;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">تنظیمات فوتر و کپی‌رایت</h2>
                        
                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن معرفی کوتاه شرکت در فوتر:</label>
                            <textarea name="options[footer_about]" rows="4" style="width: 100%; max-width: 650px;"><?php echo esc_textarea($options['footer_about'] ?? 'شرکت دانش‌بنیان عرفان صنعت اصفهان (ESE) با بیش از ۲۵ سال تجربه مهندسی، طراح و سازنده پیشرو المان‌های نوری شهری، درخت‌های نوری هوشمند و تجهیزات روشنایی معابر در سراسر کشور.'); ?></textarea>
                        </div>

                        <div style="margin-bottom: 24px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن کپی‌رایت انتهای سایت:</label>
                            <input type="text" name="options[footer_copyright]" value="<?php echo esc_attr($options['footer_copyright'] ?? 'تمامی حقوق مادی و معنوی متعلق به شرکت عرفان صنعت اصفهان می‌باشد.'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
                        </div>
                    </div>

                    <!-- Tab 4: Contact -->
                    <div id="tab-contact" class="es-tab-pane" style="display: none;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">اطلاعات تماس، کارخانه و پشتیبانی</h2>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">شماره تماس کارخانه اصفهان:</label>
                            <input type="text" name="options[phone_factory]" value="<?php echo esc_attr($options['phone_factory'] ?? '031-33932300'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">شماره همراه و واتساپ مشاوره فروش:</label>
                            <input type="text" name="options[phone_sales]" value="<?php echo esc_attr($options['phone_sales'] ?? '09133100000'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">پست الکترونیک رسمی (Email):</label>
                            <input type="email" name="options[email_contact]" value="<?php echo esc_attr($options['email_contact'] ?? 'info@erfansanat.com'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">نشانی کارخانه و دفتر مرکزی:</label>
                            <textarea name="options[address_factory]" rows="3" style="width: 100%; max-width: 650px;"><?php echo esc_textarea($options['address_factory'] ?? 'اصفهان، شهرک علمی و تحقیقاتی، خیابان فناوری، مجتمع اداری عرفان صنعت'); ?></textarea>
                        </div>
                    </div>

                    <!-- Tab 5: Social -->
                    <div id="tab-social" class="es-tab-pane" style="display: none;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">شبکه‌های اجتماعی</h2>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">اینستاگرام:</label>
                            <input type="url" name="options[social_instagram]" value="<?php echo esc_attr($options['social_instagram'] ?? 'https://instagram.com/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">واتساپ:</label>
                            <input type="url" name="options[social_whatsapp]" value="<?php echo esc_attr($options['social_whatsapp'] ?? 'https://wa.me/989133100000'); ?>" class="regular-text" style="direction: ltr;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">لینکدین:</label>
                            <input type="url" name="options[social_linkedin]" value="<?php echo esc_attr($options['social_linkedin'] ?? 'https://linkedin.com/company/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
                        </div>
                    </div>

                    <!-- Tab 6: Custom Code -->
                    <div id="tab-custom-code" class="es-tab-pane" style="display: none;">
                        <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">کدهای سفارشی (هد و فوتر)</h2>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">کدهای هدر (داخل تگ &lt;head&gt; مانند آنالیتیکس یا متاهای احراز):</label>
                            <textarea name="options[custom_head_code]" rows="5" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['custom_head_code'] ?? ''); ?></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">کدهای فوتر (قبل از بسته شدن تگ &lt;/body&gt; مانند چت آنلاین):</label>
                            <textarea name="options[custom_footer_code]" rows="5" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['custom_footer_code'] ?? ''); ?></textarea>
                        </div>
                    </div>

                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching logic
    const tabLinks = document.querySelectorAll('.es-tab-link');
    const tabPanes = document.querySelectorAll('.es-tab-pane');

    tabLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            tabLinks.forEach(l => {
                l.classList.remove('active');
                l.style.background = 'transparent';
                l.style.borderRightColor = 'transparent';
                l.style.color = '#64748b';
            });
            tabPanes.forEach(p => p.style.display = 'none');

            this.classList.add('active');
            this.style.background = '#ffffff';
            this.style.borderRightColor = '#059669';
            this.style.color = '#1e293b';

            const targetId = this.getAttribute('href');
            const targetPane = document.querySelector(targetId);
            if (targetPane) {
                targetPane.style.display = 'block';
            }
        });
    });

    // Media uploader handler
    document.querySelectorAll('.es-upload-media').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const targetInput = document.querySelector(this.dataset.target);
            const mediaFrame = wp.media({
                title: 'انتخاب یا آپلود تصویر',
                button: { text: 'انتخاب این تصویر' },
                multiple: false
            });

            mediaFrame.on('select', function() {
                const attachment = mediaFrame.state().get('selection').first().toJSON();
                if (targetInput) {
                    targetInput.value = attachment.url;
                }
            });

            mediaFrame.open();
        });
    });

    // AJAX save handler
    const saveBtn = document.getElementById('es-save-btn');
    const form = document.getElementById('es-options-form');
    const notification = document.getElementById('es-notification');

    saveBtn.addEventListener('click', function() {
        saveBtn.disabled = true;
        saveBtn.innerText = 'در حال ذخیره‌سازی...';

        const formData = new FormData(form);

        fetch(ajaxurl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            saveBtn.disabled = false;
            saveBtn.innerText = 'ذخیره تغییرات';

            if (data.success) {
                notification.style.display = 'block';
                notification.style.background = '#dcfce7';
                notification.style.color = '#15803d';
                notification.style.borderBottom = '1px solid #bbf7d0';
                notification.innerText = data.data.message || 'تنظیمات با موفقیت ذخیره شد.';
            } else {
                notification.style.display = 'block';
                notification.style.background = '#fee2e2';
                notification.style.color = '#b91c1c';
                notification.style.borderBottom = '1px solid #fecaca';
                notification.innerText = (data.data && data.data.message) ? data.data.message : 'خطا در ذخیره‌سازی تنظیمات.';
            }

            setTimeout(() => {
                notification.style.display = 'none';
            }, 4000);
        })
        .catch(error => {
            saveBtn.disabled = false;
            saveBtn.innerText = 'ذخیره تغییرات';
            notification.style.display = 'block';
            notification.style.background = '#fee2e2';
            notification.style.color = '#b91c1c';
            notification.innerText = 'خطای ارتباط با سرور رخ داد.';
        });
    });
});
</script>
