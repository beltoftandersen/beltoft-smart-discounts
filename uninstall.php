<?php
/**
 * Uninstall handler — cleans up plugin data on deletion.
 *
 * @package BeltoftSmartDiscounts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$bsdisc_options = get_option( 'bsdisc_options', array() );

if ( ! is_array( $bsdisc_options )
	|| empty( $bsdisc_options['cleanup_on_uninstall'] )
	|| '1' !== $bsdisc_options['cleanup_on_uninstall']
) {
	return;
}

/* Drop tables */
global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bsdisc_usage_log" );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bsdisc_rules" );

/* Delete options */
delete_option( 'bsdisc_options' );
delete_option( 'bsdisc_db_version' );

/* Remove cron */
wp_clear_scheduled_hook( 'bsdisc_daily_cleanup' );
