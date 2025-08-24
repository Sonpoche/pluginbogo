<?php
/**
 * Public-facing functionality for Smart BOGO Suite
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public class
 */
class SBOGO_Public {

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
		// Cart messages - support for multilingual cart pages
		add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_message' ) );
		add_action( 'woocommerce_before_cart', array( $this, 'display_cart_message' ) );
		add_action( 'woocommerce_cart_contents', array( $this, 'display_cart_message_in_contents' ) );
		
		// Checkout messages - support for multilingual checkout pages  
		add_action( 'woocommerce_review_order_before_cart_contents', array( $this, 'display_checkout_message' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_checkout_message' ) );
		
		// Product page notices
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'display_product_bogo_notice' ), 25 );
		
		// Cart button text modification
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'modify_add_to_cart_text' ) );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'modify_add_to_cart_text' ) );
		
		// Additional hooks for better coverage
		add_action( 'wp_footer', array( $this, 'add_cart_message_fallback' ) );
	}

	/**
	 * Display cart message in cart contents (fallback)
	 */
	public function display_cart_message_in_contents() {
		// Only display once
		static $displayed = false;
		if ( $displayed ) {
			return;
		}
		$displayed = true;
		
		$this->display_cart_message();
	}

	/**
	 * Fallback method to ensure cart messages are displayed
	 */
	public function add_cart_message_fallback() {
		// Only on cart/checkout pages
		if ( ! $this->is_cart_or_checkout_page() ) {
			return;
		}
		
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Check if BOGO message already exists
			if ( $('.sbogo-cart-message').length === 0 ) {
				// Try to inject message in common cart locations
				var cartSelectors = [
					'.woocommerce-cart-form',
					'.cart_totals',
					'.woocommerce-checkout',
					'.shop_table.cart',
					'#cart-page',
					'.panier'
				];
				
				$.each(cartSelectors, function(i, selector) {
					var target = $(selector).first();
					if ( target.length > 0 ) {
						// Load cart message via AJAX
						$.post('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
							action: 'sbogo_get_cart_message',
							nonce: '<?php echo wp_create_nonce( 'sbogo_cart_message' ); ?>'
						}, function(response) {
							if ( response.success && response.data.html ) {
								target.before(response.data.html);
							}
						});
						return false; // Exit loop after first match
					}
				});
			}
		});
		</script>
		<?php
	}

	/**
	 * Check if current page is cart or checkout (multilingual)
	 */
	private function is_cart_or_checkout_page() {
		// Standard WordPress functions
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return true;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}

		// URL-based detection for multilingual sites
		$current_url = $_SERVER['REQUEST_URI'] ?? '';
		$cart_checkout_slugs = array(
			'cart', 'panier', 'carrito', 'carrello', 'warenkorb', 'winkelwagen',
			'checkout', 'commander', 'finalizar-compra', 'kasse', 'afrekenen'
		);
		
		foreach ( $cart_checkout_slugs as $slug ) {
			if ( strpos( $current_url, '/' . $slug ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Display BOGO message in cart
	 */
	public function display_cart_message() {
		if ( 'yes' !== get_option( 'sbogo_show_cart_message', 'yes' ) ) {
			return;
		}

		$status = SBOGO_Cart::get_bogo_status();
		
		if ( empty( $status['message'] ) ) {
			return;
		}

		$message_class = 'sbogo-cart-message';
		if ( isset( $status['eligible'] ) && $status['eligible'] ) {
			$message_class .= ' sbogo-success';
		} elseif ( isset( $status['close'] ) && $status['close'] ) {
			$message_class .= ' sbogo-almost';
		}

		?>
		<div class="<?php echo esc_attr( $message_class ); ?>">
			<div class="sbogo-message-content">
				<?php if ( isset( $status['eligible'] ) && $status['eligible'] ) : ?>
					<span class="sbogo-icon sbogo-icon-success">✓</span>
				<?php elseif ( isset( $status['close'] ) && $status['close'] ) : ?>
					<span class="sbogo-icon sbogo-icon-warning">!</span>
				<?php else : ?>
					<span class="sbogo-icon sbogo-icon-info">i</span>
				<?php endif; ?>
				
				<span class="sbogo-message-text">
					<?php echo wp_kses_post( $status['message'] ); ?>
				</span>

				<?php if ( ! isset( $status['eligible'] ) || ! $status['eligible'] ) : ?>
					<button type="button" class="sbogo-suggest-products" data-toggle="sbogo-suggestions">
						<?php esc_html_e( 'View Products', 'smart-bogo-suite' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( ! isset( $status['eligible'] ) || ! $status['eligible'] ) : ?>
			<div id="sbogo-product-suggestions" class="sbogo-suggestions-popup" style="display: none;">
				<?php $this->render_product_suggestions(); ?>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Display BOGO message in checkout
	 */
	public function display_checkout_message() {
		if ( 'yes' !== get_option( 'sbogo_show_checkout_message', 'yes' ) ) {
			return;
		}

		$status = SBOGO_Cart::get_bogo_status();
		
		if ( empty( $status['message'] ) || ! isset( $status['eligible'] ) || ! $status['eligible'] ) {
			return;
		}

		?>
		<div class="sbogo-checkout-message sbogo-success">
			<span class="sbogo-icon sbogo-icon-success">✓</span>
			<span class="sbogo-message-text">
				<?php echo wp_kses_post( $status['message'] ); ?>
			</span>
		</div>
		<?php
	}

	/**
	 * Display BOGO notice on product page
	 */
	public function display_product_bogo_notice() {
		global $product;

		if ( ! $product || ! SBOGO_Core::is_product_eligible( $product->get_id() ) ) {
			return;
		}

		$category_id = SBOGO_Core::get_selected_category();
		$category = get_term( $category_id, 'product_cat' );
		
		if ( ! $category ) {
			return;
		}

		?>
		<div class="sbogo-product-notice">
			<div class="sbogo-notice-content">
				<span class="sbogo-notice-icon">🎁</span>
				<div class="sbogo-notice-text">
					<strong><?php esc_html_e( 'BOGO Offer!', 'smart-bogo-suite' ); ?></strong>
					<p>
						<?php
						printf(
							/* translators: %s: category name */
							esc_html__( 'Buy 2 products from %s and get 1 FREE!', 'smart-bogo-suite' ),
							'<strong>' . esc_html( $category->name ) . '</strong>'
						);
						?>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Modify add to cart button text
	 */
	public function modify_add_to_cart_text( $text ) {
		global $product;

		if ( ! $product || ! SBOGO_Core::is_product_eligible( $product->get_id() ) ) {
			return $text;
		}

		// Check if product is already in cart
		$cart = WC()->cart;
		$product_in_cart = false;
		
		if ( $cart ) {
			foreach ( $cart->get_cart() as $cart_item ) {
				if ( $cart_item['product_id'] === $product->get_id() ) {
					$product_in_cart = true;
					break;
				}
			}
		}

		if ( $product_in_cart ) {
			return $text . ' ' . __( '(BOGO Active)', 'smart-bogo-suite' );
		}

		return $text;
	}

	/**
	 * Render product suggestions popup
	 */
	private function render_product_suggestions() {
		$products = SBOGO_Cart::get_eligible_products( 4 );
		
		if ( empty( $products ) ) {
			return;
		}

		?>
		<div class="sbogo-suggestions-content">
			<div class="sbogo-suggestions-header">
				<h3><?php esc_html_e( 'Add one more to get one FREE!', 'smart-bogo-suite' ); ?></h3>
				<button type="button" class="sbogo-close-suggestions">&times;</button>
			</div>
			
			<div class="sbogo-products-grid">
				<?php foreach ( $products as $product_data ) : ?>
					<div class="sbogo-product-item">
						<?php if ( $product_data['image'] ) : ?>
							<div class="sbogo-product-image">
								<img src="<?php echo esc_url( $product_data['image'] ); ?>" alt="<?php echo esc_attr( $product_data['name'] ); ?>" />
							</div>
						<?php endif; ?>
						
						<div class="sbogo-product-info">
							<h4 class="sbogo-product-title">
								<a href="<?php echo esc_url( $product_data['url'] ); ?>">
									<?php echo esc_html( $product_data['name'] ); ?>
								</a>
							</h4>
							<div class="sbogo-product-price">
								<?php echo wp_kses_post( $product_data['price'] ); ?>
							</div>
							<a href="<?php echo esc_url( $product_data['url'] ); ?>" class="button sbogo-view-product">
								<?php esc_html_e( 'View Product', 'smart-bogo-suite' ); ?>
							</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Display BOGO progress bar
	 */
	public function display_bogo_progress() {
		if ( ! SBOGO_Core::is_bogo_enabled() ) {
			return;
		}

		$status = SBOGO_Cart::get_bogo_status();
		$category_id = SBOGO_Core::get_selected_category();
		
		if ( ! $category_id ) {
			return;
		}

		$cart = WC()->cart;
		$eligible_count = 0;
		
		if ( $cart && ! $cart->is_empty() ) {
			foreach ( $cart->get_cart() as $cart_item ) {
				if ( has_term( $category_id, 'product_cat', $cart_item['product_id'] ) ) {
					$eligible_count += $cart_item['quantity'];
				}
			}
		}

		$progress = min( 100, ( $eligible_count / 2 ) * 100 );

		?>
		<div class="sbogo-progress-container">
			<div class="sbogo-progress-bar">
				<div class="sbogo-progress-fill" style="width: <?php echo esc_attr( $progress ); ?>%"></div>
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
		<?php
	}

	/**
	 * Get localized script data
	 */
	public static function get_localized_data() {
		return array(
			'ajax_url'     => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'sbogo_public_nonce' ),
			'currency'     => get_woocommerce_currency_symbol(),
			'is_cart'      => is_cart(),
			'is_checkout'  => is_checkout(),
			'messages'     => array(
				'loading'      => __( 'Loading...', 'smart-bogo-suite' ),
				'error'        => __( 'An error occurred. Please try again.', 'smart-bogo-suite' ),
				'added_to_cart' => __( 'Added to cart', 'smart-bogo-suite' ),
				'bogo_active'  => __( 'BOGO offer is now active!', 'smart-bogo-suite' ),
			),
		);
	}

	/**
	 * Add structured data for BOGO offers
	 */
	public function add_bogo_structured_data() {
		if ( ! is_product() ) {
			return;
		}

		global $product;
		
		if ( ! $product || ! SBOGO_Core::is_product_eligible( $product->get_id() ) ) {
			return;
		}

		$category_id = SBOGO_Core::get_selected_category();
		$category = get_term( $category_id, 'product_cat' );
		
		if ( ! $category ) {
			return;
		}

		$structured_data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Offer',
			'name'        => sprintf( 
				/* translators: %s: category name */
				__( 'Buy One Get One Free - %s', 'smart-bogo-suite' ), 
				$category->name 
			),
			'description' => sprintf(
				/* translators: %s: category name */
				__( 'Buy 2 products from %s category and get 1 absolutely free!', 'smart-bogo-suite' ),
				$category->name
			),
			'validFrom'   => date( 'Y-m-d' ),
			'category'    => $category->name,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $structured_data ) . '</script>';
	}
}