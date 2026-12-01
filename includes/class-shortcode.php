<?php
/**
 * Shortcode [falldirekt art="button|inline|rechner" rechner="bussgeld|abfindung|kosten" text="…"]. Ohne Angaben gilt die
 * Standard-Darstellung aus den Einstellungen. Die Kanzlei kommt immer aus der Verbindung, nie aus dem Shortcode.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode für Seiten, Beiträge und Page-Builder.
 */
final class Shortcode {

	public const TAG = 'falldirekt';

	/**
	 * Registrieren.
	 */
	public static function register(): void {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/**
	 * Platzhalter für die gewünschte Art; ohne Verbindung nichts.
	 *
	 * @param array<string, string>|string $atts Attribute.
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'art'     => '',
				'rechner' => '',
				'text'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);
		return self::placeholder( (string) $atts['art'], (string) $atts['rechner'], (string) $atts['text'] );
	}

	/**
	 * Gemeinsam für Shortcode und Block: Art, Rechner und Text gegen die Einstellungen auflösen und das Skript laden.
	 *
	 * @param string $art     button, inline, rechner oder leer.
	 * @param string $rechner bussgeld, abfindung, kosten oder leer.
	 * @param string $text    Beschriftung der Schaltfläche oder leer.
	 */
	public static function placeholder( string $art, string $rechner, string $text ): string {
		$settings = Options::effective();
		if ( ! Frontend::ready( $settings ) ) {
			return '';
		}
		$slug = (string) $settings['slug'];
		$mode = '' === $art ? (string) $settings['mode'] : Options::mode( $art );
		switch ( $mode ) {
			case 'inline':
				$html = Snippet::inline( $slug );
				break;
			case 'rechner':
				$html = Snippet::calculator( $slug, '' === $rechner ? (string) $settings['calculator'] : $rechner );
				break;
			default:
				// Ein Text im Shortcode oder Block gilt genau so; sonst die Beschriftung aus den Einstellungen bzw. aus FallDirekt.
				$own  = Options::text( $text, Options::TEXT_MAX );
				$html = '' === $own
					? Snippet::button( $slug, (string) $settings['button_text'], (string) $settings['accent_color'], (string) $settings['button_label'] )
					: Snippet::button( $slug, $own, (string) $settings['accent_color'] );
		}
		if ( '' !== $html ) {
			Assets::enqueue();
		}
		return $html;
	}
}
