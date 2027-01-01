<?php
/**
 * WordPress REST endpoints used by pairing and the storefront.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers public REST routes.
 */
class NoGuess_REST {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'noguess/v1',
			'/handshake',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handshake' ),
				'permission_callback' => array( $this, 'verify_signed_request' ),
			)
		);

		register_rest_route(
			'noguess/v1',
			'/bootstrap',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'bootstrap' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'noguess/v1',
			'/admin/try-ons',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_try_ons' ),
				'permission_callback' => array( $this, 'can_manage_admin' ),
			)
		);

		register_rest_route(
			'noguess/v1',
			'/admin/try-ons/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_try_on_stats' ),
				'permission_callback' => array( $this, 'can_manage_admin' ),
			)
		);

		register_rest_route(
			'noguess/v1',
			'/admin/try-ons/(?P<id>[0-9a-fA-F-]{36})',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_try_on' ),
				'permission_callback' => array( $this, 'can_manage_admin' ),
			)
		);

		register_rest_route(
			'noguess/v1',
			'/admin/room-intelligence',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_room_intelligence' ),
				'permission_callback' => array( $this, 'can_manage_admin' ),
			)
		);
	}

	/**
	 * Restrict admin proxy routes to WooCommerce managers.
	 *
	 * @return bool
	 */
	public function can_manage_admin() {
		return current_user_can( 'manage_woocommerce' ) && NoGuess_Plugin::is_connected();
	}

	/**
	 * Proxy try-on list requests.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function admin_try_ons( $request ) {
		return $this->proxy_admin_get( '/api/integrations/woocommerce/try-ons', $request->get_query_params() );
	}

	/**
	 * Proxy try-on stats.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function admin_try_on_stats() {
		return $this->proxy_admin_get( '/api/integrations/woocommerce/try-ons/stats' );
	}

	/**
	 * Proxy a try-on detail request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function admin_try_on( $request ) {
		return $this->proxy_admin_get( '/api/integrations/woocommerce/try-ons/' . rawurlencode( (string) $request['id'] ) );
	}

	/**
	 * Proxy Room Intelligence.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function admin_room_intelligence( $request ) {
		return $this->proxy_admin_get( '/api/integrations/woocommerce/room-intelligence', $request->get_query_params() );
	}

	/**
	 * Forward a signed GET to NoGuess.
	 *
	 * @param string               $path  API path.
	 * @param array<string, mixed> $query Query args.
	 * @return WP_REST_Response|WP_Error
	 */
	private function proxy_admin_get( $path, $query = array() ) {
		unset( $query['rest_route'], $query['_locale'] );
		$api      = new NoGuess_API();
		$response = $api->request( 'GET', $path, array(), $query );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return rest_ensure_response( $response );
	}

	/**
	 * Verify an HMAC signed request from NoGuess or the plugin secret.
	 *
	 * @param  WP_REST_Request $request  Request.
	 * @return bool
	 */
	public function verify_signed_request( $request ) {
		$secret      = (string) get_option( 'noguess_secret' );
		$instance_id = (string) get_option( 'noguess_instance_id' );
		$header_id   = (string) $request->get_header( 'x_noguess_instance' );
		$timestamp   = (string) $request->get_header( 'x_noguess_timestamp' );
		$signature   = (string) $request->get_header( 'x_noguess_signature' );

		if ( '' === $secret || $header_id !== $instance_id || '' === $timestamp || '' === $signature ) {
			return false;
		}

		if ( abs( time() - (int) $timestamp ) > 300 ) {
			return false;
		}

		$path     = (string) wp_parse_url( rest_url( 'noguess/v1/handshake' ), PHP_URL_PATH );
		$expected = ( new NoGuess_API() )->signature( $secret, $timestamp, 'GET', $path, '' );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Domain-control handshake.
	 *
	 * @return WP_REST_Response
	 */
	public function handshake() {
		return rest_ensure_response(
			array(
				'instance_id' => (string) get_option( 'noguess_instance_id' ),
				'site_url'    => home_url( '/' ),
			)
		);
	}

	/**
	 * Exchange a signed Laravel request for a short-lived storefront token.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function bootstrap() {
		if ( ! NoGuess_Plugin::is_connected() || get_option( 'noguess_storefront_paused' ) === '1' ) {
			return new WP_Error( 'noguess_unavailable', __( 'NoGuess is not available on this store.', 'noguess' ), array( 'status' => 403 ) );
		}

		$api      = new NoGuess_API();
		$response = $api->request( 'POST', '/api/integrations/woocommerce/storefront/bootstrap' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$result = rest_ensure_response( $response );
		$result->header( 'Cache-Control', 'no-store, private' );

		return $result;
	}
}
