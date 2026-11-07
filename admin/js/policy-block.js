/**
 * Der Block "Cookie-Erklaerung" im Blockeditor (FAB-010, AK-120).
 *
 * Der Block ist SERVERSEITIG gerendert - im Editor steht deshalb nur ein
 * Platzhalter, nicht die fertige Liste. Das ist Absicht: Eine im Beitrag
 * eingefrorene Kopie wuerde beim naechsten Dienst auseinanderlaufen mit dem,
 * was das Banner zeigt.
 *
 * Bewusst ohne JSX und ohne Uebersetzungsschritt: Diese Datei wird so
 * ausgeliefert, wie sie hier steht. Ein Bauschritt fuer eine Handvoll Zeilen
 * waere eine zusaetzliche Abhaengigkeit im Auslieferungspaket.
 */
( function ( blocks, element, i18n ) {
	'use strict';

	if ( ! blocks || ! element ) {
		return;
	}

	var el = element.createElement;
	var __ = i18n && i18n.__ ? i18n.__ : function ( text ) { return text; };

	blocks.registerBlockType( 'dt-consent/cookie-policy', {
		title: __( 'Cookie declaration', 'dt-pm-consent' ),
		description: __(
			'Lists the registered services with provider, purpose, storage period, third country and cookie names - from the same source as the banner.',
			'dt-pm-consent'
		),
		icon: 'shield-alt',
		category: 'widgets',
		supports: {
			html: false,
			multiple: false
		},

		edit: function () {
			return el(
				'div',
				{ className: 'dtc-policy-block-placeholder' },
				el(
					'p',
					null,
					el(
						'strong',
						null,
						__( 'Cookie declaration', 'dt-pm-consent' )
					)
				),
				el(
					'p',
					null,
					__(
						'On the published page this block lists every service you have entered, with provider, purpose, storage period, third country and cookie names. The list is read from your settings each time, so it stays in step with the banner - nothing is copied into this post.',
						'dt-pm-consent'
					)
				)
			);
		},

		// Serverseitig gerendert: Es wird nichts in den Beitrag gespeichert.
		save: function () {
			return null;
		}
	} );
} )( window.wp && window.wp.blocks, window.wp && window.wp.element, window.wp && window.wp.i18n );
