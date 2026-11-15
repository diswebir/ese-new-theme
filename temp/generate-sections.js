const fs = require('fs');
const path = require('path');

const content = fs.readFileSync('static-mirror/index.html', 'utf8');

// Section mapping:
const sectionNames = [
    'section-hero',
    'section-projects-filter',
    'section-projects-grid',
    'section-about-intro',
    'section-features',
    'section-timeline',
    'section-products-featured',
    'section-products-catalog',
    'section-services',
    'section-standards',
    'section-warranty-support',
    'section-clients',
    'section-blog-preview',
    'section-contact-cta',
    'section-branches-info',
];

const headerEnd = content.indexOf('</aside></div>') + 14;
const footerStart = content.indexOf('<footer');
const bodyContent = content.substring(headerEnd, footerStart);

const sectionRegex = /<section[\s\S]*?<\/section>/g;
let rawSections = [];
let match;
while ((match = sectionRegex.exec(bodyContent)) !== null) {
    rawSections.push(match[0]);
}

console.log(`Extracted ${rawSections.length} sections from index.html.`);

const targetDir = path.join(__dirname, '..', 'template-parts', 'home');
if (!fs.existsSync(targetDir)) {
    fs.mkdirSync(targetDir, { recursive: true });
}

function processHtml(html, name) {
    // Replace images/ with es_asset
    html = html.replace(/src="images\/([^"]+)"/g, 'src="<?php echo esc_url(es_asset(\'images/$1\')); ?>"');

    // Replace links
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

    // Category, Project Type, City, Services, Product, Projects detail links
    html = html.replace(/href="product_cat\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/product_cat/$1/\')); ?>"');
    html = html.replace(/href="project_type\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/project_type/$1/\')); ?>"');
    html = html.replace(/href="city\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/city/$1/\')); ?>"');
    html = html.replace(/href="services\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/services/$1/\')); ?>"');
    html = html.replace(/href="product\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/product/$1/\')); ?>"');
    html = html.replace(/href="projects\/([^"]+)\.html"/g, 'href="<?php echo esc_url(home_url(\'/projects/$1/\')); ?>"');

    const phpHeader = `<?php
/**
 * Home Section: ${name}
 *
 * @package ErfanSanat\\Theme
 */

defined('ABSPATH') || exit;
?>
`;
    return phpHeader + html;
}

rawSections.forEach((secHtml, idx) => {
    const name = sectionNames[idx];
    if (!name) return;
    const finalPhp = processHtml(secHtml, name);
    fs.writeFileSync(path.join(targetDir, `${name}.php`), finalPhp, 'utf8');
    console.log(`Generated template-parts/home/${name}.php (${finalPhp.length} bytes)`);
});

// Create front-page.php
const frontPageContent = `<?php
/**
 * Front Page Template with Dynamic SectionManager.
 *
 * @package ErfanSanat\\Theme
 */

defined('ABSPATH') || exit;

get_header();

\\ErfanSanat\\Theme\\Admin\\SectionManager::renderAllActive('home');

get_footer();
`;

fs.writeFileSync(path.join(__dirname, '..', 'front-page.php'), frontPageContent, 'utf8');
console.log('Generated front-page.php!');
