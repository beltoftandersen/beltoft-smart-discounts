<?php
/**
 * Settings tab using WordPress Settings API.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Admin;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Support\Options;

class SettingsTab {

	/**
	 * Render the settings form.
	 */
	public static function render() {
		$opts = Options::get_all();

		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>';
			esc_html_e( 'Settings saved.', 'beltoft-smart-discounts' );
			echo '</p></div>';
		}

		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'bsdisc_settings_group' ); ?>

			<h2><?php esc_html_e( 'General', 'beltoft-smart-discounts' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><label for="bsdisc-enabled"><?php esc_html_e( 'Enable Discounts', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<label>
							<input type="checkbox" id="bsdisc-enabled" name="<?php echo esc_attr( Options::OPTION ); ?>[enabled]" value="1" <?php checked( $opts['enabled'], '1' ); ?> />
							<?php esc_html_e( 'Enable discount rules on the storefront', 'beltoft-smart-discounts' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="bsdisc-stacking"><?php esc_html_e( 'Stacking Behavior', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select id="bsdisc-stacking" name="<?php echo esc_attr( Options::OPTION ); ?>[stacking_behavior]">
							<option value="best" <?php selected( $opts['stacking_behavior'], 'best' ); ?>><?php esc_html_e( 'Best discount only', 'beltoft-smart-discounts' ); ?></option>
							<option value="all" <?php selected( $opts['stacking_behavior'], 'all' ); ?>><?php esc_html_e( 'Stack all applicable', 'beltoft-smart-discounts' ); ?></option>
							<option value="first" <?php selected( $opts['stacking_behavior'], 'first' ); ?>><?php esc_html_e( 'First match only', 'beltoft-smart-discounts' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'How to handle multiple matching rules. Per-rule "exclusive" overrides this.', 'beltoft-smart-discounts' ); ?></p>
					</td>
				</tr>
			</table>

				<h2><?php esc_html_e( 'Display', 'beltoft-smart-discounts' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="bsdisc-badge-style"><?php esc_html_e( 'Sale Badge', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<select id="bsdisc-badge-style" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_style]">
								<option value="sale" <?php selected( $opts['badge_style'], 'sale' ); ?>><?php esc_html_e( 'Show "SALE" text', 'beltoft-smart-discounts' ); ?></option>
								<option value="percent" <?php selected( $opts['badge_style'], 'percent' ); ?>><?php esc_html_e( 'Show percentage off', 'beltoft-smart-discounts' ); ?></option>
								<option value="none" <?php selected( $opts['badge_style'], 'none' ); ?>><?php esc_html_e( 'No badge', 'beltoft-smart-discounts' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-badge-display-mode"><?php esc_html_e( 'Sale Badge Display Mode', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<select id="bsdisc-badge-display-mode" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_display_mode]">
								<option value="auto" <?php selected( $opts['badge_display_mode'], 'auto' ); ?>><?php esc_html_e( 'Automatic only', 'beltoft-smart-discounts' ); ?></option>
								<option value="shortcode" <?php selected( $opts['badge_display_mode'], 'shortcode' ); ?>><?php esc_html_e( 'Shortcode only', 'beltoft-smart-discounts' ); ?></option>
								<option value="both" <?php selected( $opts['badge_display_mode'], 'both' ); ?>><?php esc_html_e( 'Automatic + shortcode', 'beltoft-smart-discounts' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Use "Shortcode only" for page builders/blocks to avoid duplicate badge placement.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-badge-auto-shop"><?php esc_html_e( 'Show Sale Badge on Shop/Archive Pages', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="bsdisc-badge-auto-shop" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_auto_shop]" value="1" <?php checked( $opts['badge_auto_shop'], '1' ); ?> />
								<?php esc_html_e( 'Automatically show the Smart Discounts sale badge in product loops.', 'beltoft-smart-discounts' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-badge-auto-product"><?php esc_html_e( 'Show Sale Badge on Single Product Page', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="bsdisc-badge-auto-product" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_auto_product]" value="1" <?php checked( $opts['badge_auto_product'], '1' ); ?> />
								<?php esc_html_e( 'Automatically show the Smart Discounts sale badge on the single product page.', 'beltoft-smart-discounts' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-badge-text"><?php esc_html_e( 'Badge Text', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<input type="text" id="bsdisc-badge-text" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_text]" value="<?php echo esc_attr( $opts['badge_text'] ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Text for "sale" badge style.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-badge-percent"><?php esc_html_e( 'Percent Badge Text', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<input type="text" id="bsdisc-badge-percent" name="<?php echo esc_attr( Options::OPTION ); ?>[badge_percent_text]" value="<?php echo esc_attr( $opts['badge_percent_text'] ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Use {percent} as placeholder. Example: {percent}% OFF', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Badge Shortcode', 'beltoft-smart-discounts' ); ?></th>
						<td>
							<p class="description"><?php esc_html_e( 'To display the sale badge in a custom location, use the shortcode:', 'beltoft-smart-discounts' ); ?></p>
							<code>[bsdisc_sale_badge]</code>
							<p class="description"><?php esc_html_e( 'Use in product templates/builders (including archive loops) to render the Smart Discounts sale badge for the current product context.', 'beltoft-smart-discounts' ); ?></p>
							<code>[bsdisc_sale_badge product_id="123"]</code>
							<p class="description"><?php esc_html_e( 'Use product_id when the shortcode is rendered outside a product context.', 'beltoft-smart-discounts' ); ?></p>
							<p class="description"><?php esc_html_e( 'Uncheck the automatic options above or switch display mode to "Shortcode only" to avoid compatibility issues.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-savings-display-mode"><?php esc_html_e( 'Savings Display Mode', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<select id="bsdisc-savings-display-mode" name="<?php echo esc_attr( Options::OPTION ); ?>[savings_display_mode]">
								<option value="auto" <?php selected( $opts['savings_display_mode'], 'auto' ); ?>><?php esc_html_e( 'Automatic only', 'beltoft-smart-discounts' ); ?></option>
								<option value="shortcode" <?php selected( $opts['savings_display_mode'], 'shortcode' ); ?>><?php esc_html_e( 'Shortcode only', 'beltoft-smart-discounts' ); ?></option>
								<option value="both" <?php selected( $opts['savings_display_mode'], 'both' ); ?>><?php esc_html_e( 'Automatic + shortcode', 'beltoft-smart-discounts' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Use "Shortcode only" for page builders/blocks to avoid duplicate savings messages.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-savings-show-cart"><?php esc_html_e( 'Show Savings Display on Cart Page', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="bsdisc-savings-show-cart" name="<?php echo esc_attr( Options::OPTION ); ?>[savings_show_on_cart]" value="1" <?php checked( $opts['savings_show_on_cart'], '1' ); ?> />
								<?php esc_html_e( 'Automatically show "You saved" in cart totals.', 'beltoft-smart-discounts' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-savings-show-checkout"><?php esc_html_e( 'Show Savings Display on Checkout Page', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="bsdisc-savings-show-checkout" name="<?php echo esc_attr( Options::OPTION ); ?>[savings_show_on_checkout]" value="1" <?php checked( $opts['savings_show_on_checkout'], '1' ); ?> />
								<?php esc_html_e( 'Automatically show "You saved" in checkout totals.', 'beltoft-smart-discounts' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="bsdisc-savings-text"><?php esc_html_e( 'Savings Text', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<input type="text" id="bsdisc-savings-text" name="<?php echo esc_attr( Options::OPTION ); ?>[savings_text]" value="<?php echo esc_attr( $opts['savings_text'] ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Use {amount} as placeholder. Example: You save {amount}!', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Savings Shortcode', 'beltoft-smart-discounts' ); ?></th>
						<td>
							<p class="description"><?php esc_html_e( 'To display the savings message in a custom location, use the shortcode:', 'beltoft-smart-discounts' ); ?></p>
							<code>[bsdisc_savings_display]</code>
							<p class="description"><?php esc_html_e( 'Render the "You save" message as inline markup for page builders or custom templates.', 'beltoft-smart-discounts' ); ?></p>
							<code>[bsdisc_savings_display layout="row"]</code>
							<p class="description"><?php esc_html_e( 'Use row layout only when output is inside WooCommerce totals table markup (cart/checkout totals table).', 'beltoft-smart-discounts' ); ?></p>
							<p class="description"><?php esc_html_e( 'Uncheck the automatic options above or switch display mode to "Shortcode only" to avoid compatibility issues.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>
				</table>

			<h2><?php esc_html_e( 'Advanced', 'beltoft-smart-discounts' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><label for="bsdisc-disable-logging"><?php esc_html_e( 'Logging', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<label>
							<input type="checkbox" id="bsdisc-disable-logging" name="<?php echo esc_attr( Options::OPTION ); ?>[disable_logging]" value="1" <?php checked( $opts['disable_logging'], '1' ); ?> />
							<?php esc_html_e( 'Disable WooCommerce logging', 'beltoft-smart-discounts' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="bsdisc-cleanup"><?php esc_html_e( 'Uninstall', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<label>
							<input type="checkbox" id="bsdisc-cleanup" name="<?php echo esc_attr( Options::OPTION ); ?>[cleanup_on_uninstall]" value="1" <?php checked( $opts['cleanup_on_uninstall'], '1' ); ?> />
							<?php esc_html_e( 'Delete all data when plugin is uninstalled', 'beltoft-smart-discounts' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'WARNING: This will permanently delete all discount rules and usage data.', 'beltoft-smart-discounts' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
		<?php
	}
}
