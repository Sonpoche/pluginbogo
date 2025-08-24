<?php
/**
 * Checkout notice template for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Don't show if disabled
if ( 'yes' !== get_option( 'sbogo_show_checkout_message', 'yes' ) ) {
	return;
}

// Get BOGO status
$status = SBOGO_Cart::get_bogo_status();

// Only show if BOGO is active
if ( ! isset( $status['eligible'] ) || ! $status['eligible'] || empty( $status['message'] ) ) {
	return;
}

// Count free items in cart
$free_items_count = 0;
$free_items_value = 0;

if ( WC()->cart && ! WC()->cart->is_empty() ) {
	foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
		if ( isset( $cart_item['sbogo_free_item'] ) && $cart_item['sbogo_free_item'] ) {
			$free_items_count += $cart_item['quantity'];
			// Get original price for display
			$product = $cart_item['data'];
			if ( method_exists( $product, 'get_regular_price' ) ) {
				$free_items_value += floatval( $product->get_regular_price() ) * $cart_item['quantity'];
			}
		}
	}
}
?>

<div class="sbogo-checkout-notice sbogo-success" role="alert" aria-live="polite">
	<div class="sbogo-checkout-content">
		<span class="sbogo-icon sbogo-icon-success" aria-hidden="true">✓</span>
		
		<div class="sbogo-checkout-text">
			<strong class="sbogo-checkout-title">
				<?php esc_html_e( 'BOGO Offer Applied!', 'smart-bogo-suite' ); ?>
			</strong>
			
			<p class="sbogo-checkout-message">
				<?php echo wp_kses_post( $status['message'] ); ?>
			</p>
			
			<?php if ( $free_items_count > 0 && $free_items_value > 0 ) : ?>
				<div class="sbogo-checkout-savings">
					<?php
					printf(
						/* translators: 1: number of free items, 2: savings amount */
						_n(
							'You saved %2$s on %1$d free item!',
							'You saved %2$s on %1$d free items!',
							$free_items_count,
							'smart-bogo-suite'
						),
						$free_items_count,
						wc_price( $free_items_value )
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	</div>
	
	<?php
	// Show BOGO details
	$category_id = SBOGO_Core::get_selected_category();
	$category = $category_id ? get_term( $category_id, 'product_cat' ) : null;
	?>
	
	<?php if ( $category ) : ?>
		<div class="sbogo-checkout-details">
			<small class="sbogo-offer-details">
				<?php
				printf(
					/* translators: %s: category name */
					esc_html__( 'Offer: Buy 2 or more items from %s and get the cheapest one free.', 'smart-bogo-suite' ),
					'<strong>' . esc_html( $category->name ) . '</strong>'
				);
				?>
			</small>
		</div>
	<?php endif; ?>
</div>

<style>
/* Checkout notice specific styles */
.sbogo-checkout-notice {
	background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
	border: 2px solid #c3e6cb;
	border-radius: 8px;
	padding: 16px;
	margin: 16px 0;
	box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
	color: #155724;
}

.sbogo-checkout-content {
	display: flex;
	align-items: flex-start;
	gap: 12px;
}

.sbogo-checkout-text {
	flex: 1;
}

.sbogo-checkout-title {
	font-size: 16px;
	margin: 0 0 8px 0;
	display: block;
	color: #0d4820;
}

.sbogo-checkout-message {
	margin: 0 0 8px 0;
	font-size: 14px;
	line-height: 1.4;
}

.sbogo-checkout-savings {
	background: rgba(21, 87, 36, 0.1);
	padding: 8px 12px;
	border-radius: 4px;
	font-weight: 600;
	font-size: 14px;
	margin-top: 8px;
}

.sbogo-checkout-details {
	margin-top: 12px;
	padding-top: 12px;
	border-top: 1px solid rgba(21, 87, 36, 0.2);
}

.sbogo-offer-details {
	color: #0d4820;
	font-size: 12px;
	line-height: 1.3;
}

.sbogo-icon-success {
	background: #28a745;
	color: white;
	width: 24px;
	height: 24px;
	border-radius: 50%;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 14px;
	font-weight: bold;
	flex-shrink: 0;
	margin-top: 2px;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
	.sbogo-checkout-notice {
		padding: 12px;
		margin: 12px 0;
	}
	
	.sbogo-checkout-content {
		flex-direction: column;
		align-items: center;
		text-align: center;
		gap: 8px;
	}
	
	.sbogo-checkout-title {
		font-size: 15px;
	}
	
	.sbogo-checkout-message {
		font-size: 13px;
	}
}

/* Print styles */
@media print {
	.sbogo-checkout-notice {
		background: white !important;
		border: 1px solid #333 !important;
		box-shadow: none !important;
	}
	
	.sbogo-icon-success {
		background: #333 !important;
	}
}

/* High contrast mode */
@media (prefers-contrast: high) {
	.sbogo-checkout-notice {
		border-width: 3px;
		border-color: #155724;
	}
	
	.sbogo-checkout-savings {
		border: 1px solid #155724;
	}
}
</style>