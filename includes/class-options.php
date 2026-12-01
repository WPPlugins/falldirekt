<?php
/**
 * Einstellungen des Plugins: Verbindung (nur von FallDirekt, nie eingetippt), Darstellung aus FallDirekt (ab 1.2.0) und die
 * eigene Darstellung in WordPress. Dieselben Grenzen wie der Code-Konfigurator im Kanzleiportal (entry-snippets.ts) und das
 * Skript v1.js.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Eine Option `falldirekt_settings`, ohne Geheimnisse: Kennung, Name, Farbe, Website und Darstellung. Mit „Aus FallDirekt
 * übernehmen“ (`follow_remote`) gelten Art, Beschriftung und Seite der Schaltfläche aus FallDirekt (`remote`); sonst die
 * eigenen Felder. Abstand, Hinweis und Rechner stellt die Kanzlei immer in WordPress ein.
 */
final class Options {

	public const NAME = 'falldirekt_settings';

	public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
	public const SLUG_MAX     = 80;

	public const TEXT_MAX       = 32;
	public const HINT_MAX       = 80;
	public const OFFSET_MIN     = 16;
	public const OFFSET_MAX     = 160;
	public const OFFSET_DEFAULT = 20;
	public const MIN_CONTRAST   = 4.5;

	/** Arten für Shortcode und Block; der schwebende Knopf läuft über die Einstellungen. */
	public const MODES = array( 'button', 'inline', 'rechner' );

	/** Rechner (ADR-0077); Bußgeld ist der Standard und bekommt im Code kein data-art. */
	public const CALCULATORS = array( 'bussgeld', 'abfindung', 'kosten' );

	/** Beschriftungen der Schaltfläche (`data-beschriftung`, ADR-0108); „wechselnd“ zieht das Skript je Seitenaufruf. */
	public const LABELS = array( 'wechselnd', 'fall', 'foto', 'einschaetzung', 'eigen' );

	/** Felder, die nur aus der Antwort von FallDirekt kommen und die die Einstellungsseite nie überschreibt. */
	public const CONNECTION_FIELDS = array( 'slug', 'firm_name', 'accent_color', 'origin', 'connected_at', 'refreshed_at', 'available', 'remote' );

	/** Felder, die mit „Aus FallDirekt übernehmen“ aus FallDirekt kommen; lokal bleiben sie gespeichert, falls die Kanzlei umschaltet. */
	public const FOLLOWED_FIELDS = array( 'floating_enabled', 'floating_side', 'floating_text', 'button_text', 'mode' );

	/**
	 * Standardwerte. Die Texte sind die Vorgaben des Kanzleiportals.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'slug'                  => '',
			'firm_name'             => '',
			'accent_color'          => '',
			'origin'                => '',
			'connected_at'          => 0,
			'refreshed_at'          => 0,
			'available'             => true,
			'remote'                => array(),
			'follow_remote'         => true,
			'mode'                  => 'button',
			'calculator'            => 'bussgeld',
			'button_text'           => __( 'Fall online schildern', 'falldirekt' ),
			'floating_enabled'      => false,
			'floating_side'         => 'right',
			'floating_offset'       => self::OFFSET_DEFAULT,
			'floating_text'         => __( 'Fall schildern', 'falldirekt' ),
			'floating_hint_enabled' => false,
			'floating_hint'         => __( 'Rechtliche Frage? Schildern Sie Ihren Fall hier online.', 'falldirekt' ),
		);
	}

	/**
	 * Wirksame Einstellungen: gespeicherte Werte über den Standardwerten.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$stored = get_option( self::NAME, array() );
		return array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Verbunden heißt: Es gibt eine gültige Kennung aus einer Verbindung.
	 *
	 * @param array<string, mixed>|null $settings Einstellungen; null liest sie.
	 */
	public static function is_connected( ?array $settings = null ): bool {
		$settings = $settings ?? self::get();
		return '' !== self::slug( $settings['slug'] ?? '' );
	}

	/**
	 * Speichert die Einstellungen am Settings-API-Filter vorbei (für Verbinden, Trennen und Auffrischen).
	 *
	 * @param array<string, mixed> $settings Vollständige Einstellungen.
	 */
	public static function save( array $settings ): void {
		remove_filter( 'sanitize_option_' . self::NAME, array( self::class, 'sanitize' ) );
		update_option( self::NAME, $settings, true );
		add_filter( 'sanitize_option_' . self::NAME, array( self::class, 'sanitize' ) );
	}

	/**
	 * Vorbelegter Verbindungscode aus config.php (nur im ZIP aus dem Kanzleiportal; enthält nichts außer dem Code).
	 */
	public static function preset_code(): string {
		$file = FALLDIREKT_PLUGIN_DIR . '/config.php';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$config = include $file;
		return is_array( $config ) && isset( $config['code'] ) ? self::code( $config['code'] ) : '';
	}

	/**
	 * Verbindungscode in der Form FD-XXXX-XXXX-XXXX (tolerant wie die API: klein, Leerzeichen, ohne Präfix); sonst leer.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function code( $value ): string {
		$raw = strtoupper( (string) preg_replace( '/[\s\-\x{2010}-\x{2013}]+/u', '', is_scalar( $value ) ? (string) $value : '' ) );
		if ( 14 === strlen( $raw ) && str_starts_with( $raw, 'FD' ) ) {
			$raw = substr( $raw, 2 );
		}
		$raw = strtr(
			$raw,
			array(
				'O' => '0',
				'I' => '1',
				'L' => '1',
			)
		);
		if ( 1 !== preg_match( '/^[0-9A-HJKMNP-TV-Z]{12}$/', $raw ) ) {
			return '';
		}
		return 'FD-' . substr( $raw, 0, 4 ) . '-' . substr( $raw, 4, 4 ) . '-' . substr( $raw, 8, 4 );
	}

	/**
	 * Kanzlei-Kennung: Kleinbuchstaben, Ziffern und Bindestriche wie bei FallDirekt; sonst leer.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function slug( $value ): string {
		$slug = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );
		if ( strlen( $slug ) > self::SLUG_MAX || 1 !== preg_match( self::SLUG_PATTERN, $slug ) ) {
			return '';
		}
		return $slug;
	}

	/**
	 * Einzeiliger Text: ohne HTML, Leerraum zusammengefasst, auf die Höchstlänge gekürzt (wie normalizeFloating).
	 *
	 * @param mixed $value Eingabe.
	 * @param int   $max   Höchstlänge in Zeichen.
	 */
	public static function text( $value, int $max ): string {
		$text = wp_strip_all_tags( is_scalar( $value ) ? (string) $value : '' );
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		return mb_substr( $text, 0, $max );
	}

	/**
	 * Abstand zum unteren Rand in Pixeln, auf 16–160 begrenzt; Unlesbares ergibt 20.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function offset( $value ): int {
		if ( ! is_numeric( $value ) ) {
			return self::OFFSET_DEFAULT;
		}
		return (int) round( min( self::OFFSET_MAX, max( self::OFFSET_MIN, (float) $value ) ) );
	}

	/**
	 * Seite des schwebenden Knopfs.
	 *
	 * @param mixed $value Eingabe (right/left oder rechts/links).
	 */
	public static function side( $value ): string {
		return in_array( $value, array( 'left', 'links' ), true ) ? 'left' : 'right';
	}

	/**
	 * Art der Einbindung; Unbekanntes ergibt die Schaltfläche.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function mode( $value ): string {
		return in_array( $value, self::MODES, true ) ? (string) $value : 'button';
	}

	/**
	 * Rechner; Unbekanntes ergibt den Bußgeldrechner.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function calculator( $value ): string {
		return in_array( $value, self::CALCULATORS, true ) ? (string) $value : 'bussgeld';
	}

	/**
	 * Farbe als #rrggbb in Kleinbuchstaben (auch #rgb und ohne #), sonst leer.
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function hex( $value ): string {
		$hex = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );
		if ( '' !== $hex && '#' !== $hex[0] ) {
			$hex = '#' . $hex;
		}
		if ( 1 === preg_match( '/^#[0-9a-f]{3}$/', $hex ) ) {
			$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
		}
		return 1 === preg_match( '/^#[0-9a-f]{6}$/', $hex ) ? $hex : '';
	}

	/**
	 * Beschriftung für `data-beschriftung`; Unbekanntes ergibt leer (dann nur `data-text`).
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function label( $value ): string {
		return in_array( $value, self::LABELS, true ) ? (string) $value : '';
	}

	/**
	 * Darstellung aus der Antwort von FallDirekt (`display`): Art, Beschriftung, Text und Seite, geprüft wie eigene Eingaben.
	 * Ohne gültige Art leer; dann gilt die eigene Darstellung.
	 *
	 * @param mixed $value Wert aus der Antwort.
	 * @return array{mode: string, label: string, text: string, side: string, preset: bool}|array{}
	 */
	public static function remote( $value ): array {
		if ( ! is_array( $value ) || ! in_array( $value['mode'] ?? '', array( 'schwebend', 'button', 'inline' ), true ) ) {
			return array();
		}
		$text = self::text( $value['text'] ?? '', self::TEXT_MAX );
		return array(
			'mode'   => (string) $value['mode'],
			'label'  => self::label( $value['label'] ?? '' ),
			'text'   => '' === $text ? __( 'Fall schildern', 'falldirekt' ) : $text,
			'side'   => self::side( $value['side'] ?? 'right' ),
			'preset' => ! empty( $value['preset'] ),
		);
	}

	/**
	 * Ob die Darstellung gerade aus FallDirekt kommt: übernehmen ist an und FallDirekt hat eine geliefert.
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	public static function follows_remote( array $settings ): bool {
		return ! empty( $settings['follow_remote'] ) && array() !== self::remote( $settings['remote'] ?? null );
	}

	/**
	 * Wirksame Darstellung: mit „Aus FallDirekt übernehmen“ Art, Beschriftung, Text und Seite aus FallDirekt, sonst die eigenen
	 * Felder. Zusätzlich `floating_label` und `button_label` (leer = ohne `data-beschriftung`).
	 *
	 * @param array<string, mixed>|null $settings Einstellungen; null liest sie.
	 * @return array<string, mixed>
	 */
	public static function effective( ?array $settings = null ): array {
		$settings                   = $settings ?? self::get();
		$settings['floating_label'] = '';
		$settings['button_label']   = '';
		if ( ! self::follows_remote( $settings ) ) {
			return $settings;
		}
		$remote = self::remote( $settings['remote'] );

		$settings['floating_enabled'] = 'schwebend' === $remote['mode'];
		$settings['floating_side']    = $remote['side'];
		$settings['floating_text']    = $remote['text'];
		$settings['floating_label']   = $remote['label'];
		$settings['button_text']      = $remote['text'];
		$settings['button_label']     = $remote['label'];
		if ( 'schwebend' !== $remote['mode'] ) {
			$settings['mode'] = $remote['mode'];
		}
		return $settings;
	}

	/**
	 * Kontrast gegen Weiß nach WCAG 2.2, ungerundet (dieselbe Formel wie BrandColor der API); null bei ungültiger Farbe.
	 *
	 * @param string $value Farbe.
	 */
	public static function contrast( string $value ): ?float {
		$hex = self::hex( $value );
		if ( '' === $hex ) {
			return null;
		}
		$channel   = static function ( int $offset ) use ( $hex ): float {
			$c = hexdec( substr( $hex, $offset, 2 ) ) / 255;
			return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		};
		$luminance = 0.2126 * $channel( 1 ) + 0.7152 * $channel( 3 ) + 0.0722 * $channel( 5 );
		return 1.05 / ( $luminance + 0.05 );
	}

	/**
	 * Farbe nur, wenn sie gegen Weiß 4,5 : 1 hält; sonst leer (das Skript zeigt dann Petrol).
	 *
	 * @param mixed $value Eingabe.
	 */
	public static function accessible_color( $value ): string {
		$hex      = self::hex( $value );
		$contrast = '' === $hex ? null : self::contrast( $hex );
		return null !== $contrast && $contrast >= self::MIN_CONTRAST ? $hex : '';
	}

	/**
	 * Prüft die Darstellung von der Einstellungsseite (sanitize_callback der Settings API). Die Verbindung (Kennung, Name,
	 * Farbe, Website) bleibt immer, wie sie ist: Sie kommt nur von FallDirekt.
	 *
	 * @param mixed $input Formularwerte.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? wp_unslash( $input ) : array();
		$previous = self::get();
		$clean    = self::defaults();
		foreach ( self::CONNECTION_FIELDS as $field ) {
			$clean[ $field ] = $previous[ $field ];
		}

		$clean['follow_remote'] = ! empty( $input['follow_remote'] );
		$clean['mode']          = self::mode( $input['mode'] ?? '' );
		$clean['calculator']    = self::calculator( $input['calculator'] ?? '' );

		$button_text          = self::text( $input['button_text'] ?? '', self::TEXT_MAX );
		$clean['button_text'] = '' === $button_text ? self::defaults()['button_text'] : $button_text;

		$clean['floating_enabled']      = ! empty( $input['floating_enabled'] );
		$clean['floating_side']         = self::side( $input['floating_side'] ?? '' );
		$clean['floating_offset']       = self::offset( $input['floating_offset'] ?? '' );
		$clean['floating_text']         = self::text( $input['floating_text'] ?? '', self::TEXT_MAX );
		$clean['floating_hint_enabled'] = ! empty( $input['floating_hint_enabled'] );
		$hint                           = self::text( $input['floating_hint'] ?? '', self::HINT_MAX );
		$clean['floating_hint']         = '' === $hint ? self::defaults()['floating_hint'] : $hint;

		// Kommt die Darstellung aus FallDirekt, sind diese Felder nur Anzeige: die eigenen Werte bleiben für später gespeichert.
		if ( $clean['follow_remote'] ) {
			foreach ( self::FOLLOWED_FIELDS as $field ) {
				$clean[ $field ] = $previous[ $field ];
			}
		}

		return $clean;
	}
}
