<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Daily_Bananas_Weather {

	const ENDPOINT = 'https://wttr.in/';

	/**
	 * Fetch a one-line current weather summary (e.g. "-1°C Senin") from wttr.in.
	 *
	 * The description language follows the site locale. wttr.in is a free service
	 * that sometimes answers HTTP 200 with an error text instead of weather, so
	 * anything that does not look like a short temperature line is rejected.
	 *
	 * @param string $location City name understood by wttr.in.
	 * @return string Weather summary, or '' on any failure.
	 */
	public static function get_summary( string $location ): string {
		$location = trim( $location );
		if ( '' === $location ) {
			return '';
		}

		$lang = substr( get_locale(), 0, 2 );
		$url  = self::ENDPOINT . rawurlencode( $location )
			. '?format=' . rawurlencode( '%t %C' )
			. '&lang=' . rawurlencode( $lang )
			. '&m';

		Daily_Bananas_Logger::log( "Weather request: {$url}" );

		$response = wp_remote_get( $url, [
			'timeout'    => 5,
			'user-agent' => 'curl/8.0', // wttr.in serves plain text to curl-like clients
		] );

		if ( is_wp_error( $response ) ) {
			Daily_Bananas_Logger::log( 'Weather request failed: ' . $response->get_error_message(), 'WARNING' );
			return '';
		}

		$code    = wp_remote_retrieve_response_code( $response );
		$summary = sanitize_text_field( wp_remote_retrieve_body( $response ) );

		if ( 200 !== $code || '' === $summary || strlen( $summary ) > 80 || false === strpos( $summary, '°C' ) ) {
			Daily_Bananas_Logger::log( "Weather response rejected (HTTP {$code}): " . substr( $summary, 0, 200 ), 'WARNING' );
			return '';
		}

		$summary = ltrim( $summary, '+' );
		Daily_Bananas_Logger::log( "Weather for {$location}: {$summary}" );

		return $summary;
	}
}
