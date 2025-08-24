<?php
/**
 * AJAX functionality for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX class
 */
class SBOGO_Ajax {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Public AJAX hooks
		add_action( 'wp_ajax_sbogo_get_cart_status', array( $this, 'get_cart_status' ) );
		add_action( 'wp_ajax_nopriv_sbogo_get_cart_status', array( $this, 'get_cart_status' ) );
		
		add_action( 'wp_ajax_sbogo_get_suggested_products', array( $this, 'get_suggested_products' ) );
		add_action( 'wp_ajax_nopriv_sbogo_get_suggested_products', array( $this, 'get_suggested_products' ) );

		add_action( 'wp_ajax_sbogo_quick_add_to_cart', array( $this, 'quick_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_sbogo_quick_add_to_cart', array( $this, 'quick_add_to_cart' ) );

		add_action( 'wp_ajax_sbogo_get_cart_message', array( $this, 'get_cart_message_ajax' ) );
		add_action( 'wp_ajax_nopriv_sbogo_get_cart_message', array( $this, 'get_cart_message_ajax' ) );

		// Admin AJAX hooks
		add_action( 'wp_ajax_sbogo_dismiss_notice', array( $this, 'dismiss_notice' ) );
		add_action( 'wp_ajax_sbogo_test_bogo_settings', array( $this, 'test_bogo_settings' ) );
		add_action( 'wp_ajax_sbogo_get_category_products', array( $this, 'get_category_products' ) );
	}

	/**
	 * Get current cart BOGO status
	 */
	public function get_cart_status() {
		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_ajax_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$status = SBOGO_Cart::get_bogo_status();
		
		wp_send_json_success( array(
			'status'  => $status,
			'enabled' => SBOGO_Core::is_bogo_enabled(),
		) );
	}

	/**
	 * Get suggested products for BOGO
	 */
	public function get_suggested_products() {
		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_ajax_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$limit = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : 4;
		$limit = min( $limit, 20 ); // Maximum 20 products

		$products = SBOGO_Cart::get_eligible_products( $limit );
		
		wp_send_json_success( array( 'products' => $products ) );
	}

	/**
	 * Quick add to cart functionality
	 */
	public function quick_add_to_cart() {
		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_ajax_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product ID', 'smart-bogo-suite' ) ) );
		}

		// Validate product exists and is eligible
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_purchasable() ) {
			wp_send_json_error( array( 'message' => __( 'Product not available', 'smart-bogo-suite' ) ) );
		}

		if ( ! SBOGO_Core::is_product_eligible( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not eligible for BOGO', 'smart-bogo-suite' ) ) );
		}

		// Add to cart
		$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity );
		
		if ( $cart_item_key ) {
			// Get updated cart status
			$status = SBOGO_Cart::get_bogo_status();
			
			wp_send_json_success( array(
				'message'        => __( 'Product added to cart', 'smart-bogo-suite' ),
				'cart_item_key'  => $cart_item_key,
				'cart_status'    => $status,
				'cart_count'     => WC()->cart->get_cart_contents_count(),
				'cart_total'     => WC()->cart->get_cart_total(),
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to add product to cart', 'smart-bogo-suite' ) ) );
		}
	}

	/**
	 * Get cart message via AJAX
	 */
	public function get_cart_message_ajax() {
		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_cart_message' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		// Get cart status
		$status = SBOGO_Cart::get_bogo_status();
		
		if ( empty( $status['message'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No message to display', 'smart-bogo-suite' ) ) );
		}

		// Generate HTML
		ob_start();
		include SBOGO_PLUGIN_DIR . 'public/partials/sbogo-cart-message.php';
		$html = ob_get_clean();
		
		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Dismiss admin notice
	 */
	public function dismiss_notice() {
		// Verify permissions
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions', 'smart-bogo-suite' ) ) );
		}

		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$notice_id = isset( $_POST['notice_id'] ) ? sanitize_text_field( wp_unslash( $_POST['notice_id'] ) ) : '';

		switch ( $notice_id ) {
			case 'welcome':
				delete_option( 'sbogo_show_welcome_notice' );
				break;
			case 'review':
				update_option( 'sbogo_review_dismissed', time() );
				break;
			default:
				wp_send_json_error( array( 'message' => __( 'Invalid notice ID', 'smart-bogo-suite' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Notice dismissed', 'smart-bogo-suite' ) ) );
	}

	/**
	 * Test BOGO settings
	 */
	public function test_bogo_settings() {
		// Verify permissions
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions', 'smart-bogo-suite' ) ) );
		}

		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$enabled = SBOGO_Core::is_bogo_enabled();
		$category_id = SBOGO_Core::get_selected_category();
		
		$tests = array();

		// Test 1: Plugin enabled
		$tests[] = array(
			'name'   => __( 'Plugin Status', 'smart-bogo-suite' ),
			'status' => $enabled ? 'pass' : 'fail',
			'message' => $enabled ? 
				__( 'Plugin is enabled', 'smart-bogo-suite' ) : 
				__( 'Plugin is disabled', 'smart-bogo-suite' ),
		);

		// Test 2: Category selected
		$tests[] = array(
			'name'   => __( 'Category Selection', 'smart-bogo-suite' ),
			'status' => $category_id ? 'pass' : 'fail',
			'message' => $category_id ? 
				__( 'Category is selected', 'smart-bogo-suite' ) : 
				__( 'No category selected', 'smart-bogo-suite' ),
		);

		// Test 3: Products in category
		$product_count = 0;
		if ( $category_id ) {
			$products = get_posts( array(
				'post_type'      => 'product',
				'posts_per_page' => 1,
				'post_status'    => 'publish',
				'tax_query'      => array(
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => $category_id,
					),
				),
			) );
			$product_count = count( $products );
		}

		$tests[] = array(
			'name'   => __( 'Products Available', 'smart-bogo-suite' ),
			'status' => $product_count > 0 ? 'pass' : 'warning',
			'message' => $product_count > 0 ? 
				__( 'Products found in selected category', 'smart-bogo-suite' ) : 
				__( 'No products in selected category', 'smart-bogo-suite' ),
		);

		// Test 4: WooCommerce compatibility
		$wc_version = defined( 'WC_VERSION' ) ? WC_VERSION : '0.0.0';
		$wc_compatible = version_compare( $wc_version, '5.0', '>=' );

		$tests[] = array(
			'name'   => __( 'WooCommerce Compatibility', 'smart-bogo-suite' ),
			'status' => $wc_compatible ? 'pass' : 'fail',
			'message' => $wc_compatible ? 
				sprintf( __( 'WooCommerce %s is compatible', 'smart-bogo-suite' ), $wc_version ) : 
				sprintf( __( 'WooCommerce %s may not be compatible', 'smart-bogo-suite' ), $wc_version ),
		);

		wp_send_json_success( array( 'tests' => $tests ) );
	}

	/**
	 * Get products for selected category
	 */
	public function get_category_products() {
		// Verify permissions
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions', 'smart-bogo-suite' ) ) );
		}

		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'sbogo_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		$category_id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;

		if ( ! $category_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid category ID', 'smart-bogo-suite' ) ) );
		}

		$products = get_posts( array(
			'post_type'      => 'product',
			'posts_per_page' => 10,
			'post_status'    => 'publish',
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_id,
				),
			),
		) );

		$product_data = array();
		foreach ( $products as $product_post ) {
			$product = wc_get_product( $product_post->ID );
			if ( $product ) {
				$product_data[] = array(
					'id'     => $product->get_id(),
					'name'   => $product->get_name(),
					'price'  => $product->get_price(),
					'status' => $product->get_status(),
					'stock'  => $product->is_in_stock() ? 'instock' : 'outofstock',
				);
			}
		}

		wp_send_json_success( array( 
			'products' => $product_data,
			'total'    => count( $product_data ),
		) );
	}

	/**
	 * Validate AJAX request
	 */
	private function validate_ajax_request( $nonce_action ) {
		if ( ! isset( $_POST['nonce'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing security token', 'smart-bogo-suite' ) ) );
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), $nonce_action ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'smart-bogo-suite' ) ) );
		}

		return true;
	}

	/**
	 * Log AJAX activity
	 */
	private function log_ajax_activity( $action, $data = array() ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			SBOGO_Core::log_bogo_activity( "AJAX: {$action}", $data );
		}
	}
}