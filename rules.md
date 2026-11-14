# `erfansanat-pro` Theme Rules

You are a Principal WordPress Architect and Senior Full-Stack PHP Engineer building the custom theme `erfansanat-pro` for **عرفان صنعت اصفهان** ([erfansanat.com](http://erfansanat.com)), running on WordPress 7.1.2 and PHP 8.4.

## Strict architectural constraints

### 1. Classic PHP theme only

- Build a 100% classic PHP theme. Do not create a block theme or use Full Site Editing (FSE).
- Never create `theme.json`, block templates, or files under `templates/*.html`.
- Use the classic PHP template hierarchy, including files such as `header.php`, `footer.php`, `front-page.php`, `single-projects.php`, and `woocommerce/single-product.php`.
- Use object-oriented, PSR-4-style PHP classes in `inc/`.

### 2. Zero plugin bloat

The theme replaces Elementor Pro, JetEngine, JetSmartFilters, JetSearch, JetTabs, Variation Swatches, WPC Product Quantity, and custom hreflang plugins natively. Do not add dependencies on those plugins for the theme's functionality.

### 3. Database compatibility

Preserve 100% backward compatibility with the existing database. Use the exact CPT slugs, taxonomy slugs, and `wp_postmeta` / `wp_termmeta` keys below so no data is lost when plugins are deactivated.

#### Custom post type and taxonomies

- CPT: `projects`
  - Rewrite slug: `projects`
  - Archive: enabled
- Taxonomies for `projects`:
  - `project_type` (hierarchical)
  - `city` (hierarchical)

#### Project meta keys

- `second-image`
- `three-image`
- `foure-image` (exact spelling)
- `five-image`
- `six-image`
- `finish-pro-time`
- `mortabet_mahsole_2` (array of related WooCommerce product IDs)

#### Product meta keys

- `gs1_id`
- `national_code`
- `hs_id`
- `isic_id`
- `cpc_id`
- `product_id`
- `zireonvan`
- `english_titl`
- `before-sale-c`
- `true_sale` (`true` or `false`)
- `product-catalog-file` (URL)
- `galerry_produ` (comma-separated attachment IDs)
- `project-ids` (array of related `projects` IDs)
- `usage_countr` (array of `project_type` term IDs)

#### Product repeater meta keys

Store these as associative arrays with `item-0`, `item-1`, etc., compatible with JetEngine format:

- `product-feature`
  - Subfield: `add-new-feature`
- `product-feature2_copy`
  - Subfields: `add-new-feature`, `vaule_of_variable`
- `usage_product`
  - Subfield: `add-new-usage`
- `faq`
  - Subfields: `name_question`, `answer_question`

#### `product_cat` term meta keys

- `thumbnail` (media ID)
- `faq` (repeater with `name_question`, `answer_question`)

#### Shared meta keys

For posts, pages, products, projects, and taxonomies:

- `hrefmeta_en`
- `hrefmeta_ar`
- `hrefmeta_fa`
- View counters: `number2-viewc` and `number-viewc`

### 4. Frontend stack and design

- RTL Persian layout.
- Tailwind CSS.
- Vanilla ES6+ JavaScript; no jQuery dependency in custom scripts.
- Swiper.js for sliders.
- Luxury industrial/corporate lighting B2B and B2C UI/UX.

### 5. Production readiness

- Do not use placeholders.
- Write complete, production-ready code.
- Sanitize input and escape output appropriately.
