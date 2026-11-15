const fs = require('fs');
const path = require('path');

let html = fs.readFileSync('temp/extracted-header.html', 'utf8');

// Replace relative HTML links with WordPress URLs
html = html.replace(/href="index\.html"/g, 'href="<?php echo esc_url(home_url(\'/\')); ?>"');
html = html.replace(/href="shop\.html\?purchasable=true"/g, 'href="<?php echo esc_url(add_query_arg(\'purchasable\', \'true\', function_exists(\'wc_get_page_permalink\') ? wc_get_page_permalink(\'shop\') : home_url(\'/shop/\'))); ?>"');
html = html.replace(/href="shop\.html"/g, 'href="<?php echo esc_url(function_exists(\'wc_get_page_permalink\') ? wc_get_page_permalink(\'shop\') : home_url(\'/shop/\')); ?>"');
html = html.replace(/href="projects\.html"/g, 'href="<?php echo esc_url(get_post_type_archive_link(\'projects\') ?: home_url(\'/projects/\')); ?>"');
html = html.replace(/href="blog\.html"/g, 'href="<?php echo esc_url(get_permalink(get_option(\'page_for_posts\')) ?: home_url(\'/blog/\')); ?>"');
html = html.replace(/href="about\.html"/g, 'href="<?php echo esc_url(home_url(\'/about/\')); ?>"');
html = html.replace(/href="contact\.html"/g, 'href="<?php echo esc_url(home_url(\'/contact/\')); ?>"');
html = html.replace(/href="faq\.html"/g, 'href="<?php echo esc_url(home_url(\'/faq/\')); ?>"');
html = html.replace(/href="licenses-and-honors\.html"/g, 'href="<?php echo esc_url(home_url(\'/licenses-and-honors/\')); ?>"');
html = html.replace(/href="recruitment\.html"/g, 'href="<?php echo esc_url(home_url(\'/recruitment/\')); ?>"');
html = html.replace(/href="refund_returns\.html"/g, 'href="<?php echo esc_url(home_url(\'/refund_returns/\')); ?>"');
html = html.replace(/href="my-account\.html"/g, 'href="<?php echo esc_url(function_exists(\'wc_get_page_permalink\') ? wc_get_page_permalink(\'myaccount\') : home_url(\'/my-account/\')); ?>"');

// Replace product_cat, project_type, city, services, product, projects links
html = html.replace(/href="product_cat\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/product_cat/$1/\')); ?>"');
html = html.replace(/href="project_type\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/project_type/$1/\')); ?>"');
html = html.replace(/href="city\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/city/$1/\')); ?>"');
html = html.replace(/href="services\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/services/$1/\')); ?>"');
html = html.replace(/href="product\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/product/$1/\')); ?>"');
html = html.replace(/href="projects\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/projects/$1/\')); ?>"');

// Replace images/ with es_asset
html = html.replace(/src="images\/([^"]+)"/g, 'src="<?php echo esc_url(es_asset(\'images/$1\')); ?>"');

// Replace cart badge
html = html.replace(/<span data-header-cart-badge="true" class="([^"]+)">3<\/span>/g, '<span data-header-cart-badge="true" class="$1"><?php echo (int) $cartCount; ?></span>');

const targetDir = path.join(__dirname, '..', 'template-parts', 'header');
if (!fs.existsSync(targetDir)) {
    fs.mkdirSync(targetDir, { recursive: true });
}

const phpHeader = `<?php
/**
 * Site Header and Navigation Template Part.
 *
 * @package ErfanSanat\\Theme
 */

defined('ABSPATH') || exit;

$cartCount = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
?>
`;

fs.writeFileSync(path.join(targetDir, 'site-header.php'), phpHeader + html, 'utf8');
console.log('Successfully written template-parts/header/site-header.php!');
