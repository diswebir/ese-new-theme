<?php
/**
 * Shop + product taxonomy — mirror catalog / category skins.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Ux::useLiveShop()) {
    ErfanSanatPro\Core\Ux::printShopArchive();
} elseif (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
    if (!ErfanSanatPro\Core\Storefront::printCurrent()) {
        ErfanSanatPro\Core\Ux::printShopArchive();
    }
} elseif (!ErfanSanatPro\Core\Storefront::printCurrent()) {
    if (!ErfanSanatPro\Core\Storefront::printMain('shop')) {
        ErfanSanatPro\Core\Ux::printShopArchive();
    }
}

get_footer();
