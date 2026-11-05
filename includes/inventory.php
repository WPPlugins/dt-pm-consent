<?php
/**
 * Skript-Inventar (SPEC FAB-002, Stufe 1, AK-40 bis AK-42).
 *
 * WAS DIESE DATEI LEISTET
 *
 * Sie beantwortet die Frage "Welche Skripte lädt diese Website eigentlich?"
 * aus dem, was WordPress ohnehin weiß - ohne dass jemand die
 * Entwicklerwerkzeuge öffnen muss. Das war der Anlass für FAB-002: Die
 * Einrichtung von DT Consent verlangte bis hierher, dass der Betreiber
 * JavaScript in eine Browserkonsole einfügt und die Ausgabe interpretiert.
 *
 * WARUM DIE AUFNAHME IM FRONTEND PASSIERT, NICHT IM BACKEND
 *
 * $wp_scripts kennt im Adminbereich nur die Skripte des Adminbereichs. Genau
 * die interessieren nicht. Die Drittdienste eines Shops werden über
 * wp_enqueue_scripts registriert, und dieser Hook läuft im Frontend.
 *
 * Deshalb schreibt dt_consent_record_frontend_scripts() bei einem
 * Frontend-Aufruf mit, WAS registriert war - aber nur, wenn ein angemeldeter
 * Administrator die Seite abruft. Für alle anderen Besucher passiert nichts,
 * und am ausgelieferten HTML ändert sich in keinem Fall etwas: Die Funktion
 * gibt nichts aus, sie schreibt nur eine Option.
 *
 * Das ist NICHT der Sammler aus Stufe 2. Der beobachtet, was der Browser
 * tatsächlich lädt, und findet damit auch, was an WordPress vorbeigeht. Hier
 * wird nur ausgelesen, was WordPress selbst schon weiß.
 *
 * ABGRENZUNG, DIE DOKUMENTIERT GEHÖRT (Handbuch F 17)
 *
 * Ein Skript, das ein Theme direkt ins Markup schreibt, taucht hier NICHT auf.
 * Ebensowenig etwas, das ein Tag-Manager nachlädt. Das Inventar ist ein
 * Anfang, keine Vollständigkeitszusage.
 *
 * ZU JEDER KENNUNG WIRD MITGESCHRIEBEN, AUF WELCHEN SEITEN SIE GESEHEN WURDE
 *
 * Das ist die Fundstelle, die der Zuordnung im zweiten Schritt bisher gefehlt
 * hat. Gemessen am 11. und 12.09.2026, zweimal derselbe Shop, verschiedene
 * Wege durch ihn: Dieselbe Erweiterung lud auf dem einen Weg zwei Kennungen,
 * auf dem anderen drei. Wer nur die Kennung sieht, kann die Frage nicht
 * beantworten, an der die Kategorie hängt - läuft das Ding überall oder nur
 * in der Kasse?
 *
 * WORÜBER DIESE ANGABE ETWAS SAGT, UND WORÜBER NICHT
 *
 * Eine Skriptregistrierung ist eine Eigenschaft der Seitenvorlage: Dass
 * WooCommerce sein Kassenskript auf /checkout/ einhängt, gilt für jeden
 * Aufruf dieser Seite und für jeden Besucher gleich. Die Angabe beschreibt
 * den Shop.
 *
 * Sie beschreibt keinen Menschen. Aufgenommen wird ausschließlich, was ein
 * angemeldeter Administrator in seinem eigenen Browser abruft (dieselbe
 * Bedingung wie bisher), und gespeichert wird der Seitenpfad ohne Parameter.
 * Es entsteht keine Reihenfolge und kein Zeitpunkt - die Liste wird sortiert
 * abgelegt, und wer zuerst die Kasse und dann die Startseite besucht, erzeugt
 * denselben Eintrag wie umgekehrt. Der Unterschied zur abgelehnten Verknüpfung
 * Cookie/Seite steht in includes/collector.php begründet.
 *
 * DESHALB HEISST ES IN DER ANZEIGE "GESEHEN AUF" UND NIEMALS "LÄDT NUR AUF"
 *
 * Die Liste ist das Ergebnis der Seiten, die jemand aufgerufen hat, und sie
 * ist bei DT_CONSENT_INVENTORY_PAGES abgeschnitten. Was nicht darin steht,
 * kann trotzdem laden. Eine Angabe, die als Vollständigkeitszusage gelesen
 * wird, wäre hier schlimmer als keine: Sie würde einen Betreiber dazu
 * bringen, einen Dienst als "nur Kasse" einzustufen, den er nur nicht
 * anderswo gesehen hat.
 *
 * GRENZE, DIE DOKUMENTIERT GEHÖRT: OHNE SPRECHENDE ADRESSEN KEINE AUSSAGE
 *
 * Gespeichert wird der Pfad OHNE Parameter - im Fragezeichen-Teil stehen
 * Suchbegriffe, Bestellnummern und Kennungen. Wo WordPress auf der
 * Voreinstellung "einfach" steht, ist damit jede Seite "/". Gemessen am
 * 12.09.2026: "/" und "/?page_id=2" ergeben beide die Liste ["/"], mit
 * sprechenden Adressen dagegen ["/", "/impressum", "/sample-page"].
 *
 * Für einen WooCommerce-Shop ist das kein Thema - dort sind sprechende
 * Adressen Voraussetzung. Die Parameter mitzunehmen wäre genau der Schritt,
 * der aus einer Angabe über den Shop eine über den Besucher macht.
 *
 * DIE ANZEIGE ERKENNT DEN FALL UND BENENNT IHN, statt eine Liste aus lauter
 * "/" zu zeigen: dt_consent_pages_indistinguishable() in
 * admin/setup-page.php. Aufgenommen wird weiterhin, was da ist - ein
 * abgeschaltetes Feld wäre eine zweite Wahrheit über den Zustand des Shops.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Obergrenze für die Aufnahme.
 *
 * Ohne Grenze wächst die Option unbegrenzt, wenn eine Installation
 * dynamisch benannte Handles erzeugt (manche Seitenbaukästen tun das je
 * Seite). Eine volle Liste ist unangenehm, eine unbegrenzt wachsende Option
 * ist ein Betriebsproblem.
 */
define( 'DT_CONSENT_INVENTORY_LIMIT', 300 );

/**
 * Obergrenze für die Seiten JE KENNUNG.
 *
 * Zwölf, und die Zahl ist eine Entscheidung: Sie reicht für die Frage, an der
 * die Kategorie hängt - "überall" gegen "nur in der Kasse" -, und sie reicht
 * nicht für eine Aufstellung, welche Seiten jemand in welchem Umfang besucht
 * hat. Wer mehr braucht, braucht etwas anderes als dieses Feld.
 *
 * Sie ist auch der Grund, warum die Anzeige "gesehen auf" sagt: Ab der
 * dreizehnten Seite ist die Liste unvollständig, und zwar stillschweigend.
 */
define( 'DT_CONSENT_INVENTORY_PAGES', 12 );

/**
 * Aufbauversion der Aufnahme.
 *
 * Version 1 hat sich als unbrauchbar erwiesen (siehe
 * dt_consent_scripts_from_done()). Wer von dort kommt, hat rund 250
 * belanglose Zeilen gespeichert; die werden beim nächsten Frontend-Aufruf
 * einmalig verworfen, statt dem Anwender eine Aufräumaufgabe zu hinterlassen,
 * die er nicht verursacht hat.
 */
define( 'DT_CONSENT_INVENTORY_SCHEMA', 2 );

add_action( 'wp_footer', 'dt_consent_record_frontend_scripts', 999 );

/**
 * Schreibt die im Frontend registrierten Skripte mit.
 *
 * Drei Bedingungen, alle notwendig: kein Adminbereich, angemeldeter Nutzer
 * mit manage_options, und $wp_scripts vorhanden. Fällt eine weg, passiert
 * nichts - stillschweigend, denn dies ist eine Nebenaufgabe, die den
 * Seitenaufbau eines Besuchers nie stören darf.
 */
function dt_consent_record_frontend_scripts() {
	if ( is_admin() || ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$fresh = dt_consent_collect_registered_scripts();

	if ( empty( $fresh ) ) {
		return;
	}

	// Aufnahme aus einer älteren, unbrauchbaren Fassung einmalig verwerfen.
	if ( (int) get_option( 'dt_consent_inventory_schema', 1 ) < DT_CONSENT_INVENTORY_SCHEMA ) {
		delete_option( 'dt_consent_inventory' );
		update_option( 'dt_consent_inventory_schema', DT_CONSENT_INVENTORY_SCHEMA );
	}

	$stored = get_option( 'dt_consent_inventory', array() );
	$stored = is_array( $stored ) ? $stored : array();

	$merged = dt_consent_merge_inventory_records( $stored, $fresh );

	if ( $merged !== $stored ) {
		update_option( 'dt_consent_inventory', $merged );
	}
}

/**
 * Liest die aktuell registrierten Skripte aus WordPress aus.
 *
 * Der einzige plattformspezifische Teil dieser Datei. Alles Weitere arbeitet
 * auf einfachen Arrays und ist damit auch für den JTL- oder
 * Shopware-Adapter brauchbar (SPEC FAB-001 Abschnitt 8.2).
 */
function dt_consent_collect_registered_scripts( $page = null ) {
	global $wp_scripts;

	if ( null === $page ) {
		// Dieselbe Normalisierung wie im Sammler - ein Pfad, keine Parameter.
		$page = dt_consent_current_page_key();
	}

	if ( ! is_object( $wp_scripts ) || ! isset( $wp_scripts->registered ) || ! is_array( $wp_scripts->registered ) ) {
		return array();
	}

	$sources = array();

	foreach ( $wp_scripts->registered as $handle => $script ) {
		$sources[ (string) $handle ] = isset( $script->src ) ? (string) $script->src : '';
	}

	$done = isset( $wp_scripts->done ) && is_array( $wp_scripts->done ) ? $wp_scripts->done : array();

	return dt_consent_scripts_from_done( $done, $sources, (string) $page );
}

/**
 * Filtert die tatsächlich ausgegebenen Skripte heraus.
 *
 * DER FEHLER, DER HIER BEHOBEN IST
 *
 * Die erste Fassung las `$wp_scripts->registered` aus. Das ist die Liste
 * aller Skripte, die WordPress KENNT - nicht derer, die eine Seite LÄDT.
 * WordPress registriert bei jedem einzelnen Aufruf den kompletten
 * Kernbestand, den Adminbereich eingeschlossen: den Code-Editor, den
 * Customizer, die Revisionsansicht, sämtliche jQuery-UI-Effekte. Für einen
 * WooCommerce-Shop kamen so rund 250 Zeilen zusammen, von denen keine zehn
 * eine Entscheidung brauchten.
 *
 * Das Ergebnis war formal richtig und praktisch unbrauchbar - dieselbe Art
 * Fehler, deretwegen es diesen Auftrag überhaupt gibt (FAB-002 Abschnitt 1).
 * Eine Liste, die niemand durchsieht, ist so gut wie keine Liste, und der
 * gefährlichste Effekt ist nicht der Aufwand: Wer 250 Zeilen vor sich hat,
 * hakt irgendwann pauschal ab.
 *
 * `$wp_scripts->done` enthält, was auf DIESER Seite tatsächlich ausgegeben
 * wurde. Beim Aufruf im wp_footer mit später Priorität sind Kopf- und
 * Fußbereich durch.
 *
 * @param array  $done    Handles, die WordPress ausgegeben hat.
 * @param array  $sources Zuordnung Handle zu Quell-URL.
 * @param string $page    Seitenpfad dieses Aufrufs, ohne Parameter. Leer
 *                        heisst "nicht bekannt" - dann bleibt die Seitenliste
 *                        leer, und die Anzeige laesst die Fundstelle weg.
 * @return array
 */
function dt_consent_scripts_from_done( $done, $sources, $page = '' ) {
	$out  = array();
	$seen = array();

	// DIESELBE NORMALISIERUNG WIE BEIM SAMMLER, und sie passiert HIER und
	// nicht erst beim Anzeigen: Sonst liegt in der Option einmal "/checkout/"
	// und einmal "/checkout", und die Angabe "gesehen auf" zaehlt dieselbe
	// Seite zweimal.
	$page = '' === trim( (string) $page ) ? '' : dt_consent_normalize_page_key( (string) $page );

	foreach ( $done as $handle ) {
		$handle = (string) $handle;

		if ( '' === $handle || isset( $seen[ $handle ] ) ) {
			continue;
		}

		// Ein Handle ohne Registrierung kann keine Quelle haben - der Fall
		// tritt auf, wenn ein Plugin ein Handle nachträglich abmeldet.
		if ( ! array_key_exists( $handle, $sources ) ) {
			continue;
		}

		// Uns selbst nicht vorschlagen. Das Consent-Werkzeug ist per
		// Definition technisch notwendig, und ein Plugin, das sich selbst
		// zur Einwilligung anbietet, verwirrt nur.
		if ( dt_consent_is_own_handle( $handle ) ) {
			continue;
		}

		$seen[ $handle ] = true;

		$out[] = array(
			'handle' => $handle,
			'src'    => (string) $sources[ $handle ],
			'pages'  => '' === $page ? array() : array( $page ),
		);
	}

	return $out;
}

/**
 * Gehört das Handle zu diesem Plugin selbst?
 */
function dt_consent_is_own_handle( $handle ) {
	$handle = strtolower( trim( (string) $handle ) );

	return 'dt-consent' === $handle || 0 === strpos( $handle, 'dt-consent-' );
}

/**
 * Führt einen frischen Fund mit dem gespeicherten Inventar zusammen.
 *
 * Zusammenführen statt Ersetzen: Ein Administrator ruft nicht jede Seite auf,
 * und ein Skript, das nur auf der Kassenseite läuft, verschwände sonst wieder,
 * sobald er die Startseite besucht.
 *
 * Die Quell-URL wird beim Wiedersehen aktualisiert - sie ändert sich mit
 * jedem Versionswechsel des Plugins, das sie einbindet.
 *
 * DIE SEITENLISTE WÄCHST UND WIRD SORTIERT ABGELEGT.
 *
 * Beides mit Absicht. Wächst sie, steht nach dem Messgang durch den Shop je
 * Kennung da, wo sie aufgetaucht ist - die Fundstelle, an der die Kategorie
 * hängt. Sortiert, weil eine Reihenfolge eine Angabe über den Weg wäre und
 * hier nichts zu suchen hat: Kasse-dann-Startseite ergibt denselben Eintrag
 * wie Startseite-dann-Kasse.
 *
 * Ein gespeicherter Eintrag ohne 'pages' ist eine Aufnahme von vor 0.33.3.
 * Er bekommt eine leere Liste und füllt sie beim nächsten Sehen - kein
 * Schemawechsel, keine verworfene Aufnahme. Eine leere Liste heißt "nicht
 * bekannt" und nie "auf keiner Seite".
 */
function dt_consent_merge_inventory_records( $stored, $fresh ) {
	$by_handle = array();

	foreach ( $stored as $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['handle'] ) ) {
			continue;
		}

		$by_handle[ (string) $entry['handle'] ] = array(
			'handle' => (string) $entry['handle'],
			'src'    => isset( $entry['src'] ) ? (string) $entry['src'] : '',
			'pages'  => dt_consent_inventory_pages( $entry ),
		);
	}

	foreach ( $fresh as $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['handle'] ) ) {
			continue;
		}

		$handle = (string) $entry['handle'];

		if ( ! isset( $by_handle[ $handle ] ) && count( $by_handle ) >= DT_CONSENT_INVENTORY_LIMIT ) {
			continue;
		}

		$pages = isset( $by_handle[ $handle ] ) ? $by_handle[ $handle ]['pages'] : array();

		foreach ( dt_consent_inventory_pages( $entry ) as $page ) {
			if ( in_array( $page, $pages, true ) ) {
				continue;
			}

			if ( count( $pages ) >= DT_CONSENT_INVENTORY_PAGES ) {
				continue;
			}

			$pages[] = $page;
		}

		sort( $pages );

		$by_handle[ $handle ] = array(
			'handle' => $handle,
			'src'    => isset( $entry['src'] ) ? (string) $entry['src'] : '',
			'pages'  => $pages,
		);
	}

	ksort( $by_handle );

	return array_values( $by_handle );
}

/**
 * Die Seitenliste eines Eintrags, bereinigt.
 *
 * Eigene Funktion, weil sie an drei Stellen gebraucht wird und weil die
 * Bereinigung dieselbe sein muss wie beim Sammler: ein Pfad ohne Parameter,
 * nichts anderes. Was hier hereinkommt, stammt aus einer Option - und eine
 * Option ist nach einem Datenbankumzug oder einer fremden Migration alles
 * Mögliche.
 *
 * @param array $entry Ein Eintrag aus dem Inventar.
 * @return array Pfade, sortiert und ohne Doppelte.
 */
function dt_consent_inventory_pages( $entry ) {
	if ( ! isset( $entry['pages'] ) || ! is_array( $entry['pages'] ) ) {
		return array();
	}

	$out = array();

	foreach ( $entry['pages'] as $page ) {
		// VOR der Normalisierung: dt_consent_normalize_page_key() macht aus
		// einer leeren Zeichenkette die Startseite "/". Das ist dort richtig
		// (ein Aufruf ohne Pfad IST die Startseite) und hier falsch - ein
		// leerer Eintrag in der Option ist keine Angabe.
		if ( '' === trim( (string) $page ) ) {
			continue;
		}

		$page = dt_consent_normalize_page_key( (string) $page );

		if ( in_array( $page, $out, true ) ) {
			continue;
		}

		if ( count( $out ) >= DT_CONSENT_INVENTORY_PAGES ) {
			break;
		}

		$out[] = $page;
	}

	sort( $out );

	return $out;
}

/**
 * Ordnet jedem bereits vergebenen Handle den Dienst zu, der es beansprucht.
 *
 * Grundlage für AK-41: Was schon zugeordnet ist, wird nicht erneut
 * vorgeschlagen.
 */
function dt_consent_assigned_handles( $services ) {
	$map = array();

	foreach ( $services as $service ) {
		if ( ! is_array( $service ) || empty( $service['script_handles'] ) || ! is_array( $service['script_handles'] ) ) {
			continue;
		}

		$label = '';

		if ( ! empty( $service['name'] ) ) {
			$label = (string) $service['name'];
		} elseif ( ! empty( $service['id'] ) ) {
			$label = (string) $service['id'];
		}

		foreach ( $service['script_handles'] as $handle ) {
			$handle = trim( (string) $handle );

			if ( '' !== $handle ) {
				$map[ $handle ] = $label;
			}
		}
	}

	return $map;
}

/**
 * Herkunft eines Skripts anhand seiner Quell-URL.
 *
 * Die Einstufung "external" hat Vorrang vor jeder Pfadbetrachtung: Sie ist die
 * einzige, bei der überhaupt Daten das Haus verlassen, und damit die einzige,
 * die einwilligungsbedürftig sein KANN. Ein Skript unter
 * /wp-content/plugins/, das von einem fremden Host geladen wird, ist ein
 * fremdes Skript - der Pfad sagt darüber nichts.
 *
 * @param string $src       Quell-URL, auch relativ oder protokollrelativ.
 * @param string $site_host Host der eigenen Website.
 * @return string core|theme|plugin|external|no_source|unknown
 */
function dt_consent_classify_script_origin( $src, $site_host ) {
	$src = trim( (string) $src );

	if ( '' === $src ) {
		return 'no_source';
	}

	$host = dt_consent_normalize_host( (string) wp_parse_url( $src, PHP_URL_HOST ) );

	if ( '' !== $host && ! dt_consent_host_matches( $host, $site_host ) ) {
		return 'external';
	}

	$path = (string) wp_parse_url( $src, PHP_URL_PATH );

	if ( '' === $path ) {
		$path = $src;
	}

	if ( false !== strpos( $path, '/wp-includes/' ) || false !== strpos( $path, '/wp-admin/' ) ) {
		return 'core';
	}

	if ( false !== strpos( $path, '/wp-content/themes/' ) ) {
		return 'theme';
	}

	if ( false !== strpos( $path, '/wp-content/plugins/' ) || false !== strpos( $path, '/wp-content/mu-plugins/' ) ) {
		return 'plugin';
	}

	return 'unknown';
}

/**
 * Baut aus Rohaufnahme und Dienste-Liste die Inventartabelle (AK-40 bis AK-42).
 *
 * Die Funktion SCHREIBT NICHTS. Sie liefert eine Ansicht, mehr nicht - die
 * Aufnahme in die Registry passiert ausschließlich über die ausdrückliche
 * Bestätigung im Adminbereich (AK-46). Das ist keine Nebensächlichkeit: Ein
 * Werkzeug, das beim Ansehen schon etwas verändert, ist bei einem
 * Einwilligungsprodukt nicht vertretbar - jede Änderung an der Dienste-Liste
 * macht erteilte Einwilligungen ungültig.
 *
 * @param array  $scripts   Rohaufnahme: je Eintrag handle, src und pages.
 * @param array  $services  Aktuelle Dienste aus der Registry.
 * @param string $site_host Host der eigenen Website.
 * @return array
 */
function dt_consent_build_inventory( $scripts, $services, $site_host ) {
	$assigned = dt_consent_assigned_handles( $services );
	$rows     = array();

	foreach ( $scripts as $script ) {
		if ( ! is_array( $script ) ) {
			continue;
		}

		$handle = isset( $script['handle'] ) ? trim( (string) $script['handle'] ) : '';

		if ( '' === $handle ) {
			continue;
		}

		$src    = isset( $script['src'] ) ? (string) $script['src'] : '';
		$origin = dt_consent_classify_script_origin( $src, $site_host );

		$rows[] = array(
			'handle'      => $handle,
			'src'         => $src,
			'host'        => dt_consent_normalize_host( (string) wp_parse_url( $src, PHP_URL_HOST ) ),
			'origin'      => $origin,
			// Die Fundstelle. Leer, solange niemand die Seite aufgerufen hat,
			// auf der das Skript laedt - siehe den Dateikopf.
			'pages'       => dt_consent_inventory_pages( $script ),
			'is_assigned' => isset( $assigned[ $handle ] ),
			'assigned_to' => isset( $assigned[ $handle ] ) ? $assigned[ $handle ] : '',
			// AK-42: Vorschlag, keine Festlegung. Der Wert landet nirgends in
			// der Registry, solange niemand ihn bestätigt.
			'suggested_category' => dt_consent_suggested_category_for_origin( $origin ),
		);
	}

	return $rows;
}

/**
 * Vorsortierung nach Herkunft (AK-42).
 *
 * Kern und Theme werden als "vermutlich technisch notwendig" vorgeschlagen.
 * Das ist eine Vermutung und keine Rechtsauskunft: Auch ein Theme kann eine
 * Schriftart von einem fremden Server nachladen. Genau dieser Fall wird oben
 * aber schon als "external" eingestuft und erhält deshalb keinen Vorschlag.
 */
function dt_consent_suggested_category_for_origin( $origin ) {
	if ( 'core' === $origin || 'theme' === $origin ) {
		return DT_CONSENT_NECESSARY;
	}

	return '';
}

/**
 * Skripte, die WordPress AUSSCHLIESSLICH für angemeldete Benutzer lädt.
 *
 * B-2 AUS DEM T-11-DURCHGANG (10.10.2026). Die Analyse bot vier
 * WordPress-Kernskripte zur Übernahme an, darunter den Sprunglink zur
 * Barrierefreiheit. Drei davon standen nur deshalb im Inventar, weil der
 * Sammler ausschließlich für Administratoren läuft
 * (`dt_consent_enqueue_collector()`, AK-48) — **angemeldet zu messen ist
 * keine Wahl, sondern der einzige Weg.** Die Verunreinigung trifft damit
 * jede Installation, nicht einen unachtsamen Durchgang.
 *
 * WARUM GENAU DIESE ZWEI UND KEINE DRITTE
 *
 * Das ist die Grenze zwischen Wissen und Raten, und sie wird hier scharf
 * gezogen:
 *
 *   admin-bar       lädt WordPress nur, wenn die Adminleiste angezeigt wird,
 *                   und die bekommt ein abgemeldeter Besucher nie.
 *   hoverintent-js  ist ihre Abhängigkeit und kommt nur mit ihr.
 *
 * Für beide gilt: **Ein Besucher erhält sie nicht.** Was er nicht erhält,
 * kann auf seinem Gerät nichts speichern, und was dort nichts speichert,
 * braucht keine Einwilligung. Das ist eine Tatsache über WordPress und keine
 * Einschätzung über den Dienst.
 *
 * NICHT DABEI, OBWOHL SIE IN DERSELBEN LISTE STANDEN:
 *
 *   comment-reply               lädt für JEDEN Besucher einer Seite mit
 *                               offenen Kommentaren.
 *   wp-block-template-skip-link lädt für jeden Besucher.
 *
 * Beide erreichen den Besucher. Dass sie harmlos aussehen, ist eine
 * Einschätzung — und die trifft hier niemand. Sie bleiben in der Liste.
 *
 * Der Betreiber kann die Entscheidung über eigene Kennungen mit
 * `dt_consent_nur_angemeldete_skripte` erweitern; die zwei oben lassen sich
 * damit auch entfernen, falls ein Theme sie wider Erwarten anders einbindet.
 *
 * @return array<int, string>
 */
function dt_consent_admin_only_handles() {
	return (array) apply_filters(
		'dt_consent_nur_angemeldete_skripte',
		array( 'admin-bar', 'hoverintent-js' )
	);
}

/**
 * Erreicht dieses Skript überhaupt je einen Besucher?
 *
 * @param array<string, mixed> $row Inventarzeile.
 * @return bool
 */
function dt_consent_row_is_admin_only( $row ) {
	$handle = isset( $row['handle'] ) ? (string) $row['handle'] : '';

	return '' !== $handle && in_array( $handle, dt_consent_admin_only_handles(), true );
}

/**
 * Die noch offenen Zeilen - alles, was keinem Dienst zugeordnet ist (AK-41)
 * und einen Besucher überhaupt erreichen kann (B-2).
 */
function dt_consent_open_inventory_rows( $inventory ) {
	$open = array();

	foreach ( $inventory as $row ) {
		if ( ! empty( $row['is_assigned'] ) ) {
			continue;
		}

		/*
		 * SIE VERSCHWINDEN NICHT STILL. Die Analyse nennt sie unterhalb der
		 * Tabelle mit Namen und Grund - siehe
		 * dt_consent_render_nur_angemeldet_hinweis().
		 *
		 * Das ist dieselbe Regel, aus der A-09 entstanden ist: Eine Zeile,
		 * die aussieht wie erledigt, ist schlimmer als eine Warnung, die
		 * stehen bleibt. Hier ist sie nicht erledigt, sondern gegenstandslos
		 * - und auch das gehoert hingeschrieben, nicht weggelassen.
		 */
		if ( dt_consent_row_is_admin_only( $row ) ) {
			continue;
		}

		$open[] = $row;
	}

	return $open;
}

/**
 * Die ausgelassenen Zeilen, damit die Analyse sie benennen kann.
 *
 * @param array<int, array<string, mixed>> $inventory Aufbereitetes Inventar.
 * @return array<int, array<string, mixed>>
 */
function dt_consent_admin_only_inventory_rows( $inventory ) {
	$raus = array();

	foreach ( $inventory as $row ) {
		if ( empty( $row['is_assigned'] ) && dt_consent_row_is_admin_only( $row ) ) {
			$raus[] = $row;
		}
	}

	return $raus;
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
 * Host der eigenen Website - Grundlage der Einstufung "fremder Server".
 */
function dt_consent_own_host() {
	return dt_consent_normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/**
 * Das aufbereitete Inventar mit Vorschlägen, wie die Seite es anzeigt.
 *
 * Eigene Funktion, damit der Übernahme-Handler EXAKT dieselbe Liste sieht wie
 * die Anzeige. Zwei getrennte Aufbauwege wären die naheliegendste Art, eine
 * Lücke zwischen "was ich bestätigt habe" und "was übernommen wurde"
 * einzubauen.
 */
function dt_consent_setup_rows() {
	$stored = get_option( 'dt_consent_inventory', array() );
	$stored = is_array( $stored ) ? $stored : array();

	$inventory = dt_consent_build_inventory( $stored, dt_consent_get_services(), dt_consent_own_host() );

	return dt_consent_build_proposals( dt_consent_open_inventory_rows( $inventory ) );
}
