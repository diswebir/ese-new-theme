<?php
/**
 * Sales team section for the contact page.
 *
 * Renders the “پرسنل فروش” cards managed from the theme dashboard
 * (tab: تماس، فرم و شبکه‌ها → پرسنل فروش). Each card shows a photo,
 * name, role, phone (click-to-call), extension and messenger links.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persian digits → Latin digits.
 *
 * @param string $value Input.
 * @return string
 */
function sanirma_latin_digits( $value ) {
        $fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        return str_replace( $fa, $en, (string) $value );
}

/**
 * Build a clickable tel: href from a free-form phone value.
 *
 * Accepts an already complete link (tel:/http), a raw +98… number or a
 * Persian/local mobile or land line (۰۹۱۲… / 021…). Falls back to the
 * sanitised raw value so nothing is ever an empty/broken href.
 *
 * @param string $value Phone as typed by the admin.
 * @return string
 */
function sanirma_tel_href( $value ) {
        $value = trim( (string) $value );
        if ( '' === $value ) {
                return '';
        }
        /* Already a complete link — trust it. */
        if ( 0 === strpos( $value, 'tel:' ) || 0 === strpos( $value, 'http' ) || 0 === strpos( $value, 'callto' ) ) {
                return $value;
        }
        /* Normalise Persian digits and strip separators. */
        $digits = sanirma_latin_digits( $value );
        $digits = preg_replace( '/[^0-9+]/', '', $digits );
        if ( '' === $digits ) {
                return 'tel:' . rawurlencode( $value );
        }
        /* Local mobile 09xxxxxxxxx → +989xxxxxxxxx */
        if ( 0 === strpos( $digits, '09' ) && 11 === strlen( $digits ) ) {
                return 'tel:+98' . substr( $digits, 1 );
        }
        /* Local land line 0… → +98… */
        if ( 0 === strpos( $digits, '0' ) && strlen( $digits ) >= 10 ) {
                return 'tel:+98' . substr( $digits, 1 );
        }
        return 'tel:' . $digits;
}

/**
 * Sales team rows, normalised and capped (min 3, max 10 by schema).
 *
 * @return array
 */
function sanirma_sales_team_rows() {
        $rows = sanirma_rows( 'sales_team' );
        $out  = array();
        foreach ( $rows as $row ) {
                $name = trim( (string) sanirma_row( $row, 'name' ) );
                if ( '' === $name ) {
                        continue;
                }
                /* Bundled demo avatar that was not sideloaded yet: serve it
                   straight from the theme folder as a safety net. */
                $photo = trim( (string) sanirma_row( $row, 'photo' ) );
                if ( $photo && 0 === strpos( $photo, '/assets/demo/images/' ) ) {
                        $photo = SANIRMA_URI . $photo;
                }
                $out[] = array(
                        'photo'     => $photo,
                        'name'      => $name,
                        'role'      => trim( (string) sanirma_row( $row, 'role' ) ),
                        'phone'     => trim( (string) sanirma_row( $row, 'phone' ) ),
                        'extension' => trim( (string) sanirma_row( $row, 'extension' ) ),
                        'whatsapp'  => trim( (string) sanirma_row( $row, 'whatsapp' ) ),
                        'telegram'  => trim( (string) sanirma_row( $row, 'telegram' ) ),
                        'eitaa'     => trim( (string) sanirma_row( $row, 'eitaa' ) ),
                        'email'     => trim( (string) sanirma_row( $row, 'email' ) ),
                );
        }
        return $out;
}

/**
 * Initials fallback avatar (SVG data URI) when no photo is set.
 *
 * @param string $name Person name.
 * @return string
 */
function sanirma_sales_avatar( $name ) {
        $parts = preg_split( '/\s+/u', trim( $name ) );
        $ini   = '';
        foreach ( array_slice( $parts, 0, 2 ) as $part ) {
                $ini .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1, 'UTF-8' ) : substr( $part, 0, 1 );
        }
        $ini   = $ini ? $ini : '؟';
        $solar = sanirma_opt( 'color_solar', '#f2a31b' );
        $night = sanirma_opt( 'color_night_800', '#121b17' );
        $svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160">'
                . '<rect width="160" height="160" fill="' . $night . '"/>'
                . '<circle cx="80" cy="80" r="62" fill="none" stroke="' . $solar . '" stroke-width="3" opacity="0.55"/>'
                . '<text x="80" y="80" text-anchor="middle" dominant-baseline="central" font-family="Vazirmatn, Tahoma, sans-serif" font-size="46" font-weight="700" fill="' . $solar . '">' . esc_html( $ini ) . '</text>'
                . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/**
 * Render the sales team section (called from template-contact.php).
 *
 * @return void
 */
function sanirma_render_sales_team() {
        if ( ! sanirma_is_on( 'sales_team_on' ) ) {
                return;
        }
        $rows = sanirma_sales_team_rows();
        if ( ! $rows ) {
                return;
        }

        $container = sanirma_container();
        $eyebrow   = sanirma_opt( 'sales_team_eyebrow' );
        $title     = sanirma_opt( 'sales_team_title' );
        $desc      = sanirma_opt( 'sales_team_desc' );
        ?>
        <section id="sales-team" class="bg-night-900 py-14 md:py-20 border-b border-cream/5">
                <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
                        <?php
                        if ( $eyebrow || $title || $desc ) {
                                sanirma_section_heading(
                                        array(
                                                'eyebrow' => $eyebrow,
                                                'title1'  => $title,
                                                'desc'    => $desc,
                                        )
                                );
                        }
                        ?>
                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                <?php foreach ( $rows as $i => $person ) : ?>
                                        <?php
                                        $tel     = sanirma_tel_href( $person['phone'] );
                                        $photo   = sanirma_image_url( $person['photo'] );
                                        $avatar  = $photo ? $photo : sanirma_sales_avatar( $person['name'] );
                                        $contact = array();
                                        if ( $person['whatsapp'] ) {
                                                $contact[] = array( 'whatsapp', 'واتساپ', $person['whatsapp'] );
                                        }
                                        if ( $person['telegram'] ) {
                                                $contact[] = array( 'telegram', 'تلگرام', $person['telegram'] );
                                        }
                                        if ( $person['eitaa'] ) {
                                                $contact[] = array( 'eitaa', 'ایتا', $person['eitaa'] );
                                        }
                                        if ( $person['email'] ) {
                                                $contact[] = array( 'mail', 'ایمیل', 'mailto:' . $person['email'] );
                                        }
                                        ?>
                                        <article class="reveal sanirma-sales-card card-lift rounded-2xl border border-cream/10 bg-night-800/50 p-5 hover:border-solar/40 transition-colors duration-300" style="transition-delay:<?php echo (int) ( $i * 90 ); ?>ms;--y:26px">
                                                <div class="flex items-center gap-4">
                                                        <?php if ( $tel ) : ?>
                                                                <a href="<?php echo esc_url( $tel ); ?>" class="shrink-0 ring-1 ring-cream/10 rounded-full overflow-hidden" title="تماس با <?php echo esc_attr( $person['name'] ); ?>">
                                                                        <img src="<?php echo esc_attr( $avatar ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="<?php echo esc_attr( $person['name'] ); ?>" width="72" height="72" loading="lazy" class="w-[72px] h-[72px] object-cover block bg-night-700" />
                                                                </a>
                                                        <?php else : ?>
                                                                <img src="<?php echo esc_attr( $avatar ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="<?php echo esc_attr( $person['name'] ); ?>" width="72" height="72" loading="lazy" class="shrink-0 rounded-full ring-1 ring-cream/10 w-[72px] h-[72px] object-cover block bg-night-700" />
                                                        <?php endif; ?>
                                                        <div class="min-w-0">
                                                                <h3 class="font-black text-[15px] text-cream truncate"><?php echo esc_html( $person['name'] ); ?></h3>
                                                                <?php if ( $person['role'] ) : ?>
                                                                        <p class="mt-1 text-[11.5px] text-gold font-bold leading-5"><?php echo esc_html( $person['role'] ); ?></p>
                                                                <?php endif; ?>
                                                        </div>
                                                </div>

                                                <div class="mt-4 pt-4 border-t border-cream/10 space-y-2.5">
                                                        <?php if ( $person['phone'] ) : ?>
                                                                <a href="<?php echo esc_url( $tel ); ?>" class="flex items-center gap-2.5 group/tel" title="تماس مستقیم با <?php echo esc_attr( $person['name'] ); ?>">
                                                                        <span class="grid place-items-center w-8 h-8 rounded-lg bg-solar/10 text-solar shrink-0 group-hover/tel:bg-solar group-hover/tel:text-night-950 transition-colors duration-300"><?php sanirma_icon( 'phone', 'w-4 h-4' ); ?></span>
                                                                        <span class="text-[13.5px] font-black text-cream group-hover/tel:text-gold transition-colors" dir="ltr"><?php echo esc_html( $person['phone'] ); ?></span>
                                                                </a>
                                                        <?php endif; ?>
                                                        <?php if ( $person['extension'] ) : ?>
                                                                <div class="flex items-center gap-2.5">
                                                                        <span class="grid place-items-center w-8 h-8 rounded-lg bg-cream/5 text-sage shrink-0"><?php sanirma_icon( 'headset', 'w-4 h-4' ); ?></span>
                                                                        <span class="text-[12px] text-sage">داخلی: <b class="text-cream/90 font-bold" dir="ltr"><?php echo esc_html( $person['extension'] ); ?></b></span>
                                                                </div>
                                                        <?php endif; ?>
                                                </div>

                                                <?php if ( $contact ) : ?>
                                                        <div class="mt-4 pt-4 border-t border-cream/10 flex flex-wrap items-center gap-2">
                                                                <?php foreach ( $contact as $m ) : ?>
                                                                        <a href="<?php echo esc_url( $m[2] ); ?>" target="_blank" rel="noreferrer noopener"
                                                                                class="inline-flex items-center gap-1.5 rounded-full border border-cream/15 px-3 py-1.5 text-[11px] font-bold text-sage hover:text-gold hover:border-solar/50 hover:bg-solar/10 transition-all duration-300"
                                                                                title="<?php echo esc_attr( $m[1] ); ?> — <?php echo esc_attr( $person['name'] ); ?>">
                                                                                <?php sanirma_icon( $m[0], 'w-3.5 h-3.5' ); ?>
                                                                                <span><?php echo esc_html( $m[1] ); ?></span>
                                                                        </a>
                                                                <?php endforeach; ?>
                                                        </div>
                                                <?php endif; ?>
                                        </article>
                                <?php endforeach; ?>
                        </div>
                </div>
        </section>
        <?php
}
