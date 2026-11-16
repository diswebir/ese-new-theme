<?php
/**
 * Taxonomy Custom Meta & Fields (product_cat thumbnail and faq repeater).
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class TaxonomyMetaboxes {

    public const NONCE_ACTION = 'erfansanat_tax_meta_save';
    public const NONCE_NAME   = 'erfansanat_tax_nonce';

    /**
     * Initialize Taxonomy Meta handler.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Helper to decode meta value whether stored as JSON, serialized array, or plain string.
     *
     * @param mixed $raw
     * @return mixed
     */
    public static function decodeMeta(mixed $raw): mixed {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (empty($trimmed)) {
                return [];
            }

            // Check if serialized PHP
            $isSerialized = function_exists('is_serialized') 
                ? is_serialized($raw) 
                : (strpos($raw, 'a:') === 0 || strpos($raw, 's:') === 0 || strpos($raw, 'O:') === 0);

            if ($isSerialized) {
                $unserialized = @unserialize($raw);
                if ($unserialized !== false) {
                    return $unserialized;
                }
            }

            // Check if JSON
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return $raw;
    }

    /**
     * Register taxonomy hooks.
     */
    public function registerHooks(): void {
        // product_cat hooks
        add_action('product_cat_add_form_fields', [$this, 'renderAddFields'], 20);
        add_action('product_cat_edit_form_fields', [$this, 'renderEditFields'], 20, 2);
        add_action('created_product_cat', [$this, 'saveCategoryMeta']);
        add_action('edited_product_cat', [$this, 'saveCategoryMeta']);
    }

    /**
     * Render fields on "Add new product category" screen.
     */
    public function renderAddFields(): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);
        ?>
        <div class="form-field term-thumbnail-wrap">
            <label for="term_thumbnail"><?php esc_html_e('تصویر کاور / بنر دسته (thumbnail)', 'erfansanat'); ?></label>
            <div id="es-tax-thumb-preview" style="width: 120px; height: 120px; background: #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; overflow: hidden;">
                <span style="color: #94a3b8; font-size: 12px;"><?php esc_html_e('بدون تصویر', 'erfansanat'); ?></span>
            </div>
            <input type="hidden" name="es_tax_meta[thumbnail]" id="term_thumbnail" value="">
            <button type="button" class="button es-tax-upload-btn"><?php esc_html_e('انتخاب تصویر', 'erfansanat'); ?></button>
            <p><?php esc_html_e('تصویر بنر یا شاخص اختصاصی دسته‌بندی در متای thumbnail.', 'erfansanat'); ?></p>
        </div>

        <div class="form-field term-faq-wrap">
            <label><?php esc_html_e('سوالات متداول دسته‌بندی (faq)', 'erfansanat'); ?></label>
            <div id="es-cat-faq-container" style="margin-bottom: 10px;">
                <!-- FAQ items dynamically added -->
            </div>
            <button type="button" class="button es-add-faq-btn"><?php esc_html_e('+ افزودن سوال و پاسخ', 'erfansanat'); ?></button>
        </div>

        <?php $this->renderMediaScripts(); ?>
        <?php
    }

    /**
     * Render fields on "Edit product category" screen.
     *
     * @param \WP_Term $term
     */
    public function renderEditFields(\WP_Term $term): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $thumbnailId = get_term_meta($term->term_id, 'thumbnail_id', true);
        if (empty($thumbnailId)) {
            $thumbnailId = get_term_meta($term->term_id, 'thumbnail', true);
        }
        $thumbnailUrl = $thumbnailId ? wp_get_attachment_image_url((int) $thumbnailId, 'thumbnail') : '';

        $faqRaw = get_term_meta($term->term_id, 'faq', true);
        $faqList = self::decodeMeta($faqRaw);
        if (!is_array($faqList)) {
            $faqList = [];
        }
        ?>
        <tr class="form-field term-thumbnail-wrap">
            <th scope="row">
                <label for="term_thumbnail"><?php esc_html_e('تصویر بنر / متای دسته (thumbnail)', 'erfansanat'); ?></label>
            </th>
            <td>
                <div id="es-tax-thumb-preview" style="width: 140px; height: 140px; background: #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; overflow: hidden;">
                    <?php if ($thumbnailUrl) : ?>
                        <img src="<?php echo esc_url($thumbnailUrl); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else : ?>
                        <span style="color: #94a3b8; font-size: 12px;"><?php esc_html_e('بدون تصویر', 'erfansanat'); ?></span>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="es_tax_meta[thumbnail]" id="term_thumbnail" value="<?php echo esc_attr($thumbnailId); ?>">
                <button type="button" class="button es-tax-upload-btn"><?php esc_html_e('انتخاب / تغییر تصویر', 'erfansanat'); ?></button>
                <p class="description"><?php esc_html_e('شناسه تصویر کاور دسته‌بندی در کلید thumbnail برای سازگاری با دیتابیس زنده.', 'erfansanat'); ?></p>
            </td>
        </tr>

        <tr class="form-field term-faq-wrap">
            <th scope="row">
                <label><?php esc_html_e('سوالات متداول دسته (faq)', 'erfansanat'); ?></label>
            </th>
            <td>
                <div id="es-cat-faq-container" style="max-width: 700px; margin-bottom: 12px;">
                    <?php if (!empty($faqList)) : ?>
                        <?php 
                        $qCounter = 0;
                        foreach ($faqList as $idx => $item) : 
                            $qCounter++;
                            $q = $item['name_question'] ?? '';
                            $a = $item['answer_question'] ?? '';
                        ?>
                            <div class="es-faq-item" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong><?php echo esc_html(sprintf(__('پرسش %d', 'erfansanat'), $qCounter)); ?></strong>
                                    <button type="button" class="button button-link-delete es-remove-faq-btn" style="color: #ef4444;"><?php esc_html_e('حذف', 'erfansanat'); ?></button>
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label style="display: block; font-size: 12px; margin-bottom: 4px;"><?php esc_html_e('عنوان پرسش (name_question):', 'erfansanat'); ?></label>
                                    <input type="text" name="es_tax_faq[<?php echo esc_attr($idx); ?>][name_question]" value="<?php echo esc_attr($q); ?>" style="width: 100%;">
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label style="display: block; font-size: 12px; margin-bottom: 4px;"><?php esc_html_e('پاسخ کامل (answer_question):', 'erfansanat'); ?></label>
                                    <textarea name="es_tax_faq[<?php echo esc_attr($idx); ?>][answer_question]" rows="3" style="width: 100%;"><?php echo esc_textarea($a); ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button es-add-faq-btn"><?php esc_html_e('+ افزودن سوال جدید', 'erfansanat'); ?></button>
                <p class="description"><?php esc_html_e('لیست سوالات متداول با زیرفیلدهای name_question و answer_question که در انتهای صفحه دسته‌بندی نمایش داده می‌شود.', 'erfansanat'); ?></p>
            </td>
        </tr>

        <?php $this->renderMediaScripts(); ?>
        <?php
    }

    /**
     * Render inline JavaScript for media upload and repeater.
     */
    protected function renderMediaScripts(): void {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Upload button handler
            const uploadBtn = document.querySelector('.es-tax-upload-btn');
            const previewEl = document.getElementById('es-tax-thumb-preview');
            if (previewEl && uploadBtn) {
                previewEl.style.cursor = 'pointer';
                previewEl.addEventListener('click', function() { uploadBtn.click(); });
            }
            if (uploadBtn) {
                uploadBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (typeof wp !== 'undefined' && wp.media) {
                        const frame = wp.media({
                            title: '<?php echo esc_js(__('انتخاب تصویر کاور دسته', 'erfansanat')); ?>',
                            button: { text: '<?php echo esc_js(__('انتخاب تصویر', 'erfansanat')); ?>' },
                            multiple: false
                        });
                        frame.on('select', function() {
                            const attachment = frame.state().get('selection').first().toJSON();
                            const input = document.getElementById('term_thumbnail');
                            const preview = document.getElementById('es-tax-thumb-preview');
                            if (input) input.value = attachment.id;
                            if (preview) {
                                preview.innerHTML = '<img src="' + attachment.url + '" style="width: 100%; height: 100%; object-fit: cover;">';
                            }
                        });
                        frame.open();
                    }
                });
            }

            // FAQ repeater handler
            const container = document.getElementById('es-cat-faq-container');
            const addBtn = document.querySelector('.es-add-faq-btn');

            if (addBtn && container) {
                addBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const index = container.children.length;
                    const item = document.createElement('div');
                    item.className = 'es-faq-item';
                    item.style = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 10px;';
                    item.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <strong>پرسش جدید</strong>
                            <button type="button" class="button button-link-delete es-remove-faq-btn" style="color: #ef4444;">حذف</button>
                        </div>
                        <div style="margin-bottom: 8px;">
                            <label style="display: block; font-size: 12px; margin-bottom: 4px;">عنوان پرسش (name_question):</label>
                            <input type="text" name="es_tax_faq[${index}][name_question]" value="" style="width: 100%;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 12px; margin-bottom: 4px;">پاسخ کامل (answer_question):</label>
                            <textarea name="es_tax_faq[${index}][answer_question]" rows="3" style="width: 100%;"></textarea>
                        </div>
                    `;
                    container.appendChild(item);
                });

                container.addEventListener('click', function(e) {
                    if (e.target && e.target.classList.contains('es-remove-faq-btn')) {
                        e.preventDefault();
                        e.target.closest('.es-faq-item').remove();
                    }
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Save taxonomy meta for product_cat.
     *
     * @param int $termId
     */
    public function saveCategoryMeta(int $termId): void {
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        if (!current_user_can('edit_term', $termId)) {
            return;
        }

        // Save thumbnail and sync with WooCommerce thumbnail_id (BUG-OPT-51)
        if (isset($_POST['es_tax_meta']['thumbnail'])) {
            $thumbnailId = (int) $_POST['es_tax_meta']['thumbnail'];
            update_term_meta($termId, 'thumbnail', $thumbnailId);
            update_term_meta($termId, 'thumbnail_id', $thumbnailId);
        }

        // Save FAQ repeater
        if (isset($_POST['es_tax_faq']) && is_array($_POST['es_tax_faq'])) {
            $cleanFaq = [];
            foreach ($_POST['es_tax_faq'] as $faqItem) {
                $name = sanitize_text_field($faqItem['name_question'] ?? '');
                $answer = wp_kses_post($faqItem['answer_question'] ?? '');
                if (!empty($name) || !empty($answer)) {
                    $cleanFaq[] = [
                        'name_question'   => $name,
                        'answer_question' => $answer,
                    ];
                }
            }
            update_term_meta($termId, 'faq', $cleanFaq);
        }
    }
}
