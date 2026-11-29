<?php
/**
 * Nachweisarchiv: hält jede Konfigurationsversion mit Zeitstempel fest.
 *
 * Warum kein Protokoll einzelner Einwilligungen?
 *
 * Die DSK-Orientierungshilfe für Anbieter digitaler Dienste (V1.2, Nov. 2024)
 * stellt in Rz. 84 ausdrücklich fest, dass die Nachweispflicht aus Art. 7
 * Abs. 1 DSGVO "keine langlebigen UID-Cookies" erfordert; nachzuweisen ist
 * laut Rz. 85 "dass und welche Prozesse" implementiert wurden, einschließlich
 * "der zum Zeitpunkt der erteilten Einwilligung vorgelegten Informationen".
 * Rz. 85 empfiehlt zudem ausdrücklich, "überholte Banner-Texte und
 * -Konfigurationen" aufzubewahren.
 *
 * Genau das - und nur das - tut diese Datei. Ein besucherbezogenes Protokoll
 * wäre eine zusätzliche, selbst rechtfertigungsbedürftige Verarbeitung und
 * stünde im Widerspruch zur Datenminimierung (EDSA-Leitlinien 05/2020,
 * Rz. 106 f.). Das Plugin speichert deshalb serverseitig keine IP-Adresse und
 * keine Besucherkennung (AK-22).
 *
 * Bewusst ebenfalls nicht gespeichert: WER die Änderung vorgenommen hat.
 * Das wäre für eine Revision nützlich, macht das Archiv aber zu einer
 * Verarbeitung von Beschäftigtendaten. Wer das braucht, sollte es bewusst
 * ergänzen - nicht stillschweigend mitgeliefert bekommen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abschließende Liste der Felder eines Archiveintrags.
 *
 * Diese Whitelist ist nicht nur Dokumentation: dt_consent_archive_entry()
 * baut den Eintrag ausschließlich daraus, und der Test zu AK-22 prüft
 * gegen sie. Wer hier ein Feld ergänzt, muss den Test mit anfassen - was
 * genau der Punkt ist.
 */
function dt_consent_archive_entry_fields() {
	return array( 'format', 'version', 'timestamp', 'reason', 'hash', 'categories', 'services', 'texts', 'locale', 'plugin_version' );
}

/**
 * Die Fassung des Archivformats - nicht die des Plugins und nicht die der
 * Konfiguration.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * DREI FASSUNGSNUMMERN IN EINEM EINTRAG, UND SIE BEDEUTEN DREI VERSCHIEDENE
 * DINGE
 *
 *   'format'          WIE der Eintrag gelesen wird. Diese Nummer.
 *   'version'         die laufende Nummer der Konfiguration ("Fassung 7").
 *   'plugin_version'  welche Programmfassung ihn geschrieben hat.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM ES SIE SEIT DEM 24.10.2026 GIBT
 *
 * `FAB-004` Abschnitt 3 verlangt sie woertlich: "Das Archivformat bekommt
 * eine Version, sobald Mehrsprachigkeit gebaut wird."
 *
 * Der Grund ist nicht Ordnungsliebe. Seit es `dt_consent_eigene_texte` gibt,
 * kann ein Plugin die Bannertexte JE SPRACHE liefern. Ein Eintrag haelt dann
 * EINE Sprachfassung fest - die unter 'locale' - und nicht mehr "die Texte,
 * die es gab". Wer einen alten Eintrag liest, muss diesen Unterschied
 * erkennen, ohne ihn zu erraten:
 *
 *   kein 'format' (also 1)  'texts' sind die Texte dieser Installation
 *   'format' => 2           'texts' sind die Texte in der Sprache 'locale'
 *
 * ───────────────────────────────────────────────────────────────────────────
 * ALTBESTAND WIRD NICHT UMGESCHRIEBEN
 *
 * Dieselbe Regel wie bei den Anlasstexten: Ein Nachweis, den jemand
 * nachtraeglich aendert, ist keiner. Eintraege ohne 'format' bleiben, wie sie
 * sind, und gelten als Fassung 1. Niemand ergaenzt sie.
 *
 * WARUM NICHT ALLE SPRACHEN IN DEN EINTRAG: Das Archiv belegt, was der
 * Besucher GESEHEN hat. Er hat eine Sprache gesehen. Die anderen
 * mitzuschreiben blaeht das Dokument, das einer Aufsichtsbehoerde vorgelegt
 * wird, um Angaben, die fuer diesen Einwilligungsvorgang nichts beweisen.
 *
 * @since 1.0.16
 *
 * @return int
 */
function dt_consent_archive_format() {
	return 2;
}

/**
 * Die Formatfassung eines gespeicherten Eintrags - 1, wenn keine dasteht.
 *
 * @since 1.0.16
 *
 * @param array $eintrag Ein Archiveintrag.
 * @return int
 */
function dt_consent_archive_format_von( $eintrag ) {
	return isset( $eintrag['format'] ) ? (int) $eintrag['format'] : 1;
}

/**
 * Die Anlässe eines Archiveintrags — Bezeichner, nicht Anzeigetext.
 *
 * WARUM DAS ARCHIV KEINEN ANZEIGETEXT MEHR SPEICHERT (0.31.4)
 *
 * Bis 0.31.3 stand in 'reason' ein übersetzter Satz. Gemessen am 06.09.2026
 * unter erzwungenem de_DE: Der Eintrag trug "Änderung über die
 * Einstellungsseite" — die Sprache dessen, der gerade gespeichert hat, für
 * immer festgehalten. Ein Archiv, das in drei Sprachen geführt wurde, hätte
 * ein Prüfer in drei Sprachen vorgelegt bekommen.
 *
 * Der Grundsatz ist derselbe wie beim Export: Gespeichert werden Bezeichner
 * und Werte, übersetzt wird beim Ausgeben.
 *
 * ALTBESTAND WIRD NICHT UMGESCHRIEBEN. Ein Nachweis, den jemand nachträglich
 * ändert, ist keiner. Alte Einträge tragen weiterhin ihren damaligen Satz;
 * dt_consent_archive_reason_label() gibt zurück, was es nicht kennt,
 * unverändert aus - der Prüfer sieht dann denselben Text wie damals.
 *
 * @return array<string, string> Bezeichner => Beschriftung.
 */
function dt_consent_archive_reason_labels() {
	return array(
		'activation'              => __( 'Plugin activation', 'dt-pm-consent' ),
		'settings_page'           => __( 'Change via the settings page', 'dt-pm-consent' ),
		'duplicates_merged'       => __( 'Duplicate services merged', 'dt-pm-consent' ),
		'scope_changed'           => __( 'Scope of the consent changed', 'dt-pm-consent' ),
		'setup_adopted'           => __( 'Adopted from the setup assistant', 'dt-pm-consent' ),
		'setup_cookie_assignment' => __( 'Cookie assignment from the setup assistant', 'dt-pm-consent' ),
		'upgrade_frozen_texts'    => __( 'Update: frozen default texts removed', 'dt-pm-consent' ),
		'legal_page_linked'       => __( 'Legal page created and linked', 'dt-pm-consent' ),
		/*
		 * DT-66: Aenderungen ueber die Werkzeugbruecke. Der neunte Wert -
		 * mehr brauchte Punkt 5 des Auftrags nicht, weil der Anlass hier
		 * seit jeher ein benanntes Feld ist.
		 *
		 * ER BLEIBT IN DER FREIEN FASSUNG, obwohl die Bruecke seit dem
		 * 15.10.2026 in der Kauffassung liegt und nur sie ihn schreibt.
		 *
		 * Das Nachweisarchiv ist der Beleg, nicht die Konfiguration. Wer
		 * die Kauffassung deinstalliert, behaelt seine Archiveintraege -
		 * und muss sie weiter lesen koennen. Stuende die Beschriftung
		 * drueben, stuende hier spaeter der rohe Bezeichner
		 * 'bridge_write' in einem Dokument, das einer Aufsichtsbehoerde
		 * vorgelegt wird.
		 *
		 * Eine gesperrte Funktion ist das nicht: Es ist die Beschriftung
		 * eines Vorgangs, der stattgefunden hat, kein Weg zu einem, der
		 * stattfinden koennte.
		 */
		'bridge_write'            => __( 'Change via the MCP bridge', 'dt-pm-consent' ),
	);
}

/**
 * Der Anlass eines Archiveintrags, wie er angezeigt wird.
 *
 * Kennt die Funktion den Bezeichner nicht, gibt sie ihn unverändert zurück.
 * Das ist kein Notbehelf, sondern die Regel für den Altbestand: Vor 0.31.4
 * stand dort freier Text, und der bleibt stehen.
 *
 * @param string $reason Gespeicherter Anlass.
 * @return string
 */
function dt_consent_archive_reason_label( $reason ) {
	$labels = dt_consent_archive_reason_labels();
	$reason = (string) $reason;

	return isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
}

/**
 * Baut einen Archiveintrag aus der übergebenen Konfiguration.
 *
 * Das Feld 'inline_script' eines Dienstes wird durch seinen SHA-256-Hash
 * ersetzt. Zwei Gründe: es ist keine "vorgelegte Information" im Sinne der
 * Rz. 85 (der Besucher sieht es nie), und Tag-Manager-Snippets sind lang -
 * ein Archiv mit dutzenden Vollkopien wäre schnell unhandlich. Der Hash
 * genügt, um später zu belegen, dass ein bestimmter Stand aktiv war.
 */
function dt_consent_archive_entry( $version, $categories, $services, $texts, $reason, $hash = null ) {
	$stripped = array();

	foreach ( $services as $service ) {
		if ( isset( $service['inline_script'] ) ) {
			$service['inline_script_hash'] = '' === $service['inline_script']
				? ''
				: hash( 'sha256', $service['inline_script'] );
			unset( $service['inline_script'] );
		}

		$stripped[] = $service;
	}

	/*
	 * DER EINTRAG NENNT SEINE EIGENE SPRACHE (Entscheidung vom 06.09.2026).
	 *
	 * Das Archiv haelt bewusst den ANGEZEIGTEN Text fest - Kategoriename,
	 * Bannertext, so wie sie in dem Moment auf der Seite standen. Der
	 * Auftraggeber hat das so entschieden; die Empfehlung war die andere.
	 * Siehe die Begruendung an dt_consent_archive_current_configuration().
	 *
	 * Ein Zitat ohne Quellenangabe ist aber wenig wert: Steht in einem
	 * Eintrag "Notwendig", laesst sich ohne die Sprache nicht sagen, ob die
	 * Seite damals deutsch war oder nur der Administrator, der gespeichert
	 * hat. Beides kommt vor - determine_locale() folgt der Benutzersprache,
	 * wenn eine gesetzt ist.
	 *
	 * Die Fassung des Plugins steht daneben, weil sich die Vorgabetexte
	 * zwischen Fassungen aendern: Ohne sie ist nicht zu erkennen, ob ein
	 * abweichender Text eine Eingabe des Betreibers war oder eine andere
	 * Vorgabe.
	 */
	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();

	return array(
		// ZUERST, weil sie sagt, wie alles Weitere zu lesen ist.
		'format'         => dt_consent_archive_format(),
		'version'        => (int) $version,
		'timestamp'      => gmdate( 'c' ),
		'reason'         => sanitize_text_field( (string) $reason ),
		/*
		 * ──────────────────────────────────────────────────────────────────
		 * DER HASH KOMMT VON AUSSEN, WENN DER AUFRUFER IHN KENNT (B-1 der
		 * Durchsicht zu 1.2.5)
		 *
		 * Zwei verschiedene Dinge stehen in diesem Eintrag, und sie haben
		 * verschiedene Quellen:
		 *
		 *   `services` haelt fest, WAS DEM BESUCHER VORLAG - also die Texte in
		 *   der Sprache, die der Eintrag neben sich notiert.
		 *
		 *   `hash` sagt, WELCHE KONFIGURATION das war. Er muss sprachunabhaengig
		 *   sein und aus DENSELBEN EINGABEN entstehen wie der Wert, den
		 *   dt_consent_config_fingerprint() bei jedem Seitenaufruf rechnet.
		 *
		 *   Nicht derselbe WERT: Der Fingerabdruck sind 16 Zeichen ueber
		 *   Installationsschluessel, Umfangsgeneration und diesem Hash. Gleich
		 *   sein muessen die Eingaben - gespeicherte Kategorien, gespeicherte
		 *   Dienste, gespeicherte Texte.
		 *
		 * Bis zum 28.11.2026 rechnete diese Zeile ihn aus den uebergebenen
		 * Diensten. Seit die Ausgabe uebersetzte Texte liefert, waren das die
		 * uebersetzten - und damit hing der Hash an der Sprache dessen, der
		 * gespeichert hat. Die Folgen waren beide still:
		 *
		 * dt_consent_archiv_braucht_aktivierungseintrag() vergleicht den Hash
		 * der letzten Zeile mit dem der GESPEICHERTEN Konfiguration. Auf einer
		 * deutschen Seite stimmten die nie ueberein, also entstand bei jeder
		 * Reaktivierung eine weitere Zeile - genau der Fehler vom 25.10.2026,
		 * den diese Funktion verhindern soll.
		 *
		 * Und im Nachweisexport stand unter `konfigurations_hash` ein Wert, der
		 * zu keiner Einwilligung passt.
		 */
		'hash'           => null === $hash
			? dt_consent_config_hash( $categories, $services, $texts )
			: (string) $hash,
		'categories'     => $categories,
		'services'       => $stripped,
		'texts'          => $texts,
		'locale'         => (string) $locale,
		'plugin_version' => defined( 'DT_CONSENT_VERSION' ) ? DT_CONSENT_VERSION : '',
	);
}

/**
 * Schreibt den aktuellen Stand ins Archiv.
 *
 * autoload wird auf false gesetzt: das Archiv wächst mit jeder Änderung und
 * hat auf einem normalen Seitenaufruf nichts verloren. Bei autoload true
 * läge es sonst bei JEDEM Request im Speicher - ein bekannter Grund für
 * langsam werdende WordPress-Installationen.
 *
 * Bis 0.14.0 stand hier die Zeichenkette 'no'. Die ist seit WordPress 6.7
 * ausdrücklich veraltet ("The autoload values 'yes' and 'no' are
 * deprecated"); der Parameter ist als bool|null dokumentiert. Gefunden hat
 * das die statische Prüfung - kein Test konnte es sehen, weil sich am
 * Verhalten (noch) nichts ändert.
 */
function dt_consent_archive_current_configuration( $reason = '' ) {
	$archive = get_option( 'dt_consent_archive', array() );

	if ( ! is_array( $archive ) ) {
		$archive = array();
	}

	$kategorien  = dt_consent_get_categories();
	$gespeichert = dt_consent_get_services();
	$texte       = dt_consent_get_texts();

	/*
	 * ────────────────────────────────────────────────────────────────────────
	 * UND DIE TEXTE FUER DEN HASH SIND DIE GESPEICHERTEN (B-1 des zweiten
	 * Laufs der Durchsicht zu 1.2.5)
	 *
	 * `dt_consent_get_texts()` mischt die VORGABEN unter die gespeicherten
	 * Texte, und die kommen uebersetzt aus dem Katalog. Fuer den EINTRAG ist
	 * das richtig: Er haelt fest, was auf der Seite stand, und nennt seine
	 * Sprache daneben.
	 *
	 * Fuer den HASH ist es falsch, und zwar seit es ihn gibt. Er soll sagen,
	 * WELCHE Konfiguration vorlag, und muss dafuer dasselbe ergeben wie
	 * dt_consent_config_fingerprint() aus denselben Eingaben rechnet - und die nimmt
	 * ausdruecklich die gespeicherten Texte, "weil die Vorgaben an der Sprache
	 * haengen". Gemessen am 28.11.2026: Mit get_texts() wichen die beiden
	 * Werte auch auf einer englischen Seite voneinander ab.
	 */
	$texte_fuer_hash = dt_consent_stored_texts();

	$eintrag = dt_consent_archive_entry(
		dt_consent_get_config_version(),
		$kategorien,
		// DAS ARCHIV HAELT DEN ANGEZEIGTEN TEXT, in der Sprache, die der
		// Eintrag neben sich notiert - so steht es an dt_consent_archive_entry().
		// Seit die Dienste ihre mitgelieferten Texte uebersetzt ausgeben, muss
		// die Aufloesung also auch hier durch; sonst stuende im Nachweis etwas
		// anderes, als dem Besucher vorgelegt wurde.
		dt_consent_dienste_angezeigt( $gespeichert ),
		$texte,
		$reason,
		// DER HASH DAGEGEN AUS DEM GESPEICHERTEN STAND, nicht aus dem
		// angezeigten: Er muss sprachunabhaengig sein und aus denselben Eingaben
		// entstehen wie der Fingerabdruck jedes Seitenaufrufs. Begruendung an
		// dt_consent_archive_entry().
		dt_consent_config_hash( $kategorien, $gespeichert, $texte_fuer_hash )
	);

	$archive[] = $eintrag;

	update_option( 'dt_consent_archive', $archive, false );

	/**
	 * ERWEITERUNGSPUNKT: eine Fassung ist ins Nachweisarchiv gegangen.
	 *
	 * Jede gespeicherte Konfigurationsaenderung kommt hier vorbei, mit
	 * Fassungsnummer, Zeitpunkt, Anlass, Konfigurationshash sowie Kategorien,
	 * Diensten und Texten dieser Fassung. Ein Fremder schreibt daraus seinen
	 * eigenen Nachweis - eine Zeile im Revisionsprotokoll seines Kunden, eine
	 * Meldung an das Dokumentationssystem einer Agentur, ein Bericht.
	 *
	 * NUR LESEN: Der Eintrag ist zu diesem Zeitpunkt bereits gespeichert. Ein
	 * Nachweis, den ein Dritter beim Schreiben veraendern kann, waere keiner.
	 *
	 * @since 0.38.0
	 *
	 * @param array<string, mixed> $eintrag Der gespeicherte Archiveintrag.
	 */
	do_action( 'dt_consent_configuration_archived', $eintrag );

	return count( $archive );
}

/**
 * Alle Archiveinträge, neueste zuerst.
 */
function dt_consent_get_archive() {
	$archive = get_option( 'dt_consent_archive', array() );

	if ( ! is_array( $archive ) ) {
		return array();
	}

	return array_reverse( $archive );
}
