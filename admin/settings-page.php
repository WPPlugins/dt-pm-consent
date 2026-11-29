<?php
/**
 * Einstellungsseite: Dienste, Texte und das Nachweisarchiv.
 *
 * Der Aufbau folgt den Konventionen des Schwesterprojekts
 * ki-produktberater-plugin: funktionale PHP ohne Klassen, Präfix
 * dt_consent_, ein Menüpunkt mit Tab-Panels statt mehrerer Unterseiten.
 *
 * Was diese Oberfläche BEWUSST NICHT kann, ist genauso wichtig wie das, was
 * sie kann - siehe dt_consent_locked_texts() in includes/registry.php: Die
 * Beschriftungen von "Alle akzeptieren" und "Alle ablehnen" sind hier nicht
 * editierbar, und es gibt keinen Schalter, der die Ablehnung entfernt. Das
 * ist die technische Umsetzung von AK-17. Ein Consent-Plugin, mit dem sich
 * ein rechtswidriges Banner bauen lässt, verlagert das Problem nur auf den
 * Anwender.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'dt_consent_register_menu' );
add_action( 'admin_post_dt_consent_save', 'dt_consent_handle_save' );
add_action( 'admin_post_dt_consent_merge_duplicates', 'dt_consent_handle_merge_duplicates' );
add_action( 'admin_post_dt_consent_legal_page', 'dt_consent_handle_legal_page' );
add_action( 'admin_enqueue_scripts', 'dt_consent_enqueue_admin_assets' );

function dt_consent_register_menu() {
	add_menu_page(
		'DT-PM Consent',
		'DT-PM Consent',
		'manage_options',
		'dt-consent',
		'dt_consent_render_settings_page',
		'dashicons-shield-alt',
		58
	);
}

function dt_consent_is_own_screen() {
	$screen = get_current_screen();

	return $screen && false !== strpos( $screen->id, 'dt-consent' );
}

function dt_consent_enqueue_admin_assets() {
	if ( ! dt_consent_is_own_screen() ) {
		return;
	}

	wp_enqueue_style(
		'dt-consent-admin',
		DT_CONSENT_PLUGIN_URL . 'admin/css/dt-consent-admin.css',
		array(),
		DT_CONSENT_VERSION
	);

	wp_enqueue_script(
		'dt-consent-admin',
		DT_CONSENT_PLUGIN_URL . 'admin/js/settings.js',
		array(),
		DT_CONSENT_VERSION,
		true
	);
}

/**
 * Nimmt das Formular entgegen.
 *
 * Drei Prüfungen, bevor irgendetwas geschrieben wird: Capability, Nonce und
 * die Struktur der Eingabe. Die Reihenfolge ist Absicht - wer die Capability
 * nicht hat, soll nicht einmal erfahren, ob der Nonce gültig war.
 */
function dt_consent_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_save' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Positivliste in dt_consent_submitted_sections().
	$sections = dt_consent_submitted_sections( wp_unslash( $_POST ) );

	$services = dt_consent_collect_service_section( $sections );
	$texts    = dt_consent_collect_text_section( $sections );

	if ( in_array( 'lifetime', $sections, true ) ) {
		$lifetime = isset( $_POST['cookie_lifetime_days'] ) ? (int) $_POST['cookie_lifetime_days'] : 365;
		update_option( 'dt_consent_cookie_lifetime_days', max( 1, $lifetime ) );
	}

	/*
	 * Die Cookie-Domain (AK-130, AK-131). Eine Domain, auf die der eigene Host
	 * nicht endet, wird NICHT gespeichert - der Browser lehnte sie ohnehin ab,
	 * und dann stünde im Backend eine Einstellung, die stillschweigend nichts
	 * tut. Der Betreiber hielte die Einwilligung für geteilt, obwohl sie es
	 * nicht ist.
	 */
	$domain_fehler    = false;
	$domain_geaendert = false;

	if ( in_array( 'cookiedomain', $sections, true ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce oben geprüft.
		$geteilt = ! empty( $_POST['cookie_domain_enabled'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce oben geprüft.
		$eingabe = isset( $_POST['cookie_domain'] ) ? sanitize_text_field( wp_unslash( $_POST['cookie_domain'] ) ) : '';

		// dt_consent_set_cookie_domain() statt update_option(): Sie erhöht
		// den Einstellungsstand mit, wenn sich der Wert ändert (AK-186).
		// Ohne das würde ein zurückgenommenes Umschalten einen alten,
		// bereits widerrufenen Zustand wieder gültig machen (Befund B-1).
		if ( ! $geteilt ) {
			$domain_geaendert = dt_consent_set_cookie_domain( '' );
		} else {
			$geprueft = dt_consent_sanitize_cookie_domain( $eingabe, dt_consent_current_host() );

			if ( null === $geprueft || '' === $geprueft ) {
				$domain_fehler = true;
			} else {
				$domain_geaendert = dt_consent_set_cookie_domain( $geprueft );
			}
		}
	}

	$invalidated = dt_consent_save_configuration(
		dt_consent_get_categories(),
		$services,
		$texts,
		'settings_page'
	);

	/*
	 * D-04 (Pruflauf 8): Der Geltungsbereich entwertet die Einwilligungen
	 * genauso wie eine Dienstaenderung - er steckt ueber den Einstellungsstand
	 * im Fingerabdruck. Bis 0.21.0 ging er hier nicht ein, und die Seite
	 * meldete danach woertlich "bestehende Einwilligungen bleiben gueltig",
	 * waehrend das Banner bei jedem Besucher erneut erschien.
	 *
	 * Und er bekommt einen eigenen Archiveintrag: Das Nachweisarchiv soll
	 * erklaeren koennen, warum an einem bestimmten Tag alle Banner neu
	 * erschienen sind (DSK OH DD Rz. 85). Ein Vorgang, der saemtliche
	 * Einwilligungen entwertet und keine Spur hinterlaesst, ist genau die
	 * Luecke, die das Archiv schliessen soll.
	 */
	// Reihenfolge beachten: Der Aufruf muss VOR dem || stehen, sonst wird er
	// bei bereits wahrem $invalidated uebersprungen und der Archiveintrag
	// entfaellt.
	$invalidated = dt_consent_record_scope_change( $domain_geaendert ) || $invalidated;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce oben geprüft; hier nur das Rücksprungziel.
	$tab = dt_consent_resolve_tab( isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '' );

	/*
	 * ZURUECK, WO DAS FORMULAR HERKAM (0.33.0).
	 *
	 * Bis hierher ist alles gelaufen wie immer - dieselbe Pruefung, dasselbe
	 * Speichern, derselbe Archiveintrag. Nur das Ziel des Ruecksprungs haengt
	 * jetzt davon ab, ob das Formular auf dem Reiter stand oder im gefuehrten
	 * Ablauf. Mehr ist der Ablauf nicht: eine Reihenfolge um diesen Handler
	 * herum, kein zweiter Speicherweg.
	 */
	wp_safe_redirect(
		dt_consent_form_return_url(
			$tab,
			array(
				'saved'         => '1',
				'invalidated'   => $invalidated ? '1' : '0',
				'domain_fehler' => $domain_fehler ? '1' : '0',
			)
		)
	);

	exit;
}

/**
 * Legt eine rechtliche Seite an und verknüpft sie - als ENTWURF.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * DER BEFUND, DEN ER BEHEBT (B-20, Vorlauf vom 11.09.2026)
 *
 * Der dritte Schritt verlangt Datenschutz- und Impressumsverweis. Auf einem
 * frischen WordPress mit WooCommerce gibt es dafür:
 *
 *     Datenschutzerklärung   als Entwurf, nicht veröffentlicht
 *     Impressum              gar nicht - WordPress kennt den Begriff nicht
 *
 * Der Ablauf sagte, dass die Verweise fehlen, und bot keinen Weg, sie
 * herzustellen. Der Betreiber musste den Ablauf verlassen, zwei Seiten
 * anlegen und zurückkommen - nach dem Maßstab des Abnahmebogens ein
 * Ausweichen und damit ein Mangel des Ablaufs. Es war zugleich die größte
 * Zeitposition des ganzen Laufs.
 *
 * ALS ENTWURF UND NICHT VERÖFFENTLICHT, UND DAS IST DER GANZE PUNKT.
 *
 * Dieses Plugin legt die Seite an und trägt die Adresse ein - die mechanische
 * Hälfte. Den Text schreibt der Betreiber, und niemand sonst kann das: Eine
 * leere, veröffentlichte Datenschutzerklärung ist schlimmer als eine
 * fehlende, weil sie aussieht wie eine erfüllte Pflicht.
 *
 * Solange sie Entwurf ist, gilt der Verweis als NICHT erledigt
 * (dt_consent_legal_page_state), und der vierte Schritt sagt es weiter. Der
 * Ablauf nimmt dem Betreiber also die Arbeit ab, die keine Entscheidung ist,
 * und lügt ihm die andere nicht weg.
 *
 * ES IST KEIN ZWEITER SPEICHERWEG. Der Handler steht hier und nicht in
 * admin/guided-setup.php, und er speichert über dasselbe
 * dt_consent_save_configuration() wie jedes andere Formular. Der Ablauf
 * rendert nur den Knopf.
 *
 * EU-8: In den Fingerabdruck geht von den Texten allein 'body' ein. Das
 * Eintragen einer Adresse entwertet deshalb keine Einwilligung - gemessen am
 * 11.09.2026 auf der Abnahme-Instanz: Fingerabdruck 5c29dbcfc79aa458 vor und
 * nach dem Anlegen beider Seiten, Einstellungsstand unverändert 1.
 *
 * UND DAMIT ENTSTEHT AUCH KEIN ARCHIVEINTRAG. dt_consent_save_configuration()
 * schreibt einen nur, wenn sich der Hash bewegt hat - hier bewegt er sich
 * nicht, und das ist richtig so: Ein Eintrag im Nachweisarchiv behauptet eine
 * Änderung am Einwilligungsumfang, und die hat nicht stattgefunden. Der Anlass
 * 'legal_page_linked' wird trotzdem mitgegeben, weil jeder Aufruf dieses
 * Speicherwegs einen benannten Anlass trägt; er käme zum Tragen, sobald
 * derselbe Vorgang eines Tages auch etwas Hashrelevantes änderte.
 */
function dt_consent_handle_legal_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_legal_page' );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce eine Zeile darueber geprueft.
	$welche = isset( $_POST['welche'] ) ? sanitize_key( wp_unslash( $_POST['welche'] ) ) : '';
	$seiten = dt_consent_legal_pages();

	// Positivliste: Ein erfundener Bezeichner legt keine Seite an.
	if ( ! isset( $seiten[ $welche ] ) ) {
		wp_safe_redirect( dt_consent_form_return_url( 'banner', array( 'legal_fehler' => '1' ) ) );

		exit;
	}

	$id = dt_consent_ensure_legal_page( $seiten[ $welche ] );

	if ( $id <= 0 ) {
		wp_safe_redirect( dt_consent_form_return_url( 'banner', array( 'legal_fehler' => '1' ) ) );

		exit;
	}

	$texts = dt_consent_stored_texts();

	$texts[ $seiten[ $welche ]['feld'] ] = (string) get_permalink( $id );

	dt_consent_save_configuration(
		dt_consent_get_categories(),
		dt_consent_get_services(),
		$texts,
		'legal_page_linked'
	);

	wp_safe_redirect( dt_consent_form_return_url( 'banner', array( 'legal_angelegt' => $welche ) ) );

	exit;
}

/**
 * Die Seite, auf die verwiesen werden soll - vorhanden oder neu.
 *
 * ZUERST SUCHEN, DANN ANLEGEN. WordPress führt die Datenschutzseite selbst
 * (Option wp_page_for_privacy_policy) und legt sie bei der Installation als
 * Entwurf an. Wer hier stumpf eine neue anlegte, hätte dem Betreiber eine
 * zweite Datenschutzerklärung in die Seitenliste gesetzt - und die erste
 * bliebe als Entwurf liegen, unter demselben Namen.
 *
 * @param array $seite Ein Eintrag aus dt_consent_legal_pages().
 * @return int Beitragskennung, oder 0.
 */
function dt_consent_ensure_legal_page( $seite ) {
	if ( ! empty( $seite['wp'] ) ) {
		$vorhanden = (int) get_option( $seite['wp'], 0 );

		if ( $vorhanden > 0 && get_post_status( $vorhanden ) ) {
			return $vorhanden;
		}
	}

	$id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_title'  => $seite['titel'],
			'post_status' => 'draft',
			'post_content' => '',
		),
		true
	);

	/*
	 * Nur is_wp_error(). Ein zusaetzliches "|| $id <= 0" stand hier und war
	 * toter Code - wp_insert_post() liefert entweder einen Fehler oder eine
	 * Kennung ab 1; die statische Pruefung hat es gemeldet. Eine Absicherung,
	 * die nie greifen kann, sieht aus wie Sorgfalt.
	 */
	if ( is_wp_error( $id ) ) {
		return 0;
	}

	$id = (int) $id;

	// Die Datenschutzseite auch dort eintragen, wo WordPress sie sucht -
	// sonst führen Plugin und Kern zwei verschiedene Seiten desselben Namens.
	if ( ! empty( $seite['wp'] ) ) {
		update_option( $seite['wp'], $id );
	}

	return $id;
}

/**
 * Die Dienste aus dem Formular - oder die gespeicherten, wenn das Formular
 * gar keine enthielt.
 *
 * **Der zweite Fall ist der wichtige.** Seit die Oberfläche in Tabs geteilt
 * ist, enthält das Banner-Formular keine Dienste. Ein Handler, der stumpf
 * schreibt, was er findet, hätte beim Speichern eines Bannertextes die
 * gesamte Dienste-Liste gelöscht - lautlos, und mit ihr die Grundlage des
 * Nachweisarchivs. Deshalb wird nur angefasst, was angemeldet wurde.
 */
function dt_consent_collect_service_section( $sections ) {
	if ( ! in_array( 'services', $sections, true ) ) {
		return dt_consent_get_services();
	}

	/*
	 * Die Nonce ist geprueft - eine Funktion weiter oben.
	 *
	 * dt_consent_handle_save() prueft erst manage_options, dann
	 * check_admin_referer( 'dt_consent_save' ), und ruft danach diese Funktion
	 * auf. PHPCS sieht immer nur eine Funktion und kann das nicht wissen.
	 *
	 * Bis 0.30.0 stand die Ausnahme eine Zeile zu hoch und wirkte deshalb
	 * nicht: Der Sniff meldet die Zeile, in der $_POST das ZWEITE Mal steht,
	 * nicht die erste. Ein disable/enable-Paar um die ganze Zuweisung ist
	 * dagegen unempfindlich gegen die Zeilenzaehlung.
	 */
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce in dt_consent_handle_save() geprueft.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Feldweise Bereinigung in dt_consent_sanitize_service().
	$raw_services = isset( $_POST['services'] ) && is_array( $_POST['services'] )
		? wp_unslash( $_POST['services'] )
		: array();
	// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput

	$services = array();

	/*
	 * B-35: WAS SICH NUR IN DEN ZEILENENDEN UNTERSCHEIDET, BLEIBT, WIE ES IST.
	 *
	 * Ein Browser schickt jedes Textfeld mit CRLF. Stand ein Text mit LF im
	 * Speicher (aus Uebernahme, Import, WP-CLI), war er nach einem Speichern
	 * ohne Aenderung ein anderer - neuer Fingerabdruck, jede Einwilligung
	 * entwertet. Im Browser gemessen: docker/messung-zeilenenden.sh.
	 *
	 * Nicht umgeschrieben wird der Speicher: Wer ihn auf LF vereinheitlichte,
	 * aenderte beim ersten Speichern nach dem Update jeden Text, den ein
	 * Browser schon mit CRLF abgelegt hat - derselbe Fehler, einmal fuer alle.
	 */
	$gespeichert = array();

	foreach ( dt_consent_get_services() as $alt ) {
		if ( is_array( $alt ) && isset( $alt['id'] ) && '' !== (string) $alt['id'] ) {
			$gespeichert[ (string) $alt['id'] ] = $alt;
		}
	}

	foreach ( $raw_services as $raw ) {
		// Bei manipuliertem Formular kann hier statt eines Datensatzes eine
		// Zeichenkette ankommen. Ohne diese Prüfung liefe die Bereinigung in
		// Warnungen und schriebe verstümmelte Werte.
		if ( ! is_array( $raw ) ) {
			continue;
		}

		$service = dt_consent_sanitize_service( $raw );

		// Zeilen ohne Namen sind leere Formularzeilen, keine Dienste.
		if ( '' === $service['name'] ) {
			continue;
		}

		if ( '' === $service['id'] ) {
			$service['id'] = sanitize_key( $service['name'] );
		}

		if ( isset( $gespeichert[ $service['id'] ] ) ) {
			$service = dt_consent_behalte_gleiche_texte( $service, $gespeichert[ $service['id'] ], dt_consent_mehrzeilige_dienstfelder() );
		}

		$services[] = $service;
	}

	return $services;
}

/**
 * Die Bannertexte aus dem Formular - oder die gespeicherten. Gegenstück zu
 * dt_consent_collect_service_section(), mit derselben Begründung.
 */
function dt_consent_collect_text_section( $sections ) {
	if ( ! in_array( 'texts', $sections, true ) ) {
		/*
		 * dt_consent_stored_texts() und NICHT dt_consent_get_texts() (EU-8).
		 *
		 * Hier heisst der Rueckgabewert "die Texte bleiben, wie sie sind" -
		 * und das ist der GESPEICHERTE Stand, nicht der mit den Vorgaben
		 * gemischte. Bis 0.31.1 stand hier get_texts(), und ein Speichern auf
		 * dem Dienste-Tab schrieb damit saemtliche Vorgabetexte als
		 * Betreiberwerte fest. Gemessen am 06.09.2026: aus 7 gespeicherten
		 * Texten wurden 12, ohne dass jemand ein Textfeld gesehen hatte.
		 */
		return dt_consent_stored_texts();
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce in dt_consent_handle_save() geprueft; siehe oben.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Feldweise Bereinigung direkt darunter.
	$raw_texts = isset( $_POST['texts'] ) && is_array( $_POST['texts'] )
		? wp_unslash( $_POST['texts'] )
		: array();
	// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput

	/*
	 * NUR WAS DAS FORMULAR AUCH ABGESCHICKT HAT.
	 *
	 * Bis 0.31.2 wurde jeder dieser Schluessel eingesammelt, fehlende mit
	 * einer leeren Zeichenkette. Fuer 'settings' gibt es aber gar kein Feld -
	 * die Beschriftung der Einstellungen-Schaltflaeche war nach jedem
	 * Speichern leer, ohne dass jemand sie angefasst haette. Aufgefallen ist
	 * das erst bei der Abnahme von EU-8: Nach einem folgenlosen Speichern
	 * standen drei gespeicherte Texte da statt der erwarteten zwei.
	 *
	 * isset() trennt dabei die beiden Faelle, auf die es ankommt: "das Feld
	 * gibt es im Formular nicht" (nicht anfassen) gegen "der Betreiber hat
	 * das Feld geleert" (das ist eine Eingabe).
	 */
	$eingaben = dt_consent_bereinige_texteingaben( $raw_texts );

	// B-35: wie bei den Diensten - nur Zeilenenden anders, gespeicherter Text bleibt.
	$eingaben = dt_consent_behalte_gleiche_texte( $eingaben, dt_consent_stored_texts(), array( 'body' ) );

	/*
	 * NUR WAS VON DER VORGABE ABWEICHT (EU-8). Die Begruendung steht bei
	 * dt_consent_own_texts(); kurz: Das Formular ist vorbelegt, ein Klick auf
	 * "Speichern" schickt die Vorgaben als Eingabe zurueck, und ab da sind sie
	 * Betreiberwerte - mit neuem Fingerabdruck und ohne Uebersetzung.
	 *
	 * Der Abgleich muss HIER stehen und nicht in
	 * dt_consent_save_configuration(). Dort wird verglichen, was gespeichert
	 * werden SOLL, gegen das, was gespeichert IST - beide Seiten enthielten
	 * dann die eingefrorene Vorgabe, und der Vergleich faende zu Recht keinen
	 * Unterschied. Der Schaden entsteht eine Ebene frueher.
	 */
	return dt_consent_own_texts( $eingaben );
}

/**
 * Führt doppelte Dienste zusammen (siehe dt_consent_merge_duplicate_services).
 *
 * Eigener Formular-Endpunkt statt eines Häkchens im großen Speichern-Formular:
 * Es ist ein Eingriff in gepflegte Daten und soll bewusst ausgelöst werden,
 * nicht nebenbei passieren.
 */
function dt_consent_handle_merge_duplicates() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_merge_duplicates' );

	$before = dt_consent_get_services();
	$after  = dt_consent_merge_duplicate_services( $before );
	$removed = count( $before ) - count( $after );

	$invalidated = false;

	if ( $removed > 0 ) {
		$invalidated = dt_consent_save_configuration(
			dt_consent_get_categories(),
			$after,
			// EU-8: der GESPEICHERTE Stand. get_texts() haette hier die
			// Vorgaben eingefroren - siehe dt_consent_own_texts().
			dt_consent_stored_texts(),
			'duplicates_merged'
		);
	}

	wp_safe_redirect(
		dt_consent_tab_url(
			'dienste',
			array(
				'merged'      => (int) $removed,
				'invalidated' => $invalidated ? '1' : '0',
			)
		)
	);

	exit;
}

/**
 * Weist auf doppelte Dienste hin und bietet das Zusammenführen an.
 */
function dt_consent_render_duplicate_notice( $services ) {
	$conflicts = dt_consent_conflicting_service_names( $services );

	if ( ! empty( $conflicts ) ) {
		?>
		<div class="notice notice-error">
			<p>
				<?php
				printf(
					/* translators: %s: Liste von Dienstnamen. */
					esc_html__( 'This name is in your list more than once, with different categories: %s. A visitor who decides is then deciding for one of the rows and not for the other. Decide which category is right and delete the other rows.', 'dt-pm-consent' ),
					esc_html( implode( ', ', $conflicts ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	$duplicates = dt_consent_count_duplicate_services( $services );

	if ( $duplicates < 1 ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<?php
			printf(
				/*
				 * Der Platzhalter steht auch in der Einzahl, obwohl "Ein
				 * Dienst" im Deutschen besser klingt (Plugin Check,
				 * WordPress.WP.I18n.MissingSingularPlaceholder). Der Grund
				 * liegt nicht im Deutschen: Sprachen mit mehreren
				 * Pluralformen - Polnisch, Tschechisch, Russisch - benutzen
				 * die Einzahlform auch fuer 21, 31, 101. Ohne Platzhalter
				 * stuende dort "Ein Dienst steht doppelt", wo 21 gemeint
				 * sind. Deutsch bekommt "1 Dienst" statt "Ein Dienst"; das
				 * ist der Preis und der kleinere Schaden.
				 */
				/* translators: %d: Anzahl der doppelten Dienste. */
				esc_html( _n( '%d service is listed twice - same identifier, same name. It therefore appears twice in the banner.', '%d services are listed twice - same identifier, same name. They therefore appear more than once in the banner.', $duplicates, 'dt-pm-consent' ) ),
				(int) $duplicates
			);
			?>
		</p>
		<p class="description">
			<?php esc_html_e( 'Your wording is kept; script handles and cookie names are combined. Only entries sharing an identifier and a name are merged.', 'dt-pm-consent' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dt_consent_merge_duplicates" />
			<?php wp_nonce_field( 'dt_consent_merge_duplicates' ); ?>
			<?php
			submit_button(
				sprintf(
					/* translators: %d: Anzahl. */
					_n( 'Merge %d duplicate entry', 'Merge %d duplicate entries', $duplicates, 'dt-pm-consent' ),
					(int) $duplicates
				),
				'secondary',
				'submit',
				false
			);
			?>
		</form>
		<p>&nbsp;</p>
	</div>
	<?php
}

/**
 * Die einzige Seite des Plugins. Welcher Tab, entscheidet die Adresszeile.
 */
function dt_consent_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reine Anzeigeentscheidung.
	$tab = dt_consent_resolve_tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
	?>
	<div class="wrap dtc-admin">
		<h1><?php esc_html_e( 'DT-PM Consent', 'dt-pm-consent' ); ?></h1>

		<?php
		/*
		 * Das Kopfbild traegt keine Information, die nicht danebensteht: Der
		 * Name steht in der Ueberschrift darueber, der Untertitel im Text der
		 * Seite. Deshalb ein leeres alt-Attribut - ein vorlesendes Hilfsmittel
		 * soll den Namen nicht zweimal sagen (WCAG 1.1.1, dekoratives Bild).
		 *
		 * AUSGELIEFERT WIRD DIE VEKTORFASSUNG (19.09.2026). Sie skaliert auf jede
		 * Breite, ohne weich zu werden, und ihr Text liegt als Pfade vor - keine
		 * Schrift, die auf einem fremden Adminrechner fehlen koennte. Dargestellt
		 * wird sie auf 772 Punkte begrenzt; die Breite traegt das Band darum,
		 * nicht das Bild.
		 */
		?>
		<div class="dtc-admin__kopfband">
			<img class="dtc-admin__kopf"
				src="<?php echo esc_url( DT_CONSENT_PLUGIN_URL . 'admin/img/kopfbanner.svg' ); ?>"
				alt="" width="1544" height="500">
		</div>

		<?php dt_consent_render_tab_nav( $tab ); ?>
		<?php dt_consent_render_notices(); ?>

		<?php
		switch ( $tab ) {
			case 'einrichtung':
				dt_consent_render_ablauf_tab();
				break;

			case 'pruefung':
				/*
				 * ZWEI TEILE AUF EINEM REITER, UND SIE GEHÖRTEN IMMER ZUSAMMEN.
				 *
				 * Oben der Bericht: „Skripte ohne Dienst: 3". Darunter die
				 * Analyse: genau diese drei Zeilen, mit Herkunft, Fundstelle
				 * und dem, was zu tun ist. Bis 1.0.17 war das die Zahl auf dem
				 * einen Reiter und die Liste auf dem anderen - wer die Zahl
				 * sah, musste den Reiter wechseln, um zu erfahren, worum es
				 * geht.
				 *
				 * Der Reiter „Analyse" ist damit fort. Verloren geht nichts:
				 * Herkunftssuche, Stilfunde, der Unerreichbar-Block und das
				 * Aufräumen stehen weiter hier - sie standen nie im Ablauf.
				 */
				dt_consent_render_scan_page();
				dt_consent_render_setup_page();
				break;

			case 'dienste':
				dt_consent_render_dienste_tab();
				break;

			case 'banner':
				dt_consent_render_banner_tab();
				break;

			case 'nachweis':
				dt_consent_render_nachweis_tab();
				break;

			case 'uebersicht':
				dt_consent_render_overview_tab();
				break;

			default:
				/*
				 * EIN ANGEHÄNGTER REITER, und deshalb steht hier nichts.
				 *
				 * dt_consent_resolve_tab() lässt nur Namen durch, die in
				 * dt_consent_admin_tabs() stehen. Ein unbekannter Name ist
				 * vorher schon auf die Übersicht gefallen - was hier ankommt,
				 * hat eine Erweiterung angemeldet und bringt seinen Inhalt
				 * über die Naht darunter mit.
				 *
				 * Bis 1.0.17 stand hier `dt_consent_render_overview_tab()`.
				 * Das war richtig, solange es keine fremden Reiter gab, und
				 * wäre jetzt falsch: Der Reiter „Advanced" zeigte die
				 * Übersicht und darunter seinen eigenen Inhalt.
				 */
				break;
		}

		/**
		 * DIE INHALTSNAHT: hier darf eine Erweiterung an einen Reiter anbauen.
		 *
		 * Sie läuft NACH dem eigenen Inhalt, nicht statt seiner. Eine
		 * Erweiterung kann anhängen, nicht ersetzen - dieselbe Regel wie bei
		 * der Reiternaht in admin/tabs.php und beim Dienstekatalog.
		 *
		 * So landet die Gestaltung der Kauffassung unter den Bannertexten,
		 * statt daneben in der Seitenleiste; und so hat der Betreiber alles
		 * zum Banner an einer Stelle.
		 *
		 * @param string $tab Der Reiter, der gerade gezeigt wird.
		 */
		do_action( 'dt_consent_tab_' . $tab, $tab );
		?>
	</div>
	<?php
}

/**
 * Tab "Dienste" - die gepflegte Liste, sonst nichts.
 *
 * Das Formular meldet über dt_consent_section_field() an, dass es NUR die
 * Dienste enthält. Ohne diese Anmeldung würde der Handler die Bannertexte
 * mit leeren Werten überschreiben, weil sie im Formular fehlen.
 */
function dt_consent_render_dienste_tab() {
	$services   = dt_consent_get_services();
	$categories = dt_consent_get_categories();
	?>
	<h2><?php esc_html_e( 'Services', 'dt-pm-consent' ); ?></h2>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'Every service that sets cookies or sends data to third parties belongs here. What is not listed here is not blocked. The "Scan" tab finds candidates for you.', 'dt-pm-consent' ); ?>
	</p>

	<?php dt_consent_render_duplicate_notice( $services ); ?>
	<?php dt_consent_render_completeness_warning( $services ); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_save" />
		<input type="hidden" name="tab" value="dienste" />
		<?php dt_consent_section_field( 'services' ); ?>
		<?php wp_nonce_field( 'dt_consent_save' ); ?>

		<div id="dtc-services">
			<?php
			$doppelte_kennungen = dt_consent_service_anchor_duplicates( $services );

			foreach ( $services as $index => $service ) {
				dt_consent_render_service_row( $index, $service, $categories, $doppelte_kennungen );
			}
			?>
		</div>

		<p>
			<button type="button" class="button" id="dtc-add-service">
				<?php esc_html_e( 'Add service', 'dt-pm-consent' ); ?>
			</button>
		</p>

		<?php submit_button( __( 'Save services', 'dt-pm-consent' ) ); ?>
	</form>

	<template id="dtc-service-template">
		<?php dt_consent_render_service_row( '__INDEX__', array(), $categories ); ?>
	</template>
	<?php
}

/**
 * Tab "Banner" - Texte und Einwilligungsdauer.
 */
function dt_consent_render_banner_tab() {
	$texts = dt_consent_get_texts();

	/*
	 * Die Sprache steht VOR den Textfeldern, und das ist der Punkt: Darunter
	 * stehen die fuenf Texte, die ein Betreiber selbst schreiben kann. Dass
	 * die anderen 39 aus einer Uebersetzungsdatei kommen, erfaehrt er damit
	 * genau dort, wo er sich sonst fragt, warum sein Banner englisch bleibt.
	 */
	if ( function_exists( 'dt_consent_render_sprache_abschnitt' ) ) {
		dt_consent_render_sprache_abschnitt();
	}
	?>
	<h2><?php esc_html_e( 'Banner texts', 'dt-pm-consent' ); ?></h2>

	<?php dt_consent_render_legal_link_warning( $texts ); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_save" />
		<input type="hidden" name="tab" value="banner" />
		<?php dt_consent_section_field( 'texts' ); ?>
		<?php dt_consent_section_field( 'lifetime' ); ?>
		<?php dt_consent_section_field( 'cookiedomain' ); ?>
		<?php wp_nonce_field( 'dt_consent_save' ); ?>

		<?php dt_consent_render_text_fields( $texts ); ?>

		<h2><?php esc_html_e( 'How long the decision is stored', 'dt-pm-consent' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="dtc-lifetime"><?php esc_html_e( 'days', 'dt-pm-consent' ); ?></label></th>
				<td>
					<input type="number" min="1" id="dtc-lifetime" name="cookie_lifetime_days"
						value="<?php echo esc_attr( (string) (int) get_option( 'dt_consent_cookie_lifetime_days', 365 ) ); ?>" class="small-text" />
					<p class="description" style="max-width:46em">
						<?php esc_html_e( 'How long the browser keeps the decision. A change to your services asks visitors again regardless of this value.', 'dt-pm-consent' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<?php dt_consent_render_cookie_domain_field(); ?>

		<?php submit_button( __( 'Save banner', 'dt-pm-consent' ) ); ?>
	</form>

	<?php
	// Dieselbe Vorschau wie in Schritt 3 des Ablaufs - siehe admin/vorschau.php.
	dt_consent_render_vorschau();
}

/**
 * Die Einstellung "Einwilligung auch auf Subdomains" (AK-130).
 *
 * WARUM SIE NICHT EINFACH IMMER AN IST
 *
 * Weil das Plugin die übergeordnete Domain nicht sicher berechnen kann und
 * weil es nicht wissen kann, wem die Subdomains gehören. Auf einer geteilten
 * Domain - "kunde1.hoster.de" - würde eine automatische Ausweitung die
 * Einwilligung an fremde Seiten weiterreichen.
 *
 * Legt WordPress selbst eine Cookie-Domain fest (Subdomain-Multisite, oder
 * COOKIE_DOMAIN in der wp-config), gilt sie ohne diese Einstellung. Dann sagt
 * das Feld das auch - und behauptet nicht, es sei aus.
 */
function dt_consent_render_cookie_domain_field() {
	$eigene   = (string) get_option( 'dt_consent_cookie_domain', '' );
	$host     = dt_consent_current_host();
	$von_wp   = dt_consent_wordpress_cookie_domain();
	$aus_wp   = is_string( $von_wp ) && '' !== trim( $von_wp );
	$vorschau = '' !== $eigene ? $eigene : dt_consent_suggested_cookie_domain( $host );
	?>
	<h2><?php esc_html_e( 'Validity on subdomains', 'dt-pm-consent' ); ?></h2>

	<?php if ( $aus_wp ) : ?>
		<p class="description" style="max-width:52em">
			<?php
			printf(
				/* translators: %s: von WordPress gesetzte Cookie-Domain. */
				esc_html__( 'WordPress already sets a cookie domain here (%s), so the consent applies on all subdomains anyway. An entry below takes precedence but is rarely needed.', 'dt-pm-consent' ),
				esc_html( (string) $von_wp )
			);
			?>
		</p>
	<?php endif; ?>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Share consent', 'dt-pm-consent' ); ?></th>
			<td>
				<label>
					<input type="checkbox" id="dtc-cookie-domain-enabled" name="cookie_domain_enabled" value="1"
						<?php checked( '' !== $eigene ); ?> />
					<?php esc_html_e( 'A consent given on this website should also apply on subdomains', 'dt-pm-consent' ); ?>
				</label>

				<p style="margin-top:.8em">
					<label for="dtc-cookie-domain"><?php esc_html_e( 'Domain:', 'dt-pm-consent' ); ?></label>
					<input type="text" id="dtc-cookie-domain" name="cookie_domain" class="regular-text"
						value="<?php echo esc_attr( $vorschau ); ?>" />
				</p>

				<p class="description" style="max-width:46em">
					<?php
					printf(
						/* translators: 1: Vorschlagswert, 2: Hostname dieser Website. */
						esc_html__( '%1$s is a suggestion - please check it. Only %2$s or a domain above it is permitted. On a subdomain that is not yours, leave this off.', 'dt-pm-consent' ),
						esc_html( $vorschau ),
						esc_html( $host )
					);
					?>
				</p>
				<p class="description" style="max-width:46em">
					<?php esc_html_e( 'If the browser rejects the domain, the decision is stored for this host only. With a wrong entry the shared consent is lost, never the consent itself.', 'dt-pm-consent' ); ?>
				</p>
				<p class="description" style="max-width:46em">
					<strong><?php esc_html_e( 'Please leave this off for shared domains.', 'dt-pm-consent' ); ?></strong>
					<?php esc_html_e( 'Does your website run under a provider\'s subdomain, like yourname.provider.com? Then other websites at that provider share the parent domain with you and can set cookies that your site sees as well. The plugin ignores consent cookies from another installation. Such a cookie can still be imitated, though, so a shared domain stays less dependable than one of your own.', 'dt-pm-consent' ); ?>
				</p>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Tab "Nachweis" - das Konfigurationsarchiv.
 */
function dt_consent_render_nachweis_tab() {
	?>
	<h2><?php esc_html_e( 'Configuration archive', 'dt-pm-consent' ); ?></h2>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'Which services, purposes and texts applied at which time - the record for a supervisory authority. Nothing about individual visitors is stored.', 'dt-pm-consent' ); ?>
	</p>
	<p class="description" style="max-width:52em">
		<strong><?php esc_html_e( 'Deleting the plugin deletes this archive with it.', 'dt-pm-consent' ); ?></strong>
		<?php esc_html_e( 'Back it up beforehand if you still need it for an ongoing or expected review.', 'dt-pm-consent' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dt_consent_export_archive" />
		<?php wp_nonce_field( 'dt_consent_export_archive' ); ?>
		<?php submit_button( __( 'Download archive as CSV', 'dt-pm-consent' ), 'secondary', 'submit', false ); ?>
		<span class="description" style="margin-left:1em">
			<?php esc_html_e( 'One row per service and configuration state. It records what was configured when.', 'dt-pm-consent' ); ?>
		</span>
	</form>

	<?php dt_consent_render_archive_table(); ?>
	<?php
}

function dt_consent_render_notices() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reine Anzeige nach Redirect, keine Zustandsänderung.
	if ( ! empty( $_GET['domain_fehler'] ) ) {
		?>
		<div class="notice notice-error">
			<p>
				<?php
				printf(
					/* translators: %s: Hostname dieser Website. */
					esc_html__( 'Not saved: your website runs on %s, and a cookie can only be set for this host or a domain above it. The browser would discard anything else.', 'dt-pm-consent' ),
					esc_html( dt_consent_current_host() )
				);
				?>
			</p>
		</div>
		<?php
	}

	if ( empty( $_GET['saved'] ) ) {
		return;
	}

	$invalidated = ! empty( $_GET['invalidated'] );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( $invalidated ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'Saved. The configuration has changed in substance - all consents given so far are therefore invalid, and the banner appears again for every visitor.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
		return;
	}
	?>
	<div class="notice notice-success">
		<p><?php esc_html_e( 'Saved. The scope of the consent has not changed; existing consents remain valid.', 'dt-pm-consent' ); ?></p>
	</div>
	<?php
}

/**
 * Ermittelt, welche rechtlichen Verweise im Banner fehlen würden.
 *
 * Entstanden aus einem Fehlschlag des End-to-End-Tests zu AK-16: In einer
 * frischen WordPress-Installation ist keine Datenschutzseite hinterlegt und im
 * Plugin keine URL gepflegt. Das Banner rendert den Link-Absatz dann gar nicht
 * - richtig, denn es kann keine Adresse erfinden. Das Ergebnis ist aber ein
 * Banner ohne jeden Weg zur Datenschutzerklärung, und der LfDI
 * Baden-Württemberg weist ausdrücklich darauf hin, dass sie auch bei
 * angezeigtem Banner erreichbar bleiben muss.
 *
 * Der Test hatte damit nicht nur einen Aufbaufehler gefunden, sondern eine
 * Lücke im Produkt: Ohne diesen Hinweis merkt ein Händler nichts davon.
 *
 * Der Rückfallwert wird übergeben statt hier ermittelt, damit die Funktion
 * ohne WordPress prüfbar ist.
 *
 * @param array  $texts            Texte inklusive privacy_url und imprint_url.
 * @param string $fallback_privacy Von WordPress gepflegte Datenschutzseite.
 * @return array Namen der fehlenden Verweise.
 */
/**
 * Die beiden rechtlichen Seiten, an einer Stelle.
 *
 * Positivliste statt verstreuter Zeichenketten: Wer eine dritte ergänzt, sieht
 * hier, was dazugehört - das Textfeld, der Titel der Seite, und ob WordPress
 * selbst eine Seite dafür führt.
 *
 * @return array<string, array<string, mixed>>
 */
function dt_consent_legal_pages() {
	return array(
		'privacy' => array(
			'feld'  => 'privacy_url',
			// WordPress legt diese Seite bei der Installation selbst an - als
			// Entwurf - und merkt sie sich in wp_page_for_privacy_policy.
			'titel' => __( 'Privacy Policy', 'dt-pm-consent' ),
			'wp'    => 'wp_page_for_privacy_policy',
		),
		'imprint' => array(
			'feld'  => 'imprint_url',
			// Den Begriff kennt WordPress nicht; er ist europäisch und muss
			// von Hand entstehen.
			'titel' => __( 'Legal notice', 'dt-pm-consent' ),
			'wp'    => '',
		),
	);
}

/**
 * Der Status der Seite, auf die eine Adresse zeigt - oder '' für "nicht von uns".
 *
 * Eigene Funktion, damit dt_consent_legal_page_state() ohne WordPress prüfbar
 * bleibt: Der Test schiebt eine andere Auflösung unter.
 *
 * @param string $url Adresse.
 * @return string Beitragsstatus, oder '' wenn die Adresse zu keiner eigenen Seite gehört.
 */
function dt_consent_page_status_for_url( $url ) {
	if ( ! function_exists( 'url_to_postid' ) ) {
		return '';
	}

	$id = (int) url_to_postid( (string) $url );

	if ( $id <= 0 ) {
		return '';
	}

	return (string) get_post_status( $id );
}

/**
 * DREI ZUSTÄNDE, NICHT ZWEI: fehlt · entwurf · steht.
 *
 * **Ein Verweis auf einen Entwurf gilt als nicht erledigt.** Das ist die
 * tragende Entscheidung dieser Funktion, und sie ist keine Förmlichkeit:
 * Ein Entwurf ist für den Besucher nicht erreichbar. Das Banner verweist
 * dann auf eine Seite, die eine Fehlermeldung zeigt - und genau das soll der
 * Verweis verhindern.
 *
 * Zwei Zustände hätten dafür nicht gereicht. "Fehlt" und "steht" hätten den
 * Entwurf entweder als erledigt durchgewinkt (falsch) oder als gar nicht
 * vorhanden gemeldet (unbrauchbar: Der Betreiber sucht dann eine Seite, die
 * es längst gibt, statt sie zu veröffentlichen).
 *
 * EINE FREMDE ADRESSE GILT ALS "steht". Wenn die Adresse auf keine Seite
 * dieser Installation zeigt - eine Konzernseite, ein Verweis auf die
 * Datenschutzerklärung des Mutterhauses -, kann dieses Plugin über sie nichts
 * wissen. Es urteilt dann nicht.
 *
 * @param string        $url       Die eingetragene Adresse.
 * @param callable|null $aufloeser Optional: gibt zu einer Adresse den Beitragsstatus.
 * @return string 'fehlt', 'entwurf' oder 'steht'.
 */
function dt_consent_legal_page_state( $url, $aufloeser = null ) {
	$url = trim( (string) $url );

	if ( '' === $url ) {
		return 'fehlt';
	}

	$status = null === $aufloeser
		? dt_consent_page_status_for_url( $url )
		: (string) call_user_func( $aufloeser, $url );

	if ( '' === $status ) {
		return 'steht';
	}

	return 'publish' === $status ? 'steht' : 'entwurf';
}

/**
 * Der Zustand beider Verweise.
 *
 * @param array         $texts            Die wirksamen Texte.
 * @param string        $fallback_privacy Die in WordPress hinterlegte Datenschutzseite.
 * @param callable|null $aufloeser        Siehe dt_consent_legal_page_state().
 * @return array<string, string> 'privacy' und 'imprint' => Zustand.
 */
function dt_consent_legal_link_states( $texts, $fallback_privacy, $aufloeser = null ) {
	$states = array();

	foreach ( dt_consent_legal_pages() as $schluessel => $seite ) {
		$url = isset( $texts[ $seite['feld'] ] ) ? (string) $texts[ $seite['feld'] ] : '';

		// Der Rückfall auf die in WordPress hinterlegte Datenschutzseite gilt
		// nur dort, wo es einen gibt.
		if ( '' === trim( $url ) && 'privacy' === $schluessel ) {
			$url = (string) $fallback_privacy;
		}

		$states[ $schluessel ] = dt_consent_legal_page_state( $url, $aufloeser );
	}

	return $states;
}

function dt_consent_missing_legal_links( $texts, $fallback_privacy, $aufloeser = null ) {
	$missing = array();

	/*
	 * KENNUNGEN, KEINE TEXTE - seit der Umstellung auf die englische Quelle.
	 *
	 * Hier standen bis 0.31.0 die Woerter "Datenschutzerklärung" und
	 * "Impressum". Sie wurden beim Anzeigen in einen Satz eingesetzt, und
	 * damit war der Satz in genau einer Sprache richtig: Ein Fragment traegt
	 * im Deutschen einen Fall, im Franzoesischen ein Genus, im
	 * Niederlaendischen eine andere Wortstellung.
	 *
	 * Diese Funktion liefert deshalb Bezeichner. Welcher Satz daraus wird,
	 * entscheidet dt_consent_render_legal_link_warning() - und zwar als
	 * ganzer Satz je Fall.
	 *
	 * SEIT 0.33.1 ZAEHLT EIN ENTWURF ALS FEHLEND. Die Funktion fragte vorher
	 * nur, ob eine Adresse eingetragen ist. Eine Adresse, die auf einen
	 * unveroeffentlichten Entwurf zeigt, ist aber fuer den Besucher eine
	 * Fehlerseite - und das Banner verweist dann ausgerechnet dort hin, wo es
	 * die Aufklaerung versprochen hat. Die drei Zustaende stehen in
	 * dt_consent_legal_page_state().
	 */
	foreach ( dt_consent_legal_link_states( $texts, $fallback_privacy, $aufloeser ) as $schluessel => $zustand ) {
		if ( 'steht' !== $zustand ) {
			$missing[] = $schluessel;
		}
	}

	return $missing;
}

/**
 * Zeigt den Hinweis zu fehlenden rechtlichen Verweisen.
 *
 * Bewusst als "notice-error" und nicht als "notice-warning": Ein Banner ohne
 * Weg zur Datenschutzerklärung ist kein Schönheitsfehler, sondern der Grund,
 * warum das Banner seinen Zweck verfehlt.
 */
function dt_consent_render_legal_link_warning( $texts ) {
	$missing = dt_consent_missing_legal_links( $texts, get_privacy_policy_url() );

	if ( empty( $missing ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p><strong><?php esc_html_e( 'Missing legal references', 'dt-pm-consent' ); ?></strong></p>
		<p>
			<?php
			/*
			 * DREI GANZE SAETZE STATT EINES MIT EINGESETZTEM FELDNAMEN.
			 *
			 * Der Umweg ueber eine Verzweigung ist hier richtig, obwohl er in
			 * banner.php falsch waere: Dort fuellt der Platzhalter einen
			 * NAMEN, der aus der Konfiguration kommt und in jeder Sprache
			 * gleich lautet. Hier waere es ein fester Begriff gewesen, den
			 * jede Sprache anders beugt.
			 */
			if ( in_array( 'privacy', $missing, true ) && in_array( 'imprint', $missing, true ) ) {
				esc_html_e( 'The banner has no link to the privacy policy and the legal notice. Both must stay reachable while the banner is displayed.', 'dt-pm-consent' );
			} elseif ( in_array( 'privacy', $missing, true ) ) {
				esc_html_e( 'The banner has no link to the privacy policy. The page must stay reachable while the banner is displayed.', 'dt-pm-consent' );
			} else {
				esc_html_e( 'The banner has no link to the legal notice. The page must stay reachable while the banner is displayed.', 'dt-pm-consent' );
			}
			?>
		</p>
		<p>
			<?php esc_html_e( 'Enter it below, or store it under Settings > Privacy and the plugin uses it.', 'dt-pm-consent' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Weist auf Dienste mit fehlenden Pflichtangaben hin.
 *
 * Der EuGH verlangt in Planet49 Angaben zur Funktionsdauer und zum
 * Drittzugriff; die DSK-Orientierungshilfe Rz. 37 ergänzt Anbieter und
 * konkreten Zweck. Ein Dienst ohne diese Angaben lässt sich hier zwar
 * speichern - das Plugin kennt die richtige Antwort nicht und darf keine
 * erfinden - aber er wird sichtbar als unvollständig markiert.
 */
function dt_consent_render_completeness_warning( $services ) {
	$incomplete = array();

	// Die Kennungen aus dt_consent_missing_fields() bekommen hier ihre
	// Beschriftung. Es sind dieselben Woerter wie an den Eingabefeldern
	// weiter unten - sie teilen sich den Katalogeintrag.
	$labels = array(
		'provider' => __( 'Provider', 'dt-pm-consent' ),
		'purpose'  => __( 'Purpose', 'dt-pm-consent' ),
		'duration' => __( 'Storage period', 'dt-pm-consent' ),
	);

	foreach ( $services as $service ) {
		$missing = dt_consent_missing_fields( $service );

		if ( ! empty( $missing ) ) {
			$benannt = array();

			foreach ( $missing as $feld ) {
				$benannt[] = isset( $labels[ $feld ] ) ? $labels[ $feld ] : $feld;
			}

			$incomplete[] = $service['name'] . ' (' . implode( ', ', $benannt ) . ')';
		}
	}

	if ( empty( $incomplete ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p><strong><?php esc_html_e( 'Incomplete mandatory details', 'dt-pm-consent' ); ?></strong></p>
		<p><?php esc_html_e( 'These services are missing details that have to be named in the banner:', 'dt-pm-consent' ); ?></p>
		<ul class="dtc-admin__list">
			<?php foreach ( $incomplete as $entry ) : ?>
				<li><?php echo esc_html( $entry ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Liefert die Namen der fehlenden Pflichtfelder eines Dienstes.
 *
 * DIE KATEGORIE ENTSCHEIDET MIT - SEIT 0.13.1
 *
 * Bis dahin verlangte diese Pruefung Anbieter, Zweck und Speicherdauer von
 * JEDEM Dienst. Das ist bei notwendigen Diensten mehr, als verlangt ist.
 *
 * Die Begruendung liegt in der Herkunft der Anforderung: Anbieter, Zweck,
 * Funktionsdauer und Drittzugriff stammen aus der Orientierungshilfe der
 * Datenschutzkonferenz (OH Digitale Dienste V1.2, Rn. 37/38) - und die
 * bezieht sich auf die Ebene, auf der eine EINWILLIGUNG eingeholt wird. Fuer
 * Dienste nach Paragraph 25 Abs. 2 Nr. 2 TDDDG wird keine Einwilligung
 * eingeholt; die Anforderung greift dort nicht.
 *
 * Der Zweck bleibt trotzdem gefordert. Notwendige Dienste stehen im Banner
 * mit aufgefuehrt und sind dort nicht abwaehlbar - ein Eintrag ohne jede
 * Zweckangabe sagt dem Leser nichts darueber, warum er ihn nicht abwaehlen
 * kann. Die Informationspflicht aus Art. 13 DSGVO besteht ausserdem
 * unabhaengig von der Einwilligung.
 *
 * DER GRUND, DAS UEBERHAUPT ZU AENDERN
 *
 * Ein Werkzeug fuer Rechtskonformitaet, das mehr verlangt als das Recht,
 * erzeugt Warnungen, die niemand aufloesen kann - und wer gelernt hat, dass
 * die Warnungen dieses Plugins nicht stimmen, liest auch die richtigen nicht
 * mehr. Zu hoch springen ist hier kein sicherer Fehler, sondern ein
 * teurerer.
 *
 * Ausgelagert und ohne WordPress-Aufrufe, damit der Test dazu ohne
 * Mock-Aufbau auskommt.
 */
function dt_consent_missing_fields( $service ) {
	$missing = array();

	$notwendig = isset( $service['category'] )
		&& DT_CONSENT_NECESSARY === (string) $service['category'];

	/*
	 * KENNUNGEN, KEINE TEXTE - aus demselben Grund wie bei
	 * dt_consent_missing_legal_links(). Anders als dort werden sie beim
	 * Anzeigen NICHT in einen Satz eingesetzt, sondern als Aufzaehlung hinter
	 * dem Dienstnamen gezeigt; die Uebersetzung der Beschriftungen genuegt
	 * deshalb, ein eigener Satz je Fall waere hier zu viel.
	 */
	if ( ! $notwendig && empty( $service['provider'] ) ) {
		$missing[] = 'provider';
	}

	if ( empty( $service['purpose'] ) ) {
		$missing[] = 'purpose';
	}

	if ( ! $notwendig && empty( $service['duration'] ) ) {
		$missing[] = 'duration';
	}

	return $missing;
}

/**
 * Hält eine Änderung des Geltungsbereichs im Nachweis fest (D-04, Prüflauf 8).
 *
 * DER FEHLER, DEN DAS BEHEBT
 *
 * `dt_consent_set_cookie_domain()` erhöht den Einstellungsstand, und der
 * steckt über `dt_consent_config_fingerprint()` im Cookie jedes Besuchers.
 * **Ein einziger Klick auf „Einwilligung auch auf Subdomains" entwertet damit
 * sämtliche gespeicherten Einwilligungen.** Bis 0.21.0 ging dieser Vorgang
 * nicht in `$invalidated` ein; die Seite meldete danach wörtlich *„Am Umfang
 * der Einwilligung hat sich nichts geändert, bestehende Einwilligungen
 * bleiben gültig"* — während das Banner bei jedem Besucher erneut erschien.
 *
 * WARUM DIE KONFIGURATIONSVERSION MIT ERHÖHT WIRD
 *
 * Kategorien, Dienste und Texte haben sich nicht geändert, der
 * Konfigurationshash also auch nicht. Die Version zählt aber die STÄNDE, die
 * je in Kraft waren, und der Geltungsbereich gehört zu einem Stand: Er
 * entscheidet mit darüber, ob eine gespeicherte Einwilligung noch gilt. Zwei
 * Archiveinträge unter derselben Nummer wären im Nachweis nicht
 * auseinanderzuhalten.
 *
 * Das Archiv soll erklären können, warum an einem bestimmten Tag alle Banner
 * neu erschienen sind (DSK OH DD Rz. 85). Ein Vorgang, der jede Einwilligung
 * entwertet und keine Spur hinterlässt, ist genau die Lücke, die es schließen
 * soll.
 *
 * @param bool $geaendert Hat sich der Geltungsbereich geändert?
 * @return bool true, wenn dadurch Einwilligungen ungültig geworden sind.
 */
function dt_consent_record_scope_change( $geaendert ) {
	if ( ! $geaendert ) {
		return false;
	}

	update_option( 'dt_consent_config_version', dt_consent_get_config_version() + 1 );

	dt_consent_archive_current_configuration(
		'scope_changed'
	);

	return true;
}

/**
 * Braucht diese Kategorie eine Einwilligung?
 *
 * Nein bei der notwendigen Kategorie und bei jeder, die als "required"
 * gefuehrt wird - dort ist der Schalter fest an, es wird nichts abgewaehlt
 * und nichts widerrufen.
 *
 * Die Kategorienliste wird uebergeben statt geholt, damit die Funktion ohne
 * Mock-Aufbau pruefbar bleibt.
 */
function dt_consent_category_requires_consent( $slug, $categories ) {
	$slug = (string) $slug;

	/*
	 * Der Leerstring ist KEINE Ausnahme (A-06, Pruflauf 8).
	 *
	 * Bis 0.21.0 stand hier "'' === $slug ||" - ein Dienst ohne Kategorie
	 * wurde damit wie "notwendig" behandelt, dt_consent_service_defects()
	 * stieg sofort aus, und die gesamte Oberflaeche meldete ihn als erledigt:
	 * Uebersicht "0 mangelhaft", Dienstezeile ohne Hinweis, Einrichtungshilfe
	 * "0 offene Zeilen", Pruefbericht "alles zugeordnet". Blockiert wurde er
	 * nicht.
	 */
	if ( DT_CONSENT_NECESSARY === $slug ) {
		return false;
	}

	foreach ( (array) $categories as $category ) {
		if ( ! is_array( $category ) ) {
			continue;
		}

		if ( isset( $category['slug'] ) && (string) $category['slug'] === $slug ) {
			return empty( $category['required'] );
		}
	}

	// Eine Kategorie, die es nicht mehr gibt: im Zweifel einwilligungspflichtig.
	// Die Warnung ist dann zwar unnoetig, aber sie verschweigt nichts.
	return true;
}

/**
 * Maengel eines Dienstes, die NICHT an fehlenden Pflichtangaben liegen
 * (FAB-010, AK-126 und AK-127).
 *
 * Zwei Faelle, beide unsichtbar im Backend und beide mit Wirkung nach aussen:
 *
 * 1. **Ohne Cookienamen ist der Dienst nicht widerrufbar.** Der Widerruf
 *    loescht Cookies anhand genau dieser Namen - dt_consent_frontend_payload()
 *    sammelt sie je Kategorie ein, cookiesToDelete() im Frontend baut daraus
 *    die Loeschliste. Fehlen sie, schaltet der Widerruf den Zustand um und
 *    laesst die Cookies stehen. Das ist AK-19 nicht erfuellt.
 *
 * 2. **Ohne Handle, Host und Inline-Skript blockiert der Dienst nichts.** Der
 *    Eintrag sieht nach Schutz aus und nennt nur.
 *
 * Beides gilt NUR fuer einwilligungspflichtige Kategorien. Ein notwendiger
 * Dienst wird nicht abgewaehlt, also gibt es dort nichts zu widerrufen und
 * nichts zu blockieren - eine Warnung waere nicht aufloesbar, und genau das
 * war der Fehler, den 0.13.1 behoben hat.
 *
 * Jeder Mangel nennt seine Fundstelle (Projekthandbuch Invariante 9).
 */
function dt_consent_service_defects( $service, $categories ) {
	$defects = array();

	if ( ! is_array( $service ) ) {
		return $defects;
	}

	$slug = isset( $service['category'] ) ? (string) $service['category'] : '';

	/*
	 * EINE Regel entscheidet, nicht zwei.
	 *
	 * Die Abfrage auf die leere Kategorie steht bewusst NICHT davor: Sonst
	 * waere dt_consent_category_requires_consent() fuer den Leerstring
	 * unerreichbar, und ihre Korrektur liesse sich durch keine Gegenprobe
	 * belegen. Genau das ist beim Bauen aufgefallen - die Ruecknahme der
	 * Korrektur machte keinen einzigen Test rot.
	 */
	if ( ! dt_consent_category_requires_consent( $slug, $categories ) ) {
		return $defects;
	}

	/*
	 * Ohne Kategorie ist der Dienst zwar aufgehalten, aber nicht freigebbar
	 * (A-06). Das ist der Mangel, der alle anderen Angaben wirkungslos macht -
	 * deshalb steht er zuerst und allein.
	 */
	if ( '' === trim( $slug ) ) {
		$defects[] = array(
			'key'   => 'no_category',
			/*
			 * Auch hier gilt der Befund vom 05.11.2026: erst der Mangel, dann
			 * das Feld, in dem er behoben wird.
			 *
			 * „BELOW" UND NICHT „ABOVE", und das stand hier erst falsch: Die
			 * Maengelbox wird vor dem Raster ausgegeben, das Feld „Category"
			 * steht darunter. Gefunden hat es die Durchsicht durch das andere
			 * Modell, nicht ich - es war derselbe Fehler, den diese Fassung
			 * beheben soll, nur in die andere Richtung.
			 */
			'text'  => __( 'No category selected: the service is held back, but the banner offers no switch for it - the visitor can never release it. Pick one in the "Category" field below.', 'dt-pm-consent' ),
			'beleg' => __( 'Section 25(1) TDDDG; Art. 6(1)(a) GDPR', 'dt-pm-consent' ),
		);

		return $defects;
	}

	/*
	 * B-34: Die Kategorie gibt es nicht mehr. Derselbe Mangel wie "keine
	 * Kategorie" - aufgehalten, aber nie freigebbar -, und bis 0.37.2
	 * meldete ihn niemand.
	 */
	if ( dt_consent_service_without_valid_category( $service, $categories ) ) {
		$defects[] = array(
			'key'   => 'unknown_category',
			'text'  => sprintf(
				/* translators: %s: Bezeichner der Kategorie. */
				__( 'The category "%s" is not in your list any more. The banner therefore shows no switch for this service, and no visitor can ever allow it - it stays blocked for everyone. Pick an existing category in the field below.', 'dt-pm-consent' ),
				$slug
			),
			'beleg' => __( 'Section 25(1) TDDDG; Art. 6(1)(a) GDPR', 'dt-pm-consent' ),
		);

		return $defects;
	}

	/*
	 * FAB-026: Der Dienst hat Kennungen - aber dieses Plugin kommt an sie
	 * nicht heran. Bei Google Fonts ist das der Fall: Es wird als Stylesheet
	 * eingebunden, und an keinem der fuenf Haken kommt ein <link> vorbei.
	 *
	 * Das muss VOR allen anderen Maengeln stehen und danach aussteigen. Zwei
	 * Gruende: "weder Handle noch Host" waere schlicht falsch - der Dienst hat
	 * ja Kennungen. Und "kein Cookiename eingetragen" ist bei einem Dienst,
	 * der gar nicht aufgehalten wird, kein Rat, sondern Laerm - Google Fonts
	 * setzt ueberhaupt kein Cookie.
	 */
	$reichweite = dt_consent_service_blocking_reach( $service );

	if ( ! $reichweite['blockable'] ) {
		$defects[] = array(
			'key'   => 'not_reachable',
			'text'  => '' !== $reichweite['note']
				? $reichweite['note']
				: __( 'This service cannot be held back by this plugin.', 'dt-pm-consent' ),
			'beleg' => __( 'Section 25(1) TDDDG', 'dt-pm-consent' ),
		);

		return $defects;
	}

	/*
	 * V-2: Ohne ext/intl kann die Zuordnung dieses Dienstes fehlgehen.
	 *
	 * KEIN STILLER RUECKFALL. dt_consent_normalize_host() bildet die drei
	 * Unicode-Punktformen seit 0.31.4 selbst ab; fuer einen Namen mit Umlaut
	 * braucht sie aber idn_to_ascii(), und ohne die Erweiterung greift der
	 * Vergleich nur, wenn Eintrag und Seite DIESELBE Schreibweise benutzen.
	 * Welche die Seite ausliefert, weiss das Plugin nicht.
	 *
	 * Der Hinweis steht deshalb hier - an dem Dienst, dessen Zuordnung
	 * betroffen ist - und nicht in einer allgemeinen Meldung ueber dem
	 * Formular. Eine Warnung, die ueberall steht, sagt niemandem, WELCHER
	 * seiner Dienste womoeglich nicht mehr aufgehalten wird, und ist nach dem
	 * dritten Aufruf weggeklickt.
	 */
	$idn = dt_consent_service_idn_hosts( $service );

	if ( ! empty( $idn ) && ! dt_consent_idn_available() ) {
		$defects[] = array(
			'key'   => 'idn_without_intl',
			'text'  => sprintf(
				/* translators: %s: Die betroffenen Hostnamen, durch Komma getrennt. */
				__( 'This server has no PHP extension "intl", so %s only matches if the page spells it exactly as entered here. Ask your host to enable it, or enter both notations.', 'dt-pm-consent' ),
				implode( ', ', $idn )
			),
			'beleg' => __( 'Section 25(1) TDDDG', 'dt-pm-consent' ),
		);
	}

	/*
	 * ─────────────────────────────────────────────────────────────────────────
	 * DIESE WARNUNG TRAF ZEHN VON 24 KATALOGEINTRAEGEN (25.10.2026)
	 *
	 * Aus einer Durchsicht der Installation auf reihenfolge.info: Der Google
	 * Tag Manager wurde als mangelhaft gemeldet, weil kein Cookiename
	 * eingetragen war - und laut unserem eigenen Eintrag setzt der Container
	 * gar keines. Nachgezaehlt traf das zehn Eintraege: Tag Manager, Google
	 * Fonts, Maps und sieben Zahlungsdienste.
	 *
	 * Eine Warnung, die bei fast jedem zweiten bekannten Dienst erscheint und
	 * die der Betreiber nicht abstellen kann, ist keine Warnung mehr. Sie
	 * erzieht dazu, Warnungen zu uebersehen - und dann faellt auch die auf,
	 * die zaehlt.
	 *
	 * ZWEI LAGEN, DIE VORHER EINE WAREN:
	 *
	 *   Der Dienst setzt KEINE Cookies. Dann gibt es nichts zu loeschen, und
	 *   die Warnung ist schlicht falsch. Der Vermerk `sets_no_cookies` sagt
	 *   das - gesetzt vom Betreiber, oder aus dem Katalog uebernommen, wo der
	 *   Eintrag es selbst belegt.
	 *
	 *   Die Cookienamen sind UNBEKANNT. Das ist der Normalfall bei den
	 *   Zahlungsdiensten: Die Anbieter nennen keine. Dann bleibt die Warnung -
	 *   sie ist berechtigt -, sagt aber, was zu tun ist, statt nur, was fehlt.
	 *
	 * „Unbekannt" ist nicht „keine", und deshalb entscheidet das kein Plugin
	 * fuer den Betreiber. Es fragt ihn.
	 */
	if ( empty( $service['cookies'] ) && empty( $service['sets_no_cookies'] ) ) {
		$defects[] = array(
			'key'   => 'not_revocable',
			'text'  => __( 'No cookie names entered: withdrawal cannot delete any cookie of this service. Enter the names, or tick "sets no cookies" below.', 'dt-pm-consent' ),
			'beleg' => __( 'Art. 7(3) GDPR', 'dt-pm-consent' ),
		);
	}

	$blockt = ! empty( $service['script_handles'] )
		|| ! empty( $service['iframe_hosts'] )
		|| ! empty( $service['script_hosts'] )
		|| '' !== trim( (string) ( isset( $service['inline_script'] ) ? $service['inline_script'] : '' ) );

	/*
	 * DIE MELDUNG SAGT, WAS ES KOSTET - UND ZWAR OHNE FACHWORT.
	 *
	 * Dieser Satz ist am 05.11.2026 zweimal umgeschrieben worden, und beide
	 * Male hat DT den Mangel benannt.
	 *
	 * ERSTER STAND: „Neither a script handle nor an iframe host nor an
	 * inline script: this service is named, but nothing is held back."
	 * Befund DT: „wir geben an, dass etwas fehlt, aber nicht was fehlt."
	 * Dazu kam ein handfester Fehler: Die Bedingung darueber prueft VIER
	 * Felder, der Satz nannte DREI - ausgerechnet „Script hosts" fehlte, und
	 * genau das ist das Feld fuer ein Skript aus dem Beitragstext.
	 *
	 * ZWEITER STAND: alle vier Felder aufgezaehlt, „eines davon genuegt".
	 * Befund DT: „Wer schreibt so etwas? Das versteht doch kein Mensch."
	 * Auch richtig - aus „sagt nicht, was fehlt" war „sagt vier Fachwoerter"
	 * geworden. „Skript-Handle" ist kein Wort, das ein Betreiber kennt; wer
	 * es kennt, braucht die Meldung nicht.
	 *
	 * JETZT: Zuerst, was es den Betreiber kostet - er holt eine Einwilligung
	 * ein, die nichts bewirkt. Das ist die einzige Zeile, die jeder
	 * versteht, und die einzige, die zum Handeln bringt. Dann, wonach das
	 * Plugin sucht, in Alltagsworten: eine Internetadresse. Dann, wo sie zu
	 * finden ist: unter „Pruefung".
	 *
	 * KEIN FELDNAME STEHT MEHR IM SATZ, und keiner fehlt: Der Block mit den
	 * Feldern klappt in genau diesem Fall auf (siehe weiter unten). Wer
	 * hinsieht, sieht sie - beschriftet, mit ihren Beispielen daneben. Ein
	 * Name im Fliesstext ist keine Hilfe, wenn das Feld daneben steht.
	 */
	if ( ! $blockt ) {
		$defects[] = array(
			'key'   => 'blocks_nothing',
			'text'  => __( 'Your banner asks permission for this service, but the answer has no effect: the service loads even when the visitor says no. For the plugin to stop it, it has to know how to recognise it. Usually that is the internet address the service is loaded from. Under "Scan" you can see which addresses your pages load.', 'dt-pm-consent' ),
			'beleg' => __( 'Section 25(1) TDDDG', 'dt-pm-consent' ),
		);
	}

	return $defects;
}

/**
 * Zaehlt die Dienste mit mindestens einem Mangel.
 */
function dt_consent_count_defective_services( $services, $categories ) {
	$count = 0;

	foreach ( (array) $services as $service ) {
		if ( ! empty( dt_consent_service_defects( $service, $categories ) ) ) {
			$count++;
		}
	}

	return $count;
}

/**
 * Die Kennungen, die mehr als einmal vorkommen.
 *
 * WARUM DAS NOETIG IST: Der Anker einer Dienstzeile soll an der
 * signature_id haengen und nicht an der Listenposition - eine Position
 * verschiebt sich, sobald jemand einen Dienst davor loescht. Dieselbe
 * Vorlage laesst sich aber zweimal uebernehmen, und dann gaebe es zwei
 * Zeilen mit derselben id. Ein doppeltes id-Attribut ist ungueltiges HTML,
 * und der Sprung landet auf der ersten Zeile - also auf der falschen.
 *
 * Deshalb: Wer sich eine Kennung teilt, bekommt die Position.
 *
 * @param array $services Diensteliste, wie sie in der Option steht.
 * @return array<int, string> Kennungen, die mehrfach vorkommen.
 */
function dt_consent_service_anchor_duplicates( $services ) {
	$gesehen = array();
	$doppelt = array();

	foreach ( (array) $services as $service ) {
		if ( ! is_array( $service ) || empty( $service['signature_id'] ) ) {
			continue;
		}

		$id = sanitize_key( (string) $service['signature_id'] );

		if ( '' === $id ) {
			continue;
		}

		if ( in_array( $id, $gesehen, true ) && ! in_array( $id, $doppelt, true ) ) {
			$doppelt[] = $id;
		}

		$gesehen[] = $id;
	}

	return $doppelt;
}

/**
 * Der Anker einer Dienstzeile.
 *
 * Erste Wahl ist die signature_id: Sie bleibt, wenn davor ein Dienst
 * geloescht wird. Ein selbst angelegter Dienst hat keine - der bekommt die
 * Listenposition, und die gilt nur so lange, wie niemand die Liste
 * umstellt. Das ist der Rueckfall und nicht der Normalfall; fuer den Sprung
 * aus Schritt 4 heraus reicht er, weil der Link beim Anzeigen entsteht und
 * sofort benutzt wird.
 *
 * @param array      $service Dienst, wie er in der Option steht.
 * @param int|string $index   Position in der Liste.
 * @param array      $doppelt Kennungen, die mehrfach vorkommen.
 * @return string Anker ohne Raute.
 */
function dt_consent_service_anchor( $service, $index, $doppelt = array() ) {
	$id = ! empty( $service['signature_id'] )
		? sanitize_key( (string) $service['signature_id'] )
		: '';

	if ( '' !== $id && ! in_array( $id, (array) $doppelt, true ) ) {
		return 'dtc-dienst-' . $id;
	}

	return 'dtc-dienst-' . (string) $index;
}

function dt_consent_render_service_row( $index, $service, $categories, $doppelt = array() ) {
	$get = static function ( $key, $default = '' ) use ( $service ) {
		return isset( $service[ $key ] ) ? $service[ $key ] : $default;
	};

	$lines = static function ( $value ) {
		return is_array( $value ) ? implode( "\n", $value ) : (string) $value;
	};

	$name_base = 'services[' . $index . ']';

	/*
	 * Ist am technischen Teil ueberhaupt etwas eingetragen?
	 *
	 * Davon haengt nur ab, ob er aufgeklappt startet. Ein zugeklapptes
	 * <details> versteckt seine Felder optisch, sie stehen aber im Formular
	 * und werden abgeschickt - hier geht nichts verloren.
	 */
	$technisch_gefuellt = ! empty( $get( 'cookies', array() ) )
		|| ! empty( $get( 'script_handles', array() ) )
		|| ! empty( $get( 'iframe_hosts', array() ) )
		|| ! empty( $get( 'script_hosts', array() ) )
		|| '' !== trim( (string) $get( 'inline_script' ) );
	?>
	<div class="dtc-service-row" id="<?php echo esc_attr( dt_consent_service_anchor( $service, $index, $doppelt ) ); ?>">
		<?php
		/*
		 * Die Kennung des Dienstes wandert unsichtbar durch das Formular.
		 *
		 * Ohne dieses Feld kam sie beim Speichern leer zurueck und wurde aus
		 * dem Namen neu gebildet. Aus "woocommerce-auftragszuordnung" wurde so
		 * beim ersten Speichern "woocommerce-auftragszuordnungsourcebuster" -
		 * derselbe Dienst unter neuer Kennung.
		 *
		 * Zwei Folgen, beide unschoen: Die Konfigurationsversion stieg, obwohl
		 * sich inhaltlich nichts geaendert hatte - alle erteilten
		 * Einwilligungen waren damit ohne Grund ungueltig. Und die
		 * Einrichtungshilfe bot beim naechsten Mal "Zu ... hinzufuegen" mit
		 * einer Kennung an, die es so nicht mehr gab.
		 */
		?>
		<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[id]"
			value="<?php echo esc_attr( $get( 'id' ) ); ?>" />

		<?php
		/*
		 * ─────────────────────────────────────────────────────────────────
		 * JEDER DIENST IST EINGEKLAPPT (Auftrag DT, 25.10.2026)
		 *
		 * BEFUND aus der Durchsicht der Installation auf reihenfolge.info:
		 * „Auf ‚Dienste' steht ‚Was im Banner steht. Diese Angaben liest Ihr
		 * Besucher…' dreimal, einmal je Dienst." Bei zwanzig Diensten
		 * zwanzigmal, dazu je zehn Felder - der Reiter wird zur Wand, und
		 * einen bestimmten Dienst zu finden heisst scrollen und lesen.
		 *
		 * ─────────────────────────────────────────────────────────────────
		 * DREI DINGE, DIE DABEI NICHT PASSIEREN DUERFEN
		 *
		 *   1. KEIN FELD DARF BEIM SPEICHERN VERLORENGEHEN. Ein zugeklapptes
		 *      <details> versteckt seine Felder nur optisch; sie stehen im
		 *      Formular und werden abgeschickt. Das ist der Grund, warum hier
		 *      <details> steht und nicht eine Anzeigeumschaltung per
		 *      JavaScript: Was nicht gerendert wird, kommt auch nicht zurueck.
		 *      ServiceRowTest nagelt es fest.
		 *
		 *   2. KEINE WARNUNG DARF VERSCHWINDEN. Ein Dienst mit einem Mangel
		 *      startet OFFEN - die Meldung steht dann genau dort, wo sie
		 *      vorher stand. Dazu sagt schon die Zusammenfassung, dass etwas
		 *      fehlt, auch wenn jemand die Zeile wieder zuklappt.
		 *
		 *   3. EINE NEUE, LEERE ZEILE MUSS SICHTBAR SEIN. Wer auf „Dienst
		 *      hinzufuegen" drueckt und eine zugeklappte Zeile bekommt, hat
		 *      den Eindruck, es sei nichts passiert.
		 *
		 * Ein doppelt gefuehrter Dienst startet ebenfalls offen: Die Uebersicht
		 * verlinkt ihn ueber seinen Anker, und ein Sprungziel, das zugeklappt
		 * ankommt, fuehrt niemanden irgendwohin.
		 */
		$defects = dt_consent_service_defects( $service, $categories );

		$ist_doppelt = ! empty( $service['signature_id'] )
			&& in_array( sanitize_key( (string) $service['signature_id'] ), (array) $doppelt, true );

		$offen = ! empty( $defects )
			|| '' === trim( (string) $get( 'name' ) )
			|| $ist_doppelt;

		// Die Beschriftung der Kategorie - nicht ihr Kuerzel.
		$kategorie_label = '';

		foreach ( (array) $categories as $kategorie ) {
			if ( isset( $kategorie['slug'] ) && (string) $kategorie['slug'] === (string) $get( 'category' ) ) {
				$kategorie_label = isset( $kategorie['label'] ) ? (string) $kategorie['label'] : '';
				break;
			}
		}
		?>
		<details class="dtc-service-fold"<?php echo $offen ? ' open' : ''; ?>>
			<summary class="dtc-service-summary">
				<strong class="dtc-service-summary__name">
					<?php
					$angezeigter_name = trim( (string) $get( 'name' ) );

					echo '' !== $angezeigter_name
						? esc_html( $angezeigter_name )
						: esc_html__( 'New service', 'dt-pm-consent' );
					?>
				</strong>

				<?php if ( '' !== $kategorie_label ) : ?>
					<span class="description dtc-service-summary__category"><?php echo esc_html( $kategorie_label ); ?></span>
				<?php endif; ?>

				<?php if ( ! empty( $defects ) ) : ?>
					<span class="dtc-service-summary__flag"><?php esc_html_e( 'needs attention', 'dt-pm-consent' ); ?></span>
				<?php endif; ?>
			</summary>

		<?php
		/*
		 * ZWEI GRUPPEN, UND WARUM.
		 *
		 * Bis 0.13.2 standen zehn Felder gleichrangig nebeneinander. Ob ein
		 * Feld im Banner landet oder die Technik steuert, ob es leer bleiben
		 * darf oder nicht, war der Anordnung nicht anzusehen. Bei einem
		 * notwendigen First-Party-Cookie sind sieben der zehn ohne Belang -
		 * und der Betreiber sah trotzdem alle zehn.
		 *
		 * Entfernt wurde nichts: Jedes Feld wird verbraucht. Die vier oben
		 * sind Pflichtangaben nach OH DD Rn. 37 (Anbieter, Zweck,
		 * Funktionsdauer, Drittzugriff), die vier unten sind Voraussetzung
		 * fuer gefordertes VERHALTEN - Blockieren nach Paragraph 25 Abs. 1
		 * und die Loeschung beim Widerruf (AK-19).
		 */
		?>
		<?php if ( ! empty( $defects ) ) : ?>
			<div class="notice notice-warning inline dtc-service-row__defects">
				<?php foreach ( $defects as $defect ) : ?>
					<p>
						<?php echo esc_html( $defect['text'] ); ?>
						<span class="description">(<?php echo esc_html( $defect['beleg'] ); ?>)</span>
					</p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php
		/*
		 * FAB-028: Der Hinweis auf die Eigenauslieferung.
		 *
		 * BEWUSST KEIN MANGEL, sondern ein Hinweis in ruhiger Farbe. Die
		 * Blockade greift ja - eine Warnfarbe fuer etwas, das funktioniert,
		 * entwertet die echten Warnungen daneben.
		 *
		 * Er steht hier und nicht in einer Hilfeseite, weil der Betreiber den
		 * Dienst genau hier vor sich hat. Die Anleitung ist ausklappbar
		 * MITGELIEFERT statt verlinkt: Ein Link auf eine Seite, die es noch
		 * nicht gibt, ist schlechter als kein Link, und eine Anleitung im
		 * Backend funktioniert auch dann, wenn die Website gerade das einzige
		 * ist, was der Betreiber offen hat.
		 */
		$selfhost = dt_consent_service_selfhost_hint( $service );
		?>
		<?php if ( '' !== $selfhost ) : ?>
			<div class="notice notice-info inline dtc-service-row__hint">
				<p><?php echo esc_html( $selfhost ); ?></p>
				<details>
					<summary><?php esc_html_e( 'How to serve the files yourself', 'dt-pm-consent' ); ?></summary>
					<ol>
						<li><?php esc_html_e( 'Open the address listed under "Script hosts" - the Google Fonts CSS file, for instance - in a browser.', 'dt-pm-consent' ); ?></li>
						<li><?php esc_html_e( 'Download the font files linked in it and place them in your theme, usually under /fonts.', 'dt-pm-consent' ); ?></li>
						<li><?php esc_html_e( 'In the CSS file, replace every external address with the local path and include that file in your theme - instead of the provider\'s address.', 'dt-pm-consent' ); ?></li>
						<li><?php esc_html_e( 'Then remove this service here: nothing goes to a third party any more, so no consent is needed.', 'dt-pm-consent' ); ?></li>
					</ol>
					<p class="description">
						<?php esc_html_e( 'Separate plugins offer ready-made packages. Afterwards check the source of your page: the external address must be gone.', 'dt-pm-consent' ); ?>
					</p>
					<?php $howto = dt_consent_howto_url(); ?>
					<?php if ( '' !== $howto ) : ?>
						<p>
							<a href="<?php echo esc_url( $howto ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Detailed instructions', 'dt-pm-consent' ); ?>
							</a>
						</p>
					<?php endif; ?>
				</details>
			</div>
		<?php endif; ?>

		<p class="dtc-service-group__title">
			<strong><?php esc_html_e( 'What the banner says', 'dt-pm-consent' ); ?></strong>
			<span class="description"><?php esc_html_e( 'Your visitor reads these details before deciding.', 'dt-pm-consent' ); ?></span>
		</p>

		<div class="dtc-service-row__grid">
			<label>
				<span><?php esc_html_e( 'Name', 'dt-pm-consent' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[name]"
					value="<?php echo esc_attr( $get( 'name' ) ); ?>" />
			</label>

			<label>
				<span><?php esc_html_e( 'Category', 'dt-pm-consent' ); ?></span>
				<?php
				/*
				 * B-34: DIE AUSWAHL HAT FUER JEDEN GESPEICHERTEN ZUSTAND EINE OPTION.
				 *
				 * Bis 0.37.2 standen hier nur die eingerichteten Kategorien. Ein
				 * Dienst ohne Kategorie oder mit einer, die es nicht mehr gibt, hatte
				 * keine Option; der Browser schickte die erste - "Notwendig" -, und
				 * nach einem Speichern ohne jede Aenderung blockierte der Dienst nicht
				 * mehr. Im Browser nachgestellt: docker/nachweis-kategorie.sh.
				 *
				 * Deshalb: "keine Kategorie" steht immer zur Wahl und ist vorbelegt,
				 * wo nichts gewaehlt ist - auch in einer neuen Zeile. Eine geloeschte
				 * Kategorie bleibt als eigene Option mit ihrem Bezeichner stehen und
				 * wird UNVERAENDERT zurueckgeschickt: Beide blockieren, und der
				 * Fingerabdruck bleibt, was er war. Wo ein Wert fehlt, nimmt die
				 * Auswahl nicht die erste Moeglichkeit, sondern die, die am wenigsten
				 * preisgibt (Handbuchkandidat 48).
				 */
				$gewaehlt  = (string) $get( 'category' );
				$geloescht = '' !== trim( $gewaehlt ) && dt_consent_service_without_valid_category( array( 'category' => $gewaehlt ), $categories );
				?>
				<select name="<?php echo esc_attr( $name_base ); ?>[category]">
					<option value="" <?php selected( trim( $gewaehlt ), '' ); ?>><?php esc_html_e( '- No category assigned (held back, cannot be released) -', 'dt-pm-consent' ); ?></option>
					<?php if ( $geloescht ) : ?>
						<option value="<?php echo esc_attr( $gewaehlt ); ?>" selected="selected">
							<?php
							printf(
								/* translators: %s: Bezeichner der Kategorie, die es nicht mehr gibt. */
								esc_html__( 'Category "%s" no longer exists (held back, cannot be released)', 'dt-pm-consent' ),
								esc_html( $gewaehlt )
							);
							?>
						</option>
					<?php endif; ?>
					<?php foreach ( $categories as $category ) : ?>
						<option value="<?php echo esc_attr( $category['slug'] ); ?>"
							<?php selected( $gewaehlt, $category['slug'] ); ?>>
							<?php echo esc_html( $category['label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>
				<span><?php esc_html_e( 'Provider', 'dt-pm-consent' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[provider]"
					value="<?php echo esc_attr( $get( 'provider' ) ); ?>"
					placeholder="<?php esc_attr_e( 'e.g. Google Ireland Limited', 'dt-pm-consent' ); ?>" />
			</label>

			<label>
				<span><?php esc_html_e( 'Storage period', 'dt-pm-consent' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[duration]"
					value="<?php echo esc_attr( $get( 'duration' ) ); ?>"
					placeholder="<?php esc_attr_e( 'e.g. 2 years', 'dt-pm-consent' ); ?>" />
			</label>
		</div>

		<label class="dtc-service-row__wide">
			<span><?php esc_html_e( 'Purpose', 'dt-pm-consent' ); ?></span>
			<textarea name="<?php echo esc_attr( $name_base ); ?>[purpose]" rows="2"
				placeholder="<?php esc_attr_e( 'Describe it concretely. "Improving the user experience" is not enough.', 'dt-pm-consent' ); ?>">
<?php echo esc_textarea( $get( 'purpose' ) ); ?></textarea>
		</label>

		<label class="dtc-service-row__wide">
			<span><?php esc_html_e( 'Data transfer', 'dt-pm-consent' ); ?></span>
			<textarea name="<?php echo esc_attr( $name_base ); ?>[data_transfer]" rows="2"
				placeholder="<?php esc_attr_e( 'Only what you can back up: what reaches the provider, and when.', 'dt-pm-consent' ); ?>">
<?php echo esc_textarea( $get( 'data_transfer' ) ); ?></textarea>
		</label>

		<p class="dtc-service-row__drittland">
			<?php
			/*
			 * DREI ZUSTAENDE, ALSO KEIN KONTROLLKAESTCHEN (B-33). Bis 0.37.1 stand
			 * hier ein Haekchen - und "keine Angabe" hatte keinen Platz: beim
			 * Speichern wurde daraus "ja". Vorbelegt wird der gespeicherte Wert.
			 */
			$drittland = dt_consent_sanitize_third_country( isset( $service['third_country'] ) ? $service['third_country'] : false );
			$drittland = DT_CONSENT_KEINE_ANGABE === $drittland ? DT_CONSENT_KEINE_ANGABE : ( $drittland ? '1' : '0' );
			?>
			<label>
				<span><?php esc_html_e( 'Transfer to a third country', 'dt-pm-consent' ); ?></span>
				<select name="<?php echo esc_attr( $name_base ); ?>[third_country]">
					<option value="0" <?php selected( $drittland, '0' ); ?>><?php echo esc_html_x( 'no', 'option: transfer to a third country', 'dt-pm-consent' ); ?></option>
					<option value="1" <?php selected( $drittland, '1' ); ?>><?php echo esc_html_x( 'yes', 'option: transfer to a third country', 'dt-pm-consent' ); ?></option>
					<option value="<?php echo esc_attr( DT_CONSENT_KEINE_ANGABE ); ?>" <?php selected( $drittland, DT_CONSENT_KEINE_ANGABE ); ?>><?php echo esc_html_x( 'The provider states nothing about this', 'option: safeguard for the transfer', 'dt-pm-consent' ); ?></option>
				</select>
			</label>
			<?php
			/*
			 * DIE INTERNE MARKE GEHOERT NICHT IN DAS FELD.
			 *
			 * BEFUND DT VOM 25.10.2026, auf Bildschirmfoto 3 der
			 * Verzeichnisseite zu sehen: Hier stand "keine-angabe" roh - ein
			 * deutsches Wort auf einer englischen Oberflaeche, und ein
			 * Bezeichner, der niemandem etwas sagt.
			 *
			 * 18 der 24 Katalogeintraege tragen die Marke als Ländernamen.
			 * Wer einen Dienst uebernimmt, sah sie also fast immer.
			 *
			 * Banner (frontend/banner.php) und Nachweisexport setzen sie
			 * laengst in einen Satz um; nur dieses Feld tat es nicht.
			 *
			 * LEER IST HIER DIE RICHTIGE ANZEIGE, nicht der Satz der beiden
			 * anderen Stellen: Das Feld fragt nach einem Zielland, und "keine
			 * Angabe" IST kein Zielland. Der Platzhalter sagt daneben, was
			 * hineingehoert. Fuer das Blockieren und fuer das Banner sind
			 * leer und Marke dasselbe - banner.php prueft beides zusammen -,
			 * also geht beim Speichern keine Aussage verloren.
			 */
			$drittland_name = (string) $get( 'third_country_name' );
			$ohne_angabe    = dt_consent_is_keine_angabe( $drittland_name );

			if ( $ohne_angabe ) {
				$drittland_name = '';
			}

			/*
			 * DER PLATZHALTER BLEIBT DER NORMALE, UND DAS IST EIN BEFUND AUS
			 * EINEM BILDSCHIRMFOTO.
			 *
			 * Erst stand hier ein eigener Satz fuer diesen Fall - "The
			 * provider states nothing about this". Im Bild der
			 * Verzeichnisseite war davon "The provider states nothir" zu
			 * sehen: Das Feld ist schmal, der Satz passt nicht hinein. Ein
			 * angeschnittener Satz sieht nach einem Fehler aus, und damit
			 * waere die deutsche Marke durch einen englischen Stummel
			 * ersetzt worden - nichts gewonnen.
			 *
			 * Der normale Platzhalter sagt, was hineingehoert, und laedt ein,
			 * das Land nachzutragen. Dass der Anbieter nichts gesagt hat,
			 * steht weiterhin im Banner, in der Cookie-Erklaerung und im
			 * Nachweisexport - dort, wo ganze Saetze Platz haben.
			 */
			?>
			<?php if ( $ohne_angabe ) : ?>
				<?php
				/*
				 * DIE AUSSAGE WIRD MITGETRAGEN, NICHT WEGGEWORFEN.
				 *
				 * Das Feld zeigt die Marke nicht mehr - aber sie darf beim
				 * Speichern nicht verschwinden. Aus "der Anbieter sagt dazu
				 * nichts" wurde sonst ein leeres Feld, und im Nachweisexport
				 * stand in der Spalte "dienst_zielland" nichts statt des
				 * Satzes. Das ist das Dokument fuer eine Aufsichtsbehoerde.
				 *
				 * Gefunden hat das UebernahmeTest, weil dieser Prueffall
				 * absichtlich durch das gerenderte Formular UND den echten
				 * Speicherweg geht. Eine Pruefung nur der Bereinigung waere
				 * gruen geblieben.
				 *
				 * Tippt der Betreiber ein Land, gewinnt sein Text - diese
				 * Zeile traegt nur, was sonst niemand mehr wuesste.
				 */
				?>
				<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[third_country_name_aussage]"
					value="<?php echo esc_attr( DT_CONSENT_KEINE_ANGABE ); ?>" />
			<?php endif; ?>
			<input type="text" name="<?php echo esc_attr( $name_base ); ?>[third_country_name]"
				value="<?php echo esc_attr( $drittland_name ); ?>"
				placeholder="<?php esc_attr_e( 'Destination country, e.g. USA', 'dt-pm-consent' ); ?>" />
		</p>

		<?php
		/*
		 * Die Garantie steht direkt unter dem Drittland - im Banner steht sie
		 * dort auch. B-31: Ohne dieses Feld warf jedes Speichern sie weg.
		 */
		$garantie = (string) $get( 'garantie' );
		?>
		<p class="dtc-service-row__garantie">
			<label>
				<span><?php esc_html_e( 'Safeguard for the transfer', 'dt-pm-consent' ); ?></span>
				<select name="<?php echo esc_attr( $name_base ); ?>[garantie]">
					<option value="" <?php selected( $garantie, '' ); ?>><?php esc_html_e( '- none entered -', 'dt-pm-consent' ); ?></option>
					<?php foreach ( dt_consent_guarantees() as $schluessel => $text ) : ?>
						<option value="<?php echo esc_attr( $schluessel ); ?>" <?php selected( $garantie, $schluessel ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
					<option value="<?php echo esc_attr( DT_CONSENT_KEINE_ANGABE ); ?>" <?php selected( $garantie, DT_CONSENT_KEINE_ANGABE ); ?>><?php echo esc_html_x( 'The provider states nothing about this', 'option: safeguard for the transfer', 'dt-pm-consent' ); ?></option>
				</select>
			</label>
		</p>

		<?php
		/*
		 * AUFGEKLAPPT, WENN DIE MELDUNG AUF DIESE FELDER ZEIGT.
		 *
		 * Zweiter Befund derselben Durchsicht (05.11.2026): Die Meldung
		 * schickt den Betreiber zu diesen Feldern - und genau in dem Fall, in
		 * dem sie erscheint, ist nichts ausgefuellt, also war dieser Block
		 * ZU. Der Hinweis zeigte hinter eine geschlossene Klappe, und das ist
		 * ein halber Hinweis. Seit die Meldung die Felder nicht mehr beim
		 * Namen nennt, ist das Aufklappen sogar das Einzige, was sie zeigt.
		 *
		 * `$technisch_gefuellt` bleibt, was es war - sonst stuende der Block
		 * bei jedem fertigen Dienst unnoetig offen. Dazu kommt nur der eine
		 * Fall, in dem die Meldung hierher zeigt.
		 */
		$zeigt_hierher = false;

		foreach ( $defects as $mangel ) {
			if ( isset( $mangel['key'] ) && 'blocks_nothing' === $mangel['key'] ) {
				$zeigt_hierher = true;
				break;
			}
		}
		?>
		<details class="dtc-service-group" <?php echo ( $technisch_gefuellt || $zeigt_hierher ) ? 'open' : ''; ?>>
			<summary>
				<strong><?php esc_html_e( 'What is blocked and deleted on withdrawal', 'dt-pm-consent' ); ?></strong>
				<?php if ( ! $technisch_gefuellt ) : ?>
					<span class="description">
						&mdash; <?php esc_html_e( 'nothing entered yet: this service is only named, not held back.', 'dt-pm-consent' ); ?>
					</span>
				<?php endif; ?>
			</summary>

		<div class="dtc-service-row__grid">
			<label>
				<span><?php esc_html_e( 'Cookie names (one per line, trailing * allowed)', 'dt-pm-consent' ); ?></span>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[cookies]" rows="3">
<?php echo esc_textarea( $lines( $get( 'cookies', array() ) ) ); ?></textarea>
				<span class="description">
					<?php esc_html_e( 'Without these names, withdrawal cannot delete the cookies.', 'dt-pm-consent' ); ?>
				</span>
				<?php
				/*
				 * DAS HAEKCHEN STEHT AM COOKIEFELD, NICHT IN EINER EIGENEN
				 * ZEILE WEITER UNTEN.
				 *
				 * Es beantwortet genau die Frage, die dieses Feld stellt. Wer
				 * es woanders unterbringt, zwingt den Betreiber, zwischen zwei
				 * Stellen zu springen, um eine Aussage zu treffen.
				 *
				 * ES IST NICHT VORGEWAEHLT, und das ist die ganze Vorsicht
				 * dabei: „Unbekannt" ist nicht „keine". Vorgewaehlt waere es
				 * eine Behauptung des Plugins ueber einen fremden Dienst.
				 */
				?>
				<span class="description" style="margin-top:.4em">
					<label style="font-weight:400">
						<input type="checkbox"
							name="<?php echo esc_attr( $name_base ); ?>[sets_no_cookies]"
							value="1"
							<?php checked( ! empty( $get( 'sets_no_cookies' ) ) ); ?> />
						<?php esc_html_e( 'This service sets no cookies', 'dt-pm-consent' ); ?>
					</label>
					<br />
					<?php esc_html_e( 'Tick this only if the provider documents it. Unknown is not the same as none.', 'dt-pm-consent' ); ?>
				</span>
			</label>

			<label>
				<span><?php esc_html_e( 'Script handles (wp_enqueue_script)', 'dt-pm-consent' ); ?></span>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[script_handles]" rows="3">
<?php echo esc_textarea( $lines( $get( 'script_handles', array() ) ) ); ?></textarea>
			</label>

			<label>
				<span><?php esc_html_e( 'iframe hosts', 'dt-pm-consent' ); ?></span>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[iframe_hosts]" rows="3"
					placeholder="youtube-nocookie.com">
<?php echo esc_textarea( $lines( $get( 'iframe_hosts', array() ) ) ); ?></textarea>
			</label>

			<label>
				<span><?php esc_html_e( 'Script hosts (in post content)', 'dt-pm-consent' ); ?></span>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[script_hosts]" rows="3"
					placeholder="googletagmanager.com">
<?php echo esc_textarea( $lines( $get( 'script_hosts', array() ) ) ); ?></textarea>
				<span class="description">
					<?php esc_html_e( 'For snippets pasted straight into a post or an HTML block. They have no script handle.', 'dt-pm-consent' ); ?>
				</span>
			</label>
		</div>

		<label class="dtc-service-row__wide">
			<span><?php esc_html_e( 'Inline script (tag manager, pixel)', 'dt-pm-consent' ); ?></span>
			<textarea name="<?php echo esc_attr( $name_base ); ?>[inline_script]" rows="4"
				class="dtc-code">
<?php echo esc_textarea( $get( 'inline_script' ) ); ?></textarea>
		</label>
		</details>

		<p class="dtc-service-row__footer">
			<button type="button" class="button-link dtc-remove-service">
				<?php esc_html_e( 'Remove service', 'dt-pm-consent' ); ?>
			</button>
		</p>
		</details>
	</div>
	<?php
}

function dt_consent_render_text_fields( $texts ) {
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="dtc-heading"><?php esc_html_e( 'Heading', 'dt-pm-consent' ); ?></label></th>
			<td><input type="text" id="dtc-heading" name="texts[heading]" class="regular-text"
					value="<?php echo esc_attr( $texts['heading'] ); ?>" /></td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-body"><?php esc_html_e( 'Consent text', 'dt-pm-consent' ); ?></label></th>
			<td>
				<textarea id="dtc-body" name="texts[body]" rows="6" class="large-text">
<?php echo esc_textarea( $texts['body'] ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'Changes to this text increase the configuration version - it is part of what is being consented to.', 'dt-pm-consent' ); ?>
				</p>
				<?php
				/*
				 * EU-4: Der Vorgabetext nennt seit 0.29.0 keine Rechtsnorm
				 * mehr. Bis dahin stand "§ 25 Abs. 1 TDDDG" im Banner jeder
				 * Installation - eine deutsche Vorschrift, und das Plugin
				 * wird in EU und EFTA verkauft. Jeder Staat hat Artikel 5
				 * Abs. 3 der ePrivacy-Richtlinie eigenstaendig umgesetzt.
				 *
				 * Die Angabe ist deshalb nicht verschwunden, sondern
				 * umgezogen: von der Vorgabe, die ueberall gilt, an die
				 * Stelle, an der jemand sitzt, der weiss, in welchem Land
				 * seine Website betrieben wird. Genannt wird nur der
				 * deutsche Fall - weil das der einzige ist, zu dem dieses
				 * Plugin eine belastbare Angabe hat.
				 */
				?>
				<p class="description">
					<?php esc_html_e( 'The default text names the GDPR, not a national provision - those differ by country. Add yours in the field below.', 'dt-pm-consent' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-legal-reference"><?php esc_html_e( 'Legal reference (optional)', 'dt-pm-consent' ); ?></label></th>
			<td>
				<input type="text" id="dtc-legal-reference" name="texts[legal_reference]" class="large-text"
					value="<?php echo esc_attr( $texts['legal_reference'] ); ?>" />
				<p class="description">
					<?php esc_html_e( 'Appears below the consent text. For example Section 25 TDDDG in Germany, Section 165 TKG in Austria.', 'dt-pm-consent' ); ?>
				</p>
				<p class="description">
					<?php esc_html_e( 'Changing it does not ask your visitors again.', 'dt-pm-consent' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-save-label"><?php esc_html_e( 'Label for "Save selection"', 'dt-pm-consent' ); ?></label></th>
			<td><input type="text" id="dtc-save-label" name="texts[save]" class="regular-text"
					value="<?php echo esc_attr( $texts['save'] ); ?>" /></td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-revoke-label"><?php esc_html_e( 'Label of the withdrawal button', 'dt-pm-consent' ); ?></label></th>
			<td><input type="text" id="dtc-revoke-label" name="texts[revoke_label]" class="regular-text"
					value="<?php echo esc_attr( $texts['revoke_label'] ); ?>" /></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Labels for accept / reject', 'dt-pm-consent' ); ?></th>
			<td>
				<p>
					<code><?php echo esc_html( $texts['accept_all'] ); ?></code>
					<code><?php echo esc_html( $texts['reject_all'] ); ?></code>
				</p>
				<p class="description">
					<?php esc_html_e( 'Not editable. Supervisory authorities object to banners in which rejection is renamed, hidden or removed.', 'dt-pm-consent' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-privacy"><?php esc_html_e( 'Privacy policy (URL)', 'dt-pm-consent' ); ?></label></th>
			<td>
				<input type="url" id="dtc-privacy" name="texts[privacy_url]" class="regular-text"
					value="<?php echo esc_attr( $texts['privacy_url'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Leave empty to use the page stored under Settings > Privacy.', 'dt-pm-consent' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="dtc-imprint"><?php esc_html_e( 'Legal notice (URL)', 'dt-pm-consent' ); ?></label></th>
			<td><input type="url" id="dtc-imprint" name="texts[imprint_url]" class="regular-text"
					value="<?php echo esc_attr( $texts['imprint_url'] ); ?>" /></td>
		</tr>
	</table>
	<?php
}

/**
 * Das Archiv als Tabelle.
 *
 * Zweck ist nicht Bedienung, sondern Nachweis: Wenn eine Aufsichtsbehörde
 * fragt, welche Dienste am 12. März genannt wurden und mit welchem Text,
 * steht die Antwort hier.
 */
function dt_consent_render_archive_table() {
	$archive = dt_consent_get_archive();

	if ( empty( $archive ) ) {
		?>
		<p><?php esc_html_e( 'No entries yet.', 'dt-pm-consent' ); ?></p>
		<?php
		return;
	}
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Version', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Point in time (UTC)', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Reason', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Services', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $archive as $entry ) : ?>
				<tr>
					<td><?php echo esc_html( $entry['version'] ); ?></td>
					<td><?php echo esc_html( $entry['timestamp'] ); ?></td>
					<td><?php echo esc_html( dt_consent_archive_reason_label( $entry['reason'] ) ); ?></td>
					<td>
						<?php
						$names = array();

						foreach ( $entry['services'] as $service ) {
							$names[] = $service['name'];
						}

						echo esc_html( empty( $names ) ? '-' : implode( ', ', $names ) );
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
