<?php
/**
 * Admin functionality for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class SBOGO_Admin {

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
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_filter( 'plugin_action_links_' . SBOGO_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Smart BOGO Suite', 'smart-bogo-suite' ),
			__( 'Smart BOGO', 'smart-bogo-suite' ),
			'manage_woocommerce',
			'smart-bogo-suite',
			array( $this, 'admin_page' )
		);
	}

	/**
	 * Admin page content
	 */
	public function admin_page() {
		?>
		<div class="wrap sbogo-admin-wrap">
			<h1><?php esc_html_e( 'Smart BOGO Suite', 'smart-bogo-suite' ); ?></h1>
			
			<div class="sbogo-admin-content">
				<div class="sbogo-settings-redirect">
					<h2><?php esc_html_e( 'Quick Setup', 'smart-bogo-suite' ); ?></h2>
					<p><?php esc_html_e( 'Configure your BOGO settings in the WooCommerce settings panel.', 'smart-bogo-suite' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Go to Settings', 'smart-bogo-suite' ); ?>
					</a>
				</div>

				<div class="sbogo-stats-preview">
					<h2><?php esc_html_e( 'BOGO Status', 'smart-bogo-suite' ); ?></h2>
					<?php $this->display_bogo_status(); ?>
				</div>

				<?php if ( ! $this->is_premium_active() ) : ?>
				<div class="sbogo-premium-promo">
					<h2><?php esc_html_e( 'Upgrade to Premium', 'smart-bogo-suite' ); ?></h2>
					<div class="sbogo-premium-features">
						<ul>
							<li><?php esc_html_e( 'Multiple offer types (1+1=3, 2+1=4, etc.)', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'Multi-category support', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'Product exclusions', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'Schedule offers', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'User role targeting', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'Advanced analytics', 'smart-bogo-suite' ); ?></li>
							<li><?php esc_html_e( 'Priority support', 'smart-bogo-suite' ); ?></li>
						</ul>
						<a href="#" class="button button-secondary sbogo-upgrade-btn">
							<?php esc_html_e( 'Upgrade Now', 'smart-bogo-suite' ); ?>
						</a>
					</div>
				</div>
				<?php endif; ?>

				<div class="sbogo-help-section">
					<h2><?php esc_html_e( 'Need Help?', 'smart-bogo-suite' ); ?></h2>
					<div class="sbogo-help-links">
						<a href="https://wordpress.org/support/plugin/smart-bogo-suite/" target="_blank" class="button">
							<?php esc_html_e( 'Support Forum', 'smart-bogo-suite' ); ?>
						</a>
						<a href="#" target="_blank" class="button">
							<?php esc_html_e( 'Documentation', 'smart-bogo-suite' ); ?>
						</a>
						<a href="#" target="_blank" class="button">
							<?php esc_html_e( 'Video Tutorials', 'smart-bogo-suite' ); ?>
						</a>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Display BOGO status
	 */
	private function display_bogo_status() {
		$enabled = SBOGO_Core::is_bogo_enabled();
		$category_id = SBOGO_Core::get_selected_category();
		
		?>
		<div class="sbogo-status-card">
			<div class="sbogo-status-item">
				<strong><?php esc_html_e( 'Status:', 'smart-bogo-suite' ); ?></strong>
				<span class="sbogo-status-badge <?php echo $enabled ? 'enabled' : 'disabled'; ?>">
					<?php echo $enabled ? esc_html__( 'Enabled', 'smart-bogo-suite' ) : esc_html__( 'Disabled', 'smart-bogo-suite' ); ?>
				</span>
			</div>
			
			<div class="sbogo-status-item">
				<strong><?php esc_html_e( 'Category:', 'smart-bogo-suite' ); ?></strong>
				<span>
					<?php
					if ( $category_id ) {
						$category = get_term( $category_id, 'product_cat' );
						echo $category ? esc_html( $category->name ) : esc_html__( 'Invalid category', 'smart-bogo-suite' );
					} else {
						esc_html_e( 'Not selected', 'smart-bogo-suite' );
					}
					?>
				</span>
			</div>

			<div class="sbogo-status-item">
				<strong><?php esc_html_e( 'Type:', 'smart-bogo-suite' ); ?></strong>
				<span><?php echo esc_html( $this->get_bogo_type_label() ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Get BOGO type label
	 */
	private function get_bogo_type_label() {
		$type = get_option( 'sbogo_bogo_type', 'bogo' );
		
		$labels = array(
			'bogo'   => __( 'Buy One Get One (1+1=2)', 'smart-bogo-suite' ),
			'triple' => __( 'Buy 2 Get 1 Free (2+1=3)', 'smart-bogo-suite' ),
			'quad'   => __( 'Buy 3 Get 1 Free (3+1=4)', 'smart-bogo-suite' ),
		);

		return isset( $labels[ $type ] ) ? $labels[ $type ] : $labels['bogo'];
	}

	/**
	 * Admin notices
	 */
	public function admin_notices() {
		// Check if WooCommerce is active
		if ( ! class_exists( 'WooCommerce' ) ) {
			?>
			<div class="notice notice-error">
				<p>
					<strong><?php esc_html_e( 'Smart BOGO Suite', 'smart-bogo-suite' ); ?></strong>
					<?php esc_html_e( 'requires WooCommerce to be installed and active.', 'smart-bogo-suite' ); ?>
				</p>
			</div>
			<?php
			return;
		}

		// Welcome notice for new installations
		if ( get_option( 'sbogo_show_welcome_notice' ) ) {
			?>
			<div class="notice notice-success is-dismissible" data-notice="sbogo_welcome">
				<p>
					<strong><?php esc_html_e( 'Thank you for installing Smart BOGO Suite!', 'smart-bogo-suite' ); ?></strong>
					<?php esc_html_e( 'Get started by configuring your BOGO settings.', 'smart-bogo-suite' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Configure Now', 'smart-bogo-suite' ); ?>
					</a>
				</p>
			</div>
			<?php
		}

		// Configuration reminder
		if ( SBOGO_Core::is_bogo_enabled() && ! SBOGO_Core::get_selected_category() ) {
			?>
			<div class="notice notice-warning">
				<p>
					<strong><?php esc_html_e( 'Smart BOGO Suite:', 'smart-bogo-suite' ); ?></strong>
					<?php esc_html_e( 'Please select a product category for your BOGO offers.', 'smart-bogo-suite' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ); ?>">
						<?php esc_html_e( 'Select Category', 'smart-bogo-suite' ); ?>
					</a>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Plugin action links
	 */
	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ) . '">' . 
						 esc_html__( 'Settings', 'smart-bogo-suite' ) . '</a>';
		
		array_unshift( $links, $settings_link );

		if ( ! $this->is_premium_active() ) {
			$upgrade_link = '<a href="#" style="color: #46b450; font-weight: bold;">' . 
							esc_html__( 'Upgrade', 'smart-bogo-suite' ) . '</a>';
			array_unshift( $links, $upgrade_link );
		}

		return $links;
	}

	/**
	 * Plugin row meta
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( SBOGO_PLUGIN_BASENAME === $file ) {
			$row_meta = array(
				'support' => '<a href="https://wordpress.org/support/plugin/smart-bogo-suite/" target="_blank">' . 
							esc_html__( 'Support', 'smart-bogo-suite' ) . '</a>',
				'docs'    => '<a href="#" target="_blank">' . 
							esc_html__( 'Documentation', 'smart-bogo-suite' ) . '</a>',
			);

			return array_merge( $links, $row_meta );
		}

		return $links;
	}

	/**
	 * Check if premium is active
	 */
	private function is_premium_active() {
		return apply_filters( 'sbogo_is_premium_active', false );
	}

	/**
	 * Dismiss admin notice
	 */
	public function dismiss_admin_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions', 'smart-bogo-suite' ) );
		}

		$notice = isset( $_POST['notice'] ) ? sanitize_text_field( wp_unslash( $_POST['notice'] ) ) : '';
		
		if ( 'sbogo_welcome' === $notice ) {
			delete_option( 'sbogo_show_welcome_notice' );
		}

		wp_die();
	}

	/**
	 * Get admin dashboard data
	 */
	public static function get_dashboard_data() {
		$data = array(
			'enabled'       => SBOGO_Core::is_bogo_enabled(),
			'category_id'   => SBOGO_Core::get_selected_category(),
			'bogo_type'     => get_option( 'sbogo_bogo_type', 'bogo' ),
			'total_orders'  => 0,
			'total_savings' => 0,
		);

		// Get stats from database (premium feature)
		if ( apply_filters( 'sbogo_load_stats', false ) ) {
			global $wpdb;
			$stats_table = $wpdb->prefix . 'sbogo_stats';
			
			$stats = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT COUNT(*) as total_orders, SUM(discount_amount) as total_savings 
					 FROM {$stats_table} 
					 WHERE created_at >= %s",
					date( 'Y-m-01' ) // This month
				)
			);

			if ( $stats ) {
				$data['total_orders'] = intval( $stats->total_orders );
				$data['total_savings'] = floatval( $stats->total_savings );
			}
		}

		return $data;
	}
}