<?php
/**
 * Plugin Name: Smart BOGO Suite for WooCommerce
 * Plugin URI: https://smartbogosuite.com/
 * Description: The most powerful Buy One Get One Free plugin for WooCommerce. Create attractive BOGO offers to boost your sales.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yoursite.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smart-bogo-suite
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 * Network: false
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'SBOGO_VERSION', '1.0.0' );
define( 'SBOGO_PLUGIN_FILE', __FILE__ );
define( 'SBOGO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SBOGO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SBOGO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Declare HPOS compatibility
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
});

/**
 * Main Smart BOGO Suite class
 */
final class Smart_BOGO_Suite {

	/**
	 * The single instance of the class
	 */
	private static $instance = null;

	/**
	 * Main instance
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Hook into actions and filters
	 */
	private function init_hooks() {
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Initialize the plugin
	 */
	public function init() {
		// Check if WooCommerce is active
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		$this->load_dependencies();
		$this->init_classes();
	}

	/**
	 * Load plugin textdomain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'smart-bogo-suite',
			false,
			dirname( SBOGO_PLUGIN_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Load dependencies
	 */
	private function load_dependencies() {
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-loader.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-i18n.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-activator.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-deactivator.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-core.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-cart.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-admin.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-public.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-ajax.php';
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-settings.php';
	}

	/**
	 * Initialize classes
	 */
	private function init_classes() {
		new SBOGO_I18n();
		new SBOGO_Core();
		new SBOGO_Cart();
		new SBOGO_Admin();
		new SBOGO_Public();
		new SBOGO_Ajax();
		new SBOGO_Settings();
	}

	/**
	 * Plugin activation
	 */
	public function activate() {
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-activator.php';
		SBOGO_Activator::activate();
	}

	/**
	 * Plugin deactivation
	 */
	public function deactivate() {
		require_once SBOGO_PLUGIN_DIR . 'includes/class-sbogo-deactivator.php';
		SBOGO_Deactivator::deactivate();
	}

	/**
	 * Check if WooCommerce is active
	 */
	private function is_woocommerce_active() {
		return in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true );
	}

	/**
	 * WooCommerce missing notice
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="error">
			<p>
				<?php
				echo esc_html__(
					'Smart BOGO Suite requires WooCommerce to be installed and active.',
					'smart-bogo-suite'
				);
				?>
			</p>
		</div>
		<?php
	}
}

/**
 * Returns the main instance of Smart_BOGO_Suite
 */
function sbogo() {
	return Smart_BOGO_Suite::instance();
}

// Global for backwards compatibility
$GLOBALS['smart_bogo_suite'] = sbogo();