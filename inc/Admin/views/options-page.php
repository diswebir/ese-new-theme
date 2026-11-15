<?php
/**
 * Theme Options Admin View.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;

$options = $options ?? get_option(\ErfanSanat\Theme\Admin\ThemeOptions::OPTION_NAME, []);
$nonce = wp_create_nonce(\ErfanSanat\Theme\Admin\ThemeOptions::NONCE_ACTION);
$tabsDir = __DIR__ . '/tabs';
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
                        <li><a href="#tab-megamenu" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">تنظیمات مگامنو</a></li>
                        <li><a href="#tab-footer" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">تنظیمات فوتر و کپی‌رایت</a></li>
                        <li><a href="#tab-contact" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">اطلاعات تماس و کارخانه</a></li>
                        <li><a href="#tab-social" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">شبکه‌های اجتماعی</a></li>
                        <li><a href="#tab-scripts" class="es-tab-link" style="display: block; padding: 14px 24px; color: #64748b; text-decoration: none; font-weight: 600; border-right: 4px solid transparent;">اسکریپت‌های سفارشی</a></li>
                    </ul>
                </div>

                <!-- Tabs Content Panels -->
                <div style="flex: 1; padding: 32px;">
                    <?php
                    $tabFiles = [
                        'tab-general.php',
                        'tab-header.php',
                        'tab-megamenu.php',
                        'tab-footer.php',
                        'tab-contact.php',
                        'tab-social.php',
                        'tab-scripts.php'
                    ];

                    foreach ($tabFiles as $file) {
                        $path = $tabsDir . '/' . $file;
                        if (file_exists($path)) {
                            require $path;
                        }
                    }
                    ?>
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
            if (typeof wp !== 'undefined' && wp.media) {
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
            }
        });
    });

    // AJAX save handler
    const saveBtn = document.getElementById('es-save-btn');
    const form = document.getElementById('es-options-form');
    const notification = document.getElementById('es-notification');

    if (saveBtn && form) {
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
    }
});
</script>
