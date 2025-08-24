<?php
/**
 * Core functionality of the plugin
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core class
 */
class SBOGO_Core {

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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Enqueue public scripts and styles
	 */
	public function enqueue_public_scripts() {
		if ( ! $this->should_load_scripts() ) {
			return;
		}

		wp_enqueue_style(
			'sbogo-public',
			SBOGO_PLUGIN_URL . 'public/css/sbogo-public.css',
			array(),
			SBOGO_VERSION
		);

		wp_enqueue_script(
			'sbogo-public',
			SBOGO_PLUGIN_URL . 'public/js/sbogo-public.js',
			array( 'jquery' ),
			SBOGO_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'sbogo-public',
			'sbogo_ajax',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'sbogo_ajax_nonce' ),
				'messages' => array(
					'loading'  => __( 'Loading...', 'smart-bogo-suite' ),
					'error'    => __( 'An error occurred. Please try again.', 'smart-bogo-suite' ),
					'success'  => __( 'Success!', 'smart-bogo-suite' ),
				),
			)
		);

		// Add CSS variables for customization
		$this->add_css_variables();
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function enqueue_admin_scripts( $hook ) {
		// Only load on WooCommerce settings page
		if ( 'woocommerce_page_wc-settings' !== $hook ) {
			return;
		}

		// Only load on Smart BOGO tab
		if ( ! isset( $_GET['tab'] ) || 'smart_bogo' !== $_GET['tab'] ) {
			return;
		}

		wp_enqueue_style(
			'sbogo-admin',
			SBOGO_PLUGIN_URL . 'admin/css/sbogo-admin.css',
			array(),
			SBOGO_VERSION
		);

		wp_enqueue_script(
			'sbogo-admin',
			SBOGO_PLUGIN_URL . 'admin/js/sbogo-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			SBOGO_VERSION,
			true
		);

		wp_enqueue_style( 'wp-color-picker' );

		wp_localize_script(
			'sbogo-admin',
			'sbogo_admin',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'sbogo_admin_nonce' ),
			)
		);
	}

	/**
	 * Check if we should load scripts
	 */
	private function should_load_scripts() {
		// Don't load if plugin is disabled
		if ( 'yes' !== get_option( 'sbogo_enable', 'yes' ) ) {
			return false;
		}

		// Only load on WooCommerce pages
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}

		// Check if we're on cart or checkout pages (multilingual support)
		if ( $this->is_cart_page() || $this->is_checkout_page() ) {
			return true;
		}

		return is_woocommerce() || is_account_page();
	}

	/**
	 * Check if current page is cart (multilingual support)
	 */
	private function is_cart_page() {
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return true;
		}

		// Check URL for common cart page slugs
		$cart_slugs = array( 'cart', 'panier', 'carrito', 'carrello', 'warenkorb', 'winkelwagen' );
		$current_url = $_SERVER['REQUEST_URI'] ?? '';
		
		foreach ( $cart_slugs as $slug ) {
			if ( strpos( $current_url, '/' . $slug ) !== false || strpos( $current_url, $slug . '/' ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if current page is checkout (multilingual support)
	 */
	private function is_checkout_page() {
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}

		// Check URL for common checkout page slugs
		$checkout_slugs = array( 'checkout', 'commander', 'finalizar-compra', 'checkout', 'kasse', 'afrekenen' );
		$current_url = $_SERVER['REQUEST_URI'] ?? '';
		
		foreach ( $checkout_slugs as $slug ) {
			if ( strpos( $current_url, '/' . $slug ) !== false || strpos( $current_url, $slug . '/' ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Add CSS variables for customization
	 */
	private function add_css_variables() {
		$primary_color = get_option( 'sbogo_primary_color', '#e74c3c' );
		
		$css = "
		:root {
			--sbogo-primary-color: {$primary_color};
			--sbogo-primary-hover: " . $this->darken_color( $primary_color, 10 ) . ";
			--sbogo-success-color: #27ae60;
			--sbogo-warning-color: #f39c12;
		}";

		wp_add_inline_style( 'sbogo-public', $css );
	}

	/**
	 * Darken a color by percentage
	 */
	private function darken_color( $hex, $percent ) {
		$hex = ltrim( $hex, '#' );
		
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$rgb = array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) )
		);

		for ( $i = 0; $i < 3; $i++ ) {
			$rgb[$i] = max( 0, min( 255, $rgb[$i] - ( $rgb[$i] * $percent / 100 ) ) );
		}

		return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
	}

	/**
	 * Get eligible product categories
	 */
	public static function get_product_categories() {
		$categories = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		) );

		$options = array( '' => __( 'Select a category', 'smart-bogo-suite' ) );

		if ( ! is_wp_error( $categories ) ) {
			foreach ( $categories as $category ) {
				$options[ $category->term_id ] = esc_html( $category->name );
			}
		}

		return $options;
	}

	/**
	 * Check if BOGO is enabled
	 */
	public static function is_bogo_enabled() {
		return 'yes' === get_option( 'sbogo_enable', 'yes' );
	}

	/**
	 * Get selected category ID
	 */
	public static function get_selected_category() {
		return absint( get_option( 'sbogo_category', 0 ) );
	}

	/**
	 * Check if product is eligible for BOGO
	 */
	public static function is_product_eligible( $product_id ) {
		if ( ! self::is_bogo_enabled() ) {
			return false;
		}

		$category_id = self::get_selected_category();
		if ( ! $category_id ) {
			return false;
		}

		return has_term( $category_id, 'product_cat', $product_id );
	}

	/**
	 * Log BOGO activity
	 */
	public static function log_bogo_activity( $message, $data = array() ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'SBOGO: ' . $message . ' ' . wp_json_encode( $data ) );
		}
	}
}