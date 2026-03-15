<?php
/**
 * Central bootstrap class.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Admin\AdminPage;
use BeltoftSmartDiscounts\Discount\CartDiscount;
use BeltoftSmartDiscounts\Discount\ProductDiscount;
use BeltoftSmartDiscounts\Discount\BulkPricing;
use BeltoftSmartDiscounts\Discount\BadgeRenderer;
use BeltoftSmartDiscounts\Frontend\SavingsDisplay;
use BeltoftSmartDiscounts\Frontend\Shortcode;
use BeltoftSmartDiscounts\Support\Installer;
use BeltoftSmartDiscounts\Support\Options;

class Plugin {

	/**
	 * Boot the plugin.
	 */
	public static function init() {
		Options::init();
		self::maybe_upgrade_db();
		add_action( 'bsdisc_daily_cleanup', array( __CLASS__, 'daily_cleanup' ) );

		if ( is_admin() ) {
			AdminPage::init();
		}

		/* Discount features (only when enabled) */
		if ( Options::get( 'enabled' ) ) {
			ProductDiscount::init();
			CartDiscount::init();
			BulkPricing::init();
			BadgeRenderer::init();
			SavingsDisplay::init();
		}

		Shortcode::init();

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Run DB upgrades when version changes.
	 */
	private static function maybe_upgrade_db() {
		$current = get_option( 'bsdisc_db_version', '1.0.0' );
		if ( version_compare( $current, BSDISC_DB_VERSION, '>=' ) ) {
			return;
		}
		Installer::activate();
	}

	/**
	 * Enqueue admin CSS/JS on our settings page only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		if ( 'woocommerce_page_bsdisc-discounts' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'bsdisc-admin',
			BSDISC_URL . 'assets/css/admin.css',
			array(),
			BSDISC_VERSION
		);

		wp_enqueue_script(
			'bsdisc-admin',
			BSDISC_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			BSDISC_VERSION,
			true
		);

		/* WooCommerce enhanced select (Select2) for product/category pickers */
		if ( function_exists( 'wc_enqueue_js' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
			wp_enqueue_script( 'wc-enhanced-select' );
		}
	}

	/**
	 * Enqueue frontend CSS/JS when discounts are active.
	 */
	public static function enqueue_frontend_assets() {
		if ( ! Options::get( 'enabled' ) ) {
			return;
		}

		wp_enqueue_style(
			'bsdisc-frontend',
			BSDISC_URL . 'assets/css/frontend.css',
			array(),
			BSDISC_VERSION
		);

		wp_enqueue_script(
			'bsdisc-frontend',
			BSDISC_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			BSDISC_VERSION,
			true
		);
	}

	/**
	 * Daily maintenance tasks.
	 *
	 * Remove usage rows whose rule no longer exists.
	 */
	public static function daily_cleanup() {
		global $wpdb;

		$usage_table = $wpdb->prefix . 'bsdisc_usage_log';
		$rules_table = $wpdb->prefix . 'bsdisc_rules';
		$batch_size  = 5000;

		do {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$deleted = (int) $wpdb->query(
				$wpdb->prepare(
					"DELETE u FROM {$usage_table} AS u
					LEFT JOIN {$rules_table} AS r ON u.rule_id = r.id
					WHERE r.id IS NULL
					LIMIT %d",
					$batch_size
				)
			);
			// phpcs:enable
		} while ( $deleted === $batch_size );
	}
}
