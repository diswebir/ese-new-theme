const fs = require('fs');
const files = [
    'section-hero.php',
    'section-projects-filter.php',
    'section-projects-grid.php',
    'section-about-intro.php',
    'section-features.php',
    'section-timeline.php',
    'section-products-featured.php',
    'section-products-catalog.php',
    'section-services.php',
    'section-standards.php',
    'section-warranty-support.php',
    'section-clients.php',
    'section-blog-preview.php',
    'section-contact-cta.php',
    'section-branches-info.php'
];

files.forEach(file => {
    const p = 'template-parts/home/' + file;
    if (!fs.existsSync(p)) return;
    const content = fs.readFileSync(p, 'utf8');
    console.log(`\n================= ${file} (${content.length} bytes) =================`);
    // print first 500 chars after php header
    const clean = content.replace(/<\?php[\s\S]*?\?>/g, '').trim();
    console.log(clean.substring(0, 400));
});
