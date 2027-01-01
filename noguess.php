<?php
/**
 * Plugin Name: NoGuess
 * Description: Connect a WooCommerce store to NoGuess virtual try-on. Shoppers can see products in their own photo before they buy.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: NoGuess
 * Author URI: https://noguess.co/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: noguess
 * Domain Path: /languages
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NOGUESS_VERSION', '1.0.0' );
define( 'NOGUESS_PLUGIN_FILE', __FILE__ );
define( 'NOGUESS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NOGUESS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NOGUESS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-plugin.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-activator.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-api.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-connection.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-rest.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-storefront.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-admin.php';
require_once NOGUESS_PLUGIN_DIR . 'includes/class-noguess-privacy.php';

register_activation_hook( __FILE__, array( 'NoGuess_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NoGuess_Activator', 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', NOGUESS_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', NOGUESS_PLUGIN_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		NoGuess_Plugin::instance()->boot();
	}
);
