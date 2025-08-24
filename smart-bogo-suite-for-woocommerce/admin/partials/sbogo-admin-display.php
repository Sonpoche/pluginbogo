<?php
/**
 * Admin display template for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get current settings
$enabled = SBOGO_Core::is_bogo_enabled();
$category_id = SBOGO_Core::get_selected_category();
$category = $category_id ? get_term( $category_id, 'product_cat' ) : null;
$bogo_type = get_option( 'sbogo_bogo_type', 'bogo' );

// Get dashboard data
$dashboard_data = SBOGO_Admin::get_dashboard_data();
?>

<div class="wrap sbogo-admin-wrap">
	<h1>
		<?php esc_html_e( 'Smart BOGO Suite', 'smart-bogo-suite' ); ?>
		<span class="sbogo-version">v<?php echo esc_html( SBOGO_VERSION ); ?></span>
	</h1>

	<?php
	// Show any notices
	settings_errors( 'sbogo_messages' );
	?>

	<div class="sbogo-admin-content">
		<!-- Quick Setup Card -->
		<div class="sbogo-card sbogo-settings-redirect">
			<div class="sbogo-card-header">
				<h2><?php esc_html_e( 'Quick Setup', 'smart-bogo-suite' ); ?></h2>
			</div>
			
			<div class="sbogo-card-body">
				<p><?php esc_html_e( 'Configure your BOGO settings in the WooCommerce settings panel for seamless integration.', 'smart-bogo-suite' ); ?></p>
				
				<div class="sbogo-quick-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ); ?>" 
					   class="button button-primary button-large">
						<span class="dashicons dashicons-admin-settings"></span>
						<?php esc_html_e( 'Configure Settings', 'smart-bogo-suite' ); ?>
					</a>
					
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" 
					   class="button button-secondary">
						<span class="dashicons dashicons-products"></span>
						<?php esc_html_e( 'Manage Products', 'smart-bogo-suite' ); ?>
					</a>
				</div>
			</div>
		</div>

		<!-- Status Overview Card -->
		<div class="sbogo-card sbogo-stats-preview">
			<div class="sbogo-card-header">
				<h2><?php esc_html_e( 'BOGO Status', 'smart-bogo-suite' ); ?></h2>
			</div>
			
			<div class="sbogo-card-body">
				<div class="sbogo-status-grid">
					<div class="sbogo-status-item">
						<div class="sbogo-status-label">
							<strong><?php esc_html_e( 'Status', 'smart-bogo-suite' ); ?></strong>
						</div>
						<div class="sbogo-status-value">
							<span class="sbogo-status-badge <?php echo $enabled ? 'enabled' : 'disabled'; ?>">
								<?php echo $enabled ? esc_html__( 'Active', 'smart-bogo-suite' ) : esc_html__( 'Inactive', 'smart-bogo-suite' ); ?>
							</span>
						</div>
					</div>
					
					<div class="sbogo-status-item">
						<div class="sbogo-status-label">
							<strong><?php esc_html_e( 'Target Category', 'smart-bogo-suite' ); ?></strong>
						</div>
						<div class="sbogo-status-value">
							<?php if ( $category ) : ?>
								<a href="<?php echo esc_url( get_edit_term_link( $category->term_id, 'product_cat' ) ); ?>">
									<?php echo esc_html( $category->name ); ?>
								</a>
							<?php else : ?>
								<span class="sbogo-not-set"><?php esc_html_e( 'Not configured', 'smart-bogo-suite' ); ?></span>
							<?php endif; ?>
						</div>
					</div>

					<div class="sbogo-status-item">
						<div class="sbogo-status-label">
							<strong><?php esc_html_e( 'Offer Type', 'smart-bogo-suite' ); ?></strong>
						</div>
						<div class="sbogo-status-value">
							<?php
							$type_labels = array(
								'bogo'   => __( 'Buy 1 Get 1 Free', 'smart-bogo-suite' ),
								'triple' => __( 'Buy 2 Get 1 Free', 'smart-bogo-suite' ),
								'quad'   => __( 'Buy 3 Get 1 Free', 'smart-bogo-suite' ),
							);
							echo esc_html( isset( $type_labels[ $bogo_type ] ) ? $type_labels[ $bogo_type ] : $type_labels['bogo'] );
							?>
						</div>
					</div>

					<?php if ( $category_id ) : ?>
					<div class="sbogo-status-item sbogo-full-width">
						<div class="sbogo-status-label">
							<strong><?php esc_html_e( 'Quick Actions', 'smart-bogo-suite' ); ?></strong>
						</div>
						<div class="sbogo-status-value">
							<div class="sbogo-quick-links">
								<a href="<?php echo esc_url( get_term_link( $category_id, 'product_cat' ) ); ?>" 
								   target="_blank" 
								   class="button button-small">
									<?php esc_html_e( 'View Category', 'smart-bogo-suite' ); ?>
									<span class="dashicons dashicons-external"></span>
								</a>
								
								<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&product_cat=' . $category->slug ) ); ?>" 
								   class="button button-small">
									<?php esc_html_e( 'Edit Products', 'smart-bogo-suite' ); ?>
								</a>
							</div>
						</div>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php if ( ! $enabled || ! $category_id ) : ?>
		<!-- Configuration Warning -->
		<div class="sbogo-card sbogo-warning-card">
			<div class="sbogo-card-header">
				<h2><?php esc_html_e( 'Configuration Required', 'smart-bogo-suite' ); ?></h2>
			</div>
			
			<div class="sbogo-card-body">
				<div class="sbogo-warning-content">
					<span class="dashicons dashicons-warning"></span>
					<div>
						<?php if ( ! $enabled ) : ?>
							<p><strong><?php esc_html_e( 'BOGO offers are currently disabled.', 'smart-bogo-suite' ); ?></strong></p>
							<p><?php esc_html_e( 'Enable BOGO offers in the settings to start boosting your sales.', 'smart-bogo-suite' ); ?></p>
						<?php elseif ( ! $category_id ) : ?>
							<p><strong><?php esc_html_e( 'No product category selected.', 'smart-bogo-suite' ); ?></strong></p>
							<p><?php esc_html_e( 'Please select a product category to apply BOGO offers to.', 'smart-bogo-suite' ); ?></p>
						<?php endif; ?>
						
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=smart_bogo' ) ); ?>" 
						   class="button button-primary">
							<?php esc_html_e( 'Fix Configuration', 'smart-bogo-suite' ); ?>
						</a>
					</div>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<!-- Premium Upgrade Card -->
		<?php if ( ! apply_filters( 'sbogo_is_premium_active', false ) ) : ?>
		<div class="sbogo-card sbogo-premium-promo">
			<div class="sbogo-card-header">
				<h2><?php esc_html_e( 'Upgrade to Premium', 'smart-bogo-suite' ); ?></h2>
				<span class="sbogo-premium-badge"><?php esc_html_e( 'Premium', 'smart-bogo-suite' ); ?></span>
			</div>
			
			<div class="sbogo-card-body">
				<p><?php esc_html_e( 'Unlock advanced features and take your BOGO offers to the next level.', 'smart-bogo-suite' ); ?></p>
				
				<div class="sbogo-premium-features">
					<div class="sbogo-features-grid">
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Multiple offer types (2+1, 3+1, custom)', 'smart-bogo-suite' ); ?>
						</div>
						
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Multi-category support', 'smart-bogo-suite' ); ?>
						</div>
						
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Product exclusions', 'smart-bogo-suite' ); ?>
						</div>
						
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Schedule offers', 'smart-bogo-suite' ); ?>
						</div>
						
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'User role targeting', 'smart-bogo-suite' ); ?>
						</div>
						
						<div class="sbogo-feature-item">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Advanced analytics & reports', 'smart-bogo-suite' ); ?>
						</div>
					</div>
					
					<div class="sbogo-premium-cta">
						<a href="#" class="button button-secondary button-large sbogo-upgrade-btn">
							<span class="dashicons dashicons-star-filled"></span>
							<?php esc_html_e( 'Upgrade Now', 'smart-bogo-suite' ); ?>
						</a>
						
						<p class="sbogo-money-back">
							<small><?php esc_html_e( '30-day money-back guarantee', 'smart-bogo-suite' ); ?></small>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<!-- Help & Support Card -->
		<div class="sbogo-card sbogo-help-section">
			<div class="sbogo-card-header">
				<h2><?php esc_html_e( 'Help & Support', 'smart-bogo-suite' ); ?></h2>
			</div>
			
			<div class="sbogo-card-body">
				<p><?php esc_html_e( 'Need assistance? We\'re here to help you succeed.', 'smart-bogo-suite' ); ?></p>
				
				<div class="sbogo-help-links">
					<a href="https://wordpress.org/support/plugin/smart-bogo-suite/" 
					   target="_blank" 
					   class="button">
						<span class="dashicons dashicons-sos"></span>
						<?php esc_html_e( 'Support Forum', 'smart-bogo-suite' ); ?>
					</a>
					
					<a href="#" 
					   target="_blank" 
					   class="button">
						<span class="dashicons dashicons-book"></span>
						<?php esc_html_e( 'Documentation', 'smart-bogo-suite' ); ?>
					</a>
					
					<a href="#" 
					   target="_blank" 
					   class="button">
						<span class="dashicons dashicons-video-alt3"></span>
						<?php esc_html_e( 'Video Tutorials', 'smart-bogo-suite' ); ?>
					</a>
					
					<a href="https://wordpress.org/support/plugin/smart-bogo-suite/reviews/#new-post" 
					   target="_blank" 
					   class="button button-secondary">
						<span class="dashicons dashicons-star-filled"></span>
						<?php esc_html_e( 'Leave Review', 'smart-bogo-suite' ); ?>
					</a>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
/* Admin page specific styles */
.sbogo-admin-wrap {
	max-width: 1200px;
}

.sbogo-admin-wrap h1 {
	display: flex;
	align-items: center;
	gap: 12px;
	margin-bottom: 20px;
}

.sbogo-version {
	background: #72aee6;
	color: white;
	padding: 2px 8px;
	border-radius: 3px;
	font-size: 12px;
	font-weight: normal;
}

.sbogo-admin-content {
	display: grid;
	grid-template-columns: 2fr 1fr;
	gap: 20px;
	align-items: start;
}

.sbogo-card {
	background: #fff;
	border: 1px solid #ccd0d4;
	border-radius: 6px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
	margin-bottom: 20px;
}

.sbogo-card-header {
	padding: 16px 20px;
	border-bottom: 1px solid #eee;
	display: flex;
	align-items: center;
	justify-content: space-between;
}

.sbogo-card-header h2 {
	margin: 0;
	font-size: 18px;
}

.sbogo-card-body {
	padding: 20px;
}

.sbogo-status-grid {
	display: grid;
	gap: 16px;
}

.sbogo-status-item {
	display: grid;
	grid-template-columns: 1fr 2fr;
	gap: 12px;
	align-items: center;
	padding: 12px 0;
	border-bottom: 1px solid #f1f1f1;
}

.sbogo-status-item:last-child {
	border-bottom: none;
}

.sbogo-status-item.sbogo-full-width {
	grid-template-columns: 1fr;
}

.sbogo-quick-actions,
.sbogo-help-links {
	display: flex;
	gap: 12px;
	flex-wrap: wrap;
	margin-top: 16px;
}

.sbogo-quick-links {
	display: flex;
	gap: 8px;
}

.sbogo-features-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
	gap: 12px;
	margin: 20px 0;
}

.sbogo-feature-item {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 14px;
}

.sbogo-feature-item .dashicons {
	color: #4CAF50;
	font-size: 16px;
}

.sbogo-warning-card {
	border-left: 4px solid #ffb900;
}

.sbogo-warning-content {
	display: flex;
	gap: 12px;
	align-items: flex-start;
}

.sbogo-warning-content .dashicons {
	color: #ffb900;
	font-size: 20px;
	margin-top: 2px;
}

@media (max-width: 1200px) {
	.sbogo-admin-content {
		grid-template-columns: 1fr;
	}
}

@media (max-width: 768px) {
	.sbogo-status-item {
		grid-template-columns: 1fr;
		text-align: left;
	}
	
	.sbogo-quick-actions,
	.sbogo-help-links {
		flex-direction: column;
	}
	
	.sbogo-features-grid {
		grid-template-columns: 1fr;
	}
}
</style>