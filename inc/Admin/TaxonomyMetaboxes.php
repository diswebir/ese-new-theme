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
     * Decode meta value safely without allowing arbitrary object deserialization.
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
            if ($trimmed === '') {
                return [];
            }

            $isSerialized = function_exists('is_serialized')
                ? is_serialized($raw)
                : (strpos($raw, 'a:') === 0 || strpos($raw, 's:') === 0 || strpos($raw, 'O:') === 0);

            if ($isSerialized) {
                $unserialized = @unserialize($raw, ['allowed_classes' => false]);
                if (is_array($unserialized)) {
                    return $unserialized;
                }
                return [];
            }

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
        add_action('admin_enqueue_scripts', [$this, 'enqueueMediaAssets']);
        add_action('product_cat_add_form_fields', [$this, 'renderAddFields'], 20);
        add_action('product_cat_edit_form_fields', [$this, 'renderEditFields'], 20);
        add_action('created_product_cat', [$this, 'saveCategoryMeta'], 20);
        add_action('edited_product_cat', [$this, 'saveCategoryMeta'], 20);
    }

    /**
     * Enqueue WP Media Library on product_cat screens.
     */
    public function enqueueMediaAssets(string $hook): void {
        if (!in_array($hook, ['edit-tags.php', 'term.php'], true)) {
            return;
        }
        $taxonomy = isset($_GET['taxonomy']) ? sanitize_key(wp_unslash($_GET['taxonomy'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, no state change
        if ($taxonomy === 'product_cat') {
            wp_enqueue_media();
        }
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
            <input type="hidden" name="es_tax_meta_thumb_dirty" id="term_thumbnail_dirty" value="0">
            <div style="display:flex; gap:6px; align-items:center;">
                <button type="button" class="button es-tax-upload-btn"><?php esc_html_e('انتخاب تصویر', 'erfansanat'); ?></button>
                <button type="button" class="button link-delete es-tax-remove-btn" style="display:none; color:#dc2626;"><?php esc_html_e('حذف', 'erfansanat'); ?></button>
            </div>
            <p><?php esc_html_e('تصویر بنر یا شاخص اختصاصی دسته‌بندی در متای thumbnail.', 'erfansanat'); ?></p>
        </div>

        <div class="form-field term-faq-wrap">
            <label><?php esc_html_e('سوالات متداول دسته‌بندی (faq)', 'erfansanat'); ?></label>
            <input type="hidden" name="es_tax_faq_present" value="1">
            <div id="es-cat-faq-container" style="margin-bottom: 10px;"></div>
            <button type="button" class="button es-add-faq-btn" data-next-idx="0"><?php esc_html_e('+ افزودن سوال و پاسخ', 'erfansanat'); ?></button>
        </div>

        <?php $this->renderMediaScripts(); ?>
        <?php
    }

    /**
     * Render fields on "Edit product category" screen.
     */
    public function renderEditFields(\WP_Term $term): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $wcInitialThumbId = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
        $thumbnailId = $wcInitialThumbId;
        if ($thumbnailId <= 0) {
            $thumbnailId = (int) get_term_meta($term->term_id, 'thumbnail', true);
        }
        $thumbnailUrl = $thumbnailId > 0 ? wp_get_attachment_image_url($thumbnailId, 'thumbnail') : '';

        $faqRaw  = get_term_meta($term->term_id, 'faq', true);
        $faqList = self::decodeMeta($faqRaw);
        if (!is_array($faqList)) {
            $faqList = [];
        }
        $qCounter = 0;
        // Legacy rows may use sparse numeric keys (e.g. [0, 2]); using the row
        // count as the next index would collide with an existing row (MBX-05).
        $nextFaqIdx = 0;
        if ($faqList !== []) {
            $numericKeys = array_filter(array_keys($faqList), static fn($k): bool => is_numeric($k));
            $nextFaqIdx = $numericKeys === [] ? count($faqList) : (max(array_map('intval', $numericKeys)) + 1);
        }
        ?>
        <tr class="form-field term-thumbnail-wrap">
            <th scope="row">
                <label for="term_thumbnail"><?php esc_html_e('تصویر بنر / متای دسته (thumbnail)', 'erfansanat'); ?></label>
            </th>
            <td>
                <div id="es-tax-thumb-preview" style="width: 140px; height: 140px; background: #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; overflow: hidden;">
                    <?php if ($thumbnailUrl) : ?>
                        <img src="<?php echo esc_url($thumbnailUrl); ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else : ?>
                        <span style="color: #94a3b8; font-size: 12px;"><?php esc_html_e('بدون تصویر', 'erfansanat'); ?></span>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="es_tax_meta[thumbnail]" id="term_thumbnail" value="<?php echo $thumbnailId > 0 ? esc_attr((string) $thumbnailId) : ''; ?>">
                <input type="hidden" name="es_tax_meta_thumb_dirty" id="term_thumbnail_dirty" value="0">
                <input type="hidden" name="es_tax_meta_wc_thumb_initial" value="<?php echo esc_attr((string) $wcInitialThumbId); ?>">
                <div style="display:flex; gap:6px; align-items:center;">
                    <button type="button" class="button es-tax-upload-btn"><?php esc_html_e('انتخاب / تغییر تصویر', 'erfansanat'); ?></button>
                    <button type="button" class="button link-delete es-tax-remove-btn" style="color:#dc2626; <?php echo $thumbnailUrl ? '' : 'display:none;'; ?>"><?php esc_html_e('حذف تصویر', 'erfansanat'); ?></button>
                </div>
                <p class="description"><?php esc_html_e('شناسه تصویر کاور دسته‌بندی در کلید thumbnail برای سازگاری با دیتابیس زنده.', 'erfansanat'); ?></p>
            </td>
        </tr>

        <tr class="form-field term-faq-wrap">
            <th scope="row">
                <label><?php esc_html_e('سوالات متداول دسته (faq)', 'erfansanat'); ?></label>
            </th>
            <td>
                <input type="hidden" name="es_tax_faq_present" value="1">
                <div id="es-cat-faq-container" style="max-width: 700px; margin-bottom: 12px;">
                    <?php if (!empty($faqList)) : ?>
                        <?php foreach ($faqList as $idx => $item) :
                            $qCounter++;
                            $q = is_array($item) ? ($item['name_question'] ?? '') : '';
                            $a = is_array($item) ? ($item['answer_question'] ?? '') : '';
                        ?>
                            <div class="es-faq-item" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong><?php echo esc_html(sprintf(__('پرسش %d', 'erfansanat'), $qCounter)); ?></strong>
                                    <button type="button" class="button button-link-delete es-remove-faq-btn" style="color: #ef4444;"><?php esc_html_e('حذف', 'erfansanat'); ?></button>
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label for="es-tax-faq-<?php echo esc_attr((string) $idx); ?>-q" style="display: block; font-size: 12px; margin-bottom: 4px;"><?php esc_html_e('عنوان پرسش (name_question):', 'erfansanat'); ?></label>
                                    <input id="es-tax-faq-<?php echo esc_attr((string) $idx); ?>-q" type="text" name="es_tax_faq[<?php echo esc_attr((string) $idx); ?>][name_question]" value="<?php echo esc_attr((string) $q); ?>" style="width: 100%;">
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label for="es-tax-faq-<?php echo esc_attr((string) $idx); ?>-a" style="display: block; font-size: 12px; margin-bottom: 4px;"><?php esc_html_e('پاسخ کامل (answer_question):', 'erfansanat'); ?></label>
                                    <textarea id="es-tax-faq-<?php echo esc_attr((string) $idx); ?>-a" name="es_tax_faq[<?php echo esc_attr((string) $idx); ?>][answer_question]" rows="3" style="width: 100%;"><?php echo esc_textarea((string) $a); ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button es-add-faq-btn" data-next-idx="<?php echo (int) $nextFaqIdx; ?>"><?php esc_html_e('+ افزودن سوال جدید', 'erfansanat'); ?></button>
                <p class="description"><?php esc_html_e('لیست سوالات متداول با زیرفیلدهای name_question و answer_question که در انتهای صفحه دسته‌بندی نمایش داده می‌شود.', 'erfansanat'); ?></p>
            </td>
        </tr>

        <?php $this->renderMediaScripts(); ?>
        <?php
    }

    /**
     * Render inline JavaScript for media upload, repeater, and AJAX add-tag reset.
     */
    protected function renderMediaScripts(): void {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const uploadBtn = document.querySelector('.es-tax-upload-btn');
            const removeBtn = document.querySelector('.es-tax-remove-btn');
            const previewEl = document.getElementById('es-tax-thumb-preview');
            const thumbInput = document.getElementById('term_thumbnail');
            const dirtyInput = document.getElementById('term_thumbnail_dirty');

            function setThumbEmpty() {
                if (previewEl) {
                    previewEl.innerHTML = '';
                    const span = document.createElement('span');
                    span.style.cssText = 'color:#94a3b8; font-size:12px;';
                    span.textContent = '<?php echo esc_js(__('بدون تصویر', 'erfansanat')); ?>';
                    previewEl.appendChild(span);
                }
                if (removeBtn) removeBtn.style.display = 'none';
            }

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
                            library: { type: 'image' },
                            button: { text: '<?php echo esc_js(__('انتخاب تصویر', 'erfansanat')); ?>' },
                            multiple: false
                        });
                        frame.on('select', function() {
                            const attachment = frame.state().get('selection').first().toJSON();
                            const wcThumbInput = document.getElementById('product_cat_thumbnail_id');
                            if (thumbInput) thumbInput.value = attachment.id || '';
                            if (wcThumbInput) wcThumbInput.value = attachment.id || '';
                            if (dirtyInput) dirtyInput.value = '1';
                            if (previewEl && attachment.url) {
                                previewEl.innerHTML = '';
                                const img = document.createElement('img');
                                img.src = attachment.url;
                                img.alt = '';
                                img.style.cssText = 'width:100%; height:100%; object-fit:cover;';
                                previewEl.appendChild(img);
                            }
                            if (removeBtn) removeBtn.style.display = 'inline-block';
                        });
                        frame.open();
                    }
                });
            }

            if (removeBtn) {
                removeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const wcThumbInput = document.getElementById('product_cat_thumbnail_id');
                    if (thumbInput) thumbInput.value = '';
                    if (wcThumbInput) wcThumbInput.value = '';
                    if (dirtyInput) dirtyInput.value = '1';
                    setThumbEmpty();
                });
            }

            document.querySelectorAll('.remove_image_button').forEach(function(wcRemoveBtn) {
                wcRemoveBtn.addEventListener('click', function() {
                    if (thumbInput) thumbInput.value = '';
                    if (dirtyInput) dirtyInput.value = '1';
                    setThumbEmpty();
                });
            });

            // FAQ repeater handler
            const container = document.getElementById('es-cat-faq-container');
            const addBtn = document.querySelector('.es-add-faq-btn');

            if (addBtn && container) {
                addBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const index = parseInt(addBtn.dataset.nextIdx || String(container.children.length), 10);
                    addBtn.dataset.nextIdx = String(index + 1);

                    const item = document.createElement('div');
                    item.className = 'es-faq-item';
                    item.style.cssText = 'background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; margin-bottom:10px;';

                    const header = document.createElement('div');
                    header.style.cssText = 'display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;';
                    const strong = document.createElement('strong');
                    strong.textContent = '<?php echo esc_js(__('پرسش جدید', 'erfansanat')); ?>';
                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'button button-link-delete es-remove-faq-btn';
                    delBtn.style.color = '#ef4444';
                    delBtn.textContent = '<?php echo esc_js(__('حذف', 'erfansanat')); ?>';
                    header.append(strong, delBtn);

                    const qWrap = document.createElement('div');
                    qWrap.style.marginBottom = '8px';
                    const qLabel = document.createElement('label');
                    qLabel.style.cssText = 'display:block; font-size:12px; margin-bottom:4px;';
                    qLabel.textContent = '<?php echo esc_js(__('عنوان پرسش (name_question):', 'erfansanat')); ?>';
                    const qInput = document.createElement('input');
                    qInput.type = 'text';
                    qInput.id = 'es-tax-faq-' + index + '-q';
                    qLabel.htmlFor = qInput.id;
                    qInput.name = 'es_tax_faq[' + index + '][name_question]';
                    qInput.style.width = '100%';
                    qWrap.append(qLabel, qInput);

                    const aWrap = document.createElement('div');
                    const aLabel = document.createElement('label');
                    aLabel.style.cssText = 'display:block; font-size:12px; margin-bottom:4px;';
                    aLabel.textContent = '<?php echo esc_js(__('پاسخ کامل (answer_question):', 'erfansanat')); ?>';
                    const aInput = document.createElement('textarea');
                    aInput.id = 'es-tax-faq-' + index + '-a';
                    aLabel.htmlFor = aInput.id;
                    aInput.name = 'es_tax_faq[' + index + '][answer_question]';
                    aInput.rows = 3;
                    aInput.style.width = '100%';
                    aWrap.append(aLabel, aInput);

                    item.append(header, qWrap, aWrap);
                    container.appendChild(item);
                });

                container.addEventListener('click', function(e) {
                    if (e.target && e.target.classList.contains('es-remove-faq-btn')) {
                        e.preventDefault();
                        const faqItem = e.target.closest('.es-faq-item');
                        if (faqItem) faqItem.remove();
                    }
                });
            }

            // Reset Add New Category form custom controls after WP AJAX tag add
            if (typeof jQuery !== 'undefined') {
                jQuery(document).ajaxComplete(function(event, xhr, settings) {
                    if (settings && typeof settings.data === 'string' && settings.data.indexOf('action=add-tag') !== -1) {
                        if (thumbInput) thumbInput.value = '';
                        if (dirtyInput) dirtyInput.value = '0';
                        setThumbEmpty();
                        if (container) container.innerHTML = '';
                        if (addBtn) addBtn.dataset.nextIdx = '0';
                    }
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Save taxonomy meta for product_cat without clobbering untouched WooCommerce thumbnail_id.
     */
    public function saveCategoryMeta(int $termId): void {
        if (!isset($_POST[self::NONCE_NAME])) {
            return;
        }
        $nonce = sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME]));
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }

        if (!current_user_can('edit_term', $termId)) {
            return;
        }

        $isDirty = isset($_POST['es_tax_meta_thumb_dirty']) && (string) wp_unslash($_POST['es_tax_meta_thumb_dirty']) === '1'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with the literal '1'
        if ($isDirty && isset($_POST['es_tax_meta']['thumbnail'])) {
            $thumbnailId = absint(wp_unslash($_POST['es_tax_meta']['thumbnail']));
            if ($thumbnailId > 0) {
                update_term_meta($termId, 'thumbnail', $thumbnailId);
                update_term_meta($termId, 'thumbnail_id', $thumbnailId);
            } else {
                delete_term_meta($termId, 'thumbnail');
                delete_term_meta($termId, 'thumbnail_id');
            }
        } elseif (isset($_POST['product_cat_thumbnail_id'])) {
            $wcThumbId      = absint(wp_unslash($_POST['product_cat_thumbnail_id']));
            $initialWcThumb = isset($_POST['es_tax_meta_wc_thumb_initial'])
                ? absint(wp_unslash($_POST['es_tax_meta_wc_thumb_initial']))
                : null;
            if ($wcThumbId > 0) {
                if ($initialWcThumb === null || $wcThumbId !== $initialWcThumb) {
                    update_term_meta($termId, 'thumbnail', $wcThumbId);
                }
            } elseif ($initialWcThumb !== null && $initialWcThumb > 0) {
                delete_term_meta($termId, 'thumbnail');
                delete_term_meta($termId, 'thumbnail_id');
            }
        }

        // Save FAQ repeater (including empty array when all rows removed)
        if (isset($_POST['es_tax_faq_present']) || isset($_POST['es_tax_faq'])) {
            $cleanFaq = [];
            if (isset($_POST['es_tax_faq']) && is_array($_POST['es_tax_faq'])) {
                $rawFaq = wp_unslash($_POST['es_tax_faq']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- FAQ rows are sanitized field by field below
                foreach ($rawFaq as $faqItem) {
                    if (!is_array($faqItem)) {
                        continue;
                    }
                    $name   = sanitize_text_field((string) ($faqItem['name_question'] ?? ''));
                    $answer = wp_kses_post((string) ($faqItem['answer_question'] ?? ''));
                    if ($name !== '' || $answer !== '') {
                        $cleanFaq[] = [
                            'name_question'   => $name,
                            'answer_question' => $answer,
                        ];
                    }
                }
            }
            update_term_meta($termId, 'faq', $cleanFaq);
        }
    }
}
