<?php
/**
 * Der Ablauf: von der Aktivierung bis zum stehenden Banner, in vier Schritten.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WOFÜR ES DIESE DATEI GIBT
 *
 * Gemessen wird dieser Ablauf an einer einzigen FRAGE, und seit dem 19.09.2026
 * ausdrücklich nicht mehr an einer Zahl: Kommt ein Mensch, der nichts von
 * diesem Plugin weiß, allein von der Aktivierung bis zum stehenden Banner -
 * und wo bleibt er hängen?
 *
 * DIE ZEIT WIRD NOTIERT UND ENTSCHEIDET NICHTS. Die beiden früheren
 * Formulierungen - "eine Viertelstunde Fremdzeit" (FAB-021) und "unter einer
 * Stunde" (Abnahme erster Durchlauf) - gelten nicht mehr. Wer nach zwanzig
 * Minuten fertig ist und dreimal geraten hat, sagt mehr über diese Datei als
 * wer in zehn Minuten durchmarschiert.
 *
 * Gebaut wurde sie, weil vorher ein halber Arbeitstag nötig war - nicht, weil
 * etwas fehlte, sondern weil sechs Reiter dastanden und keiner sagte, welcher
 * zuerst.
 *
 * Vier Schritte, jeder beantwortet eine Frage, die der Betreiber wirklich hat:
 *
 *   1  Was läuft auf meiner Seite?   Die Funde, mit Host und Fundstelle.
 *   2  Was davon ist was?            Jeder Fund bekommt einen Dienst.
 *   3  Was steht im Banner?          Texte und die beiden rechtlichen Verweise.
 *   4  Stimmt es?                    Was offen ist - benannt, nicht verschwiegen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DIE BEDINGUNG, DIE ÜBER BRAUCHBAR ENTSCHEIDET: KEINE ZWEITE WAHRHEIT
 *
 * Diese Datei speichert keine Konfiguration. Nicht eine Zeile.
 *
 * Jedes Formular hier schickt an DIESELBE Adresse wie das Formular auf dem
 * zugehörigen Reiter - `admin_post_dt_consent_adopt`, `admin_post_dt_consent_save`,
 * `admin_post_dt_consent_assign_cookies`. Es ist derselbe Handler, dieselbe
 * Bereinigung, dieselbe Prüfung, dasselbe dt_consent_save_configuration(),
 * derselbe Archiveintrag. Der Ablauf steuert die Reihenfolge und die
 * Erklärung; er steuert nicht das Speichern.
 *
 * WAS SONST PASSIERT WÄRE, steht nicht in der Theorie, sondern im eigenen
 * Register: Die Cookie-Erklärung hatte zwei Wege zu denselben Angaben, und
 * einer davon war nach drei Ständen falsch (FAB-010 Abschnitt 4.1). Seitdem
 * gilt: eine Quelle, nicht zwei. Ein zweiter Speicherweg neben den Reitern
 * wäre derselbe Fehler, nur an der teuersten Stelle - dort, wo aus einer
 * Eingabe ein Eintrag im Nachweisarchiv wird.
 *
 * Der einzige Zustand, den diese Datei schreibt, ist ihr eigener
 * Fortschritt (Option `dt_consent_ablauf`). Er geht in keinen Fingerabdruck
 * ein und erzeugt keinen Archiveintrag - siehe die Begründung bei
 * dt_consent_ablauf_finish().
 *
 * Festgehalten wird das von tests-php/AblaufTest.php: derselbe Vorgang über
 * den Ablauf und über den Reiter, gleicher Fingerabdruck, gleicher
 * Archiveintrag.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DREI EIGENSCHAFTEN, OHNE DIE ES NICHTS TAUGT
 *
 * UNTERBRECHBAR UND WIEDERAUFNEHMBAR. Niemand macht das in einem Zug. Der
 * Ablauf merkt sich den Schritt, auf dem der Betreiber zuletzt stand, und
 * beginnt dort wieder - ohne dass jemand etwas anklicken muss, um "zu
 * speichern". Was auf dem Weg eingetragen wurde, liegt ohnehin in den
 * Optionen; der Fortschritt ist nur der Zeigefinger.
 *
 * ÜBERSPRINGBAR UND SPÄTER WIEDER ERREICHBAR. Der Ablauf ist ein Angebot und
 * keine Schleuse. Er steht dauerhaft im Menü - nicht nur einmal nach der
 * Aktivierung -, und wer ihn wegklickt, findet ihn dort wieder. Ein
 * Einrichtungsassistent, der sich nach dem ersten Wegklicken nicht mehr
 * aufrufen lässt, ist genau dann weg, wenn jemand ihn braucht: beim zweiten
 * Anlauf, drei Wochen später.
 *
 * DER HINWEIS AUF DER ÜBERSICHT IST SCHLIESSBAR, UND DAS WEGKLICKEN GILT.
 * Richtlinie 11 des Verzeichnisses verlangt das Erste; das Zweite verlangt
 * niemand außer dem Betreiber, der den Kasten sonst bei jedem Öffnen erneut
 * wegklickt. Beides hing am selben Fehler: Der Kasten stand zuerst ohne
 * "is-dismissible" da, und der Nachweis T-10 hat es beim ersten Lauf gefunden -
 * "Hinweis 2 auf der eigenen Seite laesst sich nicht schliessen."
 *
 * Weg ist dann der KASTEN und nicht der ZUGANG: Menüeintrag und Plugin-Zeile
 * hängen nicht am Hinweis. Ein Testfall hält genau das fest.
 *
 * SCHRITT 4 GRATULIERT NICHT. Er benennt, was offen ist. Ein Fund ohne
 * Zuordnung, ein fehlender Datenschutzlink, ein Dienst ohne Speicherdauer -
 * das steht dort, auch wenn es die Freude trübt. Ein Abschluss, der Mängel
 * verschweigt, ist schlimmer als gar keiner: Der Betreiber hält die
 * Einrichtung für fertig und erfährt vom Gegenteil durch eine Abmahnung.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Der Reiter, auf dem der Ablauf steht.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * BIS 1.0.17 WAR DAS EINE EIGENE UNTERSEITE, UND DIE BEGRÜNDUNG DAFÜR STEHT
 * HIER, WEIL SIE SICH ALS FALSCH HERAUSGESTELLT HAT
 *
 * Sie lautete: „Eine eigene Unterseite und kein siebter Reiter - der Ablauf
 * ist die Antwort auf ‚sechs Reiter, und keiner sagt welcher zuerst'. Als
 * siebter Reiter wäre er Teil des Problems."
 *
 * Der Gedanke war richtig und die Folge falsch. Der Ablauf wurde dadurch nicht
 * die Antwort auf die sechs Reiter, sondern ein **siebter Weg neben ihnen** -
 * und weil die Kauffassung demselben Muster folgte, standen am Ende vierzehn
 * Bildschirme auf zwei Benutzerführungen (DT, 25.10.2026).
 *
 * Dass der Reiter „Analyse" dieselben Renderer benutzte wie Schritt 1 und 2
 * dieses Ablaufs, machte es doppelt: zwei Wege zu demselben Inhalt.
 *
 * Jetzt ist der Ablauf der zweite Reiter - gleich hinter der Übersicht, dort,
 * wo man zuerst hinsieht. „Welcher zuerst?" beantwortet die Reihenfolge der
 * Leiste, nicht ein eigener Menüpunkt.
 */
define( 'DT_CONSENT_ABLAUF_TAB', 'einrichtung' );

/**
 * Die Option, in der der Fortschritt steht.
 */
define( 'DT_CONSENT_ABLAUF_OPTION', 'dt_consent_ablauf' );

add_action( 'admin_post_dt_consent_ablauf_finish', 'dt_consent_handle_ablauf_finish' );
add_action( 'admin_post_dt_consent_ablauf_restart', 'dt_consent_handle_ablauf_restart' );
add_action( 'wp_ajax_dt_consent_ablauf_hinweis_weg', 'dt_consent_handle_ablauf_hinweis_weg' );

/**
 * Die vier Schritte, an einer Stelle.
 *
 * Als Positivliste und nicht verstreut (Handbuch Regel 2.3): Eine Schrittzahl
 * aus der Adresszeile wird hiergegen geprüft, und wer einen Schritt ergänzt,
 * sieht hier, was dazugehört.
 *
 * 'frage' ist die Überschrift und keine Beschreibung. Sie steht in der Sprache
 * des Betreibers und nicht in der des Plugins: nicht "Inventarisierung",
 * sondern "Was läuft auf meiner Seite?".
 *
 * @return array<int, array<string, string>>
 */
function dt_consent_ablauf_steps() {
	return array(
		1 => array(
			'frage'   => __( 'What is running on my site?', 'dt-pm-consent' ),
			'kurz'    => __( 'Findings', 'dt-pm-consent' ),
			'rendern' => 'dt_consent_ablauf_step_findings',
		),
		2 => array(
			'frage'   => __( 'What is each of them?', 'dt-pm-consent' ),
			'kurz'    => __( 'Assign', 'dt-pm-consent' ),
			'rendern' => 'dt_consent_ablauf_step_assign',
		),
		3 => array(
			'frage'   => __( 'What does the banner say?', 'dt-pm-consent' ),
			'kurz'    => __( 'Banner', 'dt-pm-consent' ),
			'rendern' => 'dt_consent_ablauf_step_banner',
		),
		4 => array(
			'frage'   => __( 'Is it right?', 'dt-pm-consent' ),
			'kurz'    => __( 'Check', 'dt-pm-consent' ),
			'rendern' => 'dt_consent_ablauf_step_check',
		),
	);
}

/**
 * Ist das eine Schrittzahl, die es gibt?
 *
 * @param mixed $schritt Kandidat.
 * @return bool
 */
function dt_consent_ablauf_is_step( $schritt ) {
	return isset( dt_consent_ablauf_steps()[ (int) $schritt ] );
}

/**
 * Der erste Schritt.
 */
function dt_consent_ablauf_first_step() {
	$schritte = array_keys( dt_consent_ablauf_steps() );

	return (int) reset( $schritte );
}

/**
 * Der letzte Schritt.
 */
function dt_consent_ablauf_last_step() {
	$schritte = array_keys( dt_consent_ablauf_steps() );

	return (int) end( $schritte );
}

/**
 * Der gespeicherte Fortschritt, vollständig und mit Vorgaben.
 *
 * Die Vorgaben stehen hier und nicht bei jedem Zugriff: Ein Feld, das an fünf
 * Stellen mit fünf Vorgaben gelesen wird, hat fünf Bedeutungen.
 *
 * @return array<string, mixed>
 */
function dt_consent_ablauf_state() {
	$gespeichert = get_option( DT_CONSENT_ABLAUF_OPTION, array() );
	$gespeichert = is_array( $gespeichert ) ? $gespeichert : array();

	$state = array_merge(
		array(
			'schritt'          => dt_consent_ablauf_first_step(),
			'begonnen_am'      => '',
			'zuletzt_am'       => '',
			'abgeschlossen_am' => '',
			/*
			 * Wann der Hinweis auf der Uebersicht weggeklickt wurde.
			 *
			 * Er steht IM ZUSTAND DES ABLAUFS und nicht in einer eigenen
			 * Option: Beides gehoert zusammen - wer den Ablauf von vorn
			 * beginnt, soll auch den Hinweis wiederbekommen, und die
			 * Deinstallation raeumt dann eine Option statt zweier weg.
			 */
			'hinweis_weg'      => '',
			'plugin_fassung'   => '',
		),
		$gespeichert
	);

	if ( ! dt_consent_ablauf_is_step( $state['schritt'] ) ) {
		$state['schritt'] = dt_consent_ablauf_first_step();
	}

	$state['schritt'] = (int) $state['schritt'];

	return $state;
}

/**
 * Hält fest, wo der Betreiber gerade steht.
 *
 * DAS IST DIE GANZE WIEDERAUFNAHME. Es gibt keinen "Entwurf", der
 * zwischengespeichert und später übernommen wird - was eingetragen wurde,
 * steht bereits in den Optionen, weil jeder Schritt über den regulären
 * Speicherweg geht. Zwischenzustände, die auf ihre Übernahme warten, wären
 * die zweite Wahrheit durch die Hintertür: Man könnte sie vergessen, und dann
 * stünde im Banner etwas anderes als im Ablauf.
 *
 * @param int $schritt Der Schritt, der gerade angesehen wird.
 */
function dt_consent_ablauf_remember( $schritt ) {
	if ( ! dt_consent_ablauf_is_step( $schritt ) ) {
		return;
	}

	$state = dt_consent_ablauf_state();
	$jetzt = gmdate( 'Y-m-d H:i:s' );

	if ( '' === $state['begonnen_am'] ) {
		$state['begonnen_am'] = $jetzt;
	}

	$state['schritt']        = (int) $schritt;
	$state['zuletzt_am']     = $jetzt;
	$state['plugin_fassung'] = DT_CONSENT_VERSION;

	update_option( DT_CONSENT_ABLAUF_OPTION, $state );
}

/**
 * Ist der Ablauf schon einmal abgeschlossen worden?
 */
function dt_consent_ablauf_is_finished() {
	$state = dt_consent_ablauf_state();

	return '' !== (string) $state['abgeschlossen_am'];
}

/**
 * Die Adresse eines Schritts.
 *
 * @param int   $schritt Schrittzahl.
 * @param array $args    Zusätzliche Parameter (Meldungen nach einem Speichern).
 * @return string
 */
function dt_consent_ablauf_url( $schritt = null, $args = array() ) {
	$schritt = dt_consent_ablauf_is_step( $schritt ) ? (int) $schritt : dt_consent_ablauf_state()['schritt'];

	// Über dt_consent_tab_url(), nicht an ihr vorbei: Wer die Adresse der
	// Reiterleiste selbst zusammensetzt, baut beim nächsten Umbau eine, die
	// still ins Leere zeigt. TabsTest prüft genau das.
	return dt_consent_tab_url(
		DT_CONSENT_ABLAUF_TAB,
		array_merge( array( 'schritt' => $schritt ), $args )
	);
}

/**
 * Wohin nach dem Speichern - zurück in den Ablauf oder auf den Reiter?
 *
 * **Diese Funktion ist der ganze Eingriff in die bestehenden Handler.** Sie
 * beantwortet genau eine Frage: Von wo kam das Formular? Alles andere bleibt,
 * wie es war.
 *
 * Das versteckte Feld trägt die Schrittzahl und wird wie jede andere Eingabe
 * gegen eine Positivliste geprüft - dt_consent_ablauf_is_step(). Eine
 * erfundene Zahl fällt heraus und landet auf dem Reiter.
 *
 * DER NONCE IST ZU DIESEM ZEITPUNKT BEREITS GEPRÜFT. Jeder Aufrufer prüft
 * Capability und Nonce, bevor er irgendetwas liest; diese Funktion entscheidet
 * ausschließlich über das Rücksprungziel und schreibt nichts.
 *
 * @param string $tab  Der Reiter, auf den ohne Ablauf zurückgesprungen wird.
 * @param array  $args Meldungsparameter.
 * @return string
 */
function dt_consent_form_return_url( $tab, $args = array() ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce beim Aufrufer geprueft; hier nur das Ruecksprungziel, Positivliste in der Zeile darunter.
	$schritt = isset( $_POST['dtc_ablauf'] ) ? (int) $_POST['dtc_ablauf'] : 0;

	if ( dt_consent_ablauf_is_step( $schritt ) ) {
		return dt_consent_ablauf_url( $schritt, $args );
	}

	return dt_consent_tab_url( $tab, $args );
}

/**
 * Das versteckte Feld, mit dem ein Formular sagt: Ich stehe im Ablauf.
 *
 * @param int $schritt Der Schritt, auf den zurückgesprungen wird.
 */
function dt_consent_ablauf_field( $schritt ) {
	if ( ! dt_consent_ablauf_is_step( $schritt ) ) {
		return;
	}
	?>
	<input type="hidden" name="dtc_ablauf" value="<?php echo esc_attr( (string) (int) $schritt ); ?>" />
	<?php
}

/**
 * Schließt den Ablauf ab.
 *
 * ER SCHREIBT KEINE KONFIGURATION, UND DAS IST KEINE SPARSAMKEIT, SONDERN
 * EU-8.
 *
 * Ein "Fertig", das zur Sicherheit noch einmal dt_consent_save_configuration()
 * aufriefe, wäre ein Speichern ohne Änderung - und genau das hat bis 0.31.1
 * sämtliche erteilten Einwilligungen entwertet. Der Betreiber klickt auf
 * "Abschließen", und am nächsten Morgen sieht jeder Besucher das Banner
 * erneut, ohne dass sich eine einzige Angabe geändert hätte.
 *
 * Veröffentlicht wurde unterwegs: Jeder Schritt speichert über den regulären
 * Weg, und jede echte Änderung hat dort ihren Archiveintrag bekommen. Dieser
 * Knopf sagt nur: Ich bin durch.
 */
function dt_consent_handle_ablauf_finish() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_ablauf_finish' );

	$state = dt_consent_ablauf_state();

	$state['abgeschlossen_am'] = gmdate( 'Y-m-d H:i:s' );
	$state['zuletzt_am']       = $state['abgeschlossen_am'];
	$state['schritt']          = dt_consent_ablauf_last_step();
	$state['plugin_fassung']   = DT_CONSENT_VERSION;

	update_option( DT_CONSENT_ABLAUF_OPTION, $state );

	wp_safe_redirect( dt_consent_tab_url( 'uebersicht', array( 'ablauf' => 'fertig' ) ) );

	exit;
}

/**
 * Beginnt den Ablauf von vorn.
 *
 * Löscht ausschließlich den Fortschritt - keine Dienste, keine Texte, kein
 * Archiv. Wer "von vorn" liest und "alles weg" bekommt, hat einmal zu viel
 * geklickt und muss einen Shop neu einrichten.
 */
function dt_consent_handle_ablauf_restart() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_ablauf_restart' );

	delete_option( DT_CONSENT_ABLAUF_OPTION );

	wp_safe_redirect( dt_consent_ablauf_url( dt_consent_ablauf_first_step() ) );

	exit;
}

/**
 * Der Reiter.
 *
 * OHNE EIGENE HÜLLE UND OHNE EIGENE ÜBERSCHRIFT. Beides bringt
 * dt_consent_render_settings_page() mit, und zwei `<div class="wrap">`
 * ineinander geben in WordPress einen doppelten Rand. Bis 1.0.17 war das eine
 * eigene Seite, die beides selbst setzen musste.
 */
function dt_consent_render_ablauf_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$schritte = dt_consent_ablauf_steps();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nur die Auswahl des Schritts, gegen die Positivliste darunter geprueft.
	$gewuenscht = isset( $_GET['schritt'] ) ? (int) $_GET['schritt'] : 0;

	// KEIN SCHRITT IN DER ADRESSE HEISST: DA WEITERMACHEN, WO ICH WAR.
	// Das ist die Wiederaufnahme, und sie kostet genau diese Zeile.
	$aktuell = dt_consent_ablauf_is_step( $gewuenscht )
		? $gewuenscht
		: dt_consent_ablauf_state()['schritt'];

	dt_consent_ablauf_remember( $aktuell );
	?>
	<div class="dtc-ablauf">
		<?php dt_consent_render_ablauf_notices(); ?>
		<?php dt_consent_render_ablauf_progress( $aktuell ); ?>

		<h2><?php echo esc_html( $schritte[ $aktuell ]['frage'] ); ?></h2>

		<?php call_user_func( $schritte[ $aktuell ]['rendern'], $aktuell ); ?>

		<?php dt_consent_render_ablauf_footer( $aktuell ); ?>
	</div>
	<?php
}

/**
 * Die Schrittleiste.
 *
 * Sie ist zugleich die Navigation: Jeder Schritt ist anklickbar, auch der
 * vierte, auch beim ersten Besuch. Ein Assistent, der den Betreiber zwingt,
 * sich vorwärts zu klicken, nimmt ihm die Möglichkeit nachzusehen, was er
 * vorhin eingetragen hat - und das ist der häufigste Grund, warum jemand
 * mittendrin abbricht.
 */
function dt_consent_render_ablauf_progress( $aktuell ) {
	$schritte = dt_consent_ablauf_steps();
	?>
	<ol class="dtc-ablauf__schritte">
		<?php foreach ( $schritte as $nummer => $schritt ) : ?>
			<li class="dtc-ablauf__schritt<?php echo (int) $nummer === (int) $aktuell ? ' is-aktiv' : ''; ?>">
				<a href="<?php echo esc_url( dt_consent_ablauf_url( $nummer ) ); ?>"
					<?php echo (int) $nummer === (int) $aktuell ? 'aria-current="step"' : ''; ?>>
					<span class="dtc-ablauf__nummer"><?php echo esc_html( (string) $nummer ); ?></span>
					<span class="dtc-ablauf__kurz"><?php echo esc_html( $schritt['kurz'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
}

/**
 * Die Meldungen der Handler, die aus dem Ablauf heraus aufgerufen wurden.
 *
 * Sie kommen als Parameter zurück - dieselben, die auf den Reitern ausgewertet
 * werden. Ausgewertet wird hier nur, was den Betreiber im Ablauf angeht.
 */
function dt_consent_render_ablauf_notices() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nur Anzeige nach einem Redirect, keine Verarbeitung.
	$get = wp_unslash( $_GET );

	$adopted = isset( $get['adopted'] ) ? (int) $get['adopted'] : 0;
	$merged  = isset( $get['merged'] ) ? (int) $get['merged'] : 0;
	$cookies = isset( $get['assigned'] ) ? (int) $get['assigned'] : 0;
	$saved   = ! empty( $get['saved'] );

	/*
	 * DERSELBE STUMME FALL WIE AUF DEM REITER - und hier wiegt er schwerer.
	 *
	 * Der Uebernahme-Knopf im Ablauf laeuft durch denselben Handler
	 * (dt_consent_handle_adopt) und bringt dieselben Parameter zurueck. Diese
	 * Funktion wertete davon nur "es ist etwas passiert" aus; wer nichts
	 * ankreuzte, bekam eine neu geladene Seite ohne jeden Satz.
	 *
	 * Im Ablauf trifft das den Erstbedienenden - also genau den, fuer den der
	 * Ablauf da ist. Der Befund dazu stammt aus dem T-11-Durchlauf vom
	 * 10.10.2026 und betraf den Reiter; behoben sind beide Stellen, weil es
	 * derselbe Knopf, dasselbe Formular und derselbe Mensch ist.
	 */
	$unnamed  = isset( $get['unnamed'] ) ? (int) $get['unnamed'] : 0;
	$ohnekat  = isset( $get['ohnekategorie'] ) ? (int) $get['ohnekategorie'] : 0;
	$veraltet = isset( $get['veraltet'] ) ? (int) $get['veraltet'] : 0;

	if ( isset( $get['adopted'] )
		&& 0 === $adopted && 0 === $merged && 0 === $unnamed && 0 === $ohnekat && 0 === $veraltet ) {
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Nothing was adopted.', 'dt-pm-consent' ); ?></strong>
				<?php esc_html_e( 'No entry was ticked. Tick the box in the first column - filling in the name is not enough.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
	}

	if ( $adopted > 0 || $merged > 0 ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: 1: Anzahl neu angelegter Dienste, 2: Anzahl ergaenzter Dienste. */
					esc_html__( '%1$d service(s) added, %2$d extended.', 'dt-pm-consent' ),
					(int) $adopted,
					(int) $merged
				);
				?>
			</p>
		</div>
		<?php
	}

	if ( $cookies > 0 ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl zugeordneter Cookies. */
					esc_html__( '%d cookie(s) assigned.', 'dt-pm-consent' ),
					(int) $cookies
				);
				?>
			</p>
		</div>
		<?php
	}

	if ( $saved ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Saved.', 'dt-pm-consent' ); ?></p>
		</div>
		<?php
	}
}

/**
 * Der Fuß jedes Schritts: weiter, zurück - und der Ausstieg.
 *
 * DER AUSSTIEG STEHT AUF JEDEM SCHRITT UND NICHT NUR AUF DEM ERSTEN. Wer im
 * dritten Schritt merkt, dass er die Texte erst mit der Rechtsabteilung klären
 * muss, soll gehen können, ohne etwas kaputtzumachen - und ohne zu raten, ob
 * das Bisherige erhalten bleibt. Es bleibt: Es liegt in den Optionen, nicht in
 * einem Entwurf.
 */
function dt_consent_render_ablauf_footer( $aktuell ) {
	$erster = dt_consent_ablauf_first_step();
	$letzter = dt_consent_ablauf_last_step();
	?>
	<hr />
	<p class="dtc-ablauf__fuss">
		<?php if ( $aktuell > $erster ) : ?>
			<a class="button" href="<?php echo esc_url( dt_consent_ablauf_url( $aktuell - 1 ) ); ?>">
				<?php esc_html_e( '&laquo; Back', 'dt-pm-consent' ); ?>
			</a>
		<?php endif; ?>

		<?php if ( $aktuell < $letzter ) : ?>
			<a class="button button-primary" href="<?php echo esc_url( dt_consent_ablauf_url( $aktuell + 1 ) ); ?>">
				<?php esc_html_e( 'Next &raquo;', 'dt-pm-consent' ); ?>
			</a>
		<?php endif; ?>

		<a class="dtc-ablauf__spaeter" href="<?php echo esc_url( dt_consent_tab_url( 'uebersicht' ) ); ?>">
			<?php esc_html_e( 'Continue later', 'dt-pm-consent' ); ?>
		</a>
	</p>

	<p class="description">
		<?php esc_html_e( 'Nothing is lost when you leave. Every step saves as the tabs do.', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * SCHRITT 1 - Was läuft auf meiner Seite?
 * ---------------------------------------------------------------------------
 */

/**
 * Der erste Schritt zeigt und fragt nicht.
 *
 * Er beantwortet die Frage, mit der jeder Betreiber ankommt, und er beantwortet
 * sie mit Namen, Host und Fundstelle statt mit einer Zahl. "17 Funde" ist keine
 * Antwort - "YouTube, geladen von youtube.com, eingebunden auf /ueber-uns" ist
 * eine.
 *
 * Er nimmt nichts an und speichert nichts. Das ist der zweite Schritt.
 */
/**
 * Der Messgang: vier Stationen, in dieser Reihenfolge.
 *
 * **DIESELBE REIHENFOLGE WIE DER_WEG IN docker/messung-zahlungsdienste.sh.**
 * Das ist keine Anlehnung, sondern eine Zusicherung, und ein Testfall haelt
 * sie fest. Der Grund steht an der Aufrufstelle: Dieselbe Erweiterung laedt
 * auf dem kurzen Weg zwei Kennungen und auf diesem drei.
 *
 * Das Feld pfad ist der Teil, auf den der Testfall greift - er muss in DER_WEG
 * vorkommen, und zwar in dieser Folge. Es ist NICHT die Adresse, die der
 * Betreiber anklickt: Wie die Kasse eines Shops heisst, weiss dieses Plugin
 * nicht, und es raet nicht (der eine Knopf fuehrt auf die Startseite, alles
 * weitere findet der Betreiber selbst - es ist sein Shop).
 *
 * @return array Je Station schluessel, pfad, label und hinweis.
 */
function dt_consent_ablauf_messgang() {
	return array(
		array(
			'schluessel' => 'start',
			'pfad'       => '/',
			'label'      => __( 'Your home page', 'dt-pm-consent' ),
			'hinweis'    => '',
		),
		array(
			'schluessel' => 'produkt',
			'pfad'       => '/shop/',
			'label'      => __( 'One product', 'dt-pm-consent' ),
			'hinweis'    => __( 'and put it in the cart', 'dt-pm-consent' ),
		),
		array(
			'schluessel' => 'warenkorb',
			'pfad'       => '/cart/',
			'label'      => __( 'The cart', 'dt-pm-consent' ),
			'hinweis'    => '',
		),
		array(
			'schluessel' => 'kasse',
			'pfad'       => '/checkout/',
			'label'      => __( 'The checkout', 'dt-pm-consent' ),
			// GEMESSEN, NICHT BEHAUPTET: Drei PayPal-Kennungen laden in der
			// Kasse - die dritte aber nur, wenn vorher etwas im Warenkorb
			// lag. Das ist der Grund fuer die Reihenfolge, und deshalb steht
			// er hier und nicht in einer Fussnote.
			'hinweis'    => __( 'payment services turn up here - some of them only if the cart came first', 'dt-pm-consent' ),
		),
	);
}

/**
 * Der Rundgang, den die Einrichtung vorschlägt — passend zu dieser Website.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM NICHT dt_consent_ablauf_messgang() SELBST UMGESTELLT WIRD
 *
 * Weil die vier Stationen dort **gemessen** sind und von einem Testfall an
 * `DER_WEG` in docker/messung-zahlungsdienste.sh gebunden werden. Macht man
 * sie von WooCommerce abhängig, misst der Testfall je nach Umgebung etwas
 * anderes — und die Zusicherung, dass Messaufbau und Oberfläche denselben Weg
 * nennen, wäre nur noch manchmal wahr.
 *
 * Der Messgang bleibt also der Messgang. Diese Funktion wählt nur aus.
 *
 * BEFUND VOM 25.10.2026 (Durchsicht der Installation auf reihenfolge.info):
 * Auf einer Website ohne Shop standen hier „Warenkorb" und „Kasse" — Seiten,
 * die es dort nicht gibt. Wer dem Rundgang folgt und sie sucht, sucht
 * vergeblich und hält danach die Fundliste für unvollständig.
 *
 * @return array<int, array<string, string>>
 */
function dt_consent_ablauf_rundgang() {
	if ( dt_consent_shop_vorhanden() ) {
		return dt_consent_ablauf_messgang();
	}

	return array(
		array(
			'schluessel' => 'start',
			'pfad'       => '/',
			'label'      => __( 'Your home page', 'dt-pm-consent' ),
			'hinweis'    => '',
		),
		array(
			'schluessel' => 'einbettung',
			'pfad'       => '',
			'label'      => __( 'A page with an embedded video or map', 'dt-pm-consent' ),
			'hinweis'    => __( 'if you have one', 'dt-pm-consent' ),
		),
		array(
			'schluessel' => 'formular',
			'pfad'       => '',
			'label'      => __( 'A page with a form', 'dt-pm-consent' ),
			'hinweis'    => __( 'contact, booking, newsletter', 'dt-pm-consent' ),
		),
	);
}

function dt_consent_ablauf_step_findings( $schritt ) {
	$rows  = dt_consent_setup_rows();
	$split = dt_consent_split_rows( $rows );

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();
	$cookies    = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	// GEZAEHLT WERDEN GRUPPEN UND NICHT COOKIES - genauso wie auf dem Reiter
	// "Analyse". Zusammengehoerige Cookies sind EINE Entscheidung; wer sie
	// einzeln zaehlt, nennt dem Betreiber eine Zahl, die mit der Zahl seiner
	// Klicks nichts zu tun hat.
	$offene_cookies = dt_consent_group_cookies( $cookies['undeclared'] );
	$offen          = count( $split['attention'] ) + count( $offene_cookies );
	$ohne           = count( $split['rest'] );
	?>

	<?php /* EIN SATZ. */ ?>
	<p class="description" style="max-width:52em">
		<?php
		if ( dt_consent_shop_vorhanden() ) {
			esc_html_e( 'DT-PM Consent notes what your pages load while you look at them yourself - so walk through your shop once, in this order:', 'dt-pm-consent' );
		} else {
			esc_html_e( 'DT-PM Consent notes what your pages load while you look at them yourself - so walk through your website once:', 'dt-pm-consent' );
		}
		?>
	</p>

	<?php
	/*
	 * DER MESSGANG STEHT HIER, WEIL DIE MENGE DER FUNDE VON IHM ABHAENGT.
	 *
	 * Gemessen am 11.09.2026, zweimal derselbe Shop, dieselbe Erweiterung,
	 * verschiedene Wege:
	 *
	 *     nur Kasse                              2 PayPal-Kennungen
	 *     Startseite, Produkt, Warenkorb, Kasse  3 PayPal-Kennungen
	 *
	 * Die dritte Kennung laedt erst, wenn vorher etwas im Warenkorb lag. Wer
	 * gleich zur Kasse geht, bekommt eine kuerzere Liste und merkt es nicht -
	 * die Liste sieht genauso vollstaendig aus.
	 *
	 * Deshalb dieselben vier Stationen und dieselbe Reihenfolge wie im
	 * Messaufbau, docker/messung-zahlungsdienste.sh, Konstante DER_WEG. Ein
	 * Testfall haelt beides zusammen: Wer den Weg dort aendert und hier
	 * nicht, wird rot.
	 */
	?>
	<ol class="dtc-ablauf__messgang" style="max-width:52em">
		<?php foreach ( dt_consent_ablauf_rundgang() as $station ) : ?>
			<li>
				<strong><?php echo esc_html( $station['label'] ); ?></strong>
				<?php if ( '' !== $station['hinweis'] ) : ?>
					<span class="description"> - <?php echo esc_html( $station['hinweis'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php /* EIN KNOPF. */ ?>
	<p>
		<a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Open the website', 'dt-pm-consent' ); ?>
		</a>
		<span class="description" style="margin-left:.75em">
			<?php esc_html_e( 'Opens in a new tab. Come back here afterwards and reload.', 'dt-pm-consent' ); ?>
		</span>
	</p>

	<?php /* EIN ERGEBNIS. */ ?>
	<h3><?php esc_html_e( 'What has turned up so far', 'dt-pm-consent' ); ?></h3>

	<?php
	/*
	 * OB JEMAND NACHGESEHEN HAT, STEHT VOR DER LISTE - nicht hinter ihr.
	 *
	 * Die Liste darunter zaehlt, was beim Mitlesen aufgefallen ist. Der
	 * Prueflauf ist etwas anderes: Er vergleicht, was die Seite laedt, mit dem,
	 * was das Banner erklaert. Ist er nie gelaufen, ist eine kurze Liste kein
	 * gutes Zeichen, sondern eine unbeantwortete Frage (Begehung 19.09.2026).
	 */
	$letzter_lauf = dt_consent_last_scan();
	?>

	<?php if ( null === $letzter_lauf ) : ?>
		<p class="description" style="max-width:52em">
			<strong><?php esc_html_e( 'The scan has never run.', 'dt-pm-consent' ); ?></strong>
			<?php esc_html_e( 'Read along while you browse. Not yet compared with what the banner declares.', 'dt-pm-consent' ); ?>
			<a href="<?php echo esc_url( dt_consent_tab_url( 'pruefung' ) ); ?>"><?php esc_html_e( 'Run the scan', 'dt-pm-consent' ); ?></a>
		</p>
	<?php else : ?>
		<p class="description" style="max-width:52em">
			<?php
			printf(
				/* translators: %s: Zeitpunkt des letzten Prueflaufs. */
				esc_html__( 'Last scan: %s.', 'dt-pm-consent' ),
				esc_html( dt_consent_scan_format_date( isset( $letzter_lauf['time'] ) ? (int) $letzter_lauf['time'] : 0 ) )
			);
			?>
		</p>
	<?php endif; ?>

	<?php if ( 0 === $offen && 0 === $ohne ) : ?>
		<p class="description"><?php esc_html_e( 'Nothing yet. The list fills up as soon as you have opened a page of your website.', 'dt-pm-consent' ); ?></p>
	<?php else : ?>
		<p>
			<?php
			printf(
				/*
				 * "brauchen keine" UND NICHT "sind bereits zugeordnet".
				 *
				 * Der Satz hiess bis 0.33.1 "%2$d are already assigned" - und
				 * war falsch: Gezaehlt wird $split['rest'], also Funde vom
				 * eigenen Server, die gar keine Entscheidung brauchen.
				 * Zugeordnet ist davon keiner. Auf einer frischen Installation
				 * mit NULL eingetragenen Diensten stand damit "62 are already
				 * assigned" auf dem Schirm (Vorlauf vom 11.09.2026, B-19) -
				 * ein Betreiber liest das als "das Plugin hat schon 62 Sachen
				 * erledigt" und unterschaetzt, was noch kommt.
				 */
				/* translators: 1: Funde, die eine Entscheidung brauchen, 2: Funde ohne Entscheidungsbedarf. */
				esc_html__( '%1$d finding(s) need a decision in the next step, %2$d need none - they come from your own server.', 'dt-pm-consent' ),
				(int) $offen,
				(int) $ohne
			);
			?>
		</p>

		<?php if ( ! empty( $split['attention'] ) ) : ?>
			<?php dt_consent_render_ablauf_fundliste( $split['attention'] ); ?>
		<?php endif; ?>

		<?php if ( ! empty( $cookies['undeclared'] ) ) : ?>
			<h4><?php esc_html_e( 'Cookies', 'dt-pm-consent' ); ?></h4>
			<?php dt_consent_render_cookie_table( $cookies['undeclared'] ); ?>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	/*
	 * DER SAMMLER IST EIN ANGEBOT DANACH, KEIN DRITTER WEG DANEBEN.
	 *
	 * Bis 0.33.1 standen auf diesem Schritt drei Mechanismen gleichrangig
	 * nebeneinander - der Prueflauf-Hinweis ganz oben, der Satz "die Liste
	 * fuellt sich beim Browsen", und darunter der Sammler mit "The collector
	 * is switched off". Keiner sagte, welcher zuerst dran ist, und der
	 * ausgeschaltete Sammler sah aus wie ein Widerspruch zum Satz darueber
	 * (Vorlauf vom 11.09.2026, erstes Zoegern).
	 *
	 * Jetzt: Ein Weg oben, und der Sammler eingeklappt darunter - fuer den
	 * Fall, dass in der Liste Cookies fehlen. Wer ihn nicht braucht, sieht
	 * ihn nicht.
	 */
	?>
	<details class="dtc-ablauf__angebot">
		<summary><?php esc_html_e( 'A cookie is missing from the list', 'dt-pm-consent' ); ?></summary>
		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'Scripts are noted automatically. Cookies set only in the browser need the collector, which is off until you switch it on.', 'dt-pm-consent' ); ?>
		</p>
		<?php dt_consent_render_collector_status(); ?>
	</details>
	<?php
}

/**
 * Die Fundliste als reine Anzeige - ohne ein einziges Eingabefeld.
 *
 * **DIESE FUNKTION IST DIE BEHEBUNG VON B-18, UND SIE EXISTIERT NUR DESHALB.**
 *
 * Der erste Schritt hat bis 0.33.1 dt_consent_render_setup_table() benutzt -
 * dieselbe Tabelle, mit der im zweiten Schritt zugeordnet wird. Gemessen im
 * Vorlauf vom 11.09.2026:
 *
 *     anzahlEingabefelder: 18
 *     inFormular:           0
 *     ohneFormular:        18
 *
 * Achtzehn Ankreuzfelder, Namensfelder und Kategorie-Auswahlen, anklickbar und
 * wirkungslos - sie standen in keinem Formular. Wer dort etwas ausfuellte und
 * auf "Weiter" klickte, verlor es wortlos und fand im zweiten Schritt dieselbe
 * Tabelle leer wieder vor.
 *
 * **Das bricht die Zusage, die dieses Plugin an jeder anderen Stelle haelt:
 * dass gespeichert ist, was dasteht.** Ein Betreiber, der einmal Eingaben
 * verloren hat, traut dem naechsten Formular nicht mehr - und das kostet mehr
 * als die Minute, die er noch einmal tippt.
 *
 * Der erste Schritt ZEIGT. Der zweite fragt. Seitdem sind das zwei Tabellen.
 *
 * @param array $rows Fundzeilen aus dt_consent_split_rows()['attention'].
 */
function dt_consent_render_ablauf_fundliste( $rows ) {
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Found', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Origin', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Recognised as', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $row ) : ?>
			<tr>
				<td>
					<strong><?php echo esc_html( dt_consent_readable_script_label( $row ) ); ?></strong>
					<?php
					// Die Fundstelle - dieselbe Funktion wie im zweiten
					// Schritt, damit beide Schritte dasselbe sagen.
					dt_consent_render_fundstelle( $row );

					dt_consent_render_technical_details(
						array(
							__( 'Identifier', 'dt-pm-consent' ) => isset( $row['handle'] ) ? $row['handle'] : '',
							__( 'Address', 'dt-pm-consent' )    => isset( $row['src'] ) ? $row['src'] : '',
						)
					);
					?>
				</td>
				<td><?php echo esc_html( dt_consent_origin_label( isset( $row['origin'] ) ? $row['origin'] : '' ) ); ?></td>
				<td>
					<?php if ( ! empty( $row['proposal']['known'] ) ) : ?>
						<?php echo esc_html( $row['proposal']['name'] ); ?>
					<?php else : ?>
						<span class="description"><?php esc_html_e( 'Not recognised - you give it a name in the next step.', 'dt-pm-consent' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * SCHRITT 2 - Was davon ist was?
 * ---------------------------------------------------------------------------
 */

/**
 * Der zweite Schritt ordnet zu - über den bestehenden Übernahme-Handler.
 *
 * Das Formular ist dasselbe wie auf dem Reiter "Analyse", bis auf ein
 * verstecktes Feld: die Schrittzahl, damit der Handler weiß, wohin er
 * zurückspringt. Kein eigener Speicherweg, keine eigene Bereinigung - siehe
 * den Dateikopf.
 *
 * WO EINE VORLAGE PASST, IST ES EIN KLICK. Der Vorschlag kommt aus
 * dt_consent_build_proposals(), also aus dem mitgelieferten Dienstekatalog:
 * Name, Kategorie, Anbieter, Zweck und Speicherdauer stehen dann schon da, und
 * der Betreiber setzt nur ein Häkchen. Wo keine passt, füllt er zwei Felder -
 * Name und Kategorie - und kann den Rest später auf dem Reiter "Dienste"
 * nachtragen.
 */
function dt_consent_ablauf_step_assign( $schritt ) {
	$rows  = dt_consent_setup_rows();
	$split = dt_consent_split_rows( $rows );

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();
	$cookies    = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	$offene_cookies = dt_consent_group_cookies( $cookies['undeclared'] );
	$offen          = count( $split['attention'] ) + count( $offene_cookies );

	if ( 0 === $offen ) {
		?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'Every finding is assigned. Nothing to do here.', 'dt-pm-consent' ); ?></p>
		</div>
		<?php
		return;
	}
	?>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'Tick what you want to adopt. Where we recognise the service, the details are filled in. Where we do not, give it a name and a category.', 'dt-pm-consent' ); ?>
	</p>

	<div class="notice notice-warning inline">
		<p style="max-width:52em">
			<?php esc_html_e( 'Every adoption changes the scope of the consent: consents so far become invalid and the banner appears again. Settle everything in one go.', 'dt-pm-consent' ); ?>
		</p>
	</div>

	<?php if ( ! empty( $split['attention'] ) ) : ?>
		<h3><?php esc_html_e( 'Scripts', 'dt-pm-consent' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dt_consent_adopt" />
			<?php dt_consent_ablauf_field( $schritt ); ?>
			<?php wp_nonce_field( 'dt_consent_adopt' ); ?>
			<?php dt_consent_render_setup_table( $split['attention'] ); ?>
			<?php submit_button( __( 'Adopt selected', 'dt-pm-consent' ) ); ?>
		</form>
	<?php endif; ?>

	<?php if ( ! empty( $cookies['undeclared'] ) ) : ?>
		<h3><?php esc_html_e( 'Cookies', 'dt-pm-consent' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dt_consent_assign_cookies" />
			<?php dt_consent_ablauf_field( $schritt ); ?>
			<?php wp_nonce_field( 'dt_consent_assign_cookies' ); ?>
			<?php dt_consent_render_cookie_assignment_table( $cookies['undeclared'] ); ?>
			<?php submit_button( __( 'Assign selected', 'dt-pm-consent' ) ); ?>
		</form>
	<?php endif; ?>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * SCHRITT 3 - Was steht im Banner?
 * ---------------------------------------------------------------------------
 */

/**
 * Der dritte Schritt: die Texte und die beiden rechtlichen Verweise.
 *
 * Dasselbe Feld-Rendering wie auf dem Reiter "Banner"
 * (dt_consent_render_text_fields), dasselbe Formularziel, dieselben
 * Abschnittsmeldungen. Was hier fehlt, fehlt mit Absicht: Einwilligungsdauer
 * und Cookie-Domain sind Einstellungen für den zweiten Durchgang, nicht für
 * die erste Stunde. Sie stehen unverändert auf dem Reiter.
 *
 * ACHTUNG BEIM ABSCHNITTSFELD: Gemeldet wird nur 'texts'. Würde hier
 * zusätzlich 'lifetime' angemeldet, ohne dass das Formular das Feld enthält,
 * überschriebe der Handler die eingestellte Dauer mit seiner Vorgabe von 365
 * Tagen - stillschweigend. Was nicht im Formular steht, wird nicht angemeldet;
 * genau dafür gibt es die Positivliste in dt_consent_submitted_sections().
 */
function dt_consent_ablauf_step_banner( $schritt ) {
	$texts = dt_consent_get_texts();
	?>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'This is what your visitors read. "Accept all" and "Reject all" cannot be edited - they have to be equivalent.', 'dt-pm-consent' ); ?>
	</p>

	<?php dt_consent_render_ablauf_legal_block( $schritt ); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_save" />
		<input type="hidden" name="tab" value="banner" />
		<?php dt_consent_ablauf_field( $schritt ); ?>
		<?php dt_consent_section_field( 'texts' ); ?>
		<?php wp_nonce_field( 'dt_consent_save' ); ?>

		<?php dt_consent_render_text_fields( $texts ); ?>

		<?php submit_button( __( 'Save banner', 'dt-pm-consent' ) ); ?>
	</form>

	<?php
	/*
	 * DIE VORSCHAU - dieselbe Funktion wie auf dem Reiter "Banner". Sie steht
	 * hinter dem Formular und nicht darin: Sie ist eine Abbildung dessen, was
	 * das Formular beschreibt, und kein Teil davon.
	 */
	dt_consent_render_vorschau();
}

/**
 * Die beiden rechtlichen Verweise - mit ihrem Zustand und einem Weg.
 *
 * **EIN BENANNTER MANGEL OHNE WEG DORTHIN IST EINE BESCHWERDE.** Bis 0.33.1
 * stand hier nur die Warnung "im Banner fehlt der Verweis auf die
 * Datenschutzerklärung" - und auf einem frischen WordPress gab es die Seite
 * gar nicht, auf die sie hätte verweisen sollen. Der Betreiber musste den
 * Ablauf verlassen (B-20).
 *
 * Drei Zustände, drei verschiedene Sätze, und nur einer davon ist erledigt:
 *
 *   fehlt    Es gibt keine Adresse. Knopf: anlegen und verknüpfen.
 *   entwurf  Die Seite steht, ist aber nicht veröffentlicht - für den
 *            Besucher eine Fehlerseite. Weg: bearbeiten und veröffentlichen.
 *   steht    Erledigt.
 *
 * Der Knopf legt die Seite als ENTWURF an. Das ist kein halber Dienst,
 * sondern die Grenze: Den Text schreibt der Betreiber. Siehe
 * dt_consent_handle_legal_page().
 */
function dt_consent_render_ablauf_legal_block( $schritt ) {
	$zustaende = dt_consent_legal_link_states( dt_consent_get_texts(), (string) get_privacy_policy_url() );
	$seiten    = dt_consent_legal_pages();

	$offen = array_filter(
		$zustaende,
		static function ( $zustand ) {
			return 'steht' !== $zustand;
		}
	);

	if ( empty( $offen ) ) {
		?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'Privacy policy and legal notice are linked and published.', 'dt-pm-consent' ); ?></p>
		</div>
		<?php
		return;
	}
	?>
	<div class="notice notice-error dtc-ablauf__recht">
		<p><strong><?php esc_html_e( 'Missing legal references', 'dt-pm-consent' ); ?></strong></p>
		<p style="max-width:52em">
			<?php esc_html_e( 'Both pages have to stay reachable while the banner is shown. The plugin can create and link them - it cannot write them.', 'dt-pm-consent' ); ?>
		</p>

		<table class="widefat striped" style="margin:.5em 0 1em">
			<tbody>
			<?php foreach ( $zustaende as $schluessel => $zustand ) : ?>
				<tr>
					<td style="width:14em"><strong><?php echo esc_html( $seiten[ $schluessel ]['titel'] ); ?></strong></td>
					<td>
						<?php if ( 'steht' === $zustand ) : ?>
							<?php esc_html_e( 'Linked and published.', 'dt-pm-consent' ); ?>
						<?php elseif ( 'entwurf' === $zustand ) : ?>
							<?php esc_html_e( 'The page exists and is linked, but it is still a draft - a visitor gets an error page. Write it and publish it.', 'dt-pm-consent' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'No page and no address.', 'dt-pm-consent' ); ?>
						<?php endif; ?>
					</td>
					<td style="width:18em">
						<?php if ( 'fehlt' === $zustand ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="dt_consent_legal_page" />
								<input type="hidden" name="welche" value="<?php echo esc_attr( $schluessel ); ?>" />
								<?php dt_consent_ablauf_field( $schritt ); ?>
								<?php wp_nonce_field( 'dt_consent_legal_page' ); ?>
								<button type="submit" class="button">
									<?php esc_html_e( 'Create page and link it', 'dt-pm-consent' ); ?>
								</button>
							</form>
						<?php elseif ( 'entwurf' === $zustand ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">
								<?php esc_html_e( 'To the pages', 'dt-pm-consent' ); ?>
							</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'A page created here stays a draft on purpose: an empty published privacy policy looks like a duty fulfilled. The last step keeps naming it.', 'dt-pm-consent' ); ?>
		</p>
	</div>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * SCHRITT 4 - Stimmt es?
 * ---------------------------------------------------------------------------
 */

/**
 * Was noch offen ist - als reine Funktion, ohne WordPress.
 *
 * SIE STEHT HIER UND NICHT IM SEITENAUFBAU, WEIL SIE DIE AUSSAGE IST. Der
 * vierte Schritt ist die einzige Stelle, an der das Plugin sagt "so, wie es
 * jetzt steht, ist es unvollständig" - und diese Aussage muss prüfbar sein,
 * ohne dass jemand eine Seite rendert und in HTML nach Wörtern sucht.
 *
 * Jeder Punkt trägt eine Kennung ('art') und einen fertigen Satz. Die Kennung
 * ist das, wogegen ein Testfall prüft; der Satz ist das, was der Betreiber
 * liest. Beides auseinanderzuhalten ist dieselbe Entscheidung wie bei
 * dt_consent_missing_legal_links().
 *
 * @param array $rows      Offene Fundzeilen (Skripte), aus dt_consent_split_rows()['attention'].
 * @param array $cookies   Nicht deklarierte Cookies.
 * @param array $texts     Die wirksamen Texte.
 * @param array $services  Die eingetragenen Dienste.
 * @param array $categories Die wirksamen Kategorien.
 * @param string $fallback_privacy Die in WordPress hinterlegte Datenschutzseite.
 * @param array|null $signatures Der Dienstekatalog; null holt ihn.
 * @return array<int, array<string, mixed>> Offene Punkte, je mit 'art', 'anzahl'.
 */
/**
 * Die betroffenen Dienste eines offenen Punktes - Name und Sprungziel.
 *
 * WARUM DAS SEIT 1.0.8 DASTEHT (Befund vom 04.10.2026)
 *
 * Schritt 4 meldete "Bei 1 Dienst fehlt eine Pflichtangabe" und verlinkte
 * auf den Reiter "Dienste" - ohne zu sagen, auf welchen. Bei vier
 * eingetragenen Diensten blieb die Korrektur dem Zufall ueberlassen, und
 * das bei genau der Angabe, die im Banner stehen muss.
 *
 * Der Name war dabei die ganze Zeit greifbar: Dieselbe Schleife, die zaehlt,
 * haelt den Dienst in der Hand. Der Reiter "Dienste" nebenan nennt ihn seit
 * jeher - mit derselben Pruefung, dt_consent_missing_fields().
 *
 * @param array    $services Diensteliste, wie sie in der Option steht.
 * @param callable $trifft   Pruefung je Dienst.
 * @return array<int, array{name: string, anker: string}>
 */
function dt_consent_ablauf_betroffene_dienste( $services, $trifft ) {
	$doppelt   = dt_consent_service_anchor_duplicates( $services );
	$betroffen = array();

	foreach ( (array) $services as $index => $service ) {
		if ( ! is_array( $service ) || ! $trifft( $service ) ) {
			continue;
		}

		$betroffen[] = array(
			'name'  => isset( $service['name'] ) ? (string) $service['name'] : '',
			'anker' => dt_consent_service_anchor( $service, $index, $doppelt ),
		);
	}

	return $betroffen;
}

/**
 * Die Namen eines Punktes als Satz - und er sagt, wenn er abschneidet.
 *
 * DREI NAMEN, DANN EINE ZAHL. Eine Aufzaehlung von zwoelf Diensten ist
 * keine Hilfe mehr, sondern eine Wand. Abgeschnitten wird deshalb - aber
 * NIE still: Der Rest wird gezaehlt und genannt. Eine Liste, die
 * stillschweigend endet, ist genau der Fehler, den die Bestandsaufnahme im
 * Sammler gefunden hat.
 *
 * @param array $betroffen Eintraege aus dt_consent_ablauf_betroffene_dienste().
 * @return string Satz oder '' wenn nichts bekannt ist.
 */
function dt_consent_ablauf_namen_satz( $betroffen ) {
	$namen = array();

	foreach ( (array) $betroffen as $eintrag ) {
		$name = isset( $eintrag['name'] ) ? trim( (string) $eintrag['name'] ) : '';

		if ( '' !== $name ) {
			$namen[] = $name;
		}
	}

	if ( empty( $namen ) ) {
		return '';
	}

	$gezeigt = array_slice( $namen, 0, 3 );
	$rest    = count( $namen ) - count( $gezeigt );

	if ( $rest > 0 ) {
		return sprintf(
			/* translators: 1: Namen der Dienste, durch Komma getrennt. 2: Anzahl der uebrigen. */
			_n(
				'Affected: %1$s and %2$d more.',
				'Affected: %1$s and %2$d more.',
				$rest,
				'dt-pm-consent'
			),
			implode( ', ', $gezeigt ),
			$rest
		);
	}

	return sprintf(
		/* translators: %s: Namen der Dienste, durch Komma getrennt. */
		__( 'Affected: %s.', 'dt-pm-consent' ),
		implode( ', ', $gezeigt )
	);
}

function dt_consent_ablauf_open_points( $rows, $cookies, $texts, $services, $categories, $fallback_privacy, $signatures = null, $scan_gelaufen = null ) {
	$punkte = array();

	/*
	 * EIN NIE GELAUFENER PRUEFLAUF STEHT GANZ OBEN - und zwar VOR den Funden.
	 *
	 * Ohne Prueflauf ist die Fundliste nicht leer, sondern UNBEKANNT. Genau
	 * das war der Befund aus der Begehung vom 19.09.2026: Der Ablauf meldete
	 * "fertig" bei null Diensten und ohne einen einzigen Lauf, waehrend auf
	 * der Seite zwei blockierpflichtige Fundstellen lagen. Keine der beiden
	 * wurde aufgehalten, und nichts in der Oberflaeche sagte, dass niemand
	 * nachgesehen hatte.
	 *
	 * null heisst "der Aufrufer weiss es nicht und fragt nicht danach" - dann
	 * bleibt der Punkt weg. Nur wer den Zustand kennt, gibt false herein.
	 */
	if ( false === $scan_gelaufen ) {
		$punkte[] = array(
			'art'    => 'never_scanned',
			'anzahl' => 0,
		);
	}

	/*
	 * DER WICHTIGSTE PUNKT STEHT ZUERST: ein Fund, den niemand zugeordnet hat.
	 *
	 * Er ist der einzige, bei dem das Plugin etwas WEISS, das der Betreiber
	 * nicht weiß - die anderen Punkte betreffen Felder, die er selbst leer
	 * gelassen hat. Ein nicht zugeordneter Fund heißt: Auf der Seite läuft
	 * etwas, das das Banner nicht erwähnt und die Blockade nicht aufhält.
	 */
	if ( ! empty( $rows ) ) {
		$punkte[] = array(
			'art'    => 'unassigned_finding',
			'anzahl' => count( $rows ),
		);
	}

	if ( ! empty( $cookies ) ) {
		$punkte[] = array(
			'art'    => 'unassigned_cookie',
			'anzahl' => count( $cookies ),
		);
	}

	/*
	 * DREI ZUSTAENDE, ZWEI DAVON OFFEN - und sie bedeuten Verschiedenes.
	 *
	 * "Fehlt" heisst: Es gibt keine Seite. "Entwurf" heisst: Es gibt sie, der
	 * Verweis steht, und ein Besucher bekommt trotzdem eine Fehlerseite. Wer
	 * beides in einen Satz wirft, schickt den Betreiber eine Seite anlegen,
	 * die er nur noch veroeffentlichen muesste.
	 */
	foreach ( dt_consent_legal_link_states( $texts, $fallback_privacy ) as $schluessel => $zustand ) {
		if ( 'steht' === $zustand ) {
			continue;
		}

		$punkte[] = array(
			'art'    => ( 'entwurf' === $zustand ? 'draft_' : 'missing_' )
				. ( 'privacy' === $schluessel ? 'privacy_url' : 'imprint_url' ),
			'anzahl' => 1,
		);
	}

	/*
	 * ZWEI VERSCHIEDENE SACHEN, ZWEI PUNKTE - genau wie auf der Übersicht.
	 *
	 * FEHLENDE PFLICHTANGABE heißt: Der Dienst wird aufgehalten und freigegeben
	 * wie er soll, aber das Banner kann nicht sagen, wer er ist und wie lange
	 * er speichert. Das behebt der Betreiber, indem er ein Feld ausfüllt.
	 *
	 * MANGEL heißt etwas anderes: keine Kategorie (der Besucher kann ihn nie
	 * freigeben), oder das Plugin kommt an ihn gar nicht heran (FAB-026). Das
	 * ist nicht mit einem Feld erledigt, und es in einen Satz mit den
	 * fehlenden Angaben zu werfen, verschweigt genau den Unterschied.
	 */
	$unvollstaendig = dt_consent_ablauf_betroffene_dienste(
		$services,
		static function ( $service ) {
			return ! empty( dt_consent_missing_fields( $service ) );
		}
	);

	if ( ! empty( $unvollstaendig ) ) {
		$punkte[] = array(
			'art'       => 'incomplete_service',
			'anzahl'    => count( $unvollstaendig ),
			'betroffen' => $unvollstaendig,
		);
	}

	/*
	 * EINE ENTSCHEIDUNG, DIE DIE VORLAGE NICHT VORWEGNEHMEN WOLLTE.
	 *
	 * Sieben Vorlagen lassen die Kategorie offen. Wer einen davon unter
	 * "Notwendig" fuehrt, hat die Frage beantwortet - und zwar mit der einzigen
	 * Antwort, bei der der Besucher nicht gefragt wird. Das kann richtig sein;
	 * es gehoert nur gesehen. Begruendung in dt_consent_implausible_necessary().
	 */
	$unplausibel = dt_consent_implausible_necessary( $services, $signatures );

	if ( ! empty( $unplausibel ) ) {
		$punkte[] = array(
			'art'       => 'necessary_but_open',
			'anzahl'    => count( $unplausibel ),
			'dienste'   => $unplausibel,
			// dt_consent_implausible_necessary() liefert nur Namen. Fuer den
			// Sprung braucht es den Dienst selbst - hier ueber den Namen
			// gesucht. Zwei Dienste gleichen Namens sind damit nicht
			// unterscheidbar; der Sprung landet dann auf dem ersten.
			'betroffen' => dt_consent_ablauf_betroffene_dienste(
				$services,
				static function ( $service ) use ( $unplausibel ) {
					return in_array(
						isset( $service['name'] ) ? (string) $service['name'] : '',
						$unplausibel,
						true
					);
				}
			),
		);
	}

	/*
	 * B-34: OHNE GUELTIGE KATEGORIE ist ein eigener Punkt und steht vor den
	 * uebrigen Maengeln. Der Dienst blockiert - das ist richtig -, aber der
	 * Besucher kann ihn nie freigeben, und still bleiben darf das nicht.
	 * Er wird bei den uebrigen Maengeln nicht ein zweites Mal gezaehlt.
	 */
	$ohne_kategorie = dt_consent_ablauf_betroffene_dienste(
		$services,
		static function ( $service ) use ( $categories ) {
			return dt_consent_service_without_valid_category( $service, $categories );
		}
	);

	if ( ! empty( $ohne_kategorie ) ) {
		$punkte[] = array(
			'art'       => 'uncategorised_service',
			'anzahl'    => count( $ohne_kategorie ),
			'betroffen' => $ohne_kategorie,
		);
	}

	/*
	 * DIE ABGRENZUNG BLEIBT, WIE SIE WAR: Wer schon ohne Kategorie gemeldet
	 * ist, wird hier nicht ein zweites Mal gezaehlt. Bis 1.0.7 geschah das
	 * ueber eine Subtraktion zweier Zahlen; jetzt ueber die Dienste selbst -
	 * dasselbe Ergebnis, aber es bleibt nachvollziehbar, WER gemeint ist.
	 */
	$ohne_kategorie_anker = array();

	foreach ( $ohne_kategorie as $eintrag ) {
		$ohne_kategorie_anker[] = $eintrag['anker'];
	}

	$mangelhaft = dt_consent_ablauf_betroffene_dienste(
		$services,
		static function ( $service ) use ( $categories ) {
			return ! empty( dt_consent_service_defects( $service, $categories ) );
		}
	);

	$mangelhaft = array_values(
		array_filter(
			$mangelhaft,
			static function ( $eintrag ) use ( $ohne_kategorie_anker ) {
				return ! in_array( $eintrag['anker'], $ohne_kategorie_anker, true );
			}
		)
	);

	if ( ! empty( $mangelhaft ) ) {
		$punkte[] = array(
			'art'       => 'defective_service',
			'anzahl'    => count( $mangelhaft ),
			'betroffen' => $mangelhaft,
		);
	}

	/*
	 * KEIN EINZIGER DIENST IST EIN EIGENER PUNKT und nicht dasselbe wie "keine
	 * offenen Funde". Eine Installation ohne jeden Dienst zeigt ein Banner,
	 * das über nichts einwilligt - und sieht in jeder Zählung oben aus wie
	 * eine fertig eingerichtete.
	 */
	if ( empty( $services ) ) {
		$punkte[] = array(
			'art'    => 'no_services',
			'anzahl' => 0,
		);
	}

	return $punkte;
}

/**
 * Der Satz zu einem offenen Punkt.
 *
 * Ganze Sätze je Fall statt eines Satzes mit eingesetztem Begriff - dieselbe
 * Begründung wie bei dt_consent_render_legal_link_warning(): Ein Fragment
 * trägt im Deutschen einen Fall, den eine andere Sprache anders beugt.
 *
 * @param array $punkt Ein Eintrag aus dt_consent_ablauf_open_points().
 * @return string
 */
function dt_consent_ablauf_point_text( $punkt ) {
	$anzahl = isset( $punkt['anzahl'] ) ? (int) $punkt['anzahl'] : 0;

	/*
	 * DER NAME GEHOERT AN DEN SATZ, NICHT NUR DIE ZAHL (04.10.2026).
	 *
	 * "Bei 1 Dienst fehlt eine Pflichtangabe" beantwortet die Frage nicht,
	 * die der Betreiber hat - er hat vier Dienste und weiss danach so viel
	 * wie vorher. Angehaengt wird deshalb, wen es trifft; den Satz selbst
	 * ruehrt das nicht an, damit jede Sprache ihn weiter fuer sich beugen
	 * kann.
	 */
	$wen = dt_consent_ablauf_namen_satz( isset( $punkt['betroffen'] ) ? $punkt['betroffen'] : array() );

	if ( '' !== $wen ) {
		$satz = dt_consent_ablauf_point_satz( $punkt, $anzahl );

		return '' === $satz ? '' : $satz . ' ' . $wen;
	}

	return dt_consent_ablauf_point_satz( $punkt, $anzahl );
}

/**
 * Der Satz ohne die Namen - die eigentliche Fallunterscheidung.
 *
 * Herausgeloest aus dt_consent_ablauf_point_text(), damit der Zusatz "wen
 * es trifft" an genau einer Stelle angehaengt wird und nicht in jedem der
 * elf Faelle wiederholt werden muss.
 *
 * @param array $punkt  Ein Eintrag aus dt_consent_ablauf_open_points().
 * @param int   $anzahl Zahl der betroffenen Faelle.
 * @return string
 */
function dt_consent_ablauf_point_satz( $punkt, $anzahl ) {
	switch ( isset( $punkt['art'] ) ? $punkt['art'] : '' ) {
		case 'unassigned_finding':
			return sprintf(
				/* translators: %d: Anzahl nicht zugeordneter Funde. */
				_n(
					'%d finding is not assigned to any service. The banner does not mention it, and blocking does not hold it back.',
					'%d findings are not assigned to any service. The banner does not mention them, and blocking does not hold them back.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'unassigned_cookie':
			return sprintf(
				/* translators: %d: Anzahl nicht zugeordneter Cookies. */
				_n(
					'%d cookie is set on your site without belonging to a declared service.',
					'%d cookies are set on your site without belonging to a declared service.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'missing_privacy_url':
			return __( 'The banner has no link to the privacy policy.', 'dt-pm-consent' );

		case 'missing_imprint_url':
			return __( 'The banner has no link to the legal notice.', 'dt-pm-consent' );

		case 'draft_privacy_url':
			return __( 'The privacy policy is linked but still a draft - a visitor gets an error page.', 'dt-pm-consent' );

		case 'draft_imprint_url':
			return __( 'The legal notice is linked but still a draft - a visitor gets an error page.', 'dt-pm-consent' );

		case 'incomplete_service':
			return sprintf(
				/* translators: %d: Anzahl unvollstaendiger Dienste. */
				_n(
					'%d service is missing a mandatory detail - provider, purpose or storage period.',
					'%d services are missing a mandatory detail - provider, purpose or storage period.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'uncategorised_service':
			return sprintf(
				/* translators: %d: Anzahl der Dienste ohne gueltige Kategorie. */
				_n(
					'%d service has no category, or one that no longer exists. It is held back, but the banner offers no switch for it - your visitors can never release it.',
					'%d services have no category, or one that no longer exists. They are held back, but the banner offers no switch for them - your visitors can never release them.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'defective_service':
			return sprintf(
				/* translators: %d: Anzahl mangelhafter Dienste. */
				_n(
					'%d service has a defect the banner cannot make up for - no category, or nothing this plugin can hold back.',
					'%d services have a defect the banner cannot make up for - no category, or nothing this plugin can hold back.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'necessary_but_open':
			return sprintf(
				/* translators: %d: Anzahl der Dienste. */
				_n(
					'%d service is set to "Necessary". It therefore runs for every visitor, without anyone being asked. Our template leaves that decision open for this service, because it depends on your website. Check whether it is right for yours.',
					'%d services are set to "Necessary". They therefore run for every visitor, without anyone being asked. Our templates leave that decision open for these services, because it depends on your website. Check whether it is right for yours.',
					$anzahl,
					'dt-pm-consent'
				),
				$anzahl
			);

		case 'no_services':
			return __( 'Not a single service is declared. The banner would ask for consent to nothing.', 'dt-pm-consent' );

		case 'never_scanned':
			return __( 'The scan has never run. The list above is not empty - it is unknown.', 'dt-pm-consent' );
	}

	return '';
}

/**
 * Wohin der Betreiber muss, um einen offenen Punkt zu erledigen.
 *
 * Ein benannter Mangel ohne Weg dorthin ist eine Beschwerde. Jeder Punkt
 * bekommt deshalb das Ziel, an dem er sich beheben lässt.
 *
 * @param array $punkt Ein Eintrag aus dt_consent_ablauf_open_points().
 * @return string Adresse.
 */
function dt_consent_ablauf_point_url( $punkt ) {
	/*
	 * WENN DER PUNKT EINEN DIENST KENNT, SPRINGT DER LINK AN DESSEN ZEILE.
	 *
	 * Bis 1.0.7 landete er oben auf dem Reiter "Dienste" - bei vier Diensten
	 * ein Hinweis darauf, wo gesucht werden darf. Der Anker kommt aus
	 * dt_consent_service_anchor() und haengt an der signature_id, wo es eine
	 * gibt.
	 *
	 * Bei mehreren Betroffenen zeigt der Link auf den ERSTEN. Den Rest nennt
	 * der Satz; ein Link kann nur an eine Stelle springen, und die Liste von
	 * oben nach unten durchzugehen ist das Naheliegende.
	 */
	$betroffen = isset( $punkt['betroffen'] ) && is_array( $punkt['betroffen'] )
		? $punkt['betroffen']
		: array();

	if ( ! empty( $betroffen ) && ! empty( $betroffen[0]['anker'] ) ) {
		return dt_consent_tab_url( 'dienste' ) . '#' . $betroffen[0]['anker'];
	}

	switch ( isset( $punkt['art'] ) ? $punkt['art'] : '' ) {
		case 'unassigned_finding':
		case 'unassigned_cookie':
		case 'no_services':
			return dt_consent_ablauf_url( 2 );

		// Der Prueflauf wird dort gestartet, wo er hingehoert.
		case 'never_scanned':
			return dt_consent_tab_url( 'pruefung' );

		// Die Kategorie eines EINGETRAGENEN Dienstes wird auf dem Reiter
		// "Dienste" geaendert, nicht in der Fundliste.
		case 'necessary_but_open':
			return dt_consent_tab_url( 'dienste' );

		case 'missing_privacy_url':
		case 'missing_imprint_url':
			return dt_consent_ablauf_url( 3 );

		// Ein Entwurf wird nicht im Ablauf behoben, sondern dort, wo Seiten
		// geschrieben und veroeffentlicht werden.
		case 'draft_privacy_url':
		case 'draft_imprint_url':
			return admin_url( 'edit.php?post_type=page' );
	}

	return dt_consent_tab_url( 'dienste' );
}

/**
 * Die offenen Punkte des laufenden Standes.
 *
 * Dünner Mantel um die reine Funktion darüber - er besorgt die Werte und
 * entscheidet nichts.
 */
/**
 * Wie viele Dritte werden geladen, die das Blockieren nicht erreicht?
 *
 * KEIN OFFENER PUNKT, UND DAS IST EINE ENTSCHEIDUNG (DT, 31.10.2026):
 * "Wenn der Nutzer aber nichts aendern kann, macht offen auch keinen
 * Sinn."
 *
 * Die Handlung dazu waere, das Skript aus dem Theme zu nehmen oder es
 * ueber wp_enqueue_script zu laden. Das kann ein Betreiber oft nicht - und
 * ein Punkt, den niemand abhaken kann, steht fuer immer da. Man sieht ihn
 * dann nicht mehr an, und mit ihm die anderen nicht.
 *
 * ER WIRD TROTZDEM GESAGT, nur anders: auf der Uebersicht als Hinweis,
 * und auf der Pruefungsseite je Host mit den Seiten, auf denen er laedt.
 * Verschweigen waere das andere Extrem - es laedt ein Dritter, den das
 * Banner nicht aufhaelt, und das gehoert gesagt.
 *
 * @return int
 */
function dt_consent_unreachable_host_count() {
	$collection = get_option( 'dt_consent_collection', array() );
	$funde      = dt_consent_classify_findings(
		is_array( $collection ) ? $collection : array(),
		dt_consent_get_services(),
		get_option( 'dt_consent_inventory', array() )
	);

	return isset( $funde['unreachable'] ) ? count( $funde['unreachable'] ) : 0;
}

function dt_consent_ablauf_current_open_points() {
	$split = dt_consent_split_rows( dt_consent_setup_rows() );

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();
	$cookies    = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	return dt_consent_ablauf_open_points(
		$split['attention'],
		dt_consent_group_cookies( $cookies['undeclared'] ),
		dt_consent_get_texts(),
		dt_consent_get_services(),
		dt_consent_get_categories(),
		get_privacy_policy_url(),
		null,
		null !== dt_consent_last_scan()
	);
}

/**
 * Der vierte Schritt.
 */
function dt_consent_ablauf_step_check( $schritt ) {
	$punkte = dt_consent_ablauf_current_open_points();
	?>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'The banner is live from the moment the plugin is active. This step says what is still missing.', 'dt-pm-consent' ); ?>
	</p>

	<?php if ( empty( $punkte ) ) : ?>
		<div class="notice notice-success inline">
			<p>
				<?php esc_html_e( 'Nothing open: every finding assigned, every service complete, both legal links set.', 'dt-pm-consent' ); ?>
			</p>
		</div>
	<?php else : ?>
		<div class="notice notice-warning inline">
			<p><strong><?php esc_html_e( 'Still open', 'dt-pm-consent' ); ?></strong></p>
			<ul class="dtc-ablauf__offen">
				<?php foreach ( $punkte as $punkt ) : ?>
					<li>
						<?php echo esc_html( dt_consent_ablauf_point_text( $punkt ) ); ?>
						<a href="<?php echo esc_url( dt_consent_ablauf_point_url( $punkt ) ); ?>">
							<?php esc_html_e( 'Settle this', 'dt-pm-consent' ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<p style="max-width:52em">
				<?php esc_html_e( 'You can finish anyway - the list stays under Overview, and you can come back here.', 'dt-pm-consent' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<h3><?php esc_html_e( 'See it', 'dt-pm-consent' ); ?></h3>
	<p>
		<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Open the website in a new tab', 'dt-pm-consent' ); ?>
		</a>
	</p>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'If you have already decided on this site, the banner will not show again. Use a private window.', 'dt-pm-consent' ); ?>
	</p>

	<?php
	/*
	 * "FERTIG" IST EINE AUSSAGE, KEINE SCHALTFLAECHENBESCHRIFTUNG.
	 *
	 * Ist kein einziger Dienst erfasst, ist nichts fertig - dann schliesst der
	 * Betreiber den Ablauf, und das Wort sagt genau das. Aus der Begehung vom
	 * 19.09.2026: Der Ablauf endete mit "fertig" bei null Diensten, und diese
	 * Meldung stand anschliessend auf der Uebersicht.
	 */
	$nichts_erfasst = empty( dt_consent_get_services() );
	?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_ablauf_finish" />
		<?php wp_nonce_field( 'dt_consent_ablauf_finish' ); ?>
		<?php
		submit_button(
			$nichts_erfasst
				? __( 'Close the setup without a service', 'dt-pm-consent' )
				: __( 'Finish setup', 'dt-pm-consent' ),
			$nichts_erfasst ? 'secondary' : 'primary',
			'submit',
			true
		);
		?>
	</form>

	<p class="description" style="max-width:52em">
		<?php if ( $nichts_erfasst ) : ?>
			<?php esc_html_e( 'Closing changes no setting and invalidates no consent. With no service declared, the banner asks for consent to nothing.', 'dt-pm-consent' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Finishing changes no setting and invalidates no consent.', 'dt-pm-consent' ); ?>
		<?php endif; ?>
	</p>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * DER WEG HINEIN
 * ---------------------------------------------------------------------------
 */

/**
 * Der Hinweis auf der Übersicht.
 *
 * WARUM KEINE ZWANGSWEITERLEITUNG NACH DER AKTIVIERUNG
 *
 * Der naheliegende Weg wäre, den Betreiber nach dem Aktivieren geradewegs in
 * den Ablauf zu schicken. Wir tun es nicht, und zwar aus einem gemessenen
 * Grund: Richtlinie 11 des Verzeichnisses lässt Hinweise nur auf der eigenen
 * Einstellungsseite zu, und der Nachweis dazu (T-10, docker/nachweis-richtlinien.sh)
 * misst genau das. Eine Weiterleitung ist zwar kein Hinweis, greift aber
 * stärker ein als einer - sie entscheidet für den Betreiber, wohin er als
 * Nächstes sieht, und sie tut es auch dann, wenn er zehn Plugins auf einmal
 * aktiviert hat.
 *
 * Stattdessen zwei Wege, die beide dort liegen, wo ein Betreiber nach dem
 * Aktivieren ohnehin hinschaut: der Eintrag in der Plugin-Zeile und dieser
 * Kasten, der die Übersicht anführt, solange der Ablauf nicht abgeschlossen
 * ist.
 */
function dt_consent_render_ablauf_pointer() {
	$state = dt_consent_ablauf_state();

	if ( ! dt_consent_ablauf_pointer_visible( $state ) ) {
		return;
	}

	$angefangen = '' !== (string) $state['begonnen_am'];
	?>
	<div class="notice notice-info is-dismissible dtc-ablauf__hinweis"
		data-dtc-nonce="<?php echo esc_attr( wp_create_nonce( 'dt_consent_ablauf_hinweis_weg' ) ); ?>">
		<p><strong><?php esc_html_e( 'Guided setup', 'dt-pm-consent' ); ?></strong></p>
		<p style="max-width:52em">
			<?php esc_html_e( 'Four steps from the findings on your site to a banner that names them. You can stop and pick up later.', 'dt-pm-consent' ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( dt_consent_ablauf_url( $state['schritt'] ) ); ?>">
				<?php
				if ( $angefangen ) {
					printf(
						/* translators: %d: Schrittzahl. */
						esc_html__( 'Continue at step %d', 'dt-pm-consent' ),
						(int) $state['schritt']
					);
				} else {
					esc_html_e( 'Start the guided setup', 'dt-pm-consent' );
				}
				?>
			</a>
		</p>
	</div>
	<?php
}

/**
 * Soll der Hinweis überhaupt erscheinen?
 *
 * Reine Funktion, damit die Antwort prüfbar ist, ohne eine Seite zu rendern
 * und in HTML nach Wörtern zu suchen.
 *
 * ZWEI GRÜNDE, IHN WEGZULASSEN, UND SIE BEDEUTEN VERSCHIEDENES:
 *
 *   ABGESCHLOSSEN  Der Betreiber ist durch. Der Hinweis hätte nichts mehr zu
 *                  sagen.
 *   WEGGEKLICKT    Der Betreiber hat ihn gesehen und nicht gewollt. Das ist
 *                  eine Entscheidung, und sie gilt über den Seitenaufruf
 *                  hinaus - sonst stünde der Kasten beim nächsten Öffnen
 *                  wieder da, und das Kreuz wäre eine Attrappe.
 *
 * @param array $state Der Zustand aus dt_consent_ablauf_state().
 * @return bool
 */
function dt_consent_ablauf_pointer_visible( $state ) {
	/*
	 * KEINE ABSICHERUNG AUF is_array() HIER. Sie stand kurz da und war toter
	 * Code: Der einzige Aufrufer ist dt_consent_ablauf_state(), und die
	 * liefert immer ein Array - die statische Prüfung hat es gemeldet. Eine
	 * Absicherung, die nie greifen kann, sieht aus wie Sorgfalt und ist eine
	 * Stelle mehr, die jemand lesen muss.
	 */
	if ( ! empty( $state['abgeschlossen_am'] ) ) {
		return false;
	}

	return empty( $state['hinweis_weg'] );
}

/**
 * Nimmt das Wegklicken entgegen.
 *
 * **Er schreibt nichts als ein Datum in den Fortschritt des Ablaufs.** Kein
 * Dienst, kein Text, keine Kategorie - siehe den Dateikopf; auch dieser
 * Handler ist kein zweiter Speicherweg.
 *
 * WARUM ÜBERHAUPT EIN AJAX-AUFRUF: Das Kreuz, das WordPress an einen Kasten
 * mit "is-dismissible" hängt, blendet ihn AUS und sagt es niemandem. Ohne
 * diese Meldung stünde er beim nächsten Aufruf der Übersicht wieder da - und
 * das ist genau das, was hier abgestellt werden soll.
 *
 * Capability und Nonce in dieser Reihenfolge, wie bei den übrigen Handlern:
 * Wer die Berechtigung nicht hat, soll nicht einmal erfahren, ob der Nonce
 * gültig war.
 */
function dt_consent_handle_ablauf_hinweis_weg() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}

	check_ajax_referer( 'dt_consent_ablauf_hinweis_weg' );

	$state = dt_consent_ablauf_state();

	$state['hinweis_weg'] = gmdate( 'Y-m-d H:i:s' );

	update_option( DT_CONSENT_ABLAUF_OPTION, $state );

	wp_send_json_success();
}

/**
 * Der Eintrag in der Plugin-Zeile.
 *
 * Die Stelle, an der ein Betreiber unmittelbar nach dem Aktivieren steht -
 * ohne dass ihn jemand dorthin geschoben hat.
 *
 * **SIE HÄNGT NICHT AM HINWEIS.** Das ist die Zusicherung, ohne die das
 * Wegklicken eine Falle wäre: Der Hinweis ist der bequemste Weg in den
 * Ablauf, aber nicht der einzige und nicht der dauerhafte. Wer ihn wegklickt,
 * verliert einen Kasten und keinen Zugang - der Menüeintrag und diese Zeile
 * bleiben, wo sie sind.
 */
function dt_consent_ablauf_plugin_action_links( $links ) {
	$links = is_array( $links ) ? $links : array();

	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( dt_consent_ablauf_url() ),
			esc_html__( 'Guided setup', 'dt-pm-consent' )
		)
	);

	return $links;
}

add_filter( 'plugin_action_links_dt-pm-consent/dt-consent.php', 'dt_consent_ablauf_plugin_action_links' );
