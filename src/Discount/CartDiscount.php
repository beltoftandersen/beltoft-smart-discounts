<?php
/**
 * Cart-level discounts via virtual coupon pattern.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Discount;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Rule\Repository;
use BeltoftSmartDiscounts\Logging\Logger;

class CartDiscount {

	/**
	 * Coupon code prefix.
	 */
	const COUPON_PREFIX = 'bsdisc-rule-';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, 'virtual_coupon_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'auto_apply_coupons' ), 20 );
		add_filter( 'woocommerce_cart_totals_coupon_label', array( __CLASS__, 'coupon_label' ), 10, 2 );
		add_filter( 'woocommerce_coupon_error', array( __CLASS__, 'suppress_coupon_error' ), 10, 3 );

		/* Usage logging */
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'store_order_meta' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'finalize_usage_log' ) );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'finalize_usage_log' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'finalize_usage_log' ) );
	}

	/**
	 * Check if a coupon code belongs to this plugin.
	 *
	 * @param string $code Coupon code.
	 * @return bool
	 */
	private static function is_our_coupon( $code ) {
		return 0 === strpos( $code, self::COUPON_PREFIX );
	}

	/**
	 * Extract the rule ID from a virtual coupon code.
	 *
	 * @param string $code Coupon code.
	 * @return int
	 */
	private static function extract_rule_id( $code ) {
		return (int) str_replace( self::COUPON_PREFIX, '', $code );
	}

	/**
	 * Supply virtual coupon data for our coupon codes.
	 *
	 * @param mixed  $data        Existing coupon data.
	 * @param string $coupon_code Coupon code.
	 * @return mixed
	 */
	public static function virtual_coupon_data( $data, $coupon_code ) {
		if ( ! self::is_our_coupon( $coupon_code ) ) {
			return $data;
		}

		$rule_id = self::extract_rule_id( $coupon_code );
		if ( $rule_id <= 0 ) {
			return $data;
		}

		$rule = Repository::get_rule( $rule_id );
		if ( ! $rule || 'cart_total' !== $rule['type'] ) {
			return $data;
		}

		/* Calculate discount based on current cart subtotal */
		$cart_subtotal = 0;
		if ( WC()->cart ) {
			$cart_subtotal = (float) WC()->cart->get_subtotal();
		}

		$amount = Engine::calculate_cart_discount( $rule, $cart_subtotal );
		if ( $amount <= 0 ) {
			return $data;
		}

		return array(
			'id'                         => 0,
			'amount'                     => $amount,
			'discount_type'              => 'fixed_cart',
			'individual_use'             => false,
			'usage_limit'                => 0,
			'usage_count'                => 0,
			'date_created'               => '',
			'date_modified'              => '',
			'date_expires'               => null,
			'product_ids'                => array(),
			'excluded_product_ids'       => array(),
			'product_categories'         => array(),
			'excluded_product_categories' => array(),
			'minimum_amount'             => '',
			'maximum_amount'             => '',
			'email_restrictions'         => array(),
			'virtual'                    => true,
		);
	}

	/**
	 * Auto-apply/remove virtual coupons based on cart state.
	 *
	 * @param \WC_Cart $cart Cart object.
	 */
	public static function auto_apply_coupons( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( did_action( 'woocommerce_before_calculate_totals' ) > 1 ) {
			return;
		}

		$subtotal    = (float) $cart->get_subtotal();
		$customer_id = get_current_user_id();
		$email       = '';
		if ( WC()->customer ) {
			$email = WC()->customer->get_billing_email();
		}

		$matching = Engine::get_cart_rules( $subtotal, $customer_id, $email );

		/* Build map of rule IDs that should be applied */
		$should_apply = array();
		foreach ( $matching as $m ) {
			$code = self::COUPON_PREFIX . $m['rule_id'];
			$should_apply[ $code ] = true;
		}

		/* Remove our coupons that no longer match */
		$applied = $cart->get_applied_coupons();
		foreach ( $applied as $code ) {
			if ( self::is_our_coupon( $code ) && ! isset( $should_apply[ $code ] ) ) {
				$cart->remove_coupon( $code );
			}
		}

		/* Add matching coupons */
		foreach ( $should_apply as $code => $v ) {
			if ( ! $cart->has_discount( $code ) ) {
				$cart->apply_coupon( $code );
			}
		}
	}

	/**
	 * Show a friendly label instead of the raw coupon code.
	 *
	 * @param string     $label  Current label.
	 * @param \WC_Coupon $coupon Coupon object.
	 * @return string
	 */
	public static function coupon_label( $label, $coupon ) {
		$code = $coupon->get_code();

		if ( ! self::is_our_coupon( $code ) ) {
			return $label;
		}

		$rule_id = self::extract_rule_id( $code );
		$rule    = Repository::get_rule( $rule_id );

		if ( $rule && ! empty( $rule['title'] ) ) {
			/* translators: %s: discount rule title */
			return sprintf( esc_html__( 'Discount: %s', 'beltoft-smart-discounts' ), esc_html( $rule['title'] ) );
		}

		return $label;
	}

	/**
	 * Suppress "coupon doesn't exist" errors for our virtual coupons.
	 *
	 * @param string $error   Error message.
	 * @param int    $err_code Error code.
	 * @param object $coupon  Coupon object.
	 * @return string
	 */
	public static function suppress_coupon_error( $error, $err_code, $coupon ) {
		if ( is_object( $coupon ) && method_exists( $coupon, 'get_code' ) && self::is_our_coupon( $coupon->get_code() ) ) {
			return '';
		}
		return $error;
	}

	/**
	 * Store applied rule IDs as order meta.
	 *
	 * @param \WC_Order $order Order object.
	 */
	public static function store_order_meta( $order ) {
		$rule_ids = array();

		foreach ( $order->get_coupon_codes() as $code ) {
			if ( self::is_our_coupon( $code ) ) {
				$rule_ids[] = self::extract_rule_id( $code );
			}
		}

		if ( ! empty( $rule_ids ) ) {
			$order->update_meta_data( '_bsdisc_applied_rules', $rule_ids );
			$order->save();
		}
	}

	/**
	 * Log usage when order is paid (idempotent).
	 *
	 * @param int $order_id Order ID.
	 */
	public static function finalize_usage_log( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		/* Idempotency guard */
		if ( $order->get_meta( '_bsdisc_usage_logged' ) ) {
			return;
		}

		$rule_ids = $order->get_meta( '_bsdisc_applied_rules' );
		if ( empty( $rule_ids ) || ! is_array( $rule_ids ) ) {
			return;
		}

		$customer_id = $order->get_customer_id();
		$email       = $order->get_billing_email();

		foreach ( $rule_ids as $rule_id ) {
			/* Find discount amount from coupon items */
			$amount = 0.0;
			$code   = self::COUPON_PREFIX . $rule_id;
			foreach ( $order->get_items( 'coupon' ) as $item ) {
				if ( $item->get_code() === $code ) {
					$amount = (float) $item->get_discount();
					break;
				}
			}

			if ( $amount <= 0 ) {
				continue;
			}

			Repository::log_usage( $rule_id, $order_id, $customer_id, $email, $amount );

			Logger::info(
				sprintf( 'Logged usage for rule #%d on order #%d (amount: %s)', $rule_id, $order_id, $amount )
			);
		}

		$order->update_meta_data( '_bsdisc_usage_logged', '1' );
		$order->save();
	}
}
