<?php
/**
 * Term meta for product_cat and shared hreflang / view counters on taxonomies.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\CPT;

use ErfanSanatPro\Admin\Fields;
use ErfanSanatPro\Core\HreflangManager;
use ErfanSanatPro\Support\Meta;

defined('ABSPATH') || exit;

final class TermMetaBoxes
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        foreach (HreflangManager::TAXONOMIES as $taxonomy) {
            add_action("{$taxonomy}_add_form_fields", [$this, 'renderAdd']);
            add_action("{$taxonomy}_edit_form_fields", [$this, 'renderEdit'], 10, 2);
            add_action("created_{$taxonomy}", [$this, 'save']);
            add_action("edited_{$taxonomy}", [$this, 'save']);
        }
    }

    public function renderAdd(string $taxonomy): void
    {
        Fields::setContext('term-add');
        Fields::nonce();

        echo '<div class="esp-term-box" dir="rtl">';
        $this->sharedFields($taxonomy, 0);
        if ($taxonomy === 'product_cat') {
            $this->productCatFields(0);
        }
        echo '</div>';
    }

    /**
     * @param string $taxonomy
     */
    public function renderEdit(\WP_Term $term, string $taxonomy): void
    {
        unset($taxonomy);

        Fields::setContext('term-edit');
        Fields::nonce();

        $this->sharedFields($term->taxonomy, $term->term_id);

        if ($term->taxonomy === 'product_cat') {
            $this->productCatFields($term->term_id);
        }
    }

    private function sharedFields(string $taxonomy, int $termId): void
    {
        unset($taxonomy);

        Fields::url(
            'hrefmeta_fa',
            __('آدرس فارسی (fa)', 'erfansanat-pro'),
            $termId ? (string) get_term_meta($termId, 'hrefmeta_fa', true) : '',
            ['help' => __('کلید hrefmeta_fa', 'erfansanat-pro')]
        );
        Fields::url(
            'hrefmeta_en',
            __('آدرس انگلیسی (en)', 'erfansanat-pro'),
            $termId ? (string) get_term_meta($termId, 'hrefmeta_en', true) : '',
            ['help' => __('کلید hrefmeta_en', 'erfansanat-pro')]
        );
        Fields::url(
            'hrefmeta_ar',
            __('آدرس عربی (ar)', 'erfansanat-pro'),
            $termId ? (string) get_term_meta($termId, 'hrefmeta_ar', true) : '',
            ['help' => __('کلید hrefmeta_ar', 'erfansanat-pro')]
        );
        Fields::number(
            'number-viewc',
            __('بازدید کل', 'erfansanat-pro'),
            $termId ? (int) get_term_meta($termId, 'number-viewc', true) : 0,
            ['help' => __('کلید number-viewc', 'erfansanat-pro')]
        );
        Fields::number(
            'number2-viewc',
            __('بازدید یکتا', 'erfansanat-pro'),
            $termId ? (int) get_term_meta($termId, 'number2-viewc', true) : 0,
            ['help' => __('کلید number2-viewc', 'erfansanat-pro')]
        );
    }

    private function productCatFields(int $termId): void
    {
        Fields::media(
            'thumbnail',
            __('تصویر دسته', 'erfansanat-pro'),
            $termId ? get_term_meta($termId, 'thumbnail', true) : 0,
            ['help' => __('شناسه رسانه در term meta با کلید thumbnail.', 'erfansanat-pro')]
        );

        Fields::repeater(
            'faq',
            __('سؤالات متداول دسته', 'erfansanat-pro'),
            $termId ? Meta::getRepeater($termId, 'faq', 'term') : [],
            [
                [
                    'key'   => 'name_question',
                    'label' => __('سؤال', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
                [
                    'key'   => 'answer_question',
                    'label' => __('پاسخ', 'erfansanat-pro'),
                    'type'  => 'textarea',
                ],
            ],
            ['add_label' => __('افزودن سؤال', 'erfansanat-pro')]
        );
    }

    public function save(int $term_id): void
    {
        if (!Meta::canSaveTerm($term_id)) {
            return;
        }

        Meta::saveHreflang($term_id, 'term');
        Meta::saveViews($term_id, 'term');

        $term = get_term($term_id);
        if (!$term instanceof \WP_Term || $term->taxonomy !== 'product_cat') {
            return;
        }

        Meta::saveInt($term_id, 'thumbnail', 'term');
        $thumb = (int) get_term_meta($term_id, 'thumbnail', true);
        if ($thumb > 0) {
            update_term_meta($term_id, 'thumbnail_id', $thumb);
        } else {
            delete_term_meta($term_id, 'thumbnail_id');
        }
        Meta::saveRepeaterFromPost(
            $term_id,
            'faq',
            ['name_question', 'answer_question'],
            ['answer_question' => 'html'],
            'term'
        );
    }
}
