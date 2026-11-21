<?php
/**
 * Dedicated Project Metaboxes (Gallery, Finish Time, Related Products, Hreflang).
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ProjectMetaboxes {

    public const NONCE_ACTION = 'erfansanat_project_metabox_save';
    public const NONCE_NAME   = 'erfansanat_project_nonce';

    /**
     * Whitelist of permitted project meta keys.
     */
    public const ALLOWED_KEYS = [
        'second-image',
        'three-image',
        'foure-image',
        'five-image',
        'six-image',
        'finish-pro-time',
        'mortabet_mahsole_2',
        'same_key_hrefl',
        'number2-viewc',
        'hrefmeta_en',
        'hrefmeta_ar',
        'hrefmeta_fa',
        'project_video',
        'project_client',
        'project_duration',
    ];

    /**
     * Initialize Project Metaboxes.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks.
     */
    public function registerHooks(): void {
        add_action('add_meta_boxes', [$this, 'registerMetaboxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueMediaAssets']);
        add_action('save_post_projects', [$this, 'saveProjectMeta']);
    }

    /**
     * Ensure WP Media Library scripts load on projects edit screens.
     */
    public function enqueueMediaAssets(string $hook): void {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && $screen->post_type === 'projects') {
            wp_enqueue_media();
        }
    }

    /**
     * Register meta boxes for projects CPT.
     */
    public function registerMetaboxes(): void {
        add_meta_box(
            'erfansanat_project_details',
            __('اطلاعات تکمیلی، گالری و مشخصات پروژه (عرفان صنعت)', 'erfansanat'),
            [$this, 'renderMetaboxView'],
            'projects',
            'normal',
            'high'
        );
    }

    /**
     * Render metabox view for projects.
     */
    public function renderMetaboxView(\WP_Post $post): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $galleryKeys = [
            'second-image' => __('تصویر گالری ۲', 'erfansanat'),
            'three-image'  => __('تصویر گالری ۳', 'erfansanat'),
            'foure-image'  => __('تصویر گالری ۴', 'erfansanat'),
            'five-image'   => __('تصویر گالری ۵', 'erfansanat'),
            'six-image'    => __('تصویر گالری ۶', 'erfansanat'),
        ];

        $finishProTime      = get_post_meta($post->ID, 'finish-pro-time', true);
        $relatedProductsRaw = get_post_meta($post->ID, 'mortabet_mahsole_2', true);
        $relatedProducts    = is_array($relatedProductsRaw) ? implode(',', $relatedProductsRaw) : (string) $relatedProductsRaw;

        $projectVideo    = get_post_meta($post->ID, 'project_video', true);
        if ($projectVideo === '') {
            $projectVideo = get_post_meta($post->ID, 'video_embed', true);
        }
        $projectClient   = get_post_meta($post->ID, 'project_client', true);
        if ($projectClient === '') {
            $projectClient = get_post_meta($post->ID, 'client', true);
        }
        $projectDuration = get_post_meta($post->ID, 'project_duration', true);
        if ($projectDuration === '') {
            $projectDuration = get_post_meta($post->ID, 'duration', true);
        }

        $hrefFa       = get_post_meta($post->ID, 'hrefmeta_fa', true);
        $hrefEn       = get_post_meta($post->ID, 'hrefmeta_en', true);
        $hrefAr       = get_post_meta($post->ID, 'hrefmeta_ar', true);
        $sameKeyHrefl = get_post_meta($post->ID, 'same_key_hrefl', true);
        $views        = get_post_meta($post->ID, 'number2-viewc', true);
        if ($views === '') {
            $views = get_post_meta($post->ID, 'number-viewc', true);
        }
        ?>

        <div class="es-project-metabox" style="direction: rtl; font-family: Tahoma, sans-serif;">
            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">گالری تصاویر پروژه (۵ تصویر اختصاصی)</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px;">
                <?php foreach ($galleryKeys as $key => $label) :
                    $imgId  = (int) get_post_meta($post->ID, $key, true);
                    $imgUrl = $imgId > 0 ? wp_get_attachment_image_url($imgId, 'thumbnail') : '';
                ?>
                    <div class="es-project-img-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; text-align: center;">
                        <span style="display: block; font-weight: bold; margin-bottom: 8px; font-size: 13px;"><?php echo esc_html($label); ?></span>
                        <div id="preview-box-<?php echo esc_attr($key); ?>" style="width: 100%; height: 90px; background: #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 8px;">
                            <?php if ($imgUrl) : ?>
                                <img src="<?php echo esc_url($imgUrl); ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else : ?>
                                <span style="color: #94a3b8; font-size: 12px;">بدون تصویر</span>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="es_project_meta[<?php echo esc_attr($key); ?>]" id="input-<?php echo esc_attr($key); ?>" value="<?php echo $imgId > 0 ? esc_attr((string) $imgId) : ''; ?>">
                        <div style="display: flex; justify-content: center; gap: 6px;">
                            <button type="button" class="button es-select-img" data-key="<?php echo esc_attr($key); ?>" style="font-size: 12px;">انتخاب تصویر</button>
                            <button type="button" class="button link-delete es-remove-img" data-key="<?php echo esc_attr($key); ?>" style="font-size: 12px; color:#dc2626; <?php echo $imgUrl ? '' : 'display:none;'; ?>">حذف</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">مشخصات فنی، کارفرما و ویدیوی پروژه</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">نام کارفرما (project_client):</label>
                    <input type="text" name="es_project_meta[project_client]" value="<?php echo esc_attr((string) $projectClient); ?>" placeholder="مثال: سازمان زیباسازی شهرداری" style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">مدت زمان اجرا (project_duration):</label>
                    <input type="text" name="es_project_meta[project_duration]" value="<?php echo esc_attr((string) $projectDuration); ?>" placeholder="مثال: ۲ الی ۳ هفته" style="width: 100%;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">تاریخ تکمیل پروژه (finish-pro-time):</label>
                    <input type="text" name="es_project_meta[finish-pro-time]" value="<?php echo esc_attr((string) $finishProTime); ?>" placeholder="مثال: ۱۴۰۴/۰۱/۰۱" style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">محصولات مرتبط استفاده‌شده (mortabet_mahsole_2):</label>
                    <input type="text" name="es_project_meta[mortabet_mahsole_2]" value="<?php echo esc_attr((string) $relatedProducts); ?>" placeholder="آیدی محصولات با کاما (مثلاً 8540,8542)" style="width: 100%; direction: ltr;">
                </div>
            </div>
            <div style="margin-bottom: 25px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">آدرس یا کد ویدیوی پروژه (project_video):</label>
                <textarea name="es_project_meta[project_video]" rows="3" placeholder="لینک ویدیو آپارات (aparat.com/v/...)، یوتیوب، فایل MP4، یا کد iframe" style="width: 100%; direction: ltr;"><?php echo esc_textarea((string) $projectVideo); ?></textarea>
                <p style="margin: 4px 0 0; font-size: 11px; color: #64748b;">پشتیبانی از لینک‌های مستقیم آپارات، یوتیوب، فایل مستقیم ویدیویی (MP4, WebM) و آی‌فریم‌های استاندارد امن.</p>
            </div>

            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">تنظیمات سئو چندزبانه (Hreflang) و بازدید</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">کلید مشترک گروه‌بندی (same_key_hrefl):</label>
                    <input type="text" name="es_project_meta[same_key_hrefl]" value="<?php echo esc_attr((string) $sameKeyHrefl); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">تعداد کل بازدیدها (number2-viewc):</label>
                    <input type="number" min="0" name="es_project_meta[number2-viewc]" value="<?php echo esc_attr((string) $views); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه انگلیسی (hrefmeta_en):</label>
                    <input type="url" name="es_project_meta[hrefmeta_en]" value="<?php echo esc_attr((string) $hrefEn); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه عربی (hrefmeta_ar):</label>
                    <input type="url" name="es_project_meta[hrefmeta_ar]" value="<?php echo esc_attr((string) $hrefAr); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه فارسی (hrefmeta_fa):</label>
                    <input type="url" name="es_project_meta[hrefmeta_fa]" value="<?php echo esc_attr((string) $hrefFa); ?>" style="width: 100%; direction: ltr;">
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const box = document.querySelector('.es-project-metabox');
            if (!box) return;

            box.querySelectorAll('.es-select-img').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const key = this.dataset.key;
                    const input = document.getElementById('input-' + key);
                    const previewBox = document.getElementById('preview-box-' + key);
                    const remBtn = this.closest('.es-project-img-card')?.querySelector('.es-remove-img');

                    if (typeof wp !== 'undefined' && wp.media) {
                        const frame = wp.media({
                            title: 'انتخاب تصویر گالری',
                            library: { type: 'image' },
                            button: { text: 'انتخاب' },
                            multiple: false
                        });

                        frame.on('select', function() {
                            const attachment = frame.state().get('selection').first().toJSON();
                            if (input) input.value = attachment.id || '';
                            if (previewBox && attachment.url) {
                                previewBox.innerHTML = '';
                                const img = document.createElement('img');
                                img.src = attachment.url;
                                img.alt = '';
                                img.style.cssText = 'width:100%; height:100%; object-fit:cover;';
                                previewBox.appendChild(img);
                            }
                            if (remBtn) remBtn.style.display = 'inline-block';
                        });

                        frame.open();
                    }
                });
            });

            box.querySelectorAll('.es-remove-img').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const key = this.dataset.key;
                    const input = document.getElementById('input-' + key);
                    const previewBox = document.getElementById('preview-box-' + key);
                    if (input) input.value = '';
                    if (previewBox) {
                        previewBox.innerHTML = '';
                        const sp = document.createElement('span');
                        sp.style.cssText = 'color:#94a3b8; font-size:12px;';
                        sp.textContent = 'بدون تصویر';
                        previewBox.appendChild(sp);
                    }
                    this.style.display = 'none';
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Sanitize project_video meta input (iframe, remote URL, or safe relative video path).
     * Never persists disallowed schemes (javascript:, data:, vbscript:) or non-iframe HTML tags.
     */
    public static function sanitizeProjectVideo(string $raw): string {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (stripos($trimmed, '<iframe') !== false) {
            return function_exists('es_sanitize_video_iframe')
                ? es_sanitize_video_iframe($trimmed)
                : '';
        }

        // Explicitly reject disallowed URI schemes and non-iframe HTML tags
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }
        if (str_contains($trimmed, '<') || str_contains($trimmed, '>')) {
            return '';
        }

        // Remote or root-relative URLs
        if (preg_match('#^(https?:)?//#i', $trimmed) || str_starts_with($trimmed, '/')) {
            return esc_url_raw($trimmed, ['http', 'https']);
        }

        // Scheme-less Aparat watch or embed URLs (matching metabox placeholder aparat.com/v/...)
        if (preg_match('#^(?:[a-z0-9-]+\.)*aparat\.com/(?:v/|video/video/embed/videohash/)[a-zA-Z0-9_-]+#i', $trimmed)) {
            return esc_url_raw('https://' . $trimmed, ['http', 'https']);
        }

        // Safe relative theme/media video paths (e.g., videos/demo.mp4)
        if (preg_match('/^[a-zA-Z0-9_\-\/.]+\.(mp4|webm|ogg|ogv|mov|m4v)(\?.*)?$/i', $trimmed)) {
            return sanitize_text_field($trimmed);
        }

        return '';
    }

    /**
     * Save project meta securely.
     */
    public function saveProjectMeta(int $postId): void {
        if (!isset($_POST[self::NONCE_NAME])) {
            return;
        }
        $nonce = sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME]));
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }

        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($postId)) {
            return;
        }

        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        if (!isset($_POST['es_project_meta']) || !is_array($_POST['es_project_meta'])) {
            return;
        }

        $rawMeta = wp_unslash($_POST['es_project_meta']);
        foreach (self::ALLOWED_KEYS as $key) {
            if (!array_key_exists($key, $rawMeta)) {
                continue;
            }
            $value = (string) $rawMeta[$key];

            if ($key === 'mortabet_mahsole_2') {
                $ids = array_values(array_filter(array_map('absint', explode(',', $value))));
                update_post_meta($postId, $key, array_map('strval', $ids));
            } elseif ($key === 'number2-viewc') {
                $val = absint($value);
                update_post_meta($postId, $key, $val);
                update_post_meta($postId, 'number-viewc', $val);
            } elseif (in_array($key, ['hrefmeta_en', 'hrefmeta_ar', 'hrefmeta_fa'], true)) {
                update_post_meta($postId, $key, esc_url_raw(trim($value)));
            } elseif (in_array($key, ['second-image', 'three-image', 'foure-image', 'five-image', 'six-image'], true)) {
                $imgId = absint($value);
                if ($imgId > 0) {
                    update_post_meta($postId, $key, $imgId);
                } else {
                    delete_post_meta($postId, $key);
                }
            } elseif ($key === 'project_video') {
                $cleanVideo = self::sanitizeProjectVideo($value);
                if ($cleanVideo !== '') {
                    update_post_meta($postId, $key, $cleanVideo);
                } else {
                    delete_post_meta($postId, $key);
                }
            } else {
                update_post_meta($postId, $key, sanitize_text_field($value));
            }
        }
    }
}
