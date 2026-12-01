<?php
/**
 * Das Skript von FallDirekt. Es wird nur auf Seiten mit einer Einbindung geladen, einmal je Seite, asynchron, ohne
 * Versionsparameter, ohne Cookies (crossorigin="anonymous") und ohne Referrer (Nachtrag ADR-0070, ADR-0097).
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung und Attribute des Skript-Tags.
 */
final class Assets {

	public const HANDLE = 'falldirekt-embed';

	/**
	 * Hooks.
	 */
	public static function hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'register' ), 5 );
		add_filter( 'wp_script_attributes', array( self::class, 'attributes' ) );
	}

	/**
	 * Adresse des Skripts.
	 */
	public static function script_url(): string {
		return Plugin::origin() . '/einbetten/v1.js';
	}

	/**
	 * Registriert das Skript (ohne es zu laden). Version null: keine ?ver=-Angabe, die Datei ist für jede Anfrage dieselbe.
	 */
	public static function register(): void {
		if ( wp_script_is( self::HANDLE, 'registered' ) ) {
			return;
		}
		// v1.js ist im Pfad versioniert und nimmt keine Parameter an.
		// phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_script(
			self::HANDLE,
			self::script_url(),
			array(),
			null,
			array(
				'in_footer' => true,
				'strategy'  => 'async',
			)
		);
		// phpcs:enable WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}

	/**
	 * Lädt das Skript auf dieser Seite; mehrfacher Aufruf lädt es trotzdem nur einmal.
	 */
	public static function enqueue(): void {
		self::register();
		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * Ohne Cookies und ohne Adresse der Seite laden; die Route von FallDirekt antwortet mit Access-Control-Allow-Origin: *.
	 *
	 * @param array<string, mixed> $attributes Attribute des Skript-Tags.
	 * @return array<string, mixed>
	 */
	public static function attributes( $attributes ) {
		if ( is_array( $attributes ) && ( $attributes['id'] ?? '' ) === self::HANDLE . '-js' ) {
			$attributes['crossorigin']    = 'anonymous';
			$attributes['referrerpolicy'] = 'no-referrer';
		}
		return $attributes;
	}
}
