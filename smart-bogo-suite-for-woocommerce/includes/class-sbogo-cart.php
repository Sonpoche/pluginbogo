<?php
/**
 * Cart functionality for BOGO offers
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart class
 */
class SBOGO_Cart {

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
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_bogo_discount' ), 10, 1 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'display_free_price' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'add_free_badge' ), 10, 3 );
		add_action( 'woocommerce_cart_updated', array( $this, 'clear_bogo_cache' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'clear_bogo_cache' ) );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'clear_bogo_cache' ) );
		
		// Remove default WooCommerce "You save" messages and price formatting for BOGO items
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'modify_cart_item_subtotal' ), 10, 3 );
		
		// Hide WooCommerce automatic savings display
		add_action( 'woocommerce_before_cart', array( $this, 'hide_wc_savings_display' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'hide_wc_savings_display' ) );
	}

	/**
	 * Hide WooCommerce savings display for BOGO items
	 */
	public function hide_wc_savings_display() {
		?>
		<style>
		/* Style inspiré du plugin promo-113 qui fonctionne */
		.sbogo-free-label {
			background: #e74c3c;
			color: #fff;
			padding: 3px 10px;
			border-radius: 15px;
			font-size: 12px;
			font-weight: bold;
			margin-right: 10px;
			display: inline-block;
			text-transform: uppercase;
		}
		
		/* Masquer les éléments WooCommerce qui causent problème */
		.cart_item:has(.sbogo-free-label) .woocommerce-Price-amount:not(:has(.sbogo-free-label)),
		.cart_item:has(.sbogo-free-label) ins,
		.cart_item:has(.sbogo-free-label) .amount:first-child,
		.woocommerce-cart-form .cart_item:has(.sbogo-free-quantity) .wc-savings,
		.woocommerce-cart-form .cart_item:has(.sbogo-is-free) .wc-savings {
			display: none !important;
		}
		
		/* Forcer le masquage du prix calculé automatiquement */
		.cart_item td.product-price .woocommerce-Price-amount:first-of-type {
			display: none !important;
		}
		
		/* Afficher seulement notre label GRATUIT */
		.cart_item td.product-price .sbogo-free-label {
			display: inline-block !important;
		}
		
		/* Style pour les lignes avec articles gratuits */
		.cart_item:has(.sbogo-free-label) {
			background: linear-gradient(to right, rgba(231, 76, 60, 0.03), rgba(231, 76, 60, 0.01)) !important;
			border-left: 3px solid #e74c3c;
		}
		
		.sbogo-free-badge {
			background: #27ae60;
			color: white;
			padding: 2px 6px;
			border-radius: 3px;
			font-size: 0.7em;
			text-transform: uppercase;
			margin-left: 8px;
		}
		</style>
		<?php
	}

	/**
	 * Apply BOGO discount to cart
	 */
	public function apply_bogo_discount( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		if ( ! SBOGO_Core::is_bogo_enabled() ) {
			return;
		}

		$category_id = SBOGO_Core::get_selected_category();
		if ( ! $category_id ) {
			return;
		}

		// Reset any previous BOGO modifications
		$this->reset_cart_bogo_data( $cart );

		// Get eligible items grouped by product
		$eligible_products = $this->get_eligible_products_with_quantities( $cart, $category_id );
		
		if ( empty( $eligible_products ) ) {
			return;
		}

		// Apply BOGO logic
		$this->apply_smart_bogo_logic( $eligible_products );
	}

	/**
	 * Get eligible products grouped by product ID with their quantities
	 */
	private function get_eligible_products_with_quantities( $cart, $category_id ) {
		$products = array();

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$product_id = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
			
			// Check if product is in eligible category
			if ( has_term( $category_id, 'product_cat', $cart_item['product_id'] ) ) {
				$products[] = array(
					'cart_key'   => $cart_item_key,
					'product_id' => $product_id,
					'quantity'   => $cart_item['quantity'],
					'price'      => floatval( $cart_item['data']->get_price() ),
					'data'       => $cart_item['data'],
					'cart_item'  => $cart_item,
				);
			}
		}

		return $products;
	}

	/**
	 * Apply smart BOGO logic: quantities OR different products
	 */
	private function apply_smart_bogo_logic( $products ) {
		// Strategy 1: Calculate free items based on quantities of each product
		$quantity_free_items = $this->calculate_quantity_based_free_items( $products );
		
		// Strategy 2: Calculate free items based on different products (cheapest free)
		$product_free_items = $this->calculate_product_based_free_items( $products );
		
		// Choose the strategy that gives the most free items to customer
		if ( $quantity_free_items['total_free'] >= $product_free_items['total_free'] ) {
			$this->apply_quantity_based_bogo( $quantity_free_items['items'] );
		} else {
			$this->apply_product_based_bogo( $product_free_items['items'] );
		}
	}

	/**
	 * Calculate free items based on quantities (VERSION FREE: max 1 free per product type)
	 */
	private function calculate_quantity_based_free_items( $products ) {
		$free_items = array();
		$total_free = 0;

		foreach ( $products as $product ) {
			// VERSION FREE: Only 1+1=2, so max 1 free item per product
			$free_quantity = $product['quantity'] >= 2 ? 1 : 0;
			
			if ( $free_quantity > 0 ) {
				$free_items[] = array(
					'type'          => 'quantity',
					'cart_key'      => $product['cart_key'],
					'product_id'    => $product['product_id'],
					'free_quantity' => $free_quantity,
					'total_quantity'=> $product['quantity'],
					'price'         => $product['price'],
					'data'          => $product['data'],
				);
				$total_free += $free_quantity;
			}
		}

		return array(
			'items'      => $free_items,
			'total_free' => $total_free,
		);
	}

	/**
	 * Calculate free items based on different products (cheapest free)
	 */
	private function calculate_product_based_free_items( $products ) {
		// Group by unique products (ignore quantities for this calculation)
		$unique_products = array();
		$seen_products = array();

		foreach ( $products as $product ) {
			if ( ! in_array( $product['product_id'], $seen_products ) ) {
				$unique_products[] = $product;
				$seen_products[] = $product['product_id'];
			}
		}

		if ( count( $unique_products ) < 2 ) {
			return array( 'items' => array(), 'total_free' => 0 );
		}

		// Sort by price (cheapest first)
		usort( $unique_products, function( $a, $b ) {
			return $a['price'] <=> $b['price'];
		});

		// Make the cheapest product completely free
		$cheapest = $unique_products[0];
		
		return array(
			'items' => array(
				array(
					'type'       => 'product',
					'cart_key'   => $cheapest['cart_key'],
					'product_id' => $cheapest['product_id'],
					'price'      => $cheapest['price'],
					'data'       => $cheapest['data'],
				)
			),
			'total_free' => 1,
		);
	}

	/**
	 * Apply quantity-based BOGO (partial quantities free)
	 */
	private function apply_quantity_based_bogo( $free_items ) {
		foreach ( $free_items as $item ) {
			$cart_key = $item['cart_key'];
			$free_qty = $item['free_quantity'];
			$total_qty = $item['total_quantity'];
			$original_price = $item['price'];
			
			// Calculate new price: only paid quantities count
			$paid_qty = $total_qty - $free_qty;
			$new_price = $paid_qty > 0 ? ( $original_price * $paid_qty ) / $total_qty : 0;
			
			// Apply new price and prevent WooCommerce from showing savings
			$item['data']->set_price( $new_price );
			$item['data']->set_regular_price( $new_price ); // Prevent savings calculation
			$item['data']->set_sale_price( '' ); // Remove sale price to avoid confusion
			
			// Mark cart item with BOGO data
			WC()->cart->cart_contents[ $cart_key ]['sbogo_free_quantity'] = $free_qty;
			WC()->cart->cart_contents[ $cart_key ]['sbogo_paid_quantity'] = $paid_qty;
			WC()->cart->cart_contents[ $cart_key ]['sbogo_original_price'] = $original_price;
			WC()->cart->cart_contents[ $cart_key ]['sbogo_type'] = 'quantity';

			SBOGO_Core::log_bogo_activity( 'Quantity-based BOGO applied', array(
				'product_id' => $item['product_id'],
				'free_quantity' => $free_qty,
				'paid_quantity' => $paid_qty,
				'original_price' => $original_price,
				'new_price' => $new_price,
			));
		}
	}

	/**
	 * Apply product-based BOGO (entire product free)
	 */
	private function apply_product_based_bogo( $free_items ) {
		foreach ( $free_items as $item ) {
			$cart_key = $item['cart_key'];
			$original_price = $item['price'];
			
			// Make entire product free and prevent WooCommerce savings display
			$item['data']->set_price( 0 );
			$item['data']->set_regular_price( 0 ); // Prevent savings calculation
			$item['data']->set_sale_price( '' ); // Remove sale price
			
			// Mark cart item as completely free
			WC()->cart->cart_contents[ $cart_key ]['sbogo_is_free'] = true;
			WC()->cart->cart_contents[ $cart_key ]['sbogo_original_price'] = $original_price;
			WC()->cart->cart_contents[ $cart_key ]['sbogo_type'] = 'product';

			SBOGO_Core::log_bogo_activity( 'Product-based BOGO applied', array(
				'product_id' => $item['product_id'],
				'original_price' => $original_price,
			));
		}
	}

	/**
	 * Reset previous BOGO data
	 */
	private function reset_cart_bogo_data( $cart ) {
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			// Remove all BOGO flags
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_is_free'] );
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_free_quantity'] );
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_paid_quantity'] );
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_original_price'] );
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_type'] );
		}
	}

	/**
	 * Display free price in cart
	 */
	public function display_free_price( $price, $cart_item, $cart_item_key ) {
		// Check for product-based BOGO (entire product free)
		if ( isset( $cart_item['sbogo_is_free'] ) && $cart_item['sbogo_is_free'] ) {
			return '<span class="sbogo-free-label">GRATUIT</span> <del>' . wc_price( $cart_item['sbogo_original_price'] ) . '</del>';
		}
		
		// Check for quantity-based BOGO (partial quantities free)
		if ( isset( $cart_item['sbogo_free_quantity'] ) && $cart_item['sbogo_free_quantity'] > 0 ) {
			$free_qty = $cart_item['sbogo_free_quantity'];
			$paid_qty = $cart_item['sbogo_paid_quantity'];
			$original_price = $cart_item['sbogo_original_price'];
			
			if ( $paid_qty > 0 && $free_qty > 0 ) {
				// Cas: quantité mixte (ex: 2 articles dont 1 gratuit)
				return '<span class="sbogo-free-label">' . $free_qty . ' GRATUIT</span>';
			} elseif ( $free_qty > 0 ) {
				// Cas: tout gratuit
				return '<span class="sbogo-free-label">GRATUIT</span> <del>' . wc_price( $original_price ) . '</del>';
			}
		}
		
		return $price;
	}

	/**
	 * Add free badge to product name
	 */
	public function add_free_badge( $name, $cart_item, $cart_item_key ) {
		$badge_text = get_option( 'sbogo_free_product_label', __( 'GRATUIT', 'smart-bogo-suite' ) );
		
		// Check for any type of BOGO
		if ( ( isset( $cart_item['sbogo_is_free'] ) && $cart_item['sbogo_is_free'] ) || 
			 ( isset( $cart_item['sbogo_free_quantity'] ) && $cart_item['sbogo_free_quantity'] > 0 ) ) {
			$name .= ' <span class="sbogo-free-badge">' . esc_html( $badge_text ) . '</span>';
		}
		
		return $name;
	}

	/**
	 * Modify cart item subtotal to remove confusing "You save" messages
	 */
	public function modify_cart_item_subtotal( $subtotal, $cart_item, $cart_item_key ) {
		// For BOGO items, show clean subtotal without "You save" messages
		if ( isset( $cart_item['sbogo_is_free'] ) && $cart_item['sbogo_is_free'] ) {
			// Product completely free
			return '<span class="sbogo-free-subtotal">' . wc_price( 0 ) . ' <span class="sbogo-free-label">' . esc_html__( 'GRATUIT', 'smart-bogo-suite' ) . '</span></span>';
		}
		
		if ( isset( $cart_item['sbogo_free_quantity'] ) && $cart_item['sbogo_free_quantity'] > 0 ) {
			// Quantity-based BOGO
			$paid_qty = $cart_item['sbogo_paid_quantity'];
			$original_price = $cart_item['sbogo_original_price'];
			$subtotal_amount = $paid_qty * $original_price;
			
			return wc_price( $subtotal_amount );
		}
		
		return $subtotal;
	}

	/**
	 * Get current BOGO status for cart
	 */
	public static function get_bogo_status() {
		if ( ! SBOGO_Core::is_bogo_enabled() ) {
			return array(
				'eligible' => false,
				'message'  => '',
			);
		}

		$category_id = SBOGO_Core::get_selected_category();
		if ( ! $category_id ) {
			return array(
				'eligible' => false,
				'message'  => __( 'No BOGO category selected.', 'smart-bogo-suite' ),
			);
		}

		$cart = WC()->cart;
		if ( $cart->is_empty() ) {
			return array(
				'eligible' => false,
				'message'  => __( 'Your cart is empty.', 'smart-bogo-suite' ),
			);
		}

		// Analyze cart for BOGO eligibility (VERSION FREE limits)
		$eligible_items = array();
		$distinct_products = array();
		$has_free_items = false;
		$total_eligible_qty = 0;
		
		foreach ( $cart->get_cart() as $cart_item ) {
			if ( has_term( $category_id, 'product_cat', $cart_item['product_id'] ) ) {
				$product_id = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
				$eligible_items[] = $cart_item;
				$distinct_products[ $product_id ] = $cart_item;
				$total_eligible_qty += $cart_item['quantity'];
				
				// Check if this item has BOGO applied
				if ( ( isset( $cart_item['sbogo_is_free'] ) && $cart_item['sbogo_is_free'] ) ||
					 ( isset( $cart_item['sbogo_free_quantity'] ) && $cart_item['sbogo_free_quantity'] > 0 ) ) {
					$has_free_items = true;
				}
			}
		}

		$product_count = count( $distinct_products );
		$category = get_term( $category_id, 'product_cat' );
		$category_name = $category ? $category->name : __( 'selected category', 'smart-bogo-suite' );

		if ( 0 === count( $eligible_items ) ) {
			return array(
				'eligible' => false,
				'message'  => sprintf(
					/* translators: %s: category name */
					__( 'Add items from %s to activate BOGO offer!', 'smart-bogo-suite' ),
					$category_name
				),
			);
		}

		// VERSION FREE: Calculate max 1 free item total
		$can_get_free = false;
		
		// Check if any single product has 2+ quantity (quantity-based BOGO)
		foreach ( $distinct_products as $product_id => $cart_item ) {
			if ( $cart_item['quantity'] >= 2 ) {
				$can_get_free = true;
				break;
			}
		}
		
		// OR check if 2+ different products (product-based BOGO)
		if ( ! $can_get_free && $product_count >= 2 ) {
			$can_get_free = true;
		}

		if ( ! $can_get_free ) {
			if ( 1 === $product_count && $total_eligible_qty === 1 ) {
				return array(
					'eligible' => false,
					'close'    => true,
					'message'  => sprintf(
						/* translators: %s: category name */
						__( 'Add one more item from %s to get one FREE!', 'smart-bogo-suite' ),
						$category_name
					),
				);
			} else {
				return array(
					'eligible' => false,
					'message'  => sprintf(
						/* translators: %s: category name */
						__( 'Add more items from %s for BOGO offers!', 'smart-bogo-suite' ),
						$category_name
					),
				);
			}
		}

		// BOGO is applicable (VERSION FREE: always just 1 free item max)
		if ( $has_free_items ) {
			return array(
				'eligible' => true,
				'message'  => __( 'Great! You got 1 FREE item in your cart!', 'smart-bogo-suite' ),
			);
		} else {
			return array(
				'eligible' => false,
				'close'    => true,
				'message'  => __( 'BOGO offer will be applied: Buy one, get one FREE!', 'smart-bogo-suite' ),
			);
		}
	}

	/**
	 * Clear BOGO cache
	 */
	public function clear_bogo_cache() {
		delete_transient( 'sbogo_cart_status_' . get_current_user_id() );
	}

	/**
	 * Get eligible products for current category
	 */
	public static function get_eligible_products( $limit = 4 ) {
		$category_id = SBOGO_Core::get_selected_category();
		if ( ! $category_id ) {
			return array();
		}

		$products = get_posts( array(
			'post_type'      => 'product',
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_id,
				),
			),
			'meta_query'     => array(
				array(
					'key'     => '_stock_status',
					'value'   => 'instock',
				),
			),
		));

		$product_data = array();
		foreach ( $products as $product_post ) {
			$product = wc_get_product( $product_post->ID );
			if ( $product && $product->is_purchasable() ) {
				$product_data[] = array(
					'id'    => $product->get_id(),
					'name'  => $product->get_name(),
					'price' => $product->get_price_html(),
					'url'   => get_permalink( $product->get_id() ),
					'image' => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ),
				);
			}
		}

		return $product_data;
	}

	/**
	 * Remove BOGO data from cart item
	 */
	public static function remove_bogo_data( $cart_item_key ) {
		if ( isset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_is_free'] ) ) {
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_is_free'] );
		}
		if ( isset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_free_quantity'] ) ) {
			unset( WC()->cart->cart_contents[ $cart_item_key ]['sbogo_free_quantity'] );
		}
	}

	/**
	 * Validate cart for BOGO rules
	 */
	public function validate_bogo_cart() {
		if ( ! SBOGO_Core::is_bogo_enabled() ) {
			return true;
		}

		$cart = WC()->cart;
		if ( $cart->is_empty() ) {
			return true;
		}

		// Prevent abuse: check for suspicious quantities
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( $cart_item['quantity'] > 100 ) {
				wc_add_notice(
					__( 'Quantity limit exceeded for BOGO offer.', 'smart-bogo-suite' ),
					'error'
				);
				return false;
			}
		}

		return true;
	}
}