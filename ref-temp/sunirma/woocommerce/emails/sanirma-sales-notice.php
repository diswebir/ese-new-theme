<?php
/**
 * Sales notice email — Sanirma override (Phase D, v6.0.0).
 *
 * Plain, RTL-friendly HTML notice sent to the sales team when a storefront
 * order is placed. Rendered via include from sanirma_wc_send_sales_notice()
 * with the following variables in scope:
 *
 * @var WC_Order $order   The order.
 * @var array    $items   Lead-shaped items: { id, title, qty, brand }[].
 * @var string   $name    Customer full name.
 * @var string   $number  Display order number (panel prefix applied).
 *
 * The email is self-contained (inline styles, no external CSS) so it renders
 * correctly in Gmail / Outlook webmail clients.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$order_id  = $order->get_id();
$status    = $order->get_status();
$total     = wp_strip_all_tags( html_entity_decode( $order->get_formatted_order_total(), ENT_QUOTES, 'UTF-8' ) );
$method    = sanirma_wc_gateway_label_by_id( $order->get_payment_method(), $order->get_payment_method_title() );
$phone     = $order->get_billing_phone();
$email     = $order->get_billing_email();
$city      = $order->get_billing_city();
$address   = $order->get_billing_address_1();
$note      = trim( (string) $order->get_customer_note() );
$view_url  = admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $order_id );
$item_count = (int) $order->get_item_count();
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( sprintf( 'فروش جدید — سفارش %s', $number ? $number : '#' . $order_id ) ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f4f5f3;font-family:Tahoma,'Iranian Sans',Arial,sans-serif;direction:rtl">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f3;padding:24px 12px">
	<tr>
		<td align="center">
			<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7e3">

				<!-- Header -->
				<tr>
					<td style="background:#0d1b2a;padding:22px 26px;text-align:center">
						<div style="color:#f6b93b;font-size:19px;font-weight:700">سامانه فروش سانیرما</div>
						<div style="color:#aab8c5;font-size:12.5px;margin-top:5px">اطلاع‌رسانی سفارش جدید فروشگاه</div>
					</td>
				</tr>

				<!-- Order headline -->
				<tr>
					<td style="padding:24px 26px 8px">
						<div style="font-size:16px;font-weight:700;color:#0d1b2a">سفارش جدیدی ثبت شد</div>
						<div style="font-size:13px;color:#5b6672;margin-top:6px;line-height:2">
							شماره سفارش:
							<b style="color:#0d1b2a"><?php echo esc_html( sanirma_num( $number ? $number : '#' . $order_id ) ); ?></b>
							&nbsp;|&nbsp; وضعیت:
							<b style="color:#0d1b2a"><?php echo esc_html( sanirma_wc_order_status_label( $status ) ); ?></b>
						</div>
					</td>
				</tr>

				<!-- Items table -->
				<tr>
					<td style="padding:10px 26px 4px">
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px">
							<tr style="background:#0d1b2a;color:#ffffff">
								<th align="right" style="padding:9px 12px;font-weight:700">#</th>
								<th align="right" style="padding:9px 12px;font-weight:700">محصول</th>
								<th align="right" style="padding:9px 12px;font-weight:700">تعداد</th>
								<th align="right" style="padding:9px 12px;font-weight:700">برند</th>
							</tr>
							<?php foreach ( $items as $i => $it ) : ?>
							<tr style="background:<?php echo 0 === $i % 2 ? '#ffffff' : '#f8f9f7'; ?>">
								<td style="padding:9px 12px;color:#5b6672;border-bottom:1px solid #eef0ec"><?php echo esc_html( sanirma_num( $i + 1 ) ); ?></td>
								<td style="padding:9px 12px;color:#0d1b2a;border-bottom:1px solid #eef0ec"><?php echo esc_html( $it['title'] ); ?></td>
								<td style="padding:9px 12px;color:#0d1b2a;font-weight:700;border-bottom:1px solid #eef0ec"><?php echo esc_html( sanirma_num( (int) $it['qty'] ) ); ?></td>
								<td style="padding:9px 12px;color:#5b6672;border-bottom:1px solid #eef0ec"><?php echo esc_html( $it['brand'] ? $it['brand'] : '—' ); ?></td>
							</tr>
							<?php endforeach; ?>
							<tr style="background:#fdf6e5">
								<td colspan="2" style="padding:10px 12px;font-weight:700;color:#0d1b2a">جمع کل</td>
								<td style="padding:10px 12px;font-weight:700;color:#0d1b2a"><?php echo esc_html( sanirma_num( $item_count ) ); ?> عدد</td>
								<td style="padding:10px 12px;font-weight:700;color:#b07d10"><?php echo esc_html( sanirma_num( $total ) ); ?></td>
							</tr>
						</table>
					</td>
				</tr>

				<!-- Customer block -->
				<tr>
					<td style="padding:14px 26px 4px">
						<div style="border:1px solid #e5e7e3;border-radius:10px;padding:14px 16px;background:#fbfbfa">
							<div style="font-size:13px;font-weight:700;color:#0d1b2a;margin-bottom:8px">مشخصات خریدار</div>
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:12.5px;color:#3f4a55;line-height:2.1">
								<tr><td style="width:110px;color:#8a939d">نام</td><td><?php echo esc_html( $name ); ?></td></tr>
								<?php if ( $phone ) : ?><tr><td style="color:#8a939d">تلفن</td><td dir="ltr" style="text-align:right"><?php echo esc_html( sanirma_num( $phone ) ); ?></td></tr><?php endif; ?>
								<?php if ( $email ) : ?><tr><td style="color:#8a939d">ایمیل</td><td dir="ltr" style="text-align:right"><?php echo esc_html( $email ); ?></td></tr><?php endif; ?>
								<?php if ( $city ) : ?><tr><td style="color:#8a939d">شهر</td><td><?php echo esc_html( $city ); ?></td></tr><?php endif; ?>
								<?php if ( $address ) : ?><tr><td style="color:#8a939d">آدرس</td><td><?php echo esc_html( $address ); ?></td></tr><?php endif; ?>
								<tr><td style="color:#8a939d">روش پرداخت</td><td><?php echo esc_html( $method ); ?></td></tr>
								<?php if ( $note ) : ?><tr><td style="color:#8a939d">یادداشت مشتری</td><td><?php echo esc_html( $note ); ?></td></tr><?php endif; ?>
							</table>
						</div>
					</td>
				</tr>

				<!-- CTA -->
				<tr>
					<td style="padding:16px 26px 8px" align="center">
						<a href="<?php echo esc_url( $view_url ); ?>" style="display:inline-block;background:#f6b93b;color:#0d1b2a;font-weight:700;font-size:13.5px;padding:11px 30px;border-radius:9px;text-decoration:none">مشاهده سفارش در پیشخوان</a>
					</td>
				</tr>

				<!-- Footer -->
				<tr>
					<td style="padding:18px 26px 22px">
						<div style="border-top:1px solid #eef0ec;padding-top:14px;color:#98a1ab;font-size:11.5px;line-height:2;text-align:center">
							این ایمیل به‌صورت خودکار توسط قالب سانیرما ارسال شده است.<br>
							گزارش مشکل فروش؟ به سرنخ مرتبط در «درخواست‌ها» مراجعه کنید.
						</div>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
