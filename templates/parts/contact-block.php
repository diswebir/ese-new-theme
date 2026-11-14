<?php
/**
 * Contact block: details + form (the contact surface of the site).
 *
 * @package ErfanSanat
 *
 * @var string $title
 * @var string $subtitle
 * @var bool   $form
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$title = (string) ( $title ?? $args['title'] ?? __( 'راه‌های ارتباطی', 'erfansanat' ) );
$subtitle = (string) ( $subtitle ?? $args['subtitle'] ?? '' );
$form = (bool) ( $form ?? $args['form'] ?? true );

$cards = array(
	array(
		'icon'  => 'phone',
		'title' => __( 'تلفن دفتر', 'erfansanat' ),
		'value' => (string) erfan_company( 'phone' ),
		'url'   => erfan_tel_link(),
		'ltr'   => true,
	),
	array(
		'icon'  => 'whatsapp',
		'title' => __( 'واتس‌اپ', 'erfansanat' ),
		'value' => erfan_fa_digits( (string) erfan_company( 'whatsapp' ) ),
		'url'   => erfan_whatsapp_link( __( 'سلام، برای مشاورهٔ نورپردازی پروژه پیام می‌دهم.', 'erfansanat' ) ),
		'ltr'   => true,
	),
	array(
		'icon'  => 'mail',
		'title' => __( 'ایمیل', 'erfansanat' ),
		'value' => (string) erfan_company( 'email' ),
		'url'   => 'mailto:' . (string) erfan_company( 'email' ),
		'ltr'   => true,
	),
	array(
		'icon'  => 'pin',
		'title' => __( 'نشانی', 'erfansanat' ),
		'value' => (string) erfan_company( 'address' ),
		'url'   => '',
		'ltr'   => false,
	),
	array(
		'icon'  => 'clock',
		'title' => __( 'ساعات کاری', 'erfansanat' ),
		'value' => (string) erfan_company( 'hours' ),
		'url'   => '',
		'ltr'   => false,
	),
);
?>
<section class="section contact-block" aria-labelledby="erfan-contact-title">
	<div class="shell">
		<?php
		erfan_section_header(
			array(
				'title' => $title,
				'text'  => $subtitle,
				'id'    => 'erfan-contact-title',
			)
		);
		?>

		<div class="contact-block__grid grid gap-10 lg:grid-cols-2">
			<ul class="contact-grid grid gap-4 sm:grid-cols-2">
				<?php foreach ( $cards as $card ) : ?>
					<?php if ( '' === trim( (string) $card['value'] ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>

					<li class="contact-card">
						<span class="contact-card__icon" aria-hidden="true">
							<?php echo erfan_icon( (string) $card['icon'], array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>

						<span class="contact-card__title"><?php echo esc_html( (string) $card['title'] ); ?></span>

						<?php if ( '' !== (string) $card['url'] ) : ?>
							<a class="contact-card__value" href="<?php echo esc_url( (string) $card['url'] ); ?>"<?php echo $card['ltr'] ? ' dir="ltr"' : ''; ?>>
								<?php echo esc_html( (string) $card['value'] ); ?>
							</a>
						<?php else : ?>
							<span class="contact-card__value"><?php echo esc_html( (string) $card['value'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="contact-block__map">
				<?php if ( '' !== (string) erfan_company( 'map_embed' ) ) : ?>
					<div class="map-frame" data-map-facade>
						<?php echo wp_kses_post( (string) erfan_company( 'map_embed' ) ); ?>
					</div>
				<?php elseif ( $form ) : ?>
					<?php
					get_template_part(
						'templates/parts/form-lead',
						null,
						array(
							'type'     => 'contact',
							'title'    => __( 'پیام مستقیم به کارشناسان', 'erfansanat' ),
							'subtitle' => __( 'پاسخ حداکثر تا یک روز کاری ارسال می‌شود.', 'erfansanat' ),
							'compact'  => true,
						)
					);
					?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
