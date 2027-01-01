<?php
/**
 * Privacy disclosures.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds suggested privacy policy text.
 */
class NoGuess_Privacy {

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
	 * Register privacy hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
	}

	/**
	 * Suggest privacy policy text for store owners.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__( 'When NoGuess is connected, the plugin sends the store URL and an admin email address to NoGuess. Product pages then load the try-on widget JavaScript from the NoGuess service. If a shopper starts a try-on, their photo, product images, product identifiers, and technical details such as IP address are sent to NoGuess to create the preview. Shopper photos are stored by NoGuess for no longer than seven days. This WordPress site does not store shopper try-on photos.', 'noguess' ) . '</p>';
		$content .= '<p>' . sprintf(
			/* translators: 1: privacy policy URL, 2: terms URL */
			esc_html__( 'NoGuess privacy policy: %1$s. Terms of Service: %2$s.', 'noguess' ),
			'<a href="https://noguess.co/privacy">https://noguess.co/privacy</a>',
			'<a href="https://noguess.co/terms">https://noguess.co/terms</a>'
		) . '</p>';

		wp_add_privacy_policy_content( 'NoGuess', wp_kses_post( $content ) );
	}
}
