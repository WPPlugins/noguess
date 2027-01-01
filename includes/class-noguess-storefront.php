<?php
/**
 * Product-page widget injection.
 *
 * @package NoGuess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injects product context and the NoGuess loader on WooCommerce product pages.
 */
class NoGuess_Storefront {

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
	 * Register storefront hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render_product_data' ) );
		add_action( 'wp_footer', array( $this, 'render_product_data_fallback' ) );
	}

	/**
	 * Enqueue the local loader. The NoGuess widget itself is loaded from the NoGuess service after bootstrap.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->should_render() ) {
			return;
		}

		wp_enqueue_script(
			'noguess-storefront',
			NOGUESS_PLUGIN_URL . 'assets/js/storefront.js',
			array(),
			NOGUESS_VERSION,
			true
		);

		wp_localize_script(
			'noguess-storefront',
			'noguessStorefront',
			array(
				'bootstrapUrl' => rest_url( 'noguess/v1/bootstrap' ),
				'storeId'      => (int) get_option( 'noguess_store_id' ),
			)
		);
	}

	/**
	 * Render product JSON next to the cart form.
	 *
	 * @return void
	 */
	public function render_product_data() {
		$this->print_product_data();
	}

	/**
	 * Fallback for block themes that skip the classic cart form hook.
	 *
	 * @return void
	 */
	public function render_product_data_fallback() {
		if ( did_action( 'woocommerce_after_add_to_cart_form' ) ) {
			return;
		}

		$this->print_product_data();
	}

	/**
	 * Print structured product data for the widget.
	 *
	 * @return void
	 */
	private function print_product_data() {
		static $printed = false;

		if ( $printed || ! $this->should_render() ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$printed = true;
		$payload = $this->product_payload( $product );

		echo '<script type="application/json" id="noguess-woocommerce-product" data-noguess-woocommerce-product>';
		echo wp_json_encode( $payload );
		echo '</script>';
	}

	/**
	 * Whether the widget should load on this request.
	 *
	 * @return bool
	 */
	private function should_render() {
		if ( is_admin() || ! NoGuess_Plugin::is_connected() || get_option( 'noguess_storefront_paused' ) === '1' ) {
			return false;
		}

		return function_exists( 'is_product' ) && is_product();
	}

	/**
	 * Build product context for the widget.
	 *
	 * @param  WC_Product $product  Product.
	 * @return array<string, mixed>
	 */
	private function product_payload( $product ) {
		$image_ids  = array_filter(
			array_merge(
				array( $product->get_image_id() ),
				$product->get_gallery_image_ids()
			)
		);
		$image_urls = array();

		foreach ( array_slice( $image_ids, 0, 3 ) as $image_id ) {
			$url = wp_get_attachment_image_url( (int) $image_id, 'full' );
			if ( is_string( $url ) && '' !== $url ) {
				$image_urls[] = $url;
			}
		}

		$variations            = array();
		$selected_variation_id = null;
		$featured_image_url    = isset( $image_urls[0] ) ? $image_urls[0] : null;

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation instanceof WC_Product ) {
					continue;
				}

				$variation_image = wp_get_attachment_image_url( (int) $variation->get_image_id(), 'full' );
				$variations[]    = array(
					'id'        => (int) $variation->get_id(),
					'sku'       => $variation->get_sku(),
					'image_url' => is_string( $variation_image ) ? $variation_image : $featured_image_url,
				);
			}

			$selected_variation_id = isset( $variations[0]['id'] ) ? $variations[0]['id'] : null;
		}

		return array(
			'product'     => array(
				'id'                    => (int) $product->get_id(),
				'sku'                   => $product->get_sku(),
				'slug'                  => $product->get_slug(),
				'title'                 => $product->get_name(),
				'description'           => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
				'permalink'             => get_permalink( $product->get_id() ),
				'selected_variation_id' => $selected_variation_id,
				'featured_image_url'    => $featured_image_url,
				'image_urls'            => $image_urls,
				'variations'            => $variations,
			),
			'design_mode' => false,
		);
	}
}
