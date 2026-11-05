/**
 * DT-PM Consent - Ableitung von Akzentfarbe und Schrift aus dem Theme.
 *
 * ZWECK: Das Banner soll zur Website passen, ohne dass der Betreiber CSS
 * schreibt. Abgeleitet werden GENAU ZWEI Dinge - die Akzentfarbe der beiden
 * Ebene-1-Schaltflächen und die Schriftfamilie. Nicht der Eckenradius: Dafür
 * gibt es kein site-weites Signal, das der Linkfarbe entspräche.
 *
 * WARUM EINE EIGENE DATEI: Die Ableitung hat mit der Zustandsmaschine in
 * consent.js nichts zu tun. Sie liest, rechnet, setzt vier CSS-Variablen und
 * ist fertig. In consent.js hineingeschrieben hätte sie dessen öffentliche
 * Schnittstelle weiter vergrößert (siehe IV-1 dort) und wäre in einer Datei
 * gelandet, die über Einwilligungen entscheidet. Eine Gestaltungsfrage gehört
 * nicht dorthin.
 *
 * WARUM NICHT DIE PALETTEN DES THEMES (--wp--preset--color--*):
 * Gemessen an neun Themes am 06./07.10.2026 - vier WordPress-eigene und fünf
 * verbreitete fremde (Astra, GeneratePress, Kadence, OceanWP, Blocksy).
 * Ergebnis: Die Variablen stehen IMMER da, auch ohne theme.json, weil
 * WordPress seine eigene Vorgabepalette ausgibt. Sprechende Namen gibt es
 * nirgends - `primary` in keinem der neun, `brand` in keinem. Astra
 * nummeriert durch (ast-global-color-0…8), Kadence (theme-palette-1…15),
 * Blocksy (palette-color-1…8), OceanWP meldet gar keine eigene Palette an.
 * Und vom Markup aus sind WordPress-Vorgabe und Themefarbe nicht zu
 * unterscheiden. Der Weg ist nicht schwierig, sondern gegenstandslos.
 *
 * WAS STATTDESSEN: Die tatsächlich gerenderte Linkfarbe im INHALTSBEREICH,
 * verglichen mit der Fließtextfarbe daneben.
 *
 * DIE ABSTANDSPRÜFUNG IST DER KERN DIESER DATEI, NICHT EINE ERGÄNZUNG.
 * Ohne sie findet die Ableitung immer etwas - und oft das Falsche. Twenty
 * Twenty-Five, das aktuelle Standard-Theme von WordPress, färbt Links im
 * Fließtext gar nicht, es unterstreicht sie nur: gemessen rgb(17,17,17) für
 * Link UND Text. Ohne Abstandsprüfung ergäbe das ein schwarzes Banner, das
 * aussieht wie der Rückfallwert und keiner ist. Dasselbe bei Twenty
 * Twenty-Four, Twenty Twenty-One und OceanWP. Mit der Prüfung werden aus
 * diesen vier Fällen bewusste Rückfälle statt stiller Fehlgriffe.
 *
 * NICHT KOPF- ODER NAVIGATIONSBEREICH, und das ist gemessen, nicht
 * vorsichtshalber: Blocksys Navigation ist weiß (Kontrast 1,00:1 gegen
 * Weiß). Ein Banner, das von dort seine Farbe nähme, hätte einen
 * unsichtbaren Ablehnen-Knopf - und zwar genau den.
 *
 * AK-10: Die abgeleitete Farbe wird über CSS-Variablen gesetzt, die an EINER
 * Klasse hängen (.dtc-button). Beide Ebene-1-Schaltflächen bekommen deshalb
 * zwangsläufig denselben Wert; es gibt keine Stelle, an der sich eine von
 * beiden abweichend einfärben ließe. Das ist dieselbe Konstruktion, die
 * banner.css schon trägt - die Ableitung weitet sie nicht auf.
 *
 * :visited / :hover sind kein Sonderfall. Gegengeprüft am 06.10.2026 mit
 * einer eingesetzten Regel a:visited{color:#ff0000} auf einem nachweislich
 * besuchten Verweis: getComputedStyle() gibt die unbesuchte Farbe zurück,
 * das Rot erscheint nie. Browser halten den :visited-Zustand aus
 * Datenschutzgründen zurück, und :hover greift ohne Mauszeiger nicht.
 */
(function (global) {
	'use strict';

	/* ---------------------------------------------------------------------
	 * Festwerte
	 * ------------------------------------------------------------------ */

	/*
	 * Die Schwelle, ab der eine Linkfarbe als Signal gilt: euklidischer
	 * Abstand im RGB-Raum. 60 liegt zwischen dem schwächsten echten Treffer
	 * der Messung (Kadence, 117) und dem stärksten Fehlschlag (OceanWP, 40).
	 * Ein gesetzter Wert, kein hergeleiteter - er trennt die neun gemessenen
	 * Fälle mit Abstand nach beiden Seiten.
	 */
	var SCHWELLE_ABSTAND = 60;

	/* WCAG 2.2, Erfolgskriterium 1.4.3 für normalen Text. */
	var ZIEL_KONTRAST = 4.5;

	/*
	 * Schrittweite beim Abmischen. Klein gewählt, weil jeder Schritt die
	 * Themefarbe weiter verlässt: Ziel ist die NÄCHSTGELEGENE Farbe, die den
	 * Kontrast einhält, nicht irgendeine. Bei 4 % sind es höchstens 25
	 * Schritte bis zum Extremwert - einmal pro Seitenaufruf, nicht messbar.
	 */
	var MISCHSCHRITT = 0.04;

	/* Der Hover-Zustand: ein Schritt weiter in dieselbe Richtung. */
	var HOVER_SCHRITT = 0.12;

	/*
	 * Der Rückfallwert, wenn kein Signal da ist. Derselbe wie beim
	 * KI-Berater-Widget (FALLBACK_PRIMARY in chat-widget.js) - eine
	 * Produktentscheidung, kein technischer Zufall: ein Haus, eine Farbe.
	 */
	var STANDARD_FARBE = '#2f5d50';
	var STANDARD_SCHRIFT = 'system-ui, -apple-system, "Segoe UI", sans-serif';

	/*
	 * Die beiden Kandidaten für die Beschriftung auf dem Akzent. #0f172a ist
	 * die Textfarbe, die das Banner ohnehin trägt (banner.css).
	 */
	var TEXT_HELL = '#ffffff';
	var TEXT_DUNKEL = '#0f172a';

	/*
	 * Der Inhaltsbereich, in dieser Reihenfolge. Die ersten drei sind die
	 * WordPress-üblichen Hüllen um den Beitragstext, die hinteren die
	 * allgemeinen Landemarken für Themes, die keine davon setzen.
	 */
	var INHALT_SELEKTOREN = [
		'.entry-content',
		'.wp-block-post-content',
		'.post-content',
		'main',
		'article',
		'#content',
		'.site-main',
		'.site-content'
	];

	/*
	 * Was NICHT gelesen werden darf. "main" kann eine Navigation oder eine
	 * Seitenspalte enthalten, deshalb wird je Verweis nach oben geprüft und
	 * nicht nur der Behälter ausgewählt.
	 *
	 * .dtc-banner und .dtc-embed stehen mit darin: Das Banner enthält selbst
	 * Links (Datenschutz, Impressum). Würde die Ableitung einen davon lesen,
	 * leitete sie aus ihrer eigenen Gestaltung ab.
	 */
	var AUSGESCHLOSSEN = 'header, nav, footer, aside,'
		+ ' [role="banner"], [role="navigation"], [role="contentinfo"],'
		+ ' .site-header, .site-footer, .main-navigation,'
		+ ' .dtc-banner, .dtc-embed';

	var config = (global && global.dtConsentTheme) || { enabled: true };

	/**
	 * Welche der vier Variablen der Betreiber selbst festgelegt hat.
	 *
	 * WOZU (A-4, 21.10.2026): Die Kauffassung kann eine Akzentfarbe und eine
	 * Schrift einstellbar machen. Sie setzt die Variablen dann serverseitig,
	 * aus einer Option - genau so, wie es diese Datei aus dem Theme tut.
	 *
	 * Beide zugleich geht nicht: Diese Datei setzt die Variablen als INLINE-STIL
	 * am Wurzelelement, und ein Inline-Stil gewinnt gegen jede Regel aus einem
	 * Stylesheet. Ohne diese Liste ueberschriebe die Ableitung also stumm, was
	 * der Betreiber eingestellt hat - und zwar erst im Browser, sodass es beim
	 * Blick in den Seitenquelltext richtig aussaehe.
	 *
	 * Entscheidung DT vom 21.10.2026: Die Option des Betreibers gewinnt. Die
	 * Ableitung ist der Vorgabewert fuer den Fall, dass niemand etwas
	 * eingestellt hat.
	 *
	 * WARUM EINE LISTE UND KEIN SCHALTER: Wer eine Farbe einstellt, aber keine
	 * Schrift, soll die Schrift weiter abgeleitet bekommen. Ein einzelnes
	 * 'enabled: false' wuerde beides abschalten.
	 *
	 * Die Liste wird SERVERSEITIG gefuellt (Filter 'dt_consent_theme_festgelegt'
	 * in frontend/banner.php) und ist damit fuer alle Besucher dieselbe - das
	 * Paket bleibt cachebar (AK-30).
	 */
	function istFestgelegt(name) {
		var liste = config.festgelegt;

		if (!liste || 'function' !== typeof liste.indexOf) {
			return false;
		}

		return -1 !== liste.indexOf(name);
	}

	/* ---------------------------------------------------------------------
	 * Farben: lesen, rechnen
	 * ------------------------------------------------------------------ */

	/**
	 * Liest eine Farbangabe als [r, g, b], oder null.
	 *
	 * getComputedStyle() liefert im Browser immer "rgb(…)" oder "rgba(…)";
	 * die Hex-Form wird für die Festwerte dieser Datei gebraucht.
	 *
	 * HALBDURCHSICHTIGE FARBEN werden über Weiß verrechnet und nicht
	 * verworfen: Was der Besucher sieht, ist die überlagerte Farbe, und der
	 * Kasten des Banners ist weiß. Eine VOLLSTÄNDIG durchsichtige Farbe ist
	 * dagegen kein Signal, sondern gar keine Angabe - sie ergibt null, damit
	 * sie nicht als "Weiß" durchgeht.
	 */
	function parseFarbe(wert) {
		if (!wert) {
			return null;
		}

		var text = String(wert).trim();
		var rgb = text.match(/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,/]\s*([\d.%]+))?\s*\)$/i);

		if (rgb) {
			var alpha = rgb[4] === undefined ? 1 : parseAlpha(rgb[4]);

			if (!(alpha > 0)) {
				return null;
			}

			return ueberWeiss(
				[clamp(parseFloat(rgb[1])), clamp(parseFloat(rgb[2])), clamp(parseFloat(rgb[3]))],
				alpha
			);
		}

		var hex = text.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);

		if (!hex) {
			return null;
		}

		var ziffern = hex[1];

		if (3 === ziffern.length) {
			ziffern = ziffern[0] + ziffern[0] + ziffern[1] + ziffern[1] + ziffern[2] + ziffern[2];
		}

		return [
			parseInt(ziffern.substring(0, 2), 16),
			parseInt(ziffern.substring(2, 4), 16),
			parseInt(ziffern.substring(4, 6), 16)
		];
	}

	function parseAlpha(wert) {
		var text = String(wert).trim();

		if (text.charAt(text.length - 1) === '%') {
			return parseFloat(text) / 100;
		}

		return parseFloat(text);
	}

	function clamp(wert) {
		if (!isFinite(wert)) {
			return 0;
		}

		return Math.max(0, Math.min(255, Math.round(wert)));
	}

	function ueberWeiss(farbe, alpha) {
		if (alpha >= 1) {
			return farbe;
		}

		return [
			clamp(alpha * farbe[0] + (1 - alpha) * 255),
			clamp(alpha * farbe[1] + (1 - alpha) * 255),
			clamp(alpha * farbe[2] + (1 - alpha) * 255)
		];
	}

	/** Relative Leuchtdichte nach WCAG 2.2. */
	function luminanz(farbe) {
		var kanal = function (wert) {
			var v = wert / 255;

			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		};

		return 0.2126 * kanal(farbe[0]) + 0.7152 * kanal(farbe[1]) + 0.0722 * kanal(farbe[2]);
	}

	/** Kontrastverhältnis nach WCAG 2.2, immer >= 1. */
	function kontrast(a, b) {
		var la = luminanz(a);
		var lb = luminanz(b);

		return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
	}

	/**
	 * Abstand zweier Farben, euklidisch im RGB-Raum.
	 *
	 * Bewusst nicht in einem wahrnehmungsnäheren Raum (CIELAB o. ä.):
	 * Gebraucht wird nur die Entscheidung "unterscheidbar oder nicht", und
	 * die Messung an neun Themes trennt in diesem Maß mit großem Abstand
	 * (117 gegen 40). Ein genaueres Maß würde dieselbe Entscheidung treffen
	 * und wäre nur schwerer nachzurechnen.
	 */
	function abstand(a, b) {
		var dr = a[0] - b[0];
		var dg = a[1] - b[1];
		var db = a[2] - b[2];

		return Math.sqrt(dr * dr + dg * dg + db * db);
	}

	function mische(von, nach, anteil) {
		return [
			clamp(von[0] + (nach[0] - von[0]) * anteil),
			clamp(von[1] + (nach[1] - von[1]) * anteil),
			clamp(von[2] + (nach[2] - von[2]) * anteil)
		];
	}

	function rgbText(farbe) {
		return 'rgb(' + farbe[0] + ', ' + farbe[1] + ', ' + farbe[2] + ')';
	}

	/* ---------------------------------------------------------------------
	 * Kontrastbehandlung
	 * ------------------------------------------------------------------ */

	/**
	 * Die Beschriftungsfarbe auf dem Akzent: die von beiden Kandidaten, die
	 * mehr Kontrast bringt. Zuerst wählen, dann abmischen - so sind weniger
	 * Schritte nötig und die Themefarbe bleibt näher am Original.
	 */
	function waehleTextfarbe(akzent) {
		var hell = parseFarbe(TEXT_HELL);
		var dunkel = parseFarbe(TEXT_DUNKEL);

		return kontrast(akzent, hell) >= kontrast(akzent, dunkel) ? hell : dunkel;
	}

	/**
	 * Mischt den Akzent so weit von der Beschriftungsfarbe weg, bis der
	 * Kontrast erreicht ist.
	 *
	 * DIE ABBRUCHBEDINGUNG IST DER KONTRAST, NICHT EINE ZAHL VON VERSUCHEN.
	 * Das ist der Unterschied zur Mockup-Logik, die in festen Schritten
	 * höchstens zehnmal mischte und danach stehenblieb - was für manche
	 * Ausgangsfarbe rechnerisch unter dem Ziel endet. Hier gilt:
	 *
	 *   Die Funktion gibt NIE eine Farbe unter dem Ziel zurück.
	 *
	 * Beweis, dass sie dabei terminiert: `anteil` wächst in jedem Durchlauf
	 * um MISCHSCHRITT > 0, die Schleife endet also nach höchstens
	 * 1/MISCHSCHRITT Durchläufen. Die Rückgabe danach ist der Extremwert
	 * selbst - reines Schwarz, wenn die Beschriftung hell ist, reines Weiß,
	 * wenn sie dunkel ist. Deren Kontrast ist 21,00:1 (Schwarz auf Weiß)
	 * bzw. 17,85:1 (Weiß auf #0f172a). Beide liegen über 4,5:1, also hält
	 * auch dieser Zweig die Zusage ein.
	 *
	 * Dass der ERSTE Treffer auch der nächstgelegene ist, hängt an der
	 * Monotonie: Jeder Kanal wandert gleichförmig auf 0 bzw. 255 zu, die
	 * Leuchtdichte ist in jedem Kanal monoton, und die Beschriftungsfarbe
	 * liegt am jeweils anderen Ende. Der Kontrast wächst also monoton mit
	 * `anteil`.
	 */
	function mischeBisKontrast(akzent, textfarbe, ziel) {
		if (kontrast(akzent, textfarbe) >= ziel) {
			return akzent;
		}

		var richtung = luminanz(textfarbe) > 0.5 ? [0, 0, 0] : [255, 255, 255];
		var anteil = MISCHSCHRITT;

		while (anteil < 1) {
			var kandidat = mische(akzent, richtung, anteil);

			if (kontrast(kandidat, textfarbe) >= ziel) {
				return kandidat;
			}

			anteil += MISCHSCHRITT;
		}

		return richtung;
	}

	/**
	 * Aus einer Ausgangsfarbe den vollständigen Satz machen.
	 *
	 * Der Hover-Zustand geht einen festen Schritt weiter in dieselbe
	 * Richtung, in die auch abgemischt wurde. Das ist nicht nur Gestaltung:
	 * Weil die Richtung von der Beschriftungsfarbe WEGFÜHRT, kann der
	 * Kontrast dabei nur steigen. Der Hover-Zustand hält die 4,5:1 also
	 * zwangsläufig ebenfalls ein, ohne eigene Prüfung.
	 */
	function baueSatz(ausgangsfarbe) {
		var textfarbe = waehleTextfarbe(ausgangsfarbe);
		var akzent = mischeBisKontrast(ausgangsfarbe, textfarbe, ZIEL_KONTRAST);
		var richtung = luminanz(textfarbe) > 0.5 ? [0, 0, 0] : [255, 255, 255];

		return {
			akzent: akzent,
			hover: mische(akzent, richtung, HOVER_SCHRITT),
			text: textfarbe,
			kontrast: kontrast(akzent, textfarbe)
		};
	}

	/* ---------------------------------------------------------------------
	 * Lesen im Dokument
	 * ------------------------------------------------------------------ */

	/**
	 * Darf dieser Verweis gelesen werden?
	 *
	 * closest() statt einer Auswahl des Behälters, weil ein Inhaltsbereich
	 * eine Navigation enthalten kann - und dann läge der falsche Verweis
	 * innerhalb des richtigen Behälters.
	 */
	function istLesbar(link) {
		if (!link || typeof link.closest !== 'function') {
			return false;
		}

		return null === link.closest(AUSGESCHLOSSEN);
	}

	/**
	 * Der erste brauchbare Verweis im Inhaltsbereich, oder null.
	 *
	 * BEWUSST OHNE SICHTBARKEITSPRÜFUNG. Ein versteckter Verweis im
	 * Inhaltsbereich trägt dieselbe Themefarbe wie ein sichtbarer; die
	 * Sichtbarkeit zuverlässig zu bestimmen (Höhe 0, clip-path, Vorfahr mit
	 * visibility:hidden) wäre deutlich mehr Code mit eigenen Fehlerquellen.
	 * Der bekannte Sonderfall - "Zum Inhalt springen", oft versteckt und
	 * anders gefärbt - steht in gängigen Themes VOR dem Inhaltsbereich und
	 * damit im ausgeschlossenen Kopfbereich.
	 */
	function findeInhaltslink(dokument) {
		for (var i = 0; i < INHALT_SELEKTOREN.length; i++) {
			var behaelter = dokument.querySelector(INHALT_SELEKTOREN[i]);

			if (!behaelter) {
				continue;
			}

			var links = behaelter.querySelectorAll('a[href]');

			for (var j = 0; j < links.length; j++) {
				if (istLesbar(links[j])) {
					return links[j];
				}
			}
		}

		return null;
	}

	/**
	 * Die Messung selbst. Gibt einen Befund zurück - auch wenn kein Signal
	 * gefunden wurde, denn der Rückfall ist ein Ergebnis und kein Fehler.
	 */
	function leseGestaltung(fenster) {
		var dokument = fenster.document;
		var befund = {
			quelle: 'standard',
			linkfarbe: null,
			textfarbe: null,
			abstand: null,
			schrift: STANDARD_SCHRIFT
		};

		var link = findeInhaltslink(dokument);

		if (!link) {
			return befund;
		}

		var umgebung = link.parentElement || link;
		var linkStil = fenster.getComputedStyle(link);
		var umgebungStil = fenster.getComputedStyle(umgebung);

		/*
		 * Die Schrift wird übernommen, sobald eine dasteht - ohne
		 * Abstandsprüfung. Bei Schrift gibt es den Fall "sieht aus wie ein
		 * Treffer, ist aber keiner" nicht: Auch ein System-Schriftstapel IST
		 * die Schrift, die die Seite tatsächlich benutzt. Gemessen liefern
		 * vier der neun Themes einen Eigennamen (Manrope, Inter,
		 * Merriweather, Open Sans), die übrigen fünf den System-Stapel.
		 */
		if (umgebungStil.fontFamily) {
			befund.schrift = umgebungStil.fontFamily;
		}

		var linkfarbe = parseFarbe(linkStil.color);
		var textfarbe = parseFarbe(umgebungStil.color);

		if (!linkfarbe || !textfarbe) {
			return befund;
		}

		befund.linkfarbe = linkfarbe;
		befund.textfarbe = textfarbe;
		befund.abstand = abstand(linkfarbe, textfarbe);

		if (befund.abstand >= SCHWELLE_ABSTAND) {
			befund.quelle = 'signal';
		}

		return befund;
	}

	/**
	 * Aus dem Befund die endgültigen Werte - einschließlich
	 * Kontrastbehandlung.
	 *
	 * AUCH DER STANDARD LÄUFT DURCH DIE KONTRASTBEHANDLUNG, nicht nur die
	 * abgeleitete Farbe. Sonst gäbe es im Code zwei Wege zum Banner, von
	 * denen nur einer geprüft ist.
	 */
	function entscheide(befund) {
		var ausgangsfarbe = 'signal' === befund.quelle
			? befund.linkfarbe
			: parseFarbe(STANDARD_FARBE);

		var satz = baueSatz(ausgangsfarbe);

		satz.quelle = befund.quelle;
		satz.schrift = befund.schrift;
		satz.abstand = befund.abstand;

		return satz;
	}

	/**
	 * Setzt die Werte als CSS-Variablen.
	 *
	 * An document.documentElement, nicht am Banner: Es gibt drei Stellen, die
	 * den Akzent brauchen - das Banner, der Widerrufs-Einstieg und der
	 * Platzhalter einer blockierten Einbettung. Eine Variable am Wurzelelement
	 * erreicht alle drei; dort gesetzt zu werden macht sie nicht sichtbar,
	 * weil nur unsere eigenen Regeln sie lesen.
	 *
	 * Das Attribut data-dtc-theme ist für die Fehlersuche: Es sagt, ob die
	 * Farbe aus dem Theme kam oder der Standard greift - die Frage, die bei
	 * "warum ist mein Banner grün" zuerst zu klären ist.
	 */
	function wendeAn(satz, dokument) {
		var wurzel = dokument.documentElement;

		if (!wurzel || !wurzel.style) {
			return satz;
		}

		/*
		 * DIE DREI FARBVARIABLEN GEHEN ZUSAMMEN ODER GAR NICHT.
		 *
		 * Beschriftungsfarbe und Hover-Zustand sind aus dem Akzent gerechnet.
		 * Haette der Betreiber den Akzent festgelegt und wir setzten die
		 * Beschriftungsfarbe trotzdem aus dem Theme, stuende eine helle
		 * Beschriftung auf einer hellen Farbe - unlesbar, und genau der
		 * Zustand, den die Kontrastrechnung verhindern soll.
		 */
		if (!istFestgelegt('akzent')) {
			wurzel.style.setProperty('--dtc-accent', rgbText(satz.akzent));
			wurzel.style.setProperty('--dtc-accent-hover', rgbText(satz.hover));
			wurzel.style.setProperty('--dtc-accent-text', rgbText(satz.text));
		}

		if (!istFestgelegt('schrift')) {
			wurzel.style.setProperty('--dtc-font', satz.schrift);
		}

		/*
		 * Das Diagnose-Attribut sagt, woher die FARBE kommt - das ist die Frage
		 * bei "warum ist mein Banner gruen". 'option' heisst: eingestellt, nicht
		 * abgeleitet.
		 */
		wurzel.setAttribute(
			'data-dtc-theme',
			istFestgelegt('akzent') ? 'option' : satz.quelle
		);

		return satz;
	}

	function init() {
		if (!config.enabled) {
			return null;
		}

		return wendeAn(entscheide(leseGestaltung(global)), global.document);
	}

	/* ---------------------------------------------------------------------
	 * Schnittstelle
	 * ------------------------------------------------------------------ */

	var api = {
		parseFarbe: parseFarbe,
		luminanz: luminanz,
		kontrast: kontrast,
		abstand: abstand,
		mische: mische,
		rgbText: rgbText,
		waehleTextfarbe: waehleTextfarbe,
		mischeBisKontrast: mischeBisKontrast,
		baueSatz: baueSatz,
		findeInhaltslink: findeInhaltslink,
		leseGestaltung: leseGestaltung,
		entscheide: entscheide,
		wendeAn: wendeAn,
		istFestgelegt: istFestgelegt,
		init: init,
		SCHWELLE_ABSTAND: SCHWELLE_ABSTAND,
		ZIEL_KONTRAST: ZIEL_KONTRAST,
		STANDARD_FARBE: STANDARD_FARBE,
		STANDARD_SCHRIFT: STANDARD_SCHRIFT
	};

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}

	if (global.document) {
		global.dtConsentThemeAbleitung = api;

		/*
		 * Diese Datei wird im head geladen und steht vor consent.js (sie ist
		 * dort als Abhängigkeit eingetragen). Ihr DOMContentLoaded-Horcher
		 * wird deshalb zuerst angemeldet und läuft zuerst - die Variablen
		 * stehen also, bevor consent.js das Banner einblendet. Ohne diese
		 * Reihenfolge zeigte das Banner für einen Augenblick den Standard und
		 * spränge dann auf die Themefarbe.
		 */
		if ('loading' === global.document.readyState) {
			global.document.addEventListener('DOMContentLoaded', init);
		} else {
			init();
		}
	}
})(typeof window !== 'undefined' ? window : globalThis);
