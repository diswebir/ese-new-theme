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
        if (!$screen || $screen->post_type !== 'projects') {
            return;
        }

        wp_enqueue_media();

        $fallback = function_exists('es_theme_version') ? es_theme_version() : (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '2.7.8');
        $cssRel   = 'assets/css/admin-project-metabox.css';
        $cssFile  = get_theme_file_path($cssRel);
        $cssVer   = file_exists($cssFile) ? (string) filemtime($cssFile) : $fallback;
        wp_enqueue_style('es-admin-project-metabox', get_theme_file_uri($cssRel), [], $cssVer);

        $jsRel  = 'assets/js/admin-project-metabox.js';
        $jsFile = get_theme_file_path($jsRel);
        $jsVer  = file_exists($jsFile) ? (string) filemtime($jsFile) : $fallback;
        wp_enqueue_script('es-admin-project-metabox', get_theme_file_uri($jsRel), [], $jsVer, true);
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

        <div class="es-project-metabox">
            <h4 class="es-project-metabox__heading">گالری تصاویر پروژه (۵ تصویر اختصاصی)</h4>
            <div class="es-project-metabox__gallery">
                <?php foreach ($galleryKeys as $key => $label) :
                    $imgId  = (int) get_post_meta($post->ID, $key, true);
                    $imgUrl = $imgId > 0 ? wp_get_attachment_image_url($imgId, 'thumbnail') : '';
                ?>
                    <div class="es-project-img-card">
                        <span class="es-project-img-card__title"><?php echo esc_html($label); ?></span>
                        <div id="preview-box-<?php echo esc_attr($key); ?>" class="es-project-img-card__preview">
                            <?php if ($imgUrl) : ?>
                                <img src="<?php echo esc_url($imgUrl); ?>" alt="" class="es-project-img-card__img">
                            <?php else : ?>
                                <span class="es-project-img-card__empty">بدون تصویر</span>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="es_project_meta[<?php echo esc_attr($key); ?>]" id="input-<?php echo esc_attr($key); ?>" value="<?php echo $imgId > 0 ? esc_attr((string) $imgId) : ''; ?>">
                        <div class="es-project-img-card__actions">
                            <button type="button" class="button es-select-img" data-key="<?php echo esc_attr($key); ?>">انتخاب تصویر</button>
                            <button type="button" class="button link-delete es-remove-img<?php echo $imgUrl ? '' : ' is-hidden'; ?>" data-key="<?php echo esc_attr($key); ?>">حذف</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <h4 class="es-project-metabox__heading">مشخصات فنی، کارفرما و ویدیوی پروژه</h4>
            <div class="es-project-metabox__grid">
                <div>
                    <label for="es-project-meta-project_client" class="es-project-metabox__label">نام کارفرما (project_client):</label>
                    <input id="es-project-meta-project_client" type="text" name="es_project_meta[project_client]" value="<?php echo esc_attr((string) $projectClient); ?>" placeholder="مثال: سازمان زیباسازی شهرداری" class="es-project-metabox__input">
                </div>
                <div>
                    <label for="es-project-meta-project_duration" class="es-project-metabox__label">مدت زمان اجرا (project_duration):</label>
                    <input id="es-project-meta-project_duration" type="text" name="es_project_meta[project_duration]" value="<?php echo esc_attr((string) $projectDuration); ?>" placeholder="مثال: ۲ الی ۳ هفته" class="es-project-metabox__input">
                </div>
            </div>
            <div class="es-project-metabox__grid">
                <div>
                    <label for="es-project-meta-finish-pro-time" class="es-project-metabox__label">تاریخ تکمیل پروژه (finish-pro-time):</label>
                    <input id="es-project-meta-finish-pro-time" type="text" name="es_project_meta[finish-pro-time]" value="<?php echo esc_attr((string) $finishProTime); ?>" placeholder="مثال: ۱۴۰۴/۰۱/۰۱" class="es-project-metabox__input">
                </div>
                <div>
                    <label for="es-project-meta-mortabet_mahsole_2" class="es-project-metabox__label">محصولات مرتبط استفاده‌شده (mortabet_mahsole_2):</label>
                    <input id="es-project-meta-mortabet_mahsole_2" type="text" name="es_project_meta[mortabet_mahsole_2]" value="<?php echo esc_attr((string) $relatedProducts); ?>" placeholder="آیدی محصولات با کاما (مثلاً 8540,8542)" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
            </div>
            <div class="es-project-metabox__block">
                <label for="es-project-meta-project_video" class="es-project-metabox__label">آدرس یا کد ویدیوی پروژه (project_video):</label>
                <textarea id="es-project-meta-project_video" name="es_project_meta[project_video]" rows="3" placeholder="لینک ویدیو آپارات (aparat.com/v/...)، یوتیوب، فایل MP4، یا کد iframe" class="es-project-metabox__textarea es-project-metabox__textarea--ltr"><?php echo esc_textarea((string) $projectVideo); ?></textarea>
                <p class="es-project-metabox__hint">پشتیبانی از لینک‌های مستقیم آپارات، یوتیوب، فایل مستقیم ویدیویی (MP4, WebM) و آی‌فریم‌های استاندارد امن.</p>
            </div>

            <h4 class="es-project-metabox__heading">تنظیمات سئو چندزبانه (Hreflang) و بازدید</h4>
            <div class="es-project-metabox__grid es-project-metabox__grid--last">
                <div>
                    <label for="es-project-meta-same_key_hrefl" class="es-project-metabox__label">کلید مشترک گروه‌بندی (same_key_hrefl):</label>
                    <input id="es-project-meta-same_key_hrefl" type="text" name="es_project_meta[same_key_hrefl]" value="<?php echo esc_attr((string) $sameKeyHrefl); ?>" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
                <div>
                    <label for="es-project-meta-number2-viewc" class="es-project-metabox__label">تعداد کل بازدیدها (number2-viewc):</label>
                    <input id="es-project-meta-number2-viewc" type="number" min="0" name="es_project_meta[number2-viewc]" value="<?php echo esc_attr((string) $views); ?>" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
                <div>
                    <label for="es-project-meta-hrefmeta_en" class="es-project-metabox__label">لینک نسخه انگلیسی (hrefmeta_en):</label>
                    <input id="es-project-meta-hrefmeta_en" type="url" name="es_project_meta[hrefmeta_en]" value="<?php echo esc_attr((string) $hrefEn); ?>" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
                <div>
                    <label for="es-project-meta-hrefmeta_ar" class="es-project-metabox__label">لینک نسخه عربی (hrefmeta_ar):</label>
                    <input id="es-project-meta-hrefmeta_ar" type="url" name="es_project_meta[hrefmeta_ar]" value="<?php echo esc_attr((string) $hrefAr); ?>" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
                <div>
                    <label for="es-project-meta-hrefmeta_fa" class="es-project-metabox__label">لینک نسخه فارسی (hrefmeta_fa):</label>
                    <input id="es-project-meta-hrefmeta_fa" type="url" name="es_project_meta[hrefmeta_fa]" value="<?php echo esc_attr((string) $hrefFa); ?>" class="es-project-metabox__input es-project-metabox__input--ltr">
                </div>
            </div>
        </div>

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
                // IDs typed on a Persian keyboard must survive absint() (MBX-02).
                $normalized = function_exists('es_ascii_digits') ? es_ascii_digits($value) : $value;
                $ids = array_values(array_filter(array_map('absint', explode(',', $normalized))));
                update_post_meta($postId, $key, array_map('strval', $ids));
            } elseif ($key === 'number2-viewc') {
                $normalized = function_exists('es_ascii_digits') ? es_ascii_digits($value) : $value;
                $val = absint($normalized);
                update_post_meta($postId, $key, $val);
                update_post_meta($postId, 'number-viewc', $val);
            } elseif (in_array($key, ['hrefmeta_en', 'hrefmeta_ar', 'hrefmeta_fa'], true)) {
                // Empty contract matches the product metabox: empty means delete (MBX-04).
                $cleanHref = esc_url_raw(trim($value));
                if ($cleanHref !== '') {
                    update_post_meta($postId, $key, $cleanHref);
                } elseif (metadata_exists('post', $postId, $key)) {
                    delete_post_meta($postId, $key);
                }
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
                delete_post_meta($postId, 'video_embed');
            } else {
                $cleanText = sanitize_text_field($value);
                if ($cleanText !== '') {
                    update_post_meta($postId, $key, $cleanText);
                } else {
                    delete_post_meta($postId, $key);
                }
                if ($key === 'project_client') {
                    delete_post_meta($postId, 'client');
                } elseif ($key === 'project_duration') {
                    delete_post_meta($postId, 'duration');
                }
            }
        }
    }
}
