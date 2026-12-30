<?php
/**
 * Attachment pages are thin duplicates of their image: send them (301) to the post
 * the file belongs to, or to the file itself when it has no parent.
 *
 * @package ErfanSanat\Theme\SEO
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class AttachmentRedirects {

    public static function init(): void {
        add_action('template_redirect', [new self(), 'maybeRedirect'], 1);
    }

    /**
     * Where an attachment page should go: its published parent's permalink, else the file URL.
     * #43: a draft/private/trashed parent would send visitors to a 404 or login page.
     */
    public static function targetFor(\WP_Post $attachment): string {
        $parentId = (int) ($attachment->post_parent ?? 0);
        if ($parentId > 0 && get_post_status($parentId) === 'publish') {
            $parentUrl = (string) get_permalink($parentId);
            if ($parentUrl !== '') {
                return $parentUrl;
            }
        }
        return (string) wp_get_attachment_url((int) $attachment->ID);
    }

    public function maybeRedirect(): void {
        if (!is_attachment() || !(bool) apply_filters('erfansanat_redirect_attachment_pages', true)) {
            return;
        }
        $attachment = get_queried_object();
        if (!$attachment instanceof \WP_Post) {
            return;
        }
        $target = self::targetFor($attachment);
        if ($target !== '') {
            wp_safe_redirect($target, 301);
            exit;
        }
    }
}
