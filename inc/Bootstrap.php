<?php
/**
 * Theme service bootstrap.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro;

use ErfanSanatPro\Admin\AjaxSearch;
use ErfanSanatPro\Admin\ContentImport;
use ErfanSanatPro\Admin\Panel;
use ErfanSanatPro\Core\Appearance;
use ErfanSanatPro\Core\Assets;
use ErfanSanatPro\Core\CustomCodes;
use ErfanSanatPro\Core\Front;
use ErfanSanatPro\Core\HreflangManager;
use ErfanSanatPro\Core\LiveSearch;
use ErfanSanatPro\Core\LoginBranding;
use ErfanSanatPro\Core\Optimizer;
use ErfanSanatPro\Core\Security;
use ErfanSanatPro\Core\Seo;
use ErfanSanatPro\Core\Setup;
use ErfanSanatPro\Core\Ux;
use ErfanSanatPro\Core\ViewCounter;
use ErfanSanatPro\CPT\MetaRegistry;
use ErfanSanatPro\CPT\ProductMetaBoxes;
use ErfanSanatPro\CPT\ProjectMetaBoxes;
use ErfanSanatPro\CPT\ProjectsCPT;
use ErfanSanatPro\CPT\TermMetaBoxes;
use ErfanSanatPro\WooCommerce\AccountUi;
use ErfanSanatPro\WooCommerce\Commerce;
use ErfanSanatPro\WooCommerce\ProductDisplay;
use ErfanSanatPro\WooCommerce\ShopSettings;
use ErfanSanatPro\WooCommerce\Swatches;

defined('ABSPATH') || exit;

final class Bootstrap
{
    public static function init(): void
    {
        Setup::instance()->hooks();
        Assets::instance()->hooks();
        Appearance::instance()->hooks();
        Front::instance()->hooks();
        Ux::instance()->hooks();
        Seo::instance()->hooks();
        LiveSearch::instance()->hooks();
        Optimizer::instance()->hooks();
        HreflangManager::instance()->hooks();
        ViewCounter::instance()->hooks();
        CustomCodes::instance()->hooks();
        Security::instance()->hooks();
        LoginBranding::instance()->hooks();
        ProjectsCPT::instance()->hooks();
        MetaRegistry::instance()->hooks();
        ProjectMetaBoxes::instance()->hooks();
        ProductMetaBoxes::instance()->hooks();
        TermMetaBoxes::instance()->hooks();
        AjaxSearch::instance()->hooks();
        Panel::instance()->hooks();
        ContentImport::instance()->hooks();
        ShopSettings::instance()->hooks();
        Commerce::instance()->hooks();
        AccountUi::instance()->hooks();
        ProductDisplay::instance()->hooks();
        Swatches::instance()->hooks();
    }
}
