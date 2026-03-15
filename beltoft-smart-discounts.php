<?php
/**
 * Plugin Name:       Beltoft Smart Discounts for WooCommerce
 * Plugin URI:        https://beltoft.net/plugins/beltoft-smart-discounts/
 * Description:       Dynamic discount rules for WooCommerce — percentage, fixed, bulk tiers, cart-total, and category pricing.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            beltoft.net
 * Author URI:        https://beltoft.net/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beltoft-smart-discounts
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 *
 * WC requires at least: 8.0
 * WC tested up to:      9.6
 *
 * @package BeltoftSmartDiscounts
 */

defined( 'ABSPATH' ) || exit;

/* ── PSR-4 autoloader ─────────────────────────────────────────── */
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'BeltoftSmartDiscounts\\' ) !== 0 ) {
		return;
	}
	$relative = substr( $class, strlen( 'BeltoftSmartDiscounts\\' ) );
	$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';
	$file     = plugin_dir_path( __FILE__ ) . 'src/' . $relative;
	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

/* ── Constants ────────────────────────────────────────────────── */
define( 'BSDISC_VERSION', '2.0.0' );
define( 'BSDISC_PATH', plugin_dir_path( __FILE__ ) );
define( 'BSDISC_URL', plugin_dir_url( __FILE__ ) );
define( 'BSDISC_BASENAME', plugin_basename( __FILE__ ) );
define( 'BSDISC_DB_VERSION', '1.0.2' );

/* ── Activation / deactivation ────────────────────────────────── */
register_activation_hook( __FILE__, function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_die(
			esc_html__( 'Smart Discounts for WooCommerce requires WooCommerce to be installed and active.', 'beltoft-smart-discounts' ),
			'Plugin dependency check',
			array( 'back_link' => true )
		);
	}
	BeltoftSmartDiscounts\Support\Installer::activate();
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'bsdisc_daily_cleanup' );
} );

/* ── HPOS compatibility ───────────────────────────────────────── */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
} );

/* ── Bootstrap ────────────────────────────────────────────────── */
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	BeltoftSmartDiscounts\Plugin::init();
} );

/* ── Settings link on Plugins page ────────────────────────────── */
add_filter( 'plugin_action_links_' . BSDISC_BASENAME, function ( $links ) {
	$url           = admin_url( 'admin.php?page=bsdisc-discounts' );
	$settings_link = '<a href="' . esc_url( $url ) . '">'
		. esc_html__( 'Settings', 'beltoft-smart-discounts' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
} );
