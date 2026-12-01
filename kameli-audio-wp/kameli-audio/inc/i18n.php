<?php
/**
 * Englanninkielinen versio: englanninkieliset sivut ovat /en/-sivun alla ja käyttävät
 * "English page" -sivupohjaa (englanninkielinen ylä- ja alatunniste). Tässä:
 * suomi–englanti-sivuparit, kielenvaihtolinkki, html lang, hreflang ja Yoastin kieli.
 *
 * @package kameli-audio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sivuparit: suomenkielisen sivun polku => englanninkielisen sivun polku.
 * Etusivu on tyhjä polku.
 */
function kameli_audio_translations() {
	return array(
		''                   => 'en',
		'palvelut'           => 'en/services',
		'palvelut/yritykset' => 'en/services/corporate-events',
		'palvelut/yksityiset' => 'en/services/private-events',
		'palvelut/artistit'  => 'en/services/artists',
		'palvelut/vuokraus'  => 'en/services/sound-system-rental',
		'ota-yhteytta'       => 'en/contact',
	);
}

/**
 * Nykyisen sivun polku ('' = etusivu), tai null muilla kuin sivuilla.
 */
function kameli_audio_current_path() {
	if ( is_front_page() ) {
		return '';
	}
	if ( is_page() ) {
		return get_page_uri( get_queried_object_id() );
	}
	return null;
}

/**
 * Onko nykyinen sivu englanninkielinen?
 */
function kameli_audio_is_en() {
	$path = kameli_audio_current_path();
	return null !== $path && ( 'en' === $path || 0 === strpos( $path, 'en/' ) );
}

/**
 * Polun osoite, jos sivu on julkaistu; muuten null. Tyhjä polku = etusivu.
 *
 * @param string $path Sivun polku.
 */
function kameli_audio_url_for_path( $path ) {
	if ( '' === $path ) {
		return home_url( '/' );
	}
	$page = get_page_by_path( $path );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : null;
}

/**
 * Nykyisen sivun vastinsivun osoite toisella kielellä (tai toisen kielen etusivu).
 */
function kameli_audio_counterpart_url() {
	$path  = kameli_audio_current_path();
	$pairs = kameli_audio_translations();
	if ( kameli_audio_is_en() ) {
		$fi = array_search( $path, $pairs, true );
		$url = false !== $fi ? kameli_audio_url_for_path( $fi ) : null;
		return $url ? $url : home_url( '/' );
	}
	$url = ( null !== $path && isset( $pairs[ $path ] ) ) ? kameli_audio_url_for_path( $pairs[ $path ] ) : null;
	if ( ! $url ) {
		$url = kameli_audio_url_for_path( 'en' );
	}
	return $url ? $url : home_url( '/en/' );
}

/**
 * Kielenvaihtolinkki ylätunnisteissa: kappale, jonka luokka on "kameli-header__kieli".
 * Linkki osoittaa saman sivun toiseen kieliversioon.
 *
 * @param string $content Lohkon HTML.
 * @param array  $block   Lohko.
 */
function kameli_audio_language_switch_block( $content, $block ) {
	if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'kameli-header__kieli' ) ) {
		return $content;
	}
	return preg_replace( '/href="[^"]*"/', 'href="' . esc_url( kameli_audio_counterpart_url() ) . '"', $content, 1 );
}
add_filter( 'render_block_core/paragraph', 'kameli_audio_language_switch_block', 10, 2 );

/**
 * html lang="en-GB" englanninkielisillä sivuilla.
 *
 * @param string $output Attribuutit.
 */
function kameli_audio_language_attributes( $output ) {
	if ( ! is_admin() && kameli_audio_is_en() ) {
		$output = preg_replace( '/lang="[^"]*"/', 'lang="en-GB"', $output );
	}
	return $output;
}
add_filter( 'language_attributes', 'kameli_audio_language_attributes' );

/**
 * Yoastin og:locale englanninkielisillä sivuilla.
 *
 * @param string $locale Kieli.
 */
function kameli_audio_yoast_locale( $locale ) {
	return kameli_audio_is_en() ? 'en_GB' : $locale;
}
add_filter( 'wpseo_locale', 'kameli_audio_yoast_locale' );

/**
 * hreflang-linkit Googlelle: kertoo, mikä sivu on kummankin kielen versio.
 */
function kameli_audio_hreflang() {
	$path = kameli_audio_current_path();
	if ( null === $path ) {
		return;
	}
	$pairs = kameli_audio_translations();
	$fi    = kameli_audio_is_en() ? array_search( $path, $pairs, true ) : $path;
	if ( false === $fi || ! isset( $pairs[ $fi ] ) ) {
		return;
	}
	$fi_url = kameli_audio_url_for_path( $fi );
	$en_url = kameli_audio_url_for_path( $pairs[ $fi ] );
	if ( ! $fi_url || ! $en_url ) {
		return;
	}
	printf( '<link rel="alternate" hreflang="fi" href="%s" />' . "\n", esc_url( $fi_url ) );
	printf( '<link rel="alternate" hreflang="en" href="%s" />' . "\n", esc_url( $en_url ) );
	printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url( $fi_url ) );
}
add_action( 'wp_head', 'kameli_audio_hreflang', 2 );

/**
 * Logo vie englanninkielisillä sivuilla englanninkieliselle etusivulle.
 *
 * @param string $content Lohkon HTML.
 */
function kameli_audio_logo_link_en( $content ) {
	if ( ! kameli_audio_is_en() ) {
		return $content;
	}
	$en = kameli_audio_url_for_path( 'en' );
	return $en ? preg_replace( '/href="[^"]*"/', 'href="' . esc_url( $en ) . '"', $content, 1 ) : $content;
}
add_filter( 'render_block_core/site-logo', 'kameli_audio_logo_link_en', 20 );
