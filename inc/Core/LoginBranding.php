<?php
/**
 * wp-login.php branding from theme options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class LoginBranding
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
        add_action('login_enqueue_scripts', [$this, 'styles']);
        add_filter('login_headerurl', [$this, 'headerUrl']);
        add_filter('login_headertext', [$this, 'headerText']);
        add_filter('wp_mail_from', [$this, 'mailFrom']);
        add_filter('wp_mail_from_name', [$this, 'mailFromName']);
    }

    public function styles(): void
    {
        $logoId = Options::int('login.logo', 0);
        $bgId   = Options::int('login.bg', 0);
        $logo   = $logoId > 0 ? wp_get_attachment_image_url($logoId, 'full') : '';
        $bg     = $bgId > 0 ? wp_get_attachment_image_url($bgId, 'full') : '';

        echo '<style id="esp-login-brand">';
        echo 'body.login{font-family:"Vazirmatn",Tahoma,sans-serif;background:#f6f8f7;}';
        if (is_string($bg) && $bg !== '') {
            echo 'body.login{background-image:url(' . esc_url($bg) . ');background-size:cover;background-position:center;}';
        }
        if (is_string($logo) && $logo !== '') {
            echo '.login h1 a{background-image:url(' . esc_url($logo) . ')!important;background-size:contain!important;width:220px;height:84px;}';
        }
        echo '.wp-core-ui .button-primary{background:#007d2d;border-color:#007d2d;}';
        echo '</style>';
    }

    public function headerUrl(string $url): string
    {
        unset($url);

        return home_url('/');
    }

    public function headerText(string $text): string
    {
        unset($text);
        $name = Options::string('brand.site_name_fa');

        return $name !== '' ? $name : get_bloginfo('name');
    }

    public function mailFrom(string $from): string
    {
        $email = sanitize_email(Options::string('mail.from_email'));

        return $email !== '' && is_email($email) ? $email : $from;
    }

    public function mailFromName(string $name): string
    {
        $custom = Options::string('mail.from_name');

        return $custom !== '' ? $custom : $name;
    }
}
