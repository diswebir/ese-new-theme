<?php
/**
 * Comments template.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="sanirma-comments mt-12 rounded-2xl border border-cream/10 bg-night-800/40 p-6 md:p-8">

	<?php if ( have_comments() ) : ?>
		<h2 class="font-display text-xl text-cream mb-6">
			<?php
			printf(
				'%s دیدگاه',
				esc_html( sanirma_num( number_format_i18n( get_comments_number() ) ) )
			);
			?>
		</h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => '‹ قبلی',
				'next_text' => 'بعدی ›',
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="text-sage text-sm">امکان ثبت دیدگاه بسته شده است.</p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'          => 'دیدگاه شما',
			'title_reply_before'   => '<h2 class="font-display text-xl text-cream mb-4">',
			'title_reply_after'    => '</h2>',
			'class_submit'         => 'submit sanirma-btn',
			'label_submit'         => 'ثبت دیدگاه',
			'comment_notes_before' => '<p class="text-[12px] text-sage mb-4">نشانی ایمیل شما منتشر نخواهد شد.</p>',
			'comment_field'        => '<p class="comment-form-comment"><label for="comment">دیدگاه</label><textarea id="comment" name="comment" rows="5" required></textarea></p>',
		)
	);
	?>
</div>
