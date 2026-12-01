<?php
/**
 * Verbindung zu FallDirekt (ADR-0097): Code einlösen, zweimal täglich öffentliche Angaben und die Darstellung der Schaltfläche
 * auffrischen (Nachtrag: Darstellung aus FallDirekt), lokal trennen. Nur der Server der Website spricht mit FallDirekt, nie ein
 * Besucher. Gesendet werden beim Verbinden Code, Adresse der Website und Plugin-Version, beim Auffrischen nichts außer der
 * öffentlichen Kanzlei-Kennung in der Adresse.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Aufrufe an FallDirekt über die WordPress-HTTP-API.
 */
final class Connector {

	public const REFRESH_HOOK = 'falldirekt_refresh';

	/** Auffrischung: per WP-Cron zweimal täglich; die Einstellungsseite holt nach, wenn der letzte Stand älter ist. */
	public const REFRESH_INTERVAL = 12 * HOUR_IN_SECONDS;

	/**
	 * Hooks.
	 */
	public static function hooks(): void {
		add_action( self::REFRESH_HOOK, array( self::class, 'refresh_from_cron' ) );
	}

	/**
	 * Adresse für die Aufrufe des Servers. Standard wie das Skript; nur für Tests per wp-config.php über
	 * FALLDIREKT_CONNECT_ORIGIN abweichend (der Container erreicht die lokale App unter einem anderen Namen als der Browser).
	 */
	public static function api_origin(): string {
		if ( defined( 'FALLDIREKT_CONNECT_ORIGIN' ) && is_string( FALLDIREKT_CONNECT_ORIGIN ) ) {
			$parts = wp_parse_url( FALLDIREKT_CONNECT_ORIGIN );
			if ( is_array( $parts ) && ! empty( $parts['host'] ) && in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) ) {
				$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
				return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . $port;
			}
		}
		return Plugin::origin();
	}

	/**
	 * Gemeinsame Anfrage-Optionen: kurze Wartezeit, keine Weiterleitung, eigene Browserkennung ohne Adresse der Website (die
	 * Standardkennung von WordPress enthielte sie).
	 *
	 * @return array<string, mixed>
	 */
	private static function request_args(): array {
		return array(
			'timeout'     => 15,
			'redirection' => 0,
			'user-agent'  => 'FallDirekt-WordPress/' . FALLDIREKT_VERSION,
			'headers'     => array( 'Accept' => 'application/json' ),
		);
	}

	/**
	 * Löst einen Verbindungscode ein und speichert, was FallDirekt zurückgibt, auch die Darstellung der Schaltfläche. Beim ersten
	 * Verbinden gilt „Aus FallDirekt übernehmen“; bei einer erneuten Verbindung bleibt die Wahl der Kanzlei, wie sie ist.
	 *
	 * @param string $input Eingefügter Code.
	 * @return array{ok: bool, message: string}
	 */
	public static function connect( string $input ): array {
		$code = Options::code( $input );
		if ( '' === $code ) {
			return self::failure( __( 'Das ist kein Verbindungscode. Er hat die Form FD-XXXX-XXXX-XXXX und steht im Kanzleiportal unter „Eigener Einstieg“ → „WordPress-Plugin“.', 'falldirekt' ) );
		}

		$args            = self::request_args();
		$args['headers'] = array_merge( $args['headers'], array( 'Content-Type' => 'application/json' ) );
		$args['body']    = (string) wp_json_encode(
			array(
				'code'          => $code,
				'siteUrl'       => home_url( '/' ),
				'pluginVersion' => FALLDIREKT_VERSION,
			)
		);
		$response        = wp_remote_post( self::api_origin() . '/api/einbetten/wordpress/verbinden', $args );
		if ( is_wp_error( $response ) ) {
			return self::failure( __( 'FallDirekt ist gerade nicht erreichbar. Bitte versuchen Sie es in einigen Minuten erneut.', 'falldirekt' ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data   = is_array( $data ) ? $data : array();
		if ( 200 !== $status ) {
			return self::failure( self::error_message( $status, is_string( $data['code'] ?? null ) ? $data['code'] : '' ) );
		}

		$slug   = Options::slug( $data['slug'] ?? '' );
		$origin = self::clean_origin( $data['origin'] ?? '' );
		if ( '' === $slug || '' === $origin ) {
			return self::failure( __( 'Die Antwort von FallDirekt war unvollständig. Bitte erneut verbinden.', 'falldirekt' ) );
		}

		$settings      = Options::get();
		$first_connect = ! Options::is_connected( $settings );
		$settings      = array_merge(
			$settings,
			array(
				'slug'         => $slug,
				'firm_name'    => Options::text( $data['firmName'] ?? '', 200 ),
				'accent_color' => Options::accessible_color( $data['accentColor'] ?? '' ),
				'origin'       => $origin,
				'connected_at' => time(),
				'refreshed_at' => time(),
				'available'    => true,
				'remote'       => Options::remote( $data['display'] ?? null ),
			)
		);
		if ( $first_connect ) {
			$settings['follow_remote'] = true;
			// Eigene Werte für den Fall, dass die Kanzlei später umschaltet (und für FallDirekt ohne `display`).
			$texts                        = is_array( $data['texts'] ?? null ) ? $data['texts'] : array();
			$settings['floating_enabled'] = 'schwebend' === ( $data['recommendedMode'] ?? 'schwebend' );
			$settings['floating_text']    = self::text_or( $texts['floatingText'] ?? '', Options::TEXT_MAX, (string) $settings['floating_text'] );
			$settings['floating_hint']    = self::text_or( $texts['floatingHint'] ?? '', Options::HINT_MAX, (string) $settings['floating_hint'] );
			$settings['button_text']      = self::text_or( $texts['buttonText'] ?? '', Options::TEXT_MAX, (string) $settings['button_text'] );
		}
		Options::save( $settings );
		self::schedule();
		self::remove_preset();

		$effective = Options::effective( $settings );
		if ( empty( $effective['floating_enabled'] ) ) {
			/* translators: %s: Name der Kanzlei */
			$message = sprintf( __( 'Verbunden mit „%s“. Fügen Sie den Block „FallDirekt“ dort ein, wo die Schaltfläche erscheinen soll.', 'falldirekt' ), $settings['firm_name'] );
		} else {
			/* translators: %s: Name der Kanzlei */
			$message = sprintf( __( 'Verbunden mit „%s“. Ihre digitale Mandatsannahme erscheint jetzt auf allen Seiten Ihrer Website.', 'falldirekt' ), $settings['firm_name'] );
		}
		return array(
			'ok'      => true,
			'message' => $message,
		);
	}

	/**
	 * Auffrischung (WP-Cron zweimal täglich, „Jetzt aktualisieren“): nur öffentliche Angaben (Name, wirksame Farbe) und die
	 * Darstellung der Schaltfläche. Ist der Einstieg nicht mehr freigeschaltet (404), zeigt die Website nichts mehr an, bis er
	 * wieder da ist. Fehlt `display` in der Antwort (älteres FallDirekt), bleibt die bisherige Darstellung.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public static function refresh(): array {
		$settings = Options::get();
		if ( ! Options::is_connected( $settings ) ) {
			wp_clear_scheduled_hook( self::REFRESH_HOOK );
			return self::failure( __( 'Nicht verbunden.', 'falldirekt' ) );
		}
		$response = wp_remote_get( self::api_origin() . '/api/einbetten/wordpress/kanzlei/' . rawurlencode( (string) $settings['slug'] ), self::request_args() );
		if ( is_wp_error( $response ) ) {
			return self::failure( __( 'FallDirekt ist gerade nicht erreichbar. Bitte versuchen Sie es in einigen Minuten erneut.', 'falldirekt' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $status ) {
			$settings['available']    = false;
			$settings['refreshed_at'] = time();
			Options::save( $settings );
			return self::failure( __( 'Der eigene Einstieg Ihrer Kanzlei ist bei FallDirekt derzeit nicht freigeschaltet. Ihre Website zeigt deshalb nichts an.', 'falldirekt' ) );
		}
		$data = 200 === $status ? json_decode( (string) wp_remote_retrieve_body( $response ), true ) : null;
		if ( ! is_array( $data ) || Options::slug( $data['slug'] ?? '' ) !== $settings['slug'] ) {
			return self::failure( __( 'FallDirekt ist gerade nicht erreichbar. Bitte versuchen Sie es in einigen Minuten erneut.', 'falldirekt' ) );
		}
		$settings['firm_name']    = Options::text( $data['firmName'] ?? $settings['firm_name'], 200 );
		$settings['accent_color'] = Options::accessible_color( $data['accentColor'] ?? '' );
		$settings['available']    = true;
		$settings['refreshed_at'] = time();
		if ( array_key_exists( 'display', $data ) ) {
			$settings['remote'] = Options::remote( $data['display'] );
		}
		Options::save( $settings );
		return array(
			'ok'      => true,
			'message' => __( 'Aktualisiert: Name, Farbe und Darstellung sind auf dem Stand von FallDirekt.', 'falldirekt' ),
		);
	}

	/**
	 * Cron-Aufruf ohne Rückgabewert.
	 */
	public static function refresh_from_cron(): void {
		self::refresh();
	}

	/**
	 * Holt die Auffrischung nach, wenn der letzte Stand älter als zwölf Stunden ist (etwa ohne laufenden WP-Cron) oder noch keine
	 * Darstellung aus FallDirekt vorliegt (nach dem Update von 1.1). Höchstens ein Versuch je zehn Minuten.
	 */
	public static function refresh_if_stale(): void {
		$settings = Options::get();
		if ( ! Options::is_connected( $settings ) || get_transient( 'falldirekt_refresh_attempt' ) ) {
			return;
		}
		$stale = time() - (int) $settings['refreshed_at'] > self::REFRESH_INTERVAL;
		if ( $stale || array() === Options::remote( $settings['remote'] ?? null ) ) {
			set_transient( 'falldirekt_refresh_attempt', 1, 10 * MINUTE_IN_SECONDS );
			self::refresh();
		}
	}

	/**
	 * Verbindung nur in WordPress entfernen: Die Website zeigt nichts mehr an. Die Freigabe bei FallDirekt trennt die Kanzlei im
	 * Portal (das Plugin hat dafür bewusst keinen Schlüssel).
	 */
	public static function disconnect_locally(): void {
		$settings = Options::get();
		$defaults = Options::defaults();
		foreach ( Options::CONNECTION_FIELDS as $field ) {
			$settings[ $field ] = $defaults[ $field ];
		}
		Options::save( $settings );
		wp_clear_scheduled_hook( self::REFRESH_HOOK );
	}

	/**
	 * Auffrischung zweimal täglich einplanen (einmal). Eine tägliche aus Version 1.1 wird ersetzt.
	 */
	public static function schedule(): void {
		$event = wp_get_scheduled_event( self::REFRESH_HOOK );
		if ( $event && 'twicedaily' !== $event->schedule ) {
			wp_clear_scheduled_hook( self::REFRESH_HOOK );
		}
		if ( ! wp_next_scheduled( self::REFRESH_HOOK ) ) {
			wp_schedule_event( time() + self::REFRESH_INTERVAL, 'twicedaily', self::REFRESH_HOOK );
		}
	}

	/**
	 * Text der Fehlermeldung je Antwort von FallDirekt.
	 *
	 * @param int    $status HTTP-Status.
	 * @param string $code   Fehlercode der API.
	 */
	public static function error_message( int $status, string $code ): string {
		switch ( $code ) {
			case 'website_connect.invalid_code':
				return __( 'Der Verbindungscode ist ungültig, abgelaufen oder schon verwendet. Erzeugen Sie im Kanzleiportal unter „Eigener Einstieg“ → „WordPress-Plugin“ einen neuen Code.', 'falldirekt' );
			case 'firm.embed_origin_invalid':
				/* translators: %s: Adresse der Website */
				return sprintf( __( 'Ihre Website (%s) muss per https erreichbar sein, damit Ihr Einstieg dort erscheinen darf.', 'falldirekt' ), home_url( '/' ) );
			case 'firm.embed_too_many_origins':
				return __( 'Für Ihre Kanzlei sind schon 10 Websites freigegeben. Entfernen Sie im Kanzleiportal unter „Eigener Einstieg“ → „Websites“ eine davon und verbinden Sie dann erneut. Der Code bleibt gültig.', 'falldirekt' );
			case 'website_connect.busy':
				return __( 'Bei FallDirekt wird gerade etwas anderes gespeichert. Bitte in einem Moment erneut verbinden.', 'falldirekt' );
		}
		if ( 429 === $status ) {
			return __( 'Zu viele Versuche. Bitte warten Sie zehn Minuten und versuchen Sie es dann erneut.', 'falldirekt' );
		}
		return __( 'FallDirekt ist gerade nicht erreichbar. Bitte versuchen Sie es in einigen Minuten erneut.', 'falldirekt' );
	}

	/**
	 * Fehlergebnis.
	 *
	 * @param string $message Text.
	 * @return array{ok: bool, message: string}
	 */
	private static function failure( string $message ): array {
		return array(
			'ok'      => false,
			'message' => $message,
		);
	}

	/**
	 * Text aus der Antwort, sonst der bisherige Wert.
	 *
	 * @param mixed  $value    Wert aus der Antwort.
	 * @param int    $max      Höchstlänge.
	 * @param string $fallback Bisheriger Wert.
	 */
	private static function text_or( $value, int $max, string $fallback ): string {
		$text = Options::text( $value, $max );
		return '' === $text ? $fallback : $text;
	}

	/**
	 * Origin aus der Antwort (https://host[:port]); sonst leer.
	 *
	 * @param mixed $value Wert aus der Antwort.
	 */
	private static function clean_origin( $value ): string {
		$parts = wp_parse_url( is_string( $value ) ? $value : '' );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . $port;
	}

	/**
	 * Löscht config.php aus dem Download, sobald der Code verbraucht ist (wenn WordPress im Plugin-Ordner schreiben darf).
	 */
	private static function remove_preset(): void {
		$file = FALLDIREKT_PLUGIN_DIR . '/config.php';
		if ( file_exists( $file ) && wp_is_writable( $file ) ) {
			wp_delete_file( $file );
		}
	}
}
