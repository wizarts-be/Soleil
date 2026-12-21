<?php
/**
 * Beveiliging en opkuis voor de live site, volgens /wz-checklist (SEC-*, SEC-WP-*).
 */

defined( 'ABSPATH' ) || exit;

// SEC-WP-02: gebruikersnamen niet publiek via de REST API. Ingelogde gebruikers (de editor) houden toegang.
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( str_starts_with( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
	}
	return $endpoints;
} );

// Ook niet via oEmbed, de sitemap of auteurspagina's (/?author=2).
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_url'], $data['author_name'] );
	return $data;
} );
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

// De site heeft geen eigen archiefpagina's per categorie, tag of datum: niet in de sitemap, wel naar de tips.
add_filter( 'wp_sitemaps_taxonomies', fn( $taxonomies ) => array_diff_key( $taxonomies, array( 'category' => 1, 'post_tag' => 1 ) ) );
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		remove_action( 'template_redirect', 'redirect_canonical' );
		return;
	}
	if ( is_category() || is_tag() || is_date() ) {
		wp_safe_redirect( soleil_tips_url(), 301 );
		exit;
	}
}, 0 );

// SEC-WP-01: geen versienummer van WordPress in de pagina of de feed.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// SEC-03 tot SEC-08: veiligheidsheaders op de pagina's.
add_filter( 'wp_headers', function ( $headers ) {
	$headers['X-Content-Type-Options']  = 'nosniff';
	$headers['X-Frame-Options']         = 'SAMEORIGIN';
	$headers['Content-Security-Policy'] = "frame-ancestors 'self'";
	$headers['Referrer-Policy']         = 'strict-origin-when-cross-origin';
	$headers['Permissions-Policy']      = 'camera=(), microphone=(), geolocation=()';
	if ( is_ssl() ) {
		$headers['Strict-Transport-Security'] = 'max-age=15768000'; // 6 maanden, zonder subdomeinen
	}
	return $headers;
} );
