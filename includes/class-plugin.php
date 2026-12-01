<?php
/**
 * Bootstrap: hängt die Teile des Plugins an WordPress.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Einstiegspunkt des Plugins.
 */
final class Plugin {

	/**
	 * Registriert alle Hooks. Auf der Website lädt das Plugin nichts außer dem Skript von FallDirekt, und das nur auf Seiten
	 * mit einer Einbindung.
	 */
	public static function boot(): void {
		add_action( 'init', array( Upgrade::class, 'maybe_run' ), 5 );
		add_action( 'init', array( self::class, 'init' ) );
		Assets::hooks();
		Frontend::hooks();
		Connector::hooks();
		register_deactivation_hook( FALLDIREKT_PLUGIN_FILE, array( self::class, 'deactivate' ) );
		if ( is_admin() ) {
			Settings::hooks();
		}
	}

	/**
	 * Shortcode und Block. Übersetzungen lädt WordPress selbst (Textdomain falldirekt, Ordner languages).
	 */
	public static function init(): void {
		Shortcode::register();
		Block::register();
	}

	/**
	 * Beim Deaktivieren die Auffrischung abbestellen; Einstellungen bleiben (gelöscht wird erst beim Deinstallieren).
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Connector::REFRESH_HOOK );
	}

	/**
	 * Adresse von FallDirekt ohne Schrägstrich am Ende (Konstante FALLDIREKT_ORIGIN, Standard https://falldirekt.de).
	 * Ein ungültiger Wert fällt auf die feste Adresse zurück.
	 */
	public static function origin(): string {
		$fallback = 'https://falldirekt.de';
		$value    = is_string( FALLDIREKT_ORIGIN ) ? FALLDIREKT_ORIGIN : $fallback;
		$parts    = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) ) {
			return $fallback;
		}
		$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . $port;
	}

	/**
	 * Seite „Eigener Einstieg → WordPress-Plugin“ im Kanzleiportal. Das Portal liegt unter „kanzlei.“ vor der Adresse von
	 * FallDirekt (https://kanzlei.falldirekt.de); nur für Tests per wp-config.php über FALLDIREKT_PORTAL_ORIGIN abweichend.
	 * Ohne https und ohne Konstante kein Link (leerer Text).
	 */
	public static function portal_url(): string {
		$path = '/app/einstieg#wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Anker der Seite im Kanzleiportal.
		if ( defined( 'FALLDIREKT_PORTAL_ORIGIN' ) && is_string( FALLDIREKT_PORTAL_ORIGIN ) ) {
			$parts = wp_parse_url( FALLDIREKT_PORTAL_ORIGIN );
			if ( is_array( $parts ) && ! empty( $parts['host'] ) && in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) ) {
				$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
				return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . $port . $path;
			}
		}
		$origin = self::origin();
		return 0 === strpos( $origin, 'https://' ) ? 'https://kanzlei.' . substr( $origin, 8 ) . $path : '';
	}
}
