<?php
/**
 * ERZEUGT VON tools/baue-dienste-texte.php - NICHT VON HAND AENDERN.
 *
 * Diese Datei wird nie eingebunden und nie ausgefuehrt. Sie existiert allein,
 * damit "wp i18n make-pot" die Texte aus data/dienste.json findet: make-pot
 * liest Literale in __()-Aufrufen, und aus einer JSON gelesene Werte sind
 * keine Literale.
 *
 * Wer hier etwas aendert, aendert nichts. Die Quelle ist data/dienste.json;
 * danach "bash docker/baue-kataloge.sh" aufrufen. Wache 5
 * (tools/pruefe-dienste-texte.php) wird rot, wenn beide auseinanderlaufen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return void
 */
function dt_consent_service_catalogue_strings() {
	// google-analytics-4 / purpose
	__( 'Measures and evaluates visitor behaviour in order to analyse how the website is used.', 'dt-pm-consent' );
	// google-analytics-4 / duration
	__( '_ga: 2 years. _gid: 24 hours. Google lists both under Google Analytics without saying which version sets them. For _ga_<property ID> its list names 2 years, but only for Analytics 360.', 'dt-pm-consent' );
	// google-analytics-4 / provider
	__( 'Google Ireland Limited, Dublin, Ireland', 'dt-pm-consent' );
	// google-analytics-4 / note
	__( 'The cookie _ga_<property ID> carries the ID of your property in its name and must therefore be added by hand.', 'dt-pm-consent' );
	// google-tag-manager / purpose
	__( 'Loads and manages further scripts.', 'dt-pm-consent' );
	// google-tag-manager / data_transfer
	__( 'Which data is processed in doing so depends solely on which services are set up in the container.', 'dt-pm-consent' );
	// google-tag-manager / duration
	__( 'The container itself sets no cookie.', 'dt-pm-consent' );
	// google-tag-manager / note
	__( 'The category is left open because it cannot be determined here: the container measures nothing itself but loads other services. Add the loaded services individually - then the plugin also holds back what the container starts, not just the container.', 'dt-pm-consent' );
	// google-fonts-extern / name
	__( 'Google Fonts (loaded externally)', 'dt-pm-consent' );
	// google-fonts-extern / purpose
	__( 'Loads fonts from Google servers.', 'dt-pm-consent' );
	// google-fonts-extern / data_transfer
	__( 'In doing so the visitor\'s IP address is transmitted to Google.', 'dt-pm-consent' );
	// google-fonts-extern / note
	__( 'Anyone who serves the fonts locally instead needs no consent for them. That is usually the better way.', 'dt-pm-consent' );
	// google-fonts-extern / bringt_mit.was
	__( 'the font files themselves', 'dt-pm-consent' );
	// woocommerce-warenkorb / name
	__( 'WooCommerce - cart and session', 'dt-pm-consent' );
	// woocommerce-warenkorb / purpose
	__( 'Remembers the contents of the cart and assigns the session to the right customer. Without these cookies the ordering process does not work.', 'dt-pm-consent' );
	// woocommerce-warenkorb / duration
	__( 'woocommerce_cart_hash and woocommerce_items_in_cart: session. wp_woocommerce_session_: 2 days.', 'dt-pm-consent' );
	// woocommerce-warenkorb / provider
	__( 'Operator of this website', 'dt-pm-consent' );
	// woocommerce-warenkorb / note
	__( 'Strictly necessary for the ordering process and therefore not deselectable. The service belongs in the list all the same - the banner has to state what is being set.', 'dt-pm-consent' );
	// woocommerce-auftragszuordnung / name
	__( 'WooCommerce - order attribution (Sourcebuster)', 'dt-pm-consent' );
	// woocommerce-auftragszuordnung / purpose
	__( 'Records which source a visitor arrived through and assigns the later order to that source.', 'dt-pm-consent' );
	// woocommerce-auftragszuordnung / note
	__( 'This service is missing from many ready-made cookie lists because WooCommerce introduced it later. It is the most common blind spot in WooCommerce shops.', 'dt-pm-consent' );
	// youtube / purpose
	__( 'Playback of embedded videos.', 'dt-pm-consent' );
	// youtube / data_transfer
	__( 'Data is transmitted to Google as soon as the player loads.', 'dt-pm-consent' );
	// youtube / duration
	__( 'VISITOR_INFO1_LIVE and __Secure-YNID: 6 months. __Secure-YENID: 13 months. PREF: 8 months from last use. YSC: session.', 'dt-pm-consent' );
	// youtube / note
	__( 'Embedding via youtube-nocookie.com requires consent as well - the player is loaded from a Google server, and the IP address is transmitted in the process.', 'dt-pm-consent' );
	// google-ads / purpose
	__( 'Delivery and measurement of advertising, including on other websites, and attribution of orders to ads.', 'dt-pm-consent' );
	// google-ads / duration
	__( 'IDE: 13 months in the EEA and the United Kingdom, 24 months elsewhere. RUL: 12 months. DSID: 2 weeks. test_cookie: 15 minutes.', 'dt-pm-consent' );
	// google-recaptcha / purpose
	__( 'Distinguishes human visitors from automated access, typically on forms and at the checkout.', 'dt-pm-consent' );
	// google-recaptcha / duration
	__( 'Google states no storage period for _GRECAPTCHA (checked on 2026-08-26).', 'dt-pm-consent' );
	// google-recaptcha / note
	__( 'Google describes _GRECAPTCHA as necessary for risk analysis. Whether its use is therefore permitted without consent is disputed; the transmission to Google takes place in any case. The category is left open - no plugin may take that decision off your hands.', 'dt-pm-consent' );
	// matomo-selbst-betrieben / name
	__( 'Matomo (self-hosted)', 'dt-pm-consent' );
	// matomo-selbst-betrieben / purpose
	__( 'Measures and evaluates how the website is used.', 'dt-pm-consent' );
	// matomo-selbst-betrieben / duration
	__( '_pk_id: 13 months. _pk_ref: 6 months. _pk_ses and _pk_cvar: 30 minutes. _pk_testcookie: expires immediately.', 'dt-pm-consent' );
	// matomo-selbst-betrieben / note
	__( 'These details apply to a self-hosted installation. Anyone using Matomo Cloud has a provider and, depending on the location, a transfer - then provider and third country have to be added by hand.', 'dt-pm-consent' );
	// cloudflare / purpose
	__( 'Protection against automated access and load balancing. Set by the upstream service, not by the website itself.', 'dt-pm-consent' );
	// cloudflare / duration
	__( '__cf_bm: 30 minutes without activity. __cflb: session, at most 24 hours. cf_ob_info and cf_use_ob: 30 seconds. For the remaining ones Cloudflare states no period.', 'dt-pm-consent' );
	// cloudflare / note
	__( 'The category is left open. Security cookies are widely regarded as strictly necessary - whether that applies here depends on what you use Cloudflare for. This plugin does not make that classification for you.', 'dt-pm-consent' );
	// meta-pixel / purpose
	__( 'Measures which visitors buy something after seeing an ad on Facebook or Instagram, and builds audiences for further advertising.', 'dt-pm-consent' );
	// meta-pixel / data_transfer
	__( 'The attribution happens at Meta, not on this website.', 'dt-pm-consent' );
	// meta-pixel / duration
	__( '_fbc: Meta states 90 days. _fbp: Meta states no storage period, neither in the developer documentation nor in its cookie policy (both checked on 2026-08-27). You can read the actual expiry off your own website: the developer tools of every browser list the cookies of a page with their expiry date.', 'dt-pm-consent' );
	// meta-pixel / provider
	__( 'Meta Platforms Ireland Limited, Block J, Serpentine Avenue, Dublin 4, Ireland', 'dt-pm-consent' );
	// meta-pixel / note
	__( 'The pixel sets _fbp and _fbc on YOUR domain - they therefore appear in the cookie list of your own shop. Meta also sets cookies on facebook.com (among them fr); those are not listed here because Meta publishes no reliable list of them with names and periods. If you load the pixel through Google Tag Manager, this plugin only holds it back if you keep it here as a service of its own - blocking the container alone is not always enough.', 'dt-pm-consent' );
	// google-maps / purpose
	__( 'Displays a map.', 'dt-pm-consent' );
	// google-maps / data_transfer
	__( 'The visitor\'s IP address is transmitted to Google as soon as the map loads.', 'dt-pm-consent' );
	// google-maps / duration
	__( 'On your own domain the map sets no cookie. When its servers are called, Google sets cookies on its own domains; for NID Google states 6 months from last use. Google does not publish a map-specific list (checked on 2026-08-27).', 'dt-pm-consent' );
	// google-maps / note
	__( 'The usual embedding goes through www.google.com/maps/embed. This plugin distinguishes embedded content by server only - and reCAPTCHA also lives on google.com. Blocking by server alone would therefore break forms and is deliberately not entered here. A workable way: load the map only after consent and show a preview image with a link until then.', 'dt-pm-consent' );
	// vimeo / data_transfer
	__( 'Data is transmitted to Vimeo as soon as the player loads.', 'dt-pm-consent' );
	// vimeo / duration
	__( 'vuid: 2 years. player: 1 year. flags: 1 year. player_clearance: 7 days.', 'dt-pm-consent' );
	// vimeo / note
	__( 'Vimeo sets these cookies on its own domain, not on yours - they therefore do not appear in the cookie list of your own shop. They require consent all the same: what matters is the storing of and access to information on the visitor\'s device, not the domain the cookie belongs to. Vimeo also names cookies that only occur in special cases (password protection, webinar registration, registration form) as well as Cloudflare cookies; see the Cloudflare entry for those. Note: "player" and "flags" are very generic names. If the setup assistant finds a cookie of that name on your own domain, it will suggest Vimeo - and that may be wrong. Confirm the suggestion only if you actually use Vimeo.', 'dt-pm-consent' );
	// trusted-shops / name
	__( 'Trusted Shops (Trustbadge and widgets)', 'dt-pm-consent' );
	// trusted-shops / purpose
	__( 'Displays trust marks and reviews.', 'dt-pm-consent' );
	// trusted-shops / data_transfer
	__( 'The component is loaded from Trusted Shops servers.', 'dt-pm-consent' );
	// trusted-shops / duration
	__( 'Trusted Shops states that embedding widgets sets no cookies as a rule; the exceptions are Trustbadge AI+ and the #trstd login. For TRSTD_ID_TOKEN_METADATA Trusted Shops states 400 days from a successful login. For the remaining cookies Trusted Shops states no storage period (checked on 2026-08-27).', 'dt-pm-consent' );
	// trusted-shops / provider
	__( 'Trusted Shops SE, Cologne, Germany', 'dt-pm-consent' );
	// trusted-shops / note
	__( 'The provider is based in Germany, so no third country is entered. Check this again if you use Trustbadge AI+ - further processors may be added there. The source writes the metadata cookie as "TRSTD_ID_TOKEN + _METADATA"; the name entered here, TRSTD_ID_TOKEN_METADATA, is the obvious reading and should be verified against your own installation.', 'dt-pm-consent' );
	// polylang / name
	__( 'Polylang (language selection)', 'dt-pm-consent' );
	// polylang / purpose
	__( 'Remembers the language chosen by the visitor so that the website appears in that language on the next visit.', 'dt-pm-consent' );
	// polylang / duration
	__( 'pll_language: 1 year by default. The filter pll_cookie_expiration can change it - check whether that has happened in your installation.', 'dt-pm-consent' );
	// polylang / provider
	__( 'WP SYNTEX, S.A.R.L., 8 rue Joseph Cugnot, 38307 Bourgoin-Jallieu, France', 'dt-pm-consent' );
	// polylang / note
	__( 'A cookie that only records the language chosen by the visitor is widely regarded as strictly necessary. If the name is changed through the constant PLL_COOKIE, this plugin no longer recognises the cookie - enter the changed name by hand in that case.', 'dt-pm-consent' );
	// wpml / name
	__( 'WPML and WooCommerce Multilingual (language and currency)', 'dt-pm-consent' );
	// wpml / purpose
	__( 'Remembers the chosen language and - in the shop - the chosen currency, so that both survive a page change.', 'dt-pm-consent' );
	// wpml / duration
	__( 'WPML lists its cookies with names and purposes but states no storage period for any of them (checked on 2026-08-27). The actual period can be read off your own installation in the browser.', 'dt-pm-consent' );
	// wpml / provider
	__( 'OnTheGoSystems Limited, 22/F 3 Lockhart Road, Wanchai, Hong Kong, China', 'dt-pm-consent' );
	// wpml / note
	__( 'Language and currency selection are widely regarded as strictly necessary. Automatic language redirection by browser language is a different matter: there the visitor\'s choice is not stored, an assignment is made instead - examine that case separately if you have the redirection switched on. wp-wpml_current_admin_language_ carries a checksum in its name and is therefore entered as a prefix.', 'dt-pm-consent' );
	// paypal / purpose
	__( 'Handles the payment.', 'dt-pm-consent' );
	// paypal / data_transfer
	__( 'The button and the payment form are loaded from PayPal servers on every page that shows them.', 'dt-pm-consent' );
	// paypal / provider
	__( 'PayPal (Europe) S.à r.l. et Cie, S.C.A., 22-24 Boulevard Royal, L-2449 Luxembourg', 'dt-pm-consent' );
	// paypal / note
	__( 'The category is left open. Whether the script is strictly necessary depends on where it loads - in the checkout of a customer who has chosen PayPal it serves the requested service, on every page of the shop it does not. PayPal names cookie categories but no cookie names and no storage periods, so this entry names none either, instead of an invented number.', 'dt-pm-consent' );
	// paypal / bringt_mit.was
	__( 'images and the insights script', 'dt-pm-consent' );
	// paypal / bringt_mit.was
	__( 'the card fields of the advanced card checkout', 'dt-pm-consent' );
	// klarna / purpose
	__( 'Handles the payment and shows the payment options.', 'dt-pm-consent' );
	// klarna / data_transfer
	__( 'The script is loaded from Klarna servers.', 'dt-pm-consent' );
	// klarna / provider
	__( 'Klarna Bank AB (publ), Sveavägen 46, 111 34 Stockholm, Sweden', 'dt-pm-consent' );
	// klarna / note
	__( 'The category is left open because it depends on where the script loads: in the checkout of a customer who has chosen it, it serves the requested service, on every page of the shop it does not. The cookie list Klarna publishes describes klarna.com itself and not the checkout in a merchant shop, so this entry names no cookies and no storage periods.', 'dt-pm-consent' );
	// apple-pay / purpose
	__( 'Shows the Apple Pay button and handles the payment with it.', 'dt-pm-consent' );
	// apple-pay / data_transfer
	__( 'The script is loaded from an Apple server.', 'dt-pm-consent' );
	// apple-pay / provider
	__( 'Apple Distribution International Limited, Ireland', 'dt-pm-consent' );
	// apple-pay / note
	__( 'Apple Pay has no plugin of its own - it is a button inside the checkouts of other providers, among them PayPal and Mollie. The category is left open because it depends on where the button loads: in a checkout the customer has chosen, it serves the requested service, on every page of the shop it does not. Apple names no cookies and no storage periods for Apple Pay.', 'dt-pm-consent' );
	// google-pay / purpose
	__( 'Shows the Google Pay button and handles the payment with it.', 'dt-pm-consent' );
	// google-pay / data_transfer
	__( 'The script is loaded from a Google server.', 'dt-pm-consent' );
	// google-pay / provider
	__( 'Google Ireland Limited', 'dt-pm-consent' );
	// google-pay / note
	__( 'Google Pay has no plugin of its own - it is a button inside the checkouts of other providers. The category is left open because it depends on where the button loads: in a checkout the customer has chosen, it serves the requested service, on every page of the shop it does not. Google publishes no list of cookies for it.', 'dt-pm-consent' );
	// mollie / purpose
	__( 'Handles the payment and renders the card fields.', 'dt-pm-consent' );
	// mollie / data_transfer
	__( 'The script is loaded from a Mollie server.', 'dt-pm-consent' );
	// mollie / provider
	__( 'Mollie B.V., Keizersgracht 126, 1015 CW Amsterdam, Netherlands', 'dt-pm-consent' );
	// mollie / note
	__( 'The category is left open because it depends on where the script loads: in the checkout of a customer who has chosen it, it serves the requested service, on every page of the shop it does not. The privacy statement of Mollie names no legal entity, no cookie names and no storage periods; only the company details of the imprint are documented.', 'dt-pm-consent' );
	// stripe / data_transfer
	__( 'The script is loaded from a Stripe server on every page that shows a payment form.', 'dt-pm-consent' );
	// stripe / provider
	__( 'Stripe Payments Europe, Limited, Ireland', 'dt-pm-consent' );
	// stripe / note
	__( 'The category is left open because it depends on where the script loads: in the checkout of a customer who has chosen it, it serves the requested service, on every page of the shop it does not. For cookie names and storage periods Stripe refers to its own dashboard instead of naming them, so this entry names none. The transfer to third countries is the one statement Stripe does document.', 'dt-pm-consent' );
	// amazon-pay / purpose
	__( 'Handles the payment and shows the Amazon Pay button.', 'dt-pm-consent' );
	// amazon-pay / data_transfer
	__( 'The script is loaded from an Amazon server.', 'dt-pm-consent' );
	// amazon-pay / provider
	__( 'Amazon Payments Europe, S.C.A., 38 avenue J.F. Kennedy, L-1855 Luxembourg', 'dt-pm-consent' );
	// amazon-pay / note
	__( 'The category is left open because it depends on where the script loads: in the checkout of a customer who has chosen it, it serves the requested service, on every page of the shop it does not. Amazon states that it uses cookies for Amazon Pay but names neither the cookies nor their storage periods.', 'dt-pm-consent' );
	// dt-consent / purpose
	__( 'Stores the visitor\'s consent decision, so that only the services consented to are loaded and the banner does not appear again on every page.', 'dt-pm-consent' );
	// dt-consent / duration
	__( '365 days by default. The period can be changed in the plugin settings.', 'dt-pm-consent' );
	// dt-consent / provider
	__( 'DT PM GmbH, Forckenbeckstr. 10, 48431 Rheine, Germany', 'dt-pm-consent' );
}
