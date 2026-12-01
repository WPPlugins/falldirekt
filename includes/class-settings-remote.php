<?php
/**
 * Karte „Darstellung aus FallDirekt“ auf der Einstellungsseite (Nachtrag ADR-0097): was FallDirekt für die Schaltfläche
 * eingestellt hat, „Aus FallDirekt übernehmen (empfohlen)“ und „Jetzt aktualisieren“. Alles escapt.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Ausgabe der Karte und des Formulars „Jetzt aktualisieren“.
 */
final class Settings_Remote {

	public const REFRESH_FORM = 'fd-refresh';

	/**
	 * Karte innerhalb des Einstellungsformulars. Der Knopf „Jetzt aktualisieren“ gehört zum eigenen Formular darunter
	 * (Attribut form), weil Formulare nicht geschachtelt werden dürfen.
	 *
	 * @param array<string, mixed> $settings Gespeicherte Einstellungen (nicht die wirksamen).
	 */
	public static function card( array $settings ): void {
		$remote = Options::remote( $settings['remote'] ?? null );
		echo '<section class="fd-card" aria-labelledby="fd-remote-title">';
		echo '<h2 id="fd-remote-title">' . esc_html__( 'Darstellung aus FallDirekt', 'falldirekt' ) . '</h2>';
		if ( array() === $remote ) {
			echo '<p>' . esc_html__( 'Von FallDirekt liegt noch keine Darstellung vor. Bis dahin gelten die Einstellungen unten.', 'falldirekt' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'So ist die Schaltfläche Ihrer digitalen Mandatsannahme in FallDirekt eingestellt:', 'falldirekt' ) . '</p>';
			echo '<dl class="fd-facts" data-testid="fd-remote">';
			printf( '<div><dt>%s</dt><dd data-fd-remote="mode">%s</dd></div>', esc_html__( 'Art', 'falldirekt' ), esc_html( self::mode_text( $remote['mode'] ) ) );
			printf( '<div><dt>%s</dt><dd data-fd-remote="label">%s</dd></div>', esc_html__( 'Beschriftung', 'falldirekt' ), esc_html( self::label_text( $remote ) ) );
			if ( 'schwebend' === $remote['mode'] ) {
				printf( '<div><dt>%s</dt><dd data-fd-remote="side">%s</dd></div>', esc_html__( 'Seite', 'falldirekt' ), 'left' === $remote['side'] ? esc_html__( 'Links', 'falldirekt' ) : esc_html__( 'Rechts', 'falldirekt' ) );
			}
			echo '</dl>';
		}
		echo '<p><label><input type="checkbox" name="' . esc_attr( Options::NAME ) . '[follow_remote]" value="1"' . ( array() === $remote ? '' : ' data-fd-follow' ) . ' ' . checked( ! empty( $settings['follow_remote'] ), true, false ) . '> <strong>' . esc_html__( 'Aus FallDirekt übernehmen (empfohlen)', 'falldirekt' ) . '</strong></label></p>';
		echo '<p class="description">' . esc_html__( 'Art, Beschriftung und Seite kommen dann aus FallDirekt, und Änderungen dort erscheinen ohne weiteren Schritt auf Ihrer Website. Ausgeschaltet gelten Ihre Einstellungen unten. Farbe und Name kommen immer aus FallDirekt.', 'falldirekt' ) . '</p>';
		$refreshed = (int) ( $settings['refreshed_at'] ?? 0 );
		echo '<p class="fd-actions">';
		printf( '<button type="submit" form="%s" class="button">%s</button> ', esc_attr( self::REFRESH_FORM ), esc_html__( 'Jetzt aktualisieren', 'falldirekt' ) );
		if ( $refreshed > 0 ) {
			/* translators: %s: Datum und Uhrzeit */
			printf( '<span class="description">%s</span>', esc_html( sprintf( __( 'Zuletzt abgeglichen am %s. FallDirekt wird zweimal täglich abgefragt.', 'falldirekt' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $refreshed ) ) ) );
		}
		echo '</p></section>';
	}

	/**
	 * Eigenes Formular für „Jetzt aktualisieren“, nach dem Einstellungsformular.
	 */
	public static function refresh_form(): void {
		printf( '<form id="%s" method="post" action="%s" hidden>', esc_attr( self::REFRESH_FORM ), esc_url( admin_url( 'admin-post.php' ) ) );
		echo '<input type="hidden" name="action" value="' . esc_attr( Settings::REFRESH ) . '">';
		wp_nonce_field( Settings::REFRESH );
		echo '</form>';
	}

	/**
	 * Hinweis über den Feldern, die mit „Aus FallDirekt übernehmen“ nur Anzeige sind (admin.js blendet ihn beim Umschalten um).
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	public static function followed_note( array $settings ): void {
		echo '<p class="fd-follow-note" data-fd-follow-note' . ( Options::follows_remote( $settings ) ? '' : ' hidden' ) . '><span aria-hidden="true">ⓘ</span> ' . esc_html__( 'Diese Angaben kommen aus FallDirekt. Zum Ändern schalten Sie oben „Aus FallDirekt übernehmen“ aus.', 'falldirekt' ) . '</p>';
	}

	/**
	 * Art in Worten.
	 *
	 * @param string $mode schwebend, button oder inline.
	 */
	public static function mode_text( string $mode ): string {
		switch ( $mode ) {
			case 'button':
				return __( 'Schaltfläche an der Stelle des Blocks „FallDirekt“', 'falldirekt' );
			case 'inline':
				return __( 'Fallaufnahme direkt in der Seite, an der Stelle des Blocks „FallDirekt“', 'falldirekt' );
			default:
				return __( 'Schaltfläche am Bildschirmrand, auf jeder Seite', 'falldirekt' );
		}
	}

	/**
	 * Beschriftung in Worten; „wechselnd“ nennt die drei Texte, zwischen denen das Skript je Seitenaufruf wählt.
	 *
	 * @param array{label: string, text: string} $remote Darstellung aus FallDirekt.
	 */
	public static function label_text( array $remote ): string {
		if ( 'wechselnd' === $remote['label'] ) {
			return __( 'Wechselnd: „Fall schildern“, „Schreiben fotografieren“ oder „Ersteinschätzung anfragen“', 'falldirekt' );
		}
		/* translators: %s: Text der Schaltfläche */
		return sprintf( __( '„%s“', 'falldirekt' ), $remote['text'] );
	}
}
