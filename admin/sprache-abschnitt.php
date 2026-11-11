<?php
/**
 * Der Abschnitt „Sprache des Banners“ im Reiter Banner.
 *
 * Er steht dort und nicht in einem eigenen Reiter, weil ein Betreiber genau
 * dort merkt, dass er an die meisten Texte nicht herankommt: Über dem
 * Abschnitt stehen die fünf Felder, die er ausfüllen kann, und darunter 39
 * Texte, die nur aus einer Übersetzungsdatei kommen.
 *
 * Die Logik liegt in includes/sprachdatei.php; hier steht nur, was der
 * Betreiber sieht, und die zwei Haken, die das Formular abschicken.
 *
 * @package DT_PM_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_dt_consent_sprache_hochladen', 'dt_consent_handle_sprache_hochladen' );
add_action( 'admin_post_dt_consent_sprache_entfernen', 'dt_consent_handle_sprache_entfernen' );

/**
 * Die Seite bei uns, von der die Dateien kommen.
 *
 * Das Plugin ruft diese Adresse NICHT auf. Sie steht als Verweis da, und der
 * Betreiber klickt ihn an. Darauf beruht die Zusage im readme, dass dieses
 * Plugin von sich aus keinen fremden Server anspricht.
 *
 * @since 1.1.7
 *
 * @return string
 */
function dt_consent_sprachen_seite() {
	return 'https://dt-pm.eu/compliance/dt-consent/sprachen/';
}

/**
 * Nimmt eine hochgeladene Übersetzungsdatei an.
 *
 * @since 1.1.7
 *
 * @return void
 */
function dt_consent_handle_sprache_hochladen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_sprache' );

	/*
	 * EIN RUECKSPRUNG AM ENDE UND NICHT SIEBEN DAZWISCHEN.
	 *
	 * Der erste Entwurf hatte eine Hilfsfunktion, die den Rucksprung baute und
	 * selbst ausfuehrte. NonceZusagenTest hat sie zu Recht beanstandet: Wer
	 * dt_consent_form_return_url() ruft, muss selbst Nonce und Rechte geprueft
	 * haben, und einer Hilfsfunktion ist das nicht anzusehen. Jetzt steht die
	 * Pruefung oben, der Rucksprung unten, und dazwischen wird nur ein Grund
	 * gesammelt.
	 */
	$fehler = '';

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce oben geprueft.
	$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Die Teile werden einzeln geprueft, der Inhalt in dt_consent_sprachdatei_pruefen().
	$hochgeladen = isset( $_FILES['sprachdatei'] ) ? (array) $_FILES['sprachdatei'] : array();
	$fehlercode  = isset( $hochgeladen['error'] ) ? (int) $hochgeladen['error'] : UPLOAD_ERR_NO_FILE;

	if ( UPLOAD_ERR_NO_FILE === $fehlercode ) {
		$fehler = 'keine-datei';
	} elseif ( UPLOAD_ERR_OK !== $fehlercode ) {
		$fehler = 'upload-fehler';
	}

	$inhalt = '';

	if ( '' === $fehler ) {
		$zwischendatei = isset( $hochgeladen['tmp_name'] ) ? (string) $hochgeladen['tmp_name'] : '';

		/*
		 * is_uploaded_file() ist hier die eigentliche Wache: Ohne sie liesse
		 * sich ueber tmp_name ein Pfad auf dem Server angeben und dessen
		 * Inhalt ablegen.
		 */
		if ( '' === $zwischendatei || ! is_uploaded_file( $zwischendatei ) ) {
			$fehler = 'upload-fehler';
		} else {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Eine hochgeladene Zwischendatei, kein entfernter Aufruf.
			$gelesen = file_get_contents( $zwischendatei );

			if ( false === $gelesen ) {
				$fehler = 'upload-fehler';
			} else {
				$inhalt = $gelesen;
			}
		}
	}

	if ( '' === $fehler ) {
		$ergebnis = dt_consent_sprachdatei_ablegen( $kennung, $inhalt );

		if ( is_wp_error( $ergebnis ) ) {
			$fehler = $ergebnis->get_error_code();
		}
	}

	$args = '' === $fehler
		? array( 'sprache_abgelegt' => $kennung )
		: array( 'sprache_fehler' => $fehler );

	wp_safe_redirect( dt_consent_form_return_url( 'banner', $args ) );

	exit;
}

/**
 * Nimmt eine abgelegte Übersetzungsdatei wieder weg.
 *
 * @since 1.1.7
 *
 * @return void
 */
function dt_consent_handle_sprache_entfernen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_sprache' );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce eine Zeile darueber geprueft.
	$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';

	$args = dt_consent_sprachdatei_entfernen( $kennung )
		? array( 'sprache_entfernt' => $kennung )
		: array( 'sprache_fehler' => 'nicht-entfernt' );

	wp_safe_redirect( dt_consent_form_return_url( 'banner', $args ) );

	exit;
}

/**
 * Der Satz, der zu einer Fehlerkennung gehört.
 *
 * WARUM DIE SÄTZE HIER ÜBERHAUPT NOCH EINMAL GEBRAUCHT WERDEN: Nach dem
 * Hochladen wird umgeleitet, damit kein Neuladen die Datei ein zweites Mal
 * schickt. Durch die Umleitung kommt nur die Fehlerkennung, nicht der Satz.
 *
 * BERICHTIGUNG ZUR DURCHSICHT ZU 1.1.7: Hier standen sechs dieser Sätze
 * wörtlich ein zweites Mal, und der Kommentar darüber behauptete das
 * Gegenteil. Jetzt werden sie bei includes/sprachdatei.php erfragt — dort
 * entstehen sie. Hier stehen nur noch die drei, die beim Hochladen selbst
 * entstehen, und einer für die beiden Ordner-Kennungen.
 *
 * Der Ordner-Satz ist bewusst ein anderer und keine Kopie: Die Meldung aus
 * includes/sprachdatei.php nennt den Pfad, und den gibt es nach der Umleitung
 * nicht mehr.
 *
 * @since 1.1.7
 *
 * @param string $kennung Fehlerkennung.
 * @return string
 */
function dt_consent_sprache_fehlersatz( $kennung ) {
	switch ( $kennung ) {
		case 'keine-datei':
			return __( 'No file was selected.', 'dt-pm-consent' );

		case 'upload-fehler':
			return __( 'The file did not arrive completely. Please try again.', 'dt-pm-consent' );

		case 'nicht-entfernt':
			return __( 'The file could not be removed.', 'dt-pm-consent' );

		case 'dt_consent_ordner_fehlt':
		case 'dt_consent_ordner_gesperrt':
			return __( 'This plugin may not write to the folder WordPress reads translations from. Ask your hosting, or copy the file there yourself.', 'dt-pm-consent' );
	}

	$satz = dt_consent_sprachdatei_fehlersatz( $kennung );

	if ( '' !== $satz ) {
		return $satz;
	}

	return __( 'The file was not accepted.', 'dt-pm-consent' );
}

/**
 * Zeichnet den Abschnitt.
 *
 * @since 1.1.7
 *
 * @return void
 */
function dt_consent_render_sprache_abschnitt() {
	$lage     = dt_consent_sprachlage();
	$sprachen = dt_consent_angebotene_sprachen();
	$ordner   = dt_consent_sprachordner();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nur Rueckmeldungen aus dem eigenen Redirect, keine Aenderung.
	$fehler   = isset( $_GET['sprache_fehler'] ) ? sanitize_text_field( wp_unslash( $_GET['sprache_fehler'] ) ) : '';
	$abgelegt = isset( $_GET['sprache_abgelegt'] ) ? sanitize_text_field( wp_unslash( $_GET['sprache_abgelegt'] ) ) : '';
	$entfernt = isset( $_GET['sprache_entfernt'] ) ? sanitize_text_field( wp_unslash( $_GET['sprache_entfernt'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	?>
	<h2><?php esc_html_e( 'Language of the banner', 'dt-pm-consent' ); ?></h2>

	<?php if ( '' !== $fehler ) : ?>
		<div class="notice notice-error inline">
			<p><?php echo esc_html( dt_consent_sprache_fehlersatz( $fehler ) ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $abgelegt ) : ?>
		<div class="notice notice-success inline">
			<p>
				<?php
				printf(
					/* translators: %s: name of the language. */
					esc_html__( 'The translation for %s is in place. The banner uses it from the next page view.', 'dt-pm-consent' ),
					esc_html( isset( $sprachen[ $abgelegt ] ) ? $sprachen[ $abgelegt ] : $abgelegt )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $entfernt ) : ?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'The translation was removed.', 'dt-pm-consent' ); ?></p>
		</div>
	<?php endif; ?>

	<p>
		<?php
		if ( 'urtext' === $lage['quelle'] ) {
			esc_html_e( 'This website runs in English, and so does the banner.', 'dt-pm-consent' );
		} elseif ( 'datei' === $lage['quelle'] ) {
			printf(
				/* translators: %s: name of the language. */
				esc_html__( 'The banner speaks %s, from a translation placed here.', 'dt-pm-consent' ),
				'<strong>' . esc_html( $lage['name'] ) . '</strong>'
			);
		} else {
			printf(
				/* translators: %s: name of the language. */
				esc_html__( 'This website runs in %s, but no translation for it is available. The banner therefore speaks English - except for the five fields below, which you can write yourself.', 'dt-pm-consent' ),
				'<strong>' . esc_html( $lage['name'] ) . '</strong>'
			);
		}
		?>
	</p>

	<p class="description">
		<?php
		printf(
			/* translators: %s: link to the download page. */
			esc_html__( 'Five texts of the banner are yours to write, below. Everything else - the two buttons, the categories, the details per service - comes from a translation file. You can download ours at %s and place it here.', 'dt-pm-consent' ),
			'<a href="' . esc_url( dt_consent_sprachen_seite() ) . '" target="_blank" rel="noopener">dt-pm.eu</a>'
		);
		?>
	</p>

	<table class="widefat striped" style="max-width: 46em;">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Language', 'dt-pm-consent' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Placed here', 'dt-pm-consent' ); ?></th>
				<th scope="col"></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $sprachen as $kennung => $name ) : ?>
			<?php $liegt = file_exists( $ordner . '/' . dt_consent_sprachdatei_name( $kennung ) ); ?>
			<tr>
				<td>
					<?php echo esc_html( $name ); ?>
					<code><?php echo esc_html( $kennung ); ?></code>
				</td>
				<td>
					<?php
					if ( $liegt ) {
						esc_html_e( 'yes', 'dt-pm-consent' );
					} else {
						echo '&mdash;';
					}
					?>
				</td>
				<td>
					<?php if ( $liegt ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="dt_consent_sprache_entfernen" />
							<input type="hidden" name="kennung" value="<?php echo esc_attr( $kennung ); ?>" />
							<?php wp_nonce_field( 'dt_consent_sprache' ); ?>
							<button type="submit" class="button-link delete"><?php esc_html_e( 'Remove', 'dt-pm-consent' ); ?></button>
						</form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="margin-top: 1em;">
		<input type="hidden" name="action" value="dt_consent_sprache_hochladen" />
		<?php wp_nonce_field( 'dt_consent_sprache' ); ?>

		<p>
			<label for="dtc-sprache-kennung"><?php esc_html_e( 'Language', 'dt-pm-consent' ); ?></label>
			<?php
			/*
			 * DIE LISTE WIRD NICHT HIER GEBAUT, und das ist das Ergebnis von
			 * zwei Befunden in Folge. Der zweite Durchgang der Durchsicht fand,
			 * dass hier gegen die Sprache der Website verglichen wurde statt
			 * gegen die passende angebotene - auf einer Website in es_MX stand
			 * dadurch Deutsch vorausgewaehlt. Der dritte fand, dass der
			 * Platzhalter fehlte, der die Behebung ueberhaupt erst wirksam
			 * macht: Eine Auswahlliste ohne Platzhalter hat immer etwas
			 * ausgewaehlt.
			 *
			 * Beide Male war das Beschreibende richtig und die Oberflaeche
			 * falsch, und beide Male hielt kein Prueffall die Stelle - was hier
			 * steht, laesst sich zurueckdrehen, ohne dass einer der Faelle rot
			 * wird. Deshalb entscheidet jetzt
			 * dt_consent_sprachdatei_auswahl() in includes/sprachdatei.php,
			 * und hier wird nur noch gezeichnet.
			 */
			?>
			<select id="dtc-sprache-kennung" name="kennung" required>
				<?php foreach ( dt_consent_sprachdatei_auswahl() as $eintrag ) : ?>
					<option
						value="<?php echo esc_attr( $eintrag['wert'] ); ?>"
						<?php selected( $eintrag['gewaehlt'] ); ?>
						<?php disabled( $eintrag['platzhalter'] ); ?>
					>
						<?php echo esc_html( $eintrag['name'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="dtc-sprachdatei" class="screen-reader-text"><?php esc_html_e( 'Translation file', 'dt-pm-consent' ); ?></label>
			<input type="file" id="dtc-sprachdatei" name="sprachdatei" accept=".mo" />

			<button type="submit" class="button"><?php esc_html_e( 'Upload translation', 'dt-pm-consent' ); ?></button>
		</p>

		<p class="description">
			<?php
			printf(
				/* translators: %s: path of the folder WordPress reads translations from. */
				esc_html__( 'The file is stored in %s - the folder WordPress reads first. Should WordPress.org deliver a translation of its own later, it replaces this one. That is intended: it covers more than ours.', 'dt-pm-consent' ),
				'<code>' . esc_html( $ordner ) . '</code>'
			);
			?>
		</p>
	</form>
	<?php
}
