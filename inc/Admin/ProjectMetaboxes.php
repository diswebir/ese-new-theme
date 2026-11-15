<?php
/**
 * Dedicated Project Metaboxes (Gallery, Finish Time, Related Products, Hreflang).
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ProjectMetaboxes {

    /**
     * Nonce action and name.
     */
    public const NONCE_ACTION = 'erfansanat_project_metabox_save';
    public const NONCE_NAME   = 'erfansanat_project_nonce';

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
        add_action('save_post_projects', [$this, 'saveProjectMeta']);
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
     *
     * @param \WP_Post $post
     */
    public function renderMetaboxView(\WP_Post $post): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        // Gallery images
        $galleryKeys = [
            'second-image' => __('تصویر گالری ۲', 'erfansanat'),
            'three-image'  => __('تصویر گالری ۳', 'erfansanat'),
            'foure-image'  => __('تصویر گالری ۴', 'erfansanat'), // Note exact spelling 'foure-image'
            'five-image'   => __('تصویر گالری ۵', 'erfansanat'),
            'six-image'    => __('تصویر گالری ۶', 'erfansanat'),
        ];

        $finishProTime     = get_post_meta($post->ID, 'finish-pro-time', true);
        $relatedProductsRaw= get_post_meta($post->ID, 'mortabet_mahsole_2', true);
        $relatedProducts   = is_array($relatedProductsRaw) ? implode(',', $relatedProductsRaw) : $relatedProductsRaw;

        // Hreflang & Stats
        $hrefFa            = get_post_meta($post->ID, 'hrefmeta_fa', true);
        $hrefEn            = get_post_meta($post->ID, 'hrefmeta_en', true);
        $hrefAr            = get_post_meta($post->ID, 'hrefmeta_ar', true);
        $sameKeyHrefl      = get_post_meta($post->ID, 'same_key_hrefl', true);
        $views             = get_post_meta($post->ID, 'number2-viewc', true);
        if ($views === '') {
            $views = get_post_meta($post->ID, 'number-viewc', true);
        }
        ?>

        <div class="es-project-metabox" style="direction: rtl; font-family: Tahoma, sans-serif;">
            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">گالری تصاویر پروژه (۵ تصویر اختصاصی)</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px;">
                <?php foreach ($galleryKeys as $key => $label) :
                    $imgId = get_post_meta($post->ID, $key, true);
                    $imgUrl = $imgId ? wp_get_attachment_image_url((int)$imgId, 'thumbnail') : '';
                ?>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; text-align: center;">
                        <span style="display: block; font-weight: bold; margin-bottom: 8px; font-size: 13px;"><?php echo esc_html($label); ?></span>
                        <div style="width: 100%; height: 90px; background: #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 8px;">
                            <?php if ($imgUrl) : ?>
                                <img src="<?php echo esc_url($imgUrl); ?>" id="preview-<?php echo esc_attr($key); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else : ?>
                                <span id="preview-<?php echo esc_attr($key); ?>" style="color: #94a3b8; font-size: 12px;">بدون تصویر</span>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="es_project_meta[<?php echo esc_attr($key); ?>]" id="input-<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($imgId); ?>">
                        <button type="button" class="button es-select-img" data-key="<?php echo esc_attr($key); ?>" style="font-size: 12px;">انتخاب تصویر</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">مشخصات فنی و محصولات مرتبط</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">تاریخ تکمیل پروژه (finish-pro-time):</label>
                    <input type="text" name="es_project_meta[finish-pro-time]" value="<?php echo esc_attr($finishProTime); ?>" placeholder="مثال: ۱۴۰۴/۰۱/۰۱" style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">محصولات مرتبط استفاده‌شده (mortabet_mahsole_2):</label>
                    <input type="text" name="es_project_meta[mortabet_mahsole_2]" value="<?php echo esc_attr($relatedProducts); ?>" placeholder="آیدی محصولات با کاما (مثلاً 8540,8542)" style="width: 100%; direction: ltr;">
                </div>
            </div>

            <h4 style="border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px;">تنظیمات سئو چندزبانه (Hreflang) و بازدید</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">کلید مشترک گروه‌بندی (same_key_hrefl):</label>
                    <input type="text" name="es_project_meta[same_key_hrefl]" value="<?php echo esc_attr($sameKeyHrefl); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">تعداد کل بازدیدها (number2-viewc):</label>
                    <input type="number" name="es_project_meta[number2-viewc]" value="<?php echo esc_attr($views); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه انگلیسی (hrefmeta_en):</label>
                    <input type="url" name="es_project_meta[hrefmeta_en]" value="<?php echo esc_attr($hrefEn); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه عربی (hrefmeta_ar):</label>
                    <input type="url" name="es_project_meta[hrefmeta_ar]" value="<?php echo esc_attr($hrefAr); ?>" style="width: 100%; direction: ltr;">
                </div>
                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">لینک نسخه فارسی (hrefmeta_fa):</label>
                    <input type="url" name="es_project_meta[hrefmeta_fa]" value="<?php echo esc_attr($hrefFa); ?>" style="width: 100%; direction: ltr;">
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.es-select-img').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const key = this.dataset.key;
                    const input = document.getElementById('input-' + key);
                    const preview = document.getElementById('preview-' + key);

                    if (typeof wp !== 'undefined' && wp.media) {
                        const frame = wp.media({
                            title: 'انتخاب تصویر گالری',
                            button: { text: 'انتخاب' },
                            multiple: false
                        });

                        frame.on('select', function() {
                            const attachment = frame.state().get('selection').first().toJSON();
                            if (input) input.value = attachment.id;
                            if (preview) {
                                preview.outerHTML = '<img src="' + attachment.url + '" id="preview-' + key + '" style="width:100%; height:100%; object-fit:cover;">';
                            }
                        });

                        frame.open();
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Save project meta securely.
     *
     * @param int $postId
     */
    public function saveProjectMeta(int $postId): void {
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        if (isset($_POST['es_project_meta']) && is_array($_POST['es_project_meta'])) {
            foreach ($_POST['es_project_meta'] as $key => $value) {
                $cleanKey = sanitize_text_field($key);

                if ($cleanKey === 'mortabet_mahsole_2') {
                    $ids = array_filter(array_map('trim', explode(',', $value)));
                    update_post_meta($postId, $cleanKey, $ids);
                } elseif ($cleanKey === 'number2-viewc') {
                    $val = (int) $value;
                    update_post_meta($postId, $cleanKey, $val);
                    update_post_meta($postId, 'number-viewc', $val);
                } else {
                    update_post_meta($postId, $cleanKey, sanitize_text_field($value));
                }
            }
        }
    }
}
