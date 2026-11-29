<?php
/**
 * Blocking: verhindert, dass einwilligungsbedürftige Skripte und Einbettungen
 * ausgeführt werden, BEVOR eine Einwilligung vorliegt.
 *
 * Das ist der eigentliche Kern des Plugins. Die DSK-Orientierungshilfe Rz. 36
 * ist an dieser Stelle unmissverständlich: Die Einwilligung muss "bereits
 * erteilt sein, bevor der einwilligungsbedürftige Zugriff auf die
 * Endeinrichtung erfolgt"; es ist "nicht zulässig, wenn einwilligungs-
 * bedürftige Cookies bereits mit dem erstmaligen Aufruf einer Website gesetzt
 * und erst anschließend die Einwilligung abgefragt wird".
 *
 * Daraus folgt: Nachträgliches Löschen von Cookies ist KEIN Ersatz. Der
 * Zugriff hat dann bereits stattgefunden, und Paragraph 25 Abs. 1 TDDDG
 * erfasst auch das bloße Auslesen - ein Drittanbieter-Request, der nur
 * IP und User-Agent überträgt, ist bereits der Vorgang, der verhindert
 * werden soll. Deshalb wird hier der REQUEST unterbunden, nicht das Cookie
 * aufgeräumt.
 *
 * Technik: type="text/plain" statt type="text/javascript". Der Browser
 * betrachtet ein solches Element nicht als ausführbares Skript, lädt kein
 * src-Ziel und wertet den Inhalt nicht aus. Erst das Frontend-JS
 * (frontend/js/consent.js) ersetzt den Knoten nach vorliegender Einwilligung
 * durch ein echtes script-Element.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Der Attributteil eines Tags - mit Anfuehrungszeichen als Einheit.
 *
 * "5 > 3" in einem title-Attribut beendet den Tag nicht. Ein Ausdruck, der
 * das nicht weiss, hoert dort auf zu lesen und findet das dahinter stehende
 * src nicht mehr (FAB-014, AK-155).
 */
define( 'DT_CONSENT_IFRAME_ATTRIBUTE', '(?:"[^"]*"|\'[^\']*\'|[^>"\'])*' );

add_filter( 'script_loader_tag', 'dt_consent_filter_script_tag', 10, 3 );
add_filter( 'wp_inline_script_attributes', 'dt_consent_filter_inline_script_attributes', 10, 2 );
add_filter( 'the_content', 'dt_consent_filter_embedded_iframes', 20 );
add_filter( 'widget_text', 'dt_consent_filter_embedded_iframes', 20 );
add_filter( 'embed_oembed_html', 'dt_consent_filter_embedded_iframes', 20 );
add_filter( 'the_content', 'dt_consent_filter_embedded_scripts', 21 );
add_filter( 'widget_text', 'dt_consent_filter_embedded_scripts', 21 );
add_filter( 'style_loader_tag', 'dt_consent_filter_style_tag', 10, 3 );
add_filter( 'the_content', 'dt_consent_filter_embedded_assets', 22 );
add_filter( 'widget_text', 'dt_consent_filter_embedded_assets', 22 );

add_action( 'wp_enqueue_scripts', 'dt_consent_neutralisiere_inline_stile', 9999 );
add_action( 'wp_print_styles', 'dt_consent_neutralisiere_inline_stile', 1 );
add_action( 'wp_footer', 'dt_consent_neutralisiere_inline_stile', 1 );

/**
 * Hält ein Stylesheet auf, dessen Host Einwilligung braucht (FAB-027).
 *
 * DER BEFUND, DEN DAS SCHLIESST
 *
 * Bis 0.26.0 hing das Plugin an fünf Haken — und an keinem davon kam ein
 * `<link rel="stylesheet">` vorbei. **Google Fonts wird genau so eingebunden.**
 * Der übernommene Dienst sah aus wie jeder andere, und die Schrift lud bei
 * jedem Aufruf ohne Einwilligung; gemessen im Browsernachweis vom 04.09.2026.
 * 0.26.0 hat das ehrlich gemeldet, aber nicht behoben — das hier behebt es.
 *
 * WARUM ÜBER DEN HOST UND NICHT ÜBER DAS HANDLE
 *
 * Genau die Verwechslung war die Ursache. Die Signatur trug ihre
 * `handle_patterns` in `script_handles` ein, das sah nach einem gültigen Weg
 * aus — es war aber ein **Style**-Handle, das `script_loader_tag` nie zu
 * sehen bekommt. Der Host lügt nicht: Eine Anfrage an
 * `fonts.googleapis.com` braucht Einwilligung, gleich über welches Element
 * sie geht.
 *
 * EIN STYLESHEET OHNE href LÄDT NICHTS. Der Browser hat nichts abzurufen. Und
 * anders als beim script genügt hier das Zurückschreiben des Attributs: Ein
 * `<link>`, dessen href nachträglich gesetzt wird, lädt und wirkt.
 *
 * SICHTBARE FOLGE, UND SIE IST GEWOLLT
 *
 * Bis zur Einwilligung rendert die Seite in der Ersatzschrift, danach springt
 * das Layout. Das ist der Preis, und er ist ehrlicher als eine Schrift, die
 * ohne Einwilligung lädt. Der bessere Weg steht in der Signatur selbst:
 * lokal ausliefern, dann braucht es dafür gar keine Einwilligung.
 *
 * @param string $tag    Das fertige link-Element.
 * @param string $handle Handle aus wp_enqueue_style().
 * @param string $href   Adresse des Stylesheets.
 * @return string
 */
function dt_consent_filter_style_tag( $tag, $handle, $href ) {
	$adresse = dt_consent_normalize_url( (string) $href );
	$host    = '' !== $adresse ? wp_parse_url( $adresse, PHP_URL_HOST ) : null;

	if ( ! is_string( $host ) || '' === $host ) {
		return $tag;
	}

	$category = dt_consent_category_for_script_host( $host );

	if ( ! dt_consent_category_needs_consent( $category ) ) {
		return $tag;
	}

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $tag;
	}

	$p = new WP_HTML_Tag_Processor( (string) $tag );

	if ( ! $p->next_tag( array( 'tag_name' => 'LINK' ) ) ) {
		return $tag;
	}

	$p->remove_attribute( 'href' );
	$p->set_attribute( 'data-dtc-href', $adresse );
	$p->set_attribute( 'data-dtc-cat', (string) $category );

	if ( $p->paused_at_incomplete_token() ) {
		return $tag;
	}

	return $p->get_updated_html();
}

/**
 * Hält `<link href>` und `<img src>` im Beitragstext auf (FAB-027).
 *
 * Das Gegenstück zu `dt_consent_filter_embedded_scripts()` für die beiden
 * übrigen Elemente, die von sich aus laden. Beide kommen im Beitragstext vor:
 * ein Zählpixel als `<img src="…/collect">`, eine Schrift oder ein Stylesheet
 * als `<link>` in einem Custom-HTML-Block.
 *
 * Dieselbe Regel wie überall: **nur Hosts, die ein eingerichteter Dienst
 * beansprucht.** Alles Fremde zu blockieren träfe Produktbilder, Logos und
 * eingebundene Karten — und machte die Seite kaputt.
 *
 * `srcset` wird mitgenommen. Ein `<img>` ohne `src`, aber mit `srcset` lädt
 * genauso; das eine ohne das andere zu entfernen wäre eine Lücke mit Ansage.
 *
 * NICHT ERFASST: `@import` in einem `<style>`-Block. Das verlangte, CSS zu
 * lesen, und eine halbe CSS-Erkennung wäre genau die Sorte Streichliste, die
 * dieses Projekt schon zweimal eingeholt hat. Es steht in readme.txt.
 *
 * @param string $content Beitragsinhalt.
 * @return string
 */
function dt_consent_filter_embedded_assets( $content ) {
	$content = (string) $content;

	if ( false === stripos( $content, '<img' ) && false === stripos( $content, '<link' ) ) {
		return $content;
	}

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $content;
	}

	$p         = new WP_HTML_Tag_Processor( $content );
	$getroffen = false;

	while ( $p->next_tag() ) {
		$tag = strtoupper( (string) $p->get_tag() );

		if ( 'IMG' !== $tag && 'LINK' !== $tag ) {
			continue;
		}

		$quelle = 'IMG' === $tag ? 'src' : 'href';
		$roh    = $p->get_attribute( $quelle );

		if ( ! is_string( $roh ) || '' === $roh ) {
			continue;
		}

		$adresse = dt_consent_normalize_url( $roh );
		$host    = '' !== $adresse ? wp_parse_url( $adresse, PHP_URL_HOST ) : null;

		if ( ! is_string( $host ) || '' === $host ) {
			continue;
		}

		$kategorie = dt_consent_category_for_script_host( $host );

		if ( ! dt_consent_category_needs_consent( $kategorie ) ) {
			continue;
		}

		$p->remove_attribute( $quelle );
		$p->set_attribute( 'data-dtc-' . $quelle, $adresse );
		$p->set_attribute( 'data-dtc-cat', (string) $kategorie );

		// Ein img ohne src, aber mit srcset laedt genauso.
		$srcset = $p->get_attribute( 'srcset' );

		if ( is_string( $srcset ) && '' !== $srcset ) {
			$p->remove_attribute( 'srcset' );
			$p->set_attribute( 'data-dtc-srcset', $srcset );
		}

		$getroffen = true;
	}

	if ( $p->paused_at_incomplete_token() ) {
		return $content;
	}

	return $getroffen ? $p->get_updated_html() : $content;
}

/**
 * Blockiert ein `<script src="…">`, das jemand direkt in einen Beitrag oder
 * einen Custom-HTML-Block geklebt hat (A-03, FAB-023).
 *
 * DIE LÜCKE, DIE DAS SCHLIESST
 *
 * Die Blockade war bis 0.22.0 ausschließlich **handle-basiert**: Sie sieht,
 * was ein Plugin oder Theme über `wp_enqueue_script()` anmeldet. Ein
 * Analytics-Snippet, das ein Redakteur in einen Custom-HTML-Block einfügt, hat
 * kein Handle — es stand damit vollständig außerhalb. Gemessen ging der
 * Drittanbieter-Request vor jeder Einwilligung ab, während das Backend
 * „blockiert" meldete. **Das ist die häufigste Einbauart überhaupt**, und
 * Borlabs wie CookieYes decken sie ab.
 *
 * WORAN ENTSCHIEDEN WIRD — UND WARUM NICHT SCHÄRFER
 *
 * Am **Host**, gegen die Liste `script_hosts` der eingerichteten Dienste. Ein
 * Skript, dessen Host kein Dienst beansprucht, bleibt unangetastet.
 *
 * Die Versuchung wäre, alles Fremde zu blockieren — jedes Skript, dessen Host
 * nicht der eigene ist. Das wäre die schärfere Blockade und die schlechtere
 * Entscheidung: Es träfe eingebundene Kartenbibliotheken, Schriftarten,
 * Formular-Einbettungen und Zahlungsdienste, die eine Seite zum Funktionieren
 * braucht, und machte die Website kaputt. Ein Plugin, das nur benannte Dienste
 * blockiert, ist ehrlich in seiner Reichweite; eines, das alles Unbekannte
 * blockiert, ist es nicht — es verlagert nur die Arbeit.
 *
 * **Die Grenze bleibt damit bestehen und steht in readme.txt:** Was in keiner
 * Diensteliste steht, wird nicht aufgehalten. Der Sammler findet solche
 * Skripte und meldet sie; die Einrichtungshilfe macht daraus einen Dienst.
 *
 * WAS DAMIT NICHT ERFASST IST
 *
 * Ein Inline-`<script>` im Beitragstext ohne `src`. Es könnte über
 * `new Image().src=…` oder `fetch()` laden, und das ist ohne Ausführung nicht
 * zu beurteilen. Es bleibt stehen — der Sammler sieht den Request und meldet
 * ihn.
 *
 * @param string $content Beitragsinhalt.
 * @return string
 */
function dt_consent_filter_embedded_scripts( $content ) {
	$content = (string) $content;

	// Billiger Vorabtest: Ohne script-Tag gibt es nichts zu tun. stripos, weil
	// <SCRIPT> genauso laedt (dieselbe Lehre wie beim iframe).
	if ( false === stripos( $content, '<script' ) ) {
		return $content;
	}

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		/*
		 * KEINE NOTBREMSE MIT REGULAEREM AUSDRUCK.
		 *
		 * Beim iframe gibt es einen solchen Rueckweg, und Pruflauf 6 hat
		 * gemessen, was er kostet: Er uebersieht 7 von 16 Umgehungen und kennt
		 * srcdoc nicht. Hier wird er gar nicht erst gebaut - seit 0.19.0
		 * verlangt das Plugin WordPress 6.2, und der Kernleser ist ab 6.2 da.
		 * Faellt er trotzdem aus, bleibt der Inhalt unveraendert: Das ist
		 * dieselbe Lage wie vor 0.23.0, nicht schlechter.
		 */
		return $content;
	}

	$p        = new WP_HTML_Tag_Processor( $content );
	$getroffen = false;

	while ( $p->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
		$src = $p->get_attribute( 'src' );

		if ( ! is_string( $src ) || '' === $src ) {
			continue;
		}

		$adresse = dt_consent_normalize_url( $src );
		$host    = '' !== $adresse ? wp_parse_url( $adresse, PHP_URL_HOST ) : null;

		if ( ! is_string( $host ) || '' === $host ) {
			continue;
		}

		$kategorie = dt_consent_category_for_script_host( $host );

		if ( ! dt_consent_category_needs_consent( $kategorie ) ) {
			continue;
		}

		/*
		 * Nur subtraktiv und nur die eigenen Marken - dieselbe Form wie beim
		 * Haupt-Tag eines blockierten Handles. Anders als beim iframe gibt es
		 * hier KEINE Positivliste: Bei einem script laedt genau ein Attribut,
		 * und id, defer, async, integrity oder crossorigin sollen die Freigabe
		 * unveraendert wiederherstellen.
		 *
		 * data-dtc-handle wird bewusst NICHT gesetzt: Es gibt kein Handle, und
		 * ein erfundenes wuerde im Frontend eine Warteschlange fuer
		 * Nachskripte eroeffnen, die es nicht gibt.
		 */
		$p->remove_attribute( 'src' );
		$p->set_attribute( 'type', 'text/plain' );
		$p->set_attribute( 'data-dtc-src', $adresse );
		$p->set_attribute( 'data-dtc-cat', (string) $kategorie );

		$getroffen = true;
	}

	if ( $p->paused_at_incomplete_token() ) {
		/*
		 * Nicht zu Ende gelesen. Der bereits bearbeitete Teil waere
		 * unvollstaendig - lieber den Originalinhalt zurueckgeben als ein
		 * halb umgeschriebenes Dokument. Es laedt dann wie vor 0.23.0.
		 */
		return $content;
	}

	return $getroffen ? $p->get_updated_html() : $content;
}

/**
 * Kategorie zu einem Skript-Host, oder null.
 *
 * null heißt ausdrücklich „unbekannt, nicht anfassen" — dieselbe Bedeutung wie
 * bei `dt_consent_category_for_handle()`.
 *
 * @param string $host Hostname aus dem src.
 * @return string|null
 */
function dt_consent_category_for_script_host( $host ) {
	$host = dt_consent_normalize_host( $host );

	foreach ( dt_consent_get_services() as $service ) {
		if ( empty( $service['script_hosts'] ) || ! is_array( $service['script_hosts'] ) ) {
			continue;
		}

		foreach ( $service['script_hosts'] as $candidate ) {
			if ( dt_consent_host_matches( $host, $candidate ) ) {
				return isset( $service['category'] ) ? $service['category'] : null;
			}
		}
	}

	return null;
}

/**
 * Macht das Skript eines blockierten Handles unschädlich.
 *
 * Der Filter bekommt von WordPress nicht das Haupt-Tag allein, sondern die
 * Verkettung aus Übersetzungen, Vorskript, Haupt-Tag und Nachskript. Bis
 * 0.19.0 wurde sie vollständig durch einen Platzhalter ersetzt - und damit
 * fiel alles außer dem Haupt-Tag heraus. Die ausführliche Begründung und der
 * Weg dahin stehen bei dt_consent_neutralise_script_tag().
 *
 * @param string $tag    Verkettung, wie WordPress sie übergibt.
 * @param string $handle Handle aus wp_enqueue_script().
 * @param string $src    Quell-URL des Haupt-Skripts.
 * @return string
 */
/**
 * Darf dieses Skript VOR der Einwilligung laden?
 *
 * ───────────────────────────────────────────────────────────────────────────
 * DER GEFÄHRLICHSTE ERWEITERUNGSPUNKT DIESES PLUGINS — UND ER HEISST SO
 *
 * Wer hier `true` zurückgibt, hebt die Blockade für ein Skript auf. Der Name
 * sagt das, und zwar nach der **Wirkung** und nicht nach einer Betriebsart:
 * Ein Haken namens `dt_consent_blockieren` wäre harmlos zu lesen und hätte
 * dieselbe Wirkung.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * WARUM ES IHN TROTZDEM GIBT
 *
 * Googles Consent Mode kennt eine Betriebsart „Advanced", in der die
 * Google-Tags **vor** der Einwilligung laden und cookielose Pings senden.
 * Entscheidung DT vom 23.10.2026: Der Kunde darf das einschalten, mit einem
 * Warnhinweis. Ohne diesen Haken ginge das nur, indem der Betreiber seinen
 * Google-Dienst selbst auf „einwilligungsfrei" stellt — und dann stünde auf
 * unserer Seite die Anleitung dazu, statt eines Schalters mit Warnung.
 *
 * ───────────────────────────────────────────────────────────────────────────
 * DREI SÄTZE, DIE DAZUGEHÖREN
 *
 * **Die Vorgabe ist `false`, immer.** Ohne einen Dritten, der zugreift,
 * blockiert dieses Plugin. Das ist die Eigenschaft, auf der alles ruht.
 *
 * **Der Betreiber muss es sehen können.** Wer den Haken benutzt, nimmt dem
 * Betreiber eine Zusage, die er für selbstverständlich hält. Die Kauffassung
 * nennt auf ihrer Seite namentlich, welche Dienste sie freigibt. **Ein
 * fremdes Plugin, das diesen Haken benutzt, ist dagegen heute unsichtbar —
 * das ist eine benannte Lücke und kein Versehen** (siehe
 * `BERICHT-a3-advanced-2026-10-23.md`).
 *
 * **Er gilt nie rückwirkend.** Eine Einwilligung, die ein Besucher gegeben
 * hat, bleibt davon unberührt: Die Dienste-Liste ändert sich nicht, also
 * ändert sich der Konfigurationsfingerabdruck nicht. Was sich ändert, ist
 * das Risiko, das der Betreiber trägt — nicht die Grundlage seiner
 * Einwilligungen.
 *
 * @since 1.0.15
 *
 * @param string $handle   Handle des Skripts.
 * @param string $src      Adresse des Skripts, oder '' bei einem Inline-Teil.
 * @param string $category Kategorie, der das Skript zugeordnet ist.
 * @return bool true nur, wenn ein Dritter die Blockade aufhebt.
 */
function dt_consent_darf_vor_einwilligung_laden( $handle, $src, $category ) {
	/**
	 * Hebt die Blockade für ein einzelnes Skript auf.
	 *
	 * **Vorgabe false.** Siehe den Docblock dieser Funktion — wer hier `true`
	 * zurückgibt, lässt einen Dritten laden, bevor der Besucher zugestimmt
	 * hat, und trägt dafür die Verantwortung.
	 *
	 * @since 1.0.15
	 *
	 * @param bool   $laden    false — es wird blockiert.
	 * @param string $handle   Handle des Skripts.
	 * @param string $src      Adresse, oder '' bei einem Inline-Teil.
	 * @param string $category Zugeordnete Kategorie.
	 */
	return (bool) apply_filters(
		'dt_consent_vor_einwilligung_laden',
		false,
		(string) $handle,
		(string) $src,
		(string) $category
	);
}

function dt_consent_filter_script_tag( $tag, $handle, $src ) {
	$category = dt_consent_category_for_handle( $handle );

	if ( ! dt_consent_category_needs_consent( $category ) ) {
		return $tag;
	}

	// DIE NAHT. Vorgabe false - ohne einen Dritten wird blockiert.
	if ( dt_consent_darf_vor_einwilligung_laden( $handle, (string) $src, (string) $category ) ) {
		return $tag;
	}

	if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
		$neu = dt_consent_neutralise_script_tag( $tag, $handle, $src, (string) $category );

		if ( null !== $neu ) {
			return $neu;
		}
	}

	/*
	 * NOTBREMSE - und sie kostet etwas.
	 *
	 * Ohne den Kernleser laesst sich das Haupt-Tag in der Verkettung nicht
	 * verlaesslich finden. Dann wird alles ersetzt, wie bis 0.19.0 - Vor- und
	 * Nachskript gehen dabei verloren. Das ist fail-closed (es laedt nichts),
	 * aber der Dienst ist nach der Einwilligung nicht eingerichtet.
	 *
	 * Seit 0.19.0 verlangt das Plugin WordPress 6.2; dieser Weg sollte also
	 * nie laufen. Er steht hier, weil "nichts laedt" immer noch besser ist als
	 * "es laedt ohne Einwilligung".
	 */
	/*
	 * NICHT UEBER wp_enqueue_script(), UND DAS IST DER ZWECK.
	 *
	 * Plugin Check meldet hier WordPress.WP.EnqueuedResources - Skripte
	 * gehoerten ueber wp_enqueue_script() angemeldet. Genau das ist hier
	 * ausgeschlossen: Dieses Tag ist der ERSATZ fuer ein Skript, das WordPress
	 * bereits angemeldet hat und das gerade NICHT laufen soll. Ein Aufruf von
	 * wp_enqueue_script() wuerde das Skript ausliefern - also das Gegenteil
	 * dessen, wofuer diese Zeile da ist.
	 *
	 * Das Tag traegt type="text/plain" und kein src-Attribut. Der Browser
	 * laedt daraus nichts und fuehrt daraus nichts aus; erst das
	 * Frontend-Skript baut es nach vorliegender Einwilligung in ein echtes
	 * <script> um.
	 */
	/*
	 * GEBAUT VOM KERN, NICHT ALS ZEICHENKETTE (Rueckmeldung des Pruefteams,
	 * 02.11.2026).
	 *
	 * Bis 1.1.3 stand hier ein sprintf() mit dem Tag als Vorlage und darueber
	 * eine Unterdrueckung von WordPress.WP.EnqueuedResources. Die Begruendung
	 * im Block oben ist unveraendert richtig - das Pruefteam hat sie selbst
	 * nachvollzogen und daneben geschrieben. Aber eine richtige Begruendung
	 * ist noch kein Grund, eine Unterdrueckung stehen zu lassen, wenn es ohne
	 * sie geht (Entscheidung DT vom 02.11.2026: gefixt haben, nicht
	 * beantwortet).
	 *
	 * wp_get_inline_script_tag() mit LEEREM Inhalt baut genau dieses Tag: type
	 * und data-Attribute bleiben, die Adresse wird escaped. Leerer Inhalt ist
	 * auch der Grund, warum die Leer-Rueckgabe des Kerns hier nicht droht -
	 * sie trifft nur Inhalte mit einem schliessenden Script-Tag, und ein
	 * leerer Inhalt hat keines.
	 *
	 * DER REIHENFOLGE DER ATTRIBUTE IST NICHTS ANZUSEHEN: Der Kern sortiert
	 * sie. Das Frontend-Skript liest Attribute und nicht Markup, und die
	 * Browser-Nachweise messen das Verhalten.
	 */
	return wp_get_inline_script_tag(
		'',
		array(
			'type'            => 'text/plain',
			'id'              => $handle . '-js',
			'data-dtc-src'    => $src,
			'data-dtc-cat'    => $category,
			'data-dtc-handle' => $handle,
		)
	);
}

/**
 * Macht das Haupt-Tag in der Verkettung unschaedlich und laesst Vor- und
 * Nachskript stehen (AK-205, Befund 1 aus dem Einbau auf stage.dt-pm.eu).
 *
 * WAS VORHER FALSCH WAR - UND WARUM ES NIEMAND GEMERKT HAT
 *
 * WordPress reicht dem Filter script_loader_tag NICHT nur das Haupt-Tag,
 * sondern die Verkettung. Aus wp-includes/class-wp-scripts.php:
 *
 *     $tag  = $translations . $before_script;
 *     $tag .= wp_get_script_tag( $attr );
 *     $tag .= $after_script;
 *
 *     $tag = apply_filters( 'script_loader_tag', $tag, $handle, $src );
 *
 * Bis 0.19.0 gab dieser Filter einen frisch gebauten Platzhalter zurueck und
 * verwarf $tag vollstaendig. Damit fielen Uebersetzungen, Vor- und Nachskript
 * mit heraus - nicht inert gemacht, sondern WEG.
 *
 * Die Blockade wurde dadurch nicht loechrig, im Gegenteil. Der Schaden liegt
 * auf der anderen Seite: Nach der Einwilligung laedt gtag.js und findet
 * keinen gtag('config', ...)-Aufruf mehr vor. Analytics ist geladen, aber
 * nicht eingerichtet, und sendet keinen Seitenaufruf. Der Betreiber wundert
 * sich Wochen spaeter, warum keine Zahlen ankommen. **Ein Fehler, der sich
 * nicht meldet.**
 *
 * Gefunden hat ihn der erste Einbau in einer echten Installation, nicht einer
 * der fuenf Prueflaeufe. Der Grund dafuer steht in tools/render-fixture.php:
 * Der Fixture-Renderer baute Haupt- und Inline-Tag GETRENNT und bildete
 * WordPress' Verkettung nie ab. Ein Nachweis, der den Aufbau des Originals
 * nicht nachstellt, kann den Fehler nicht finden.
 *
 * WAS JETZT PASSIERT
 *
 * Nur das Haupt-Tag wird umgeschrieben: src raus, type auf text/plain,
 * data-dtc-* dazu. Vor- und Nachskript bleiben unangetastet - sie tragen
 * durch dt_consent_filter_inline_script_attributes() bereits type="text/plain"
 * und werden vom Frontend zusammen mit dem Haupt-Tag freigegeben.
 *
 * KEINE POSITIVLISTE WIE BEIM IFRAME, UND DAS IST ABSICHT
 *
 * Beim iframe wird alles entfernt, was nicht ausdruecklich bleiben darf, weil
 * dort mehrere Attribute laden koennen (src, srcdoc, style mit url(), poster).
 * Bei einem script gibt es genau eines: src. Alles andere - id, defer, async,
 * integrity, crossorigin - soll die Freigabe unveraendert wiederherstellen.
 *
 * @param string $tag      Die Verkettung, wie WordPress sie uebergibt.
 * @param string $handle   Handle des Skripts.
 * @param string $src      Adresse des Haupt-Skripts.
 * @param string $category Kategorie, die es freigibt.
 * @return string|null Das bearbeitete Markup, oder null bei Abbruch.
 */
function dt_consent_neutralise_script_tag( $tag, $handle, $src, $category ) {
	$p        = new WP_HTML_Tag_Processor( (string) $tag );
	$getroffen = false;

	$umgezogen = false;

	while ( $p->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
		/*
		 * Erst der Sonderfall aus C-01: Ein Inline-Tag, dessen Inhalt
		 * '<script' enthaelt. dt_consent_filter_inline_script_attributes()
		 * hat es mit data-dtc-encode markiert und den type ABSICHTLICH nicht
		 * gesetzt - sonst haette wp_get_inline_script_tag() '' geliefert und
		 * das Tag waere gar nicht erst entstanden. Hier liegt es vor, und
		 * hier laesst sich sein Inhalt verschieben.
		 */
		if ( null !== $p->get_attribute( 'data-dtc-encode' ) ) {
			$inhalt = (string) $p->get_modifiable_text();

			$p->remove_attribute( 'data-dtc-encode' );
			$p->set_attribute( 'type', 'text/plain' );
			$p->set_attribute( 'data-dtc-b64', base64_encode( $inhalt ) );

			/*
			 * Der Text muss LEER werden, nicht nur inert: Er steht sonst
			 * doppelt im Dokument - einmal als Text, einmal base64-kodiert.
			 * Ein leerer Text enthaelt kein '<script', der Kern nimmt ihn
			 * also an; genau daran scheiterte der Originaltext.
			 */
			$p->set_modifiable_text( '' );

			$umgezogen = true;

			continue;
		}

		// Das Haupt-Tag ist das mit src. Vor- und Nachskript haben keines.
		$vorhandenes = $p->get_attribute( 'src' );

		if ( ! is_string( $vorhandenes ) || '' === $vorhandenes ) {
			continue;
		}

		$p->remove_attribute( 'src' );
		$p->set_attribute( 'type', 'text/plain' );
		$p->set_attribute( 'data-dtc-src', $vorhandenes );
		$p->set_attribute( 'data-dtc-cat', $category );
		$p->set_attribute( 'data-dtc-handle', (string) $handle );

		$getroffen = true;
	}

	if ( $p->paused_at_incomplete_token() ) {
		return null;
	}

	/*
	 * Kein Tag mit src in der Verkettung? Das gibt es: WordPress ruft den
	 * Filter auch fuer reine Inline-Handles auf. Dann ist nichts zu
	 * blockieren - die Inline-Tags sind ueber den Attributfilter schon inert,
	 * und ein etwaiger Umzug nach data-dtc-b64 ist oben bereits geschehen.
	 */
	return ( $getroffen || $umgezogen ) ? $p->get_updated_html() : (string) $tag;
}

/**
 * Blockiert auch die Inline-Schnipsel, die WordPress einem Handle beistellt
 * (wp_add_inline_script(), wp_localize_script()).
 *
 * Ohne diesen Filter wäre das Blocking löchrig: Das Haupt-Tag wäre inert,
 * das zugehörige "-js-before" liefe aber weiter - und genau dort steht bei
 * Analytics-Einbindungen üblicherweise der gtag()-Aufruf, also der Teil, der
 * das Cookie setzt.
 *
 * WordPress vergibt diesen Tags IDs nach dem Muster "{handle}-js-before".
 * Daraus wird hier das Handle zurückgewonnen; die Zuordnung zur Kategorie
 * läuft dann über dieselbe Registry wie beim Haupt-Tag.
 *
 * @param array $attributes Attribute des inline-script-Tags.
 * @return array
 */
function dt_consent_filter_inline_script_attributes( $attributes, $data = '' ) {
	if ( empty( $attributes['id'] ) ) {
		return $attributes;
	}

	$handle = dt_consent_handle_from_inline_id( $attributes['id'] );

	if ( '' === $handle ) {
		return $attributes;
	}

	$category = dt_consent_category_for_handle( $handle );

	if ( ! dt_consent_category_needs_consent( $category ) ) {
		return $attributes;
	}

	/*
	 * DIE NAHT GILT HIER GENAUSO - und das ist nicht Symmetrie, sondern
	 * Notwendigkeit.
	 *
	 * Waere nur das Haupt-Tag freigegeben und der Inline-Teil blieb inert,
	 * laedt gtag.js und findet seinen gtag('config', ...)-Aufruf nicht vor.
	 * Das Ergebnis waere das schlechteste von beidem: Eine Verbindung zu
	 * Google VOR der Einwilligung - und trotzdem keine Messung. Dasselbe
	 * Muster wie der Befund von 0.19.0, nur in der anderen Richtung.
	 */
	if ( dt_consent_darf_vor_einwilligung_laden( $handle, '', (string) $category ) ) {
		return $attributes;
	}

	$attributes['data-dtc-cat']    = $category;
	// Das Handle trägt die Zugehörigkeit: Das Frontend gibt ein Nachskript
	// erst frei, wenn das Haupt-Skript desselben Handles geladen ist
	// (AK-206). Ohne diese Angabe wüsste es nicht, worauf es warten soll.
	$attributes['data-dtc-handle'] = $handle;

	if ( dt_consent_inline_needs_encoding( (string) $data ) ) {
		/*
		 * DER FALL, IN DEM type="text/plain" DAS SNIPPET VERNICHTET (C-01).
		 *
		 * wp_get_inline_script_tag() setzt den Inhalt ueber
		 * WP_HTML_Tag_Processor::set_modifiable_text(). Fuer ein SCRIPT mit
		 * unbekanntem Inhaltstyp - und text/plain ist einer - verweigert der
		 * Kern jeden Text, der '<script' oder '</script' enthaelt, und
		 * wp_get_inline_script_tag() gibt daraufhin '' zurueck. Das Tag wird
		 * dann nicht inert, es wird NIE AUSGEGEBEN.
		 *
		 * Der Kern dokumentiert das selbst:
		 *
		 *     // This data is unsafe and `text/plain` cannot be escaped.
		 *     // The following will return "" to indicate failure:
		 *     wp_get_inline_script_tag( '</script>', array( 'type' => 'text/plain' ) );
		 *
		 *     @since 7.0.0 Returns an empty string if the data cannot be
		 *                  safely embedded in a script tag.
		 *
		 * Betroffen sind reale Muster: document.write('<script src=…>') und
		 * JSON-LD-Vorlagen. Der Dienst laedt nach der Einwilligung, findet
		 * seine Einrichtung nicht vor und sendet nichts - lautlos.
		 *
		 * AUS DIESEM HAKEN HERAUS IST DAS NICHT ZU BEHEBEN: Er kann nur
		 * Attribute setzen, nicht den Inhalt. Deshalb wird der type hier
		 * NICHT gesetzt, sondern eine Marke, die dt_consent_neutralise_
		 * script_tag() aufgreift - dort liegt die ganze Verkettung vor, und
		 * dort laesst sich der Inhalt nach data-dtc-b64 verschieben.
		 *
		 * Das Tag ist zwischen diesen beiden Punkten NICHT ausfuehrbar
		 * geworden: WordPress baut die Verkettung vollstaendig zusammen, ruft
		 * dann script_loader_tag auf und gibt erst danach aus
		 * (wp-includes/class-wp-scripts.php). Nichts davon erreicht den
		 * Browser vorher.
		 */
		$attributes['data-dtc-encode'] = '1';

		return $attributes;
	}

	$attributes['type'] = 'text/plain';

	return $attributes;
}

/**
 * Muss der Inhalt eines Inline-Skripts nach base64 ausweichen? (C-01)
 *
 * Nur dann, wenn `type="text/plain"` ihn vernichten wuerde. Fuer alles andere
 * bleibt der bisherige, seit 0.13 bewaehrte Weg unveraendert - eine Aenderung
 * ohne Not waere hier das groessere Risiko als der Befund.
 *
 * Die Pruefung ist woertlich dieselbe wie im Kern
 * (WP_HTML_Tag_Processor::set_modifiable_text): stripos auf '<script' und
 * '</script'. Wer sie enger fasst, faengt den Fall nicht; wer sie weiter
 * fasst, schickt harmlose Snippets ohne Grund ueber den Umweg.
 *
 * @param string $data Inhalt des Inline-Skripts.
 * @return bool
 */
function dt_consent_inline_needs_encoding( $data ) {
	return false !== stripos( $data, '<script' ) || false !== stripos( $data, '</script' );
}

/**
 * Gewinnt aus einer WordPress-Inline-Script-ID das zugehörige Handle zurück.
 *
 * Die Suffixe stehen absteigend nach Länge, damit "-js-before" geprüft wird,
 * bevor "-js" greift - sonst bliebe bei "analytics-js-before" das Handle
 * "analytics-js-before" minus "-js" übrig, also Unsinn.
 */
function dt_consent_handle_from_inline_id( $id ) {
	$suffixes = array( '-js-translations', '-js-before', '-js-extra', '-js-after', '-js' );

	foreach ( $suffixes as $suffix ) {
		if ( dt_consent_str_ends_with( $id, $suffix ) ) {
			return substr( $id, 0, -strlen( $suffix ) );
		}
	}

	return '';
}

/**
 * true, wenn für diese Kategorie eine Einwilligung nötig ist.
 *
 * null (kein Dienst beansprucht das Handle) und die Kategorie "necessary"
 * ergeben beide false - aber aus unterschiedlichen Gründen: bei null weiß
 * das Plugin schlicht nichts über das Skript und lässt es in Ruhe, bei
 * "necessary" greift die Ausnahme des Paragraph 25 Abs. 2 Nr. 2 TDDDG.
 *
 * JEDE als "required" eingerichtete Kategorie zählt ebenso (FAB-020).
 * Sie erscheint im Banner ohne abwählbaren Schalter - der Besucher kann sie
 * nicht verweigern, also ist sie keine Einwilligungskategorie. Blockieren
 * hiesse: einen Inhalt hinter eine Wahl stellen, die es nicht gibt.
 *
 * Das ist zugleich die Regel, auf die sich die Sperre im Frontend stuetzt
 * (applyConsent(), FAB-020/B-5): Das Frontend gibt nichts ueber eine
 * einwilligungsfreie Kategorie frei, WEIL der Server nie so markiert. Beide
 * Seiten muessen dieselbe Regel benutzen, sonst faellt eine
 * Sonderkonfiguration zwischen sie. dt_consent_fallback_category() setzt
 * diese Regel bereits voraus - sie waehlt nie eine required-Kategorie.
 */
function dt_consent_category_needs_consent( $category ) {
	/*
	 * null heisst: KEIN Dienst beansprucht diese Kennung. Das Plugin weiss
	 * nichts darueber und laesst sie in Ruhe.
	 *
	 * Der Leerstring heisst etwas voellig anderes: Ein Dienst ist eingetragen,
	 * aber ohne Kategorie. Das ist ein Konfigurationsfehler, kein Freibrief -
	 * und bis 0.21.0 wurde er wie "notwendig" behandelt, also gar nicht
	 * blockiert (A-06, Pruflauf 8). Ausgerechnet Tag Manager, reCAPTCHA und
	 * Cloudflare werden mit leerer Kategorie ausgeliefert.
	 *
	 * Der Leerstring faellt deshalb jetzt durch die Schleife und kommt unten
	 * bei "nicht eingerichtet, also einwilligungspflichtig" heraus. Der Dienst
	 * wird blockiert, das Banner bietet keinen Schalter dafuer an, und der
	 * Inhalt bleibt sichtbar aus - genau deshalb faellt es dem Betreiber auf.
	 * dt_consent_service_defects() meldet es zusaetzlich.
	 */
	if ( null === $category ) {
		return false;
	}

	if ( DT_CONSENT_NECESSARY === $category ) {
		return false;
	}

	foreach ( dt_consent_get_categories() as $eingerichtet ) {
		if ( isset( $eingerichtet['slug'] ) && (string) $eingerichtet['slug'] === (string) $category ) {
			return empty( $eingerichtet['required'] );
		}
	}

	/*
	 * Eine Kategorie, die gar nicht eingerichtet ist, verlangt Einwilligung.
	 * Sie kann im Banner nicht erteilt werden - der Inhalt bleibt also
	 * blockiert. Das ist die richtige Richtung: Lieber ein Inhalt, der nicht
	 * erscheint, als ein Drittanbieter-Request ohne Einwilligung.
	 */
	return true;
}

/**
 * Ersetzt iframes bekannter Drittanbieter durch einen Platzhalter mit
 * Anbieternennung und einer Schaltfläche zum Freigeben.
 *
 * Das src-Attribut wandert nach data-dtc-src. Ein iframe ohne src lädt
 * nichts - der Request an YouTube, Google Maps oder Vimeo unterbleibt damit
 * vollständig, einschließlich der dabei übertragenen IP-Adresse.
 *
 * Reichweite: Dieser Filter greift auf Beitragsinhalte, Text-Widgets und
 * oEmbed-Ausgaben. Ein iframe, das ein Theme direkt in eine Template-Datei
 * schreibt, wird NICHT erfasst. Diese Grenze ist in readme.txt benannt; sie
 * ehrlich zu dokumentieren ist besser, als ein ganzseitiges Output-Buffering
 * einzubauen, das mit Caching-Plugins schwer vorhersagbar zusammenwirkt.
 *
 * @param string $content HTML.
 * @return string
 */
function dt_consent_filter_embedded_iframes( $content ) {
	// stripos statt strpos: "<IFRAME" ist gültiges HTML und wurde bis 0.18.1
	// gar nicht erst betrachtet (FAB-018, Befund N-4). Der Wächter war
	// buchstabengetreu, der Ausdruck dahinter nicht.
	if ( false === stripos( (string) $content, '<iframe' ) ) {
		return $content;
	}

	if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
		$ergebnis = dt_consent_block_iframes_with_processor( $content );

		if ( null !== $ergebnis ) {
			return $ergebnis;
		}
	}

	/*
	 * STUFE 3: DIE NOTBREMSE.
	 *
	 * Hierher kommt nur, wer entweder kein WordPress 6.2 hat oder dessen
	 * Markup der Kern auch mit Ergänzung nicht lesen konnte. Der reguläre
	 * Ausdruck übersieht gemessen 7 von 16 Umgehungen (FAB-018) - er ist also
	 * nicht gut, aber besser als gar nichts, und er lässt nichts durch, was
	 * er erkennt.
	 *
	 * Er ist damit der am wenigsten geprüfte Pfad im Plugin. Das ist ein
	 * bewusster Kompromiss und steht hier, damit es niemand für ein Versehen
	 * hält.
	 */
	$attribute = DT_CONSENT_IFRAME_ATTRIBUTE;

	return preg_replace_callback(
		'#<iframe\b(?|(' . $attribute . ')\s*/>'
			. '|(' . $attribute . ')\s*>(?:.*?</iframe\s*>)'
			. '|(' . $attribute . ')\s*>)#is',
		'dt_consent_replace_iframe',
		$content
	);
}

/**
 * Stufe 1 und 2: die Erkennung mit dem HTML-Leser des WordPress-Kerns.
 *
 * Gibt das bearbeitete HTML zurück - oder null, wenn der Kern das Dokument
 * nicht zu Ende lesen konnte. Dann übernimmt die Notbremse.
 *
 * WARUM DER KERN UND NICHT MEHR EIN REGULÄRER AUSDRUCK
 *
 * Fünf unabhängige Prüfläufe haben sieben Wege gefunden, auf denen ein iframe
 * an der Erkennung vorbeikam. Alle sieben hatten denselben Grund: Das Plugin
 * las HTML mit einem regulären Ausdruck, der Browser mit einem Parser. Wo die
 * beiden sich uneinig sind, lädt das iframe.
 *
 * Der Messlauf FAB-018 hat drei Kandidaten an 19 Fällen gegen einen echten
 * Browser gemessen - Maßstab war, ob ein Request beim Drittanbieter ankommt:
 *
 *   regulärer Ausdruck                        7 übersehene Blockierungen
 *   WP_HTML_Tag_Processor                     2
 *   derselbe, mit Behandlung des Abbruchs     0
 *
 * WP_HTML_Tag_Processor gibt es seit WordPress 6.2. Er liefert dekodierte
 * Attributwerte (damit sind HTML-Entitäten erledigt), kennt RAWTEXT-Elemente
 * (damit sind <iframe>-Zeichenfolgen in <script> erledigt) und setzt nur an
 * Byte-Positionen ein - unveränderte Stellen bleiben unverändert.
 *
 * DOMDocument wäre überall verfügbar und ist trotzdem kein Kandidat: Es
 * serialisiert das ganze Dokument neu und veränderte damit fremdes Markup.
 * In einem the_content-Filter ist das untragbar.
 *
 * DIE EINE LÜCKE DES KERNS
 *
 * Ohne </iframe> findet er das iframe nicht. Aus seinem Quelltext:
 *
 *     case 'IFRAME': $found_closer = $this->skip_rawtext( $tag_name );
 *     "IFRAME allows no content but requires a closing tag."
 *
 * Der Browser lädt so ein iframe trotzdem - er behandelt den Rawtext als bis
 * zum Dateiende laufend. Ein Austausch ohne diese Behandlung hätte genau die
 * Lücke wieder aufgerissen, die FAB-014 geschlossen hat.
 *
 * Der Kern meldet den Zustand aber: paused_at_incomplete_token(). Deshalb
 * wird dann ein Schlusstag an eine KOPIE gehängt, erneut gelesen und die
 * Ergänzung hinterher abgeschnitten - genau die Struktur, die der Browser
 * sieht. Byte-treu, weil die Ergänzung hinter allem steht, was verändert wird.
 *
 * @param string $content HTML.
 * @return string|null
 */
function dt_consent_block_iframes_with_processor( $content ) {
	$erster = dt_consent_walk_iframes( (string) $content );

	if ( ! $erster['abgebrochen'] ) {
		return $erster['html'];
	}

	$ergaenzung = '</iframe>';
	$zweiter    = dt_consent_walk_iframes( (string) $content . $ergaenzung );

	if ( $zweiter['abgebrochen'] ) {
		return null;
	}

	$laenge = strlen( $ergaenzung );

	if ( substr( $zweiter['html'], -$laenge ) !== $ergaenzung ) {
		// Die Ergänzung steht nicht mehr am Ende - dann ist unklar, was
		// abzuschneiden wäre. Nicht raten, sondern der Notbremse überlassen.
		return null;
	}

	return substr( $zweiter['html'], 0, -$laenge );
}

/**
 * Geht alle iframes durch und macht die einwilligungspflichtigen unschädlich.
 *
 * @param string $html HTML.
 * @return array{html: string, abgebrochen: bool}
 */
function dt_consent_walk_iframes( $html ) {
	$p = new WP_HTML_Tag_Processor( $html );

	while ( $p->next_tag( array( 'tag_name' => 'IFRAME' ) ) ) {
		dt_consent_neutralise_iframe( $p );
	}

	return array(
		'html'        => $p->get_updated_html(),
		'abgebrochen' => $p->paused_at_incomplete_token(),
	);
}

/**
 * Macht EIN iframe unschädlich, wenn sein Inhalt Einwilligung braucht.
 *
 * DER SERVER ARBEITET NUR NOCH SUBTRAKTIV (FAB-019)
 *
 * Bis 0.18.1 baute der Server einen vollständigen Platzhalter - ein div mit
 * Text und Schaltfläche - und übernahm dabei die restlichen Attribute des
 * Originals. Genau daran sind zwei der sieben Befunde entstanden: Ein
 * unquotiertes src und ein srcdoc überlebten im Platzhalter, der dann selbst
 * lud. Beides waren Lücken in einer STREICHLISTE, und eine Streichliste ist
 * so vollständig wie das Wissen ihres Autors.
 *
 * Deshalb wird jetzt umgekehrt vorgegangen: Übernommen wird nur, was auf
 * einer Positivliste steht (Rahmenhandbuch Regel 2.3); alles andere wird
 * entfernt. Der Server gibt damit kein fremdes Attribut mehr aus - er kann
 * gar keines mehr durchlassen.
 *
 * Text und Schaltfläche baut das Frontend-Skript. Ohne JavaScript sieht der
 * Besucher eine leere, gerahmte Fläche statt einer Erklärung - ohne
 * JavaScript gibt es allerdings ohnehin keine Möglichkeit einzuwilligen. Die
 * Grenze steht in readme.txt.
 *
 * @param WP_HTML_Tag_Processor $p Der Leser, auf einem IFRAME stehend.
 * @return void
 */
function dt_consent_neutralise_iframe( $p ) {
	$src    = $p->get_attribute( 'src' );
	$srcdoc = $p->get_attribute( 'srcdoc' );

	$adresse   = is_string( $src ) ? dt_consent_normalize_url( $src ) : '';
	$host      = '' !== $adresse ? wp_parse_url( $adresse, PHP_URL_HOST ) : null;
	$kategorie = is_string( $host ) && '' !== $host ? dt_consent_category_for_iframe_host( $host ) : null;

	$blockieren = dt_consent_category_needs_consent( $kategorie );

	if ( ! $blockieren && is_string( $srcdoc ) && '' !== $srcdoc ) {
		$befund = dt_consent_srcdoc_verdict( $srcdoc );

		if ( $befund['blockieren'] ) {
			$blockieren = true;

			// Die im srcdoc gefundene Kategorie, sonst die Rückfallkategorie.
			// Sie kann leer sein - siehe dt_consent_fallback_category().
			$kategorie = '' !== (string) $befund['kategorie']
				? $befund['kategorie']
				: dt_consent_fallback_category();
		}
	}

	if ( ! $blockieren ) {
		/*
		 * FAB-020, B-5: Dieses iframe bleibt stehen - und damit auch alles,
		 * was im Inhalt an data-dtc-* danebensteht. Das Frontend liest genau
		 * diese Attribute und gibt danach frei. Ein von Hand geschriebenes
		 * data-dtc-src mit data-dtc-cat="necessary" hat deshalb gemessen dazu
		 * gefuehrt, dass der Klick auf "Alle ablehnen" den Drittanbieter
		 * geladen hat.
		 *
		 * Der Server ist die einzige Quelle dieser Attribute. Was er nicht
		 * selbst gesetzt hat, nimmt er hier weg.
		 */
		dt_consent_strip_own_attributes( $p );

		return;
	}

	/*
	 * DIESER RUECKFALL HAENGT AN GENAU EINER EINSETZSTELLE - dem "%s" im
	 * Einbettungshinweis ('This content is provided by %s. ...',
	 * includes/registry.php), und nirgends sonst.
	 *
	 * Das ist die Bedingung, unter der ein uebersetztes Substantiv in einem
	 * Platzhalter zulaessig ist: Es fuellt dieselbe syntaktische Stelle wie
	 * der Anbietername, der sonst dort steht. Wer diesen Text ein zweites Mal
	 * verwendet, bricht die Zusage - eine Sprache mit Genus oder Fall braucht
	 * die Form dann womoeglich anders, und die zweite Einsetzstelle bekaeme
	 * stillschweigend die falsche.
	 *
	 * Wer eine zweite Verwendung braucht, nimmt einen eigenen Text.
	 */
	$anbieter = is_string( $host ) && '' !== $host
		? dt_consent_provider_for_iframe_host( $host )
		: __( 'a third-party provider', 'dt-pm-consent' );

	// Erst alles wegnehmen, was nicht ausdrücklich bleiben darf.
	foreach ( (array) $p->get_attribute_names_with_prefix( '' ) as $name ) {
		if ( ! in_array( strtolower( (string) $name ), dt_consent_iframe_keep_attributes(), true ) ) {
			$p->remove_attribute( (string) $name );
		}
	}

	/*
	 * FAB-020, B-3: Was weggenommen wird, wird gesichert.
	 *
	 * Bis 0.20.0 wurde srcdoc entfernt (es steht nicht auf der Positivliste)
	 * und data-dtc-src auf die - bei einem iframe ohne src leere - Adresse
	 * gesetzt. Im Frontend ist '' falsy, also gab es keine Wiederherstellung:
	 * Der Inhalt war weg und existierte nirgends mehr. Auch ein Besucher, der
	 * ausdruecklich zustimmte, sah ihn nie wieder.
	 *
	 * data-dtc-src wird deshalb nur noch gesetzt, wenn es eine Adresse gibt -
	 * ein leeres data-dtc-src behauptet eine wiederherstellbare Quelle, die es
	 * nicht gibt.
	 *
	 * srcdoc wandert base64-kodiert nach data-dtc-srcdoc. Roh waere es
	 * ebenfalls korrekt kodiert, muesste danach aber noch KSES,
	 * Cache-Plugins und HTML-Minifizierer heil ueberstehen. Base64 macht
	 * daraus eine unauffaellige Zeichenkette und folgt derselben Form, die das
	 * Plugin fuer Admin-Snippets schon benutzt (data-dtc-b64).
	 */
	if ( '' !== $adresse ) {
		$p->set_attribute( 'data-dtc-src', $adresse );
	}

	if ( is_string( $srcdoc ) && '' !== $srcdoc ) {
		$p->set_attribute( 'data-dtc-srcdoc', base64_encode( $srcdoc ) );
	}

	$p->set_attribute( 'data-dtc-cat', (string) $kategorie );
	$p->set_attribute( 'data-dtc-provider', $anbieter );
}

/**
 * Nimmt einem Element sämtliche data-dtc-*-Attribute ab.
 *
 * Gebraucht für jedes iframe, das der Filter sieht und stehen lässt: Die
 * Markierungen des Plugins sind eine Zusicherung des Servers an das Frontend,
 * und was im Beitragstext steht, ist keine Zusicherung des Servers.
 *
 * Reichweite: Das greift überall, wo der Filter läuft - the_content,
 * widget_text, embed_oembed_html. Ein iframe, das ein Theme direkt in eine
 * Template-Datei schreibt, wird nicht erfasst; deshalb steht im Frontend eine
 * zweite Sperre (siehe applyConsent(), FAB-020).
 *
 * @param WP_HTML_Tag_Processor $p Der Leser, auf dem aktuellen Tag stehend.
 * @return void
 */
function dt_consent_strip_own_attributes( $p ) {
	foreach ( (array) $p->get_attribute_names_with_prefix( 'data-dtc-' ) as $name ) {
		$p->remove_attribute( (string) $name );
	}
}

/**
 * Die Attribute, die ein blockiertes iframe behalten darf (AK-198).
 *
 * POSITIVLISTE, KEINE STREICHLISTE. Aufgenommen wird nur, was für die
 * Darstellung gebraucht wird und keinen Ladevorgang auslösen kann. Alles
 * andere - src, srcdoc, style mit url(), data-src, poster, name, sandbox,
 * allow - entsteht am Platzhalter gar nicht erst.
 *
 * Wer hier etwas hinzufügt, muss die Frage beantworten: Kann dieses Attribut
 * dazu führen, dass der Browser etwas nachlädt? Bei Zweifel gehört es nicht
 * auf die Liste.
 *
 * @return string[]
 */
function dt_consent_iframe_keep_attributes() {
	return array( 'width', 'height', 'title', 'loading' );
}

/**
 * Die Kategorie, die der Inhalt eines srcdoc verlangt - oder null.
 *
 * WARUM srcdoc ÜBERHAUPT BEHANDELT WIRD (Befund N-6)
 *
 * srcdoc schlägt nach WHATWG das src: Der Inhalt wird geparst, und seine
 * Unterressourcen laden. Bis 0.18.1 kam das Attribut im ganzen Plugin nicht
 * vor - ein iframe mit srcdoc lud unbehelligt, und wo eines daneben ein
 * erkanntes src hatte, wanderte das srcdoc unverändert in den Platzhalter.
 *
 * DIE REGEL
 *
 * srcdoc hat keinen Host, und das ganze Modell dieses Plugins ist hostbasiert.
 * Gelesen wird der Inhalt deshalb mit demselben Leser:
 *
 *   1. Verweist er auf einen Host, der Einwilligung braucht -> blockieren.
 *   2. Enthält er ein <script> -> blockieren. Ein Skript kann zur Laufzeit
 *      alles nachladen; das Plugin kann es nicht beurteilen, und im Zweifel
 *      wird nicht durchgelassen.
 *   3. Sonst -> stehen lassen.
 *
 * Punkt 2 ist die einzige bewusst in Kauf genommene Überblockierung dieses
 * Auftrags. Sie steht in readme.txt, damit ein Betreiber, dem ein Element
 * nicht mehr lädt, den Grund findet. Die Alternative wäre, ein Skript
 * unbekannter Wirkung ungefragt laufen zu lassen - bei einem Consent-Plugin
 * die schlechtere Seite des Irrtums.
 *
 * DIE RÜCKGABE TRENNT ZWEI FRAGEN
 *
 * "blockieren" beantwortet, OB - "kategorie" beantwortet, WORAUF. Beides
 * zusammen in einem Wert auszudrücken ginge schief: Ein blockierter Inhalt
 * ohne zuzuordnende Kategorie ist ein gültiger Fall, und ein leerer Slug
 * darf dann nicht als "nicht blockieren" gelesen werden.
 *
 * @param string $srcdoc Der Inhalt des Attributs, bereits dekodiert.
 * @return array{blockieren: bool, kategorie: string}
 */
function dt_consent_srcdoc_verdict( $srcdoc ) {
	$blockiert = array( 'blockieren' => true, 'kategorie' => '' );
	$frei      = array( 'blockieren' => false, 'kategorie' => '' );

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		// Ohne Leser nicht beurteilbar - und was nicht beurteilbar ist, wird
		// blockiert.
		return $blockiert;
	}

	$p = new WP_HTML_Tag_Processor( (string) $srcdoc );

	while ( $p->next_tag() ) {
		if ( 'SCRIPT' === $p->get_tag() ) {
			return $blockiert;
		}

		foreach ( array( 'src', 'data', 'poster', 'srcdoc' ) as $attribut ) {
			$wert = $p->get_attribute( $attribut );

			if ( ! is_string( $wert ) || '' === $wert ) {
				continue;
			}

			$host = wp_parse_url( dt_consent_normalize_url( $wert ), PHP_URL_HOST );

			if ( ! is_string( $host ) || '' === $host ) {
				continue;
			}

			$kategorie = dt_consent_category_for_iframe_host( $host );

			if ( dt_consent_category_needs_consent( $kategorie ) ) {
				return array( 'blockieren' => true, 'kategorie' => (string) $kategorie );
			}
		}
	}

	// Abgebrochen heisst: nicht zu Ende gelesen, also nicht beurteilt.
	return $p->paused_at_incomplete_token() ? $blockiert : $frei;
}

/**
 * Die Kategorie für einen Inhalt, der nicht beurteilt werden konnte.
 *
 * WOZU DAS GEBRAUCHT WIRD
 *
 * Ein srcdoc hat keinen Host - es gibt also nichts, woraus sich eine
 * Kategorie ableiten ließe. Blockiert werden muss es trotzdem, wenn sein
 * Inhalt nicht zu beurteilen ist. Dann braucht der Platzhalter aber eine
 * Kategorie, sonst kann der Besucher ihn nie freigeben: Das Frontend
 * schaltet nach Kategorie frei.
 *
 * Genommen wird "external_media" - dort gehören eingebettete Inhalte hin.
 * Hat der Betreiber diese Kategorie gelöscht, wird die erste nicht
 * notwendige genommen. Gibt es überhaupt keine, ist der Inhalt dauerhaft
 * blockiert: Ohne eine Kategorie, in die eingewilligt werden kann, GIBT es
 * keine Einwilligung - und dann ist Blockieren die einzige richtige Antwort,
 * auch wenn es unbequem ist.
 *
 * @return string Kategorie-Slug, oder '' wenn es keine freigebbare gibt.
 */
function dt_consent_fallback_category() {
	$kategorien = dt_consent_get_categories();
	$erste      = '';

	foreach ( $kategorien as $kategorie ) {
		$slug = isset( $kategorie['slug'] ) ? (string) $kategorie['slug'] : '';

		if ( '' === $slug || DT_CONSENT_NECESSARY === $slug || ! empty( $kategorie['required'] ) ) {
			continue;
		}

		if ( 'external_media' === $slug ) {
			return $slug;
		}

		if ( '' === $erste ) {
			$erste = $slug;
		}
	}

	return $erste;
}

/**
 * Callback zur Notbremse - siehe dt_consent_filter_embedded_iframes().
 *
 * Gibt seit 0.19.0 dieselbe Gestalt aus wie der Hauptweg: ein iframe ohne
 * jedes Attribut des Originals. Der Notbremse fehlt ein verlässlicher Weg,
 * Attribute einzeln zu lesen - genau das ist ihre Schwäche. Also übernimmt
 * sie keines. Was dabei verloren geht (Breite, Höhe), ist Beiwerk; was
 * gewonnen wird, ist die Gewissheit, dass nichts Ladendes durchkommt.
 */
function dt_consent_replace_iframe( $matches ) {
	$attributes = isset( $matches[1] ) ? $matches[1] : '';

	if ( ! preg_match( '#(?<![-\w])src\s*=\s*["\']([^"\']+)["\']#i', $attributes, $src_match ) ) {
		return $matches[0];
	}

	$src  = dt_consent_normalize_url( $src_match[1] );
	$host = wp_parse_url( $src, PHP_URL_HOST );

	if ( ! $host ) {
		return $matches[0];
	}

	$category = dt_consent_category_for_iframe_host( $host );

	if ( ! dt_consent_category_needs_consent( $category ) ) {
		return $matches[0];
	}

	return sprintf(
		'<iframe data-dtc-src="%1$s" data-dtc-cat="%2$s" data-dtc-provider="%3$s"></iframe>',
		esc_attr( $src ),
		esc_attr( (string) $category ),
		esc_attr( dt_consent_provider_for_iframe_host( $host ) )
	);
}

/**
 * Anbietername zu einem iframe-Host, oder der Host selbst als Rückfallwert.
 *
 * Der Rückfall ist Absicht: Ein Platzhalter, der "youtube.com" statt
 * "Google Ireland Limited" nennt, ist unvollständig, aber immer noch
 * informativ. Ein Platzhalter ganz ohne Anbieternennung wäre es nicht.
 */
function dt_consent_provider_for_iframe_host( $host ) {
	$host = dt_consent_normalize_host( $host );

	/*
	 * OHNE AUFLOESUNG, und das ist kein Versehen: Diese Stelle nennt Anbieter
	 * oder Namen, und genau diese beiden Felder werden nicht uebersetzt
	 * (Begruendung an dt_consent_dienste_angezeigt()). Ein Aufruf hier waere
	 * folgenlos und wuerde glauben machen, es passiere etwas.
	 */
	foreach ( dt_consent_get_services() as $service ) {
		if ( empty( $service['iframe_hosts'] ) || ! is_array( $service['iframe_hosts'] ) ) {
			continue;
		}

		foreach ( $service['iframe_hosts'] as $candidate ) {
			$candidate = dt_consent_normalize_host( $candidate );

			if ( '' === $candidate ) {
				continue;
			}

			if ( $host === $candidate || dt_consent_str_ends_with( $host, '.' . $candidate ) ) {
				if ( ! empty( $service['provider'] ) ) {
					return $service['provider'];
				}

				if ( ! empty( $service['name'] ) ) {
					return $service['name'];
				}
			}
		}
	}

	return $host;
}

/**
 * Macht ein Script-Tag im Snippet unschaedlich - auf jeder WordPress-Fassung.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WARUM DAS NICHT DER KERN MACHT
 *
 * `wp_get_inline_script_tag()` entschaerft den Inhalt erst seit WordPress 7.0
 * (ueber `WP_HTML_Tag_Processor::set_modifiable_text()`). Auf 6.2 bis 6.8 ist
 * die Funktion ein `sprintf` mit dem Inhalt, wie er kommt - in den amtlichen
 * Abbildern nachgesehen am 02.11.2026.
 *
 * Wir sagen `Requires at least: 6.2`. Ohne diese Funktion waere die Behebung
 * genau dort wirkungslos, wo die meisten Installationen stehen.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WAS ERSETZT WIRD, UND WARUM BEIDE RICHTUNGEN
 *
 * Nicht nur `</script`, sondern auch `<script`. Das ist keine Vorsicht: Nach
 * dem HTML-Standard bringt ein blankes `<script` im Skriptinhalt den Parser in
 * einen anderen Zustand, und danach endet das Element an einer anderen Stelle.
 * Der Kern ab 7.0 ersetzt deshalb ebenfalls beide - gemessen:
 *
 *   document.write("<script src=x></script>");
 *   document.write("<\u0073cript src=x></\u0073cript>");
 *
 * `s` ist das "s". JavaScript liest die Ersetzung in einer
 * Zeichenkette als genau dasselbe Zeichen; der Browser sieht aber kein
 * Script-Tag mehr. Und ausserhalb einer Zeichenkette kann `script` in
 * gueltigem JavaScript nicht hinter einem `<` stehen.
 *
 * AUF 7.0 UND NEUER TUT DER KERN DANACH NICHTS MEHR: Er sucht `<script` und
 * findet keines - die Ersetzung ist damit nicht doppelt, sondern einmal.
 *
 * @param string $javascript Das Snippet, wie der Betreiber es eingefuegt hat.
 * @return string Dasselbe Snippet, ohne Ausbruchsmoeglichkeit.
 */
function dt_consent_snippet_entschaerfen( $javascript ) {
	return str_ireplace(
		array( '</script', '<script' ),
		array( '</\u0073cript', '<\u0073cript' ),
		(string) $javascript
	);
}

/**
 * Gibt die in der Registry hinterlegten Inline-Snippets als inerte
 * Platzhalter aus (Tag-Manager, Pixel).
 *
 * Der Code wird base64-kodiert in ein Attribut gelegt, nicht als Textinhalt
 * des Elements. Grund: Ein Snippet, das selbst die Zeichenfolge für ein
 * schließendes script-Tag enthält - bei Werbepixeln durchaus üblich, die
 * ihrerseits Skripte schreiben - würde das umgebende Element vorzeitig
 * beenden. Der Rest des Snippets landete dann als sichtbarer Text auf der
 * Seite, und was danach kommt, wird zu ausführbarem Markup. Die Kodierung
 * schließt diesen ganzen Fehlerfall aus.
 */
function dt_consent_render_registry_snippets() {
	foreach ( dt_consent_get_services() as $service ) {
		if ( empty( $service['inline_script'] ) ) {
			continue;
		}

		$category = isset( $service['category'] ) ? $service['category'] : '';

		/*
		 * Hier gilt die UMGEKEHRTE Fail-Safe-Richtung als beim Blocking von
		 * Skript-Handles und iframes - ein Punkt, den eine Sicherheitsprüfung
		 * zu Recht bemängelt hat.
		 *
		 * Bei fremden Skripten bedeutet "Kategorie unbekannt" zu Recht "nicht
		 * anfassen": Das Plugin weiß nichts über sie und darf die Website
		 * nicht lahmlegen.
		 *
		 * Ein Inline-Snippet dagegen hat jemand HIER eingetragen. Es ist
		 * seiner Natur nach einwilligungsbedürftig - es sind Tag-Manager und
		 * Zählpixel. Eine leere oder unbekannte Kategorie ist deshalb kein
		 * Freibrief, sondern ein Konfigurationsfehler, und im Zweifel wird
		 * blockiert statt ausgeführt.
		 *
		 * Deshalb: Vergleich auf EXAKT "necessary".
		 *
		 * NACHTRAG 0.22.0: Diese Stelle hatte recht - und war eine
		 * Notloesung an der falschen Stelle. Der Kommentar hat den Fehler in
		 * dt_consent_category_needs_consent() benannt ("liefert bei '' false")
		 * und ihn hier lokal umgangen, statt ihn dort zu beheben. Genau
		 * deshalb blieb er auf den beiden anderen Blockierwegen offen, bis
		 * Pruflauf 8 ihn gemessen hat. Die Funktion ist jetzt richtig; der
		 * exakte Vergleich bleibt, weil er an dieser Stelle klarer liest.
		 */
		if ( DT_CONSENT_NECESSARY === $category ) {
			// Notwendige Snippets dürfen sofort laufen.
			/*
			 * UEBER DEN KERN, NICHT ROH (Rueckmeldung des Pruefteams,
			 * 02.11.2026).
			 *
			 * Hier stand bis 1.1.3 ein printf() mit dem Snippet roh im Tag,
			 * begruendet mit "nur ueber manage_options pflegbar". Das stimmte
			 * und traf den Punkt nicht:
			 *
			 * Gemessen am 02.11.2026 - ein Snippet, das ein schliessendes
			 * Script-Tag enthaelt, beendete das Tag mitten drin. Der Rest
			 * wurde Markup, ein ueberzaehliges Tag-Ende blieb stehen, und das
			 * Banner lag mitten im Schaden. DAS BRAUCHT KEINEN ANGREIFER: Wer
			 * ein Snippet aus einer Einbau-Anleitung einfuegt, in der
			 * document.write mit einem Script-Tag vorkommt, zerreisst seine
			 * eigene Seite.
			 *
			 * UND DER SICHERE WEG STAND SCHON ACHT ZEILEN WEITER: Der Zweig
			 * fuer einwilligungspflichtige Snippets kodiert nach base64 in
			 * ein data-Attribut. Nur dieser Zweig hier war roh.
			 *
			 * KORREKTUR VOM 02.11.2026, AUS DER MODELLDURCHSICHT ZU 1.1.4:
			 *
			 * Hier stand, wp_get_inline_script_tag() entschaerfe das Tag-Ende.
			 * Das Pruefmodell hat die Fassungsfrage gestellt, und sie war
			 * berechtigt. In den amtlichen Abbildern nachgesehen:
			 *
			 *   6.2  6.4  6.6  6.8   sprintf, KEINE Entschaerfung
			 *   7.0  7.1              Entschaerfung ueber den Tag-Processor
			 *
			 * Auf 6.2 tut die Funktion buchstaeblich dasselbe wie der printf,
			 * der hier vorher stand. Gemessen hatte ich im Zwilling - und der
			 * laeuft auf 7.1.3. Eine Messung auf EINER Fassung als Aussage
			 * ueber die zugesagte Spanne: derselbe Fehler wie am 28.09.2026,
			 * und diesmal haette er den Hauptfix dieser Fassung bei der
			 * Mehrheit der Installationen wirkungslos gemacht.
			 *
			 * DESHALB ENTSCHAERFEN WIR SELBST, vor dem Aufruf. Das gilt auf
			 * jeder Fassung ab 6.2 und haengt an keiner Kernfassung.
			 *
			 * Die Leer-Rueckgabe des Kerns trifft nur type="text/plain" -
			 * siehe den Block in
			 * dt_consent_filter_inline_script_attributes().
			 *
			 * Unser eigener Filter auf wp_inline_script_attributes greift hier
			 * NICHT: dt_consent_handle_from_inline_id() gibt fuer
			 * "dtc-snippet-..." eine leere Zeichenkette zurueck. Auch
			 * gemessen, nicht angenommen.
			 */
			/*
			 * DIE AUSNAHME STEHT WIEDER IN DER ZEILE - UND DAS IST EINE
			 * KORREKTUR AN MEINER ENTSCHEIDUNG VON GESTERN.
			 *
			 * Ich hatte sie in phpcs-sicherheit.xml.dist verschoben, mit der
			 * Begruendung, eine Zusage gehoere an eine sichtbare Stelle und
			 * nicht in eine Zeile. Das war fuer UNSER Werkzeug richtig und
			 * fuer das des Verzeichnisses falsch:
			 *
			 * PLUGIN CHECK LIEST UNSEREN REGELSATZ NICHT. Gemeldet im Lauf
			 * 41593417220 als ERROR an genau dieser Zeile - und Plugin Check
			 * ist das Werkzeug, dessen Ausgabe das Pruefteam sieht.
			 *
			 * Die Anmerkung in der Zeile ist das Einzige, was BEIDE Werkzeuge
			 * beachten. Deshalb steht sie hier, und deshalb steht im
			 * Regelsatz keine zweite Zusage daneben.
			 *
			 * WARUM SIE BERECHTIGT IST: wp_get_inline_script_tag() gibt
			 * fertiges Markup des Kerns zurueck - Attribute maskiert, der
			 * Inhalt von dt_consent_snippet_entschaerfen() entschaerft. Durch
			 * esc_html() geschickt waere das Tag zerstoert.
			 */
			// phpcs:ignore WordPress.Security.EscapeOutput -- Fertiges Markup des Kerns; der Inhalt ist in dt_consent_snippet_entschaerfen() entschaerft.
			echo wp_get_inline_script_tag(
				dt_consent_snippet_entschaerfen( (string) $service['inline_script'] ),
				array( 'id' => 'dtc-snippet-' . $service['id'] )
			);
			continue;
		}

		printf(
			'<script type="text/plain" id="dtc-snippet-%1$s" data-dtc-cat="%2$s" data-dtc-b64="%3$s"></script>' . "\n",
			esc_attr( $service['id'] ),
			esc_attr( $category ),
			esc_attr( base64_encode( $service['inline_script'] ) ) // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Kodierung, keine Verschleierung; siehe Docblock.
		);
	}
}

/*
 * ---------------------------------------------------------------------------
 * DER @import IN EINEM INLINE-STILBLOCK (FAB-027, zweiter Teil)
 * ---------------------------------------------------------------------------
 */

/**
 * Entfernt aus einem Stilblock die `@import`, deren Host Einwilligung braucht.
 *
 * WARUM GENAU DIESER WEG UND KEIN ANDERER
 *
 * Gemessen am 08.09.2026: Von fünf Wegen aus CSS zu einer Fremdadresse lassen
 * vier ohne Einwilligung durch. Aufgehalten wird bis hierher nur das
 * `<link rel="stylesheet">` (dt_consent_filter_style_tag). Dieser Weg ist der
 * einzige der übrigen vier, der **sicher** zu schließen ist, und der Grund ist
 * der Besitz:
 *
 *   Der Inhalt von wp_add_inline_style() ist UNSER EIGENER STRING. Er geht
 *   durch WordPress, liegt vor der Ausgabe in $wp_styles->registered[…]->extra
 *   und lässt sich ändern, ohne eine fremde Datei anzufassen.
 *
 * Die anderen beiden bleiben offen, und das ist eine Entscheidung:
 *
 *   Eine EIGENE STILDATEI mit fremdem `@import` ließe sich nur ganz aufhalten.
 *   Dieselbe Datei trägt in der Praxis das Layout - die Seite bräche. Vorgabe
 *   bleibt: melden, nicht aufhalten.
 *
 *   Ein vom Theme DIREKT INS MARKUP geschriebener `<style>`-Block geht an
 *   WordPress vorbei. Das ist die dokumentierte Grenze seit 0.32.0, und sie
 *   bleibt es - die Ausgabe bei jedem Aufruf zu durchsuchen wäre der Preis.
 *
 * WARUM NUR `@import` UND NICHT JEDES `url()`
 *
 * Ein `@import` ist eine ganze Anweisung. Sie fällt heraus, und was
 * danebensteht, bleibt gültiges CSS - kein Layoutverlust für den Rest. Ein
 * `url()` steht dagegen INNERHALB einer Deklaration (`src:`,
 * `background-image:`); es zu entfernen hieße, die Regel zu verstehen, in der
 * es steht. Ein solches Vorkommen wird deshalb nicht angefasst - es fällt
 * unter "melden, nicht aufhalten" wie die eigene Stildatei.
 *
 * OHNE ANSEHEN DES BESUCHERS, und das ist die Cache-Regel (AK-48): Das
 * ausgelieferte HTML ist für jeden Besucher dasselbe. Aufgehalten wird immer,
 * freigegeben wird im Browser - genau wie beim `<link>`.
 *
 * @param string        $css       Der Inhalt eines Stilblocks.
 * @param callable|null $aufloeser Host zu Kategorie; null nimmt die echte.
 * @return array css und aufgehalten (je Adresse und Kategorie).
 */
function dt_consent_neutralisiere_inline_css( $css, $aufloeser = null ) {
	$css = (string) $css;

	if ( null === $aufloeser ) {
		$aufloeser = 'dt_consent_category_for_script_host';
	}

	$aufgehalten = array();

	if ( false === stripos( $css, '@import' ) ) {
		return array(
			'css'         => $css,
			'aufgehalten' => $aufgehalten,
		);
	}

	/*
	 * Jede @import-Anweisung als Ganzes. Bis zum Semikolon, weil dort die
	 * Anweisung endet - auch die Formen mit Medienabfrage
	 * ("@import url(...) screen and (min-width:1px);") und die ohne url()
	 * ("@import 'https://...';").
	 */
	$neu = preg_replace_callback(
		'/@import[^;]*;/i',
		static function ( $treffer ) use ( $aufloeser, &$aufgehalten ) {
			$anweisung = (string) $treffer[0];

			if ( ! preg_match( '#(?:https?:)?//[^"\'\)\s;]+#i', $anweisung, $adresse ) ) {
				// Ein @import auf eine eigene, relative Datei. Der geht
				// nirgendwohin und bleibt.
				return $anweisung;
			}

			$roh = dt_consent_normalize_url( $adresse[0] );

			// Protokollrelativ ("//fonts.googleapis.com/...") - wp_parse_url
			// liest den Host auch dort, aber die Adresse, die der Browser
			// später bekommt, braucht ein Schema.
			$voll = 0 === strpos( $roh, '//' ) ? 'https:' . $roh : $roh;
			$host = wp_parse_url( $voll, PHP_URL_HOST );

			if ( ! is_string( $host ) || '' === $host ) {
				return $anweisung;
			}

			$kategorie = call_user_func( $aufloeser, $host );

			if ( ! dt_consent_category_needs_consent( $kategorie ) ) {
				return $anweisung;
			}

			$aufgehalten[] = array(
				'adresse'   => $voll,
				'kategorie' => (string) $kategorie,
			);

			// DIE ANWEISUNG FAELLT GANZ HERAUS. Eine mit veränderter Adresse
			// stehenzulassen wäre schlimmer als nichts: Der Browser ruft sie
			// ab, bekommt einen Fehler, und die Anfrage - mit der IP-Adresse
			// des Besuchers - ist trotzdem gelaufen.
			return '';
		},
		$css
	);

	if ( null === $neu ) {
		// preg_replace_callback kann bei kaputter Eingabe null liefern. Dann
		// bleibt der Block, wie er war - ein Stilblock, der beim Aufhalten
		// verschwindet, nimmt das Layout mit.
		return array(
			'css'         => $css,
			'aufgehalten' => array(),
		);
	}

	return array(
		'css'         => (string) $neu,
		'aufgehalten' => $aufgehalten,
	);
}

/**
 * Der Merkzettel der aufgehaltenen Adressen - EIN Speicher, als Referenz.
 *
 * Mein erster Entwurf hatte hier zwei statische Listen: eine, in die
 * geschrieben wurde, und eine, die zurueckgesetzt wurde. Beide sahen
 * plausibel aus, und das Abholen haette nie geleert - der Fuss haette
 * ausgegeben, was der Kopf schon hatte. Deshalb genau eine Stelle, und alles
 * andere greift ueber sie zu.
 *
 * @return array
 */
function &dt_consent_import_speicher() {
	static $liste = array();

	return $liste;
}

/**
 * Merkt eine aufgehaltene Adresse.
 *
 * @param array $fund adresse, kategorie, handle.
 */
function dt_consent_merke_aufgehaltenen_import( $fund ) {
	$liste   =& dt_consent_import_speicher();
	$liste[] = $fund;
}

/**
 * Nimmt die Liste und leert sie.
 *
 * Leeren beim Abholen, damit der Fuss nur ausgibt, was der Kopf nicht schon
 * hatte - ohne einen zweiten Zustand, den jemand pflegen muss.
 *
 * @return array
 */
function dt_consent_nimm_aufgehaltene_importe() {
	$liste =& dt_consent_import_speicher();
	$kopie = $liste;
	$liste = array();

	return $kopie;
}

/**
 * Geht die registrierten Stilblöcke durch und neutralisiert sie.
 *
 * Zweimal aufgerufen - im Kopf und im Fuß -, weil WordPress auch im Fuß noch
 * Stile ausgeben kann. Ein Block, der schon durch ist, enthält keinen
 * einwilligungsbedürftigen @import mehr; der zweite Lauf findet dort nichts
 * und kostet nichts.
 */
function dt_consent_neutralisiere_inline_stile() {
	global $wp_styles;

	if ( ! is_object( $wp_styles ) || ! isset( $wp_styles->registered ) || ! is_array( $wp_styles->registered ) ) {
		return;
	}

	foreach ( $wp_styles->registered as $handle => $eintrag ) {
		if ( ! is_object( $eintrag ) || ! isset( $eintrag->extra ) || ! is_array( $eintrag->extra ) ) {
			continue;
		}

		if ( ! isset( $eintrag->extra['after'] ) || ! is_array( $eintrag->extra['after'] ) ) {
			continue;
		}

		foreach ( $eintrag->extra['after'] as $i => $stueck ) {
			if ( ! is_string( $stueck ) ) {
				continue;
			}

			$ergebnis = dt_consent_neutralisiere_inline_css( $stueck );

			if ( array() === $ergebnis['aufgehalten'] ) {
				continue;
			}

			$wp_styles->registered[ $handle ]->extra['after'][ $i ] = $ergebnis['css'];

			foreach ( $ergebnis['aufgehalten'] as $fund ) {
				$fund['handle'] = (string) $handle;

				dt_consent_merke_aufgehaltenen_import( $fund );
			}
		}
	}

	// Und gleich einreihen - siehe dort, warum nicht ausgegeben wird.
	dt_consent_reiche_aufgehaltene_importe_ein();
}

/**
 * Reiht jede aufgehaltene Adresse als STYLESHEET EIN - und lässt sie damit
 * durch dieselbe Blockade laufen wie jedes andere.
 *
 * **DER ERSTE ENTWURF HAT HIER MARKUP GESCHRIEBEN, UND DAS TOR HAT IHN
 * ZURECHT ROT GEMACHT.** Er gab ein `<link rel="stylesheet">` mit printf aus.
 * PHPCS hat das gemeldet:
 *
 *     ERROR | Stylesheets must be registered/enqueued via wp_enqueue_style()
 *           | (WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet)
 *
 * Die Regel prüft genau das, was dieses Plugin an Themes kritisiert: eine
 * Stildatei, die an der WordPress-Schnittstelle vorbeigeht. Sie zu
 * unterdrücken hieße, die eigene Schwelle für sich selbst zu senken.
 *
 * Der Ausweg ist kürzer als die Ausnahme. Die Adresse wird ganz normal
 * eingereiht - und `dt_consent_filter_style_tag()` macht daraus genau die
 * aufgehaltene Form, die vorher von Hand geschrieben wurde: ohne href, mit
 * data-dtc-href und data-dtc-cat. Ein Mechanismus statt zwei, und die
 * Freigabe im Browser ist dieselbe.
 *
 * Der Handle trägt den Hash der Adresse: Dieselbe Schrift, zweimal
 * aufgehalten, ergibt denselben Handle - WordPress reiht sie einmal ein.
 *
 * $ver ist null und nicht false: false hängt die WordPress-Fassung an die
 * Adresse, und die Adresse soll die des Anbieters bleiben.
 */
function dt_consent_reiche_aufgehaltene_importe_ein() {
	$liste = dt_consent_nimm_aufgehaltene_importe();

	foreach ( $liste as $fund ) {
		$adresse = isset( $fund['adresse'] ) ? (string) $fund['adresse'] : '';

		if ( '' === $adresse ) {
			continue;
		}

		/*
		 * OHNE FASSUNGSNUMMER, UND DAS IST EINE ENTSCHEIDUNG GEGEN DEN SNIFF.
		 *
		 * WordPress.WP.EnqueuedResourceParameters.MissingVersion verlangt eine
		 * Fassung, damit der Browser eine geaenderte Datei neu holt. Das ist
		 * bei einer EIGENEN Datei richtig und hier falsch: Der vierte
		 * Parameter haengt "?ver=..." an die Adresse - und diese Adresse ist
		 * die des Anbieters. Sie geht unveraendert in das data-dtc-href und
		 * von dort nach der Einwilligung an den Browser.
		 *
		 * Mit Fassung stuende in der Anfrage an Google unsere Fassungsnummer.
		 * Das ist eine Angabe ueber diese Installation, die ein
		 * Einwilligungswerkzeug nicht an einen Dritten schickt - und die
		 * Zwischenspeicherung, die der Sniff schuetzen will, entscheidet bei
		 * einer fremden Datei ohnehin der Anbieter.
		 */
		/*
		 * DER PRAEFIX IST 'dt-consent-gehalten-' UND NICHT 'dtc-gehalten-'.
		 *
		 * Dieselbe Regel wie beim Zwischenspeicher in stylescan.php
		 * (Rueckmeldung des Pruefteams vom 02.11.2026, Abschnitt "Use
		 * Prefixes"): mindestens vier Zeichen, unverwechselbar. Das Werkzeug
		 * des Pruefteams hat diese Stelle nicht genannt - der Brief verlangt
		 * aber ausdruecklich, im eigenen Bestand nach weiteren Faellen
		 * derselben Art zu suchen, und das ist einer.
		 *
		 * GEFAHRLOS, ABER NICHT UNBEMERKT: Die Kennung entsteht je Anfrage
		 * aus der Adresse und wird nirgends gespeichert. Ich hatte beim
		 * Umbenennen behauptet, nichts zeige darauf - das war falsch, und
		 * BlockingTest::test_a_held_import_is_enqueued hat es gemeldet. Mein
		 * grep war abgeschnitten, der Prueffall nicht.
		 *
		 * Die CSS-Klassen und DOM-Kennungen mit 'dtc-' bleiben dagegen, wie
		 * sie sind: Darauf gestalten Betreiber, und sie sind Kennungen.
		 */
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Die Adresse bleibt die des Anbieters; siehe die Begruendung darueber.
		wp_enqueue_style( 'dt-consent-gehalten-' . md5( $adresse ), $adresse, array(), null );
	}
}
