<?php
/**
 * HEAD and comment cleanup.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Setup;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Removes the default noise and localises the comment form.
 */
final class Cleanup implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'clean_head' ) );
		add_action( 'init', array( $this, 'disable_emoji' ) );
		add_filter( 'comment_form_defaults', array( $this, 'comment_form' ) );
		add_filter( 'get_the_archive_title_prefix', array( $this, 'archive_title_prefix' ) );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'attachment_alt' ), 5, 2 );
		add_filter( 'excerpt_more', array( $this, 'excerpt_more' ) );
	}

	/**
	 * Remove generator/RSD/shortlink/pingback noise.
	 */
	public function clean_head(): void {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );

		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Emoji script/style removal (kept separate for clarity).
	 */
	public function disable_emoji(): void {
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	}

	/**
	 * Persian comment form.
	 *
	 * @param array<string, mixed> $defaults Form defaults.
	 * @return array<string, mixed>
	 */
	public function comment_form( array $defaults ): array {
		$defaults['title_reply']   = __( 'دیدگاه خود را بنویسید', 'erfansanat' );
		$defaults['title_reply_to'] = __( 'پاسخ به %s', 'erfansanat' );
		$defaults['label_submit']  = __( 'ارسال دیدگاه', 'erfansanat' );
		$defaults['comment_notes_before'] = '<p class="comment-notes">' . esc_html__( 'نشانی ایمیل شما منتشر نخواهد شد.', 'erfansanat' ) . '</p>';
		$defaults['comment_field'] = sprintf(
			'<p class="comment-form-comment"><label for="comment">%1$s</label><textarea id="comment" name="comment" cols="45" rows="6" required></textarea></p>',
			esc_html__( 'دیدگاه شما', 'erfansanat' )
		);

		return $defaults;
	}

	/**
	 * Archive titles without the «دسته:» prefix WordPress adds.
	 *
	 * @param string $prefix Current prefix.
	 */
	public function archive_title_prefix( string $prefix ): string {
		if ( is_category() || is_tag() || is_tax() ) {
			return '';
		}

		return $prefix;
	}

	/**
	 * Fall back to the post title when an attachment has no alt text.
	 *
	 * @param array<string, mixed> $attr       Attributes.
	 * @param \WP_Post             $attachment Attachment.
	 * @return array<string, mixed>
	 */
	public function attachment_alt( array $attr, $attachment ): array {
		if ( empty( $attr['alt'] ) && $attachment instanceof \WP_Post ) {
			$attr['alt'] = (string) get_the_title( (int) $attachment->post_parent );
		}

		return $attr;
	}

	/**
	 * Persian excerpt ellipsis.
	 *
	 * @param string $more Default "more" string.
	 */
	public function excerpt_more( string $more ): string {
		return '…';
	}
}
