<?php
/**
 * Project specification table.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `rows`, `city`, `types`, `date`.
 */

declare( strict_types = 1 );

$esp_rows  = (array) ( $args['rows'] ?? array() );
$esp_city  = (array) ( $args['city'] ?? array() );
$esp_types = (array) ( $args['types'] ?? array() );
$esp_date  = (string) ( $args['date'] ?? '' );

if ( array() === $esp_rows && array() === $esp_city && array() === $esp_types && '' === $esp_date ) {
	return;
}
?>
<div class="esp-specs">
	<h2 class="esp-specs__title"><?php esc_html_e( 'مشخصات پروژه', 'erfansanat-pro' ); ?></h2>

	<table class="esp-specs__table">
		<caption class="screen-reader-text"><?php esc_html_e( 'جدول مشخصات پروژه', 'erfansanat-pro' ); ?></caption>

		<tbody>
			<?php if ( '' !== $esp_date ) : ?>
				<tr class="esp-specs__row">
					<th class="esp-specs__label" scope="row"><?php esc_html_e( 'تاریخ اجرا', 'erfansanat-pro' ); ?></th>
					<td class="esp-specs__value"><?php echo esc_html( $esp_date ); ?></td>
				</tr>
			<?php endif; ?>

			<?php foreach ( $esp_rows as $esp_row ) : ?>
				<?php if ( ! is_array( $esp_row ) || empty( $esp_row['label'] ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>

				<tr class="esp-specs__row">
					<th class="esp-specs__label" scope="row"><?php echo esc_html( (string) $esp_row['label'] ); ?></th>
					<td class="esp-specs__value"><?php echo esc_html( (string) ( $esp_row['value'] ?? '' ) ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( array() !== $esp_city ) : ?>
				<tr class="esp-specs__row">
					<th class="esp-specs__label" scope="row"><?php esc_html_e( 'شهرهای مرتبط', 'erfansanat-pro' ); ?></th>
					<td class="esp-specs__value">
						<ul class="esp-specs__terms">
							<?php foreach ( $esp_city as $esp_term ) : ?>
								<li class="esp-specs__term">
									<a href="<?php echo esc_url( (string) $esp_term['link'] ); ?>"><?php echo esc_html( (string) $esp_term['name'] ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</td>
				</tr>
			<?php endif; ?>

			<?php if ( array() !== $esp_types ) : ?>
				<tr class="esp-specs__row">
					<th class="esp-specs__label" scope="row"><?php esc_html_e( 'نوع پروژه', 'erfansanat-pro' ); ?></th>
					<td class="esp-specs__value">
						<ul class="esp-specs__terms">
							<?php foreach ( $esp_types as $esp_term ) : ?>
								<li class="esp-specs__term">
									<a href="<?php echo esc_url( (string) $esp_term['link'] ); ?>"><?php echo esc_html( (string) $esp_term['name'] ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>
</div>
