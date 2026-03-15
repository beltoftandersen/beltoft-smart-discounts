<?php
/**
 * Core discount evaluation engine.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Discount;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Rule\Repository;
use BeltoftSmartDiscounts\Rule\Validator;
use BeltoftSmartDiscounts\Support\Options;

class Engine {

	/**
	 * Per-request cache of active rules.
	 *
	 * @var array|null
	 */
	private static $rules_cache = null;

	/**
	 * Get active rules (cached per request).
	 *
	 * @return array
	 */
	public static function get_active_rules() {
		if ( null === self::$rules_cache ) {
			self::$rules_cache = Repository::get_active_rules();
		}
		return self::$rules_cache;
	}

	/**
	 * Find matching product-level discounts for a product.
	 *
	 * @param int   $product_id   Product ID.
	 * @param int   $quantity     Item quantity.
	 * @param float $price        Original price.
	 * @param array $category_ids Product category term IDs.
	 * @return array Array of [ rule_id, discount_amount, rule ].
	 */
	public static function get_product_discounts( $product_id, $quantity, $price, $category_ids = array() ) {
		/* Skip non-discountable product types (e.g. gift cards). */
		$product = wc_get_product( $product_id );
		if ( $product && in_array( $product->get_type(), self::get_excluded_product_types(), true ) ) {
			return array();
		}

		$rules   = self::get_active_rules();
		$results = array();

		$customer_id = get_current_user_id();
		$email       = '';
		if ( function_exists( 'WC' ) && WC()->customer ) {
			$email = WC()->customer->get_billing_email();
		}

		$product_types = array( 'percentage', 'fixed', 'bulk_quantity', 'category' );

		foreach ( $rules as $rule ) {
			if ( ! in_array( $rule['type'], $product_types, true ) ) {
				continue;
			}

			if ( ! Validator::applies_to_product( $rule, $product_id, $category_ids ) ) {
				continue;
			}

			if ( ! Validator::is_within_usage_limit( $rule ) ) {
				continue;
			}

			if ( ! Validator::is_within_per_user_limit( $rule, $customer_id, $email ) ) {
				continue;
			}

			if ( ! Validator::is_within_quantity_range( $rule, $quantity ) ) {
				continue;
			}

			$amount = self::calculate_product_discount( $rule, $price, $quantity );

			if ( $amount > 0 ) {
				$results[] = array(
					'rule_id'         => (int) $rule['id'],
					'discount_amount' => $amount,
					'rule'            => $rule,
				);
			}
		}

		/**
		 * Filter product discount results — Pro can add BOGO, role-based, etc.
		 *
		 * @param array $results     Discount results.
		 * @param int   $product_id  Product ID.
		 */
		$results = apply_filters( 'bsdisc_product_discounts', $results, $product_id );

		return self::apply_stacking( $results );
	}

	/**
	 * Find matching cart-level discount rules.
	 *
	 * @param float  $cart_subtotal Cart subtotal.
	 * @param int    $customer_id   Customer user ID.
	 * @param string $email         Customer email.
	 * @return array Array of [ rule_id, discount_amount, rule ].
	 */
	public static function get_cart_rules( $cart_subtotal, $customer_id, $email ) {
		$rules   = self::get_active_rules();
		$results = array();

		foreach ( $rules as $rule ) {
			if ( 'cart_total' !== $rule['type'] ) {
				continue;
			}

			if ( ! Validator::is_within_usage_limit( $rule ) ) {
				continue;
			}

			if ( ! Validator::is_within_per_user_limit( $rule, $customer_id, $email ) ) {
				continue;
			}

			$amount = self::calculate_cart_discount( $rule, $cart_subtotal );

			if ( $amount > 0 ) {
				$results[] = array(
					'rule_id'         => (int) $rule['id'],
					'discount_amount' => $amount,
					'rule'            => $rule,
				);
			}
		}

		/**
		 * Filter cart discount results.
		 *
		 * @param array $results       Discount results.
		 * @param float $cart_subtotal  Cart subtotal.
		 */
		$results = apply_filters( 'bsdisc_cart_discounts', $results, $cart_subtotal );

		return self::apply_stacking( $results );
	}

	/**
	 * Calculate the discount amount for a product-level rule.
	 *
	 * @param array $rule     Decoded rule.
	 * @param float $price    Original product price.
	 * @param int   $quantity Item quantity.
	 * @return float
	 */
	public static function calculate_product_discount( $rule, $price, $quantity ) {
		if ( $price <= 0 ) {
			return 0;
		}

		switch ( $rule['type'] ) {
			case 'percentage':
			case 'category':
				$percent = (float) $rule['discount_value'];
				$percent = max( 0, min( $percent, 100 ) );
				return round( $price * ( $percent / 100 ), wc_get_price_decimals() );

			case 'fixed':
				$fixed = max( 0, (float) $rule['discount_value'] );
				return min( $fixed, $price );

			case 'bulk_quantity':
				return self::calculate_bulk_discount( $rule, $price, $quantity );

			default:
				return 0;
		}
	}

	/**
	 * Calculate bulk/quantity tier discount for a product.
	 *
	 * @param array $rule     Decoded rule.
	 * @param float $price    Original price.
	 * @param int   $quantity Item quantity.
	 * @return float
	 */
	private static function calculate_bulk_discount( $rule, $price, $quantity ) {
		if ( empty( $rule['bulk_tiers'] ) || ! is_array( $rule['bulk_tiers'] ) ) {
			return 0;
		}

		$matched_tier = null;

		foreach ( $rule['bulk_tiers'] as $tier ) {
			$min = max( 0, (int) ( $tier['min'] ?? 0 ) );
			$max = max( 0, (int) ( $tier['max'] ?? 0 ) );

			if ( $quantity >= $min && ( 0 === $max || $quantity <= $max ) ) {
				$matched_tier = $tier;
				break;
			}
		}

		if ( ! $matched_tier ) {
			return 0;
		}

		$type  = $matched_tier['type'] ?? 'percentage';
		$value = max( 0, (float) ( $matched_tier['value'] ?? 0 ) );

		if ( 'percentage' === $type ) {
			$value = min( $value, 100 );
			return round( $price * ( $value / 100 ), wc_get_price_decimals() );
		}

		/* Fixed per-item */
		return min( $value, $price );
	}

	/**
	 * Calculate the best matching cart tier discount.
	 *
	 * @param array $rule          Decoded rule.
	 * @param float $cart_subtotal Cart subtotal.
	 * @return float
	 */
	public static function calculate_cart_discount( $rule, $cart_subtotal ) {
		if ( empty( $rule['cart_tiers'] ) || ! is_array( $rule['cart_tiers'] ) ) {
			return 0;
		}

		$best = 0;

		foreach ( $rule['cart_tiers'] as $tier ) {
			$min   = (float) max( 0, (float) ( $tier['min'] ?? 0 ) );
			$max   = (float) max( 0, (float) ( $tier['max'] ?? 0 ) );
			$value = max( 0, (float) ( $tier['value'] ?? 0 ) );

			if ( $cart_subtotal >= $min && ( 0.0 === $max || $cart_subtotal <= $max ) ) {
				$best = max( $best, $value );
			}
		}

		return min( $best, $cart_subtotal );
	}

	/**
	 * Apply stacking behavior to discount results.
	 *
	 * @param array $results Discount results.
	 * @return array
	 */
	public static function apply_stacking( $results ) {
		if ( empty( $results ) ) {
			return array();
		}

		/* If any result is exclusive, return only the best exclusive */
		$exclusive = array_filter(
			$results,
			function ( $r ) {
				return 'exclusive' === ( $r['rule']['stacking'] ?? 'stackable' );
			}
		);

		if ( ! empty( $exclusive ) ) {
			return array( self::get_best_discount( $exclusive ) );
		}

		$behavior = Options::get( 'stacking_behavior', 'best' );

		switch ( $behavior ) {
			case 'first':
				return array( $results[0] );

			case 'best':
				return array( self::get_best_discount( $results ) );

			case 'all':
			default:
				return $results;
		}
	}

	/**
	 * Return the result with the highest discount amount.
	 *
	 * @param array $results Discount results.
	 * @return array Single best discount result.
	 */
	private static function get_best_discount( $results ) {
		usort(
			$results,
			function ( $a, $b ) {
				return $b['discount_amount'] <=> $a['discount_amount'];
			}
		);
		return $results[0];
	}

	/**
	 * Product types that should never receive automatic discounts.
	 *
	 * @return array<int,string>
	 */
	private static function get_excluded_product_types() {
		/**
		 * Filter product types excluded from automatic discounts.
		 *
		 * @param array<int,string> $types Product type slugs.
		 */
		return apply_filters( 'bsdisc_excluded_product_types', array( 'gift-card' ) );
	}

	/**
	 * Flush the rules cache and WC price transients.
	 */
	public static function flush_cache() {
		self::$rules_cache = null;

		/* Delete WC variable product price transients */
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wc_var_prices_%' OR option_name LIKE '_transient_timeout_wc_var_prices_%'" );
	}
}
