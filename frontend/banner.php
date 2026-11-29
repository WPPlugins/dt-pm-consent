<?php
/**
 * Banner: Markup, Einbindung von CSS/JS und der persistente Widerrufs-Einstieg.
 *
 * Das Banner-Markup steht bei JEDEM Besucher im HTML, auch bei einem, der
 * bereits eingewilligt hat - versteckt per CSS, eingeblendet per JavaScript.
 * Das ist die Konsequenz aus der Cache-Entscheidung (siehe dt-consent.php):
 * Ob das Banner erscheint, entscheidet der Browser anhand des Cookies, nicht
 * der Server anhand des Requests. Ein serverseitig weggelassenes Banner wäre
 * unter Page-Cache ein Zufallsergebnis.
 *
 * Wenn JavaScript deaktiviert ist, erscheint kein Banner - dann laufen aber
 * auch keine blockierten Skripte, weil deren Aktivierung ebenfalls JavaScript
 * braucht. Der Zustand ohne JavaScript ist also der datenschutzfreundlichste,
 * nicht der schlechteste.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'dt_consent_enqueue_assets' );
add_action( 'wp_footer', 'dt_consent_render_footer', 5 );
add_shortcode( 'dt_consent_settings', 'dt_consent_settings_shortcode' );

/**
 * Bindet CSS und JS ein.
 *
 * Das JS hängt an keinem Framework - kein jQuery (AK-31). Ein Consent-Skript,
 * das auf eine Bibliothek wartet, läuft potenziell später als die Skripte,
 * die es kontrollieren soll.
 *
 * wp_localize_script() übergibt die Konfiguration. Das Paket ist für alle
 * Besucher identisch (siehe dt_consent_frontend_payload()) und damit
 * cache-verträglich.
 */
function dt_consent_enqueue_assets() {
	wp_enqueue_style(
		'dt-consent-banner',
		DT_CONSENT_PLUGIN_URL . 'frontend/css/banner.css',
		array(),
		DT_CONSENT_VERSION
	);

	/*
	 * Die Theme-Ableitung (Farbe, Schrift) steht VOR consent.js und ist dort
	 * als Abhaengigkeit eingetragen. Nicht aus Vorliebe, sondern wegen der
	 * Reihenfolge: Beide haengen sich an DOMContentLoaded, und Horcher laufen
	 * in der Reihenfolge ihrer Anmeldung. Stuende die Ableitung danach,
	 * zeigte das Banner fuer einen Augenblick den Standardwert und spraenge
	 * dann auf die Themefarbe.
	 *
	 * Der Filter ist der Ausschalter. Er wird serverseitig ausgewertet und
	 * ist damit fuer alle Besucher derselbe - das Paket bleibt cachebar
	 * (AK-30).
	 */
	wp_enqueue_script(
		'dt-consent-theme',
		DT_CONSENT_PLUGIN_URL . 'frontend/js/theme.js',
		array(),
		DT_CONSENT_VERSION,
		false
	);

	/*
	 * 'festgelegt': WELCHE WERTE DIE ABLEITUNG NICHT ANFASSEN DARF.
	 *
	 * Eine Liste von Namen, heute 'akzent' und 'schrift'. Wer dort steht, wird
	 * von frontend/js/theme.js uebersprungen - weil ihn jemand anderes schon
	 * gesetzt hat.
	 *
	 * WOZU (A-4, 21.10.2026): Die Kauffassung macht Akzentfarbe und Schrift
	 * einstellbar und setzt die CSS-Variablen dann serverseitig aus einer
	 * Option. Die Ableitung setzt dieselben Variablen als Inline-Stil am
	 * Wurzelelement, und ein Inline-Stil gewinnt gegen jedes Stylesheet.
	 * Ohne diese Liste ueberschriebe die Ableitung die Einstellung des
	 * Betreibers - erst im Browser, sodass der Seitenquelltext richtig
	 * aussaehe.
	 *
	 * DAS BANNER-MARKUP IST DAVON NICHT BERUEHRT. Diese Datei gibt eine
	 * Konfiguration mit; was ausgegeben wird, aendert sich nicht. Die
	 * Entscheidung, es so und nicht ueber einen Eingriff in die Ausgabe zu
	 * loesen, steht in ENTWURF-a4-bannergestaltung-2026-10-21.md Abschnitt 4
	 * (Weg c), bestaetigt von DT am 21.10.2026.
	 *
	 * Serverseitig ausgewertet, also fuer alle Besucher gleich - das Paket
	 * bleibt cachebar (AK-30). sanitize_key() auf jeden Eintrag: Was hier
	 * hineinkommt, stammt aus einem Filter, den fremder Code bedienen darf.
	 */
	$festgelegt = apply_filters( 'dt_consent_theme_festgelegt', array() );
	$festgelegt = is_array( $festgelegt ) ? $festgelegt : array();
	$festgelegt = array_values( array_unique( array_filter( array_map( 'sanitize_key', $festgelegt ) ) ) );

	wp_localize_script(
		'dt-consent-theme',
		'dtConsentTheme',
		array(
			'enabled'    => (bool) apply_filters( 'dt_consent_theme_ableitung', true ),
			'festgelegt' => $festgelegt,
		)
	);

	wp_enqueue_script(
		'dt-consent',
		DT_CONSENT_PLUGIN_URL . 'frontend/js/consent.js',
		array( 'dt-consent-theme' ),
		DT_CONSENT_VERSION,
		false // Im head, nicht im footer - siehe Docblock unten.
	);

	wp_localize_script( 'dt-consent', 'dtConsentConfig', dt_consent_frontend_payload() );
}

/**
 * Warum das Consent-Skript in den head gehört und nicht in den Footer:
 *
 * Bei einem Besucher, der bereits eingewilligt hat, soll die Freischaltung so
 * früh wie möglich passieren - im Footer geladen, liefe ein Analytics-Skript
 * erst nach dem vollständigen Seitenaufbau und verpasste Messwerte. Das
 * Skript selbst setzt nichts und lädt nichts nach, bevor es den Cookie-Stand
 * geprüft hat; früh geladen zu werden ist hier also unbedenklich.
 */

/**
 * Gibt Banner, Widerrufs-Einstieg und die Registry-Snippets im Footer aus.
 *
 * Priorität 5 (früh): Die Snippets sollen vor anderen wp_footer-Ausgaben
 * im Markup stehen, damit ein nach Einwilligung aktivierter Tag-Manager
 * nicht erst nach fremden Skripten zum Zug kommt.
 */
function dt_consent_render_footer() {
	dt_consent_render_registry_snippets();
	dt_consent_render_banner();
	dt_consent_render_revoke_link();
}

/**
 * Der persistente Einstieg zum Widerruf.
 *
 * Art. 7 Abs. 3 S. 4 DSGVO verlangt, dass der Widerruf so einfach ist wie die
 * Erteilung; die DSK-Orientierungshilfe Rz. 62 hält es ausdrücklich für
 * unzureichend, wenn er nur über andere Kommunikationswege oder durch
 * Scrollen in der Datenschutzerklärung erreichbar ist.
 *
 * Ein dauerhaft schwebendes Symbol ist dagegen NICHT gefordert - die
 * EDSA-Taskforce (Rz. 35) lehnt eine solche Pflicht ausdrücklich ab.
 * Deshalb hier die zurückhaltende Variante: ein unaufdringlicher, aber auf
 * jeder Seite vorhandener Einstieg. Wer ihn lieber im Footer-Menü hätte,
 * kann den Shortcode [dt_consent_settings] verwenden und diesen Ausgabeteil
 * per Filter abschalten.
 */
function dt_consent_render_revoke_link() {
	if ( ! apply_filters( 'dt_consent_show_revoke_button', true ) ) {
		return;
	}

	$texts = dt_consent_get_texts();

	printf(
		'<button type="button" class="dtc-revoke" data-dtc-open aria-haspopup="dialog">%s</button>',
		esc_html( $texts['revoke_label'] )
	);
}

/**
 * Shortcode-Variante desselben Einstiegs, für die Einbindung in ein
 * Footer-Menü oder die Datenschutzerklärung.
 */
function dt_consent_settings_shortcode( $atts ) {
	$texts = dt_consent_get_texts();
	$label = isset( $atts['label'] ) ? $atts['label'] : $texts['revoke_label'];

	return sprintf(
		'<button type="button" class="dtc-inline-link" data-dtc-open aria-haspopup="dialog">%s</button>',
		esc_html( $label )
	);
}

/**
 * Das eigentliche Banner.
 *
 * Aufbau nach den Anforderungen aus der Spec:
 *
 * - Ebene 1 trägt beide gleichwertigen Schaltflächen (AK-10, AK-11). Sie
 *   stehen im Markup direkt nebeneinander in derselben Gruppe und teilen sich
 *   dieselbe CSS-Klasse; die Gestaltung unterscheidet sie nicht.
 * - Die Zweckangaben aller Kategorien stehen ebenfalls auf Ebene 1 (AK-14) -
 *   die DSK-Orientierungshilfe Rz. 38 verlangt die Grundinformationen auf der
 *   Ebene, auf der die Einwilligung eingeholt wird. Ein "Alles akzeptieren"
 *   auf Ebene 1, dessen Informationen erst auf Ebene 2 stehen, genügt nicht.
 * - Kein Schließen-Kreuz. Ein X wäre eine Handlung ohne erkennbaren
 *   Erklärungsgehalt; die Ablehnung ist die Schaltfläche daneben.
 *
 * Der Aufrufer "Frontend": gespeicherter Zustand hinein, Banner heraus. Das
 * Banner selbst entsteht in dt_consent_gib_banner_aus() - siehe dort.
 */
function dt_consent_render_banner() {
	dt_consent_gib_banner_aus(
		dt_consent_get_texts(),
		dt_consent_get_categories(),
		// Mitgelieferte Texte in der Sprache der Seite (DT-321). Begruendung
		// an dt_consent_dienste_angezeigt(); der Fingerabdruck bleibt davon
		// unberuehrt, weil er den gespeicherten Text liest.
		dt_consent_dienste_angezeigt( dt_consent_get_services() ),
		(string) get_privacy_policy_url()
	);
}

/**
 * Die CSS-Klassen der Bannerhülle - als Zeichenkette, fertig für class="".
 *
 * ERWEITERUNGSPUNKT: die Gestaltung des Banners.
 *
 * Ein Theme- oder Plugin-Entwickler, dem die mitgelieferte Gestaltung nicht
 * passt, hängt hier eine eigene Klasse an und schreibt sein CSS dagegen -
 * ohne das Markup zu kopieren und ohne auf `!important` auszuweichen. Das ist
 * der einzige Weg, die Darstellung zu ändern, der eine Fassung überlebt.
 *
 * ZWEI GRENZEN, UND SIE SIND DER GRUND, WARUM ES KLASSEN SIND UND KEIN MARKUP:
 *
 *   - Die Grundklasse `dtc-banner` bleibt immer stehen. An ihr hängen die
 *     Sichtbarkeitsregeln; ohne sie stünde das Banner bei jedem Besucher
 *     offen, auch bei einem, der längst entschieden hat.
 *   - Der Inhalt ist nicht filterbar. Beide Schaltflächen, die Zweckangaben
 *     und die Anordnung sind das, woran diese Software gemessen wird (AK-10,
 *     AK-11, AK-14). Wer sie ändern könnte, könnte die Einwilligung
 *     unwirksam machen - und der Betreiber wüsste es nicht.
 *
 * Werte, die keine Klassen sind, werden verworfen; erlaubt sind Buchstaben,
 * Ziffern, Bindestrich und Unterstrich.
 *
 * @since 0.38.0
 *
 * @param string $modus 'banner' oder 'abbildung'.
 * @return string Klassen, durch Leerzeichen getrennt.
 */
function dt_consent_banner_klassen( $modus = 'banner' ) {
	$grund = array( 'dtc-banner' );

	if ( 'abbildung' === $modus ) {
		$grund[] = 'dtc-banner--abbildung';
	}

	/**
	 * ERWEITERUNGSPUNKT: die CSS-Klassen der Bannerhülle.
	 *
	 * @since 0.38.0
	 *
	 * @param array<int, string> $grund Die Klassen des Plugins.
	 * @param string             $modus 'banner' im Frontend, 'abbildung' in der Vorschau.
	 */
	// Was ein Fremder zurueckgibt, ist beliebig - ohne diese Angabe schloesse
	// die statische Pruefung vom Eingabetyp auf den Ausgabetyp und hielte die
	// Pruefungen darunter fuer ueberfluessig. Genau die brauchen wir.
	/** @var mixed $gefiltert */
	$gefiltert = apply_filters( 'dt_consent_banner_classes', $grund, $modus );

	if ( ! is_array( $gefiltert ) ) {
		$gefiltert = $grund;
	}

	$sauber = array();

	foreach ( $gefiltert as $klasse ) {
		if ( ! is_string( $klasse ) ) {
			continue;
		}

		$klasse = trim( $klasse );

		// sanitize_html_class() wuerde einen Doppelnamen ("a b") zu "ab"
		// zusammenziehen; hier wird stattdessen verworfen, was keine einzelne
		// Klasse ist. Ein stillschweigend verschmolzener Name traefe kein CSS.
		if ( '' === $klasse || 1 !== preg_match( '/^[A-Za-z0-9_-]+$/', $klasse ) ) {
			continue;
		}

		$sauber[] = $klasse;
	}

	// Die Grundklassen bleiben, gleich was der Filter getan hat.
	$sauber = array_values( array_unique( array_merge( $grund, $sauber ) ) );

	return implode( ' ', $sauber );
}

/**
 * Gibt das Banner aus - als Funktion seiner Eingaben.
 *
 * **EIN RENDERER, ZWEI AUFRUFER (0.35.0).** Bis hierher las diese Ausgabe
 * Texte, Kategorien und Dienste selbst aus der Datenbank. Damit war sie nur
 * mit dem aufrufbar, was gespeichert IST - und eine Vorschau auf das, was
 * gespeichert werden SOLL, hätte einen Nachbau gebraucht. Eine Vorschau, die
 * anders aussieht als das Ergebnis, erzeugt Vertrauen, das nicht trägt.
 *
 * Jetzt kommt alles herein, was die Ausgabe bestimmt:
 *
 *   - Texte und Kategorien, wie im Auftrag benannt
 *   - die Dienste, weil jede Kategorie ihre Dienste nennt - ohne sie wäre die
 *     Funktion wieder vom gespeicherten Zustand abhängig
 *   - die Datenschutzseite, die WordPress kennt, als Ersatz für einen nicht
 *     eingetragenen Link
 *
 * Das Frontend ruft sie mit dem gespeicherten Stand auf
 * (dt_consent_render_banner), die Vorschau mit dem ungespeicherten
 * (admin/vorschau.php). Nebengewinn: Das Banner ist auf der PHP-Ebene
 * prüfbar, ohne Browser und ohne Datenbank.
 *
 * ZWEI FORMEN, UND SIE UNTERSCHEIDEN SICH NUR IN DER HÜLLE
 *
 *   banner     role="dialog", aria-modal, hidden - das Banner im Frontend.
 *   abbildung  keine Dialog-Ansage, inert. Die Vorschau ist eine Abbildung:
 *              Ein Screenreader, der dort "Dialog" hörte, hinge an einem
 *              Banner, das gar nicht da ist, und die Knöpfe darin täten
 *              nichts.
 *
 * Alles INNERHALB der Hülle ist in beiden Formen dasselbe - Zeichen für
 * Zeichen. Das hält ein Testfall fest, und eine Gegenprobe
 * (tools/gegenprobe-vorschau.sh) zeigt, dass er rot wird, wenn es nicht so
 * ist.
 *
 * @param array  $texts              Wirksame Texte (dt_consent_wirksame_texte()).
 * @param array  $categories         Kategorien.
 * @param array  $services           Alle Dienste.
 * @param string $datenschutz_ersatz Adresse der WordPress-Datenschutzseite oder ''.
 * @param string $modus              'banner' oder 'abbildung'.
 */
function dt_consent_gib_banner_aus( $texts, $categories, $services, $datenschutz_ersatz, $modus = 'banner' ) {
	$klassen = dt_consent_banner_klassen( $modus );

	if ( 'abbildung' === $modus ) {
		echo "\t" . '<div class="' . esc_attr( $klassen ) . '" inert>' . "\n\t\t";
	} else {
		echo "\t" . '<div class="' . esc_attr( $klassen ) . '" id="dtc-banner" role="dialog" aria-modal="true"' . "\n\t\t"
			. 'aria-labelledby="dtc-banner-heading" aria-describedby="dtc-banner-body" hidden>' . "\n\t\t";
	}

		/*
		 * tabindex="-1" macht den Kasten per Skript fokussierbar, ohne ihn in
		 * die Tabulatorreihenfolge aufzunehmen. Das Frontend-JS setzt den
		 * Fokus beim Öffnen hierher - siehe openBanner() in consent.js und die
		 * Begründung dort.
		 */
		?>
		<div class="dtc-banner__inner" tabindex="-1">
			<?php
			/*
			 * Zweiteilung in einen scrollbaren Bereich und einen festen Fuß.
			 *
			 * Der erste Entwurf hatte alles in einem gemeinsam scrollenden
			 * Kasten - und der Komponententest zu AK-11 fiel durch: Bei
			 * 1280x720 Bildpunkten und einer Handvoll eingetragener Dienste
			 * lagen beide Schaltflächen unterhalb des sichtbaren Bereichs.
			 * Sichtbar waren sie erst nach dem Scrollen.
			 *
			 * Das ist genau der Mangel, den die DSK-Orientierungshilfe in
			 * Rz. 58 beschreibt: Die Ablehnung darf keinen "messbaren
			 * Mehraufwand" bedeuten. Ob dieser Mehraufwand aus einem
			 * zusätzlichen Klick oder aus einer Scrollbewegung besteht, macht
			 * für den Besucher keinen Unterschied.
			 *
			 * Seither scrollt nur der obere Teil; Schaltflächen und
			 * Rechtslinks stehen immer sichtbar am Fuß.
			 */
			?>
			<div class="dtc-banner__scroll">
				<h2 class="dtc-banner__heading" id="dtc-banner-heading"><?php echo esc_html( $texts['heading'] ); ?></h2>
				<p class="dtc-banner__body" id="dtc-banner-body"><?php echo esc_html( $texts['body'] ); ?></p>

				<?php
				/*
				 * Der Rechtsverweis des Betreibers (EU-10) - nur, wenn er
				 * einen eingetragen hat. Er steht dort, wo bis 0.28.0 die
				 * deutsche Vorschrift im Vorgabetext stand, und ist im
				 * Auslieferungszustand nicht vorhanden: Ein leeres Absatzfeld
				 * waere im Banner ein Loch, das niemand erklaeren kann.
				 */
				?>
				<?php if ( '' !== trim( (string) $texts['legal_reference'] ) ) : ?>
					<p class="dtc-banner__legal" id="dtc-banner-legal"><?php echo esc_html( $texts['legal_reference'] ); ?></p>
				<?php endif; ?>

				<div class="dtc-categories">
					<?php foreach ( $categories as $category ) : ?>
						<?php dt_consent_render_category( $category, $services ); ?>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="dtc-banner__footer">
				<?php
				/*
				 * Der Hinweis auf ein gescheitertes Speichern (AK-182).
				 *
				 * Er wird IMMER ausgeliefert und nur verborgen - das
				 * ausgelieferte HTML muss fuer jeden Besucher identisch sein
				 * (Cache-Invariante). Sichtbar macht ihn allein das
				 * JavaScript, wenn die Rueckleseprobe fehlschlaegt.
				 *
				 * role="alert" statt eines eigenen Live-Bereichs: Der Hinweis
				 * erscheint als Folge einer Betaetigung und muss dann sofort
				 * vorgelesen werden.
				 */
				?>
				<p class="dtc-banner__fehler" id="dtc-speicherfehler" role="alert" hidden>
					<?php echo esc_html( $texts['save_failed'] ); ?>
				</p>

				<?php dt_consent_render_legal_links( $texts, $datenschutz_ersatz ); ?>

				<div class="dtc-actions">
					<button type="button" class="dtc-button" data-dtc-action="reject">
						<?php echo esc_html( $texts['reject_all'] ); ?>
					</button>
					<button type="button" class="dtc-button" data-dtc-action="accept">
						<?php echo esc_html( $texts['accept_all'] ); ?>
					</button>
				</div>

				<div class="dtc-actions dtc-actions--secondary">
					<button type="button" class="dtc-button dtc-button--quiet" data-dtc-action="save">
						<?php echo esc_html( $texts['save'] ); ?>
					</button>
				</div>

				<?php
				/*
				 * DER AUSGANG MUSS DASTEHEN (WCAG 2.1.2, T-5).
				 *
				 * Der Fokus bleibt im Banner, bis eine Entscheidung fällt; der
				 * Ausgang ist deshalb nicht die Tabulatortaste, sondern Escape.
				 * Genau dann verlangt das Kriterium, dass der Weg genannt wird -
				 * sichtbar, nicht nur im Quelltext.
				 *
				 * ZWEI SÄTZE, WEIL ESCAPE ZWEIERLEI TUT: Beim ersten Erscheinen
				 * lehnt es ab (dieselbe Wirkung wie die Schaltfläche), im
				 * wieder geöffneten Banner schließt es nur. Ein Satz, der beides
				 * abdeckte, wäre in einem der beiden Fälle falsch.
				 *
				 * BEIDE WERDEN IMMER AUSGELIEFERT - das ausgelieferte HTML muss
				 * für jeden Besucher identisch sein (Cache-Invariante). Welcher
				 * gilt, entscheidet das Skript beim Öffnen.
				 *
				 * DER ERSTE IST NICHT VERBORGEN, UND DAS IST GEMESSEN, NICHT
				 * GEWÄHLT (19.09.2026): Verbirgt man beide, macht das Skript im
				 * Normalfall den ersten sichtbar - und dann unterscheidet sich
				 * das veröffentlichte Banner von der Vorschau, die ohne Skript
				 * auskommt. VorschauTest vergleicht beide zeichengenau und wurde
				 * rot, mit genau diesem einen Attribut als Unterschied.
				 *
				 * Der Normalfall steht deshalb im Markup: keine Entscheidung,
				 * Escape lehnt ab. Das Skript verbirgt ihn erst, wenn eine
				 * Entscheidung vorliegt - dann gilt der zweite Satz.
				 */
				?>
				<p class="dtc-banner__tastatur" id="dtc-escape-lehnt-ab">
					<?php echo esc_html( $texts['escape_rejects'] ); ?>
				</p>
				<p class="dtc-banner__tastatur" id="dtc-escape-schliesst" hidden>
					<?php echo esc_html( $texts['escape_closes'] ); ?>
				</p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Eine Kategorie mit Schalter und den zugehörigen Diensten.
 *
 * Der Schalter ist eine Checkbox ohne checked-Attribut - außer bei
 * required-Kategorien, wo er checked UND disabled ist. Kein vorangekreuztes
 * Kästchen bei den übrigen (AK-12): Der EuGH hat in der Sache Planet49
 * (C-673/17) entschieden, dass eine Einwilligung nicht wirksam ist, wenn der
 * Nutzer ein bereits angekreuztes Kästchen abwählen müsste; der BGH hat
 * das für das deutsche Recht bestätigt (I ZR 7/16).
 *
 * Der Anfangszustand wird bewusst NICHT von JavaScript gesetzt, sondern steht
 * im Markup. Ein per Skript nachträglich entferntes Häkchen wäre für den
 * Sekundenbruchteil davor sichtbar - und in einem Screenshot einer
 * Prüfbehörde unter Umständen das einzige, was ankommt.
 */
function dt_consent_render_category( $category, $alle_dienste ) {
	$slug     = isset( $category['slug'] ) ? $category['slug'] : '';
	$required = ! empty( $category['required'] );
	// Aus der UEBERGEBENEN Liste - siehe dt_consent_gib_banner_aus().
	$services = dt_consent_dienste_der_kategorie( $alle_dienste, $slug );
	$input_id = 'dtc-cat-' . $slug;
	?>
	<div class="dtc-category">
		<div class="dtc-category__head">
			<input type="checkbox" class="dtc-category__toggle" id="<?php echo esc_attr( $input_id ); ?>"
				data-dtc-category="<?php echo esc_attr( $slug ); ?>"
				<?php echo $required ? 'checked disabled' : ''; ?> />
			<label for="<?php echo esc_attr( $input_id ); ?>" class="dtc-category__label">
				<?php echo esc_html( isset( $category['label'] ) ? $category['label'] : $slug ); ?>
				<?php if ( $required ) : ?>
					<span class="dtc-category__hint"><?php esc_html_e( '(always active)', 'dt-pm-consent' ); ?></span>
				<?php endif; ?>
			</label>
		</div>

		<?php if ( ! empty( $category['description'] ) ) : ?>
			<p class="dtc-category__description"><?php echo esc_html( $category['description'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $services ) ) : ?>
			<?php
			/*
			 * Namen und Anbieter stehen als EINE Zeile da, nicht als Liste
			 * aus Zeilen.
			 *
			 * Das ist die Antwort auf ein Problem, das mit der Zahl der
			 * Dienste waechst: Bei zwoelf Diensten waren es zwoelf Bloecke,
			 * und die Ablehnen-Schaltflaeche rutschte weit nach unten. Ein
			 * Banner, dessen Ablehnung man erst suchen muss, ist genau das,
			 * was die DSK-Orientierungshilfe in Rz. 58 und 60 beschreibt.
			 *
			 * Was dabei NICHT passiert: Die Angabe "wer greift zu" (Rn. 37)
			 * verschwindet nicht hinter einer Klappe. Sie steht ohne jede
			 * Interaktion da - nur eben in einer Zeile statt in zwoelf.
			 */
			?>
			<p class="dtc-category__services">
				<?php
				printf(
					/* translators: %s: Aufzaehlung der Dienste mit ihren Anbietern. */
					esc_html__( 'Services: %s', 'dt-pm-consent' ),
					esc_html( dt_consent_service_names( $services ) )
				);
				?>
			</p>

			<details class="dtc-category__details">
				<summary class="dtc-category__summary">
					<span class="dtc-category__more"><?php esc_html_e( 'Show purpose, storage period and cookies', 'dt-pm-consent' ); ?></span>
				</summary>

				<ul class="dtc-services">
					<?php foreach ( $services as $service ) : ?>
						<?php dt_consent_render_service( $service ); ?>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Die Dienste einer Kategorie als eine lesbare Aufzaehlung.
 *
 * "Google Analytics 4 (Google Ireland Limited), Meta Pixel (Meta Platforms
 * Ireland Limited)" - Name und Anbieter, sonst nichts.
 *
 * Eigene Funktion und ohne WordPress-Aufrufe, damit sie ohne Mock-Aufbau
 * pruefbar ist. Ein Dienst ohne Anbieterangabe erscheint nur mit Namen; ein
 * Platzhalter wie "(unbekannt)" waere eine Behauptung ueber etwas, das
 * schlicht nicht eingetragen ist.
 */
function dt_consent_service_names( $services ) {
	$teile = array();

	foreach ( (array) $services as $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		$name = isset( $service['name'] ) ? trim( (string) $service['name'] ) : '';

		if ( '' === $name ) {
			continue;
		}

		$anbieter = isset( $service['provider'] ) ? trim( (string) $service['provider'] ) : '';

		$teile[] = '' === $anbieter ? $name : $name . ' (' . $anbieter . ')';
	}

	return implode( ', ', $teile );
}

/**
 * Ein Dienst innerhalb der aufgeklappten Kategorie - Name und die
 * Pflichtangaben dazu.
 *
 * Name und Anbieter stehen bereits ohne Interaktion in der Aufzählung der
 * Kategorie (dt_consent_service_names). Hier steht der Name nur noch als
 * Überschrift über den Angaben, damit erkennbar bleibt, wozu sie gehören.
 *
 * WARUM AUFKLAPPBAR
 *
 * Die erste Fassung schrieb alle Angaben je Dienst aus. Bei zwei Diensten
 * liest sich das gut; bei fünfzehn entsteht eine Textwand, die niemand liest
 * und die die Ablehnen-Schaltfläche nach unten drückt. Das ist kein reines
 * Gestaltungsproblem: Ein Banner, dessen Ablehnung man erst suchen muss, ist
 * genau das, was die DSK-Orientierungshilfe in Rz. 60 als treuwidrige
 * Einflussnahme beschreibt. Vollständigkeit, die zur Unlesbarkeit führt,
 * schlägt in ihr Gegenteil um.
 *
 * WAS DABEI NICHT PASSIERT
 *
 * Die Angaben verschwinden nicht auf eine zweite Ebene und stehen nicht hinter
 * einer Einwilligung. Sie stehen im ausgelieferten HTML, auf derselben Ebene,
 * einen Tastendruck entfernt - vor jeder Entscheidung erreichbar. Es ist ein
 * Aufklappen, kein Wegklicken.
 *
 * OFFEN
 *
 * Ob "aufklappbar auf Ebene 1" die Anforderung an eine informierte
 * Einwilligung erfüllt, ist nicht abschließend geklärt. AK-14 verlangt die
 * Angaben "auf Ebene 1" und ist damit strenger formuliert als das, was hier
 * gebaut ist. Diese Fassung gehört juristisch durchgesehen, bevor sie an
 * Kunden geht (siehe FAB-004, Gate vor R1).
 */
function dt_consent_render_service( $service ) {
	$facts = dt_consent_service_facts( $service );
	?>
	<li class="dtc-service">
		<span class="dtc-service__name"><?php echo esc_html( isset( $service['name'] ) ? $service['name'] : '' ); ?></span>

		<?php
		/*
		 * Der Anbieter steht hier NICHT noch einmal. Er steht in der
		 * Aufzaehlung oberhalb der Klappe, ohne Interaktion sichtbar - und
		 * zweimal dasselbe zu schreiben macht einen Kasten laenger, ohne ihn
		 * vollstaendiger zu machen.
		 */
		?>
		<?php if ( ! empty( $facts ) ) : ?>
			<dl class="dtc-service__facts">
				<?php foreach ( $facts as $fact ) : ?>
					<dt class="dtc-service__label"><?php echo esc_html( $fact['label'] ); ?></dt>
					<dd class="dtc-service__value"><?php echo esc_html( $fact['value'] ); ?></dd>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
	</li>
	<?php
}

/**
 * Die Pflichtangaben zu einem Dienst, einzeln benannt.
 *
 * Der Anbieter fehlt hier bewusst: Er steht sichtbar in der Zusammenfassung
 * und muss nicht zweimal dastehen.
 *
 * Leere Felder werden übersprungen statt mit Platzhaltern gefüllt - "Zweck:
 * unbekannt" wäre schlechter als die Lücke, weil es Vollständigkeit
 * vortäuscht. Die Admin-Oberfläche weist stattdessen auf fehlende
 * Pflichtangaben hin.
 */
function dt_consent_service_facts( $service ) {
	$facts = array();

	if ( ! empty( $service['purpose'] ) ) {
		$facts[] = array(
			'label' => __( 'Purpose', 'dt-pm-consent' ),
			'value' => (string) $service['purpose'],
		);
	}

	/*
	 * DIE UEBERMITTLUNG STEHT DIREKT UNTER DEM ZWECK (seit 0.37.0).
	 *
	 * Bis 0.36.0 war sie der zweite Satz im Zweck. Getrennt wurde sie, weil
	 * beide verschieden belegt werden - der Zweck aus der Selbstdarstellung
	 * des Anbieters, die Uebermittlung aus Dokument, Quelltext oder Messung.
	 * Der Besucher liest dieselbe Auskunft an derselben Stelle.
	 */
	if ( ! empty( $service['data_transfer'] ) ) {
		$facts[] = array(
			'label' => __( 'Data transfer', 'dt-pm-consent' ),
			'value' => dt_consent_display_value( $service['data_transfer'] ),
		);
	}

	if ( ! empty( $service['duration'] ) ) {
		$facts[] = array(
			'label' => __( 'Storage period', 'dt-pm-consent' ),
			'value' => dt_consent_display_value( $service['duration'] ),
		);
	}

	/*
	 * DREI ZUSTAENDE UND NICHT ZWEI (seit 0.33.0).
	 *
	 * "ja", "nein" - und "der Anbieter sagt dazu nichts". Der dritte sah
	 * vorher aus wie der zweite: Ein Feld ohne Angabe fiel unter das
	 * ! empty() darunter und erschien gar nicht, also wie ein Dienst ohne
	 * Drittlanduebermittlung. Bei Meta und Vimeo ist das nicht dasselbe.
	 */
	if ( dt_consent_is_keine_angabe( isset( $service['third_country'] ) ? $service['third_country'] : '' ) ) {
		$facts[] = array(
			'label' => __( 'Transfer to a third country', 'dt-pm-consent' ),
			'value' => dt_consent_keine_angabe_text(),
		);
	} elseif ( ! empty( $service['third_country'] ) ) {
		$facts[] = array(
			'label' => __( 'Transfer to a third country', 'dt-pm-consent' ),
			/*
			 * _x() und nicht __(): "yes" allein ist fuer einen Uebersetzer
			 * nicht einzuordnen. Der Kontext nennt die STELLE, nicht den Sinn
			 * - "affirmative" hilft niemandem, "in dieser Tabellenzelle steht
			 * das" schon. Im Deutschen war das folgenlos, weil es nur ein
			 * "ja" gibt; im Franzoesischen entscheidet die Stelle ueber die
			 * Form.
			 */
			/*
			 * DIE MARKE FAELLT HIER AUF "ja" ZURUECK, UND DAS IST RICHTIG.
			 *
			 * Sieben Google-Eintraege tragen sie: Die Uebermittlung IST
			 * belegt ("your information may be processed on servers located
			 * outside of the country where you live"), das ZIELLAND nicht.
			 * "ja" ist damit die vollstaendige belegte Aussage - hier "der
			 * Anbieter sagt dazu nichts" hinzuschreiben waere falsch, denn zur
			 * Uebermittlung sagt er sehr wohl etwas.
			 */
			'value' => ( ! empty( $service['third_country_name'] ) && ! dt_consent_is_keine_angabe( $service['third_country_name'] ) )
				? (string) $service['third_country_name']
				: _x( 'yes', 'table cell: transfer to a third country', 'dt-pm-consent' ),
		);
	}

	/*
	 * DIE GARANTIE, UND ZWAR NUR WO ES EINE UEBERMITTLUNG GIBT.
	 *
	 * Art. 13 Abs. 1 lit. f DSGVO verlangt den Hinweis auf das Vorhandensein
	 * oder Fehlen eines Angemessenheitsbeschlusses. Sie steht deshalb
	 * unmittelbar hinter der Drittlandzeile - beides zusammen ist die
	 * Auskunft, einzeln ist es eine halbe.
	 *
	 * Bei einem Dienst ohne Uebermittlung (third_country === false) fehlt das
	 * Feld ganz: Eine Garantie fuer eine Uebermittlung, die es nicht gibt,
	 * waere eine Angabe ueber nichts.
	 */
	if ( isset( $service['garantie'] ) ) {
		$garantie = dt_consent_guarantee_text( $service['garantie'] );

		if ( '' !== $garantie ) {
			$facts[] = array(
				'label' => __( 'Safeguard for the transfer', 'dt-pm-consent' ),
				'value' => $garantie,
			);
		}
	}

	// Die Cookienamen standen bisher nirgends im Banner. Sie gehören dorthin:
	// Wer wissen will, was auf seinem Gerät liegt, kann es sonst nur raten -
	// und der EuGH verlangt in Planet49 ausdrücklich Angaben zur
	// Funktionsdauer der Cookies, was ohne ihre Benennung schwer prüfbar ist.
	if ( ! empty( $service['cookies'] ) && is_array( $service['cookies'] ) ) {
		$facts[] = array(
			'label' => __( 'Cookies', 'dt-pm-consent' ),
			'value' => implode( ', ', array_map( 'strval', $service['cookies'] ) ),
		);
	}

	return $facts;
}

/**
 * Die Pflichtangaben zu einem Dienst als ein Satz.
 *
 * Der EuGH verlangt in Planet49 (Tenor Nr. 3) ausdrücklich Angaben zur
 * Funktionsdauer der Cookies und dazu, ob Dritte Zugriff erhalten. Die
 * DSK-Orientierungshilfe Rz. 37 ergänzt: wer zugreift, in welcher Form, zu
 * welchem Zweck.
 *
 * Leere Felder werden übersprungen statt mit Platzhaltern gefüllt - "Anbieter:
 * unbekannt" wäre schlechter als die Lücke, weil es Vollständigkeit
 * vortäuscht. Die Admin-Oberfläche weist stattdessen auf fehlende
 * Pflichtangaben hin.
 */
function dt_consent_service_summary( $service ) {
	$parts = array();

	if ( ! empty( $service['provider'] ) ) {
		$parts[] = sprintf(
			/* translators: %s: Anbietername. */
			__( 'Provider: %s', 'dt-pm-consent' ),
			$service['provider']
		);
	}

	if ( ! empty( $service['purpose'] ) ) {
		$parts[] = sprintf(
			/* translators: %s: Zweckbeschreibung. */
			__( 'Purpose: %s', 'dt-pm-consent' ),
			$service['purpose']
		);
	}

	if ( ! empty( $service['data_transfer'] ) ) {
		$parts[] = sprintf(
			/* translators: %s: was beim Anbieter ankommt und wann. */
			__( 'Data transfer: %s', 'dt-pm-consent' ),
			dt_consent_display_value( $service['data_transfer'] )
		);
	}

	if ( ! empty( $service['duration'] ) ) {
		$parts[] = sprintf(
			/* translators: %s: Speicherdauer. */
			__( 'Storage period: %s', 'dt-pm-consent' ),
			$service['duration']
		);
	}

	if ( ! empty( $service['third_country'] ) ) {
		/*
		 * DIESER RUECKFALL HAENGT AN GENAU EINER EINSETZSTELLE - dem "%s" in
		 * 'Transfer to %s' drei Zeilen weiter unten, und nirgends sonst.
		 *
		 * Das ist die Bedingung, unter der ein uebersetztes Substantiv in
		 * einem Platzhalter zulaessig ist: Es fuellt dieselbe syntaktische
		 * Stelle wie ein Eigenname. Wer diesen Text ein zweites Mal
		 * verwendet, bricht die Zusage - denn eine Sprache mit Genus oder
		 * Fall braucht die Form dann womoeglich anders, und die zweite
		 * Einsetzstelle bekaeme stillschweigend die falsche.
		 *
		 * Wer eine zweite Verwendung braucht, nimmt einen eigenen Text.
		 */
		$target = ! empty( $service['third_country_name'] )
			? $service['third_country_name']
			: __( 'a third country', 'dt-pm-consent' );

		$parts[] = sprintf(
			/* translators: %s: Zielland der Übermittlung. */
			__( 'Transfer to %s', 'dt-pm-consent' ),
			$target
		);
	}

	return implode( ' | ', $parts );
}

/**
 * Links zu Datenschutzerklärung und Impressum.
 *
 * Der LfDI Baden-Württemberg weist in seinen FAQ darauf hin, dass beide auch
 * bei angezeigtem Banner erreichbar bleiben müssen (AK-16). Das Banner
 * überdeckt die Seite - ohne diese Links wären sie es unter Umständen
 * nicht.
 *
 * Fällt die Datenschutz-URL leer aus, greift die von WordPress gepflegte
 * Seite (Einstellungen > Datenschutz) als Rückfall.
 */
function dt_consent_render_legal_links( $texts, $datenschutz_ersatz ) {
	// Der Ersatz kommt herein und wird nicht hier gelesen - siehe
	// dt_consent_gib_banner_aus().
	$privacy = ! empty( $texts['privacy_url'] ) ? $texts['privacy_url'] : (string) $datenschutz_ersatz;
	$imprint = ! empty( $texts['imprint_url'] ) ? $texts['imprint_url'] : '';

	if ( empty( $privacy ) && empty( $imprint ) ) {
		return;
	}
	?>
	<p class="dtc-legal">
		<?php if ( ! empty( $privacy ) ) : ?>
			<a href="<?php echo esc_url( $privacy ); ?>" class="dtc-legal__link">
				<?php esc_html_e( 'Privacy policy', 'dt-pm-consent' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( ! empty( $imprint ) ) : ?>
			<a href="<?php echo esc_url( $imprint ); ?>" class="dtc-legal__link">
				<?php esc_html_e( 'Legal notice', 'dt-pm-consent' ); ?>
			</a>
		<?php endif; ?>
	</p>
	<?php
}
