<?php
/**
 * Per-post SEO controls with a live Google snippet preview.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types that get the SEO box.
 *
 * @return array
 */
function sanirma_seo_post_types() {
        /*
         * Phase E (v6.0.0): WooCommerce 'product' replaces the retired
         * sanirma_product CPT — the SEO box now ships on every content type.
         */
        return array( 'post', 'page', 'product', 'sanirma_package', 'sanirma_project', 'sanirma_service' );
}

/**
 * Register the meta box.
 *
 * @return void
 */
function sanirma_seo_add_meta_box() {
        if ( sanirma_seo_plugin_active() ) {
                return;
        }
        foreach ( sanirma_seo_post_types() as $type ) {
                add_meta_box( 'sanirma_seo_box', 'سئو و اشتراک‌گذاری — سانیرما', 'sanirma_seo_meta_box', $type, 'normal', 'high' );
        }
}
add_action( 'add_meta_boxes', 'sanirma_seo_add_meta_box' );

/**
 * Render the SEO meta box.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function sanirma_seo_meta_box( $post ) {
        wp_nonce_field( 'sanirma_seo_meta', 'sanirma_seo_nonce' );

        $title     = get_post_meta( $post->ID, '_sanirma_seo_title', true );
        $desc      = get_post_meta( $post->ID, '_sanirma_seo_desc', true );
        $keyword   = get_post_meta( $post->ID, '_sanirma_seo_keyword', true );
        $canonical = get_post_meta( $post->ID, '_sanirma_seo_canonical', true );
        $og_image  = get_post_meta( $post->ID, '_sanirma_seo_og_image', true );
        $noindex   = get_post_meta( $post->ID, '_sanirma_seo_noindex', true );
        $nofollow  = get_post_meta( $post->ID, '_sanirma_seo_nofollow', true );

        $fallback_title = get_the_title( $post );
        $fallback_desc  = wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 30 );
        ?>
        <div class="snr-seo" data-permalink="<?php echo esc_attr( get_permalink( $post ) ); ?>">

                <div class="snr-seo__preview">
                        <span class="snr-seo__url"><?php echo esc_html( urldecode( get_permalink( $post ) ) ); ?></span>
                        <span class="snr-seo__title" data-fallback="<?php echo esc_attr( $fallback_title ); ?>"><?php echo esc_html( $title ? $title : $fallback_title ); ?></span>
                        <span class="snr-seo__desc" data-fallback="<?php echo esc_attr( $fallback_desc ); ?>"><?php echo esc_html( $desc ? $desc : $fallback_desc ); ?></span>
                </div>

                <div class="snr-seo__grid">
                        <p class="snr-seo__field">
                                <label for="sanirma_seo_title">عنوان سئو</label>
                                <input type="text" id="sanirma_seo_title" name="sanirma_seo_title" value="<?php echo esc_attr( $title ); ?>"
                                        placeholder="<?php echo esc_attr( $fallback_title ); ?>" maxlength="120" data-counter="60" />
                                <span class="snr-seo__hint"><b class="snr-seo__count">0</b> / حدود ۶۰ کاراکتر — خالی بماند از عنوان مطلب استفاده می‌شود.</span>
                        </p>

                        <p class="snr-seo__field">
                                <label for="sanirma_seo_keyword">کلیدواژه اصلی</label>
                                <input type="text" id="sanirma_seo_keyword" name="sanirma_seo_keyword" value="<?php echo esc_attr( $keyword ); ?>" placeholder="مثلاً: نیروگاه خورشیدی صنعتی" />
                                <span class="snr-seo__hint">برای تحلیل خودکار محتوا استفاده می‌شود.</span>
                        </p>

                        <p class="snr-seo__field snr-seo__field--wide">
                                <label for="sanirma_seo_desc">توضیحات متا</label>
                                <textarea id="sanirma_seo_desc" name="sanirma_seo_desc" rows="3" maxlength="320"
                                        placeholder="<?php echo esc_attr( $fallback_desc ); ?>" data-counter="155"><?php echo esc_textarea( $desc ); ?></textarea>
                                <span class="snr-seo__hint"><b class="snr-seo__count">0</b> / حدود ۱۵۵ کاراکتر</span>
                        </p>

                        <p class="snr-seo__field">
                                <label for="sanirma_seo_canonical">آدرس متعارف (Canonical)</label>
                                <input type="url" id="sanirma_seo_canonical" name="sanirma_seo_canonical" value="<?php echo esc_attr( $canonical ); ?>" placeholder="اختیاری" dir="ltr" />
                        </p>

                        <p class="snr-seo__field">
                                <label for="sanirma_seo_og_image">تصویر اشتراک‌گذاری</label>
                                <span class="snr-image" data-target="sanirma_seo_og_image">
                                        <input type="text" id="sanirma_seo_og_image" name="sanirma_seo_og_image" value="<?php echo esc_attr( $og_image ); ?>" placeholder="خالی = تصویر شاخص" />
                                        <button type="button" class="snr-btn snr-btn--ghost snr-image__pick">انتخاب</button>
                                        <button type="button" class="snr-btn snr-btn--ghost snr-image__clear" aria-label="حذف تصویر">&#10005;</button>
                                </span>
                        </p>

                        <p class="snr-seo__field snr-seo__field--wide snr-seo__checks">
                                <label><input type="checkbox" name="sanirma_seo_noindex" value="1" <?php checked( $noindex, '1' ); ?> /> این صفحه در نتایج گوگل نمایش داده نشود (noindex)</label>
                                <label><input type="checkbox" name="sanirma_seo_nofollow" value="1" <?php checked( $nofollow, '1' ); ?> /> لینک‌های این صفحه دنبال نشوند (nofollow)</label>
                        </p>
                </div>

                <div class="snr-seo__analysis">
                        <h4>تحلیل سریع</h4>
                        <ul class="snr-seo__list"></ul>
                </div>
        </div>
        <?php
}

/**
 * Save the SEO meta box.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function sanirma_seo_save_meta( $post_id ) {
        if ( ! isset( $_POST['sanirma_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sanirma_seo_nonce'] ) ), 'sanirma_seo_meta' ) ) {
                return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
        }

        $fields = array(
                'title'     => 'text',
                'desc'      => 'textarea',
                'keyword'   => 'text',
                'canonical' => 'url',
                'og_image'  => 'url',
        );
        foreach ( $fields as $key => $type ) {
                $name = 'sanirma_seo_' . $key;
                if ( ! isset( $_POST[ $name ] ) ) {
                        continue;
                }
                $raw = wp_unslash( $_POST[ $name ] ); // phpcs:ignore
                switch ( $type ) {
                        case 'textarea':
                                $value = sanitize_textarea_field( $raw );
                                break;
                        case 'url':
                                $value = esc_url_raw( trim( $raw ) );
                                break;
                        default:
                                $value = sanitize_text_field( $raw );
                }
                update_post_meta( $post_id, '_sanirma_seo_' . $key, $value );
        }

        foreach ( array( 'noindex', 'nofollow' ) as $flag ) {
                update_post_meta( $post_id, '_sanirma_seo_' . $flag, isset( $_POST[ 'sanirma_seo_' . $flag ] ) ? '1' : '' ); // phpcs:ignore
        }
}
add_action( 'save_post', 'sanirma_seo_save_meta' );

/**
 * SEO column in post lists.
 *
 * @param array $columns Columns.
 * @return array
 */
function sanirma_seo_columns( $columns ) {
        $columns['sanirma_seo'] = 'سئو';
        return $columns;
}

/**
 * Render the SEO column.
 *
 * @param string $column  Column.
 * @param int    $post_id Post ID.
 * @return void
 */
function sanirma_seo_column_content( $column, $post_id ) {
        if ( 'sanirma_seo' !== $column ) {
                return;
        }
        $score = sanirma_seo_score( $post_id );
        $color = $score['score'] >= 80 ? '#2f9e6a' : ( $score['score'] >= 50 ? '#d98b0b' : '#c0392b' );
        printf(
                '<span title="%3$s" style="display:inline-block;min-width:42px;text-align:center;padding:3px 8px;border-radius:999px;background:%1$s1a;color:%1$s;font-weight:700;font-size:12px">%2$s</span>',
                esc_attr( $color ),
                esc_html( number_format_i18n( $score['score'] ) ),
                esc_attr( implode( ' • ', $score['issues'] ) )
        );
}

/**
 * Hook the column for all supported types.
 *
 * @return void
 */
function sanirma_seo_register_columns() {
        foreach ( sanirma_seo_post_types() as $type ) {
                add_filter( "manage_{$type}_posts_columns", 'sanirma_seo_columns' );
                add_action( "manage_{$type}_posts_custom_column", 'sanirma_seo_column_content', 10, 2 );
        }
}
add_action( 'admin_init', 'sanirma_seo_register_columns' );

/**
 * Compute a simple SEO score for a post.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function sanirma_seo_score( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
                return array( 'score' => 0, 'issues' => array( 'یافت نشد' ) );
        }

        $score  = 100;
        $issues = array();

        $title = get_post_meta( $post_id, '_sanirma_seo_title', true );
        $title = $title ? $title : $post->post_title;
        $len   = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
        if ( $len < 15 ) {
                $score -= 15;
                $issues[] = 'عنوان کوتاه است';
        } elseif ( $len > 70 ) {
                $score -= 10;
                $issues[] = 'عنوان طولانی است';
        }

        $desc = get_post_meta( $post_id, '_sanirma_seo_desc', true );
        $desc = $desc ? $desc : $post->post_excerpt;
        if ( ! $desc ) {
                $score -= 20;
                $issues[] = 'توضیحات متا ندارد';
        } else {
                $dlen = function_exists( 'mb_strlen' ) ? mb_strlen( $desc ) : strlen( $desc );
                if ( $dlen < 70 ) {
                        $score -= 8;
                        $issues[] = 'توضیحات متا کوتاه است';
                } elseif ( $dlen > 165 ) {
                        $score -= 5;
                        $issues[] = 'توضیحات متا طولانی است';
                }
        }

        if ( ! has_post_thumbnail( $post_id ) ) {
                $score -= 15;
                $issues[] = 'تصویر شاخص ندارد';
        }

        $content = wp_strip_all_tags( $post->post_content );
        $words   = count( preg_split( '/\s+/u', trim( $content ) ) );
        if ( $words < 50 ) {
                $score -= 15;
                $issues[] = 'محتوای بسیار کوتاه';
        } elseif ( $words < 200 && 'post' === $post->post_type ) {
                $score -= 8;
                $issues[] = 'محتوای کوتاه برای مقاله';
        }

        $keyword = get_post_meta( $post_id, '_sanirma_seo_keyword', true );
        if ( $keyword ) {
                if ( false === mb_stripos( $post->post_title, $keyword ) ) {
                        $score -= 10;
                        $issues[] = 'کلیدواژه در عنوان نیست';
                }
                if ( false === mb_stripos( $content, $keyword ) ) {
                        $score -= 10;
                        $issues[] = 'کلیدواژه در متن نیست';
                }
        } else {
                $score -= 5;
                $issues[] = 'کلیدواژه تعیین نشده';
        }

        if ( get_post_meta( $post_id, '_sanirma_seo_noindex', true ) ) {
                $issues[] = 'noindex فعال است';
        }

        /* Images without alt text inside the content. */
        if ( preg_match_all( '/<img[^>]*>/i', $post->post_content, $matches ) ) {
                $missing = 0;
                foreach ( $matches[0] as $img ) {
                        if ( ! preg_match( '/alt=["\'][^"\']+["\']/i', $img ) ) {
                                $missing++;
                        }
                }
                if ( $missing ) {
                        $score -= min( 10, $missing * 3 );
                        $issues[] = $missing . ' تصویر بدون alt';
                }
        }

        if ( ! $issues ) {
                $issues[] = 'بدون مشکل';
        }

        return array( 'score' => max( 0, min( 100, $score ) ), 'issues' => $issues );
}
