<?php
/**
 * Activation and deactivation.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin lifecycle hooks.
 */
class NoGuess_Activator {

	/**
	 * Prepare default options on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( ! get_option( 'noguess_instance_id' ) ) {
			add_option( 'noguess_instance_id', wp_generate_uuid4(), '', false );
		}

		if ( get_option( 'noguess_api_base' ) === false ) {
			add_option( 'noguess_api_base', NoGuess_Plugin::default_api_base(), '', false );
		}

		if ( get_option( 'noguess_connection_status' ) === false ) {
			add_option( 'noguess_connection_status', 'disconnected', '', false );
		}

		delete_option( 'noguess_storefront_paused' );
	}

	/**
	 * Stop storefront injection on deactivation. Connection data is kept until uninstall or disconnect.
	 *
	 * @return void
	 */
	public static function deactivate() {
		update_option( 'noguess_storefront_paused', '1', false );
	}
}
