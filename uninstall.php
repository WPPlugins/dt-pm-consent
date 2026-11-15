<?php
/**
 * Deinstallation: entfernt alle Optionen dieses Plugins (AK-32).
 *
 * DIESE DATEI WIRD AUSGEFÜHRT GEPRÜFT, NICHT NUR GELESEN.
 * docker/nachweis-deinstallation.sh legt den vollständigen Datenbestand an,
 * ruft "wp plugin uninstall" auf und zählt danach nach Präfix in der
 * Datenbank nach. Der Nachweis läuft in der CI im Job "End-to-End gegen den
 * digitalen Zwilling". Ein gelesener Codepfad, den nie jemand ausgeführt hat,
 * ist eine Behauptung - in diesem Projekt zweimal teuer geworden.
 *
 * WordPress ruft diese Datei automatisch auf, wenn das Plugin über
 * "Löschen" entfernt wird - auch dann, wenn es zu diesem Zeitpunkt gar nicht
 * aktiv ist. Deshalb liegt die Routine hier und nicht in einem
 * register_uninstall_hook().
 *
 * WICHTIG: Mitgelöscht wird auch das Nachweisarchiv (dt_consent_archive).
 * Das ist die richtige Voreinstellung - Daten, die niemand mehr braucht,
 * gehören gelöscht, und der Nutzer hat das Plugin ja bewusst entfernt.
 * Wer das Archiv für eine laufende oder zu erwartende aufsichtsrechtliche
 * Prüfung noch benötigt, muss es VOR dem Löschen sichern; die readme.txt
 * weist darauf hin.
 *
 * Kein Löschen des Consent-Cookies bei den Besuchern: Darauf hat der Server
 * keinen Zugriff. Das Cookie läuft nach der eingestellten Frist von selbst
 * ab und richtet in der Zwischenzeit keinen Schaden an - ohne das Plugin
 * liest es niemand mehr aus.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * WER HIER EINEN NAMEN ERGÄNZT, ERGÄNZT IHN AUCH IN
 * docker/nachweis-deinstallation.sh.
 *
 * Dort steht absichtlich eine ZWEITE, unabhängige Liste - sie erzeugt den
 * Zustand, den der Nachweis danach vermisst. Läse der Nachweis die Namen aus
 * dieser Datei, wäre er wirkungslos: Wer hier einen Namen entfernt, entfernte
 * ihn zugleich aus dem Zustand, den der Nachweis anlegt, und der Lauf bliebe
 * grün.
 *
 * Der Preis dieser Unabhängigkeit ist genau diese Doppelpflege. Eine hier
 * ergänzte und dort vergessene Option erzeugt keinen roten Lauf, sondern eine
 * stille Lücke - der Nachweis zählt zwar nach Präfix in der Datenbank und
 * nicht gegen eine Liste, findet aber nur, was vorher jemand angelegt hat.
 */
$dt_consent_options = array(
	'dt_consent_categories',
	'dt_consent_services',
	'dt_consent_texts',
	'dt_consent_config_version',
	'dt_consent_config_hash',

	/*
	 * Ein Altbestand, kein aktiver Eintrag: Bis 0.17.0 wurde der
	 * Installationsschlüssel als Option gespeichert, seither leitet
	 * dt_consent_installation_key() ihn aus home_url() ab. Eine seither
	 * angelegte Installation kann diese Option gar nicht mehr besitzen.
	 *
	 * Er bleibt trotzdem stehen, denn eine aktualisierte Altinstallation trägt
	 * den gespeicherten Wert weiter mit sich, und der gehört bei der
	 * Deinstallation gelöscht wie jeder andere auch.
	 *
	 * BEDINGUNG FÜR DAS ENTFERNEN: sobald keine Installation mehr existiert,
	 * die vor 0.17.0 lief. Nicht "irgendwann" - solange das nicht feststeht,
	 * bleibt die Zeile.
	 *
	 * FÜR GEGENPROBEN NACH R1 IST DIESER NAME DER FALSCHE - aber nicht aus
	 * dem Grund, den man zuerst vermutet.
	 *
	 * Naheliegend wäre: Die Option existiert in einer frischen Installation
	 * nicht, also bliebe der Lauf grün. Das stimmt hier NICHT.
	 * docker/nachweis-deinstallation.sh sät sie ausdrücklich mit, um den Fall
	 * der aktualisierten Altinstallation abzudecken - daher misst der Nachweis
	 * 18 Optionen und nicht 17. Wer diesen Namen aus der Liste nimmt, sieht
	 * also sehr wohl Rot.
	 *
	 * Er taugt trotzdem nicht als Gegenprobe: Rot würde dann nur zeigen, dass
	 * der Nachweis seinen eigenen Sä-Schritt wiederfindet - eine Aussage über
	 * das Prüfwerkzeug, nicht über die Deinstallation im Betrieb. Belastbar
	 * ist eine Gegenprobe nur mit einem der 17 Namen, die der Plugin-Code im
	 * laufenden Betrieb selbst schreibt.
	 */
	'dt_consent_installation_key',
	'dt_consent_archive',
	'dt_consent_cookie_lifetime_days',
	'dt_consent_cookie_domain',
	'dt_consent_scope_generation',
	'dt_consent_inventory',
	'dt_consent_inventory_schema',
	'dt_consent_collection',
	'dt_consent_collector_enabled',
	'dt_consent_cookie_origins',
	'dt_consent_origin_scan',
	'dt_consent_last_scan',
	'dt_consent_scan_dismissed',
	/*
	 * Der Fassungsstempel, an dem dt_consent_maybe_upgrade() erkennt, ob
	 * Aufraeumarbeiten faellig sind (seit 0.31.2).
	 *
	 * ER STAND HIER BEIM ERSTEN ANLAUF NICHT, UND DER NACHWEIS HAT IHN
	 * GEFUNDEN - nicht der Blick auf die Liste. Genau dafuer gibt es T-3
	 * (AK-32): Wer eine Option ergaenzt, denkt an die Deinstallation
	 * erfahrungsgemaess nicht, und ohne einen Lauf, der die Datenbank
	 * hinterher auszaehlt, faellt eine zurueckgebliebene Zeile niemandem auf.
	 */
	'dt_consent_version',
	// Die Funde der Stildateisuche und ihre Formatfassung (0.32.0).
	// Die gemessenen Cookieangaben des Sammlers (0.33.0): Host, Ablauf,
	// Datum und Plugin-Fassung je Cookiename.
	'dt_consent_cookie_meta',
	'dt_consent_style_findings',
	'dt_consent_stylescan_schema',
	/*
	 * Der Fortschritt der geführten Einrichtung (0.33.0). Er enthält nichts
	 * als eine Schrittzahl und zwei Zeitstempel - und gehört trotzdem hierher:
	 * Eine Deinstallation, die "fast alles" entfernt, ist keine, und wer das
	 * Plugin neu installiert, soll den Ablauf von vorn beginnen und nicht bei
	 * Schritt 3 eines Shops, den es nicht mehr gibt.
	 */
	'dt_consent_ablauf',
	/*
	 * Der Schalter, mit dem der Betreiber die Zeile im Menue ausgeblendet hat,
	 * die auf die Kauffassung verweist (admin/kauffassung-hinweis.php). Sie
	 * entsteht nur, wenn er den Knopf gedrueckt hat - und gehoert deshalb
	 * genauso geloescht wie jede andere seiner Entscheidungen.
	 */
	'dt_consent_kauffassung_aus',
);

foreach ( $dt_consent_options as $dt_consent_option ) {
	delete_option( $dt_consent_option );
}

/**
 * Die Zwischenspeicher der Schriftenpruefung - nach Praefix, nicht nach Namen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM SIE NICHT IN DER LISTE OBEN STEHEN KOENNEN
 *
 * Ihr Name traegt einen Hash aus Pfad und Aenderungszeitpunkt der Stildatei
 * (`dt_consent_css_<md5>`). Es gibt also keinen festen Namen, den man
 * aufzaehlen koennte - es sind so viele, wie das Theme Stildateien hat.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WIESO DAS ERST JETZT AUFFAELLT
 *
 * Sie hiessen bis 1.1.4 `dtc_css_*`. Der Nachweis der Deinstallation zaehlt,
 * was mit unserem Praefix in der Datenbank steht - und `dtc_` war keiner.
 * Mit der Umbenennung auf `dt_consent_css_` (Praefix-Anmerkung des
 * Pruefteams) sind sie in sein Blickfeld geraten, und er hat sofort gemeldet:
 * "vorher 2, nachher 2".
 *
 * ZURUECKGEBLIEBEN SIND SIE SCHON VORHER - nur hat es niemand gesehen. Der
 * Nachweis hat keine neue Luecke gefunden, sondern eine alte sichtbar
 * gemacht.
 *
 * WARUM ES KEIN SCHADEN WAR UND TROTZDEM WEG GEHOERT: Ein Zwischenspeicher
 * laeuft nach einer Woche von selbst ab, der Betreiber merkt nichts. Aber
 * "deinstallieren heisst, dass nichts von uns bleibt" ist eine Zusage, und
 * eine Woche ist nicht nichts.
 *
 * KEIN delete_transient() IN EINER SCHLEIFE: Es gibt keine Liste der Namen.
 * Geloescht wird in der Optionstabelle, wo WordPress sie ablegt - mit `_` als
 * Platzhalter maskiert, damit `\_` nicht als Jokerzeichen gelesen wird.
 */
/*
 * global $wpdb; - UND DAS IST KEINE FORMSACHE.
 *
 * WordPress laedt diese Datei mit include() AUS EINER FUNKTION
 * (uninstall_plugin()). Der Dateirumpf ist damit Funktionsrumpf, und $wpdb
 * waere dort nicht da - der Aufruf darunter liefe ins Leere, und die
 * Zwischenspeicher blieben liegen. Still.
 *
 * GEMELDET HAT ES PHPStan, fuenfmal: "Variable $wpdb might not be defined."
 * Und zwar beim ERSTEN lokalen Lauf nach dem Schreiben - beim Lauf davor
 * hatte ich PHPStan uebersprungen, und genau deshalb war die CI rot.
 */
global $wpdb;

/*
 * DIE DIREKTE ABFRAGE, UND WARUM SIE HIER RICHTIG IST.
 *
 * PHPCS meldet zwei Warnungen: direkte Datenbankabfrage, und keine
 * Zwischenspeicherung. Beide sind berechtigt und beide treffen hier nicht:
 *
 *   WordPress HAT KEINE FUNKTION, die Transients nach Praefix auflistet.
 *   Es gibt `get_transient( $name )` und `delete_transient( $name )` - beide
 *   verlangen den Namen, und unsere Namen tragen einen Hash. Der Kern selbst
 *   geht fuer dieselbe Aufgabe denselben Weg (`delete_expired_transients()`
 *   in wp-includes/option.php).
 *
 *   ZWISCHENSPEICHERN WAERE HIER SINNLOS: Das hier ist die Deinstallation.
 *   Sie laeuft einmal, und danach gibt es nichts mehr zu zwischenspeichern.
 *
 * DIE ANMERKUNG STEHT IN DER ZEILE UND NICHT IM REGELSATZ - Lehre vom
 * 03.11.2026: Plugin Check liest unseren Regelsatz nicht, und Plugin Check
 * ist das Werkzeug, dessen Ausgabe das Pruefteam sieht.
 */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Es gibt keine Kernfunktion, die Transients nach Praefix auflistet; Zwischenspeichern ist in der Deinstallation ohne Sinn.
$dt_consent_transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_dt_consent_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_dt_consent_' ) . '%'
	)
);

foreach ( $dt_consent_transients as $dt_consent_transient ) {
	delete_option( $dt_consent_transient );
}

// Multisite: dieselben Optionen je Unterseite entfernen. Ohne diese Schleife
// bliebe in einem Netzwerk mit 40 Seiten der Datenbestand von 39 davon
// zurück, weil delete_option() immer nur auf die gerade aktive Seite wirkt.
//
// BEKANNTE GRENZE, UNGELÖST: Die Schleife hat keinen Wiederaufnahmepunkt.
// 'number' => 0 holt alle Seiten des Netzwerks auf einmal, und die
// Deinstallation läuft am Stück durch. In einem grossen Netzwerk endet das im
// Zeitlimit von PHP - und zwar mitten drin: Ein Teil der Seiten ist dann
// bereinigt, der Rest nicht, und ein zweiter Anlauf beginnt wieder von vorn.
// Wer das behebt, braucht einen gespeicherten Fortschritt, den ein erneuter
// Aufruf aufgreift.
//
// Der Nachweis in docker/nachweis-deinstallation.sh läuft gegen eine
// Einzelinstallation und sagt über diesen Fall NICHTS.
if ( is_multisite() ) {
	$dt_consent_sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );

	foreach ( $dt_consent_sites as $dt_consent_site_id ) {
		switch_to_blog( $dt_consent_site_id );

		foreach ( $dt_consent_options as $dt_consent_option ) {
			delete_option( $dt_consent_option );
		}

		restore_current_blog();
	}
}
