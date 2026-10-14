<?php
/**
 * Comment area for posts, pages and projects.
 *
 * WordPress falls back to its own compat template when a theme has no
 * `comments.php`, which would print unstyled markup. This template drives the
 * list through {@see \ErfanSanatPro\Views\Comments} and keeps the form's copy
 * in Persian.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Views\Comments;

defined( 'ABSPATH' ) || exit;

// A password-protected post must not leak its comment thread.
if ( post_password_required() ) {
	?>
	<section id="comments" class="esp-comments esp-comments--protected">
		<p class="esp-comments__notice"><?php esc_html_e( 'برای مشاهده دیدگاه‌ها رمز نوشته را وارد کنید.', 'erfansanat-pro' ); ?></p>
	</section>
	<?php

	return;
}

$esp_comment_count = (int) get_comments_number();
$esp_is_open       = comments_open();
$esp_commenter     = wp_get_current_commenter();
?>

<section id="comments" class="esp-comments">

	<?php if ( have_comments() ) : ?>

		<h2 class="esp-comments__title">
			<?php
			if ( 1 === $esp_comment_count ) {
				esc_html_e( 'یک دیدگاه', 'erfansanat-pro' );
			} else {
				printf(
					/* translators: %s: comment count, formatted for the locale. */
					esc_html__( '%s دیدگاه', 'erfansanat-pro' ),
					esc_html( number_format_i18n( $esp_comment_count ) )
				);
			}
			?>
		</h2>

		<ol class="esp-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 56,
					'callback'    => array( Comments::class, 'walk' ),
				)
			);
			?>
		</ol>

		<?php
		$esp_pagination = paginate_comments_links(
			array(
				'echo'      => false,
				'prev_text' => esc_html__( 'دیدگاه‌های پیشین', 'erfansanat-pro' ),
				'next_text' => esc_html__( 'دیدگاه‌های بعدی', 'erfansanat-pro' ),
				'type'      => 'array',
			)
		);

		if ( is_array( $esp_pagination ) && array() !== $esp_pagination ) :
			?>
			<nav class="esp-comments__nav esp-pagination" aria-label="<?php esc_attr_e( 'صفحه‌بندی دیدگاه‌ها', 'erfansanat-pro' ); ?>">
				<?php
				foreach ( $esp_pagination as $esp_page_link ) {
					echo wp_kses_post( $esp_page_link );
				}
				?>
			</nav>
			<?php
		endif;
		?>

	<?php endif; ?>

	<?php if ( ! $esp_is_open && $esp_comment_count > 0 ) : ?>

		<p class="esp-comments__closed">
			<?php esc_html_e( 'دیدگاه‌ها برای این نوشته بسته شده است.', 'erfansanat-pro' ); ?>
		</p>

	<?php endif; ?>

	<?php
	comment_form(
		array(
			'class_container'    => 'esp-comments__respond esp-comment-respond',
			'class_form'         => 'comment-form',
			'class_submit'       => 'esp-btn esp-btn--primary submit',
			'title_reply'        => esc_html__( 'دیدگاه خود را بنویسید', 'erfansanat-pro' ),
			'title_reply_to'     => esc_html__( 'پاسخ به %s', 'erfansanat-pro' ),
			'cancel_reply_link'  => esc_html__( 'لغو پاسخ', 'erfansanat-pro' ),
			'label_submit'       => esc_html__( 'ارسال دیدگاه', 'erfansanat-pro' ),
			'title_reply_before' => '<h2 id="reply-title" class="esp-comments__title comment-reply-title">',
			'title_reply_after'  => '</h2>',
			'cancel_reply_before' => '<span class="esp-comments__cancel">',
			'cancel_reply_after' => '</span>',
			'comment_notes_before' => '<p class="esp-comments__notes">' . esc_html__( 'نشانی ایمیل شما منتشر نخواهد شد. بخش‌های موردنیاز علامت‌گذاری شده‌اند.', 'erfansanat-pro' ) . '</p>',
			'comment_notes_after'  => '',
			'comment_field'      => sprintf(
				'<p class="comment-form-comment esp-field"><label class="esp-field__label" for="comment">%1$s</label><textarea class="esp-field__input" id="comment" name="comment" cols="45" rows="6" required aria-required="true"></textarea></p>',
				esc_html__( 'دیدگاه شما', 'erfansanat-pro' )
			),
			'fields'             => array(
				'author' => sprintf(
					'<p class="comment-form-author esp-field"><label class="esp-field__label" for="author">%1$s%2$s</label><input class="esp-field__input" id="author" name="author" type="text" value="%3$s" size="30" autocomplete="name" required aria-required="true" /></p>',
					esc_html__( 'نام', 'erfansanat-pro' ),
					' <span class="esp-field__required" aria-hidden="true">*</span>',
					esc_attr( (string) ( $esp_commenter['comment_author'] ?? '' ) )
				),
				'email'  => sprintf(
					'<p class="comment-form-email esp-field"><label class="esp-field__label" for="email">%1$s%2$s</label><input class="esp-field__input" id="email" name="email" type="email" dir="ltr" value="%3$s" size="30" autocomplete="email" required aria-required="true" /></p>',
					esc_html__( 'ایمیل', 'erfansanat-pro' ),
					' <span class="esp-field__required" aria-hidden="true">*</span>',
					esc_attr( (string) ( $esp_commenter['comment_author_email'] ?? '' ) )
				),
				'url'    => sprintf(
					'<p class="comment-form-url esp-field"><label class="esp-field__label" for="url">%1$s</label><input class="esp-field__input" id="url" name="url" type="url" dir="ltr" value="%2$s" size="30" autocomplete="url" /></p>',
					esc_html__( 'وب‌سایت (اختیاری)', 'erfansanat-pro' ),
					esc_attr( (string) ( $esp_commenter['comment_author_url'] ?? '' ) )
				),
			),
		)
	);
	?>

</section>
