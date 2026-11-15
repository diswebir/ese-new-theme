<?php
/**
 * Inline SVG icon set.
 *
 * Hand-authored, 24×24, stroke-first icons so the theme ships zero icon-font
 * requests and zero external dependencies. Icons inherit `currentColor` and are
 * decorative by default (`aria-hidden`), which keeps screen readers happy when
 * an adjacent text label exists.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\UI;

defined( 'ABSPATH' ) || exit;

/**
 * Curated icon registry.
 */
final class Icons {

	/**
	 * Shared viewBox. Every icon in the set is designed on this grid.
	 */
	private const VIEW_BOX = '0 0 24 24';

	/**
	 * Rendered icon cache for the current request.
	 *
	 * @var array<string, string>
	 */
	private static array $rendered = array();

	/**
	 * Whether an icon exists.
	 *
	 * @param string $name Icon name.
	 */
	public static function has( string $name ): bool {
		return '' !== self::body( $name );
	}

	/**
	 * Raw inner markup of an icon (trusted, authored in this file).
	 *
	 * @param string $name Icon name.
	 */
	public static function body( string $name ): string {
		$icons = self::map();

		return $icons[ $name ] ?? '';
	}

	/**
	 * Names of every available icon.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array_keys( self::map() );
	}

	/**
	 * Render an icon as inline SVG.
	 *
	 * @param string               $name       Icon name.
	 * @param array<string, mixed> $attributes Extra/override attributes. `size`
	 *                                         sets width and height; `filled`
	 *                                         switches from stroke to fill.
	 */
	public static function render( string $name, array $attributes = array() ): string {
		$body = self::body( $name );

		if ( '' === $body ) {
			return '';
		}

		$cache_key = $name . '|' . md5( (string) wp_json_encode( $attributes ) );

		if ( isset( self::$rendered[ $cache_key ] ) ) {
			return self::$rendered[ $cache_key ];
		}

		$size = isset( $attributes['size'] ) ? (float) $attributes['size'] : 24.0;
		$size = $size > 0 ? $size : 24.0;

		$filled = ! empty( $attributes['filled'] );

		unset( $attributes['size'], $attributes['filled'] );

		$merged = array_merge(
			array(
				'xmlns'       => 'http://www.w3.org/2000/svg',
				'viewBox'     => self::VIEW_BOX,
				'width'       => $size,
				'height'      => $size,
				'aria-hidden' => 'true',
				'focusable'   => 'false',
			),
			$attributes
		);

		if ( $filled ) {
			$merged = array_merge( array( 'fill' => 'currentColor' ), $merged );
		} else {
			$merged = array_merge(
				array(
					'fill'             => 'none',
					'stroke'           => 'currentColor',
					'stroke-width'     => '1.7',
					'stroke-linecap'   => 'round',
					'stroke-linejoin'  => 'round',
				),
				$merged
			);
		}

		$markup = sprintf( '<svg%s>%s</svg>', erfan_attr( $merged ), $body );

		self::$rendered[ $cache_key ] = $markup;

		return $markup;
	}

	/**
	 * The icon library.
	 *
	 * @return array<string, string>
	 */
	private static function map(): array {
		return array(
			// Navigation & UI chrome.
			'arrow-left'      => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
			'arrow-right'     => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			'arrow-up'        => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>',
			'chevron-down'    => '<path d="m6 9 6 6 6-6"/>',
			'chevron-up'      => '<path d="m18 15-6-6-6 6"/>',
			'chevron-left'    => '<path d="m15 18-6-6 6-6"/>',
			'chevron-right'   => '<path d="m9 18 6-6-6-6"/>',
			'menu'            => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
			'close'           => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
			'search'          => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
			'filter'          => '<path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/>',
			'grid'            => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
			'list'            => '<path d="M8 6h12"/><path d="M8 12h12"/><path d="M8 18h12"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
			'plus'            => '<path d="M12 5v14"/><path d="M5 12h14"/>',
			'minus'           => '<path d="M5 12h14"/>',
			'external'        => '<path d="M14 4h6v6"/><path d="m20 4-8 8"/><path d="M18 14v4.5A1.5 1.5 0 0 1 16.5 20h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/>',
			'info'            => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8v.01"/>',
			'alert'           => '<path d="M12 4 2.8 20h18.4Z"/><path d="M12 9.5v4"/><path d="M12 17v.01"/>',
			'eye'             => '<path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
			'globe'           => '<circle cx="12" cy="12" r="9"/><path d="M3.5 12h17"/><path d="M12 3c2.4 2.4 3.6 5.4 3.6 9s-1.2 6.6-3.6 9c-2.4-2.4-3.6-5.4-3.6-9S9.6 5.4 12 3Z"/>',
			'share'           => '<circle cx="17.5" cy="6" r="2.5"/><circle cx="6.5" cy="12" r="2.5"/><circle cx="17.5" cy="18" r="2.5"/><path d="m8.8 10.8 6.4-3.6"/><path d="m8.8 13.2 6.4 3.6"/>',
			'calendar'        => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17"/><path d="M8 3.5V6"/><path d="M16 3.5V6"/>',
			'clock'           => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>',
			'download'        => '<path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 20h14"/>',
			'file'            => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5"/><path d="M9 13h6"/><path d="M9 17h4"/>',
			'tag'             => '<path d="M12.6 3.5H20v7.4L11 20 4 13Z"/><circle cx="16.5" cy="7.5" r="1.4"/>',
			'box'             => '<path d="m12 3 8 4.2v9.6L12 21l-8-4.2V7.2Z"/><path d="m4 7.4 8 4.3 8-4.3"/><path d="M12 11.7V21"/>',
			'layers'          => '<path d="m12 3 8 4.5-8 4.5-8-4.5Z"/><path d="m4 12 8 4.5 8-4.5"/><path d="m4 16.5 8 4.5 8-4.5"/>',
			'sparkle'         => '<path d="M12 3.5 13.8 9l5.7 1.8-5.7 1.8L12 18l-1.8-5.4L4.5 10.8 10.2 9Z"/>',
			'star'            => '<path d="m12 3.8 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 10l5.9-.9Z"/>',
			'award'           => '<circle cx="12" cy="9" r="5"/><path d="m8.6 13.5-1.1 7 4.5-2.5 4.5 2.5-1.1-7"/>',
			'shield'          => '<path d="M12 3.5 5.5 6v6c0 4 2.7 7 6.5 8.5 3.8-1.5 6.5-4.5 6.5-8.5V6Z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/>',
			'ruler'           => '<rect x="3" y="8" width="18" height="8" rx="1.5"/><path d="M7 8v3"/><path d="M11 8v4"/><path d="M15 8v3"/><path d="M19 8v4"/>',
			'lock'            => '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
			'check'           => '<path d="m5 13 4 4L19 7"/>',
			'check-circle'    => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
			'cube-3d'         => '<path d="M12 3 4 7.5v9L12 21l8-4.5v-9Z"/><path d="M4 7.5 12 12l8-4.5"/><path d="M12 12v9"/>',

			// Industrial / lighting.
			'bulb'            => '<path d="M9.5 17.5h5"/><path d="M10.5 21h3"/><path d="M12 3a6 6 0 0 0-3.6 10.8v3.7h7.2v-3.7A6 6 0 0 0 12 3Z"/>',
			'pendant'         => '<path d="M12 3v4"/><path d="M4.5 13.5a7.5 7.5 0 0 1 15 0Z"/><path d="M12 13.5v4.5"/><path d="M8.5 21h7"/>',
			'bolt'            => '<path d="M13 3 5 13h6l-1 8 8-10h-6Z"/>',
			'factory'         => '<path d="M3 20h18"/><path d="M3 20V9l5 3.5V9l5 3.5V9l5 3.5V20"/><path d="M8 20v-4h3v4"/>',
			'truck'           => '<path d="M3 6.5h10v9H3Z"/><path d="M13 9.5h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
			'wrench'          => '<path d="M15.5 3.5a5.5 5.5 0 0 0-4.9 8L4 18.1a2 2 0 0 0 2.8 2.8l6.6-6.6a5.5 5.5 0 0 0 6.9-7.2l-3 3-2.6-.6-.6-2.6Z"/>',
			'cog'             => '<circle cx="12" cy="12" r="3"/><path d="M12 2.8v2.4"/><path d="M12 18.8v2.4"/><path d="M4.5 4.5 6.2 6.2"/><path d="m17.8 17.8 1.7 1.7"/><path d="M2.8 12h2.4"/><path d="M18.8 12h2.4"/><path d="m4.5 19.5 1.7-1.7"/><path d="m17.8 6.2 1.7-1.7"/>',
			'palette'         => '<path d="M12 3.5a8.5 8.5 0 0 0 0 17c1.4 0 2-.9 2-1.8s-.6-1.7-1.4-2.2c-.7-.4-.3-1.5.5-1.5h1.9a5 5 0 0 0 5-5c0-3.6-3.6-6.5-8-6.5Z"/><circle cx="8" cy="10" r="1.1"/><circle cx="12" cy="7.5" r="1.1"/><circle cx="16" cy="10" r="1.1"/>',

			// People & contact.
			'user'            => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'users'           => '<circle cx="9" cy="9" r="3.4"/><path d="M2.8 20a6.2 6.2 0 0 1 12.4 0"/><path d="M16.5 6.2a3.4 3.4 0 0 1 0 6.6"/><path d="M17.6 14.4A6.2 6.2 0 0 1 21.2 20"/>',
			'headset'         => '<path d="M5 13v-1a7 7 0 0 1 14 0v1"/><rect x="3.5" y="12.5" width="3.5" height="5.5" rx="1.6"/><rect x="17" y="12.5" width="3.5" height="5.5" rx="1.6"/><path d="M20 18v.8a2.7 2.7 0 0 1-2.7 2.7H13"/>',
			'phone'           => '<path d="M6.5 3h3l1.5 4-2 1.5a12 12 0 0 0 6 6L16.5 12l4 1.5v3a2 2 0 0 1-2.2 2A17 17 0 0 1 4.5 5.2 2 2 0 0 1 6.5 3Z"/>',
			'mail'            => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
			'pin'             => '<path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
			'whatsapp'        => '<path d="M3.5 20.5l1.2-3.6A8.6 8.6 0 1 1 12 20.6a8.5 8.5 0 0 1-4.2-1.1Z"/><path d="M9.2 9.1c0 3.1 2.6 5.7 5.7 5.7.5 0 1-.6 1.2-1.4l-1.9-.9-.9 1.1a6.3 6.3 0 0 1-2.6-2.6l1.1-.9-.9-1.9c-.8.2-1.4.7-1.4 1.2Z"/>',
			'telegram'        => '<path d="M21 4 3 11l4.5 1.5L9 19l2.6-3.2L17 19Z"/><path d="m7.5 12.5 9-5.5-6 7"/>',
			'instagram'       => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17" cy="7" r="1"/>',
			'linkedin'        => '<rect x="3.5" y="3.5" width="17" height="17" rx="3"/><path d="M8 10v7"/><path d="M8 7.2v.1"/><path d="M12 17v-4a2.5 2.5 0 0 1 5 0v4"/>',

			// Urban-lighting vocabulary & commerce.
			'cable'           => '<path d="M3 7h4a5 5 0 0 1 5 5v0a5 5 0 0 0 5 5h4"/><circle cx="3.6" cy="7" r="1.4"/><circle cx="20.4" cy="17" r="1.4"/><circle cx="14" cy="4" r="1.6"/><circle cx="10" cy="20" r="1.6"/>',
			'tunnel'          => '<path d="M4 20V11a8 8 0 0 1 16 0v9"/><path d="M9 20v-8a3 3 0 0 1 6 0v8"/><path d="M2.5 20h19"/>',
			'tree'            => '<path d="M12 3 7 10h2.5L6 16h12l-3.5-6H17Z"/><path d="M12 16v5"/><path d="M9 21h6"/>',
			'sun'             => '<circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.4"/><path d="M12 19.1v2.4"/><path d="M2.5 12h2.4"/><path d="M19.1 12h2.4"/><path d="m5.2 5.2 1.7 1.7"/><path d="m17.1 17.1 1.7 1.7"/><path d="m5.2 18.8 1.7-1.7"/><path d="m17.1 6.9 1.7-1.7"/>',
			'hard-hat'        => '<path d="M3.5 17.5h17"/><path d="M5.5 17.5v-2a6.5 6.5 0 0 1 4-6V6.5h5V9.5a6.5 6.5 0 0 1 4 6v2"/><path d="M12 6.5v11"/>',
			'cart'            => '<path d="M3 4.5h2.2l2.3 10.2a1.8 1.8 0 0 0 1.8 1.4h7.8a1.8 1.8 0 0 0 1.8-1.4L21 8H6"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17.5" cy="19.5" r="1.4"/>',
			'credit-card'     => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path d="M2.5 10h19"/><path d="M6.5 14.5h3"/>',
			'building'        => '<path d="M5 20V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v14"/><path d="M15 10h3a2 2 0 0 1 2 2v8"/><path d="M3 20h18"/><path d="M8.5 8h3"/><path d="M8.5 12h3"/><path d="M8.5 16h3"/>',
			'sliders'         => '<path d="M4 8h10"/><path d="M18 8h2"/><path d="M4 16h4"/><path d="M12 16h8"/><circle cx="16" cy="8" r="2"/><circle cx="10" cy="16" r="2"/>',
			'map'             => '<path d="m3 6.5 6-2.5 6 2.5 6-2.5v13l-6 2.5-6-2.5-6 2.5Z"/><path d="M9 4v13"/><path d="M15 6.5v13"/>',
			'copy'            => '<rect x="8.5" y="8.5" width="12" height="12" rx="2"/><path d="M15.5 5.5v-1a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h1"/>',
			'quote'           => '<path d="M9 6.5c-3 1-4.5 3.4-4.5 6.8V17h5v-5.5H6.6c.2-1.7 1.1-3 2.9-3.8Z"/><path d="M19.5 6.5c-3 1-4.5 3.4-4.5 6.8V17h5v-5.5h-2.9c.2-1.7 1.1-3 2.9-3.8Z"/>',
			'play'            => '<circle cx="12" cy="12" r="9"/><path d="m10 8.5 6 3.5-6 3.5Z"/>',
			'percent'         => '<path d="m6 18 12-12"/><circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>',
			'refresh'         => '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 5.5V11h-5.5"/>',
			'arrow-down'      => '<path d="M12 5v14"/><path d="m5 12 7 7 7-7"/>',
			'route'           => '<circle cx="6.5" cy="18.5" r="2.5"/><circle cx="17.5" cy="5.5" r="2.5"/><path d="M15 18.5h-4a4 4 0 0 1 0-8h4a4 4 0 0 0 0-8"/>',
			'certificate'     => '<circle cx="12" cy="10" r="5.5"/><path d="m9 14.5-1 6.5 4-2.2 4 2.2-1-6.5"/>',
			'chat'            => '<path d="M4 5.5h16v11H9l-5 3.5Z"/><path d="M8 9.5h8"/><path d="M8 12.5h5"/>',
			'trash'           => '<path d="M4.5 7h15"/><path d="M9 7V4.5h6V7"/><path d="M6.5 7l1 13h9l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/>',
		);
	}
}
