<?php
/**
 * Live-Vorschau des Banners (Phase 1, Schritt 3 und Reiter "Banner").
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DIE VORSCHAU IST KEIN NACHBAU
 *
 * Sie ruft denselben Renderer auf wie das Banner im Frontend,
 * dt_consent_gib_banner_aus(). Der liest seit 0.35.0 nichts mehr aus der
 * Datenbank, sondern bekommt Texte, Kategorien und Dienste herein. Damit hat
 * er zwei Aufrufer: das Frontend mit dem gespeicherten Stand, diese Datei mit
 * dem ungespeicherten aus dem Formular.
 *
 * Eine Vorschau, die anders aussieht als das Ergebnis, erzeugt Vertrauen, das
 * nicht trägt. Deshalb gibt es hier keine einzige Zeile Banner-Markup - nur
 * den Aufruf.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DIE VORSCHAU SPEICHERT NICHTS
 *
 * Der naheliegende Weg wäre gewesen: Formularwerte ablegen, dann das Banner
 * wie im Frontend rendern, dann zurücksetzen. Er entwertet bei jedem Blick
 * sämtliche Einwilligungen - der Fingerabdruck geht über die gespeicherten
 * Texte, und ein Zurücksetzen danach ist ein zweiter Speichervorgang mit
 * eigenem Archiveintrag.
 *
 * In dieser Datei steht deshalb kein update_option, kein delete_option, kein
 * Transient und kein dt_consent_save_configuration(). Ein Strukturtest hält
 * das fest, und ein Verhaltenstest misst Fingerabdruck, Konfigurationsversion
 * und Archiv vor und nach der Benutzung - wie bei EU-8.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * "LIVE" HEISST BEI ÄNDERUNG, NICHT BEI JEDEM ZEICHEN
 *
 * Aktualisiert wird beim Verlassen eines Feldes (das change-Ereignis), nicht
 * bei jedem Tastendruck. Das reicht für den Zweck und spart einen Umlauf je
 * Taste - siehe admin/js/vorschau.js.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * ZWEI ORTE, EINE QUELLE
 *
 * Schritt 3 des geführten Ablaufs und der Reiter "Banner" rufen beide
 * dt_consent_render_vorschau() auf. Keine zweite Fassung.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_dt_consent_vorschau', 'dt_consent_handle_vorschau' );
add_action( 'admin_enqueue_scripts', 'dt_consent_enqueue_vorschau_assets' );

/**
 * Die Texte, die die Vorschau zeigt - aus den UNGESPEICHERTEN Formularfeldern.
 *
 * Dieselben drei Schritte wie beim Speichern, in derselben Reihenfolge und
 * mit denselben Funktionen:
 *
 *   1  dt_consent_bereinige_texteingaben()  feldweise Bereinigung
 *   2  dt_consent_own_texts()               nur was von der Vorgabe abweicht
 *   3  dt_consent_wirksame_texte()          Vorgabe, eigene, gesperrte
 *
 * Schritt 1 und 2 gehen beim Speichern in dt_consent_texts, Schritt 3 macht
 * daraus beim Ausliefern dt_consent_get_texts(). Hier laufen alle drei ohne
 * den Umweg über die Datenbank. Weicht einer ab, ist die Zeichengleichheit
 * mit dem veröffentlichten Banner verloren - und genau das prüft der Testfall.
 *
 * @param array $raw_texts Die Felder texts[...] aus dem Formular, entschlaeuft.
 * @return array Die wirksamen Texte.
 */
function dt_consent_vorschau_texte( $raw_texts ) {
	return dt_consent_wirksame_texte(
		dt_consent_own_texts(
			dt_consent_bereinige_texteingaben( $raw_texts )
		)
	);
}

/**
 * Gibt die Vorschau als Abbildung aus.
 *
 * Kategorien und Dienste kommen aus dem gespeicherten Stand - der dritte
 * Schritt ändert nur die Texte. Die Datenschutzseite kommt, wie im Frontend,
 * von WordPress.
 *
 * @param array $texts Wirksame Texte.
 */
function dt_consent_gib_vorschau_aus( $texts ) {
	dt_consent_gib_banner_aus(
		$texts,
		dt_consent_get_categories(),
		// Die Vorschau GIBT NUR AUS und darf deshalb aufloesen - anders als
		// das Eingabefeld daneben, das den gespeicherten Wert zeigen muss.
		dt_consent_dienste_angezeigt( dt_consent_get_services() ),
		(string) get_privacy_policy_url(),
		'abbildung'
	);
}

/**
 * Das Markup der Vorschau zu ungespeicherten Formularfeldern.
 *
 * @param array $raw_texts Die Felder texts[...] aus dem Formular.
 * @return string
 */
function dt_consent_vorschau_markup( $raw_texts ) {
	ob_start();
	dt_consent_gib_vorschau_aus( dt_consent_vorschau_texte( $raw_texts ) );

	return (string) ob_get_clean();
}

/**
 * Der Endpunkt, den das Skript beim Verlassen eines Feldes aufruft.
 *
 * Nonce und Berechtigung wie jedes Formular des Plugins. Er antwortet mit
 * Markup und tut sonst nichts - siehe den Dateikopf.
 */
function dt_consent_handle_vorschau() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'grund' => 'berechtigung' ), 403 );
	}

	check_ajax_referer( 'dt_consent_vorschau', 'nonce' );

	$raw_texts = isset( $_POST['texts'] ) && is_array( $_POST['texts'] )
		? wp_unslash( $_POST['texts'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Feldweise Bereinigung in dt_consent_bereinige_texteingaben().
		: array();

	wp_send_json_success( array( 'markup' => dt_consent_vorschau_markup( $raw_texts ) ) );
}

/**
 * Die Vorschau an ihrem Ort - für Schritt 3 und den Reiter "Banner".
 *
 * **EINE ABBILDUNG, KEIN DIALOG.** figure und figcaption statt eines Kastens
 * mit Dialog-Ansage; das Banner darin ist inert, also weder fokussierbar noch
 * im Barrierefreiheitsbaum. Ein Screenreader, der dort "Dialog" hörte, hinge
 * an einem Banner, das gar nicht da ist - und die Knöpfe darin täten nichts.
 * Die Beschriftung sagt, was zu sehen ist und wann es sich ändert.
 *
 * Der erste Stand ist der gespeicherte - das, was Besucher gerade sehen.
 */
function dt_consent_render_vorschau() {
	?>
	<figure class="dtc-vorschau" data-dtc-vorschau
		data-dtc-endpunkt="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-dtc-nonce="<?php echo esc_attr( wp_create_nonce( 'dt_consent_vorschau' ) ); ?>">
		<figcaption class="dtc-vorschau__titel">
			<strong><?php esc_html_e( 'Preview', 'dt-pm-consent' ); ?></strong>
			<?php esc_html_e( 'This is how the banner looks for your visitors. It updates when you leave a field - nothing is saved until you click the button.', 'dt-pm-consent' ); ?>
		</figcaption>
		<p class="dtc-vorschau__fehler" hidden>
			<?php esc_html_e( 'The preview could not be updated. Your entries are unaffected.', 'dt-pm-consent' ); ?>
		</p>
		<div class="dtc-vorschau__bild">
			<?php dt_consent_gib_vorschau_aus( dt_consent_get_texts() ); ?>
		</div>
	</figure>
	<?php
}

/**
 * Stil und Skript der Vorschau - nur auf den eigenen Seiten.
 *
 * DIE STILDATEI DES BANNERS, NICHT EINE EIGENE. Dieselbe Datei wie im
 * Frontend, damit die Vorschau auch im Aussehen keine zweite Fassung ist.
 * Sie trägt dafür eine Regel für .dtc-banner--abbildung, die das Banner aus
 * der festen Überlagerung in den Seitenfluss holt.
 */
function dt_consent_enqueue_vorschau_assets() {
	if ( ! dt_consent_is_own_screen() ) {
		return;
	}

	wp_enqueue_style(
		'dt-consent-banner',
		DT_CONSENT_PLUGIN_URL . 'frontend/css/banner.css',
		array(),
		DT_CONSENT_VERSION
	);

	wp_enqueue_script(
		'dt-consent-vorschau',
		DT_CONSENT_PLUGIN_URL . 'admin/js/vorschau.js',
		array(),
		DT_CONSENT_VERSION,
		true
	);
}
