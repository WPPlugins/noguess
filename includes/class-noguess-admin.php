<?php
/**
 * WooCommerce admin screens.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Merchant settings, onboarding, try-ons, and billing.
 */
class NoGuess_Admin {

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
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_noguess_connect', array( $this, 'handle_connect' ) );
		add_action( 'admin_post_noguess_disconnect', array( $this, 'handle_disconnect' ) );
		add_action( 'admin_post_noguess_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_noguess_save_api_base', array( $this, 'handle_save_api_base' ) );
		add_action( 'admin_post_noguess_export_rooms', array( $this, 'handle_export_rooms' ) );
	}

	/**
	 * Add the WooCommerce submenu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'NoGuess', 'noguess' ),
			__( 'NoGuess', 'noguess' ),
			'manage_woocommerce',
			'noguess',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @param  string $hook  Current admin page.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( 'woocommerce_page_noguess' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'noguess-admin',
			NOGUESS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			NOGUESS_VERSION
		);
		wp_enqueue_style(
			'noguess-try-ons',
			NOGUESS_PLUGIN_URL . 'assets/css/try-ons.css',
			array( 'noguess-admin' ),
			NOGUESS_VERSION
		);
		wp_enqueue_style(
			'noguess-room-intelligence',
			NOGUESS_PLUGIN_URL . 'assets/css/room-intelligence.css',
			array( 'noguess-try-ons' ),
			NOGUESS_VERSION
		);

		$tab       = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'setup'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$try_on_id = isset( $_GET['try_on'] ) ? sanitize_text_field( wp_unslash( $_GET['try_on'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		wp_register_script( 'noguess-admin-try-ons', NOGUESS_PLUGIN_URL . 'assets/js/admin-try-ons.js', array(), NOGUESS_VERSION, true );
		wp_register_script( 'noguess-admin-try-on-show', NOGUESS_PLUGIN_URL . 'assets/js/admin-try-on-show.js', array(), NOGUESS_VERSION, true );
		wp_register_script( 'noguess-admin-rooms', NOGUESS_PLUGIN_URL . 'assets/js/admin-room-intelligence.js', array(), NOGUESS_VERSION, true );

		$config = array(
			'tryOnsUrl'     => rest_url( 'noguess/v1/admin/try-ons' ),
			'tryOnStatsUrl' => rest_url( 'noguess/v1/admin/try-ons/stats' ),
			'tryOnUrl'      => rest_url( 'noguess/v1/admin/try-ons/' . rawurlencode( $try_on_id ) ),
			'tryOnsPageUrl' => admin_url( 'admin.php?page=noguess&tab=try-ons' ),
			'roomsUrl'      => rest_url( 'noguess/v1/admin/room-intelligence' ),
			'exportUrl'     => wp_nonce_url( admin_url( 'admin-post.php?action=noguess_export_rooms' ), 'noguess_export_rooms' ),
			'apiOrigin'     => NoGuess_Plugin::api_base(),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
		);

		if ( 'try-ons' === $tab && '' !== $try_on_id ) {
			wp_enqueue_script( 'noguess-admin-try-on-show' );
			wp_localize_script( 'noguess-admin-try-on-show', 'noguessAdmin', $config );
		} elseif ( 'try-ons' === $tab ) {
			wp_enqueue_script( 'noguess-admin-try-ons' );
			wp_localize_script( 'noguess-admin-try-ons', 'noguessAdmin', $config );
		} elseif ( 'rooms' === $tab ) {
			wp_enqueue_script( 'noguess-admin-rooms' );
			wp_localize_script( 'noguess-admin-rooms', 'noguessAdmin', $config );
		}
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage NoGuess.', 'noguess' ) );
		}

		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'setup'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$context = get_option( 'noguess_settings_cache', array() );
		$error   = (string) get_option( 'noguess_last_error', '' );

		if ( NoGuess_Plugin::is_connected() ) {
			$refreshed = ( new NoGuess_Connection() )->refresh_context();
			if ( ! is_wp_error( $refreshed ) ) {
				$context = $refreshed;
			} elseif ( '' === $error ) {
				$error = $refreshed->get_error_message();
			}
		}

		$tabs = array(
			'setup'    => __( 'Setup', 'noguess' ),
			'settings' => __( 'Settings', 'noguess' ),
			'try-ons'  => __( 'Try-ons', 'noguess' ),
			'rooms'    => __( 'Room Intelligence', 'noguess' ),
			'billing'  => __( 'Billing', 'noguess' ),
		);

		echo '<div class="wrap noguess-admin">';
		echo '<h1>' . esc_html__( 'NoGuess virtual try-on', 'noguess' ) . '</h1>';
		echo '<p class="noguess-lead">' . esc_html__( 'Connect this WooCommerce store to NoGuess so shoppers can try products in their own photo.', 'noguess' ) . '</p>';

		if ( isset( $_GET['noguess_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$notice = sanitize_key( wp_unslash( $_GET['noguess_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'connected' === $notice ) {
				echo '<div class="notice notice-success"><p>' . esc_html__( 'This store is connected to NoGuess.', 'noguess' ) . '</p></div>';
			} elseif ( 'saved' === $notice ) {
				echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'noguess' ) . '</p></div>';
			} elseif ( 'disconnected' === $notice ) {
				echo '<div class="notice notice-success"><p>' . esc_html__( 'This store is disconnected from NoGuess.', 'noguess' ) . '</p></div>';
			}
		}

		if ( '' !== $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}

		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $slug => $label ) {
			$url = add_query_arg(
				array(
					'page' => 'noguess',
					'tab'  => $slug,
				),
				admin_url( 'admin.php' )
			);
			printf(
				'<a href="%1$s" class="nav-tab %2$s">%3$s</a>',
				esc_url( $url ),
				$tab === $slug ? 'nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		if ( 'settings' === $tab ) {
			$this->render_settings_tab( $context );
		} elseif ( 'try-ons' === $tab ) {
			$try_on_id = isset( $_GET['try_on'] ) ? sanitize_text_field( wp_unslash( $_GET['try_on'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $try_on_id ) {
				$this->render_try_on_detail_tab();
			} else {
				$this->render_try_ons_tab();
			}
		} elseif ( 'rooms' === $tab ) {
			$this->render_rooms_tab();
		} elseif ( 'billing' === $tab ) {
			$this->render_billing_tab( $context );
		} else {
			$this->render_setup_tab( $context );
		}

		echo '</div>';
	}

	/**
	 * Setup and connection tab.
	 *
	 * @param  array<string, mixed> $context  Cached context.
	 * @return void
	 */
	private function render_setup_tab( $context ) {
		$connected = NoGuess_Plugin::is_connected();
		$health    = isset( $context['installation_health'] ) && is_array( $context['installation_health'] ) ? $context['installation_health'] : array();

		echo '<div class="noguess-card">';
		echo '<h2>' . esc_html__( 'Connection', 'noguess' ) . '</h2>';
		echo '<p>' . esc_html__( 'NoGuess verifies this store, then adds the try-on button to WooCommerce product pages. Shopper photos are processed by NoGuess and are not stored in WordPress.', 'noguess' ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Status:', 'noguess' ) . '</strong> ' . esc_html( $connected ? __( 'Connected', 'noguess' ) : __( 'Not connected', 'noguess' ) ) . '</p>';

		if ( $connected ) {
			echo '<p><strong>' . esc_html__( 'Store ID:', 'noguess' ) . '</strong> ' . esc_html( (string) get_option( 'noguess_store_id' ) ) . '</p>';
			echo '<ul class="noguess-health">';
			echo '<li>' . esc_html__( 'Connection active', 'noguess' ) . ': ' . esc_html( ! empty( $health['connection_active'] ) ? __( 'Yes', 'noguess' ) : __( 'No', 'noguess' ) ) . '</li>';
			echo '<li>' . esc_html__( 'Settings saved', 'noguess' ) . ': ' . esc_html( ! empty( $health['configuration_complete'] ) ? __( 'Yes', 'noguess' ) : __( 'No', 'noguess' ) ) . '</li>';
			echo '<li>' . esc_html__( 'Ready for product pages', 'noguess' ) . ': ' . esc_html( ! empty( $health['ready'] ) ? __( 'Yes', 'noguess' ) : __( 'Save settings to finish setup', 'noguess' ) ) . '</li>';
			echo '</ul>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'noguess_disconnect' );
			echo '<input type="hidden" name="action" value="noguess_disconnect" />';
			submit_button( __( 'Disconnect NoGuess', 'noguess' ), 'secondary' );
			echo '</form>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'noguess_connect' );
			echo '<input type="hidden" name="action" value="noguess_connect" />';
			submit_button( __( 'Connect NoGuess', 'noguess' ) );
			echo '</form>';
		}
		echo '</div>';

		echo '<div class="noguess-card">';
		echo '<h2>' . esc_html__( 'External service', 'noguess' ) . '</h2>';
		echo '<p>' . esc_html__( 'This plugin connects your store to the NoGuess service. Connecting sends the store URL and an admin email address. Product pages load the try-on widget from NoGuess. Product images, product identifiers, and shopper photos are sent to NoGuess only when needed to run virtual try-on.', 'noguess' ) . '</p>';
		echo '<p><a href="https://noguess.co/terms">' . esc_html__( 'Terms of Service', 'noguess' ) . '</a> · <a href="https://noguess.co/privacy">' . esc_html__( 'Privacy Policy', 'noguess' ) . '</a></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'noguess_save_api_base' );
		echo '<input type="hidden" name="action" value="noguess_save_api_base" />';
		echo '<p><label for="noguess_api_base">' . esc_html__( 'NoGuess API URL', 'noguess' ) . '</label><br />';
		echo '<input type="url" class="regular-text" id="noguess_api_base" name="noguess_api_base" value="' . esc_attr( NoGuess_Plugin::api_base() ) . '" /></p>';
		echo '<p class="description">' . esc_html__( 'Use https://core.noguess.co, another HTTPS NoGuess host, or a local development URL such as http://127.0.0.1:8000.', 'noguess' ) . '</p>';
		submit_button( __( 'Save API URL', 'noguess' ), 'secondary' );
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Settings tab matching Shopify onboarding fields.
	 *
	 * @param  array<string, mixed> $context  Cached context.
	 * @return void
	 */
	private function render_settings_tab( $context ) {
		if ( ! NoGuess_Plugin::is_connected() ) {
			echo '<p>' . esc_html__( 'Connect the store before changing try-on settings.', 'noguess' ) . '</p>';

			return;
		}

		$config = isset( $context['onboarding']['configuration'] ) && is_array( $context['onboarding']['configuration'] )
			? $context['onboarding']['configuration']
			: array();

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="noguess-card">';
		wp_nonce_field( 'noguess_save_settings' );
		echo '<input type="hidden" name="action" value="noguess_save_settings" />';
		echo '<h2>' . esc_html__( 'Limits and visibility', 'noguess' ) . '</h2>';
		$this->select_field(
			'visibility_type',
			__( 'Visibility', 'noguess' ),
			isset( $config['visibility_type'] ) ? $config['visibility_type'] : 'visible',
			array(
				'visible'                      => __( 'Visible on product pages', 'noguess' ),
				'visible_with_query_parameter' => __( 'Test mode (URL parameter only)', 'noguess' ),
				'hidden'                       => __( 'Hidden', 'noguess' ),
			)
		);
		$this->number_field( 'daily_ip_try_on_limit', __( 'Daily try-on limit per shopper', 'noguess' ), isset( $config['daily_ip_try_on_limit'] ) ? $config['daily_ip_try_on_limit'] : 30 );
		$this->number_field( 'weekly_ip_try_on_limit', __( 'Weekly try-on limit per shopper', 'noguess' ), isset( $config['weekly_ip_try_on_limit'] ) ? $config['weekly_ip_try_on_limit'] : 100 );
		echo '<p><label><input type="checkbox" name="ip_warning_enabled" value="1" ' . checked( ! empty( $config['ip_warning_enabled'] ), true, false ) . ' /> ' . esc_html__( 'Warn shoppers before they reach the daily limit', 'noguess' ) . '</label></p>';
		$this->number_field( 'daily_ip_warning_threshold', __( 'Daily warning threshold', 'noguess' ), isset( $config['daily_ip_warning_threshold'] ) ? $config['daily_ip_warning_threshold'] : 25 );
		echo '<h2>' . esc_html__( 'Button appearance and placement', 'noguess' ) . '</h2>';
		$this->select_field(
			'button_placement',
			__( 'Button placement', 'noguess' ),
			isset( $config['button_placement'] ) ? $config['button_placement'] : 'anchored-to-element',
			array(
				'anchored-to-element' => __( 'Product gallery (recommended)', 'noguess' ),
				'fixed-to-screen'     => __( 'Fixed on screen', 'noguess' ),
			)
		);
		$this->text_field( 'button_position_top', __( 'Top offset', 'noguess' ), isset( $config['button_position_top'] ) ? $config['button_position_top'] : 'auto' );
		$this->text_field( 'button_position_right', __( 'Right offset', 'noguess' ), isset( $config['button_position_right'] ) ? $config['button_position_right'] : '20px' );
		$this->text_field( 'button_position_bottom', __( 'Bottom offset', 'noguess' ), isset( $config['button_position_bottom'] ) ? $config['button_position_bottom'] : '20px' );
		$this->text_field( 'button_position_left', __( 'Left offset', 'noguess' ), isset( $config['button_position_left'] ) ? $config['button_position_left'] : 'auto' );
		$this->text_field( 'button_text_color', __( 'Text color', 'noguess' ), isset( $config['button_text_color'] ) ? $config['button_text_color'] : '#000000' );
		$this->text_field( 'button_border_color', __( 'Border color', 'noguess' ), isset( $config['button_border_color'] ) ? $config['button_border_color'] : '#000000' );
		$this->text_field( 'button_icon_color', __( 'Icon color', 'noguess' ), isset( $config['button_icon_color'] ) ? $config['button_icon_color'] : '#000000' );
		$this->text_field( 'button_background_color', __( 'Background color', 'noguess' ), isset( $config['button_background_color'] ) ? $config['button_background_color'] : '#ffffff' );
		$this->text_field( 'preview_product_url', __( 'Preview product URL', 'noguess' ), isset( $config['preview_product_url'] ) ? $config['preview_product_url'] : '' );
		submit_button( __( 'Save settings', 'noguess' ) );
		echo '</form>';
	}

	/**
	 * Try-on analytics tab.
	 *
	 * @return void
	 */
	private function render_try_ons_tab() {
		if ( ! NoGuess_Plugin::is_connected() ) {
			echo '<p>' . esc_html__( 'Connect the store to review try-ons.', 'noguess' ) . '</p>';

			return;
		}

		echo '<div class="noguess-try-ons" data-try-ons-page>';
		echo '<div class="notice notice-error" data-try-ons-error hidden><p data-try-ons-error-message>' . esc_html__( 'Try-ons could not be loaded.', 'noguess' ) . '</p></div>';
		echo '<section class="try-on-stats-grid" aria-label="' . esc_attr__( 'Try-on summary', 'noguess' ) . '" aria-busy="true" data-try-on-stats>';
		foreach ( array(
			array( 'try_ons', __( 'AI Try-Ons', 'noguess' ), __( 'Total generations', 'noguess' ) ),
			array( 'downloads', __( 'Downloads', 'noguess' ), __( 'Total downloads', 'noguess' ) ),
			array( 'ratings', __( 'Likes / Dislikes', 'noguess' ), '0% Positive Rating' ),
			array( 'last_try_on', __( 'Last AI Try-On', 'noguess' ), __( 'Most recent generation', 'noguess' ) ),
		) as $card ) {
			echo '<article class="try-on-stat-card"' . ( 'ratings' === $card[0] ? ' data-stat-ratings-card' : '' ) . '>';
			echo '<span class="try-on-stat-label">' . esc_html( $card[1] ) . '</span>';
			echo '<strong class="try-on-stat-value" data-stat-' . esc_attr( str_replace( '_', '-', $card[0] ) ) . '="1">—</strong>';
			echo '<span class="try-on-stat-description" data-stat-' . esc_attr( str_replace( '_', '-', $card[0] ) ) . '-description="1">' . esc_html( $card[2] ) . '</span>';
			echo '<svg class="try-on-stat-chart" viewBox="0 0 100 24" preserveAspectRatio="none" aria-hidden="true"><polygon class="try-on-stat-chart-area" data-stat-chart-area="' . esc_attr( $card[0] ) . '"></polygon><polyline class="try-on-stat-chart-line" data-stat-chart-line="' . esc_attr( $card[0] ) . '"></polyline></svg>';
			echo '</article>';
		}
		echo '</section>';
		echo '<div class="notice notice-warning" data-try-on-stats-error hidden><p>' . esc_html__( 'Try-on summary could not be loaded.', 'noguess' ) . '</p></div>';
		echo '<form class="try-on-filter-form" data-try-on-filters>';
		echo '<div class="try-on-filter-row">';
		echo '<label>Status <select name="status" data-filter-status><option value="all">All statuses</option><option value="success">Success</option><option value="in_progress">In progress</option><option value="failed">Failed</option><option value="ip_blocked">Limit reached</option></select></label>';
		echo '<label>Feedback <select name="rate" data-filter-rate><option value="all">All feedback</option><option value="1">Liked</option><option value="0">Disliked</option></select></label>';
		echo '<label>Customer action <select name="action" data-filter-action><option value="all">Any action</option><option value="download">Downloaded</option><option value="share">Shared</option><option value="added_to_cart">Added to cart</option><option value="widget_add_to_cart_clicked">NoGuess Add to Cart clicked</option></select></label>';
		echo '</div>';
		echo '<div class="try-on-filter-row try-on-filter-date-row"><label class="try-on-date-filter"><span>From</span><input class="try-on-date-input" type="date" name="created_from" data-filter-from></label><label class="try-on-date-filter"><span>To</span><input class="try-on-date-input" type="date" name="created_to" data-filter-to></label></div>';
		echo '<div class="try-on-filter-actions"><button type="submit" class="button button-primary">Apply filters</button> <button type="button" class="button" data-clear-filters>Clear</button></div>';
		echo '</form>';
		echo '<p data-try-ons-summary>Loading try-ons…</p>';
		echo '<table class="widefat striped" data-try-ons-table><thead><tr><th>Try-on</th><th>Status</th><th>Actions</th><th>Duration</th><th>Created</th></tr></thead><tbody data-try-ons-body></tbody></table>';
		echo '<div class="try-on-empty-state" data-try-ons-empty hidden><h2>No try-ons found</h2><p>Try changing the filters, or check back after shoppers use virtual try-on.</p></div>';
		echo '</div>';
	}

	/**
	 * Try-on detail tab matching the Shopify admin fields.
	 *
	 * @return void
	 */
	private function render_try_on_detail_tab() {
		if ( ! NoGuess_Plugin::is_connected() ) {
			echo '<p>' . esc_html__( 'Connect the store to review try-ons.', 'noguess' ) . '</p>';

			return;
		}

		echo '<div class="noguess-try-on-detail" data-try-on-page>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=noguess&tab=try-ons' ) ) . '">' . esc_html__( 'Back to try-ons', 'noguess' ) . '</a></p>';
		echo '<div class="notice notice-error" data-try-on-error hidden><p data-try-on-error-message>Try-on details could not be loaded.</p></div>';
		echo '<p data-try-on-loading>Loading try-on…</p>';
		echo '<div class="try-on-detail-content" data-try-on-content hidden>';
		echo '<div class="notice notice-warning" data-images-expired hidden><p>These images have been deleted because the 7-day retention period has ended.</p></div>';
		echo '<h2>Images</h2><div class="try-on-image-gallery" data-image-gallery data-images-section></div>';
		echo '<h2>Status and activity</h2><dl class="try-on-details-grid">';
		echo '<div><dt>Status</dt><dd><span class="noguess-badge" data-detail-status>Unknown</span></dd></div>';
		echo '<div><dt>Created</dt><dd data-detail-created>—</dd></div>';
		echo '<div><dt>Finished</dt><dd data-detail-finished>—</dd></div>';
		echo '<div><dt>Duration</dt><dd data-detail-duration>—</dd></div>';
		echo '</dl><div class="try-on-action-badges" data-detail-actions></div>';
		echo '<dl class="try-on-details-grid" data-detail-dislike-reason-container hidden><div class="try-on-detail-full"><dt>Dislike reason</dt><dd data-detail-dislike-reason></dd></div></dl>';
		echo '<h2>Product and instructions</h2><dl class="try-on-details-grid try-on-details-grid-wide">';
		echo '<div><dt>Product</dt><dd data-detail-product>—</dd></div>';
		echo '<div data-detail-product-identifier-container hidden><dt>Product identifier</dt><dd data-detail-product-identifier>—</dd></div>';
		echo '<div><dt>Category</dt><dd data-detail-category>—</dd></div>';
		echo '<div><dt>Subcategory</dt><dd data-detail-subcategory>—</dd></div>';
		echo '<div class="try-on-detail-full"><dt>Page URL</dt><dd><a data-detail-url target="_blank" rel="noopener">—</a></dd></div>';
		echo '<div class="try-on-detail-full"><dt>Product description</dt><dd class="try-on-long-text" data-detail-description>—</dd></div>';
		echo '<div class="try-on-detail-full"><dt>User instructions</dt><dd class="try-on-long-text" data-detail-user-instructions>—</dd></div>';
		echo '</dl>';
		echo '<h2>Network and location</h2><dl class="try-on-details-grid">';
		echo '<div><dt>IP address</dt><dd data-detail-ip>—</dd></div>';
		echo '<div><dt>Approximate location</dt><dd data-detail-location>—</dd></div>';
		echo '</dl></div></div>';
	}

	/**
	 * Room intelligence tab.
	 *
	 * @return void
	 */
	private function render_rooms_tab() {
		if ( ! NoGuess_Plugin::is_connected() ) {
			echo '<p>' . esc_html__( 'Connect the store to review Room Intelligence.', 'noguess' ) . '</p>';

			return;
		}

		echo '<div class="notice notice-error" data-room-error hidden><p data-room-error-message>Room Intelligence could not be loaded.</p></div>';
		echo '<div class="notice notice-warning" data-room-disabled hidden><p>Room Intelligence is turned off for this store.</p></div>';
		echo '<p class="room-loading" data-room-loading>Loading room insights…</p>';
		echo '<div data-room-intelligence hidden>';
		echo '<h2>Date range</h2><form class="try-on-filter-form" data-room-filters>';
		echo '<div class="try-on-filter-row try-on-filter-date-row"><label class="try-on-date-filter"><span>From</span><input class="try-on-date-input" type="date" name="from" data-filter-from></label><label class="try-on-date-filter"><span>To</span><input class="try-on-date-input" type="date" name="to" data-filter-to></label></div>';
		echo '<div class="room-presets" role="group" aria-label="Quick range">';
		foreach ( array( 7, 30, 90 ) as $days ) {
			echo '<button type="button" class="button room-preset" data-preset="' . esc_attr( (string) $days ) . '" aria-pressed="false">' . esc_html( (string) $days ) . 'd</button>';
		}
		echo '</div><div class="try-on-filter-actions"><button type="submit" class="button button-primary">Apply</button></div></form>';
		echo '<p class="room-validation" data-room-validation role="alert" hidden></p>';
		echo '<section class="try-on-stats-grid" aria-label="Room summary" data-room-stats>';
		echo '<article class="try-on-stat-card"><span class="try-on-stat-label">Room photos</span><strong class="try-on-stat-value" data-stat-analysed>—</strong><span class="try-on-stat-description" data-stat-analysed-description>with room insights</span></article>';
		echo '<article class="try-on-stat-card" data-stat-leader="room_type"><span class="try-on-stat-label">Most common room</span><strong class="try-on-stat-value" data-leader-value>Not identified</strong><span class="try-on-stat-description" data-leader-detail>No checked results</span></article>';
		echo '<article class="try-on-stat-card" data-stat-leader="styles"><span class="try-on-stat-label">Leading style</span><strong class="try-on-stat-value" data-leader-value>Not identified</strong><span class="try-on-stat-description" data-leader-detail>No checked results</span></article>';
		echo '<article class="try-on-stat-card" data-stat-leader="possible_complementary_products"><span class="try-on-stat-label">Leading furnishing idea</span><strong class="try-on-stat-value" data-leader-value>Not identified</strong><span class="try-on-stat-description" data-leader-detail>No checked results</span></article>';
		echo '</section>';
		echo '<section data-recommendations hidden><h2>Recommended actions</h2><div class="room-recommendation-toolbar"><button type="button" class="button" data-copy-summary>Copy summary</button></div><div class="room-recommendation-grid" data-recommendation-list></div><button type="button" class="button room-text-button" data-show-more hidden aria-expanded="false">Show more ideas</button></section>';
		echo '<p class="room-note" data-recommendation-note hidden>Recommendations appear once enough rooms have insights.</p>';
		echo '<div class="room-note" data-context-note><p data-disclaimer>AI estimates of visible spaces. Complementary product ideas are optional furnishing suggestions, not purchase intent.</p><p class="room-note-meta" data-context-counts></p></div>';
		echo '<div class="room-chart-grid" data-charts hidden></div>';
		echo '<div data-room-empty hidden><h2>No room insights yet</h2><p>Room insights will appear as eligible furniture and lighting uploads are analysed. Try another date range.</p></div>';
		echo '<section id="explore-rooms"><h2>Explore rooms</h2><div class="room-explore-toolbar"><label class="room-select"><span class="screen-reader-text">Sort</span><select data-room-sort name="sort"><option value="newest">Newest</option><option value="oldest">Oldest</option></select></label> <a class="button" data-export href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=noguess_export_rooms' ), 'noguess_export_rooms' ) ) . '">CSV export</a></div>';
		echo '<form class="room-gallery-filters" data-gallery-filters></form><div class="room-active-filters" data-active-filters hidden></div><p class="room-gallery-summary" data-gallery-summary></p><div class="room-gallery" data-gallery></div><p class="room-gallery-empty" data-gallery-empty hidden>No rooms match these filters.</p>';
		echo '<div class="room-pagination" data-pagination hidden><button type="button" class="button" data-page-previous>Previous</button> <span data-page-label></span> <button type="button" class="button" data-page-next>Next</button></div>';
		echo '</section></div>';
	}

	/**
	 * Billing tab. Payments stay on NoGuess / Stripe.
	 *
	 * @param  array<string, mixed> $context  Cached context.
	 * @return void
	 */
	private function render_billing_tab( $context ) {
		$billing = isset( $context['billing'] ) && is_array( $context['billing'] ) ? $context['billing'] : array();

		echo '<div class="noguess-card">';
		echo '<h2>' . esc_html__( 'Billing', 'noguess' ) . '</h2>';
		echo '<p>' . esc_html__( 'NoGuess billing is handled by NoGuess with Stripe. This plugin does not collect card details or process payments in WordPress.', 'noguess' ) . '</p>';
		echo '<p>' . esc_html__( 'Monthly allowance:', 'noguess' ) . ' ' . esc_html( (string) ( $billing['monthly_try_on_allowance'] ?? __( 'Not set yet', 'noguess' ) ) ) . '</p>';
		echo '<p>' . esc_html__( 'Used this cycle:', 'noguess' ) . ' ' . esc_html( (string) ( $billing['usage']['used'] ?? 0 ) ) . '</p>';
		if ( isset( $billing['usage']['allowance'] ) && (int) $billing['usage']['allowance'] > 0 && (int) ( $billing['usage']['available'] ?? 0 ) === 0 ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'The monthly try-on allowance has been exhausted.', 'noguess' ) . '</p></div>';
		}

		if ( ! empty( $billing['dashboard_url'] ) ) {
			echo '<p><a class="button button-primary" href="' . esc_url( $billing['dashboard_url'] ) . '">' . esc_html__( 'Open NoGuess dashboard', 'noguess' ) . '</a></p>';
		}
		if ( ! empty( $billing['pricing_url'] ) ) {
			echo '<p><a href="' . esc_url( $billing['pricing_url'] ) . '">' . esc_html__( 'View NoGuess plans', 'noguess' ) . '</a></p>';
		}
		echo '</div>';
	}

	/**
	 * Handle connect.
	 *
	 * @return void
	 */
	public function handle_connect() {
		$this->guard( 'noguess_connect' );
		$result = ( new NoGuess_Connection() )->connect();
		$this->redirect( is_wp_error( $result ) ? 'error' : 'connected' );
	}

	/**
	 * Handle disconnect.
	 *
	 * @return void
	 */
	public function handle_disconnect() {
		$this->guard( 'noguess_disconnect' );
		( new NoGuess_Connection() )->disconnect();
		$this->redirect( 'disconnected' );
	}

	/**
	 * Save onboarding settings.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		$this->guard( 'noguess_save_settings' );

		// Nonce is verified in guard() via check_admin_referer().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$payload = array(
			'visibility_type'            => isset( $_POST['visibility_type'] ) ? sanitize_text_field( wp_unslash( $_POST['visibility_type'] ) ) : 'visible',
			'daily_ip_try_on_limit'      => isset( $_POST['daily_ip_try_on_limit'] ) ? (int) $_POST['daily_ip_try_on_limit'] : 30,
			'weekly_ip_try_on_limit'     => isset( $_POST['weekly_ip_try_on_limit'] ) ? (int) $_POST['weekly_ip_try_on_limit'] : 100,
			'ip_warning_enabled'         => ! empty( $_POST['ip_warning_enabled'] ),
			'daily_ip_warning_threshold' => isset( $_POST['daily_ip_warning_threshold'] ) ? (int) $_POST['daily_ip_warning_threshold'] : 25,
			'button_placement'           => isset( $_POST['button_placement'] ) ? sanitize_text_field( wp_unslash( $_POST['button_placement'] ) ) : 'anchored-to-element',
			'button_position_top'        => isset( $_POST['button_position_top'] ) ? sanitize_text_field( wp_unslash( $_POST['button_position_top'] ) ) : 'auto',
			'button_position_right'      => isset( $_POST['button_position_right'] ) ? sanitize_text_field( wp_unslash( $_POST['button_position_right'] ) ) : '20px',
			'button_position_bottom'     => isset( $_POST['button_position_bottom'] ) ? sanitize_text_field( wp_unslash( $_POST['button_position_bottom'] ) ) : '20px',
			'button_position_left'       => isset( $_POST['button_position_left'] ) ? sanitize_text_field( wp_unslash( $_POST['button_position_left'] ) ) : 'auto',
			'button_text_color'          => isset( $_POST['button_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button_text_color'] ) ) : '#000000',
			'button_border_color'        => isset( $_POST['button_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button_border_color'] ) ) : '#000000',
			'button_icon_color'          => isset( $_POST['button_icon_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button_icon_color'] ) ) : '#000000',
			'button_background_color'    => isset( $_POST['button_background_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button_background_color'] ) ) : '#ffffff',
			'preview_product_url'        => isset( $_POST['preview_product_url'] ) ? esc_url_raw( wp_unslash( $_POST['preview_product_url'] ) ) : '',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$api      = new NoGuess_API();
		$response = $api->request( 'PUT', '/api/integrations/woocommerce/onboarding', $payload );

		if ( is_wp_error( $response ) ) {
			update_option( 'noguess_last_error', $response->get_error_message(), false );
			$this->redirect( 'error', 'settings' );
		}

		if ( isset( $response['data'] ) ) {
			update_option( 'noguess_settings_cache', $response['data'], false );
		}

		delete_option( 'noguess_last_error' );
		$this->redirect( 'saved', 'settings' );
	}

	/**
	 * Export Room Intelligence as CSV.
	 *
	 * @return void
	 */
	public function handle_export_rooms() {
		$this->guard( 'noguess_export_rooms' );
		$query = array();
		foreach ( array( 'from', 'to', 'preset', 'sort', 'room_type', 'styles', 'colour_palette', 'dominant_colours', 'possible_complementary_products', 'visible_furnishing_stage', 'visible_materials', 'visible_categories' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$query[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		$download = ( new NoGuess_API() )->download( '/api/integrations/woocommerce/room-intelligence/export', $query );
		if ( is_wp_error( $download ) ) {
			wp_die( esc_html( $download->get_error_message() ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="room-intelligence.csv"' );
		echo $download['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Save the API base URL for local or staging installs.
	 *
	 * @return void
	 */
	public function handle_save_api_base() {
		$this->guard( 'noguess_save_api_base' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified in guard().
		$url       = isset( $_POST['noguess_api_base'] ) ? esc_url_raw( wp_unslash( $_POST['noguess_api_base'] ) ) : '';
		$sanitized = NoGuess_Plugin::sanitize_api_base( $url );
		if ( '' === $sanitized ) {
			update_option( 'noguess_last_error', __( 'Enter the NoGuess HTTPS service URL, a NoGuess staging host, or a local development URL.', 'noguess' ), false );
			$this->redirect( 'error' );
		}

		update_option( 'noguess_api_base', $sanitized, false );
		delete_option( 'noguess_last_error' );
		$this->redirect( 'saved' );
	}

	/**
	 * Capability and nonce check.
	 *
	 * @param  string $action  Nonce action.
	 * @return void
	 */
	private function guard( $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage NoGuess.', 'noguess' ) );
		}

		check_admin_referer( $action );
	}

	/**
	 * Redirect back to the plugin page.
	 *
	 * @param  string $notice  Notice key.
	 * @param  string $tab  Tab slug.
	 * @return void
	 */
	private function redirect( $notice, $tab = 'setup' ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'noguess',
					'tab'            => $tab,
					'noguess_notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render a text field.
	 *
	 * @param  string $name  Field name.
	 * @param  string $label  Label.
	 * @param  mixed  $value  Value.
	 * @return void
	 */
	private function text_field( $name, $label, $value ) {
		echo '<p><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label><br />';
		echo '<input type="text" class="regular-text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" /></p>';
	}

	/**
	 * Render a number field.
	 *
	 * @param  string $name  Field name.
	 * @param  string $label  Label.
	 * @param  mixed  $value  Value.
	 * @return void
	 */
	private function number_field( $name, $label, $value ) {
		echo '<p><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label><br />';
		echo '<input type="number" min="1" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" /></p>';
	}

	/**
	 * Render a select field.
	 *
	 * @param  string               $name  Field name.
	 * @param  string               $label  Label.
	 * @param  mixed                $value  Current value.
	 * @param  array<string,string> $options  Options.
	 * @return void
	 */
	private function select_field( $name, $label, $value, $options ) {
		echo '<p><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label><br />';
		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $option_value => $option_label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $option_value ),
				selected( (string) $value, (string) $option_value, false ),
				esc_html( $option_label )
			);
		}
		echo '</select></p>';
	}
}
