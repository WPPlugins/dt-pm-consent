/**
 * Live-Vorschau des Banners (0.35.0).
 *
 * "LIVE" HEISST BEI AENDERUNG, NICHT BEI JEDEM ZEICHEN. Gehorcht wird auf
 * `change`, und das feuert bei einem Textfeld erst beim Verlassen - nicht auf
 * `input`, das bei jedem Tastendruck kaeme. Ein Umlauf je Taste waere Laerm
 * fuer einen Zweck, dem das Verlassen genuegt.
 *
 * DIESES SKRIPT BAUT KEIN BANNER. Es schickt die Felder an den Server und
 * setzt ein, was der Renderer des Frontends dazu liefert
 * (dt_consent_gib_banner_aus). Eine Vorschau, die im Browser nachgebaut
 * wird, sieht irgendwann anders aus als das Ergebnis.
 *
 * UND ES SPEICHERT NICHTS. Der Endpunkt tut es auch nicht - siehe den Kopf von
 * admin/vorschau.php.
 */
(function () {
	'use strict';

	/**
	 * Gehoert dieses Feld zu den Bannertexten?
	 *
	 * @param {Element|null} feld
	 * @return {boolean}
	 */
	function istTextfeld(feld) {
		return !!(feld && typeof feld.name === 'string' && feld.name.indexOf('texts[') === 0);
	}

	/**
	 * Das Formular mit den Bannertexten - auf beiden Seiten genau eines.
	 *
	 * @param {Document} doc
	 * @return {HTMLFormElement|null}
	 */
	function findeFormular(doc) {
		var formulare = doc.querySelectorAll('form');

		for (var i = 0; i < formulare.length; i++) {
			if (textfelder(formulare[i]).length) {
				return formulare[i];
			}
		}

		return null;
	}

	/**
	 * Die Textfelder eines Formulars.
	 *
	 * UEBER form.elements UND NICHT UEBER EINEN SELEKTOR. Der naheliegende
	 * '[name^="texts["]' traegt eine eckige Klammer im Wert. Browser lesen
	 * das richtig; die Selektor-Maschine von jsdom liefert dafuer null -
	 * gemessen am 13.09.2026, der erste Testlauf fand weder Formular noch
	 * Felder. Ein Skript, das an der Schreibweise eines Selektors haengt,
	 * bricht in der naechsten Umgebung, die sie anders liest.
	 *
	 * @param {HTMLFormElement} formular
	 * @return {Array<HTMLInputElement|HTMLTextAreaElement>}
	 */
	function textfelder(formular) {
		var gefunden = [];
		var alle = formular.elements || [];

		for (var i = 0; i < alle.length; i++) {
			if (istTextfeld(alle[i])) {
				gefunden.push(alle[i]);
			}
		}

		return gefunden;
	}

	/**
	 * Die Anfrage: nur die Textfelder, dazu Aktion und Nonce.
	 *
	 * Nur die Textfelder und nicht das ganze Formular: Der Endpunkt liest
	 * ohnehin nichts anderes, und was nicht gebraucht wird, geht nicht mit.
	 *
	 * @param {HTMLFormElement} formular
	 * @param {string} nonce
	 * @return {FormData}
	 */
	function baueAnfrage(formular, nonce) {
		var daten = new FormData();

		daten.append('action', 'dt_consent_vorschau');
		daten.append('nonce', nonce);

		var felder = textfelder(formular);

		for (var i = 0; i < felder.length; i++) {
			daten.append(felder[i].name, felder[i].value);
		}

		return daten;
	}

	/**
	 * Verdrahtet eine Vorschau.
	 *
	 * @param {Document} doc
	 * @param {Function} holen fetch oder ein Ersatz im Test.
	 * @return {Function|null} Die Aktualisierung, fuer die Tests; null ohne Vorschau.
	 */
	function starte(doc, holen) {
		var figur = doc.querySelector('[data-dtc-vorschau]');
		var formular = findeFormular(doc);

		if (!figur || !formular) {
			return null;
		}

		var bild = figur.querySelector('.dtc-vorschau__bild');
		var fehler = figur.querySelector('.dtc-vorschau__fehler');
		var endpunkt = figur.getAttribute('data-dtc-endpunkt');
		var nonce = figur.getAttribute('data-dtc-nonce') || '';

		/*
		 * NUR DIE JUENGSTE ANTWORT ZAEHLT. Wer zwei Felder schnell
		 * hintereinander verlaesst, loest zwei Anfragen aus, und die zweite
		 * kann vor der ersten zurueckkommen. Ohne Zaehler stuende danach der
		 * AELTERE Text in der Vorschau - eine Abbildung von etwas, das nicht
		 * mehr im Formular steht.
		 */
		var laufend = 0;

		function aktualisiere() {
			var diese = ++laufend;

			return holen(endpunkt, {
				method: 'POST',
				credentials: 'same-origin',
				body: baueAnfrage(formular, nonce)
			})
				.then(function (antwort) {
					return antwort.json();
				})
				.then(function (json) {
					if (diese !== laufend) {
						return;
					}

					if (!json || !json.success || !json.data || typeof json.data.markup !== 'string') {
						throw new Error('keine Vorschau');
					}

					bild.innerHTML = json.data.markup;

					if (fehler) {
						fehler.hidden = true;
					}
				})
				.catch(function () {
					if (diese !== laufend) {
						return;
					}

					// Die alte Abbildung bleibt stehen, und es steht da, dass sie
					// alt ist. Eine stumm veraltete Vorschau waere das Schlimmste.
					if (fehler) {
						fehler.hidden = false;
					}
				});
		}

		formular.addEventListener('change', function (ereignis) {
			if (istTextfeld(ereignis.target)) {
				aktualisiere();
			}
		});

		return aktualisiere;
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { starte: starte, istTextfeld: istTextfeld, baueAnfrage: baueAnfrage };
	}

	if (typeof document !== 'undefined' && typeof window !== 'undefined' && typeof window.fetch === 'function') {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function () {
				starte(document, window.fetch.bind(window));
			});
		} else {
			starte(document, window.fetch.bind(window));
		}
	}
})();
