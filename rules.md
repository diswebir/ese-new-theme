# erfansanat-pro — Architectural Rules

Custom WordPress theme for **عرفان صنعت اصفهان** ([erfansanat.com](http://erfansanat.com)).

- WordPress: **7.1.2**
- PHP: **8.4**
- Theme slug: `erfansanat-pro`

These rules are mandatory. Do not violate them.

---

## 1. Classic PHP Theme Only (NO Block Theme / NO FSE)

- Never create `theme.json`.
- Never create block templates or `templates/*.html`.
- Use the classic PHP template hierarchy:
  - `header.php`
  - `footer.php`
  - `front-page.php`
  - `single-projects.php`
  - `woocommerce/single-product.php`
  - and other classic templates as needed
- PHP in `inc/` must be OOP, PSR-4 style classes.

---

## 2. Zero Plugin Bloat

This theme natively replaces (do not depend on these plugins):

- Elementor Pro
- JetEngine
- JetSmartFilters
- JetSearch
- JetTabs
- Variation Swatches
- WPC Product Quantity
- Custom hreflang plugins

---

## 3. Database 100% Backward Compatibility

Use the **exact** existing CPT slugs, taxonomy slugs, and `wp_postmeta` / `wp_termmeta` keys from the site blueprint so **zero data is lost** when plugins are deactivated.

### CPT

| CPT        | Rewrite    | Archive |
| ---------- | ---------- | ------- |
| `projects` | `projects` | `true`  |

### Taxonomies for `projects`

| Taxonomy       | Hierarchical |
| -------------- | ------------ |
| `project_type` | yes          |
| `city`         | yes          |

### Project Meta Keys

| Key                 | Notes                                      |
| ------------------- | ------------------------------------------ |
| `second-image`      |                                            |
| `three-image`       |                                            |
| `foure-image`       | Exact spelling (`foure`, not `four`)       |
| `five-image`        |                                            |
| `six-image`         |                                            |
| `finish-pro-time`   |                                            |
| `mortabet_mahsole_2`| Array of related WooCommerce product IDs   |

### Product Meta Keys

| Key                    | Notes                                              |
| ---------------------- | -------------------------------------------------- |
| `gs1_id`               |                                                    |
| `national_code`        |                                                    |
| `hs_id`                |                                                    |
| `isic_id`              |                                                    |
| `cpc_id`               |                                                    |
| `product_id`           |                                                    |
| `zireonvan`            |                                                    |
| `english_titl`         | Exact spelling (`titl`, not `title`)               |
| `before-sale-c`        |                                                    |
| `true_sale`            | `'true'` or `'false'`                              |
| `product-catalog-file` | URL                                                |
| `galerry_produ`        | Comma-separated attachment IDs                     |
| `project-ids`          | Array of related `projects` IDs                    |
| `usage_countr`         | Array of `project_type` term IDs                   |

### Product Repeater Meta Keys

Stored as associative arrays `item-0`, `item-1`, etc. (JetEngine-compatible format).

| Repeater                 | Subfields                                      |
| ------------------------ | ---------------------------------------------- |
| `product-feature`        | `add-new-feature`                              |
| `product-feature2_copy`  | `add-new-feature`, `vaule_of_variable`         |
| `usage_product`          | `add-new-usage`                                |
| `faq`                    | `name_question`, `answer_question`             |

### Taxonomy `product_cat` Term Meta Keys

| Key         | Notes                                                          |
| ----------- | -------------------------------------------------------------- |
| `thumbnail` | Media ID                                                       |
| `faq`       | Repeater with `name_question`, `answer_question`               |

### Shared Meta Keys

Apply to Posts, Pages, Products, Projects, **and** Taxonomies:

| Key             | Notes                    |
| --------------- | ------------------------ |
| `hrefmeta_en`   | Hreflang EN              |
| `hrefmeta_ar`   | Hreflang AR              |
| `hrefmeta_fa`   | Hreflang FA              |
| `number2-viewc` | View counter             |
| `number-viewc`  | View counter             |

---

## 4. Frontend Stack

- RTL Persian layout
- Tailwind CSS
- Vanilla ES6+ JS — **zero jQuery** in custom scripts
- Swiper.js for sliders
- Luxury industrial / corporate lighting B2B & B2C UI/UX

---

## 5. No Placeholders

Always write complete, production-ready, sanitized, and escaped code.

- Sanitize all input.
- Escape all output.
- No dummy/lorem/TODO stubs in shipping code.
- No incomplete templates.

---

## Implementation Notes

- Theme directory: classic WordPress theme structure.
- Business logic: OOP PSR-4 classes under `inc/`.
- WooCommerce templates live under `woocommerce/` and must use existing product meta keys.
- Project templates (`archive-projects.php`, `single-projects.php`, taxonomy templates) must use existing CPT/taxonomy/meta keys.
- Repeaters must read/write JetEngine `item-N` associative array format.
- Misspelled keys (`foure-image`, `english_titl`, `galerry_produ`, `vaule_of_variable`, `usage_countr`, `mortabet_mahsole_2`) are **intentional** and must never be “fixed”.
