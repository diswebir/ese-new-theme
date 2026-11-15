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

        $this->printGa4();
        $this->printMetaPixel();
        $this->printClarity();
        $this->printHotjar();
        $this->printCustomCss();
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

    private function printCustomCss(): void
    {
        $css = trim(Options::string('scripts.custom_css'));
        if ($css === '') {
            return;
        }

        echo '<style id="esp-custom-css">' . wp_strip_all_tags($css) . "</style>\n";
    }

    private function printGa4(): void
    {
        $id = strtoupper(trim(Options::string('scripts.ga4_id')));
        if ($id === '' || !preg_match('/^G-[A-Z0-9]+$/', $id)) {
            return;
        }

        echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr($id) . '"></script>' . "\n";
        echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js($id) . "');</script>\n";
    }

    private function printMetaPixel(): void
    {
        $id = preg_replace('/\D+/', '', Options::string('scripts.meta_pixel')) ?: '';
        if ($id === '') {
            return;
        }

        echo "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . esc_js($id) . "');fbq('track','PageView');</script>\n";
    }

    private function printClarity(): void
    {
        $id = preg_replace('/[^A-Za-z0-9]/', '', Options::string('scripts.clarity_id')) ?: '';
        if ($id === '') {
            return;
        }

        echo "<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,'clarity','script','" . esc_js($id) . "');</script>\n";
    }

    private function printHotjar(): void
    {
        $id = preg_replace('/\D+/', '', Options::string('scripts.hotjar_id')) ?: '';
        if ($id === '') {
            return;
        }

        echo "<script>(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:" . esc_js($id) . ",hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r)})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');</script>\n";
    }
}
