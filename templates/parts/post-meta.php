<?php
/**
 * Post meta line (author, date, reading time, comments).
 *
 * @package ErfanSanat
 *
 * @var int $post_id
 */

defined( 'ABSPATH' ) || exit;

$post_id = (int) ( $post_id ?? get_the_ID() );
?>
<ul class="post-meta flex flex-wrap items-center gap-x-5 gap-y-2 mt-4 text-sm text-content-muted">
	<li class="post-meta__item">
		<?php echo erfan_icon( 'user', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo esc_html( (string) get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ); ?>
	</li>

	<li class="post-meta__item">
		<?php echo erfan_icon( 'calendar', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $post_id ) ); ?>">
			<?php echo esc_html( erfan_jalali_date( (string) get_post_field( 'post_date', $post_id ), 'j F Y' ) ); ?>
		</time>
	</li>

	<li class="post-meta__item">
		<?php echo erfan_icon( 'clock', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo esc_html( erfan_reading_time_label( $post_id ) ); ?>
	</li>

	<li class="post-meta__item">
		<?php echo erfan_icon( 'eye', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo esc_html( erfan_views( $post_id ) ); ?>
	</li>

	<?php if ( comments_open( $post_id ) ) : ?>
		<li class="post-meta__item">
			<?php echo erfan_icon( 'chat', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a href="#comments">
				<?php
				printf(
					/* translators: %s: number of comments. */
					esc_html__( '%s دیدگاه', 'erfansanat' ),
					esc_html( erfan_number( (int) get_comments_number( $post_id ) ) )
				);
				?>
			</a>
		</li>
	<?php endif; ?>
</ul>
