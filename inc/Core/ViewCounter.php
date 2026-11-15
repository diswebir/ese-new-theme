<?php
/**
 * View counters stored in number-viewc / number2-viewc (posts and terms).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Admin\Fields;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class ViewCounter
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
        add_action('template_redirect', [$this, 'maybeIncrement']);
        add_action('add_meta_boxes', [$this, 'registerMetabox']);
        add_action('save_post', [$this, 'savePost'], 30);
    }

    public static function total(int $id, string $type = 'post'): int
    {
        if ($id <= 0) {
            return 0;
        }

        $getter = $type === 'term' ? 'get_term_meta' : 'get_post_meta';

        return (int) $getter($id, 'number-viewc', true);
    }

    public static function unique(int $id, string $type = 'post'): int
    {
        if ($id <= 0) {
            return 0;
        }

        $getter = $type === 'term' ? 'get_term_meta' : 'get_post_meta';

        return (int) $getter($id, 'number2-viewc', true);
    }

    public static function showOnFront(): bool
    {
        if (!Options::bool('views.enable', true)) {
            return false;
        }

        if (Options::bool('views.show_on_front', false)) {
            return true;
        }

        if (is_singular('projects')) {
            return Options::bool('projects.show_views', false);
        }

        if (is_singular('post')) {
            return Options::bool('blog.show_views', false);
        }

        return false;
    }

    public function maybeIncrement(): void
    {
        if (!Options::bool('views.enable', true)) {
            return;
        }

        if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_preview()) {
            return;
        }

        if (!Options::bool('views.count_admins', false) && is_user_logged_in() && current_user_can('manage_options')) {
            return;
        }

        if ($this->isBot()) {
            return;
        }

        if (is_singular(HreflangManager::POST_TYPES)) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $this->bump('post', $post->ID);
            }
            return;
        }

        if (Options::bool('views.count_terms', true) && (is_category() || is_tag() || is_tax(HreflangManager::TAXONOMIES))) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term && in_array($term->taxonomy, HreflangManager::TAXONOMIES, true)) {
                $this->bump('term', $term->term_id);
            }
        }
    }

    private function bump(string $type, int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $cookie = 'esp_vc_' . md5($type . '_' . $id);

        if (!empty($_COOKIE[$cookie])) {
            return;
        }

        $this->setCookie($cookie);

        $getter = $type === 'term' ? 'get_term_meta' : 'get_post_meta';
        $setter = $type === 'term' ? 'update_term_meta' : 'update_post_meta';

        $total  = (int) $getter($id, 'number-viewc', true);
        $unique = (int) $getter($id, 'number2-viewc', true);

        $setter($id, 'number-viewc', $total + 1);
        $setter($id, 'number2-viewc', $unique + 1);
    }

    private function setCookie(string $name): void
    {
        if (headers_sent()) {
            return;
        }

        $hours = max(1, Options::int('views.cookie_hours', 6));

        setcookie($name, '1', [
            'expires'  => time() + ($hours * HOUR_IN_SECONDS),
            'path'     => COOKIEPATH ?: '/',
            'domain'   => COOKIE_DOMAIN ?: '',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $_COOKIE[$name] = '1';
    }

    private function isBot(): bool
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '') {
            return true;
        }

        return (bool) preg_match(
            '/bot|crawl|slurp|spider|mediapartners|facebookexternalhit|preview|lighthouse|headless/i',
            $ua
        );
    }

    public function registerMetabox(): void
    {
        foreach (HreflangManager::POST_TYPES as $type) {
            add_meta_box(
                'esp_view_counter',
                __('آمار بازدید', 'erfansanat-pro'),
                [$this, 'renderMetabox'],
                $type,
                'side',
                'low'
            );
        }
    }

    public function renderMetabox(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();
        echo '<div class="esp-metabox esp-metabox--compact" dir="rtl">';
        Fields::number(
            'number-viewc',
            __('بازدید کل (number-viewc)', 'erfansanat-pro'),
            (int) get_post_meta($post->ID, 'number-viewc', true)
        );
        Fields::number(
            'number2-viewc',
            __('بازدید یکتا (number2-viewc)', 'erfansanat-pro'),
            (int) get_post_meta($post->ID, 'number2-viewc', true)
        );
        echo '</div>';
    }

    public function savePost(int $post_id, ?\WP_Post $post = null): void
    {
        unset($post);

        if (!Meta::canSavePost($post_id)) {
            return;
        }

        $type = get_post_type($post_id);
        if (!in_array($type, HreflangManager::POST_TYPES, true)) {
            return;
        }

        Meta::saveViews($post_id, 'post');
    }
}
