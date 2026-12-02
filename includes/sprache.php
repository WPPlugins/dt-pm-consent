<?php
/**
 * Sprachvarianten: eine Übersetzung gilt für ihre ganze Sprache.
 *
 * DER FEHLER, DER DIESE DATEI AUSGELÖST HAT (gemessen am 28.09.2026)
 *
 * WordPress sucht zu einer Textdomain genau eine Datei: `<domain>-<locale>.mo`.
 * Für eine Website, die auf **„Deutsch (Sie)"** steht, ist das
 * `dt-pm-consent-de_DE_formal.mo`. Wir liefern `dt-pm-consent-de_DE.mo` - und
 * WordPress fällt für eine Textdomain NICHT von `de_DE_formal` auf `de_DE`
 * zurück. Es findet nichts und nimmt die Quellsprache.
 *
 * Gemessen an einer frischen Installation mit dem Paket 1.0.2, nur die
 * Websitesprache verändert:
 *
 *   WPLANG=de_DE          WordPress: Einstellungen   DT Consent: Übersicht
 *   WPLANG=de_DE_formal   WordPress: Einstellungen   DT Consent: Overview
 *   WPLANG=de_AT          WordPress: Einstellungen   DT Consent: Overview
 *   WPLANG=de_CH          WordPress: Einstellungen   DT Consent: Overview
 *
 * WordPress selbst blieb deutsch, weil sein Kern für jede dieser Varianten
 * eine eigene Übersetzung mitbringt. Wir bringen eine mit, und deshalb sah
 * der Betreiber ein englisches Plugin in einem deutschen Backend.
 *
 * Die Pointe gehört dazu: Unsere deutsche Übersetzung ist durchgehend in der
 * Sie-Form geschrieben. Wer genau die Sprache einstellt, für die sie gemacht
 * ist, bekam sie nicht zu sehen.
 *
 * WAS HIER PASSIERT
 *
 * Zwei Filter. Findet WordPress die gesuchte Datei nicht, bieten sie ihm
 * dieselbe Datei unter dem Namen an, den wir wirklich mitliefern - für die
 * `.mo` des Plugins und für die `.json` des Blockeditors, die denselben
 * Namensaufbau hat und deshalb denselben Fehler hatte.
 *
 * WAS HIER NICHT PASSIERT
 *
 * **Keine Sprache wird erfunden.** Ersetzt wird nur innerhalb derselben
 * Sprache: `de_CH` bekommt unser Deutsch, `fr_FR` bekommt nichts und bleibt
 * englisch. Eine Übersetzung, die wir nicht haben, bleibt eine, die wir
 * nicht haben.
 *
 * **Der Ordner bleibt, wie er ist.** Getauscht wird ausschließlich der
 * Dateiname, nie das Verzeichnis. Das ist wichtig: WordPress fragt zuerst
 * nach `wp-content/languages/plugins/`, erst danach nach unserem eigenen
 * Ordner. Wer dort eine eigene Übersetzung hinterlegt, behält den Vortritt -
 * wir schieben uns nicht davor.
 *
 * NACHTRAG VOM 28.09.2026: DOCH MIT load_plugin_textdomain()
 *
 * Der erste Bau dieser Datei kam ohne den Aufruf aus, mit der Begründung, er
 * suchte dieselbe Datei und fände sie ebenso wenig. Das stimmt - und es geht
 * am Punkt vorbei. Die Filter unten helfen nur, wenn WordPress überhaupt
 * nach unserer Datei fragt, und das tut es von sich aus erst seit 6.7.
 *
 * Gemessen an einer frischen Installation, WordPress 6.6.2, mit dem
 * veröffentlichten Paket 1.0.3:
 *
 *   WPLANG=de_DE          WordPress: Einstellungen   DT Consent: Overview
 *   WPLANG=de_DE_formal   WordPress: Einstellungen   DT Consent: Overview
 *
 * Also englisch, auch bei schlichtem de_DE. Mit dem Aufruf, auf derselben
 * Instanz, beide Zeilen "Übersicht"; ohne ihn wieder "Overview".
 *
 * Deshalb steht er unten wieder da. Er und die Filter tragen zusammen:
 * Der Aufruf sagt WordPress, WO unsere Übersetzungen liegen; die Filter
 * sagen, WELCHE davon für eine Sprachvariante gilt. Einer allein reicht
 * nicht - der Aufruf allein bliebe auf "Deutsch (Sie)" englisch, die Filter
 * allein würden auf altem WordPress nie aufgerufen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Welche Sprache gilt ersatzweise, wenn die gesuchte fehlt?
 *
 * Reine Rechnung, ohne Dateisystem - deshalb ist sie einzeln prüfbar, und
 * deshalb bekommt sie die vorhandenen Sprachen übergeben statt sie zu suchen.
 *
 * DIE REIHENFOLGE IST EINE ENTSCHEIDUNG, KEINE GESCHMACKSFRAGE:
 *
 * 1. Dieselbe Sprache, dieselbe Region, nur ohne Variante:
 *    `de_DE_formal` → `de_DE`. Das ist der nächstliegende Ersatz, denn es
 *    ist dieselbe Region; es unterscheidet sich nur die Anrede.
 * 2. Dieselbe Sprache, andere Region: `de_AT` → `de_DE`. Weiter weg, aber
 *    immer noch dieselbe Sprache. Ein Österreicher liest deutsches Deutsch
 *    lieber als englisches Englisch.
 *
 * Gibt es mehrere Regionen zur Auswahl, gewinnt die alphabetisch erste. Das
 * ist willkürlich, aber es ist BESTIMMT - und eine Auswahl, die vom Zufall
 * der Verzeichnisreihenfolge abhinge, wäre auf zwei Servern verschieden.
 *
 * @param string            $locale    Gesuchte Sprache, z. B. 'de_DE_formal'.
 * @param array<int,string> $vorhanden Mitgelieferte Sprachen, z. B. array( 'de_DE' ).
 * @return string|null Die Sprache, die stattdessen gilt, oder null.
 */
function dt_consent_ersatzsprache( $locale, $vorhanden ) {
	$locale = trim( (string) $locale );

	if ( '' === $locale || array() === $vorhanden ) {
		return null;
	}

	// Was wir selbst haben, wird nicht ersetzt.
	if ( in_array( $locale, $vorhanden, true ) ) {
		return null;
	}

	sort( $vorhanden );

	$teile = explode( '_', $locale );

	// 1. Die Variante fällt weg: de_DE_formal -> de_DE.
	if ( count( $teile ) > 2 ) {
		$ohne_variante = $teile[0] . '_' . $teile[1];

		if ( in_array( $ohne_variante, $vorhanden, true ) ) {
			return $ohne_variante;
		}
	}

	// 2. Dieselbe Sprache, irgendeine Region: de_AT -> de_DE.
	$sprache = $teile[0];

	if ( '' === $sprache ) {
		return null;
	}

	foreach ( $vorhanden as $kandidat ) {
		if ( $kandidat === $sprache || 0 === strpos( $kandidat, $sprache . '_' ) ) {
			return $kandidat;
		}
	}

	return null;
}

/**
 * Die Sprache aus dem Dateinamen, den WordPress gerade sucht.
 *
 * WARUM AUS DEM NAMEN UND NICHT AUS determine_locale()
 *
 * Gefragt ist, welche Datei WordPress in DIESEM Augenblick sucht. Das kann
 * eine andere Sprache sein als die der Website - switch_to_locale() kommt in
 * einer Mail an den Betreiber vor, und der Filter läuft dann für die
 * umgeschaltete Sprache. Der Dateiname sagt es genau; determine_locale()
 * sagte etwas Ähnliches.
 *
 * Zwei Bauarten, beide behandelt:
 *
 *   dt-pm-consent-de_DE.mo
 *   dt-pm-consent-de_DE-b59ed8fd3ffb7d92b6cb3ee2539bc3bf.json
 *
 * Die 32 Hexzeichen der JSON sind der Streuwert des Skriptpfads. Sie werden
 * nicht angefasst - dieselbe Datei, andere Sprache, gleicher Streuwert.
 *
 * @param string $datei  Pfad oder Dateiname.
 * @param string $domain Textdomain.
 * @return string Sprache oder '' wenn der Name nicht passt.
 */
function dt_consent_locale_aus_dateiname( $datei, $domain ) {
	$basis  = basename( (string) $datei );
	$domain = (string) $domain;

	if ( '' === $domain || 0 !== strpos( $basis, $domain . '-' ) ) {
		return '';
	}

	$rest = substr( $basis, strlen( $domain ) + 1 );

	if ( '.mo' === substr( $rest, -3 ) ) {
		return substr( $rest, 0, -3 );
	}

	$treffer = array();

	if ( preg_match( '/^(.+)-[0-9a-f]{32}\.json$/', $rest, $treffer ) ) {
		return $treffer[1];
	}

	return '';
}

/**
 * Welche Sprachen liegen in DIESEM Ordner?
 *
 * Der Ordner ist der, in dem WordPress gerade eine Sprachdatei sucht - also
 * `WP_LANG_DIR/plugins/` bei einem Sprachpaket, `languages/` bei einem von
 * Hand hinterlegten Katalog, `languages-frei/` bei den Katalogen, die die
 * Kauffassung mitbringt.
 *
 * NICHT GEMERKT, und das ist Absicht: `dt_consent_mitgelieferte_sprachen()`
 * merkt sich ihr Ergebnis, weil es je Installation nur einen Ordner gibt.
 * Hier kommen in einer Anfrage mehrere vor - der Kern fragt der Reihe nach
 * WP_LANG_DIR und dann den angemeldeten Pfad. Ein Gedaechtnis gaebe fuer den
 * zweiten Ordner die Antwort des ersten.
 *
 * @param string $ordner Verzeichnis ohne Schrägstrich am Ende.
 * @param string $domain Textdomain.
 * @param string $endung 'mo' oder 'json'.
 * @return array<int, string> Locale-Kennungen.
 */
function dt_consent_sprachen_im_ordner( $ordner, $domain, $endung ) {
	$endung = 'json' === $endung ? 'json' : 'mo';
	// dirname() laesst keinen Trenner am Ende stehen - kein rtrim noetig.
	$ordner = (string) $ordner;

	if ( '' === $ordner ) {
		return array();
	}

	$sprachen = array();

	foreach ( (array) glob( $ordner . '/' . $domain . '-*.' . $endung ) as $pfad ) {
		$locale = dt_consent_locale_aus_dateiname( $pfad, $domain );

		if ( '' !== $locale && ! in_array( $locale, $sprachen, true ) ) {
			$sprachen[] = $locale;
		}
	}

	return $sprachen;
}

/**
 * Die Sprachen, die im Paket wirklich liegen.
 *
 * Gelesen wird der eigene languages-Ordner, einmal je Aufruf zwischen-
 * gespeichert. Es sind zwei Einträge; eine Option dafür anzulegen wäre mehr
 * Verwaltung als Gewinn.
 *
 * @param string $endung 'mo' oder 'json'.
 * @return array<int,string> Sprachen, z. B. array( 'de_DE' ).
 */
function dt_consent_mitgelieferte_sprachen( $endung = 'mo' ) {
	static $gemerkt = array();

	$endung = 'json' === $endung ? 'json' : 'mo';

	if ( isset( $gemerkt[ $endung ] ) ) {
		return $gemerkt[ $endung ];
	}

	$muster  = DT_CONSENT_PLUGIN_DIR . 'languages/dt-pm-consent-*.' . $endung;
	$treffer = glob( $muster );
	$sprachen = array();

	if ( is_array( $treffer ) ) {
		foreach ( $treffer as $pfad ) {
			$locale = dt_consent_locale_aus_dateiname( $pfad, 'dt-pm-consent' );

			if ( '' !== $locale && ! in_array( $locale, $sprachen, true ) ) {
				$sprachen[] = $locale;
			}
		}
	}

	$gemerkt[ $endung ] = $sprachen;

	return $sprachen;
}

/**
 * Baut den Pfad auf dieselbe Datei unter einer anderen Sprache.
 *
 * Nur der Dateiname wird getauscht, das Verzeichnis bleibt - siehe die
 * Begründung im Kopf dieser Datei.
 *
 * @param string $datei  Ursprünglicher Pfad.
 * @param string $domain Textdomain.
 * @param string $alt    Gesuchte Sprache.
 * @param string $neu    Ersatzsprache.
 * @return string Neuer Pfad.
 */
function dt_consent_sprachdatei_umschreiben( $datei, $domain, $alt, $neu ) {
	$verzeichnis = dirname( (string) $datei );
	$basis       = basename( (string) $datei );

	$basis = $domain . '-' . $neu . substr( $basis, strlen( $domain . '-' . $alt ) );

	return '.' === $verzeichnis ? $basis : $verzeichnis . '/' . $basis;
}

/**
 * Der gemeinsame Kern beider Filter.
 *
 * @param string $datei  Pfad, den WordPress sucht.
 * @param string $domain Textdomain.
 * @param string $endung 'mo' oder 'json'.
 * @return string Derselbe Pfad, oder der auf unsere Datei.
 */
function dt_consent_sprachdatei_ersetzen( $datei, $domain, $endung ) {
	if ( 'dt-pm-consent' !== $domain ) {
		return $datei;
	}

	$datei = (string) $datei;

	// Was es gibt, wird genommen. Auch eine Datei, die der Betreiber selbst
	// unter wp-content/languages/plugins/ hinterlegt hat.
	if ( '' === $datei || file_exists( $datei ) ) {
		return $datei;
	}

	$locale = dt_consent_locale_aus_dateiname( $datei, $domain );

	if ( '' === $locale ) {
		return $datei;
	}

	/*
	 * ─────────────────────────────────────────────────────────────────────
	 * GESUCHT WIRD IM ORDNER DER ANGEFRAGTEN DATEI - NICHT IM EIGENEN.
	 *
	 * Hier stand `dt_consent_mitgelieferte_sprachen()`, und die liest den
	 * PLUGIN-EIGENEN Ordner. Bis 1.1.3 war das richtig: Dort lagen die
	 * Kataloge.
	 *
	 * SEIT 1.1.4 LIEGT DORT NICHTS MEHR - das WordPress-Verzeichnis will
	 * keine Kataloge im Paket. Die Liste war damit leer, und
	 * `dt_consent_ersatzsprache()` gibt bei leerer Liste `null` zurueck.
	 * Gemessen am 03.11.2026:
	 *
	 *     Ordner mit Katalogen (Pruefstand)   de_DE_formal -> de_DE
	 *     Ordner nur mit der .pot (Paket)     de_DE_formal -> NULL
	 *
	 * WAS DAS BEIM BETREIBER BEDEUTET: "Deutsch (Sie)", de_AT und de_CH
	 * werden ENGLISCH - auch dann, wenn das Verzeichnis ein deutsches
	 * Sprachpaket liefert. Das ist ein Rueckfall in genau den Fehler, fuer
	 * den dieser Filter gebaut wurde (28.09.2026), und unsere Uebersetzung
	 * ist durchgehend in der Sie-Form geschrieben - sie traefe also gerade
	 * den, fuer den sie gemacht ist.
	 *
	 * Gemeldet hat es die Modelldurchsicht zur Kauffassung. Mein eigener
	 * Prueffall dazu war gruen - weil im Pruefstand die Kataloge noch im
	 * Ordner liegen. Sie sind nur aus dem PAKET ausgeschlossen, nicht aus
	 * dem Repository.
	 *
	 * DER ORDNER DER ANGEFRAGTEN DATEI IST DIE RICHTIGE FRAGE, und zwar
	 * nicht als Notbehelf: `dt_consent_sprachdatei_umschreiben()` schreibt
	 * den Pfad an derselben Stelle um und prueft danach `file_exists`. Die
	 * Entsprechung muss also IM SELBEN Ordner liegen - was woanders liegt,
	 * hilft hier nicht.
	 *
	 * Damit greift der Filter in allen drei Faellen, ohne sie zu kennen:
	 *
	 *   WP_LANG_DIR/plugins/     das Sprachpaket des Verzeichnisses
	 *   languages/               ein von Hand hinterlegter Katalog
	 *   languages-frei/          die Kataloge, die die Kauffassung mitbringt
	 * ─────────────────────────────────────────────────────────────────────
	 */
	/*
	 * ZWEI ORDNER, UND DER ZWEITE IST DER, DEN DAS VERZEICHNIS BELIEFERT.
	 *
	 * Gefragt wird nach einem Pfad, und der liegt bei einer Installation aus
	 * dem Verzeichnis in unserem EIGENEN Ordner - dort steht seit 1.1.4 nur
	 * die .pot. Der Katalog liegt in WP_LANG_DIR/plugins/.
	 *
	 * Beides gehoert also durchprobiert, in dieser Reihenfolge: Was neben der
	 * gefragten Datei liegt, hat Vorrang (so hinterlegt es ein Betreiber von
	 * Hand, und das soll gewinnen), danach der Ordner der Sprachpakete.
	 *
	 * Der zurueckgegebene Pfad darf in einem ANDEREN Ordner liegen als der
	 * gefragte - `load_textdomain()` nimmt jeden Pfad.
	 */
	$ordner = array( dirname( $datei ) );

	if ( defined( 'WP_LANG_DIR' ) ) {
		$ordner[] = WP_LANG_DIR . '/plugins';
	}

	foreach ( $ordner as $ort ) {
		$ersatz = dt_consent_ersatzsprache(
			$locale,
			dt_consent_sprachen_im_ordner( $ort, $domain, $endung )
		);

		if ( null === $ersatz ) {
			continue;
		}

		$kandidat = dt_consent_sprachdatei_umschreiben(
			$ort . '/' . basename( $datei ),
			$domain,
			$locale,
			$ersatz
		);

		if ( file_exists( $kandidat ) ) {
			return $kandidat;
		}
	}

	return $datei;
}

/**
 * Die .mo des Plugins.
 *
 * @param string $mofile Pfad.
 * @param string $domain Textdomain.
 * @return string
 */
function dt_consent_textdomain_mofile( $mofile, $domain ) {
	return dt_consent_sprachdatei_ersetzen( $mofile, $domain, 'mo' );
}

add_filter( 'load_textdomain_mofile', 'dt_consent_textdomain_mofile', 10, 2 );

/**
 * Die .json für die Skripte des Blockeditors.
 *
 * @param string|false $datei  Pfad oder false.
 * @param string       $handle Skript-Kennung.
 * @param string       $domain Textdomain.
 * @return string|false
 */
function dt_consent_script_translation_file( $datei, $handle, $domain ) {
	unset( $handle );

	if ( ! is_string( $datei ) ) {
		return $datei;
	}

	return dt_consent_sprachdatei_ersetzen( $datei, $domain, 'json' );
}

add_filter( 'load_script_translation_file', 'dt_consent_script_translation_file', 10, 3 );

/**
 * Sagt WordPress, wo unsere Übersetzungen liegen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DER AUFRUF WAR AM 02.11.2026 WEG UND IST AM 03.11.2026 ZURUECK
 *
 * Ich hatte ihn entfernt, mit der Begruendung: Die freie Fassung liefert keine
 * Kataloge mehr mit, also gibt es nichts anzumelden. Die Begruendung war
 * richtig und die Folgerung falsch.
 *
 * GEMESSEN am 03.11.2026 im Zwilling, mit Katalogen NUR im Sprachpaket-Ordner
 * und der Website auf "Deutsch (Sie)":
 *
 *     de_DE_formal | Reject all     <- englisch
 *
 * DIE URSACHE, und sie liegt tiefer als der fehlende Katalog:
 *
 * Unser Filter auf `load_textdomain_mofile` kann nur wirken, wenn WordPress
 * ueberhaupt nach einem Pfad FRAGT. Das tut es nur, wenn
 * `WP_Textdomain_Registry::get()` einen Pfad zurueckgibt - und fuer
 * `de_DE_formal` findet der Kern keine Datei. Dann greift sein letzter
 * Zweig:
 *
 *     // If no path is found for the given locale and a custom path has been
 *     // set using load_plugin_textdomain/load_theme_textdomain, use that one.
 *
 * GENAU DIESER ZWEIG hat den Pfad geliefert, und erst dadurch ist unser
 * Filter gefragt worden. Ohne den Aufruf gibt es keinen angemeldeten Pfad,
 * `get()` gibt `false` zurueck, und der Filter laeuft nie.
 *
 * Der Aufruf ist also nicht "die Anmeldung unserer Kataloge" - er ist die
 * Eintrittskarte fuer die Ersatzsprache. Das stand nirgends, und ich habe es
 * beim Entfernen nicht gesehen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * UND DAS PRUEFTEAM ERLAUBT IHN AUSDRUECKLICH
 *
 * Aus der Rueckmeldung vom 02.11.2026, Abschnitt zu
 * `load_plugin_textdomain()`:
 *
 *     "If you still support older WordPress versions you'll need to keep it,
 *      but please make sure to have the function call in a hook such as init
 *      to avoid issues for loading them too early."
 *
 * Wir sagen `Requires at least: 6.2`, und der Aufruf haengt auf `init` mit
 * Prioritaet 0. Die Warnung von Plugin Check bleibt damit stehen - als
 * Warnung, nicht als Fehler, und mit der Erlaubnis des Pruefteams im Rücken.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * AUF "init" UND NICHT FRÜHER
 *
 * Seit 6.7 meldet WordPress eine zu früh geladene Textdomain als Fehler.
 * "init" ist der früheste erlaubte Zeitpunkt, und die Prioritaet 0 laesst ihn
 * vor allem anderen laufen, was sich auf "init" einhaengt - der Aufraeumer
 * `dt_consent_maybe_upgrade()` haengt auf 20 und vergleicht gegen uebersetzte
 * Vorgaben.
 *
 * DER PFAD WIRD BERECHNET, NICHT GESCHRIEBEN. `plugin_basename()` liefert den
 * Ordner so, wie er auf DIESER Installation heisst.
 *
 * @return void
 */
function dt_consent_textdomain_laden() {
	load_plugin_textdomain(
		'dt-pm-consent',
		false,
		dirname( plugin_basename( DT_CONSENT_PLUGIN_DIR . 'dt-consent.php' ) ) . '/languages'
	);
}

add_action( 'init', 'dt_consent_textdomain_laden', 0 );

/**
 * Ein früherer englischer Wortlaut, auf den heutigen gebracht.
 *
 * ──────────────────────────────────────────────────────────────────────────
 * WARUM DAS HIER STEHT — eine verlorene Übersetzung, nicht eine veraltete
 * Formulierung (B-1 der Durchsicht zu 1.2.6 und zu Plus 1.0.5)
 *
 * Ein Dienst aus der Vorlage bekommt seine Texte beim Einrichten KOPIERT, in
 * der Sprache, die damals geladen war. `dt_consent_dienste_angezeigt()`
 * schickt sie bei der Anzeige durch `translate()`; stand dort Englisch, wird
 * daraus auf einer deutschen Seite Deutsch.
 *
 * Das hält nur, solange der gespeicherte englische Satz ein Katalogeintrag
 * ist. Am 30.11.2026 sind drei Speicherdauern berichtigt worden, und damit
 * sind ihre alten Wortlaute aus den Katalogen verschwunden. Gemessen an den
 * beiden `.mo`: 14 Einträge weg, 14 neu. Für diese drei Felder heißt das:
 *
 *   vorher   gespeichert englisch -> Katalog findet ihn -> Seite zeigt Deutsch
 *   nachher  gespeichert englisch -> Katalog findet nichts -> Seite zeigt Englisch
 *
 * Es ging also eine Angabe verloren, die vorher ankam — die teuerste Sorte
 * Fehler und die leiseste. Dass die Berichtigung diese Einrichtungen nicht
 * erreicht, wäre zu verschmerzen; dass sie ihnen das Deutsch nimmt, nicht.
 *
 * WARUM ES EINE ABBILDUNG IST UND KEINE NACHFÜHRUNG
 *
 * Der naheliegende Weg wäre, die gespeicherten Texte einmal umzuschreiben.
 * Dieser hier schreibt nichts: Er setzt den neuen Wortlaut ein, kurz bevor
 * übersetzt wird, und lässt die Option unberührt. Das ist der Unterschied,
 * auf den es ankommt — der Fingerabdruck der Konfiguration entsteht aus dem
 * GESPEICHERTEN Stand (siehe `dt_consent_config_fingerprint()`), und was
 * nicht gespeichert wird, kann ihn nicht bewegen. Keine Einwilligung wird
 * dadurch berührt, und kein Nachweis ändert sich nachträglich.
 *
 * Derselbe Gedanke steht in `tools/glotpress/fuelle_katalog.py` unter
 * `FRUEHERER_WORTLAUT`, eine Ebene weiter hinten: Dort trifft er die
 * Einreichung bei WordPress.org, hier die Anzeige beim Betreiber.
 *
 * NUR DREI PAARE, UND DAS IST GEMESSEN. Von den vierzehn weggefallenen
 * Einträgen sind nur diese drei Felder, die bei der Anzeige übersetzt
 * werden. Die übrigen sind Vorbehalte (`note`) und zwei Texte des
 * Verwaltungsbereichs; `note` geht nie durch `translate()`, dort gibt es
 * also auch nichts zu verlieren.
 *
 * WAS EIGENER WORTLAUT EINES BETREIBERS ANGEHT: Er war nie gleich mit einem
 * ausgelieferten Satz, trifft also keinen Schlüssel und geht unverändert
 * durch — so wie er auch vorher nie übersetzt wurde.
 *
 * @since 1.2.8
 *
 * @param string $text Der gespeicherte Text.
 * @return string Der heutige Wortlaut, oder derselbe Text.
 */
function dt_consent_frueherer_wortlaut( $text ) {
	$paare = array(
		// Google Analytics 4, Speicherdauer. Die alte Angabe nannte eine
		// Dauer, die die Quelle so nicht deckt.
		'2 years for _ga and _ga_<property ID>, 24 hours for _gid.' =>
			'_ga: 2 years. _gid: 24 hours. Google lists both under Google Analytics without saying which version sets them. For _ga_<property ID> its list names 2 years, but only for Analytics 360.',

		// Meta-Pixel, Speicherdauer. Die alte Angabe nannte die
		// Beschriftungen eines Browsers.
		'_fbc: Meta states 90 days. _fbp: Meta states no storage period, neither in the developer documentation nor in its cookie policy (both checked on 2026-08-27). You can read the actual expiry off your own website: open the developer tools, section "Application" or "Storage", then Cookies, column "Expires".' =>
			'_fbc: Meta states 90 days. _fbp: Meta states no storage period, neither in the developer documentation nor in its cookie policy (both checked on 2026-08-27). You can read the actual expiry off your own website: the developer tools of every browser list the cookies of a page with their expiry date.',

		// Polylang, Speicherdauer. "in the delivered state" war holpriges
		// Englisch fuer "by default".
		'pll_language: 1 year in the delivered state. The filter pll_cookie_expiration can change it - check whether that has happened in your installation.' =>
			'pll_language: 1 year by default. The filter pll_cookie_expiration can change it - check whether that has happened in your installation.',
	);

	return isset( $paare[ $text ] ) ? $paare[ $text ] : $text;
}

/**
 * Dienste, wie sie ANGEZEIGT werden — mitgelieferte Texte in der Sprache der
 * Seite, eigene Texte unangetastet.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DAS PROBLEM, UND WARUM DIE ANTWORT SO KURZ IST (DT-321)
 *
 * Beim Übernehmen einer Vorlage werden ihre Texte in die Konfiguration
 * KOPIERT, in der Sprache, die in diesem Augenblick geladen war. Danach blieben
 * sie so: Eine später nachgelieferte Übersetzung erreichte den Dienst nicht
 * mehr. Die Vorlagentexte in weitere Sprachen zu übersetzen hätte für einen
 * bereits eingerichteten Dienst also nichts geändert.
 *
 * Gemessen am 28.11.2026: Die gespeicherten Diensttexte stehen ZEICHENGLEICH
 * als msgid im Katalog, und zwar mit Übersetzung — alle 75, die eine Vorlage
 * in ihren sechs Textfeldern mitbringt. Ein einziger Durchlauf durch
 * translate() macht aus der englischen Kopie den deutschen Satz. Mehr braucht
 * es nicht.
 *
 * Diese Funktion löst davon drei Felder auf, und das sind 51 verschiedene
 * Texte (gemessen am 29.11.2026). Warum nicht alle sechs, steht weiter unten
 * bei „Nur Sätze, keine Namen".
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM DAS EIGENE TEXTE NICHT ANTASTET
 *
 * Ein Text, den der Betreiber selbst geschrieben hat, steht in keinem Katalog.
 * translate() gibt zurück, was es nicht kennt — unverändert. Die Grenze
 * zwischen „von uns" und „von Ihnen" muss also nicht verwaltet werden; sie
 * ergibt sich daraus, dass nur unsere eigenen Texte im Katalog stehen.
 *
 * Es bleibt ein Fall: Wer zufällig Wort für Wort denselben Satz schreibt, den
 * wir mitliefern, bekommt ihn übersetzt. Das ist der Preis dafür, dass diese
 * Funktion 30 Zeilen hat und nicht 600.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * UND WARUM SICH DER FINGERABDRUCK DABEI NICHT BEWEGT
 *
 * Diese Funktion SCHREIBT NICHTS. Sie liefert eine Sicht für die Ausgabe; der
 * Fingerabdruck rechnet weiter mit dem GESPEICHERTEN Text. Deshalb hängt er
 * nicht an der Sprache, und deshalb kostet diese Verbesserung keine Runde
 * Einwilligungen — niemand wird erneut gefragt.
 *
 * Sie darf auch nicht in dt_consent_get_services() wandern: Der Adminbereich
 * muss den gespeicherten Wert im Eingabefeld zeigen. Stünde dort der
 * übersetzte, würde der Betreiber ihn beim nächsten Speichern als eigenen
 * festschreiben.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * NUR SÄTZE, KEINE NAMEN (B-3 der Durchsicht zu 1.2.5)
 *
 * Übersetzt werden `purpose`, `data_transfer` und `duration` — Felder, in
 * denen ganze Sätze stehen. `name` und `provider` bleiben draußen, und das ist
 * nach einer Messung so:
 *
 * Der Katalog dieses Plugins enthält auch kurze Wörter — `Marketing`,
 * `Statistics`, `Necessary`, `Name`. Nennt ein Betreiber seinen Dienst
 * „Marketing", stand im Banner plötzlich „Werbung" (gemessen am 28.11.2026).
 * Bei einem ganzen Satz ist ein solcher Zusammenstoß praktisch
 * ausgeschlossen, bei einem Wort nicht.
 *
 * `provider` trägt ohnehin eine Anschrift — „Google Ireland Limited, Dublin,
 * Ireland" —, und die ist in jeder Sprache dieselbe.
 *
 * Der Preis dafür: Die sieben mitgelieferten Vorlagen mit übersetzbarem Namen
 * zeigen ihn weiter so, wie er beim Einrichten kopiert wurde. Das ist der
 * kleinere Schaden — ein Name, den der Betreiber selbst vergeben hat, darf
 * unter keinen Umständen still etwas anderes werden.
 *
 * @since 1.2.5
 *
 * @param array<int, mixed> $dienste Gespeicherte Dienste.
 * @return array<int, mixed>
 */
function dt_consent_dienste_angezeigt( $dienste ) {
	$felder = array( 'purpose', 'data_transfer', 'duration' );
	$raus   = array();

	foreach ( (array) $dienste as $dienst ) {
		if ( ! is_array( $dienst ) ) {
			// Was in der Option liegt, ist beliebig; eine Zeile, die kein
			// Datensatz ist, geht unveraendert durch.
			$raus[] = $dienst;

			continue;
		}

		foreach ( $felder as $feld ) {
			if ( ! isset( $dienst[ $feld ] ) || ! is_string( $dienst[ $feld ] ) || '' === $dienst[ $feld ] ) {
				continue;
			}

			// Die Marke "keine Angabe" ist ein Bezeichner und wird erst bei
			// der Anzeige aufgeloest - sie hier durch translate() zu schicken
			// hiesse, einen Katalogeintrag fuer "keine-angabe" zu verlangen.
			if ( function_exists( 'dt_consent_is_keine_angabe' ) && dt_consent_is_keine_angabe( $dienst[ $feld ] ) ) {
				continue;
			}

			// ERST DEN FRUEHEREN WORTLAUT NACHZIEHEN, DANN UEBERSETZEN. Ein
			// gespeicherter Satz, dessen englischer Wortlaut inzwischen
			// berichtigt ist, findet sonst keinen Katalogeintrag mehr und
			// bleibt englisch stehen - auf einer deutschen Seite. Begruendung
			// im Kopf von dt_consent_frueherer_wortlaut().
			$wortlaut = dt_consent_frueherer_wortlaut( $dienst[ $feld ] );

			// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText -- Der Text kommt aus der Konfiguration; die Literale stehen in includes/dienste-texte.php.
			$dienst[ $feld ] = translate( $wortlaut, 'dt-pm-consent' );
		}

		$raus[] = $dienst;
	}

	return $raus;
}
