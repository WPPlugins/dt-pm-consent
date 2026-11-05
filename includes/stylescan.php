<?php
/**
 * Was Stildateien nachladen — und was davon nicht aufgehalten wird.
 *
 * DAS PROBLEM, DAS DAS LÖST
 *
 * Eine fremde Installation hat am 07.09.2026 an 0.31.5 gemessen: Ein
 * `@import url('https://fonts.googleapis.com/…')` in einer Stildatei lädt
 * weiter, während die Verwaltung „dieser Dienst wird blockiert" anzeigt.
 * Nachgemessen am Zwilling, ohne Einwilligung:
 *
 *     aufgehalten   <link rel=stylesheet> direkt vom Fremdhost
 *     GELADEN       @import in einem <style>-Block
 *     GELADEN       @import in einer eigenen Stildatei
 *     GELADEN       url() in einer @font-face-Regel
 *     GELADEN       background-image: url()
 *
 * Vier von fünf Wegen gehen durch. Der Grund ist einfach: Die Blockade hängt
 * an sechs Filtern, und keiner davon sieht CSS-INHALT. Aufgehalten wird ein
 * Stylesheet-`<link>` nach seinem HOST; was eine Stildatei innen tut, sieht
 * das Plugin nicht.
 *
 * Am schwersten wiegt der zweite Fall: Die Datei liegt auf dem EIGENEN Host,
 * ihr `<link>` hat also keinen Grund, aufgehalten zu werden — und lädt
 * trotzdem fremd nach. Google Fonts ist genau dieser Fall, und er ist der
 * meistabgemahnte (LG München I, 3 O 17493/20).
 *
 * ZUERST DIE WAHRHEIT, DANN DIE BLOCKADE
 *
 * Der Befund ist Klasse A (es lädt ohne Einwilligung) UND Klasse D (die
 * Oberfläche sagt etwas Unwahres). Diese Datei schließt die zweite Hälfte,
 * und die ist die billigere: Sie hält nichts auf, sie SAGT, was nicht
 * aufgehalten wird. Ein Fund, der als Mangel in der Einrichtungshilfe steht,
 * ist ehrlicher als eine Blockade, die es nicht gibt.
 *
 * WARUM DAS NICHT DIE BAUART IST, DIE FAB-002 VERWORFEN HAT
 *
 * FAB-002 hat die Durchsuchung der AUSGABE bei jedem Aufruf verworfen — das
 * kostet Rechenzeit bei jedem Besucher. Hier wird etwas anderes gelesen: eine
 * bekannte, endliche Menge registrierter Dateien, deren Inhalt sich nur
 * ändert, wenn die Datei sich ändert. Das Ergebnis hängt an Pfad und
 * Änderungszeitpunkt — einmal je Datei, nicht einmal je Besucher.
 *
 * Und es läuft ohnehin nur für angemeldete Administratoren, wie die
 * Bestandsaufnahme in inventory.php.
 *
 * WAS DAMIT NICHT ERREICHT IST
 *
 * Ein `<style>`-Block, den ein Theme direkt ins Markup schreibt, kommt an
 * keiner API vorbei; ihn zu finden hieße, die Ausgabe zu durchsuchen. Diese
 * Grenze steht in der readme, neben der zu wp_enqueue_script().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fassung des Fundformats. Wird sie erhöht, wirft die Aufnahme einmalig weg,
 * was eine ältere Fassung gesammelt hat - dieselbe Vorsorge wie beim
 * Bestandsverzeichnis.
 */
define( 'DT_CONSENT_STYLESCAN_SCHEMA', 1 );

add_action( 'wp_footer', 'dt_consent_record_frontend_styles', 999 );

/**
 * Schreibt mit, was die ausgegebenen Stildateien nachladen.
 *
 * Dieselben drei Bedingungen wie bei der Skriptaufnahme: kein Adminbereich,
 * angemeldeter Nutzer mit manage_options, und $wp_styles vorhanden. Fällt
 * eine weg, passiert nichts - stillschweigend, denn dies ist eine
 * Nebenaufgabe, die den Seitenaufbau eines Besuchers nie stören darf.
 */
function dt_consent_record_frontend_styles() {
	if ( is_admin() || ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Kein is_array() dahinter: dt_consent_collect_style_findings() gibt in
	// jedem Zweig ein Feld zurueck. Der Waechter stand hier und war tot -
	// PHPStan hat ihn gefunden. Anders als bei $stored weiter unten, wo
	// get_option() alles Moegliche liefern kann.
	$fresh = dt_consent_collect_style_findings();

	if ( (int) get_option( 'dt_consent_stylescan_schema', 0 ) < DT_CONSENT_STYLESCAN_SCHEMA ) {
		delete_option( 'dt_consent_style_findings' );
		update_option( 'dt_consent_stylescan_schema', DT_CONSENT_STYLESCAN_SCHEMA );
	}

	$stored = get_option( 'dt_consent_style_findings', array() );
	$stored = is_array( $stored ) ? $stored : array();

	$merged = dt_consent_merge_style_findings( $stored, $fresh );

	if ( $merged !== $stored ) {
		update_option( 'dt_consent_style_findings', $merged );
	}
}

/**
 * Die auf DIESER Seite ausgegebenen Stildateien, gelesen und ausgewertet.
 *
 * `$wp_styles->done` und nicht `->registered`: Letzteres ist die Liste aller
 * Stile, die WordPress KENNT - bei einem WooCommerce-Shop ein Vielfaches
 * dessen, was eine Seite lädt. Derselbe Fehler war in der ersten Fassung des
 * Bestandsverzeichnisses und hat dort eine formal richtige, praktisch
 * unbrauchbare Liste erzeugt.
 *
 * @return array<int, array<string, mixed>> Funde, je Datei und Fremdhost einer.
 */
function dt_consent_collect_style_findings() {
	global $wp_styles;

	if ( ! is_object( $wp_styles ) || ! isset( $wp_styles->registered ) || ! is_array( $wp_styles->registered ) ) {
		return array();
	}

	$done = isset( $wp_styles->done ) && is_array( $wp_styles->done ) ? $wp_styles->done : array();
	$funde = array();

	foreach ( $done as $handle ) {
		$handle = (string) $handle;

		if ( ! isset( $wp_styles->registered[ $handle ] ) ) {
			continue;
		}

		$src = isset( $wp_styles->registered[ $handle ]->src ) ? (string) $wp_styles->registered[ $handle ]->src : '';

		if ( '' === $src ) {
			continue;
		}

		$pfad = dt_consent_style_local_path( $src );

		// Eine Datei auf einem Fremdserver koennen wir nicht lesen - und
		// muessen es auch nicht: Ihr <link> wird bereits aufgehalten.
		if ( '' === $pfad ) {
			continue;
		}

		foreach ( dt_consent_foreign_hosts_in_style_file( $pfad ) as $treffer ) {
			$funde[] = array(
				'handle' => $handle,
				'datei'  => dt_consent_style_short_path( $pfad ),
				'host'   => $treffer['host'],
				'weg'    => $treffer['weg'],
			);
		}
	}

	return $funde;
}

/**
 * Der Dateipfad zu einer Stil-Adresse - oder '' fuer alles Fremde.
 *
 * Verglichen wird ueber dt_consent_host_matches(), damit dieselbe
 * Normalisierung greift wie bei der Blockade: Unicode-Punkte, Punycode,
 * abschliessender Punkt. Ein Host, der fuer die Blockade fremd ist, muss auch
 * hier fremd sein - sonst sagen zwei Stellen des Plugins Verschiedenes.
 *
 * @param string $src Adresse aus der Stilregistrierung.
 * @return string Absoluter Pfad oder ''.
 */
function dt_consent_style_local_path( $src ) {
	$src = (string) $src;

	if ( '' === $src ) {
		return '';
	}

	$host = wp_parse_url( dt_consent_normalize_url( $src ), PHP_URL_HOST );

	// Ohne Host ist die Adresse relativ - also eigen.
	if ( is_string( $host ) && '' !== $host ) {
		$eigen = dt_consent_current_host();

		if ( ! dt_consent_host_matches( $host, $eigen ) ) {
			return '';
		}
	}

	$pfad = (string) wp_parse_url( $src, PHP_URL_PATH );

	if ( '' === $pfad ) {
		return '';
	}

	/*
	 * VOM PFAD DER ADRESSE ZUM PFAD IM DATEISYSTEM - UND ZWAR UEBER ALLE
	 * PAARE, DIE WordPress KENNT.
	 *
	 * Bis 1.1.3 stand hier nur content_url() / WP_CONTENT_DIR, mit dem
	 * Kommentar "das einzige Paar, das WordPress zusagt". Das Pruefteam des
	 * Verzeichnisses hat am 02.11.2026 genau diese Zeile aufgefuehrt, und es
	 * hat recht: WordPress laesst den Plugin- und den Theme-Ordner einzeln
	 * konfigurieren (WP_PLUGIN_DIR/WP_PLUGIN_URL, register_theme_directory).
	 * Liegen sie ausserhalb von wp-content, fand diese Funktion dort
	 * NICHTS - und zwar still: Sie gab '' zurueck, und der Schriftenfund
	 * blieb aus.
	 *
	 * WAS DAS BEIM BETREIBER HEISST: Auf einer Installation mit verlegtem
	 * Theme-Ordner meldete die Pruefung "keine fremden Schriften gefunden",
	 * obwohl das Theme welche laedt. Eine Pruefung, die auf einer ganzen
	 * Klasse von Installationen nichts findet und Erfolg meldet, ist
	 * schlimmer als keine.
	 *
	 * DIE REIHENFOLGE IST ABSICHT: Plugin- und Theme-Ordner zuerst. Liegen
	 * sie innerhalb von wp-content - der Normalfall -, treffen mehrere Paare
	 * zu, und das spezifischere soll gewinnen. Mit content_url() zuerst
	 * waere das Ergebnis dasselbe, aber nur solange die Ordner wirklich
	 * darunter liegen; die Reihenfolge macht die Funktion unabhaengig davon.
	 */
	$paare = array();

	/*
	 * plugins_url() UND NICHT WP_PLUGIN_URL.
	 *
	 * Unsere eigene statische Pruefung verbietet die Konstante, und sie hat
	 * recht: plugins_url() beachtet Filter, mit denen eine Installation ihren
	 * Plugin-Ordner anders adressiert (etwa hinter einem Zwischenspeicher
	 * oder einer anderen Domain). Die Konstante kennt nur, was in der
	 * wp-config steht.
	 *
	 * GEMELDET HAT ES DIE CI, nicht ich: Lauf 41593417220, PHPStan,
	 * "Found usage of constant WP_PLUGIN_URL". Ich hatte PHPStan vor dem Push
	 * nicht laufen lassen - nur die Tests und PHPCS.
	 */
	if ( function_exists( 'plugins_url' ) && defined( 'WP_PLUGIN_DIR' ) ) {
		$paare[] = array( plugins_url(), WP_PLUGIN_DIR );
	}

	if ( function_exists( 'get_theme_root_uri' ) && function_exists( 'get_theme_root' ) ) {
		$paare[] = array( get_theme_root_uri(), get_theme_root() );
	}

	$paare[] = array( content_url(), WP_CONTENT_DIR );

	foreach ( $paare as $paar ) {
		$basis_url = (string) wp_parse_url( (string) $paar[0], PHP_URL_PATH );
		$basis_dir = (string) $paar[1];

		if ( '' === $basis_url || '' === $basis_dir || 0 !== strpos( $pfad, $basis_url ) ) {
			continue;
		}

		$datei = $basis_dir . substr( $pfad, strlen( $basis_url ) );

		if ( is_readable( $datei ) ) {
			return $datei;
		}
	}

	return '';
}

/**
 * Ein lesbarer Name fuer den Fund - ohne den absoluten Pfad des Servers.
 *
 * "themes/twentytwentyfour/style.css" sagt dem Betreiber, wo er nachsehen
 * muss. "/var/www/vhosts/kunde42/httpdocs/wp-content/themes/..." sagt ihm
 * dasselbe und nennt nebenbei die Verzeichnisstruktur des Servers - in einer
 * Oberflaeche, von der Bildschirmfotos in Tickets landen.
 *
 * @param string $pfad Absoluter Pfad.
 * @return string
 */
function dt_consent_style_short_path( $pfad ) {
	$pfad  = str_replace( '\\', '/', (string) $pfad );
	$basis = str_replace( '\\', '/', WP_CONTENT_DIR );

	if ( '' !== $basis && 0 === strpos( $pfad, $basis ) ) {
		return ltrim( substr( $pfad, strlen( $basis ) ), '/' );
	}

	return basename( $pfad );
}

/**
 * Liest eine Stildatei und nennt die Fremdhosts darin.
 *
 * ZWISCHENGESPEICHERT UEBER PFAD UND AENDERUNGSZEITPUNKT. Der Inhalt einer
 * Datei aendert sich nur, wenn die Datei sich aendert; ein zweiter Blick auf
 * dieselbe Fassung ist verlorene Zeit. Aendert sie sich, aendert sich die
 * Kennung, und es wird neu gelesen - ohne dass jemand daran denken muss.
 *
 * @param string $pfad Absoluter Pfad einer lesbaren Datei.
 * @return array<int, array{host: string, weg: string}>
 */
function dt_consent_foreign_hosts_in_style_file( $pfad ) {
	$stand = @filemtime( $pfad );
	$gross = @filesize( $pfad );

	if ( false === $stand || false === $gross ) {
		return array();
	}

	/*
	 * Eine Obergrenze, und sie ist keine Bequemlichkeit: Gebaute Stildateien
	 * grosser Themes erreichen mehrere Megabyte. Eine davon bei jedem
	 * Adminbesuch durch einen regulaeren Ausdruck zu schicken, waere genau die
	 * Rechenzeit, die diese Bauart vermeiden soll.
	 */
	if ( $gross > 2 * 1024 * 1024 ) {
		return array();
	}

	/*
	 * DER PRAEFIX IST 'dt_consent_css_' UND NICHT MEHR 'dtc_css_'.
	 *
	 * Rueckmeldung des Pruefteams vom 02.11.2026, Abschnitt "Use Prefixes":
	 * Ein Praefix muss mindestens vier Zeichen haben und unverwechselbar
	 * sein. 'dtc' sind drei, und 'css' ist so allgemein, dass ein anderes
	 * Plugin denselben Schluessel benutzen kann - dann liest eines die
	 * Zwischenergebnisse des anderen.
	 *
	 * DAS IST KEINE KENNUNG IM SINNE DER VERSIONIERUNGSREGEL. Ein
	 * Zwischenspeicher ist ein Zwischenspeicher: Was unter dem alten
	 * Schluessel liegt, wird nicht mehr gelesen und laeuft nach einer Woche
	 * von selbst ab. Verloren geht dabei nichts - der naechste Aufruf liest
	 * die Datei neu.
	 */
	$kennung = 'dt_consent_css_' . md5( $pfad . '|' . $stand . '|' . $gross );
	$aus_speicher = get_transient( $kennung );

	if ( is_array( $aus_speicher ) ) {
		return $aus_speicher;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Eigene Datei im Inhaltsverzeichnis, kein Netzabruf; WP_Filesystem verlangt Zugangsdaten, die im Frontend nicht vorliegen.
	$inhalt = @file_get_contents( $pfad );

	$treffer = false === $inhalt ? array() : dt_consent_foreign_hosts_in_css( (string) $inhalt );

	// Eine Woche: Der Schluessel traegt den Aenderungszeitpunkt, ein
	// veralteter Eintrag kann also gar nicht gelesen werden. Die Frist raeumt
	// nur auf, was nach einem Themewechsel liegenbleibt.
	set_transient( $kennung, $treffer, WEEK_IN_SECONDS );

	return $treffer;
}

/**
 * Die Fremdhosts in einem Stück CSS, mit dem Weg, auf dem sie geladen werden.
 *
 * @param string $css Inhalt einer Stildatei oder eines Stilblocks.
 * @return array<int, array{host: string, weg: string}>
 */
function dt_consent_foreign_hosts_in_css( $css ) {
	$css = (string) $css;

	if ( '' === $css ) {
		return array();
	}

	$eigen   = dt_consent_current_host();
	$treffer = array();
	$gesehen = array();

	/*
	 * ZWEI MUSTER, NICHT EINES.
	 *
	 * @import und url() sehen aehnlich aus und wiegen verschieden: Ein
	 * @import laedt eine ganze weitere Stildatei nach, ein url() eine Schrift
	 * oder ein Bild. Der Betreiber, der den Mangel liest, soll wissen, was
	 * ihn erwartet - "die Datei laedt eine weitere Datei nach" ist etwas
	 * anderes als "die Datei laedt eine Schrift".
	 *
	 * @import kommt in beiden Schreibweisen vor: mit url() und ohne.
	 */
	/*
	 * DIE BEIDEN BEREICHE MUESSEN GETRENNT WERDEN, SONST ZAEHLT JEDER IMPORT
	 * DOPPELT.
	 *
	 * "@import url('https://…')" enthaelt ein url(). Das zweite Muster trifft
	 * es also ebenfalls, und derselbe Host stuende zweimal in der Liste -
	 * einmal als "laedt eine weitere Stildatei", einmal als "laedt eine
	 * Schrift". Der zweite Eintrag waere schlicht falsch.
	 *
	 * Gefunden hat das der Test, nicht der Blick auf den regulaeren Ausdruck.
	 *
	 * Die @import-Anweisungen werden deshalb erst ausgewertet und dann aus dem
	 * Text genommen; das zweite Muster sieht nur, was uebrig bleibt.
	 */
	$ohne_import = (string) preg_replace( '/@import[^;]*;?/i', '', $css );

	$muster = array(
		'import' => array( '/@import\s+(?:url\(\s*)?[\'"]?(https?:)?\/\/([^\/\'")\s;]+)/i', $css ),
		'url'    => array( '/url\(\s*[\'"]?(https?:)?\/\/([^\/\'")\s]+)/i', $ohne_import ),
	);

	foreach ( $muster as $weg => $paar ) {
		list( $regel, $text ) = $paar;

		if ( ! preg_match_all( $regel, $text, $funde, PREG_SET_ORDER ) ) {
			continue;
		}

		foreach ( $funde as $fund ) {
			$host = dt_consent_normalize_host( (string) $fund[2] );

			if ( '' === $host || dt_consent_host_matches( $host, $eigen ) ) {
				continue;
			}

			$schluessel = $weg . '|' . $host;

			if ( isset( $gesehen[ $schluessel ] ) ) {
				continue;
			}

			$gesehen[ $schluessel ] = true;
			$treffer[]              = array( 'host' => $host, 'weg' => $weg );
		}
	}

	return $treffer;
}

/**
 * Führt neue Funde mit den gespeicherten zusammen.
 *
 * Alte Funde bleiben stehen, bis der Betreiber sie abräumt: Eine Stildatei,
 * die nur auf der Kasse geladen wird, verschwände sonst wieder, sobald er
 * die Startseite aufruft - und der Mangel wäre weg, ohne behoben zu sein.
 *
 * @param array $stored Bisherige Funde.
 * @param array $fresh  Funde dieses Seitenaufrufs.
 * @return array
 */
function dt_consent_merge_style_findings( $stored, $fresh ) {
	$zusammen = array();
	$gesehen  = array();

	foreach ( array_merge( (array) $stored, (array) $fresh ) as $fund ) {
		if ( ! is_array( $fund ) || ! isset( $fund['datei'], $fund['host'], $fund['weg'] ) ) {
			continue;
		}

		$schluessel = $fund['datei'] . '|' . $fund['host'] . '|' . $fund['weg'];

		if ( isset( $gesehen[ $schluessel ] ) ) {
			continue;
		}

		$gesehen[ $schluessel ] = true;
		$zusammen[]             = $fund;
	}

	return $zusammen;
}

/**
 * Die gespeicherten Funde, für die Oberfläche.
 *
 * @return array<int, array<string, mixed>>
 */
function dt_consent_style_findings() {
	$funde = get_option( 'dt_consent_style_findings', array() );

	return is_array( $funde ) ? $funde : array();
}
