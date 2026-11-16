<?php
/**
 * Dedicated Product Metaboxes compatible with existing JetEngine database keys.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ProductMetaboxes {

    /**
     * Nonce action and name.
     */
    public const NONCE_ACTION = 'erfansanat_product_metabox_save';
    public const NONCE_NAME   = 'erfansanat_product_nonce';

    /**
     * Initialize metaboxes.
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
        add_action('save_post_product', [$this, 'saveProductMeta']);
    }

    /**
     * Register meta boxes on product edit screen.
     */
    public function registerMetaboxes(): void {
        add_meta_box(
            'erfansanat_product_details',
            __('مشخصات تخصصی و اطلاعات تکمیلی محصول (عرفان صنعت)', 'erfansanat'),
            [$this, 'renderMetaboxView'],
            'product',
            'normal',
            'high'
        );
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
            if (is_serialized($raw)) {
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
     * Render the metabox content with tabs.
     *
     * @param \WP_Post $post
     */
    public function renderMetaboxView(\WP_Post $post): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        // Fetch meta values
        $gs1Id         = get_post_meta($post->ID, 'gs1_id', true);
        $nationalCode  = get_post_meta($post->ID, 'national_code', true);
        $hsId          = get_post_meta($post->ID, 'hs_id', true);
        $isicId        = get_post_meta($post->ID, 'isic_id', true);
        $cpcId         = get_post_meta($post->ID, 'cpc_id', true);
        $productId     = get_post_meta($post->ID, 'product_id', true);

        $zireonvan     = get_post_meta($post->ID, 'zireonvan', true);
        $englishTitl   = get_post_meta($post->ID, 'english_titl', true);
        $factoryFeature= get_post_meta($post->ID, 'factory_feature', true);
        $beforeSaleC   = get_post_meta($post->ID, 'before-sale-c', true);
        $trueSale      = get_post_meta($post->ID, 'true_sale', true);
        if ($trueSale === '') {
            $trueSale = 'true';
        }

        $catalogFile   = get_post_meta($post->ID, 'product-catalog-file', true);
        $installGuide  = get_post_meta($post->ID, 'product-install-guide', true);
        $galleryProdu  = get_post_meta($post->ID, 'galerry_produ', true);
        if (empty($galleryProdu)) {
            $galleryProdu = get_post_meta($post->ID, '_product_image_gallery', true);
        }

        $featuresRaw   = get_post_meta($post->ID, 'product-feature', true);
        $features2Raw  = get_post_meta($post->ID, 'product-feature2_copy', true);
        $usageProdRaw  = get_post_meta($post->ID, 'usage_product', true);
        $faqRaw        = get_post_meta($post->ID, 'faq', true);

        $features      = self::decodeMeta($featuresRaw);
        $features2     = self::decodeMeta($features2Raw);
        $usageProduct  = self::decodeMeta($usageProdRaw);
        $faq           = self::decodeMeta($faqRaw);

        $projectIdsRaw = get_post_meta($post->ID, 'project-ids', true);
        $usageCountrRaw= get_post_meta($post->ID, 'usage_countr', true);
        $projectIds    = self::decodeMeta($projectIdsRaw);
        $usageCountr   = self::decodeMeta($usageCountrRaw);
        ?>

        <div class="es-metabox-wrapper" style="direction: rtl; font-family: Tahoma, sans-serif; margin-top: 10px;">
            <div style="display: flex; gap: 20px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px;">
                <button type="button" class="button es-pm-tab active" data-tab="tab-pm-commercial">عناوین و فروش</button>
                <button type="button" class="button es-pm-tab" data-tab="tab-pm-industrial">شناسه‌های صنعتی</button>
                <button type="button" class="button es-pm-tab" data-tab="tab-pm-gallery">کاتالوگ و گالری</button>
                <button type="button" class="button es-pm-tab" data-tab="tab-pm-specs">مشخصات فنی (Repeater)</button>
                <button type="button" class="button es-pm-tab" data-tab="tab-pm-relations">روابط و پروژه‌ها</button>
                <button type="button" class="button es-pm-tab" data-tab="tab-pm-faq">سوالات متداول (FAQ)</button>
            </div>

            <!-- TAB 1: Commercial -->
            <div id="tab-pm-commercial" class="es-pm-pane" style="display: block;">
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">زیرعنوان فارسی محصول (zireonvan):</label>
                    <input type="text" name="es_meta[zireonvan]" value="<?php echo esc_attr($zireonvan); ?>" style="width: 100%; max-width: 600px;">
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">ویژگی فوتر کارت محصول / متن کارخانه (factory_feature):</label>
                    <input type="text" name="es_meta[factory_feature]" value="<?php echo esc_attr($factoryFeature); ?>" placeholder="مثال: تولید کارخانه با عایق‌بندی تزریق مستقیم پلیمری" style="width: 100%; max-width: 600px;">
                    <span style="display:block; color:#64748b; font-size:12px; margin-top:2px;">در صورت پر بودن، این متن در پایین کارت‌های محصول به عنوان ویژگی برجسته نمایش می‌یابد.</span>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">عنوان انگلیسی محصول (english_titl):</label>
                    <input type="text" name="es_meta[english_titl]" value="<?php echo esc_attr($englishTitl); ?>" style="width: 100%; max-width: 600px; direction: ltr; text-align: left;">
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">وضعیت خرید آنلاین (true_sale):</label>
                    <select name="es_meta[true_sale]" style="min-width: 200px;">
                        <option value="true" <?php selected($trueSale, 'true'); ?>>خرید آنلاین فعال (افزودن به سبد خرید)</option>
                        <option value="false" <?php selected($trueSale, 'false'); ?>>فقط استعلام قیمت / تماس با واحد فروش</option>
                    </select>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">اطلاعیه و توضیحات قبل از خرید (before-sale-c):</label>
                    <textarea name="es_meta[before-sale-c]" rows="3" style="width: 100%; max-width: 600px;"><?php echo esc_textarea($beforeSaleC); ?></textarea>
                </p>
            </div>

            <!-- TAB 2: Industrial -->
            <div id="tab-pm-industrial" class="es-pm-pane" style="display: none;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; max-width: 700px;">
                    <div>
                        <label style="display:block; font-weight:bold;">کد GS1 / GTIN (gs1_id):</label>
                        <input type="text" name="es_meta[gs1_id]" value="<?php echo esc_attr($gs1Id); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد ملی کالا (national_code):</label>
                        <input type="text" name="es_meta[national_code]" value="<?php echo esc_attr($nationalCode); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد تعرفه گمرکی HS (hs_id):</label>
                        <input type="text" name="es_meta[hs_id]" value="<?php echo esc_attr($hsId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد صنعتی بین‌المللی ISIC (isic_id):</label>
                        <input type="text" name="es_meta[isic_id]" value="<?php echo esc_attr($isicId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد طبقه‌بندی CPC (cpc_id):</label>
                        <input type="text" name="es_meta[cpc_id]" value="<?php echo esc_attr($cpcId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">شناسه محصول (product_id):</label>
                        <input type="text" name="es_meta[product_id]" value="<?php echo esc_attr($productId); ?>" style="width:100%; direction:ltr;">
                    </div>
                </div>
            </div>

            <!-- TAB 3: Gallery & Catalog -->
            <div id="tab-pm-gallery" class="es-pm-pane" style="display: none;">
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آدرس فایل کاتالوگ PDF (product-catalog-file):</label>
                    <input type="text" name="es_meta[product-catalog-file]" id="es_catalog_file" value="<?php echo esc_attr($catalogFile); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <button type="button" class="button es-upload-media" data-target="#es_catalog_file">انتخاب فایل PDF</button>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آدرس فایل دستورالعمل نصب PDF (product-install-guide):</label>
                    <input type="text" name="es_meta[product-install-guide]" id="es_install_guide" value="<?php echo esc_attr($installGuide); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <button type="button" class="button es-upload-media" data-target="#es_install_guide">انتخاب فایل PDF</button>
                    <span class="description" style="display:block; margin-top:4px;">اگر خالی باشد، کارت «دستورالعمل نصب» از کاتالوگ اصلی استفاده می‌کند.</span>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آیدی‌های تصاویر گالری محصول (galerry_produ):</label>
                    <input type="text" name="es_meta[galerry_produ]" value="<?php echo esc_attr(is_array($galleryProdu) ? implode(',', $galleryProdu) : $galleryProdu); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <span class="description">آیدی‌های تصویر پیوست که با کاما جدا شده‌اند (مثال: 124,125,126)</span>
                </p>
            </div>

            <!-- TAB 4: Repeaters / Specs -->
            <div id="tab-pm-specs" class="es-pm-pane" style="display: none;">
                <h4>ویژگی‌های کلیدی دوتایی (product-feature2_copy)</h4>
                <p class="description">شامل عنوان ویژگی (add-new-feature) و مقدار (vaule_of_variable)</p>
                <div id="es-specs2-list" style="margin-bottom: 15px;">
                    <?php
                    $i = 0;
                    if (is_array($features2) && !empty($features2)) {
                        foreach ($features2 as $f2) {
                            $fTitle = is_array($f2) ? ($f2['add-new-feature'] ?? '') : '';
                            $fVal   = is_array($f2) ? ($f2['vaule_of_variable'] ?? '') : '';
                            ?>
                            <div style="display:flex; gap:10px; margin-bottom:8px;">
                                <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][add-new-feature]" placeholder="عنوان (مثلاً گارانتی)" value="<?php echo esc_attr($fTitle); ?>" style="width:200px;">
                                <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][vaule_of_variable]" placeholder="مقدار (مثلاً ۲۴ ماهه)" value="<?php echo esc_attr($fVal); ?>" style="width:250px;">
                            </div>
                            <?php
                            $i++;
                        }
                    }
                    ?>
                    <div style="display:flex; gap:10px; margin-bottom:8px;">
                        <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][add-new-feature]" placeholder="عنوان ویژگی جدید" style="width:200px;">
                        <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][vaule_of_variable]" placeholder="مقدار ویژگی جدید" style="width:250px;">
                    </div>
                </div>

                <h4>مشخصات متنی تک‌خطی (product-feature)</h4>
                <div style="margin-bottom: 15px;">
                    <?php
                    $j = 0;
                    if (is_array($features) && !empty($features)) {
                        foreach ($features as $f1) {
                            $text = is_array($f1) ? ($f1['add-new-feature'] ?? '') : $f1;
                            ?>
                            <div style="margin-bottom:6px;">
                                <input type="text" name="es_meta_repeater[product-feature][<?php echo $j; ?>][add-new-feature]" value="<?php echo esc_attr($text); ?>" style="width:460px;">
                            </div>
                            <?php
                            $j++;
                        }
                    }
                    ?>
                    <div style="margin-bottom:6px;">
                        <input type="text" name="es_meta_repeater[product-feature][<?php echo $j; ?>][add-new-feature]" placeholder="افزودن مشخصه جدید..." style="width:460px;">
                    </div>
                </div>

                <h4>موارد مصرف و کاربردها (usage_product)</h4>
                <div style="margin-bottom: 15px;">
                    <?php
                    $k = 0;
                    if (is_array($usageProduct) && !empty($usageProduct)) {
                        foreach ($usageProduct as $u) {
                            $uText = is_array($u) ? ($u['add-new-usage'] ?? '') : $u;
                            ?>
                            <div style="margin-bottom:6px;">
                                <input type="text" name="es_meta_repeater[usage_product][<?php echo $k; ?>][add-new-usage]" value="<?php echo esc_attr($uText); ?>" style="width:460px;">
                            </div>
                            <?php
                            $k++;
                        }
                    }
                    ?>
                    <div style="margin-bottom:6px;">
                        <input type="text" name="es_meta_repeater[usage_product][<?php echo $k; ?>][add-new-usage]" placeholder="افزودن کاربرد جدید (مثلاً میادین اصلی)..." style="width:460px;">
                    </div>
                </div>
            </div>

            <!-- TAB 5: Relations -->
            <div id="tab-pm-relations" class="es-pm-pane" style="display: none;">
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">پروژه‌های مرتبط که این محصول در آن‌ها اجرا شده (project-ids):</label>
                    <input type="text" name="es_meta[project-ids]" value="<?php echo esc_attr(is_array($projectIds) ? implode(',', $projectIds) : $projectIds); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <span class="description">آیدی‌های پست‌تایپ projects که با کاما جدا شده‌اند (مثلاً 1024,1055)</span>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">زمینه‌های کاربرد (usage_countr):</label>
                    <input type="text" name="es_meta[usage_countr]" value="<?php echo esc_attr(is_array($usageCountr) ? implode(',', $usageCountr) : $usageCountr); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <span class="description">آیدی‌های ترم تکسونومی نوع پروژه project_type با کاما</span>
                </p>
            </div>

            <!-- TAB 6: FAQ -->
            <div id="tab-pm-faq" class="es-pm-pane" style="display: none;">
                <h4>سوالات متداول اختصاصی این محصول (faq)</h4>
                <?php
                $qIdx = 0;
                if (is_array($faq) && !empty($faq)) {
                    foreach ($faq as $item) {
                        $qTitle = is_array($item) ? ($item['name_question'] ?? '') : '';
                        $qAns   = is_array($item) ? ($item['answer_question'] ?? '') : '';
                        ?>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:12px; margin-bottom:12px; border-radius:6px; max-width:650px;">
                            <input type="text" name="es_meta_repeater[faq][<?php echo $qIdx; ?>][name_question]" value="<?php echo esc_attr($qTitle); ?>" placeholder="عنوان سوال" style="width:100%; margin-bottom:8px; font-weight:bold;">
                            <textarea name="es_meta_repeater[faq][<?php echo $qIdx; ?>][answer_question]" placeholder="پاسخ کامل سوال..." rows="3" style="width:100%;"><?php echo esc_textarea($qAns); ?></textarea>
                        </div>
                        <?php
                        $qIdx++;
                    }
                }
                ?>
                <div style="background:#f8fafc; border:1px dashed #cbd5e1; padding:12px; margin-bottom:12px; border-radius:6px; max-width:650px;">
                    <input type="text" name="es_meta_repeater[faq][<?php echo $qIdx; ?>][name_question]" placeholder="افزودن سوال جدید..." style="width:100%; margin-bottom:8px; font-weight:bold;">
                    <textarea name="es_meta_repeater[faq][<?php echo $qIdx; ?>][answer_question]" placeholder="پاسخ سوال جدید..." rows="3" style="width:100%;"></textarea>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.es-pm-tab');
            const panes = document.querySelectorAll('.es-pm-pane');

            tabs.forEach(tab => {
                tab.addEventListener('click', function(e) {
                    e.preventDefault();
                    tabs.forEach(t => t.classList.remove('active'));
                    panes.forEach(p => p.style.display = 'none');

                    this.classList.add('active');
                    const target = document.getElementById(this.dataset.tab);
                    if (target) {
                        target.style.display = 'block';
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Save product meta securely on save_post_product.
     *
     * @param int $postId
     */
    public function saveProductMeta(int $postId): void {
        // Security checks
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        // Save simple scalar meta fields
        if (isset($_POST['es_meta']) && is_array($_POST['es_meta'])) {
            foreach ($_POST['es_meta'] as $key => $value) {
                $cleanKey = sanitize_text_field($key);

                if (in_array($cleanKey, ['project-ids', 'usage_countr'], true)) {
                    // Split comma-separated IDs into array and save
                    $ids = array_filter(array_map('trim', explode(',', $value)));
                    update_post_meta($postId, $cleanKey, $ids);
                } else {
                    $cleanVal = sanitize_text_field($value);
                    update_post_meta($postId, $cleanKey, $cleanVal);
                }
            }
        }

        // Save repeater fields (product-feature, product-feature2_copy, usage_product, faq)
        if (isset($_POST['es_meta_repeater']) && is_array($_POST['es_meta_repeater'])) {
            foreach ($_POST['es_meta_repeater'] as $rKey => $items) {
                $cleanRKey = sanitize_text_field($rKey);
                $cleanedList = [];

                if (is_array($items)) {
                    $idx = 0;
                    foreach ($items as $item) {
                        if (!is_array($item)) continue;

                        // Filter empty rows
                        $hasContent = false;
                        $cleanedItem = [];
                        foreach ($item as $subKey => $subVal) {
                            $trimmed = trim($subVal);
                            if ($trimmed !== '') {
                                $hasContent = true;
                            }
                            $cleanedItem[sanitize_text_field($subKey)] = sanitize_text_field($trimmed);
                        }

                        if ($hasContent) {
                            $cleanedList['item-' . $idx] = $cleanedItem;
                            $idx++;
                        }
                    }
                }

                if (!empty($cleanedList)) {
                    update_post_meta($postId, $cleanRKey, $cleanedList);
                }
            }
        }
    }
}
