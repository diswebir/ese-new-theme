<?php
/**
 * Comment list renderer.
 *
 * Keeps every piece of comment markup in one place so `comments.php` stays a
 * thin template. The walker re-implements the HTML5 comment structure instead
 * of extending `Walker_Comment`: the theme needs RTL-first, design-system
 * markup, and the parent walker prints legacy classes that the stylesheet would
 * only have to override again. WordPress core classes (`comment`, `odd`,
 * `even`, `depth-N`, `bypostauthor`, `byuser`) are still emitted through
 * `comment_class()`, because plugins and core scripts rely on them.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Views;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the comment list.
 */
final class Comments {

	/**
	 * `wp_list_comments()` callback.
	 *
	 * @param \WP_Comment          $comment Comment being rendered.
	 * @param array<string, mixed> $args    Arguments passed to `wp_list_comments()`.
	 * @param int                  $depth   Nesting depth of this comment.
	 */
	public static function walk( $comment, array $args, int $depth ): void {
		if ( ! $comment instanceof \WP_Comment ) {
			return;
		}

		$tag        = 'div' === ( $args['style'] ?? 'ul' ) ? 'div' : 'li';
		$comment_id = (int) $comment->comment_ID;
		$author     = (string) get_comment_author( $comment );
		$author_url = (string) get_comment_author_url( $comment );

		// `comment_class()` prints a whole class attribute, so the opening tag is
		// assembled by hand rather than through printf().
		echo '<' . esc_attr( $tag ) . ' id="comment-' . absint( $comment_id ) . '" ';
		comment_class( 'esp-comment', $comment, get_the_ID() );
		echo '>';

		echo '<article class="esp-comment__body">';

		$avatar = get_avatar(
			$comment,
			56,
			'',
			'',
			array(
				'class' => 'esp-comment__avatar',
				'alt'   => '',
			)
		);

		if ( is_string( $avatar ) && '' !== $avatar ) {
			// `get_avatar()` returns markup already sanitised by core.
			echo wp_kses_post( $avatar );
		}

		echo '<div class="esp-comment__main">';
		echo '<header class="esp-comment__meta">';

		if ( '' !== $author_url ) {
			printf(
				'<a class="esp-comment__author" href="%1$s" rel="external nofollow ugc">%2$s</a>',
				esc_url( $author_url ),
				esc_html( $author )
			);
		} else {
			printf( '<span class="esp-comment__author">%s</span>', esc_html( $author ) );
		}

		printf(
			'<time class="esp-comment__date" datetime="%1$s">%2$s</time>',
			esc_attr( (string) get_comment_time( 'c', true, true ) ),
			esc_html( self::date( $comment ) )
		);

		if ( 0 === (int) $comment->comment_approved ) {
			printf(
				'<span class="esp-comment__moderation">%s</span>',
				esc_html__( 'در انتظار تأیید', 'erfansanat-pro' )
			);
		}

		echo '<span class="esp-comment__actions">';

		comment_reply_link(
			array_merge(
				(array) ( $args['reply'] ?? array() ),
				array(
					'depth'     => $depth,
					'max_depth' => (int) ( $args['max_depth'] ?? (int) get_option( 'thread_comments_depth' ) ),
					'reply_text'=> esc_html__( 'پاسخ', 'erfansanat-pro' ),
					'before'    => '',
					'after'     => '',
				)
			),
			$comment,
			$comment->comment_post_ID
		);

		echo '</span>';
		echo '</header>';

		echo '<div class="esp-comment__content">';
		comment_text( $comment );
		echo '</div>';

		edit_comment_link(
			esc_html__( 'ویرایش', 'erfansanat-pro' ),
			'<span class="esp-comment__edit">',
			'</span>'
		);

		echo '</div>';
		echo '</article>';

		printf( '</%s>', esc_attr( $tag ) );
	}

	/**
	 * Builds the human-readable date shown next to a comment.
	 *
	 * @param \WP_Comment $comment Comment being dated.
	 */
	public static function date( $comment ): string {
		if ( ! $comment instanceof \WP_Comment ) {
			return '';
		}

		return sprintf(
			/* translators: 1: comment date, 2: comment time. */
			esc_html__( '%1$s ساعت %2$s', 'erfansanat-pro' ),
			(string) get_comment_date( '', $comment ),
			(string) get_comment_time( '', true, false )
		);
	}
}
