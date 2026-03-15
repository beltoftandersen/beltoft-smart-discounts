<?php
/**
 * Product-level price filter hooks.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Discount;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Logging\Logger;
use BeltoftSmartDiscounts\Rule\Repository;

class ProductDiscount {

	/**
	 * Recursion guard.
	 *
	 * @var bool
	 */
	private static $in_filter = false;

	/**
	 * Guard cart price adjustments from re-entry.
	 *
	 * @var bool
	 */
	private static $in_cart_adjustment = false;

	/**
	 * Per-request base prices keyed by cart item key.
	 *
	 * @var array
	 */
	private static $cart_base_prices = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		/* Simple products */
		add_filter( 'woocommerce_product_get_price', array( __CLASS__, 'filter_price' ), 20, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( __CLASS__, 'filter_sale_price' ), 20, 2 );

		/* Variations */
		add_filter( 'woocommerce_product_variation_get_price', array( __CLASS__, 'filter_price' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_sale_price', array( __CLASS__, 'filter_sale_price' ), 20, 2 );

		/* Variable product price range */
		add_filter( 'woocommerce_variation_prices_price', array( __CLASS__, 'filter_variation_prices' ), 20, 3 );
		add_filter( 'woocommerce_variation_prices_sale_price', array( __CLASS__, 'filter_variation_prices' ), 20, 3 );

		/* Strikethrough price HTML */
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'filter_price_html' ), 20, 2 );

		/* Cart quantity-aware pricing */
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_cart_item_discounts' ), 30 );

		/* Cart strikethrough price display */
		add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'filter_cart_item_price' ), 20, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( __CLASS__, 'filter_cart_item_subtotal' ), 20, 3 );

		/* Product rule usage tracking */
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'store_line_item_meta' ), 10, 4 );
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'store_order_meta' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'finalize_usage_log' ) );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'finalize_usage_log' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'finalize_usage_log' ) );
	}

	/**
	 * Filter the product price.
	 *
	 * @param string      $price   Current price.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_price( $price, $product ) {
		if ( self::$in_filter || '' === $price || self::is_cart_context() ) {
			return $price;
		}

		self::$in_filter = true;

		$discounted = self::get_discounted_price( $product, (float) $price );

		self::$in_filter = false;

		return $discounted;
	}

	/**
	 * Filter the sale price to make WC treat the product as "on sale".
	 *
	 * @param string      $sale_price Current sale price.
	 * @param \WC_Product $product    Product object.
	 * @return string
	 */
	public static function filter_sale_price( $sale_price, $product ) {
		if ( self::$in_filter || self::is_cart_context() ) {
			return $sale_price;
		}

		self::$in_filter = true;

		$base_price = (float) $product->get_price( 'edit' );
		if ( $base_price <= 0 ) {
			$base_price = (float) $product->get_regular_price();
		}
		if ( $base_price <= 0 ) {
			self::$in_filter = false;
			return $sale_price;
		}

		$discounted = self::get_discounted_price( $product, $base_price, 1 );

		self::$in_filter = false;

		if ( (float) $discounted < $base_price ) {
			return $discounted;
		}

		return $sale_price;
	}

	/**
	 * Filter variation prices for variable product price range.
	 *
	 * @param string      $price     Current price.
	 * @param \WC_Product $variation Variation object.
	 * @param \WC_Product $product   Parent product.
	 * @return string
	 */
	public static function filter_variation_prices( $price, $variation, $product ) {
		if ( self::$in_filter || '' === $price || self::is_cart_context() ) {
			return $price;
		}

		self::$in_filter = true;

		$discounted = self::get_discounted_price( $variation, (float) $price );

		self::$in_filter = false;

		return $discounted;
	}

	/**
	 * Add strikethrough HTML when a discount applies.
	 *
	 * @param string      $html    Current price HTML.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_price_html( $html, $product ) {
		if ( self::$in_filter || self::is_cart_context() ) {
			return $html;
		}

		self::$in_filter = true;

		$base_price = (float) $product->get_price( 'edit' );
		if ( $base_price <= 0 ) {
			self::$in_filter = false;
			return $html;
		}

		$discounted = (float) self::get_discounted_price( $product, $base_price, 1 );

		self::$in_filter = false;

		if ( $discounted < $base_price ) {
			$html = wc_format_sale_price( $base_price, $discounted ) . $product->get_price_suffix();
		}

		return $html;
	}

	/**
	 * Calculate the discounted price for a product.
	 *
	 * @param \WC_Product $product  Product object.
	 * @param float       $price    Original price.
	 * @param int         $quantity Item quantity.
	 * @return string
	 */
	private static function get_discounted_price( $product, $price, $quantity = 1 ) {
		$product_id   = $product->get_id();
		$category_ids = self::get_product_category_ids( $product );

		$discounts = Engine::get_product_discounts( $product_id, max( 1, (int) $quantity ), $price, $category_ids );

		if ( empty( $discounts ) ) {
			return (string) $price;
		}

		$total_discount = 0;
		foreach ( $discounts as $d ) {
			$total_discount += $d['discount_amount'];
		}

		$final = max( 0, $price - $total_discount );

		return (string) round( $final, wc_get_price_decimals() );
	}

	/**
	 * Apply product discounts in cart context with real line quantities.
	 *
	 * @param \WC_Cart $cart Cart object.
	 */
	public static function apply_cart_item_discounts( $cart ) {
		if ( ! $cart instanceof \WC_Cart ) {
			return;
		}

		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		if ( self::$in_cart_adjustment ) {
			return;
		}

		self::$in_cart_adjustment = true;

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( empty( $cart_item['data'] ) || ! is_object( $cart_item['data'] ) ) {
				continue;
			}

			$product = $cart_item['data'];
			$qty     = max( 1, isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1 );

			if ( isset( self::$cart_base_prices[ $cart_item_key ] ) ) {
				$base_price = (float) self::$cart_base_prices[ $cart_item_key ];
			} else {
				$base_price = (float) $product->get_price( 'edit' );
				self::$cart_base_prices[ $cart_item_key ] = $base_price;
			}

			/* Store base price in cart item data for strikethrough display. */
			$cart->cart_contents[ $cart_item_key ]['bsdisc_base_price'] = $base_price;

			if ( $base_price <= 0 ) {
				unset( $cart->cart_contents[ $cart_item_key ]['bsdisc_product_rule_discounts'] );
				continue;
			}

			$product_id   = $product->get_id();
			$category_ids = self::get_product_category_ids( $product );
			$discounts    = Engine::get_product_discounts( $product_id, $qty, $base_price, $category_ids );

			$total_requested = 0.0;
			$requested_rows  = array();

			foreach ( $discounts as $discount ) {
				$amount = (float) $discount['discount_amount'];

				if ( $amount <= 0 ) {
					continue;
				}

				$total_requested += $amount;
				$requested_rows[] = array(
					'rule_id'            => (int) $discount['rule_id'],
					'requested_per_item' => $amount,
				);
			}

			$effective_total_discount = min( $base_price, $total_requested );
			$rule_rows                = self::normalize_rule_rows( $requested_rows, $effective_total_discount, $qty );
			$final_price              = max( 0, $base_price - $effective_total_discount );
			$product->set_price( round( $final_price, wc_get_price_decimals() ) );

			if ( ! empty( $rule_rows ) ) {
				$cart->cart_contents[ $cart_item_key ]['bsdisc_product_rule_discounts'] = $rule_rows;
			} else {
				unset( $cart->cart_contents[ $cart_item_key ]['bsdisc_product_rule_discounts'] );
			}
		}

		self::$in_cart_adjustment = false;
	}

	/**
	 * Show strikethrough unit price in the cart when a discount is active.
	 *
	 * @param string $price_html  Current price HTML.
	 * @param array  $cart_item   Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public static function filter_cart_item_price( $price_html, $cart_item, $cart_item_key ) {
		if ( empty( $cart_item['bsdisc_base_price'] ) || empty( $cart_item['bsdisc_product_rule_discounts'] ) ) {
			return $price_html;
		}

		$base_price = (float) $cart_item['bsdisc_base_price'];
		$product    = $cart_item['data'];

		if ( ! $product || ! is_object( $product ) ) {
			return $price_html;
		}

		$discounted_price = (float) $product->get_price();

		if ( $discounted_price >= $base_price ) {
			return $price_html;
		}

		return wp_kses_post( wc_format_sale_price( $base_price, $discounted_price ) );
	}

	/**
	 * Show strikethrough line subtotal in the cart when a discount is active.
	 *
	 * @param string $subtotal_html Current subtotal HTML.
	 * @param array  $cart_item     Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public static function filter_cart_item_subtotal( $subtotal_html, $cart_item, $cart_item_key ) {
		if ( empty( $cart_item['bsdisc_base_price'] ) || empty( $cart_item['bsdisc_product_rule_discounts'] ) ) {
			return $subtotal_html;
		}

		$base_price = (float) $cart_item['bsdisc_base_price'];
		$product    = $cart_item['data'];

		if ( ! $product || ! is_object( $product ) ) {
			return $subtotal_html;
		}

		$discounted_price = (float) $product->get_price();
		$qty              = max( 1, (int) $cart_item['quantity'] );

		if ( $discounted_price >= $base_price ) {
			return $subtotal_html;
		}

		$original_subtotal   = $base_price * $qty;
		$discounted_subtotal = $discounted_price * $qty;

		return wp_kses_post( wc_format_sale_price( $original_subtotal, $discounted_subtotal ) );
	}

	/**
	 * Normalize per-rule discount rows so logged totals match the effective capped discount.
	 *
	 * @param array $requested_rows          Rows with requested per-item discounts.
	 * @param float $effective_total_per_item Effective total per-item discount after price cap.
	 * @param int   $quantity                Line quantity.
	 * @return array
	 */
	private static function normalize_rule_rows( $requested_rows, $effective_total_per_item, $quantity ) {
		if ( empty( $requested_rows ) || $effective_total_per_item <= 0 || $quantity <= 0 ) {
			return array();
		}

		$requested_total = 0.0;
		foreach ( $requested_rows as $row ) {
			$requested_total += (float) ( $row['requested_per_item'] ?? 0 );
		}

		if ( $requested_total <= 0 ) {
			return array();
		}

		$decimals   = wc_get_price_decimals();
		$scale      = $effective_total_per_item / $requested_total;
		$remaining  = $effective_total_per_item;
		$last_index = count( $requested_rows ) - 1;
		$rows       = array();

		foreach ( $requested_rows as $index => $row ) {
			if ( $index === $last_index ) {
				$per_item = $remaining;
			} else {
				$per_item = round( (float) $row['requested_per_item'] * $scale, $decimals );
				$per_item = min( $per_item, $remaining );
			}

			$per_item  = max( 0.0, (float) $per_item );
			$remaining = max( 0.0, $remaining - $per_item );

			if ( $per_item <= 0 ) {
				continue;
			}

			$rows[] = array(
				'rule_id'           => (int) ( $row['rule_id'] ?? 0 ),
				'discount_per_item' => round( $per_item, $decimals ),
				'discount_total'    => round( $per_item * $quantity, $decimals ),
			);
		}

		return $rows;
	}

	/**
	 * Persist product discount rule metadata onto order line items.
	 *
	 * @param \WC_Order_Item_Product $item          Order line item.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item values.
	 * @param \WC_Order              $order         Order object.
	 */
	public static function store_line_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['bsdisc_product_rule_discounts'] ) || ! is_array( $values['bsdisc_product_rule_discounts'] ) ) {
			return;
		}

		$item->add_meta_data( '_bsdisc_product_rule_discounts', $values['bsdisc_product_rule_discounts'], true );
	}

	/**
	 * Persist aggregated product-rule usage metadata on the order.
	 *
	 * @param \WC_Order $order Order object.
	 */
	public static function store_order_meta( $order ) {
		$totals = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$rule_rows = $item->get_meta( '_bsdisc_product_rule_discounts', true );

			if ( ! is_array( $rule_rows ) ) {
				continue;
			}

			foreach ( $rule_rows as $row ) {
				$rule_id = isset( $row['rule_id'] ) ? absint( $row['rule_id'] ) : 0;
				$amount  = isset( $row['discount_total'] ) ? (float) $row['discount_total'] : 0.0;

				if ( $rule_id <= 0 || $amount <= 0 ) {
					continue;
				}

				if ( ! isset( $totals[ $rule_id ] ) ) {
					$totals[ $rule_id ] = 0.0;
				}

				$totals[ $rule_id ] += $amount;
			}
		}

		if ( empty( $totals ) ) {
			return;
		}

		$payload = array();
		foreach ( $totals as $rule_id => $amount ) {
			$payload[] = array(
				'rule_id' => (int) $rule_id,
				'amount'  => round( $amount, wc_get_price_decimals() ),
			);
		}

		$order->update_meta_data( '_bsdisc_product_applied_rules', $payload );
		$order->save();
	}

	/**
	 * Log product-level rule usage on paid/fulfilled orders.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function finalize_usage_log( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		if ( $order->get_meta( '_bsdisc_product_usage_logged' ) ) {
			return;
		}

		$rules = $order->get_meta( '_bsdisc_product_applied_rules' );
		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return;
		}

		$customer_id = $order->get_customer_id();
		$email       = $order->get_billing_email();

		foreach ( $rules as $entry ) {
			$rule_id = isset( $entry['rule_id'] ) ? absint( $entry['rule_id'] ) : 0;
			$amount  = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

			if ( $rule_id <= 0 || $amount <= 0 ) {
				continue;
			}

			Repository::log_usage( $rule_id, $order_id, $customer_id, $email, $amount );
			Logger::info( sprintf( 'Logged product-rule usage for rule #%d on order #%d (amount: %s)', $rule_id, $order_id, $amount ) );
		}

		$order->update_meta_data( '_bsdisc_product_usage_logged', '1' );
		$order->save();
	}

	/**
	 * Get category term IDs for a product.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array
	 */
	private static function get_product_category_ids( $product ) {
		return wc_get_product_cat_ids( $product->get_parent_id() ?: $product->get_id() );
	}

	/**
	 * Determine whether request context is cart/checkout pricing flow.
	 *
	 * @return bool
	 */
	private static function is_cart_context() {
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return true;
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}

		if ( wp_doing_ajax() ) {
			$wc_ajax = isset( $_REQUEST['wc-ajax'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['wc-ajax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return in_array(
				$wc_ajax,
				array( 'update_order_review', 'get_refreshed_fragments', 'apply_coupon', 'remove_coupon' ),
				true
			);
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$rest_route = isset( $_REQUEST['rest_route'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['rest_route'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( false !== strpos( $rest_route, '/wc/store/' ) ) {
				return true;
			}

			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended
			if ( false !== strpos( $request_uri, '/wc/store/' ) ) {
				return true;
			}
		}

		return false;
	}
}
