<?php
/**
 * Comments template.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="h5 comments__title">
			<?php
			printf(
				/* translators: %s: number of comments. */
				esc_html__( '%s دیدگاه', 'erfansanat' ),
				esc_html( erfan_number( get_comments_number() ) )
			);
			?>
		</h2>

		<ol class="comment-list space-y-6 mt-6">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'avatar_size' => 56,
					'short_ping'  => true,
					'callback'    => static function ( $comment, array $args, int $depth ): void {
						?>
						<li id="comment-<?php comment_ID(); ?>" <?php comment_class( 'comment' ); ?>>
							<div class="comment__inner flex gap-4">
								<div class="comment__avatar shrink-0"><?php echo get_avatar( $comment, 56 ); ?></div>

								<div class="comment__body grow">
									<div class="comment__meta flex flex-wrap items-center gap-3 text-xs text-content-muted">
										<strong class="comment__author"><?php echo esc_html( get_comment_author( $comment ) ); ?></strong>
										<time datetime="<?php echo esc_attr( (string) get_comment_time( 'c' ) ); ?>">
											<?php echo esc_html( erfan_jalali_date( (string) get_comment_time( 'Y-m-d H:i:s' ), 'j F Y' ) ); ?>
										</time>
									</div>

									<div class="comment__text entry-content mt-2">
										<?php comment_text( $comment ); ?>
									</div>

									<?php if ( '0' === $comment->comment_approved ) : ?>
										<p class="comment__pending text-xs text-content-muted mt-2"><?php esc_html_e( 'دیدگاه شما در انتظار تأیید است.', 'erfansanat' ); ?></p>
									<?php endif; ?>

									<div class="comment__actions mt-2 text-xs">
										<?php
										comment_reply_link(
											array_merge(
												$args,
												array(
													'depth'     => $depth,
													'max_depth' => (int) get_option( 'thread_comments_depth', 5 ),
													'reply_text' => __( 'پاسخ', 'erfansanat' ),
												)
											)
										);
										?>
									</div>
								</div>
							</div>
						</li>
						<?php
					},
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => '<span class="screen-reader-text">' . esc_html__( 'دیدگاه‌های قبلی', 'erfansanat' ) . '</span>' . erfan_icon( 'chevron-right', array( 'size' => 18 ) ),
				'next_text' => '<span class="screen-reader-text">' . esc_html__( 'دیدگاه‌های بعدی', 'erfansanat' ) . '</span>' . erfan_icon( 'chevron-left', array( 'size' => 18 ) ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="text-sm text-content-muted mt-8"><?php esc_html_e( 'دیدگاه‌ها برای این مطلب بسته است.', 'erfansanat' ); ?></p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'        => __( 'ثبت دیدگاه', 'erfansanat' ),
			'label_submit'       => __( 'ارسال دیدگاه', 'erfansanat' ),
			'comment_notes_before' => '<p class="form-note text-xs text-content-muted">' . esc_html__( 'نشانی ایمیل شما منتشر نخواهد شد.', 'erfansanat' ) . '</p>',
			'class_submit'       => 'btn btn--accent',
			'class_form'         => 'comment-form form-grid mt-8',
			'comment_field'      => '<div class="field form-grid__full"><label class="field__label" for="comment">' . esc_html__( 'دیدگاه شما', 'erfansanat' ) . ' <span class="required">*</span></label><textarea class="field__control" id="comment" name="comment" rows="5" required></textarea></div>',
			'fields'             => array(
				'author' => '<div class="field"><label class="field__label" for="author">' . esc_html__( 'نام', 'erfansanat' ) . ' <span class="required">*</span></label><input class="field__control" id="author" name="author" type="text" required></div>',
				'email'  => '<div class="field"><label class="field__label" for="email">' . esc_html__( 'ایمیل', 'erfansanat' ) . ' <span class="required">*</span></label><input class="field__control" id="email" name="email" type="email" dir="ltr" required></div>',
				'url'    => '<div class="field form-grid__full"><label class="field__label" for="url">' . esc_html__( 'وب‌سایت', 'erfansanat' ) . '</label><input class="field__control" id="url" name="url" type="url" dir="ltr"></div>',
			),
		)
	);
	?>
</section>
