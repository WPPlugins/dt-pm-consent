<?php
/**
 * Die Seite "Prüfung" (AK-58, AK-59).
 *
 * Eine eigene Seite und kein weiterer Abschnitt der Einrichtungshilfe - weil
 * es eine andere Aufgabe zu einer anderen Zeit ist. Die Einrichtungshilfe
 * bedient man einmal. Diese Seite bedient man in einem Jahr elfmal wieder,
 * und dann soll sie kurz sein.
 *
 * Zur Sprache gilt AK-55 wie überall: kein Begriff, der Entwicklerwissen
 * voraussetzt, ohne ihn zu erklären.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_dt_consent_run_scan', 'dt_consent_handle_run_scan' );
add_action( 'admin_post_dt_consent_dismiss_scan', 'dt_consent_handle_dismiss_scan' );
add_action( 'admin_notices', 'dt_consent_render_scan_reminder' );

/**
 * Führt die Prüfung aus und speichert den Bericht.
 *
 * Was hier NICHT passiert: Es wird kein Dienst angelegt, keiner geändert und
 * keiner gelöscht. Die Prüfung ist ein lesender Vorgang mit einem
 * Ergebnisbericht - dieselbe Trennung wie in der Einrichtungshilfe zwischen
 * "vorgeschlagen" und "gilt" (AK-46).
 */
function dt_consent_handle_run_scan() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_run_scan' );

	dt_consent_run_scan();

	wp_safe_redirect( dt_consent_tab_url( 'pruefung', array( 'scan' => 'done' ) ) );

	exit;
}

/**
 * Die Felder, die das Erinnerungsformular ausgibt UND die Verarbeitung liest.
 *
 * Als Positivliste an einer Stelle (Handbuch Regel 2.3), und der Test in
 * ScanTest vergleicht das tatsächlich ausgegebene Formular dagegen.
 *
 * Der Grund steht in Handbuch Regel 2.11: Drei Fehler dieses Projekts in
 * Folge lagen zwischen Formular und Verarbeitung. Jedes Mal war beides für
 * sich richtig, und jedes Mal war kein Test der Suite je durch ein Formular
 * gegangen. Der teuerste davon - eine Zuordnung, die stillschweigend nichts
 * tat - wurde nicht durch Nachdenken gefunden, sondern dadurch, dass jemand
 * das gerenderte Formular ansah.
 */
function dt_consent_scan_reminder_fields() {
	return array( 'action', 'back' );
}

/**
 * Klickt die Erinnerung für DT_CONSENT_SCAN_SNOOZE_DAYS Tage weg (AK-59).
 */
function dt_consent_handle_dismiss_scan() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'dt-pm-consent' ) );
	}

	check_admin_referer( 'dt_consent_dismiss_scan' );

	update_option( 'dt_consent_scan_dismissed', time() );

	// dt_consent_resolve_tab() prueft gegen die Positivliste der Tabs; ein
	// erfundener Wert landet auf der Uebersicht statt auf einer leeren Seite.
	$back = dt_consent_resolve_tab( isset( $_POST['back'] ) ? sanitize_key( wp_unslash( $_POST['back'] ) ) : '' );

	wp_safe_redirect( dt_consent_tab_url( $back ) );

	exit;
}

/**
 * Die Erinnerung (AK-59).
 *
 * Sie erscheint ausschließlich auf den Seiten dieses Plugins. Ein Plugin, das
 * seine Hinweise über den ganzen Adminbereich streut, verstößt gegen
 * Richtlinie 11 des WordPress-Verzeichnisses - und geht seinen Anwendern zu
 * Recht auf die Nerven.
 */
function dt_consent_render_scan_reminder() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nur Anzeigeentscheidung, keine Aktion.
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( ! dt_consent_is_own_admin_page( $page ) ) {
		return;
	}

	/*
	 * NICHT AUF DER SEITE ZUR KAUFFASSUNG (1.2.1).
	 *
	 * Ihre Kennung beginnt mit "dt-consent-", deshalb zaehlt
	 * dt_consent_is_own_admin_page() sie zu den eigenen Seiten - zu Recht,
	 * sie ist eine. Nur ist sie die einzige, auf der nichts einzustellen ist:
	 * ein Text, ein Verweis, ein Knopf.
	 *
	 * Ein oranger Kasten darueber, der zu einer Pruefung auffordert, waere
	 * dort schlicht im Weg. Gemeldet hat es die Durchsicht durch ein anderes
	 * Modell am 15.11.2026.
	 */
	if ( dt_consent_kauffassung_seite_slug() === $page ) {
		return;
	}

	/*
	 * NICHT IM GEFUEHRTEN ABLAUF (0.33.1).
	 *
	 * Der Ablauf ist ein Weg mit vier Schritten, und der erste sagt genau
	 * eine Sache: Oeffne deine Website, dann steht die Liste hier. Dieser
	 * Hinweis stand bis 0.33.1 darueber - auf allen vier Schritten, ganz oben,
	 * mit einem eigenen Knopf "Jetzt pruefen".
	 *
	 * Gemessen im Vorlauf vom 11.09.2026: Er war das dritte konkurrierende
	 * Angebot auf Schritt 1 und die Stelle des ersten Zoegerns - scannen,
	 * browsen oder erst den Sammler einschalten? Ein Assistent, der drei Wege
	 * nebeneinanderstellt und keinen davon zum ersten erklaert, fuehrt nicht.
	 *
	 * Er verschwindet nicht, er steht nur nicht im Weg: Auf den Reitern
	 * erscheint er weiter, und der Ablauf endet ohnehin auf der Uebersicht.
	 */
	$tab = dt_consent_resolve_tab( $tab );

	/*
	 * Nicht auf der Einrichtung und nicht auf der Prüfung.
	 *
	 * Seit 1.1.0 ist der Ablauf ein Reiter und keine eigene Seite mehr, also
	 * ist auch diese Abfrage eine Reiterabfrage. Vorher stand sie oben und
	 * verglich den Seiten-Slug - an zwei Stellen dieselbe Frage, in zwei
	 * verschiedenen Begriffen.
	 *
	 * Auf der Prüfung selbst wäre der Hinweis ohnehin überflüssig: Dort steht
	 * der Knopf.
	 */
	if ( DT_CONSENT_ABLAUF_TAB === $tab || 'pruefung' === $tab ) {
		return;
	}

	$last = dt_consent_last_scan();
	$time = null === $last ? 0 : (int) $last['time'];

	if ( ! dt_consent_scan_reminder_is_due( $time, get_option( 'dt_consent_scan_dismissed', 0 ), time() ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<?php if ( 0 === $time ) : ?>
				<?php esc_html_e( 'Your setup has never been scanned. A scan compares what your website loads today with what is in your service list.', 'dt-pm-consent' ); ?>
			<?php else : ?>
				<?php
				printf(
					/* translators: %s: Datum der letzten Prüfung. */
					esc_html__( 'Your setup was last scanned on %s. Since then a plugin update may have brought along a new third-party service.', 'dt-pm-consent' ),
					esc_html( dt_consent_scan_format_date( $time ) )
				);
				?>
			<?php endif; ?>
		</p>
		<p>
			<a href="<?php echo esc_url( dt_consent_tab_url( 'pruefung' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Scan now', 'dt-pm-consent' ); ?>
			</a>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
				<input type="hidden" name="action" value="dt_consent_dismiss_scan" />
				<input type="hidden" name="back" value="<?php echo esc_attr( $tab ); ?>" />
				<?php wp_nonce_field( 'dt_consent_dismiss_scan' ); ?>
				<button type="submit" class="button-link" style="margin-left:1em">
					<?php esc_html_e( 'Remind me later', 'dt-pm-consent' ); ?>
				</button>
			</form>
		</p>
	</div>
	<?php
}

function dt_consent_scan_format_date( $time ) {
	return date_i18n( get_option( 'date_format', 'd.m.Y' ), (int) $time );
}

function dt_consent_render_scan_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$last = dt_consent_last_scan();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nur Anzeigeentscheidung.
	$just_ran = isset( $_GET['scan'] ) && 'done' === $_GET['scan'];
	?>
		<h2><?php esc_html_e( 'Scan', 'dt-pm-consent' ); ?></h2>

		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'Compares what your website loads with your service list and with the last scan. It changes nothing.', 'dt-pm-consent' ); ?>
		</p>

		<div class="notice notice-info inline">
			<p>
				<strong><?php esc_html_e( 'For the scan to see anything, it has to be given something to see.', 'dt-pm-consent' ); ?></strong>
				<?php esc_html_e( 'Visit your shop first while logged in - home page, product, cart, checkout. Payment services often appear only at the checkout.', 'dt-pm-consent' ); ?>
			</p>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dt_consent_run_scan" />
			<?php wp_nonce_field( 'dt_consent_run_scan' ); ?>
			<?php submit_button( __( 'Run scan now', 'dt-pm-consent' ) ); ?>
		</form>

		<?php if ( null === $last ) : ?>
			<div class="notice notice-warning inline">
				<p><?php esc_html_e( 'No scan report is available yet.', 'dt-pm-consent' ); ?></p>
			</div>
			<?php
			return;
		endif;
		?>

		<?php if ( $just_ran ) : ?>
			<div class="notice notice-success inline">
				<p><?php esc_html_e( 'The scan has completed. The report is below.', 'dt-pm-consent' ); ?></p>
			</div>
		<?php endif; ?>

		<h3>
			<?php
			printf(
				/* translators: %s: Datum. */
				esc_html__( 'Report of %s', 'dt-pm-consent' ),
				esc_html( dt_consent_scan_format_date( $last['time'] ) )
			);
			?>
		</h3>

		<?php dt_consent_render_scan_changes( $last ); ?>
		<?php dt_consent_render_scan_stale_origins(); ?>
		<?php dt_consent_render_scan_open( $last ); ?>
	<?php
}

/**
 * Der Änderungsteil des Berichts.
 */
function dt_consent_render_scan_changes( $report ) {
	if ( ! empty( $report['first'] ) ) {
		?>
		<div class="notice notice-info inline">
			<p>
				<?php esc_html_e( 'That was the first scan. It recorded today\'s state; comparison starts with the next one. Whatever is already open is listed further down.', 'dt-pm-consent' ); ?>
			</p>
		</div>
		<?php
		return;
	}

	$counts = $report['counts'];

	if ( 0 === (int) $counts['new'] && 0 === (int) $counts['gone'] ) {
		?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'Nothing has changed since the last scan.', 'dt-pm-consent' ); ?></p>
		</div>
		<?php
		return;
	}

	$labels = array(
		'scripts' => __( 'Scripts', 'dt-pm-consent' ),
		'hosts'   => __( 'External servers', 'dt-pm-consent' ),
		'cookies' => __( 'Cookies', 'dt-pm-consent' ),
	);

	if ( (int) $counts['new'] > 0 ) {
		?>
		<h3><?php esc_html_e( 'New since the last scan', 'dt-pm-consent' ); ?></h3>
		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'This is the part that needs a decision. Check in the setup assistant whether a service has to be created for it.', 'dt-pm-consent' ); ?>
		</p>
		<?php
		dt_consent_render_scan_list( $report['changes'], 'new', $labels, dt_consent_scan_origin_hints( $report['changes'] ) );
	}

	if ( (int) $counts['gone'] > 0 ) {
		?>
		<h3><?php esc_html_e( 'Not seen this time', 'dt-pm-consent' ); ?></h3>
		<p class="description" style="max-width:52em">
			<strong><?php esc_html_e( 'That does not mean it is gone.', 'dt-pm-consent' ); ?></strong>
			<?php esc_html_e( 'It did not appear this time - perhaps you did not visit the checkout. The plugin deletes nothing by itself.', 'dt-pm-consent' ); ?>
		</p>
		<?php
		dt_consent_render_scan_list( $report['changes'], 'gone', $labels );
	}
}

function dt_consent_render_scan_list( $changes, $key, $labels, $hinweise = array() ) {
	?>
	<table class="widefat striped">
		<tbody>
		<?php foreach ( $labels as $kind => $label ) : ?>
			<?php
			// Einzeilig und mit geschweiften Klammern: In der
			// Doppelpunkt-Schreibweise steht zwischen "continue;" und
			// "endif;" noch der Zeilenumbruch als Ausgabe - eine Anweisung,
			// die nie erreicht wird. Die statische Pruefung meldet das zu
			// Recht.
			if ( empty( $changes[ $kind ][ $key ] ) ) {
				continue;
			}
			?>
			<tr>
				<th style="width:12em"><?php echo esc_html( $label ); ?></th>
				<td>
					<?php if ( empty( $hinweise[ $kind ] ) ) : ?>
						<?php foreach ( $changes[ $kind ][ $key ] as $name ) : ?>
							<code style="margin-right:.75em"><?php echo esc_html( $name ); ?></code>
						<?php endforeach; ?>
					<?php else : ?>
						<?php
						/*
						 * Mit Hinweis eine Zeile je Fund: Ein Name und ein
						 * Satz nebeneinander in einer Wolke aus Chips liest
						 * niemand mehr.
						 */
						?>
						<ul style="margin:0">
							<?php foreach ( $changes[ $kind ][ $key ] as $name ) : ?>
								<li>
									<code><?php echo esc_html( $name ); ?></code>
									<?php if ( ! empty( $hinweise[ $kind ][ $name ] ) ) : ?>
										<span class="description">&mdash; <?php echo esc_html( $hinweise[ $kind ][ $name ] ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Die Herkunft zu den neu aufgetauchten Cookies.
 *
 * WARUM DAS BEIM ANZEIGEN PASSIERT UND NICHT IM BERICHT
 *
 * Der Bericht wird gespeichert und spaeter wieder gelesen. Die Herkunft
 * dagegen aendert sich, sobald eine neue Suche laeuft. Ein im Bericht
 * eingefrorener Fundort waere beim naechsten Ansehen womoeglich falsch -
 * hier steht immer der aktuelle Kenntnisstand.
 *
 * Der haeufigste Grund fuer ein neu auftauchendes Cookie ist eine neu
 * installierte oder aktualisierte Erweiterung. Genau diese Verbindung
 * herzustellen ist der Zweck: Aus "neu: pwb_marke" wird "neu: pwb_marke -
 * stammt aus Perfect WooCommerce Brands".
 */
function dt_consent_scan_origin_hints( $changes ) {
	$hinweise = array();

	if ( ! empty( $changes['cookies']['new'] ) ) {
		$origins = dt_consent_cookie_origins();
		$je_cookie = array();

		foreach ( $changes['cookies']['new'] as $name ) {
			$je_cookie[ (string) $name ] = dt_consent_origin_hint( $name, $origins );
		}

		$hinweise['cookies'] = $je_cookie;
	}

	/*
	 * NEUE FREMDSERVER BEIM NAMEN NENNEN, WO WIR SIE KENNEN (seit 0.33.0).
	 *
	 * Der Bericht meldete bisher jeden neuen Server gleich - als Fund ohne
	 * Zuordnung. Ein Betreiber, der `fonts.gstatic.com` liest, hat diesen
	 * Server nie eingerichtet; er hat ein Plugin installiert, und das laedt
	 * von dort. Er sucht den Namen dann in einer Liste, in der er nicht
	 * vorkommt.
	 *
	 * Das Feld `bringt_mit` im Katalog haelt fest, was ein bekannter Dienst
	 * ausser seinem eigenen Server noch nachlaedt. Steht der Fund dort, sagt
	 * der Bericht, wozu er gehoert.
	 *
	 * Kein Eintrag heisst: weiter wie bisher. Ein leerer Hinweis fuehrt in
	 * dt_consent_render_scan_list() zur bisherigen Darstellung.
	 */
	if ( ! empty( $changes['hosts']['new'] ) ) {
		$je_host = array();

		foreach ( $changes['hosts']['new'] as $host ) {
			$je_host[ (string) $host ] = dt_consent_brought_host_hint( $host );
		}

		// Nur aufnehmen, wenn wenigstens einer zugeordnet werden konnte -
		// sonst zwaenge eine Liste aus leeren Hinweisen die Darstellung
		// unnoetig in die zeilenweise Form.
		if ( '' !== implode( '', $je_host ) ) {
			$hinweise['hosts'] = $je_host;
		}
	}

	return $hinweise;
}

/**
 * Fundorte, deren Erweiterung nicht mehr installiert ist.
 *
 * Es ist die einzige Stelle, an der dieses Plugin von sich aus sagen kann,
 * dass eine Konfiguration veraltet ist: Ein Dienst, dessen Erweiterung
 * deinstalliert wurde, blockiert weiter etwas, das gar nicht mehr geladen
 * wird. Das faellt sonst nie jemandem auf.
 *
 * Geloescht wird auch hier nichts. Die Sammlung wird ergaenzt und nie neu
 * bewertet - ein alter Fund bleibt also stehen, und daraus folgt keine
 * Erlaubnis, an der Konfiguration des Betreibers zu drehen.
 */
function dt_consent_render_scan_stale_origins() {
	$veraltet = dt_consent_stale_origins(
		dt_consent_cookie_origins(),
		dt_consent_installed_extension_folders()
	);

	if ( empty( $veraltet ) ) {
		return;
	}
	?>
	<h3><?php esc_html_e( 'Extension no longer installed', 'dt-pm-consent' ); ?></h3>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'The origin search had determined a location for these cookies. The extension they were found in no longer exists on your installation.', 'dt-pm-consent' ); ?>
	</p>
	<table class="widefat striped" style="max-width:52em">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Cookie', 'dt-pm-consent' ); ?></th>
				<th><?php esc_html_e( 'Was in', 'dt-pm-consent' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $veraltet as $zeile ) : ?>
				<tr>
					<td><code><?php echo esc_html( $zeile['name'] ); ?></code></td>
					<td><?php echo esc_html( $zeile['label'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description" style="max-width:52em">
		<?php esc_html_e( 'A service registered for it probably blocks something that no longer loads. The plugin removes nothing by itself.', 'dt-pm-consent' ); ?>
		<strong><?php esc_html_e( 'Check first whether the cookie still appears:', 'dt-pm-consent' ); ?></strong>
		<?php esc_html_e( 'The collection is only added to, so an old finding stays. Empty it above and visit your shop again.', 'dt-pm-consent' ); ?>
	</p>
	<?php
}

/**
 * Der Teil, der unabhängig von jeder Änderung offen ist.
 *
 * Ohne ihn meldete der Bericht "keine Änderungen", während seit dem ersten Tag
 * drei Dienste fehlen. "Unverändert" und "in Ordnung" sind nicht dasselbe.
 */
function dt_consent_render_scan_open( $report ) {
	$open  = $report['open'];
	// Berichte von vor 0.37.3 kennen den Schluessel nicht.
	$ohne_kategorie = isset( $open['uncategorised'] ) ? (int) $open['uncategorised'] : 0;
	$total          = (int) $open['scripts'] + (int) $open['addressable'] + (int) $open['unreachable'] + (int) $open['cookies'] + $ohne_kategorie;
	?>
	<h3><?php esc_html_e( 'Open - regardless of whether anything has changed', 'dt-pm-consent' ); ?></h3>
	<?php if ( 0 === $total ) { ?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'Everything that was found is assigned to a service.', 'dt-pm-consent' ); ?></p>
		</div>
		<?php
		// Gleicher Grund wie oben: Nach "return;" folgte in der
		// Doppelpunkt-Schreibweise noch Ausgabe, die nie erreicht wird.
		return;
	}
	?>

	<table class="widefat striped">
		<tbody>
			<tr>
				<th style="width:22em"><?php esc_html_e( 'Scripts without a service', 'dt-pm-consent' ); ?></th>
				<td><?php echo esc_html( (string) (int) $open['scripts'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'External servers without a service', 'dt-pm-consent' ); ?></th>
				<td><?php echo esc_html( (string) (int) $open['addressable'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'External servers the plugin cannot hold back', 'dt-pm-consent' ); ?></th>
				<td><?php echo esc_html( (string) (int) $open['unreachable'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Cookies that no service explains', 'dt-pm-consent' ); ?></th>
				<td><?php echo esc_html( (string) (int) $open['cookies'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Services without a valid category - held back, never releasable', 'dt-pm-consent' ); ?></th>
				<td><?php echo esc_html( (string) $ohne_kategorie ); ?></td>
			</tr>
		</tbody>
	</table>

	<p>
		<a href="<?php echo esc_url( dt_consent_tab_url( DT_CONSENT_ABLAUF_TAB ) ); ?>" class="button">
			<?php esc_html_e( 'Edit in the setup assistant', 'dt-pm-consent' ); ?>
		</a>
	</p>
	<?php
}
