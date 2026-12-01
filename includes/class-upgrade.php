<?php
/**
 * Aktualisierung bestehender Installationen. Ab 1.2.0 übernimmt das Plugin Art, Beschriftung und Seite der Schaltfläche aus
 * FallDirekt; bestehende Installationen übernehmen sie nur, wenn die Kanzlei in WordPress nichts daran geändert hat.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Einmalige Schritte je Versionssprung.
 */
final class Upgrade {

	public const VERSION_OPTION = 'falldirekt_version';

	/**
	 * Läuft bei jedem Aufruf, tut aber nur nach einem Versionswechsel etwas.
	 */
	public static function maybe_run(): void {
		$stored = (string) get_option( self::VERSION_OPTION, '' );
		if ( FALLDIREKT_VERSION === $stored ) {
			return;
		}
		update_option( self::VERSION_OPTION, FALLDIREKT_VERSION, true );
		if ( '' === $stored || version_compare( $stored, '1.2.0', '<' ) ) {
			self::to_1_2_0();
		}
	}

	/**
	 * 1.2.0: „Aus FallDirekt übernehmen“ nur, wenn die Darstellung unverändert ist; Auffrischung zweimal täglich und gleich einmal.
	 */
	private static function to_1_2_0(): void {
		$stored = get_option( Options::NAME, null );
		if ( ! is_array( $stored ) || array_key_exists( 'follow_remote', $stored ) ) {
			// Neue Installation (Standard: übernehmen) oder schon umgestellt.
			return;
		}
		$settings                  = Options::get();
		$settings['follow_remote'] = self::untouched( $settings );
		Options::save( $settings );
		if ( Options::is_connected( $settings ) ) {
			Connector::schedule();
			// Die Darstellung holt der nächste Cron-Lauf bzw. der nächste Aufruf der Einstellungsseite (Connector::refresh_if_stale).
			wp_schedule_single_event( time(), Connector::REFRESH_HOOK );
		}
	}

	/**
	 * Unverändert heißt: Texte, Seite und Voreinstellung für Block und Shortcode wie nach dem ersten Verbinden. War die Schaltfläche
	 * am Bildschirmrand aus und nutzt die Website schon den Block oder den Shortcode, hat die Kanzlei sich bewusst dafür entschieden.
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	public static function untouched( array $settings ): bool {
		$defaults = Options::defaults();
		foreach ( array( 'button_text', 'floating_text', 'floating_side', 'mode' ) as $field ) {
			if ( $settings[ $field ] !== $defaults[ $field ] ) {
				return false;
			}
		}
		return ! empty( $settings['floating_enabled'] ) || ! self::content_uses_plugin();
	}

	/**
	 * Ob Beiträge oder Seiten schon den Block „FallDirekt“ oder den Shortcode enthalten.
	 */
	public static function content_uses_plugin(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- einmalig beim Update.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision', 'attachment') AND (post_content LIKE %s OR post_content LIKE %s) LIMIT 1",
				'%' . $wpdb->esc_like( '<!-- wp:falldirekt/' ) . '%',
				'%' . $wpdb->esc_like( '[falldirekt' ) . '%'
			)
		);
		return null !== $found;
	}
}
