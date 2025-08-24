<?php
/**
 * Fired during plugin deactivation
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin deactivator class
 */
class SBOGO_Deactivator {

	/**
	 * Plugin deactivation
	 */
	public static function deactivate() {
		// Clear scheduled hooks
		wp_clear_scheduled_hook( 'sbogo_cleanup_expired_offers' );

		// Clear any transients
		self::clear_transients();

		// Clear cache
		wp_cache_flush();

		// Note: We don't delete options here as user might reactivate
		// Options are only deleted in uninstall.php
	}

	/**
	 * Clear plugin transients
	 */
	private static function clear_transients() {
		global $wpdb;

		// Delete all plugin transients
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_sbogo_%',
				'_transient_timeout_sbogo_%'
			)
		);
	}
}