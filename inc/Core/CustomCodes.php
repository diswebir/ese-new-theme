<?php
/**
 * GTM and custom head/body/footer snippets from the theme panel.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class CustomCodes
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
        add_action('wp_head', [$this, 'printHead'], 1);
        add_action('wp_body_open', [$this, 'printBody'], 1);
        add_action('wp_footer', [$this, 'printFooter'], 99);
    }

    public function printHead(): void
    {
        $gtm = $this->gtmId();
        if ($gtm !== '') {
            echo "<!-- Google Tag Manager -->\n";
            echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':";
            echo "new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],";
            echo "j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=";
            echo "'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);";
            echo "})(window,document,'script','dataLayer','" . esc_js($gtm) . "');</script>\n";
            echo "<!-- End Google Tag Manager -->\n";
        }

        $this->echoSnippet(Options::string('scripts.head'));
    }

    public function printBody(): void
    {
        $gtm = $this->gtmId();
        if ($gtm !== '') {
            echo '<!-- Google Tag Manager (noscript) -->';
            echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr($gtm) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
            echo '<!-- End Google Tag Manager (noscript) -->';
        }

        $this->echoSnippet(Options::string('scripts.body'));
    }

    public function printFooter(): void
    {
        $this->echoSnippet(Options::string('scripts.footer'));
    }

    private function gtmId(): string
    {
        $id = strtoupper(trim(Options::string('scripts.gtm_id')));
        if ($id === '' || !preg_match('/^GTM-[A-Z0-9]+$/', $id)) {
            return '';
        }

        return $id;
    }

    private function echoSnippet(string $code): void
    {
        $code = trim($code);
        if ($code === '') {
            return;
        }

        // Intentionally unescaped: capability-restricted custom HTML/JS from the theme panel.
        echo $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
