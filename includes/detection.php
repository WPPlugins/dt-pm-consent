<?php
/**
 * Erkennung bekannter Dienste (SPEC FAB-002, Stufe 1, AK-43 bis AK-47).
 *
 * DIE LEITLINIE DIESER DATEI
 *
 * Was das Plugin selbst herausfinden kann, findet es selbst heraus. Was es
 * nicht sicher weiß, sagt es - statt zu raten (SPEC FAB-002 Abschnitt 2).
 *
 * Deshalb gibt es hier zwei Ergebnisse und kein drittes: Ein Dienst ist
 * erkannt und wird mit vollständigen Angaben vorgeschlagen, oder er ist nicht
 * erkannt und wird als unbekannt mit LEEREN Feldern vorgelegt. Es gibt keinen
 * Mittelweg "wahrscheinlich Google irgendwas". Eine falsche Angabe im Banner
 * ist schlechter als eine sichtbare Lücke, weil sie Vollständigkeit
 * vortäuscht - und weil sie am Ende in einem Nachweisarchiv steht, das
 * jemand einer Aufsichtsbehörde vorlegt.
 *
 * ZUM STAND DER DATENBANK
 *
 * Die Liste unten enthält ausschließlich Einträge, deren Angaben an der
 * genannten Quelle nachgelesen wurden. Die Spec sieht 40 bis 60 Einträge vor;
 * bei 16 ist dies eine Grundausstattung, kein fertiger Bestand. Ein Eintrag
 * mehr, der geraten ist, wäre schlechter als zehn Einträge weniger.
 *
 * Wie streng das gemeint ist, zeigt die Gegenliste in
 * dt_consent_signatures_not_included(): 16 aufgenommenen Diensten stehen dort
 * 6 abgelehnte gegenüber. Im Ausbauschritt vom 27.08.2026 kamen auf 9
 * untersuchte Kandidaten 6 Einträge - der sechste erst, nachdem ein Mensch
 * eine Seite geöffnet hat, die maschinell nicht erreichbar war. Wer die
 * Datenbank erweitert, wird diese Quote erleben; sie ist kein Zeichen von
 * Nachlässigkeit, sondern der Maßstab selbst.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Die Erkennungsdatenbank.
 *
 * Pflichtfelder je Eintrag (AK-43, AK-45):
 *   id, name, provider, purpose, duration, third_country, source, checked
 *
 * 'data_transfer' ist KEIN Pflichtfeld (seit 0.37.0). Es trägt, was vorher als
 * zweiter Satz im Zweck stand: was beim Anbieter ankommt und wann. Der Zweck
 * sagt, wozu ein Dienst da ist - das belegt die Selbstdarstellung des
 * Anbieters. Die Übermittlung ist eine Aussage über Verhalten - die belegt ein
 * Dokument, der Quelltext oder eine Messung. Zwei Belegarten, zwei Felder.
 *
 * 'category' ist AUSDRÜCKLICH KEIN Pflichtfeld. Es gibt Dienste, bei denen die
 * Kategorie von der Einrichtung abhängt - der Google Tag Manager ist der
 * Musterfall. Dort bleibt sie leer und 'note' erklärt, warum. Eine geratene
 * Kategorie wäre eine Rechtsauskunft, die dieses Plugin nicht geben darf.
 *
 * 'source' ist eine Belegangabe, keine URL-Pflicht: Ein Gerichtsurteil ist ein
 * ebenso guter Beleg wie eine Herstellerseite.
 *
 * 'checked' ist das Datum, an dem der Eintrag zuletzt an der Quelle geprüft
 * wurde. Speicherdauern und Firmensitze ändern sich; eine Datenbank ohne Datum
 * wird still falsch (SPEC FAB-002 Abschnitt 4.3).
 */
/*
 * EIN PLUGIN, DAS FREMDE SERVER BENENNT, WIRD FUER EINES GEHALTEN, DAS VON
 * IHNEN LAEDT.
 *
 * Plugin Check meldet in dieser Liste PluginCheck.CodeAnalysis.Offloading -
 * "Auslagern von Bildern, JS, CSS oder anderen Skripten auf fremde Server ist
 * unzulaessig". Die Regel ist richtig und trifft hier das Gegenteil dessen,
 * was sie meint: Hier steht keine Adresse, VON DER geladen wird, sondern die
 * Adresse, die AUFGEHALTEN wird - maps.gstatic.com steht in host_patterns,
 * damit das Plugin sie blockiert. Dazu kommen die Quellenangaben, mit denen
 * jeder Eintrag belegt ist (Feld 'source'); sie sind Nachweis, kein Ladeweg.
 *
 * Das Plugin selbst laedt nichts von fremden Servern: kein wp_remote_*, kein
 * curl, kein CDN, alle sechs Einbindungen zeigen auf DT_CONSENT_PLUGIN_URL.
 *
 * Die Ausnahme gilt fuer die ganze Liste und nicht je Zeile, weil sie mit
 * jedem neuen Dienst waechst - eine Ausnahme je Zeile waere beim naechsten
 * Eintrag vergessen.
 */
function dt_consent_service_signatures() {
	static $zwischenspeicher = null;

	if ( null !== $zwischenspeicher ) {
		return $zwischenspeicher;
	}

	$katalog = dt_consent_load_service_catalogue( DT_CONSENT_PLUGIN_DIR . 'data/dienste.json' );

	/**
	 * ERWEITERUNGSPUNKT: der Dienstekatalog.
	 *
	 * Wer einen Dienst kennt, den der mitgelieferte Katalog nicht kennt -
	 * einen regionalen Anbieter, ein eigenes Werkzeug, eine Kennung, die sich
	 * geaendert hat -, traegt ihn hier nach, statt auf die naechste Fassung
	 * dieses Plugins zu warten. Erkennung, Einrichtungshilfe und
	 * Cookie-Erklaerung arbeiten danach mit dem ergaenzten Katalog.
	 *
	 * Der Aufbau eines Eintrags steht in data/dienste.json; ein Eintrag, dem
	 * Pflichtfelder fehlen, wird von der Erkennung uebergangen.
	 *
	 * Gefiltert wird HIER und nicht in dt_consent_load_service_catalogue():
	 * Diese Funktion ist der Weg, den das Plugin nimmt; die Ladefunktion ist
	 * der Weg, den die Pruefung nimmt, und die soll die Datei messen und
	 * nicht das, was jemand angehaengt hat.
	 *
	 * @since 0.38.0
	 *
	 * @param array<int, array<string, mixed>> $katalog Eintraege des Katalogs.
	 */
	/** @var mixed $zwischenspeicher Was ein Fremder zurueckgibt, ist beliebig. */
	$zwischenspeicher = apply_filters( 'dt_consent_service_catalogue', $katalog );

	if ( ! is_array( $zwischenspeicher ) ) {
		$zwischenspeicher = $katalog;
	}

	return $zwischenspeicher;
}

/**
 * Liest den Dienstekatalog aus einer Datei.
 *
 * ALS EIGENE FUNKTION, DAMIT SIE OHNE DAS PLUGIN PRUEFBAR IST. Ein Testfall,
 * der über dt_consent_service_signatures() geht, misst den Zwischenspeicher
 * mit und kann keine zweite Datei vorlegen - etwa eine kaputte.
 *
 * @param string $datei Absoluter Pfad zur JSON-Datei.
 * @return array<int, array<string, mixed>> Die Einträge, Texte übersetzt.
 */
function dt_consent_load_service_catalogue( $datei ) {
	if ( ! is_readable( $datei ) ) {
		/*
		 * KEIN STILLER RUECKFALL AUF EINE LEERE LISTE.
		 *
		 * Ohne Katalog erkennt die Einrichtungshilfe keinen einzigen Dienst
		 * und legt jeden als "unbekannt" mit leeren Feldern vor. Das sieht aus
		 * wie eine Website, auf der nichts Bekanntes laeuft - und ist die
		 * gefaehrlichste Sorte Fehler: eine, die nach einem sauberen Ergebnis
		 * aussieht. Beim Umzug in die Datei ist das der neue Weg, auf dem
		 * etwas schiefgehen kann; also sagt es das Plugin.
		 */
		_doing_it_wrong(
			'dt_consent_service_signatures',
			'The service catalogue data/dienste.json is missing or unreadable. No known service will be recognised.',
			'0.33.0'
		);

		return array();
	}

	/*
	 * wp_json_file_decode() UND NICHT file_get_contents() + json_decode().
	 *
	 * WordPress hat seit 5.9 genau dafuer eine Funktion - sie liest eine
	 * mitgelieferte JSON-Datei, dekodiert sie und meldet einen Fehler ueber
	 * _doing_it_wrong(). Der Plugin-Kopf verlangt 6.2, sie ist also da.
	 *
	 * Der Anlass war eine PHPCS-Warnung: file_get_contents() ist verpoent,
	 * weil es fuer FERNE Adressen missbraucht wird. Hier liegt die Datei im
	 * Paket, die Regel traf also das Falsche - aber die Antwort darauf ist
	 * nicht, sie stumm zu schalten, sondern die Funktion zu nehmen, fuer die
	 * der Fall gedacht ist.
	 */
	$roh = wp_json_file_decode( $datei, array( 'associative' => true ) );

	if ( ! is_array( $roh ) || ! isset( $roh['dienste'] ) || ! is_array( $roh['dienste'] ) ) {
		_doing_it_wrong(
			'dt_consent_service_signatures',
			'The service catalogue data/dienste.json is not valid JSON or has no "dienste" list.',
			'0.33.0'
		);

		return array();
	}

	$eintraege = array();

	foreach ( $roh['dienste'] as $eintrag ) {
		if ( ! is_array( $eintrag ) ) {
			continue;
		}

		$eintraege[] = dt_consent_translate_service_entry( $eintrag );
	}

	return $eintraege;
}

/**
 * Übersetzt die Textfelder eines Katalogeintrags.
 *
 * WARUM DAS HIER MIT translate() UND NICHT MIT __() GESCHIEHT
 *
 * `__()` braucht ein Literal, damit `wp i18n make-pot` es findet. Aus einer
 * Datei gelesene Texte sind keine Literale. Die Texte stehen deshalb ein
 * zweites Mal in includes/dienste-texte.php - erzeugt aus derselben JSON von
 * tools/baue-dienste-texte.php, nur damit make-pot sie einsammeln kann. Diese
 * Datei wird nie ausgeführt.
 *
 * DER PREIS DIESER LOESUNG steht dort im Kopf: Wer die JSON ändert und die
 * Textdatei nicht neu baut, hat einen Katalogtext ohne Übersetzung. Deshalb
 * baut docker/baue-kataloge.sh sie mit, und Wache 5 wird rot, wenn beide
 * auseinanderlaufen.
 *
 * @param array<string, mixed> $eintrag Ein Eintrag, wie er in der Datei steht.
 * @return array<string, mixed>
 */
function dt_consent_translate_service_entry( $eintrag ) {
	$eigennamen = isset( $eintrag['eigennamen'] ) && is_array( $eintrag['eigennamen'] )
		? $eintrag['eigennamen']
		: array();

	foreach ( dt_consent_service_text_fields() as $feld ) {
		if ( in_array( $feld, $eigennamen, true ) ) {
			continue;
		}

		// Die Marke ist ein Bezeichner und wird erst bei der Anzeige
		// aufgeloest - sie durch translate() zu schicken hiesse, einen
		// Katalogeintrag fuer "keine-angabe" zu verlangen.
		if ( dt_consent_is_keine_angabe( isset( $eintrag[ $feld ] ) ? $eintrag[ $feld ] : '' ) ) {
			continue;
		}

		if ( isset( $eintrag[ $feld ] ) && is_string( $eintrag[ $feld ] ) && '' !== $eintrag[ $feld ] ) {
			// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText -- Siehe Kopfkommentar: die Literale stehen in includes/dienste-texte.php.
			$eintrag[ $feld ] = translate( $eintrag[ $feld ], 'dt-pm-consent' );
		}
	}

	/*
	 * UND DAS 'was' AUS 'bringt_mit'. Es steht verschachtelt und wurde beim
	 * ersten Anlauf uebersehen - der Satz "gehoert zu Google Fonts - der
	 * Dienst laedt the font files themselves von dort" waere auf einer
	 * deutschen Installation halb englisch gewesen.
	 */
	if ( ! empty( $eintrag['bringt_mit'] ) && is_array( $eintrag['bringt_mit'] ) ) {
		foreach ( $eintrag['bringt_mit'] as $i => $mitgebracht ) {
			if ( ! empty( $mitgebracht['was'] ) && is_string( $mitgebracht['was'] ) ) {
				// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText -- Siehe Kopfkommentar.
				$eintrag['bringt_mit'][ $i ]['was'] = translate( $mitgebracht['was'], 'dt-pm-consent' );
			}
		}
	}

	return $eintrag;
}

/**
 * Welche Felder eines Katalogeintrags übersetzt werden.
 *
 * NICHT DABEI:
 *
 * 'source' und 'checked' - eine Quellenangabe ist ein Beleg und kein
 * Oberflächentext. Eine übersetzte URL gibt es nicht, und ein übersetztes
 * Prüfdatum wäre ein anderes Datum.
 *
 * 'third_country_name' - es stand auch vorher in keinem `__()`. Der Wert ist
 * heute in allen 16 Einträgen "USA".
 *
 * UND JE EINTRAG DIE LISTE 'eigennamen'. "Google Analytics 4" wurde nie
 * übersetzt, "Google Fonts (loaded externally)" schon - das eine ist ein
 * Produktname, das andere eine Beschreibung. Diese Entscheidung steckte
 * vorher darin, ob im Quelltext ein `__()` stand; sie steht jetzt in der
 * Datei, weil die Datei die Quelle ist. Übernommen wurde sie Eintrag für
 * Eintrag aus dem Stand vor dem Umzug, nicht neu getroffen.
 *
 * @return array<int, string>
 */
function dt_consent_service_text_fields() {
	return array( 'name', 'purpose', 'data_transfer', 'duration', 'provider', 'note' );
}

/**
 * Was NICHT in der Datenbank steht - und warum.
 *
 * Diese Liste ist kein Beiwerk, sondern der Beleg dafür, dass die Datenbank
 * nach einer Regel gepflegt wird: **Eine Speicherdauer wird nie geraten.**
 * Wo ein Anbieter seine Cookienamen oder Dauern nicht veröffentlicht, bekommt
 * er keinen Eintrag - denn ein Eintrag mit erfundenen Zahlen landet über das
 * Banner im Nachweisarchiv und von dort unter Umständen bei einer
 * Aufsichtsbehörde.
 *
 * Ausdrücklich erlaubt ist dagegen die Angabe "Der Anbieter veröffentlicht
 * dazu nichts (geprüft am ...)" - das ist eine überprüfbare Aussage, eine
 * erfundene Zahl nicht. Ein Eintrag scheitert deshalb nicht schon daran, dass
 * eine Dauer fehlt, sondern erst daran, dass die COOKIENAMEN fehlen: Ohne
 * Namen kann das Plugin nichts zuordnen, und ein Eintrag ohne Zuordnung hilft
 * niemandem.
 *
 * Ebenfalls nicht eingetragen wird, was sich nicht prüfen ließ. "Nicht
 * geprüft" und "nicht veröffentlicht" sind zwei verschiedene Aussagen und
 * werden hier auseinandergehalten.
 *
 * Das Meta Pixel stand aus genau diesem Grund kurzzeitig auf dieser Liste: Die
 * Cookie-Richtlinie von Meta ist maschinell nicht abrufbar, war also NICHT
 * GEPRÜFT. Ein Mensch hat sie am 27.08.2026 durchgesehen und dort keine
 * Dauerangabe gefunden. Damit wurde aus "nicht geprüft" ein Prüfergebnis - und
 * der Eintrag gehört in die Datenbank, nicht auf diese Liste. Der Vorgang ist
 * hier festgehalten, weil er zeigt, wofür die Trennung gut ist.
 *
 * | Dienst | Stand 27.08.2026 |
 * |---|---|
 * | Elementor | Die Cookie-Richtlinie gilt nur für elementor.com, nicht für das, was das Plugin auf einer damit gebauten Website setzt. |
 * | Mailchimp | Nennt keine Cookienamen; als einzige Dauer "bis zu einem Jahr" für das Popup-Cookie. |
 *
 * Hotjar stand bis 0.7.0 ebenfalls hier, mit der Begründung "nennt Namen, aber
 * keine Dauern". Nach der oben geschärften Regel ist das kein Ausschlussgrund
 * mehr; der Eintrag ist offen und braucht eine Prüfung der übrigen Felder,
 * bevor er aufgenommen wird.
 *
 * VIER EINTRÄGE SIND MIT 0.33.0 VON DIESER LISTE IN DIE DATENBANK GEWANDERT,
 * UND ZWAR NICHT, WEIL SICH DIE ANBIETER GEÄNDERT HÄTTEN.
 *
 * Klarna, PayPal, Stripe und Google Pay standen hier, weil ihre Dokumente
 * keine Cookienamen nennen - und die Regel lautete: ohne Cookienamen aus dem
 * Anbieterdokument kein Eintrag. Die Regel ist mit Phase 1 genauer gefasst
 * worden, und der Unterschied trägt:
 *
 *     ZUORDNUNGSREGELN  aus Quelltext oder Messung
 *     AUSSAGEN          nur aus dem Anbieterdokument, sonst "keine Angabe"
 *
 * Ein Cookiename ist eine Aussage; ein Host und eine Skriptkennung sind
 * Zuordnungsregeln. Letztere stehen im Quelltext der Erweiterung, die der
 * Händler installiert, und sind dort nachlesbar - gemessen am 11.09.2026 mit
 * docker/messung-zahlungsdienste.sh: 83 Skriptkennungen und 78 fremde
 * Adressen aus fünf Kassen, jede mit Datei und Zeile.
 *
 * Die Einträge tragen deshalb Host und Kennung, aber bei Cookienamen und
 * Speicherdauer "keine Angabe". Das ist mehr wert als kein Eintrag: Der
 * Dienst wird aufgehalten und im Banner benannt, und der Betreiber sieht
 * ausdrücklich, was der Anbieter nicht veröffentlicht.
 *
 * DER PREIS STEHT IM PRÜFBERICHT und wird nicht verschwiegen: Ein Dienst ohne
 * Cookienamen bekommt den Mangel "nicht widerrufbar" (dt_consent_service_defects),
 * denn ein Widerruf kann Cookies nur löschen, die er kennt.
 *
 * Wer einen der verbliebenen ergänzen will, braucht zuerst eine Quelle - nicht
 * zuerst einen Eintrag.
 */
function dt_consent_signatures_not_included() {
	return array(
		'Elementor' => 'Die Cookie-Richtlinie gilt nur für elementor.com, nicht für das Plugin.',
		'Mailchimp' => 'Nennt keine Cookienamen.',
	);
}

/**
 * Die Pflichtfelder aus AK-43 und AK-45, an einer Stelle.
 *
 * Als Positivliste, nicht als Prüfung im Test verstreut (Handbuch Regel 2.3):
 * Wer einen Eintrag ergänzt, sieht hier, was er liefern muss, und der Test
 * schlägt fehl, sobald etwas fehlt.
 */
function dt_consent_signature_required_fields() {
	return array( 'id', 'name', 'provider', 'purpose', 'duration', 'source', 'checked' );
}

/**
 * Trifft ein Skript-Handle ein Muster der Erkennungsdatenbank?
 *
 * Der Vergleich läuft über Wortgrenzen, nicht über strpos(). Das Muster
 * "google-analytics" trifft damit "wp-google-analytics-premium", aber NICHT
 * "notgoogle-analytics-tracker". Trenner werden vorher vereinheitlicht, damit
 * "wp_google_analytics" und "wp-google-analytics" gleich behandelt werden -
 * beide Schreibweisen kommen in freier Wildbahn vor.
 */
function dt_consent_handle_matches( $handle, $pattern ) {
	$normalize = static function ( $value ) {
		$value = preg_replace( '/[^a-z0-9]+/', '-', strtolower( trim( (string) $value ) ) );

		return trim( (string) $value, '-' );
	};

	$handle  = $normalize( $handle );
	$pattern = $normalize( $pattern );

	if ( '' === $handle || '' === $pattern ) {
		return false;
	}

	return false !== strpos( '-' . $handle . '-', '-' . $pattern . '-' );
}

/**
 * Sucht die passende Signatur zu einem Skript (AK-47).
 *
 * Handle ODER Host - eines von beiden genügt. Beides zu verlangen wäre falsch:
 * Ein Shop, der Google Fonts über ein Theme einbindet, hat einen sprechenden
 * Host und ein nichtssagendes Handle; ein Plugin für Analytics hat ein
 * sprechendes Handle und lädt womöglich über den eigenen Host.
 *
 * @return array|null Signatur oder null, wenn nichts passt (AK-44).
 */
function dt_consent_match_signature( $handle, $src, $signatures = null ) {
	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	$host = dt_consent_normalize_host( (string) wp_parse_url( (string) $src, PHP_URL_HOST ) );

	foreach ( $signatures as $signature ) {
		if ( ! empty( $signature['handle_patterns'] ) && is_array( $signature['handle_patterns'] ) ) {
			foreach ( $signature['handle_patterns'] as $pattern ) {
				if ( dt_consent_handle_matches( $handle, $pattern ) ) {
					return $signature;
				}
			}
		}

		if ( '' !== $host && ! empty( $signature['host_patterns'] ) && is_array( $signature['host_patterns'] ) ) {
			foreach ( $signature['host_patterns'] as $candidate ) {
				if ( dt_consent_host_matches( $host, $candidate ) ) {
					return $signature;
				}
			}
		}
	}

	return null;
}

/**
 * Lässt sich dieser Dienst selbst ausliefern? (FAB-028)
 *
 * Aufhalten ist bei Schriften die **zweitbeste** Lösung: Bis zur Einwilligung
 * erscheint die Seite in der Ersatzschrift, danach springt das Layout. Wer
 * die Dateien lokal ausliefert, hat beides nicht — und braucht dafür
 * überhaupt keine Einwilligung, weil kein Drittanbieter mehr beteiligt ist.
 *
 * Der Hinweis gehört an die Dienstzeile und nicht in eine Hilfeseite: Dort
 * sieht ihn der Betreiber in dem Moment, in dem er den Dienst vor sich hat.
 *
 * KEIN MANGEL. Die Blockade greift ja. `dt_consent_service_defects()` meldet
 * deshalb nichts — eine Warnfarbe für etwas, das funktioniert, entwertet die
 * echten Warnungen.
 *
 * Nachgeschlagen wird über die Kennungen, nicht über ein gespeichertes Feld —
 * dieselbe Bauweise und derselbe Grund wie bei
 * `dt_consent_service_blocking_reach()`: Was in der Konfiguration steht,
 * steht im Nachweisarchiv.
 *
 * @param mixed      $service    Ein gespeicherter Dienst.
 * @param array|null $signatures Nur für die Prüfung.
 * @return string Der Hinweistext, oder '' wenn keiner gilt.
 */
function dt_consent_service_selfhost_hint( $service, $signatures = null ) {
	$eigene = dt_consent_service_identifiers( $service );

	if ( empty( $eigene ) ) {
		return '';
	}

	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	foreach ( (array) $signatures as $signature ) {
		if ( empty( $signature['selfhost'] ) ) {
			continue;
		}

		if ( array_intersect( $eigene, dt_consent_signature_identifiers( $signature ) ) ) {
			return isset( $signature['note'] ) ? (string) $signature['note'] : '';
		}
	}

	return '';
}

/**
 * Alle Kennungen eines Dienstes, kleingeschrieben.
 *
 * Ausgelagert, weil zwei Nachschlagefunktionen sie brauchen - und zwei
 * Fassungen derselben Schleife waeren zwei Gelegenheiten, sie
 * auseinanderlaufen zu lassen.
 *
 * @param mixed $service Ein gespeicherter Dienst.
 * @return string[]
 */
function dt_consent_service_identifiers( $service ) {
	if ( ! is_array( $service ) ) {
		return array();
	}

	$eigene = array();

	foreach ( array( 'script_handles', 'script_hosts', 'iframe_hosts' ) as $feld ) {
		if ( ! empty( $service[ $feld ] ) && is_array( $service[ $feld ] ) ) {
			foreach ( $service[ $feld ] as $wert ) {
				$eigene[] = strtolower( trim( (string) $wert ) );
			}
		}
	}

	return $eigene;
}

/**
 * Dasselbe fuer eine Signatur.
 *
 * @param array $signature Eintrag der Erkennungsdatenbank.
 * @return string[]
 */
function dt_consent_signature_identifiers( $signature ) {
	$fremde = array();

	foreach ( array( 'handle_patterns', 'host_patterns', 'iframe_hosts' ) as $feld ) {
		if ( ! empty( $signature[ $feld ] ) && is_array( $signature[ $feld ] ) ) {
			foreach ( $signature[ $feld ] as $wert ) {
				$fremde[] = strtolower( trim( (string) $wert ) );
			}
		}
	}

	return $fremde;
}

/**
 * Die Vorlage zu einem eingetragenen Dienst - oder null.
 *
 * WARUM DER WEG ÜBER DIE KENNUNGEN GEHT UND NICHT ÜBER EINE GESPEICHERTE ID
 *
 * Naheliegend wäre, beim Übernehmen die `signature_id` in den Dienst zu
 * schreiben. Das verbietet `test_display_only_fields_never_reach_the_registry`
 * mit gutem Grund: Was in der Registry steht, geht ins Nachweisarchiv, und
 * dort hat eine interne Kennung unseres Katalogs nichts zu suchen - sie sagt
 * einem Prüfer nichts und bindet den Eintrag an eine Datei, die sich ändert.
 *
 * Also andersherum: Der Dienst trägt Skript-Kennungen und Hosts, und damit
 * lässt sich die Vorlage wiederfinden - mit derselben Erkennung, die sie beim
 * Übernehmen gefunden hat.
 *
 * @param array      $service    Ein eingetragener Dienst.
 * @param array|null $signatures Der Katalog; null holt ihn.
 * @return array|null Die Vorlage, oder null.
 */
function dt_consent_service_template( $service, $signatures = null ) {
	/*
	 * Keine is_array()-Absicherung auf $service. Sie stand hier und war toter
	 * Code - die statische Pruefung hat es gemeldet. Dieselbe Stelle, dieselbe
	 * Sorte Sorgfalt, die keine ist.
	 */
	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	foreach ( array( 'script_handles', 'script_hosts', 'iframe_hosts' ) as $feld ) {
		if ( empty( $service[ $feld ] ) || ! is_array( $service[ $feld ] ) ) {
			continue;
		}

		foreach ( $service[ $feld ] as $wert ) {
			$wert = (string) $wert;

			$treffer = 'script_handles' === $feld
				? dt_consent_match_signature( $wert, '', $signatures )
				: dt_consent_match_signature( '', 'https://' . ltrim( $wert, '/' ), $signatures );

			if ( null !== $treffer ) {
				return $treffer;
			}
		}
	}

	return null;
}

/**
 * Dienste in "Notwendig", deren Vorlage die Kategorie offen lässt.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DER BEFUND, DEN SIE FÄNGT - UND ER IST IM EIGENEN LAUF ENTSTANDEN
 *
 * Sieben Vorlagen lassen die Kategorie ausdrücklich offen, weil sie davon
 * abhängt, WO ein Skript lädt: in der Kasse eines Kunden, der das Verfahren
 * gewählt hat, oder auf jeder Seite des Shops. Die Vorlage sagt das in ihrem
 * Hinweistext, und seit 0.33.2 steht der Satz auch am Auswahlfeld.
 *
 * Beim Abnahmelauf am 11.09.2026 hat der Bearbeiter trotzdem "Notwendig"
 * gewählt - die bequeme Antwort, und genau die, vor der der Text warnt. Ein
 * Hinweis ist eine Bitte; er kann überlesen werden, und er wird es.
 *
 * **Diese Funktion macht daraus einen offenen Punkt.** Sie verbietet nichts:
 * Es kann richtig sein, PayPal als notwendig zu führen - auf einem Shop, der
 * das Skript nur in der Kasse lädt, ist es das womöglich. Sie sagt nur, dass
 * hier eine Entscheidung getroffen wurde, die die Vorlage ausdrücklich NICHT
 * vorwegnehmen wollte, und dass sie begründet gehört.
 *
 * NUR "NOTWENDIG", UND DAS IST DER PUNKT. Wer einen Zahlungsdienst unter
 * "Marketing" führt, hat vielleicht die unpassendste Schublade gewählt - aber
 * der Besucher wird gefragt. "Notwendig" ist die einzige Kategorie, die ohne
 * Einwilligung läuft; nur dort kostet ein Irrtum etwas.
 *
 * @param array      $services   Die eingetragenen Dienste.
 * @param array|null $signatures Der Katalog; null holt ihn.
 * @return array<int, string> Namen der betroffenen Dienste.
 */
function dt_consent_implausible_necessary( $services, $signatures = null ) {
	$namen = array();

	foreach ( (array) $services as $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		$slug = isset( $service['category'] ) ? (string) $service['category'] : '';

		if ( DT_CONSENT_NECESSARY !== $slug ) {
			continue;
		}

		$vorlage = dt_consent_service_template( $service, $signatures );

		if ( null === $vorlage ) {
			continue;
		}

		// Die Vorlage hat sich festgelegt - dann ist nichts zu prüfen.
		if ( '' !== trim( (string) ( isset( $vorlage['category'] ) ? $vorlage['category'] : '' ) ) ) {
			continue;
		}

		$namen[] = isset( $service['name'] ) ? (string) $service['name'] : '';
	}

	return $namen;
}

/**
 * Kann dieses Plugin einen Dienst überhaupt aufhalten? (FAB-026)
 *
 * DER BEFUND, DEN DAS SCHLIESST
 *
 * Google Fonts wird als Stylesheet eingebunden. Das Plugin hängt an
 * `script_loader_tag`, `wp_inline_script_attributes`, `the_content`,
 * `widget_text` und `embed_oembed_html` — an keinem davon kommt ein
 * `<link rel="stylesheet">` vorbei. Die `handle_patterns` der Signatur
 * treffen zwar, aber sie treffen ein **Style**-Handle.
 *
 * Der übernommene Dienst sah damit aus wie jeder andere: in der Liste, im
 * Banner, in der Cookie-Erklärung — **und die Mängelprüfung bestätigte ihn
 * als in Ordnung**, weil `script_handles` gefüllt war. Die Schrift lud bei
 * jedem Aufruf ohne Einwilligung. Gemessen im Browsernachweis vom
 * 04.09.2026 auf stage.dt-pm.eu, ausgerechnet bei dem Dienst, zu dem dieses
 * Plugin ein Urteil zitiert.
 *
 * WARUM DIE HERKUNFT NICHT AM DIENST GESPEICHERT WIRD
 *
 * Naheliegend wäre gewesen, `signature_id` in den Dienst zu schreiben. Das
 * verbietet `test_display_only_fields_never_reach_the_registry` mit gutem
 * Grund: Was in der Konfiguration steht, steht im Nachweisarchiv, und das
 * legt jemand einer Aufsichtsbehörde vor. Dort gehört hin, was dem Besucher
 * vorgelegt wurde — nicht, woher der Eintrag stammt.
 *
 * Nachgeschlagen wird deshalb: Beansprucht der Dienst ein Handle oder einen
 * Host, den eine als nicht aufhaltbar geführte Signatur beansprucht? Das
 * kommt ohne neues Feld aus **und wirkt für Dienste, die vor 0.26.0
 * übernommen wurden** — ein gespeichertes Feld hätte die gerade nicht
 * erreicht.
 *
 * DER PARAMETER $signatures IST FUER DIE PRUEFUNG DA - dieselbe Bauweise wie
 * bei dt_consent_match_signature(). Seit 0.27.0 ist keine mitgelieferte
 * Signatur mehr als nicht aufhaltbar gefuehrt (Google Fonts war die einzige,
 * und die Stilblockade hat sie eingeholt). Ohne den Parameter waere der
 * Mechanismus damit ungeprueft - und beim naechsten Dienst, den dieses Plugin
 * nicht erreicht, faellt genau das wieder auf die Fuesse.
 *
 * @param mixed $service Ein gespeicherter Dienst. Bewusst `mixed`: Der Wert
 *                       kommt aus einer Option und kann nach einer Migration,
 *                       einem Import oder einem Teil-Restore alles Moegliche
 *                       sein. Pruflauf 8 hat gemessen, dass genau das
 *                       Verwaltungsseiten zum weissen Bildschirm macht.
 * @param array|null $signatures Nur fuer die Pruefung.
 * @return array{blockable: bool, note: string}
 */
function dt_consent_service_blocking_reach( $service, $signatures = null ) {
	$frei = array( 'blockable' => true, 'note' => '' );

	if ( ! is_array( $service ) ) {
		return $frei;
	}

	$eigene = dt_consent_service_identifiers( $service );

	if ( empty( $eigene ) ) {
		/*
		 * Ein Dienst ohne jede Kennung haelt ohnehin nichts auf - das meldet
		 * dt_consent_service_defects() bereits als eigenen Mangel. Hier waere
		 * eine zweite Meldung nur Laerm.
		 */
		return $frei;
	}

	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	foreach ( (array) $signatures as $signature ) {
		if ( ! isset( $signature['blockable'] ) || ! empty( $signature['blockable'] ) ) {
			continue;
		}

		if ( array_intersect( $eigene, dt_consent_signature_identifiers( $signature ) ) ) {
			return array(
				'blockable' => false,
				'note'      => isset( $signature['blockable_note'] ) ? (string) $signature['blockable_note'] : '',
			);
		}
	}

	return $frei;
}

/**
 * Macht aus einer Signatur einen Dienst-Vorschlag (AK-43).
 *
 * Der Rückgabewert hat dieselbe Form wie ein Datensatz der Registry, plus die
 * Zusatzfelder known, source, checked und note. Die Zusatzfelder dienen der
 * Anzeige und werden bei der Übernahme abgeschnitten - sie haben in der
 * Registry nichts verloren.
 */
function dt_consent_proposal_from_signature( $signature, $handle ) {
	return array(
		'known'              => true,
		'signature_id'       => isset( $signature['id'] ) ? (string) $signature['id'] : '',
		'id'                 => isset( $signature['id'] ) ? (string) $signature['id'] : '',
		'name'               => isset( $signature['name'] ) ? (string) $signature['name'] : '',
		'category'           => isset( $signature['category'] ) ? (string) $signature['category'] : '',
		'provider'           => isset( $signature['provider'] ) ? (string) $signature['provider'] : '',
		'purpose'            => isset( $signature['purpose'] ) ? (string) $signature['purpose'] : '',
		'data_transfer'      => isset( $signature['data_transfer'] ) ? (string) $signature['data_transfer'] : '',
		'duration'           => isset( $signature['duration'] ) ? (string) $signature['duration'] : '',
		// B-33: Bis 0.37.1 stand hier ! empty() - und die Marke "keine Angabe"
		// ist nicht leer. Elf Vorlagen wurden so zu "Drittland: ja".
		'third_country'      => dt_consent_sanitize_third_country( isset( $signature['third_country'] ) ? $signature['third_country'] : false ),
		'third_country_name' => isset( $signature['third_country_name'] ) ? (string) $signature['third_country_name'] : '',
		// B-31: Bis 0.37.0 fehlte die Garantie hier - und in den beiden
		// Funktionen danach. Angezeigt wurde sie nur, wo niemand uebernahm.
		'garantie'           => isset( $signature['garantie'] ) ? (string) $signature['garantie'] : '',
		'cookies'            => isset( $signature['cookies'] ) && is_array( $signature['cookies'] ) ? array_values( $signature['cookies'] ) : array(),
		'script_handles'     => '' !== (string) $handle ? array( (string) $handle ) : array(),
		'iframe_hosts'       => isset( $signature['iframe_hosts'] ) && is_array( $signature['iframe_hosts'] ) ? array_values( $signature['iframe_hosts'] ) : array(),
		/*
		 * host_patterns wird mituebernommen (D-03, Feldbefund 3).
		 *
		 * Bis 0.22.0 blieb es in der Erkennungsdatenbank stehen: Die Blockade
		 * arbeitete handle-basiert, also brauchte sie es nicht. Seit 0.23.0
		 * wird auch ein <script src> im Beitragstext geprueft, und dafuer ist
		 * genau diese Liste die Grundlage.
		 */
		'script_hosts'       => isset( $signature['host_patterns'] ) && is_array( $signature['host_patterns'] ) ? array_values( $signature['host_patterns'] ) : array(),
		'inline_script'      => '',
		'source'             => isset( $signature['source'] ) ? (string) $signature['source'] : '',
		'checked'            => isset( $signature['checked'] ) ? (string) $signature['checked'] : '',
		'note'               => isset( $signature['note'] ) ? (string) $signature['note'] : '',
		// FAB-026: Kann dieser Dienst ueberhaupt aufgehalten werden? Fehlt die
		// Angabe, gilt "ja" - das ist der Normalfall.
		'blockable'          => ! isset( $signature['blockable'] ) || ! empty( $signature['blockable'] ),
		'blockable_note'     => isset( $signature['blockable_note'] ) ? (string) $signature['blockable_note'] : '',
		/*
		 * Setzt dieser Dienst ueberhaupt Cookies? Fehlt die Angabe, gilt
		 * "unbekannt" - und unbekannt ist NICHT "keine". Nur ein Eintrag, der
		 * es selbst belegt, traegt hier true.
		 */
		'sets_no_cookies'    => ! empty( $signature['sets_no_cookies'] ),
	);
}

/**
 * Der Vorschlag für einen NICHT erkannten Dienst (AK-44).
 *
 * Alle inhaltlichen Felder bleiben leer. Insbesondere wird kein Name aus dem
 * Handle abgeleitet: "wp-rocket-lazyload" ist kein Anbietername, und ein
 * halbgarer Vorschlag im Namensfeld wird erfahrungsgemäß bestätigt, statt
 * überschrieben zu werden.
 */
function dt_consent_proposal_for_unknown( $handle ) {
	return array(
		'known'              => false,
		'signature_id'       => '',
		'id'                 => '',
		'name'               => '',
		'category'           => '',
		'provider'           => '',
		'purpose'            => '',
		'data_transfer'      => '',
		'duration'           => '',
		'third_country'      => false,
		'third_country_name' => '',
		'garantie'           => '',
		'cookies'            => array(),
		'script_handles'     => '' !== (string) $handle ? array( (string) $handle ) : array(),
		'iframe_hosts'       => array(),
		'sets_no_cookies'    => false,
		'inline_script'      => '',
		'source'             => '',
		'checked'            => '',
		'note'               => '',
	);
}

/**
 * Hängt an jede offene Inventarzeile ihren Vorschlag.
 *
 * Auch diese Funktion schreibt nichts. Der Übergang von "vorgeschlagen" zu
 * "gilt" passiert ausschließlich in admin/setup-page.php nach ausdrücklicher
 * Bestätigung (AK-46).
 */
function dt_consent_build_proposals( $rows, $signatures = null ) {
	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	$out = array();

	foreach ( $rows as $row ) {
		$handle    = isset( $row['handle'] ) ? (string) $row['handle'] : '';
		$src       = isset( $row['src'] ) ? (string) $row['src'] : '';
		$signature = dt_consent_match_signature( $handle, $src, $signatures );

		$row['proposal'] = null === $signature
			? dt_consent_proposal_for_unknown( $handle )
			: dt_consent_proposal_from_signature( $signature, $handle );

		$out[] = $row;
	}

	return $out;
}

/**
 * Sucht die Signatur zu einem gefundenen Cookienamen.
 *
 * Damit wird aus einem nackten "sbjs_current" ein Vorschlag mit Anbieter,
 * Zweck, Speicherdauer und Beleg - genau wie bei einem erkannten Skript. Ohne
 * diese Zuordnung müsste der Betreiber selbst wissen, wozu ein Cookie gehört,
 * und das weiß er in aller Regel nicht. Er sieht ja nur den Namen.
 *
 * Der Vergleich benutzt dieselben Musterregeln wie das Banner
 * (dt_consent_cookie_is_declared in includes/collector.php): Stern und
 * Unterstrich am Ende sind Präfixe, alles andere trifft genau.
 */
function dt_consent_signature_for_cookie( $name, $signatures = null ) {
	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	foreach ( $signatures as $signature ) {
		if ( empty( $signature['cookies'] ) || ! is_array( $signature['cookies'] ) ) {
			continue;
		}

		if ( dt_consent_cookie_is_declared( $name, $signature['cookies'] ) ) {
			return $signature;
		}
	}

	return null;
}

/**
 * Braucht diese Zeile eine Entscheidung?
 *
 * Zwei Fälle, und nur zwei:
 *
 * 1. **Fremder Server.** Nur hier verlassen überhaupt Daten das Haus - schon
 *    das Abrufen einer Datei überträgt die IP-Adresse des Besuchers. Das ist
 *    der einzige Fall, der aus sich heraus einwilligungsbedürftig sein kann.
 * 2. **Erkannter Dienst.** Ein Skript vom eigenen Server kann trotzdem Cookies
 *    setzen - die WooCommerce-Auftragszuordnung ist der Musterfall. Deshalb
 *    zählt jeder Treffer der Erkennungsdatenbank dazu, unabhängig vom Host.
 *
 * Alles andere - der WordPress-Kern, das Design, ein Plugin vom eigenen
 * Server ohne Treffer - ist für die Einwilligung ohne Belang, solange es
 * nichts an Dritte sendet. Es verschwindet deshalb nicht, aber es tritt in
 * die zweite Reihe.
 *
 * Das ist eine Anzeigeentscheidung und ausdrücklich KEINE Rechtsauskunft: Die
 * zweite Reihe bleibt vollständig einsehbar und übernehmbar. Ein Theme, das
 * ein eigenes Zählskript vom eigenen Server lädt, steht dort - und muss von
 * einem Menschen erkannt werden. Diese Grenze gehört in die readme.txt.
 */
function dt_consent_row_needs_attention( $row ) {
	if ( isset( $row['origin'] ) && 'external' === $row['origin'] ) {
		return true;
	}

	return ! empty( $row['proposal']['known'] );
}

/**
 * Teilt die Zeilen in "braucht eine Entscheidung" und "alles Weitere".
 */
function dt_consent_split_rows( $rows ) {
	$attention = array();
	$rest      = array();

	foreach ( $rows as $row ) {
		if ( dt_consent_row_needs_attention( $row ) ) {
			$attention[] = $row;
		} else {
			$rest[] = $row;
		}
	}

	return array(
		'attention' => $attention,
		'rest'      => $rest,
	);
}

/**
 * Schneidet einen Vorschlag auf das zu, was die Registry kennt.
 *
 * Positivliste statt unset() der Zusatzfelder: Käme später ein weiteres
 * Anzeigefeld dazu, landete es sonst still in der gespeicherten Konfiguration -
 * und von dort im Nachweisarchiv.
 */
function dt_consent_proposal_to_service( $proposal ) {
	$keys = array(
		'id',
		'name',
		'category',
		'provider',
		'purpose',
		'data_transfer',
		'duration',
		'third_country',
		'third_country_name',
		'garantie',
		'cookies',
		'script_handles',
		'iframe_hosts',
		'script_hosts',
		'inline_script',
		'sets_no_cookies',
	);

	$service = array();

	foreach ( $keys as $key ) {
		if ( 'third_country' === $key ) {
			// B-33: dreiwertig. Hier stand dasselbe ! empty() wie im Vorschlag.
			$service[ $key ] = dt_consent_sanitize_third_country( isset( $proposal[ $key ] ) ? $proposal[ $key ] : false );
			continue;
		}

		if ( in_array( $key, array( 'cookies', 'script_handles', 'iframe_hosts', 'script_hosts' ), true ) ) {
			$service[ $key ] = isset( $proposal[ $key ] ) && is_array( $proposal[ $key ] )
				? array_values( $proposal[ $key ] )
				: array();
			continue;
		}

		if ( 'sets_no_cookies' === $key ) {
			// Ein Wahrheitswert, kein Text: (string) true waere "1".
			$service[ $key ] = ! empty( $proposal[ $key ] );
			continue;
		}

		$service[ $key ] = isset( $proposal[ $key ] ) ? (string) $proposal[ $key ] : '';
	}

	return $service;
}

/**
 * Welcher bekannte Dienst bringt diesen Fremdserver mit?
 *
 * DAS PROBLEM, DAS SIE LÖST
 *
 * Der Prüfbericht meldet einen neuen Fremdserver und nennt ihn beim Namen -
 * `fonts.gstatic.com` etwa. Der Betreiber hat diesen Server nie eingerichtet;
 * er hat ein Plugin installiert, und das Plugin lädt von dort. Ohne
 * Zuordnung steht der Server als unbekannter Fund da, und der Betreiber sucht
 * ihn in einer Liste, in der er nicht vorkommt.
 *
 * Das Feld `bringt_mit` im Katalog hält fest, welche WEITEREN Server ein
 * Dienst nachlädt. Der Bericht sagt dann "gehört zu Google Fonts" statt
 * "unbekannt".
 *
 * ES IST EIN EIGENES FELD UND KEIN host_pattern. Ein host_pattern führt zur
 * BLOCKADE; hier geht es um die ZUORDNUNG. Beides zu vermischen hiesse, dass
 * jede Zuordnung nebenbei etwas aufhält - und dass ein Betreiber, der die
 * Zuordnung will, die Blockade mitkauft.
 *
 * @return array<string, array{dienst: string, was: string}> Host => Zuordnung.
 */
function dt_consent_brought_hosts() {
	static $verzeichnis = null;

	if ( null !== $verzeichnis ) {
		return $verzeichnis;
	}

	$verzeichnis = array();

	foreach ( dt_consent_service_signatures() as $eintrag ) {
		if ( empty( $eintrag['bringt_mit'] ) || ! is_array( $eintrag['bringt_mit'] ) ) {
			continue;
		}

		foreach ( $eintrag['bringt_mit'] as $mitgebracht ) {
			if ( empty( $mitgebracht['host'] ) ) {
				continue;
			}

			$verzeichnis[ strtolower( (string) $mitgebracht['host'] ) ] = array(
				'dienst' => isset( $eintrag['name'] ) ? (string) $eintrag['name'] : '',
				'was'    => isset( $mitgebracht['was'] ) ? (string) $mitgebracht['was'] : '',
			);
		}
	}

	return $verzeichnis;
}

/**
 * Der Satz, mit dem der Prüfbericht einen mitgebrachten Server benennt.
 *
 * Leerer Rückgabewert heisst: Dieser Host gehört zu keinem bekannten Dienst -
 * dann bleibt es beim bisherigen Verhalten, und der Bericht meldet ihn als
 * das, was er ist: einen Fund ohne Zuordnung.
 *
 * @param string $host Ein Hostname aus der Aufnahme.
 * @return string
 */
function dt_consent_brought_host_hint( $host ) {
	$verzeichnis = dt_consent_brought_hosts();
	$host        = strtolower( trim( (string) $host ) );

	if ( ! isset( $verzeichnis[ $host ] ) ) {
		return '';
	}

	$eintrag = $verzeichnis[ $host ];

	if ( '' === $eintrag['was'] ) {
		/* translators: %s: Name eines bekannten Dienstes. */
		return sprintf( __( 'Belongs to %s - the service loads from there as well.', 'dt-pm-consent' ), $eintrag['dienst'] );
	}

	/* translators: 1: Name eines bekannten Dienstes, 2: was von dort geladen wird. */
	return sprintf( __( 'Belongs to %1$s - the service loads %2$s from there.', 'dt-pm-consent' ), $eintrag['dienst'], $eintrag['was'] );
}
