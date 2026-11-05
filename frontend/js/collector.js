/**
 * Der Sammler im Browser (SPEC FAB-002, Stufe 2).
 *
 * Er laeuft ausschliesslich fuer angemeldete Administratoren - dafuer sorgt
 * die Serverseite in includes/collector.php, die dieses Skript sonst gar
 * nicht erst einbindet.
 *
 * WAS ER MITNIMMT
 *
 *   - Hostnamen der geladenen Ressourcen. NUR der Hostname; Pfad, Parameter
 *     und Fragment bleiben hier und werden nie gesendet.
 *   - Namen der gesetzten Cookies. NUR die Namen; der Wert kann eine
 *     Besucherkennung sein und wird abgeschnitten, bevor irgendetwas den
 *     Browser verlaesst.
 *   - Den Seitenpfad, den der Server mitgegeben hat.
 *
 * Mehr gibt es nicht, und die Serverseite prueft es noch einmal gegen eine
 * Positivliste. Zwei Pruefungen, weil eine davon irgendwann jemand aendert.
 */
(function (global) {
	'use strict';

	var config = global.dtConsentCollector;

	if (!config || !config.endpoint || !config.nonce) {
		return;
	}

	/**
	 * Die geladenen Ressourcen, auf Hostnamen reduziert.
	 *
	 * performance.getEntriesByType gibt es nicht ueberall - in aelteren
	 * Browsern und in manchen Testumgebungen fehlt es. Das ist der Grund fuer
	 * das try/catch: In FAB-001 hat genau diese Luecke ein Werkzeug zum
	 * Absturz gebracht, und zwar erst in einer fremden Umgebung. Ein Sammler,
	 * der die Seite des Administrators lahmlegt, ist schlimmer als keiner.
	 */
	function collectHosts() {
		var hosts = {};

		try {
			if (!global.performance || typeof global.performance.getEntriesByType !== 'function') {
				return [];
			}

			var entries = global.performance.getEntriesByType('resource') || [];

			for (var i = 0; i < entries.length; i++) {
				var name = entries[i] && entries[i].name;

				if (!name) {
					continue;
				}

				var host = hostOf(name);

				if (host && host !== config.ownHost) {
					hosts[host] = true;
				}
			}
		} catch (error) {
			return [];
		}

		return Object.keys(hosts);
	}

	/**
	 * Zerlegt eine URL und gibt AUSSCHLIESSLICH den Hostnamen zurueck.
	 *
	 * Ueber den Anker-Trick statt ueber URL(), weil das auch in aelteren
	 * Browsern funktioniert. Wichtig ist, was diese Funktion NICHT
	 * zurueckgibt: alles andere.
	 */
	function hostOf(url) {
		try {
			var anchor = global.document.createElement('a');
			anchor.href = url;

			return (anchor.hostname || '').toLowerCase();
		} catch (error) {
			return '';
		}
	}

	/**
	 * Die Namen der gesetzten Cookies - ohne Werte.
	 *
	 * Der Wert wird hier abgeschnitten, nicht erst auf dem Server. Was den
	 * Browser nicht verlaesst, kann unterwegs auch nicht mitgelesen werden.
	 */
	function collectCookieNames() {
		var names = [];

		try {
			var raw = global.document.cookie || '';

			if (!raw) {
				return names;
			}

			var parts = raw.split(';');

			for (var i = 0; i < parts.length; i++) {
				var name = parts[i].split('=')[0];

				if (name) {
					name = name.replace(/^\s+|\s+$/g, '');
				}

				if (name && names.indexOf(name) === -1) {
					names.push(name);
				}
			}
		} catch (error) {
			return [];
		}

		return names;
	}

	/**
	 * Host und Ablauf je Cookie - soweit der Browser sie hergibt.
	 *
	 * document.cookie LIEFERT DIESE ANGABEN NICHT. Es gibt nur "name=wert"
	 * zurueck, ohne Domain und ohne Ablaufdatum. Wer sie braucht, braucht die
	 * Cookie Store API - und die gibt es heute in Chromium-Browsern, nicht in
	 * Firefox und nicht in Safari.
	 *
	 * Fehlt sie, bleibt es bei den Namen. Der Sammler meldet dann weniger,
	 * aber nichts Falsches - und der Administrator sieht in der
	 * Einrichtungshilfe, dass die Spalte leer ist.
	 *
	 * Der Wert wird auch hier nicht angefasst. Er verlaesst den Browser nicht.
	 */
	function collectCookieMeta(names, done) {
		var store = global.cookieStore;

		if (!store || typeof store.getAll !== 'function') {
			done({});
			return;
		}

		try {
			store.getAll().then(function (alle) {
				var meta = {};

				for (var i = 0; i < alle.length; i++) {
					var eintrag = alle[i];

					if (!eintrag || !eintrag.name || names.indexOf(eintrag.name) === -1) {
						continue;
					}

					meta[eintrag.name] = {
						host: eintrag.domain || '',
						// expires kommt in Millisekunden; der Katalog rechnet
						// in Sekunden. Fehlt es, ist es ein Sitzungscookie.
						expires: eintrag.expires ? Math.floor(eintrag.expires / 1000) : 0
					};
				}

				done(meta);
			}, function () {
				done({});
			});
		} catch (error) {
			done({});
		}
	}

	function send() {
		var hosts = collectHosts();
		var cookies = collectCookieNames();

		if (!hosts.length && !cookies.length) {
			return;
		}

		collectCookieMeta(cookies, function (meta) {
			sendeMit(hosts, cookies, meta);
		});
	}

	function sendeMit(hosts, cookies, meta) {

		var body = 'action=dt_consent_collect'
			+ '&nonce=' + encodeURIComponent(config.nonce)
			+ '&finding[page]=' + encodeURIComponent(config.page || '/');

		var i;

		for (i = 0; i < hosts.length; i++) {
			body += '&finding[hosts][]=' + encodeURIComponent(hosts[i]);
		}

		for (i = 0; i < cookies.length; i++) {
			body += '&finding[cookies][]=' + encodeURIComponent(cookies[i]);
		}

		// Host und Ablauf, benannt je Cookie. Der Server nimmt nur an, was
		// die Namenspruefung schon bestanden hat - siehe
		// dt_consent_sanitize_cookie_meta().
		for (var name in meta) {
			if (!Object.prototype.hasOwnProperty.call(meta, name)) {
				continue;
			}

			body += '&finding[cookie_meta][' + encodeURIComponent(name) + '][host]='
				+ encodeURIComponent(meta[name].host);
			body += '&finding[cookie_meta][' + encodeURIComponent(name) + '][expires]='
				+ encodeURIComponent(meta[name].expires);
		}

		try {
			var request = new global.XMLHttpRequest();
			request.open('POST', config.endpoint, true);
			request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			request.send(body);
		} catch (error) {
			// Ein fehlgeschlagener Fund ist kein Grund, dem Administrator eine
			// Fehlermeldung auf die Seite zu setzen. Er merkt es daran, dass
			// in der Einrichtungshilfe nichts steht.
		}
	}

	/*
	 * Zweimal senden: einmal kurz nach dem Laden, einmal spaeter. Der zweite
	 * Durchgang ist der wichtigere - Tag-Manager und Zahlungsdienste melden
	 * sich oft erst Sekunden nach dem Seitenaufbau, und genau die sucht der
	 * Sammler.
	 */
	function start() {
		global.setTimeout(send, 1500);
		global.setTimeout(send, 6000);
	}

	if (global.document.readyState === 'complete') {
		start();
	} else {
		global.addEventListener('load', start);
	}
}(window));
