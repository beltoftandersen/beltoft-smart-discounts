<?php
/**
 * Database tables and option seeding.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Support;

defined( 'ABSPATH' ) || exit;

class Installer {

	/**
	 * Run on activation (and upgrade).
	 */
	public static function activate() {
		self::create_tables();
		self::seed_options();
		self::schedule_cron();
	}

	/**
	 * Create plugin tables via dbDelta.
	 */
	private static function create_tables() {
		global $wpdb;

		$charset     = $wpdb->get_charset_collate();
		$rules_table = $wpdb->prefix . 'bsdisc_rules';
		$usage_table = $wpdb->prefix . 'bsdisc_usage_log';

		$sql = "CREATE TABLE {$rules_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL DEFAULT '',
			type varchar(50) NOT NULL DEFAULT 'percentage',
			discount_value decimal(12,4) NOT NULL DEFAULT 0,
			applies_to varchar(50) NOT NULL DEFAULT 'all_products',
			product_ids longtext DEFAULT NULL,
			category_ids longtext DEFAULT NULL,
			exclude_product_ids longtext DEFAULT NULL,
			bulk_tiers longtext DEFAULT NULL,
			cart_tiers longtext DEFAULT NULL,
			min_quantity int unsigned NOT NULL DEFAULT 0,
			max_quantity int unsigned NOT NULL DEFAULT 0,
			priority int NOT NULL DEFAULT 10,
			stacking varchar(20) NOT NULL DEFAULT 'stackable',
			usage_limit int unsigned NOT NULL DEFAULT 0,
			usage_limit_per_user int unsigned NOT NULL DEFAULT 0,
			usage_count int unsigned NOT NULL DEFAULT 0,
			schedule_start datetime DEFAULT NULL,
			schedule_end datetime DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY type (type),
			KEY priority (priority),
			KEY schedule (schedule_start, schedule_end)
		) {$charset};

		CREATE TABLE {$usage_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			rule_id bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
			customer_email varchar(200) NOT NULL DEFAULT '',
			discount_amount decimal(12,4) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY rule_customer_id (rule_id, customer_id),
			KEY rule_customer_email (rule_id, customer_email(100)),
			KEY created_at (created_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		self::drop_legacy_usage_indexes( $usage_table );

		update_option( 'bsdisc_db_version', BSDISC_DB_VERSION );
	}

	/**
	 * Drop legacy single-column usage indexes after migration.
	 *
	 * Existing installs may still contain these old keys; removing them
	 * reduces write overhead and encourages composite index usage.
	 *
	 * @param string $usage_table Usage log table name.
	 */
	private static function drop_legacy_usage_indexes( $usage_table ) {
		self::drop_usage_index_if_exists( $usage_table, 'rule_id' );
		self::drop_usage_index_if_exists( $usage_table, 'customer_id' );
		self::drop_usage_index_if_exists( $usage_table, 'customer_email' );
	}

	/**
	 * Drop one usage-log index if it exists.
	 *
	 * @param string $usage_table Usage log table name.
	 * @param string $index_name  Index name.
	 */
	private static function drop_usage_index_if_exists( $usage_table, $index_name ) {
		$allowed = array( 'rule_id', 'customer_id', 'customer_email' );
		if ( ! in_array( $index_name, $allowed, true ) ) {
			return;
		}

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SHOW INDEX FROM {$usage_table} WHERE Key_name = %s",
				$index_name
			)
		);
		// phpcs:enable

		if ( null === $exists ) {
			return;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->query( "ALTER TABLE {$usage_table} DROP INDEX `{$index_name}`" );
		// phpcs:enable
	}

	/**
	 * Seed default options if not set.
	 */
	private static function seed_options() {
		if ( false === get_option( Options::OPTION ) ) {
			add_option( Options::OPTION, Options::defaults() );
		}
	}

	/**
	 * Schedule daily cleanup cron.
	 */
	private static function schedule_cron() {
		if ( ! wp_next_scheduled( 'bsdisc_daily_cleanup' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'bsdisc_daily_cleanup' );
		}
	}
}
