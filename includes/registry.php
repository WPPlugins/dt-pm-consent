<?php
/**
 * Registry: Kategorien, Dienste, Texte und die Konfigurationsversion.
 *
 * Diese Datei ist die einzige Stelle, an der die Konfiguration gelesen und
 * geschrieben wird. Blocking, Banner und Admin greifen ausschließlich über
 * die Funktionen hier zu - damit die Versionierung (siehe
 * dt_consent_save_configuration()) nicht umgangen werden kann.
 *
 * Wiederverwendbarkeit (SPEC FAB-001 Abschnitt 8.2): Das Datenmodell hier ist
 * bewusst frei von WordPress-Eigenheiten. Nur die vier get_option()/
 * update_option()-Aufrufe sind plattformspezifisch; alles andere lässt sich
 * für den JTL- oder Shopware-Adapter übernehmen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Die vier Standardkategorien. "Notwendig" ist als required markiert und
 * damit im Banner nicht abwählbar - das ist KEINE Einwilligung, sondern die
 * Ausnahme nach Paragraph 25 Abs. 2 Nr. 2 TDDDG.
 *
 * Die DSK-Orientierungshilfe (Rz. 89) hält Sammelbegriffe wie
 * "Reichweitenmessung" für zu unbestimmt. Die Kategorienamen hier sind
 * deshalb nur Gruppierung - die rechtlich maßgebliche Zweckbeschreibung
 * steht pro DIENST (Feld 'purpose'), nicht pro Kategorie, und wird im Banner
 * auf Ebene 1 mit ausgegeben (AK-14).
 */
function dt_consent_default_categories() {
	return array(
		array(
			'slug'        => DT_CONSENT_NECESSARY,
			'label'       => __( 'Necessary', 'dt-pm-consent' ),
			'description' => __( 'Required for the website to perform its basic functions. Without these cookies the site does not work.', 'dt-pm-consent' ),
			'required'    => true,
		),
		array(
			'slug'        => 'statistics',
			'label'       => __( 'Statistics', 'dt-pm-consent' ),
			'description' => __( 'Analysis of usage in order to improve the website.', 'dt-pm-consent' ),
			'required'    => false,
		),
		array(
			'slug'        => 'marketing',
			'label'       => __( 'Marketing', 'dt-pm-consent' ),
			'description' => __( 'Delivery and measurement of advertising, including on other websites.', 'dt-pm-consent' ),
			'required'    => false,
		),
		array(
			'slug'        => 'external_media',
			'label'       => __( 'External media', 'dt-pm-consent' ),
			'description' => __( 'Embedded content from third-party providers, such as videos or maps.', 'dt-pm-consent' ),
			'required'    => false,
		),
	);
}

/**
 * Frei konfigurierbare Bannertexte.
 *
 * Die Beschriftungen der beiden Ebene-1-Schaltflächen sind hier BEWUSST
 * NICHT enthalten - siehe dt_consent_locked_texts().
 *
 * WARUM DER VORGABETEXT SEIT 0.29.0 NUR NOCH EINE NORM NENNT (EU-4)
 *
 * Bis 0.28.0 standen hier zwei: "§ 25 Abs. 1 TDDDG" und "Art. 6 Abs. 1 lit. a
 * DSGVO". Die zweite gilt in der ganzen EU und im EWR - sie bleibt. Die erste
 * ist deutsches Recht: Jeder Staat hat Artikel 5 Abs. 3 der
 * ePrivacy-Richtlinie eigenständig umgesetzt, und die Paragraphen heißen
 * überall anders. In Österreich, den Niederlanden oder Frankreich zitierte
 * der Vorgabetext damit die falsche Vorschrift.
 *
 * DIE UNTERSCHEIDUNG IST DER GANZE PUNKT. Der erste Entwurf dieser Änderung
 * hat beide entfernt und damit ein bestehendes Akzeptanzkriterium gebrochen
 * (AK-15: der Text nennt die Rechtsgrundlagen). Das war zu grob - eine
 * europäische Verordnung ist kein nationaler Paragraph.
 *
 * Bleibt die Ausnahme Schweiz: Sie ist EFTA, aber nicht EWR, und die DSGVO
 * gilt dort nur mittelbar. Ein Vorgabetext, der für 30 von 31 Zielländern
 * stimmt und im 31. überschrieben werden kann, ist die vertretbare Lösung -
 * einer, der für 1 von 31 stimmt, war es nicht.
 *
 * Wer die Vorschrift seines Landes nennen will, trägt sie in dasselbe Feld
 * ein; die Einstellungsseite sagt ihm, wie sie in Deutschland heißt.
 */
function dt_consent_default_texts() {
	return array(
		'heading'      => __( 'Your consent', 'dt-pm-consent' ),
		'body'         => __( 'We use cookies and embed third-party services. Some of them are required to operate the website; everything else is used only with your consent. By giving it, you also consent to the storing of and access to information on your device and to the subsequent processing of your data (Art. 6(1)(a) GDPR). You can withdraw your consent at any time. Withdrawal does not affect the lawfulness of processing carried out before it.', 'dt-pm-consent' ),
		'settings'     => __( 'Settings', 'dt-pm-consent' ),
		'save'         => __( 'Save selection', 'dt-pm-consent' ),
		'revoke_label' => __( 'Cookie settings', 'dt-pm-consent' ),
		// Der Platzhalter fuer eine blockierte Einbettung. Seit 0.19.0 baut
		// ihn das Frontend, nicht mehr der Server (FAB-019) - deshalb steht
		// der Text hier und geht ueber das Datenpaket an den Browser. %s ist
		// der Anbietername.
		/* translators: %s: Name des Anbieters, etwa "YouTube". */
		'embed_notice' => __( 'This content is provided by %s. Loading it transmits data to the provider, including your IP address.', 'dt-pm-consent' ),
		'embed_button' => __( 'Load content', 'dt-pm-consent' ),
		// Erscheint nur, wenn das Speichern der Entscheidung scheitert
		// (AK-182). Der Text nennt die einzige Ursache, die der Besucher
		// selbst beheben kann, und verspricht nichts, was das Plugin nicht
		// halten kann: Ohne gespeicherte Entscheidung wird nichts
		// freigeschaltet.
		'save_failed'  => __( 'Your decision could not be saved. Please allow cookies for this website and try again. As long as nothing can be saved, everything remains blocked.', 'dt-pm-consent' ),
		'privacy_url'  => '',
		'imprint_url'  => '',
		/*
		 * DER RECHTSVERWEIS - LEER IM AUSLIEFERUNGSZUSTAND (EU-10).
		 *
		 * Das Speichern von Informationen auf dem Endgeraet und der Zugriff
		 * darauf ist in jedem Mitgliedstaat eigenstaendig geregelt: Artikel 5
		 * Abs. 3 der ePrivacy-Richtlinie ist eine Richtlinie, keine
		 * Verordnung. In Deutschland heisst die Vorschrift Paragraph 25
		 * TDDDG, in Oesterreich Paragraph 165 TKG, in Frankreich Artikel 82
		 * der Loi Informatique et Libertes.
		 *
		 * Ein Vorgabetext, der eine davon nennt, ist in 26 von 27 Laendern
		 * falsch. Deshalb steht hier nichts, und wer eine Norm nennen will,
		 * traegt die seines Landes ein.
		 *
		 * Der Vorgabetext nennt weiterhin Art. 6(1)(a) DSGVO - die gilt
		 * unmittelbar in der ganzen Union und ist ueberall dieselbe. Fuer die
		 * Schweiz, EFTA aber nicht EWR, trifft auch das nicht zu; genau dafuer
		 * ist dieses Feld da.
		 */
		'legal_reference' => '',
	);
}

/**
 * Beschriftungen, die NICHT konfigurierbar sind (AK-17).
 *
 * Die DSK-Orientierungshilfe Rz. 60 wertet das Fehlen einer gleich
 * aufwendigen Ablehnung auf Ebene 1 als treuwidrige Einflussnahme; die
 * EDSA-Taskforce (Rz. 14) beanstandet zusätzlich Umbenennungen, die die
 * Ablehnung verschleiern ("Einstellungen" statt "Ablehnen").
 *
 * Diese Funktion ist die technische Sperre dagegen: dt_consent_get_texts()
 * überschreibt gespeicherte Werte mit diesen hier, egal was in der Option
 * steht. Wer die Beschriftung ändern will, muss den Plugin-Code ändern -
 * und trifft dabei auf diesen Kommentar.
 *
 * SEIT 0.29.0 GEHEN SIE DURCH __() (EU-2)
 *
 * Bis 0.28.0 standen hier zwei deutsche Wörter, unveränderlich. Auf einer
 * niederländischen oder französischen Website standen damit deutsche Wörter
 * auf den beiden wichtigsten Schaltflächen des Banners, und der Betreiber
 * konnte nichts dagegen tun - die Sperre hielt ihn ja gerade davon ab.
 *
 * Die Sperre bleibt und bedeutet jetzt das Richtige: nicht "die Wörter sind
 * deutsch", sondern "DU wählst die Wörter nicht". Welche es in einer Sprache
 * sind, entscheidet die Übersetzung des Plugins - und die kann nur ändern,
 * wer das Plugin ändert.
 */
function dt_consent_locked_texts() {
	return array(
		'accept_all' => __( 'Accept all', 'dt-pm-consent' ),
		'reject_all' => __( 'Reject all', 'dt-pm-consent' ),

		/*
		 * DIE ZWEI HINWEISE AUF DIE ESCAPE-TASTE (T-5, 19.09.2026)
		 *
		 * WCAG 2.1.2 verlangt den Hinweis, wenn der Ausgang aus einem Bereich
		 * NICHT die Tabulatortaste ist. Hier ist er es nicht: Der Fokus bleibt
		 * im Banner, bis eine Entscheidung fällt - und Escape ist der Ausgang.
		 *
		 * SIE SIND GESPERRT, OBWOHL DER FINGERABDRUCK ES NICHT VERLANGT.
		 * Gemessen am 19.09.2026 (tests-php/FingerabdruckHinweisTest.php): Von
		 * allen Texten geht genau EINER in den Hash, nämlich 'body'. Ein neuer
		 * Schlüssel bewegt ihn nicht, gesperrt oder nicht.
		 *
		 * Gesperrt sind sie aus dem Grund, aus dem auch "Alle ablehnen"
		 * gesperrt ist: Der Satz ist eine ZUSICHERUNG über das Verhalten der
		 * Tastatur, keine Werbefläche. Wer ihn umschreibt, nimmt einer
		 * Barrierefreiheits-Anforderung ihren Beleg - und zwar unbemerkt.
		 */
		'escape_rejects' => __( 'Press Escape to reject all.', 'dt-pm-consent' ),
		'escape_closes'  => __( 'Press Escape to close this dialog.', 'dt-pm-consent' ),
	);
}

/**
 * Adresse einer ausfuehrlichen Anleitung zur Eigenauslieferung (FAB-028).
 *
 * LEER IM AUSLIEFERUNGSZUSTAND, UND DAS IST ABSICHT. Ein Link auf eine Seite,
 * die es noch nicht gibt, ist schlechter als kein Link - er faellt niemandem
 * auf, bis ein Kunde darauf klickt. Solange hier nichts zurueckkommt, zeigt
 * das Backend die mitgelieferte Kurzanleitung und sonst nichts.
 *
 * WARUM EIN FILTER UND KEINE KONSTANTE. Der erste Entwurf war eine Konstante
 * mit leerem Vorgabewert. Die statische Pruefung hat das zu Recht als toten
 * Zweig gemeldet: Eine Konstante, die das Plugin selbst als '' definiert,
 * kann von aussen nie einen Wert bekommen - die Einstellung haette also nie
 * gewirkt. Ein Filter ist die Stelle, an der eine Anleitung wirklich
 * eingetragen werden kann, sobald es eine gibt.
 *
 * Dies ist der erste dokumentierte Erweiterungspunkt des Plugins.
 *
 * WARUM DIE PRUEFUNG DES RUECKGABEWERTS IN EINER EIGENEN FUNKTION STEHT:
 * damit sie ohne das Filtersystem pruefbar ist. Der massgebliche Testlauf
 * benutzt WP_Mock, der Notbehelf eigene Stubs - beide bilden Filter
 * unterschiedlich ab. Ein Test, der einen Wert durch apply_filters()
 * schleusen muss, prueft deshalb die Testumgebung mit, und genau daran ist
 * er in 0.28.0 gescheitert: gruen im Notbehelf, rot in der CI.
 * dt_consent_clean_howto_url() dagegen verhaelt sich in jeder Umgebung
 * gleich.
 *
 * @return string Absolute Adresse oder '' (keine Anleitung hinterlegt).
 */
function dt_consent_howto_url() {
	return dt_consent_clean_howto_url( apply_filters( 'dt_consent_howto_url', '' ) );
}

/**
 * Prueft, was aus dem Filter zurueckkommt.
 *
 * Ein Filter kann alles zurueckgeben. Kaeme ein Array bis in die Ausgabe,
 * stuende im Backend ein zerbrochener Link - esc_url() faengt das nicht ab,
 * weil es vorher an der Umwandlung nach string scheitert.
 *
 * @param mixed $url Rueckgabewert des Filters, absichtlich ungetypt.
 * @return string Bereinigte Adresse oder ''.
 */
function dt_consent_clean_howto_url( $url ) {
	if ( ! is_string( $url ) ) {
		return '';
	}

	return trim( $url );
}

function dt_consent_get_categories() {
	$categories = get_option( 'dt_consent_categories', array() );

	if ( ! is_array( $categories ) || empty( $categories ) ) {
		return dt_consent_default_categories();
	}

	return $categories;
}

function dt_consent_get_services() {
	$services = get_option( 'dt_consent_services', array() );

	return is_array( $services ) ? $services : array();
}

/**
 * Liefert die Bannertexte. Gespeicherte Werte werden von
 * dt_consent_locked_texts() überschrieben - siehe dort.
 */
function dt_consent_get_texts() {
	return dt_consent_wirksame_texte( dt_consent_stored_texts() );
}

/**
 * Die Textfelder, die ein Betreiber setzen darf - mit ihrer Bereinigung.
 *
 * HERAUSGEZOGEN AM 24.10.2026, weil es die Textnaht gibt. Die Liste stand
 * mitten in `dt_consent_bereinige_texteingaben()`; jetzt lesen beide von
 * hier. Zwei Listen waeren zwei Stellen, an denen dasselbe anders entschieden
 * wird - und die zweite ist die, die beim naechsten Feld vergessen wird.
 *
 * WAS NICHT DRINSTEHT, UND DAS IST ABSICHT: `embed_notice`, `embed_button`
 * und `save_failed`. Das Formular zeigt sie nicht, also setzt sie niemand -
 * sie folgen als Vorgabetexte ohnehin der Sprache der Seite. Und die
 * gesperrten Beschriftungen stehen nirgends, weil sie nach allem anderen
 * darueber gelegt werden.
 *
 * @return array<string, string> Feldname => Bereinigungsfunktion.
 */
function dt_consent_texteingabe_felder() {
	return array(
		'heading'      => 'sanitize_text_field',
		'body'         => 'sanitize_textarea_field',
		'settings'     => 'sanitize_text_field',
		'save'         => 'sanitize_text_field',
		'revoke_label' => 'sanitize_text_field',
		'privacy_url'  => 'esc_url_raw',
		'imprint_url'  => 'esc_url_raw',
		// EU-10: Der Rechtsverweis. Ohne Vorgabe, also wie die beiden
		// Adressfelder immer gespeichert - und wie sie ohne Einfluss auf den
		// Fingerabdruck, der allein ueber den Einwilligungstext geht.
		'legal_reference' => 'sanitize_text_field',
	);
}

/**
 * DIE TEXTNAHT: hier darf ein anderes Plugin die eigenen Texte ersetzen.
 *
 * ---------------------------------------------------------------------------
 * WOZU SIE DA IST
 *
 * Fuer Texte JE SPRACHE. Die Vorgabetexte folgen der Sprache der Seite schon
 * heute - jeder laeuft durch `__()`, und `dt_consent_own_texts()` verwirft
 * Betreiberwerte, die gleich der Vorgabe sind, genau damit das Banner der
 * Sprache weiter folgt. Was fehlte, waren die EIGENEN Texte des Betreibers je
 * Sprache: Es gibt ein `texts`-Feld, ohne Sprachdimension.
 *
 * ---------------------------------------------------------------------------
 * WARUM SIE HIER LIEGT UND NICHT AUF DEM ERGEBNIS - das ist der ganze Punkt
 *
 * `dt_consent_wirksame_texte()` setzt in dieser Reihenfolge zusammen:
 *
 *     1. dt_consent_default_texts()   Vorgaben, uebersetzt
 *     2. die eigenen Texte            <- HIER fragt die Naht
 *     3. dt_consent_locked_texts()    gesperrte Beschriftungen, ZULETZT
 *
 * Die gesperrten Beschriftungen werden NACH der Naht darueber gelegt. "Alle
 * akzeptieren" und "Alle ablehnen" sind damit ueber diese Naht unerreichbar -
 * nicht aus Hoeflichkeit, sondern baulich.
 *
 * Das ist der Grund, warum es diese Naht ueberhaupt geben darf. Der Docblock
 * von `dt_consent_banner_klassen()` sagt: "Der Inhalt ist nicht filterbar.
 * Beide Schaltflaechen, die Zweckangaben und die Anordnung sind das, woran
 * diese Software gemessen wird (AK-10, AK-11, AK-14)." Eine Naht auf dem
 * ERGEBNIS wuerde das aufheben. Eine Naht auf Schritt 2 nicht.
 *
 * ---------------------------------------------------------------------------
 * WAS SIE NICHT BERUEHRT: DEN FINGERABDRUCK
 *
 * `dt_consent_config_fingerprint()` liest `dt_consent_stored_texts()` und
 * NICHT die gemischten Texte - mit genau dieser Begruendung an der Stelle.
 * Die Naht sitzt auf dem Anzeigeweg, nicht auf dem Speicherweg. Daraus folgt
 * ohne eine Zeile Aenderung am Hash (Entscheidung DT vom 24.10.2026):
 *
 *     Ein Besucher wechselt die Sprache          nicht neu fragen
 *     Der Text der Bezugssprache aendert sich    alle neu fragen
 *     Eine Uebersetzung wird berichtigt          niemand neu fragen
 *
 * Die letzte Zeile ist die, die zaehlt: Ein Tippfehler in einer Uebersetzung
 * wuerde sonst europaweit alle Einwilligungen loeschen.
 *
 * ---------------------------------------------------------------------------
 * WAS EIN AUFRUFER DARF
 *
 * Er bekommt die eigenen Texte und gibt einen Satz zurueck. Fuer die Felder
 * aus `dt_consent_texteingabe_felder()` gilt dann AUSSCHLIESSLICH, was er
 * gibt - ein Feld, das er weglaesst, faellt auf die uebersetzte Vorgabe
 * zurueck. Das ist noetig und nicht bequem: Hat der Betreiber eine deutsche
 * Ueberschrift getippt und fuer Franzoesisch keine, muss das franzoesische
 * Banner die FRANZOESISCHE VORGABE zeigen - nicht die deutsche Ueberschrift.
 *
 * Alles andere in den eigenen Texten bleibt unberuehrt durchgereicht. Eine
 * Installation, die `embed_notice` gespeichert hat, verliert es nicht.
 *
 * Bereinigt wird mit derselben Funktion wie das Formular. Eine eigene
 * Bereinigung hier waere eine zweite Stelle, an der dasselbe anders
 * entschieden wird.
 *
 * @since 1.0.16
 *
 * @param array $eigene Die eigenen Texte des Betreibers.
 * @return array Die eigenen Texte, wie sie angezeigt werden.
 */
function dt_consent_texte_naht( $eigene ) {
	$eigene = (array) $eigene;

	/**
	 * ERWEITERUNGSPUNKT: die eigenen Bannertexte, je Sprache.
	 *
	 * @since 1.0.16
	 *
	 * @param array $eigene Die eigenen Texte des Betreibers.
	 */
	$gefiltert = apply_filters( 'dt_consent_eigene_texte', $eigene );

	/*
	 * HAT NIEMAND HINEINGEGRIFFEN, GEHT ES BYTE-GLEICH WEITER.
	 *
	 * Ohne diese Zeile liefe der gespeicherte Stand jeder Installation durch
	 * die Bereinigung - und auf einer Installation, deren Option Felder
	 * enthaelt, die das Formular nicht kennt, waere das ein stiller Verlust.
	 * Eine Naht, die ohne Nutzer etwas aendert, ist keine Naht, sondern eine
	 * Aenderung.
	 */
	if ( ! is_array( $gefiltert ) || $gefiltert === $eigene ) {
		return $eigene;
	}

	$sauber   = dt_consent_bereinige_texteingaben( $gefiltert );
	$ergebnis = array();

	foreach ( $eigene as $schluessel => $wert ) {
		// Ein Feld, das die Naht setzen DARF, kommt allein von ihr - sonst
		// koennte eine Sprache den Text einer anderen nicht loswerden.
		if ( ! isset( dt_consent_texteingabe_felder()[ $schluessel ] ) ) {
			$ergebnis[ $schluessel ] = $wert;
		}
	}

	return array_merge( $ergebnis, $sauber );
}

/**
 * Die Texte, die im Banner stehen, aus den eigenen Texten des Betreibers.
 *
 * **EINE ZUSAMMENSETZUNG FUER ZWEI AUFRUFER (0.35.0).** Das Frontend gibt die
 * gespeicherten eigenen Texte hinein, die Live-Vorschau die ungespeicherten
 * aus dem Formular. Stuende die Reihenfolge - Vorgabe, eigene, gesperrte -
 * an zwei Stellen, liefen sie auseinander: Die Vorschau zeigte dann etwa ein
 * umbenanntes "Alle ablehnen", das im veroeffentlichten Banner nie erscheint.
 *
 * @param array $eigene Eigene Texte des Betreibers (dt_consent_own_texts()).
 * @return array Die wirksamen Texte.
 */
function dt_consent_wirksame_texte( $eigene ) {
	// Ohne is_array(): Beide Aufrufer liefern ein Array - dt_consent_stored_texts()
	// prueft es selbst, dt_consent_own_texts() baut eines. Eine Absicherung, die
	// nie greift, tarnt sich als Schutz (PHPStan, function.alreadyNarrowedType).
	return array_merge(
		dt_consent_default_texts(),
		// DIE NAHT. Zwischen den Vorgaben und den gesperrten Beschriftungen -
		// siehe die Begruendung an dt_consent_texte_naht().
		dt_consent_texte_naht( $eigene ),
		dt_consent_locked_texts()
	);
}

/**
 * Nur die Texte, die der Betreiber selbst gespeichert hat.
 *
 * Ohne die Vorgaben und ohne die gesperrten Beschriftungen - beide sind seit
 * 0.29.0 uebersetzbar und damit von der Sprache der Seite abhaengig. Wo es
 * auf Sprachunabhaengigkeit ankommt, wird diese Funktion benutzt und nicht
 * dt_consent_get_texts(): beim Fingerabdruck im Cookie.
 *
 * @return array Gespeicherte Texte, im Auslieferungszustand leer.
 */
function dt_consent_stored_texts() {
	$stored = get_option( 'dt_consent_texts', array() );

	return is_array( $stored ) ? $stored : array();
}

/**
 * Behält von einem Satz Texte nur das, was der Betreiber wirklich gewählt hat.
 *
 * WARUM ES DIESE FUNKTION GEBEN MUSS (EU-8, gemessen am 06.09.2026)
 *
 * Das Formular ist mit den Vorgaben vorbelegt — anders ließe es sich nicht
 * bedienen. Wer auf „Speichern" klickt, ohne ein Feld anzufassen, schickt sie
 * damit als **Eingabe** zurück, und ab da sind sie gespeicherte Betreiberwerte.
 *
 * Die Folgen sind zwei, und beide treffen jeden Betreiber beim ersten Klick:
 *
 *   1. Der Fingerabdruck geht über dt_consent_stored_texts(). Er wanderte
 *      damit von „kein Bannertext gespeichert" auf „423 Zeichen Bannertext" —
 *      alle erteilten Einwilligungen waren entwertet, das Banner erschien bei
 *      jedem Besucher erneut. Gemessen: ffa4d0dbce676d42 -> 4adb9497daf19bf9.
 *   2. Ein gespeicherter Wert sticht die Vorgabe, also folgte der Bannertext
 *      der Sprache der Seite nicht mehr. Die Übersetzung war ab dem ersten
 *      Speichern wirkungslos.
 *
 * Die Schranke dagegen ist gebaut — dt_consent_save_configuration() vergleicht
 * die Hashes und zählt die Version nur bei einem echten Unterschied hoch. Sie
 * verlor, weil verglichen wurde, NACHDEM die Vorgabe bereits zur Eingabe
 * geworden war. Der Vergleich gehört davor.
 *
 * ZWEI FÄLLE, DIE NICHT VERGLICHEN WERDEN
 *
 * privacy_url und imprint_url haben keine Vorgabe — ihr Vorgabewert ist die
 * leere Zeichenkette. Wo es nichts zu vergleichen gibt, ist jede Eingabe eine
 * Wahl, auch die leere: Ein Betreiber, der eine Adresse wieder herausnimmt,
 * hat etwas entschieden. Sie werden deshalb immer gespeichert.
 *
 * VERGLICHEN WIRD GEGEN DIE VORGABE IN DER AKTUELLEN SPRACHE, und das ist
 * Absicht. Wer auf einer deutschen Seite den deutschen Vorgabetext stehen
 * lässt, hat nichts gewählt — und das Banner soll der Sprache weiter folgen.
 *
 * @param array $texts Texte, wie sie aus dem Formular kommen.
 * @return array Nur die abweichenden — im Regelfall leer.
 */
function dt_consent_own_texts( $texts ) {
	$defaults = dt_consent_default_texts();
	$eigene   = array();

	foreach ( (array) $texts as $key => $value ) {
		$hat_vorgabe = array_key_exists( $key, $defaults ) && '' !== (string) $defaults[ $key ];

		if ( $hat_vorgabe && (string) $value === (string) $defaults[ $key ] ) {
			continue;
		}

		$eigene[ $key ] = $value;
	}

	return $eigene;
}

/**
 * Aktuelle Konfigurationsversion - eine fortlaufende Nummer.
 *
 * WOFÜR SIE SEIT 0.15.0 NOCH DA IST, UND WOFÜR NICHT MEHR
 *
 * Sie ist die lesbare Ordnungszahl des Nachweisarchivs: "Version 7, am 12.03."
 * kann ein Prüfer einordnen. Sie erscheint im Archiveintrag, in der
 * Nachweis-Tabelle, in der ersten Spalte der Exportdatei und auf der
 * Übersichtsseite.
 *
 * **Im Consent-Cookie steht sie nicht mehr** (FAB-011). Dort steht der
 * Fingerabdruck. Der Grund: Ein Zähler ist nur innerhalb EINER Installation
 * eindeutig. Sobald das Cookie über Subdomains geteilt wird, könnte eine
 * zweite Installation, die zufällig auch bei Version 2 steht, das Cookie der
 * ersten einlösen - mit ganz anderen Diensten.
 *
 * Hintergrund (DSK-Orientierungshilfe Rz. 63): Die DSGVO kennt keine feste
 * Gültigkeitsdauer einer Einwilligung. Maßgeblich ist der "bestimmte Fall" -
 * ändert sich dieser, wird die Einwilligung gegenstandslos. Nicht die Zeit
 * lässt den Consent verfallen, sondern die Änderung der Dienste- oder
 * Zweckliste.
 */
function dt_consent_get_config_version() {
	return (int) get_option( 'dt_consent_config_version', 1 );
}

/**
 * Der Fingerabdruck, der im Consent-Cookie steht (AK-133, AK-162).
 *
 * Gebildet aus ZWEI Bestandteilen:
 *
 *   1. dem Installationsschlüssel - er unterscheidet diese Installation von
 *      jeder anderen;
 *   2. dem Konfigurationshash - er wechselt, sobald sich Dienste, Kategorien
 *      oder der Banner-Text ändern.
 *
 * WARUM DER INSTALLATIONSSCHLÜSSEL DAZUGEHÖRT (FAB-015, Befund II-1)
 *
 * Bis 0.15.3 war der Fingerabdruck allein der Konfigurationshash. Zwei frisch
 * installierte Instanzen haben aber identische Kategorien, keine Dienste und
 * die Standardtexte - und damit denselben Fingerabdruck. Teilen sich
 * a.example.de und b.example.de das Cookie, galt eine auf a erteilte
 * Einwilligung auf b als erteilt, obwohl der Besucher das Banner von b nie
 * gesehen hat. § 25 TDDDG verlangt die Einwilligung für DIESEN Dienst,
 * Art. 4 Nr. 11 DSGVO eine informierte Erklärung für DIESEN Verantwortlichen.
 *
 * WAS ER AUSDRÜCKLICH NICHT LEISTET
 *
 * Er macht das Cookie NICHT fälschungssicher. Der Fingerabdruck geht über
 * wp_localize_script() an jeden Besucher und steht im Quelltext jeder Seite;
 * wer ein Cookie fälschen will, liest ihn dort ab. Ein zusätzlicher Salt
 * änderte daran nichts - er steckte in demselben Wert, den der Fälscher
 * ohnehin sieht. Fälschungssicher wäre nur eine Signatur, die der SERVER
 * prüft; der Server liest das Cookie aber nie ($_COOKIE kommt im ganzen
 * Plugin nicht vor, das ist die Cache-Invariante). Diese beiden Anforderungen
 * schließen einander aus.
 *
 * Der Fingerabdruck ist deshalb ein Änderungsmelder, kein Ausweis. Er
 * verhindert die VERSEHENTLICHE Übernahme einer fremden Einwilligung, nicht
 * die absichtliche. Auf einer geteilten Domain mit einem bösartigen Nachbarn
 * bleibt die Einwilligung unzuverlässig; die Gegenmaßnahme dafür ist eine
 * Empfehlung an den Betreiber (readme.txt), keine Zeile Code.
 *
 * 16 Hexstellen sind 64 Bit; ein versehentliches Zusammentreffen ist damit
 * ausgeschlossen. Länger wäre nur ein längeres Cookie, und im Cookie zählt
 * jedes Byte - es geht bei jedem Seitenaufruf mit.
 *
 * ENTHÄLT NICHTS ÜBER DEN BESUCHER. Der Wert ist für jeden Besucher derselbe -
 * er beschreibt Installation und Konfiguration, nicht die Person
 * (Invariante 2).
 */
function dt_consent_config_fingerprint() {
	$configuration = dt_consent_config_hash(
		dt_consent_get_categories(),
		dt_consent_get_services(),
		// dt_consent_stored_texts() und NICHT dt_consent_get_texts(): Letztere
		// mischt die uebersetzten Vorgaben unter, und die haengen an der
		// Sprache der Seite. Der Fingerabdruck darf das nicht - siehe die
		// Begruendung bei dt_consent_config_hash(). Der Speicherweg uebergibt
		// aus demselben Grund die zu speichernden Werte, nicht die gemischten.
		dt_consent_stored_texts()
	);

	return substr(
		hash(
			'sha256',
			dt_consent_installation_key()
				. '|' . dt_consent_scope_generation()
				. '|' . $configuration
		),
		0,
		16
	);
}

/**
 * Der Einstellungsstand des Geltungsbereichs - eine Zahl, die nur steigt
 * (AK-186 bis AK-188).
 *
 * WOZU ER DA IST (FAB-017, Befund B-1)
 *
 * Ein Zustand, dessen Geltungsbereich nicht mehr passt, wird von
 * bereichPasst() abgewiesen - aber nicht entfernt. Entfernen dürfte er auch
 * nicht: Das Cookie liegt auf der übergeordneten Domain, und dort zu löschen
 * hieße, die Entscheidung des Nachbarn mitzulöschen (AK-165).
 *
 * Es blieb also liegen. Und wurde in dem Moment WIEDER GÜLTIG, in dem der
 * Betreiber die Cookie-Teilung erneut einschaltete - mitsamt seinem alten,
 * breiteren Umfang. Gemessen am 03.09.2026:
 *
 *     Teilung AN  : {"d":"example.de","cats":["necessary","statistics","marketing"]}
 *     Teilung AUS : null
 *     wieder AN   : {"d":"example.de","cats":["necessary","statistics","marketing"]}
 *
 * Der Besucher hatte in der Zwischenzeit widerrufen. Zwei Klicks im Backend
 * haben diesen Widerruf aufgehoben, ohne dass er es je erfahren hätte
 * (Art. 7 Abs. 3 DSGVO).
 *
 * WARUM EINE ZAHL, DIE NUR STEIGT
 *
 * Eine Einstellung kann zurückkehren; eine Zahl, die nur steigt, nicht. Damit
 * ist "derselbe Geltungsbereich wie vorher" nicht mehr dasselbe wie "derselbe
 * Fingerabdruck wie vorher". Genau das ist der Punkt.
 *
 * WAS DAS KOSTET, AUSDRÜCKLICH BENANNT
 *
 * Jedes Umschalten der Cookie-Teilung entwertet alle gespeicherten
 * Einwilligungen. Das tat es bis 0.17.0 bereits - unbeabsichtigt und ohne
 * Vermerk (Befund B-4). Hier geschieht es absichtlich und nachvollziehbar.
 * Deshalb steigt der Stand auch NUR, wenn sich der Wert wirklich ändert:
 * Wiederholtes Nachfragen trotz getroffener Entscheidung ist selbst ein
 * beanstandetes Muster (EDSA-Leitlinien 03/2022).
 */
function dt_consent_scope_generation() {
	return (int) get_option( 'dt_consent_scope_generation', 0 );
}

/**
 * Übernimmt eine neue Cookie-Domain und erhöht den Einstellungsstand, WENN
 * sie sich geändert hat (AK-186, AK-187).
 *
 * Die einzige Stelle, die 'dt_consent_cookie_domain' schreibt. Ohne diese
 * Bündelung müsste jeder Aufrufer daran denken, den Stand zu erhöhen - und
 * beim zweiten Mal hätte einer es vergessen.
 *
 * @param string $neu Die geprüfte neue Domain ('' für host-only).
 * @return bool true, wenn sich etwas geändert hat.
 */
function dt_consent_set_cookie_domain( $neu ) {
	// Umwandlung statt is_string()-Abfrage: Der Docblock sagt "string" zu, und
	// eine Abfrage auf etwas, das laut Zusage schon so ist, beanstandet
	// PHPStan zu Recht (function.alreadyNarrowedType). Die Umwandlung hält
	// trotzdem stand, falls doch einmal etwas anderes hereinkommt - trim(null)
	// ist seit PHP 8.1 abgekündigt.
	$neu = trim( (string) $neu );
	$alt = (string) get_option( 'dt_consent_cookie_domain', '' );

	if ( $alt === $neu ) {
		return false;
	}

	update_option( 'dt_consent_cookie_domain', $neu );
	update_option( 'dt_consent_scope_generation', dt_consent_scope_generation() + 1 );

	return true;
}

/**
 * Der Schlüssel, der diese Installation von jeder anderen unterscheidet
 * (AK-172 bis AK-175).
 *
 * ABGELEITET, NICHT GESPEICHERT - UND WARUM DAS EINE KORREKTUR IST
 *
 * Bis 0.16.0 stand hier ein gewürfelter Wert, der bei Bedarf mit add_option()
 * angelegt wurde. Der Kommentar behauptete dazu: "add_option() schlägt fehl,
 * wenn der Schlüssel schon dasteht". **Das ist falsch.** Aus dem
 * WordPress-Quelltext, wp-includes/option.php, Funktion add_option():
 *
 *     $result = $wpdb->query( $wpdb->prepare(
 *         "INSERT INTO `$wpdb->options` (`option_name`, `option_value`, `autoload`)
 *          VALUES (%s, %s, %s)
 *          ON DUPLICATE KEY UPDATE `option_name` = VALUES(`option_name`),
 *            `option_value` = VALUES(`option_value`), …" , … ) );
 *     …
 *     wp_cache_set( $option, $serialized_value, 'options' );
 *
 * Es war ein check-then-act: Beide gleichzeitigen Aufrufe sehen "fehlt", beide
 * schreiben, der zweite überschreibt - und das anschließende Lesen liefert
 * wegen wp_cache_set() jedem seinen EIGENEN Wert. Zwei gleichzeitige Besucher
 * bekamen damit verschiedene Fingerabdrücke ausgeliefert, was zugleich die
 * Cache-Invariante verletzt. War die Datenbank nicht schreibbar, bekam jeder
 * einzelne Seitenaufruf einen neuen Schlüssel, und keine Einwilligung hielt je.
 *
 * Ein abgeleiteter Wert hat diese Fehlerklasse nicht: kein Schreibvorgang,
 * kein Wettlauf, kein Verhalten bei nicht schreibbarer Datenbank.
 *
 * DREI ENTSCHEIDUNGEN IM AUFBAU
 *
 * 1. **Ohne Schema.** Der Wechsel von http auf https ist bei einer laufenden
 *    Website ein Routinevorgang und darf keine Einwilligung entwerten.
 * 2. **Mit Pfad und Blog-ID.** Der Pfad unterscheidet eine Multisite im
 *    Unterverzeichnis (example.de/shop gegen example.de/blog), die sich Host
 *    UND Cookies teilt. Die Blog-ID ist dabei redundant, kostet nichts und
 *    trägt den Fall, dass zwei Seiten dieselbe home_url melden.
 *    function_exists(), weil nicht zugesichert ist, dass die Funktion auf
 *    jeder Installation geladen ist - und geraten wird hier nichts mehr.
 * 3. **Der Preis, ausdrücklich benannt: Ein Domainumzug entwertet alle
 *    Einwilligungen.** Genau mit diesem Argument war der Hostname in FAB-011
 *    verworfen worden. Es wiegt anders, seit die Alternative bekannt ist: Der
 *    gespeicherte Zufallswert entwertete sie ebenfalls - nur zufällig,
 *    unvorhersehbar und lautlos. Eine vorhersehbare Entwertung bei einem
 *    bewussten Umzug ist das kleinere Übel.
 *
 * WAS DAMIT MITERLEDIGT IST
 *
 * Ein Klon der Datenbank (Staging, Umzug, Agenturkopie) trug den gespeicherten
 * Schlüssel mit und löste damit die Einwilligung des Originals ein - auf einer
 * Nachbar-Subdomain ohne Banner. Ein abgeleiteter Schlüssel hängt am Host; der
 * Klon hat einen anderen.
 */
function dt_consent_installation_key() {
	$url  = home_url( '/' );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$blog = function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 0;

	$abgeleitet = strtolower( trim( (string) $host ) )
		. '|' . rtrim( (string) $path, '/' )
		. '|' . $blog;

	/**
	 * Der Installationsschlüssel, aus dem der Fingerabdruck jedes Cookies
	 * entsteht.
	 *
	 * **Wann man ihn braucht:** wenn eine Installation ihre Adresse ändert,
	 * ohne dass sich für den Besucher etwas ändert - Umzug von der Staging-
	 * auf die Live-Domain, Wechsel von `www` auf die nackte Domain, oder ein
	 * Mehrsprachen-Plugin, das `home_url()` je Sprache filtert. Wer hier einen
	 * über den Umzug hinweg gleichbleibenden Wert zurückgibt, behält die
	 * erteilten Einwilligungen.
	 *
	 * **Was es kostet:** Diesen Wert zu ändern entwertet einmalig JEDE bereits
	 * erteilte Einwilligung - jeder Besucher wird beim nächsten Aufruf erneut
	 * gefragt. Das gilt in beide Richtungen und auch dann, wenn der neue Wert
	 * der bessere ist; deshalb gehört die Änderung an den Anfang eines Umzugs
	 * und nicht danach.
	 *
	 * KEINE VORGABE FÜR ALLE: Die Ableitung aus home_url() bleibt, was ohne
	 * Zutun gilt. Gemessen am 07.09.2026 gegen Polylang 3.6.5 mit zwei Sprachen
	 * im Unterverzeichnis - dort trägt home_url() das Sprachpräfix NICHT, der
	 * Schlüssel steht still, und es gibt nichts zu filtern
	 * (docker/messung-polylang-schluessel.sh). Für den seltenen Fall, in dem
	 * es anders liegt, gibt es diesen Filter, statt die Vorgabe für alle zu
	 * ändern und dafür bei jedem Kunden einmalig alle Einwilligungen zu
	 * entwerten.
	 *
	 * @since 0.32.0
	 *
	 * @param string $abgeleitet Der aus home_url() abgeleitete Schlüssel,
	 *                           Form "host|pfad|blog-id".
	 */
	$gefiltert = apply_filters( 'dt_consent_installation_key', $abgeleitet );

	/*
	 * KEIN STILLER RUECKFALL. Ein Filter, der nichts Brauchbares zurueckgibt,
	 * saehe sonst aus wie einer, der gar nicht haengt - und der Betreiber
	 * suchte den Fehler bei den Cookies. Ein leerer Schluessel waere dabei das
	 * Schlimmste: In einem Netzwerk faenden alle Unterseiten denselben
	 * Fingerabdruck vor und hielten die Einwilligung der jeweils anderen fuer
	 * ihre eigene.
	 *
	 * ENGLISCH UND OHNE __(): Die Meldung richtet sich an den, der den Filter
	 * geschrieben hat, und erscheint nur bei WP_DEBUG. Ein Katalogeintrag
	 * dafuer bekaeme kein Betreiber je zu sehen - und die Quell-Ebenen dieses
	 * Plugins sprechen Englisch (EU-10).
	 */
	if ( ! dt_consent_installation_key_is_usable( $gefiltert ) ) {
		_doing_it_wrong(
			'dt_consent_installation_key',
			'The dt_consent_installation_key filter must return a non-empty string. Falling back to the value derived from home_url().',
			'0.32.0'
		);
	}

	return dt_consent_clean_installation_key( $gefiltert, $abgeleitet );
}

/**
 * Prüft, was aus dem Filter zurückkommt.
 *
 * WARUM DAS IN EINER EIGENEN FUNKTION STEHT: damit es ohne das Filtersystem
 * prüfbar ist - dieselbe Aufteilung wie bei dt_consent_clean_howto_url(). Ein
 * Test, der einen Wert durch apply_filters() schleusen muss, prüft die
 * Testumgebung mit; daran ist in 0.28.0 schon einmal ein Fall gescheitert:
 * grün im Notbehelf, rot in der CI.
 *
 * @param mixed  $schluessel Rückgabewert des Filters, absichtlich ungetypt.
 * @param string $abgeleitet Der Wert, der ohne Filter gälte.
 * @return string Brauchbarer Schlüssel - notfalls der abgeleitete.
 */
function dt_consent_clean_installation_key( $schluessel, $abgeleitet ) {
	return dt_consent_installation_key_is_usable( $schluessel )
		? trim( (string) $schluessel )
		: $abgeleitet;
}

/**
 * Taugt dieser Wert als Installationsschlüssel?
 *
 * Ein eigenes Prädikat, weil zwei Stellen dieselbe Antwort brauchen: die
 * Bereinigung und die Warnung. Stünde die Bedingung zweimal da, wäre der Tag
 * absehbar, an dem die eine Stelle etwas durchlässt, das die andere anmahnt -
 * oder umgekehrt eine Warnung für einen Wert erscheint, der anstandslos
 * benutzt wird.
 *
 * Zahlen sind zugelassen: Wer den Schlüssel auf eine Kundennummer setzt, gibt
 * erfahrungsgemäss eine Zahl zurück, und das an einem Typvergleich scheitern
 * zu lassen wäre eine Spitzfindigkeit ohne Nutzen.
 *
 * @param mixed $wert Absichtlich ungetypt - hier kommt an, was ein Filter gibt.
 * @return bool
 */
function dt_consent_installation_key_is_usable( $wert ) {
	if ( ! is_string( $wert ) && ! is_int( $wert ) ) {
		return false;
	}

	return '' !== trim( (string) $wert );
}

/**
 * Bringt eine Adresse auf die Schreibweise, die der Browser sieht (AK-156).
 *
 * Browser behandeln den Backslash in einer URL wie einen Schrägstrich
 * (WHATWG-URL-Standard). PHPs `parse_url()` tut das nicht — und aus dieser
 * Uneinigkeit entstehen Umgehungen. Gemessen am 30.08.2026, beide Seiten:
 *
 *   https://youtube.com\@evil.com/    PHP: evil.com   Browser: youtube.com
 *   https:/\www.youtube.com/embed/x   PHP: (nichts)   Browser: www.youtube.com
 *   https://evil.com\.youtube.com/    PHP: evil.com\.youtube.com
 *
 * Die ersten beiden sind Blocking-Umgehungen: Das Plugin sah einen anderen
 * Host als der Browser und ließ das iframe stehen. Die dritte ist eine
 * Falschzuschreibung — der Platzhalter nennt einen Anbieter, der nicht
 * stimmt, und dieser Name geht über das Nachweisarchiv in ein Dokument für
 * die Aufsichtsbehörde.
 *
 * Nach der Ersetzung stimmen alle drei mit dem Browser überein.
 */
function dt_consent_normalize_url( $url ) {
	return str_replace( '\\', '/', (string) $url );
}

/**
 * Der Hostname, unter dem diese Installation läuft.
 */
function dt_consent_current_host() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );

	return is_string( $host ) ? strtolower( $host ) : '';
}

/**
 * Die Domain, auf die das Consent-Cookie gesetzt wird - oder '' für host-only.
 *
 * NICHT BERECHNET, SONDERN ERFRAGT (FAB-011 Abschnitt 2.1)
 *
 * Die naheliegende Lösung - aus "shop.example.co.uk" die übergeordnete Domain
 * ableiten - ist nicht sicher zu haben: Die letzten zwei Bestandteile sind
 * "co.uk", und darauf lässt kein Browser ein Cookie zu. Es würde dann GAR
 * KEINES gesetzt, und die Einwilligung würde nie gespeichert. Ohne die Public
 * Suffix List gibt es dafür keine verlässliche Regel.
 *
 * Deshalb wird nichts geraten, sondern die Auskunft übernommen, die schon
 * vorliegt:
 *
 *   1. Was der Betreiber ausdrücklich eingetragen hat, gilt.
 *   2. Sonst COOKIE_DOMAIN - dieselbe Entscheidung, die WordPress für seine
 *      eigenen Anmelde-Cookies trifft. Bei einer Subdomain-Multisite setzt
 *      WordPress sie in ms-default-constants.php selbst.
 *   3. Sonst host-only, wie bisher.
 *
 * ACHTUNG, EINE FALLE: COOKIE_DOMAIN ist auf JEDER WordPress-Installation
 * definiert - seit 6.6 als leere Zeichenkette, davor als false. Ein
 * defined()-Test wäre immer wahr und hätte eine leere Domain gesetzt; damit
 * wäre gar kein Cookie mehr geschrieben worden. Geprüft wird der INHALT.
 */
function dt_consent_cookie_domain() {
	return dt_consent_resolve_cookie_domain(
		get_option( 'dt_consent_cookie_domain', '' ),
		dt_consent_wordpress_cookie_domain()
	);
}

/**
 * Der Wert von COOKIE_DOMAIN, oder null wenn die Konstante fehlt.
 *
 * Die einzige Stelle im Plugin, die diese Konstante anfasst. Sonst müsste
 * jeder Aufrufer die Fallunterscheidung wiederholen - und beim zweiten Mal
 * hätte einer sie verkürzt.
 */
function dt_consent_wordpress_cookie_domain() {
	if ( ! defined( 'COOKIE_DOMAIN' ) ) {
		return null;
	}

	return COOKIE_DOMAIN;
}

/**
 * Die Entscheidung aus dem vorigen Absatz, als reine Funktion.
 *
 * Getrennt, weil COOKIE_DOMAIN eine Konstante ist: In einem Test lässt sie
 * sich nicht ein zweites Mal mit einem anderen Wert belegen. Ohne diese
 * Trennung wäre genau der Fall unprüfbar, der am gefährlichsten ist - die
 * leere Zeichenkette, die WordPress auf jeder Einzelinstallation setzt.
 *
 * @param mixed $eigene   Die Einstellung des Betreibers.
 * @param mixed $von_wp   COOKIE_DOMAIN, oder null wenn undefiniert.
 */
function dt_consent_resolve_cookie_domain( $eigene, $von_wp ) {
	$eigene = is_string( $eigene ) ? trim( $eigene ) : '';

	if ( '' !== $eigene ) {
		return $eigene;
	}

	// is_string() ist hier die tragende Prüfung: Vor WordPress 6.6 ist
	// COOKIE_DOMAIN auf Einzelinstallationen false, seither eine leere
	// Zeichenkette. Beides bedeutet "keine Domain".
	if ( is_string( $von_wp ) && '' !== trim( $von_wp ) ) {
		return trim( $von_wp );
	}

	return '';
}

/**
 * Prüft eine vom Betreiber eingetragene Cookie-Domain (AK-131).
 *
 * Zurück kommt die bereinigte Domain oder null, wenn sie nicht zum eigenen
 * Host passt. Eine fremde Domain würde der Browser ohnehin ablehnen - dann
 * stünde im Backend aber eine Einstellung, die nichts tut, und der Betreiber
 * hielte die Einwilligung für geteilt, obwohl sie es nicht ist. Eine
 * Einstellung, die stillschweigend wirkungslos ist, ist schlimmer als keine.
 */
function dt_consent_sanitize_cookie_domain( $domain, $host ) {
	$domain = strtolower( trim( (string) $domain ) );
	$host   = strtolower( trim( (string) $host ) );

	if ( '' === $domain ) {
		return '';
	}

	$nackt = ltrim( $domain, '.' );

	if ( '' === $nackt || false !== strpos( $nackt, '/' ) || false === strpos( $nackt, '.' ) ) {
		return null;
	}

	if ( $host === $nackt ) {
		return $nackt;
	}

	if ( strlen( $host ) > strlen( $nackt ) && substr( $host, - ( strlen( $nackt ) + 1 ) ) === '.' . $nackt ) {
		return $nackt;
	}

	return null;
}

/**
 * Der Vorschlagswert im Formular - ein Vorschlag, keine Festlegung.
 *
 * Regel: einen Bestandteil vorne abschneiden, aber nie unter zwei
 * Bestandteile fallen. Aus "www.example.de" und "shop.example.de" wird
 * "example.de", aus "shop.example.co.uk" wird "example.co.uk".
 *
 * Diese Regel kann danebengreifen - bei "shop.co.uk" schlüge sie "co.uk" vor,
 * was der Browser ablehnt. Genau dafür gibt es die Selbstprüfung im Frontend
 * (AK-132): Findet sich das Cookie nach dem Schreiben nicht wieder, wird
 * host-only nachgeschrieben. Ein falscher Vorschlag kostet damit die geteilte
 * Einwilligung, aber nie die Einwilligung selbst.
 */
function dt_consent_suggested_cookie_domain( $host ) {
	$host  = strtolower( trim( (string) $host ) );
	$teile = explode( '.', $host );

	if ( count( $teile ) <= 2 ) {
		return $host;
	}

	array_shift( $teile );

	return implode( '.', $teile );
}

/**
 * Fingerabdruck über alles, was die Einwilligung inhaltlich prägt.
 *
 * Bewusst NICHT einbezogen sind rein gestalterische Felder - eine geänderte
 * Überschrift oder eine nachgetragene Impressums-URL macht eine erteilte
 * Einwilligung nicht gegenstandslos. Einbezogen ist alles, was den UMFANG
 * der Einwilligung verändert: welche Kategorien es gibt, welche davon
 * abwählbar sind, welche Dienste dazugehören - und ein Einwilligungstext,
 * den der Betreiber SELBST gesetzt hat.
 *
 * DIE GRENZE IST SEIT 0.29.0 SCHÄRFER GEZOGEN, UND ZWAR AUS EINEM GRUND, DER
 * FAST EIN FEHLER GEWORDEN WÄRE (EU-7)
 *
 * Bis 0.28.0 gingen die Beschriftungen und Beschreibungen der Kategorien mit
 * in den Hash, ebenso der Vorgabetext des Banners. Beides ist seit 0.29.0
 * übersetzbar - und damit hätte JEDE SPRACHE EINEN ANDEREN FINGERABDRUCK
 * ergeben. Ein Besucher, der auf der deutschen Seite eingewilligt hat, wäre
 * auf der französischen erneut gefragt worden, und beim Zurückwechseln wieder.
 * Die Übersetzung hätte die Einwilligung entwertet, für die sie gedacht war.
 *
 * Gehasht wird deshalb nur, was von der Sprache unabhängig ist:
 *
 * - Kategorien: NUR slug und required. Das ist der Umfang. Wie die Kategorie
 *   heißt, ist Darstellung; DASS es sie gibt und ob sie abwählbar ist, nicht.
 * - Dienste: unverändert vollständig. Sie stammen vom Betreiber und werden
 *   nicht übersetzt.
 * - Bannertext: nur, wenn er GESPEICHERT ist. Wenn das Plugin seine eigene
 *   Vorgabe in einer anderen Sprache ausliefert, hat sich am Umfang der
 *   Einwilligung nichts geändert. Schreibt der Betreiber einen eigenen Text,
 *   sehr wohl.
 *
 * DER PREIS, AUSDRÜCKLICH BENANNT: Diese Änderung verändert den Hash einmalig
 * und entwertet damit alle bis 0.29.0 erteilten Einwilligungen. Das ist bei
 * einem noch nicht ausgelieferten Plugin verschmerzbar und wäre es nach der
 * Auslieferung nicht mehr - dieselbe Lektion wie bei der Hash-Korrektur in
 * 0.23.0. Jede Änderung an dieser Funktion kostet eine Runde Einwilligungen.
 *
 * @param array $categories Kategorien, wie sie in Kraft sind.
 * @param array $services   Dienste, wie sie in Kraft sind.
 * @param array $texts      NUR die GESPEICHERTEN Texte, nicht die Vorgaben.
 */
function dt_consent_config_hash( $categories, $services, $texts ) {
	$umfang = array();

	foreach ( (array) $categories as $category ) {
		if ( ! is_array( $category ) || ! isset( $category['slug'] ) ) {
			continue;
		}

		$umfang[] = array(
			'slug'     => (string) $category['slug'],
			'required' => ! empty( $category['required'] ),
		);
	}

	/*
	 * FELDER, DIE NICHTS MIT DEM UMFANG DER EINWILLIGUNG ZU TUN HABEN, GEHEN
	 * VORHER HERAUS.
	 *
	 * Siehe dt_consent_nicht_umfangsfelder(). Die Regel darunter lautet "ein
	 * gefuelltes Feld aendert den Hash, denn es aendert, was blockiert wird" -
	 * fuer ein Feld, das NICHT aendert, was blockiert wird, waere sie falsch.
	 *
	 * Ein fehlendes Feld herauszuwerfen ist folgenlos: Bestehende
	 * Konfigurationen behalten ihren Hash.
	 */
	$ohne_vermerke = array();

	foreach ( (array) $services as $service ) {
		if ( is_array( $service ) ) {
			foreach ( dt_consent_nicht_umfangsfelder() as $feld ) {
				unset( $service[ $feld ] );
			}
		}

		$ohne_vermerke[] = $service;
	}

	$relevant = array(
		'categories' => dt_consent_hash_relevant( $umfang ),
		'services'   => dt_consent_hash_relevant( $ohne_vermerke ),
		'body'       => isset( $texts['body'] ) ? (string) $texts['body'] : '',
	);

	return hash( 'sha256', wp_json_encode( $relevant ) );
}

/**
 * Dienstfelder, die den Umfang der Einwilligung NICHT berühren.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM ES DIESE LISTE GIBT
 *
 * Der Fingerabdruck beantwortet eine einzige Frage: Ist das, worin der
 * Besucher eingewilligt hat, noch dasselbe? Jedes Feld, das darin eingeht,
 * entwertet beim Ändern sämtliche erteilten Einwilligungen - und das ist
 * richtig für alles, was ändert, WAS geladen und WAS erklärt wird.
 *
 * `sets_no_cookies` tut beides nicht. Es ist ein Vermerk des Betreibers über
 * einen Dienst, der ohnehin keine Cookienamen trägt; am Banner, an der
 * Cookie-Erklärung und an dem, was blockiert wird, ändert das Häkchen nichts.
 * Stünde es im Hash, kostete ein Häkchen jede Einwilligung auf der Website -
 * und genau dieses Nachfragen ohne Anlass beanstanden die EDSA-Leitlinien
 * 03/2022.
 *
 * WER HIER ETWAS EINTRÄGT, muss zeigen können, dass der Besucher davon nichts
 * sieht. Im Zweifel gehört ein Feld NICHT in diese Liste: Ein Hash, der zu oft
 * wechselt, nervt; einer, der zu selten wechselt, täuscht.
 *
 * @return array<int, string>
 */
function dt_consent_nicht_umfangsfelder() {
	return array( 'sets_no_cookies' );
}

/**
 * Wirft aus einer Konfiguration alles heraus, was leer ist — rekursiv.
 *
 * WOZU DAS DA IST, UND ES IST WICHTIGER, ALS ES AUSSIEHT
 *
 * Der Konfigurationshash geht über die Dienste, und aus ihm entsteht der
 * Fingerabdruck im Cookie jedes Besuchers. **Ein neues Dienstfeld hätte damit
 * sämtliche erteilten Einwilligungen entwertet**, sobald der Betreiber nach
 * dem Update zum ersten Mal auf „Speichern" drückt: Die gespeicherten Dienste
 * bekämen den neuen Schlüssel mit leerem Wert, der Hash wäre ein anderer, und
 * jeder Besucher sähe das Banner erneut — für ein Feld, das niemand ausgefüllt
 * hat.
 *
 * Genau dieses Nachfrage-Muster beanstanden die EDSA-Leitlinien 03/2022, und
 * das Projekt hatte den Fehler schon einmal (`test_a_service_id_survives_
 * saving_the_settings_form`). Aufgefallen ist es dieses Mal, weil derselbe
 * Test beim Einbau von `script_hosts` rot wurde.
 *
 * Ein leerer Wert und ein fehlender Schlüssel bedeuten dasselbe — „dieser
 * Dienst hat davon nichts". Sie dürfen deshalb nicht zu verschiedenen Hashes
 * führen. Ein GEFÜLLTES Feld ändert den Hash weiterhin, und das ist richtig:
 * Es ändert, was blockiert wird.
 *
 * @param mixed $wert Konfigurationsteil.
 * @return mixed Ohne leere Einträge.
 */
function dt_consent_hash_relevant( $wert ) {
	if ( ! is_array( $wert ) ) {
		return $wert;
	}

	$sauber = array();

	foreach ( $wert as $schluessel => $eintrag ) {
		$eintrag = dt_consent_hash_relevant( $eintrag );

		// false, '', 0 und array() bedeuten hier alle "nicht gesetzt".
		// Ein Dienst ohne Cookies und einer mit leerer Cookieliste sind
		// derselbe Dienst.
		if ( '' === $eintrag || false === $eintrag || array() === $eintrag || null === $eintrag ) {
			continue;
		}

		$sauber[ $schluessel ] = $eintrag;
	}

	return $sauber;
}

/**
 * Speichert die Konfiguration und zählt die Version hoch, WENN sich der
 * Fingerabdruck geändert hat.
 *
 * Die Bedingung ist wichtig: Würde jeder Klick auf "Speichern" die Version
 * erhöhen, müssten alle Besucher erneut einwilligen, nur weil jemand im
 * Admin ein Formular abgeschickt hat, ohne etwas zu ändern. Wiederholtes
 * Nachfragen trotz getroffener Entscheidung ist selbst ein beanstandetes
 * Muster (EDSA-Leitlinien 03/2022 zu irreführenden Gestaltungsmustern).
 *
 * @param array  $categories Kategorien.
 * @param array  $services   Dienste.
 * @param array  $texts      Texte.
 * @param string $reason     Anlass, wird im Archiv vermerkt.
 * @return bool true, wenn die Version erhöht wurde (Consent invalidiert).
 */
function dt_consent_save_configuration( $categories, $services, $texts, $reason = '' ) {
	$old_hash = get_option( 'dt_consent_config_hash', '' );
	$new_hash = dt_consent_config_hash( $categories, $services, $texts );

	/*
	 * GEHASHT WIRD DIE WIRKSAME LISTE, GESPEICHERT NUR DIE EIGENE (EU-8).
	 *
	 * $new_hash oben entsteht aus $categories, also aus der Liste, die
	 * tatsächlich gilt - dieselbe, die dt_consent_config_fingerprint() über
	 * dt_consent_get_categories() sieht. Würde stattdessen die gespeicherte
	 * (bei Vorgaben: leere) Liste gehasht, sagten Speicherweg und
	 * Fingerabdruck Verschiedenes, und das Speichern hielte sich für
	 * folgenlos, während beim Besucher das Banner erneut erscheint. Genau
	 * dieser Widerspruch ist bei der ersten EU-8-Messung entstanden.
	 *
	 * Abgelegt wird dagegen nur, was von der Vorgabe abweicht - sonst frieren
	 * die übersetzten Beschriftungen ein.
	 */
	update_option( 'dt_consent_categories', dt_consent_own_categories( $categories ) );
	update_option( 'dt_consent_services', $services );
	update_option( 'dt_consent_texts', $texts );

	if ( $old_hash === $new_hash ) {
		return false;
	}

	update_option( 'dt_consent_config_hash', $new_hash );
	update_option( 'dt_consent_config_version', dt_consent_get_config_version() + 1 );
	dt_consent_archive_current_configuration( $reason );

	return true;
}

/**
 * Kategorie-Slug zu einem per wp_enqueue_script() registrierten Handle, oder
 * null, wenn kein Dienst dieses Handle beansprucht.
 *
 * null bedeutet ausdrücklich "unbekannt, nicht anfassen" - nicht "blockieren".
 * Ein Plugin, das alle ihm unbekannten Skripte blockiert, macht die Website
 * kaputt; ein Plugin, das nur benannte Dienste blockiert, ist ehrlich in
 * seiner Reichweite. Die daraus folgende Lücke ist in readme.txt und im
 * Abnahmebericht benannt.
 */
function dt_consent_category_for_handle( $handle ) {
	foreach ( dt_consent_get_services() as $service ) {
		if ( empty( $service['script_handles'] ) || ! is_array( $service['script_handles'] ) ) {
			continue;
		}

		if ( in_array( $handle, $service['script_handles'], true ) ) {
			return isset( $service['category'] ) ? $service['category'] : null;
		}
	}

	return null;
}

/**
 * Kategorie-Slug zu einem iframe-Host, oder null.
 *
 * Der Vergleich prüft zusätzlich auf Subdomains ("youtube.com" trifft auch
 * "www.youtube.com"), aber nur an einer Punktgrenze - "boesesyoutube.com"
 * trifft damit NICHT, was bei einem naiven strpos() der Fall wäre.
 */
function dt_consent_category_for_iframe_host( $host ) {
	$host = dt_consent_normalize_host( $host );

	foreach ( dt_consent_get_services() as $service ) {
		if ( empty( $service['iframe_hosts'] ) || ! is_array( $service['iframe_hosts'] ) ) {
			continue;
		}

		foreach ( $service['iframe_hosts'] as $candidate ) {
			if ( dt_consent_host_matches( $host, $candidate ) ) {
				return isset( $service['category'] ) ? $service['category'] : null;
			}
		}
	}

	return null;
}

/**
 * Trifft ein Hostname einen Eintrag aus der Registry?
 *
 * Herausgelöst aus dt_consent_category_for_iframe_host(), damit die
 * Erkennung (includes/detection.php) DIESELBE Vergleichslogik benutzt und
 * nicht eine zweite, die irgendwann abweicht. Die Sicherheitsprüfung zu
 * FAB-001 hat genau an dieser Stelle zwei Umgehungen gefunden; eine zweite
 * Kopie davon wäre die naheliegendste Art, sie wieder einzubauen.
 *
 * Der Vergleich schließt Subdomains ein ("youtube.com" trifft auch
 * "www.youtube.com"), aber nur an einer Punktgrenze - "boesesyoutube.com"
 * trifft damit NICHT.
 */
function dt_consent_host_matches( $host, $candidate ) {
	$host      = dt_consent_normalize_host( $host );
	$candidate = dt_consent_normalize_host( $candidate );

	if ( '' === $host || '' === $candidate ) {
		return false;
	}

	return $host === $candidate || dt_consent_str_ends_with( $host, '.' . $candidate );
}

/**
 * Bringt einen Hostnamen in eine vergleichbare Form.
 *
 * Nachgereicht nach einer Sicherheitsprüfung. Der Vergleich davor verglich
 * kleingeschriebene Zeichenketten - was zwei Umgehungen offen ließ:
 *
 * Der ABSCHLIESSENDE PUNKT. "youtube.com." ist die vollqualifizierte
 * Schreibweise desselben Hosts; Browser laden darüber denselben Inhalt.
 * wp_parse_url() gibt den Punkt mit zurück, und damit traf weder der direkte
 * Vergleich noch die Endprüfung auf ".youtube.com". Wer ein iframe so
 * einbettet, umging die Blockierung vollständig.
 *
 * INTERNATIONALE DOMAINNAMEN. "münchen.de" und "xn--mnchen-3ya.de" bezeichnen
 * denselben Host. Steht in der Registry die eine Form und im Markup die
 * andere, greift der Vergleich nicht. idn_to_ascii() ist Teil der
 * intl-Erweiterung, die nicht überall installiert ist - deshalb die Prüfung
 * auf Verfügbarkeit statt einer harten Abhängigkeit.
 *
 * Beide Fälle sind für sich genommen unscheinbar. Zusammen zeigen sie, warum
 * ein Vergleich von Hostnamen nie auf rohen Zeichenketten arbeiten sollte.
 */
function dt_consent_normalize_host( $host ) {
	$host = strtolower( trim( (string) $host ) );

	/*
	 * DRITTER FALL DERSELBEN KLASSE, gefunden am 30.08.2026 von einer
	 * unabhängigen Prüfung (FAB-012, Befund A).
	 *
	 * Bis dahin stand hier nur rtrim( $host, '.' ) - also allein der
	 * NACHGESTELLTE Punkt. Ein Betreiber, der ".youtube.com" eintrug (die
	 * übliche Schreibweise für "samt Subdomains", die dieses Plugin in
	 * deleteCookie() selbst verwendet), bekam gar kein Blocking: Weder
	 * "www.youtube.com" === ".youtube.com" noch das Suffix "..youtube.com"
	 * trifft je zu. Das iframe lud, die IP des Besuchers ging an den
	 * Anbieter, und das Backend meldete trotzdem "blockt etwas".
	 *
	 * Deshalb wird eine Eingabe jetzt auf ihren Host zurückgeführt, egal wie
	 * sie geschrieben ist. Die Richtung ist mit Bedacht gewählt: Sie erzeugt
	 * MEHR Treffer, also mehr Blocking. Bei einem Consent-Plugin ist das die
	 * einzige Seite, auf die ein Fehler fallen darf.
	 */

	// 1. Schema: "https://" - und die schemalose Schreibweise "//host", die in
	//    Einbettungscodes verbreitet ist. Das Schema ist deshalb optional.
	$host = (string) preg_replace( '#^(?:[a-z][a-z0-9+.\-]*:)?//#', '', $host );

	/*
	 * 1b. FUEHRENDER STERN - "*.youtube.com" (A-05, FAB-025).
	 *
	 * Von mir am 04.09.2026 nachgemessen:
	 *
	 *   *.youtube.com   www.youtube.com  ->  NICHT BLOCKIERT
	 *   .youtube.com    www.youtube.com  ->  blockiert   (Gegenprobe)
	 *   youtube.com     www.youtube.com  ->  blockiert   (Gegenprobe)
	 *
	 * Ausgerechnet die Schreibweise, die ein Betreiber fuer "samt
	 * Subdomains" am ehesten waehlt, blockierte gar nichts. Weder
	 * "www.youtube.com" === "*.youtube.com" noch das Suffix
	 * ".*.youtube.com" trifft je zu - genau derselbe Fehler wie beim
	 * fuehrenden Punkt, den FAB-012 behoben hat, nur mit einem anderen
	 * Zeichen. Der Eintrag stand im Backend, das Blocking meldete "blockt
	 * etwas", und das iframe lud.
	 *
	 * Der Stern wird deshalb abgeraeumt: Aus "*.youtube.com" wird
	 * "youtube.com", und die Suffixregel in dt_consent_host_matches() deckt
	 * die Subdomains ohnehin ab. Die Schreibweise bedeutet damit genau das,
	 * was der Betreiber meint.
	 *
	 * EIN EINZELNER STERN BLEIBT WIRKUNGSLOS. "*" schrumpft auf den
	 * Leerstring, und dt_consent_host_matches() weist einen leeren
	 * Kandidaten ab. Das ist Absicht: "blockiere alles" waere keine
	 * Kurzschreibweise, sondern eine Fussangel - sie legte die Website lahm.
	 * dt_consent_service_defects() meldet den Dienst dann als einen, der
	 * nichts aufhaelt.
	 */
	$host = (string) preg_replace( '#^\*+\.?#', '', $host );

	/*
	 * 2. Pfad, Abfrage und Fragment - UND ZWAR VOR DEN ANMELDEDATEN.
	 *
	 * Diese Reihenfolge ist der Kern der Korrektur vom 30.08.2026 (FAB-013).
	 * Umgekehrt herum - erst das "@" suchen, dann den Pfad abschneiden - las
	 * die Funktion ein "@" im Pfad oder in der Abfrage als Ende von
	 * Anmeldedaten. Gemessen wurde damals:
	 *
	 *   "…/maps/@52.5,13.4,15z"  => Host "52.5,13.4,15z"  -> blockte NICHT
	 *   "…?a=b@com"              => Host "com"            -> traf JEDES .com
	 *
	 * Der zweite Fall ist der schlimmere: Ein Kandidat, der auf eine nackte
	 * Top-Level-Domain zusammenschrumpft, trifft über den Suffixvergleich
	 * alles - auch im Sammler und im Prüfbericht, deren Anbieternamen ins
	 * Nachweisarchiv gehen.
	 */
	$host = (string) preg_replace( '#[/?\#].*$#', '', $host );

	// 3. Anmeldedaten vor dem Host: "benutzer:kennwort@". Das LETZTE "@"
	//    trennt, nicht das erste - "a@b@host" endet auf dem Host.
	$at = strrpos( $host, '@' );

	if ( false !== $at ) {
		$host = substr( $host, $at + 1 );
	}

	// 4. Port.
	$host = (string) preg_replace( '#:\d+$#', '', $host );

	/*
	 * 4b. Die Unicode-Punkte, und zwar OHNE ext/intl (V-2, 06.09.2026).
	 *
	 * Unicode kennt drei Zeichen, die ein Browser als Punkt liest: U+3002
	 * (ideografisch), U+FF0E (vollbreit), U+FF61 (halbbreit). UTS46 bildet
	 * sie auf "." ab - aber das tat bisher nur idn_to_ascii() weiter unten,
	 * und die Funktion gibt es nur mit ext/intl.
	 *
	 * GEMESSEN AM 06.09.2026, derselbe Aufruf in zwei Bildern
	 * (tools/messung-intl.php):
	 *
	 *   Host                    mit intl   ohne intl
	 *   www.youtube.com。        Treffer    KEIN Treffer
	 *   www.youtube.com．        Treffer    KEIN Treffer
	 *   www.youtube.com｡        Treffer    KEIN Treffer
	 *
	 * dt_consent_host_matches() haengt an dieser Funktion, und
	 * frontend/blocking.php:343 haengt an dt_consent_host_matches(). Ohne die
	 * Erweiterung lief also durch, was mit ihr aufgehalten wurde - ein
	 * iframe auf "www.youtube.com。" laedt der Browser klaglos.
	 *
	 * Die Ersetzung steht VOR dem ersten Trim, damit der Punkt am Ende schon
	 * im ersten Durchgang faellt, und sie gilt fuer den ganzen Host und nicht
	 * nur fuer das Ende: "www。youtube。com" ist fuer den Browser derselbe
	 * Name. Mit ext/intl aendert sie nichts - idn_to_ascii() bildet dieselben
	 * drei Zeichen genauso ab.
	 *
	 * WAS SIE NICHT LEISTET: Sie ersetzt idn_to_ascii() nicht. Ein Name mit
	 * Umlaut braucht Punycode, und ein selbst geschriebener Kodierer waere
	 * leichter falsch gebaut als geprueft. Dafuer sagt das Plugin jetzt
	 * ausdruecklich Bescheid - siehe dt_consent_service_needs_idn().
	 */
	$host = str_replace( array( "\u{3002}", "\u{FF0E}", "\u{FF61}" ), '.', $host );

	// 5. Punkte an beiden Enden - erster Durchgang, für ASCII.
	$host = trim( $host, '.' );

	if ( '' === $host ) {
		return '';
	}

	// Nur umwandeln, wenn tatsächlich Nicht-ASCII enthalten ist - der Aufruf
	// ist nicht kostenlos, und für den Regelfall wäre er reine Last.
	if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x20-\x7E]/', $host ) ) {
		$ascii = idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );

		if ( false !== $ascii && '' !== $ascii ) {
			$host = strtolower( $ascii );
		}
	}

	/*
	 * 6. Punkte an beiden Enden - ZWEITER Durchgang, NACH der Umwandlung.
	 *
	 * Der Grund ist gemessen (FAB-013): Unicode kennt mehrere Zeichen, die
	 * als Punkt gelesen werden - U+3002, U+FF0E, U+FF61. idn_to_ascii()
	 * bildet sie auf "." ab, aber erst hier. Lief der Trim nur vorher, blieb
	 * der Punkt stehen:
	 *
	 *   "www.youtube.com。"  =>  "www.youtube.com."  ->  traf NIE
	 *
	 * Ein solches iframe laedt der Browser klaglos. Die dokumentierte
	 * Absicherung gegen den abschliessenden Punkt griff also nur fuer ASCII -
	 * und genau diese Luecke sollte sie schliessen.
	 *
	 * Der erste Durchgang bleibt trotzdem stehen: Er raeumt den haeufigen
	 * ASCII-Fall ab, bevor ueberhaupt geprueft wird, ob etwas uebrig ist.
	 */
	$host = trim( $host, '.' );

	return $host;
}

/**
 * Eine Skript-Kennung aus einer Eingabe - behalten oder verwerfen, nie aendern.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * HIER STAND sanitize_key(), UND DAS WAR EIN BEFUND DER MODELLDURCHSICHT
 *
 * Am 02.11.2026 habe ich die Zeilenlisten der Dienste gesaeubert und fuer die
 * Skript-Kennungen `sanitize_key` genommen. Das Pruefmodell hat es gemeldet,
 * und die Messung hat es bestaetigt:
 *
 *     swiper.min   ->  swipermin
 *     Foo.js       ->  foojs
 *
 * `sanitize_key` macht klein und wirft alles weg, was nicht
 * `[a-z0-9_-]` ist. Der Abgleich in `dt_consent_category_for_handle()` ist
 * aber EXAKT und unterscheidet Gross- und Kleinschreibung. Eine so veraenderte
 * Kennung trifft nie mehr.
 *
 * WAS DAS BEIM BETREIBER BEDEUTET: Das Skript laedt ohne Einwilligung, und das
 * Backend meldet weiter "blockt etwas". Und es passiert bei JEDEM Speichern -
 * auch bei einem, das etwas voellig anderes aendert -, weil
 * `dt_consent_sanitize_service()` immer alle Dienste durchlaeuft. Eine
 * funktionierende Konfiguration waere also nachtraeglich zerstoert worden,
 * still, in der fuer ein Einwilligungswerkzeug falschen Richtung.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DESHALB WIRD HIER NICHTS UMGEFORMT
 *
 * Saeubern heisst bei einer Kennung nicht "zurechtbiegen", sondern
 * "annehmen oder ablehnen". Was aus erlaubten Zeichen besteht, bleibt
 * UNVERAENDERT; alles andere faellt weg. Eine Kennung mit einem Leerzeichen
 * oder Markup darin hat ohnehin nie getroffen - es geht also nichts verloren,
 * was vorher gewirkt hat.
 *
 * Dasselbe Muster wie bei den Hosts darunter und beim Sammler in
 * collector.php: Muster pruefen, sonst verwerfen.
 *
 * ERLAUBT SIND die Zeichen, die WordPress-Kennungen in der Praxis tragen -
 * Buchstaben in beiden Schreibweisen, Ziffern, Punkt, Unterstrich,
 * Bindestrich, Doppelpunkt. Namen wie `swiper.min`, `jquery-migrate` und
 * `wc-cart-fragments` kommen damit unveraendert durch.
 *
 * @param string $eingabe Was der Betreiber eingetragen hat.
 * @return string Die Kennung unveraendert, oder der Leerstring.
 */
function dt_consent_sanitize_handle_input( $eingabe ) {
	$kennung = trim( (string) $eingabe );

	if ( '' === $kennung || 1 !== preg_match( '/^[A-Za-z0-9._:-]+$/', $kennung ) ) {
		return '';
	}

	return $kennung;
}

/**
 * Ein Host aus einer Eingabe - normalisiert UND auf erlaubte Zeichen begrenzt.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM ES DIESE FUNKTION GIBT, OBWOHL ES dt_consent_normalize_host() SCHON GAB
 *
 * Am 02.11.2026 habe ich die Zeilenlisten der Dienste mit
 * dt_consent_normalize_host() gesaeubert und das fuer erledigt gehalten.
 * Gemessen im Zwilling, mit genau der Eingabe, die ein Pruefer probieren
 * wuerde:
 *
 *     Eingabe       <b>x</b>.test
 *     gespeichert   <b>x<
 *
 * Normalisieren ist NICHT saeubern - derselbe Fehler, den das Pruefteam am
 * selben Tag an dt_consent_normalize_page_key() beanstandet hat, und ich habe
 * ihn beim Beheben noch einmal gemacht. Die Normalisierung fuehrt eine
 * Schreibweise auf den Host zurueck; sie fragt nicht, ob das Ergebnis ein Host
 * sein KANN.
 *
 * Deshalb hier beides, und in dieser Reihenfolge.
 *
 * DAS MUSTER IST NICHT NEU. includes/collector.php wendet es an zwei Stellen
 * an - auf Hosts aus dem Browser und auf Cookiedomains. Dort steht es inline
 * in Schleifen mit eigener Weiterlauf-Logik und ist nicht ohne Umbau
 * herauszuloesen. Es ist damit an drei Stellen dieselbe Regel, und das ist
 * benannt und nicht versteckt: Wer sie aendert, aendert sie dreimal.
 *
 * @param string $eingabe Was der Betreiber eingetragen hat.
 * @return string Der Host, oder der Leerstring, wenn es keiner sein kann.
 */
function dt_consent_sanitize_host_input( $eingabe ) {
	$host = dt_consent_normalize_host( $eingabe );

	if ( '' === $host ) {
		return '';
	}

	/*
	 * ABGEWIESEN WIRD, WAS KEIN HOST SEIN KANN - NICHT, WAS UNGEWOHNT
	 * AUSSIEHT.
	 *
	 * Der erste Anlauf verlangte `^[a-z0-9.-]+$`, dasselbe Muster, das der
	 * Sammler auf Hosts AUS DEM BROWSER anwendet. Die Modelldurchsicht zu
	 * 1.1.4 hat gemeldet, dass das hier zu streng ist, und die Messung hat
	 * gezeigt, wie teuer:
	 *
	 *     my_cdn.example.com   -> Zeile still weg
	 *     muenchen mit Umlaut  -> Zeile still weg
	 *
	 * Der Betreiber bekommt keine Meldung. Er glaubt, der Dienst werde
	 * aufgehalten, und er wird es nicht.
	 *
	 * BEIM UMLAUT WAR ES SCHLIMMER ALS EIN NEUES RISIKO: Fuer Namen mit
	 * Umlaut hat dieses Plugin einen gebauten Weg. `normalize_host()`
	 * wandelt sie mit `idn_to_ascii()` um, und wo die PHP-Erweiterung fehlt,
	 * BEHAELT es den Namen und sagt es dem Betreiber am Dienst
	 * (settings-page.php; festgehalten in IdnTest). Das Muster hat genau
	 * diesen Weg zugeschuettet - still.
	 *
	 * Der Unterschied zum Sammler ist der Absender: Dort kommen Hosts aus
	 * dem Browser, hier tippt sie ein Mensch. Was ein Mensch eintippt, soll
	 * nicht verschwinden, weil es nicht in ein Muster passt.
	 *
	 * ABGEWIESEN WIRD DESHALB NUR, WAS IN KEINEM HOSTNAMEN VORKOMMT:
	 * Leerraum, Steuerzeichen, Markup und die Zeichen, mit denen eine
	 * Adresse weitergeht. Was uebrig bleibt, bleibt UNVERAENDERT - dieselbe
	 * Regel wie bei den Skript-Kennungen darueber.
	 */
	if ( preg_match( '/[[:cntrl:][:space:]]/', $host ) ) {
		return '';
	}

	// Die Zeichen, mit denen eine Adresse weitergeht oder Markup anfaengt.
	$verboten = '<>"\'\\/?#@:&=%';

	if ( strcspn( $host, $verboten ) !== strlen( $host ) ) {
		return '';
	}

	return $host;
}

/**
 * Behält von einem Satz Kategorien nur das, was der Betreiber wirklich
 * gewählt hat — oder nichts.
 *
 * DASSELBE WIE dt_consent_own_texts(), EINE EBENE WEITER (EU-8).
 *
 * dt_consent_save_configuration() legte bisher ab, was ihm übergeben wurde,
 * und die Aufrufer übergeben dt_consent_get_categories() — bei ungesetzter
 * Option also die ÜBERSETZTEN Vorgaben. Damit fror das erste Speichern die
 * Beschriftungen in der Sprache des Betreibers ein, genau wie es die Texte
 * vor 0.31.2 taten. Gemessen am 06.09.2026 auf dem Zwilling: In
 * dt_consent_categories standen "Necessary, Statistics, Marketing, External
 * media" — auf einer deutschen Seite hätte das Banner sie so gezeigt.
 *
 * ALLES ODER NICHTS, UND DAS IST KEINE BEQUEMLICHKEIT.
 *
 * Bei den Texten wird Schlüssel für Schlüssel verglichen, weil
 * dt_consent_get_texts() Vorgabe und Gespeichertes MISCHT. Bei den Kategorien
 * geht das nicht: dt_consent_get_categories() gibt die gespeicherte Liste
 * VOLLSTÄNDIG zurück, sobald sie nicht leer ist. Eine Teilliste würde die
 * übrigen Kategorien nicht ergänzen, sondern löschen - und mit ihnen die
 * Schalter im Banner.
 *
 * Also: Entspricht die Liste den Vorgaben, wird nichts gespeichert. Weicht
 * sie ab, wird sie ganz gespeichert.
 *
 * @param array $categories Kategorien, wie sie gespeichert werden sollen.
 * @return array Leeres Array, wenn es die Vorgaben sind.
 */
function dt_consent_own_categories( $categories ) {
	// Kein is_array() davor: Der Docblock fuehrt den Parameter als Array, und
	// die statische Pruefung meldet die Abfrage zu Recht als immer wahr. Alle
	// Aufrufer kommen ueber dt_consent_get_categories(), und die gibt ein
	// Array zurueck.
	if ( array() === $categories ) {
		return array();
	}

	return $categories === dt_consent_default_categories() ? array() : $categories;
}

/**
 * Steht ext/intl zur Verfügung?
 *
 * Als eigene Funktion, damit die Stelle EINE ist: Die Normalisierung fragt
 * danach, die Mängelliste im Backend fragt danach, und die Tests können sie
 * nachbilden. Ein verstreutes function_exists() wäre dreimal dieselbe
 * Annahme an drei Orten.
 */
function dt_consent_idn_available() {
	return function_exists( 'idn_to_ascii' );
}

/**
 * Ist dieser Host ein internationalisierter Domainname?
 *
 * Zwei Formen, und beide zählen:
 *
 *   münchen.de            die lesbare Form, Nicht-ASCII
 *   xn--mnchen-3ya.de     dieselbe Adresse als Punycode
 *
 * WARUM BEIDE, OBWOHL NUR EINE "AUSSIEHT WIE IDN"
 *
 * Gemessen am 06.09.2026 ohne ext/intl (tools/messung-intl.php): Benutzen
 * Eintrag und Seite DIESELBE Schreibweise, greift der Vergleich auch ohne die
 * Erweiterung - beide UTF-8 trifft, beide Punycode trifft. Offen bleibt genau
 * der gemischte Fall, und zwar in beiden Richtungen.
 *
 * Welche Form die Seite später ausliefert, weiß das Plugin nicht: Viele
 * Systeme schreiben Punycode in das src-Attribut, andere den lesbaren Namen.
 * Betroffen ist deshalb jeder Eintrag, der überhaupt ein IDN ist - unabhängig
 * davon, in welcher der beiden Formen er dasteht.
 *
 * @param string $host Host, roh oder normalisiert.
 * @return bool
 */
function dt_consent_host_is_idn( $host ) {
	$host = dt_consent_normalize_host( $host );

	if ( '' === $host ) {
		return false;
	}

	if ( preg_match( '/[^\x20-\x7E]/', $host ) ) {
		return true;
	}

	foreach ( explode( '.', $host ) as $label ) {
		if ( 0 === strpos( $label, 'xn--' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Die IDN-Einträge eines Dienstes - leer, wenn keiner betroffen ist.
 *
 * Grundlage für den Hinweis im Backend. Er gehört AN DEN DIENST und nicht in
 * eine allgemeine Meldung: Eine Warnung, die überall steht, sagt niemandem,
 * welcher seiner Dienste nicht mehr aufgehalten wird - und wird einmal
 * weggeklickt.
 *
 * @param array $service Ein Dienst.
 * @return array<int, string> Die betroffenen Hosts.
 */
function dt_consent_service_idn_hosts( $service ) {
	$treffer = array();

	foreach ( array( 'iframe_hosts', 'script_hosts' ) as $feld ) {
		if ( empty( $service[ $feld ] ) || ! is_array( $service[ $feld ] ) ) {
			continue;
		}

		foreach ( $service[ $feld ] as $host ) {
			if ( dt_consent_host_is_idn( (string) $host ) ) {
				$treffer[] = (string) $host;
			}
		}
	}

	return array_values( array_unique( $treffer ) );
}

/**
 * str_ends_with() gibt es erst ab PHP 8.0; das Plugin deklariert PHP 7.4 als
 * Minimum (siehe Plugin-Header), deshalb hier selbst implementiert.
 */
function dt_consent_str_ends_with( $haystack, $needle ) {
	$length = strlen( $needle );

	if ( 0 === $length ) {
		return true;
	}

	return substr( $haystack, -$length ) === $needle;
}

/**
 * Alle Dienste einer Kategorie.
 */
function dt_consent_services_in_category( $slug ) {
	/*
	 * MIT UEBERSETZTEN TEXTEN (DT-321). Diese Funktion hat genau zwei
	 * Leser, und beide gehoeren zur Ausgabe: die Cookie-Erklaerung und die
	 * Angabe fuer das Skript im Browser. Der Adminbereich geht nicht hier
	 * durch - er muss den gespeicherten Wert sehen.
	 */
	return dt_consent_dienste_der_kategorie( dt_consent_dienste_angezeigt( dt_consent_get_services() ), $slug );
}

/**
 * Die Dienste einer Kategorie aus einer UEBERGEBENEN Liste.
 *
 * Ohne Datenbankzugriff, damit der Banner-Renderer eine Funktion seiner
 * Eingaben bleibt (0.35.0, Live-Vorschau).
 *
 * @param array  $services Alle Dienste.
 * @param string $slug     Kategorie.
 * @return array
 */
function dt_consent_dienste_der_kategorie( $services, $slug ) {
	$result = array();

	foreach ( (array) $services as $service ) {
		if ( is_array( $service ) && isset( $service['category'] ) && $service['category'] === $slug ) {
			$result[] = $service;
		}
	}

	return $result;
}

/**
 * Datenpaket für das Frontend-JS.
 *
 * Enthält bewusst NUR, was der Browser zur Durchsetzung der Entscheidung
 * braucht: Kategorien, deren Pflichtstatus, die zu löschenden Cookienamen
 * und die Konfigurationsversion. Keine Besucherdaten, keine Kennung, kein
 * Serverzustand - das Paket ist für alle Besucher identisch und damit
 * cachebar (AK-30).
 */
function dt_consent_frontend_payload() {
	$categories = array();

	foreach ( dt_consent_get_categories() as $category ) {
		$slug = isset( $category['slug'] ) ? $category['slug'] : '';

		if ( '' === $slug ) {
			continue;
		}

		$cookies = array();

		foreach ( dt_consent_services_in_category( $slug ) as $service ) {
			if ( ! empty( $service['cookies'] ) && is_array( $service['cookies'] ) ) {
				$cookies = array_merge( $cookies, $service['cookies'] );
			}
		}

		$categories[] = array(
			'slug'     => $slug,
			'required' => ! empty( $category['required'] ),
			'cookies'  => array_values( array_unique( $cookies ) ),
		);
	}

	$texts = dt_consent_get_texts();

	return array(
		'fingerprint'  => dt_consent_config_fingerprint(),
		'cookieName'   => DT_CONSENT_COOKIE,
		'cookieDomain' => dt_consent_cookie_domain(),
		'cookieMaxAge' => dt_consent_get_cookie_lifetime(),
		'categories'   => $categories,
		// Die Texte des Einbettungs-Platzhalters. Sie sind Konfiguration, kein
		// Besucherdatum - fuer jeden Besucher derselbe Wert, die
		// Cache-Invariante bleibt unberuehrt. Und sie gehen NICHT in den
		// Konfigurationshash ein (der umfasst Kategorien, Dienste und
		// texts['body']), entwerten also keine Einwilligung.
		'embedNotice'  => isset( $texts['embed_notice'] ) ? (string) $texts['embed_notice'] : '',
		'embedButton'  => isset( $texts['embed_button'] ) ? (string) $texts['embed_button'] : '',
	);
}

/**
 * Lebensdauer des Consent-Cookies in Sekunden.
 *
 * Es gibt keine deutsche behördliche Vorgabe für die Gültigkeitsdauer
 * einer Einwilligung - die DSK-Orientierungshilfe stellt in Rz. 63
 * ausdrücklich fest, dass die DSGVO "keine spezifischen Vorgaben" dazu
 * enthält. Die verbreiteten sechs Monate stammen von der französischen
 * CNIL und sind hierzulande nicht verbindlich.
 *
 * Der Standardwert von einem Jahr ist deshalb eine rein technische
 * Entscheidung: Ein Cookie ganz ohne Ablauf wäre ein Session-Cookie und
 * würde bei jedem Browserstart erneut fragen - wiederholtes Nachfragen trotz
 * getroffener Entscheidung ist selbst ein beanstandetes Muster. Der
 * inhaltliche Verfall läuft nicht über die Zeit, sondern über die
 * Konfigurationsversion (siehe dt_consent_get_config_version()).
 */
function dt_consent_get_cookie_lifetime() {
	$days = (int) get_option( 'dt_consent_cookie_lifetime_days', 365 );

	if ( $days < 1 ) {
		$days = 365;
	}

	return $days * DAY_IN_SECONDS;
}

/**
 * Der Schlüssel, an dem entschieden wird, ob zwei Datensätze denselben Dienst
 * meinen: Name und Kategorie.
 *
 * WARUM NICHT DIE KENNUNG
 *
 * Der erste Anlauf verglich Kennung UND Namen - und griff bei genau den Daten
 * nicht, für die er gebaut war. Die fehlerhafte Einrichtungshilfe hatte die
 * Kennungen nämlich eindeutig gemacht: woocommerce-warenkorb,
 * woocommerce-warenkorb-2, -3, -4, -5. Fünf gleiche Dienste, fünf
 * verschiedene Kennungen. Die Aufräumhilfe fand nichts und meldete nichts.
 *
 * Maßgeblich ist deshalb, was der BESUCHER sieht: Zwei Einträge mit demselben
 * Namen in derselben Kategorie sind für ihn ein und derselbe Dienst, zweimal
 * aufgeschrieben. Genau das ist das Symptom.
 *
 * Die Kategorie bleibt im Schlüssel: Derselbe Name in "Notwendig" und in
 * "Marketing" ist kein Schreibfehler, sondern ein Widerspruch - und ihn
 * stillschweigend aufzulösen hieße zu entscheiden, was blockiert wird. Das
 * darf nur ein Mensch.
 */
function dt_consent_service_identity( $service ) {
	$name     = strtolower( trim( isset( $service['name'] ) ? (string) $service['name'] : '' ) );
	$category = strtolower( trim( isset( $service['category'] ) ? (string) $service['category'] : '' ) );

	return $name . "\0" . $category;
}

/**
 * Führt Dienste zusammen, die denselben Namen in derselben Kategorie tragen.
 *
 * ANLASS
 *
 * Die Einrichtungshilfe legte bis Version 0.2.1 aus mehreren Skript-Kennungen
 * desselben Dienstes mehrere Dienste an - WooCommerce gibt seinen Warenkorb
 * über fünf Kennungen aus. Im Banner stand danach fünfmal derselbe Absatz.
 * Der Fehler ist behoben, aber bestehende Installationen tragen ihn noch.
 *
 * WAS DIESE FUNKTION NICHT TUT
 *
 * Sie fasst nichts zusammen, was nur ähnlich aussieht: unterschiedliche Namen
 * bleiben getrennt, unterschiedliche Kategorien ebenso, und ein Datensatz
 * ohne Namen wird nie angefasst. Zwei Dienste zusammenzuwerfen, die der
 * Händler bewusst getrennt führt, wäre schlimmer als die Dublette - es würde
 * eine Zweckbeschreibung verschwinden lassen, die im Nachweisarchiv steht.
 *
 * Der erste Datensatz gewinnt bei den beschreibenden Feldern; Kennungen,
 * Cookienamen und Einbettungs-Hosts werden vereinigt.
 *
 * @return array Zusammengeführte Liste.
 */
function dt_consent_merge_duplicate_services( $services ) {
	$result = array();
	$index  = array();

	foreach ( $services as $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		$name = trim( isset( $service['name'] ) ? (string) $service['name'] : '' );
		$key  = dt_consent_service_identity( $service );

		if ( '' === $name || ! isset( $index[ $key ] ) ) {
			$result[] = $service;

			if ( '' !== $name ) {
				$index[ $key ] = count( $result ) - 1;
			}

			continue;
		}

		$position = $index[ $key ];

		foreach ( array( 'script_handles', 'cookies', 'iframe_hosts', 'script_hosts' ) as $field ) {
			$current = isset( $result[ $position ][ $field ] ) && is_array( $result[ $position ][ $field ] )
				? $result[ $position ][ $field ]
				: array();
			$extra   = isset( $service[ $field ] ) && is_array( $service[ $field ] ) ? $service[ $field ] : array();

			$result[ $position ][ $field ] = array_values( array_unique( array_merge( $current, $extra ) ) );
		}
	}

	return $result;
}

/**
 * Namen, die mehrfach vorkommen, aber in verschiedenen Kategorien stehen.
 *
 * Diese Fälle räumt die Aufräumhilfe absichtlich NICHT weg - sie sind ein
 * inhaltlicher Widerspruch, kein Doppeleintrag. Der Anwender muss sie sehen,
 * sonst blockiert das Plugin denselben Dienst je nach Fundstelle
 * unterschiedlich.
 *
 * @return array Liste der betroffenen Namen.
 */
function dt_consent_conflicting_service_names( $services ) {
	$by_name = array();

	foreach ( $services as $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		$name = trim( isset( $service['name'] ) ? (string) $service['name'] : '' );

		if ( '' === $name ) {
			continue;
		}

		$category = strtolower( trim( isset( $service['category'] ) ? (string) $service['category'] : '' ) );

		$by_name[ strtolower( $name ) ]['name']                 = $name;
		$by_name[ strtolower( $name ) ]['categories'][ $category ] = true;
	}

	$conflicts = array();

	foreach ( $by_name as $entry ) {
		if ( count( $entry['categories'] ) > 1 ) {
			$conflicts[] = $entry['name'];
		}
	}

	return $conflicts;
}

/**
 * Wie viele Dienste würde das Zusammenführen entfernen?
 *
 * Getrennt von der Ausführung, damit die Oberfläche ankündigen kann, was
 * passieren wird, bevor es passiert - jede Änderung an der Dienste-Liste
 * macht erteilte Einwilligungen ungültig.
 */
function dt_consent_count_duplicate_services( $services ) {
	return count( $services ) - count( dt_consent_merge_duplicate_services( $services ) );
}

/**
 * Normalisiert einen Dienst-Datensatz aus dem Admin-Formular.
 *
 * Die Zeilenfelder (Cookies, Handles, iframe-Hosts) kommen als eine Zeile pro
 * Eintrag aus einem Textarea - hier zu Arrays aufgelöst, leere Zeilen fliegen
 * raus. Das inline_script wird NICHT bereinigt: es ist JavaScript-Quelltext,
 * jede Filterung würde ihn beschädigen. Er ist nur für Rollen mit
 * manage_options erreichbar (siehe admin/settings-page.php) und wird beim
 * Ausgeben base64-kodiert, damit er das Markup nicht verlassen kann.
 */
/**
 * Entfernt Cookie-Muster, die alles treffen würden (FAB-012, AK-147).
 *
 * Das Formular sagt „* am Ende erlaubt". Ein Betreiber, der daraufhin `*`
 * einträgt, meint „alle Cookies dieses Dienstes" - träfe damit aber JEDES
 * Cookie im Browser, einschließlich des Consent-Cookies und der Anmeldung.
 *
 * Das Frontend hält solche Muster seit 0.15.1 ohnehin auf. Hier werden sie
 * zusätzlich gar nicht erst gespeichert: Eine Einstellung, die im Backend
 * steht und stillschweigend nichts tut, ist schlimmer als keine - der
 * Betreiber hielte die Cookies für gelöscht.
 *
 * Ein Muster mit Inhalt vor dem Stern (`_ga*`) bleibt selbstverständlich.
 */
function dt_consent_usable_cookie_patterns( $patterns ) {
	$brauchbar = array();

	foreach ( (array) $patterns as $pattern ) {
		$pattern = (string) $pattern;

		// Bleibt nach dem Stern nichts als Leerzeichen oder weitere Sterne
		// uebrig, ist das Muster entweder gefaehrlich ("*" trifft alles) oder
		// wirkungslos ("**" trifft nichts, weil kein Cookiename mit einem
		// Stern beginnt). Beides gehoert nicht in die gespeicherte
		// Konfiguration.
		if ( '*' === substr( $pattern, -1 ) && '' === trim( substr( $pattern, 0, -1 ), "* \t\n\r\0\x0B" ) ) {
			continue;
		}

		$brauchbar[] = $pattern;
	}

	return $brauchbar;
}

function dt_consent_sanitize_service( $raw ) {
	/*
	 * ZEILENLISTEN: ZERLEGEN UND SAEUBERN, NICHT NUR ZERLEGEN.
	 *
	 * Bis 1.1.3 hat dieser Helfer nur zerlegt und getrimmt. Die
	 * Unterdrueckung an der Aufrufstelle sprach aber von "feldweiser
	 * Bereinigung" - und klang damit wie "alle Felder", obwohl
	 * script_handles, iframe_hosts und script_hosts ungesaeubert
	 * hineingingen. Ein Pruefer, der die Funktion aufschlaegt, findet
	 * Ausnahmen, die niemand genannt hat; genau das hat die Rueckstellung am
	 * 02.11.2026 eingebracht.
	 *
	 * Der Reiniger ist je Liste verschieden, weil die Listen verschieden
	 * sind: Ein Skript-Handle ist ein Schluessel, ein Host ist ein Host. Die
	 * restriktivere Funktion gewinnt.
	 */
	$to_lines = static function ( $value, $saeubern = null ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $value );
		$lines = array_map( 'trim', $lines );

		if ( null !== $saeubern ) {
			$lines = array_map( $saeubern, $lines );
		}

		return array_values( array_filter( $lines, static function ( $line ) {
			return '' !== $line;
		} ) );
	};

	return array(
		'id'                  => sanitize_key( isset( $raw['id'] ) ? $raw['id'] : '' ),
		'name'                => sanitize_text_field( isset( $raw['name'] ) ? $raw['name'] : '' ),
		'category'            => sanitize_key( isset( $raw['category'] ) ? $raw['category'] : '' ),
		'provider'            => dt_consent_sanitize_statement_text( isset( $raw['provider'] ) ? $raw['provider'] : '' ),
		'purpose'             => dt_consent_sanitize_statement_text( isset( $raw['purpose'] ) ? $raw['purpose'] : '', true ),
		// Leer bei allen Diensten, die vor 0.37.0 gespeichert wurden - und das
		// kostet keine Einwilligung: dt_consent_hash_relevant() wirft leere
		// Felder vor dem Hash heraus.
		'data_transfer'       => dt_consent_sanitize_statement_text( isset( $raw['data_transfer'] ) ? $raw['data_transfer'] : '', true ),
		'duration'            => dt_consent_sanitize_statement_text( isset( $raw['duration'] ) ? $raw['duration'] : '' ),
		'third_country'       => dt_consent_sanitize_third_country( isset( $raw['third_country'] ) ? $raw['third_country'] : false ),
		'third_country_name'  => dt_consent_zielland_aussage(
			isset( $raw['third_country_name'] ) ? $raw['third_country_name'] : '',
			isset( $raw['third_country_name_aussage'] ) ? $raw['third_country_name_aussage'] : ''
		),
		'garantie'            => dt_consent_sanitize_guarantee( isset( $raw['garantie'] ) ? $raw['garantie'] : '' ),
		'cookies'             => dt_consent_usable_cookie_patterns( $to_lines( isset( $raw['cookies'] ) ? $raw['cookies'] : '' ) ),
		'script_handles'      => $to_lines( isset( $raw['script_handles'] ) ? $raw['script_handles'] : '', 'dt_consent_sanitize_handle_input' ),
		'iframe_hosts'        => $to_lines( isset( $raw['iframe_hosts'] ) ? $raw['iframe_hosts'] : '', 'dt_consent_sanitize_host_input' ),
		'script_hosts'        => $to_lines( isset( $raw['script_hosts'] ) ? $raw['script_hosts'] : '', 'dt_consent_sanitize_host_input' ),
		/*
		 * DIE EINE AUSNAHME, UND SIE STEHT HIER, DAMIT SIE NIEMAND SUCHEN MUSS.
		 *
		 * inline_script ist JavaScript, das der Betreiber einfuegt. Jede
		 * Saeuberung machte daraus kaputtes JavaScript - sanitize_text_field()
		 * wuerde Anfuehrungszeichen und Zeilenumbrueche anfassen.
		 *
		 * Entschaerft wird deshalb bei der AUSGABE: In frontend/blocking.php
		 * gehen beide Wege ueber wp_get_inline_script_tag() bzw. base64 in ein
		 * data-Attribut. Ein schliessendes Script-Tag im Snippet kann die
		 * Seite damit nicht mehr zerreissen.
		 */
		'inline_script'       => isset( $raw['inline_script'] ) ? (string) $raw['inline_script'] : '',
		/*
		 * „Dieser Dienst setzt keine Cookies" - ein Vermerk, keine Technik.
		 *
		 * Er unterdrückt genau eine Warnung (settings-page.php, Mangel
		 * 'not_revocable'). Er blockiert nichts, gibt nichts frei und steht in
		 * keinem Text, den ein Besucher liest - deshalb steht er auch nicht im
		 * Fingerabdruck (dt_consent_nicht_umfangsfelder()).
		 */
		'sets_no_cookies'     => ! empty( $raw['sets_no_cookies'] ),
	);
}

/**
 * Die mehrzeiligen Freitexte eines Dienstes, deren Zeilenenden ein Browser ändert.
 *
 * Die Listenfelder (Cookies, Kennungen, Hosts) stehen nicht darin: Sie werden
 * zeilenweise gespeichert und tragen keine Zeilenenden.
 *
 * @return array<int, string>
 */
function dt_consent_mehrzeilige_dienstfelder() {
	return array( 'purpose', 'data_transfer', 'inline_script' );
}

/**
 * Übernimmt den gespeicherten Wert, wo der neue sich nur in den Zeilenenden
 * unterscheidet (B-35).
 *
 * @param array                 $neu    Frisch bereinigte Eingabe.
 * @param mixed                 $alt    Gespeicherter Stand, absichtlich ungetypt.
 * @param array<int, string>    $felder Welche Schlüssel verglichen werden.
 * @return array
 */
function dt_consent_behalte_gleiche_texte( $neu, $alt, $felder ) {
	if ( ! is_array( $alt ) ) {
		return $neu;
	}

	$einheitlich = static function ( $text ) {
		return str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
	};

	foreach ( $felder as $feld ) {
		if ( ! isset( $neu[ $feld ], $alt[ $feld ] ) || ! is_string( $neu[ $feld ] ) || ! is_string( $alt[ $feld ] ) ) {
			continue;
		}

		if ( $neu[ $feld ] !== $alt[ $feld ] && $einheitlich( $neu[ $feld ] ) === $einheitlich( $alt[ $feld ] ) ) {
			$neu[ $feld ] = $alt[ $feld ];
		}
	}

	return $neu;
}

/**
 * Hat dieser Dienst keine gültige Kategorie - keine, oder eine, die es nicht gibt?
 *
 * Beide Fälle blockieren (dt_consent_category_needs_consent(), A-06), und in
 * beiden kann der Besucher den Dienst nie freigeben. Bis 0.37.2 machte ein
 * Speichern im Diensteeditor aus beiden "Notwendig" (B-34) - die Auswahl
 * hatte für sie keine Option, und der Browser schickt dann die erste.
 *
 * @param mixed      $service    Dienst; absichtlich ungetypt, gespeicherte Daten.
 * @param array|null $categories Kategorien; null liest die eingerichteten.
 * @return bool
 */
function dt_consent_service_without_valid_category( $service, $categories = null ) {
	$slug = is_array( $service ) && isset( $service['category'] ) ? trim( (string) $service['category'] ) : '';

	if ( '' === $slug ) {
		return true;
	}

	if ( DT_CONSENT_NECESSARY === $slug ) {
		return false;
	}

	foreach ( (array) ( null === $categories ? dt_consent_get_categories() : $categories ) as $category ) {
		if ( is_array( $category ) && isset( $category['slug'] ) && (string) $category['slug'] === $slug ) {
			return false;
		}
	}

	return true;
}

/**
 * Das Zielland - und die Aussage, die ohne Zielland uebrig bleibt.
 *
 * ---------------------------------------------------------------------------
 * WARUM DIESE FUNKTION EXISTIERT
 *
 * BEFUND DT VOM 25.10.2026: Im Eingabefeld fuer das Zielland stand die interne
 * Marke "keine-angabe" roh - ein deutsches Wort auf einer englischen
 * Oberflaeche. 18 der 24 Katalogeintraege tragen sie, also sah sie fast jeder.
 *
 * Das Feld zeigt sie seit 1.1.1 nicht mehr (admin/settings-page.php). Damit
 * kam aber ein zweiter Fehler, und ein schwererer: Beim Speichern ging die
 * AUSSAGE verloren. Aus "der Anbieter sagt dazu nichts" wurde ein leeres
 * Feld, und im Nachweisexport stand in der Spalte "dienst_zielland" nichts
 * statt des Satzes. Das ist das Dokument, das einer Aufsichtsbehoerde
 * vorgelegt wird.
 *
 * Gefunden hat es `UebernahmeTest::test_no_path_turns_a_missing_statement_into_a_positive_one`,
 * und zwar deshalb, weil dieser Fall absichtlich durch das GERENDERTE
 * FORMULAR geht und dann durch den echten Speicherweg - nicht nur durch die
 * Bereinigung. Eine Pruefung, die nur `dt_consent_sanitize_service()` gerufen
 * haette, waere gruen geblieben.
 *
 * DIE REGEL, UND SIE IST KEINE ANNAHME UEBER DEN NUTZER:
 *
 *   Steht im Landfeld etwas, gilt das. Ist es leer und das Formular hat die
 *   Aussage mitgetragen, gilt die Aussage. Sonst leer.
 *
 * Tippt jemand ein echtes Land, gewinnt sein Text - immer. Der verborgene
 * Traeger entscheidet nur, was gilt, wenn niemand etwas getippt hat.
 *
 * WARUM NICHT AUS DEM AUSWAHLFELD ABGELEITET: Weil es Dienste gibt, bei denen
 * das Auswahlfeld "nein" sagt und trotzdem keine Aussage ueber ein Zielland
 * vorliegt - im Katalog ist 'dt-consent' selbst so einer. Aus "nein" auf
 * "keine Angabe" zu schliessen waere also falsch, und aus "nein" auf "leer"
 * haette bei ihm die Aussage verloren. Der Traeger weiss es, das Auswahlfeld
 * nicht.
 *
 * @param string $name    Rohwert des Landfeldes.
 * @param string $aussage Rohwert des verborgenen Traegers.
 * @return string
 */
function dt_consent_zielland_aussage( $name, $aussage ) {
	$name = dt_consent_sanitize_statement_text( $name );

	if ( '' !== $name ) {
		return $name;
	}

	return dt_consent_is_keine_angabe( (string) $aussage ) ? DT_CONSENT_KEINE_ANGABE : '';
}

/**
 * Das Drittland hat DREI Zustände: ja, nein, keine Angabe (B-33).
 *
 * EIN KONTROLLKÄSTCHEN KANN DREI ZUSTÄNDE NICHT TRAGEN. Bis 0.37.1 stand an
 * beiden Stellen, die das Feld einlesen, ein ! empty() - und die Marke ist
 * nicht leer. Aus "der Anbieter sagt dazu nichts" wurde "ja", bei elf von
 * 24 Vorlagen, in Banner, Erklärung und Nachweis-Export. Eine Lücke wäre
 * unschön gewesen; das war eine Behauptung.
 *
 * Angenommen wird deshalb nur, was eindeutig "ja" heißt. Alles andere ist
 * "nein" - außer der Marke, die bleibt, was sie ist.
 *
 * @param mixed $wert Vorlagen- oder Formularwert.
 * @return bool|string true, false oder DT_CONSENT_KEINE_ANGABE.
 */
function dt_consent_sanitize_third_country( $wert ) {
	if ( dt_consent_is_keine_angabe( $wert ) ) {
		return DT_CONSENT_KEINE_ANGABE;
	}

	return true === $wert || 1 === $wert || '1' === $wert;
}

/**
 * Ein Aussagetext aus dem Formular - ohne dass spitze Klammern verschwinden.
 *
 * sanitize_text_field() entfernt alles, was wie ein HTML-Element aussieht.
 * "_ga_<property ID>: 2 years" wurde so beim Speichern zu "_ga_: 2 years"
 * (am Zwilling nachgesehen, 13.09.2026) - ein Cookiename, der danach nicht
 * mehr stimmt. Die Bereinigung war für etwas anderes gedacht.
 *
 * Die Klammern werden deshalb vor der Bereinigung maskiert und danach
 * zurückgesetzt. Alles andere, was sanitize_text_field() tut, bleibt. Ein
 * Aussagetext ist Klartext: Jede Stelle, die ihn ausgibt, maskiert ihn
 * (esc_html, esc_attr, esc_textarea, textContent) - er wird nie als Markup
 * gelesen.
 *
 * @param mixed $wert       Formularwert.
 * @param bool  $mehrzeilig Textfeld mit Zeilenumbrüchen.
 * @return string
 */
function dt_consent_sanitize_statement_text( $wert, $mehrzeilig = false ) {
	$wert = str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), (string) $wert );
	$wert = $mehrzeilig ? sanitize_textarea_field( $wert ) : sanitize_text_field( $wert );

	return str_replace( array( '&lt;', '&gt;' ), array( '<', '>' ), $wert );
}

/**
 * Trägt dieses Feld die Marke "keine Angabe"?
 *
 * @param mixed $wert Feldwert, absichtlich ungetypt.
 * @return bool
 */
function dt_consent_is_keine_angabe( $wert ) {
	return is_string( $wert ) && DT_CONSENT_KEINE_ANGABE === $wert;
}

/**
 * Was statt eines Feldes angezeigt wird, zu dem der Anbieter nichts sagt.
 *
 * ZWEI SÄTZE UND NICHT EINER. Der erste sagt, woran es liegt: nicht am
 * Plugin, sondern am Anbieter. Der zweite sagt, was der Betreiber tun kann.
 * Ohne den zweiten liest sich die Zeile wie ein Mangel des Plugins, und der
 * Betreiber sucht an der falschen Stelle.
 *
 * DAS IST KEIN NOTBEHELF. Bei Zahlungsdienstleistern steht die Speicherdauer
 * im Auftragsverarbeitungsvertrag des Betreibers - er hat den Vertrag, wir
 * nicht. Ein Plugin, das an dieser Stelle eine Zahl erfindet, schreibt sie in
 * ein Dokument, das jemand einer Aufsichtsbehörde vorlegt.
 *
 * @return string
 */
function dt_consent_keine_angabe_text() {
	return __( 'The provider states nothing about this. You can enter it yourself in the service list.', 'dt-pm-consent' );
}

/**
 * Bereitet einen Feldwert für die Anzeige auf.
 *
 * AN JEDER STELLE, DIE EINES DIESER FELDER AUSGIBT. Die Marke ist ein
 * Bezeichner; wo sie roh durchschlägt, steht "keine-angabe" im Banner.
 *
 * @param mixed $wert Feldwert.
 * @return string
 */
function dt_consent_display_value( $wert ) {
	if ( dt_consent_is_keine_angabe( $wert ) ) {
		return dt_consent_keine_angabe_text();
	}

	return is_scalar( $wert ) ? (string) $wert : '';
}

/**
 * Die Garantie, auf die eine Drittlandübermittlung gestützt wird.
 *
 * WARUM DIESES FELD WICHTIGER IST ALS DAS ZIELLAND
 *
 * Art. 13 Abs. 1 lit. f DSGVO verlangt vom Verantwortlichen den Hinweis auf
 * **das Vorhandensein oder Fehlen eines Angemessenheitsbeschlusses** und, bei
 * Übermittlungen nach Art. 46, auf die geeigneten Garantien. Das Zielland ist
 * demgegenüber nachrangig - es steht in der Norm nicht als eigene Pflicht.
 *
 * Praktisch heisst das: "USA" sagt dem Besucher, wohin. "Angemessenheits-
 * beschluss" sagt ihm, woran er ist. Das zweite ist die Auskunft, die er
 * braucht.
 *
 * DAS FELD HAT DEN AUSGANGSPUNKT UMGEDREHT. Bei sieben Google-Einträgen war
 * das Zielland unbelegt, weil Googles Dokumente kein Land nennen - und damit
 * stand die ganze Drittlandzeile ohne verwertbare Aussage da. Die GARANTIE
 * nennen sie sehr wohl: Google LLC ist unter dem EU-U.S. Data Privacy
 * Framework zertifiziert ("has certified that it adheres to the DPF
 * Principles", nachgelesen am 09.09.2026). Dieselbe Frage, ein anderes Feld,
 * und die Antwort ist da.
 *
 * @return array<string, string> Bezeichner => Anzeigetext.
 */
function dt_consent_guarantees() {
	return array(
		'angemessenheitsbeschluss' => __( 'Adequacy decision of the European Commission', 'dt-pm-consent' ),
		'standardvertragsklauseln' => __( 'Standard contractual clauses of the European Commission', 'dt-pm-consent' ),
	);
}

/**
 * Die Garantie aus dem Formular: nur ein bekannter Bezeichner, die Marke oder leer.
 *
 * B-31: Bis 0.37.0 kannte die Bereinigung das Feld nicht, und jedes Speichern
 * im Diensteditor warf es weg. Ein unbekannter Wert wird leer - dieselbe Regel
 * wie bei der Anzeige: lieber keine Zeile als ein Kuerzel.
 *
 * @param mixed $wert Formularwert.
 * @return string
 */
function dt_consent_sanitize_guarantee( $wert ) {
	$wert = is_string( $wert ) ? sanitize_key( $wert ) : '';

	if ( DT_CONSENT_KEINE_ANGABE === $wert || array_key_exists( $wert, dt_consent_guarantees() ) ) {
		return $wert;
	}

	return '';
}

/**
 * Der Anzeigetext zu einer Garantie.
 *
 * BEZEICHNER, NICHT ANZEIGETEXT - wie bei der Marke und beim Archivanlass.
 * Was gespeichert wird, ist 'angemessenheitsbeschluss'; übersetzt wird erst
 * hier. Ein Nachweisarchiv, in dem der deutsche Satz steht, ist in zwei
 * Sprachen zu lesen, sobald jemand die Sprache umstellt.
 *
 * Ein unbekannter Bezeichner ergibt '' - dann fehlt die Zeile, statt dass ein
 * Kürzel im Banner steht. Ein eingetragener Wert, den dieses Plugin nicht
 * kennt, ist ein Fall für die Mängelprüfung und nicht für die Anzeige.
 *
 * @param mixed $wert Feldwert, absichtlich ungetypt.
 * @return string
 */
function dt_consent_guarantee_text( $wert ) {
	if ( dt_consent_is_keine_angabe( $wert ) ) {
		return dt_consent_keine_angabe_text();
	}

	$bekannt = dt_consent_guarantees();
	$wert    = is_string( $wert ) ? $wert : '';

	return isset( $bekannt[ $wert ] ) ? $bekannt[ $wert ] : '';
}

/*
 * ─────────────────────────────────────────────────────────────────────────
 * HIERHER VERSCHOBEN AUS admin/ (DT-66, 10.10.2026) - unveraendert.
 *
 * admin/setup-page.php und admin/settings-page.php werden nur unter
 * `if ( is_admin() )` geladen (dt-consent.php:104). Eine REST-Anfrage der
 * Werkzeugbruecke ist KEINE Verwaltungsseite - dort gaebe es diese
 * Funktionen nicht.
 *
 * Der Auftrag verlangt eine reine Ortsaenderung: kein Zeichen am Inhalt.
 * Das Einspielskript hat das geprueft (bytegleich an beiden Orten).
 * ─────────────────────────────────────────────────────────────────────────
 */

/**
 * Bereinigt die Texteingaben aus dem Formular - feldweise, gegen eine
 * Positivliste.
 *
 * **EINE BEREINIGUNG FUER ZWEI WEGE (0.35.0).** Das Speichern und die
 * Live-Vorschau lesen dieselben Formularfelder. Bereinigte die Vorschau
 * anders als das Speichern, zeigte sie einen Text, der nach dem Speichern
 * nicht so dasteht - etwa mit einem Zeilenumbruch in der Ueberschrift, den
 * sanitize_text_field() beim Speichern entfernt. Die Zeichengleichheit von
 * Vorschau und Banner haengt an dieser einen Stelle.
 *
 * NUR WAS DAS FORMULAR AUCH ABGESCHICKT HAT - die Begruendung steht an der
 * Aufrufstelle in dt_consent_collect_text_section().
 *
 * @param array $raw_texts Die Felder texts[...] aus dem Formular, entschlaeuft.
 * @return array Bereinigte Eingaben, nur fuer abgeschickte Felder.
 */
function dt_consent_bereinige_texteingaben( $raw_texts ) {
	// Ohne is_array(): Beide Aufrufer pruefen $_POST['texts'] schon darauf,
	// bevor sie es hierher geben - siehe dt_consent_collect_text_section() und
	// dt_consent_handle_vorschau().

	$felder = dt_consent_texteingabe_felder();

	$eingaben = array();

	foreach ( $felder as $schluessel => $bereinigung ) {
		if ( ! isset( $raw_texts[ $schluessel ] ) ) {
			continue;
		}

		$eingaben[ $schluessel ] = call_user_func( $bereinigung, $raw_texts[ $schluessel ] );
	}

	return $eingaben;
}

/**
 * Ist das eine Kategorie, die es wirklich gibt? (FAB-022, A-09)
 *
 * Der Leerstring ist keine. Ein erfundener Slug auch nicht - er wuerde einen
 * Dienst erzeugen, der blockiert wird und den das Banner nie freigeben kann,
 * weil es dafuer keinen Schalter anbietet (Pruflauf 8).
 *
 * @param string $slug Kategoriekennung aus dem Formular.
 * @return bool
 */
function dt_consent_is_known_category( $slug ) {
	$slug = trim( (string) $slug );

	if ( '' === $slug ) {
		return false;
	}

	foreach ( dt_consent_get_categories() as $category ) {
		if ( is_array( $category ) && isset( $category['slug'] ) && (string) $category['slug'] === $slug ) {
			return true;
		}
	}

	return false;
}
