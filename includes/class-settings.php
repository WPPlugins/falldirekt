<?php
/**
 * Einstellungsseite „Einstellungen → FallDirekt“ (Darstellung in Settings_View). Nur für
 * Administratoren (manage_options); Formulare mit Nonce.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Seite, Formularverarbeitung und Hinweise.
 */
final class Settings {

	public const PAGE  = 'falldirekt';
	public const GROUP = 'falldirekt';

	public const CONNECT    = 'falldirekt_connect';
	public const DISCONNECT = 'falldirekt_disconnect';
	public const REFRESH    = 'falldirekt_refresh_now';

	/**
	 * Hooks.
	 */
	public static function hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_post_' . self::CONNECT, array( self::class, 'handle_connect' ) );
		add_action( 'admin_post_' . self::DISCONNECT, array( self::class, 'handle_disconnect' ) );
		add_action( 'admin_post_' . self::REFRESH, array( self::class, 'handle_refresh' ) );
		add_action( 'admin_notices', array( self::class, 'plugins_notice' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FALLDIREKT_PLUGIN_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Menüeintrag unter „Einstellungen“.
	 */
	public static function menu(): void {
		add_options_page( __( 'FallDirekt', 'falldirekt' ), __( 'FallDirekt', 'falldirekt' ), 'manage_options', self::PAGE, array( self::class, 'render' ) );
	}

	/**
	 * Darstellung über die Settings API (options.php prüft Nonce und manage_options).
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			Options::NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Options::class, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * „Einstellungen“ in der Plugin-Liste.
	 *
	 * @param array<int|string, string> $links Links.
	 * @return array<int|string, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Einstellungen', 'falldirekt' ) . '</a>' );
		return $links;
	}

	/**
	 * Hinweis auf der Plugin-Liste, solange keine Verbindung besteht.
	 */
	public static function plugins_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'manage_options' ) || Options::is_connected() ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'FallDirekt ist installiert. Noch ein Schritt: mit Ihrer Kanzlei verbinden.', 'falldirekt' ),
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
			esc_html__( 'Jetzt verbinden', 'falldirekt' )
		);
	}

	/**
	 * Formular „Verbinden“.
	 */
	public static function handle_connect(): void {
		self::guard( self::CONNECT );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() prüft Nonce und Berechtigung direkt davor.
		$code   = isset( $_POST['falldirekt_code'] ) ? sanitize_text_field( wp_unslash( $_POST['falldirekt_code'] ) ) : '';
		$result = Connector::connect( $code );
		self::notice( $result['ok'] ? 'success' : 'error', $result['message'] );
		self::back();
	}

	/**
	 * Formular „Verbindung in WordPress entfernen“.
	 */
	public static function handle_disconnect(): void {
		self::guard( self::DISCONNECT );
		Connector::disconnect_locally();
		self::notice( 'success', __( 'Die Verbindung ist in WordPress entfernt; Ihre Website zeigt den Einstieg nicht mehr. Trennen Sie die Website auch im Kanzleiportal unter „Eigener Einstieg“ → „WordPress-Plugin“.', 'falldirekt' ) );
		self::back();
	}

	/**
	 * Formular „Jetzt aktualisieren“: Name, Farbe und Darstellung sofort von FallDirekt holen.
	 */
	public static function handle_refresh(): void {
		self::guard( self::REFRESH );
		$result = Connector::refresh();
		self::notice( $result['ok'] ? 'success' : 'error', $result['message'] );
		self::back();
	}

	/**
	 * Berechtigung und Nonce für die eigenen Formulare.
	 *
	 * @param string $action Aktion.
	 */
	private static function guard( string $action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlt Ihnen die Berechtigung.', 'falldirekt' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Hinweis für den nächsten Aufruf der Seite (nur für diesen Nutzer, eine Minute).
	 *
	 * @param string $type    success oder error.
	 * @param string $message Text.
	 */
	private static function notice( string $type, string $message ): void {
		set_transient(
			'falldirekt_notice_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Zurück zur Einstellungsseite.
	 */
	private static function back(): void {
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Stylesheet und Skript nur auf dieser Seite (Vorschau der Schaltfläche, Kopierknöpfe). Beides aus dem Plugin, nichts von außen.
	 *
	 * @param string $hook Kennung der Admin-Seite.
	 */
	public static function enqueue( $hook ): void {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'falldirekt-admin', plugins_url( 'assets/admin.css', FALLDIREKT_PLUGIN_FILE ), array(), FALLDIREKT_VERSION );
		wp_enqueue_script( 'falldirekt-admin', plugins_url( 'assets/admin.js', FALLDIREKT_PLUGIN_FILE ), array(), FALLDIREKT_VERSION, array( 'in_footer' => true ) );
		wp_localize_script(
			'falldirekt-admin',
			'falldirektAdmin',
			array(
				'copied'      => __( 'Kopiert', 'falldirekt' ),
				'defaultText' => __( 'Fall schildern', 'falldirekt' ),
			)
		);
	}

	/**
	 * Die Seite: ohne Verbindung drei Schritte, mit Verbindung Status, Darstellung aus FallDirekt, Schaltfläche, Einbinden,
	 * Datenschutz und Verwalten. Status, Vorschau und Mustertext zeigen die wirksame Darstellung.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Connector::refresh_if_stale();
		$settings  = Options::get();
		$effective = Options::effective( $settings );
		$connected = Options::is_connected( $settings );
		$notice    = get_transient( 'falldirekt_notice_' . get_current_user_id() );
		delete_transient( 'falldirekt_notice_' . get_current_user_id() );

		echo '<div class="wrap falldirekt-settings">';
		Settings_View::head( $connected );
		// WordPress verschiebt Hinweise hinter die erste Überschrift; dieser Platzhalter hält sie dort.
		echo '<hr class="wp-header-end">';
		if ( is_array( $notice ) && isset( $notice['message'] ) ) {
			printf( '<div class="notice notice-%s" role="status"><p>%s</p></div>', 'success' === $notice['type'] ? 'success' : 'error', esc_html( $notice['message'] ) );
		}
		settings_errors( Options::NAME );

		if ( ! $connected ) {
			Settings_View::steps( Options::preset_code() );
			echo '</div>';
			return;
		}
		Settings_View::status( $effective );
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( self::GROUP );
		Settings_Remote::card( $settings );
		Settings_View::floating( $effective );
		Settings_View::placements( $effective );
		echo '<p class="fd-save">';
		submit_button( __( 'Änderungen speichern', 'falldirekt' ), 'primary large', 'submit', false );
		echo '</p></form>';
		Settings_Remote::refresh_form();
		Settings_View::privacy( $effective );
		Settings_View::manage();
		echo '</div>';
	}

	/**
	 * Mustertext für den schwebenden Knopf (firmEntry.privacy.templateFloating).
	 */
	public static function privacy_floating(): string {
		return __( 'Auf unserer Website zeigen wir unten in der Ecke einen Knopf, über den Sie Ihren Fall über FallDirekt an uns senden können (Anbieter: siehe Impressum unter https://falldirekt.de/impressum). Damit der Knopf erscheint, lädt Ihr Browser beim Aufruf einer Seite ein Skript von falldirekt.de, ohne Cookies und ohne Angabe der aufgerufenen Seite; technisch erhält FallDirekt dabei Ihre IP-Adresse, den Zeitpunkt und die Browserkennung. Weitere Verbindungen zu FallDirekt entstehen erst, wenn Sie auf den Knopf klicken: Dann öffnet sich die Fallaufnahme von FallDirekt in einem Fenster auf unserer Seite, und FallDirekt setzt technisch notwendige Cookies, die einen begonnenen Fall Ihrem Gerät zuordnen. Ihre Angaben und Unterlagen erhalten wir nach dem Absenden; wie FallDirekt sie verarbeitet, lesen Sie unter https://falldirekt.de/datenschutz. Rechtsgrundlage der Einbindung ist unser berechtigtes Interesse an einer einfachen und sicheren Kontaktaufnahme für Mandatsanfragen (Art. 6 Abs. 1 lit. f DSGVO); für die Übermittlung Ihres Falls an uns holt FallDirekt Ihre Einwilligung ein.', 'falldirekt' );
	}

	/**
	 * Mustertext für Schaltfläche, Einstieg in der Seite und Rechner (firmEntry.privacy.template).
	 */
	public static function privacy_general(): string {
		return __( 'Auf unserer Website binden wir die Fallaufnahme von FallDirekt ein (Anbieter: siehe Impressum unter https://falldirekt.de/impressum). Beim Aufruf einer Seite mit dieser Einbindung lädt Ihr Browser ein Skript von falldirekt.de. Dabei werden technisch notwendige Verbindungsdaten (IP-Adresse, Zeitpunkt, aufgerufene Seite, Browserkennung) an FallDirekt übermittelt. Cookies setzt FallDirekt erst, wenn Sie die Fallaufnahme starten; sie sind technisch notwendig und ordnen einen begonnenen Fall Ihrem Gerät zu. Ihre Angaben und Unterlagen erhalten wir nach dem Absenden; wie FallDirekt sie verarbeitet, lesen Sie unter https://falldirekt.de/datenschutz. Rechtsgrundlage der Einbindung ist unser berechtigtes Interesse an einer einfachen und sicheren Kontaktaufnahme für Mandatsanfragen (Art. 6 Abs. 1 lit. f DSGVO); für die Übermittlung Ihres Falls an uns holt FallDirekt Ihre Einwilligung ein.', 'falldirekt' );
	}
}
