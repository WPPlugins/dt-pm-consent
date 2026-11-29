<?php
/**
 * Die Zeile im Menü, über die diese Fassung ihre Kauffassung nennt.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM EINE MENÜZEILE UND KEIN HINWEISBALKEN
 *
 * Gemessen am 14.11.2026 an den zwölf größten Consent-Plugins des
 * Verzeichnisses (MESSUNG-wie-andere-konvertieren-2026-11-14.md, zweiter
 * Teil): Neun von zwölf werben über `admin_notices`, vier über eine Zeile im
 * eigenen Menü, fünf stellen einen Kasten auf das Dashboard - und keiner von
 * den fünf eine Anzeige, sondern alle einen Status- oder Einrichtungskasten.
 *
 * Die Mehrheit steht also beim Hinweisbalken, und hier steht trotzdem die
 * Zeile. Der Grund ist das Versprechen dieses Plugins: Es ruft nichts ab,
 * meldet nichts und redet nicht dazwischen. Ein Balken über der Seite, die
 * der Betreiber gerade bearbeitet, widerspricht dem. Eine Zeile im eigenen
 * Menü nicht: Sie ist dauerhaft sichtbar, verlangt kein Wegklicken und steht
 * dort, wo die eigenen Seiten ohnehin stehen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DREI DINGE, DIE DIESE DATEI NICHT TUT
 *
 * SIE RUFT KEINEN SERVER AUF. Die Adresse steht als Verweis da, und der
 * Betreiber klickt ihn an - wie in admin/sprache-abschnitt.php. Der Verweis
 * trägt keinen Parameter, aus dem sich die Installation erkennen ließe; das
 * verbietet Richtlinie 7 des Verzeichnisses, und die Zusage im readme, dass
 * dieses Plugin von sich aus keinen fremden Server anspricht, gilt auch hier.
 *
 * SIE SPERRT NICHTS. Diese Fassung kann alles, was ein Betreiber braucht, um
 * seinen Pflichten zu genügen. Was Plus hinzufügt, ist Arbeit, die es abnimmt
 * - keine Funktion, die hier herausgenommen worden wäre. Das ist der
 * Unterschied, auf den die Richtlinien 5 und 9 abstellen, und der Text der
 * Seite sagt es als Erstes.
 *
 * Sie verschwindet ausserdem, sobald die Kauffassung AKTIV ist - nicht schon,
 * sobald sie im Ordner liegt. Geprueft wird eine Konstante, die erst beim
 * Laden des Plugins entsteht. Ein installiertes, aber nicht aktiviertes Plus
 * tut ueberhaupt nichts; die Zeile steht dann zu Recht noch da.
 *
 * SIE BLEIBT NICHT GEGEN DEN WILLEN DES BETREIBERS STEHEN. Auf der Seite
 * selbst steht ein Knopf, der den Menüpunkt dauerhaft ausblendet. Keines der
 * zwölf gemessenen Plugins bietet das an; es folgt aus der Regel, dass
 * Schalter dem Nutzer gehören. Was eine Entscheidung über seinen eigenen
 * Adminbereich wäre, wird nicht fest verdrahtet.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * KEIN PRÄFIX dt_consent_plus_ IN DIESER DATEI
 *
 * Das ist der Namensraum der Kauffassung. Eine Funktion, die hier und dort
 * denselben Namen trägt, beendet PHP beim Laden mit einem schweren Fehler -
 * und zwar ausgerechnet auf der Installation, auf der beide Fassungen liegen,
 * also beim zahlenden Kunden. Deshalb heißt hier alles dt_consent_kauffassung_.
 *
 * @package DT_PM_Consent
 * @since 1.2.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'dt_consent_kauffassung_menue', 20 );
add_action( 'admin_post_dt_consent_kauffassung_aus', 'dt_consent_kauffassung_ausblenden' );

/**
 * Die Kennung dieser Seite im Adminbereich.
 *
 * SIE TRUG BIS ZUM 15.11.2026 DEN NAMEN DER KAUFFASSUNG IM WORTLAUT UND DARF
 * DAS NICHT. tools/pruefe-kein-lizenzcode.sh sucht im Verzeichnispaket nach
 * den Mustern, an denen kopierter Code der Kauffassung zu erkennen ist, und
 * ihr Verzeichnisname ist eines davon. Die Kennung traf es als blosse
 * Zeichenkette und hat den Paketbau zu v1.2.0 abgebrochen.
 *
 * Zu Recht: Ein Waechter, der am Wortlaut misst, kann nicht wissen, dass
 * dieser Wortlaut hier harmlos gemeint war. Ein Name kostet nichts, eine
 * Ausnahme kostet Schaerfe - also hat sich der Name geaendert und nicht der
 * Waechter. Aus demselben Grund steht das Muster auch in diesem Kommentar
 * nicht ausgeschrieben.
 *
 * Sie steht hier und nicht als Text an zwei Orten: admin/scan-page.php
 * braucht sie auch. Dessen Pruefungserinnerung erscheint auf jeder Seite,
 * deren Kennung mit "dt-consent-" beginnt - auf dieser hier soll sie es
 * nicht.
 *
 * @since 1.2.1
 *
 * @return string
 */
function dt_consent_kauffassung_seite_slug() {
	return 'dt-consent-kauffassung';
}

/**
 * Die Seite bei uns, auf der die Kauffassung beschrieben ist.
 *
 * Ohne Parameter, ohne Kennung, ohne Fassungsnummer: Der Verweis darf nicht
 * verraten, von welcher Installation er angeklickt wurde.
 *
 * ──────────────────────────────────────────────────────────────────────────────
 * DIESE ADRESSE FÜHRTE NICHT DORTHIN, WO DER KNOPF ES VERSPRICHT
 *
 * Sie zeigte auf `/compliance/dt-consent/plus/`. Gemeldet hat es DT am
 * 28.11.2026, nicht das Plugin: „der link zu plus testen im Bakend des
 * plugins geht ins leere". Gemessen an diesem Tag: 404.
 *
 * Einen Tag später antwortete dieselbe Adresse mit 301 auf die Preisseite —
 * jemand hat eine Weiterleitung angelegt. Für diesen Knopf ist auch das
 * falsch: Er heißt „Plus testen", und eine Preisliste erklärt nicht das
 * Testen. Das tut `/compliance/dt-consent/testen/` (Überschrift: „DT-PM
 * Consent drei Monate im vollen Umfang testen"). Dorthin geht er jetzt.
 *
 * Gegen den nächsten toten Verweis: `tools/pruefe-aussenlinks.sh` ruft jede
 * Adresse auf, die dieses Plugin nach außen anbietet. Ein Prüffall kann das
 * nicht — er hat kein Netz.
 *
 * @since 1.2.1
 *
 * @return string
 */
function dt_consent_kauffassung_adresse() {
	return 'https://dt-pm.eu/compliance/dt-consent/testen/';
}

/**
 * Liegt die Kauffassung auf dieser Installation und ist sie aktiv?
 *
 * Die Konstante setzt deren Hauptdatei beim Laden. `admin_menu` feuert lange
 * danach, die Abfrage ist an dieser Stelle also verlässlich.
 *
 * @since 1.2.1
 *
 * @return bool
 */
function dt_consent_kauffassung_aktiv() {
	return defined( 'DT_CONSENT_PLUS_VERSION' );
}

/**
 * Soll die Zeile im Menü stehen?
 *
 * Zwei Gründe, aus denen sie es nicht soll, und beide sind
 * selbstverständlich: Plus ist schon da, oder der Betreiber hat die Zeile
 * ausgeblendet.
 *
 * WARUM DER ZUSTAND ALS ARGUMENT HEREINKOMMEN KANN. Die Anwesenheit der
 * Kauffassung steht in einer Konstante, und eine Konstante laesst sich in
 * einem laufenden PHP-Prozess nicht zuruecknehmen. In der Pruefmenge
 * definieren mehrere Faelle sie; ab da waere fuer den ganzen Lauf "Plus liegt
 * hier", und der Fall ohne Plus - der haeufigste im Betrieb - liesse sich gar
 * nicht messen. Derselbe Weg wie bei dt_consent_sprachlage(): Ohne Argument
 * fragt die Funktion selbst nach.
 *
 * @since 1.2.1
 *
 * @param bool|null $plus_aktiv Liegt die Kauffassung? null = selbst nachsehen.
 *
 * @return bool
 */
function dt_consent_kauffassung_hinweis_sichtbar( $plus_aktiv = null ) {
	if ( null === $plus_aktiv ) {
		$plus_aktiv = dt_consent_kauffassung_aktiv();
	}

	if ( $plus_aktiv ) {
		return false;
	}

	return ! get_option( 'dt_consent_kauffassung_aus' );
}

/**
 * Hängt die Zeile unter den eigenen Menüpunkt.
 *
 * Priorität 20, damit die Zeile zuletzt angemeldet wird und damit unten im
 * Menü steht. Viel zu überholen gibt es nicht: Diese Fassung legt selbst
 * keinen Untermenüpunkt an, und die Kauffassung tut es seit 1.1.0 auch nicht
 * mehr - sie hängt sich an Reiter. Die 20 kostet nichts und hält die
 * Reihenfolge auch dann, wenn das wieder anders wird.
 *
 * DIESE FUNKTION NIMMT KEIN ARGUMENT, UND ZWAR SEIT EINEM BEFUND VOM
 * 15.11.2026. Vorher stand hier `$sichtbar = null`, und ein Kommentar
 * behauptete, `admin_menu` uebergebe nichts, also bleibe der Wert null. Das
 * ist falsch: WordPress ruft `do_action( 'admin_menu', '' )`
 * (wp-admin/includes/menu.php). Es kommt eine leere Zeichenkette an, `null
 * === ''` ist unwahr, die Abfrage wurde uebersprungen, und `! ''` fuehrte
 * geradewegs in das Return. Die Zeile erschien im Betrieb NIE.
 *
 * Gemessen hat es die Durchsicht durch ein anderes Modell, nicht die
 * Pruefmenge: Die rief die Funktion nur mit true oder false auf und nie ueber
 * den Haken. Ein Argument, das "nicht uebergeben" bedeuten soll, ist an einem
 * WordPress-Haken die falsche Bauform - der Kern uebergibt dort seit jeher
 * einen leeren String, und kein Kommentar macht das wahr.
 *
 * Deshalb jetzt ohne Argument. Die Anmeldung steht eine Ebene tiefer, damit
 * die Pruefmenge sie messen kann, ohne dass hier wieder ein Schalter
 * hereinkommt.
 *
 * @since 1.2.1
 *
 * @return void
 */
function dt_consent_kauffassung_menue() {
	if ( ! dt_consent_kauffassung_hinweis_sichtbar() ) {
		return;
	}

	dt_consent_kauffassung_zeile_anmelden();
}

/**
 * Meldet die Zeile an. Ohne Bedingung - die steht eine Ebene hoeher.
 *
 * Eine eigene Funktion, weil die Konstante der Kauffassung sich in einem
 * laufenden Prozess nicht zuruecknehmen laesst: Die Pruefmenge kann so
 * messen, DASS die Anmeldung stimmt, ohne den Zustand faelschen zu muessen.
 *
 * @since 1.2.1
 *
 * @return void
 */
function dt_consent_kauffassung_zeile_anmelden() {
	add_submenu_page(
		'dt-consent',
		__( 'DT-PM Consent Plus', 'dt-pm-consent' ),
		__( 'Try Plus', 'dt-pm-consent' ),
		'manage_options',
		dt_consent_kauffassung_seite_slug(),
		'dt_consent_kauffassung_seite'
	);
}

/**
 * Die Seite hinter der Zeile.
 *
 * Erst was diese Fassung kann, dann was Plus abnimmt, dann die drei Monate -
 * und am Ende der Knopf, der die Zeile wieder loswird. Die Reihenfolge ist
 * Absicht: Wer hier landet, soll als Erstes lesen, dass er nichts kaufen
 * muss.
 *
 * @since 1.2.1
 *
 * @return void
 */
function dt_consent_kauffassung_seite() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'DT-PM Consent Plus', 'dt-pm-consent' ); ?></h1>

		<p>
			<?php esc_html_e( 'This plugin is complete. Everything you need in order to meet your obligations is here, and nothing has been held back for a paid edition.', 'dt-pm-consent' ); ?>
		</p>

		<p><?php esc_html_e( 'What Plus adds is work it takes off you:', 'dt-pm-consent' ); ?></p>

		<ul class="ul-disc">
			<li><?php esc_html_e( 'This plugin scans when you ask it to. Plus watches on a schedule and tells you when something new turns up.', 'dt-pm-consent' ); ?></li>
			<li><?php esc_html_e( 'This plugin leaves the look of the banner to your own CSS. Plus has fields for it.', 'dt-pm-consent' ); ?></li>
			<li><?php esc_html_e( 'This plugin is set up one site at a time. Plus keeps several sites in one place.', 'dt-pm-consent' ); ?></li>
		</ul>

		<p>
			<?php
			printf(
				/* translators: %s: link to our page about the paid edition. */
				esc_html__( 'You can run it for three months without paying. A free account at %s is needed to download it, but no payment and no card. When the three months are over it falls back to what this plugin does on its own - nothing you configured is lost, and nothing here stops working.', 'dt-pm-consent' ),
				'<a href="' . esc_url( dt_consent_kauffassung_adresse() ) . '" target="_blank" rel="noopener">dt-pm.eu</a>'
			);
			?>
		</p>

		<p>
			<a class="button button-primary" href="<?php echo esc_url( dt_consent_kauffassung_adresse() ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Look at Plus', 'dt-pm-consent' ); ?>
			</a>
		</p>

		<hr>

		<h2><?php esc_html_e( 'Not interested?', 'dt-pm-consent' ); ?></h2>

		<p>
			<?php esc_html_e( 'Then this entry has no business sitting in your menu. The button below removes it for good. Nothing else changes, and the entry disappears on its own anyway as soon as Plus is active.', 'dt-pm-consent' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'dt_consent_kauffassung_aus' ); ?>
			<input type="hidden" name="action" value="dt_consent_kauffassung_aus">
			<?php submit_button( __( 'Hide this menu entry', 'dt-pm-consent' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

/**
 * Blendet die Zeile aus, dauerhaft.
 *
 * Rechteprüfung und Nonce wie bei jedem anderen Formular dieser Fassung. Der
 * Rücksprung geht auf den eigenen Menüpunkt, denn die Seite, von der das
 * Formular kam, gibt es nach diesem Aufruf nicht mehr.
 *
 * @since 1.2.1
 *
 * @return void
 */
function dt_consent_kauffassung_ausblenden() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_kauffassung_aus' );

	update_option( 'dt_consent_kauffassung_aus', 1 );

	wp_safe_redirect( admin_url( 'admin.php?page=dt-consent' ) );
	exit;
}
