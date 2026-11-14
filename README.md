# ErfanSanat Pro

A classic PHP theme for ErfanSanat Isfahan, built for a Persian RTL industrial-lighting catalogue and WooCommerce storefront.

## Requirements

- WordPress 7.1.2 or newer
- PHP 8.4 or newer
- WooCommerce for product pages, product metadata, and shop sections
- Node.js and npm only when rebuilding front-end assets

The theme uses the classic WordPress template hierarchy and PHP classes under `inc/`. It does not use Full Site Editing, `theme.json`, jQuery, or dependencies on Elementor Pro, JetEngine, JetSmartFilters, JetSearch, JetTabs, Variation Swatches, or WPC Product Quantity.

## Front-end assets

Compiled CSS, Swiper, and the Vazirmatn font are served from local theme files. To rebuild them after changing Tailwind styles or updating a pinned npm dependency:

```sh
npm ci
npm run build
```

The build writes `assets/css/app.css`, copies the local Swiper distribution to `assets/vendor/swiper/`, and copies the required Vazirmatn subsets to `assets/fonts/`. The source stylesheet is `assets/css/tailwind.css`; theme JavaScript is vanilla ES6+ in `assets/js/app.js`.

## Theme locations

- `front-page.php` — Persian homepage, project-type links, project and WooCommerce product sliders, and the project workflow.
- `archive-projects.php` — projects archive with native `project_type` and `city` filters and pagination.
- `single-projects.php` — project details, legacy image gallery, and linked WooCommerce products.
- `woocommerce/single-product.php` — classic WooCommerce wrapper; native WooCommerce hooks remain enabled. `inc/WooCommerce/ProductDetails.php` presents the existing product metadata, legacy galleries, linked projects, usage types, and product/category FAQs.

Navigation locations are **Primary**, **Footer**, **Main Mega Menu**, **Mobile Menu**, and **Landing**. The header prefers the Primary location and falls back to the legacy Main Mega Menu or Mobile Menu locations.

The exact legacy post, term, and repeater metadata keys are documented in [`rules.md`](rules.md) and are preserved by the native editor fields.
