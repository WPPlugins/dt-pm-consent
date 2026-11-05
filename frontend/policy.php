<?php
/**
 * Die Cookie-Erklärung für die Datenschutzerklärung (FAB-010, AK-120 bis AK-122).
 *
 * WAS DAS IST
 *
 * Dieselben Pflichtangaben, die im Banner stehen, noch einmal als Fließtext
 * für die Datenschutzerklärung: Art. 13 DSGVO verlangt sie dort, und ein
 * Besucher, der sie in Ruhe nachlesen will, findet das Banner nicht wieder.
 *
 * DIE TRAGENDE ENTSCHEIDUNG: EINE QUELLE, NICHT ZWEI
 *
 * Diese Ausgabe holt ihre Angaben aus derselben Registry und über dieselbe
 * Aufbereitung wie das Banner (dt_consent_service_facts). Sie hat keine
 * eigenen Texte, keine eigene Formatierung der Werte, keinen zweiten
 * Pflegeort.
 *
 * Das ist nicht Bequemlichkeit. Zwei Quellen für dieselben Pflichtangaben
 * driften auseinander - und dann behauptet das Banner etwas anderes als die
 * Datenschutzerklärung derselben Website. Das ist schlimmer als eine fehlende
 * Erklärung, weil es aussieht wie Sorgfalt.
 *
 * Zugleich ist es die Umsetzung der Architekturregel aus FAB-004: Keine neue
 * Stelle liest Texte oder Dienstangaben direkt aus den Optionen. Wer eine
 * zweite Quelle aufmacht, muss sie bei der Mehrsprachigkeit ein zweites Mal
 * übersetzen.
 *
 * WAS HIER NICHT PASSIERT
 *
 * Kein Blick auf das Consent-Cookie. Die Ausgabe ist für jeden Besucher
 * identisch - dieselbe Cache-Invariante wie im Banner. Eine Erklärung, die je
 * nach Einwilligung anders aussähe, wäre unter einem Page-Cache eine
 * Zufallsausgabe.
 *
 * Und keine gefüllten Lücken: Fehlt zu einem Dienst die Speicherdauer,
 * entfällt die Zeile. In der Datenschutzerklärung wiegt eine erfundene Angabe
 * schwerer als im Backend - sie steht dort öffentlich.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'dt_consent_cookies', 'dt_consent_cookie_policy_shortcode' );
add_action( 'init', 'dt_consent_register_policy_block' );

/**
 * Der Shortcode gibt nichts aus, er gibt zurück.
 *
 * WordPress fügt den Rückgabewert an der Stelle des Shortcodes ein; wer
 * stattdessen echo benutzt, landet am Anfang des Beitrags.
 */
function dt_consent_cookie_policy_shortcode( $atts = array() ) {
	unset( $atts );

	return dt_consent_cookie_policy_html();
}

/**
 * Meldet den Block beim Blockeditor an - serverseitig gerendert.
 *
 * WARUM SERVERSEITIG
 *
 * Ein statischer Block friert die Ausgabe im Beitrag ein. Wer danach einen
 * Dienst ändert, hätte im Banner den neuen Stand und in der
 * Datenschutzerklärung den alten - genau das Auseinanderlaufen, das dieser
 * ganze Aufbau verhindern soll. Das ist deshalb keine Geschmacksfrage.
 *
 * Ohne Blockeditor (klassischer Editor, kein Gutenberg) passiert hier nichts;
 * der Shortcode bleibt der Weg.
 */
function dt_consent_register_policy_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'dt-consent-policy-block',
		DT_CONSENT_PLUGIN_URL . 'admin/js/policy-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-i18n' ),
		DT_CONSENT_VERSION,
		true
	);

	/*
	 * OHNE DIESE ZEILE BLIEBEN DIE DREI TEXTE IM BLOCKEDITOR ENGLISCH.
	 *
	 * Bis 0.31.0 stand hier nichts, und es fiel niemandem auf: Die Quelle war
	 * deutsch, ein deutscher Betreiber sah also Deutsch - ohne dass je eine
	 * Uebersetzung geladen wurde. Mit englischer Quelle wird dieselbe Luecke
	 * sichtbar, und zwar als englischer Blocktitel in einem sonst deutschen
	 * Backend.
	 *
	 * Gefunden hat das nicht ein Blick, sondern der Abgleich zwischen der von
	 * WordPress erzeugten .pot und dem Katalog: make-pot kennt die Texte aus
	 * dieser JS-Datei, der Katalog kannte sie nicht.
	 *
	 * WordPress laedt JS-Uebersetzungen nicht aus der .mo, sondern aus einer
	 * JSON-Datei je Skript - erzeugt mit "wp i18n make-json". Sie entsteht im
	 * selben Schritt wie die .mo; tools/baue-kataloge.sh macht beides.
	 */
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations(
			'dt-consent-policy-block',
			'dt-pm-consent',
			DT_CONSENT_PLUGIN_DIR . 'languages'
		);
	}

	register_block_type(
		'dt-consent/cookie-policy',
		array(
			'api_version'     => 2,
			'editor_script'   => 'dt-consent-policy-block',
			'render_callback' => 'dt_consent_cookie_policy_html',
		)
	);
}

/**
 * Die Erklärung als HTML.
 *
 * Aufbau: je Kategorie eine Überschrift mit ihrer Beschreibung, darunter die
 * Dienste dieser Kategorie mit ihren Pflichtangaben. Die notwendige Kategorie
 * ist ausdrücklich dabei - über sie wird nicht eingewilligt, aber informiert
 * werden muss trotzdem (Art. 13 DSGVO).
 *
 * @param array $attributes Blockattribute; werden nicht ausgewertet.
 */
function dt_consent_cookie_policy_html( $attributes = array() ) {
	unset( $attributes );

	$categories = dt_consent_get_categories();
	$abschnitte = array();
	$eigener    = dt_consent_policy_own_service();

	/*
	 * Die Kategorie des eigenen Dienstes muss dastehen, auch wenn der
	 * Betreiber sie aus seiner Liste genommen haette - sonst verschwaende das
	 * eigene Cookie mit ihr.
	 */
	if ( null !== $eigener && ! in_array( $eigener['category'], array_column( $categories, 'slug' ), true ) ) {
		foreach ( dt_consent_default_categories() as $vorgabe ) {
			if ( $vorgabe['slug'] === $eigener['category'] ) {
				array_unshift( $categories, $vorgabe );
			}
		}
	}

	foreach ( $categories as $category ) {
		$slug = isset( $category['slug'] ) ? (string) $category['slug'] : '';

		if ( '' === $slug ) {
			continue;
		}

		$services = dt_consent_services_in_category( $slug );

		if ( null !== $eigener ) {
			// Hat der Betreiber die eigene Vorlage selbst uebernommen, steht
			// sie nicht zweimal da. Es gilt die aus dem Katalog.
			$services = array_values(
				array_filter(
					$services,
					static function ( $service ) {
						return ! isset( $service['id'] ) || 'dt-consent' !== $service['id'];
					}
				)
			);

			if ( $slug === $eigener['category'] ) {
				array_unshift( $services, $eigener );
			}
		}

		// Eine Kategorie ohne Dienste hat in der Erklärung nichts zu sagen.
		// Sie wegzulassen ist keine Lücke - es gibt dort nichts zu erklären.
		if ( empty( $services ) ) {
			continue;
		}

		$abschnitte[] = dt_consent_policy_category_html( $category, $services );
	}

	/*
	 * Der leere Zustand bekommt einen Satz, keine leere Ausgabe.
	 *
	 * Eine Seite, auf der an der Stelle nichts steht, liest sich wie ein
	 * Fehler - und der Besucher kann nicht unterscheiden, ob es nichts zu
	 * sagen gibt oder ob etwas kaputt ist.
	 */
	if ( empty( $abschnitte ) ) {
		return '<div class="dtc-policy"><p>'
			. esc_html__( 'No services that set cookies or transfer data to third parties are currently registered for this website.', 'dt-pm-consent' )
			. '</p></div>';
	}

	return '<div class="dtc-policy">' . implode( '', $abschnitte ) . '</div>';
}

/**
 * Das eigene Cookie - immer in der Erklärung, aus der Vorlage, nie gespeichert.
 *
 * ENTSCHEIDUNG DES AUFTRAGGEBERS VOM 13.09.2026. Gemessen war vorher: Auf
 * keiner Installation stand `dt_consent` in der Erklärung, solange der
 * Betreiber den Dienst nicht von Hand anlegte (docker/messung-eigenes-cookie.sh).
 * Das Plugin setzt das Cookie aber auf jeder Seite - also gehört es in jede
 * Erklärung, ohne dass jemand etwas tun muss.
 *
 * DREI EIGENSCHAFTEN, UND JEDE HAT IHREN GRUND:
 *
 *   AUS DER VORLAGE   Die Angaben stehen in data/dienste.json und sind dort
 *                     gegen Quelltext und readme geprüft (KatalogHerkunftTest).
 *                     Ein zweiter Text an dieser Stelle liefe auseinander.
 *   NICHT GESPEICHERT Der Dienst geht weder in dt_consent_services noch in den
 *                     Konfigurationshash. Sonst hätte das Update auf diese
 *                     Fassung jede erteilte Einwilligung entwertet.
 *   NICHT LÖSCHBAR    Was nicht in der Liste des Betreibers steht, kann er dort
 *                     nicht entfernen. Übernimmt er die Vorlage selbst, steht
 *                     sie trotzdem nur einmal da.
 *
 * Nicht im Banner: Über das Cookie wird nicht eingewilligt, und das Banner
 * bleibt, was es war. Die Erklärung ist die Stelle, an der informiert wird.
 *
 * @return array<string, mixed>|null Null nur, wenn die Vorlage fehlt.
 */
function dt_consent_policy_own_service() {
	foreach ( dt_consent_service_signatures() as $signature ) {
		if ( isset( $signature['id'] ) && 'dt-consent' === $signature['id'] ) {
			$service       = dt_consent_proposal_to_service( dt_consent_proposal_from_signature( $signature, '' ) );
			$service['id'] = 'dt-consent';

			if ( '' === (string) $service['category'] ) {
				$service['category'] = DT_CONSENT_NECESSARY;
			}

			return $service;
		}
	}

	return null;
}

/**
 * Ein Kategorieabschnitt der Erklärung.
 *
 * Die Beschreibung der Kategorie steht mit dabei. Ohne sie wäre die Ausgabe
 * eine Tabelle ohne Einordnung: Der Leser sähe Namen und Dauern, aber nicht,
 * wofür diese Gruppe überhaupt steht.
 */
function dt_consent_policy_category_html( $category, $services ) {
	$label = isset( $category['label'] ) ? (string) $category['label'] : (string) $category['slug'];

	$html = '<h3 class="dtc-policy__category">' . esc_html( $label ) . '</h3>';

	if ( ! empty( $category['description'] ) ) {
		$html .= '<p class="dtc-policy__description">' . esc_html( (string) $category['description'] ) . '</p>';
	}

	foreach ( $services as $service ) {
		$html .= dt_consent_policy_service_html( $service );
	}

	return $html;
}

/**
 * Ein Dienst mit seinen Pflichtangaben.
 *
 * Der Anbieter steht hier - anders als im Banner, wo er schon in der
 * Aufzählung der Kategorie sichtbar ist. dt_consent_service_facts() lässt ihn
 * aus genau diesem Grund aus; in der Erklärung gibt es diese Aufzählung nicht,
 * also wird er vorangestellt.
 *
 * Die übrigen Angaben kommen unverändert aus derselben Funktion wie im Banner.
 */
function dt_consent_policy_service_html( $service ) {
	$name = isset( $service['name'] ) ? trim( (string) $service['name'] ) : '';

	if ( '' === $name ) {
		return '';
	}

	$angaben = array();

	if ( ! empty( $service['provider'] ) ) {
		$angaben[] = array(
			'label' => __( 'Provider', 'dt-pm-consent' ),
			// Traegt das Feld die Marke, steht hier der Satz und nicht der
			// Bezeichner - siehe dt_consent_display_value().
			'value' => dt_consent_display_value( $service['provider'] ),
		);
	}

	foreach ( dt_consent_service_facts( $service ) as $fact ) {
		$angaben[] = $fact;
	}

	$html = '<h4 class="dtc-policy__service">' . esc_html( $name ) . '</h4>';

	if ( empty( $angaben ) ) {
		/*
		 * Ein Dienst ohne jede Angabe wird trotzdem genannt. Ihn wegzulassen
		 * hieße, einen Dienst zu verschweigen, der auf der Website läuft - das
		 * Backend meldet die fehlenden Pflichtangaben ohnehin.
		 */
		return $html;
	}

	$html .= '<dl class="dtc-policy__facts">';

	foreach ( $angaben as $angabe ) {
		$html .= '<dt>' . esc_html( $angabe['label'] ) . '</dt>';
		$html .= '<dd>' . esc_html( $angabe['value'] ) . '</dd>';
	}

	$html .= '</dl>';

	return $html;
}
