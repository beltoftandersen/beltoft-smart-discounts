<?php
/**
 * WooCommerce logger wrapper.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Logging;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Support\Options;

class Logger {

	/**
	 * Log an informational message.
	 *
	 * @param string $message Log message.
	 */
	public static function info( $message ) {
		self::log( 'info', $message );
	}

	/**
	 * Log a warning message.
	 *
	 * @param string $message Log message.
	 */
	public static function warning( $message ) {
		self::log( 'warning', $message );
	}

	/**
	 * Log an error message.
	 *
	 * @param string $message Log message.
	 */
	public static function error( $message ) {
		self::log( 'error', $message );
	}

	/**
	 * Write to WooCommerce log.
	 *
	 * @param string $level   Log level.
	 * @param string $message Log message.
	 */
	private static function log( $level, $message ) {
		if ( Options::get( 'disable_logging' ) ) {
			return;
		}

		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		$logger = wc_get_logger();
		$logger->log( $level, $message, array( 'source' => 'bsdisc' ) );
	}
}
