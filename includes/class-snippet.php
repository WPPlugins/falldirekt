<?php
/**
 * Platzhalter für v1.js. Die einzige Stelle, die Markup für die Website baut; das Ergebnis entspricht Zeichen für Zeichen
 * dem Code aus dem Kanzleiportal (frontend/apps/firm/src/lib/entry-snippets.ts), geprüft mit derselben Fixture-Datei.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Baut die Platzhalter `<div data-falldirekt="…" data-kanzlei="…">`.
 */
final class Snippet {

	/**
	 * Ob auf dieser Seite schon ein schwebender Knopf ausgegeben wurde (das Skript zeigt ohnehin höchstens einen).
	 *
	 * @var bool
	 */
	private static bool $floating_rendered = false;

	/**
	 * Schaltfläche, die den Einstieg in einem Fenster über der Seite öffnet. Die Kanzleifarbe steht im Platzhalter, damit die
	 * Schaltfläche nicht erst nach dem Abruf umspringt; ohne ausreichenden Kontrast fehlt sie (das Skript zeigt Petrol).
	 *
	 * @param string $slug  Kanzlei-Kennung.
	 * @param string $text  Beschriftung.
	 * @param string $color Kanzleifarbe aus der Verbindung.
	 * @param string $label Beschriftung für `data-beschriftung` (wechselnd, fall, foto, einschaetzung, eigen) oder leer.
	 */
	public static function button( string $slug, string $text, string $color = '', string $label = '' ): string {
		$color = Options::accessible_color( $color );
		$label = Options::label( $label );
		return self::element(
			array(
				'data-falldirekt'   => 'button',
				'data-kanzlei'      => $slug,
				'data-beschriftung' => '' === $label ? null : $label,
				'data-text'         => $text,
				'data-farbe'        => '' === $color ? null : $color,
			)
		);
	}

	/**
	 * Einstieg direkt in der Seite.
	 *
	 * @param string $slug Kanzlei-Kennung.
	 */
	public static function inline( string $slug ): string {
		return self::element(
			array(
				'data-falldirekt' => 'inline',
				'data-kanzlei'    => $slug,
			)
		);
	}

	/**
	 * Rechner; der Bußgeldrechner ist der Standard und bekommt kein data-art (wie im Portal seit ADR-0070).
	 *
	 * @param string $slug       Kanzlei-Kennung.
	 * @param string $calculator bussgeld, abfindung oder kosten.
	 */
	public static function calculator( string $slug, string $calculator ): string {
		$calculator = Options::calculator( $calculator );
		return self::element(
			array(
				'data-falldirekt' => 'rechner',
				'data-kanzlei'    => $slug,
				'data-art'        => 'bussgeld' === $calculator ? null : $calculator,
			)
		);
	}

	/**
	 * Schwebender Knopf (Nachtrag ADR-0070). Text, Seite, Abstand, Farbe und Hinweis stehen im Platzhalter, damit das Skript vor
	 * dem Klick nichts abfragen muss.
	 *
	 * @param string $slug    Kanzlei-Kennung.
	 * @param array  $options text, side, offset, color, hint, label.
	 */
	public static function floating( string $slug, array $options ): string {
		$text  = Options::text( $options['text'] ?? '', Options::TEXT_MAX );
		$hint  = Options::text( $options['hint'] ?? '', Options::HINT_MAX );
		$color = Options::accessible_color( $options['color'] ?? '' );
		$label = Options::label( $options['label'] ?? '' );
		return self::element(
			array(
				'data-falldirekt'   => 'schwebend',
				'data-kanzlei'      => $slug,
				'data-beschriftung' => '' === $label ? null : $label,
				'data-text'         => '' === $text ? null : $text,
				'data-seite'        => 'left' === Options::side( $options['side'] ?? 'right' ) ? 'links' : 'rechts',
				'data-abstand'      => (string) Options::offset( $options['offset'] ?? Options::OFFSET_DEFAULT ),
				'data-farbe'        => '' === $color ? null : $color,
				'data-hinweis'      => '' === $hint ? null : $hint,
			)
		);
	}

	/**
	 * Schwebender Knopf höchstens einmal je Seitenaufruf; ein zweiter Aufruf ergibt nichts.
	 *
	 * @param string $slug    Kanzlei-Kennung.
	 * @param array  $options Wie floating().
	 */
	public static function floating_once( string $slug, array $options ): string {
		if ( self::$floating_rendered ) {
			return '';
		}
		$html                    = self::floating( $slug, $options );
		self::$floating_rendered = '' !== $html;
		return $html;
	}

	/**
	 * Nur für Tests: Zustand eines Seitenaufrufs zurücksetzen.
	 */
	public static function reset(): void {
		self::$floating_rendered = false;
	}

	/**
	 * Ein leeres div mit den Attributen in fester Reihenfolge; ohne gültige Kennung nichts.
	 *
	 * @param array<string, string|null> $attributes Attribute, null lässt eines weg.
	 */
	private static function element( array $attributes ): string {
		if ( '' === Options::slug( $attributes['data-kanzlei'] ?? '' ) ) {
			return '';
		}
		$parts = array();
		foreach ( $attributes as $name => $value ) {
			if ( null !== $value ) {
				$parts[] = $name . '="' . esc_attr( $value ) . '"';
			}
		}
		return '<div ' . implode( ' ', $parts ) . '></div>';
	}
}
