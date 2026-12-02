<?php
/**
 * Dedicated Product Metaboxes compatible with existing JetEngine database keys.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ProductMetaboxes {

    public const NONCE_ACTION = 'erfansanat_product_metabox_save';
    public const NONCE_NAME   = 'erfansanat_product_nonce';

    /**
     * Whitelist of permitted scalar meta keys.
     */
    public const ALLOWED_SCALAR_KEYS = [
        'zireonvan',
        'hero_lead',
        'factory_feature',
        'english_titl',
        'true_sale',
        'before-sale-c',
        'gs1_id',
        'national_code',
        'hs_id',
        'isic_id',
        'cpc_id',
        'product_id',
        'product-catalog-file',
        'product-install-guide',
        'galerry_produ',
        'project-ids',
        'usage_countr',
    ];

    /**
     * Whitelist of permitted repeater meta keys.
     */
    public const ALLOWED_REPEATER_KEYS = [
        'product-feature2_copy',
        'product-feature',
        'usage_product',
        'faq',
    ];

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
        add_action('admin_enqueue_scripts', [$this, 'enqueueMediaAssets']);
        add_action('save_post_product', [$this, 'saveProductMeta']);
    }

    /**
     * Ensure WP Media Library scripts load on product edit screens.
     */
    public function enqueueMediaAssets(string $hook): void {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && $screen->post_type === 'product') {
            wp_enqueue_media();
        }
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

            if (is_serialized($raw)) {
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
     * Render the metabox content with tabs.
     */
    public function renderMetaboxView(\WP_Post $post): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $gs1Id         = get_post_meta($post->ID, 'gs1_id', true);
        $nationalCode  = get_post_meta($post->ID, 'national_code', true);
        $hsId          = get_post_meta($post->ID, 'hs_id', true);
        $isicId        = get_post_meta($post->ID, 'isic_id', true);
        $cpcId         = get_post_meta($post->ID, 'cpc_id', true);
        $productId     = get_post_meta($post->ID, 'product_id', true);

        $zireonvan      = get_post_meta($post->ID, 'zireonvan', true);
        $heroLead       = get_post_meta($post->ID, 'hero_lead', true);
        $englishTitl    = get_post_meta($post->ID, 'english_titl', true);
        $factoryFeature = get_post_meta($post->ID, 'factory_feature', true);
        $beforeSaleC    = get_post_meta($post->ID, 'before-sale-c', true);
        $trueSale       = get_post_meta($post->ID, 'true_sale', true);
        if ($trueSale === '') {
            $trueSale = 'true';
        }

        $catalogFile   = get_post_meta($post->ID, 'product-catalog-file', true);
        $installGuide  = get_post_meta($post->ID, 'product-install-guide', true);
        $galleryProdu  = get_post_meta($post->ID, 'galerry_produ', true);
        if (empty($galleryProdu)) {
            $galleryProdu = get_post_meta($post->ID, '_product_image_gallery', true);
        }

        $features      = self::decodeMeta(get_post_meta($post->ID, 'product-feature', true));
        $features2     = self::decodeMeta(get_post_meta($post->ID, 'product-feature2_copy', true));
        $usageProduct  = self::decodeMeta(get_post_meta($post->ID, 'usage_product', true));
        $faq           = self::decodeMeta(get_post_meta($post->ID, 'faq', true));

        $projectIds    = self::decodeMeta(get_post_meta($post->ID, 'project-ids', true));
        $usageCountr   = self::decodeMeta(get_post_meta($post->ID, 'usage_countr', true));
        ?>

        <div class="es-metabox-wrapper" style="direction: rtl; font-family: Tahoma, sans-serif; margin-top: 10px;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px;">
                <button type="button" class="button es-pm-tab button-primary active" data-tab="tab-pm-commercial">عناوین و فروش</button>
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
                    <input type="text" name="es_meta[zireonvan]" value="<?php echo esc_attr((string) $zireonvan); ?>" style="width: 100%; max-width: 600px;">
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">ویژگی فوتر کارت محصول / متن کارخانه (factory_feature):</label>
                    <input type="text" name="es_meta[factory_feature]" value="<?php echo esc_attr((string) $factoryFeature); ?>" placeholder="مثال: تولید کارخانه با عایق‌بندی تزریق مستقیم پلیمری" style="width: 100%; max-width: 600px;">
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">عنوان انگلیسی محصول (english_titl):</label>
                    <input type="text" name="es_meta[english_titl]" value="<?php echo esc_attr((string) $englishTitl); ?>" style="width: 100%; max-width: 600px; direction: ltr; text-align: left;">
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">متن معرفی بخش هیرو محصول (hero_lead):</label>
                    <textarea name="es_meta[hero_lead]" rows="3" placeholder="مثال: تولید مستقیم کارخانه با رزین صنعتی، روشنایی یکنواخت RGB و مقاومت کامل در برابر رطوبت، باران و تابش مستقیم آفتاب." style="width: 100%; max-width: 600px;"><?php echo esc_textarea((string) $heroLead); ?></textarea>
                    <span style="display:block; font-size:11px; color:#64748b; margin-top:4px;">در بخش بالای صفحه محصول (هیرو) نمایش داده می‌شود. در صورت خالی بودن، از زیرعنوان یا خلاصه محصول استفاده می‌شود.</span>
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
                    <textarea name="es_meta[before-sale-c]" rows="3" style="width: 100%; max-width: 600px;"><?php echo esc_textarea((string) $beforeSaleC); ?></textarea>
                </p>
            </div>

            <!-- TAB 2: Industrial -->
            <div id="tab-pm-industrial" class="es-pm-pane" style="display: none;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; max-width: 700px;">
                    <div>
                        <label style="display:block; font-weight:bold;">کد GS1 / GTIN (gs1_id):</label>
                        <input type="text" name="es_meta[gs1_id]" value="<?php echo esc_attr((string) $gs1Id); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد ملی کالا (national_code):</label>
                        <input type="text" name="es_meta[national_code]" value="<?php echo esc_attr((string) $nationalCode); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد تعرفه گمرکی HS (hs_id):</label>
                        <input type="text" name="es_meta[hs_id]" value="<?php echo esc_attr((string) $hsId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد صنعتی بین‌المللی ISIC (isic_id):</label>
                        <input type="text" name="es_meta[isic_id]" value="<?php echo esc_attr((string) $isicId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">کد طبقه‌بندی CPC (cpc_id):</label>
                        <input type="text" name="es_meta[cpc_id]" value="<?php echo esc_attr((string) $cpcId); ?>" style="width:100%; direction:ltr;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold;">شناسه محصول (product_id):</label>
                        <input type="text" name="es_meta[product_id]" value="<?php echo esc_attr((string) $productId); ?>" style="width:100%; direction:ltr;">
                    </div>
                </div>
            </div>

            <!-- TAB 3: Gallery & Catalog -->
            <div id="tab-pm-gallery" class="es-pm-pane" style="display: none;">
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آدرس فایل کاتالوگ PDF (product-catalog-file):</label>
                    <input type="text" name="es_meta[product-catalog-file]" id="es_catalog_file" value="<?php echo esc_attr((string) $catalogFile); ?>" style="width:65%; max-width:500px; direction:ltr;">
                    <button type="button" class="button es-upload-media" data-target="#es_catalog_file" data-mime="application/pdf">انتخاب فایل PDF</button>
                    <button type="button" class="button es-clear-target" data-target="#es_catalog_file">حذف</button>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آدرس فایل دستورالعمل نصب PDF (product-install-guide):</label>
                    <input type="text" name="es_meta[product-install-guide]" id="es_install_guide" value="<?php echo esc_attr((string) $installGuide); ?>" style="width:65%; max-width:500px; direction:ltr;">
                    <button type="button" class="button es-upload-media" data-target="#es_install_guide" data-mime="application/pdf">انتخاب فایل PDF</button>
                    <button type="button" class="button es-clear-target" data-target="#es_install_guide">حذف</button>
                    <span class="description" style="display:block; margin-top:4px;">اگر خالی باشد، کارت «دستورالعمل نصب» از کاتالوگ اصلی استفاده می‌کند.</span>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">آیدی‌های تصاویر گالری محصول (galerry_produ):</label>
                    <input type="text" name="es_meta[galerry_produ]" id="es_gallery_produ" value="<?php echo esc_attr(is_array($galleryProdu) ? implode(',', $galleryProdu) : (string) $galleryProdu); ?>" style="width:65%; max-width:500px; direction:ltr;">
                    <button type="button" class="button es-gallery-pick" data-target="#es_gallery_produ">انتخاب تصاویر از گالری</button>
                    <button type="button" class="button es-clear-target" data-target="#es_gallery_produ">پاکسازی</button>
                    <span class="description" style="display:block; margin-top:4px;">آیدی‌های تصویر پیوست که با کاما جدا شده‌اند (مثال: 124,125,126)</span>
                </p>
            </div>

            <!-- TAB 4: Repeaters / Specs -->
            <div id="tab-pm-specs" class="es-pm-pane" style="display: none;">
                <h4>ویژگی‌های کلیدی دوتایی (product-feature2_copy)</h4>
                <input type="hidden" name="es_meta_repeater_present[product-feature2_copy]" value="1" />
                <div class="es-pm-repeater" data-repeater="product-feature2_copy" style="margin-bottom: 15px;">
                    <div class="es-pm-repeater-rows">
                        <?php
                        $i = 0;
                        if (is_array($features2)) {
                            foreach ($features2 as $f2) {
                                $fTitle = is_array($f2) ? ($f2['add-new-feature'] ?? '') : '';
                                $fVal   = is_array($f2) ? ($f2['vaule_of_variable'] ?? '') : '';
                                ?>
                                <div class="es-pm-row" style="display:flex; gap:10px; align-items:center; margin-bottom:8px;">
                                    <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][add-new-feature]" placeholder="عنوان (مثلاً گارانتی)" value="<?php echo esc_attr((string) $fTitle); ?>" style="width:200px;">
                                    <input type="text" name="es_meta_repeater[product-feature2_copy][<?php echo $i; ?>][vaule_of_variable]" placeholder="مقدار (مثلاً ۲۴ ماهه)" value="<?php echo esc_attr((string) $fVal); ?>" style="width:250px;">
                                    <button type="button" class="button link-delete es-pm-remove-row" style="color:#dc2626;">حذف</button>
                                </div>
                                <?php
                                $i++;
                            }
                        }
                        ?>
                    </div>
                    <button type="button" class="button es-pm-add-row" data-type="pair" data-key="product-feature2_copy" data-next-idx="<?php echo $i; ?>">+ افزودن ویژگی دوتایی</button>
                </div>

                <h4>مشخصات متنی تک‌خطی (product-feature)</h4>
                <input type="hidden" name="es_meta_repeater_present[product-feature]" value="1" />
                <div class="es-pm-repeater" data-repeater="product-feature" style="margin-bottom: 15px;">
                    <div class="es-pm-repeater-rows">
                        <?php
                        $j = 0;
                        if (is_array($features)) {
                            foreach ($features as $f1) {
                                $text = is_array($f1) ? ($f1['add-new-feature'] ?? '') : $f1;
                                ?>
                                <div class="es-pm-row" style="display:flex; gap:10px; align-items:center; margin-bottom:6px;">
                                    <input type="text" name="es_meta_repeater[product-feature][<?php echo $j; ?>][add-new-feature]" value="<?php echo esc_attr((string) $text); ?>" style="width:460px;">
                                    <button type="button" class="button link-delete es-pm-remove-row" style="color:#dc2626;">حذف</button>
                                </div>
                                <?php
                                $j++;
                            }
                        }
                        ?>
                    </div>
                    <button type="button" class="button es-pm-add-row" data-type="single" data-key="product-feature" data-subkey="add-new-feature" data-next-idx="<?php echo $j; ?>">+ افزودن مشخصه جدید</button>
                </div>

                <h4>موارد مصرف و کاربردها (usage_product)</h4>
                <input type="hidden" name="es_meta_repeater_present[usage_product]" value="1" />
                <div class="es-pm-repeater" data-repeater="usage_product" style="margin-bottom: 15px;">
                    <div class="es-pm-repeater-rows">
                        <?php
                        $k = 0;
                        if (is_array($usageProduct)) {
                            foreach ($usageProduct as $u) {
                                $uText = is_array($u) ? ($u['add-new-usage'] ?? '') : $u;
                                ?>
                                <div class="es-pm-row" style="display:flex; gap:10px; align-items:center; margin-bottom:6px;">
                                    <input type="text" name="es_meta_repeater[usage_product][<?php echo $k; ?>][add-new-usage]" value="<?php echo esc_attr((string) $uText); ?>" style="width:460px;">
                                    <button type="button" class="button link-delete es-pm-remove-row" style="color:#dc2626;">حذف</button>
                                </div>
                                <?php
                                $k++;
                            }
                        }
                        ?>
                    </div>
                    <button type="button" class="button es-pm-add-row" data-type="single" data-key="usage_product" data-subkey="add-new-usage" data-next-idx="<?php echo $k; ?>">+ افزودن کاربرد جدید</button>
                </div>
            </div>

            <!-- TAB 5: Relations -->
            <div id="tab-pm-relations" class="es-pm-pane" style="display: none;">
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">پروژه‌های مرتبط که این محصول در آن‌ها اجرا شده (project-ids):</label>
                    <input type="text" name="es_meta[project-ids]" value="<?php echo esc_attr(is_array($projectIds) ? implode(',', $projectIds) : (string) $projectIds); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <span class="description">آیدی‌های پست‌تایپ projects که با کاما جدا شده‌اند (مثلاً 1024,1055)</span>
                </p>
                <p>
                    <label style="display:block; font-weight:bold; margin-bottom:4px;">زمینه‌های کاربرد (usage_countr):</label>
                    <input type="text" name="es_meta[usage_countr]" value="<?php echo esc_attr(is_array($usageCountr) ? implode(',', $usageCountr) : (string) $usageCountr); ?>" style="width:70%; max-width:500px; direction:ltr;">
                    <span class="description">آیدی‌های ترم تکسونومی نوع پروژه project_type با کاما</span>
                </p>
            </div>

            <!-- TAB 6: FAQ -->
            <div id="tab-pm-faq" class="es-pm-pane" style="display: none;">
                <h4>سوالات متداول اختصاصی این محصول (faq)</h4>
                <input type="hidden" name="es_meta_repeater_present[faq]" value="1" />
                <div class="es-pm-repeater" data-repeater="faq">
                    <div class="es-pm-repeater-rows">
                        <?php
                        $qIdx = 0;
                        if (is_array($faq)) {
                            foreach ($faq as $item) {
                                $qTitle = is_array($item) ? ($item['name_question'] ?? '') : '';
                                $qAns   = is_array($item) ? ($item['answer_question'] ?? '') : '';
                                ?>
                                <div class="es-pm-row" style="background:#f8fafc; border:1px solid #e2e8f0; padding:12px; margin-bottom:12px; border-radius:6px; max-width:650px;">
                                    <div style="text-align:left; margin-bottom:6px;">
                                        <button type="button" class="button link-delete es-pm-remove-row" style="color:#dc2626;">حذف سوال</button>
                                    </div>
                                    <input type="text" name="es_meta_repeater[faq][<?php echo $qIdx; ?>][name_question]" value="<?php echo esc_attr((string) $qTitle); ?>" placeholder="عنوان سوال" style="width:100%; margin-bottom:8px; font-weight:bold;">
                                    <textarea name="es_meta_repeater[faq][<?php echo $qIdx; ?>][answer_question]" placeholder="پاسخ کامل سوال..." rows="3" style="width:100%;"><?php echo esc_textarea((string) $qAns); ?></textarea>
                                </div>
                                <?php
                                $qIdx++;
                            }
                        }
                        ?>
                    </div>
                    <button type="button" class="button es-pm-add-row" data-type="faq" data-key="faq" data-next-idx="<?php echo $qIdx; ?>">+ افزودن سوال جدید</button>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const wrapper = document.querySelector('.es-metabox-wrapper');
            if (!wrapper) return;

            const tabs = wrapper.querySelectorAll('.es-pm-tab');
            const panes = wrapper.querySelectorAll('.es-pm-pane');
            tabs.forEach(tab => {
                tab.addEventListener('click', function(e) {
                    e.preventDefault();
                    tabs.forEach(t => { t.classList.remove('active', 'button-primary'); });
                    panes.forEach(p => { p.style.display = 'none'; });
                    this.classList.add('active', 'button-primary');
                    const target = document.getElementById(this.dataset.tab);
                    if (target) target.style.display = 'block';
                });
            });

            wrapper.querySelectorAll('.es-upload-media').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const input = document.querySelector(this.dataset.target);
                    if (!input || typeof wp === 'undefined' || !wp.media) return;
                    const mime = this.dataset.mime || '';
                    const frame = wp.media({
                        title: '<?php echo esc_js(__('انتخاب فایل رسانه', 'erfansanat')); ?>',
                        library: mime ? { type: mime } : undefined,
                        button: { text: '<?php echo esc_js(__('استفاده از فایل', 'erfansanat')); ?>' },
                        multiple: false
                    });
                    frame.on('select', function() {
                        const att = frame.state().get('selection').first().toJSON();
                        if (att && att.url) input.value = att.url;
                    });
                    frame.open();
                });
            });

            wrapper.querySelectorAll('.es-gallery-pick').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const input = document.querySelector(this.dataset.target);
                    if (!input || typeof wp === 'undefined' || !wp.media) return;
                    const frame = wp.media({
                        title: '<?php echo esc_js(__('انتخاب تصاویر گالری', 'erfansanat')); ?>',
                        library: { type: 'image' },
                        button: { text: '<?php echo esc_js(__('درج آیدی تصاویر', 'erfansanat')); ?>' },
                        multiple: true
                    });
                    frame.on('select', function() {
                        const selection = frame.state().get('selection').toJSON();
                        const ids = selection.map(item => item.id).filter(Boolean);
                        if (ids.length) {
                            input.value = ids.join(',');
                        }
                    });
                    frame.open();
                });
            });

            wrapper.querySelectorAll('.es-clear-target').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const input = document.querySelector(this.dataset.target);
                    if (input) input.value = '';
                });
            });

            wrapper.addEventListener('click', function(e) {
                const remBtn = e.target.closest('.es-pm-remove-row');
                if (remBtn) {
                    e.preventDefault();
                    const row = remBtn.closest('.es-pm-row');
                    if (row) row.remove();
                    return;
                }

                const addBtn = e.target.closest('.es-pm-add-row');
                if (!addBtn) return;
                e.preventDefault();

                const container = addBtn.closest('.es-pm-repeater')?.querySelector('.es-pm-repeater-rows');
                if (!container) return;

                const idx = parseInt(addBtn.dataset.nextIdx || '0', 10);
                addBtn.dataset.nextIdx = String(idx + 1);
                const rKey = addBtn.dataset.key;
                const rType = addBtn.dataset.type;

                const row = document.createElement('div');
                row.className = 'es-pm-row';

                if (rType === 'pair') {
                    row.style.cssText = 'display:flex; gap:10px; align-items:center; margin-bottom:8px;';
                    const i1 = document.createElement('input');
                    i1.type = 'text';
                    i1.name = 'es_meta_repeater[' + rKey + '][' + idx + '][add-new-feature]';
                    i1.placeholder = 'عنوان ویژگی جدید';
                    i1.style.width = '200px';
                    const i2 = document.createElement('input');
                    i2.type = 'text';
                    i2.name = 'es_meta_repeater[' + rKey + '][' + idx + '][vaule_of_variable]';
                    i2.placeholder = 'مقدار ویژگی جدید';
                    i2.style.width = '250px';
                    row.append(i1, i2);
                } else if (rType === 'faq') {
                    row.style.cssText = 'background:#f8fafc; border:1px solid #e2e8f0; padding:12px; margin-bottom:12px; border-radius:6px; max-width:650px;';
                    const qIn = document.createElement('input');
                    qIn.type = 'text';
                    qIn.name = 'es_meta_repeater[faq][' + idx + '][name_question]';
                    qIn.placeholder = 'عنوان سوال';
                    qIn.style.cssText = 'width:100%; margin-bottom:8px; font-weight:bold;';
                    const aIn = document.createElement('textarea');
                    aIn.name = 'es_meta_repeater[faq][' + idx + '][answer_question]';
                    aIn.placeholder = 'پاسخ سوال...';
                    aIn.rows = 3;
                    aIn.style.width = '100%';
                    row.append(qIn, aIn);
                } else {
                    const subKey = addBtn.dataset.subkey || 'add-new-feature';
                    row.style.cssText = 'display:flex; gap:10px; align-items:center; margin-bottom:6px;';
                    const sIn = document.createElement('input');
                    sIn.type = 'text';
                    sIn.name = 'es_meta_repeater[' + rKey + '][' + idx + '][' + subKey + ']';
                    sIn.placeholder = 'مقدار جدید...';
                    sIn.style.width = '460px';
                    row.append(sIn);
                }

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'button link-delete es-pm-remove-row';
                delBtn.style.color = '#dc2626';
                delBtn.textContent = 'حذف';
                row.append(delBtn);

                container.appendChild(row);
            });
        });
        </script>
        <?php
    }

    /**
     * Save product meta securely on save_post_product.
     */
    public function saveProductMeta(int $postId): void {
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

        // Save whitelisted scalar meta fields only
        if (isset($_POST['es_meta']) && is_array($_POST['es_meta'])) {
            $rawMeta = wp_unslash($_POST['es_meta']);
            foreach (self::ALLOWED_SCALAR_KEYS as $key) {
                if (!array_key_exists($key, $rawMeta)) {
                    continue;
                }
                $value = $rawMeta[$key];

                if (in_array($key, ['project-ids', 'usage_countr'], true)) {
                    $ids = array_values(array_filter(array_map('absint', explode(',', (string) $value))));
                    update_post_meta($postId, $key, array_map('strval', $ids));
                } elseif ($key === 'galerry_produ') {
                    $ids = array_values(array_filter(array_map('absint', explode(',', (string) $value))));
                    update_post_meta($postId, $key, implode(',', $ids));
                } elseif (in_array($key, ['before-sale-c', 'hero_lead'], true)) {
                    update_post_meta($postId, $key, sanitize_textarea_field((string) $value));
                } elseif (in_array($key, ['product-catalog-file', 'product-install-guide'], true)) {
                    update_post_meta($postId, $key, esc_url_raw(trim((string) $value)));
                } elseif ($key === 'true_sale') {
                    update_post_meta($postId, $key, ((string) $value === 'false') ? 'false' : 'true');
                } else {
                    update_post_meta($postId, $key, sanitize_text_field((string) $value));
                }
            }
        }

        // Save whitelisted repeater fields including empty array when cleared
        $presentRepeaters = isset($_POST['es_meta_repeater_present']) && is_array($_POST['es_meta_repeater_present'])
            ? wp_unslash($_POST['es_meta_repeater_present'])
            : [];
        $rawRepeaters = isset($_POST['es_meta_repeater']) && is_array($_POST['es_meta_repeater'])
            ? wp_unslash($_POST['es_meta_repeater'])
            : [];

        foreach (self::ALLOWED_REPEATER_KEYS as $rKey) {
            if (!isset($presentRepeaters[$rKey]) && !array_key_exists($rKey, $rawRepeaters)) {
                continue;
            }

            $items = $rawRepeaters[$rKey] ?? [];
            $cleanedList = [];

            if (is_array($items)) {
                $idx = 0;
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $hasContent  = false;
                    $cleanedItem = [];
                    foreach ($item as $subKey => $subVal) {
                        $cleanSubKey = sanitize_text_field((string) $subKey);
                        $rawSubVal   = is_string($subVal) ? $subVal : '';
                        $trimmed     = trim($rawSubVal);
                        if ($trimmed !== '') {
                            $hasContent = true;
                        }
                        if ($rKey === 'faq' && $cleanSubKey === 'answer_question') {
                            $cleanedItem[$cleanSubKey] = sanitize_textarea_field($rawSubVal);
                        } else {
                            $cleanedItem[$cleanSubKey] = sanitize_text_field($trimmed);
                        }
                    }

                    if ($hasContent) {
                        $cleanedList['item-' . $idx] = $cleanedItem;
                        $idx++;
                    }
                }
            }

            update_post_meta($postId, $rKey, $cleanedList);
        }
    }
}
