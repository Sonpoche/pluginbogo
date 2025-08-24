<?php
/**
 * Fired during plugin activation
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin activator class
 */
class SBOGO_Activator {

	/**
	 * Plugin activation
	 */
	public static function activate() {
		// Check WordPress version
		if ( version_compare( get_bloginfo( 'version' ), '5.0', '<' ) ) {
			wp_die(
				esc_html__( 'Smart BOGO Suite requires WordPress 5.0 or higher.', 'smart-bogo-suite' )
			);
		}

		// Check PHP version
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			wp_die(
				esc_html__( 'Smart BOGO Suite requires PHP 7.4 or higher.', 'smart-bogo-suite' )
			);
		}

		// Check if WooCommerce is active
		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_die(
				esc_html__( 'Smart BOGO Suite requires WooCommerce to be installed and active.', 'smart-bogo-suite' )
			);
		}

		// Set default options
		self::set_default_options();

		// Create database tables if needed (for premium features)
		self::create_tables();

		// Set activation flag
		update_option( 'sbogo_activation_time', time() );
		update_option( 'sbogo_version', SBOGO_VERSION );

		// Clear any cached data
		wp_cache_flush();
	}

	/**
	 * Set default plugin options
	 */
	private static function set_default_options() {
		$default_options = array(
			'sbogo_enable'             => 'yes',
			'sbogo_bogo_type'          => 'bogo',
			'sbogo_category'           => '',
			'sbogo_cart_message'       => __( 'Add one more item from the same category to get one free!', 'smart-bogo-suite' ),
			'sbogo_eligible_message'   => __( 'Great! You got a free product in your cart!', 'smart-bogo-suite' ),
			'sbogo_free_product_label' => __( 'FREE', 'smart-bogo-suite' ),
			'sbogo_primary_color'      => '#e74c3c',
			'sbogo_show_cart_message'  => 'yes',
			'sbogo_show_checkout_message' => 'yes',
		);

		foreach ( $default_options as $option => $value ) {
			if ( false === get_option( $option ) ) {
				update_option( $option, $value );
			}
		}
	}

	/**
	 * Create database tables for premium features
	 */
	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Stats table for premium analytics
		$stats_table = $wpdb->prefix . 'sbogo_stats';
		$stats_sql = "CREATE TABLE IF NOT EXISTS $stats_table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			category_id bigint(20) unsigned NOT NULL,
			free_product_id bigint(20) unsigned NOT NULL,
			paid_product_id bigint(20) unsigned NOT NULL,
			discount_amount decimal(10,2) NOT NULL DEFAULT '0.00',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY order_id (order_id),
			KEY category_id (category_id),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $stats_sql );
	}
}