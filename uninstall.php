<?php
/**
 * Uninstall cleanup for NoGuess.
 *
 * @package NoGuess
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$noguess_options = array(
	'noguess_instance_id',
	'noguess_secret',
	'noguess_store_id',
	'noguess_connection_status',
	'noguess_api_base',
	'noguess_settings_cache',
	'noguess_last_error',
);

$noguess_secret      = get_option( 'noguess_secret' );
$noguess_instance_id = get_option( 'noguess_instance_id' );
require_once __DIR__ . '/includes/class-noguess-plugin.php';
$noguess_api_base = NoGuess_Plugin::api_base();

if ( is_string( $noguess_secret ) && '' !== $noguess_secret && is_string( $noguess_instance_id ) && '' !== $noguess_instance_id ) {
	$noguess_path      = '/api/integrations/woocommerce/disconnect';
	$noguess_timestamp = (string) time();
	$noguess_signature = hash_hmac(
		'sha256',
		$noguess_timestamp . "\nPOST\n" . $noguess_path . "\n" . hash( 'sha256', '' ),
		$noguess_secret
	);

	wp_remote_post(
		untrailingslashit( $noguess_api_base ) . $noguess_path,
		array(
			'timeout' => 8,
			'headers' => array(
				'Accept'              => 'application/json',
				'X-NoGuess-Instance'  => $noguess_instance_id,
				'X-NoGuess-Timestamp' => $noguess_timestamp,
				'X-NoGuess-Signature' => $noguess_signature,
			),
		)
	);
}

foreach ( $noguess_options as $noguess_option ) {
	delete_option( $noguess_option );
}
