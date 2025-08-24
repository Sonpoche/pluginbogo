<?php
/**
 * Product suggestions popup template
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get suggested products
$products = isset( $products ) ? $products : SBOGO_Cart::get_eligible_products( 4 );

if ( empty( $products ) ) {
	return;
}

$category_id = SBOGO_Core::get_selected_category();
$category = $category_id ? get_term( $category_id, 'product_cat' ) : null;
$category_name = $category ? $category->name : __( 'eligible products', 'smart-bogo-suite' );
?>

<div class="sbogo-suggestions-content">
	<div class="sbogo-suggestions-header">
		<h3 id="sbogo-suggestions-title">
			<?php
			printf(
				/* translators: %s: category name */
				esc_html__( 'Add one more %s to get one FREE!', 'smart-bogo-suite' ),
				esc_html( $category_name )
			);
			?>
		</h3>
		<button type="button" 
				class="sbogo-close-suggestions" 
				aria-label="<?php esc_attr_e( 'Close suggestions popup', 'smart-bogo-suite' ); ?>">
			<span aria-hidden="true">&times;</span>
		</button>
	</div>
	
	<div class="sbogo-products-grid" role="grid">
		<?php foreach ( $products as $index => $product_data ) : ?>
			<div class="sbogo-product-item" 
				 role="gridcell" 
				 tabindex="0"
				 aria-describedby="sbogo-product-<?php echo esc_attr( $index ); ?>-desc">
				
				<?php if ( ! empty( $product_data['image'] ) ) : ?>
					<div class="sbogo-product-image">
						<img src="<?php echo esc_url( $product_data['image'] ); ?>" 
							 alt="<?php echo esc_attr( $product_data['name'] ); ?>"
							 loading="lazy"
							 decoding="async" />
					</div>
				<?php endif; ?>
				
				<div class="sbogo-product-info">
					<h4 class="sbogo-product-title">
						<a href="<?php echo esc_url( $product_data['url'] ); ?>"
						   aria-describedby="sbogo-product-<?php echo esc_attr( $index ); ?>-desc">
							<?php echo esc_html( $product_data['name'] ); ?>
						</a>
					</h4>
					
					<div class="sbogo-product-price" 
						 id="sbogo-product-<?php echo esc_attr( $index ); ?>-desc">
						<?php echo wp_kses_post( $product_data['price'] ); ?>
					</div>
					
					<div class="sbogo-product-actions">
						<a href="<?php echo esc_url( $product_data['url'] ); ?>" 
						   class="button sbogo-view-product"
						   aria-label="<?php
								printf(
									/* translators: %s: product name */
									esc_attr__( 'View %s product page', 'smart-bogo-suite' ),
									esc_attr( $product_data['name'] )
								);
								?>">
							<?php esc_html_e( 'View Product', 'smart-bogo-suite' ); ?>
						</a>
						
						<?php if ( isset( $product_data['add_to_cart_url'] ) ) : ?>
							<a href="<?php echo esc_url( $product_data['add_to_cart_url'] ); ?>" 
							   class="button sbogo-quick-add alt"
							   data-product-id="<?php echo esc_attr( $product_data['id'] ); ?>"
							   data-quantity="1"
							   aria-label="<?php
									printf(
										/* translators: %s: product name */
										esc_attr__( 'Add %s to cart', 'smart-bogo-suite' ),
										esc_attr( $product_data['name'] )
									);
									?>">
								<?php esc_html_e( 'Add to Cart', 'smart-bogo-suite' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
				
				<?php if ( isset( $product_data['on_sale'] ) && $product_data['on_sale'] ) : ?>
					<span class="sbogo-sale-badge" aria-label="<?php esc_attr_e( 'On sale', 'smart-bogo-suite' ); ?>">
						<?php esc_html_e( 'Sale!', 'smart-bogo-suite' ); ?>
					</span>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	
	<?php if ( $category ) : ?>
		<div class="sbogo-suggestions-footer">
			<p class="sbogo-category-info">
				<?php
				printf(
					/* translators: %s: category name */
					esc_html__( 'All items from %s category qualify for this offer.', 'smart-bogo-suite' ),
					'<strong>' . esc_html( $category->name ) . '</strong>'
				);
				?>
			</p>
			
			<a href="<?php echo esc_url( get_term_link( $category ) ); ?>" 
			   class="sbogo-view-all-link">
				<?php
				printf(
					/* translators: %s: category name */
					esc_html__( 'View all %s products', 'smart-bogo-suite' ),
					esc_html( $category->name )
				);
				?>
				<span aria-hidden="true"> →</span>
			</a>
		</div>
	<?php endif; ?>
</div>

<style>
/* Popup specific styles */
.sbogo-suggestions-popup {
	position: fixed;
	top: 0;
	left: 0;
	width: 100%;
	height: 100%;
	background: rgba(0, 0, 0, 0.6);
	z-index: 999999;
	display: flex;
	align-items: center;
	justify-content: center;
	padding: 20px;
	box-sizing: border-box;
}

.sbogo-suggestions-content {
	background: #fff;
	border-radius: 8px;
	box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
	max-width: 800px;
	width: 100%;
	max-height: 90vh;
	overflow-y: auto;
	position: relative;
}

.sbogo-sale-badge {
	position: absolute;
	top: 8px;
	right: 8px;
	background: #ff4757;
	color: white;
	padding: 4px 8px;
	border-radius: 4px;
	font-size: 10px;
	font-weight: bold;
	text-transform: uppercase;
}

.sbogo-product-actions {
	display: flex;
	gap: 8px;
	margin-top: 8px;
}

.sbogo-product-actions .button {
	flex: 1;
	text-align: center;
	font-size: 12px;
	padding: 6px 12px;
}

.sbogo-suggestions-footer {
	padding: 16px 20px;
	border-top: 1px solid #eee;
	background: #f8f9fa;
	text-align: center;
}

.sbogo-category-info {
	margin: 0 0 12px 0;
	font-size: 14px;
	color: #666;
}

.sbogo-view-all-link {
	color: var(--sbogo-primary-color, #e74c3c);
	text-decoration: none;
	font-weight: 600;
}

.sbogo-view-all-link:hover {
	text-decoration: underline;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
	.sbogo-suggestions-popup {
		padding: 10px;
	}
	
	.sbogo-products-grid {
		grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
	}
	
	.sbogo-product-actions {
		flex-direction: column;
	}
}
</style>