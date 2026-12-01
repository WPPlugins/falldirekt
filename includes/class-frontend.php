<?php
/**
 * Website: die Schaltfläche am Bildschirmrand auf allen Seiten, wenn sie eingeschaltet ist (aus FallDirekt oder in WordPress). Vor dem Klick lädt nur das Skript von FallDirekt;
 * das Plugin selbst setzt keine Cookies, speichert nichts im Browser und zählt nichts.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Ausgabe auf der Website.
 */
final class Frontend {

	/**
	 * Hooks.
	 */
	public static function hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_floating' ) );
		add_action( 'wp_footer', array( self::class, 'render_floating' ), 5 );
	}

	/**
	 * Ob die Website den Einstieg zeigen kann: verbunden und bei FallDirekt freigeschaltet.
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	public static function ready( array $settings ): bool {
		return Options::is_connected( $settings ) && ! empty( $settings['available'] );
	}

	/**
	 * Ob der schwebende Knopf auf dieser Seite erscheint.
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	private static function floating_wanted( array $settings ): bool {
		return self::ready( $settings ) && ! empty( $settings['floating_enabled'] ) && ! is_admin() && ! is_feed() && ! is_embed();
	}

	/**
	 * Skript für den schwebenden Knopf laden.
	 */
	public static function enqueue_floating(): void {
		if ( self::floating_wanted( Options::effective() ) ) {
			Assets::enqueue();
		}
	}

	/**
	 * Platzhalter des schwebenden Knopfs am Ende der Seite.
	 */
	public static function render_floating(): void {
		$settings = Options::effective();
		if ( ! self::floating_wanted( $settings ) ) {
			return;
		}
		// Snippet escapt jedes Attribut mit esc_attr.
		echo Snippet::floating_once( (string) $settings['slug'], self::floating_options( $settings ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Einstellungen der Schaltfläche am Bildschirmrand für den Platzhalter.
	 *
	 * @param array<string, mixed> $settings Wirksame Einstellungen (Options::effective).
	 * @return array<string, mixed>
	 */
	public static function floating_options( array $settings ): array {
		return array(
			'text'   => $settings['floating_text'],
			'side'   => $settings['floating_side'],
			'offset' => $settings['floating_offset'],
			'color'  => $settings['accent_color'],
			'hint'   => ! empty( $settings['floating_hint_enabled'] ) ? $settings['floating_hint'] : '',
			'label'  => $settings['floating_label'] ?? '',
		);
	}
}
