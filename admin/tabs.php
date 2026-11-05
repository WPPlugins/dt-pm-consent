<?php
/**
 * Die Tab-Leiste des Backends.
 *
 * WARUM ES DIESE DATEI GIBT
 *
 * Bis 0.9.0 hatte das Plugin drei Menüpunkte, und der erste davon stapelte
 * vier verschiedene Themen auf einer langen Seite: die Dienste-Liste, die
 * Bannertexte, die Einwilligungsdauer und das Nachweisarchiv. Wer die Texte
 * ändern wollte, scrollte an fünfzig Dienste-Zeilen vorbei.
 *
 * Ab 1.0 gibt es einen Menüpunkt und eine Tab-Leiste. Die Reihenfolge folgt
 * dem Arbeitsablauf, nicht der Technik:
 *
 *   Übersicht → Einrichtung → Prüfung → Dienste → Banner → Nachweis
 *   \________ was ist los? ________/   \_ was gilt? _/    \_ Beleg _/
 *
 * Vorne steht, was man oft tut, hinten, was man einmal einstellt.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * AB 1.1.0: EIN WEG, NICHT ZWEI (Entscheidung DT, 25.10.2026)
 *
 * Bis 1.0.17 hatte das Plugin zwei Benutzerführungen nebeneinander: diese
 * Leiste UND Einträge in der Seitenleiste - die geführte Einrichtung in der
 * freien Fassung, dazu acht weitere, sobald die Kauffassung lief. Vierzehn
 * Bildschirme auf zwei Wegen.
 *
 * Schlimmer als die Zahl war die Doppelung. Die geführte Einrichtung ruft
 * **dieselben Renderer** auf wie der Reiter „Analyse" - dt_consent_setup_rows(),
 * dt_consent_render_setup_table(), dt_consent_render_cookie_table(). Wer den
 * einen Weg ging, sah dieselbe Fundliste wie auf dem anderen, nur anders
 * verpackt. Und „Gestaltung" der Kauffassung und „Banner" hier waren zweimal
 * dasselbe Thema an zwei Stellen.
 *
 * Jetzt: ein Menüpunkt, eine Leiste. Der Reiter „Analyse" ist fort - was er
 * zeigte, zeigen Schritt 1 und 2 der Einrichtung. Die Kauffassung baut keine
 * eigenen Menüeinträge mehr, sondern hängt sich über die Nähte unten an die
 * Reiter, zu denen sie gehört.
 *
 * DIE GEFÄHRLICHE STELLE
 *
 * Dienste, Texte und Einwilligungsdauer lagen bisher in EINEM Formular mit
 * EINEM Speichern-Knopf. Auf zwei Tabs verteilt heißt das: Beim Speichern der
 * Bannertexte kommen keine Dienste mit. Ein Handler, der stumpf schreibt, was
 * er im Formular findet, hätte damit die gesamte Dienste-Liste gelöscht - und
 * mit ihr die Grundlage des Nachweisarchivs.
 *
 * Deshalb meldet jedes Formular über ein verstecktes Feld, welche Abschnitte
 * es überhaupt enthält (dt_consent_submitted_sections). Was nicht gemeldet
 * wird, bleibt unangetastet. Die Positivliste steht an einer Stelle, und ein
 * Test schickt beide Formulare einzeln ab.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Die Reiter, die diese Fassung selbst mitbringt.
 *
 * 'group' teilt die Leiste optisch: erst der Betrieb, dann die Einstellungen.
 * Die Trennung ist eine Anzeigehilfe, keine Berechtigungsgrenze.
 *
 * Getrennt von dt_consent_admin_tabs(), damit die Zusicherung unten beide
 * gegeneinander halten kann. Eine Erweiterung darf anhängen; was hier steht,
 * steht fest.
 *
 * @return array<string, array<string, string>>
 */
function dt_consent_eigene_tabs() {
	return array(
		'uebersicht'  => array(
			'label' => __( 'Overview', 'dt-pm-consent' ),
			'group' => 'betrieb',
		),
		'einrichtung' => array(
			'label' => __( 'Setup', 'dt-pm-consent' ),
			'group' => 'betrieb',
		),
		'pruefung'    => array(
			'label' => __( 'Scan', 'dt-pm-consent' ),
			'group' => 'betrieb',
		),
		'dienste'     => array(
			'label' => __( 'Services', 'dt-pm-consent' ),
			'group' => 'einstellungen',
		),
		'banner'      => array(
			'label' => __( 'Banner', 'dt-pm-consent' ),
			'group' => 'einstellungen',
		),
		'nachweis'    => array(
			'label' => __( 'Archive', 'dt-pm-consent' ),
			'group' => 'einstellungen',
		),
	);
}

/**
 * DIE REITERNAHT: hier darf eine Erweiterung einen Reiter anhängen.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * NUR HINZUFÜGEN - DIESELBE REGEL WIE BEIM DIENSTEKATALOG
 *
 * Ein Filter darf einen Reiter ANHÄNGEN. Er kann keinen der eigenen Reiter
 * umbenennen, verschieben oder entfernen, und er kann einen schon vergebenen
 * Namen nicht übernehmen. Der erste Eintrag zu einem Namen gewinnt.
 *
 * Der Grund ist derselbe wie in zusatz-plugin/.../katalog.php: Eine Naht, über
 * die jemand Bestehendes ÄNDERN kann, ist keine Naht mehr, sondern eine
 * Fernbedienung. Die freie Fassung muss ohne die Kauffassung vollständig
 * bedienbar bleiben - und sie muss dieselbe bleiben, wenn die Kauffassung
 * dazukommt.
 *
 * Praktisch heisst das: Die Kauffassung hängt genau einen Reiter an
 * („Advanced"). Alles andere, was sie beizutragen hat, geht über
 * `dt_consent_tab_<name>` an den Reiter, zu dem es inhaltlich gehört.
 *
 * @return array<string, array<string, string>>
 */
function dt_consent_admin_tabs() {
	/**
	 * Zusätzliche Reiter.
	 *
	 * @param array<string, array<string, string>> $zusatz Name => array( 'label', 'group' ).
	 */
	$zusatz = apply_filters( 'dt_consent_admin_tabs', array() );

	return dt_consent_tabs_zusammenfuehren( dt_consent_eigene_tabs(), $zusatz );
}

/**
 * Führt eigene und angehängte Reiter zusammen - die Regel selbst.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * GETRENNT VON DER NAHT, WEIL SIE SONST NICHT PRÜFBAR WÄRE
 *
 * Im Testbehelf dieses Projekts reicht `apply_filters()` den Wert
 * unverändert durch - ein Test könnte also keinen Filter anmelden und damit
 * nie messen, ob die Regel „nur hinzufügen" wirklich trägt. Er bekäme immer
 * eine leere Zusatzliste und wäre grün, auch wenn die Regel fehlte.
 *
 * Als eigene Funktion ist sie eine reine Abbildung: zwei Listen hinein, eine
 * heraus. OberflaecheTest hält sie fest, einschliesslich der Versuche, einen
 * eigenen Reiter zu überschreiben oder zu entfernen.
 *
 * @param array<string, array<string, string>> $eigene Die Reiter dieser Fassung.
 * @param mixed                                $zusatz Was der Filter geliefert hat.
 * @return array<string, array<string, string>>
 */
function dt_consent_tabs_zusammenfuehren( $eigene, $zusatz ) {
	$tabs = $eigene;

	if ( ! is_array( $zusatz ) ) {
		return $tabs;
	}

	foreach ( $zusatz as $name => $reiter ) {
		$name = sanitize_key( (string) $name );

		/*
		 * SCHON VERGEBEN ODER LEER: ÜBERGANGEN.
		 *
		 * Das ist die ganze Regel, und sie ist dieselbe wie beim
		 * Dienstekatalog: Der erste Eintrag zu einem Namen gewinnt. Damit kann
		 * eine Erweiterung einen Reiter dieser Fassung weder umbenennen noch
		 * in eine andere Gruppe schieben noch entfernen - sie kann nur hinten
		 * anbauen.
		 */
		if ( '' === $name || isset( $tabs[ $name ] ) ) {
			continue;
		}

		if ( ! is_array( $reiter ) || empty( $reiter['label'] ) ) {
			continue;
		}

		$gruppe = isset( $reiter['group'] ) ? (string) $reiter['group'] : 'einstellungen';

		$tabs[ $name ] = array(
			'label' => (string) $reiter['label'],
			// Eine erfundene Gruppe wuerde die Leiste in Stuecke schneiden.
			'group' => in_array( $gruppe, array( 'betrieb', 'einstellungen' ), true ) ? $gruppe : 'einstellungen',
		);
	}

	return $tabs;
}

/**
 * Der Standard-Tab.
 */
function dt_consent_default_tab() {
	return 'uebersicht';
}

/**
 * Welcher Tab ist gemeint?
 *
 * Als Positivliste gegen dt_consent_admin_tabs() geprüft. Ein unbekannter
 * Wert aus der Adresszeile fällt auf die Übersicht zurück, statt eine leere
 * Seite zu erzeugen.
 */
function dt_consent_resolve_tab( $requested ) {
	$requested = is_string( $requested ) ? trim( $requested ) : '';
	$tabs      = dt_consent_admin_tabs();

	return isset( $tabs[ $requested ] ) ? $requested : dt_consent_default_tab();
}

/**
 * Die Adresse eines Tabs.
 */
function dt_consent_tab_url( $tab, $args = array() ) {
	$args = array_merge(
		array(
			'page' => 'dt-consent',
			'tab'  => dt_consent_resolve_tab( $tab ),
		),
		$args
	);

	return add_query_arg( $args, admin_url( 'admin.php' ) );
}

/**
 * Die Abschnitte, die ein Formular gespeichert haben will.
 *
 * **Diese Funktion verhindert Datenverlust.** Sie beantwortet die Frage: Was
 * lag in dem Formular, das gerade abgeschickt wurde? Alles, was nicht in der
 * Antwort steht, wird vom Handler NICHT angefasst, sondern aus dem
 * gespeicherten Zustand übernommen.
 *
 * Positivliste statt Vertrauen in das Formular (Handbuch Regel 2.3): Ein
 * erfundener Abschnittsname aus einem manipulierten Formular fällt heraus.
 *
 * @param array $post Die Formulardaten.
 * @return array Abschnittsnamen, doppelfrei, in fester Reihenfolge.
 */
function dt_consent_submitted_sections( $post ) {
	$known = array( 'services', 'texts', 'lifetime', 'cookiedomain' );
	$raw   = isset( $post['sections'] ) && is_array( $post['sections'] ) ? $post['sections'] : array();
	$out   = array();

	foreach ( $known as $section ) {
		foreach ( $raw as $candidate ) {
			if ( $section === (string) $candidate ) {
				$out[] = $section;
				break;
			}
		}
	}

	return $out;
}

/**
 * Das versteckte Feld, mit dem ein Formular seinen Abschnitt anmeldet.
 */
function dt_consent_section_field( $section ) {
	?>
	<input type="hidden" name="sections[]" value="<?php echo esc_attr( $section ); ?>" />
	<?php
}

/**
 * Die Tab-Leiste.
 */
function dt_consent_render_tab_nav( $current ) {
	$current = dt_consent_resolve_tab( $current );
	$tabs    = dt_consent_admin_tabs();
	$group   = '';
	?>
	<nav class="nav-tab-wrapper dtc-tabs" aria-label="<?php esc_attr_e( 'Sections', 'dt-pm-consent' ); ?>">
		<?php foreach ( $tabs as $slug => $tab ) : ?>
			<?php
			// Ein schmaler Abstand zwischen Betrieb und Einstellungen. Zwei
			// Leisten waeren ein zweiter Menuepunkt durch die Hintertuer.
			if ( '' !== $group && $group !== $tab['group'] ) {
				echo '<span class="dtc-tabs__gap" aria-hidden="true"></span>';
			}

			$group = $tab['group'];
			?>
			<a href="<?php echo esc_url( dt_consent_tab_url( $slug ) ); ?>"
				class="nav-tab<?php echo $slug === $current ? ' nav-tab-active' : ''; ?>"
				<?php echo $slug === $current ? 'aria-current="page"' : ''; ?>>
				<?php echo esc_html( $tab['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * Läuft hier ein Shop?
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM DAS EINE FRAGE DER TEXTE IST UND KEINE DER TECHNIK
 *
 * BEFUND VOM 25.10.2026, aus einer Durchsicht der Installation auf
 * reihenfolge.info: „Rufen Sie Ihren Shop auf: Startseite, Produktseite,
 * Warenkorb, Kasse" steht auf Analyse und Prüfung — auf einer Website ohne
 * WooCommerce. Dort gibt es keinen Warenkorb und keine Kasse, und der
 * Betreiber sucht etwas, das es nicht gibt.
 *
 * Der Rundgang bleibt richtig; nur seine Stationen hängen davon ab, was es
 * hier gibt. Deshalb entscheidet diese Frage über den Wortlaut, nicht über
 * das Verhalten: Gemessen wird in beiden Fällen dasselbe.
 *
 * @return bool
 */
function dt_consent_shop_vorhanden() {
	return class_exists( 'WooCommerce' );
}

/**
 * Der Rundgang, in einem Satz - mit den Stationen, die es hier gibt.
 *
 * Eine Stelle, fünf Verwendungen. Bis 1.1.0 stand der Satz fünfmal
 * ausgeschrieben im Code, und alle fünf sprachen vom Shop.
 *
 * @return string
 */
function dt_consent_rundgang_satz() {
	if ( dt_consent_shop_vorhanden() ) {
		return __( 'Visit your shop while logged in: home page, a product page, the cart, the checkout. Payment services often turn up only at the checkout.', 'dt-pm-consent' );
	}

	return __( 'Visit your website while logged in, and open the pages that matter to you - the start page and a few typical ones.', 'dt-pm-consent' );
}

/**
 * Technische Angaben, die nur ein Entwickler oder Prüfer braucht.
 *
 * Bis 0.9.0 standen Skript-Kennungen und vollständige Adressen als graue
 * Kästchen mitten in der Fundliste. Für den Zielanwender - einen
 * Shopbetreiber ohne Entwicklerkenntnisse - war das eine Wand aus Zeichen,
 * die er nicht lesen kann und nicht lesen können muss (AK-55).
 *
 * Sie verschwinden nicht: Ein Prüfer braucht sie, und wer sein Theme
 * durchsucht, auch. Sie treten nur eine Ebene zurück.
 *
 * @param array $lines Beschriftung => Wert.
 */
function dt_consent_render_technical_details( $lines ) {
	$lines = array_filter(
		$lines,
		static function ( $value ) {
			return '' !== trim( (string) $value );
		}
	);

	if ( empty( $lines ) ) {
		return;
	}
	?>
	<details class="dtc-technical">
		<summary><?php esc_html_e( 'Technical details', 'dt-pm-consent' ); ?></summary>
		<dl>
			<?php foreach ( $lines as $label => $value ) : ?>
				<dt><?php echo esc_html( $label ); ?></dt>
				<dd><?php echo esc_html( $value ); ?></dd>
			<?php endforeach; ?>
		</dl>
	</details>
	<?php
}
