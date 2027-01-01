<?php
/**
 * Store pairing with NoGuess.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects and disconnects the WooCommerce store.
 */
class NoGuess_Connection {

	/**
	 * Pair this store with NoGuess.
	 *
	 * @return true|WP_Error
	 */
	public function connect() {
		$instance_id = (string) get_option( 'noguess_instance_id' );
		if ( '' === $instance_id ) {
			$instance_id = wp_generate_uuid4();
			update_option( 'noguess_instance_id', $instance_id, false );
		}

		$secret = wp_generate_password( 64, false, false );
		update_option( 'noguess_secret', $secret, false );
		update_option( 'noguess_connection_status', 'pending', false );

		$current_user = wp_get_current_user();
		$payload      = array(
			'instance_id'         => $instance_id,
			'secret'              => $secret,
			'site_url'            => home_url( '/' ),
			'home_url'            => home_url( '/' ),
			'rest_url'            => untrailingslashit( rest_url() ),
			'admin_email'         => $current_user instanceof WP_User ? $current_user->user_email : get_option( 'admin_email' ),
			'store_name'          => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'plugin_version'      => NOGUESS_VERSION,
			'wordpress_version'   => get_bloginfo( 'version' ),
			'woocommerce_version' => defined( 'WC_VERSION' ) ? WC_VERSION : '',
		);

		$api      = new NoGuess_API();
		$response = $api->post_unsigned( '/api/integrations/woocommerce/pairings', $payload );

		if ( is_wp_error( $response ) ) {
			update_option( 'noguess_connection_status', 'disconnected', false );
			update_option( 'noguess_last_error', $response->get_error_message(), false );

			return $response;
		}

		$store_id = isset( $response['data']['store_id'] ) ? (int) $response['data']['store_id'] : 0;
		if ( $store_id < 1 ) {
			update_option( 'noguess_connection_status', 'disconnected', false );

			return new WP_Error( 'noguess_pairing_failed', __( 'NoGuess did not return a store ID.', 'noguess' ) );
		}

		update_option( 'noguess_store_id', $store_id, false );
		update_option( 'noguess_connection_status', 'connected', false );
		update_option( 'noguess_settings_cache', isset( $response['data'] ) ? $response['data'] : array(), false );
		delete_option( 'noguess_last_error' );
		delete_option( 'noguess_storefront_paused' );

		return true;
	}

	/**
	 * Disconnect this store from NoGuess.
	 *
	 * @return true|WP_Error
	 */
	public function disconnect() {
		if ( NoGuess_Plugin::is_connected() ) {
			$api      = new NoGuess_API();
			$response = $api->request( 'POST', '/api/integrations/woocommerce/disconnect' );
			if ( is_wp_error( $response ) ) {
				update_option( 'noguess_last_error', $response->get_error_message(), false );
			}
		}

		update_option( 'noguess_connection_status', 'disconnected', false );
		delete_option( 'noguess_secret' );
		delete_option( 'noguess_store_id' );
		delete_option( 'noguess_settings_cache' );

		return true;
	}

	/**
	 * Refresh connection context from NoGuess.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function refresh_context() {
		$api      = new NoGuess_API();
		$response = $api->request( 'GET', '/api/integrations/woocommerce/context' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : array();
		update_option( 'noguess_settings_cache', $data, false );

		return $data;
	}
}
