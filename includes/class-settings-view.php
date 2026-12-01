<?php
/**
 * Darstellung der Einstellungsseite „Einstellungen → FallDirekt“: ohne Verbindung drei Schritte (Code holen, verbinden,
 * fertig), mit Verbindung ein Statusblock, der schwebende Knopf mit Vorschau, Block und Shortcode zum Kopieren, der
 * Mustertext für die Datenschutzerklärung und „Verbindung verwalten“. Alles escapt; Formulare und Prüfungen in Settings.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Ausgabe der Seite.
 */
final class Settings_View {

	/**
	 * Kopf mit Status.
	 *
	 * @param bool $connected Verbunden.
	 */
	public static function head( bool $connected ): void {
		echo '<div class="fd-head">';
		echo '<h1>' . esc_html__( 'FallDirekt', 'falldirekt' ) . '</h1>';
		printf(
			'<span class="fd-status %s">%s</span>',
			$connected ? 'fd-status--on' : 'fd-status--off',
			$connected ? esc_html__( 'Verbunden', 'falldirekt' ) : esc_html__( 'Nicht verbunden', 'falldirekt' )
		);
		echo '</div>';
		echo '<p class="fd-lead">' . esc_html__( 'Interessenten schildern ihren Fall direkt auf Ihrer Website und laden ihr Schreiben hoch. Der Fall kommt mit Unterlagen und Kontaktdaten bei Ihrer Kanzlei an.', 'falldirekt' ) . '</p>';
	}

	/**
	 * Ohne Verbindung: drei Schritte.
	 *
	 * @param string $preset Vorbelegter Code aus dem Download.
	 */
	public static function steps( string $preset ): void {
		$has_preset = '' !== $preset;
		echo '<ol class="fd-steps">';

		self::step_open( 1, $has_preset ? 'done' : 'current' );
		echo '<h2>' . esc_html__( 'Verbindungscode holen', 'falldirekt' ) . '</h2>';
		if ( $has_preset ) {
			echo '<p>' . esc_html__( 'Erledigt: Der Code aus Ihrem Download ist schon eingetragen.', 'falldirekt' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Im Kanzleiportal unter „Eigener Einstieg“ → „WordPress-Plugin“ auf „Verbindungscode erzeugen“ klicken und den Code kopieren. Er gilt 30 Minuten.', 'falldirekt' ) . '</p>';
			self::portal_button( 'button' );
		}
		echo '</div></li>';

		self::step_open( 2, 'current' );
		echo '<h2>' . esc_html__( 'Verbinden', 'falldirekt' ) . '</h2>';
		echo '<p>' . ( $has_preset
			? esc_html__( 'Klicken Sie auf „Verbinden“. Mehr ist nicht zu tun.', 'falldirekt' )
			: esc_html__( 'Code hier einfügen und auf „Verbinden“ klicken.', 'falldirekt' ) ) . '</p>';
		self::connect_form( $preset );
		echo '</div></li>';

		self::step_open( 3, 'todo' );
		echo '<h2>' . esc_html__( 'Fertig', 'falldirekt' ) . '</h2>';
		echo '<p>' . esc_html__( 'Ihre digitale Mandatsannahme erscheint so, wie sie in FallDirekt eingestellt ist, meist als Schaltfläche am Bildschirmrand auf allen Seiten. Mehr ist nicht zu tun. Ändern können Sie die Darstellung danach hier.', 'falldirekt' ) . '</p>';
		echo '</div></li>';
		echo '</ol>';
	}

	/**
	 * Formular „Verbinden“ (auch unter „Verbindung verwalten“).
	 *
	 * @param string $preset Vorbelegter Code.
	 */
	public static function connect_form( string $preset ): void {
		$home = home_url( '/' );
		if ( 'https' !== wp_parse_url( $home, PHP_URL_SCHEME ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Ihre Website läuft nicht über https. FallDirekt zeigt den Einstieg nur auf Websites mit https an.', 'falldirekt' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="fd-connect">';
		echo '<input type="hidden" name="action" value="' . esc_attr( Settings::CONNECT ) . '">';
		wp_nonce_field( Settings::CONNECT );
		echo '<label for="falldirekt-code">' . esc_html__( 'Verbindungscode', 'falldirekt' ) . '</label>';
		echo '<div class="fd-connect__row">';
		printf(
			'<input type="text" id="falldirekt-code" name="falldirekt_code" class="regular-text code" value="%s" placeholder="FD-XXXX-XXXX-XXXX" autocomplete="off" spellcheck="false" required>',
			esc_attr( $preset )
		);
		submit_button( __( 'Verbinden', 'falldirekt' ), 'primary large', 'submit', false );
		echo '</div>';
		/* translators: %s: Adresse der Website */
		echo '<p class="description">' . esc_html( sprintf( __( 'Beim Verbinden sendet WordPress den Code und die Adresse Ihrer Website (%s) an FallDirekt. Ihre Website wird damit für Ihren Einstieg freigegeben; alle Inhaber Ihrer Kanzlei erhalten eine E-Mail.', 'falldirekt' ), $home ) ) . '</p>';
		echo '</form>';
	}

	/**
	 * Mit Verbindung: Statusblock.
	 *
	 * @param array<string, mixed> $settings Wirksame Einstellungen (Options::effective).
	 */
	public static function status( array $settings ): void {
		$available = ! empty( $settings['available'] );
		echo '<section class="fd-card fd-card--status' . ( $available ? '' : ' fd-card--warn' ) . '" aria-labelledby="fd-status-title">';
		echo '<div class="fd-status-card">';
		echo '<span class="fd-check" aria-hidden="true">' . ( $available ? '✓' : '!' ) . '</span>';
		echo '<div class="fd-status-card__body">';
		/* translators: %s: Name der Kanzlei */
		echo '<h2 id="fd-status-title">' . esc_html( sprintf( __( 'Verbunden mit %s', 'falldirekt' ), (string) $settings['firm_name'] ) ) . '</h2>';
		if ( ! $available ) {
			echo '<p><strong>' . esc_html__( 'Der eigene Einstieg Ihrer Kanzlei ist bei FallDirekt derzeit nicht freigeschaltet. Ihre Website zeigt deshalb nichts an.', 'falldirekt' ) . '</strong></p>';
		} elseif ( ! empty( $settings['floating_enabled'] ) && 'wechselnd' === $settings['floating_label'] ) {
			echo '<p>' . esc_html__( 'Ihre Website zeigt die Schaltfläche am Bildschirmrand auf allen Seiten, mit wechselnder Beschriftung. Neue Fälle finden Sie im Kanzleiportal.', 'falldirekt' ) . '</p>';
		} elseif ( ! empty( $settings['floating_enabled'] ) ) {
			/* translators: %s: Text der Schaltfläche */
			echo '<p>' . esc_html( sprintf( __( 'Ihre Website zeigt die Schaltfläche „%s“ am Bildschirmrand auf allen Seiten. Neue Fälle finden Sie im Kanzleiportal.', 'falldirekt' ), (string) $settings['floating_text'] ) ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Die Schaltfläche am Bildschirmrand ist ausgeschaltet. Ihr Einstieg erscheint dort, wo Sie den Block „FallDirekt“ oder den Shortcode einfügen.', 'falldirekt' ) . '</p>';
		}
		echo '<dl class="fd-facts">';
		echo '<div><dt>' . esc_html__( 'Freigegebene Website', 'falldirekt' ) . '</dt><dd><code>' . esc_html( (string) $settings['origin'] ) . '</code></dd></div>';
		echo '<div><dt>' . esc_html__( 'Verbunden am', 'falldirekt' ) . '</dt><dd>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $settings['connected_at'] ) ) . '</dd></div>';
		echo '</dl>';
		echo '<p class="fd-actions">';
		printf( '<a class="button button-primary" href="%s" target="_blank" rel="noopener">%s <span aria-hidden="true">↗</span></a> ', esc_url( home_url( '/' ) ), esc_html__( 'Website ansehen', 'falldirekt' ) );
		self::portal_button( 'button' );
		echo '</p>';

		$home_origin = untrailingslashit( (string) preg_replace( '#^(https?://[^/]+).*$#i', '$1', home_url( '/' ) ) );
		if ( strtolower( $home_origin ) !== (string) $settings['origin'] ) {
			/* translators: %s: Adresse der Website */
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'Die Adresse Ihrer Website hat sich geändert (%s). Verbinden Sie bitte unten unter „Verbindung verwalten“ mit einem neuen Code, damit FallDirekt die neue Adresse freigibt.', 'falldirekt' ), $home_origin ) ) . '</p></div>';
		}
		echo '</div></div></section>';
	}

	/**
	 * Schaltfläche am Bildschirmrand: Einstellungen links, Vorschau rechts (admin.js aktualisiert die Vorschau beim Tippen). Felder
	 * mit data-fd-followed kommen mit „Aus FallDirekt übernehmen“ aus FallDirekt (admin.js sperrt sie dann).
	 *
	 * @param array<string, mixed> $settings Wirksame Einstellungen (Options::effective).
	 */
	public static function floating( array $settings ): void {
		$name  = Options::NAME;
		$color = Options::accessible_color( $settings['accent_color'] );
		$color = '' === $color ? '#1b5b5e' : $color;
		echo '<section class="fd-card" aria-labelledby="fd-floating-title">';
		echo '<h2 id="fd-floating-title">' . esc_html__( 'Schaltfläche am Bildschirmrand', 'falldirekt' ) . '</h2>';
		echo '<p>' . esc_html__( 'Eine Schaltfläche unten in der Ecke, auf jeder Seite. Ein Klick öffnet die Fallaufnahme in einem Fenster; Besucher bleiben auf Ihrer Website.', 'falldirekt' ) . '</p>';
		Settings_Remote::followed_note( $settings );
		echo '<div class="fd-split"><div>';
		echo '<table class="form-table" role="presentation"><tbody>';
		self::row(
			__( 'Anzeigen', 'falldirekt' ),
			sprintf( '<label><input type="checkbox" name="%s[floating_enabled]" value="1" data-fd-preview="enabled" data-fd-followed %s> %s</label>', esc_attr( $name ), checked( ! empty( $settings['floating_enabled'] ), true, false ), esc_html__( 'Auf allen Seiten zeigen', 'falldirekt' ) )
		);
		self::row(
			__( 'Text auf der Schaltfläche', 'falldirekt' ),
			sprintf( '<input type="text" id="fd-floating-text" name="%s[floating_text]" value="%s" maxlength="%d" class="regular-text" data-fd-preview="text" data-fd-followed>', esc_attr( $name ), esc_attr( (string) $settings['floating_text'] ), (int) Options::TEXT_MAX ),
			'',
			'fd-floating-text'
		);
		self::row(
			__( 'Seite', 'falldirekt' ),
			sprintf(
				'<fieldset><legend class="screen-reader-text">%6$s</legend><label><input type="radio" name="%1$s[floating_side]" value="right" data-fd-preview="side" data-fd-followed %2$s> %3$s</label> &nbsp; <label><input type="radio" name="%1$s[floating_side]" value="left" data-fd-preview="side" data-fd-followed %4$s> %5$s</label></fieldset>',
				esc_attr( $name ),
				checked( $settings['floating_side'], 'right', false ),
				esc_html__( 'Rechts', 'falldirekt' ),
				checked( $settings['floating_side'], 'left', false ),
				esc_html__( 'Links', 'falldirekt' ),
				esc_html__( 'Seite', 'falldirekt' )
			)
		);
		self::row(
			__( 'Abstand zum unteren Rand', 'falldirekt' ),
			sprintf(
				'<input type="number" id="fd-floating-offset" name="%s[floating_offset]" value="%d" min="%d" max="%d" step="1" class="small-text"> px<p class="description">%s</p>',
				esc_attr( $name ),
				(int) $settings['floating_offset'],
				(int) Options::OFFSET_MIN,
				(int) Options::OFFSET_MAX,
				esc_html__( 'Liegt unten ein Cookie-Hinweis oder eine andere Schaltfläche, erhöhen Sie den Abstand.', 'falldirekt' )
			),
			'falldirekt-offset',
			'fd-floating-offset'
		);
		self::row(
			__( 'Hinweis über der Schaltfläche', 'falldirekt' ),
			sprintf(
				'<label><input type="checkbox" name="%1$s[floating_hint_enabled]" value="1" data-fd-preview="hint-enabled" %2$s> %3$s</label><br><input type="text" name="%1$s[floating_hint]" value="%4$s" maxlength="%5$d" class="large-text" aria-label="%6$s" data-fd-preview="hint"><p class="description">%7$s</p>',
				esc_attr( $name ),
				checked( ! empty( $settings['floating_hint_enabled'] ), true, false ),
				esc_html__( 'Kurzen Hinweis zeigen', 'falldirekt' ),
				esc_attr( (string) $settings['floating_hint'] ),
				(int) Options::HINT_MAX,
				esc_attr__( 'Text des Hinweises', 'falldirekt' ),
				esc_html__( 'Ein kurzer Satz, den Besucher wegklicken können.', 'falldirekt' )
			)
		);
		self::row(
			__( 'Farbe', 'falldirekt' ),
			sprintf( '<span class="fd-swatch" style="background:%s" aria-hidden="true"></span> ', esc_attr( $color ) )
			. esc_html__( 'Aus Ihrem Erscheinungsbild in FallDirekt. Eine Änderung dort kommt innerhalb von zwölf Stunden hier an, mit „Jetzt aktualisieren“ sofort.', 'falldirekt' )
		);
		echo '</tbody></table></div>';

		// Vorschau: nur Markup und CSS dieses Plugins, kein Aufruf bei FallDirekt.
		$side = 'left' === $settings['floating_side'] ? 'left' : 'right';
		echo '<figure class="fd-preview" aria-label="' . esc_attr__( 'Vorschau', 'falldirekt' ) . '">';
		echo '<div class="fd-preview__window" data-side="' . esc_attr( $side ) . '"' . ( empty( $settings['floating_enabled'] ) ? ' data-off' : '' ) . '>';
		echo '<div class="fd-preview__bar"><span></span><span></span><span></span></div>';
		echo '<div class="fd-preview__page"><i></i><i></i><i></i><i></i></div>';
		echo '<div class="fd-preview__stack">';
		printf( '<p class="fd-preview__hint"%s>%s</p>', empty( $settings['floating_hint_enabled'] ) ? ' hidden' : '', esc_html( (string) $settings['floating_hint'] ) );
		printf( '<span class="fd-preview__bubble" style="background:%s">%s</span>', esc_attr( $color ), esc_html( (string) $settings['floating_text'] ) );
		echo '</div></div>';
		echo '<figcaption>' . esc_html__( 'Vorschau. Gespeichert wird mit „Änderungen speichern“.', 'falldirekt' ) . '</figcaption>';
		echo '</figure></div>';
		echo '</section>';
	}

	/**
	 * Block und Shortcode mit Kopierknöpfen, darunter die Voreinstellungen.
	 *
	 * @param array<string, mixed> $settings Wirksame Einstellungen (Options::effective).
	 */
	public static function placements( array $settings ): void {
		$name = Options::NAME;
		echo '<section class="fd-card" aria-labelledby="fd-placements-title">';
		echo '<h2 id="fd-placements-title">' . esc_html__( 'An einer bestimmten Stelle einbinden', 'falldirekt' ) . '</h2>';
		echo '<p>' . esc_html__( 'Zusätzlich zur Schaltfläche am Bildschirmrand, etwa auf einer Seite „Fall schildern“ oder neben Ihren Kontaktdaten.', 'falldirekt' ) . '</p>';
		echo '<div class="fd-split fd-split--even">';

		echo '<div class="fd-how"><h3>' . esc_html__( 'Im Block-Editor', 'falldirekt' ) . '</h3><ol>';
		echo '<li>' . esc_html__( 'Seite oder Beitrag bearbeiten.', 'falldirekt' ) . '</li>';
		echo '<li>' . wp_kses(
			sprintf(
				/* translators: %s: Name des Blocks */
				__( 'Auf „+“ klicken und %s suchen.', 'falldirekt' ),
				'<strong>FallDirekt</strong>'
			),
			array( 'strong' => array() )
		) . '</li>';
		echo '<li>' . esc_html__( 'Rechts die Art wählen: Schaltfläche, Fallaufnahme in der Seite oder Rechner.', 'falldirekt' ) . '</li>';
		echo '</ol></div>';

		echo '<div class="fd-how"><h3>' . esc_html__( 'Mit Shortcode (Classic Editor, Page-Builder)', 'falldirekt' ) . '</h3><ul class="fd-codes">';
		$examples = array(
			array( '[falldirekt]', __( 'Schaltfläche, öffnet die Fallaufnahme über der Seite', 'falldirekt' ) ),
			array( '[falldirekt art="inline"]', __( 'Fallaufnahme direkt in der Seite', 'falldirekt' ) ),
			array( '[falldirekt art="rechner" rechner="bussgeld"]', __( 'Bußgeldrechner', 'falldirekt' ) ),
			array( '[falldirekt art="rechner" rechner="abfindung"]', __( 'Abfindungsrechner', 'falldirekt' ) ),
			array( '[falldirekt art="rechner" rechner="kosten"]', __( 'Kostenrechner', 'falldirekt' ) ),
		);
		foreach ( $examples as list( $code, $label ) ) {
			printf(
				'<li><span>%s</span><span class="fd-code"><code>%s</code><button type="button" class="button button-small fd-copy" data-fd-copy="%s" hidden>%s</button></span></li>',
				esc_html( $label ),
				esc_html( $code ),
				esc_attr( $code ),
				esc_html__( 'Kopieren', 'falldirekt' )
			);
		}
		echo '</ul></div></div>';

		echo '<h3>' . esc_html__( 'Voreinstellung für Block und Shortcode', 'falldirekt' ) . '</h3>';
		Settings_Remote::followed_note( $settings );
		echo '<table class="form-table" role="presentation"><tbody>';
		$modes = array(
			'button'  => __( 'Schaltfläche (öffnet die Fallaufnahme über der Seite)', 'falldirekt' ),
			'inline'  => __( 'Fallaufnahme direkt in der Seite', 'falldirekt' ),
			'rechner' => __( 'Rechner', 'falldirekt' ),
		);
		self::row( __( 'Art', 'falldirekt' ), self::select( $name . '[mode]', $modes, (string) $settings['mode'], 'fd-mode', true ), '', 'fd-mode' );
		$calculators = array(
			'bussgeld'  => __( 'Bußgeldrechner', 'falldirekt' ),
			'abfindung' => __( 'Abfindungsrechner', 'falldirekt' ),
			'kosten'    => __( 'Kostenrechner', 'falldirekt' ),
		);
		self::row( __( 'Rechner', 'falldirekt' ), self::select( $name . '[calculator]', $calculators, (string) $settings['calculator'], 'fd-calculator' ), '', 'fd-calculator' );
		self::row(
			__( 'Text der Schaltfläche', 'falldirekt' ),
			sprintf( '<input type="text" id="fd-button-text" name="%s[button_text]" value="%s" maxlength="%d" class="regular-text" data-fd-followed>', esc_attr( $name ), esc_attr( (string) $settings['button_text'] ), (int) Options::TEXT_MAX ),
			'',
			'fd-button-text'
		);
		echo '</tbody></table>';
		echo '</section>';
	}

	/**
	 * Mustertext für die Datenschutzerklärung, eingeklappt.
	 *
	 * @param array<string, mixed> $settings Einstellungen.
	 */
	public static function privacy( array $settings ): void {
		$text = __( 'Fallaufnahme über FallDirekt', 'falldirekt' ) . "\n\n" . ( ! empty( $settings['floating_enabled'] ) ? Settings::privacy_floating() : Settings::privacy_general() );
		echo '<details class="fd-card fd-details">';
		echo '<summary><h2>' . esc_html__( 'Hinweis für Ihre Datenschutzerklärung', 'falldirekt' ) . '</h2></summary>';
		echo '<p>' . esc_html__( 'Entwurf, bitte von Ihrem Datenschutzbeauftragten prüfen lassen. Bindet Ihre Website FallDirekt ein, baut der Browser Ihrer Besucher eine Verbindung zu FallDirekt auf. Ein Mustertext:', 'falldirekt' ) . '</p>';
		printf( '<textarea id="fd-privacy" class="large-text" rows="9" readonly aria-label="%s">%s</textarea>', esc_attr__( 'Mustertext', 'falldirekt' ), esc_textarea( $text ) );
		printf( '<p><button type="button" class="button fd-copy" data-fd-copy-from="fd-privacy" hidden>%s</button></p>', esc_html__( 'Mustertext kopieren', 'falldirekt' ) );
		echo '</details>';
	}

	/**
	 * Neuer Code und Trennen, eingeklappt.
	 */
	public static function manage(): void {
		echo '<details class="fd-card fd-details">';
		echo '<summary><h2>' . esc_html__( 'Verbindung verwalten', 'falldirekt' ) . '</h2></summary>';
		echo '<h3>' . esc_html__( 'Mit neuem Code verbinden', 'falldirekt' ) . '</h3>';
		echo '<p>' . esc_html__( 'Nötig, wenn sich die Adresse Ihrer Website geändert hat oder die Verbindung im Kanzleiportal getrennt wurde.', 'falldirekt' ) . '</p>';
		self::connect_form( '' );
		echo '<h3>' . esc_html__( 'Verbindung entfernen', 'falldirekt' ) . '</h3>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( Settings::DISCONNECT ) . '">';
		wp_nonce_field( Settings::DISCONNECT );
		echo '<p class="description">' . esc_html__( 'Die Website zeigt den Einstieg dann nicht mehr. Die Freigabe bei FallDirekt trennen Sie im Kanzleiportal.', 'falldirekt' ) . '</p>';
		submit_button( __( 'Verbindung in WordPress entfernen', 'falldirekt' ), 'secondary', 'submit', false );
		echo '</form>';
		echo '</details>';
	}

	/**
	 * Link ins Kanzleiportal (Eigener Einstieg → WordPress-Plugin), nur wenn die Adresse bekannt ist.
	 *
	 * @param string $classes CSS-Klassen.
	 */
	private static function portal_button( string $classes ): void {
		$url = Plugin::portal_url();
		if ( '' === $url ) {
			return;
		}
		printf( '<a class="%s" href="%s" target="_blank" rel="noopener">%s <span aria-hidden="true">↗</span></a>', esc_attr( $classes ), esc_url( $url ), esc_html__( 'Kanzleiportal öffnen', 'falldirekt' ) );
	}

	/**
	 * Anfang eines Schritts.
	 *
	 * @param int    $number Nummer.
	 * @param string $state  done, current oder todo.
	 */
	private static function step_open( int $number, string $state ): void {
		$labels = array(
			'done'    => __( 'erledigt', 'falldirekt' ),
			'current' => __( 'jetzt', 'falldirekt' ),
			'todo'    => __( 'danach', 'falldirekt' ),
		);
		printf(
			'<li class="fd-step is-%1$s"><span class="fd-step__num" aria-hidden="true">%2$s</span><span class="screen-reader-text">%3$s</span><div class="fd-step__body">',
			esc_attr( $state ),
			'done' === $state ? '✓' : (int) $number,
			/* translators: 1: Nummer des Schritts, 2: Zustand */
			esc_html( sprintf( __( 'Schritt %1$d, %2$s:', 'falldirekt' ), $number, $labels[ $state ] ) )
		);
	}

	/**
	 * Tabellenzeile; $html ist bereits escapt.
	 *
	 * @param string $label Beschriftung.
	 * @param string $html  Inhalt (escapt).
	 * @param string $id    Optionale ID der Zeile.
	 * @param string $label_for Optionale ID des Felds für die Beschriftung.
	 */
	public static function row( string $label, string $html, string $id = '', string $label_for = '' ): void {
		printf(
			'<tr%s><th scope="row">%s</th><td>%s</td></tr>',
			'' === $id ? '' : ' id="' . esc_attr( $id ) . '"',
			'' === $label_for ? esc_html( $label ) : '<label for="' . esc_attr( $label_for ) . '">' . esc_html( $label ) . '</label>',
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Aufrufer escapen jeden Teil.
		);
	}

	/**
	 * Auswahlfeld (escapt).
	 *
	 * @param string                $name    Feldname.
	 * @param array<string, string> $options Werte und Beschriftungen.
	 * @param string                $value   Gewählter Wert.
	 * @param string                $id      ID des Felds.
	 * @param bool                  $followed Kommt mit „Aus FallDirekt übernehmen“ aus FallDirekt.
	 */
	private static function select( string $name, array $options, string $value, string $id, bool $followed = false ): string {
		$html = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $followed ? ' data-fd-followed' : '' ) . '>';
		foreach ( $options as $key => $label ) {
			$html .= '<option value="' . esc_attr( $key ) . '" ' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}
}
