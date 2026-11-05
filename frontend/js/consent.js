/**
 * DT Consent - Frontend-Zustandsmaschine.
 *
 * Aufgaben, in dieser Reihenfolge:
 *
 *   1. Gespeicherten Zustand lesen und gegen den Fingerabdruck der
 *      Konfiguration prüfen.
 *   2. Ist er gültig, die freigegebenen Kategorien sofort aktivieren.
 *   3. Ist er es nicht, das Banner zeigen - und nichts aktivieren.
 *
 * Ohne jQuery und ohne sonstige Abhängigkeit (AK-31). Ein Consent-Skript, das
 * auf eine Bibliothek wartet, läuft möglicherweise später als die Skripte,
 * die es kontrollieren soll.
 */
(function (global) {
	'use strict';

	/*
	 * Der Ersatzwert greift nur, wenn wp_localize_script() nichts geliefert
	 * hat - also wenn etwas grundlegend schiefgelaufen ist. Der leere
	 * Fingerabdruck ist dabei Absicht: Er passt auf kein gespeichertes Cookie,
	 * also erscheint das Banner. Im Zweifel fragen, nicht freischalten.
	 */
	var config = (global && global.dtConsentConfig) || {
		fingerprint: '',
		cookieName: 'dt_consent',
		cookieDomain: '',
		cookieMaxAge: 31536000,
		categories: [],
		embedNotice: '',
		embedButton: ''
	};

	var NECESSARY = 'necessary';

	/* ---------------------------------------------------------------------
	 * Zustand
	 * ------------------------------------------------------------------ */

	/**
	 * Liest das Consent-Cookie und gibt den Zustand zurück, oder null.
	 *
	 * Angenommen wird nur ein Eintrag, dessen Fingerabdruck UND dessen
	 * Geltungsbereich passen. Das ist die EINZIGE Lesefunktion, die über eine
	 * Freischaltung entscheiden darf.
	 *
	 * null steht für "keine Entscheidung bekannt" und ist ausdrücklich nicht
	 * dasselbe wie "abgelehnt": Bei null erscheint das Banner, bei einer
	 * gespeicherten Ablehnung nicht.
	 */
	function readState(cookieString, expectedFingerprint) {
		return findState(cookieString, function (parsed) {
			// Fingerabdruck der Konfiguration abgleichen (AK-20, AK-133).
			// Weicht er ab, hat sich der "bestimmte Fall" geändert, auf den
			// sich die Einwilligung bezog - sie ist gegenstandslos.
			//
			// Bis 0.14.1 stand hier eine fortlaufende Nummer. Die ist nur
			// innerhalb EINER Installation eindeutig: Sobald das Cookie über
			// Subdomains geteilt wird, könnte eine zweite Installation bei
			// derselben Nummer stehen und das Cookie mit ganz anderen
			// Diensten einlösen. Ein Cookie ohne Fingerabdruck stammt aus
			// dieser alten Zeit und gilt nicht mehr (AK-134).
			if (typeof parsed.f !== 'string' || parsed.f === '') {
				return false;
			}

			if (parsed.f !== String(expectedFingerprint)) {
				return false;
			}

			return bereichPasst(parsed);
		});
	}

	/**
	 * Passt der Geltungsbereich des gespeicherten Zustands zu dem, der jetzt
	 * eingestellt ist? (AK-177, FAB-016 Befund N-2)
	 *
	 * WOZU DAS FELD `d` DA IST
	 *
	 * Bis 0.16.0 trug der Zustand nicht mit sich, für welche Cookie-Domain er
	 * geschrieben worden war. Das wurde zum Problem, als deleteOwnCookie() zu
	 * Recht aufhörte, bis zur übergeordneten Domain aufzusteigen (AK-165):
	 * Schaltete der Betreiber die Cookie-Teilung ab, blieb das alte Cookie auf
	 * ".example.de" liegen, wurde nie wieder angefasst - und gewann als erster
	 * lesbarer Eintrag gegen jede spätere Entscheidung. **Ein Klick im Backend
	 * machte den Widerruf für alle bisherigen Zustimmer dauerhaft unmöglich.**
	 *
	 * Statt aufzusteigen und dabei den Nachbarn zu treffen, trägt der Zustand
	 * seinen Geltungsbereich jetzt selbst. Passt er nicht, gilt der Eintrag
	 * nicht - er bleibt zwar bis zum Ablauf liegen, ist aber wirkungslos. Der
	 * Ballast ist der Preis dafür, fremde Cookies nicht anzufassen.
	 *
	 * Der führende Punkt wird auf beiden Seiten abgeschnitten: "example.de"
	 * und ".example.de" meinen dasselbe, und eine rein kosmetische Änderung im
	 * Einstellungsfeld darf keine Einwilligung entwerten.
	 */
	function bereichPasst(parsed) {
		if (typeof parsed.d !== 'string') {
			// Ein Zustand ohne Feld `d` stammt aus 0.16.0 oder früher. Sein
			// Geltungsbereich ist unbekannt, also gilt er nicht mehr.
			return false;
		}

		return entpunktet(parsed.d) === entpunktet(config.cookieDomain);
	}

	function entpunktet(domain) {
		return String(domain || '').replace(/^\.+/, '').toLowerCase();
	}

	/**
	 * Die Kategorien, die nach ALLEN lesbaren Einträgen jemals erteilt waren -
	 * ausschließlich, um zu ermitteln, was beim Widerruf zu LÖSCHEN ist
	 * (AK-179, AK-180, FAB-016 Befund N-3).
	 *
	 * WARUM DIE VEREINIGUNG UND NICHT DER ERSTE EINTRAG
	 *
	 * Die Vorgängerfassung readAnyState() nahm den ERSTEN lesbaren Eintrag und
	 * trug dazu den Kommentar: "Sie kann nur dazu führen, dass MEHR gelöscht
	 * wird - nie dazu, dass etwas freigeschaltet wird." Der erste Halbsatz war
	 * falsch, und zwar gemessen: Lag auf der übergeordneten Domain ein fremdes
	 * dt_consent - ein frei erfundener Wert genügte -, war es der erste
	 * Eintrag, die Liste der widerrufenen Kategorien wurde leer, und dann
	 * passierte gar nichts: kein Löschen, kein Neuladen, die bereits
	 * geladenen Skripte liefen weiter.
	 *
	 * Die Vereinigung macht die Zusage wahr. Ein fremder Eintrag kann den
	 * Löschumfang jetzt nur noch VERGRÖSSERN.
	 *
	 * Der Name sagt, was zurückkommt: eine Liste von Kategorien, kein Zustand.
	 * **Diese Funktion darf nie über eine Freischaltung entscheiden.**
	 */
	function previouslyGrantedCategories(cookieString) {
		var alle = [];

		eachState(cookieString, function (parsed) {
			for (var i = 0; i < parsed.cats.length; i++) {
				var slug = parsed.cats[i];

				if (typeof slug === 'string' && slug !== '' && alle.indexOf(slug) === -1) {
					alle.push(slug);
				}
			}
		});

		return alle;
	}

	/**
	 * Der erste Eintrag, den `akzeptiert` annimmt - oder null.
	 *
	 * WEITERSUCHEN STATT AUFGEBEN (FAB-012, Befund C): Beschädigte oder nicht
	 * angenommene Einträge werden übersprungen. Solange das Cookie host-only
	 * war, gab es nie zwei gleichnamige; seit die Domain geteilt werden kann,
	 * gibt es sie.
	 *
	 * `akzeptiert` ist eine Funktion und kein Wahrheitswert-Schalter, damit an
	 * jeder Aufrufstelle im Klartext dasteht, was dort als gültig gilt.
	 */
	function findState(cookieString, akzeptiert) {
		var treffer = null;

		eachState(cookieString, function (parsed) {
			if (null === treffer && akzeptiert(parsed)) {
				treffer = parsed;
			}
		});

		return treffer;
	}

	/**
	 * Ruft `callback` für jeden lesbaren gespeicherten Zustand auf.
	 *
	 * "Lesbar" heißt: richtiger Cookiename, gültiges JSON, und `cats` ist ein
	 * Array. Alles Weitere entscheidet der Aufrufer - diese Funktion urteilt
	 * nicht.
	 */
	function eachState(cookieString, callback) {
		var name = config.cookieName + '=';
		var parts = String(cookieString || '').split(';');

		for (var i = 0; i < parts.length; i++) {
			var part = parts[i].trim();

			if (part.indexOf(name) !== 0) {
				continue;
			}

			try {
				var parsed = JSON.parse(decodeURIComponent(part.substring(name.length)));

				if (!parsed || !Array.isArray(parsed.cats)) {
					continue;
				}

				callback(parsed);
			} catch (e) {
				// Beschädigtes Cookie wie "keine Entscheidung" behandeln.
				// Ein Parse-Fehler darf nie dazu führen, dass Skripte
				// aktiviert werden.
				continue;
			}
		}
	}

	/**
	 * Baut den Cookie-Wert. Ausgelagert, damit die Kodierung testbar ist,
	 * ohne document.cookie zu benötigen.
	 *
	 * DER ZEITSTEMPEL WIRD AUF DEN TAG ABGERUNDET (AK-170, FAB-015 Befund II-5)
	 *
	 * Sekundengenau war er ein Wiedererkennungsmerkmal: rund 31 Millionen
	 * mögliche Werte im Jahr, mitgeschickt bei jedem Seitenaufruf und bei
	 * geteilter Domain an jede Subdomain. Tagesgenau haben alle Besucher, die
	 * am selben Tag dasselbe entscheiden, ein IDENTISCHES Cookie.
	 *
	 * Was das kostet: Der Nachweis wird tages- statt sekundengenau. Art. 7
	 * Abs. 1 DSGVO verlangt den Nachweis, DASS eingewilligt wurde; eine
	 * Vorgabe zur Genauigkeit des Zeitpunkts kennt weder die DSGVO noch die
	 * DSK-Orientierungshilfe. Zusammen mit der archivierten
	 * Konfigurationsversion bleibt die Auskunft belastbar.
	 *
	 * Vollständig besucherfrei wird das Cookie dadurch nicht - die getroffene
	 * Auswahl ist notwendig besucherindividuell. Das ist die ehrliche
	 * Formulierung der Invariante, nicht "enthält keine Besucherdaten".
	 */
	function buildState(categories, fingerprint, timestamp, domain) {
		var unique = [];

		for (var i = 0; i < categories.length; i++) {
			if (unique.indexOf(categories[i]) === -1) {
				unique.push(categories[i]);
			}
		}

		if (unique.indexOf(NECESSARY) === -1) {
			unique.push(NECESSARY);
		}

		return {
			f: String(fingerprint),
			// Der Geltungsbereich, fuer den dieser Zustand geschrieben wird
			// (AK-177). Siehe bereichPasst().
			d: String(domain || ''),
			ts: tagesgenau(timestamp),
			cats: unique
		};
	}

	/**
	 * Rundet einen Zeitstempel in Sekunden auf den Tagesbeginn ab (UTC).
	 *
	 * Ein unbrauchbarer Wert ergibt 0 und nicht NaN: NaN würde als "null" ins
	 * Cookie geschrieben und beim nächsten Lesen zu einem Zustand führen, der
	 * zwar gültig aussieht, aber keinen Zeitpunkt trägt.
	 */
	function tagesgenau(timestamp) {
		var sekunden = Number(timestamp);

		if (!isFinite(sekunden) || sekunden < 0) {
			return 0;
		}

		return Math.floor(sekunden / 86400) * 86400;
	}

	/**
	 * Die Attribute des Consent-Cookies. Eine leere Domain heißt host-only.
	 */
	function cookieAttributes(domain) {
		var attributes = '; path=/; max-age=' + config.cookieMaxAge + '; SameSite=Lax';

		if (domain) {
			attributes += '; domain=' + domain;
		}

		if (global.location && global.location.protocol === 'https:') {
			attributes += '; Secure';
		}

		return attributes;
	}

	/**
	 * Schreibt den Zustand - und prüft nach, ob er wirklich angekommen ist.
	 *
	 * DREI VORKEHRUNGEN
	 *
	 * 1. **Erst löschen, dann schreiben** (FAB-011). Ein Cookie auf
	 *    ".example.de" und eines auf "shop.example.de" führt der Browser
	 *    getrennt; beide heißen gleich. Welches dann gilt, hängt an der
	 *    Reihenfolge im Browser - damit könnte eine widerrufene Einwilligung
	 *    eine erteilte verdecken.
	 *
	 * 2. **Gelöscht wird nur, wo dieses Cookie liegen KANN** (AK-165,
	 *    FAB-015 Befund II-2). Bis 0.15.3 stieg das Löschen bis zur
	 *    übergeordneten Domain auf - auch bei ausgeschalteter Cookie-Teilung.
	 *    Auf geteilten Domains (kunde1.hoster.de) löschte damit jede
	 *    Entscheidung die gespeicherte Entscheidung des Nachbarn. Das eigene
	 *    Cookie kann nur host-only oder auf der eingestellten Domain liegen;
	 *    weiter oben zu suchen, hatte nie einen Nutzen.
	 *
	 * 3. **Zurücklesen - IMMER** (AK-181, FAB-016 Befund N-11). Lehnt der
	 *    Browser das Cookie ab - weil die Domain ein öffentliches Suffix wie
	 *    "co.uk" ist, weil ein Cookie-Limit erreicht ist, weil eine
	 *    Erweiterung es verweigert -, wird es stillschweigend NICHT gesetzt.
	 *
	 *    Bis 0.16.0 wurde nur geprüft, WENN eine Cookie-Domain eingestellt
	 *    war. Ohne Domain - die Voreinstellung, unter der die meisten
	 *    Installationen laufen - wurde gar nicht geprüft, und der
	 *    host-only-Rückfall ebenso wenig. Damit war der Ausgang, den dieser
	 *    Docblock selbst "den schlimmsten denkbaren" nennt, im Regelfall
	 *    ungesichert: Das Banner schloss sich, die Tracker liefen an, und beim
	 *    nächsten Seitenaufruf begann alles von vorn - ohne dass je eine
	 *    Einwilligung gespeichert worden wäre.
	 *
	 *    Verglichen wird der VOLLSTÄNDIGE Wert (AK-169), nicht der
	 *    Zeitstempel: Der ist tagesgenau, also haben fremde Cookies desselben
	 *    Tages denselben, und ein solches verdeckte den Fehlschlag.
	 *
	 * RÜCKGABE: der geschriebene Zustand - oder **null**, wenn nichts
	 * angekommen ist. Der Aufrufer muss das auswerten; commit() schaltet dann
	 * nichts frei (AK-182).
	 */
	function writeState(categories) {
		var doc = global.document;
		var domain = config.cookieDomain || '';

		// Das Feld `d` traegt den EINGESTELLTEN Geltungsbereich, nicht den,
		// der beim einzelnen Schreibversuch tatsaechlich zustande kam.
		//
		// WARUM DAS SO HERUM SEIN MUSS
		//
		// Der erste Anlauf schrieb in den Rueckfall `d: ''`, weil er ja
		// host-only landete. Ergebnis: Ein Betreiber mit einer vom Browser
		// abgelehnten Cookie-Domain speicherte die Entscheidung host-only -
		// und beim naechsten Seitenaufruf wies bereichPasst() sie ab, weil die
		// EINSTELLUNG weiterhin eine Domain nennt. Das Banner erschien bei
		// jedem Aufruf. Der Test zu AK-132 hat das sofort gezeigt.
		//
		// `d` beantwortet die Frage "fuer welche Einstellung wurde das
		// geschrieben" - und genau die unterscheidet einen Zustand von vor dem
		// Abschalten der Teilung (Befund N-2) von einem danach.
		var state = buildState(categories, config.fingerprint, Math.floor(Date.now() / 1000), domain);
		var value = encodeURIComponent(JSON.stringify(state));

		if (schreibversuch(value, domain, doc)) {
			return state;
		}

		if (domain) {
			// Der Rueckfall auf host-only. Er wird genauso geprueft wie der
			// erste Versuch - ungeprueft waere er nur eine zweite Gelegenheit,
			// unbemerkt zu scheitern (AK-181).
			if (schreibversuch(value, '', doc)) {
				return state;
			}
		}

		return null;
	}

	/**
	 * Ein Schreibversuch mit genau einem domain-Attribut, mit Rueckleseprobe.
	 *
	 * Liefert true, wenn der Wert danach unveraendert dasteht.
	 */
	function schreibversuch(value, attributDomain, doc) {
		// Erst aufraeumen (FAB-012, Befund C): Stuenden sonst zwei
		// gleichnamige Cookies nebeneinander, entschiede die Reihenfolge im
		// Browser, welches gilt.
		deleteOwnCookie(doc);

		doc.cookie = config.cookieName + '=' + value + cookieAttributes(attributDomain);

		return cookieHasValue(doc.cookie, value);
	}

	/**
	 * Steht das Consent-Cookie mit GENAU diesem Wert da? (AK-169)
	 *
	 * Verglichen wird die rohe, kodierte Zeichenkette - nicht ein einzelnes
	 * Feld des geparsten Zustands. Damit kann kein fremdes, zufällig
	 * ähnliches Cookie einen fehlgeschlagenen Schreibvorgang verdecken.
	 */
	function cookieHasValue(cookieString, value) {
		var name = config.cookieName + '=';
		var parts = String(cookieString || '').split(';');

		for (var i = 0; i < parts.length; i++) {
			var part = parts[i].trim();

			if (part.indexOf(name) === 0 && part.substring(name.length) === value) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Löscht das EIGENE Consent-Cookie - host-only und, falls eingestellt, auf
	 * der Cookie-Domain. Weiter nichts (AK-165).
	 *
	 * Ausdrücklich NICHT deleteCookie(): Die steigt bis zur übergeordneten
	 * Domain auf. Für fremde Tracking-Cookies ist das richtig und nötig (siehe
	 * dort), für das eigene Cookie war es immer überflüssig und auf geteilten
	 * Domains schädlich.
	 */
	function deleteOwnCookie(doc) {
		doc = doc || global.document;

		var expired = config.cookieName + '=; path=/; max-age=0';

		doc.cookie = expired;

		if (config.cookieDomain) {
			// Beide Schreibweisen: Browser behandeln "example.de" und
			// ".example.de" gleich, aber das kostet nichts und schließt
			// Uneinigkeiten aus.
			var bare = String(config.cookieDomain).replace(/^\.+/, '');

			doc.cookie = expired + '; domain=' + bare;
			doc.cookie = expired + '; domain=.' + bare;
		}
	}

	/* ---------------------------------------------------------------------
	 * Freischaltung
	 * ------------------------------------------------------------------ */

	/**
	 * Ersetzt einen blockierten Platzhalter durch ein ausführbares Element.
	 *
	 * Ein bestehendes Element lässt sich nicht nachträglich "scharf
	 * schalten": Das type-Attribut zu ändern löst keine Ausführung aus, der
	 * Browser hat den Knoten beim Parsen bereits als Daten abgelegt. Es muss
	 * ein NEUES script-Element erzeugt und eingehängt werden - erst das
	 * durchläuft die Ausführungslogik.
	 */
	function activateScriptNode(node) {
		var doc = node.ownerDocument;
		var script = doc.createElement('script');
		var src = node.getAttribute('data-dtc-src');
		var encoded = node.getAttribute('data-dtc-b64');

		// Attribute übernehmen, außer den plugin-eigenen und dem type.
		for (var i = 0; i < node.attributes.length; i++) {
			var attribute = node.attributes[i];

			if (attribute.name === 'type' || attribute.name.indexOf('data-dtc-') === 0) {
				continue;
			}

			script.setAttribute(attribute.name, attribute.value);
		}

		if (src) {
			script.src = src;
		} else if (encoded) {
			script.text = decodeBase64(encoded);
		} else {
			script.text = node.textContent || '';
		}

		node.parentNode.replaceChild(script, node);

		return script;
	}

	/**
	 * base64 nach UTF-8. atob() allein liefert bei Umlauten Buchstabensalat,
	 * weil es byteweise arbeitet - bei deutschen Zweckbeschreibungen in
	 * Tag-Manager-Snippets fällt das sofort auf.
	 */
	function decodeBase64(encoded) {
		/*
		 * atob() wirft bei ungültiger Eingabe eine Ausnahme. Der Wert stammt
		 * zwar serverseitig aus base64_encode() und ist damit immer gültig -
		 * aber eine ungefangene Ausnahme hier würde die gesamte
		 * Aktivierungsschleife abbrechen, und alle noch nicht behandelten
		 * Skripte blieben stumm liegen. Ein einzelner beschädigter Eintrag
		 * darf nicht die übrigen mitreißen.
		 */
		var binary;

		try {
			binary = global.atob(encoded);
		} catch (e) {
			return '';
		}

		var bytes = new Uint8Array(binary.length);

		for (var i = 0; i < binary.length; i++) {
			bytes[i] = binary.charCodeAt(i);
		}

		return new TextDecoder('utf-8').decode(bytes);
	}

	/**
	 * Gibt einem blockierten iframe seine Quellen zurück (FAB-020, B-3).
	 *
	 * Bis 0.20.0 stand hier nur die Adresse. Ein iframe, das seinen Inhalt im
	 * srcdoc trug, wurde vom Server blockiert (srcdoc steht nicht auf der
	 * Positivliste) und bekam ein LEERES data-dtc-src - und '' ist falsy.
	 * Der Inhalt war damit dauerhaft weg, auch für einen Besucher, der
	 * ausdrücklich zustimmte.
	 *
	 * Beide Quellen werden zurückgegeben, wenn beide gesichert wurden. Das ist
	 * kein Widerspruch: srcdoc hat im Browser Vorrang vor src, das Original
	 * verhielt sich also genauso. Damit ist auch der stille Inhaltstausch aus
	 * B-7 erledigt.
	 *
	 * @param {Element} node Das blockierte iframe.
	 * @return {boolean} Ob etwas wiederhergestellt wurde.
	 */
	function stelleRahmenWiederHer(node) {
		var src = node.getAttribute('data-dtc-src');
		var kodiert = node.getAttribute('data-dtc-srcdoc');
		var getan = false;

		if (kodiert && !node.getAttribute('srcdoc')) {
			var inhalt = decodeBase64(kodiert);

			// Ein leeres Ergebnis heisst: die Kodierung war beschädigt. Dann
			// lieber nichts setzen als ein leeres srcdoc, das den Rahmen
			// endgültig leer macht.
			if (inhalt) {
				node.setAttribute('srcdoc', inhalt);
				getan = true;
			}
		}

		if (src && !node.getAttribute('src')) {
			node.setAttribute('src', src);
			getan = true;
		}

		return getan;
	}

	/**
	 * Gibt einem aufgehaltenen Stylesheet oder Bild seine Adresse zurück
	 * (FAB-027).
	 *
	 * Anders als beim script genügt hier das Attribut. Ein `<link>`, dessen
	 * href nachträglich gesetzt wird, lädt und wirkt; ein `<img>`, das sein
	 * src zurückbekommt, ebenso. Nur ein `<script>` muss neu erzeugt werden -
	 * der Browser hat es beim Parsen bereits als Daten abgelegt.
	 *
	 * @param {Element} node Das aufgehaltene Element.
	 * @param {string}  attr 'href' oder 'src'.
	 * @return {boolean} Ob etwas wiederhergestellt wurde.
	 */
	function stelleQuelleWiederHer(node, attr) {
		var adresse = node.getAttribute('data-dtc-' + attr);
		var getan = false;

		// srcset zuerst: Steht es wieder da, bevor src gesetzt wird, laedt der
		// Browser gleich die passende Groesse statt erst die Ausweichquelle.
		var srcset = node.getAttribute('data-dtc-srcset');

		if (srcset && !node.getAttribute('srcset')) {
			node.setAttribute('srcset', srcset);
			getan = true;
		}

		if (adresse && !node.getAttribute(attr)) {
			node.setAttribute(attr, adresse);
			getan = true;
		}

		return getan;
	}

	/**
	 * Aktiviert alles, was zu den freigegebenen Kategorien gehört.
	 *
	 * Ausdrücklich ohne Seitenneuladen (AK-04): Ein Reload direkt nach dem
	 * Klick auf "Akzeptieren" wirkt wie ein Fehler und kostet den Besucher
	 * seine Scrollposition.
	 */
	/**
	 * Laesst die eingereihten Nachskripte laufen, sobald das Haupt-Skript
	 * geladen ist - oder feststeht, dass es nicht mehr laedt (AK-206).
	 *
	 * `error` ist genauso wichtig wie `load`: Ein Nachskript, das nur bei
	 * Erfolg laeuft, verschwindet bei einem 404 stumm. Und stumm
	 * verschwinden ist genau das, was dieser Befund ueberhaupt erst
	 * ausgemacht hat.
	 */
	function reiheNach(skript, handle, wartend) {
		if (!skript || !skript.addEventListener) {
			return;
		}

		var los = function () {
			var liste = wartend[handle] || [];

			// Auf null setzen, nicht loeschen: Ein spaeter gefundenes
			// Nachskript soll dann sofort laufen und nicht erneut warten.
			wartend[handle] = null;

			for (var k = 0; k < liste.length; k++) {
				activateScriptNode(liste[k]);
			}
		};

		skript.addEventListener('load', los);
		skript.addEventListener('error', los);
	}

	/**
	 * Meldet den Zustand, BEVOR das erste blockierte Skript freikommt.
	 *
	 * ───────────────────────────────────────────────────────────────────────
	 * ZWEI BEFUNDE, DIE DIESE FUNKTION BEHEBT (23.10.2026, Entwurf A-3)
	 *
	 * **Erstens: die Reihenfolge war verkehrt.** Bis hierhin stand
	 * `applyConsent()` VOR `announce()`. Und activateScriptNode() fuegt ein
	 * Inline-Skript so ein, dass es SOFORT laeuft - nicht asynchron. Bei einer
	 * ueblichen Analytics-Einbindung steht genau dort der
	 * `gtag('config', ...)`-Aufruf. Der lief also, bevor irgendetwas ueber die
	 * Einwilligung im dataLayer stand.
	 *
	 * **Zweitens, und das ist das groessere:** `announce()` wurde NUR auf der
	 * Seite gerufen, auf der der Besucher klickt. Bei einem wiederkehrenden
	 * Besucher - also auf praktisch jedem Seitenaufruf - erfuhr der dataLayer
	 * den Zustand ueberhaupt nie.
	 *
	 * Deshalb steht die Meldung jetzt HIER, am Anfang von applyConsent(): Das
	 * ist die eine Stelle, die beide Wege durchlaufen - die Entscheidung im
	 * Banner und der gespeicherte Zustand beim Seitenaufbau. Sie kann nicht
	 * vergessen werden, weil sie nicht zweimal dasteht.
	 *
	 * DER NAME `dt_consent_update` BLEIBT. Fremde Einbindungen hoeren darauf;
	 * ihn zu aendern waere eine Bruchstelle ohne Gegenwert. Was sich aendert,
	 * ist allein der Zeitpunkt - und zwar in die Richtung, in die ihn jede
	 * dieser Einbindungen gebraucht haette.
	 *
	 * @param {Array}    categories Erteilte Kategorien.
	 * @param {Document} doc        Dokument.
	 */
	function announceBeforeApply(categories, doc) {
		global.dataLayer = global.dataLayer || [];
		global.dataLayer.push({ event: 'dt_consent_update', dtConsentCategories: categories });

		/*
		 * UND EIN EIGENES EREIGNIS FUER DIE FRUEHE LAGE.
		 *
		 * 'dt-consent-change' bleibt, wo es war - nach der Freigabe. Wer
		 * darauf hoert, will ueblicherweise eine Funktion rufen, die ein
		 * freigegebenes Skript erst definiert; fuer den waere frueher
		 * schlechter. Wer dagegen ein Einwilligungssignal setzen muss, braucht
		 * genau diesen Zeitpunkt. Zwei Beduerfnisse, zwei Ereignisse.
		 */
		/*
		 * `global.CustomEvent` UND NICHT DAS BLOSSE `CustomEvent`.
		 *
		 * Im Browser ist es dasselbe. In der Pruefebene nicht: Dort laeuft das
		 * Modul in Node, und ein blankes `CustomEvent` ist dann Nodes eigenes -
		 * ein Ereignis aus einer anderen Umgebung, das jsdom mit "parameter 1
		 * is not of type 'Event'" abweist. Gemessen am 23.10.2026, als dieser
		 * Fall zum ersten Mal ein Ereignis dieses Moduls geprueft hat.
		 *
		 * Die Zeile in announce() stand jahrelang in der blanken Form. Sie war
		 * im Browser nie falsch - sie war nur nicht pruefbar, und deshalb hat
		 * es niemand gemerkt.
		 */
		doc.dispatchEvent(
			new global.CustomEvent('dt-consent-before-apply', { detail: { categories: categories } })
		);
	}

	function applyConsent(granted, doc) {
		doc = doc || global.document;

		// DIE NAHT. Erst sagen, was gilt - dann freigeben. Siehe oben.
		announceBeforeApply(granted, doc);

		var activated = 0;

		/*
		 * REIHENFOLGE DER SKRIPTE EINES HANDLES (AK-206)
		 *
		 * WordPress liefert zu einem Skript bis zu drei Teile: Vorskript,
		 * Haupt-Tag und Nachskript. Ohne Plugin fuehrt der Browser sie in
		 * dieser Reihenfolge aus - das Haupt-Tag blockiert das Parsen, das
		 * Nachskript laeuft erst danach.
		 *
		 * Ein nachtraeglich eingehaengtes script-Element laedt dagegen
		 * asynchron. Wuerden alle drei Teile einfach in Dokumentreihenfolge
		 * eingehaengt, liefe das Nachskript VOR dem Haupt-Skript. Bei
		 * Google Analytics ginge das gerade noch gut (der dataLayer ist genau
		 * dafuer gebaut), bei anderen Diensten nicht.
		 *
		 * Deshalb: Nachskripte desselben Handles warten auf das load-Ereignis
		 * des Haupt-Skripts. Und auf error ebenso - laedt das Haupt-Skript
		 * nicht, soll wenigstens der Rest laufen, statt stumm zu verschwinden.
		 */
		var wartend = {};

		/*
		 * FAB-020, B-5: Eine einwilligungsfreie Kategorie gibt nichts frei.
		 *
		 * Der Server entscheidet mit dt_consent_category_needs_consent(), ob
		 * er blockiert - und die gibt fuer 'necessary' false zurueck. Er
		 * markiert also NIEMALS etwas mit einer einwilligungsfreien
		 * Kategorie. Trifft das Frontend eine solche Markierung an, stammt sie
		 * nicht vom Server, sondern aus dem Inhalt - und darf nichts bewirken.
		 *
		 * Ohne diese Sperre ist gemessen worden: ein iframe mit von Hand
		 * geschriebenem data-dtc-src und data-dtc-cat="necessary" bekam beim
		 * Klick auf "Alle ablehnen" sein src gesetzt. Das
		 * Einwilligungswerkzeug wurde zum Ladewerkzeug, ausgerechnet bei der
		 * Ablehnung.
		 *
		 * Der Server raeumt solche Attribute zwar ab (siehe
		 * dt_consent_strip_own_attributes()), aber nur dort, wo sein Filter
		 * laeuft. Diese Sperre greift ueberall.
		 */
		var frei = requiredCategorySlugs();

		for (var i = 0; i < granted.length; i++) {
			var category = granted[i];

			if (frei.indexOf(category) !== -1) {
				continue;
			}

			var selector = '[data-dtc-cat="' + cssEscape(category) + '"]';
			var nodes = doc.querySelectorAll(selector);

			for (var j = 0; j < nodes.length; j++) {
				var node = nodes[j];
				var tag = node.tagName ? node.tagName.toLowerCase() : '';

				if (tag === 'script') {
					var handle = node.getAttribute('data-dtc-handle') || '';
					var istHaupt = !!node.getAttribute('data-dtc-src');

					if (!istHaupt && handle && wartend[handle]) {
						// Ein Nachskript. Es wird eingereiht, nicht verworfen -
						// gezaehlt wird es trotzdem, denn es LAEUFT, nur
						// spaeter.
						wartend[handle].push(node);
						activated++;
						continue;
					}

					var neuesSkript = activateScriptNode(node);
					activated++;

					if (istHaupt && handle) {
						wartend[handle] = [];
						reiheNach(neuesSkript, handle, wartend);
					}
				} else if (tag === 'iframe') {
					if (stelleRahmenWiederHer(node)) {
						activated++;
					}
				} else if (tag === 'link' || tag === 'img') {
					if (stelleQuelleWiederHer(node, tag === 'img' ? 'src' : 'href')) {
						activated++;
					}
				} else if (node.classList && node.classList.contains('dtc-embed')) {
					node.classList.add('dtc-embed--released');
				}
			}
		}

		return activated;
	}

	/**
	 * Minimale Absicherung des Kategorie-Slugs im Selektor. Die Slugs kommen
	 * aus sanitize_key() und enthalten daher nur Kleinbuchstaben, Ziffern,
	 * Bindestrich und Unterstrich - trotzdem wird hier nicht darauf
	 * vertraut, sondern alles Uebrige verworfen.
	 */
	function cssEscape(value) {
		return String(value).replace(/[^a-z0-9_-]/gi, '');
	}

	/* ---------------------------------------------------------------------
	 * Widerruf
	 * ------------------------------------------------------------------ */

	/**
	 * Ermittelt die Cookienamen, die beim Widerruf zu löschen sind.
	 *
	 * Ein Eintrag darf auf * enden ("_ga_*") - Analytics-Dienste legen
	 * Cookies mit variablem Namensbestandteil an, die sich sonst nicht
	 * benennen ließen.
	 */
	function cookiesToDelete(revokedCategories, cookieString) {
		var patterns = [];

		for (var i = 0; i < config.categories.length; i++) {
			var category = config.categories[i];

			if (revokedCategories.indexOf(category.slug) === -1) {
				continue;
			}

			patterns = patterns.concat(category.cookies || []);
		}

		var present = String(cookieString || '')
			.split(';')
			.map(function (part) {
				return part.trim().split('=')[0];
			})
			.filter(Boolean);

		var matches = [];

		for (var p = 0; p < patterns.length; p++) {
			var pattern = String(patterns[p]);

			if (pattern.slice(-1) === '*') {
				var prefix = pattern.slice(0, -1);

				// Ein leeres Praefix traf JEDES Cookie: indexOf('') === 0 ist
				// immer wahr (FAB-012, Befund B). Der Eintrag "*" - naheliegend
				// gemeint als "alle Cookies dieses Dienstes" - loeschte damit
				// auch das Consent-Cookie selbst und die Anmeldung des
				// Betreibers.
				if (prefix === '') {
					continue;
				}

				for (var c = 0; c < present.length; c++) {
					if (present[c].indexOf(prefix) === 0 && matches.indexOf(present[c]) === -1) {
						matches.push(present[c]);
					}
				}
			} else if (present.indexOf(pattern) !== -1 && matches.indexOf(pattern) === -1) {
				matches.push(pattern);
			}
		}

		return matches.filter(function (name) {
			return !istGeschuetzt(name);
		});
	}

	/**
	 * Cookies, die kein Muster je loeschen darf.
	 *
	 * WARUM DAS EINE SCHUTZLISTE UND KEINE VERBOTSLISTE IST
	 *
	 * Rahmenhandbuch Regel 2.3 verlangt Positivlisten statt Verbotslisten -
	 * fuer Daten, die IRGENDWO HIN gehen. Hier geht nichts irgendwohin;
	 * hier wird verhindert, dass das Werkzeug sich selbst und seinen Wirt
	 * beschaedigt. Die Liste muss nicht vollstaendig sein, um zu nuetzen.
	 *
	 * Bewusst NICHT geschuetzt ist alles mit dem blossen Praefix "wp_": Das
	 * benutzen auch Statistik-Plugins, und deren Cookies zu loeschen ist beim
	 * Widerruf genau richtig.
	 */
	function istGeschuetzt(name) {
		if (name === config.cookieName) {
			return true;
		}

		// Anmeldung und Sitzung von WordPress. Werden sie mitgeloescht, fliegt
		// der Betreiber beim Widerruf aus seinem eigenen Backend.
		return name.indexOf('wordpress') === 0 || name.indexOf('wp-settings') === 0;
	}

	/**
	 * Löscht ein FREMDES Cookie - für den aktuellen Host UND für jede
	 * übergeordnete Domain.
	 *
	 * NUR NOCH FÜR TRACKING-COOKIES BEIM WIDERRUF (AK-166). Für das eigene
	 * Consent-Cookie gibt es deleteOwnCookie(); siehe dort, warum.
	 *
	 * Der Grund für den Aufstieg: Ein Cookie, das auf ".example.de" gesetzt
	 * wurde, lässt sich nicht löschen, indem man es für "shop.example.de"
	 * überschreibt. Der Browser führt beide getrennt. Google Analytics legt
	 * _ga genau so an - auf der übergeordneten Domain. Ohne diese Schleife
	 * bliebe es stehen, und der Widerruf liefe ins Leere: der häufigste Grund
	 * dafür, dass "Alle ablehnen" in Eigenbauten nicht wirkt.
	 *
	 * WAS DABEI IN KAUF GENOMMEN WIRD (FAB-015, Befund II-2)
	 *
	 * Auf einer geteilten Domain (kunde1.hoster.de) löscht der Aufstieg auch
	 * das _ga des Nachbarn. Ohne die Public Suffix List ist "hoster.de" nicht
	 * von "example.de" zu unterscheiden. Die Abwägung: Entweder das
	 * Kernversprechen "der Widerruf löscht die Cookies" hält nicht, oder eine
	 * fremde Statistik verliert ihren Zähler. Das Kernversprechen wiegt
	 * schwerer. Die Grenze ist in readme.txt benannt.
	 *
	 * UND JEDER PFAD, NICHT NUR "/" (B-02, Pruflauf 4)
	 *
	 * Bis 0.23.0 stand hier ausschliesslich `path=/`. Ein Cookie, das mit
	 * einem eigenen Pfad gesetzt wurde - `path=/shop`, wie es Shop- und
	 * Kassen-Skripte tun -, wird davon NICHT getroffen: Der Browser fuehrt
	 * (name, domain, path) als eigenen Eintrag, und ein Loeschversuch auf "/"
	 * legt lediglich einen zweiten, sofort abgelaufenen Eintrag daneben. Das
	 * Cookie blieb stehen, und der Widerruf hielt nicht, was Art. 7 Abs. 3
	 * DSGVO verlangt.
	 *
	 * `document.cookie` verraet den Pfad eines Cookies nicht - man kann ihn
	 * nicht auslesen und gezielt loeschen. Deshalb wird ueber die Pfade der
	 * AKTUELLEN Seite abgestiegen: "/", "/shop", "/shop/kasse". Das trifft
	 * jedes Cookie, das fuer die gerade aufgerufene Seite ueberhaupt sichtbar
	 * ist - und mehr ist von hier aus nicht erreichbar.
	 *
	 * WAS AUCH DAMIT NICHT GEHT, UND DAS GEHOERT GESAGT
	 *
	 * Ein Cookie mit `HttpOnly` ist fuer JavaScript unsichtbar und
	 * unloeschbar - das ist der Zweck des Merkmals. Serverseitig loeschen
	 * kaeme nicht in Frage: Der Server liest das Einwilligungs-Cookie
	 * nirgends, und genau das haelt die Cache-Invariante. Tracking-Dienste
	 * setzen ihre Cookies fast immer per JavaScript und damit ohne HttpOnly;
	 * die Ausnahme ist in readme.txt benannt statt verschwiegen.
	 */
	function deleteCookie(name, hostname, doc) {
		doc = doc || global.document;

		var parts = String(hostname || '').split('.');
		var pfade = loeschpfade(doc);

		for (var p = 0; p < pfade.length; p++) {
			var expired = '=; path=' + pfade[p] + '; max-age=0';

			doc.cookie = name + expired;

			for (var i = 0; i < parts.length - 1; i++) {
				var domain = parts.slice(i).join('.');
				doc.cookie = name + expired + '; domain=' + domain;
				doc.cookie = name + expired + '; domain=.' + domain;
			}
		}
	}

	/**
	 * Die Pfade, unter denen ein Cookie der aktuellen Seite liegen kann.
	 *
	 * Immer "/" zuerst - das ist der Normalfall und deckt die grosse Mehrheit
	 * ab. Danach jede Stufe des aktuellen Pfades: aus "/shop/kasse/" werden
	 * "/shop" und "/shop/kasse".
	 *
	 * Nach RFC 6265 ist ein Cookie mit `path=/shop` fuer "/shop/kasse"
	 * sichtbar, aber nicht fuer "/". Wer nur "/" loescht, laesst es stehen.
	 *
	 * @param {Document} doc
	 * @return {string[]} Pfade, "/" zuerst.
	 */
	function loeschpfade(doc) {
		var pfade = ['/'];
		var roh = '';

		try {
			roh = String((doc.location && doc.location.pathname) || '/');
		} catch (e) {
			return pfade;
		}

		var teile = roh.split('/');
		var aufbau = '';

		for (var i = 0; i < teile.length; i++) {
			if ('' === teile[i]) {
				continue;
			}

			aufbau += '/' + teile[i];

			if (pfade.indexOf(aufbau) === -1) {
				pfade.push(aufbau);
			}
		}

		return pfade;
	}

	/* ---------------------------------------------------------------------
	 * Oberfläche
	 * ------------------------------------------------------------------ */

	var banner = null;
	var lastFocused = null;
	var hasDecision = false;

	function allCategorySlugs() {
		return config.categories.map(function (category) {
			return category.slug;
		});
	}

	function requiredCategorySlugs() {
		return config.categories
			.filter(function (category) {
				return category.required;
			})
			.map(function (category) {
				return category.slug;
			});
	}

	function selectedCategories() {
		var selected = requiredCategorySlugs();
		var toggles = banner.querySelectorAll('[data-dtc-category]');

		for (var i = 0; i < toggles.length; i++) {
			if (toggles[i].checked) {
				var slug = toggles[i].getAttribute('data-dtc-category');

				if (selected.indexOf(slug) === -1) {
					selected.push(slug);
				}
			}
		}

		return selected;
	}

	function openBanner(prefill) {
		if (!banner) {
			return;
		}

		lastFocused = global.document.activeElement;
		banner.hidden = false;
		schotteSeiteAb();

		if (prefill) {
			var toggles = banner.querySelectorAll('[data-dtc-category]');

			for (var i = 0; i < toggles.length; i++) {
				if (toggles[i].disabled) {
					continue;
				}

				toggles[i].checked = prefill.indexOf(toggles[i].getAttribute('data-dtc-category')) !== -1;
			}
		}

		/*
		 * Fokus auf den Kasten selbst, nicht auf das erste bedienbare Element.
		 *
		 * Der erste Entwurf fokussierte das erste Element - und das ist im
		 * Markup die erste abwählbare Kategorie-Checkbox, also ein Element
		 * mitten in der Liste. Der Browser scrollt beim Fokussieren dorthin,
		 * und der Besucher bekam ein Banner zu sehen, dessen Einwilligungstext
		 * bereits nach oben weggescrollt war. Aufgefallen ist das erst beim
		 * Betrachten eines Bildschirmfotos, nicht in einem Test - deshalb gibt
		 * es seither einen Test dafür.
		 *
		 * Der Kasten trägt tabindex="-1" (siehe banner.php), ist also per
		 * Skript fokussierbar, ohne selbst in der Tabulatorreihenfolge zu
		 * stehen. Vorlesende Hilfsmittel lesen dadurch beim Öffnen die
		 * Überschrift und den Text vor, statt bei "Statistik, Kontrollkästchen,
		 * nicht aktiviert" zu beginnen.
		 */
		var scroller = banner.querySelector('.dtc-banner__scroll');

		if (scroller) {
			scroller.scrollTop = 0;
		}

		zeigeTastaturhinweis();

		var target = banner.querySelector('.dtc-banner__inner')
			|| banner.querySelector(FOCUSABLE);

		if (target) {
			target.focus();
		}
	}

	/**
	 * Zeigt den Hinweis, der zum aktuellen Zustand passt (WCAG 2.1.2, T-5).
	 *
	 * Beide Sätze liegen im Markup und sind verborgen - das ausgelieferte HTML
	 * ist für jeden Besucher dasselbe. Sichtbar macht sie erst diese Funktion,
	 * und zwar genau einen:
	 *
	 *   ohne Entscheidung   "Escape lehnt alles ab"  - Escape TUT das auch
	 *   mit Entscheidung    "Escape schließt"        - Escape ändert nichts
	 *
	 * DER HINWEIS UND DAS VERHALTEN KOMMEN AUS DERSELBEN BEDINGUNG. Stünde die
	 * Fallunterscheidung hier ein zweites Mal aufgeschrieben, liefe sie mit der
	 * nächsten Änderung auseinander - und das Banner verspräche etwas, das
	 * Escape nicht tut. Deshalb fragen beide dieselbe Variable.
	 */
	function zeigeTastaturhinweis() {
		if (!banner) {
			return;
		}

		var lehntAb = banner.querySelector('#dtc-escape-lehnt-ab');
		var schliesst = banner.querySelector('#dtc-escape-schliesst');

		if (lehntAb) {
			lehntAb.hidden = hasDecision;
		}

		if (schliesst) {
			schliesst.hidden = !hasDecision;
		}
	}

	function closeBanner() {
		if (!banner) {
			return;
		}

		banner.hidden = true;
		gibSeiteFrei();

		if (lastFocused && lastFocused.focus) {
			lastFocused.focus();
		}
	}

	/*
	 * DIE SEITE HINTER DEM BANNER (T-5, Rat des Auftraggebers vom 19.09.2026).
	 *
	 * Bis hierher trug die Abschottung allein aria-modal="true". Das ist eine
	 * ZUSAGE AN DIE HILFSMITTEL: "alles ausserhalb dieses Dialogs geht dich
	 * nichts an." Wo sie ankommt, wirkt sie; wo nicht, bleibt die Seite
	 * bedienbar. "inert" ist dagegen eine Eigenschaft des Dokuments - der
	 * Browser nimmt den Zweig aus Fokus, Klick und Vorlesebaum heraus, ohne
	 * dass jemand zustimmen muss.
	 *
	 * ABGERAEUMT WIRD NUR, WAS DIESE FUNKTION SELBST GESETZT HAT. Ein Theme
	 * oder ein anderes Plugin darf eigene inerte Zweige haben; die pauschal zu
	 * entfernen hiesse, fremde Absichten zu ueberschreiben - derselbe Fehler
	 * wie bei einem Abbau, der mitnimmt, was er nicht aufgebaut hat.
	 */
	var selbstInert = [];

	function schotteSeiteAb() {
		if (!banner || !('inert' in global.document.body)) {
			return;
		}

		var kinder = global.document.body.children;

		for (var i = 0; i < kinder.length; i++) {
			var kind = kinder[i];

			if (kind === banner || kind.contains(banner) || kind.inert) {
				continue;
			}

			kind.inert = true;
			selbstInert.push(kind);
		}
	}

	function gibSeiteFrei() {
		for (var i = 0; i < selbstInert.length; i++) {
			selbstInert[i].inert = false;
		}

		selbstInert = [];
	}

	/**
	 * Was im Banner mit der Tabulatortaste erreichbar ist.
	 *
	 * An EINER Stelle definiert, weil die Liste an zwei Stellen gebraucht wird
	 * und ein Auseinanderlaufen genau den Fehler erzeugt, den die Fokusfalle
	 * verhindern soll.
	 *
	 * "summary" gehört ausdrücklich dazu: Seit die Dienstangaben aufklappbar
	 * sind, ist das aufklappende Element nativ fokussierbar. Stünde es nicht in
	 * dieser Liste, würde die Falle es beim Ermitteln des letzten Elements
	 * übersehen - und wer mit der Tastatur bedient, landete beim Tabben hinter
	 * dem Banner auf der Seite dahinter. Genau der Fehler, den AK-34
	 * ausschließen soll.
	 */
	var FOCUSABLE = 'button:not([disabled]), [href], input:not([disabled]), summary';

	/**
	 * Hält die Tastaturnavigation im Banner (AK-34).
	 *
	 * Ohne diese Falle wandert der Fokus beim Tabben hinter das Banner auf die
	 * Seite dahinter. Für eine sehende Person mit Maus fällt das nicht auf;
	 * wer die Seite mit der Tastatur bedient, verliert dagegen die Orientierung
	 * und findet die Schaltflächen unter Umständen gar nicht.
	 */
	function trapFocus(event) {
		if (!banner || banner.hidden || event.key !== 'Tab') {
			return;
		}

		var focusable = banner.querySelectorAll(FOCUSABLE);

		if (!focusable.length) {
			return;
		}

		var first = focusable[0];
		var last = focusable[focusable.length - 1];

		if (event.shiftKey && global.document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && global.document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	/**
	 * Escape schließt das Banner nur, wenn bereits eine Entscheidung
	 * vorliegt - also wenn es über "Cookie-Einstellungen" erneut geöffnet
	 * wurde.
	 *
	 * Beim ersten Erscheinen tut Escape nichts. Ein Wegdrücken ohne
	 * Entscheidung wäre weder Einwilligung noch Ablehnung; die DSK hält in
	 * Rz. 44 fest, dass Untätigkeit keine Einwilligung darstellt (AK-13). Es
	 * einfach zu schließen würde diesen Zustand verschleiern - der Besucher
	 * sähe eine Seite, auf der nichts läuft, ohne zu wissen, warum.
	 */
	function handleEscape(event) {
		if (event.key !== 'Escape' || !banner || banner.hidden) {
			return;
		}

		/*
		 * ZWEI ZUSTÄNDE, ZWEI BEDEUTUNGEN - und die zweite ist die Schranke.
		 *
		 * Liegt bereits eine Entscheidung vor, schließt Escape nur. Täte es
		 * auch hier "ablehnen", schriebe derselbe Tastendruck eine bestehende
		 * Einwilligung um - gedrückt von jemandem, der bloß das Fenster
		 * schließen wollte.
		 */
		if (hasDecision) {
			closeBanner();
			return;
		}

		ablehnen();
	}

	/**
	 * ABLEHNEN - DIE EINE QUELLE FÜR ZWEI WEGE (T-5, 19.09.2026).
	 *
	 * Die Schaltfläche und die Escape-Taste rufen DIESE Funktion. Nicht zwei
	 * Funktionen, die dasselbe tun sollen: Zwei Wege mit demselben Ziel laufen
	 * nach drei Fassungen auseinander, und dann ergibt eine Taste einen anderen
	 * gespeicherten Zustand als ein Klick - einen anderen Archiveintrag, eine
	 * andere Wirkung. Auffallen würde das niemandem, der nur klickt.
	 *
	 * Zugesichert wird das in tests-e2e/specs-a11y/escape.spec.ts: Beide Wege
	 * müssen denselben gespeicherten Zustand ergeben, nicht einen ähnlichen.
	 */
	function ablehnen() {
		commit(requiredCategorySlugs());
	}

	/**
	 * Speichert eine Entscheidung, wendet sie an und schließt das Banner.
	 *
	 * DIE REIHENFOLGE IST TRAGEND
	 *
	 * Zuerst wird ermittelt, was zu löschen ist - danach wird geschrieben.
	 * Umgekehrt wäre der frühere Umfang schon überschrieben.
	 *
	 * OHNE GESPEICHERTE ENTSCHEIDUNG WIRD NICHTS FREIGESCHALTET (AK-182)
	 *
	 * Scheitert das Schreiben, liefert writeState() null. Dann bleibt das
	 * Banner offen, `hasDecision` ungesetzt, und der Hinweis erscheint. Ohne
	 * gespeicherte Entscheidung gibt es keinen Nachweis nach Art. 7 Abs. 1
	 * DSGVO; ein Plugin, das Tracker startet und den Beleg dafür verliert, ist
	 * schlechter als eines, das ehrlich sagt, dass es nichts behalten kann.
	 *
	 * WORAN DAS NEULADEN HÄNGT (AK-184)
	 *
	 * Ein bereits ausgeführtes Skript lässt sich nicht wieder entladen; es
	 * lauscht weiter und setzt gelöschte Cookies umgehend neu. Nur ein
	 * frischer Seitenaufbau setzt den Widerruf durch (AK-19). Gebraucht wird
	 * er aber genau dann, wenn es etwas zu stoppen gibt: wenn Cookies gelöscht
	 * wurden, oder wenn DIESER Seitenaufbau Kategorien aktiviert hatte, die
	 * jetzt widerrufen sind. Bis 0.16.0 wurde auch dann neu geladen, wenn
	 * nichts von beidem zutraf.
	 */
	function commit(categories) {
		var doc = global.document;

		// Was dieser Seitenaufbau tatsächlich aktiviert hat - dieselbe
		// Funktion, die beim Start darüber entschieden hat.
		var eigener = readState(doc.cookie, config.fingerprint);

		// Was jemals erteilt war, aus ALLEN lesbaren Einträgen (AK-179).
		var bekannt = previouslyGrantedCategories(doc.cookie);

		// Ist kein EIGENER gültiger Zustand da, ist die Grundlage die
		// vollständige Kategorienliste (AK-183, AK-190 bis AK-192).
		//
		// DIE BEDINGUNG HING BIS 0.17.0 AM FALSCHEN WERT (Befund B-2)
		//
		// Dort stand `bekannt.length ? bekannt : allCategorySlugs()` - also:
		// "ist irgendetwas lesbar, wissen wir Bescheid". Ein EINZIGER lesbarer
		// Eintrag mit cats:["necessary"] genügte damit, um den Rückfall
		// abzuschalten. Gemessen:
		//
		//     bekannt (Vereinigung)      : ["necessary"]
		//     zu loeschen aus _ga,_gcl_au: []
		//     -- Gegenprobe ganz ohne Cookie:
		//     zu loeschen                : ["_ga","_gcl_au"]
		//
		// Ein fremder oder veralteter Eintrag ließ das Plugin also WENIGER
		// löschen als gar kein Eintrag. Drei alltägliche Auslöser, keiner
		// braucht einen bösartigen Nachbarn:
		//
		//   - Der Besucher hat irgendwann abgelehnt; danach ändert der
		//     Betreiber die Dienstliste (Fingerabdruck wechselt) oder
		//     aktualisiert von einer Fassung ohne Feld `d`. Der alte Eintrag
		//     bleibt LESBAR und schaltet die Erstbereinigung dauerhaft ab.
		//   - Ein Kategorie-Slug wird umbenannt: Die gespeicherten cats zeigen
		//     ins Leere, cookiesToDelete() findet nichts.
		//   - Ein fremder Eintrag auf der übergeordneten Domain gewährt
		//     weniger als die volle Liste.
		//
		// Maßgeblich ist deshalb `eigener`: Nur ein Zustand, der Fingerabdruck
		// UND Geltungsbereich passt, ist Wissen über DIESE Installation. Alles
		// andere ist bestenfalls ein Hinweis darauf, was zusätzlich zu löschen
		// wäre - und genau dafür bleibt `bekannt` die Grundlage, wenn ein
		// eigener Zustand da ist (es ist stets eine Obermenge von
		// eigener.cats).
		var basis = eigener ? bekannt : allCategorySlugs();

		var revoked = basis.filter(function (slug) {
			return categories.indexOf(slug) === -1;
		});

		var namen = revoked.length ? cookiesToDelete(revoked, doc.cookie) : [];

		var state = writeState(categories);

		if (!state) {
			speicherfehlerZeigen();
			return;
		}

		hasDecision = true;
		speicherfehlerVerbergen();

		for (var i = 0; i < namen.length; i++) {
			deleteCookie(namen[i], global.location.hostname);
		}

		if (namen.length || (eigener && revoked.length)) {
			global.location.reload();
			return;
		}

		applyConsent(categories);
		announce(categories);
		closeBanner();
	}

	/**
	 * Zeigt den Hinweis, dass die Entscheidung nicht gespeichert werden konnte
	 * (AK-182).
	 *
	 * Das Element wird IMMER ausgeliefert und nur verborgen - das ausgelieferte
	 * HTML muss für jeden Besucher identisch sein (Cache-Invariante). Fehlt es,
	 * weil eine ältere Bannerfassung im Cache liegt, passiert hier nichts
	 * Schlimmeres als gar nichts: Das Banner bleibt offen, und freigeschaltet
	 * wird trotzdem nicht.
	 */
	function speicherfehlerZeigen() {
		var hinweis = global.document.getElementById('dtc-speicherfehler');

		if (hinweis) {
			hinweis.hidden = false;
		}
	}

	function speicherfehlerVerbergen() {
		var hinweis = global.document.getElementById('dtc-speicherfehler');

		if (hinweis) {
			hinweis.hidden = true;
		}
	}

	/**
	 * Meldet die Entscheidung als DOM-Ereignis, damit fremde Skripte andocken
	 * können, ohne dieses Plugin zu kennen.
	 *
	 * **DER dataLayer-EINTRAG IST HIER HERAUSGENOMMEN** und steht seit dem
	 * 23.10.2026 in `announceBeforeApply()` — vor der Freigabe und auf jedem
	 * Seitenaufruf statt nur auf dem mit dem Klick. Die Begründung steht
	 * dort; sie ist der Kern zweier Befunde.
	 *
	 * Hier doppelt er nicht nachträglich: Ein zweiter Eintrag mit demselben
	 * Namen würde jede Auslösung in einem Tag-Manager zweimal feuern.
	 *
	 * Dieses Ereignis bleibt dagegen genau hier. Wer darauf hört, will
	 * üblicherweise etwas tun, das ein freigegebenes Skript erst möglich
	 * macht.
	 */
	function announce(categories) {
		// global.CustomEvent - Begründung bei announceBeforeApply().
		global.document.dispatchEvent(
			new global.CustomEvent('dt-consent-change', { detail: { categories: categories } })
		);
	}

	function onClick(event) {
		var target = event.target.closest('[data-dtc-action], [data-dtc-open], [data-dtc-unblock]');

		if (!target) {
			return;
		}

		if (target.hasAttribute('data-dtc-open')) {
			var current = readState(global.document.cookie, config.fingerprint);
			openBanner(current ? current.cats : requiredCategorySlugs());
			return;
		}

		if (target.hasAttribute('data-dtc-unblock')) {
			// Freigabe eines einzelnen eingebetteten Inhalts über den
			// Platzhalter. Die übrigen Kategorien bleiben unberührt.
			var state = readState(global.document.cookie, config.fingerprint);
			var granted = state ? state.cats.slice() : requiredCategorySlugs();
			var category = target.getAttribute('data-dtc-unblock');

			if (granted.indexOf(category) === -1) {
				granted.push(category);
			}

			commit(granted);
			return;
		}

		var action = target.getAttribute('data-dtc-action');

		if (action === 'accept') {
			commit(allCategorySlugs());
		} else if (action === 'reject') {
			// Dieselbe Funktion, die auch die Escape-Taste ruft. Siehe dort.
			ablehnen();
		} else if (action === 'save') {
			commit(selectedCategories());
		}
	}

	/**
	 * Baut um jedes blockierte iframe die sichtbare Erklaerung samt
	 * Schaltflaeche (AK-198, FAB-019).
	 *
	 * WARUM DAS NICHT MEHR DER SERVER TUT
	 *
	 * Bis 0.18.1 lieferte der Server einen fertigen Platzhalter aus - ein div
	 * mit Text und Schaltflaeche - und uebernahm dabei die restlichen
	 * Attribute des Originals. Genau daran sind zwei der sieben
	 * Blocking-Umgehungen entstanden: Ein unquotiertes src und ein srcdoc
	 * ueberlebten im Platzhalter, der dann selbst lud.
	 *
	 * Der Kernleser, mit dem seit 0.19.0 erkannt wird, kann Attribute
	 * aendern, aber kein Element ersetzen. Statt dafuer wieder eine
	 * Zeichenketten-Ersetzung zu bauen - also genau den Mechanismus, dessen
	 * Unzuverlaessigkeit der Anlass des Umbaus war -, arbeitet der Server nur
	 * noch subtraktiv: Er nimmt weg, was laden kann, und setzt seine eigenen
	 * data-Attribute. Er gibt damit kein fremdes Attribut mehr aus.
	 *
	 * OHNE JAVASCRIPT sieht der Besucher eine leere, gerahmte Flaeche statt
	 * einer Erklaerung. Das ist eine Verschlechterung gegenueber 0.18.1 und
	 * steht in readme.txt. Ohne JavaScript gibt es allerdings ohnehin keine
	 * Moeglichkeit einzuwilligen - die Schaltflaeche war dort schon vorher
	 * wirkungslos.
	 */
	function bauePlatzhalter(doc) {
		doc = doc || global.document;

		// FAB-020, B-3: Auch ein iframe, das nur ein gesichertes srcdoc trägt,
		// braucht seine Erklärung. Bis 0.20.0 wurde es hier gefunden, weil der
		// Server ein leeres data-dtc-src setzte - also aus dem falschen Grund.
		var blockiert = doc.querySelectorAll('iframe[data-dtc-src], iframe[data-dtc-srcdoc]');

		for (var i = 0; i < blockiert.length; i++) {
			var rahmen = blockiert[i];

			// Schon eingerahmt? Dann nichts tun - init() kann mehrfach laufen.
			if (rahmen.parentNode && rahmen.parentNode.classList
				&& rahmen.parentNode.classList.contains('dtc-embed')) {
				continue;
			}

			var kategorie = rahmen.getAttribute('data-dtc-cat') || '';
			var anbieter = rahmen.getAttribute('data-dtc-provider') || '';

			var huelle = doc.createElement('div');
			huelle.className = 'dtc-embed';
			huelle.setAttribute('data-dtc-cat', kategorie);

			var kasten = doc.createElement('div');
			kasten.className = 'dtc-embed__notice';

			var text = doc.createElement('p');
			text.className = 'dtc-embed__text';
			// textContent, nicht innerHTML: Der Anbietername stammt aus der
			// Konfiguration des Betreibers, und der ist keine Quelle, der
			// blind Markup zu erlauben waere.
			text.textContent = platzhalterText(anbieter);
			kasten.appendChild(text);

			/*
			 * Eine Schaltflaeche gibt es nur, wenn sie etwas bewirken kann.
			 *
			 * Ohne Kategorie gibt es nichts freizugeben - der Fall entsteht,
			 * wenn ein nicht beurteilbarer Inhalt blockiert wurde und keine
			 * freigebbare Kategorie eingerichtet ist.
			 *
			 * Und ohne gesicherte Quelle gibt es nichts wiederherzustellen
			 * (FAB-020, B-3). Bis 0.20.0 stand hier eine Schaltflaeche, die
			 * gedrueckt werden konnte und nichts tat - danach eine leere graue
			 * Flaeche ohne Erklaerung. Eine Schaltflaeche, die nichts bewirkt,
			 * ist schlimmer als keine: Sie behauptet eine Wahl.
			 */
			var wiederherstellbar = rahmen.getAttribute('data-dtc-src')
				|| rahmen.getAttribute('data-dtc-srcdoc');

			if (kategorie && wiederherstellbar) {
				var knopf = doc.createElement('button');
				knopf.type = 'button';
				knopf.className = 'dtc-embed__button';
				knopf.setAttribute('data-dtc-unblock', kategorie);
				knopf.textContent = config.embedButton || 'Inhalt laden';
				kasten.appendChild(knopf);
			}

			rahmen.parentNode.insertBefore(huelle, rahmen);
			huelle.appendChild(kasten);
			huelle.appendChild(rahmen);
		}
	}

	/**
	 * Der Erklaerungstext, mit dem Anbieternamen an der Stelle des %s.
	 *
	 * Der Text kommt aus der Konfiguration (uebersetzbar). Fehlt er - etwa
	 * weil eine aeltere Seite aus dem Cache kommt -, steht ein Ersatztext da,
	 * der lieber unvollstaendig als gar nicht ist.
	 *
	 * DIE ERSATZTEXTE SIND ENGLISCH, UND ZWAR SEIT DEM 09.10.2026 (DT-46).
	 *
	 * Vorher standen hier deutsche Saetze. Das war die letzte Stelle im
	 * ausgelieferten Plugin, an der die QUELLSPRACHE deutsch war - alles, was
	 * durch __() laeuft, ist englisch. Eine Installation ohne deutsche
	 * Uebersetzung bekam dadurch an genau dieser Stelle Deutsch zu sehen,
	 * ohne es bestellt zu haben.
	 *
	 * DER ERSATZTEXT IST WORTGLEICH MIT dt_consent_default_texts()
	 * ('embed_notice' in includes/registry.php). Das ist Absicht: Zwei
	 * Fassungen desselben Satzes laufen auseinander, und die hier sieht
	 * niemand im Normalfall - sie greift nur, wenn das Datenpaket fehlt.
	 * Genau deshalb wuerde eine Abweichung lange unbemerkt bleiben.
	 *
	 * Was das aendert: Auf einer deutschen Installation steht hier weiterhin
	 * Deutsch, denn das Datenpaket liefert den uebersetzten Text. Nur im
	 * Ausfall - veraltete Seite aus dem Cache, fehlendes Paket - steht jetzt
	 * Englisch statt Deutsch. Das ist die beabsichtigte Richtung: Der
	 * Ausfalltext ist die Quellsprache, nicht eine beliebig gewaehlte.
	 */
	function platzhalterText(anbieter) {
		var vorlage = config.embedNotice
			|| 'This content is provided by %s. Loading it transmits data to the provider, including your IP address.';

		return vorlage.replace('%s', anbieter || 'a third party');
	}

	function init() {
		banner = global.document.getElementById('dtc-banner');

		// Der sichtbare Platzhalter entsteht seit 0.19.0 hier, nicht mehr auf
		// dem Server (FAB-019). Vor allem anderen, damit der Besucher nicht
		// erst eine leere Flaeche sieht.
		bauePlatzhalter();

		global.document.addEventListener('click', onClick);
		global.document.addEventListener('keydown', trapFocus);
		global.document.addEventListener('keydown', handleEscape);

		var state = readState(global.document.cookie, config.fingerprint);

		/*
		 * NACHRAEUMEN BEIM LADEN (Befund B, Browsernachweis 04.09.2026).
		 *
		 * Gemessen auf stage.dt-pm.eu: Nach dem Widerruf blieb _ga_<Property>
		 * dauerhaft liegen. Die Platzhalterauswertung arbeitete korrekt und
		 * deleteCookie() entfernte den Eintrag zuverlaessig - das Cookie wurde
		 * in der Luecke zwischen Loeschen und location.reload() vom noch
		 * laufenden GA4-Skript ZURUECKGESCHRIEBEN. Der uebrig gebliebene Wert
		 * trug einen Zeitstempel NACH dem Loeschen.
		 *
		 * Ein fremdes Skript laesst sich nicht anhalten; der Reload ist das
		 * einzige Mittel. Was fehlte, war das Aufraeumen DANACH: Geloescht
		 * wurde ausschliesslich im Moment einer Entscheidung, und beim naechsten
		 * Seitenaufruf sah niemand mehr nach.
		 *
		 * Deshalb hier, bei jedem Laden, gegen die NICHT erteilten Kategorien.
		 * Ohne gespeicherte Entscheidung ist das alles ausser den notwendigen -
		 * und das ist richtig so: Wer nicht eingewilligt hat, soll auch keine
		 * Cookies dieser Dienste behalten.
		 *
		 * Der Fehlversuch des Pruefers gehoert dazu: Sein erster Widerrufstest
		 * lief mit erreichbarem Google und haette "die Platzhalterauswertung
		 * greift nicht" gemeldet. Erst die Gegenprobe mit abgeklemmtem Google
		 * hat die Ursache gedreht - vom vermeintlichen Auswertungsfehler zum
		 * fehlenden Nachraeumen.
		 */
		raeumeNichtErteiltesAuf(state);

		if (state) {
			hasDecision = true;
			applyConsent(state.cats);
			return;
		}

		openBanner(null);
	}

	/**
	 * Loescht die Cookies aller Kategorien, fuer die keine Einwilligung
	 * vorliegt.
	 *
	 * @param {object|null} state Gespeicherter Zustand, oder null.
	 * @param {Document}    doc   Nur fuer Tests.
	 * @return {string[]} Die geloeschten Cookienamen.
	 */
	function raeumeNichtErteiltesAuf(state, doc) {
		doc = doc || global.document;

		var erteilt = state && state.cats ? state.cats : requiredCategorySlugs();
		var offen = [];

		for (var i = 0; i < config.categories.length; i++) {
			var slug = config.categories[i].slug;

			/*
			 * Pflichtkategorien bleiben aussen vor. Sie sind nicht abwaehlbar,
			 * es gibt dort nichts zu widerrufen - und ihre Cookies zu loeschen
			 * hiesse, bei jedem Seitenaufruf den Warenkorb zu leeren.
			 */
			if (config.categories[i].required) {
				continue;
			}

			if (erteilt.indexOf(slug) === -1) {
				offen.push(slug);
			}
		}

		if (!offen.length) {
			return [];
		}

		var namen = cookiesToDelete(offen, doc.cookie);

		for (var j = 0; j < namen.length; j++) {
			deleteCookie(namen[j], doc.location.hostname, doc);
		}

		return namen;
	}

	/**
	 * Setzt die Konfiguration zur Laufzeit.
	 *
	 * Existiert ausschließlich für die Unit-Tests: Sie laden diese Datei als
	 * Modul, ohne dass wp_localize_script() vorher ein globales
	 * dtConsentConfig gesetzt hätte. Im Browser wird die Funktion nicht
	 * aufgerufen.
	 */
	function configure(next) {
		config = next;

		return config;
	}

	/*
	 * WAS HIER NACH AUSSEN GEHT - UND EIN OFFENER BEFUND DAZU
	 *
	 * Diese Sammlung dient den Unit-Tests. Sie wird im Browser aber AUCH als
	 * window.dtConsent gesetzt, und damit kann ein beliebiges Fremdskript
	 * applyConsent() aufrufen und alles freischalten. Das ist Befund IV-1 aus
	 * dem ersten Prüflauf, er ist bekannt und noch NICHT behoben - die
	 * Entwurfsfrage "welche öffentliche Schnittstelle soll dieses Plugin
	 * haben" gehört in einen eigenen Auftrag (Gruppe IV).
	 *
	 * Mit 0.16.0 kommen drei Einträge dazu, die für die Prüfung von AK-165,
	 * AK-167 und AK-169 gebraucht werden. Sie vergrößern IV-1, ohne ihn
	 * grundsätzlich zu ändern; das steht hier, damit es beim Beheben von IV-1
	 * nicht übersehen wird.
	 */
	var api = {
		configure: configure,
		readState: readState,
		previouslyGrantedCategories: previouslyGrantedCategories,
		buildState: buildState,
		writeState: writeState,
		deleteOwnCookie: deleteOwnCookie,
		applyConsent: applyConsent,
		bauePlatzhalter: bauePlatzhalter,
		raeumeNichtErteiltesAuf: raeumeNichtErteiltesAuf,
		cookiesToDelete: cookiesToDelete,
		deleteCookie: deleteCookie,
		init: init
	};

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}

	if (global.document) {
		global.dtConsent = api;

		if (global.document.readyState === 'loading') {
			global.document.addEventListener('DOMContentLoaded', init);
		} else {
			init();
		}
	}
})(typeof window !== 'undefined' ? window : globalThis);
