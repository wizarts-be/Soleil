<?php
/**
 * Oude adressen (301): public/_redirects van de statische preview en de vorige WordPress-site.
 */

defined( 'ABSPATH' ) || exit;

function soleil_redirects() {
	return array(
		'/verwennen/'                       => '/behandelingen/#ontspanning',
		'/behandelingen/gelaatsverzorging/' => '/behandelingen/skin-relax/',
		'/behandelingen/environ-df/'        => '/behandelingen/skin-expert/',
		'/behandelingen/peelings/'          => '/behandelingen/skin-expert/#peel',
		'/behandelingen/microneedling/'     => '/behandelingen/skin-expert/#needling',
		'/behandelingen/neo-lift/'          => '/behandelingen/skin-expert/#neo-lift',

		// Vorige WordPress-site (Hostinger, tot december 2026). Lijst: wordpress/docs/oude-site/urls.txt.
		'/skin/'                            => '/behandelingen/',
		'/feel-good/'                       => '/behandelingen/#ontspanning',
		'/events-workshops/'                => '/nieuw/',
		'/https-booking-optios-net-18875/'  => 'https://booking.optios.net/18875',
		'/events/laserontharing/'           => '/behandelingen/laser/',
		'/events/nieuw-huidanalyse-met-light-skin/' => '/behandelingen/huidanalyse/',
		'/events/nieuw-huidanalyse-toestel/'        => '/behandelingen/huidanalyse/',
		'/events/nieuw-neo-lift-anti-aging-en-volume-boost/' => '/behandelingen/skin-expert/#neo-lift',
		'/events/waarom-peelen-na-de-zomer-zo-belangrijk-is/' => '/behandelingen/skin-expert/#peel',
		'/events/nieuwe-openingsuren/'      => '/contact/',
	);
}

/**
 * Hele mappen van de vorige site: alles eronder gaat naar één nieuwe pagina.
 * De beauty tips zelf staan als back-up in wordpress/docs/oude-site/beauty-tips/.
 */
function soleil_redirect_prefixes() {
	return array(
		'/beauty-tip/' => '/seizoenstips/',
		'/events/'     => '/nieuw/',
	);
}

// De oude reservatiepagina verwijst naar de online agenda van Optios.
add_filter( 'allowed_redirect_hosts', function ( $hosts ) {
	$hosts[] = 'booking.optios.net';
	return $hosts;
} );

// Vóór WordPress een 404 of een "bedoelde je…"-redirect kiest.
add_action( 'template_redirect', function () {
	$path = '/' . ltrim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = trailingslashit( $path );
	$map  = soleil_redirects();
	if ( isset( $map[ $path ] ) ) {
		$doel = $map[ $path ];
		wp_safe_redirect( str_starts_with( $doel, 'https://' ) ? $doel : home_url( $doel ), 301 );
		exit;
	}
	foreach ( soleil_redirect_prefixes() as $prefix => $doel ) {
		if ( str_starts_with( $path, $prefix ) ) {
			wp_safe_redirect( home_url( $doel ), 301 );
			exit;
		}
	}
	// /v2/* → /*: de vorige preview stond onder /v2/.
	if ( str_starts_with( $path, '/v2/' ) ) {
		wp_safe_redirect( home_url( substr( $path, 3 ) ), 301 );
		exit;
	}
}, 1 );
