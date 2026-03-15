<?php
/**
 * Dashboard tab with stats cards.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Admin;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Rule\Repository;

class DashboardTab {

	/**
	 * Render the dashboard.
	 */
	public static function render() {
		$active_rules    = Repository::get_active_rules();
		$active_count    = count( $active_rules );
		$monthly_savings = Repository::get_monthly_savings();
		$top_rules       = Repository::get_top_rules( 5 );

		?>
		<div class="bsdisc-dashboard-cards">
			<div class="bsdisc-card">
				<h3><?php esc_html_e( 'Active Rules', 'beltoft-smart-discounts' ); ?></h3>
				<div class="bsdisc-card-value"><?php echo esc_html( $active_count ); ?></div>
			</div>
			<div class="bsdisc-card">
				<h3><?php esc_html_e( 'Savings This Month', 'beltoft-smart-discounts' ); ?></h3>
				<div class="bsdisc-card-value"><?php echo wp_kses_post( wc_price( $monthly_savings ) ); ?></div>
			</div>
		</div>

		<?php if ( ! empty( $top_rules ) ) : ?>
		<h2><?php esc_html_e( 'Top Performing Rules', 'beltoft-smart-discounts' ); ?></h2>
		<table class="bsdisc-top-rules-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Rule', 'beltoft-smart-discounts' ); ?></th>
					<th><?php esc_html_e( 'Type', 'beltoft-smart-discounts' ); ?></th>
					<th><?php esc_html_e( 'Times Used', 'beltoft-smart-discounts' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $top_rules as $rule ) : ?>
				<tr>
					<td><?php echo esc_html( $rule['title'] ); ?></td>
					<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $rule['type'] ) ) ); ?></td>
					<td><?php echo esc_html( $rule['usage_count'] ); ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php else : ?>
		<p><?php esc_html_e( 'No discount rules have been used yet.', 'beltoft-smart-discounts' ); ?></p>
		<?php endif; ?>

		<?php
		/**
		 * Hook for Pro to inject analytics below dashboard stats.
		 */
		do_action( 'bsdisc_dashboard_after_stats' );
	}
}
