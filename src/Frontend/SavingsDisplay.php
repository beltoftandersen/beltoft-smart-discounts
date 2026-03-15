<?php
/**
 * "You saved" display in cart and checkout.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Frontend;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Discount\CartDiscount;
use BeltoftSmartDiscounts\Support\Options;

class SavingsDisplay {

	/**
	 * Per-request duplicate-render guard.
	 *
	 * @var bool
	 */
	private static $has_rendered = false;

	/**
	 * Per-request savings cache keyed by cart hash.
	 *
	 * @var array{hash:string,value:float}|null
	 */
	private static $savings_cache = null;

	/**
	 * Register hooks.
	 */
	public static function init() {
		$mode = Options::get( 'savings_display_mode', 'auto' );
		if ( ! in_array( $mode, array( 'auto', 'both' ), true ) ) {
			return;
		}

		$show_cart = '1' === Options::get( 'savings_show_on_cart', Options::get( 'savings_display', '1' ) );
		$show_checkout = '1' === Options::get( 'savings_show_on_checkout', Options::get( 'savings_display', '1' ) );

		if ( ! $show_cart && ! $show_checkout ) {
			return;
		}

		if ( $show_cart ) {
			add_action( 'woocommerce_cart_totals_after_order_total', array( __CLASS__, 'render' ) );
		}

		if ( $show_checkout ) {
			add_action( 'woocommerce_review_order_after_order_total', array( __CLASS__, 'render' ) );
		}
	}

	/**
	 * Render the savings row.
	 */
	public static function render() {
		if ( self::is_block_cart_checkout_context() ) {
			return;
		}

		$markup = self::get_markup_once( 'row' );
		if ( '' === $markup ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output is escaped in get_markup().
		echo $markup;
	}

	/**
	 * Return shortcode markup with duplicate guard.
	 *
	 * @param string $layout Layout: inline|row.
	 * @return string
	 */
	public static function get_shortcode_markup( $layout = 'inline' ) {
		return self::get_markup_once( $layout );
	}

	/**
	 * Build savings display markup.
	 *
	 * @param string $layout Layout: inline|row.
	 * @return string
	 */
	public static function get_markup( $layout = 'inline' ) {
		$layout = sanitize_key( (string) $layout );
		if ( ! in_array( $layout, array( 'inline', 'row' ), true ) ) {
			$layout = 'inline';
		}

		$total_savings = self::calculate_total_savings();
		if ( $total_savings <= 0 ) {
			return '';
		}

		$text = self::build_savings_text( $total_savings );

		if ( 'row' === $layout ) {
			return sprintf(
				'<tr class="bsdisc-savings-row"><th>%1$s</th><td><span class="bsdisc-savings-amount">%2$s</span></td></tr>',
				esc_html__( 'Your Savings', 'beltoft-smart-discounts' ),
				esc_html( $text )
			);
		}

		return sprintf(
			'<div class="bsdisc-savings-inline"><span class="bsdisc-savings-amount">%s</span></div>',
			esc_html( $text )
		);
	}

	/**
	 * Build markup once per request to avoid duplicate outputs.
	 *
	 * @param string $layout Layout: inline|row.
	 * @return string
	 */
	private static function get_markup_once( $layout ) {
		if ( self::$has_rendered ) {
			return '';
		}

		$markup = self::get_markup( $layout );
		if ( '' !== $markup ) {
			self::$has_rendered = true;
		}

		return $markup;
	}

	/**
	 * Sum all savings from our virtual coupons + product-level discounts.
	 *
	 * @return float
	 */
	private static function calculate_total_savings() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0;
		}

		$cart_hash = method_exists( WC()->cart, 'get_cart_hash' ) ? (string) WC()->cart->get_cart_hash() : '';
		if (
			is_array( self::$savings_cache )
			&& isset( self::$savings_cache['hash'], self::$savings_cache['value'] )
			&& self::$savings_cache['hash'] === $cart_hash
		) {
			return (float) self::$savings_cache['value'];
		}

		$savings = 0;
		$prefixes = self::get_coupon_prefixes();

		/* Cart-level savings from virtual coupons */
		foreach ( array_keys( WC()->cart->get_coupons() ) as $code ) {
			if ( self::has_coupon_prefix( (string) $code, $prefixes ) ) {
				$savings += (float) WC()->cart->get_coupon_discount_amount( $code );
			}
		}

		/* Product-level savings from our calculated per-item rule rows */
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item['bsdisc_product_rule_discounts'] ) || ! is_array( $item['bsdisc_product_rule_discounts'] ) ) {
				continue;
			}

			foreach ( $item['bsdisc_product_rule_discounts'] as $row ) {
				$amount = isset( $row['discount_total'] ) ? (float) $row['discount_total'] : 0.0;
				if ( $amount > 0 ) {
					$savings += $amount;
				}
			}
		}

		self::$savings_cache = array(
			'hash'  => $cart_hash,
			'value' => (float) $savings,
		);

		return $savings;
	}

	/**
	 * Build the configured savings text with formatted amount.
	 *
	 * @param float $total_savings Savings amount.
	 * @return string
	 */
	private static function build_savings_text( $total_savings ) {
		$text = Options::get( 'savings_text', 'You save {amount}!' );
		return str_replace( '{amount}', wp_strip_all_tags( wc_price( $total_savings ) ), (string) $text );
	}

	/**
	 * Return coupon prefixes that count toward savings display.
	 *
	 * @return array<int,string>
	 */
	private static function get_coupon_prefixes() {
		$prefixes = array(
			CartDiscount::COUPON_PREFIX,
		);

		if ( class_exists( '\BeltoftSmartDiscountsPro\Discount\BogoEngine' ) ) {
			$prefixes[] = \BeltoftSmartDiscountsPro\Discount\BogoEngine::COUPON_PREFIX;
		}

		if ( class_exists( '\BeltoftSmartDiscountsPro\Discount\BundleEngine' ) ) {
			$prefixes[] = \BeltoftSmartDiscountsPro\Discount\BundleEngine::COUPON_PREFIX;
		}

		if ( class_exists( '\BeltoftSmartDiscountsPro\Discount\CartCountEngine' ) ) {
			$prefixes[] = \BeltoftSmartDiscountsPro\Discount\CartCountEngine::COUPON_PREFIX;
		}

		if ( class_exists( '\BeltoftSmartDiscountsPro\Discount\FirstOrderEngine' ) ) {
			$prefixes[] = \BeltoftSmartDiscountsPro\Discount\FirstOrderEngine::COUPON_PREFIX;
		}

		/**
		 * Filter coupon prefixes counted by the savings display.
		 *
		 * @param array<int,string> $prefixes Prefix list.
		 */
		$prefixes = apply_filters( 'bsdisc_savings_coupon_prefixes', $prefixes );
		if ( ! is_array( $prefixes ) ) {
			return array( CartDiscount::COUPON_PREFIX );
		}

		$clean = array();
		foreach ( $prefixes as $prefix ) {
			$prefix = sanitize_text_field( (string) $prefix );
			if ( '' !== $prefix ) {
				$clean[] = $prefix;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Check if a coupon code starts with any known prefix.
	 *
	 * @param string            $code     Coupon code.
	 * @param array<int,string> $prefixes Prefix list.
	 * @return bool
	 */
	private static function has_coupon_prefix( $code, $prefixes ) {
		foreach ( $prefixes as $prefix ) {
			if ( 0 === strpos( $code, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Detect WooCommerce block cart/checkout contexts.
	 *
	 * @return bool
	 */
	private static function is_block_cart_checkout_context() {
		$utils_class = '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils';
		if ( class_exists( $utils_class ) && method_exists( $utils_class, 'is_cart_checkout_block_page' ) ) {
			return (bool) call_user_func( array( $utils_class, 'is_cart_checkout_block_page' ) );
		}

		if ( ! function_exists( 'has_block' ) || ! function_exists( 'wc_get_page_id' ) ) {
			return false;
		}

		if ( function_exists( 'is_cart' ) && is_cart() ) {
			$cart_page_id = (int) wc_get_page_id( 'cart' );
			if ( $cart_page_id > 0 && has_block( 'woocommerce/cart', get_post( $cart_page_id ) ) ) {
				return true;
			}
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			$checkout_page_id = (int) wc_get_page_id( 'checkout' );
			if ( $checkout_page_id > 0 && has_block( 'woocommerce/checkout', get_post( $checkout_page_id ) ) ) {
				return true;
			}
		}

		return false;
	}
}
