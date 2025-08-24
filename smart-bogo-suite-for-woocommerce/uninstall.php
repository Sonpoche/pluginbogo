<?php
/**
 * Fired when the plugin is uninstalled
 *
 * @package Smart_BOGO_Suite
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up plugin data on uninstall
 */

// Delete plugin options
$options_to_delete = array(
	'sbogo_enable',
	'sbogo_bogo_type',
	'sbogo_category',
	'sbogo_cart_message',
	'sbogo_eligible_message',
	'sbogo_free_product_label',
	'sbogo_primary_color',
	'sbogo_show_cart_message',
	'sbogo_show_checkout_message',
	'sbogo_activation_time',
	'sbogo_version',
	'sbogo_show_welcome_notice',
	'sbogo_review_dismissed',
	'sbogo_settings_cache',
	
	// Premium options
	'sbogo_multiple_categories',
	'sbogo_excluded_products',
	'sbogo_start_date',
	'sbogo_end_date',
	'sbogo_user_roles',
	'sbogo_minimum_cart_amount',
	'sbogo_custom_ratio_buy',
	'sbogo_custom_ratio_get',
);

foreach ( $options_to_delete as $option ) {
	delete_option( $option );
}

// Delete transients
global $wpdb;

$wpdb->query(
	"DELETE FROM {$wpdb->options} 
	 WHERE option_name LIKE '_transient_sbogo_%' 
	 OR option_name LIKE '_transient_timeout_sbogo_%'"
);

// Delete user meta (for user-specific settings)
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->usermeta} 
		 WHERE meta_key LIKE %s",
		'sbogo_%'
	)
);

// Drop custom tables (only if they exist and user confirmed)
$drop_tables = get_option( 'sbogo_drop_tables_on_uninstall', false );

if ( $drop_tables ) {
	$tables_to_drop = array(
		$wpdb->prefix . 'sbogo_stats',
		$wpdb->prefix . 'sbogo_offers',
	);

	foreach ( $tables_to_drop as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}
}

// Clear any scheduled hooks
wp_clear_scheduled_hook( 'sbogo_cleanup_expired_offers' );
wp_clear_scheduled_hook( 'sbogo_daily_stats_cleanup' );
wp_clear_scheduled_hook( 'sbogo_weekly_email_report' );

// Clear WooCommerce cache
if ( function_exists( 'wc_delete_product_transients' ) ) {
	wc_delete_product_transients();
}

// Clear any cached data
wp_cache_flush();

// Log uninstallation (if debug mode is on)
if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
	error_log( 'Smart BOGO Suite: Plugin uninstalled and data cleaned up.' );
}