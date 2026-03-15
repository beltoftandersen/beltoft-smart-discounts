<?php
/**
 * Custom sale badge renderer.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Discount;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Support\Options;

class BadgeRenderer {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_sale_flash', array( __CLASS__, 'sale_flash' ), 20, 3 );
	}

	/**
	 * Build Smart Discounts badge HTML for a product.
	 *
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function get_badge_html( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}

		$style = Options::get( 'badge_style', 'sale' );
		if ( 'none' === $style ) {
			return '';
		}

		list( $regular, $current ) = self::get_prices( $product );
		if ( $regular <= 0 || $current <= 0 || $current >= $regular ) {
			return '';
		}

		if ( 'percent' === $style ) {
			$percent = round( ( ( $regular - $current ) / $regular ) * 100 );
			$text    = Options::get( 'badge_percent_text', '{percent}% OFF' );
			$text    = str_replace( '{percent}', (string) $percent, $text );

			return '<span class="onsale bsdisc-sale-badge">' . esc_html( $text ) . '</span>';
		}

		$text = Options::get( 'badge_text', 'SALE' );
		return '<span class="onsale bsdisc-sale-badge">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Customize the sale badge.
	 *
	 * @param string      $html    Default badge HTML.
	 * @param \WP_Post    $post    Post object.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function sale_flash( $html, $post, $product ) {
		if ( ! self::should_render_automatically() ) {
			return '';
		}

		$badge = self::get_badge_html( $product );
		return '' !== $badge ? $badge : '';
	}

	/**
	 * Get comparable regular/current prices for badge calculations.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array [regular_price, current_price]
	 */
	private static function get_prices( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$regular = (float) $product->get_variation_regular_price( 'min', true );
			$current = (float) $product->get_variation_price( 'min', true );
			return array( $regular, $current );
		}

		$regular = (float) $product->get_regular_price();
		$current = (float) $product->get_price();
		return array( $regular, $current );
	}

	/**
	 * Determine whether automatic sale badge output is enabled for this context.
	 *
	 * @return bool
	 */
	private static function should_render_automatically() {
		$mode = Options::get( 'badge_display_mode', 'auto' );
		if ( ! in_array( $mode, array( 'auto', 'both' ), true ) ) {
			return false;
		}

		$is_single_product = function_exists( 'is_product' ) && is_product();

		if ( $is_single_product && '1' !== Options::get( 'badge_auto_product', '1' ) ) {
			return false;
		}

		if ( ! $is_single_product && '1' !== Options::get( 'badge_auto_shop', '1' ) ) {
			return false;
		}

		return true;
	}
}
