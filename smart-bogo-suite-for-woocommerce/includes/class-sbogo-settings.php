<?php
/**
 * Settings functionality for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings class
 */
class SBOGO_Settings {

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
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_settings_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_smart_bogo', array( $this, 'settings_tab_content' ) );
		add_action( 'woocommerce_update_options_smart_bogo', array( $this, 'update_settings' ) );
	}

	/**
	 * Add settings tab to WooCommerce
	 */
	public function add_settings_tab( $settings_tabs ) {
		$settings_tabs['smart_bogo'] = __( 'Smart BOGO', 'smart-bogo-suite' );
		return $settings_tabs;
	}

	/**
	 * Settings tab content
	 */
	public function settings_tab_content() {
		woocommerce_admin_fields( $this->get_settings() );
	}

	/**
	 * Update settings
	 */
	public function update_settings() {
		// Verify nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'woocommerce-settings' ) ) {
			wp_die( esc_html__( 'Security check failed', 'smart-bogo-suite' ) );
		}

		woocommerce_update_options( $this->get_settings() );
		
		// Clear cache after settings update
		delete_transient( 'sbogo_settings_cache' );
	}

	/**
	 * Get all settings
	 */
	public function get_settings() {
		$settings = array(
			array(
				'name' => __( 'Smart BOGO Suite Settings', 'smart-bogo-suite' ),
				'type' => 'title',
				'desc' => __( 'Configure your Buy One Get One Free offers.', 'smart-bogo-suite' ),
				'id'   => 'sbogo_settings_section',
			),

			array(
				'name'    => __( 'Enable BOGO', 'smart-bogo-suite' ),
				'type'    => 'checkbox',
				'desc'    => __( 'Enable Buy One Get One Free offers', 'smart-bogo-suite' ),
				'id'      => 'sbogo_enable',
				'default' => 'yes',
			),

			array(
				'name'    => __( 'BOGO Type', 'smart-bogo-suite' ),
				'type'    => 'select',
				'desc'    => __( 'Choose the type of BOGO offer', 'smart-bogo-suite' ),
				'id'      => 'sbogo_bogo_type',
				'options' => $this->get_bogo_types(),
				'default' => 'bogo',
			),

			array(
				'name'    => __( 'Product Category', 'smart-bogo-suite' ),
				'type'    => 'select',
				'desc'    => __( 'Select the product category for BOGO offers', 'smart-bogo-suite' ),
				'id'      => 'sbogo_category',
				'options' => SBOGO_Core::get_product_categories(),
				'class'   => 'wc-enhanced-select',
			),

			array(
				'name' => __( 'Messages & Display', 'smart-bogo-suite' ),
				'type' => 'title',
				'id'   => 'sbogo_messages_section',
			),

			array(
				'name'    => __( 'Cart Message', 'smart-bogo-suite' ),
				'type'    => 'textarea',
				'desc'    => __( 'Message shown when customer needs to add one more item', 'smart-bogo-suite' ),
				'id'      => 'sbogo_cart_message',
				'default' => __( 'Add one more item from the same category to get one free!', 'smart-bogo-suite' ),
				'css'     => 'width: 100%; height: 60px;',
			),

			array(
				'name'    => __( 'Success Message', 'smart-bogo-suite' ),
				'type'    => 'textarea',
				'desc'    => __( 'Message shown when BOGO offer is active', 'smart-bogo-suite' ),
				'id'      => 'sbogo_eligible_message',
				'default' => __( 'Great! You got a free product in your cart!', 'smart-bogo-suite' ),
				'css'     => 'width: 100%; height: 60px;',
			),

			array(
				'name'    => __( 'Free Product Label', 'smart-bogo-suite' ),
				'type'    => 'text',
				'desc'    => __( 'Label displayed on free products', 'smart-bogo-suite' ),
				'id'      => 'sbogo_free_product_label',
				'default' => __( 'FREE', 'smart-bogo-suite' ),
			),

			array(
				'name'    => __( 'Show Cart Message', 'smart-bogo-suite' ),
				'type'    => 'checkbox',
				'desc'    => __( 'Display BOGO messages in cart', 'smart-bogo-suite' ),
				'id'      => 'sbogo_show_cart_message',
				'default' => 'yes',
			),

			array(
				'name'    => __( 'Show Checkout Message', 'smart-bogo-suite' ),
				'type'    => 'checkbox',
				'desc'    => __( 'Display BOGO messages on checkout', 'smart-bogo-suite' ),
				'id'      => 'sbogo_show_checkout_message',
				'default' => 'yes',
			),

			array(
				'name' => __( 'Appearance', 'smart-bogo-suite' ),
				'type' => 'title',
				'id'   => 'sbogo_appearance_section',
			),

			array(
				'name'    => __( 'Primary Color', 'smart-bogo-suite' ),
				'type'    => 'color',
				'desc'    => __( 'Main color for BOGO elements', 'smart-bogo-suite' ),
				'id'      => 'sbogo_primary_color',
				'default' => '#e74c3c',
				'css'     => 'width: 70px;',
			),

			array(
				'type' => 'sectionend',
				'id'   => 'sbogo_settings_end',
			),
		);

		// Add premium settings if available
		if ( $this->is_premium_available() ) {
			$settings = array_merge( $settings, $this->get_premium_settings() );
		}

		return apply_filters( 'sbogo_settings', $settings );
	}

	/**
	 * Get BOGO types
	 */
	private function get_bogo_types() {
		$types = array(
			'bogo' => __( 'Buy One Get One (1+1=2)', 'smart-bogo-suite' ),
		);

		if ( $this->is_premium_available() ) {
			$types['triple'] = __( 'Buy 2 Get 1 Free (2+1=3) - Premium', 'smart-bogo-suite' );
			$types['quad']   = __( 'Buy 3 Get 1 Free (3+1=4) - Premium', 'smart-bogo-suite' );
			$types['custom'] = __( 'Custom Ratio - Premium', 'smart-bogo-suite' );
		} else {
			$types['triple_disabled'] = __( 'Buy 2 Get 1 Free (2+1=3) - Upgrade to Premium', 'smart-bogo-suite' );
			$types['quad_disabled']   = __( 'Buy 3 Get 1 Free (3+1=4) - Upgrade to Premium', 'smart-bogo-suite' );
		}

		return $types;
	}

	/**
	 * Get premium settings
	 */
	private function get_premium_settings() {
		return array(
			array(
				'name' => __( 'Premium Features', 'smart-bogo-suite' ),
				'type' => 'title',
				'desc' => __( 'Advanced BOGO configuration options', 'smart-bogo-suite' ),
				'id'   => 'sbogo_premium_section',
			),

			array(
				'name'    => __( 'Multiple Categories', 'smart-bogo-suite' ),
				'type'    => 'multiselect',
				'desc'    => __( 'Select multiple categories for BOGO offers', 'smart-bogo-suite' ),
				'id'      => 'sbogo_multiple_categories',
				'options' => SBOGO_Core::get_product_categories(),
				'class'   => 'wc-enhanced-select',
			),

			array(
				'name'    => __( 'Excluded Products', 'smart-bogo-suite' ),
				'type'    => 'text',
				'desc'    => __( 'Product IDs to exclude from BOGO (comma separated)', 'smart-bogo-suite' ),
				'id'      => 'sbogo_excluded_products',
			),

			array(
				'name'    => __( 'Schedule Start Date', 'smart-bogo-suite' ),
				'type'    => 'date',
				'desc'    => __( 'Start date for BOGO offer (optional)', 'smart-bogo-suite' ),
				'id'      => 'sbogo_start_date',
			),

			array(
				'name'    => __( 'Schedule End Date', 'smart-bogo-suite' ),
				'type'    => 'date',
				'desc'    => __( 'End date for BOGO offer (optional)', 'smart-bogo-suite' ),
				'id'      => 'sbogo_end_date',
			),

			array(
				'name'    => __( 'User Role Restrictions', 'smart-bogo-suite' ),
				'type'    => 'multiselect',
				'desc'    => __( 'Restrict BOGO to specific user roles', 'smart-bogo-suite' ),
				'id'      => 'sbogo_user_roles',
				'options' => $this->get_user_roles(),
				'class'   => 'wc-enhanced-select',
			),

			array(
				'type' => 'sectionend',
				'id'   => 'sbogo_premium_end',
			),
		);
	}

	/**
	 * Get user roles
	 */
	private function get_user_roles() {
		global $wp_roles;
		$roles = array();
		
		foreach ( $wp_roles->roles as $role => $details ) {
			$roles[ $role ] = $details['name'];
		}
		
		return $roles;
	}

	/**
	 * Check if premium is available
	 */
	private function is_premium_available() {
		return apply_filters( 'sbogo_is_premium_available', false );
	}

	/**
	 * Sanitize settings
	 */
	public static function sanitize_setting( $value, $type ) {
		switch ( $type ) {
			case 'text':
				return sanitize_text_field( $value );
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'email':
				return sanitize_email( $value );
			case 'url':
				return esc_url_raw( $value );
			case 'color':
				return sanitize_hex_color( $value );
			case 'checkbox':
				return $value ? 'yes' : 'no';
			case 'number':
				return absint( $value );
			default:
				return sanitize_text_field( $value );
		}
	}
}