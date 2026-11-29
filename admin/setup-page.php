<?php
/**
 * Einrichtungshilfe (SPEC FAB-002, Stufe 1).
 *
 * Diese Seite ist die Antwort auf den schwerwiegendsten Befund aus FAB-001:
 * Das Plugin war technisch einwandfrei und für den Zielanwender nicht
 * einzurichten, weil er dafür die Entwicklerwerkzeuge des Browsers bedienen
 * musste. Alle 25 Akzeptanzkriterien prüften, ob das Plugin das Richtige tut -
 * keines, ob jemand es zum Laufen bringt, der es nicht gebaut hat.
 *
 * DIE REGEL FÜR JEDEN TEXT AUF DIESER SEITE (AK-55)
 *
 * Kein Begriff, der Entwicklerwissen voraussetzt, ohne ihn zu erklären. "Handle"
 * heißt hier "Kennung", "iframe" heißt "eingebetteter Inhalt". Wer das für
 * Kosmetik hält, hat den Anlass dieses Auftrags nicht verstanden.
 *
 * NICHTS AUF DIESER SEITE ÄNDERT ETWAS, BIS JEMAND BESTÄTIGT (AK-46)
 *
 * Anzeigen, Erkennen und Vorschlagen sind lesende Vorgänge. Erst der Knopf
 * "Ausgewählte übernehmen" schreibt - und weil jede Änderung an der
 * Dienste-Liste alle erteilten Einwilligungen ungültig macht, steht das auch
 * so auf der Seite.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_dt_consent_adopt', 'dt_consent_handle_adopt' );
add_action( 'admin_post_dt_consent_clear_inventory', 'dt_consent_handle_clear_inventory' );
add_action( 'admin_post_dt_consent_toggle_collector', 'dt_consent_handle_toggle_collector' );
add_action( 'admin_post_dt_consent_assign_cookies', 'dt_consent_handle_assign_cookies' );
add_action( 'admin_post_dt_consent_scan_origins', 'dt_consent_handle_scan_origins' );
add_action( 'admin_post_dt_consent_reset_origin_scan', 'dt_consent_handle_reset_origin_scan' );
add_action( 'admin_post_dt_consent_clear_collection', 'dt_consent_handle_clear_collection' );

/**
 * Nimmt die bestätigten Vorschläge in die Dienste-Liste auf (AK-46).
 */
function dt_consent_handle_adopt() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_adopt' );

	$selected = isset( $_POST['selected'] ) && is_array( $_POST['selected'] )
		? array_map( 'strval', wp_unslash( $_POST['selected'] ) ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Abgleich gegen das Inventar direkt darunter.
		: array();

	$fields = isset( $_POST['adopt'] ) && is_array( $_POST['adopt'] )
		? wp_unslash( $_POST['adopt'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Feldweise Bereinigung unten.
		: array();

	$result = dt_consent_collect_adoptions( dt_consent_setup_rows(), $selected, $fields, dt_consent_get_services() );

	$adopted     = $result['adopted'];
	$unnamed     = $result['unnamed'];
	$merged      = $result['merged'];
	$invalidated = false;

	if ( $adopted > 0 || $merged > 0 ) {
		$invalidated = dt_consent_save_configuration(
			dt_consent_get_categories(),
			$result['services'],
			// EU-8: der GESPEICHERTE Stand, siehe dt_consent_own_texts().
			dt_consent_stored_texts(),
			'setup_adopted'
		);
	}

	// Zurueck, wo das Formular herkam - siehe dt_consent_form_return_url().
	wp_safe_redirect(
		dt_consent_form_return_url(
			'pruefung',
			array(
				'adopted'       => (int) $adopted,
				'unnamed'       => (int) $unnamed,
				'merged'        => (int) $merged,
				'ohnekategorie' => (int) $result['uncategorised'],
				// Siehe dt_consent_collect_adoptions(): angekreuzt, aber nicht
				// mehr im Inventar. Ohne diesen Wert endete der Fall in einer
				// Seite ohne jede Meldung.
				'veraltet'      => (int) $result['stale'],
				'invalidated'   => $invalidated ? '1' : '0',
			)
		)
	);

	exit;
}

/**
 * Entscheidet, was übernommen wird - und was nicht (AK-46).
 *
 * Bewusst als reine Funktion aus dem Formular-Handler herausgelöst: Diese
 * Entscheidung ist der Punkt, an dem aus einem Vorschlag eine gespeicherte
 * Tatsache wird. Sie muss ohne WordPress prüfbar sein, sonst bleibt der
 * wichtigste Schritt dieser Seite untestbar.
 *
 * Drei Sperren, jede für sich notwendig:
 *   1. Nur angekreuzte Kennungen.
 *   2. Nur Kennungen, die tatsächlich im Inventar stehen - ein manipuliertes
 *      Formular kann keinen erfundenen Dienst einschleusen.
 *   3. Nur Einträge mit Namen. Wir leiten keinen Namen aus der Kennung ab
 *      (AK-44); fehlt er, entstünde ein Datensatz, den später niemand mehr
 *      zuordnen kann - und der im Nachweisarchiv landet.
 *
 * @param array $rows     Inventarzeilen mit Vorschlag.
 * @param array $selected Angekreuzte Kennungen.
 * @param array $fields   Formulareingaben je Kennung (name, category).
 * @param array $services Bestehende Dienste.
 * @return array services, adopted, unnamed
 */
function dt_consent_collect_adoptions( $rows, $selected, $fields, $services ) {
	$by_handle = array();

	foreach ( $rows as $row ) {
		if ( isset( $row['handle'] ) ) {
			$by_handle[ (string) $row['handle'] ] = $row;
		}
	}

	$adopted       = 0;
	$unnamed       = 0;
	$merged        = 0;
	$uncategorised = 0;
	$stale         = 0;

	foreach ( $selected as $handle ) {
		$handle = (string) $handle;

		/*
		 * ANGEKREUZT, ABER NICHT MEHR IM INVENTAR - UND DAS WIRD GEZAEHLT.
		 *
		 * Diese Pruefung ist Sperre 2 aus dem Kopfkommentar und bleibt
		 * unveraendert richtig: Ein manipuliertes Formular soll keinen
		 * erfundenen Dienst einschleusen koennen.
		 *
		 * Bis 1.0.10 erhoehte dieser Zweig aber KEINEN Zaehler. Wer eine
		 * Zeile ankreuzte, die zwischen Anzeige und Absenden aus dem Inventar
		 * verschwunden war - weil zwischendurch neu erfasst oder die
		 * Erfassung geleert wurde -, bekam sie lautlos weggeworfen: alle
		 * Zaehler null, keine Meldung, die Seite sah unveraendert aus.
		 *
		 * Der redliche Fall und der Angriffsfall liefen damit durch dieselbe
		 * stumme Tuer. Gezaehlt werden sie jetzt beide; was daraus auf der
		 * Seite steht, entscheidet dt_consent_render_setup_notices() - und der
		 * Satz dort ist der fuer den redlichen Fall, weil der haeufige Fall
		 * den Satz bekommen soll.
		 */
		if ( ! isset( $by_handle[ $handle ] ) || ! isset( $by_handle[ $handle ]['proposal'] ) ) {
			$stale++;
			continue;
		}

		$proposal = $by_handle[ $handle ]['proposal'];
		$input    = isset( $fields[ $handle ] ) && is_array( $fields[ $handle ] ) ? $fields[ $handle ] : array();

		$name = sanitize_text_field( isset( $input['name'] ) ? $input['name'] : '' );

		if ( '' === $name ) {
			$unnamed++;
			continue;
		}

		$category = isset( $input['category'] )
			? sanitize_key( $input['category'] )
			: sanitize_key( isset( $proposal['category'] ) ? $proposal['category'] : '' );

		/*
		 * Ohne gueltige Kategorie wird nicht uebernommen (A-09, Pruflauf 8).
		 *
		 * Das Auswahlfeld beginnt mit "- bitte waehlen -" und dem Wert "",
		 * und diese Option ist vorausgewaehlt, sobald der Vorschlag keine
		 * Kategorie mitbringt - was bei Tag Manager, reCAPTCHA und Cloudflare
		 * ABSICHT ist ("diese Entscheidung darf Ihnen kein Plugin abnehmen").
		 * Bis 0.21.0 wurde der leere Wert ungeprueft uebernommen: Die Zeile
		 * verschwand aus der Einrichtungshilfe, der Dienst blockierte nichts,
		 * und der Betreiber las "Sie stehen ab sofort im Banner".
		 *
		 * Die Zeile bleibt jetzt stehen, statt als erledigt zu verschwinden.
		 * Dieselbe Regel wie im Unerreichbar-Block: Eine Zeile, die aussieht
		 * wie erledigt, ist schlimmer als eine Warnung, die stehen bleibt.
		 */
		if ( ! dt_consent_is_known_category( $category ) ) {
			$uncategorised++;
			continue;
		}

		$service             = dt_consent_proposal_to_service( $proposal );
		$service['name']     = $name;
		$service['category'] = $category;

		if ( '' === $service['id'] ) {
			$service['id'] = sanitize_key( $name );
		}

		// Derselbe Dienst, weitere Kennung: zusammenführen statt verdoppeln.
		$position = dt_consent_find_matching_service( $services, $service );

		if ( null !== $position ) {
			$services[ $position ] = dt_consent_merge_service_handles( $services[ $position ], $service );
			$merged++;
			continue;
		}

		$service['id'] = dt_consent_unique_service_id( $service['id'], $services );

		$services[] = $service;
		$adopted++;
	}

	return array(
		'services'      => $services,
		'adopted'       => $adopted,
		'unnamed'       => $unnamed,
		'merged'        => $merged,
		'uncategorised' => $uncategorised,
		'stale'         => $stale,
	);
}

/**
 * Sucht einen bereits vorhandenen Dienst, in den diese Kennung gehört.
 *
 * DER FEHLER, DEN DAS BEHEBT
 *
 * WooCommerce gibt seinen Warenkorb über mehrere Kennungen aus - wc-cart,
 * wc-cart-checkout-base, wc-cart-checkout-vendors und weitere. Die
 * Erkennungsdatenbank ordnet sie alle derselben Signatur zu, und das ist
 * richtig: Es ist EIN Dienst mit EINEM Satz Cookies.
 *
 * Die erste Fassung legte daraus fünf Dienste an. Im Banner stand danach
 * fünfmal derselbe Absatz. Das ist nicht nur unschön: Ein
 * Einwilligungsbanner, das denselben Dienst mehrfach aufzählt, wirkt
 * unsauber gepflegt - und dasselbe Bild bekäme eine Aufsichtsbehörde.
 *
 * Zusammengeführt wird bei gleichem NAMEN in derselben KATEGORIE - dieselbe
 * Regel, die auch die Aufräumhilfe anwendet (dt_consent_service_identity() in
 * includes/registry.php). Die Kennung taugt dafür nicht: Sie wird bei Bedarf
 * eindeutig gemacht und unterscheidet sich dann selbst bei identischen
 * Diensten.
 *
 * @return int|null Position im Array oder null.
 */
function dt_consent_find_matching_service( $services, $candidate ) {
	if ( '' === trim( isset( $candidate['name'] ) ? (string) $candidate['name'] : '' ) ) {
		return null;
	}

	// DIESELBE Regel wie die Aufraeumhilfe: dt_consent_service_identity() in
	// includes/registry.php. Zwei getrennte Regeln waeren zwei Gelegenheiten,
	// dass eine davon danebengreift - genau das ist beim ersten Anlauf
	// passiert.
	$identity = dt_consent_service_identity( $candidate );

	foreach ( $services as $position => $service ) {
		if ( ! is_array( $service ) ) {
			continue;
		}

		if ( '' === trim( isset( $service['name'] ) ? (string) $service['name'] : '' ) ) {
			continue;
		}

		if ( dt_consent_service_identity( $service ) === $identity ) {
			return $position;
		}
	}

	return null;
}

/**
 * Führt Kennungen, Cookienamen und Einbettungs-Hosts zweier Datensätze
 * desselben Dienstes zusammen.
 *
 * Die beschreibenden Felder des bestehenden Datensatzes bleiben unangetastet.
 * Der Händler kann Zweck oder Speicherdauer nachgeschärft haben; eine
 * Übernahme aus der Erkennungsdatenbank darf das nicht überschreiben.
 */
function dt_consent_merge_service_handles( $existing, $addition ) {
	foreach ( array( 'script_handles', 'cookies', 'iframe_hosts', 'script_hosts' ) as $field ) {
		$current = isset( $existing[ $field ] ) && is_array( $existing[ $field ] ) ? $existing[ $field ] : array();
		$extra   = isset( $addition[ $field ] ) && is_array( $addition[ $field ] ) ? $addition[ $field ] : array();

		$existing[ $field ] = array_values( array_unique( array_merge( $current, $extra ) ) );
	}

	return $existing;
}

/**
 * Sorgt dafür, dass eine Kennung nicht zweimal vergeben wird.
 *
 * Zwei Dienste mit derselben id wären für die Registry nicht unterscheidbar;
 * beim nächsten Speichern gewänne einer von beiden, und zwar zufällig.
 */
function dt_consent_unique_service_id( $id, $services ) {
	$taken = array();

	foreach ( $services as $service ) {
		if ( isset( $service['id'] ) && '' !== $service['id'] ) {
			$taken[ (string) $service['id'] ] = true;
		}
	}

	if ( '' === $id ) {
		$id = 'dienst';
	}

	if ( ! isset( $taken[ $id ] ) ) {
		return $id;
	}

	$suffix = 2;

	while ( isset( $taken[ $id . '-' . $suffix ] ) ) {
		$suffix++;
	}

	return $id . '-' . $suffix;
}

/**
 * Leert die Aufnahme. Betrifft NUR das Inventar, nie die Dienste-Liste.
 */
function dt_consent_handle_clear_inventory() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_clear_inventory' );

	delete_option( 'dt_consent_inventory' );

	wp_safe_redirect(
		dt_consent_tab_url(
			'pruefung',
			array(
				'cleared' => '1',
			)
		)
	);

	exit;
}

/**
 * Ordnet gefundene Cookies Diensten zu.
 *
 * WARUM ES DIESEN HANDLER GIBT
 *
 * Die erste Fassung zeigte die nicht deklarierten Cookies nur an und schrieb
 * daneben, der Betreiber möge sie „unter Dienste zuordnen". Das ist die
 * Arbeit, die eine Einrichtungshilfe abnehmen soll, in Form eines Merkzettels
 * zurückgegeben. Bei den Skripten gibt es Häkchen und einen Knopf - bei den
 * Cookies gab es einen Hinweis.
 *
 * Jetzt gilt für beide dasselbe: ankreuzen, Ziel wählen, ein Knopf.
 */
function dt_consent_handle_assign_cookies() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_assign_cookies' );

	$fields = isset( $_POST['assign'] ) && is_array( $_POST['assign'] )
		? wp_unslash( $_POST['assign'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Feldweise Bereinigung dort.
		: array();

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();

	$cookies = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	$result = dt_consent_collect_cookie_assignments(
		dt_consent_group_cookies( $cookies['undeclared'] ),
		$fields,
		dt_consent_get_services()
	);

	$invalidated = false;

	if ( $result['assigned'] > 0 ) {
		$invalidated = dt_consent_save_configuration(
			dt_consent_get_categories(),
			$result['services'],
			// EU-8: der GESPEICHERTE Stand, siehe dt_consent_own_texts().
			dt_consent_stored_texts(),
			'setup_cookie_assignment'
		);
	}

	// Zurueck, wo das Formular herkam - siehe dt_consent_form_return_url().
	wp_safe_redirect(
		dt_consent_form_return_url(
			'pruefung',
			array(
				'assigned'      => (int) $result['assigned'],
				'unnamed'       => (int) $result['unnamed'],
				'offen'         => (int) $result['skipped'],
				'ohnekategorie' => (int) $result['uncategorised'],
				'invalidated'   => $invalidated ? '1' : '0',
			)
		)
	);

	exit;
}

/**
 * Entscheidet, welches Cookie zu welchem Dienst kommt.
 *
 * Als reine Funktion herausgelöst, wie bei der Übernahme der Skripte: Es ist
 * der Punkt, an dem aus einem Fund eine gespeicherte Tatsache wird, und der
 * muss ohne WordPress prüfbar sein.
 *
 * Drei Ziele sind zulässig, alles andere wird verworfen:
 *
 *   `service:<id>`    - an einen bestehenden Dienst anhängen
 *   `signature:<id>`  - einen erkannten Dienst neu anlegen, mit allen
 *                       Pflichtangaben aus der Erkennungsdatenbank
 *   `new`             - einen eigenen Dienst anlegen; ohne Namen passiert
 *                       nichts (AK-44)
 *
 * WARUM ES HIER KEIN HÄKCHEN MEHR GIBT
 *
 * Die erste Fassung verlangte beides: ein Häkchen in der ersten Spalte UND
 * eine Auswahl in der letzten. Wer nur die Auswahl traf - also genau das tat,
 * worum die Seite bittet -, drückte auf den Knopf und es passierte nichts.
 * Ohne Meldung, ohne Hinweis.
 *
 * Zwei Bedienschritte für eine Absicht sind einer zu viel. Die Auswahl eines
 * Ziels IST die Absicht; eine Zeile, die auf "bitte wählen" steht, bleibt
 * unangetastet. Der Schutz gegen untergeschobene Namen geht dabei nicht
 * verloren, im Gegenteil: Diese Funktion läuft jetzt über die tatsächlich
 * gefundenen Zeilen und nicht mehr über eine Liste aus dem Formular.
 *
 * @param array $rows     Die nicht deklarierten Cookies.
 * @param array $fields   Formulareingaben je Cookiename (target, name, category).
 * @param array $services Bestehende Dienste.
 * @return array services, assigned, unnamed, skipped
 */
function dt_consent_collect_cookie_assignments( $rows, $fields, $services ) {
	$assigned      = 0;
	$unnamed       = 0;
	$skipped       = 0;
	$uncategorised = 0;

	foreach ( $rows as $row ) {
		$key     = isset( $row['key'] ) ? (string) $row['key'] : '';
		$cookies = isset( $row['cookies'] ) && is_array( $row['cookies'] ) ? $row['cookies'] : array();

		if ( '' === $key || empty( $cookies ) ) {
			continue;
		}

		$input  = isset( $fields[ $key ] ) && is_array( $fields[ $key ] ) ? $fields[ $key ] : array();
		$target = isset( $input['target'] ) ? (string) $input['target'] : '';

		// Auf "bitte wählen" stehen gelassen - der Anwender hat sich bewusst
		// noch nicht entschieden.
		if ( '' === $target ) {
			$skipped++;
			continue;
		}

		if ( 0 === strpos( $target, 'service:' ) ) {
			$id       = substr( $target, strlen( 'service:' ) );
			$position = dt_consent_service_position_by_id( $services, $id );

			if ( null === $position ) {
				continue;
			}

			$services[ $position ] = dt_consent_add_cookies_to_service( $services[ $position ], $cookies );
			$assigned++;
			continue;
		}

		if ( 0 === strpos( $target, 'signature:' ) ) {
			$signature = dt_consent_signature_by_id( substr( $target, strlen( 'signature:' ) ) );

			if ( null === $signature ) {
				continue;
			}

			$service = dt_consent_proposal_to_service( dt_consent_proposal_from_signature( $signature, '' ) );

			/*
			 * DIE KATEGORIE AUS DEM FORMULAR GILT (A-09, Pruflauf 8).
			 *
			 * Bis 0.21.0 wurde sie auf diesem Weg STILLSCHWEIGEND IGNORIERT:
			 * Der Dienst uebernahm die Kategorie der Signatur, und die ist bei
			 * Tag Manager, reCAPTCHA und Cloudflare absichtlich leer. Das
			 * Auswahlfeld daneben wurde nur fuer "Neuer Dienst" ausgewertet.
			 * Der Betreiber konnte also waehlen, was er wollte - es hatte
			 * keine Wirkung, und danach stand da "Sie stehen ab sofort im
			 * Banner".
			 */
			$gewaehlt = sanitize_key( isset( $input['category'] ) ? $input['category'] : '' );

			if ( dt_consent_is_known_category( $gewaehlt ) ) {
				$service['category'] = $gewaehlt;
			}

			if ( ! dt_consent_is_known_category( isset( $service['category'] ) ? $service['category'] : '' ) ) {
				$uncategorised++;
				continue;
			}

			$service = dt_consent_add_cookies_to_service( $service, $cookies );

			$position = dt_consent_find_matching_service( $services, $service );

			if ( null !== $position ) {
				$services[ $position ] = dt_consent_add_cookies_to_service( $services[ $position ], $cookies );
			} else {
				$service['id'] = dt_consent_unique_service_id( $service['id'], $services );
				$services[]    = $service;
			}

			$assigned++;
			continue;
		}

		if ( 'new' === $target ) {
			$name = sanitize_text_field( isset( $input['name'] ) ? $input['name'] : '' );

			if ( '' === $name ) {
				$unnamed++;
				continue;
			}

			$gewaehlt = sanitize_key( isset( $input['category'] ) ? $input['category'] : '' );

			// Auch hier: ohne gueltige Kategorie wird nichts angelegt (A-09).
			if ( ! dt_consent_is_known_category( $gewaehlt ) ) {
				$uncategorised++;
				continue;
			}

			$service = array(
				'id'                 => sanitize_key( $name ),
				'name'               => $name,
				'category'           => $gewaehlt,
				'provider'           => '',
				'purpose'            => '',
				'duration'           => '',
				'third_country'      => false,
				'third_country_name' => '',
				'cookies'            => array_values( $cookies ),
				'script_handles'     => array(),
				'iframe_hosts'       => array(),
				'inline_script'      => '',
			);

			$position = dt_consent_find_matching_service( $services, $service );

			if ( null !== $position ) {
				$services[ $position ] = dt_consent_add_cookies_to_service( $services[ $position ], $cookies );
			} else {
				$service['id'] = dt_consent_unique_service_id( $service['id'], $services );
				$services[]    = $service;
			}

			$assigned++;
		}
	}

	return array(
		'services'      => $services,
		'assigned'      => $assigned,
		'unnamed'       => $unnamed,
		'skipped'       => $skipped,
		'uncategorised' => $uncategorised,
	);
}

function dt_consent_service_position_by_id( $services, $id ) {
	$id = (string) $id;

	if ( '' === $id ) {
		return null;
	}

	foreach ( $services as $position => $service ) {
		if ( is_array( $service ) && isset( $service['id'] ) && (string) $service['id'] === $id ) {
			return $position;
		}
	}

	return null;
}

function dt_consent_signature_by_id( $id ) {
	foreach ( dt_consent_service_signatures() as $signature ) {
		if ( isset( $signature['id'] ) && (string) $signature['id'] === (string) $id ) {
			return $signature;
		}
	}

	return null;
}

function dt_consent_add_cookies_to_service( $service, $cookies ) {
	$current = isset( $service['cookies'] ) && is_array( $service['cookies'] ) ? $service['cookies'] : array();

	foreach ( $cookies as $cookie ) {
		$cookie = (string) $cookie;

		if ( '' !== $cookie && ! in_array( $cookie, $current, true ) ) {
			$current[] = $cookie;
		}
	}

	$service['cookies'] = array_values( $current );

	return $service;
}

/**
 * Startet die Herkunftssuche ueber die installierten Erweiterungen.
 */
/**
 * Eine Etappe der Herkunftssuche.
 *
 * Ein Klick, ein Serveraufruf, ein Zeitbudget. Kein Cron, keine automatische
 * Schleife: Diese Suche läuft auf dem Live-Shop des Betreibers und darf ihn
 * nicht belasten, ohne dass er sie angestoßen hat und den Fortschritt sieht.
 */
function dt_consent_handle_scan_origins() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_scan_origins' );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce eine Zeile darüber geprüft.
	$neu   = ! empty( $_POST['neu'] );
	$state = $neu ? null : dt_consent_origin_scan_state();

	if ( null === $state || ! empty( $state['fertig'] ) ) {
		$state = dt_consent_start_origin_scan( dt_consent_collected_cookie_names() );
	}

	$state = dt_consent_continue_origin_scan( $state );

	wp_safe_redirect(
		dt_consent_tab_url(
			'pruefung',
			array(
				'gesucht' => (int) $state['scanned'],
				'fertig'  => empty( $state['fertig'] ) ? '0' : '1',
			)
		)
	);

	exit;
}

/**
 * Verwirft eine angefangene Suche.
 *
 * Das ERGEBNIS eines früheren, abgeschlossenen Laufs bleibt stehen - was
 * einmal gefunden wurde, bleibt richtig.
 */
function dt_consent_handle_reset_origin_scan() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_reset_origin_scan' );

	dt_consent_reset_origin_scan();

	wp_safe_redirect( dt_consent_tab_url( 'pruefung', array( 'verworfen' => '1' ) ) );

	exit;
}

/**
 * Die Namen, nach denen gesucht wird: ALLE erfassten Cookies.
 *
 * Bis 0.12.0 waren es nur die ohne Dienst - mit der Folge, dass die
 * Herkunftssuche verschwand, sobald alles zugeordnet war. Sie hing damit an
 * der Aufgabe statt am Gegenstand.
 *
 * Das war falsch: Die Frage "aus welcher Erweiterung stammt das?" ist auch
 * dann berechtigt, wenn ein Cookie längst einem Dienst zugeordnet ist - etwa
 * um zu prüfen, ob die Zuordnung stimmt.
 *
 * Eigene Funktion, damit Handler und Anzeige dieselbe Liste sehen. Zwei
 * getrennte Aufbauwege wären die naheliegendste Art, einen Fortschritt zu
 * bauen, der etwas anderes zählt als die Suche (Handbuch Regel 2.11).
 */
function dt_consent_collected_cookie_names() {
	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();

	$cookies = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	$names = array();

	foreach ( array_merge( $cookies['undeclared'], $cookies['declared'] ) as $row ) {
		$names[] = $row['name'];
	}

	return $names;
}

/**
 * Schaltet den Sammler ein oder aus (AK-52).
 */
function dt_consent_handle_toggle_collector() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_toggle_collector' );

	$enable = ! empty( $_POST['enable'] );

	update_option( 'dt_consent_collector_enabled', $enable ? 1 : 0 );

	wp_safe_redirect(
		dt_consent_tab_url(
			'pruefung',
			array(
				'collector' => $enable ? 'on' : 'off',
			)
		)
	);

	exit;
}

/**
 * Löscht die Sammlung vollständig (AK-52).
 *
 * Betrifft NUR die Sammlung, nie die eingerichteten Dienste.
 */
function dt_consent_handle_clear_collection() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_clear_collection' );

	delete_option( 'dt_consent_collection' );

	wp_safe_redirect(
		dt_consent_tab_url(
			'pruefung',
			array(
				'collection_clear' => '1',
			)
		)
	);

	exit;
}

/**
 * Die drei Schubladen des Sammlers, wie die Seite sie anzeigt.
 */
function dt_consent_collector_findings() {
	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();

	$inventory = get_option( 'dt_consent_inventory', array() );
	$inventory = is_array( $inventory ) ? $inventory : array();

	return dt_consent_classify_findings( $collection, dt_consent_get_services(), $inventory );
}

/**
 * Die Statuszeile ganz oben: Laeuft der Sammler, und wie fuelle ich die Liste?
 *
 * Bis 0.10.1 stand der Sammler als "Schritt 3" MITTEN auf der Seite, unter
 * den Funden, die er selbst erzeugt. Das war die Reihenfolge der Entstehung,
 * nicht die der Bedienung: Erst schaltet man ihn ein und klickt den Shop
 * durch, dann sieht man Funde. Also gehoert er nach oben.
 */
function dt_consent_render_collector_status() {
	$enabled = dt_consent_collector_is_enabled();
	$pages   = get_option( 'dt_consent_collection', array() );
	$pages   = is_array( $pages ) ? count( $pages ) : 0;
	?>
	<div class="dtc-status">
		<div class="dtc-status__line">
			<strong>
				<?php
				echo $enabled
					? esc_html__( 'The collector is switched on.', 'dt-pm-consent' )
					: esc_html__( 'The collector is switched off.', 'dt-pm-consent' );
				?>
			</strong>
			<span class="description">
				<?php
				printf(
					/* translators: %d: Anzahl Seiten. */
					esc_html( _n( '%d page recorded', '%d pages recorded', $pages, 'dt-pm-consent' ) ),
					(int) $pages
				);
				?>
			</span>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dt_consent_toggle_collector" />
				<input type="hidden" name="enable" value="<?php echo $enabled ? '0' : '1'; ?>" />
				<?php wp_nonce_field( 'dt_consent_toggle_collector' ); ?>
				<?php
				submit_button(
					$enabled ? __( 'Switch off', 'dt-pm-consent' ) : __( 'Switch on', 'dt-pm-consent' ),
					$enabled ? 'secondary' : 'primary',
					'submit',
					false
				);
				?>
			</form>
		</div>

		<p class="description" style="max-width:52em;margin-bottom:0">
			<?php esc_html_e( 'Visit your shop while logged in: home page, a product page, the cart, the checkout. Some services only report a few seconds after loading - stay a moment.', 'dt-pm-consent' ); ?>
		</p>

		<details class="dtc-technical">
			<summary><?php esc_html_e( 'What is recorded - and what your customers notice of it', 'dt-pm-consent' ); ?></summary>
			<p style="max-width:52em">
				<strong><?php esc_html_e( 'Your customers notice nothing of it.', 'dt-pm-consent' ); ?></strong>
				<?php esc_html_e( 'It only loads while you are logged in. A visitor receives the page unchanged.', 'dt-pm-consent' ); ?>
			</p>
			<p style="max-width:52em">
				<?php esc_html_e( 'Stored are host names, cookie names and the page path - no cookie contents, no parameters, no page contents.', 'dt-pm-consent' ); ?>
			</p>
			<p style="max-width:52em">
				<?php esc_html_e( 'It also finds what passes WordPress by: fonts embedded by your theme, scripts from a tag manager, payment services at the checkout.', 'dt-pm-consent' ); ?>
			</p>
		</details>
	</div>
	<?php
}

/**
 * Der rote Block: gefunden, aber nicht aufzuhalten.
 *
 * Die Tabelle steht ZUERST, die Erklaerung dahinter zum Aufklappen. Vorher
 * standen rund vierhundert Woerter Begruendung ueber sechs Zeilen Tabelle -
 * wer das liest, hat den Fund laengst aus den Augen verloren.
 */
function dt_consent_render_unreachable_block( $rows ) {
	?>
	<div class="notice notice-error inline">
		<p style="max-width:52em">
			<?php esc_html_e( 'Your page calls these servers before the visitor has decided - and the plugin cannot reach those calls.', 'dt-pm-consent' ); ?>
		</p>
	</div>

	<?php dt_consent_render_finding_table( $rows, false ); ?>

	<details class="dtc-technical">
		<summary><?php esc_html_e( 'What you can do about it - one of these is enough', 'dt-pm-consent' ); ?></summary>
		<ol style="max-width:52em">
			<li>
				<?php esc_html_e( 'Serve the file from your own server. For Google fonts this is the usual route - after that no consent is needed at all.', 'dt-pm-consent' ); ?>
			</li>
			<li>
				<?php esc_html_e( 'Remove the embedding from your theme if you do not need the service.', 'dt-pm-consent' ); ?>
			</li>
			<li>
				<?php esc_html_e( 'Ask your service provider to register the script properly (wp_enqueue_script). It then appears above and can be blocked.', 'dt-pm-consent' ); ?>
			</li>
		</ol>
	</details>

	<details class="dtc-technical">
		<summary><?php esc_html_e( 'Why the plugin can do nothing here - and why you cannot enter it as a service', 'dt-pm-consent' ); ?></summary>
		<p style="max-width:52em">
			<?php esc_html_e( 'A script can only be held back if the plugin learns about it beforehand: scripts registered with WordPress properly, and embeds in your pages such as videos and maps.', 'dt-pm-consent' ); ?>
		</p>
		<p style="max-width:52em">
			<?php esc_html_e( 'What is listed here is neither: it sits straight in a theme file, or another script loads it later. The plugin sees the call but can no longer reach it.', 'dt-pm-consent' ); ?>
		</p>
		<p style="max-width:52em">
			<?php esc_html_e( 'An entry in the banner would promise the visitor that this loads only after consent. That is not true here, so adoption is not offered.', 'dt-pm-consent' ); ?>
		</p>
	</details>
	<?php
}

/**
 * Der Block, in dem Cookies einem Dienst zugeordnet werden.
 */
function dt_consent_render_cookie_assignment_block( $rows ) {
	$origins = dt_consent_cookie_origins();
	?>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'These cookies are on your visitors\' devices, but no service in your list claims them. They therefore do not appear in the banner, and nobody is asked about them. Cookies that belong together are shown in one row, so you decide once for all of them.', 'dt-pm-consent' ); ?>
	</p>

	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'The origin search at the top of this page looks up which extension a cookie name comes from.', 'dt-pm-consent' ); ?>
	</p>

	<?php dt_consent_render_category_help(); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_assign_cookies" />
		<?php wp_nonce_field( 'dt_consent_assign_cookies' ); ?>
		<?php dt_consent_render_cookie_assignment_table( $rows ); ?>
		<?php submit_button( __( 'Assign', 'dt-pm-consent' ) ); ?>
	</form>
	<?php
}

/**
 * Alles, was keine Entscheidung mehr braucht - eingeklappt.
 *
 * Es verschwindet nicht. Ein Plugin auf dem eigenen Server kann trotzdem
 * Cookies setzen, und wer nachsehen will, muss nachsehen koennen. Aber es
 * steht nicht mehr zwischen dem Betreiber und seiner Aufgabe.
 */
function dt_consent_render_done_block( $findings, $cookies, $rest_rows ) {
	?>
	<?php if ( ! empty( $findings['covered'] ) ) : ?>
		<h4><?php esc_html_e( 'External servers belonging to a registered service', 'dt-pm-consent' ); ?></h4>
		<?php dt_consent_render_finding_table( $findings['covered'], true ); ?>
	<?php endif; ?>

	<?php if ( ! empty( $cookies['declared'] ) ) : ?>
		<h4><?php esc_html_e( 'Cookies already listed in a service', 'dt-pm-consent' ); ?></h4>
		<?php dt_consent_render_cookie_table( $cookies['declared'] ); ?>
	<?php endif; ?>

	<?php if ( ! empty( $rest_rows ) ) : ?>
		<h4><?php esc_html_e( 'Scripts from your own server', 'dt-pm-consent' ); ?></h4>
		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'From WordPress, your theme or a plugin on your own server. They send nothing to third parties by themselves - but a plugin on your server can still set cookies.', 'dt-pm-consent' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dt_consent_adopt" />
			<?php wp_nonce_field( 'dt_consent_adopt' ); ?>
			<?php dt_consent_render_setup_table( $rest_rows ); ?>
			<?php submit_button( __( 'Adopt selected', 'dt-pm-consent' ), 'secondary' ); ?>
		</form>
	<?php endif; ?>
	<?php
}

/**
 * Die beiden Loeschknoepfe, an einer Stelle statt an zweien.
 */
/**
 * Was eine Übernahme für den Betreiber bedeutet - und was er dafür tun muss.
 *
 * NÄMLICH NICHTS, UND GENAU DAS STAND NICHT DA (B-5, T-11-Durchlauf 10.10.2026).
 *
 * Der Satz darüber - "All consents given so far are therefore invalid" - ist
 * richtig und bleibt wörtlich stehen: Er hat rechtliches Gewicht, und er ist
 * in jedem Katalog so übersetzt. Nur beantwortet er die Frage nicht, die ein
 * Mensch danach hat. DT hat sie im Durchlauf gestellt:
 *
 *     "Welches Todo ergibt sich für den Nutzer daraus?"
 *
 * Die Antwort ist zweiteilig, und beide Teile fehlten:
 *
 *   1. ER MUSS NICHTS TUN. Das geschieht von selbst:
 *      dt_consent_save_configuration() hebt die Fassung, das Cookie des
 *      Besuchers trägt den Fingerabdruck der Konfiguration, auf die es sich
 *      bezog, und readState() in frontend/js/consent.js verwirft jeden
 *      Zustand, dessen Fingerabdruck nicht mehr passt (AK-20, AK-133). Der
 *      nächste Besucher wird gefragt, bis dahin lädt nichts.
 *
 *   2. ES TRIFFT ALLE BESUCHER, UND ZWAR BEI JEDER ÜBERNAHME. Wer fünf
 *      Dienste einzeln nacheinander übernimmt, setzt das Banner fünfmal
 *      zurück. Das ist der einzige Rat, der sich aus der Meldung ableiten
 *      lässt - und der einzige, der dem Betreiber etwas spart.
 *
 * ALS EIGENE FUNKTION UND EIGENE ZEICHENKETTE, nicht als Anhängsel an den
 * bestehenden Satz: Dessen msgid ist in allen Katalogen übersetzt. Sie zu
 * verlängern hieße, eine geprüfte juristische Aussage neu übersetzen zu
 * lassen, um einen Bedienhinweis unterzubringen.
 */
function dt_consent_render_invalidation_hint() {
	?>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'Visitors are asked again the next time they come - you do not have to do anything for that.', 'dt-pm-consent' ); ?>
		<?php esc_html_e( 'Adopt several services in one go: every adoption resets the banner for all visitors.', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

function dt_consent_render_cleanup_block() {
	?>
	<p class="description" style="max-width:52em">
		<?php
		/*
		 * WOZU MAN DAS BRAUCHT - und das war die Lücke (B-6, derselbe
		 * Durchlauf). Der Block hatte zwei Knöpfe und einen einzigen Satz,
		 * und der sagte nur, was NICHT passiert.
		 *
		 * Der fehlende Satz ist nicht "was wird gelöscht", sondern "wann will
		 * man das". Gemessen: Ein Inventareintrag verfällt nie von selbst -
		 * es gibt keine Alterung, keine Höchstzahl, kein Vergessen. Wer eine
		 * Erweiterung deinstalliert, deren Skripte aber schon erfasst wurden,
		 * behält sie für immer als offene Punkte in der Analyse stehen. Der
		 * Aufräumknopf ist der einzige Weg zurück.
		 */
		esc_html_e( 'Use this when your website has changed - an extension removed, an embed taken out. Findings never expire by themselves. After deleting, recording starts afresh on your next visit.', 'dt-pm-consent' );
		?>
	</p>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'Both only delete the findings, never the services you have entered.', 'dt-pm-consent' ); ?>
	</p>
	<?php
	/*
	 * ZWEI KNOEPFE, ZWEI VERSCHIEDENE SAMMLUNGEN - und die Beschriftungen
	 * allein sagen das nicht. "Collector findings" ist aus sich heraus nicht
	 * zu unterscheiden von "recorded scripts"; was dahintersteckt, sind zwei
	 * getrennte Optionen (dt_consent_collection und dt_consent_inventory).
	 *
	 * Die Beschriftungen selbst bleiben unveraendert: Sie stehen so in allen
	 * Katalogen, und ein Knopfname ist das, woran man sich erinnert. Was
	 * fehlte, ist die Zeile darunter.
	 */
	?>
	<ul class="description" style="max-width:52em;list-style:disc;margin-left:1.5em">
		<li><?php esc_html_e( 'Collector findings: the cookies and foreign addresses found while visiting your website.', 'dt-pm-consent' ); ?></li>
		<li><?php esc_html_e( 'Recorded scripts: the scripts your website registered, the list the analysis above is built from.', 'dt-pm-consent' ); ?></li>
	</ul>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
		<input type="hidden" name="action" value="dt_consent_clear_collection" />
		<?php wp_nonce_field( 'dt_consent_clear_collection' ); ?>
		<?php submit_button( __( 'Delete collector findings', 'dt-pm-consent' ), 'secondary', 'submit', false ); ?>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:.5em">
		<input type="hidden" name="action" value="dt_consent_clear_inventory" />
		<?php wp_nonce_field( 'dt_consent_clear_inventory' ); ?>
		<?php submit_button( __( 'Delete recorded scripts', 'dt-pm-consent' ), 'secondary', 'submit', false ); ?>
	</form>
	<?php
}

/**
 * Die Herkunftssuche: Ergebnis zuerst, Rechenschaft danach.
 *
 * WARUM DIESE REIHENFOLGE
 *
 * Bis 0.12.1 stand hier ausschliesslich die Buchhaltung des Laufs -
 * "14.933 von 30.948 Dateien durchsucht", dazu eine Liste des
 * Uebersprungenen. Das ERGEBNIS war nirgends zu sehen: Die Fundorte wurden
 * nur in der Zuordnungstabelle der offenen Cookies angezeigt, und die gibt
 * es nicht, sobald alles zugeordnet ist.
 *
 * Der Block meldete damit, WIE VIEL er gelesen hat, und verschwieg, WAS er
 * gefunden hat - bei einem vollstaendig erfolgreichen Lauf sogar mit dem
 * Satz "endete frueher, weil zu jedem Namen ein Fundort feststand".
 *
 * Deshalb gilt hier ab jetzt: Die Tabelle beantwortet die Frage aus der
 * Ueberschrift. Zahlen erscheinen im Sichtbaren NUR, wenn sie die Bedeutung
 * des Ergebnisses aendern - also wenn zu einem Namen kein Fundort steht,
 * denn nur dann entscheidet die Abdeckung, ob "nicht gefunden" etwas heisst
 * (Handbuch Regel 2.12). Alles Uebrige gehoert unter "Technische Angaben".
 */
function dt_consent_render_origin_scan( $origins ) {
	$state  = dt_consent_origin_scan_state();
	$laeuft = is_array( $state ) && empty( $state['fertig'] );
	$namen  = dt_consent_collected_cookie_names();
	?>
	<div class="dtc-status" id="dtc-herkunft">
		<p style="margin-top:0;margin-bottom:.5em">
			<strong><?php esc_html_e( 'Origin search: which extension does a cookie come from?', 'dt-pm-consent' ); ?></strong>
		</p>

		<?php
		/*
		 * Der leere Zustand gilt nur, wenn es NICHTS zu zeigen gibt: kein
		 * laufender Lauf, kein erfasstes Cookie UND kein gespeichertes
		 * Ergebnis. Wer seine Sammlung geleert hat, soll das Ergebnis der
		 * letzten Suche nicht dadurch verlieren.
		 */
		?>
		<?php if ( ! $laeuft && empty( $namen ) && empty( $origins['gesamt'] ) ) : ?>
			<p class="description" style="max-width:52em;margin-bottom:0">
				<?php esc_html_e( 'No cookie recorded yet. Visit your shop while the collector runs; then the search can look up where the names come from.', 'dt-pm-consent' ); ?>
			</p>
		</div>
			<?php
			return;
		endif;
		?>
		<?php if ( $laeuft ) : ?>
			<?php
			$gesamt  = (int) $state['inventar']['files'];
			$prozent = dt_consent_origin_scan_progress( $state );
			$einheit = isset( $state['units'][ $state['position'] ] ) ? $state['units'][ $state['position'] ]['label'] : '';
			?>
			<p style="margin-top:0">
				<strong>
					<?php
					printf(
						/* translators: 1: gefunden, 2: gesucht. */
						esc_html__( 'Location found for %1$d of %2$d cookies.', 'dt-pm-consent' ),
						(int) count( $state['origins'] ),
						(int) count( $state['names'] )
					);
					?>
				</strong>
				<span class="description">
					<?php
					printf(
						/* translators: %d: Prozent. */
						esc_html__( 'The search has reached %d %% of your files.', 'dt-pm-consent' ),
						(int) $prozent
					);
					?>
					<?php if ( '' !== $einheit ) : ?>
						<?php
						printf(
							/* translators: %s: Name der Erweiterung. */
							esc_html__( 'Last at: %s.', 'dt-pm-consent' ),
							esc_html( $einheit )
						);
						?>
					<?php endif; ?>
				</span>
			</p>
			<p class="description" style="max-width:52em">
				<?php esc_html_e( 'Each click searches for a few seconds. You can stop and continue later; nothing runs in the background.', 'dt-pm-consent' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
				<input type="hidden" name="action" value="dt_consent_scan_origins" />
				<?php wp_nonce_field( 'dt_consent_scan_origins' ); ?>
				<?php submit_button( __( 'Continue searching', 'dt-pm-consent' ), 'primary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:.5em">
				<input type="hidden" name="action" value="dt_consent_reset_origin_scan" />
				<?php wp_nonce_field( 'dt_consent_reset_origin_scan' ); ?>
				<?php submit_button( __( 'Discard search', 'dt-pm-consent' ), 'secondary', 'submit', false ); ?>
			</form>

			<?php
			/*
			 * Waehrend eines Laufs bewusst KEINE technischen Angaben: Das
			 * gespeicherte $origins stammt noch vom vorigen Lauf. Zahlen aus
			 * einem alten Lauf unter einem laufenden anzuzeigen waere die
			 * naheliegendste Art, hier eine falsche Auskunft zu geben.
			 */
			?>

		<?php else : ?>
			<?php
			$ergebnis = dt_consent_origin_result_rows( $origins, $namen );
			$fehlend  = array();

			foreach ( $ergebnis as $zeile ) {
				if ( $zeile['gesucht'] && ! $zeile['gefunden'] ) {
					$fehlend[] = $zeile['name'];
				}
			}
			?>

			<?php if ( ! empty( $ergebnis ) ) : ?>
				<table class="widefat striped" style="max-width:52em;margin-bottom:1em">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Cookie', 'dt-pm-consent' ); ?></th>
							<th><?php esc_html_e( 'Comes from', 'dt-pm-consent' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $ergebnis as $zeile ) : ?>
							<tr>
								<td><code><?php echo esc_html( $zeile['name'] ); ?></code></td>
								<td>
									<?php if ( $zeile['gefunden'] ) : ?>
										<?php echo esc_html( $zeile['label'] ); ?>
										<?php if ( $zeile['label'] !== $zeile['folder'] ) : ?>
											<span class="description">(<?php echo esc_html( $zeile['folder'] ); ?>)</span>
										<?php endif; ?>
									<?php elseif ( ! $zeile['gesucht'] ) : ?>
										<span class="description"><?php esc_html_e( 'not searched yet', 'dt-pm-consent' ); ?></span>
									<?php else : ?>
										<span class="description">
											<?php
											echo esc_html(
												empty( $origins['vollstaendig'] )
													? __( 'not found yet', 'dt-pm-consent' )
													: __( 'not found in any extension', 'dt-pm-consent' )
											);
											?>
										</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php
				/*
				 * Die Zahlen stehen NUR hier im Sichtbaren - und nur, weil sie
				 * hier die Bedeutung des Ergebnisses tragen: Ob "nicht
				 * gefunden" heisst "kommt nicht vor" oder "es wurde noch nicht
				 * ueberall nachgesehen", entscheidet allein die Abdeckung
				 * (Handbuch Regel 2.12).
				 */
				?>
				<?php if ( ! empty( $fehlend ) && ! empty( $origins['vollstaendig'] ) ) : ?>
					<p class="description" style="max-width:52em">
						<?php esc_html_e( 'For the cookies without a location, everywhere has been searched. They come from a script loaded later in the browser, or from outside your installation.', 'dt-pm-consent' ); ?>
					</p>
				<?php elseif ( ! empty( $fehlend ) ) : ?>
					<p class="description" style="max-width:52em">
						<?php
						printf(
							/* translators: 1: gelesen, 2: gesamt. */
							esc_html__( '"Not found yet" means exactly that here: the search has read only %1$s of %2$s files. A location may still turn up.', 'dt-pm-consent' ),
							esc_html( number_format_i18n( (int) $origins['scanned'] ) ),
							esc_html( number_format_i18n( (int) $origins['gesamt'] ) )
						);
						?>
					</p>
				<?php endif; ?>

			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dt_consent_scan_origins" />
				<input type="hidden" name="neu" value="1" />
				<?php wp_nonce_field( 'dt_consent_scan_origins' ); ?>
				<?php
				submit_button(
					empty( $ergebnis )
						? __( 'Search my extensions for the origin', 'dt-pm-consent' )
						: __( 'Search again', 'dt-pm-consent' ),
					'secondary',
					'submit',
					false
				);
				?>
				<span class="description" style="margin-left:1em">
					<?php if ( empty( $ergebnis ) ) : ?>
						<?php esc_html_e( 'Searches your plugins and themes for the recorded cookie names, in stages, only while you start it.', 'dt-pm-consent' ); ?>
					<?php elseif ( ! empty( $origins['geprueft_am'] ) ) : ?>
						<?php
						printf(
							/* translators: %s: Datum. */
							esc_html__( 'Searched on %s.', 'dt-pm-consent' ),
							esc_html( date_i18n( get_option( 'date_format', 'd.m.Y' ), (int) $origins['geprueft_am'] ) )
						);
						?>
					<?php endif; ?>
				</span>
			</form>

			<?php dt_consent_render_technical_details( dt_consent_origin_technical_lines( $origins ) ); ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Das gespeicherte Suchergebnis als Zeilen - ein Eintrag je gesuchtem Namen.
 *
 * Eigene Funktion, damit die Anzeige nichts eigenes zusammenrechnet: Was in
 * der Tabelle steht, stammt Zeile fuer Zeile aus dem, was der Lauf abgelegt
 * hat. Sortiert wird nach Namen, weil die Tabelle zum NACHSCHLAGEN da ist -
 * nicht zum Lesen von oben nach unten.
 */
function dt_consent_origin_result_rows( $origins, $namen = array() ) {
	$zeilen = array();

	$gefunden = isset( $origins['origins'] ) && is_array( $origins['origins'] ) ? $origins['origins'] : array();

	foreach ( $gefunden as $name => $treffer ) {
		$ordner = isset( $treffer['folder'] ) ? (string) $treffer['folder'] : '';
		$label  = isset( $treffer['label'] ) && '' !== $treffer['label'] ? (string) $treffer['label'] : $ordner;

		$zeilen[ (string) $name ] = array(
			'name'     => (string) $name,
			'gesucht'  => true,
			'gefunden' => true,
			'folder'   => $ordner,
			'label'    => $label,
			'file'     => isset( $treffer['file'] ) ? (string) $treffer['file'] : '',
		);
	}

	$ohne = isset( $origins['nicht_gefunden'] ) && is_array( $origins['nicht_gefunden'] ) ? $origins['nicht_gefunden'] : array();

	foreach ( $ohne as $name ) {
		if ( isset( $zeilen[ (string) $name ] ) ) {
			continue;
		}

		$zeilen[ (string) $name ] = array(
			'name'     => (string) $name,
			'gesucht'  => true,
			'gefunden' => false,
			'folder'   => '',
			'label'    => '',
			'file'     => '',
		);
	}

	/*
	 * Cookies, die seit dem Lauf dazugekommen sind, stehen ebenfalls in der
	 * Tabelle - mit dem Vermerk, dass zu ihnen noch gar nicht gesucht wurde.
	 *
	 * Sie wegzulassen waere die bequemere Loesung und die schlechtere: Wer
	 * einen Namen sucht und ihn nicht findet, liest daraus "kein Ergebnis" -
	 * und nicht "diese Zeile gibt es hier nicht". Eine Nachschlagetabelle muss
	 * alles enthalten, wonach nachgeschlagen wird.
	 */
	foreach ( $namen as $name ) {
		if ( isset( $zeilen[ (string) $name ] ) ) {
			continue;
		}

		$zeilen[ (string) $name ] = array(
			'name'     => (string) $name,
			'gesucht'  => false,
			'gefunden' => false,
			'folder'   => '',
			'label'    => '',
			'file'     => '',
		);
	}

	ksort( $zeilen, SORT_STRING );

	return array_values( $zeilen );
}

/**
 * Die Rechenschaft ueber den Lauf - was gelesen wurde und was nicht.
 *
 * Sie steht bewusst hinter einer Klappe: Fuer die Frage "woher stammt dieses
 * Cookie" ist keine dieser Zahlen noetig. Sie werden gebraucht, wenn jemand
 * dem Ergebnis nicht glaubt - und dann vollstaendig, mit Fundstelle.
 */
function dt_consent_origin_technical_lines( $origins ) {
	if ( empty( $origins['gesamt'] ) ) {
		return array();
	}

	$zeilen = array();

	$zeilen[ __( 'Files read', 'dt-pm-consent' ) ] = sprintf(
		/* translators: 1: gelesen, 2: gesamt. */
		__( '%1$s of %2$s', 'dt-pm-consent' ),
		number_format_i18n( (int) $origins['scanned'] ),
		number_format_i18n( (int) $origins['gesamt'] )
	);

	$zeilen[ __( 'Not read: folders', 'dt-pm-consent' ) ] = sprintf(
		/* translators: %s: Anzahl. */
		__( '%s files in node_modules, .git, language folders and the Composer autoloader - no delivered code is there', 'dt-pm-consent' ),
		number_format_i18n( (int) $origins['uebersprungen']['ordner'] )
	);

	$zeilen[ __( 'Not read: size', 'dt-pm-consent' ) ] = sprintf(
		/* translators: %s: Anzahl. */
		__( '%s files over 2 MB - bundled scripts that take longer to read than the rare hit is worth', 'dt-pm-consent' ),
		number_format_i18n( (int) $origins['uebersprungen']['zu_gross'] )
	);

	$zeilen[ __( 'Not read: file type', 'dt-pm-consent' ) ] = __( 'everything except PHP and JavaScript', 'dt-pm-consent' );

	$zeilen[ __( 'Not searched', 'dt-pm-consent' ) ] = sprintf(
		/* translators: %d: Zeichenzahl. */
		__( 'cookie names under %d characters - short names such as "_ga" hit bundled scripts by chance', 'dt-pm-consent' ),
		(int) DT_CONSENT_SCAN_MIN_NAME
	);

	foreach ( dt_consent_origin_result_rows( $origins ) as $zeile ) {
		if ( ! $zeile['gefunden'] || '' === $zeile['file'] ) {
			continue;
		}

		$zeilen[ sprintf( /* translators: %s: Cookiename. */ __( 'Location %s', 'dt-pm-consent' ), $zeile['name'] ) ] = $zeile['folder'] . '/' . $zeile['file'];
	}

	return $zeilen;
}

/**
 * Die Zuordnungstabelle - der eigentliche Assistent für Cookies.
 *
 * Ein erkanntes Cookie kommt mit ausgewähltem Vorschlag und allen
 * Pflichtangaben; ein unbekanntes lässt sich einem bestehenden Dienst
 * anhängen oder unter eigenem Namen anlegen. Geraten wird auch hier nichts:
 * Wo die Datenbank nichts weiß, bleiben die Felder leer und der Betreiber
 * füllt sie.
 */
function dt_consent_render_cookie_assignment_table( $rows ) {
	$services   = dt_consent_get_services();
	$categories = dt_consent_get_categories();
	$groups     = dt_consent_group_cookies( $rows );
	$origins    = dt_consent_cookie_origins();
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'What was found', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Found on', 'dt-pm-consent' ); ?></th>
				<th style="width:40%"><?php esc_html_e( 'Belongs to', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php
		foreach ( $groups as $group ) :
			$key       = $group['key'];
			$signature = $group['signature'];
			$origin    = dt_consent_origin_for_group( $group['cookies'], $origins['origins'] );
			?>
			<tr>
				<td>
					<?php if ( count( $group['cookies'] ) > 1 ) : ?>
						<strong>
							<?php
							printf(
								/* translators: %d: Anzahl. */
								esc_html( _n( '%d cookie', '%d cookies that belong together', count( $group['cookies'] ), 'dt-pm-consent' ) ),
								(int) count( $group['cookies'] )
							);
							?>
						</strong><br />
					<?php endif; ?>

					<?php foreach ( $group['cookies'] as $cookie ) : ?>
						<code><?php echo esc_html( $cookie ); ?></code><br />
					<?php endforeach; ?>

					<?php if ( null !== $origin ) : ?>
						<p class="description" style="margin-bottom:0">
							<?php
							printf(
								/* translators: %s: Name der Erweiterung. */
								esc_html__( 'Found in the code of: %s', 'dt-pm-consent' ),
								'<strong>' . esc_html( $origin['label'] ) . '</strong>'
							);
							?>
						</p>
					<?php endif; ?>
				</td>

				<td><?php echo esc_html( implode( ', ', $group['pages'] ) ); ?></td>

				<td>
					<?php if ( null !== $signature ) : ?>
						<p class="description" style="margin-top:0">
							<strong><?php echo esc_html( $signature['name'] ); ?></strong> &mdash;
							<?php echo esc_html( $signature['purpose'] ); ?><br />
							<?php if ( ! empty( $signature['data_transfer'] ) ) : ?>
								<?php echo esc_html( $signature['data_transfer'] ); ?><br />
							<?php endif; ?>
							<?php
							printf(
								/* translators: %s: Speicherdauer. */
								esc_html__( 'Storage period: %s', 'dt-pm-consent' ),
								esc_html( $signature['duration'] )
							);
							?>
						</p>
					<?php endif; ?>

					<select name="assign[<?php echo esc_attr( $key ); ?>][target]">
						<option value=""><?php esc_html_e( '- please choose -', 'dt-pm-consent' ); ?></option>

						<?php if ( null !== $signature ) : ?>
							<option value="signature:<?php echo esc_attr( $signature['id'] ); ?>" selected>
								<?php
								printf(
									/* translators: %s: Dienstname. */
									esc_html__( 'Create new: %s (recommended)', 'dt-pm-consent' ),
									esc_html( $signature['name'] )
								);
								?>
							</option>
						<?php endif; ?>

						<?php foreach ( $services as $service ) : ?>
							<?php if ( empty( $service['id'] ) || empty( $service['name'] ) ) { continue; } ?>
							<option value="service:<?php echo esc_attr( $service['id'] ); ?>">
								<?php
								printf(
									/* translators: %s: Dienstname. */
									esc_html__( 'Add to "%s"', 'dt-pm-consent' ),
									esc_html( $service['name'] )
								);
								?>
							</option>
						<?php endforeach; ?>

						<option value="new"><?php esc_html_e( 'New service with its own name', 'dt-pm-consent' ); ?></option>
					</select>

					<p>
						<label>
							<?php esc_html_e( 'Only for "New service": name in the banner', 'dt-pm-consent' ); ?><br />
							<input type="text" class="regular-text"
								name="assign[<?php echo esc_attr( $key ); ?>][name]"
								placeholder="<?php esc_attr_e( 'Without a name nothing is created', 'dt-pm-consent' ); ?>" />
						</label>
					</p>
					<p>
						<label>
							<?php esc_html_e( 'Category', 'dt-pm-consent' ); ?>
							<select name="assign[<?php echo esc_attr( $key ); ?>][category]">
								<option value=""><?php esc_html_e( '- please choose -', 'dt-pm-consent' ); ?></option>
								<?php foreach ( $categories as $category ) : ?>
									<option value="<?php echo esc_attr( $category['slug'] ); ?>">
										<?php echo esc_html( $category['label'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
					</p>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Erklaert die Kategorien dort, wo sie gewaehlt werden.
 *
 * Der gefaehrlichste Fehler an dieser Stelle ist "Notwendig": Wer das waehlt,
 * nimmt dem Besucher die Wahl - und wenn es nicht zutrifft, ist genau das der
 * Verstoss, den das Plugin verhindern soll. Diese Erklaerung steht deshalb
 * direkt neben dem Auswahlfeld und nicht in einer Hilfeseite.
 */
function dt_consent_render_category_help() {
	?>
	<div class="notice notice-info inline" style="max-width:52em">
		<p><strong><?php esc_html_e( 'Which category is the right one?', 'dt-pm-consent' ); ?></strong></p>
		<ul style="list-style:disc;margin-left:1.5em">
			<li>
				<strong><?php esc_html_e( 'Necessary', 'dt-pm-consent' ); ?></strong> &mdash;
				<?php esc_html_e( 'without it the shop does not work: cart, login, checkout. The visitor CANNOT reject it - when in doubt, choose another category.', 'dt-pm-consent' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Statistics', 'dt-pm-consent' ); ?></strong> &mdash;
				<?php esc_html_e( 'counts and evaluates how the site is used.', 'dt-pm-consent' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Marketing', 'dt-pm-consent' ); ?></strong> &mdash;
				<?php esc_html_e( 'serves advertising or the attribution of where a visitor came from.', 'dt-pm-consent' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'External media', 'dt-pm-consent' ); ?></strong> &mdash;
				<?php esc_html_e( 'embedded content from third parties such as videos or maps.', 'dt-pm-consent' ); ?>
			</li>
		</ul>
		<p>
			<?php esc_html_e( 'A shop needs very few. Anything for evaluation, advertising or recognition is not necessary - not even if your business depends on it.', 'dt-pm-consent' ); ?>
		</p>
	</div>
	<?php
}

function dt_consent_render_cookie_table( $rows ) {
	?>
	<table class="widefat striped" style="margin-bottom:1em">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Cookie', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Found on', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $row ) : ?>
			<tr>
				<td><code><?php echo esc_html( $row['name'] ); ?></code></td>
				<td><?php echo esc_html( implode( ', ', $row['pages'] ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function dt_consent_render_finding_table( $rows, $show_extra ) {
	?>
	<table class="widefat striped" style="margin-bottom:1em">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Server', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Found on', 'dt-pm-consent' ); ?></th>
				<?php if ( $show_extra ) : ?>
					<th><?php esc_html_e( 'Assignment', 'dt-pm-consent' ); ?></th>
				<?php endif; ?>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $row ) : ?>
			<tr>
				<td><code><?php echo esc_html( $row['host'] ); ?></code></td>
				<td><?php echo esc_html( implode( ', ', $row['pages'] ) ); ?></td>
				<?php if ( $show_extra ) : ?>
					<td>
						<?php if ( ! empty( $row['service'] ) ) : ?>
							<?php echo esc_html( $row['service'] ); ?>
						<?php elseif ( ! empty( $row['handles'] ) ) : ?>
							<code><?php echo esc_html( implode( ', ', $row['handles'] ) ); ?></code>
						<?php else : ?>
							&mdash;
						<?php endif; ?>
					</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Der Tab "Analyse".
 *
 * GLIEDERUNG NACH ZUSTAND, NICHT NACH SCHRITTEN
 *
 * Bis 0.10.1 hiess es hier "Schritt 1 / 2 / 3". Das war falsch beschriftet:
 * Schritt 3 (der Sammler) ist kein spaeterer Schritt, sondern die
 * Voraussetzung fuer die Haelfte der Funde - er stand mitten auf der Seite,
 * unter den Ergebnissen, die er selbst erzeugt.
 *
 * Jetzt gibt es drei Bloecke, und die Frage, die sie beantworten, ist immer
 * dieselbe: Was muss ich tun?
 *
 *   Zu entscheiden            - hier ist etwas zu tun, und zwar hier
 *   Kann das Plugin nicht     - hier ist etwas zu tun, aber woanders
 *     aufhalten
 *   Erledigt                  - nichts zu tun, eingeklappt
 *
 * Skript, fremder Server und Cookie stehen dabei NEBENEINANDER im selben
 * Block. Das ist die Sicht des Betreibers. Die technische Unterscheidung, ob
 * ein Fund aus der Skriptregistrierung oder aus dem Browser stammt, ist
 * unsere Sicht - sie interessiert ihn erst, wenn er nachsehen will.
 */
/**
 * Was Stildateien nachladen - und dass es nicht aufgehalten wird.
 *
 * DIESER BLOCK IST EIN EINGESTAENDNIS, KEIN ANGEBOT.
 *
 * Die Blockade haengt an sechs Filtern, und keiner sieht CSS-Inhalt. Ein
 * `@import` in einer Stildatei laedt deshalb weiter, auch wenn der Dienst als
 * blockiert gefuehrt wird. Gemessen am 07.09.2026 am Zwilling: vier von fuenf
 * CSS-Wegen gehen durch.
 *
 * Solange das so ist, sagt die Verwaltung an anderer Stelle etwas Unwahres.
 * Dieser Block sagt es richtig - und das ist der billigere Teil der Behebung,
 * aber nicht der kleinere: Ein Betreiber, der es weiss, kann handeln. Einer,
 * dem "wird blockiert" angezeigt wird, kann es nicht.
 *
 * ER STEHT BEI DEN ANALYSEN UND NICHT BEI DEN MAENGELN EINES DIENSTES: Der
 * Fund gehoert zu einer DATEI, nicht zu einem Dienst - dieselbe Stildatei kann
 * Schriften von einem Anbieter laden, den es in der Diensteliste gar nicht
 * gibt.
 *
 * @param array $funde Ergebnis von dt_consent_style_findings().
 */
function dt_consent_render_style_findings( $funde ) {
	// Nur empty(): dt_consent_style_findings() liefert immer ein Feld, und die
	// Reihenfolge "empty() erst, is_array() danach" war ohnehin verkehrt herum.
	if ( empty( $funde ) ) {
		return;
	}
	?>
	<h3><?php esc_html_e( 'Stylesheets that load from elsewhere', 'dt-pm-consent' ); ?></h3>

	<div class="notice notice-warning inline">
		<p style="max-width:52em">
			<?php esc_html_e( 'These style files fetch something from another company\'s server, and they do so whether or not the visitor agreed. The plugin cannot prevent it: it does not read what is inside a style file. The way out is to put the file on your own server.', 'dt-pm-consent' ); ?>
		</p>
		<p style="max-width:52em">
			<?php esc_html_e( 'What helps: serve the font or image yourself, or remove the reference in the theme - many themes have a setting for it.', 'dt-pm-consent' ); ?>
		</p>
	</div>

	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Stylesheet', 'dt-pm-consent' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Loads from', 'dt-pm-consent' ); ?></th>
				<th scope="col"><?php esc_html_e( 'How', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $funde as $fund ) : ?>
				<tr>
					<td><code><?php echo esc_html( (string) $fund['datei'] ); ?></code></td>
					<td><code><?php echo esc_html( (string) $fund['host'] ); ?></code></td>
					<td>
						<?php
						echo esc_html(
							'import' === $fund['weg']
								? __( 'loads another stylesheet (@import)', 'dt-pm-consent' )
								: __( 'loads a font or image (url())', 'dt-pm-consent' )
						);
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function dt_consent_render_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$rows       = dt_consent_setup_rows();
	$split      = dt_consent_split_rows( $rows );
	$findings   = dt_consent_collector_findings();

	// B-2: Was ausgelassen wurde, wird genannt - siehe
	// dt_consent_open_inventory_rows().
	$nur_angemeldet = dt_consent_admin_only_inventory_rows(
		dt_consent_build_inventory(
			(array) get_option( 'dt_consent_inventory', array() ),
			dt_consent_get_services(),
			dt_consent_own_host()
		)
	);

	$collection = get_option( 'dt_consent_collection', array() );
	$collection = is_array( $collection ) ? $collection : array();
	$cookies    = dt_consent_classify_cookies( $collection, dt_consent_get_services() );

	$offene_cookies = dt_consent_group_cookies( $cookies['undeclared'] );
	$offen          = count( $split['attention'] ) + count( $offene_cookies );

	$erledigt = count( $findings['covered'] ) + count( $cookies['declared'] ) + count( $split['rest'] );
	?>
		<h2><?php esc_html_e( 'Analysis', 'dt-pm-consent' ); ?></h2>

		<?php dt_consent_render_setup_notices(); ?>

		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'What your website actually loads and sets, in three states: to be decided here, to be fixed elsewhere, settled. Only what you confirm is adopted.', 'dt-pm-consent' ); ?>
		</p>

		<?php dt_consent_render_collector_status(); ?>
		<?php dt_consent_render_origin_scan( dt_consent_cookie_origins() ); ?>
		<?php dt_consent_render_style_findings( dt_consent_style_findings() ); ?>

		<h3>
			<?php
			printf(
				/* translators: %d: Anzahl offener Funde. */
				esc_html__( 'To be decided (%d)', 'dt-pm-consent' ),
				(int) $offen
			);
			?>
		</h3>

		<?php if ( 0 === $offen ) : ?>
			<div class="notice notice-success inline">
				<p>
					<?php esc_html_e( 'Nothing open. Visit the product page, cart and checkout as well - payment services often only turn up there.', 'dt-pm-consent' ); ?>
				</p>
				<?php
				/*
				 * B-3: HIER entsteht die falsche Sicherheit, also gehoert die
				 * Abdeckung hierher.
				 *
				 * Die Zahl stand bisher ausschliesslich oben in der
				 * Statuszeile des Sammlers, neben dem Ein-/Ausschalter - dort
				 * beantwortet sie "laeuft der Sammler", nicht "wie viel hat
				 * er gesehen". Wer diesen gruenen Kasten liest, schliesst
				 * daraus, seine Seite sei sauber; ob das etwas heisst,
				 * entscheidet allein die Abdeckung.
				 *
				 * Das ist dieselbe Regel, nach der die Herkunftssuche schon
				 * verfaehrt (Handbuch 2.12, siehe
				 * dt_consent_render_origin_scan()): Zahlen erscheinen dort,
				 * wo sie die Bedeutung des Ergebnisses aendern. Die Analyse
				 * tat es bisher nicht - zwei Bloecke derselben Seite,
				 * ungleich behandelt.
				 */
				dt_consent_render_abdeckung_satz();
				?>
			</div>
		<?php else : ?>
			<div class="notice notice-warning inline">
				<p style="max-width:52em">
					<?php esc_html_e( 'Every adoption changes the scope of the consent: consents so far become invalid and the banner appears again. Settle everything in one go.', 'dt-pm-consent' ); ?>
				</p>
			</div>

			<?php if ( ! empty( $split['attention'] ) ) : ?>
				<h4><?php esc_html_e( 'Scripts', 'dt-pm-consent' ); ?></h4>
				<p class="description" style="max-width:52em">
					<?php esc_html_e( 'From an external server, or a service we recognise - the cases in which data leaves your website or cookies are set.', 'dt-pm-consent' ); ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="dt_consent_adopt" />
					<?php wp_nonce_field( 'dt_consent_adopt' ); ?>
					<?php dt_consent_render_setup_table( $split['attention'] ); ?>
					<?php submit_button( __( 'Adopt selected', 'dt-pm-consent' ) ); ?>
				</form>
			<?php endif; ?>

			<?php if ( ! empty( $cookies['undeclared'] ) ) : ?>
				<h4><?php esc_html_e( 'Cookies', 'dt-pm-consent' ); ?></h4>
				<?php dt_consent_render_cookie_assignment_block( $cookies['undeclared'] ); ?>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( ! empty( $findings['addressable'] ) ) : ?>
			<p class="description" style="max-width:52em">
				<?php
				printf(
					// Platzhalter auch in der Einzahl - siehe die Begruendung
					// bei derselben Meldung in admin/settings-page.php.
					/* translators: %d: Anzahl der zugehoerigen Server. */
					esc_html( _n(
						'%d further external server belongs to a script in the list above and is settled with it.',
						'%d further external servers belong to scripts in the list above and are settled with them.',
						count( $findings['addressable'] ),
						'dt-pm-consent'
					) ),
					(int) count( $findings['addressable'] )
				);
				?>
			</p>
			<details class="dtc-technical">
				<summary><?php esc_html_e( 'Which servers those are', 'dt-pm-consent' ); ?></summary>
				<?php dt_consent_render_finding_table( $findings['addressable'], true ); ?>
			</details>
		<?php endif; ?>

		<h3>
			<?php
			printf(
				/* translators: %d: Anzahl. */
				esc_html__( 'The plugin cannot hold this back (%d)', 'dt-pm-consent' ),
				(int) count( $findings['unreachable'] )
			);
			?>
		</h3>

		<?php if ( empty( $findings['unreachable'] ) ) : ?>
			<p class="description">
				<?php esc_html_e( 'Nothing found that gets past DT-PM Consent.', 'dt-pm-consent' ); ?>
			</p>
		<?php else : ?>
			<?php dt_consent_render_unreachable_block( $findings['unreachable'] ); ?>
		<?php endif; ?>

		<?php dt_consent_render_nur_angemeldet_hinweis( $nur_angemeldet ); ?>

		<h3>
			<?php
			printf(
				/* translators: %d: Anzahl. */
				esc_html__( 'Settled (%d)', 'dt-pm-consent' ),
				(int) $erledigt
			);
			?>
		</h3>

		<?php if ( 0 === $erledigt ) : ?>
			<p class="description"><?php esc_html_e( 'Nothing yet.', 'dt-pm-consent' ); ?></p>
		<?php else : ?>
			<details>
				<summary style="cursor:pointer;padding:.5em 0">
					<?php esc_html_e( 'Show - there is nothing to do here', 'dt-pm-consent' ); ?>
				</summary>
				<?php dt_consent_render_done_block( $findings, $cookies, $split['rest'] ); ?>
			</details>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Clean up', 'dt-pm-consent' ); ?></h3>
		<?php dt_consent_render_cleanup_block(); ?>
	<?php
}

/**
 * Worauf dieses Ergebnis beruht — die Abdeckung (B-3).
 *
 * „Nichts offen" heißt nur dann etwas, wenn man weiß, wie viel angesehen
 * wurde. Begründung an der Aufrufstelle; die Regel dahinter ist dieselbe wie
 * bei der Herkunftssuche (Handbuch 2.12).
 *
 * DIE SEITEN WERDEN GENANNT, NICHT NUR GEZÄHLT. „2 Seiten" beruhigt;
 * „/ und /impressum" lässt den Betreiber selbst merken, dass Warenkorb und
 * Kasse fehlen. Bei vielen Seiten werden die ersten genannt und der Rest
 * gezählt — eine Liste, die über den Bildschirm läuft, liest niemand.
 *
 * @return void
 */
function dt_consent_render_abdeckung_satz() {
	$seiten = get_option( 'dt_consent_collection', array() );
	$seiten = is_array( $seiten ) ? array_keys( $seiten ) : array();
	$anzahl = count( $seiten );

	if ( 0 === $anzahl ) {
		?>
		<p class="description" style="max-width:52em;margin-bottom:0">
			<strong><?php esc_html_e( 'But nothing has been recorded yet.', 'dt-pm-consent' ); ?></strong>
			<?php esc_html_e( 'Switch the collector on and visit your website - until then this result says nothing at all.', 'dt-pm-consent' ); ?>
		</p>
		<?php
		return;
	}

	$zeigen = array_slice( $seiten, 0, 8 );
	$rest   = $anzahl - count( $zeigen );
	?>
	<p class="description" style="max-width:52em;margin-bottom:0">
		<?php
		printf(
			/* translators: %d: number of pages. */
			esc_html( _n(
				'This is based on %d page seen so far:',
				'This is based on %d pages seen so far:',
				$anzahl,
				'dt-pm-consent'
			) ),
			(int) $anzahl
		);
		?>
		<code><?php echo esc_html( implode( ', ', $zeigen ) ); ?></code><?php
		if ( $rest > 0 ) {
			printf(
				/* translators: %d: number of further pages. */
				esc_html( _n( ' and %d more', ' and %d more', $rest, 'dt-pm-consent' ) ),
				(int) $rest
			);
		}
		?>.
		<strong><?php esc_html_e( 'A page nobody has visited has not been examined.', 'dt-pm-consent' ); ?></strong>
	</p>
	<?php
}

/**
 * Was gar nicht erst zur Übernahme angeboten wurde, und warum (B-2).
 *
 * SIE VERSCHWINDEN NICHT STILL. Die Begründung, welche Kennungen das sind und
 * warum gerade diese, steht bei dt_consent_admin_only_handles().
 *
 * @param array<int, array<string, mixed>> $zeilen Ausgelassene Zeilen.
 * @return void
 */
function dt_consent_render_nur_angemeldet_hinweis( $zeilen ) {
	if ( empty( $zeilen ) ) {
		return;
	}

	$kennungen = array();

	foreach ( $zeilen as $zeile ) {
		$kennungen[] = isset( $zeile['handle'] ) ? (string) $zeile['handle'] : '';
	}

	$kennungen = array_filter( $kennungen );
	?>
	<p class="description" style="max-width:52em">
		<?php
		printf(
			/* translators: %d: number of scripts. */
			esc_html( _n(
				'%d recorded script is not offered here:',
				'%d recorded scripts are not offered here:',
				count( $kennungen ),
				'dt-pm-consent'
			) ),
			(int) count( $kennungen )
		);
		?>
		<code><?php echo esc_html( implode( ', ', $kennungen ) ); ?></code>.
		<?php esc_html_e( 'These run only while you are logged in. A visitor never gets them, so nothing is stored on a visitor\'s device and nobody has to be asked. They are on this list only because the scan runs while you are logged in too.', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

function dt_consent_render_setup_table( $rows ) {
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th style="width:2em">&nbsp;</th>
				<th><?php esc_html_e( 'Found', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Origin', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Suggestion', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $row ) : ?>
			<?php dt_consent_render_setup_row( $row ); ?>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Klartext für die Herkunftseinstufung.
 *
 * AK-55: Der Anwender liest "Fremder Server", nicht "external".
 */
/**
 * Was in der Fundliste als Erstes steht - in der Sprache des Betreibers.
 *
 * Bis 0.9.0 stand dort die Skript-Kennung als graues Kästchen: "wc-cart-
 * fragments", "storefront-fonts", "jquery-core". Für einen Shopbetreiber ohne
 * Entwicklerkenntnisse ist das keine Information, sondern eine Wand (AK-55).
 *
 * Die Reihenfolge der Fälle ist die Reihenfolge ihrer Aussagekraft: Ein
 * erkannter Dienst sagt am meisten, ein fremder Server am zweitmeisten, und
 * erst wenn beides nichts hergibt, wird auf die Herkunft im Dateisystem
 * zurückgegriffen.
 *
 * Die Kennung verschwindet nicht - sie steht unter "Technische Angaben".
 */
function dt_consent_readable_script_label( $row ) {
	if ( ! empty( $row['proposal']['known'] ) && '' !== $row['proposal']['name'] ) {
		return (string) $row['proposal']['name'];
	}

	$src  = isset( $row['src'] ) ? (string) $row['src'] : '';
	$host = dt_consent_normalize_host( (string) wp_parse_url( $src, PHP_URL_HOST ) );

	if ( isset( $row['origin'] ) && 'external' === $row['origin'] && '' !== $host ) {
		/* translators: %s: Hostname. */
		return sprintf( __( 'Loaded by %s', 'dt-pm-consent' ), $host );
	}

	$folder = dt_consent_extension_folder_from_url( $src, 'plugins' );

	if ( '' !== $folder ) {
		/* translators: %s: Name der Erweiterung. */
		return sprintf( __( 'From the plugin %s', 'dt-pm-consent' ), dt_consent_readable_extension_name( $folder ) );
	}

	$folder = dt_consent_extension_folder_from_url( $src, 'themes' );

	if ( '' !== $folder ) {
		/* translators: %s: Name des Designs. */
		return sprintf( __( 'From your theme %s', 'dt-pm-consent' ), $folder );
	}

	if ( '' !== $src && ( false !== strpos( $src, '/wp-includes/' ) || false !== strpos( $src, '/wp-admin/' ) ) ) {
		return __( 'From WordPress itself', 'dt-pm-consent' );
	}

	// Letzter Ausweg. Die Kennung bleibt sichtbar, aber unter "Technische
	// Angaben" - hier steht ehrlich, dass wir es nicht einordnen können.
	return __( 'Cannot be placed', 'dt-pm-consent' );
}

/**
 * Der Ordnername einer Erweiterung aus einer Skript-Adresse.
 *
 * Bewusst über wp-content/<art>/<ordner>/ und nicht über einen freien
 * Suchbegriff: Ein Pfad wie "/uploads/plugins-backup/x.js" darf nicht als
 * Plugin durchgehen.
 */
function dt_consent_extension_folder_from_url( $src, $kind ) {
	$src   = (string) $src;
	$needle = '/wp-content/' . $kind . '/';
	$at    = strpos( $src, $needle );

	if ( false === $at ) {
		return '';
	}

	$rest  = substr( $src, $at + strlen( $needle ) );
	$parts = explode( '/', $rest );

	// Ohne isset(): explode() liefert immer mindestens ein Element, auch bei
	// leerer Zeichenkette. Die Abfrage war nie falsch, aber sie war nie wahr
	// - und eine Bedingung, die immer zutrifft, tarnt sich als Absicherung.
	return trim( $parts[0] );
}

/**
 * Die Fundstelle einer Kennung: auf welchen Seiten sie gesehen wurde.
 *
 * **DIESE FUNKTION IST DIE EINZIGE STELLE, DIE DIESE ANGABE FORMULIERT.**
 *
 * Sie steht deshalb hier und nicht zweimal in den Vorlagen: Der erste Schritt
 * zeigt die Fundstelle, der zweite entscheidet mit ihr, und beide müssen
 * DASSELBE sagen. Zwei Formulierungen wären zwei Zusagen.
 *
 * DIE FORMULIERUNG IST DER EIGENTLICHE INHALT DIESER FUNKTION
 *
 * Sie sagt "gesehen auf" und niemals "lädt nur auf". Der Unterschied ist
 * nicht Stil, sondern Wahrheitsgehalt: Die Liste entsteht aus den Seiten, die
 * jemand aufgerufen hat, und ist bei DT_CONSENT_INVENTORY_PAGES abgeschnitten.
 * Wer sie als Vollständigkeitszusage liest, stuft einen Dienst als
 * "Kasse, also unbedenklich" ein, den er nur nicht anderswo gesehen hat - und
 * das ist genau die Art Irrtum, gegen die dieses Plugin gebaut ist.
 *
 * Ein Testfall haelt die Formulierung fest, in beiden Sprachen.
 *
 * UND WO ES NICHTS ZU SAGEN GIBT, SAGT SIE DAS. Eine Liste aus lauter "/"
 * sieht aus wie eine Messung und ist eine Aussage ueber die Adressform des
 * Shops - siehe dt_consent_pages_indistinguishable().
 *
 * @param array $row Fundzeile mit dem Feld pages.
 */
function dt_consent_render_fundstelle( $row ) {
	$pages = isset( $row['pages'] ) && is_array( $row['pages'] ) ? $row['pages'] : array();

	if ( array() === $pages ) {
		return;
	}

	if ( dt_consent_pages_indistinguishable( $pages ) ) {
		dt_consent_render_fundstelle_ohne_adressen();

		return;
	}
	?>
	<p class="description dtc-fundstelle">
		<?php
		printf(
			/* translators: %s: Liste von Seitenpfaden. */
			esc_html__( 'Seen on: %s', 'dt-pm-consent' ),
			esc_html( implode( ', ', $pages ) )
		);
		?>
		<br />
		<?php esc_html_e( 'Where you have looked so far. Other pages can load it too.', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

/**
 * Sind die Seiten dieser Website überhaupt unterscheidbar?
 *
 * **DER BEFUND B-27, GEMESSEN AM 12.09.2026 AM ZWILLING.** Gespeichert wird
 * der Pfad ohne Parameter - im Fragezeichen-Teil stehen Suchbegriffe,
 * Bestellnummern und Kennungen. Steht WordPress auf der Voreinstellung
 * "einfach", tragen die Adressen keinen Seitennamen:
 *
 *     /            → pages: ["/"]
 *     /?page_id=2  → pages: ["/"]
 *
 * Dieselbe Website mit sprechenden Adressen, dieselben drei Aufrufe:
 *
 *     /, /impressum/, /sample-page/  → ["/", "/impressum", "/sample-page"]
 *
 * Eine Liste aus lauter "/" sieht aus wie eine Messung und ist keine. Sie
 * gehört deshalb nicht gezeigt, sondern benannt.
 *
 * DIE BEIDEN BEDINGUNGEN ZUSAMMEN, UND NICHT EINE DAVON ALLEIN. "Nur die
 * Startseite" ist bei sprechenden Adressen eine gültige, aussagekräftige
 * Antwort - ein Skript, das wirklich nur dort lädt. Erst die einfachen
 * Adressen machen daraus eine Aussage über die Adressform statt über das
 * Skript.
 *
 * @param array       $pages    Seitenliste einer Kennung.
 * @param string|null $struktur Adressform; null liest die Option.
 * @return bool
 */
function dt_consent_pages_indistinguishable( $pages, $struktur = null ) {
	if ( array( '/' ) !== $pages ) {
		return false;
	}

	if ( null === $struktur ) {
		$struktur = (string) get_option( 'permalink_structure', '' );
	}

	return '' === trim( (string) $struktur );
}

/**
 * Der Satz, der die fehlenden sprechenden Adressen benennt.
 *
 * ER EMPFIEHLT NICHTS. Die Adressform eines laufenden Shops zu ändern ist
 * kein Nebenschritt in einer Einrichtung - daran hängen Verweise, Lesezeichen
 * und die Auffindbarkeit. Hier steht deshalb, WAS ist und WAS DARAUS FOLGT,
 * und wo die Einstellung liegt. Die Entscheidung gehört dem Betreiber, und
 * nichts anderes in diesem Plugin hängt davon ab.
 *
 * EINE ZEILE, UND SIE STEHT AN JEDER ZEILE. Nicht einmal über der Tabelle:
 * Der Satz gehört an die Entscheidungsstelle, sonst ist er nicht da - das war
 * der Befund vom 11.09.2026 und er gilt hier genauso. Deshalb ist er kurz.
 */
function dt_consent_render_fundstelle_ohne_adressen() {
	?>
	<p class="description dtc-fundstelle dtc-fundstelle--keine-adressen">
		<strong><?php esc_html_e( 'Where it was seen cannot be stated:', 'dt-pm-consent' ); ?></strong>
		<?php esc_html_e( 'your addresses carry no page names, so every page of this site has the same path (Settings, Permalinks).', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

function dt_consent_origin_label( $origin ) {
	$labels = array(
		'external'  => __( 'External server', 'dt-pm-consent' ),
		'core'      => __( 'WordPress itself', 'dt-pm-consent' ),
		'theme'     => __( 'Your theme', 'dt-pm-consent' ),
		'plugin'    => __( 'A plugin on your website', 'dt-pm-consent' ),
		'no_source' => __( 'Without a file of its own', 'dt-pm-consent' ),
	);

	return isset( $labels[ $origin ] ) ? $labels[ $origin ] : __( 'Cannot be placed', 'dt-pm-consent' );
}

/**
 * Der Vorbehalt einer Vorlage - und was er fuer den Betreiber heisst.
 *
 * WARUM NUR HIER UND NICHT BEI JEDER UEBERNAHME (Befund vom 04.10.2026)
 *
 * Eine Vorlage traegt Anbieter, Zweck, Speicherdauer und Drittland. Diese
 * Angaben gehen bei der Uebernahme als WERTE in die Diensteliste und von
 * dort ins Banner - als Rechtstext, den ein Besucher liest. Bei den meisten
 * Eintraegen ist das richtig so: Sie beschreiben genau den Dienst, den sie
 * benennen.
 *
 * Bei einigen beschreiben sie ihn NICHT vollstaendig, und das weiss der
 * Katalog. Beim Tag Manager etwa gelten Anbieter, Zweck und Speicherdauer
 * fuer den CONTAINER - nicht fuer das, was er laedt. Genau solche Eintraege
 * tragen ein 'note'.
 *
 * DER HINWEIS HAENGT DESHALB AM 'note' UND NICHT AN DER UEBERNAHME.
 * Ein Satz, der bei jedem Dienst erscheint, wird nach dem dritten Mal nicht
 * mehr gelesen - und dann wird auch der ueberlesen, der zaehlt. Wer keinen
 * Vorbehalt hat, bekommt keinen Hinweis.
 *
 * @param string $note Der Vorbehalt aus dem Katalogeintrag.
 * @return void
 */
function dt_consent_render_vorlage_vorbehalt( $note ) {
	$note = trim( (string) $note );

	if ( '' === $note ) {
		return;
	}
	?>
	<p class="description dtc-vorlage-vorbehalt">
		<em><?php echo esc_html( $note ); ?></em><br />
		<strong>
			<?php
			esc_html_e(
				'Please check these details: after adoption they stand in your banner as your own statement.',
				'dt-pm-consent'
			);
			?>
		</strong>
	</p>
	<?php
}

function dt_consent_render_setup_row( $row ) {
	$proposal   = $row['proposal'];
	$known      = ! empty( $proposal['known'] );
	$categories = dt_consent_get_categories();
	$field      = 'dtc-adopt-' . md5( $row['handle'] );
	?>
	<tr>
		<td>
			<input type="checkbox" name="selected[]" value="<?php echo esc_attr( $row['handle'] ); ?>" id="<?php echo esc_attr( $field ); ?>" />
		</td>
		<td>
			<label for="<?php echo esc_attr( $field ); ?>">
				<strong><?php echo esc_html( dt_consent_readable_script_label( $row ) ); ?></strong>
			</label>
			<?php
			dt_consent_render_technical_details(
				array(
					__( 'Identifier', 'dt-pm-consent' ) => $row['handle'],
					__( 'Address', 'dt-pm-consent' ) => $row['src'],
				)
			);
			?>
		</td>
		<td>
			<?php echo esc_html( dt_consent_origin_label( $row['origin'] ) ); ?>
			<?php if ( DT_CONSENT_NECESSARY === $row['suggested_category'] ) : ?>
				<br /><span class="description"><?php esc_html_e( 'Probably technically necessary - please check.', 'dt-pm-consent' ); ?></span>
			<?php endif; ?>
		</td>
		<td>
			<?php if ( $known ) : ?>
				<strong><?php echo esc_html( $proposal['name'] ); ?></strong><br />
				<span class="description">
					<?php echo esc_html( $proposal['provider'] ); ?><br />
					<?php echo esc_html( $proposal['purpose'] ); ?><br />
					<?php if ( ! empty( $proposal['data_transfer'] ) ) : ?>
						<?php echo esc_html( $proposal['data_transfer'] ); ?><br />
					<?php endif; ?>
					<?php
					printf(
						/* translators: %s: Speicherdauer. */
						esc_html__( 'Storage period: %s', 'dt-pm-consent' ),
						esc_html( $proposal['duration'] )
					);
					?>
					<?php if ( dt_consent_is_keine_angabe( $proposal['third_country'] ) ) : ?>
						<br />
						<?php
						printf(
							/* translators: %s: Land. */
							esc_html__( 'Transfer to a third country: %s', 'dt-pm-consent' ),
							esc_html( dt_consent_keine_angabe_text() )
						);
						?>
					<?php elseif ( ! empty( $proposal['third_country'] ) ) : ?>
						<br />
						<?php
						printf(
							/* translators: %s: Land. */
							esc_html__( 'Transfer to a third country: %s', 'dt-pm-consent' ),
							esc_html( dt_consent_display_value( $proposal['third_country_name'] ) )
						);
						?>
					<?php endif; ?>
					<br />
					<?php
					printf(
						/* translators: 1: Belegquelle, 2: Datum der Prüfung. */
						esc_html__( 'Source: %1$s (checked on %2$s)', 'dt-pm-consent' ),
						esc_html( $proposal['source'] ),
						esc_html( $proposal['checked'] )
					);
					?>
				</span>
				<?php if ( '' !== $proposal['note'] ) : ?>
					<?php dt_consent_render_vorlage_vorbehalt( $proposal['note'] ); ?>
				<?php endif; ?>
			<?php else : ?>
				<strong><?php esc_html_e( 'Not recognised', 'dt-pm-consent' ); ?></strong>
				<p class="description">
					<?php esc_html_e( 'Not in our list. We do not guess - enter the name, and the details afterwards under "Services".', 'dt-pm-consent' ); ?>
				</p>
			<?php endif; ?>

			<p>
				<label>
					<?php esc_html_e( 'Name in the banner', 'dt-pm-consent' ); ?><br />
					<input type="text" class="regular-text"
						name="adopt[<?php echo esc_attr( $row['handle'] ); ?>][name]"
						value="<?php echo esc_attr( $proposal['name'] ); ?>"
						placeholder="<?php esc_attr_e( 'Without a name nothing is adopted', 'dt-pm-consent' ); ?>" />
				</label>
			</p>
			<?php
			/*
			 * DER HINWEIS DER VORLAGE STEHT AN DER ENTSCHEIDUNGSSTELLE - nicht
			 * nur oben in der Vorschlagsspalte.
			 *
			 * GEMESSEN AM LAUF VOM 11.09.2026: Die Vorlage fuer PayPal fuehrt
			 * die Kategorie ausdruecklich als offen und erklaert in ihrem
			 * note-Feld, woran man entscheidet - ob das Skript in der Kasse
			 * eines Kunden laedt, der das Verfahren gewaehlt hat, oder auf
			 * jeder Seite des Shops. Der Text steht oben in der Spalte, rund
			 * siebenhundert Zeichen vor dem Auswahlfeld, hinter Anbieter,
			 * Zweck, Speicherdauer, Drittland und Quelle.
			 *
			 * Er wurde nicht gelesen. Gewaehlt wurde "Notwendig" - die bequeme
			 * Antwort, und genau die, vor der der Text warnt.
			 *
			 * Ein Hinweis, der zwanzig Zeilen ueber der Entscheidung steht,
			 * ist nicht da. Deshalb hier noch einmal, in einem Satz, und nur
			 * wenn die Vorlage die Kategorie wirklich offen laesst.
			 */
			?>
			<?php if ( $known && '' === $proposal['category'] ) : ?>
				<p class="description dtc-kategorie-offen" style="max-width:44em">
					<strong><?php esc_html_e( 'No category is preselected here, on purpose.', 'dt-pm-consent' ); ?></strong><br />
					<?php esc_html_e( 'Whether this may run without consent depends on where its script loads: only in the checkout, or on every page. That is your decision.', 'dt-pm-consent' ); ?>
				</p>
			<?php endif; ?>

			<?php
			/*
			 * DIE FUNDSTELLE STEHT ZWISCHEN DER FRAGE UND DER ANTWORT.
			 *
			 * Der Satz darueber nennt die Frage, an der die Kategorie haengt:
			 * laedt das Skript in der Kasse eines Kunden, der das Verfahren
			 * gewaehlt hat, oder auf jeder Seite des Shops? Genau darauf
			 * antwortet diese Zeile - mit den Seiten, auf denen die Kennung
			 * gesehen wurde.
			 *
			 * Bis 0.33.2 gab es diese Antwort nicht: Das Inventar hielt je
			 * Skript nur Kennung und Adresse fest. Der Betreiber konnte die
			 * Frage lesen und sie nicht beantworten - und hat im Lauf vom
			 * 11.09.2026 "Notwendig" gewaehlt.
			 */
			?>
			<?php dt_consent_render_fundstelle( $row ); ?>

			<p>
				<label>
					<?php esc_html_e( 'Category', 'dt-pm-consent' ); ?>
					<select name="adopt[<?php echo esc_attr( $row['handle'] ); ?>][category]">
						<option value=""><?php esc_html_e( '- please choose -', 'dt-pm-consent' ); ?></option>
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category['slug'] ); ?>"
								<?php selected( $category['slug'], '' !== $proposal['category'] ? $proposal['category'] : $row['suggested_category'] ); ?>>
								<?php echo esc_html( $category['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
		</td>
	</tr>
	<?php
}

function dt_consent_render_setup_notices() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reine Anzeige nach Redirect, keine Zustandsänderung.
	if ( ! empty( $_GET['cleared'] ) ) {
		?>
		<div class="notice notice-success"><p><?php esc_html_e( 'The recording has been deleted.', 'dt-pm-consent' ); ?></p></div>
		<?php
	}

	/*
	 * Die Rueckmeldung zur Cookie-Zuordnung.
	 *
	 * Sie fehlte in der ersten Fassung vollstaendig: Der Handler leitete mit
	 * "assigned" zurueck, und diese Funktion las den Wert nirgends. Ein
	 * erfolgreicher Lauf sah damit genauso aus wie ein wirkungsloser - die
	 * Seite kam einfach unveraendert zurueck.
	 *
	 * Eine Aktion ohne Rueckmeldung ist keine Aktion, sondern ein Ratespiel.
	 */
	if ( isset( $_GET['assigned'] ) ) {
		$assigned = (int) $_GET['assigned'];
		$offen    = isset( $_GET['offen'] ) ? (int) $_GET['offen'] : 0;
		$ohnename = isset( $_GET['unnamed'] ) ? (int) $_GET['unnamed'] : 0;
		$ohnekat  = isset( $_GET['ohnekategorie'] ) ? (int) $_GET['ohnekategorie'] : 0;

		if ( $assigned > 0 ) {
			?>
			<div class="notice notice-success">
				<p>
					<?php
					printf(
						/* translators: %d: Anzahl. */
						esc_html( _n( '%d cookie assigned. It now appears in the banner.', '%d cookies assigned. They now appear in the banner.', $assigned, 'dt-pm-consent' ) ),
						(int) $assigned
					);
					?>
					<?php esc_html_e( 'All consents given so far are therefore invalid; the banner appears again.', 'dt-pm-consent' ); ?>
				</p>
			</div>
			<?php
		}

		if ( $ohnename > 0 ) {
			?>
			<div class="notice notice-warning">
				<p>
					<?php
					printf(
						/* translators: %d: Anzahl. */
						esc_html( _n( '%d cookie was not assigned: the name was missing for "New service".', '%d cookies were not assigned: the name was missing for "New service".', $ohnename, 'dt-pm-consent' ) ),
						(int) $ohnename
					);
					?>
				</p>
			</div>
			<?php
		}

		/*
		 * A-09: Ohne Kategorie wird nicht zugeordnet - und das muss dastehen.
		 * Bis 0.21.0 wurde der Dienst angelegt, blockierte nichts, und der
		 * Betreiber las "Sie stehen ab sofort im Banner".
		 */
		if ( $ohnekat > 0 ) {
			?>
			<div class="notice notice-warning">
				<p>
					<?php
					printf(
						/* translators: %d: Anzahl. */
						esc_html( _n( '%d cookie was NOT assigned: no category was selected.', '%d cookies were NOT assigned: no category was selected.', $ohnekat, 'dt-pm-consent' ) ),
						(int) $ohnekat
					);
					?>
					<?php esc_html_e( 'Without a category the banner has no switch for it: held back, and nobody can release it. The rows stay open.', 'dt-pm-consent' ); ?>
				</p>
			</div>
			<?php
		}

		if ( 0 === $assigned && 0 === $ohnename && 0 === $ohnekat ) {
			?>
			<div class="notice notice-warning">
				<p>
					<?php esc_html_e( 'Nothing was assigned. Choose a target in the "Belongs to" column and press "Assign selected" again.', 'dt-pm-consent' ); ?>
				</p>
			</div>
			<?php
		} elseif ( $offen > 0 ) {
			?>
			<div class="notice notice-info">
				<p>
					<?php
					printf(
						/* translators: %d: Anzahl. */
						esc_html( _n( '%d cookie is still open.', '%d cookies are still open.', $offen, 'dt-pm-consent' ) ),
						(int) $offen
					);
					?>
				</p>
			</div>
			<?php
		}
	}

	if ( ! isset( $_GET['adopted'] ) ) {
		return;
	}

	$adopted = (int) $_GET['adopted'];
	$unnamed = isset( $_GET['unnamed'] ) ? (int) $_GET['unnamed'] : 0;
	/*
	 * PHPCS LIEST DIE DATEI VON OBEN NACH UNTEN, NICHT DEM PROGRAMMFLUSS NACH.
	 *
	 * Hier stand bis 0.30.1 ein zweites phpcs:enable im vorzeitigen return
	 * darueber. Fuer den Menschen las sich das richtig - "hier endet die
	 * Ausnahme" -; fuer das Werkzeug endete sie damit an der TEXTSTELLE, und
	 * die drei Zeilen darunter waren wieder ungeschuetzt. Genau die drei
	 * Meldungen standen noch im Bericht.
	 *
	 * Ein Kommentar, der eine Ausnahme oeffnet oder schliesst, gehoert dorthin,
	 * wo er im Text wirken soll - nicht dorthin, wo der Programmfluss endet.
	 */
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( $adopted > 0 ) {
		?>
		<div class="notice notice-success">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl. */
					esc_html( _n( '%d service adopted. All consents given so far are therefore invalid.', '%d services adopted. All consents given so far are therefore invalid.', $adopted, 'dt-pm-consent' ) ),
					(int) $adopted
				);
				?>
			</p>
			<?php dt_consent_render_invalidation_hint(); ?>
		</div>
		<?php
	}

	$merged = isset( $_GET['merged'] ) ? (int) $_GET['merged'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reine Anzeige nach Redirect.

	if ( $merged > 0 ) {
		?>
		<div class="notice notice-info">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl. */
					esc_html( _n( '%d further identifier was assigned to a service that already exists, instead of creating it a second time.', '%d further identifiers were assigned to services that already exist, instead of creating them again.', $merged, 'dt-pm-consent' ) ),
					(int) $merged
				);
				?>
			</p>
		</div>
		<?php
	}

	$ohnekat = isset( $_GET['ohnekategorie'] ) ? (int) $_GET['ohnekategorie'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reine Anzeige nach Redirect.

	/*
	 * A-09: Ohne gueltige Kategorie wird nicht uebernommen, und die Zeile
	 * bleibt offen stehen. Bis 0.21.0 verschwand sie aus der
	 * Einrichtungshilfe, ohne dass irgendetwas blockiert wurde.
	 */
	if ( $ohnekat > 0 ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl. */
					esc_html( _n( '%d entry was NOT adopted: no category was selected.', '%d entries were NOT adopted: no category was selected.', $ohnekat, 'dt-pm-consent' ) ),
					(int) $ohnekat
				);
				?>
				<?php esc_html_e( 'For Google Tag Manager, reCAPTCHA and Cloudflare the category is deliberately left open - it depends on what you use them for. Choose it and adopt again.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
	}

	if ( $unnamed > 0 ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl. */
					esc_html( _n( '%d entry was not adopted because no name was entered.', '%d entries were not adopted because no name was entered.', $unnamed, 'dt-pm-consent' ) ),
					(int) $unnamed
				);
				?>
			</p>
		</div>
		<?php
	}

	$veraltet = isset( $_GET['veraltet'] ) ? (int) $_GET['veraltet'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reine Anzeige nach Redirect.

	/*
	 * Angekreuzt, aber beim Absenden nicht mehr im Inventar. Der Zaehler dazu
	 * entsteht in dt_consent_collect_adoptions(); dort steht auch, warum es
	 * ihn geben muss.
	 */
	if ( $veraltet > 0 ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl. */
					esc_html( _n( '%d ticked entry is no longer among the recorded scripts and was not adopted.', '%d ticked entries are no longer among the recorded scripts and were not adopted.', $veraltet, 'dt-pm-consent' ) ),
					(int) $veraltet
				);
				?>
				<?php esc_html_e( 'The recording has changed since this page was opened. Reload the page and adopt again.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
	}

	/*
	 * DER FALL, IN DEM NICHTS GESCHAH - und bis 1.0.10 auch nichts dastand.
	 *
	 * Vier Meldungen gab es, und jede hing an einer Zahl groesser als null.
	 * Waren alle null, lud die Seite neu, die Felder waren leer, und kein
	 * Satz sagte warum. Fuer den Bedienenden sah das aus, als habe das Plugin
	 * seine Eingaben verschluckt - so gemeldet im T-11-Durchlauf am
	 * 10.10.2026 (BEFUND-t11-uebernahme-meldet-nichts-2026-10-10.md).
	 *
	 * Der haeufige Grund ist einer: Name und Kategorie sind ausgefuellt, aber
	 * das Kaestchen in der ersten Spalte ist nicht angekreuzt. Das Namensfeld
	 * ist bei erkannten Diensten VORBELEGT - eine ausgefuellte Zeile ist
	 * deshalb noch keine Entscheidung, und genau dafuer gibt es das
	 * Kaestchen. Wer das nicht weiss, sieht eine fertig ausgefuellte Zeile
	 * und haelt sie fuer bestaetigt.
	 *
	 * Deshalb nennt der Satz nicht nur den Zustand, sondern den naechsten
	 * Griff.
	 */
	if ( 0 === $adopted && 0 === $merged && 0 === $ohnekat && 0 === $unnamed && 0 === $veraltet ) {
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Nothing was adopted.', 'dt-pm-consent' ); ?></strong>
				<?php esc_html_e( 'No entry was ticked. Tick the box in the first column - filling in the name is not enough.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
	}
}
