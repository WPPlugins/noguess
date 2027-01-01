<?php
/**
 * Main plugin bootstrap.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates plugin services.
 */
class NoGuess_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Get the plugin instance.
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
	 * Boot plugin services.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );

			return;
		}

		NoGuess_REST::instance()->register();
		NoGuess_Storefront::instance()->register();
		NoGuess_Privacy::instance()->register();

		if ( is_admin() ) {
			NoGuess_Admin::instance()->register();
		}
	}

	/**
	 * Show an admin notice when WooCommerce is missing.
	 *
	 * @return void
	 */
	public function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'NoGuess requires WooCommerce to be installed and active.', 'noguess' );
		echo '</p></div>';
	}

	/**
	 * Whether the store is connected to NoGuess.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return get_option( 'noguess_connection_status' ) === 'connected'
			&& (string) get_option( 'noguess_secret' ) !== ''
			&& (string) get_option( 'noguess_instance_id' ) !== ''
			&& (int) get_option( 'noguess_store_id' ) > 0;
	}

	/**
	 * NoGuess API base URL.
	 *
	 * @return string
	 */
	public static function api_base() {
		$base = self::sanitize_api_base( (string) get_option( 'noguess_api_base', self::default_api_base() ) );

		return '' !== $base ? $base : self::default_api_base();
	}

	/**
	 * Default production API URL.
	 *
	 * @return string
	 */
	public static function default_api_base() {
		return 'https://core.noguess.co';
	}

	/**
	 * Allow only the NoGuess service, a NoGuess HTTPS host, or a local development URL.
	 *
	 * Arbitrary hosts and non-local HTTP addresses are rejected so a store cannot be
	 * pointed at an unrelated or insecure API. Localhost HTTP is kept for development.
	 *
	 * @param  string $url  Candidate API URL.
	 * @return string Sanitized URL, or an empty string when the URL is not allowed.
	 */
	public static function sanitize_api_base( $url ) {
		$url = untrailingslashit( esc_url_raw( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['query'] ) || ! empty( $parts['fragment'] ) ) {
			return '';
		}

		$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
		if ( '' !== $path && '/' !== $path ) {
			return '';
		}

		$scheme     = strtolower( (string) $parts['scheme'] );
		$host       = strtolower( (string) $parts['host'] );
		$port       = isset( $parts['port'] ) ? (int) $parts['port'] : null;
		$is_local   = in_array( $host, array( 'localhost', '127.0.0.1', '::1', '[::1]' ), true );
		$is_noguess = ( 'core.noguess.co' === $host ) || (bool) preg_match( '/\.noguess\.co$/', $host );

		if ( $is_noguess && 'https' === $scheme && ( null === $port || 443 === $port ) ) {
			return 'https://' . $host;
		}

		if ( $is_local && in_array( $scheme, array( 'http', 'https' ), true ) ) {
			$sanitized = $scheme . '://' . $host;
			if ( null !== $port ) {
				$sanitized .= ':' . $port;
			}

			return $sanitized;
		}

		return '';
	}
}
