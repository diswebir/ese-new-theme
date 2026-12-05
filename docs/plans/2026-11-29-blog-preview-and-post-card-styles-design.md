# Design Spec: Configurable Homepage Blog Preview & Multi-Style Blog Post Cards

Date: 2026-11-29

## Overview
1. **Homepage `#blog-preview` (`template-parts/home/section-blog-preview.php`)**:
   - Configurable post count (`blog_count`: 1..12, default 4).
   - Selectable layout mode (`home_blog_layout`): `grid`, `carousel`, `masonry`, `magazine`.
   - Selectable desktop columns (`home_blog_columns`): `2`, `3`, `4`.
   - Sort order (`home_blog_orderby`): `date`, `modified`, `comment_count`, `rand`.
   - Category filter (`home_blog_category`): all or specific category ID.
   - Carousel autoplay (`home_blog_carousel_autoplay`): toggle.
   - Archive CTA button (`blog_btn_enabled`, `blog_btn_text`, `blog_btn_url`).
   - Per-section card style (`home_blog_card_style`, inherits from `post_card_style`).

2. **7-Style Blog Post Card (`template-parts/cards/card-post.php`)**:
   - Preserves existing `classic` style (`.card-light`) as default for backward compatibility.
   - Adds the 6 unified theme card styles (`card-1`, `card-2`, `card-3`, `card-6`, `card-9`, `card-10`) using `.ese-card--*` classes.
   - Supports metadata visibility toggles: `post_card_show_category`, `post_card_show_date`, `post_card_show_read_time`, `post_card_show_excerpt`, `post_card_show_author`.

3. **5 Independent Card Style Contexts (with `inherit` fallback via `es_resolve_card_style`)**:
   - Global default: `post_card_style` (default `classic`)
   - Homepage `#blog-preview`: `home_blog_card_style`
   - Blog Archive & Category Archive: `blog_archive_card_style` (+ `blog_archive_layout`, `blog_archive_columns`)
   - Single Post Related Posts: `single_related_post_card_style`
   - General Archive & Search: `archive_search_post_card_style`

4. **Templates & Assets**:
   - Wired across `section-blog-preview.php`, `home.php`, `category.php`, `single.php`, `archive.php`, `search.php`, `index.php`.
   - `AssetManager.php` enqueues `woocommerce-custom.css` on `is_singular('post')` as well.
   - Layout CSS in `assets/css/woocommerce-custom.css` and carousel JS (`initBlogCarousels`) in `assets/js/main.js`.
