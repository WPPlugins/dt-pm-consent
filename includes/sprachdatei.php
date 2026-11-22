<?php
/**
 * Eine Übersetzungsdatei annehmen, prüfen und ablegen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM ES DIESE DATEI GIBT
 *
 * Von den 44 Texten, die ein Besucher im Banner liest, kann ein Betreiber
 * fünf selbst eintippen. Die anderen 39 kommen ausschließlich aus einer
 * Übersetzungsdatei — darunter die beiden Beschriftungen „Alle annehmen“ und
 * „Alle ablehnen“, die absichtlich nicht änderbar sind, damit niemand die
 * Ablehnung umbenennen kann.
 *
 * Die freie Fassung bringt seit 1.1.4 keine Übersetzungsdatei mehr mit; das
 * war eine Auflage des Plugin Review Teams vom 02.11.2026. WordPress.org baut
 * eine eigene erst, wenn eine Sprache 90 Prozent der Texte abdeckt, und unsere
 * sechs nichtdeutschen Übersetzungen decken 44 von 624 ab.
 *
 * Daraus folgt der Zustand, den DT am 09.11.2026 benannt hat: Die
 * Sprachpakete sind faktisch ein Bezahlmerkmal. Diese Datei ändert das. Ein
 * Betreiber lädt die Übersetzung für seine Sprache von unserer Webseite
 * herunter und hier hoch; das Plugin legt sie dorthin, wo WordPress sie liest.
 *
 * Das Konzept dazu: KONZEPT-sprachen-nachladen.md.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DIE PRÜFUNG ARBEITET AUF DEM INHALT, NICHT AUF EINEM PFAD
 *
 * `dt_consent_sprachdatei_pruefen()` bekommt die Bytes und gibt true oder
 * einen Fehler zurück. Sie öffnet keine Datei und schreibt keine. Das ist
 * Absicht: Die empfindlichste Stelle dieses Plugins ist damit eine reine
 * Funktion, und jeder Ablehnungsgrund lässt sich ohne Dateisystem prüfen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DER NAME DER ZIELDATEI KOMMT NIE VOM HOCHLADENDEN
 *
 * Er wird aus der Sprache gebildet, die aus einer Positivliste gewählt wurde.
 * Der Name der hochgeladenen Datei wird nicht gelesen, und ihre Endung
 * entscheidet nichts. Über die Datei entscheidet ihr Inhalt.
 *
 * @package DT_PM_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Die Sprachen, für die wir eine Datei anbieten.
 *
 * Die Schlüssel sind die Kennungen, die WordPress benutzt, die Werte der Name
 * in der jeweiligen Sprache — so, wie ihn ein Betreiber erwartet, der diese
 * Sprache spricht.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM HIER 33 SPRACHEN STEHEN UND NICHT SIEBEN
 *
 * Diese Tabelle entscheidet, welche Datei das Hochladefeld annimmt. Steht
 * eine Sprache nicht darin, weist `dt_consent_sprachdatei_pruefen()` sie mit
 * `dt_consent_sprache_unbekannt` ab — und der Betreiber liest "This language
 * is not one of the languages offered here."
 *
 * Bis zur 1.2.1 standen sieben Sprachen darin, während im Repository
 * zwischen elf und 33 Kataloge lagen. Für einen Kunden der FREIEN Fassung
 * war der Unterschied entscheidend: Ihr Paket enthält seit 1.1.4 überhaupt
 * keinen Katalog (Auflage des Plugin Review Teams vom 02.11.2026), also ist
 * das Hochladefeld der einzige Weg zu einer anderen Sprache. Eine Sprache,
 * die wir zum Herunterladen anbieten und hier nicht aufführen, ist deshalb
 * kein Schönheitsfehler, sondern eine Datei, die niemand benutzen kann.
 *
 * Gemeldet hat das die Durchsicht durch ein anderes Modell zur 1.2.1
 * (PRUEFUNG-MODELL-1.2.1-2026-11-15.md). Gesammelt wurden die Sprachen in
 * `DT-206`; die Liste stand am 22.11.2026 mit 33 Katalogen.
 *
 * DIE NAMEN SIND NICHT VON MIR, und das ist Absicht: Sie sind das Feld
 * `native_name` aus `api.wordpress.org/translations/core/1.0/`, am
 * 22.11.2026 gelesen. Ein Betreiber liest damit genau den Namen, den auch
 * die Sprachauswahl von WordPress ihm zeigt. Die sieben alten Einträge
 * stimmten damit bereits überein.
 *
 * DIE REIHENFOLGE IST DIE DER KENNUNG, nicht die des Namens. Sie ist die
 * Reihenfolge der Auswahlliste im Hochladeformular
 * (`dt_consent_sprachdatei_auswahl()`), und über drei Schriften hinweg gibt
 * es keine Namensordnung, die ein Betreiber erraten könnte. Die Kennung
 * dagegen steht im Dateinamen, den er gerade heruntergeladen hat.
 *
 * WELCHE SPRACHEN BEWUSST FEHLEN: Maltesisch, Irisch, Montenegrinisch und
 * Rätoromanisch, weil WordPress sie nicht führt — eine Website lässt sich
 * darauf nicht stellen. Kurdisch, weil es für die Rechtsbegriffe keine
 * belegbare Quelle gibt. Begründungen im Vorgang `DT-206`.
 *
 * @since 1.1.7
 * @since 1.2.2 26 weitere Sprachen; die Namen aus WordPress selbst.
 *
 * @return array<string,string> Kennung => Name.
 */
function dt_consent_angebotene_sprachen() {
	return array(
		'bg_BG' => 'Български',
		'bs_BA' => 'Bosanski',
		'ca'    => 'Català',
		'cs_CZ' => 'Čeština',
		'cy'    => 'Cymraeg',
		'da_DK' => 'Dansk',
		'de_DE' => 'Deutsch',
		'el'    => 'Ελληνικά',
		'es_ES' => 'Español',
		'et'    => 'Eesti',
		'eu'    => 'Euskara',
		'fi'    => 'Suomi',
		'fr_FR' => 'Français',
		'gl_ES' => 'Galego',
		'he_IL' => 'עִבְרִית',
		'hr'    => 'Hrvatski',
		'hu_HU' => 'Magyar',
		'is_IS' => 'Íslenska',
		'it_IT' => 'Italiano',
		'lt_LT' => 'Lietuvių kalba',
		'lv'    => 'Latviešu valoda',
		'nb_NO' => 'Norsk bokmål',
		'nl_NL' => 'Nederlands',
		'nn_NO' => 'Norsk nynorsk',
		'pl_PL' => 'Polski',
		'pt_PT' => 'Português',
		'ro_RO' => 'Română',
		'sk_SK' => 'Slovenčina',
		'sl_SI' => 'Slovenščina',
		'sr_RS' => 'Српски језик',
		'sv_SE' => 'Svenska',
		'tr_TR' => 'Türkçe',
		'uk'    => 'Українська',
	);
}

/**
 * Der Ordner, in dem WordPress zuerst nach einer Übersetzung sucht.
 *
 * WARUM DIESER UND NICHT EIN GESCHÜTZTER
 *
 * Loco Translate, das im Verzeichnis dasselbe für alle Plugins tut, empfiehlt
 * einen eigenen Ordner und warnt vor diesem hier: Was darin liegt, kann die
 * Sprachverwaltung von WordPress überschreiben.
 *
 * Die Warnung ist richtig und trifft uns nicht. Bei Loco liegt dort die Arbeit
 * des Betreibers, und die darf nicht verschwinden. Hier liegt unsere eigene
 * Übersetzung von 44 Texten, und überschreiben kann sie nur ein Sprachpaket
 * aus dem Verzeichnis — das es erst ab 90 Prozent gibt und das damit mehr
 * abdeckt. Überschrieben zu werden ist hier das erwünschte Ende.
 *
 * Ein geschützter Ordner wäre sogar der schlechtere Weg: WordPress liest ihn
 * nicht von sich aus, wir müssten ihn eigens anmelden, und wir würden damit
 * ein besseres Sprachpaket aussperren.
 *
 * @since 1.1.7
 *
 * @return string Pfad ohne Schrägstrich am Ende.
 */
function dt_consent_sprachordner() {
	if ( defined( 'WP_LANG_DIR' ) ) {
		return rtrim( (string) WP_LANG_DIR, '/\\' ) . '/plugins';
	}

	return rtrim( (string) WP_CONTENT_DIR, '/\\' ) . '/languages/plugins';
}

/**
 * Der Dateiname, den WordPress für eine Sprache erwartet.
 *
 * @since 1.1.7
 *
 * @param string $kennung Sprachkennung, zum Beispiel 'es_ES'.
 * @return string Dateiname ohne Ordner.
 */
function dt_consent_sprachdatei_name( $kennung ) {
	return 'dt-pm-consent-' . $kennung . '.mo';
}

/**
 * Die Obergrenze für eine hochgeladene Datei.
 *
 * Unsere größte Übersetzungsdatei hat rund 98 Kilobyte (Deutsch, 624 Texte).
 * 512 Kilobyte lassen reichlich Luft und schließen aus, dass jemand versucht,
 * den Ordner mit einer großen Datei zu füllen.
 *
 * Die Zahlen stehen hier nachgezählt und nicht geschätzt, und sie veralten:
 * Ein Katalog, der über 512 Kilobyte wächst, macht diese Grenze still falsch.
 * Dagegen hält ein Prüffall — SprachdateiTest schickt jeden ausgelieferten
 * Katalog durch dieselbe Prüfung, die der Upload benutzt, und die Grenze ist
 * Teil davon. Er nimmt dafür die Schlüssel von
 * dt_consent_angebotene_sprachen() und wächst damit von selbst mit.
 *
 * @since 1.1.7
 *
 * @return int Bytes.
 */
function dt_consent_sprachdatei_grenze() {
	return 512 * 1024;
}

/**
 * Texte, an denen eine Datei als unsere zu erkennen ist.
 *
 * DAS SIND MSGIDS UND KEINE ANZEIGETEXTE. Sie stehen hier auf Englisch, weil
 * eine Übersetzungsdatei nach dem englischen Urtext nachgeschlagen wird. Wer
 * einen dieser Texte im Quelltext umformuliert, muss ihn hier mitändern —
 * SprachdateiTest hält jeden einzelnen gegen die .pot und wird rot, statt
 * dass die Prüfung stillschweigend jede Datei ablehnt.
 *
 * @since 1.1.7
 *
 * @return array<int,string> Englische Urtexte.
 */
function dt_consent_sprachdatei_merkmale() {
	return array(
		'Reject all',
		'Show purpose, storage period and cookies',
		'(always active)',
		'Load content',
	);
}

/**
 * Liest die Urtexte aus einer kompilierten Übersetzungsdatei.
 *
 * STRENG, WEIL DIE BYTES VON AUSSEN KOMMEN. Jede Länge und jeder Abstand wird
 * gegen die Dateigröße gehalten, bevor daraus gelesen wird. Was nicht passt,
 * führt zu null — und null heißt für den Aufrufer: keine Übersetzungsdatei.
 *
 * @since 1.1.7
 *
 * @param string $inhalt Die Bytes der Datei.
 * @return array<int,string>|null Urtexte, oder null wenn die Datei keine ist.
 */
function dt_consent_mo_urtexte( $inhalt ) {
	$groesse = strlen( $inhalt );

	if ( $groesse < 28 ) {
		return null;
	}

	$kennung = substr( $inhalt, 0, 4 );

	/*
	 * WELCHE BYTEFOLGE ZU WELCHEM FORMAT GEHÖRT, UND WARUM DAS HIER STEHT.
	 *
	 * Die Kennzahl einer .mo ist 0x950412de. Auf der Platte steht sie in der
	 * Bytefolge, in der die Datei geschrieben wurde — und daran, und nur
	 * daran, erkennt der Leser, wie er die Zahlen danach lesen muss:
	 *
	 *   de 12 04 95   niedrigstes Byte zuerst   -> 'V'
	 *   95 04 12 de   höchstes Byte zuerst      -> 'N'
	 *
	 * Die erste Zeile ist der Normalfall; jeder Katalog, den dieses Plugin
	 * mitbringt, und alles, was msgfmt auf einem gewöhnlichen Rechner
	 * schreibt, sehen so aus.
	 *
	 * BEFUND DER DURCHSICHT ZU 1.1.7: Hier stand die Zuordnung vertauscht.
	 * Die Folge war nicht, dass irgendetwas abstürzt, sondern dass die Zahlen
	 * im Kopf verdreht gelesen wurden — aus 625 Einträgen wurden
	 * 1.895.956.480, das lag über der Grenze, und die Datei wurde abgewiesen.
	 * Jede echte Übersetzungsdatei wäre also zurückgewiesen worden.
	 *
	 * Aufgefallen ist es nicht, weil der Prüffall-Helfer denselben Tausch
	 * hatte und damit ein Format baute, das es in der Wirklichkeit nicht
	 * gibt. Deshalb schickt SprachdateiTest jetzt zusätzlich die
	 * ausgelieferten Kataloge selbst durch die Prüfung: Ein von Hand gebauter
	 * Prüfling kann denselben Denkfehler zweimal enthalten, eine echte Datei
	 * nicht.
	 */
	if ( "\xde\x12\x04\x95" === $kennung ) {
		$format = 'V';
	} elseif ( "\x95\x04\x12\xde" === $kennung ) {
		$format = 'N';
	} else {
		return null;
	}

	$kopf = unpack( $format . '4', substr( $inhalt, 4, 16 ) );

	if ( ! is_array( $kopf ) || count( $kopf ) < 4 ) {
		return null;
	}

	list( $fassung, $anzahl, $abstand_urtexte ) = array( $kopf[1], $kopf[2], $kopf[3] );

	// Gettext kennt nur die Fassung 0. Alles andere ist keine Datei, die wir lesen.
	if ( 0 !== $fassung ) {
		return null;
	}

	// Eine Übersetzungsdatei mit mehr Einträgen als unser ganzer Katalog hat,
	// ist keine, die zu diesem Plugin gehört.
	if ( $anzahl < 1 || $anzahl > 5000 ) {
		return null;
	}

	if ( $abstand_urtexte + ( 8 * $anzahl ) > $groesse ) {
		return null;
	}

	$urtexte = array();

	for ( $i = 0; $i < $anzahl; $i++ ) {
		$eintrag = unpack( $format . '2', substr( $inhalt, $abstand_urtexte + ( 8 * $i ), 8 ) );

		if ( ! is_array( $eintrag ) || count( $eintrag ) < 2 ) {
			return null;
		}

		$laenge  = $eintrag[1];
		$abstand = $eintrag[2];

		if ( $laenge < 0 || $abstand < 0 || $abstand + $laenge > $groesse ) {
			return null;
		}

		$urtexte[] = substr( $inhalt, $abstand, $laenge );
	}

	return $urtexte;
}

/**
 * Die Ordner, in denen ein Katalog dieses Plugins liegen kann.
 *
 * In dieser Reihenfolge, und die ist die von WordPress: Was in
 * `WP_LANG_DIR/plugins` liegt, gewinnt — dort landet eine hochgeladene Datei,
 * und dort landet auch ein späteres Sprachpaket des Verzeichnisses. Danach der
 * eigene Ordner des Plugins, in dem ein Betreiber von Hand hinterlegen kann.
 *
 * DIE DRITTE STELLE GEHÖRT DER KAUFFASSUNG, und sie fehlte hier. Beobachtung
 * des zweiten Durchgangs der Durchsicht zu 1.1.8: Die Kauffassung bringt die
 * Kataloge der freien Fassung in `languages-frei/` mit und hängt sich dafür
 * mit eigener Priorität an denselben Filter. Eine Installation mit der
 * Kauffassung spricht damit Deutsch, ohne dass jemand eine Datei hochgeladen
 * hat — die Lage hat aber nur in zwei Ordnern nachgesehen und hätte „keine
 * Übersetzung vorhanden" gesagt. Das ist keine falsche Ausgabe des Banners,
 * aber eine falsche Auskunft darüber, und sie trifft die Installationen, die
 * wir selbst betreiben.
 *
 * Gefragt wird die Kauffassung nach ihrem Ordner, nicht geraten: Sie
 * veröffentlicht ihn als `dt_consent_plus_freier_sprachordner()`. Ist sie
 * nicht da, gibt es den Namen nicht, und die Liste bleibt bei zwei Einträgen.
 *
 * WAS HIER NICHT PASSIERT, UND DAS GEHÖRT BENANNT: Diese Liste ist eine
 * zweite Antwort auf eine Frage, die der Filter in `includes/sprache.php`
 * schon beantwortet. Ihn selbst zu fragen wäre die eine Quelle und würde jede
 * weitere Stelle mitnehmen, ohne sie zu kennen. Nur lässt sich das hier nicht
 * prüfen: Die Attrappe für `apply_filters()` in der Testebene gibt den Wert
 * unverändert zurück, ein Prüffall wäre also grün, ohne etwas zu messen —
 * genau die Sorte stiller Zustimmung, gegen die diese Durchsicht läuft. Der
 * Umbau braucht eine Testebene, die Filter wirklich anwendet, und steht im
 * Prüfbericht zu 1.1.8 als zurückgestellt.
 *
 * @since 1.1.8
 *
 * @return array<int,string> Pfade ohne Schrägstrich am Ende.
 */
function dt_consent_sprachdatei_ordnerliste() {
	$ordner = array(
		dt_consent_sprachordner(),
		rtrim( DT_CONSENT_PLUGIN_DIR, '/\\' ) . '/languages',
	);

	if ( function_exists( 'dt_consent_plus_freier_sprachordner' ) ) {
		$ordner[] = rtrim( (string) dt_consent_plus_freier_sprachordner(), '/\\' );
	}

	return $ordner;
}

/**
 * Die Sprache, die im Hochladeformular vorausgewählt gehört.
 *
 * BEFUND DES ZWEITEN DURCHGANGS DER DURCHSICHT ZU 1.1.8, und er saß genau da,
 * wo eine halbe Behebung sitzt. Der erste Durchgang hatte gemeldet, dass die
 * Lage die Ersatzsprache nicht kennt. Behoben wurde daraufhin der Satz, den
 * ein Betreiber liest — nicht die Auswahlliste darunter.
 *
 * Die verglich weiter gegen die Kennung der Website. Auf einer Website in
 * `es_MX` passte damit keine der damals sieben Optionen, und der Browser
 * nimmt in
 * diesem Fall die erste: Deutsch. Ein Betreiber, der die spanische Datei
 * hochlädt, ohne die Auswahl zu bemerken, legt sie als deutsche ab — die
 * Prüfung kann das nicht auffangen, weil sie den Inhalt der Datei gegen die
 * Texte dieses Plugins hält und nicht gegen eine Sprache.
 *
 * Gefragt ist also: Welche der angebotenen Sprachen passt zu dieser Website?
 * Das ist dieselbe Frage, die `dt_consent_ersatzsprache()` beantwortet, und
 * sie wird hier mit demselben Helfer gestellt — `es_MX` führt auf `es_ES`,
 * `de_AT` und `de_DE_formal` auf `de_DE`.
 *
 * Bleibt eine Website übrig, zu der keine der angebotenen Sprachen passt,
 * gibt diese
 * Funktion '' zurück. Dann wird nichts vorausgewählt, und der Betreiber muss
 * wählen. Das ist richtig so: Eine Vorauswahl, die nur die erste Option
 * nimmt, sieht wie eine Antwort aus und ist keine.
 *
 * @since 1.1.8
 *
 * @param string|null $kennung Sprache der Website; null fragt WordPress.
 * @return string Angebotene Sprachkennung, oder '' wenn keine passt.
 */
function dt_consent_sprachdatei_vorauswahl( $kennung = null ) {
	if ( null === $kennung ) {
		$kennung = function_exists( 'get_locale' ) ? (string) get_locale() : '';
	}

	$kennung  = (string) $kennung;
	$sprachen = dt_consent_angebotene_sprachen();

	if ( isset( $sprachen[ $kennung ] ) ) {
		return $kennung;
	}

	if ( '' === $kennung || ! function_exists( 'dt_consent_ersatzsprache' ) ) {
		return '';
	}

	$ersatz = dt_consent_ersatzsprache( $kennung, array_keys( $sprachen ) );

	return null === $ersatz ? '' : $ersatz;
}

/**
 * Die Einträge der Auswahlliste im Hochladeformular.
 *
 * BEFUND DES DRITTEN DURCHGANGS DER DURCHSICHT ZU 1.1.8, und es ist zum
 * zweiten Mal dieselbe Form: ein Kommentar, der etwas behauptet, das die
 * Oberfläche nicht tut.
 *
 * `dt_consent_sprachdatei_vorauswahl()` gibt '' zurück, wenn keine der
 * angebotenen Sprachen zur Website passt, und daneben stand, dann werde nichts
 * vorausgewählt und der Betreiber müsse wählen. Das stimmt nicht. Eine
 * Auswahlliste ohne Platzhalter hat immer etwas ausgewählt — bei '' nimmt der
 * Browser die erste Option, und das ist Deutsch. Betroffen war jede Website,
 * deren Sprache wir nicht anbieten: damals `cs_CZ`, `ja`, `pt_BR`, und auch
 * jedes Englisch. Seit 1.2.2 werden `cs_CZ` und `pt_BR` bedient — der
 * Platzhalter bleibt trotzdem nötig, denn er gilt für jede Sprache, die
 * nicht in der Tabelle steht.
 *
 * Das ist genau der Schaden, den der zweite Durchgang für `es_MX` gemeldet
 * hat, nur für die übrigen Sprachen: Wer eine Datei hochlädt, ohne auf die
 * Liste zu sehen, legt sie als deutsche ab.
 *
 * Deshalb gibt es jetzt einen Platzhalter, und deshalb steht die Liste hier
 * und nicht in der Oberfläche: Was in der Oberfläche steht, hält kein
 * Prüffall — gemessen hat der dritte Durchgang, dass sich die Auswahl dort
 * zurückdrehen lässt, ohne dass einer der damals 1338 Fälle rot wird.
 *
 * Der Platzhalter trägt den leeren Wert. Wird er doch abgeschickt, weist
 * `dt_consent_sprachdatei_pruefen()` ihn als unbekannte Sprache ab — die
 * Oberfläche verhindert den Fehler, und die Prüfung fängt ihn.
 *
 * @since 1.1.8
 *
 * @param string|null $vorauswahl Vorausgewählte Sprache; null fragt selbst.
 * @return array<int,array{wert:string,name:string,gewaehlt:bool,platzhalter:bool}>
 */
function dt_consent_sprachdatei_auswahl( $vorauswahl = null ) {
	if ( null === $vorauswahl ) {
		$vorauswahl = dt_consent_sprachdatei_vorauswahl();
	}

	$vorauswahl = (string) $vorauswahl;
	$sprachen   = dt_consent_angebotene_sprachen();
	$liste      = array();

	if ( ! isset( $sprachen[ $vorauswahl ] ) ) {
		$liste[] = array(
			'wert'        => '',
			'name'        => __( 'Please choose a language', 'dt-pm-consent' ),
			'gewaehlt'    => true,
			'platzhalter' => true,
		);
	}

	foreach ( $sprachen as $kennung => $name ) {
		$liste[] = array(
			'wert'        => $kennung,
			'name'        => $name,
			'gewaehlt'    => $kennung === $vorauswahl,
			'platzhalter' => false,
		);
	}

	return $liste;
}

/**
 * Der Satz, der zu einer Fehlerkennung dieser Datei gehört.
 *
 * WARUM DIESE FUNKTION ÜBERHAUPT DA IST, UND SIE IST EINE BERICHTIGUNG.
 *
 * Die Oberfläche braucht dieselben Sätze noch einmal: Nach dem Hochladen wird
 * umgeleitet, und mitgeben lässt sich dabei nur die Fehlerkennung, nicht der
 * Satz. Also stand jeder Satz zweimal da — einmal hier beim Erzeugen des
 * Fehlers, einmal in admin/sprache-abschnitt.php beim Anzeigen. Sechs Sätze,
 * wörtlich doppelt.
 *
 * Das ist dieselbe Form, die die Durchsicht zu 1.1.7 zweimal als Befund
 * gefunden hat: zwei Kopien einer Aussage, die auseinanderlaufen können, ohne
 * dass es jemandem auffällt. Hier wäre es sogar still geblieben, weil ein
 * Übersetzungskatalog zwei gleiche Urtexte zu einem Eintrag zusammenfasst —
 * nach einer Änderung an einer der beiden Kopien hätte die eine Stelle den
 * alten, die andere den neuen Satz gezeigt.
 *
 * Jetzt steht jeder Satz einmal. Die Oberfläche fragt hier nach.
 *
 * Nicht hier stehen die Sätze für `dt_consent_ordner_fehlt` und
 * `dt_consent_ordner_gesperrt`: Die nennen den Pfad des Ordners, und der ist
 * nach der Umleitung nicht mehr da. Die Oberfläche sagt dort einen eigenen,
 * kürzeren Satz, und das ist Absicht, keine Kopie.
 *
 * @since 1.1.7
 *
 * @param string $kennung Fehlerkennung.
 * @return string Satz, oder '' wenn die Kennung hier nicht vorkommt.
 */
function dt_consent_sprachdatei_fehlersatz( $kennung ) {
	switch ( $kennung ) {
		case 'dt_consent_sprache_unbekannt':
			return __( 'This language is not one of the languages offered here.', 'dt-pm-consent' );

		case 'dt_consent_datei_leer':
			return __( 'The file is empty. Nothing was saved.', 'dt-pm-consent' );

		case 'dt_consent_datei_zu_gross':
			return __( 'The file is larger than 512 KB. A translation of this plugin is well below that, so this is not one.', 'dt-pm-consent' );

		case 'dt_consent_keine_uebersetzungsdatei':
			return __( 'This is not a compiled translation file. Expected is a .mo file - the name of the file decides nothing, its content does.', 'dt-pm-consent' );

		case 'dt_consent_fremde_datei':
			return __( 'This translation file does not belong to this plugin. Its texts do not match ours.', 'dt-pm-consent' );

		case 'dt_consent_nicht_geschrieben':
			return __( 'The file could not be written. Nothing was changed.', 'dt-pm-consent' );
	}

	return '';
}

/**
 * Prüft eine hochgeladene Datei, ohne sie anzufassen.
 *
 * @since 1.1.7
 *
 * @param string $inhalt  Die Bytes der Datei.
 * @param string $kennung Sprachkennung, für die sie gelten soll.
 * @return true|WP_Error True, oder ein Fehler mit einem Satz für den Betreiber.
 */
function dt_consent_sprachdatei_pruefen( $inhalt, $kennung ) {
	$sprachen = dt_consent_angebotene_sprachen();

	if ( ! isset( $sprachen[ $kennung ] ) ) {
		return new WP_Error(
			'dt_consent_sprache_unbekannt',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_sprache_unbekannt' )
		);
	}

	if ( '' === $inhalt ) {
		return new WP_Error(
			'dt_consent_datei_leer',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_datei_leer' )
		);
	}

	if ( strlen( $inhalt ) > dt_consent_sprachdatei_grenze() ) {
		return new WP_Error(
			'dt_consent_datei_zu_gross',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_datei_zu_gross' )
		);
	}

	$urtexte = dt_consent_mo_urtexte( $inhalt );

	if ( null === $urtexte ) {
		return new WP_Error(
			'dt_consent_keine_uebersetzungsdatei',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_keine_uebersetzungsdatei' )
		);
	}

	$merkmale = dt_consent_sprachdatei_merkmale();
	$treffer  = 0;

	foreach ( $urtexte as $urtext ) {
		/*
		 * Ein Urtext kann eine Mehrzahlform oder einen Zusammenhang tragen;
		 * beides steht vor dem eigentlichen Text, getrennt durch ein
		 * Nullzeichen beziehungsweise 0x04. Verglichen wird deshalb der Teil
		 * dahinter.
		 */
		$teile = explode( "\0", $urtext );
		$erste = $teile[0];
		$punkt = strpos( $erste, "\x04" );

		if ( false !== $punkt ) {
			$erste = substr( $erste, $punkt + 1 );
		}

		if ( in_array( $erste, $merkmale, true ) ) {
			$treffer++;
		}
	}

	/*
	 * ZWEI TREFFER, UND DER SATZ MUSS AUCH BEI EINEM STIMMEN. Hier stand
	 * „None of its texts match" — eine Beobachtung der Durchsicht zu 1.1.7.
	 * Bei genau einem Treffer war das falsch, und eine Fehlermeldung, die dem
	 * Betreiber etwas Falsches sagt, schickt ihn in die falsche Richtung.
	 */
	if ( $treffer < 2 ) {
		return new WP_Error(
			'dt_consent_fremde_datei',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_fremde_datei' )
		);
	}

	return true;
}

/**
 * Legt eine geprüfte Datei ab.
 *
 * Der Aufrufer prüft vorher mit dt_consent_sprachdatei_pruefen(). Diese
 * Funktion prüft noch einmal: Sie ist die einzige Stelle, die schreibt, und
 * eine Prüfung, die man vergessen kann, ist keine.
 *
 * @since 1.1.7
 *
 * @param string      $kennung Sprachkennung.
 * @param string      $inhalt  Die Bytes der Datei.
 * @param string|null $ordner  Zielordner; null nimmt den von WordPress.
 * @return true|WP_Error
 */
function dt_consent_sprachdatei_ablegen( $kennung, $inhalt, $ordner = null ) {
	$geprueft = dt_consent_sprachdatei_pruefen( $inhalt, $kennung );

	if ( is_wp_error( $geprueft ) ) {
		return $geprueft;
	}

	$ordner = null === $ordner ? dt_consent_sprachordner() : rtrim( (string) $ordner, '/\\' );
	$ziel   = $ordner . '/' . dt_consent_sprachdatei_name( $kennung );

	if ( ! is_dir( $ordner ) && ! wp_mkdir_p( $ordner ) ) {
		return new WP_Error(
			'dt_consent_ordner_fehlt',
			sprintf(
				/* translators: %s: path of the folder WordPress reads translations from. */
				__( 'The folder %s does not exist and could not be created. Your hosting does not allow this plugin to write there.', 'dt-pm-consent' ),
				$ordner
			)
		);
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Dieselbe Begruendung wie beim Schreiben eine Zeile weiter: WP_Filesystem fragt hier nach Zugangsdaten, die niemand hat. Gefragt wird nur, nicht geschrieben.
	if ( ! is_writable( $ordner ) ) {
		return new WP_Error(
			'dt_consent_ordner_gesperrt',
			sprintf(
				/* translators: %s: path of the folder WordPress reads translations from. */
				__( 'The folder %s is not writable. Your hosting does not allow this plugin to write there.', 'dt-pm-consent' ),
				$ordner
			)
		);
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Eine gepruefte Datei an einen vom Plugin gebildeten Namen; WP_Filesystem fragt hier nach Zugangsdaten, die niemand hat.
	$geschrieben = file_put_contents( $ziel, $inhalt );

	if ( false === $geschrieben || strlen( $inhalt ) !== $geschrieben ) {
		return new WP_Error(
			'dt_consent_nicht_geschrieben',
			dt_consent_sprachdatei_fehlersatz( 'dt_consent_nicht_geschrieben' )
		);
	}

	return true;
}

/**
 * Nimmt eine abgelegte Datei wieder weg.
 *
 * @since 1.1.7
 *
 * @param string      $kennung Sprachkennung.
 * @param string|null $ordner  Zielordner; null nimmt den von WordPress.
 * @return bool True, wenn danach keine Datei mehr da ist.
 */
function dt_consent_sprachdatei_entfernen( $kennung, $ordner = null ) {
	$sprachen = dt_consent_angebotene_sprachen();

	if ( ! isset( $sprachen[ $kennung ] ) ) {
		return false;
	}

	$ordner = null === $ordner ? dt_consent_sprachordner() : rtrim( (string) $ordner, '/\\' );
	$ziel   = $ordner . '/' . dt_consent_sprachdatei_name( $kennung );

	/*
	 * wp_delete_file() UND NICHT unlink(), und das ist mehr als Formsache.
	 * Es ist die Funktion, die WordPress dafür vorsieht; sie hängt einen
	 * Filter ein, über den eine Installation das Löschen mitbekommt oder
	 * unterbindet. Hier stand unlink() mit einem phpcs:ignore, und das
	 * ignore nannte sogar den falschen Sniff — gemeldet hätte die CI
	 * `unlink_unlink`, unterdrückt war `file_system_operations_unlink`.
	 *
	 * GEFRAGT WIRD NUR EINMAL, UND ZWAR HINTERHER. Davor stand hier ein
	 * „ist überhaupt eine Datei da?“, und danach noch einmal dieselbe Frage.
	 * PHPStan hat das als Prüfung gemeldet, die nie falsch werden kann, und
	 * das war richtig: Wer vorher weiß, dass die Datei da ist, lernt aus der
	 * zweiten Frage nichts.
	 *
	 * wp_delete_file() gibt nichts zurück und nimmt eine Datei, die es nicht
	 * gibt, widerspruchslos. Eine Frage am Ende genügt deshalb für beide
	 * Fälle, und sie ist die, auf die es ankommt: Liegt da jetzt noch etwas?
	 *
	 * clearstatcache() steht davor, weil PHP sich Auskünfte über Dateien
	 * merkt. Ohne den Aufruf kann die Antwort aus der Zeit vor dem Löschen
	 * stammen.
	 */
	wp_delete_file( $ziel );
	clearstatcache( true, $ziel );

	/*
	 * ZUM FEHLSCHLAG GIBT ES KEINEN PRÜFFALL, und das ist eine Beobachtung des
	 * zweiten Durchgangs der Durchsicht: Wer dieses `return` durch ein festes
	 * `true` ersetzt, bringt keinen Fall zu Fall.
	 *
	 * Er lässt sich hier nicht herstellen. Nötig wäre eine Datei, die sich
	 * nicht löschen lässt; die Prüffälle laufen im Container als root, und
	 * root darf auch dort löschen, wo es niemandem erlaubt ist. Ein Fall, der
	 * genau dort grün wird, wo er prüfen soll, ist schlechter als keiner —
	 * dieselbe Begründung wie bei `dt_consent_ordner_gesperrt`.
	 *
	 * Was der Betreiber davon merkt: Er liest „Die Datei ließ sich nicht
	 * entfernen", und die Tabelle zeigt sie weiter als abgelegt. Beides stimmt
	 * dann.
	 */
	return ! is_file( $ziel );
}

/**
 * Was gerade gilt: welche Sprache, und woher ihre Übersetzung kommt.
 *
 * Unterschieden wird, weil der Betreiber sonst nicht weiß, warum sein Banner
 * englisch ist — und weil ein später geliefertes Sprachpaket unsere Datei
 * ersetzt, ohne dass jemand etwas tut.
 *
 * DREI BEFUNDE DER DURCHSICHT ZU 1.1.7 STECKEN IN DIESER FUNKTION, und alle
 * drei hatten dieselbe Form: Der Satz in der Oberfläche hätte etwas anderes
 * behauptet, als das Plugin tut.
 *
 * ERSTENS DIE SPRACHE DER WEBSITE, NICHT DIE DES ANGEMELDETEN BENUTZERS.
 * Hier stand `determine_locale()`. Das ist im Verwaltungsbereich die Sprache
 * des Benutzerprofils. Gefragt ist aber, was ein Besucher sieht, und der
 * bekommt die Sprache der Website. Also `get_locale()`. Der Unterschied ist
 * nicht theoretisch: Ein Betreiber, der sein Profil auf Englisch stellt,
 * hätte hier „Diese Website läuft auf Englisch" gelesen, während sein Banner
 * Deutsch spricht.
 *
 * ZWEITENS ENGLISCH IST MEHR ALS en_US. Die Texte dieses Plugins sind auf
 * Englisch geschrieben. Eine Website auf `en_GB` braucht also keine
 * Übersetzung — hier hätte gestanden, für `en_GB` liege keine vor und das
 * Banner spreche deshalb Englisch. Das Ergebnis war richtig, die Begründung
 * falsch, und die Aufforderung, eine Datei zu besorgen, unsinnig.
 *
 * DRITTENS DIE ERSATZSPRACHE, UND DAS IST DIE WICHTIGSTE. Seit 1.1.4 hat
 * dieses Plugin in `includes/sprache.php` einen eigenen Filter, der
 * `de_DE_formal` und `de_AT` auf eine abgelegte `de_DE` zurückführt und
 * `es_MX` auf `es_ES`. Eine Website auf `de_AT` mit abgelegter deutscher
 * Datei spricht also Deutsch. Hier wurde nur der genaue Dateiname gesucht,
 * und der Satz hätte „spricht deshalb Englisch" gesagt, während das Banner
 * Deutsch spricht.
 *
 * Deshalb beantwortet diese Funktion die Frage nicht selbst, sondern mit
 * `dt_consent_ersatzsprache()` — demselben Helfer, den der Filter benutzt.
 * Zwei getrennte Antworten auf dieselbe Frage laufen auseinander; eine
 * gemeinsame kann das nicht.
 *
 * Die beiden Ordner und ihre Reihenfolge sind die von WordPress: Was in
 * `WP_LANG_DIR/plugins` liegt, gewinnt — dort landet unsere hochgeladene
 * Datei, und dort landet auch ein späteres Sprachpaket des Verzeichnisses.
 *
 * `datei` nennt die Sprache, deren Datei tatsächlich gelesen wird. Sie ist
 * dieselbe wie `kennung`, außer wenn eine Ersatzsprache greift.
 *
 * @since 1.1.7
 *
 * @param string|null $ordner Zielordner; null nimmt den von WordPress.
 * @return array{kennung:string,name:string,quelle:string,datei:string}
 */
function dt_consent_sprachlage( $ordner = null ) {
	$kennung  = function_exists( 'get_locale' ) ? (string) get_locale() : 'en_US';
	$sprachen = dt_consent_angebotene_sprachen();

	// Englisch in jeder Ausprägung: die Sprache, in der die Texte stehen.
	if ( '' === $kennung || 'en' === $kennung || 0 === strpos( $kennung, 'en_' ) ) {
		return array(
			'kennung' => '' === $kennung ? 'en_US' : $kennung,
			'name'    => 'English',
			'quelle'  => 'urtext',
			'datei'   => '',
		);
	}

	$name = isset( $sprachen[ $kennung ] ) ? $sprachen[ $kennung ] : $kennung;

	$ordner = null === $ordner
		? dt_consent_sprachdatei_ordnerliste()
		: array( rtrim( (string) $ordner, '/\\' ) );

	foreach ( $ordner as $ort ) {
		if ( file_exists( $ort . '/' . dt_consent_sprachdatei_name( $kennung ) ) ) {
			return array(
				'kennung' => $kennung,
				'name'    => $name,
				'quelle'  => 'datei',
				'datei'   => $kennung,
			);
		}

		if ( ! function_exists( 'dt_consent_ersatzsprache' ) || ! function_exists( 'dt_consent_sprachen_im_ordner' ) ) {
			continue;
		}

		$ersatz = dt_consent_ersatzsprache(
			$kennung,
			dt_consent_sprachen_im_ordner( $ort, 'dt-pm-consent', 'mo' )
		);

		if ( null === $ersatz ) {
			continue;
		}

		return array(
			'kennung' => $kennung,
			'name'    => isset( $sprachen[ $ersatz ] ) ? $sprachen[ $ersatz ] : $ersatz,
			'quelle'  => 'datei',
			'datei'   => $ersatz,
		);
	}

	return array(
		'kennung' => $kennung,
		'name'    => $name,
		'quelle'  => 'fehlt',
		'datei'   => '',
	);
}
