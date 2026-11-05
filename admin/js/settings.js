/**
 * DT Consent - Admin-Oberfläche.
 *
 * Zwei Aufgaben: Dienst-Zeilen hinzufügen und entfernen. Mehr nicht - die
 * Seite ist ein normales HTML-Formular, das serverseitig verarbeitet wird.
 *
 * Ohne jQuery, obwohl es im wp-admin verfügbar wäre: Die Datei bleibt so
 * unabhängig davon, ob eine künftige WordPress-Version jQuery weiter
 * mitliefert.
 */
/**
 * Der Hinweis auf die geführte Einrichtung: Wegklicken wird gemerkt.
 *
 * WARUM DAS EINE EIGENE FUNKTION IST UND NICHT UNTEN MITLÄUFT
 *
 * Der Block darunter steigt in seiner dritten Zeile aus, wenn es auf der
 * Seite keine Dienste-Liste gibt - und auf der Übersicht, wo dieser Hinweis
 * steht, gibt es keine. Ein Zuhörer, den man dort einhängt, würde nie
 * aufgerufen.
 *
 * WAS "is-dismissible" ALLEIN TUT: Es lässt WordPress ein Kreuz anbringen und
 * den Kasten ausblenden - für diesen einen Seitenaufruf. Beim nächsten Öffnen
 * steht er wieder da. Deshalb hier die Meldung an den Server; erst sie macht
 * aus dem Wegklicken eine Entscheidung.
 *
 * OHNE JAVASCRIPT gibt es gar kein Kreuz (das bringt WordPress selbst per
 * Skript an), und der Hinweis bleibt einfach stehen. Das ist der richtige
 * Ausfall: sichtbar bleiben ist harmlos, stillschweigend verschwinden wäre es
 * nicht.
 */
(function () {
	'use strict';

	var hinweis = document.querySelector('.dtc-ablauf__hinweis');

	if (!hinweis || !hinweis.dataset.dtcNonce || typeof window.ajaxurl !== 'string') {
		return;
	}

	hinweis.addEventListener('click', function (event) {
		if (!event.target.classList.contains('notice-dismiss')) {
			return;
		}

		var daten = new FormData();

		daten.append('action', 'dt_consent_ablauf_hinweis_weg');
		daten.append('_wpnonce', hinweis.dataset.dtcNonce);

		// Ohne Auswertung der Antwort: Der Kasten ist zu diesem Zeitpunkt
		// bereits ausgeblendet, und ein Fehlschlag hätte nur zur Folge, dass
		// der Hinweis beim nächsten Aufruf wieder dasteht. Eine Fehlermeldung
		// dafür wäre lauter als die Sache.
		window.fetch(window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			body: daten
		});
	});
})();

(function () {
	'use strict';

	var container = document.getElementById('dtc-services');
	var addButton = document.getElementById('dtc-add-service');
	var template = document.getElementById('dtc-service-template');

	if (!container || !addButton || !template) {
		return;
	}

	/**
	 * Der nächste freie Index für eine neue Zeile.
	 *
	 * Bewusst NICHT die Anzahl der vorhandenen Zeilen: Wer eine Zeile aus der
	 * Mitte entfernt und dann eine neue anlegt, bekäme sonst einen bereits
	 * vergebenen Index - PHP würde beim Einlesen des Arrays einen der beiden
	 * Dienste stillschweigend überschreiben. Stattdessen wird der höchste
	 * vergebene Index gesucht und um eins erhöht.
	 */
	function nextIndex() {
		var inputs = container.querySelectorAll('input[name^="services["]');
		var highest = -1;

		for (var i = 0; i < inputs.length; i++) {
			var match = inputs[i].name.match(/^services\[(\d+)\]/);

			if (match) {
				highest = Math.max(highest, parseInt(match[1], 10));
			}
		}

		return highest + 1;
	}

	addButton.addEventListener('click', function () {
		var index = nextIndex();
		var markup = template.innerHTML.split('__INDEX__').join(String(index));
		var wrapper = document.createElement('div');

		wrapper.innerHTML = markup;

		var row = wrapper.firstElementChild;

		if (row) {
			container.appendChild(row);
			var firstField = row.querySelector('input[type="text"]');

			if (firstField) {
				firstField.focus();
			}
		}
	});

	container.addEventListener('click', function (event) {
		if (!event.target.classList.contains('dtc-remove-service')) {
			return;
		}

		var row = event.target.closest('.dtc-service-row');

		if (!row) {
			return;
		}

		// Kein confirm()-Dialog: Die Zeile ist erst nach dem Speichern des
		// Formulars wirklich weg, ein versehentliches Entfernen lässt sich
		// durch Verlassen der Seite ohne Speichern rückgängig machen.
		row.parentNode.removeChild(row);
	});
})();
