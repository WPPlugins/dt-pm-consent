<?php
/**
 * Der Export des Nachweisarchivs als CSV (FAB-010, AK-123 bis AK-125).
 *
 * WOZU
 *
 * Das Konfigurationsarchiv ist unsere Antwort auf das Einwilligungsprotokoll
 * der Wettbewerber: Wir speichern NICHT, wer wann eingewilligt hat, sondern
 * WELCHE Konfiguration wann ausgespielt wurde. Die Orientierungshilfe der
 * Datenschutzkonferenz hält in Rz. 84 fest, dass die Nachweispflicht keine
 * langlebigen Kennungen erfordert; nachzuweisen ist laut Rz. 85, "dass und
 * welche Prozesse" umgesetzt waren.
 *
 * Solange dieses Archiv nur im Backend sichtbar ist, kann ein Prüfer es nicht
 * mitnehmen - und die Antwort bleibt theoretisch.
 *
 * WARUM CSV UND KEIN PDF
 *
 * Rohdaten, weiterverarbeitbar, ohne Fremdbibliothek im Auslieferungspaket.
 * Und weil ein PDF mit Deckblatt nach einem Testat aussieht. Diese Datei
 * bescheinigt nichts. Sie dokumentiert, was eingestellt war und wann.
 *
 * WARUM EINE POSITIVLISTE
 *
 * Der Export ist der einzige Weg, auf dem Daten diese Installation verlassen.
 * Was hineingeht, steht als abschließende Liste des Erlaubten fest - nicht
 * als Filter, der Unerwünschtes entfernt (Rahmenhandbuch Regel 2.3). Eine
 * Verbotsliste lässt eines Tages etwas durch, an das niemand gedacht hat, und
 * bei einer Datei, die aus der Hand gegeben wird, ist das der falsche Ort für
 * Optimismus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_dt_consent_export_archive', 'dt_consent_handle_archive_export' );

/**
 * Die Spalten der Ausgabedatei - die Positivliste.
 *
 * Schlüssel ist der Spaltenname in der Datei, Wert die Herkunft. Wer eine
 * Spalte hinzufügen will, trägt sie hier ein; wer es woanders versucht,
 * bekommt sie nicht in die Datei.
 */
function dt_consent_archive_export_columns() {
	return array(
		'version',
		'zeitpunkt',
		'anlass',
		'konfigurations_hash',
		'kategorien',
		'dienst_name',
		'dienst_kategorie',
		'dienst_anbieter',
		'dienst_zweck',
		// Seit 0.37.0 eigene Spalte - vorher der zweite Satz im Zweck.
		'dienst_uebermittlung',
		'dienst_speicherdauer',
		'dienst_drittland',
		'dienst_zielland',
		// Art. 13 Abs. 1 lit. f DSGVO. Sie steht hinter dem Zielland, weil
		// sie zur selben Frage gehoert - und vor den Cookies, weil ein
		// Pruefer die Uebermittlung als Block liest.
		'dienst_garantie',
		'dienst_cookies',
		'dienst_skript_handles',
		'dienst_iframe_hosts',
		'dienst_script_hosts',
		'dienst_inline_skript_hash',
		'banner_ueberschrift',
		'banner_text',
		// EU-10: Die Sprache, in der der Eintrag entstanden ist, und die
		// Fassung des Plugins. Das Archiv haelt bewusst den ANGEZEIGTEN Text
		// fest (Entscheidung vom 06.09.2026) - ohne diese beiden Angaben
		// waere er ein Zitat ohne Quelle.
		'sprache',
		'plugin_fassung',
	);
}

/**
 * Die Spaltenüberschriften der Ausgabedatei, übersetzt (EU-9).
 *
 * SCHLÜSSEL BLEIBEN BEZEICHNER, BESCHRIFTUNGEN STEHEN DANEBEN.
 *
 * Bis 0.31.2 stand in der Kopfzeile der Bezeichner selbst - "dienst_zweck",
 * "banner_ueberschrift". Das war für einen deutschen Prüfer knapp lesbar und
 * für jeden anderen gar nicht. Übersetzt wird beim AUSGEBEN; im Archiv steht
 * weiterhin kein Anzeigetext, und der Aufbau der Datei (welche Spalte an
 * welcher Stelle) hängt nicht an der Sprache.
 *
 * WER EINE SPALTE ERGÄNZT, ERGÄNZT SIE HIER MIT. Genau das prüft
 * tests-php/PolicyTest.php in beide Richtungen: Eine Spalte ohne
 * Beschriftung stünde als roher Bezeichner in einem Dokument, das ein
 * Betreiber einer Aufsichtsbehörde vorlegt; eine Beschriftung ohne Spalte ist
 * ein Rest, der beim nächsten Umbau in die Irre führt.
 *
 * @return array<string, string> Spaltenschlüssel => Überschrift.
 */
function dt_consent_archive_export_labels() {
	return array(
		'version'                   => __( 'Version', 'dt-pm-consent' ),
		'zeitpunkt'                 => __( 'Timestamp (UTC)', 'dt-pm-consent' ),
		'anlass'                    => __( 'Reason', 'dt-pm-consent' ),
		'konfigurations_hash'       => __( 'Configuration hash', 'dt-pm-consent' ),
		'kategorien'                => __( 'Categories', 'dt-pm-consent' ),
		'dienst_name'               => __( 'Service', 'dt-pm-consent' ),
		'dienst_kategorie'          => __( 'Service category', 'dt-pm-consent' ),
		'dienst_anbieter'           => __( 'Provider', 'dt-pm-consent' ),
		'dienst_zweck'              => __( 'Purpose', 'dt-pm-consent' ),
		'dienst_uebermittlung'      => __( 'Data transfer', 'dt-pm-consent' ),
		'dienst_speicherdauer'      => __( 'Storage period', 'dt-pm-consent' ),
		'dienst_drittland'          => __( 'Third country', 'dt-pm-consent' ),
		'dienst_zielland'           => __( 'Destination country', 'dt-pm-consent' ),
		'dienst_garantie'           => __( 'Safeguard for the transfer', 'dt-pm-consent' ),
		'dienst_cookies'            => __( 'Cookies', 'dt-pm-consent' ),
		'dienst_skript_handles'     => __( 'Script handles', 'dt-pm-consent' ),
		'dienst_iframe_hosts'       => __( 'Iframe hosts', 'dt-pm-consent' ),
		'dienst_script_hosts'       => __( 'Script hosts', 'dt-pm-consent' ),
		'dienst_inline_skript_hash' => __( 'Inline script hash', 'dt-pm-consent' ),
		'banner_ueberschrift'       => __( 'Banner heading', 'dt-pm-consent' ),
		'banner_text'               => __( 'Banner text', 'dt-pm-consent' ),
		'sprache'                   => __( 'Language of the entry', 'dt-pm-consent' ),
		'plugin_fassung'            => __( 'Plugin version', 'dt-pm-consent' ),
	);
}

/**
 * Die Spalte "Drittland" - drei Möglichkeiten statt zwei.
 *
 * "ja", "nein" und "der Anbieter sagt dazu nichts". Vor 0.33.0 gab es nur die
 * ersten beiden, und ein Dienst ohne belegte Angabe erschien als "nein" -
 * also als einer, bei dem geprüft wurde und nichts übertragen wird. Das ist
 * die falscheste der drei Aussagen: Sie steht in einem Dokument, das der
 * Nachweispflicht dient, und behauptet dort eine Prüfung, die es nicht gab.
 *
 * @param mixed $wert Feldwert des Dienstes, absichtlich ungetypt.
 * @return string
 */
function dt_consent_export_third_country( $wert ) {
	if ( dt_consent_is_keine_angabe( $wert ) ) {
		return dt_consent_keine_angabe_text();
	}

	return dt_consent_export_boolean( ! empty( $wert ) );
}

/**
 * Die beiden Werte der Spalte "Drittland", übersetzt.
 *
 * SIE ENTSTEHEN BEIM EXPORT UND STEHEN NICHT IM ARCHIV - gemessen am
 * 06.09.2026 an dt_consent_export_row(): Gespeichert ist das Feld
 * 'third_country' des Dienstes, "ja"/"nein" wird daraus erst hier gemacht.
 * Damit sind sie Darstellung und gehören übersetzt.
 *
 * Stünden sie im Archiv, wäre die Frage eine andere gewesen - dann wären alle
 * Altsätze dauerhaft deutsch, und zu klären wäre nicht die Übersetzung,
 * sondern warum der Nachweis Anzeigetext speichert.
 *
 * @param bool $ja Ob der Dienst in ein Drittland überträgt.
 * @return string
 */
function dt_consent_export_boolean( $ja ) {
	/*
	 * DERSELBE KATALOGEINTRAG WIE IM BANNER, UND ZWAR ABSICHTLICH.
	 *
	 * frontend/banner.php benutzt fuer genau dieselbe Aussage bereits
	 * _x( 'yes', 'table cell: transfer to a third country' ). Ein zweites,
	 * kontextloses "yes" waere fuer einen Uebersetzer nicht einzuordnen - im
	 * Franzoesischen entscheidet die Stelle ueber die Form - und die beiden
	 * Fassungen liefen mit der Zeit auseinander. Dieselbe Aussage, dieselbe
	 * Zeichenkette.
	 *
	 * Der Kontext sagt "table cell" und die Datei ist eine Tabelle; die
	 * Zelle ist hier nur eine CSV-Zelle statt einer im Banner.
	 */
	return $ja
		? _x( 'yes', 'table cell: transfer to a third country', 'dt-pm-consent' )
		: _x( 'no', 'table cell: transfer to a third country', 'dt-pm-consent' );
}

/**
 * Macht aus dem Archiv flache Zeilen - eine je Dienst und Version.
 *
 * WARUM NICHT EINE ZEILE JE VERSION
 *
 * Eine Version enthält beliebig viele Dienste. In eine Zelle gepresst wäre
 * das nicht auswertbar; ein Prüfer will nach Anbieter filtern und nach
 * Zeitraum sortieren können. Die Versionsangaben wiederholen sich deshalb je
 * Zeile - das ist bei einer Tabellendatei der übliche und der brauchbare Weg.
 *
 * Eine Version ohne Dienste bekommt trotzdem eine Zeile. Sie ist eine
 * Aussage: Zu diesem Zeitpunkt war nichts eingetragen.
 */
function dt_consent_archive_export_rows( $archive ) {
	$rows = array();

	if ( ! is_array( $archive ) ) {
		return $rows;
	}

	foreach ( $archive as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}

		$kopf = array(
			'version'             => isset( $entry['version'] ) ? (string) $entry['version'] : '',
			'zeitpunkt'           => isset( $entry['timestamp'] ) ? (string) $entry['timestamp'] : '',
			'anlass'              => isset( $entry['reason'] ) ? dt_consent_archive_reason_label( $entry['reason'] ) : '',
			'konfigurations_hash' => isset( $entry['hash'] ) ? (string) $entry['hash'] : '',
			'kategorien'          => dt_consent_export_category_labels( $entry ),
			'banner_ueberschrift' => isset( $entry['texts']['heading'] ) ? (string) $entry['texts']['heading'] : '',
			'banner_text'         => isset( $entry['texts']['body'] ) ? (string) $entry['texts']['body'] : '',
			'sprache'             => isset( $entry['locale'] ) ? (string) $entry['locale'] : '',
			'plugin_fassung'      => isset( $entry['plugin_version'] ) ? (string) $entry['plugin_version'] : '',
		);

		$services = isset( $entry['services'] ) && is_array( $entry['services'] ) ? $entry['services'] : array();

		if ( empty( $services ) ) {
			$rows[] = dt_consent_export_row( $kopf, array() );
			continue;
		}

		foreach ( $services as $service ) {
			$rows[] = dt_consent_export_row( $kopf, is_array( $service ) ? $service : array() );
		}
	}

	return $rows;
}

/**
 * Eine Zeile, streng nach der Positivliste zusammengesetzt.
 *
 * Der Aufbau ist Absicht: Es wird nicht der übergebene Datensatz genommen und
 * um Unerwünschtes gekürzt, sondern eine leere Zeile angelegt und Feld für
 * Feld gefüllt. Was in $service sonst noch steht - aus einer älteren Version,
 * aus einem fremden Plugin, aus einem manipulierten Datenbankeintrag -
 * erreicht die Datei nicht.
 */
function dt_consent_export_row( $kopf, $service ) {
	$row = array();

	foreach ( dt_consent_archive_export_columns() as $spalte ) {
		$row[ $spalte ] = isset( $kopf[ $spalte ] ) ? $kopf[ $spalte ] : '';
	}

	$row['dienst_name']               = isset( $service['name'] ) ? (string) $service['name'] : '';
	$row['dienst_kategorie']          = isset( $service['category'] ) ? (string) $service['category'] : '';
	/*
	 * DIE MARKE WIRD HIER AUFGELOEST UND NICHT EXPORTIERT (seit 0.33.0).
	 *
	 * Der Export ist das Dokument, das jemand einer Aufsichtsbehoerde vorlegt.
	 * "keine-angabe" in einer Zelle ist dort kein Satz, sondern ein
	 * Programmiererkuerzel - und ein leeres Feld daneben liesse offen, ob
	 * niemand nachgesehen hat oder ob der Anbieter nichts sagt. Genau diese
	 * beiden Faelle auseinanderzuhalten ist der Zweck der Marke.
	 */
	$row['dienst_anbieter']           = dt_consent_display_value( isset( $service['provider'] ) ? $service['provider'] : '' );
	$row['dienst_zweck']              = isset( $service['purpose'] ) ? (string) $service['purpose'] : '';
	$row['dienst_uebermittlung']      = dt_consent_display_value( isset( $service['data_transfer'] ) ? $service['data_transfer'] : '' );
	$row['dienst_speicherdauer']      = dt_consent_display_value( isset( $service['duration'] ) ? $service['duration'] : '' );
	$row['dienst_drittland']          = dt_consent_export_third_country( isset( $service['third_country'] ) ? $service['third_country'] : false );
	$row['dienst_zielland']           = dt_consent_display_value( isset( $service['third_country_name'] ) ? $service['third_country_name'] : '' );
	// Art. 13 Abs. 1 lit. f DSGVO - die Garantie ist die Auskunft, die der
	// Besucher braucht; das Zielland ist nachrangig. Fehlt das Feld, gab es
	// keine Uebermittlung, und die Spalte bleibt leer.
	$row['dienst_garantie']           = isset( $service['garantie'] ) ? dt_consent_guarantee_text( $service['garantie'] ) : '';
	$row['dienst_cookies']            = dt_consent_export_list( isset( $service['cookies'] ) ? $service['cookies'] : array() );
	$row['dienst_skript_handles']     = dt_consent_export_list( isset( $service['script_handles'] ) ? $service['script_handles'] : array() );
	$row['dienst_iframe_hosts']       = dt_consent_export_list( isset( $service['iframe_hosts'] ) ? $service['iframe_hosts'] : array() );
	$row['dienst_script_hosts']       = dt_consent_export_list( isset( $service['script_hosts'] ) ? $service['script_hosts'] : array() );
	$row['dienst_inline_skript_hash'] = isset( $service['inline_script_hash'] ) ? (string) $service['inline_script_hash'] : '';

	return $row;
}

/**
 * Die Kategoriebezeichnungen eines Archiveintrags als Aufzählung.
 */
function dt_consent_export_category_labels( $entry ) {
	if ( empty( $entry['categories'] ) || ! is_array( $entry['categories'] ) ) {
		return '';
	}

	$labels = array();

	foreach ( $entry['categories'] as $category ) {
		if ( ! is_array( $category ) ) {
			continue;
		}

		$labels[] = isset( $category['label'] ) && '' !== $category['label']
			? (string) $category['label']
			: (string) ( isset( $category['slug'] ) ? $category['slug'] : '' );
	}

	return implode( ', ', array_filter( $labels ) );
}

/**
 * Eine Liste von Werten als eine Zelle.
 */
function dt_consent_export_list( $values ) {
	if ( ! is_array( $values ) ) {
		return (string) $values;
	}

	return implode( ', ', array_map( 'strval', $values ) );
}

/**
 * Entschärft eine Zelle gegen Formelauswertung in Tabellenprogrammen.
 *
 * Ein Wert, der mit =, +, - oder @ beginnt, wird von Excel und LibreOffice
 * als FORMEL gelesen. Wer einen Dienst "=HYPERLINK(...)" nennt, bekommt sie
 * beim Öffnen der Datei ausgeführt.
 *
 * Das ist bei diesem Export kein theoretischer Fall: Die Datei wird von einem
 * Prüfer geöffnet, und die Werte darin hat der Betreiber eingegeben - oder
 * jemand, der Zugriff auf das Backend hatte. Der vorangestellte Apostroph ist
 * die verbreitete Gegenmaßnahme; er ist in der Zelle sichtbar und verfälscht
 * den Wert nicht.
 */
function dt_consent_export_cell( $value ) {
	$value = (string) $value;

	if ( '' === $value ) {
		return $value;
	}

	if ( 1 === preg_match( '/^[=+\-@\t\r]/', $value ) ) {
		return "'" . $value;
	}

	return $value;
}

/**
 * Baut die CSV-Datei.
 *
 * Semikolon als Trennzeichen und ein vorangestelltes BOM: Beides ist für
 * Excel in deutscher Spracheinstellung nötig, sonst landet die Zeile in einer
 * Spalte und die Umlaute sind kaputt. Der Prüfer soll die Datei öffnen, nicht
 * importieren.
 */
function dt_consent_archive_export_csv( $rows ) {
	$spalten = dt_consent_archive_export_columns();

	/*
	 * php://temp IST KEINE DATEI, UND DESHALB BLEIBT ES BEI fopen().
	 *
	 * Plugin Check meldet hier WordPress.WP.AlternativeFunctions und
	 * verlangt WP_Filesystem. Die Regel ist richtig und trifft hier nicht:
	 * WP_Filesystem abstrahiert den ZUGRIFF AUF DAS DATEISYSTEM DES SERVERS -
	 * Rechte, FTP-Fallback, Chroot. php://temp ist ein Speicherpuffer, der
	 * beim Überschreiten von 2 MB in eine temporäre Datei ausläuft; er
	 * berührt kein Verzeichnis des Betreibers und kann von WP_Filesystem gar
	 * nicht angesprochen werden.
	 *
	 * Der Puffer existiert nur, weil fputcsv() ein Stream-Handle verlangt.
	 * Die Alternative wäre, die CSV-Maskierung selbst zu schreiben - und die
	 * Regeln für Anführungszeichen, Semikolon und Zeilenumbruch im Feld sind
	 * genau die Sorte Kleinarbeit, die man nicht nachbaut, wenn die
	 * Standardbibliothek sie kann.
	 */
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Speicherpuffer, kein Dateisystemzugriff; siehe Kommentar.
	$handle = fopen( 'php://temp', 'r+' );

	/*
	 * DER FUENFTE PARAMETER STEHT HIER AUSDRUECKLICH, UND ER IST LEER.
	 *
	 * Zwei Gruende, und der zweite ist der wichtigere.
	 *
	 * ERSTENS: Ab PHP 8.4 meldet fputcsv() eine Deprecation, wenn $escape
	 * fehlt - der Vorgabewert wird sich aendern. Ein Kunde auf 8.4 saehe die
	 * Meldung heute beim Herunterladen des Nachweisarchivs, mitten in der
	 * Datei, die er einem Pruefer vorlegen will. Aufgefallen ist sie beim
	 * PHPUnit-Lauf ueber die PHP-Matrix; auf 8.2 allein war sie unsichtbar.
	 *
	 * ZWEITENS, UND DESHALB DER LEERE STRING: Der PHP-eigene
	 * Escape-Mechanismus ist kein CSV. Er zerstoert Werte, die einen
	 * Rueckstrich unmittelbar vor einem Anfuehrungszeichen enthalten.
	 * Gemessen mit fputcsv() und fgetcsv() derselben Fassung am Feld a\"b"c :
	 *
	 *   Escape "\"  schreibt "a\"b""c"   liest a\b""c"  ANDERS
	 *   Escape ""   schreibt "a\""b""c"  liest a\"b"c   gleich
	 *
	 * Ein Nachweisarchiv, aus dem etwas anderes herauskommt als hineinging,
	 * ist kein Nachweis. '' ist zugleich das Verhalten nach RFC 4180 und der
	 * kuenftige Vorgabewert von PHP - wir stellen also nicht um, wir holen
	 * eine Umstellung vor, die ohnehin kommt.
	 *
	 * Der leere Escape ist seit PHP 7.4 erlaubt, also ab der Fassung, die das
	 * Plugin im Kopf zusagt. Ein Nachruesten fuer aeltere Umgebungen entfaellt.
	 */
	/*
	 * IN DIE DATEI GEHEN DIE UEBERSCHRIFTEN, IN DEN CODE DIE BEZEICHNER.
	 *
	 * $spalten bleibt die Positivliste und bestimmt Reihenfolge und Auswahl;
	 * gedruckt wird die Beschriftung daneben. Fehlt eine, stuende hier der
	 * rohe Bezeichner - deshalb prueft PolicyTest die Zuordnung in
	 * beide Richtungen, statt sich auf den Blick zu verlassen.
	 */
	$beschriftungen = dt_consent_archive_export_labels();

	$kopfzeile = array();

	foreach ( $spalten as $spalte ) {
		$kopfzeile[] = isset( $beschriftungen[ $spalte ] ) ? $beschriftungen[ $spalte ] : $spalte;
	}

	fputcsv( $handle, $kopfzeile, ';', '"', '' );

	foreach ( $rows as $row ) {
		$zeile = array();

		foreach ( $spalten as $spalte ) {
			$zeile[] = dt_consent_export_cell( isset( $row[ $spalte ] ) ? $row[ $spalte ] : '' );
		}

		fputcsv( $handle, $zeile, ';', '"', '' );
	}

	rewind( $handle );
	$csv = stream_get_contents( $handle );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Gegenstueck zum fopen() oben.
	fclose( $handle );

	return "\xEF\xBB\xBF" . $csv;
}

/**
 * Der Dateiname mit Datum - damit zwei Ausfertigungen unterscheidbar bleiben.
 */
function dt_consent_archive_export_filename( $now ) {
	return 'dt-consent-nachweisarchiv-' . gmdate( 'Y-m-d', (int) $now ) . '.csv';
}

/**
 * Nimmt die Anforderung entgegen und liefert die Datei aus.
 *
 * Berechtigung zuerst, dann der Nonce - wer manage_options nicht hat, soll
 * nicht einmal erfahren, ob der Nonce gültig war.
 */
function dt_consent_handle_archive_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_export_archive' );

	$rows = dt_consent_archive_export_rows( dt_consent_get_archive() );
	$csv  = dt_consent_archive_export_csv( $rows );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . dt_consent_archive_export_filename( time() ) . '"' );
	header( 'Content-Length: ' . strlen( $csv ) );

	echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput -- CSV-Datei, kein HTML; Zellen sind in dt_consent_export_cell() entschaerft.

	exit;
}
