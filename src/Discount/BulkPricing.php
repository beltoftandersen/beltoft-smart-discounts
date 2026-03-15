<?php
/**
 * Bulk/quantity pricing table on product page.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Discount;

defined( 'ABSPATH' ) || exit;

class BulkPricing {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_table' ), 25 );
	}

	/**
	 * Render the volume/tier pricing table on the product page.
	 */
	public static function render_table() {
		global $product;

		if ( ! $product ) {
			return;
		}

		$product_id   = $product->get_id();
		$category_ids = wc_get_product_cat_ids( $product->get_parent_id() ?: $product_id );
		$rules        = Engine::get_active_rules();
		$regular      = (float) $product->get_regular_price();
		$customer_id  = get_current_user_id();
		$email        = '';
		if ( function_exists( 'WC' ) && WC()->customer ) {
			$email = WC()->customer->get_billing_email();
		}

		if ( $regular <= 0 ) {
			return;
		}

		/* Find bulk_quantity rules that apply to this product */
		$bulk_rules = array();
		foreach ( $rules as $rule ) {
			if ( 'bulk_quantity' !== $rule['type'] ) {
				continue;
			}
			if ( empty( $rule['bulk_tiers'] ) ) {
				continue;
			}
			if ( ! \BeltoftSmartDiscounts\Rule\Validator::applies_to_product( $rule, $product_id, $category_ids ) ) {
				continue;
			}
			if ( ! \BeltoftSmartDiscounts\Rule\Validator::is_within_usage_limit( $rule ) ) {
				continue;
			}
			if ( ! \BeltoftSmartDiscounts\Rule\Validator::is_within_per_user_limit( $rule, $customer_id, $email ) ) {
				continue;
			}
			if ( class_exists( '\BeltoftSmartDiscountsPro\Discount\ConditionEvaluator' ) && ! \BeltoftSmartDiscountsPro\Discount\ConditionEvaluator::evaluate( $rule ) ) {
				continue;
			}
			$bulk_rules[] = $rule;
		}

		if ( empty( $bulk_rules ) ) {
			return;
		}

		if ( count( $bulk_rules ) > 1 ) {
			echo '<p class="bsdisc-bulk-table-note">' . esc_html__( 'Multiple volume-pricing rules are available for this product.', 'beltoft-smart-discounts' ) . '</p>';
		}

		/* Render each matching bulk rule to avoid hidden/misleading tier data. */
		foreach ( $bulk_rules as $rule ) :
			$caption = __( 'Volume Pricing', 'beltoft-smart-discounts' );
			if ( ! empty( $rule['title'] ) ) {
				$caption = sprintf(
					/* translators: %s: discount rule title */
					__( 'Volume Pricing: %s', 'beltoft-smart-discounts' ),
					$rule['title']
				);
			}
		?>
		<table class="bsdisc-bulk-table">
			<caption><?php echo esc_html( $caption ); ?></caption>
			<thead>
				<tr>
					<th><?php esc_html_e( 'Quantity', 'beltoft-smart-discounts' ); ?></th>
					<th><?php esc_html_e( 'Price Each', 'beltoft-smart-discounts' ); ?></th>
					<th><?php esc_html_e( 'Savings', 'beltoft-smart-discounts' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rule['bulk_tiers'] as $tier ) : ?>
					<?php
					$min   = (int) ( $tier['min'] ?? 0 );
					$max   = (int) ( $tier['max'] ?? 0 );
					$type  = $tier['type'] ?? 'percentage';
					$value = (float) ( $tier['value'] ?? 0 );

					if ( 'percentage' === $type ) {
						$discount  = round( $regular * ( $value / 100 ), wc_get_price_decimals() );
						$save_text = $value . '%';
					} else {
						$discount  = min( $value, $regular );
						$save_text = wp_strip_all_tags( wc_price( $discount ) );
					}

					$tier_price = max( 0, $regular - $discount );
					$qty_text   = $max > 0 ? ( $min . '&ndash;' . $max ) : ( $min . '+' );
					?>
					<tr data-min="<?php echo esc_attr( $min ); ?>" data-max="<?php echo esc_attr( $max ); ?>">
						<td><?php echo wp_kses_post( $qty_text ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $tier_price ) ); ?></td>
						<td><?php echo esc_html( $save_text ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		endforeach;
	}
}
