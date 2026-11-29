<?php
/**
 * Was bei der Aktivierung passiert - und vor allem, was nicht.
 *
 * WARUM DIESE DATEI SEIT 0.29.0 EXISTIERT
 *
 * Die Routine stand bis dahin in dt-consent.php. Diese Datei laedt keine
 * Testebene ein: Sie ruft register_activation_hook() und add_action() auf
 * Dateiebene auf und setzt eine laufende WordPress-Installation voraus. Die
 * Folge war, dass die Aktivierung als einzige Stelle des Plugins voellig
 * ungeprueft blieb.
 *
 * Aufgefallen ist das bei EU-6: Die Aktivierung schrieb die deutschen
 * Vorgabetexte in die Datenbank und haette damit die gesamte Uebersetzung
 * wirkungslos gemacht - ein gespeicherter Wert sticht die Vorgabe. Die
 * Korrektur war eine Zeile; dass keine Pruefung sie haelt, war das
 * eigentliche Problem.
 *
 * Der Hook selbst bleibt in dt-consent.php: register_activation_hook()
 * braucht den Pfad der Hauptdatei, und __FILE__ waere hier der falsche.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Legt bei der Aktivierung an, was ohne gespeicherten Wert nicht darstellbar
 * ist - und NUR das.
 *
 * Ein Deaktivieren/Reaktivieren darf eine vom Händler gepflegte Dienste-Liste
 * nicht überschreiben, sonst wäre nach jedem Plugin-Update-Zyklus die gesamte
 * Konfiguration weg (und mit ihr die Grundlage des Nachweisarchivs).
 *
 * DIE VORGABEN WERDEN NICHT GESCHRIEBEN (EU-6).
 *
 * Bis 0.28.0 legte die Aktivierung die deutschen Vorgabetexte und
 * Kategorienamen als Option ab. Das war harmlos, solange es nur eine Sprache
 * gab - und hätte die Übersetzung aus 0.29.0 vollständig wirkungslos gemacht:
 * Ein gespeicherter Wert sticht die Vorgabe, also behielte jede Installation
 * für immer die Sprache, in der sie aktiviert wurde. Übersetzt worden wäre
 * etwas, das niemand mehr liest.
 *
 * dt_consent_get_categories() und dt_consent_get_texts() greifen ohnehin auf
 * die Vorgaben zurück, wenn nichts gespeichert ist. Eine Option, die nur die
 * Vorgabe wiederholt, trägt nichts - sie friert sie ein.
 *
 * Die leere Diensteliste bleibt: Sie ist keine Vorgabe, sondern eine Aussage.
 * Ein frisch installiertes Plugin kennt keine Dienste und blockiert deshalb
 * nichts. Das ist die ehrliche Ausgangslage - ein Plugin, das so tut, als
 * kenne es die Drittdienste einer fremden Website, wäre schlimmer als keines.
 */
function dt_consent_activate() {
	if ( false === get_option( 'dt_consent_services', false ) ) {
		update_option( 'dt_consent_services', array() );
	}

	/*
	 * DER VERGLEICHSWERT MUSS VON ANFANG AN DASTEHEN (EU-8).
	 *
	 * dt_consent_save_configuration() entscheidet über "hat sich der Umfang
	 * geändert", indem es den neuen Hash gegen dt_consent_config_hash hält.
	 * Stand die Option nicht da, war der Vergleichswert die leere
	 * Zeichenkette - und die ist von jedem echten Hash verschieden. Das ERSTE
	 * Speichern einer Installation meldete deshalb immer eine inhaltliche
	 * Änderung und entwertete jede Einwilligung, die Besucher bis dahin
	 * erteilt hatten. Auch dann, wenn kein Feld angefasst wurde.
	 *
	 * DAS IST KEIN EINFRIEREN DER VORGABEN (EU-6). Ein Hash ist kein Text: In
	 * ihn gehen nur Slug und Pflichtstatus der Kategorien, die Dienste und
	 * der GESPEICHERTE Bannertext ein - hier also nichts, was von der Sprache
	 * abhinge. Der Wert ist derselbe, in welcher Sprache auch immer
	 * aktiviert wird.
	 */
	if ( false === get_option( 'dt_consent_config_hash', false ) ) {
		update_option(
			'dt_consent_config_hash',
			dt_consent_config_hash(
				dt_consent_get_categories(),
				dt_consent_get_services(),
				dt_consent_stored_texts()
			)
		);
	}

	/*
	 * Erste Version im Nachweisarchiv festhalten (AK-21) - ab hier ist jede
	 * spätere Änderung nachvollziehbar.
	 *
	 * ───────────────────────────────────────────────────────────────────────
	 * ABER NUR, WENN ES ETWAS FESTZUHALTEN GIBT
	 *
	 * BEFUND VOM 25.10.2026, aus einer Durchsicht der Installation auf
	 * reihenfolge.info: „Version 3 steht zweimal in der Tabelle."
	 *
	 * Hier stand der Aufruf bedingungslos. Diese Funktion läuft bei JEDER
	 * Aktivierung, und sie erhöht die Konfigurationsversion nicht - zu Recht,
	 * denn ein Aktivieren ändert am Umfang der Einwilligung nichts. Folge: Wer
	 * das Plugin deaktiviert und wieder aktiviert, bekommt einen zweiten
	 * Eintrag mit derselben Nummer.
	 *
	 * Zwei Zeilen mit derselben Fassungsnummer sind kein Widerspruch - die
	 * Konfiguration war wirklich dieselbe. Aber ein Nachweis, den jemand einer
	 * Aufsichtsbehörde vorlegt, darf nicht aussehen, als zähle er falsch. Wer
	 * eine doppelte Nummer sieht, traut dem Rest auch nicht mehr.
	 *
	 * Deshalb: Der Eintrag entsteht beim ersten Mal, und danach nur noch,
	 * wenn sich die Konfiguration seit dem letzten Eintrag geändert hat -
	 * etwa, weil jemand sie bei deaktiviertem Plugin in der Datenbank
	 * verändert hat. Dann ist er eine echte Auskunft.
	 */
	if ( dt_consent_archiv_braucht_aktivierungseintrag() ) {
		dt_consent_archive_current_configuration( 'activation' );
	}
}

/**
 * Räumt Texte weg, die nur die Vorgabe wiederholen (EU-8).
 *
 * WARUM ES DAS AUFRÄUMEN BRAUCHT
 *
 * Bis 0.31.1 schrieb jedes Speichern im Backend die vorbelegten Vorgaben als
 * Betreiberwerte fest — auch eines, bei dem kein Feld angefasst wurde. Der
 * Fehler ist behoben (dt_consent_own_texts()), aber die eingefrorenen Werte
 * stehen in jeder Installation, in der jemals gespeichert wurde. Solange sie
 * dort stehen, folgt der Bannertext der Sprache der Seite nicht.
 *
 * DAS AUFRÄUMEN BEWEGT DEN FINGERABDRUCK EINMALIG. Der Bannertext verschwindet
 * aus dt_consent_stored_texts(), und damit ändert sich der Wert, gegen den
 * jeder Besucher geprüft wird — die Besucher werden ein letztes Mal gefragt.
 * Das ist der Preis dafür, dass sie danach nicht mehr bei jedem Speichern
 * gefragt werden. Es gehört in die Fassungsnotiz, nicht in eine Fußnote.
 *
 * IN WELCHER SPRACHE VERGLICHEN WIRD, UND WARUM DAS DIE HEIKLE STELLE IST
 *
 * Eingefroren wurde die Vorgabe in der Sprache, in der gespeichert wurde. Wer
 * nur gegen die AKTUELLE Sprache vergleicht, lässt einen deutsch
 * eingefrorenen Wert auf einer englischen Seite stehen — und der Aufräumer
 * meldete trotzdem Erfolg. Verglichen wird deshalb gegen jede Sprache, für die
 * ein Katalog mitgeliefert wird, und gegen die Quellsprache.
 *
 * Was bleibt: ein Wert, der in einer Sprache eingefroren wurde, die auf dieser
 * Installation nicht mehr verfügbar ist. Der ist von einem selbst
 * geschriebenen Text nicht mehr zu unterscheiden, und im Zweifel gehört er dem
 * Betreiber.
 *
 * @return int Anzahl der entfernten Schlüssel.
 */
function dt_consent_cleanup_frozen_texts() {
	$gespeichert = dt_consent_stored_texts();

	if ( array() === $gespeichert ) {
		return 0;
	}

	$uebrig = dt_consent_own_texts( $gespeichert );

	foreach ( dt_consent_vergleichssprachen() as $locale ) {
		if ( array() === $uebrig ) {
			break;
		}

		// switch_to_locale() gibt false zurück, wenn die Sprache schon steht
		// oder nicht umgestellt werden kann - dann ist auch nichts
		// zurückzustellen.
		if ( ! switch_to_locale( $locale ) ) {
			continue;
		}

		$uebrig = dt_consent_own_texts( $uebrig );

		restore_previous_locale();
	}

	$entfernt = count( $gespeichert ) - count( $uebrig );

	if ( 0 === $entfernt ) {
		return 0;
	}

	/*
	 * UEBER dt_consent_save_configuration() UND NICHT MIT update_option().
	 *
	 * Der Weg schreibt nicht nur die Option, er zieht auch den
	 * Vergleichshash nach, erhöht die Konfigurationsversion und legt einen
	 * Archiveintrag an. Alle drei gehören hierher:
	 *
	 *   Der Hash, weil das Aufräumen sonst EINMAL den Fingerabdruck bewegt
	 *   und das nächste Speichern ihn ein ZWEITES Mal bewegen würde - der
	 *   gespeicherte Vergleichswert beschriebe ja noch die eingefrorenen
	 *   Texte. Die Zusage "ein letztes Mal" wäre gebrochen.
	 *
	 *   Der Archiveintrag, weil das Nachweisarchiv erklären können soll,
	 *   warum an einem bestimmten Tag alle Banner erneut erschienen sind
	 *   (DSK OH DD Rz. 85). Ein Vorgang, der sämtliche Einwilligungen
	 *   berührt, ohne eine Zeile im Archiv, ist genau die Lücke, die das
	 *   Archiv schließen soll.
	 */
	dt_consent_save_configuration(
		dt_consent_get_categories(),
		dt_consent_get_services(),
		$uebrig,
		'upgrade_frozen_texts'
	);

	return $entfernt;
}

/**
 * Die Sprachen, in denen ein eingefrorener Vorgabetext stehen KANN.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM DIESE FUNKTION NICHT MEHR "mitgeliefert" HEISST
 *
 * Sie hiess bis 1.1.3 dt_consent_shipped_locales() und zaehlte die .mo im
 * eigenen Ordner. Seit 1.1.4 liefert die freie Fassung keine mit: Das
 * WordPress-Verzeichnis erzeugt und verteilt Uebersetzungen selbst
 * (Rueckmeldung des Pruefteams vom 02.11.2026, Entscheidung DT am selben Tag).
 *
 * HAETTE MAN DIE FUNKTION SO GELASSEN, WAERE SIE STILL LEER GEWORDEN - und
 * ihr einziger Aufrufer haette aufgehoert zu arbeiten, ohne dass etwas
 * meldet. Das ist genau der Befund, den die Modelldurchsicht am 02.11.2026
 * an dieser Funktion gefunden hat, nur mit einer anderen Ursache: damals ein
 * Muster, das nicht mehr passte, hier ein Ordner, der leer bleibt.
 *
 * WAS JETZT GEZAEHLT WIRD, UND WARUM ES DIE BESSERE FRAGE IST
 *
 * Der Aufraeumer vergleicht einen gespeicherten Text mit der Vorgabe in jeder
 * Sprache, in der er eingefroren worden sein KANN. Das sind nicht die
 * Sprachen, die WIR mitbringen - es sind die Sprachen, die auf DIESER
 * Installation verfuegbar sind. Genau in einer von denen hat der Betreiber
 * gespeichert.
 *
 * get_available_languages() nennt sie: alles, was in WP_LANG_DIR liegt, und
 * dorthin liefert das Verzeichnis die Sprachpakete. Der eigene Ordner kommt
 * dazu, solange dort etwas liegt - in der Kauffassung und bei jeder
 * Installation, die ihre Kataloge noch von Hand hat.
 *
 * @return array<int, string> Locale-Kennungen, etwa "de_DE".
 */
function dt_consent_vergleichssprachen() {
	$locales = function_exists( 'get_available_languages' )
		? (array) get_available_languages()
		: array();

	foreach ( (array) glob( DT_CONSENT_PLUGIN_DIR . 'languages/dt-pm-consent-*.mo' ) as $datei ) {
		$name = basename( $datei, '.mo' );
		$teil = substr( $name, strlen( 'dt-pm-consent-' ) );

		if ( '' !== $teil ) {
			$locales[] = $teil;
		}
	}

	return array_values( array_unique( array_filter( array_map( 'strval', $locales ) ) ) );
}

/**
 * Führt fällige Aufräumarbeiten nach einem Update aus.
 *
 * WARUM AUF "init" UND NICHT AUF "plugins_loaded"
 *
 * Der Aufräumer vergleicht gegen ÜBERSETZTE Vorgaben. Seit 0.31.0 lädt das
 * Plugin seine Textdomain nicht mehr selbst, sondern verlässt sich auf das
 * verzögerte Laden von WordPress — und das steht erst ab "init" bereit. Ein
 * Aufruf davor bekäme die Quelltexte zurück und ließe jeden übersetzten Wert
 * stehen; ab WordPress 6.7 zusätzlich mit einer Warnung im Protokoll.
 *
 * Die Wache davor ist eine einzige Option, und die ist autogeladen — der
 * Normalfall kostet keine zusätzliche Abfrage.
 */
function dt_consent_maybe_upgrade() {
	if ( DT_CONSENT_VERSION === get_option( 'dt_consent_version', '' ) ) {
		return;
	}

	dt_consent_cleanup_frozen_texts();

	/*
	 * Nachtrag fuer Installationen, die vor 0.31.2 aktiviert wurden: Dort
	 * fehlt der Vergleichshash, weil ihn die Aktivierung damals nicht
	 * geschrieben hat. Ohne ihn bliebe das erste Speichern nach dem Update
	 * eine "inhaltliche Aenderung" - genau der Fehler, den dieses Update
	 * behebt.
	 */
	if ( false === get_option( 'dt_consent_config_hash', false ) ) {
		update_option(
			'dt_consent_config_hash',
			dt_consent_config_hash(
				dt_consent_get_categories(),
				dt_consent_get_services(),
				dt_consent_stored_texts()
			)
		);
	}

	update_option( 'dt_consent_version', DT_CONSENT_VERSION );
}

/**
 * Braucht diese Aktivierung einen Archiveintrag?
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * ZWEI FAELLE, IN DENEN DIE ANTWORT JA IST
 *
 *   1. Das Archiv ist leer. Dann ist dies die erste Fassung, und ohne sie
 *      waere spaeter nicht zu sehen, womit angefangen wurde (AK-21).
 *
 *   2. Die Konfiguration unterscheidet sich vom letzten Eintrag. Das kann
 *      passieren, wenn jemand sie bei deaktiviertem Plugin veraendert hat -
 *      ueber die Datenbank, ein Backup oder ein Umzugswerkzeug. Dann ist der
 *      Eintrag eine echte Auskunft.
 *
 * In jedem anderen Fall entstuende eine zweite Zeile mit derselben
 * Fassungsnummer und demselben Inhalt. Siehe die Begruendung oben.
 *
 * VERGLICHEN WIRD DER HASH, NICHT DIE NUMMER. Die Nummer sagt nur, wie oft
 * gespeichert wurde; der Hash sagt, WAS gilt - und genau das soll der Nachweis
 * festhalten.
 *
 * @return bool
 */
function dt_consent_archiv_braucht_aktivierungseintrag() {
	$archiv = dt_consent_get_archive();

	if ( empty( $archiv ) ) {
		return true;
	}

	/*
	 * ──────────────────────────────────────────────────────────────────────────
	 * reset() UND NICHT end(), UND DAS WAR EIN FEHLER (gefunden am 28.11.2026)
	 *
	 * `dt_consent_get_archive()` dreht die Reihenfolge: Die NEUESTE Zeile steht
	 * vorn. `end()` holte damit die AELTESTE - also die erste, die diese
	 * Installation je geschrieben hat.
	 *
	 * Der Kopfkommentar sagt seit immer "unterscheidet sich vom letzten
	 * Eintrag", und genau das war gemeint. Verglichen wurde das Gegenteil: Auf
	 * jeder Installation, deren Konfiguration sich seit dem ersten Eintrag
	 * einmal geaendert hat - also praktisch jeder -, hielt dieser Vergleich den
	 * Stand fuer abweichend und schrieb bei jeder Aktivierung eine weitere
	 * Zeile in den Nachweis.
	 *
	 * Aufgefallen ist es bei einem Prueffall zum Archiv-Hash, nicht durch eine
	 * Meldung. Eine doppelte Zeile im Nachweis sieht aus wie eine Aenderung,
	 * die es nie gab.
	 */
	$letzter = reset( $archiv );

	if ( ! is_array( $letzter ) || ! isset( $letzter['hash'] ) ) {
		return true;
	}

	/*
	 * DIE GESPEICHERTEN TEXTE, NICHT dt_consent_get_texts() (B-1 des zweiten
	 * Laufs der Durchsicht zu 1.2.5).
	 *
	 * Hier stand get_texts(), und damit hing dieser Vergleich an der Sprache:
	 * Die Vorgaben kommen uebersetzt aus dem Katalog. Wer zwischen zwei
	 * Aktivierungen die Sprache des Adminbereichs wechselte, bekam deshalb
	 * eine zweite Archivzeile fuer denselben Stand - gemessen am 28.11.2026.
	 *
	 * Jetzt rechnen alle drei Wege mit demselben: dieser Vergleich, der
	 * Eintrag in dt_consent_archive_current_configuration() und
	 * dt_consent_config_fingerprint().
	 */
	$jetzt = dt_consent_config_hash(
		dt_consent_get_categories(),
		dt_consent_get_services(),
		dt_consent_stored_texts()
	);

	return (string) $letzter['hash'] !== (string) $jetzt;
}
