<?php
/**
 * Herkunftssuche: Welches Plugin setzt dieses Cookie?
 *
 * DAS PROBLEM, DAS DAS LÖST
 *
 * Der Betreiber sieht "sbjs_current" und weiß nicht, was das ist. Er kann es
 * auch nicht wissen - der Name sagt nichts, und die Erkennungsdatenbank kennt
 * nun einmal nicht alles. Er steht vor einer Entscheidung ohne jede Grundlage.
 *
 * Es gibt aber einen Namen, den er sicher wiedererkennt: den seines eigenen
 * Plugins. Er hat es selbst installiert. Wenn das Werkzeug sagt "dieses
 * Cookie kommt aus 'Perfect WooCommerce Brands'", ist die Frage von "was ist
 * das?" zu "brauche ich das?" geworden - und die kann er beantworten.
 *
 * WIE
 *
 * Der Cookiename steht im Quelltext des Plugins, das ihn setzt: in PHP als
 * setcookie(), in JavaScript beim Schreiben von document.cookie. Es genügt
 * also, in den installierten Erweiterungen nach der Zeichenkette zu suchen.
 *
 * WAS DAS NICHT IST
 *
 * Kein Beweis. Ein Cookiename kann auch in einem Plugin auftauchen, das ihn
 * nur liest oder löscht - ein anderes Consent-Werkzeug etwa. Deshalb heißt
 * das Ergebnis in der Oberfläche "gefunden in", nicht "gesetzt von", und der
 * Betreiber entscheidet weiterhin selbst.
 *
 * -------------------------------------------------------------------------
 * DER UMBAU VOM 29.08.2026 - ZWEI PHASEN UND ETAPPEN
 * -------------------------------------------------------------------------
 *
 * Die erste Fassung hatte drei Fehler, alle vom Auftraggeber im Betrieb
 * bemerkt:
 *
 * 1. **Sie schloss /vendor/ pauschal aus.** Die Annahme war, dort lägen nur
 *    Fremdbibliotheken. Bei WordPress-Plugins stimmt das nicht: WooCommerce
 *    liefert den Action Scheduler und die Jetpack-Pakete unter vendor/ aus,
 *    Zahlungs-Plugins ihre eigenen Module ebenso. Es wurde also gerade dort
 *    nicht gesucht, wo bei den großen Erweiterungen der Code liegt.
 *
 * 2. **Sie nannte eine Zahl ohne Bezugsgröße.** "3000 Dateien durchsucht"
 *    beantwortet nicht die einzige Frage, die zählt: von wie vielen? Ein
 *    "nicht gefunden" ist nur dann eine Auskunft, wenn feststeht, dass alles
 *    durchsucht wurde (Handbuch Regel 2.12 und 2.7).
 *
 * 3. **Sie begrenzte sich an einer Dateizahl.** Gemessen am 29.08.2026:
 *    derselbe Suchvorgang schafft über gebündelte JS-Dateien 86 Dateien pro
 *    Sekunde und über typische PHP-Dateien 52.000 - Faktor 600. Eine Grenze
 *    von "6000 Dateien" bedeutet damit auf der einen Installation eine
 *    Sekunde und auf der anderen einen Serverabbruch. Zeit ist die einzige
 *    stabile Grenze; die Dateizahl war nur ihr Stellvertreter.
 *
 * Daraus folgt der Aufbau:
 *
 * **Phase 1, Bestandsaufnahme.** Nur den Verzeichnisbaum durchlaufen, nichts
 * lesen. Liefert die Bezugsgröße, die gefehlt hat. Der Durchlauf ohne Lesen
 * ist vernachlässigbar - 12.520 Einträge in 0,03 Sekunden in derselben
 * Messung.
 *
 * **Phase 2, Etappen entlang der Erweiterungen.** Eine Etappe ist ein Klick,
 * ein Serveraufruf, ein Zeitbudget. Der Merkpunkt ist ein ORDNERNAME und kein
 * Zähler - der bleibt gültig, auch wenn das Dateisystem seine Reihenfolge
 * ändert, und der Anwender liest Namen statt Zahlen.
 *
 * **Nie im Hintergrund.** Kein Cron, keine automatische Schleife, ein Aufruf
 * zur Zeit. Diese Suche läuft auf dem Live-Shop des Betreibers; sie darf ihn
 * nicht belasten, ohne dass er es angestoßen hat und sieht.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dateien über dieser Größe werden nicht gelesen.
 *
 * Zwei Megabyte trifft gebündelte und minifizierte Skripte. Ein Cookiename
 * kann dort stehen - aber eine einzelne Datei, die eine ganze Etappe
 * auffrisst, kostet mehr, als der seltene Treffer wert ist. Die
 * Bestandsaufnahme zählt diese Dateien und die Oberfläche nennt sie, damit
 * die Lücke sichtbar bleibt statt still zu sein.
 */
define( 'DT_CONSENT_SCAN_MAX_FILE_BYTES', 2 * 1024 * 1024 );

/**
 * Zeitbudget einer Etappe in Sekunden, bevor das Limit des Servers
 * dagegenspricht.
 */
define( 'DT_CONSENT_SCAN_SECONDS', 10 );

/**
 * Kürzeste Länge eines Cookienamens, nach dem überhaupt gesucht wird.
 *
 * "_ga" käme in jedem minifizierten Skript zufällig vor. Ein Treffer, der
 * nichts bedeutet, ist schlechter als kein Treffer.
 */
define( 'DT_CONSENT_SCAN_MIN_NAME', 5 );

/**
 * Wie viel Zeit diese Etappe haben darf.
 *
 * Nie mehr als die Hälfte dessen, was der Server zulässt. Ein Aufruf, der
 * absichtlich bis an das Limit läuft, endet irgendwann in einem weißen
 * Bildschirm statt in einem Ergebnis - und ein abgebrochener Lauf ohne
 * Rückmeldung ist schlimmer als ein kurzer mit Fortschritt.
 *
 * max_execution_time = 0 heißt "unbegrenzt" (Kommandozeile). Dann gilt das
 * gewünschte Budget unverändert.
 */
function dt_consent_scan_budget( $wanted = DT_CONSENT_SCAN_SECONDS ) {
	$wanted = max( 1, (int) $wanted );
	$limit  = (int) ini_get( 'max_execution_time' );

	if ( $limit <= 0 ) {
		return $wanted;
	}

	return max( 3, min( $wanted, (int) floor( $limit / 2 ) ) );
}

/**
 * Verzeichnisse, die nie durchsucht werden.
 *
 * **Bewusst kurz.** Bis zum 29.08.2026 standen hier auch /vendor/, /tests/
 * und /test/ - und genau das war der Fehler: Unter vendor/ liegt bei
 * WordPress-Plugins der ausgelieferte Code der Erweiterung selbst.
 *
 * Was bleibt, ist wirklich Ballast: node_modules gehört zur Entwicklung und
 * nicht zur Auslieferung, .git ist Versionsgeschichte, languages sind
 * Übersetzungen, und vendor/composer ist der erzeugte Autoloader.
 */
function dt_consent_scan_skips_path( $path ) {
	$path = str_replace( '\\', '/', $path );

	foreach ( array( '/node_modules/', '/.git/', '/languages/', '/vendor/composer/' ) as $fragment ) {
		if ( false !== strpos( $path, $fragment ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Kommt diese Datei überhaupt als Fundort in Frage?
 *
 * Eine Stelle für die Entscheidung, damit Bestandsaufnahme und Suche
 * garantiert denselben Maßstab anlegen. Zwei getrennte Filter wären die
 * naheliegendste Art, einen Fortschrittsbalken zu bauen, der nie 100 Prozent
 * erreicht.
 *
 * @return string '' = kommt in Frage, sonst der Grund für das Überspringen.
 */
function dt_consent_scan_skip_reason( $path, $size ) {
	if ( dt_consent_scan_skips_path( $path ) ) {
		return 'ordner';
	}

	$extension = strtolower( pathinfo( (string) $path, PATHINFO_EXTENSION ) );

	if ( 'php' !== $extension && 'js' !== $extension ) {
		return 'endung';
	}

	if ( (int) $size > DT_CONSENT_SCAN_MAX_FILE_BYTES ) {
		return 'zu_gross';
	}

	return '';
}

/**
 * Die Dateien einer Einheit, in fester Reihenfolge.
 *
 * Sortiert, weil der Merkpunkt einer unterbrochenen Suche ein Index in diese
 * Liste ist. Die Reihenfolge eines Verzeichnisiterators ist vom Dateisystem
 * abhängig; sortiert ist sie es nicht mehr.
 *
 * Gelesen wird hier nichts - nur der Baum durchlaufen. Das ist der billige
 * Teil.
 */
function dt_consent_scan_files_of( $dir ) {
	$files = array();

	if ( ! is_dir( $dir ) ) {
		return $files;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);

	foreach ( $iterator as $path => $info ) {
		if ( ! $info->isFile() ) {
			continue;
		}

		$path = (string) $path;

		if ( '' !== dt_consent_scan_skip_reason( $path, $info->getSize() ) ) {
			continue;
		}

		$files[] = $path;
	}

	sort( $files, SORT_STRING );

	return $files;
}

/**
 * Die Bestandsaufnahme einer Einheit (Phase 1).
 *
 * Zählt, was durchsucht wird und was nicht - je Grund getrennt. Der Anwender
 * bekommt damit keine nackte Zahl, sondern eine Bezugsgröße und eine Liste
 * der Lücken.
 */
function dt_consent_scan_count( $dir ) {
	$result = array(
		'files'   => 0,
		'bytes'   => 0,
		'ordner'  => 0,
		'endung'  => 0,
		'zu_gross' => 0,
	);

	if ( ! is_dir( $dir ) ) {
		return $result;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);

	foreach ( $iterator as $path => $info ) {
		if ( ! $info->isFile() ) {
			continue;
		}

		$size   = (int) $info->getSize();
		$reason = dt_consent_scan_skip_reason( (string) $path, $size );

		if ( '' !== $reason ) {
			$result[ $reason ]++;
			continue;
		}

		$result['files']++;
		$result['bytes'] += $size;
	}

	return $result;
}

/**
 * Durchsucht EINE Einheit ab einer Position, bis die Zeit abgelaufen ist.
 *
 * @param string $dir      Verzeichnis der Einheit.
 * @param array  $names    Gesuchte Namen (bereits gefiltert).
 * @param int    $from     Position, ab der weitergesucht wird.
 * @param float  $deadline Zeitpunkt, an dem abgebrochen wird.
 * @return array found, scanned, next (int = weiter ab hier, null = fertig)
 */
function dt_consent_scan_unit( $dir, $names, $from, $deadline ) {
	$files = dt_consent_scan_files_of( $dir );
	$total = count( $files );
	$from  = max( 0, (int) $from );

	$result = array(
		'found'   => array(),
		'scanned' => 0,
		'next'    => null,
	);

	for ( $i = $from; $i < $total; $i++ ) {
		// Die Zeit wird VOR der Datei geprüft, nicht danach. Eine große
		// Datei darf das Budget überziehen, aber nur um sich selbst.
		if ( microtime( true ) >= $deadline ) {
			$result['next'] = $i;

			return $result;
		}

		$path = $files[ $i ];

		/*
		 * EINE ORTLICHE DATEI, KEINE ADRESSE.
		 *
		 * PHPCS empfiehlt hier wp_remote_get() "fuer entfernte URLs". $path
		 * kommt aus der Dateiliste des Themes und der Plugins auf DIESEM
		 * Server - eine Adresse kann hier gar nicht stehen, sonst faende die
		 * Herkunftssuche nichts. wp_remote_get() wuerde daraus einen
		 * HTTP-Aufruf machen, den das Plugin ausdruecklich nicht tut
		 * (Richtlinie 7: kein Netzverkehr ohne Zutun des Betreibers).
		 */
		// phpcs:ignore WordPress.PHP.NoSilencedErrors -- Eine unlesbare Datei ist kein Grund, die Suche abzubrechen.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Oertliche Datei aus der eigenen Installation, keine URL.
		$content = @file_get_contents( $path );

		$result['scanned']++;

		if ( false === $content || '' === $content ) {
			continue;
		}

		foreach ( $names as $name ) {
			if ( isset( $result['found'][ $name ] ) ) {
				continue;
			}

			if ( false !== strpos( $content, $name ) ) {
				$result['found'][ $name ] = array(
					'dir'  => dt_consent_extension_folder( $path ),
					'file' => basename( $path ),
				);
			}
		}
	}

	return $result;
}

/**
 * Die Einheiten der Suche: je Erweiterung eine.
 *
 * Die Einheit ist bewusst der Ordner einer Erweiterung und keine Dateizahl.
 * Der Anwender sieht damit im Fortschritt Namen, die er kennt - und der
 * Merkpunkt einer unterbrochenen Suche ist ein Ordnername statt eines
 * Zählers, der beim nächsten Aufruf auf eine andere Datei zeigen könnte.
 */
function dt_consent_scan_units() {
	$roots = array();

	if ( defined( 'WP_PLUGIN_DIR' ) ) {
		$roots[] = WP_PLUGIN_DIR;
	}

	if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
		$roots[] = WPMU_PLUGIN_DIR;
	}

	if ( function_exists( 'get_theme_root' ) ) {
		$roots[] = get_theme_root();
	}

	$units = array();

	foreach ( $roots as $root ) {
		if ( ! is_dir( $root ) ) {
			continue;
		}

		// Dateien direkt im Wurzelverzeichnis - etwa hello.php - gehören zu
		// einer Sammel-Einheit, sonst fielen sie hinten herunter.
		$units[ $root ] = array(
			'key'   => $root,
			'label' => basename( $root ),
			'path'  => $root,
			'flach' => true,
		);

		foreach ( (array) glob( $root . '/*', GLOB_ONLYDIR ) as $ordner ) {
			$units[ $ordner ] = array(
				'key'   => $ordner,
				'label' => basename( $ordner ),
				'path'  => $ordner,
				'flach' => false,
			);
		}
	}

	ksort( $units );

	return array_values( $units );
}

/**
 * Namen, nach denen überhaupt gesucht wird.
 */
function dt_consent_scan_wanted_names( $names ) {
	$wanted = array();

	foreach ( (array) $names as $name ) {
		$name = trim( (string) $name );

		if ( strlen( $name ) >= DT_CONSENT_SCAN_MIN_NAME && ! in_array( $name, $wanted, true ) ) {
			$wanted[] = $name;
		}
	}

	return $wanted;
}

/**
 * Der Zustand einer laufenden oder abgeschlossenen Suche.
 */
function dt_consent_origin_scan_state() {
	$stored = get_option( 'dt_consent_origin_scan', array() );

	if ( ! is_array( $stored ) || empty( $stored['units'] ) ) {
		return null;
	}

	return $stored;
}

/**
 * Beginnt eine Suche: Bestandsaufnahme aufnehmen, Zustand anlegen.
 *
 * Phase 1 läuft hier vollständig durch. Sie liest keine Datei und ist
 * deshalb auch auf großen Installationen in Sekundenbruchteilen fertig.
 */
function dt_consent_start_origin_scan( $names ) {
	$units  = dt_consent_scan_units();
	$wanted = dt_consent_scan_wanted_names( $names );

	$inventar = array(
		'files'    => 0,
		'bytes'    => 0,
		'ordner'   => 0,
		'endung'   => 0,
		'zu_gross' => 0,
	);

	$liste = array();

	foreach ( $units as $unit ) {
		$zahl = dt_consent_scan_count( $unit['path'] );

		// Eine Einheit ohne durchsuchbare Datei kommt gar nicht erst in die
		// Liste - sonst stünde im Fortschritt ein Name, bei dem nichts
		// passiert.
		if ( 0 === $zahl['files'] && ! $unit['flach'] ) {
			continue;
		}

		foreach ( array_keys( $inventar ) as $schluessel ) {
			$inventar[ $schluessel ] += $zahl[ $schluessel ];
		}

		$unit['files'] = $zahl['files'];
		$liste[]       = $unit;
	}

	$state = array(
		'names'    => $wanted,
		'units'    => $liste,
		'inventar' => $inventar,
		'position' => 0,
		'offset'   => 0,
		'scanned'  => 0,
		'origins'  => array(),
		'letzte'   => array(),
		'fertig'   => empty( $wanted ) || empty( $liste ),
		'begonnen' => time(),
	);

	update_option( 'dt_consent_origin_scan', $state, false );

	return $state;
}

/**
 * Eine Etappe: sucht weiter, bis das Zeitbudget aufgebraucht ist.
 *
 * Gibt den fortgeschriebenen Zustand zurück. Ist er 'fertig', wurde entweder
 * alles durchsucht oder jeder gesuchte Name gefunden.
 */
function dt_consent_continue_origin_scan( $state, $budget = null ) {
	if ( ! is_array( $state ) || ! empty( $state['fertig'] ) ) {
		return $state;
	}

	$deadline = microtime( true ) + ( null === $budget ? dt_consent_scan_budget() : (float) $budget );
	$offen    = array();

	foreach ( $state['names'] as $name ) {
		if ( ! isset( $state['origins'][ $name ] ) ) {
			$offen[] = $name;
		}
	}

	$state['letzte'] = array();

	while ( $state['position'] < count( $state['units'] ) ) {
		// Alles gefunden - jede weitere Datei wäre verlorene Zeit auf einem
		// Live-Shop.
		if ( empty( $offen ) ) {
			$state['fertig'] = true;

			break;
		}

		if ( microtime( true ) >= $deadline ) {
			break;
		}

		$unit  = $state['units'][ $state['position'] ];
		$etappe = dt_consent_scan_unit( $unit['path'], $offen, $state['offset'], $deadline );

		$state['scanned'] += $etappe['scanned'];

		foreach ( $etappe['found'] as $name => $treffer ) {
			$state['origins'][ $name ] = $treffer;
			$offen                     = array_values( array_diff( $offen, array( $name ) ) );
		}

		if ( null === $etappe['next'] ) {
			$state['letzte'][] = $unit['label'];
			$state['position']++;
			$state['offset'] = 0;
		} else {
			$state['offset'] = (int) $etappe['next'];
		}
	}

	if ( $state['position'] >= count( $state['units'] ) ) {
		$state['fertig'] = true;
	}

	update_option( 'dt_consent_origin_scan', $state, false );

	if ( ! empty( $state['fertig'] ) ) {
		dt_consent_store_origin_result( $state );
	}

	return $state;
}

/**
 * Schreibt das Ergebnis dorthin, wo die Oberfläche es liest.
 *
 * Getrennt vom Laufzustand: Das Ergebnis überlebt, der Laufzustand wird beim
 * nächsten Start überschrieben.
 */
function dt_consent_store_origin_result( $state ) {
	$origins = array();

	foreach ( $state['origins'] as $name => $hit ) {
		$origins[ $name ] = array(
			'folder' => $hit['dir'],
			'label'  => dt_consent_readable_extension_name( $hit['dir'] ),
			'file'   => $hit['file'],
		);
	}

	$nicht_gefunden = array();

	foreach ( $state['names'] as $name ) {
		if ( ! isset( $origins[ $name ] ) ) {
			$nicht_gefunden[] = $name;
		}
	}

	update_option(
		'dt_consent_cookie_origins',
		array(
			'origins'        => $origins,
			'scanned'        => (int) $state['scanned'],
			'gesamt'         => (int) $state['inventar']['files'],
			'uebersprungen'  => array(
				'ordner'   => (int) $state['inventar']['ordner'],
				'zu_gross' => (int) $state['inventar']['zu_gross'],
			),
			'nicht_gefunden' => $nicht_gefunden,
			/*
			 * "Vollstaendig" heisst: jede Datei der Bestandsaufnahme wurde
			 * gelesen. Das ist NICHT dasselbe wie "der Lauf ist beendet" - er
			 * endet auch, sobald jeder gesuchte Name gefunden ist.
			 *
			 * Der Unterschied traegt die wichtigste Aussage dieser Seite: Nur
			 * nach einem vollstaendigen Lauf darf dort stehen, ein Name komme
			 * "in keiner installierten Erweiterung" vor (Handbuch Regel 2.12).
			 */
			'vollstaendig'   => (int) $state['scanned'] >= (int) $state['inventar']['files'],
			'geprueft_am'    => time(),
		)
	);
}

/**
 * Bricht eine laufende Suche ab und verwirft den Zustand.
 *
 * Das gespeicherte ERGEBNIS bleibt: Was in einem früheren Lauf gefunden
 * wurde, bleibt richtig.
 */
function dt_consent_reset_origin_scan() {
	delete_option( 'dt_consent_origin_scan' );
}

/**
 * Der Ordnername der Erweiterung, in der die Datei liegt.
 *
 * Aus ".../wp-content/plugins/woocommerce/assets/js/x.js" wird
 * "woocommerce" - das ist der Name, den der Betreiber in seiner Plugin-Liste
 * sieht.
 */
function dt_consent_extension_folder( $path ) {
	$path = str_replace( '\\', '/', (string) $path );

	foreach ( array( '/plugins/', '/themes/', '/mu-plugins/' ) as $marker ) {
		$position = strpos( $path, $marker );

		if ( false === $position ) {
			continue;
		}

		$rest     = substr( $path, $position + strlen( $marker ) );
		$segments = explode( '/', $rest );

		if ( ! empty( $segments[0] ) ) {
			return $segments[0];
		}
	}

	return '';
}

/**
 * Macht aus einem Ordnernamen den Namen, den WordPress in der Plugin-Liste
 * anzeigt.
 *
 * "perfect-woocommerce-brands" allein hilft schon; "Perfect WooCommerce
 * Brands" ist das, was der Betreiber tatsächlich vor Augen hat.
 */
function dt_consent_readable_extension_name( $folder ) {
	$folder = (string) $folder;

	if ( '' === $folder || ! function_exists( 'get_plugins' ) ) {
		return $folder;
	}

	foreach ( get_plugins() as $file => $data ) {
		if ( 0 === strpos( $file, $folder . '/' ) && ! empty( $data['Name'] ) ) {
			return (string) $data['Name'];
		}
	}

	return $folder;
}

/**
 * Das gespeicherte Ergebnis der letzten abgeschlossenen Suche.
 */
function dt_consent_cookie_origins() {
	$stored = get_option( 'dt_consent_cookie_origins', array() );

	$leer = array(
		'origins'        => array(),
		'scanned'        => 0,
		'gesamt'         => 0,
		'uebersprungen'  => array( 'ordner' => 0, 'zu_gross' => 0 ),
		'nicht_gefunden' => array(),
		'vollstaendig'   => false,
		'geprueft_am'    => 0,
	);

	if ( ! is_array( $stored ) || ! isset( $stored['origins'] ) || ! is_array( $stored['origins'] ) ) {
		return $leer;
	}

	return array_merge( $leer, $stored );
}

/**
 * Wie weit ist die laufende Suche - in Prozent der Bestandsaufnahme.
 */
function dt_consent_origin_scan_progress( $state ) {
	if ( ! is_array( $state ) ) {
		return 0;
	}

	$gesamt = isset( $state['inventar']['files'] ) ? (int) $state['inventar']['files'] : 0;

	if ( $gesamt <= 0 ) {
		return 100;
	}

	if ( ! empty( $state['fertig'] ) ) {
		return 100;
	}

	return (int) min( 99, floor( ( (int) $state['scanned'] / $gesamt ) * 100 ) );
}

/**
 * Die Herkunft zu einer Gruppe von Cookies - der erste Treffer genügt.
 */
function dt_consent_origin_for_group( $cookies, $origins ) {
	foreach ( $cookies as $name ) {
		if ( isset( $origins[ (string) $name ] ) ) {
			return $origins[ (string) $name ];
		}
	}

	return null;
}

/**
 * Die Namen, die es derzeit unterhalb von plugins/, mu-plugins/ und themes/
 * gibt - Ordner UND Dateien.
 *
 * Die Dateien gehoeren dazu, weil dt_consent_extension_folder() bei einem
 * Ein-Datei-Plugin (hello.php liegt direkt in plugins/) genau diesen
 * Dateinamen zurueckgibt. Wer hier nur Ordner sammelt, erklaert jedes
 * Ein-Datei-Plugin faelschlich fuer deinstalliert.
 */
function dt_consent_installed_extension_folders() {
	$roots = array();

	if ( defined( 'WP_PLUGIN_DIR' ) ) {
		$roots[] = WP_PLUGIN_DIR;
	}

	if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
		$roots[] = WPMU_PLUGIN_DIR;
	}

	if ( function_exists( 'get_theme_root' ) ) {
		$roots[] = get_theme_root();
	}

	$namen = array();

	foreach ( $roots as $root ) {
		if ( ! is_dir( $root ) ) {
			continue;
		}

		foreach ( (array) glob( $root . '/*' ) as $eintrag ) {
			$namen[ basename( $eintrag ) ] = true;
		}
	}

	return array_keys( $namen );
}

/**
 * Fundorte, deren Erweiterung es nicht mehr gibt.
 *
 * WOZU
 *
 * Es ist die einzige Stelle, an der dieses Plugin von sich aus sagen kann,
 * dass eine Konfiguration veraltet ist. Ein Dienst, dessen Erweiterung
 * deinstalliert wurde, blockiert weiter etwas, das gar nicht mehr geladen
 * wird - das faellt sonst nie jemandem auf.
 *
 * WARUM DIE ORDNERLISTE UEBERGEBEN WIRD
 *
 * Damit diese Funktion nichts vom Dateisystem wissen muss und pruefbar
 * bleibt. Wer sie mit einer LEEREN Liste aufruft, bekaeme sonst "alles
 * deinstalliert" - deshalb gibt sie bei leerer Liste nichts zurueck. Eine
 * Warnung, die aus fehlenden Daten entsteht, ist schlimmer als keine.
 */
function dt_consent_stale_origins( $origins, $vorhandene_ordner ) {
	if ( empty( $vorhandene_ordner ) || ! is_array( $vorhandene_ordner ) ) {
		return array();
	}

	if ( empty( $origins['origins'] ) || ! is_array( $origins['origins'] ) ) {
		return array();
	}

	$vorhanden = array_flip( array_map( 'strval', $vorhandene_ordner ) );
	$veraltet  = array();

	foreach ( $origins['origins'] as $name => $treffer ) {
		$ordner = isset( $treffer['folder'] ) ? (string) $treffer['folder'] : '';

		if ( '' === $ordner || isset( $vorhanden[ $ordner ] ) ) {
			continue;
		}

		$veraltet[] = array(
			'name'   => (string) $name,
			'folder' => $ordner,
			'label'  => isset( $treffer['label'] ) && '' !== $treffer['label'] ? (string) $treffer['label'] : $ordner,
		);
	}

	usort(
		$veraltet,
		static function ( $a, $b ) {
			return strcmp( $a['name'], $b['name'] );
		}
	);

	return $veraltet;
}

/**
 * Der Satz zur Herkunft eines einzelnen Cookies - oder nichts.
 *
 * Drei Faelle, und der Unterschied zwischen den beiden letzten ist der
 * wichtige: "kommt in keiner Erweiterung vor" darf nur nach einem
 * VOLLSTAENDIGEN Lauf stehen. Sonst waere es eine Aussage ueber Dateien, die
 * niemand gelesen hat (Handbuch Regel 2.12).
 */
function dt_consent_origin_hint( $name, $origins ) {
	$name = (string) $name;

	if ( isset( $origins['origins'][ $name ] ) ) {
		$treffer = $origins['origins'][ $name ];
		$label   = isset( $treffer['label'] ) && '' !== $treffer['label']
			? (string) $treffer['label']
			: (string) $treffer['folder'];

		if ( '' === $label ) {
			return '';
		}

		/* translators: %s: Name der Erweiterung. */
		return sprintf( __( 'comes from %s', 'dt-pm-consent' ), $label );
	}

	$nicht_gefunden = isset( $origins['nicht_gefunden'] ) && is_array( $origins['nicht_gefunden'] )
		? $origins['nicht_gefunden']
		: array();

	if ( in_array( $name, $nicht_gefunden, true ) && ! empty( $origins['vollstaendig'] ) ) {
		return __( 'not found in any installed extension', 'dt-pm-consent' );
	}

	return __( 'origin not yet determined', 'dt-pm-consent' );
}
