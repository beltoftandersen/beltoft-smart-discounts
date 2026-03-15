<?php
/**
 * Rule eligibility checks.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Rule;

defined( 'ABSPATH' ) || exit;

class Validator {

	/**
	 * Check if a rule is within its global usage limit.
	 *
	 * @param array $rule Decoded rule.
	 * @return bool
	 */
	public static function is_within_usage_limit( $rule ) {
		$limit = (int) ( $rule['usage_limit'] ?? 0 );

		if ( 0 === $limit ) {
			return true;
		}

		return (int) $rule['usage_count'] < $limit;
	}

	/**
	 * Check if a rule is within its per-user usage limit.
	 *
	 * @param array  $rule        Decoded rule.
	 * @param int    $customer_id Customer user ID.
	 * @param string $email       Customer email.
	 * @return bool
	 */
	public static function is_within_per_user_limit( $rule, $customer_id, $email ) {
		$limit = (int) ( $rule['usage_limit_per_user'] ?? 0 );

		if ( 0 === $limit ) {
			return true;
		}

		$count = Repository::get_customer_usage_count( (int) $rule['id'], $customer_id, $email );

		return $count < $limit;
	}

	/**
	 * Check if a rule applies to a given product.
	 *
	 * @param array $rule         Decoded rule.
	 * @param int   $product_id   Product ID.
	 * @param array $category_ids Product category IDs.
	 * @return bool
	 */
	public static function applies_to_product( $rule, $product_id, $category_ids = array() ) {
		$product_match_ids = self::get_product_match_ids( $product_id );

		/* Check exclusions first */
		if ( ! empty( $rule['exclude_product_ids'] ) ) {
			$excluded_ids = array_map( 'intval', $rule['exclude_product_ids'] );
			if ( ! empty( array_intersect( $product_match_ids, $excluded_ids ) ) ) {
				return false;
			}
		}

		$applies_to = $rule['applies_to'] ?? 'all_products';

		switch ( $applies_to ) {
			case 'all_products':
				return true;

			case 'specific_products':
				if ( empty( $rule['product_ids'] ) ) {
					return false;
				}
				$rule_product_ids = array_map( 'intval', $rule['product_ids'] );
				return ! empty( array_intersect( $product_match_ids, $rule_product_ids ) );

			case 'specific_categories':
				if ( empty( $rule['category_ids'] ) || empty( $category_ids ) ) {
					return false;
				}
				$rule_cats    = array_map( 'intval', $rule['category_ids'] );
				$product_cats = array_map( 'intval', $category_ids );
				return ! empty( array_intersect( $rule_cats, $product_cats ) );

			default:
				/**
				 * Filter whether a rule applies to a product for custom applies_to values.
				 *
				 * @param bool  $applies      Whether the rule applies. Default true.
				 * @param array $rule         Decoded rule.
				 * @param int   $product_id   Product ID.
				 * @param array $category_ids Product category IDs.
				 */
				return apply_filters( 'bsdisc_applies_to_product', true, $rule, $product_id, $category_ids );
		}
	}

	/**
	 * Return product IDs that should be considered for matching.
	 *
	 * Includes the current product ID and, for variations, the parent product ID.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	private static function get_product_match_ids( $product_id ) {
		$product_id = absint( $product_id );

		if ( $product_id <= 0 ) {
			return array();
		}

		$ids       = array( $product_id );
		$parent_id = (int) wp_get_post_parent_id( $product_id );

		if ( $parent_id > 0 ) {
			$ids[] = $parent_id;
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Check if the current quantity falls within rule quantity bounds.
	 *
	 * @param array $rule     Decoded rule.
	 * @param int   $quantity Item quantity.
	 * @return bool
	 */
	public static function is_within_quantity_range( $rule, $quantity ) {
		$min = (int) ( $rule['min_quantity'] ?? 0 );
		$max = (int) ( $rule['max_quantity'] ?? 0 );

		if ( $min > 0 && $quantity < $min ) {
			return false;
		}

		if ( $max > 0 && $quantity > $max ) {
			return false;
		}

		return true;
	}
}
