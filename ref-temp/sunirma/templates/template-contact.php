<?php
/**
 * Template Name: تماس با ما
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

sanirma_page_hero(
        array(
                'eyebrow' => sanirma_opt( 'contact_eyebrow' ),
                'title'   => sanirma_opt( 'contact_title', get_the_title() ),
                'desc'    => sanirma_opt( 'contact_desc' ),
                'image'   => has_post_thumbnail() ? sanirma_thumb() : '',
        )
);

/* Sales personnel cards — managed from the dashboard (تماس → پرسنل فروش). */
sanirma_render_sales_team();

$channels  = sanirma_rows( 'contact_channels' );
$container = sanirma_container();
?>

<?php if ( $channels ) : ?>
        <section class="bg-night-900 py-14">
                <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php foreach ( $channels as $i => $channel ) : ?>
                                <?php $link = sanirma_row( $channel, 'link' ); ?>
                                <div class="reveal" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:26px">
                                        <a class="card-lift block h-full rounded-2xl border border-cream/10 bg-night-800/50 p-5 hover:border-solar/40" href="<?php echo esc_url( $link ? $link : '#' ); ?>"
                                                <?php echo ( 0 === strpos( $link, 'http' ) ) ? 'target="_blank" rel="noreferrer noopener"' : ''; ?>>
                                                <span class="grid place-items-center w-11 h-11 rounded-full bg-solar/10 text-solar"><?php sanirma_icon( sanirma_row( $channel, 'icon', 'phone' ), 'w-6 h-6' ); ?></span>
                                                <h2 class="mt-4 font-black text-[14px] text-cream"><?php echo esc_html( sanirma_row( $channel, 'title' ) ); ?></h2>
                                                <p class="mt-1.5 text-[12.5px] text-gold font-bold" dir="auto"><?php echo esc_html( sanirma_row( $channel, 'value' ) ); ?></p>
                                                <?php if ( sanirma_row( $channel, 'note' ) ) : ?>
                                                        <p class="mt-1 text-[11.5px] text-sage"><?php echo esc_html( sanirma_row( $channel, 'note' ) ); ?></p>
                                                <?php endif; ?>
                                        </a>
                                </div>
                        <?php endforeach; ?>
                </div>
        </section>
<?php endif; ?>

<section class="bg-night-900 py-16 md:py-24">
        <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-[0.9fr_1.1fr] gap-10 items-start">
                <div>
                        <?php
                        sanirma_section_heading(
                                array(
                                        'eyebrow' => 'ثبت درخواست',
                                        'title1'  => 'سه مسیر، یک مقصد:',
                                        'title2'  => 'پروژه‌ای روشن',
                                        'desc'    => 'برای مشاوره فنی و انتخاب ظرفیت، استعلام قیمت تجهیزات یا شروع پروژه، فرم روبه‌رو را تکمیل کنید؛ کارشناسان ما در اولین فرصت تماس می‌گیرند.',
                                )
                        );
                        ?>

                        <div class="rounded-2xl border border-cream/10 bg-night-800/50 p-6 space-y-4">
                                <?php
                                $info = array(
                                        array( 'pin', 'نشانی مجموعه', sanirma_opt( 'contact_address' ), '' ),
                                        array( 'clock', 'ساعات پاسخگویی', sanirma_opt( 'contact_hours' ), '' ),
                                        array( 'phone', 'تلفن ثابت', sanirma_opt( 'contact_phone' ), sanirma_opt( 'contact_phone_l' ) ),
                                        array( 'phone', 'موبایل و واتساپ', sanirma_opt( 'contact_mobile' ), sanirma_opt( 'contact_mobile_l' ) ),
                                        array( 'mail', 'ایمیل', sanirma_opt( 'contact_email' ), 'mailto:' . sanirma_opt( 'contact_email' ) ),
                                );
                                foreach ( $info as $row ) :
                                        if ( ! $row[2] ) {
                                                continue;
                                        }
                                        ?>
                                        <div class="flex gap-3">
                                                <span class="grid place-items-center w-10 h-10 rounded-xl bg-solar/10 text-solar shrink-0"><?php sanirma_icon( $row[0], 'w-5 h-5' ); ?></span>
                                                <div>
                                                        <div class="text-[11px] font-bold text-sage"><?php echo esc_html( $row[1] ); ?></div>
                                                        <?php if ( $row[3] ) : ?>
                                                                <a href="<?php echo esc_url( $row[3] ); ?>" class="text-[13px] font-black mt-0.5 block text-cream hover:text-gold transition-colors" dir="auto"><?php echo esc_html( $row[2] ); ?></a>
                                                        <?php else : ?>
                                                                <div class="text-[13px] font-black mt-0.5 leading-7 text-cream"><?php echo esc_html( $row[2] ); ?></div>
                                                        <?php endif; ?>
                                                </div>
                                        </div>
                                <?php endforeach; ?>
                        </div>
                </div>

                <div class="reveal" style="--y:26px">
                        <?php
                        if ( sanirma_is_on( 'forms_tabs' ) ) {
                                sanirma_render_tabbed_form();
                        } else {
                                sanirma_render_form();
                        }
                        ?>
                </div>
        </div>

        <?php if ( sanirma_opt( 'contact_map' ) && ! sanirma_is_on( 'contact_map_full' ) ) : ?>
                <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 mt-10">
                        <div class="sanirma-map" data-height="<?php echo esc_attr( (int) sanirma_opt( 'contact_map_height', 420 ) ); ?>">
                                <?php
                                echo wp_kses(
                                        sanirma_opt( 'contact_map' ),
                                        array(
                                                'iframe' => array(
                                                        'src' => array(), 'width' => array(), 'height' => array(), 'style' => array(),
                                                        'loading' => array(), 'allowfullscreen' => array(), 'referrerpolicy' => array(),
                                                        'class' => array(), 'title' => array(), 'frameborder' => array(),
                                                ),
                                        )
                                );
                                ?>
                        </div>
                </div>
        <?php endif; ?>
</section>

<?php if ( sanirma_opt( 'contact_map' ) && sanirma_is_on( 'contact_map_full' ) ) : ?>
        <section class="bg-night-900 pb-16 md:pb-24" aria-label="<?php echo esc_attr__( 'نقشه', 'sanirma' ); ?>">
                <div class="sanirma-map sanirma-map--full" data-height="<?php echo esc_attr( (int) sanirma_opt( 'contact_map_height', 420 ) ); ?>">
                        <?php
                        echo wp_kses(
                                sanirma_opt( 'contact_map' ),
                                array(
                                        'iframe' => array(
                                                'src' => array(), 'width' => array(), 'height' => array(), 'style' => array(),
                                                'loading' => array(), 'allowfullscreen' => array(), 'referrerpolicy' => array(),
                                                'class' => array(), 'title' => array(), 'frameborder' => array(),
                                        ),
                                )
                        );
                        ?>
                </div>
        </section>
<?php endif; ?>

<?php
if ( sanirma_is_on( 'contact_faq' ) ) {
        $faq = sanirma_query( 'sanirma_faq', 12 );
        if ( $faq->have_posts() ) :
                ?>
                <section class="bg-night-950 py-20 border-t border-cream/5">
                        <div class="max-w-4xl mx-auto px-5 md:px-8">
                                <?php
                                sanirma_section_heading(
                                        array(
                                                'eyebrow' => sanirma_opt( 'faq_eyebrow' ),
                                                'title1'  => sanirma_opt( 'faq_title1' ),
                                                'title2'  => sanirma_opt( 'faq_title2' ),
                                                'center'  => true,
                                        )
                                );
                                get_template_part( 'template-parts/parts/accordion', null, array( 'query' => $faq, 'dark' => true ) );
                                wp_reset_postdata();
                                ?>
                        </div>
                </section>
                <?php
        endif;
}

/* Page content, if the editor added any. */
while ( have_posts() ) :
        the_post();
        $content = trim( wp_strip_all_tags( get_the_content() ) );
        if ( $content ) :
                ?>
                <section class="bg-night-900 py-16">
                        <div class="max-w-4xl mx-auto px-5 md:px-8 sanirma-prose text-sage leading-8"><?php the_content(); ?></div>
                </section>
                <?php
        endif;
endwhile;

get_footer();
