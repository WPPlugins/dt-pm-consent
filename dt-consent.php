<?php
/**
 * Plugin Name: DT-PM Consent
 * Description: GDPR and ePrivacy consent management for cookies and third-party services. Blocks scripts that require consent before they are executed.
 * Version: 1.2.9
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: DT PM GmbH
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dt-pm-consent
 * Domain Path: /languages
 *
 * Grundentscheidung der Architektur (SPEC FAB-001 Abschnitt 5.1): Das
 * ausgelieferte HTML ist für JEDEN Besucher identisch. Alle
 * einwilligungsbedürftigen Skripte stehen darin als inerte Platzhalter
 * (type="text/plain"), erst das Frontend-JS aktiviert sie nach vorliegender
 * Einwilligung.
 *
 * Der Grund ist Page-Caching: Würde dieses Plugin serverseitig je nach
 * Consent unterschiedliches HTML erzeugen, lieferte ein Cache-Plugin
 * (WP Rocket, LiteSpeed, Cloudflare) früher oder später die Variante eines
 * fremden Besuchers aus - und damit Tracking-Skripte an jemanden, der
 * abgelehnt hat. Deshalb wird das Consent-Cookie serverseitig NIRGENDWO
 * gelesen, um eine Ausgabeentscheidung zu treffen. Wer diese Regel später
 * aufweicht, macht das Plugin unter Cache still kaputt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Kein Direktzugriff.
}

define( 'DT_CONSENT_VERSION', '1.2.9' );
define( 'DT_CONSENT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DT_CONSENT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Name des First-Party-Cookies, in dem der Consent-Zustand liegt. Bewusst
 * ohne WordPress-Präfix und ohne Nutzerbezug - der Inhalt ist reiner
 * Zustand (siehe includes/registry.php, dt_consent_state_schema()).
 */
define( 'DT_CONSENT_COOKIE', 'dt_consent' );

/**
 * Slug der Kategorie, die per Definition keiner Einwilligung bedarf
 * (Paragraph 25 Abs. 2 Nr. 2 TDDDG). Sie ist im Admin nicht abwählbar und
 * wird vom Blocking-Filter übersprungen.
 */
define( 'DT_CONSENT_NECESSARY', 'necessary' );

/**
 * Die Marke für ein Feld, zu dem der Anbieter nichts sagt.
 *
 * SIE IST EIN BEZEICHNER UND KEIN ANZEIGETEXT - dieselbe Trennung wie beim
 * Nachweisarchiv seit 0.31.4. Stünde hier der deutsche Satz, stünde er auch
 * im Archiv; ein Archiv, das in zwei Sprachen geführt wurde, ist in zwei
 * Sprachen zu lesen. Übersetzt wird erst bei der Anzeige, über
 * dt_consent_display_value().
 *
 * WARUM ES SIE GIBT: Ein leeres Feld und "der Anbieter sagt dazu nichts"
 * sehen im Banner gleich aus, und der Betreiber kann daraus nicht ablesen, ob
 * er etwas nachtragen muss. Seit 0.33.0 trägt der mitgelieferte Katalog die
 * Marke überall dort, wo die eingetragene Quelle die Angabe nicht hergibt -
 * bei den 16 Einträgen sind das 27 von 64 Aussagenfeldern.
 */
define( 'DT_CONSENT_KEINE_ANGABE', 'keine-angabe' );

// ZUERST, VOR ALLEM ANDEREN: Sie haengt die beiden Sprachfilter ein. Was
// danach geladen wird, darf uebersetzen; was davor laedt, koennte eine
// Uebersetzung anfordern, bevor der Ersatz greift.
require_once DT_CONSENT_PLUGIN_DIR . 'includes/sprache.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/sprachdatei.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/registry.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/archive.php';
// Muss NACH archive.php geladen werden: die Aktivierung schreibt den ersten
// Eintrag ins Nachweisarchiv. Sie steht seit 0.29.0 in einer eigenen Datei,
// damit die Testebene sie ueberhaupt sehen kann - siehe dort.
require_once DT_CONSENT_PLUGIN_DIR . 'includes/installation.php';
// Muss NACH registry.php geladen werden: beide greifen auf
// dt_consent_normalize_host() und dt_consent_host_matches() zu. inventory.php
// haengt sich an wp_footer und laeuft deshalb auch im Frontend - allerdings
// nur fuer angemeldete Administratoren, siehe dort.
require_once DT_CONSENT_PLUGIN_DIR . 'includes/inventory.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/detection.php';
// Muss NACH registry.php geladen werden: die Stildateisuche benutzt
// dt_consent_host_matches(), dt_consent_normalize_host() und
// dt_consent_current_host() von dort. Sie haengt sich an wp_footer und laeuft
// nur fuer angemeldete Administratoren - siehe dort.
require_once DT_CONSENT_PLUGIN_DIR . 'includes/stylescan.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/collector.php';
require_once DT_CONSENT_PLUGIN_DIR . 'includes/origin.php';
// Muss NACH inventory.php und collector.php geladen werden: der Prüfbericht
// benutzt dt_consent_build_inventory(), dt_consent_classify_findings() und
// dt_consent_classify_cookies().
require_once DT_CONSENT_PLUGIN_DIR . 'includes/scan.php';
// Muss VOR frontend/banner.php geladen werden: banner.php ruft beim Rendern
// des Footers dt_consent_render_registry_snippets() aus blocking.php auf.
require_once DT_CONSENT_PLUGIN_DIR . 'frontend/blocking.php';
require_once DT_CONSENT_PLUGIN_DIR . 'frontend/banner.php';
// Muss NACH banner.php geladen werden: die Cookie-Erklärung benutzt
// dt_consent_service_facts() von dort. Das ist Absicht und die tragende
// Entscheidung aus FAB-010 Abschnitt 4.1 - eine Quelle, nicht zwei.
require_once DT_CONSENT_PLUGIN_DIR . 'frontend/policy.php';

if ( is_admin() ) {
	// tabs.php zuerst: settings-page.php verteilt darueber auf die Tabs.
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/tabs.php';
	// guided-setup.php vor den Seiten, die es benutzen: Die drei
	// Formular-Handler bestimmen ihr Ruecksprungziel ueber
	// dt_consent_form_return_url() von dort.
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/guided-setup.php';
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/overview-page.php';
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/settings-page.php';
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/sprache-abschnitt.php';
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/setup-page.php';
	// Die Live-Vorschau braucht den Renderer (frontend/banner.php) und die
	// Bereinigung der Texteingaben (admin/settings-page.php) - beide stehen darueber.
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/vorschau.php';
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/scan-page.php';
	// Muss NACH settings-page.php geladen werden: der Export haengt am
	// Nachweis-Tab, der dort gerendert wird.
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/archive-export.php';
	// Die Zeile im Menue, die auf die Kauffassung verweist. Ohne Abhaengigkeit
	// zu den Seiten darueber, deshalb zuletzt.
	require_once DT_CONSENT_PLUGIN_DIR . 'admin/kauffassung-hinweis.php';
}

register_activation_hook( __FILE__, 'dt_consent_activate' );

/*
 * Aufraeumarbeiten nach einem Update (EU-8).
 *
 * Priorität 20 und nicht die Vorgabe: Der Aufraeumer vergleicht gegen
 * uebersetzte Vorgaben, und die stehen erst bereit, wenn WordPress die
 * Textdomain verzoegert geladen hat. "init" ist der frueheste Zeitpunkt, an
 * dem das verlaesslich geht; die 20 laesst allem Vortritt, was sich frueher
 * auf "init" einhaengt.
 */
add_action( 'init', 'dt_consent_maybe_upgrade', 20 );

/*
 * ZUR TEXTDOMAIN: DER AUFRUF STEHT WIEDER DA, IN includes/sprache.php.
 *
 * Diese Stelle hat zweimal eine Messung getragen, und beide Male war die
 * Messung richtig und der Schluss daraus zu weit. Das gehoert vollstaendig
 * aufgeschrieben, weil der naechste, der hier aufraeumen will, sonst
 * dieselbe Runde dreht.
 *
 * ERSTE RUNDE, 06.09.2026. Hier stand bis 0.31.0:
 *
 *     add_action( 'init', 'dt_consent_load_textdomain' );
 *
 * Plugin Check meldet den Aufruf als entbehrlich, mit einem Nebensatz, an
 * dem alles haengt: "WHEN YOUR PLUGIN IS HOSTED ON WORDPRESS.ORG". Gemessen
 * wurde daraufhin am Zwilling, WordPress 6.9.4, WPLANG=de_DE: mit dem
 * Aufruf deutsch, ohne den Aufruf deutsch. Also flog er raus. Die Messung
 * stimmte. Der Schluss "wird nicht gebraucht" galt fuer 6.9.4.
 *
 * ZWEITE RUNDE, 28.09.2026, erster Teil. Eine Website auf "Deutsch (Sie)"
 * zeigte ein englisches Plugin in einem deutschen WordPress. Gemessen auf
 * 7.1: WordPress sucht dt-consent-de_DE_formal.mo, wir liefern
 * dt-consent-de_DE.mo, und einen Rueckfall von der einen auf die andere
 * gibt es fuer eine Textdomain nicht. Behoben in 1.0.3 mit zwei Filtern.
 * Dabei wurde die alte Messung auf 7.1 wiederholt und hielt - und ich habe
 * geschrieben, der fehlende Aufruf sei nicht die Ursache.
 *
 * DRITTE RUNDE, 28.09.2026, zweiter Teil - und hier kippt es. Das
 * veroeffentlichte 1.0.3 aenderte auf der betroffenen Website nichts.
 * Gemessen an einer frischen Installation, WordPress 6.6.2, mit genau
 * diesem Paket:
 *
 *   WPLANG=de_DE          WordPress: Einstellungen   DT Consent: Overview
 *   WPLANG=de_DE_formal   WordPress: Einstellungen   DT Consent: Overview
 *
 * Englisch, auch bei schlichtem de_DE. Der Grund: Das Nachladen zur
 * Laufzeit aus dem PLUGIN-EIGENEN Ordner - der Mechanismus, auf den sich
 * die erste Runde verliess - gibt es erst seit WordPress 6.7. Davor sieht
 * es nur wp-content/languages/plugins/, und dorthin liefert das
 * WordPress-Verzeichnis; dieses Plugin steht dort nicht.
 *
 * Der Kopf oben sagt "Requires at least: 6.2". Zwischen 6.2 und 6.6 hatte
 * dieses Plugin seit 0.31.0 also ueberhaupt keine deutsche Uebersetzung -
 * in jeder Variante, im Banner wie im Backend.
 *
 * WAS DARAUS FOLGT, UND WAS NICHT
 *
 * Der Aufruf ist zurueck (includes/sprache.php, auf "init" mit Prioritaet
 * 0). Die Warnung von Plugin Check bleibt damit stehen, und sie bleibt
 * unbehoben: "nicht anwendbar, solange wir selbst ausliefern" ist eine
 * gueltige Antwort. Sollte das Plugin einmal im WordPress-Verzeichnis
 * stehen, ist DAS der Zeitpunkt, die Frage neu zu stellen - nicht frueher.
 *
 * UND DIE LEHRE, DIE TEURER WAR ALS DER FEHLER: Eine Messung der Sprache
 * auf EINER WordPress-Fassung beweist nichts ueber die Fassungsspanne, die
 * der Kopf zusagt. Die Pruefmatrix hat seit 1.0.4 deshalb zwei Achsen.
 */

/**
 * Deinstallationsroutine liegt in uninstall.php (WordPress ruft sie
 * automatisch auf) - nicht hier, damit sie auch dann läuft, wenn das
 * Plugin beim Löschen gar nicht aktiv ist.
 */
