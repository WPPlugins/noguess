<?php
/**
 * Signed HTTP client for the NoGuess API.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to core.noguess.co with HMAC signatures.
 */
class NoGuess_API {

	/**
	 * Send a signed request.
	 *
	 * @param  string               $method  HTTP method.
	 * @param  string               $path  API path beginning with /api.
	 * @param  array<string, mixed> $body  JSON body.
	 * @param  array<string, mixed> $query Query args.
	 * @return array<string, mixed>|WP_Error
	 */
	public function request( $method, $path, $body = array(), $query = array() ) {
		$secret      = (string) get_option( 'noguess_secret' );
		$instance_id = (string) get_option( 'noguess_instance_id' );

		if ( '' === $secret || '' === $instance_id ) {
			return new WP_Error( 'noguess_not_connected', __( 'This store is not connected to NoGuess.', 'noguess' ) );
		}

		$encoded = empty( $body ) ? '' : wp_json_encode( $body );
		if ( ! is_string( $encoded ) ) {
			$encoded = '';
		}

		$timestamp = (string) time();
		$signature = $this->signature( $secret, $timestamp, $method, $path, $encoded );
		$args      = array(
			'method'  => strtoupper( $method ),
			'timeout' => 20,
			'headers' => array(
				'Accept'              => 'application/json',
				'Content-Type'        => 'application/json',
				'X-NoGuess-Instance'  => $instance_id,
				'X-NoGuess-Timestamp' => $timestamp,
				'X-NoGuess-Signature' => $signature,
			),
		);

		if ( '' !== $encoded ) {
			$args['body'] = $encoded;
		}

		$url = NoGuess_Plugin::api_base() . $path;
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $decoded ) && isset( $decoded['message'] )
				? (string) $decoded['message']
				: __( 'NoGuess could not complete the request.', 'noguess' );

			return new WP_Error( 'noguess_http_error', $message, array( 'status' => $code ) );
		}

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Download a signed file response, used for CSV export.
	 *
	 * @param  string               $path  API path.
	 * @param  array<string, mixed> $query Query args.
	 * @return array{body: string, filename: string}|WP_Error
	 */
	public function download( $path, $query = array() ) {
		$secret      = (string) get_option( 'noguess_secret' );
		$instance_id = (string) get_option( 'noguess_instance_id' );

		if ( '' === $secret || '' === $instance_id ) {
			return new WP_Error( 'noguess_not_connected', __( 'This store is not connected to NoGuess.', 'noguess' ) );
		}

		$timestamp = (string) time();
		$signature = $this->signature( $secret, $timestamp, 'GET', $path, '' );
		$url       = NoGuess_Plugin::api_base() . $path;
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 30,
				'headers' => array(
					'Accept'              => 'text/csv',
					'X-NoGuess-Instance'  => $instance_id,
					'X-NoGuess-Timestamp' => $timestamp,
					'X-NoGuess-Signature' => $signature,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'noguess_http_error', __( 'NoGuess could not export this file.', 'noguess' ), array( 'status' => $code ) );
		}

		return array(
			'body'     => (string) wp_remote_retrieve_body( $response ),
			'filename' => 'room-intelligence.csv',
		);
	}

	/**
	 * Send an unsigned JSON request, used only for pairing.
	 *
	 * @param  string               $path  API path.
	 * @param  array<string, mixed> $body  JSON body.
	 * @return array<string, mixed>|WP_Error
	 */
	public function post_unsigned( $path, $body ) {
		$response = wp_remote_post(
			NoGuess_Plugin::api_base() . $path,
			array(
				'timeout' => 25,
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error(
				'noguess_pairing_failed',
				$this->pairing_error_message( $decoded ),
				array( 'status' => $code )
			);
		}

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Prefer a specific API reason over a generic summary or fallback.
	 *
	 * @param  mixed $decoded  Decoded JSON body.
	 * @return string
	 */
	private function pairing_error_message( $decoded ) {
		$fallback = __( 'NoGuess could not connect this store.', 'noguess' );

		if ( ! is_array( $decoded ) ) {
			return $fallback;
		}

		$from_errors = $this->first_validation_error( $decoded );
		if ( '' !== $from_errors ) {
			return $from_errors;
		}

		if ( isset( $decoded['message'] ) && is_string( $decoded['message'] ) && '' !== $decoded['message'] ) {
			return $decoded['message'];
		}

		return $fallback;
	}

	/**
	 * Return the first Laravel validation error, when present.
	 *
	 * @param  array<string, mixed> $decoded  Decoded JSON body.
	 * @return string
	 */
	private function first_validation_error( $decoded ) {
		if ( ! isset( $decoded['errors'] ) || ! is_array( $decoded['errors'] ) ) {
			return '';
		}

		$first = reset( $decoded['errors'] );
		if ( is_string( $first ) && '' !== $first ) {
			return $first;
		}

		if ( is_array( $first ) && isset( $first[0] ) && is_string( $first[0] ) && '' !== $first[0] ) {
			return $first[0];
		}

		return '';
	}

	/**
	 * Build an HMAC signature.
	 *
	 * @param  string $secret  Shared secret.
	 * @param  string $timestamp  Unix timestamp.
	 * @param  string $method  HTTP method.
	 * @param  string $path  Request path.
	 * @param  string $body  Raw body.
	 * @return string
	 */
	public function signature( $secret, $timestamp, $method, $path, $body ) {
		$payload = $timestamp . "\n" . strtoupper( $method ) . "\n" . $path . "\n" . hash( 'sha256', $body );

		return hash_hmac( 'sha256', $payload, $secret );
	}
}
