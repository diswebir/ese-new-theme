<?php
/**
 * Template Name: سبد خرید و پرداخت (چهار مرحله‌ای)
 *
 * The Sanirma 4-step purchase flow, backed by the WooCommerce cart:
 *
 *   1. سبد خرید        — basket lines, quantities, remove/clear
 *   2. اطلاعات تماس    — billing/contact fields (saved on the WC session)
 *   3. بازبینی و پرداخت — review + payment-method choice + terms
 *   4. تأیید و پرداخت   — order receipt (inline for COD/bank, redirect for
 *                         hosted gateways)
 *
 * Phase C (v6.0.0): the template is force-applied to WC's cart page via
 * sanirma_wc_cart_page_template() (inc/wc-cart-adapter.php). The initial
 * render is server-side (SEO + no-JS); assets/js/woo-cart.js re-renders and
 * drives the steps through the endpoints in inc/wc-checkout-ajax.php.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();

sanirma_page_hero(
        array(
                'eyebrow' => 'خرید آنلاین',
                'title'   => sanirma_opt( 'cart_title', 'سبد خرید شما' ),
                'desc'    => sanirma_opt( 'cart_desc' ),
        )
);

if ( ! sanirma_cart_active() ) {
        echo '<section class="bg-night-900 py-20"><div class="' . esc_attr( $container ) . ' mx-auto px-5 md:px-8 text-center text-sage">این بخش غیرفعال است.</div></section>';
        get_footer();
        return;
}

$steps = array(
        'cart'    => sanirma_opt( 'cart_step1', 'سبد خرید' ),
        'details' => sanirma_opt( 'cart_step2', 'اطلاعات تماس' ),
        'review'  => sanirma_opt( 'cart_step3', 'بازبینی و پرداخت' ),
        'done'    => sanirma_opt( 'cart_step4', 'تأیید و پرداخت' ),
);
$fields = sanirma_checkout_fields();
$input  = 'mt-2 w-full rounded-xl bg-night-950/70 border border-cream/10 px-4 py-3 text-sm text-cream outline-none focus:border-solar transition-colors';

/* Server-side initial cart render (Phase C). */
$payload    = sanirma_wc_cart_payload();
$has_items  = ! $payload['is_empty'];

/* Available payment gateways for step 3. */
$gateways = array();
if ( $has_items && sanirma_wc_active() && function_exists( 'WC' ) && WC()->payment_gateways() ) {
        $gateways = WC()->payment_gateways()->get_available_payment_gateways();
}
?>

<section class="bg-night-900 py-12 md:py-16">
        <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">

                <div class="sanirma-checkout" data-cart-root data-step="cart">

                        <!-- ---------------------------------------------------- stepper -->
                        <ol class="sanirma-steps" aria-label="مراحل خرید">
                                <?php $i = 1; foreach ( $steps as $key => $label ) : ?>
                                        <li class="sanirma-steps__item<?php echo 'cart' === $key ? ' is-active' : ''; ?>" data-step-item="<?php echo esc_attr( $key ); ?>">
                                                <span class="sanirma-steps__num"><?php echo esc_html( sanirma_num( $i ) ); ?></span>
                                                <span class="sanirma-steps__label"><?php echo esc_html( $label ); ?></span>
                                        </li>
                                <?php $i++; endforeach; ?>
                        </ol>

                        <!-- ---------------------------------------------------- empty -->
                        <div class="sanirma-cart__empty<?php echo $has_items ? ' hidden' : ''; ?>">
                                <div class="rounded-2xl border border-dashed border-cream/15 bg-night-800/30 p-12 text-center">
                                        <span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-solar/10 text-solar mb-5"><?php sanirma_icon( 'cart', 'w-8 h-8' ); ?></span>
                                        <p class="text-sage text-sm leading-8"><?php echo esc_html( sanirma_opt( 'cart_empty', 'سبد خرید شما خالی است.' ) ); ?></p>
                                        <div class="mt-6 flex justify-center gap-3 flex-wrap">
                                                <?php sanirma_button( 'مشاهده فروشگاه تجهیزات', '/products', 'primary' ); ?>
                                                <?php sanirma_button( 'درخواست مشاوره', '/contact', 'ghost' ); ?>
                                        </div>
                                </div>
                        </div>

                        <div class="sanirma-cart__wrap<?php echo $has_items ? '' : ' hidden'; ?> grid lg:grid-cols-[1.5fr_0.5fr] gap-8 items-start">

                                <div class="min-w-0 grid gap-6">

                                        <!-- ------------------------------------------ step 1: basket -->
                                        <div class="sanirma-panel" data-step-panel="cart">
                                                <div class="sanirma-panel__head">
                                                        <h2 class="font-display text-xl text-cream"><?php echo esc_html( $steps['cart'] ); ?></h2>
                                                        <button type="button" class="sanirma-cart__clear text-[12px] font-bold text-sage hover:text-red-400 transition-colors">خالی کردن سبد</button>
                                                </div>
                                                <div class="sanirma-cart__items divide-y divide-cream/5">
                                                        <?php foreach ( $payload['items'] as $item ) : ?>
                                                                <div class="sanirma-line" data-key="<?php echo esc_attr( $item['key'] ); ?>" data-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
                                                                        <span class="sanirma-line__thumb">
                                                                                <?php if ( $item['image'] ) : ?>
                                                                                        <img src="<?php echo esc_url( $item['image'] ); ?>" alt="" />
                                                                                <?php endif; ?>
                                                                        </span>
                                                                        <div class="sanirma-line__body">
                                                                                <a class="sanirma-line__title" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
                                                                                <span class="sanirma-line__meta sanirma-wc-price">
                                                                                        <?php
                                                                                        if ( $item['brand'] ) {
                                                                                                echo esc_html( $item['brand'] ) . ' · ';
                                                                                        }
                                                                                        if ( $item['sku'] ) {
                                                                                                echo esc_html__( 'کد:', 'sanirma' ) . ' ' . esc_html( $item['sku'] ) . ' · ';
                                                                                        }
                                                                                        echo wp_kses_post( $item['price_html'] );
                                                                                        ?>
                                                                                </span>
                                                                        </div>
                                                                        <div class="sanirma-qty" data-qty-for="<?php echo esc_attr( $item['key'] ); ?>">
                                                                                <button type="button" class="sanirma-qty__btn" data-qty="-" aria-label="کاهش تعداد">−</button>
                                                                                <input type="text" inputmode="numeric" class="sanirma-qty__input" value="<?php echo esc_attr( sanirma_num( $item['qty'] ) ); ?>" aria-label="تعداد" />
                                                                                <button type="button" class="sanirma-qty__btn" data-qty="+" aria-label="افزایش تعداد">+</button>
                                                                        </div>
                                                                        <button type="button" class="sanirma-line__remove" aria-label="حذف">×</button>
                                                                </div>
                                                        <?php endforeach; ?>
                                                </div>
                                                <div class="sanirma-panel__foot">
                                                        <a class="sanirma-link-back" href="<?php echo esc_url( sanirma_url( '/products' ) ); ?>">
                                                                <?php sanirma_icon( 'arrow', 'w-4 h-4 rotate-180' ); ?>افزودن محصول دیگر
                                                        </a>
                                                        <button type="button" class="sanirma-btn sanirma-next" data-next="details">
                                                                <?php echo esc_html( sanirma_opt( 'cart_next1', 'ادامه و تکمیل اطلاعات' ) ); ?>
                                                                <?php sanirma_icon( 'arrow', 'w-4 h-4' ); ?>
                                                        </button>
                                                </div>
                                        </div>

                                        <!-- ------------------------------------------ step 2: details -->
                                        <div class="sanirma-panel hidden" data-step-panel="details">
                                                <div class="sanirma-panel__head">
                                                        <h2 class="font-display text-xl text-cream"><?php echo esc_html( $steps['details'] ); ?></h2>
                                                </div>
                                                <form class="sanirma-cart-form grid sm:grid-cols-2 gap-4 p-6" novalidate>
                                                        <?php foreach ( $fields as $key => $field ) : ?>
                                                                <label class="block <?php echo 'full' === $field['width'] ? 'sm:col-span-2' : ''; ?>">
                                                                        <span class="text-[12px] font-bold text-sage">
                                                                                <?php echo esc_html( $field['label'] ); ?><?php echo $field['required'] ? ' <span class="text-solar">*</span>' : ''; ?>
                                                                        </span>
                                                                        <?php if ( 'textarea' === $field['type'] ) : ?>
                                                                                <textarea name="<?php echo esc_attr( $key ); ?>" rows="3" placeholder="<?php echo esc_attr( $field['ph'] ); ?>"
                                                                                        <?php echo esc_attr( $field['required'] ? 'required' : '' ); ?> class="<?php echo esc_attr( $input ); ?>"></textarea>
                                                                        <?php else : ?>
                                                                                <input type="<?php echo esc_attr( $field['type'] ); ?>" name="<?php echo esc_attr( $key ); ?>"
                                                                                        placeholder="<?php echo esc_attr( $field['ph'] ); ?>"
                                                                                        <?php echo esc_attr( $field['required'] ? 'required' : '' ); ?>
                                                                                        <?php echo in_array( $field['type'], array( 'tel', 'email' ), true ) ? 'dir="ltr"' : ''; // phpcs:ignore ?>
                                                                                        class="<?php echo esc_attr( $input ); ?> <?php echo in_array( $field['type'], array( 'tel', 'email' ), true ) ? 'text-right' : ''; ?>" />
                                                                        <?php endif; ?>
                                                                        <span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="<?php echo esc_attr( $key ); ?>"></span>
                                                                </label>
                                                        <?php endforeach; ?>

                                                        <input type="text" name="snr_hp" class="sanirma-hp hidden" tabindex="-1" autocomplete="off" readonly aria-hidden="true" aria-label="این فیلد را خالی بگذارید" />
                                                        <input type="hidden" name="source" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>" />

                                                        <div class="sm:col-span-2 sanirma-panel__foot px-0 pb-0">
                                                                <button type="button" class="sanirma-link-back sanirma-prev" data-prev="cart">
                                                                        <?php sanirma_icon( 'arrow', 'w-4 h-4 rotate-180' ); ?>بازگشت به سبد
                                                                </button>
                                                                <button type="button" class="sanirma-btn sanirma-next" data-next="review">
                                                                        <?php echo esc_html( sanirma_opt( 'cart_next2', 'بازبینی و پرداخت' ) ); ?>
                                                                        <?php sanirma_icon( 'arrow', 'w-4 h-4' ); ?>
                                                                </button>
                                                        </div>
                                                </form>
                                        </div>

                                        <!-- ------------------------------------------ step 3: review -->
                                        <div class="sanirma-panel hidden" data-step-panel="review">
                                                <div class="sanirma-panel__head">
                                                        <h2 class="font-display text-xl text-cream"><?php echo esc_html( $steps['review'] ); ?></h2>
                                                </div>
                                                <div class="p-6 grid gap-6">
                                                        <div>
                                                                <h3 class="snr-h3 text-cream mb-3">اقلام سفارش</h3>
                                                                <div class="sanirma-review__items rounded-xl border border-cream/10 overflow-hidden"></div>
                                                        </div>
                                                        <div>
                                                                <h3 class="snr-h3 text-cream mb-3">اطلاعات شما</h3>
                                                                <div class="sanirma-review__fields rounded-xl border border-cream/10 overflow-hidden"></div>
                                                        </div>

                                                        <?php if ( $gateways ) : ?>
                                                                <div>
                                                                        <h3 class="snr-h3 text-cream mb-3">روش پرداخت</h3>
                                                                        <div class="sanirma-paymethods rounded-xl border border-cream/10 overflow-hidden">
                                                                                <?php $first = true; foreach ( $gateways as $gid => $gateway ) : ?>
                                                                                        <label class="sanirma-paymethod<?php echo $first ? ' is-active' : ''; ?>">
                                                                                                <input type="radio" name="payment_method" value="<?php echo esc_attr( $gid ); ?>" <?php checked( $first ); ?> class="sanirma-paymethod__input" />
                                                                                                <span class="sanirma-paymethod__dot" aria-hidden="true"></span>
                                                                                                <span class="sanirma-paymethod__body">
                                                                                                        <b><?php echo esc_html( sanirma_wc_gateway_label( $gateway ) ); ?></b>
                                                                                                        <?php $desc = $gateway->get_description(); if ( $desc ) : ?>
                                                                                                                <small><?php echo esc_html( wp_strip_all_tags( $desc ) ); ?></small>
                                                                                                        <?php endif; ?>
                                                                                                </span>
                                                                                        </label>
                                                                                <?php $first = false; endforeach; ?>
                                                                        </div>
                                                                </div>
                                                        <?php else : ?>
                                                                <p class="rounded-xl border border-red-400/30 bg-red-500/10 px-5 py-3 text-[12.5px] font-bold text-red-300">درگاه پرداختی فعال نیست؛ لطفاً با فروشگاه تماس بگیرید.</p>
                                                        <?php endif; ?>

                                                        <?php if ( sanirma_opt( 'cart_terms' ) ) : ?>
                                                                <label class="flex items-start gap-2.5 text-[12px] text-sage cursor-pointer select-none">
                                                                        <input type="checkbox" class="sanirma-terms mt-1 w-4 h-4 accent-[color:var(--color-solar)]" />
                                                                        <span><?php echo esc_html( sanirma_opt( 'cart_terms' ) ); ?></span>
                                                                </label>
                                                        <?php endif; ?>

                                                        <div class="sanirma-panel__foot px-0 pb-0">
                                                                <button type="button" class="sanirma-link-back sanirma-prev" data-prev="details">
                                                                        <?php sanirma_icon( 'arrow', 'w-4 h-4 rotate-180' ); ?>ویرایش اطلاعات
                                                                </button>
                                                                <button type="button" class="sanirma-btn sanirma-cart__submit">
                                                                        <?php sanirma_icon( 'check', 'w-4 h-4' ); ?>
                                                                        <?php echo esc_html( sanirma_opt( 'cart_submit', 'پرداخت و ثبت سفارش' ) ); ?>
                                                                </button>
                                                        </div>
                                                        <span class="sanirma-cart__msg text-[12px] font-bold" role="status" aria-live="polite"></span>
                                                </div>
                                        </div>
                                </div>

                                <!-- ---------------------------------------------- summary rail -->
                                <aside class="sanirma-summary">
                                        <h2 class="font-display text-lg text-cream">خلاصه سفارش</h2>
                                        <dl class="mt-4 grid gap-2.5 text-[12.5px]">
                                                <div class="flex items-center justify-between"><dt class="text-sage">تعداد اقلام</dt><dd class="text-cream font-black sanirma-cart__count"><?php echo esc_html( sanirma_num( $payload['lines'] ) ); ?></dd></div>
                                                <div class="flex items-center justify-between"><dt class="text-sage">مجموع تعداد</dt><dd class="text-cream font-black sanirma-cart__qty"><?php echo esc_html( sanirma_num( $payload['count'] ) ); ?></dd></div>
                                                <div class="flex items-center justify-between"><dt class="text-sage">جمع کل</dt><dd class="text-moss font-black sanirma-cart__total sanirma-wc-price"><?php echo wp_kses_post( $payload['total_html'] ); ?></dd></div>
                                        </dl>
                                        <p class="mt-4 text-[11.5px] text-sage leading-6"><?php echo esc_html( sanirma_opt( 'cart_help', 'پس از پرداخت، سفارش شما ثبت می‌شود و کارشناسان ما برای هماهنگی ارسال تماس می‌گیرند.' ) ); ?></p>
                                        <?php if ( sanirma_opt( 'contact_phone' ) ) : ?>
                                                <a class="sanirma-summary__call" href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>">
                                                        <?php sanirma_icon( 'phone', 'w-4 h-4' ); ?><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?>
                                                </a>
                                        <?php endif; ?>
                                </aside>
                        </div>

                        <!-- ---------------------------------------------------- step 4: done -->
                        <div class="sanirma-cart__done hidden">
                                <div class="rounded-2xl border border-moss/30 bg-moss/5 p-8 md:p-10 text-center">
                                        <span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-moss/15 text-moss"><?php sanirma_icon( 'check', 'w-8 h-8' ); ?></span>
                                        <h2 class="mt-5 font-display text-3xl text-cream">سفارش شما با موفقیت ثبت شد</h2>
                                        <p class="mt-3 text-sage text-sm leading-8 sanirma-cart__done-msg"></p>

                                        <div class="sanirma-receipt">
                                                <div class="sanirma-receipt__row">
                                                        <span>شماره سفارش</span><b class="sanirma-cart__code" dir="ltr">—</b>
                                                </div>
                                                <div class="sanirma-receipt__row">
                                                        <span>تعداد اقلام</span><b class="sanirma-cart__done-items">—</b>
                                                </div>
                                                <div class="sanirma-receipt__row">
                                                        <span>مبلغ سفارش</span><b class="sanirma-cart__done-total sanirma-wc-price" dir="ltr">—</b>
                                                </div>
                                                <div class="sanirma-receipt__row">
                                                        <span>روش پرداخت</span><b class="sanirma-cart__done-method">—</b>
                                                </div>
                                                <div class="sanirma-receipt__row">
                                                        <span>وضعیت</span><b class="text-moss sanirma-cart__done-status">—</b>
                                                </div>
                                        </div>

                                        <div class="mt-7 flex flex-wrap justify-center gap-3">
                                                <?php sanirma_button( 'بازگشت به فروشگاه', '/products', 'primary' ); ?>
                                                <button type="button" class="sanirma-btn sanirma-btn--ghost sanirma-print"><?php sanirma_icon( 'document', 'w-4 h-4' ); ?>چاپ رسید</button>
                                        </div>
                                </div>
                        </div>

                </div>
        </div>
</section>

<?php
get_footer();
