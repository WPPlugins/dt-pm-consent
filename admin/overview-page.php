<?php
/**
 * Der Tab "Übersicht".
 *
 * WAS DIESE SEITE IST
 *
 * Die Antwort auf die Frage, die ein Betreiber beim Öffnen des Plugins
 * tatsächlich hat: "Steht das jetzt, oder fehlt noch etwas?"
 *
 * WAS SIE AUSDRÜCKLICH NICHT IST
 *
 * Ein grüner Haken für Rechtskonformität. Das Plugin kann prüfen, ob seine
 * eigenen Angaben vollständig sind - es kann nicht prüfen, ob sie stimmen,
 * und schon gar nicht, ob die Website damit rechtmäßig arbeitet. Wer aus
 * "keine offenen Punkte" ein "alles in Ordnung" macht, hat den Unterschied
 * nicht verstanden, und die Seite sagt das auch so.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Was die Übersicht anzeigt - als reine Rechnung, ohne Ausgabe.
 *
 * Eigene Funktion, damit die Aussagen der Seite prüfbar sind. Eine
 * Statusseite, deren Aussagen niemand nachrechnet, ist eine Beruhigungspille.
 *
 * Die Absicherung in Zeile 1 des Rumpfes ist kein Zierrat: dt_consent_get_services()
 * liest eine Option, und eine Option kann alles enthalten, was jemals jemand
 * hineingeschrieben hat. Der Typ ist deshalb ausdrücklich "array|null" - eine
 * frühere Fassung dieses Blocks behauptete "array" und machte die Absicherung
 * damit zu totem Code, den die statische Prüfung zu Recht anmahnte.
 *
 * @param array|null $services          Eingetragene Dienste.
 * @param array      $texts             Bannertexte.
 * @param array|null $last_scan         Letzter Prüfbericht oder null.
 * @param bool       $collector_enabled Läuft der Sammler?
 * @param int        $now               Jetzt.
 * @param string     $fallback_privacy  Datenschutzseite aus WordPress.
 */
function dt_consent_overview_facts( $services, $texts, $last_scan, $collector_enabled, $now, $fallback_privacy = '', $categories = null ) {
	$services = is_array( $services ) ? $services : array();

	/*
	 * Die Kategorien werden als LETZTES Argument mit Vorgabewert ergaenzt
	 * (FAB-010): So bleibt jeder bestehende Aufruf gueltig. Wird nichts
	 * uebergeben, werden sie geholt - die Uebergabe ist nur dafuer da, dass
	 * der Test ohne Datenbankzustand auskommt.
	 */
	$categories = null === $categories ? dt_consent_get_categories() : $categories;

	$incomplete = 0;

	foreach ( $services as $service ) {
		if ( is_array( $service ) && ! empty( dt_consent_missing_fields( $service ) ) ) {
			$incomplete++;
		}
	}

	/*
	 * Dienste mit einem Mangel, der KEINE fehlende Pflichtangabe ist: nicht
	 * widerrufbar oder ohne Wirkung (AK-126, AK-127).
	 *
	 * Sie werden hier mitgezaehlt, weil die Uebersicht sonst "nichts offen"
	 * meldet, waehrend ein Dienst nicht widerrufbar ist. "Unveraendert" und
	 * "in Ordnung" sind nicht dasselbe - dasselbe Argument wie beim
	 * Pruefbericht (FAB-002 Abschnitt 4.6).
	 */
	$defective = dt_consent_count_defective_services( $services, $categories );

	$missing_links = dt_consent_missing_legal_links( $texts, $fallback_privacy );

	$scan_time = ( is_array( $last_scan ) && ! empty( $last_scan['time'] ) ) ? (int) $last_scan['time'] : 0;
	$open      = ( is_array( $last_scan ) && ! empty( $last_scan['open'] ) ) ? $last_scan['open'] : array();

	/*
	 * -------------------------------------------------------------------
	 * DIESELBE QUELLE WIE DER GEFUEHRTE ABLAUF - und das war sie nicht.
	 *
	 * BEFUND DT VOM 31.10.2026, beim Benutzen gefunden: Die Uebersicht
	 * meldete "14 Funde aus der letzten Pruefung sind keinem Dienst
	 * zugeordnet" und schickte zur Einrichtung. Dort stand im vierten
	 * Schritt: "Nichts offen: jeder Fund zugeordnet." Abschliessen fuehrte
	 * zurueck zur Uebersicht - mit denselben 14.
	 *
	 * Die Ursache war nicht die Zaehlung, sondern WORAUS gezaehlt wurde:
	 *
	 *   hier       $last_scan['open'] - der Stand, wie er beim Prueflauf
	 *              eingefroren wurde
	 *   Ablauf     dt_consent_setup_rows() - der heutige Zuordnungsstand
	 *
	 * Wer die Funde zuordnet, aendert den zweiten und nicht den ersten. Die
	 * Uebersicht blieb deshalb bei ihrer Zahl, bis jemand einen neuen
	 * Prueflauf startete - und schickte den Betreiber solange an eine
	 * Stelle, an der nichts zu tun war.
	 *
	 * DAS IST EINE ZWEITE QUELLE FUER DIESELBE AUSSAGE, und die Invariante
	 * aus FAB-004 sagt dazu: "Dieselbe Pflichtangabe wird an keiner zweiten
	 * Stelle gepflegt." Sie gilt hier genauso. Gezaehlt wird jetzt, was der
	 * Ablauf zaehlt - nicht aehnlich, sondern dieselbe Funktion.
	 *
	 * Der Pruefbericht bleibt, wofuer er da ist: zu sagen, was ein Lauf
	 * gefunden hat. Er sagt nur nicht mehr, was heute noch offen ist.
	 * -------------------------------------------------------------------
	 */
	$open_total  = 0;
	$unreachable = dt_consent_unreachable_host_count();

	foreach ( dt_consent_ablauf_current_open_points() as $punkt ) {
		$art = isset( $punkt['art'] ) ? $punkt['art'] : '';

		if ( 'unassigned_finding' === $art || 'unassigned_cookie' === $art ) {
			$open_total += isset( $punkt['anzahl'] ) ? (int) $punkt['anzahl'] : 0;
		}
	}

	$facts = array(
		'services_total'      => count( $services ),
		'services_incomplete' => $incomplete,
		'services_defective'  => $defective,
		'missing_links'       => $missing_links,
		'collector_enabled'   => (bool) $collector_enabled,
		'scan_time'           => $scan_time,
		'scan_due'            => dt_consent_scan_is_due( $scan_time, $now ),
		'open_total'          => $open_total,
		'unreachable_hosts'   => $unreachable,
	);

	$facts['steps'] = dt_consent_overview_steps( $facts );

	return $facts;
}

/**
 * Die offenen Schritte, in der Reihenfolge, in der sie sinnvoll sind.
 *
 * Jeder Schritt nennt den Tab, auf dem er erledigt wird. Ein Hinweis ohne
 * Ziel ist eine Hausaufgabe (Handbuch Regel 2.10).
 */
function dt_consent_overview_steps( $facts ) {
	$steps = array();

	if ( 0 === $facts['services_total'] ) {
		$steps[] = array(
			'tab'  => 'einrichtung',
			'text' => __( 'No service has been registered yet. As long as the list is empty, the plugin blocks nothing.', 'dt-pm-consent' ),
			'link' => __( 'Go to setup', 'dt-pm-consent' ),
			'kind' => 'error',
		);
	}

	if ( $facts['services_incomplete'] > 0 ) {
		$steps[] = array(
			'tab'  => 'dienste',
			'text' => sprintf(
				/* translators: %d: Anzahl. */
				_n(
					'Mandatory details are missing for %d service. The banner then leaves that spot empty.',
					'Mandatory details are missing for %d services. The banner then leaves those spots empty.',
					$facts['services_incomplete'],
					'dt-pm-consent'
				),
				(int) $facts['services_incomplete']
			),
			'link' => __( 'Go to services', 'dt-pm-consent' ),
			'kind' => 'warning',
		);
	}

	if ( ! empty( $facts['services_defective'] ) ) {
		$steps[] = array(
			'tab'  => 'dienste',
			'text' => sprintf(
				/* translators: %d: Anzahl. */
				_n(
					'%d service cannot be withdrawn or holds nothing back.',
					'%d services cannot be withdrawn or hold nothing back.',
					$facts['services_defective'],
					'dt-pm-consent'
				),
				(int) $facts['services_defective']
			),
			'link' => __( 'Go to services', 'dt-pm-consent' ),
			'kind' => 'error',
		);
	}

	if ( ! empty( $facts['missing_links'] ) ) {
		$steps[] = array(
			'tab'  => 'banner',
			'text' => __( 'The banner is missing the link to the privacy policy or the legal notice.', 'dt-pm-consent' ),
			'link' => __( 'Go to banner', 'dt-pm-consent' ),
			'kind' => 'warning',
		);
	}

	if ( $facts['open_total'] > 0 ) {
		$steps[] = array(
			'tab'  => 'einrichtung',
			'text' => sprintf(
				/* translators: %d: Anzahl. */
				_n(
					'%d finding is not assigned to any service.',
					'%d findings are not assigned to any service.',
					$facts['open_total'],
					'dt-pm-consent'
				),
				(int) $facts['open_total']
			),
			'link' => __( 'Go to setup', 'dt-pm-consent' ),
			'kind' => 'warning',
		);
	}

	/*
	 * EIN HINWEIS, KEINE FORDERUNG - Entscheidung DT vom 31.10.2026:
	 * "Wenn der Nutzer aber nichts aendern kann, macht offen auch keinen
	 * Sinn."
	 *
	 * Diese Hosts werden geladen, und das Blockieren erreicht sie nicht.
	 * Die Handlung waere, das Skript aus dem Theme zu nehmen oder es ueber
	 * WordPress zu laden - das kann ein Betreiber oft nicht. Deshalb steht
	 * es als 'info' und nicht als 'warning', und der gefuehrte Ablauf
	 * zaehlt es nicht als offenen Punkt: Was niemand abhaken kann, darf
	 * kein Haken sein.
	 *
	 * GESAGT WIRD ES TROTZDEM. Es laedt ein Dritter, den das Banner nicht
	 * aufhaelt; das zu verschweigen waere das andere Extrem. Die
	 * Pruefungsseite nennt ihn je Host mit den Seiten, auf denen er laedt.
	 *
	 * NICHT in open_total: Wer ihn mitzaehlt, schickt den Betreiber zum
	 * Zuordnen - und das schadet hier, der Host stuende dann im Banner,
	 * als waere er versorgt.
	 */
	if ( ! empty( $facts['unreachable_hosts'] ) ) {
		$steps[] = array(
			'tab'  => 'pruefung',
			'text' => sprintf(
				/* translators: %d: Anzahl der Hosts, die das Blockieren nicht erreicht. */
				_n(
					'%d third party is loaded in a way that blocking cannot hold back.',
					'%d third parties are loaded in a way that blocking cannot hold back.',
					(int) $facts['unreachable_hosts'],
					'dt-pm-consent'
				),
				(int) $facts['unreachable_hosts']
			),
			'link' => __( 'Go to scan', 'dt-pm-consent' ),
			'kind' => 'info',
		);
	}

	if ( $facts['scan_due'] ) {
		$steps[] = array(
			'tab'  => 'pruefung',
			'text' => 0 === $facts['scan_time']
				? __( 'The setup has never been scanned.', 'dt-pm-consent' )
				: __( 'The last scan was more than 30 days ago.', 'dt-pm-consent' ),
			'link' => __( 'Go to scan', 'dt-pm-consent' ),
			'kind' => 'info',
		);
	}

	return $steps;
}

function dt_consent_render_overview_tab() {
	$services = dt_consent_get_services();
	$facts    = dt_consent_overview_facts(
		$services,
		dt_consent_get_texts(),
		dt_consent_last_scan(),
		dt_consent_collector_is_enabled(),
		time(),
		(string) get_privacy_policy_url()
	);
	?>
	<?php dt_consent_render_ablauf_pointer(); ?>

	<h2><?php esc_html_e( 'Status of your setup', 'dt-pm-consent' ); ?></h2>

	<div class="dtc-cards">
		<?php
		dt_consent_render_overview_card(
			__( 'Registered services', 'dt-pm-consent' ),
			(string) (int) $facts['services_total'],
			0 === $facts['services_total']
				? __( 'Whatever is not listed here is not blocked.', 'dt-pm-consent' )
				: __( 'These services appear in the banner and are held back until consent is given.', 'dt-pm-consent' )
		);

		dt_consent_render_overview_card(
			__( 'Completeness', 'dt-pm-consent' ),
			0 === $facts['services_incomplete']
				? __( 'complete', 'dt-pm-consent' )
				: sprintf(
					/* translators: %d: Anzahl. */
					esc_html__( '%d incomplete', 'dt-pm-consent' ),
					(int) $facts['services_incomplete']
				),
			__( 'What is checked is whether provider, purpose and storage period are filled in - not whether they are correct.', 'dt-pm-consent' )
		);

		dt_consent_render_overview_card(
			__( 'Collector', 'dt-pm-consent' ),
			$facts['collector_enabled'] ? __( 'running', 'dt-pm-consent' ) : __( 'off', 'dt-pm-consent' ),
			__( 'It only loads while you are logged in. Your customers notice nothing of it.', 'dt-pm-consent' )
		);

		dt_consent_render_overview_card(
			__( 'Last scan', 'dt-pm-consent' ),
			0 === $facts['scan_time']
				? __( 'never', 'dt-pm-consent' )
				: dt_consent_scan_format_date( $facts['scan_time'] ),
			__( 'Compares what your website loads today with the state back then.', 'dt-pm-consent' )
		);
		?>
	</div>

	<h2><?php esc_html_e( 'What remains to be done', 'dt-pm-consent' ); ?></h2>

	<?php if ( empty( $facts['steps'] ) ) : ?>
		<div class="notice notice-success inline">
			<p><strong><?php esc_html_e( 'The plugin is not aware of any open items.', 'dt-pm-consent' ); ?></strong></p>
			<p>
				<?php esc_html_e( 'Not a confirmation of lawfulness: checked is whether the details are complete, not whether they are accurate. No plugin can assess that for you.', 'dt-pm-consent' ); ?>
			</p>
		</div>
	<?php else : ?>
		<ol class="dtc-steps">
			<?php foreach ( $facts['steps'] as $step ) : ?>
				<li class="dtc-steps__item dtc-steps__item--<?php echo esc_attr( $step['kind'] ); ?>">
					<span><?php echo esc_html( $step['text'] ); ?></span>
					<a class="button" href="<?php echo esc_url( dt_consent_tab_url( $step['tab'] ) ); ?>">
						<?php echo esc_html( $step['link'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>

	<p class="description" style="max-width:52em">
		<?php
		printf(
			/* translators: %d: Konfigurationsversion. */
			esc_html__( 'Configuration version: %d. It increases when you change services or the consent text - consents so far become invalid.', 'dt-pm-consent' ),
			(int) dt_consent_get_config_version()
		);
		?>
	</p>
	<?php
}

function dt_consent_render_overview_card( $label, $value, $hint ) {
	?>
	<div class="dtc-card">
		<div class="dtc-card__label"><?php echo esc_html( $label ); ?></div>
		<div class="dtc-card__value"><?php echo esc_html( $value ); ?></div>
		<div class="dtc-card__hint"><?php echo esc_html( $hint ); ?></div>
	</div>
	<?php
}
