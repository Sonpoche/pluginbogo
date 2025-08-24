<?php
/**
 * Cart message template for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get BOGO status
$status = SBOGO_Cart::get_bogo_status();

// Don't show if no message or if disabled
if ( empty( $status['message'] ) || 'yes' !== get_option( 'sbogo_show_cart_message', 'yes' ) ) {
	return;
}

// Determine message class
$message_class = 'sbogo-cart-message';
if ( isset( $status['eligible'] ) && $status['eligible'] ) {
	$message_class .= ' sbogo-success';
} elseif ( isset( $status['close'] ) && $status['close'] ) {
	$message_class .= ' sbogo-almost';
} else {
	$message_class .= ' sbogo-info';
}

// Get icon based on status
$icon = 'i';
$icon_class = 'sbogo-icon-info';
if ( isset( $status['eligible'] ) && $status['eligible'] ) {
	$icon = '✓';
	$icon_class = 'sbogo-icon-success';
} elseif ( isset( $status['close'] ) && $status['close'] ) {
	$icon = '!';
	$icon_class = 'sbogo-icon-warning';
}
?>

<div class="<?php echo esc_attr( $message_class ); ?>" role="alert" aria-live="polite">
	<div class="sbogo-message-content">
		<span class="sbogo-icon <?php echo esc_attr( $icon_class ); ?>" aria-hidden="true">
			<?php echo esc_html( $icon ); ?>
		</span>
		
		<span class="sbogo-message-text">
			<?php echo wp_kses_post( $status['message'] ); ?>
		</span>

		<?php if ( ! isset( $status['eligible'] ) || ! $status['eligible'] ) : ?>
			<button type="button" 
					class="sbogo-suggest-products" 
					data-toggle="sbogo-suggestions"
					aria-controls="sbogo-product-suggestions"
					aria-expanded="false">
				<?php esc_html_e( 'View Products', 'smart-bogo-suite' ); ?>
			</button>
		<?php endif; ?>
	</div>

	<?php if ( ! isset( $status['eligible'] ) || ! $status['eligible'] ) : ?>
		<!-- Progress indicator -->
		<div class="sbogo-progress-container" aria-hidden="true">
			<?php
			// Calculate progress
			$category_id = SBOGO_Core::get_selected_category();
			$eligible_count = 0;
			
			if ( $category_id && WC()->cart && ! WC()->cart->is_empty() ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					if ( has_term( $category_id, 'product_cat', $cart_item['product_id'] ) ) {
						$eligible_count += $cart_item['quantity'];
					}
				}
			}
			
			$progress = min( 100, ( $eligible_count / 2 ) * 100 );
			?>
			<div class="sbogo-progress-bar">
				<div class="sbogo-progress-fill" 
					 style="width: <?php echo esc_attr( $progress ); ?>%"
					 role="progressbar"
					 aria-valuenow="<?php echo esc_attr( $progress ); ?>"
					 aria-valuemin="0"
					 aria-valuemax="100">
				</div>
			</div>
			<div class="sbogo-progress-text">
				<?php
				if ( $eligible_count >= 2 ) {
					esc_html_e( 'BOGO offer active!', 'smart-bogo-suite' );
				} elseif ( 1 === $eligible_count ) {
					esc_html_e( 'Add 1 more item for BOGO!', 'smart-bogo-suite' );
				} else {
					esc_html_e( 'Add 2 items for BOGO offer', 'smart-bogo-suite' );
				}
				?>
			</div>
		</div>
	<?php endif; ?>
</div>

<?php if ( ! isset( $status['eligible'] ) || ! $status['eligible'] ) : ?>
	<!-- Product suggestions popup placeholder -->
	<div id="sbogo-product-suggestions" 
		 class="sbogo-suggestions-popup" 
		 style="display: none;"
		 role="dialog"
		 aria-labelledby="sbogo-suggestions-title"
		 aria-modal="true">
		<!-- Content will be loaded via AJAX -->
	</div>
<?php endif; ?>