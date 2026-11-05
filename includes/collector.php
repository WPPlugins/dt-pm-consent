<?php
/**
 * Sammler (SPEC FAB-002, Stufe 2, AK-48 bis AK-52).
 *
 * WAS ER FINDET, WAS STUFE 1 NICHT FINDET
 *
 * Stufe 1 liest aus, was WordPress registriert hat. Daran vorbei laufen genau
 * die Fälle, die in der Praxis übersehen werden: eine Schriftart, die ein
 * Theme direkt ins Markup schreibt, ein Skript, das ein Tag-Manager nachlädt,
 * ein Zahlungsdienst, der sich erst auf der Kassenseite meldet. Der Sammler
 * sieht sie, weil er im Browser nachschaut, was tatsächlich geladen wurde.
 *
 * ER FINDET MEHR, ALS DAS PLUGIN BLOCKIEREN KANN
 *
 * Das ist keine Schwäche des Sammlers, sondern eine Grenze des Blockings, und
 * sie gehört ausgesprochen. Blockiert wird an vier Stellen: registrierte
 * Skripte, die daran hängenden Inline-Schnipsel, eigene Snippets aus der
 * Verwaltung, und iframes in Inhalten, Text-Widgets und oEmbed-Ausgaben. Ein
 * <script src="..."> direkt in einer Theme-Datei ist keine davon.
 *
 * Deshalb sortiert dt_consent_classify_findings() jeden Fund danach, ob das
 * Blocking ihn überhaupt erreichen kann - und was nicht erreichbar ist, lässt
 * sich hier auch NICHT als Dienst übernehmen. Ein Eintrag, der aussieht wie
 * erledigt und es nicht ist, wäre schlimmer als gar keiner: Der Betreiber
 * hakt ihn ab und der Dienst lädt weiter.
 *
 * ER VERARBEITET KEINE BESUCHERDATEN (AK-49, AK-50)
 *
 * Er lädt ausschließlich für angemeldete Nutzer mit manage_options und
 * zeichnet nur auf, was der Administrator in seinem eigenen Browser lädt.
 * Gespeichert werden Hostnamen, Cookienamen und der Seitenpfad - keine
 * Cookiewerte, keine Parameter, keine Inhalte. Ein Werkzeug zur Durchsetzung
 * von Datenschutz darf nicht selbst zur Datenquelle werden.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Obergrenzen. Ohne sie wächst die Option unbegrenzt, wenn ein Shop viele
 * Seiten oder dynamische Hosts hat.
 */
define( 'DT_CONSENT_COLLECTION_PAGES', 60 );
define( 'DT_CONSENT_COLLECTION_PER_PAGE', 60 );

add_action( 'wp_enqueue_scripts', 'dt_consent_enqueue_collector' );
add_action( 'wp_ajax_dt_consent_collect', 'dt_consent_handle_collect' );

function dt_consent_collector_is_enabled() {
	return (bool) get_option( 'dt_consent_collector_enabled', false );
}

/**
 * Lädt den Sammler - nur im Frontend, nur für Administratoren, nur wenn er
 * eingeschaltet ist (AK-49).
 *
 * Zur Cache-Regel (AK-48): Für jeden nicht angemeldeten Besucher ändert sich
 * am ausgelieferten HTML nichts, weil dieser Zweig für ihn gar nicht erst
 * betreten wird. WordPress liefert angemeldeten Nutzern ohnehin keine Seiten
 * aus dem Cache - die Ausnahme bleibt damit auf den Administrator beschränkt
 * und kann keinem Besucher untergeschoben werden.
 */
function dt_consent_enqueue_collector() {
	if ( is_admin() || ! dt_consent_collector_is_enabled() ) {
		return;
	}

	/*
	 * KEIN FUND FUER DAS SEITENSYMBOL (B-3, Nachtrag vom 15.10.2026).
	 *
	 * Gemessen im T-11-Durchgang: Die Sammlung enthielt zwei "Seiten", "/"
	 * und "/favicon.ico". Die Analyse meldete damit "2 Seiten erfasst", und
	 * jede Aussage ueber die Abdeckung war um die Haelfte zu gut - angesehen
	 * worden war EINE Seite.
	 *
	 * WordPress beantwortet die Frage selbst, seit 5.4. Das ist der
	 * Unterschied zu einer Endungsliste: Wir raten nicht, welche Adresse eine
	 * Seite ist, sondern fragen den, der es weiss.
	 */
	if ( function_exists( 'is_favicon' ) && is_favicon() ) {
		return;
	}

	if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	wp_enqueue_script(
		'dt-consent-collector',
		DT_CONSENT_PLUGIN_URL . 'frontend/js/collector.js',
		array(),
		DT_CONSENT_VERSION,
		true
	);

	wp_localize_script(
		'dt-consent-collector',
		'dtConsentCollector',
		array(
			'endpoint' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'dt_consent_collect' ),
			'page'     => dt_consent_current_page_key(),
			'ownHost'  => dt_consent_normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
		)
	);
}

/**
 * Der Seitenpfad ohne Parameter - Grundlage für AK-51.
 *
 * Ohne Parameter, weil dort Suchbegriffe, Filter und Kennungen stehen können.
 * Der Pfad allein genügt, um einen Fund einer Seite zuzuordnen, und ist das
 * Sparsamste, was diesen Zweck noch erfüllt.
 */
function dt_consent_current_page_key() {
	/*
	 * GESAEUBERT, BEVOR ZERLEGT WIRD (Rueckmeldung des Pruefteams, 02.11.2026).
	 *
	 * Hier stand bis 1.1.3 eine Unterdrueckung mit der Begruendung
	 * "Normalisierung in dt_consent_normalize_page_key()". Die Funktion
	 * zerlegt den Pfad und kuerzt ihn - saeubern tut sie nicht, und das
	 * Pruefteam hat genau das beanstandet. Die Begruendung war falsch, nicht
	 * nur knapp.
	 *
	 * `esc_url_raw()` und nicht `sanitize_text_field()`: Es ist eine Adresse,
	 * und die restriktivere Funktion ist die richtige. Steuerzeichen und
	 * alles, was in keiner Adresse vorkommt, fallen damit weg, bevor
	 * `wp_parse_url()` ueberhaupt etwas zu sehen bekommt.
	 */
	$uri = isset( $_SERVER['REQUEST_URI'] )
		? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
		: '/';

	return dt_consent_normalize_page_key( $uri );
}

function dt_consent_normalize_page_key( $uri ) {
	$path = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );

	if ( '' === $path ) {
		$path = '/';
	}

	$path = '/' . trim( $path, '/' );

	if ( strlen( $path ) > 120 ) {
		$path = substr( $path, 0, 120 );
	}

	return $path;
}

/**
 * Nimmt einen Fund vom Browser entgegen.
 */
function dt_consent_handle_collect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'reason' => 'capability' ), 403 );
	}

	check_ajax_referer( 'dt_consent_collect', 'nonce' );

	if ( ! dt_consent_collector_is_enabled() ) {
		wp_send_json_error( array( 'reason' => 'disabled' ), 409 );
	}

	$raw = isset( $_POST['finding'] ) && is_array( $_POST['finding'] )
		? wp_unslash( $_POST['finding'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Bereinigung gegen Positivliste in dt_consent_sanitize_finding().
		: array();

	$own_host = dt_consent_normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$finding  = dt_consent_sanitize_finding( $raw, $own_host );

	if ( '' === $finding['page'] ) {
		wp_send_json_error( array( 'reason' => 'empty' ), 400 );
	}

	$stored = get_option( 'dt_consent_collection', array() );
	$stored = is_array( $stored ) ? $stored : array();

	$merged = dt_consent_merge_finding( $stored, $finding );

	if ( $merged !== $stored ) {
		update_option( 'dt_consent_collection', $merged );
	}

	/*
	 * DIE COOKIEANGABEN STEHEN IN EINER EIGENEN OPTION UND NICHT JE SEITE.
	 *
	 * Host und Ablauf sind Eigenschaften des COOKIES, nicht des Seitenaufrufs.
	 * Sie je Seite abzulegen hiesse, denselben Wert sechzigmal zu speichern -
	 * und, schlimmer, festzuhalten, auf welcher Seite ein bestimmtes Cookie
	 * gesetzt wurde. Das waere eine Angabe ueber den Weg durch den Shop und
	 * damit genau das, was hier nicht gespeichert wird.
	 *
	 * ---------------------------------------------------------------------
	 * UND WARUM BEIM SKRIPT DIESELBE ANGABE IN ORDNUNG IST (0.33.3)
	 *
	 * Seit 0.33.3 schreibt das Inventar je Skriptkennung mit, auf welchen
	 * Seiten sie gesehen wurde (includes/inventory.php). Das sieht aus wie
	 * die Ausnahme von der Regel darueber und ist sie nicht - der
	 * Unterschied liegt darin, WORUEBER die Angabe etwas sagt:
	 *
	 *   Ein Cookie haengt am Zustand des BESUCHERS. Ob "wc_cart_hash"
	 *   gesetzt ist, haengt daran, ob dieser Mensch etwas in den Warenkorb
	 *   gelegt hat. "Cookie X auf Seite Y" ist deshalb eine Aussage ueber
	 *   sein Verhalten, und die entsteht hier nicht.
	 *
	 *   Eine Skriptregistrierung ist Eigenschaft der SEITENVORLAGE. Dass
	 *   WooCommerce sein Kassenskript auf /checkout/ einhaengt, gilt fuer
	 *   jeden Aufruf dieser Seite und fuer jeden Besucher gleich. "Kennung X
	 *   auf Seite Y" ist eine Aussage ueber den Shop.
	 *
	 * Dazu kommt, was auch dort gilt: aufgenommen wird nur, was ein
	 * angemeldeter Administrator selbst abruft, es gibt keinen Zeitpunkt und
	 * keine Reihenfolge, und die Liste wird sortiert abgelegt.
	 *
	 * Die Grenze aus SPEC FAB-001 Paragraph 5 bleibt damit unberuehrt: Was
	 * aus dem VERHALTEN eines Besuchers entsteht, wird nicht gespeichert.
	 * Wer diesen Unterschied aufweicht - etwa indem er die Cookies doch je
	 * Seite ablegt, "weil beim Skript geht es ja auch" -, hat die Begruendung
	 * nicht gelesen.
	 */
	$meta_alt = get_option( 'dt_consent_cookie_meta', array() );
	$meta_alt = is_array( $meta_alt ) ? $meta_alt : array();

	$meta_neu = dt_consent_merge_cookie_meta( $meta_alt, $finding['meta'] );

	if ( $meta_neu !== $meta_alt ) {
		update_option( 'dt_consent_cookie_meta', $meta_neu );
	}

	wp_send_json_success( array( 'pages' => count( $merged ) ) );
}

/**
 * Bereinigt einen Fund gegen eine POSITIVLISTE (AK-50).
 *
 * Positivliste statt Verbotsliste, nach Handbuch Regel 2.3: Eine Prüfung
 * "enthält keine Cookiewerte" wäre umgehbar, indem man das Feld anders nennt.
 * Hier kommt nur heraus, was hier ausdrücklich aufgebaut wird - alles andere
 * aus dem Browser fällt weg, ganz gleich wie es heißt.
 *
 * Insbesondere: Von einer Quell-URL überlebt NUR der Hostname. Pfad,
 * Parameter und Fragment werden nicht gespeichert, weil dort Suchbegriffe,
 * Bestellnummern und Kennungen stehen können.
 */
function dt_consent_sanitize_finding( $raw, $own_host ) {
	$page = dt_consent_normalize_page_key( isset( $raw['page'] ) ? $raw['page'] : '' );

	$hosts = array();

	if ( isset( $raw['hosts'] ) && is_array( $raw['hosts'] ) ) {
		foreach ( $raw['hosts'] as $candidate ) {
			$host = dt_consent_normalize_host( (string) $candidate );

			if ( '' === $host || dt_consent_host_matches( $host, $own_host ) ) {
				continue;
			}

			// Ein Hostname besteht aus Buchstaben, Ziffern, Punkt und
			// Bindestrich. Alles andere ist keiner - und hat in einer Option
			// nichts verloren.
			if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
				continue;
			}

			$hosts[] = $host;
		}
	}

	$cookies = array();

	if ( isset( $raw['cookies'] ) && is_array( $raw['cookies'] ) ) {
		foreach ( $raw['cookies'] as $candidate ) {
			// Falls der Browser doch ein "name=wert" schickt, überlebt nur der
			// Name. Der Wert kann eine Besucherkennung sein.
			$name = trim( (string) $candidate );
			$name = explode( '=', $name );
			$name = trim( $name[0] );

			if ( '' === $name || strlen( $name ) > 80 ) {
				continue;
			}

			if ( dt_consent_is_session_cookie_of_the_admin( $name ) ) {
				continue;
			}

			$cookies[] = $name;
		}
	}

	return array(
		'page'    => $page,
		'hosts'   => array_slice( array_values( array_unique( $hosts ) ), 0, DT_CONSENT_COLLECTION_PER_PAGE ),
		'cookies' => array_slice( array_values( array_unique( $cookies ) ), 0, DT_CONSENT_COLLECTION_PER_PAGE ),
		'meta'    => dt_consent_sanitize_cookie_meta( isset( $raw['cookie_meta'] ) ? $raw['cookie_meta'] : array(), $cookies ),
	);
}

/**
 * Host und Ablauf je Cookie - und NICHTS SONST.
 *
 * WOZU DIESE DREI ANGABEN GEBRAUCHT WERDEN
 *
 * Speicherdauern stehen im Browser, mit Ablaufdatum, nachprüfbar. Für die
 * meisten Anbieter ist das die einzige Quelle, die überhaupt existiert - die
 * Belegprüfung der 16 mitgelieferten Einträge am 09.09.2026 hat gezeigt, dass
 * Cookiedokumente Namen und Dauern nennen, aber fast nie den Host. Und der
 * Host entscheidet über zwei Aussagenfelder auf einmal: Liegt das Cookie auf
 * der Domain des Betreibers, ist der Anbieter der Betreiber und es gibt keine
 * Drittlandübermittlung.
 *
 * DIE GRENZE, UND SIE IST NICHT VERHANDELBAR
 *
 * Name, Ablauf, Host. Sonst nichts. **Nichts, was aus dem Verhalten eines
 * Besuchers entsteht** - kein Wert, keine Kennung, keine Zählung, kein
 * Zeitpunkt eines Aufrufs. Ein Werkzeug zur Durchsetzung von Datenschutz, das
 * selbst zur Datenquelle wird, verliert das einzige Argument, das es hat.
 *
 * Diese Funktion ist die Stelle, an der das durchgesetzt wird, und sie ist
 * eine POSITIVLISTE: Es kommt nur heraus, was hier ausdrücklich aufgebaut
 * wird. Ein Browser, der ein viertes Feld mitschickt, verliert es hier -
 * gleichgültig, wie es heisst.
 *
 * SIE NIMMT NUR COOKIES AN, DIE DIE NAMENSPRÜFUNG SCHON BESTANDEN HABEN.
 * Ohne das wäre sie ein zweiter Weg an dt_consent_is_session_cookie_of_the_admin()
 * vorbei: Die Anmeldecookies des Administrators kämen über den Umweg der
 * Metadaten doch in die Option.
 *
 * @param mixed                $raw       Rohdaten aus dem Browser.
 * @param array<int, string>   $erlaubt   Bereits geprüfte Cookienamen.
 * @return array<string, array{host: string, expires: int}>
 */
function dt_consent_sanitize_cookie_meta( $raw, $erlaubt ) {
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$meta = array();

	foreach ( $raw as $name => $angaben ) {
		$name = trim( (string) $name );

		if ( ! in_array( $name, $erlaubt, true ) || ! is_array( $angaben ) ) {
			continue;
		}

		$host = dt_consent_normalize_host( isset( $angaben['host'] ) ? (string) $angaben['host'] : '' );

		// Ein fuehrender Punkt ist bei Cookiedomains ueblich (".example.org")
		// und gehoert nicht in einen Hostnamen.
		$host = ltrim( $host, '.' );

		if ( '' !== $host && ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			$host = '';
		}

		/*
		 * 0 heisst Sitzungscookie. Ein Ablauf in der Vergangenheit oder
		 * jenseits jeder Plausibilitaet ist kein Ablauf, sondern ein
		 * Uebertragungsfehler - er faellt weg, statt als Zahl im Katalog zu
		 * landen.
		 */
		$expires = isset( $angaben['expires'] ) ? (int) $angaben['expires'] : 0;

		if ( $expires < 0 || $expires > 4102444800 ) {
			$expires = 0;
		}

		$meta[ $name ] = array(
			'host'    => $host,
			'expires' => $expires,
		);

		if ( count( $meta ) >= DT_CONSENT_COLLECTION_PER_PAGE ) {
			break;
		}
	}

	return $meta;
}

/**
 * Cookies, die es nur gibt, WEIL ein Administrator angemeldet ist.
 *
 * Der Sammler läuft angemeldet - also stehen im Browser auch die
 * Anmeldecookies von WordPress. Ein Besucher bekommt sie nie zu sehen, und
 * sie in der Einrichtungshilfe aufzulisten hätte zwei schlechte Folgen: Der
 * Betreiber trüge Dinge ins Banner ein, die dort nicht hingehören, und die
 * wirklich wichtigen Funde gingen im Rauschen unter.
 *
 * DIE LISTE IST BEWUSST ENG.
 *
 * Ein pauschaler Ausschluss von allem, was mit "wp_" beginnt, wäre der
 * naheliegende Fehler: Das Sitzungscookie von WooCommerce heißt
 * "wp_woocommerce_session_" und ist das Gegenteil von belanglos. Deshalb
 * werden hier einzelne Präfixe aufgezählt, kein Sammelmuster.
 */
function dt_consent_is_session_cookie_of_the_admin( $name ) {
	$name = strtolower( trim( (string) $name ) );

	if ( '' === $name ) {
		return true;
	}

	// Das eigene Cookie. Es ist per Definition technisch notwendig und
	// gehört nicht als Fund vorgeschlagen.
	if ( DT_CONSENT_COOKIE === $name ) {
		return true;
	}

	$prefixes = array(
		'wordpress_',        // wordpress_logged_in_, wordpress_sec_, wordpress_test_cookie
		'wp-settings-',      // Oberflächeneinstellungen des Redakteurs
		'wp-postpass_',      // nur fuer passwortgeschuetzte Beitraege
		'comment_author_',   // ausgefuelltes Kommentarformular
		'wp_lang',
	);

	foreach ( $prefixes as $prefix ) {
		if ( 0 === strpos( $name, $prefix ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Ist dieser Cookiename in einem eingetragenen Dienst deklariert?
 *
 * Drei Schreibweisen werden als Muster gelesen, weil Hersteller ihre Cookies
 * so dokumentieren:
 *
 *   `_ga_*`                  - Stern am Ende: alles danach ist beliebig
 *   `wp_woocommerce_session_` - Unterstrich am Ende: dito
 *   `sbjs_current`           - alles andere: genaue Übereinstimmung
 *
 * Der letzte Fall ist der wichtige. Wäre jede Angabe ein Präfix, gälte "_ga"
 * auch für "_gat_UA-1234" - und der Betreiber hielte einen Dienst für
 * deklariert, den er nie eingetragen hat.
 */
function dt_consent_cookie_is_declared( $name, $declared ) {
	$name = strtolower( trim( (string) $name ) );

	if ( '' === $name ) {
		return false;
	}

	foreach ( $declared as $pattern ) {
		$pattern = strtolower( trim( (string) $pattern ) );

		if ( '' === $pattern ) {
			continue;
		}

		if ( '*' === substr( $pattern, -1 ) ) {
			$prefix = substr( $pattern, 0, -1 );

			if ( '' !== $prefix && 0 === strpos( $name, $prefix ) ) {
				return true;
			}

			continue;
		}

		if ( '_' === substr( $pattern, -1 ) || '-' === substr( $pattern, -1 ) ) {
			if ( 0 === strpos( $name, $pattern ) ) {
				return true;
			}

			continue;
		}

		if ( $name === $pattern ) {
			return true;
		}
	}

	return false;
}

/**
 * Teilt die gefundenen Cookies in deklariert und nicht deklariert.
 *
 * WARUM DAS MINDESTENS SO WICHTIG IST WIE DIE HOSTNAMEN
 *
 * Ein Dienst muss keinen fremden Server kontaktieren, um
 * einwilligungsbedürftig zu sein. Die Auftragszuordnung von WooCommerce setzt
 * ihre Cookies vom eigenen Server aus; ein selbst gehostetes Matomo ebenso.
 * Wer nur auf fremde Hostnamen schaut, übersieht genau diese Fälle - und das
 * sind die, die in deutschen Shops am häufigsten vorkommen.
 *
 * @return array declared, undeclared - je Cookiename mit Seiten.
 */
function dt_consent_classify_cookies( $collection, $services ) {
	$declared = array();

	foreach ( $services as $service ) {
		if ( ! is_array( $service ) || empty( $service['cookies'] ) || ! is_array( $service['cookies'] ) ) {
			continue;
		}

		foreach ( $service['cookies'] as $pattern ) {
			$declared[] = (string) $pattern;
		}
	}

	$pages_by_cookie = array();

	foreach ( $collection as $page => $record ) {
		if ( ! is_array( $record ) || empty( $record['cookies'] ) || ! is_array( $record['cookies'] ) ) {
			continue;
		}

		foreach ( $record['cookies'] as $name ) {
			$name = trim( (string) $name );

			if ( '' === $name ) {
				continue;
			}

			/*
			 * Die Anmeldecookies werden ein ZWEITES Mal aussortiert.
			 *
			 * Sie werden bereits beim Eingang verworfen
			 * (dt_consent_sanitize_finding). Trotzdem standen bei einem
			 * Anwender "wp-settings-1" und "wp-settings-time-1" in der Liste:
			 * Der Filter kam erst in 0.4.1 dazu, und die Sammlung von vorher
			 * blieb liegen - sie wird ergaenzt, nie neu bewertet.
			 *
			 * Das ist der eigentliche Fehler und er ist allgemein: Eine Regel,
			 * die nur beim Eingang greift, erreicht bestehende Daten nie.
			 * Deshalb greift sie ab jetzt auch bei der Anzeige. Eine
			 * Verschaerfung des Filters wirkt damit sofort, ohne dass jemand
			 * seine Sammlung loeschen muss.
			 */
			if ( dt_consent_is_session_cookie_of_the_admin( $name ) ) {
				continue;
			}

			if ( ! isset( $pages_by_cookie[ $name ] ) ) {
				$pages_by_cookie[ $name ] = array();
			}

			if ( ! in_array( (string) $page, $pages_by_cookie[ $name ], true ) ) {
				$pages_by_cookie[ $name ][] = (string) $page;
			}
		}
	}

	ksort( $pages_by_cookie );

	$result = array(
		'declared'   => array(),
		'undeclared' => array(),
	);

	foreach ( $pages_by_cookie as $name => $pages ) {
		$row = array(
			'name'  => (string) $name,
			'pages' => $pages,
		);

		if ( dt_consent_cookie_is_declared( $name, $declared ) ) {
			$result['declared'][] = $row;
		} else {
			$result['undeclared'][] = $row;
		}
	}

	return $result;
}

/**
 * Fasst Cookies zusammen, die offensichtlich zusammengehören.
 *
 * WARUM
 *
 * Die Auftragszuordnung von WooCommerce setzt sieben Cookies. Sieben Zeilen,
 * sieben Auswahlfelder, sieben Entscheidungen - für EINEN Dienst. Der
 * Betreiber sieht eine Wand aus kryptischen Namen und weiß nicht, dass es in
 * Wahrheit eine einzige Frage ist.
 *
 * Zwei Wege führen zu einer Gruppe:
 *
 *   1. Dieselbe Signatur in der Erkennungsdatenbank. Dann ist die
 *      Zusammengehörigkeit belegt, nicht geraten.
 *   2. Derselbe Namenspräfix bis zum ersten Unterstrich, und mindestens zwei
 *      Cookies teilen ihn. "sbjs_current" und "sbjs_first" gehören sichtbar
 *      zusammen; das ist eine Vermutung, aber eine, die der Betreiber selbst
 *      nachvollziehen kann - er sieht die Namen ja.
 *
 * Ein einzelnes Cookie ohne Partner bleibt eine eigene Gruppe. Es wird nichts
 * zusammengeworfen, nur weil es allein dasteht.
 */
function dt_consent_group_cookies( $rows, $signatures = null ) {
	if ( null === $signatures ) {
		$signatures = dt_consent_service_signatures();
	}

	$by_key = array();

	foreach ( $rows as $row ) {
		$name = isset( $row['name'] ) ? (string) $row['name'] : '';

		if ( '' === $name ) {
			continue;
		}

		$pages     = isset( $row['pages'] ) && is_array( $row['pages'] ) ? $row['pages'] : array();
		$signature = dt_consent_signature_for_cookie( $name, $signatures );

		if ( null !== $signature ) {
			$key   = 'signature:' . $signature['id'];
			$label = $signature['name'];
		} else {
			$prefix = dt_consent_cookie_prefix( $name );
			$key    = '' !== $prefix ? 'prefix:' . $prefix : 'single:' . $name;
			$label  = '' !== $prefix ? $prefix . '…' : $name;
			$signature = null;
		}

		if ( ! isset( $by_key[ $key ] ) ) {
			$by_key[ $key ] = array(
				'key'       => $key,
				'label'     => $label,
				'signature' => $signature,
				'cookies'   => array(),
				'pages'     => array(),
			);
		}

		$by_key[ $key ]['cookies'][] = $name;

		foreach ( $pages as $page ) {
			if ( ! in_array( (string) $page, $by_key[ $key ]['pages'], true ) ) {
				$by_key[ $key ]['pages'][] = (string) $page;
			}
		}
	}

	$groups = array();

	foreach ( $by_key as $group ) {
		// Ein Präfix, das nur ein einziges Cookie zusammenfasst, ist keine
		// Gruppe - dann ist der volle Name aussagekräftiger als "sbjs_…".
		if ( 0 === strpos( $group['key'], 'prefix:' ) && count( $group['cookies'] ) < 2 ) {
			$group['key']   = 'single:' . $group['cookies'][0];
			$group['label'] = $group['cookies'][0];
		}

		sort( $group['cookies'] );
		sort( $group['pages'] );

		$groups[] = $group;
	}

	return $groups;
}

/**
 * Der Namensteil bis einschließlich des ersten Unterstrichs, sofern es einen
 * gibt, der nicht am Anfang steht.
 *
 * "sbjs_current" ergibt "sbjs_". "_ga" ergibt nichts - der einzige Unterstrich
 * steht vorn und trennt nichts ab. "_ga_ABC" ergibt "_ga_".
 */
function dt_consent_cookie_prefix( $name ) {
	$name = (string) $name;
	$rest = substr( $name, 1 );

	if ( false === $rest || '' === $rest ) {
		return '';
	}

	$position = strpos( $rest, '_' );

	if ( false === $position || $position < 1 ) {
		return '';
	}

	return substr( $name, 0, $position + 2 );
}

/**
 * Führt einen Fund in die Sammlung ein, je Seite (AK-51).
 */
function dt_consent_merge_finding( $stored, $finding ) {
	$page = $finding['page'];

	if ( ! isset( $stored[ $page ] ) && count( $stored ) >= DT_CONSENT_COLLECTION_PAGES ) {
		return $stored;
	}

	$current_hosts   = isset( $stored[ $page ]['hosts'] ) && is_array( $stored[ $page ]['hosts'] ) ? $stored[ $page ]['hosts'] : array();
	$current_cookies = isset( $stored[ $page ]['cookies'] ) && is_array( $stored[ $page ]['cookies'] ) ? $stored[ $page ]['cookies'] : array();

	$hosts   = array_values( array_unique( array_merge( $current_hosts, $finding['hosts'] ) ) );
	$cookies = array_values( array_unique( array_merge( $current_cookies, $finding['cookies'] ) ) );

	sort( $hosts );
	sort( $cookies );

	$stored[ $page ] = array(
		'hosts'   => array_slice( $hosts, 0, DT_CONSENT_COLLECTION_PER_PAGE ),
		'cookies' => array_slice( $cookies, 0, DT_CONSENT_COLLECTION_PER_PAGE ),
	);

	ksort( $stored );

	return $stored;
}

/**
 * Führt die gemessenen Cookieangaben zusammen.
 *
 * JEDE ANGABE TRÄGT IHR DATUM UND DIE PLUGIN-FASSUNG. Eine gemessene
 * Speicherdauer ohne Datum wird still falsch: Anbieter ändern sie, und ein
 * Katalogeintrag, dem man nicht ansieht, wann er entstand, ist irgendwann eine
 * Behauptung über die Vergangenheit. Dieselbe Überlegung wie beim Feld
 * 'checked' der Erkennungsdatenbank.
 *
 * DER NEUERE WERT GEWINNT. Wer heute misst, misst den heutigen Stand; ein
 * halbes Jahr alter Ablauf soll ihn nicht überstimmen.
 *
 * @param array<string, mixed> $alt Bisheriger Bestand.
 * @param array<string, array{host: string, expires: int}> $neu Aus diesem Fund.
 * @return array<string, mixed>
 */
function dt_consent_merge_cookie_meta( $alt, $neu ) {
	$heute   = gmdate( 'Y-m-d' );
	$fassung = defined( 'DT_CONSENT_VERSION' ) ? DT_CONSENT_VERSION : '';

	foreach ( $neu as $name => $angaben ) {
		$alt[ $name ] = array(
			'host'           => $angaben['host'],
			'expires'        => $angaben['expires'],
			'gemessen_am'    => $heute,
			'plugin_fassung' => $fassung,
		);
	}

	ksort( $alt );

	return $alt;
}

/**
 * Sortiert jeden gefundenen Host in eine von drei Schubladen.
 *
 * DAS IST DER KERN DIESES AUFTRAGS.
 *
 * | Schublade | Bedeutung |
 * |---|---|
 * | covered      | Gehört zu einem eingetragenen Dienst. Nichts zu tun. |
 * | addressable  | Kommt von einem registrierten Skript. Über dessen Kennung blockierbar - in der Einrichtungshilfe oben. |
 * | unreachable  | Wird geladen, aber das Blocking erreicht ihn nicht. |
 *
 * Die dritte Schublade ist der Grund, warum diese Funktion existiert. Ein
 * solcher Fund darf NICHT als Dienst übernommen werden: Er stünde dann im
 * Banner, als wäre er versorgt, und lüde weiter. Der Betreiber bekommt
 * stattdessen die Handlungsanweisung - aus dem Theme entfernen oder über
 * wp_enqueue_script einbinden, dann greift das Blocking.
 *
 * @param array $collection Sammlung je Seite.
 * @param array $services   Eingetragene Dienste.
 * @param array $inventory  Rohaufnahme aus Stufe 1 (handle, src).
 * @return array covered, addressable, unreachable - je Host mit Seiten.
 */
function dt_consent_classify_findings( $collection, $services, $inventory ) {
	$service_hosts = array();

	foreach ( $services as $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		$name = isset( $service['name'] ) ? (string) $service['name'] : '';

		if ( ! empty( $service['iframe_hosts'] ) && is_array( $service['iframe_hosts'] ) ) {
			foreach ( $service['iframe_hosts'] as $host ) {
				$host = dt_consent_normalize_host( $host );

				if ( '' !== $host ) {
					$service_hosts[ $host ] = $name;
				}
			}
		}
	}

	// Hosts, die zu einem registrierten Skript gehören - und die Kennung dazu.
	$inventory_hosts = array();

	foreach ( $inventory as $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['src'] ) ) {
			continue;
		}

		$host = dt_consent_normalize_host( (string) wp_parse_url( (string) $entry['src'], PHP_URL_HOST ) );

		if ( '' === $host ) {
			continue;
		}

		$handle = isset( $entry['handle'] ) ? (string) $entry['handle'] : '';

		if ( ! isset( $inventory_hosts[ $host ] ) ) {
			$inventory_hosts[ $host ] = array();
		}

		$inventory_hosts[ $host ][] = $handle;
	}

	// Kennungen, die bereits einem Dienst gehören.
	$assigned = dt_consent_assigned_handles( $services );

	$result = array(
		'covered'     => array(),
		'addressable' => array(),
		'unreachable' => array(),
	);

	$pages_by_host = array();

	foreach ( $collection as $page => $record ) {
		if ( ! is_array( $record ) || empty( $record['hosts'] ) || ! is_array( $record['hosts'] ) ) {
			continue;
		}

		foreach ( $record['hosts'] as $host ) {
			$host = dt_consent_normalize_host( $host );

			if ( '' === $host ) {
				continue;
			}

			if ( ! isset( $pages_by_host[ $host ] ) ) {
				$pages_by_host[ $host ] = array();
			}

			if ( ! in_array( (string) $page, $pages_by_host[ $host ], true ) ) {
				$pages_by_host[ $host ][] = (string) $page;
			}
		}
	}

	ksort( $pages_by_host );

	foreach ( $pages_by_host as $host => $pages ) {
		$row = array(
			'host'  => $host,
			'pages' => $pages,
		);

		$matched_service = dt_consent_service_name_for_host( $host, $service_hosts );

		if ( null !== $matched_service ) {
			$row['service'] = $matched_service;
			$result['covered'][] = $row;
			continue;
		}

		$handles = dt_consent_handles_for_host( $host, $inventory_hosts );

		if ( ! empty( $handles ) ) {
			$row['handles'] = $handles;

			// Gehört bereits eine der Kennungen zu einem Dienst, ist der Host
			// versorgt - auch ohne Eintrag unter iframe_hosts.
			foreach ( $handles as $handle ) {
				if ( isset( $assigned[ $handle ] ) && '' !== $assigned[ $handle ] ) {
					$row['service'] = $assigned[ $handle ];
					$result['covered'][] = $row;
					continue 2;
				}
			}

			$result['addressable'][] = $row;
			continue;
		}

		$result['unreachable'][] = $row;
	}

	return $result;
}

function dt_consent_service_name_for_host( $host, $service_hosts ) {
	foreach ( $service_hosts as $candidate => $name ) {
		if ( dt_consent_host_matches( $host, (string) $candidate ) ) {
			return $name;
		}
	}

	return null;
}

function dt_consent_handles_for_host( $host, $inventory_hosts ) {
	foreach ( $inventory_hosts as $candidate => $handles ) {
		if ( dt_consent_host_matches( $host, (string) $candidate ) ) {
			return $handles;
		}
	}

	return array();
}
