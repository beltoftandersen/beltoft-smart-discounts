<?php
/**
 * [bsdisc_active_deals] shortcode.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Frontend;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Discount\BadgeRenderer;
use BeltoftSmartDiscounts\Discount\Engine;
use BeltoftSmartDiscounts\Support\Options;

class Shortcode {

	/**
	 * Register the shortcode.
	 */
	public static function init() {
		add_shortcode( 'bsdisc_active_deals', array( __CLASS__, 'render' ) );
		add_shortcode( 'bsdisc_sale_badge', array( __CLASS__, 'render_sale_badge' ) );
		add_shortcode( 'bsdisc_savings_display', array( __CLASS__, 'render_savings_display' ) );
	}

	/**
	 * Render the active deals list.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'       => 10,
				'type'        => '',
				'show_expiry' => 'yes',
			),
			$atts,
			'bsdisc_active_deals'
		);

		$rules = Engine::get_active_rules();

		if ( ! empty( $atts['type'] ) ) {
			$type  = sanitize_text_field( $atts['type'] );
			$rules = array_filter(
				$rules,
				function ( $r ) use ( $type ) {
					return $r['type'] === $type;
				}
			);
		}

		$rules = array_slice( $rules, 0, (int) $atts['limit'] );

		if ( empty( $rules ) ) {
			return '<p>' . esc_html__( 'No active deals at this time.', 'beltoft-smart-discounts' ) . '</p>';
		}

		$output = '<ul class="bsdisc-active-deals">';

		foreach ( $rules as $rule ) {
			$desc = self::describe_rule( $rule );

			$output .= '<li>';
				$output .= '<strong>' . esc_html( $rule['title'] ) . '</strong>';
				$output .= ' &mdash; ' . esc_html( $desc );

				if ( 'yes' === $atts['show_expiry'] && ! empty( $rule['schedule_end'] ) ) {
					$end_date = self::format_schedule_datetime( $rule['schedule_end'] );
					/* translators: %s: expiration date */
					$output .= ' <em>' . esc_html( sprintf( __( '(Ends: %s)', 'beltoft-smart-discounts' ), $end_date ) ) . '</em>';
				}

			$output .= '</li>';
		}

		$output .= '</ul>';

		return $output;
	}

	/**
	 * Render Smart Discounts sale badge for the current or specified product.
	 *
	 * Usage:
	 * [bsdisc_sale_badge]
	 * [bsdisc_sale_badge product_id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_sale_badge( $atts ) {
		if ( '1' !== Options::get( 'enabled' ) || ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		$mode = Options::get( 'badge_display_mode', 'auto' );
		if ( ! in_array( $mode, array( 'shortcode', 'both' ), true ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			$atts,
			'bsdisc_sale_badge'
		);

		$product_id     = absint( $atts['product_id'] );
		$target_product = null;

		if ( $product_id > 0 ) {
			$target_product = wc_get_product( $product_id );
		}

		if ( ! $target_product ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$target_product = $product;
			}
		}

		if ( ! $target_product ) {
			$post_id = get_the_ID();
			if ( $post_id ) {
				$target_product = wc_get_product( $post_id );
			}
		}

		if ( ! $target_product ) {
			return '';
		}

		return BadgeRenderer::get_badge_html( $target_product );
	}

	/**
	 * Render Smart Discounts savings display.
	 *
	 * Usage:
	 * [bsdisc_savings_display]
	 * [bsdisc_savings_display layout="row"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_savings_display( $atts ) {
		if ( '1' !== Options::get( 'enabled' ) || ! function_exists( 'WC' ) ) {
			return '';
		}

		$mode = Options::get( 'savings_display_mode', 'auto' );
		if ( ! in_array( $mode, array( 'shortcode', 'both' ), true ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'layout' => 'inline',
			),
			$atts,
			'bsdisc_savings_display'
		);

		$layout = sanitize_key( $atts['layout'] );
		if ( ! in_array( $layout, array( 'inline', 'row' ), true ) ) {
			$layout = 'inline';
		}

		return SavingsDisplay::get_shortcode_markup( $layout );
	}

	/**
	 * Format a stored schedule datetime using site timezone.
	 *
	 * @param mixed $value Stored datetime value.
	 * @return string
	 */
	private static function format_schedule_datetime( $value ) {
		$raw = trim( (string) $value );
		if ( '' === $raw ) {
			return '';
		}

		$timezone   = wp_timezone();
		$normalized = str_replace( 'T', ' ', $raw );
		$dt         = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $normalized, $timezone );

		if ( false === $dt ) {
			$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $normalized, $timezone );
		}

		if ( false === $dt ) {
			$dt = date_create_immutable( $raw, $timezone );
		}

		if ( false === $dt ) {
			return $raw;
		}

		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $dt->getTimestamp(), $timezone );
	}

	/**
	 * Generate a human-readable description of a rule.
	 *
	 * @param array $rule Decoded rule.
	 * @return string
	 */
	private static function describe_rule( $rule ) {
		switch ( $rule['type'] ) {
			case 'percentage':
				/* translators: %s: percentage value */
				return sprintf( __( '%s%% off', 'beltoft-smart-discounts' ), $rule['discount_value'] );

			case 'fixed':
				/* translators: %s: fixed amount */
				return sprintf( __( '%s off', 'beltoft-smart-discounts' ), wp_strip_all_tags( wc_price( $rule['discount_value'] ) ) );

			case 'bulk_quantity':
				$count = is_array( $rule['bulk_tiers'] ) ? count( $rule['bulk_tiers'] ) : 0;
				/* translators: %d: number of pricing tiers */
				return sprintf( __( 'Volume pricing with %d tiers', 'beltoft-smart-discounts' ), $count );

			case 'cart_total':
				return __( 'Discount based on cart total', 'beltoft-smart-discounts' );

			case 'category':
				/* translators: %s: percentage value */
				return sprintf( __( '%s%% off selected categories', 'beltoft-smart-discounts' ), $rule['discount_value'] );

			default:
				return ucwords( str_replace( '_', ' ', $rule['type'] ) );
		}
	}
}
