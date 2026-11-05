<?php
/**
 * Die wiederkehrende Prüfung (FAB-004 Abschnitt 4b, AK-58 und AK-59).
 *
 * WOZU ES SIE GIBT
 *
 * Die Einrichtungshilfe beantwortet die Frage "was ist da?" - einmal, beim
 * Einrichten. Sie beantwortet nicht die Frage, die danach jahrelang gilt:
 * "hat sich etwas geändert?"
 *
 * Und es ändert sich etwas, ohne dass jemand es merkt. Ein Plugin-Update
 * bindet plötzlich eine Schriftart von einem fremden Server ein. Ein
 * Zahlungsanbieter tauscht sein Skript aus. Jemand hängt einen neuen Tag in
 * den Tag-Manager. In all diesen Fällen läuft danach etwas, das in keiner
 * Dienste-Liste steht - und das Banner behauptet weiter Vollständigkeit.
 *
 * DIE ZWEI REGELN DIESER DATEI
 *
 * 1. **Die Prüfung ändert nichts.** Sie vergleicht und berichtet. Insbesondere
 *    löscht "nicht mehr gesehen" keinen Dienst: Ein Skript fehlt im Vergleich
 *    auch dann, wenn der Betreiber diesmal einfach die Kasse nicht aufgerufen
 *    hat. Eine Automatik, die daraufhin Einträge entfernt, würde eine
 *    vollständige Konfiguration still ausdünnen - und niemand merkte es, bis
 *    eine Aufsichtsbehörde fragt.
 *
 * 2. **Die erste Prüfung meldet keine Änderung.** Ohne Vorgänger gibt es
 *    nichts zu vergleichen. Alles als "neu" auszuweisen wäre bequem und
 *    falsch: Der Betreiber sähe vierzig rote Zeilen für einen Zustand, den er
 *    gerade selbst eingerichtet hat, und lernte daraus, den Bericht zu
 *    ignorieren.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nach wie vielen Tagen die Prüfung als fällig gilt.
 *
 * 30 Tage ist der Takt der kostenlosen Fassung (FAB-003). Die bezahlte
 * Fassung setzt hier später einen kürzeren Wert und nimmt dem Betreiber das
 * Auslösen ab - die Prüfung selbst ist in beiden Fassungen dieselbe.
 */
define( 'DT_CONSENT_SCAN_INTERVAL_DAYS', 30 );

/**
 * Wie lange ein weggeklickter Hinweis wegbleibt.
 *
 * Sieben Tage, und das ist ein Kompromiss mit Ansage: Ein Hinweis, der beim
 * nächsten Seitenaufruf wieder dasteht, ist nicht wegklickbar. Einer, der nie
 * wiederkommt, macht die Erinnerung wertlos - und die Erinnerung ist der
 * einzige Grund, warum die Prüfung nach einem Jahr noch stattfindet.
 */
define( 'DT_CONSENT_SCAN_SNOOZE_DAYS', 7 );

/**
 * Was ein Scan überhaupt sehen kann, als vergleichbare Menge.
 *
 * Drei Mengen, weil es drei verschiedene Fundarten sind und eine Änderung in
 * jeder von ihnen etwas anderes bedeutet:
 *
 *   - **scripts**: Kennungen aus der Aufnahme (Stufe 1). Eine neue Kennung
 *     heißt: Ein Plugin oder das Design lädt etwas, das vorher nicht da war.
 *   - **hosts**: Fremde Server aus dem Sammler (Stufe 2). Ein neuer Host ist
 *     der ernsteste Fall - dort verlassen Daten das Haus.
 *   - **cookies**: Cookienamen aus dem Sammler. Ein neuer Name heißt: Es wird
 *     etwas auf dem Endgerät gespeichert, das in keiner Erklärung steht.
 *
 * Die Mengen sind sortiert und doppelfrei, damit ein Vergleich zweier
 * Aufnahmen nicht an der Reihenfolge scheitert.
 */
function dt_consent_scan_snapshot( $inventory, $collection ) {
	$scripts = array();
	$hosts   = array();
	$cookies = array();

	foreach ( (array) $inventory as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}

		$handle = isset( $entry['handle'] ) ? trim( (string) $entry['handle'] ) : '';

		if ( '' !== $handle ) {
			$scripts[ $handle ] = true;
		}
	}

	foreach ( (array) $collection as $record ) {
		if ( ! is_array( $record ) ) {
			continue;
		}

		if ( ! empty( $record['hosts'] ) && is_array( $record['hosts'] ) ) {
			foreach ( $record['hosts'] as $host ) {
				$host = dt_consent_normalize_host( $host );

				if ( '' !== $host ) {
					$hosts[ $host ] = true;
				}
			}
		}

		if ( ! empty( $record['cookies'] ) && is_array( $record['cookies'] ) ) {
			foreach ( $record['cookies'] as $name ) {
				$name = trim( (string) $name );

				if ( '' !== $name ) {
					$cookies[ $name ] = true;
				}
			}
		}
	}

	$sort = static function ( $set ) {
		$list = array_keys( $set );
		sort( $list, SORT_STRING );

		return $list;
	};

	return array(
		'scripts' => $sort( $scripts ),
		'hosts'   => $sort( $hosts ),
		'cookies' => $sort( $cookies ),
	);
}

/**
 * Vergleicht zwei Aufnahmen (AK-58).
 *
 * Rückgabe je Menge: new, gone, unchanged - jeweils sortierte Namenslisten.
 *
 * "gone" heißt ausdrücklich **nicht mehr gesehen**, nicht "entfernt". Der
 * Unterschied ist keine Wortklauberei: Der Sammler sieht nur, was der
 * Betreiber diesmal aufgerufen hat. Wer die Kasse nicht besucht, verliert
 * jeden Fund der Kasse - und ein Bericht, der daraus "entfernt" macht, lügt.
 */
function dt_consent_compare_snapshots( $before, $after ) {
	$result = array();

	foreach ( array( 'scripts', 'hosts', 'cookies' ) as $kind ) {
		$old = isset( $before[ $kind ] ) && is_array( $before[ $kind ] ) ? $before[ $kind ] : array();
		$new = isset( $after[ $kind ] ) && is_array( $after[ $kind ] ) ? $after[ $kind ] : array();

		$added   = array_values( array_diff( $new, $old ) );
		$removed = array_values( array_diff( $old, $new ) );
		$same    = array_values( array_intersect( $new, $old ) );

		sort( $added, SORT_STRING );
		sort( $removed, SORT_STRING );
		sort( $same, SORT_STRING );

		$result[ $kind ] = array(
			'new'       => $added,
			'gone'      => $removed,
			'unchanged' => $same,
		);
	}

	return $result;
}

/**
 * Zählt die Änderungen über alle drei Mengen.
 */
function dt_consent_count_changes( $changes ) {
	$new  = 0;
	$gone = 0;

	foreach ( array( 'scripts', 'hosts', 'cookies' ) as $kind ) {
		$new  += isset( $changes[ $kind ]['new'] ) ? count( $changes[ $kind ]['new'] ) : 0;
		$gone += isset( $changes[ $kind ]['gone'] ) ? count( $changes[ $kind ]['gone'] ) : 0;
	}

	return array(
		'new'  => $new,
		'gone' => $gone,
	);
}

/**
 * Der vollständige Prüfbericht (AK-58).
 *
 * Er enthält zwei Teile, die nicht verwechselt werden dürfen:
 *
 *   - **changes**: was sich seit der letzten Prüfung geändert hat. Bei der
 *     ersten Prüfung leer, und 'first' ist dann true.
 *   - **open**: was JETZT offen ist, unabhängig von jeder Änderung. Ein Host
 *     ohne Dienst bleibt ein Host ohne Dienst, auch wenn er seit einem Jahr
 *     unverändert dasteht. Ohne diesen Teil würde ein Bericht "keine
 *     Änderungen" ausgeben, während seit dem ersten Tag drei Dienste fehlen.
 *
 * Die Funktion schreibt nichts. Das Speichern übernimmt der Handler.
 *
 * @param array    $inventory  Rohaufnahme (handle, src).
 * @param array    $collection Sammlung des Sammlers.
 * @param array    $services   Eingetragene Dienste.
 * @param array|null $previous Vorherige Aufnahme oder null.
 * @param int      $now        Zeitstempel dieser Prüfung.
 * @param string|null $site_host Eigener Hostname; null ermittelt ihn selbst.
 *                               Als Parameter, damit die Funktion ohne
 *                               WordPress prüfbar bleibt.
 */
function dt_consent_build_scan_report( $inventory, $collection, $services, $previous, $now, $site_host = null, $categories = null ) {
	$snapshot = dt_consent_scan_snapshot( $inventory, $collection );
	$first    = ! is_array( $previous ) || empty( $previous );

	$changes = $first
		? dt_consent_compare_snapshots( $snapshot, $snapshot )
		: dt_consent_compare_snapshots( $previous, $snapshot );

	$findings = dt_consent_classify_findings( $collection, $services, $inventory );
	$cookies  = dt_consent_classify_cookies( $collection, $services );

	// B-34: Dienste ohne gueltige Kategorie sind offen, auch wenn jeder Fund
	// zugeordnet ist - sie blockieren und koennen nie freigegeben werden.
	$ohne_kategorie = 0;

	foreach ( (array) $services as $service ) {
		if ( is_array( $service ) && dt_consent_service_without_valid_category( $service, $categories ) ) {
			$ohne_kategorie++;
		}
	}

	// Offene Skripte: alles aus der Aufnahme, was noch keinem Dienst gehört.
	$open_scripts = dt_consent_open_inventory_rows(
		dt_consent_build_inventory(
			$inventory,
			$services,
			null === $site_host ? dt_consent_scan_site_host() : (string) $site_host
		)
	);

	$report = array(
		'time'     => (int) $now,
		'first'    => $first,
		'snapshot' => $snapshot,
		'changes'  => $changes,
		'counts'   => dt_consent_count_changes( $changes ),
		'open'     => array(
			'scripts'     => count( $open_scripts ),
			'addressable' => count( $findings['addressable'] ),
			'unreachable' => count( $findings['unreachable'] ),
			'cookies'     => count( $cookies['undeclared'] ),
			'uncategorised' => $ohne_kategorie,
		),
	);

	/**
	 * ERWEITERUNGSPUNKT: ein fertiger Pruefbericht.
	 *
	 * Wer die Website nicht nur ansehen, sondern beobachten will, haengt sich
	 * hier an: Der Bericht sagt, was sich seit dem letzten Lauf geaendert hat
	 * und was offen ist. Ein Fremder schickt ihn an sein eigenes
	 * Ueberwachungs- oder Ticketsystem, schreibt ihn in ein Protokoll oder
	 * loest eine Nachricht aus, wenn eine der Zahlen unter 'open' steigt.
	 *
	 * Die Aktion laeuft, wo immer ein Bericht entsteht - heute beim Aufruf des
	 * Pruefungs-Tabs, und in jedem eigenen Zeitplan, der diese Funktion
	 * aufruft.
	 *
	 * NUR LESEN. Der Bericht geht als Kopie hinein; wer ihn aendert, aendert
	 * nichts an dem, was angezeigt wird. Das ist Absicht: Ein Bericht, den ein
	 * Dritter umschreiben kann, ist als Nachweis nichts wert.
	 *
	 * @since 0.38.0
	 *
	 * @param array<string, mixed> $report Der fertige Bericht.
	 */
	do_action( 'dt_consent_scan_report', $report );

	return $report;
}

/**
 * Der eigene Hostname, getrennt gehalten für die Tests.
 *
 * admin/setup-page.php hat mit dt_consent_own_host() dieselbe Funktion, wird
 * aber nur im Adminbereich geladen. Diese Datei läuft auch im Frontend.
 */
function dt_consent_scan_site_host() {
	return dt_consent_normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/**
 * Ist eine Prüfung fällig?
 *
 * Ohne je gelaufene Prüfung: ja. Das ist Absicht - der Betreiber soll den
 * Bericht einmal gesehen haben, bevor er sich auf ihn verlässt.
 */
function dt_consent_scan_is_due( $last_time, $now, $days = DT_CONSENT_SCAN_INTERVAL_DAYS ) {
	$last_time = (int) $last_time;

	if ( $last_time <= 0 ) {
		return true;
	}

	return ( (int) $now - $last_time ) >= ( (int) $days * DAY_IN_SECONDS );
}

/**
 * Soll die Erinnerung angezeigt werden? (AK-59)
 *
 * Drei Bedingungen, alle drei nötig:
 *   1. Die Prüfung ist fällig.
 *   2. Der Hinweis wurde nicht kürzlich weggeklickt.
 *   3. Wir sind auf einer Seite dieses Plugins - geprüft vom Aufrufer.
 *
 * Punkt 3 ist keine Höflichkeit, sondern Richtlinie 11 des
 * WordPress-Verzeichnisses: Hinweise eines Plugins gehören auf dessen eigene
 * Seiten und nicht in fremde Bildschirme.
 */
function dt_consent_scan_reminder_is_due( $last_time, $dismissed_at, $now ) {
	if ( ! dt_consent_scan_is_due( $last_time, $now ) ) {
		return false;
	}

	$dismissed_at = (int) $dismissed_at;

	if ( $dismissed_at <= 0 ) {
		return true;
	}

	return ( (int) $now - $dismissed_at ) >= ( DT_CONSENT_SCAN_SNOOZE_DAYS * DAY_IN_SECONDS );
}

/**
 * Gehört diese Adminseite zu diesem Plugin?
 *
 * Eigene Funktion und nicht inline, damit sie prüfbar ist: Ein Tippfehler
 * hier hieße, dass unser Hinweis auf fremden Seiten erscheint - genau das,
 * was Richtlinie 11 untersagt.
 */
function dt_consent_is_own_admin_page( $page ) {
	$page = (string) $page;

	if ( '' === $page ) {
		return false;
	}

	return 'dt-consent' === $page || 0 === strpos( $page, 'dt-consent-' );
}

/**
 * Die Prüfung selbst — ohne Formular, ohne Weiterleitung, ohne Rechteprüfung.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM DAS EINE EIGENE FUNKTION IST (24.10.2026)
 *
 * Weil es ab jetzt **zwei** Auslöser gibt: den Knopf auf dieser Seite und das
 * Brückenwerkzeug `scan_anstossen` der Kauffassung. Zweimal dieselben acht
 * Zeilen wären zwei Orte, an denen dasselbe schiefgehen kann — und das
 * Projekthandbuch nennt genau das („Eine Quelle").
 *
 * **Was hier NICHT passiert, und das ist die Zusicherung:** Es wird kein
 * Dienst angelegt, keiner geändert und keiner gelöscht. Die Prüfung ist ein
 * lesender Vorgang mit einem Ergebnisbericht — dieselbe Trennung wie in der
 * Einrichtungshilfe zwischen „vorgeschlagen" und „gilt" (AK-46). Sie
 * **blockiert** nichts und **gibt** nichts **frei**.
 *
 * Und sie greift NICHT ins Netz. Gerechnet wird auf dem, was der Sammler
 * längst aufgezeichnet hat; eine Seite, die nie besucht wurde, bleibt
 * ungeprüft. Ein Aufrufer kann diese Funktion deshalb nicht als Last
 * missbrauchen.
 *
 * **Und sie steht hier und nicht in `admin/scan-page.php`:** Die wird nur
 * hinter `is_admin()` geladen. Die Brücke läuft nicht im Backend — dort
 * wäre die Funktion nicht da, und `scan_anstossen` stürbe mit „undefined
 * function". Gemessen am Ladeweg, nicht vermutet.
 *
 * **Die Rechteprüfung gehört zum Aufrufer**, nicht hierher: Das Formular
 * prüft `manage_options` und den Nonce, die Brücke prüft ihren Schlüssel.
 * Eine Funktion, die beides selbst täte, müsste wissen, aus welcher Richtung
 * sie gerufen wird — und wüsste es nie zuverlässig.
 *
 * @return array<string, mixed> Der gespeicherte Bericht.
 */
function dt_consent_run_scan() {
	$inventory = get_option( 'dt_consent_inventory', array() );
	$inventory = is_array( $inventory ) ? $inventory : array();

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();

	$previous = dt_consent_last_scan();
	$previous = null === $previous || empty( $previous['snapshot'] ) ? null : $previous['snapshot'];

	$report = dt_consent_build_scan_report(
		$inventory,
		$collection,
		dt_consent_get_services(),
		$previous,
		time()
	);

	update_option( 'dt_consent_last_scan', $report );

	// Der Hinweis hat seinen Zweck erfüllt; ein zurückgesetzter Zähler wäre
	// hier falsch, denn die Frist läuft ab jetzt ohnehin neu.
	delete_option( 'dt_consent_scan_dismissed' );

	return $report;
}

/**
 * Der gespeicherte letzte Bericht, oder null.
 */
function dt_consent_last_scan() {
	$stored = get_option( 'dt_consent_last_scan', array() );

	return is_array( $stored ) && ! empty( $stored ) ? $stored : null;
}
