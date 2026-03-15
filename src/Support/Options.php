<?php
/**
 * Single-option store for plugin settings.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Support;

defined( 'ABSPATH' ) || exit;

class Options {

	const OPTION = 'bsdisc_options';

	/**
	 * Static cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Register the setting with WordPress.
	 */
	public static function init() {
		add_filter( 'option_page_capability_bsdisc_settings_group', array( __CLASS__, 'settings_capability' ) );
		add_action( 'admin_init', function () {
			register_setting(
				'bsdisc_settings_group',
				self::OPTION,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize' ),
					'default'           => self::defaults(),
					'show_in_rest'      => false,
				)
			);
			} );
	}

	/**
	 * Capability required to save settings for this option group.
	 *
	 * @return string
	 */
	public static function settings_capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Default option values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'              => '1',
			'stacking_behavior'    => 'best',
			'badge_style'          => 'sale',
			'badge_display_mode'   => 'auto',
			'badge_auto_shop'      => '1',
			'badge_auto_product'   => '1',
			'badge_text'           => 'SALE',
			'badge_percent_text'   => '{percent}% OFF',
			'savings_display_mode' => 'auto',
			'savings_display'      => '1',
			'savings_show_on_cart' => '1',
			'savings_show_on_checkout' => '1',
			'savings_text'         => 'You save {amount}!',
			'disable_logging'      => '0',
			'cleanup_on_uninstall' => '0',
		);
	}

	/**
	 * Get all options merged with defaults.
	 *
	 * @return array
	 */
	public static function get_all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		if ( ! array_key_exists( 'badge_auto_shop', $saved ) ) {
			$saved['badge_auto_shop'] = ( isset( $saved['badge_style'] ) && 'none' === $saved['badge_style'] ) ? '0' : '1';
		}

		if ( ! array_key_exists( 'badge_auto_product', $saved ) ) {
			$saved['badge_auto_product'] = ( isset( $saved['badge_style'] ) && 'none' === $saved['badge_style'] ) ? '0' : '1';
		}

		if ( ! array_key_exists( 'savings_show_on_cart', $saved ) ) {
			$saved['savings_show_on_cart'] = ! empty( $saved['savings_display'] ) ? '1' : '0';
		}

		if ( ! array_key_exists( 'savings_show_on_checkout', $saved ) ) {
			$saved['savings_show_on_checkout'] = ! empty( $saved['savings_display'] ) ? '1' : '0';
		}

		if ( ! array_key_exists( 'badge_display_mode', $saved ) ) {
			$saved['badge_display_mode'] = ( ! empty( $saved['badge_auto_shop'] ) || ! empty( $saved['badge_auto_product'] ) ) ? 'auto' : 'shortcode';
		}

		if ( ! array_key_exists( 'savings_display_mode', $saved ) ) {
			$saved['savings_display_mode'] = ( ! empty( $saved['savings_show_on_cart'] ) || ! empty( $saved['savings_show_on_checkout'] ) ) ? 'auto' : 'shortcode';
		}

		self::$cache = array_merge( self::defaults(), $saved );
		return self::$cache;
	}

	/**
	 * Get a single option value.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			return self::defaults();
		}

		$defaults = self::defaults();
		$clean    = array();

		/* Checkboxes stored as '0'/'1' */
		$checkboxes = array(
			'enabled',
			'badge_auto_shop',
			'badge_auto_product',
			'savings_show_on_cart',
			'savings_show_on_checkout',
			'disable_logging',
			'cleanup_on_uninstall',
		);
		foreach ( $checkboxes as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] ) ? '1' : '0';
		}

		$clean['savings_display'] = ( '1' === $clean['savings_show_on_cart'] || '1' === $clean['savings_show_on_checkout'] ) ? '1' : '0';

		/* Select fields with allowed values */
		$selects = array(
			'stacking_behavior' => array( 'best', 'all', 'first' ),
			'badge_style'       => array( 'sale', 'percent', 'none' ),
			'badge_display_mode' => array( 'auto', 'shortcode', 'both' ),
			'savings_display_mode' => array( 'auto', 'shortcode', 'both' ),
		);
		foreach ( $selects as $key => $allowed ) {
			$clean[ $key ] = isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true )
				? $input[ $key ]
				: $defaults[ $key ];
		}

		if ( 'shortcode' === $clean['badge_display_mode'] ) {
			$clean['badge_auto_shop']    = '0';
			$clean['badge_auto_product'] = '0';
		}

		if ( 'shortcode' === $clean['savings_display_mode'] ) {
			$clean['savings_show_on_cart']     = '0';
			$clean['savings_show_on_checkout'] = '0';
		}

		/* Text fields */
		$text_fields = array( 'badge_text', 'badge_percent_text', 'savings_text' );
		foreach ( $text_fields as $key ) {
			$clean[ $key ] = isset( $input[ $key ] )
				? sanitize_text_field( wp_unslash( $input[ $key ] ) )
				: $defaults[ $key ];
		}

		self::$cache = null;
		return $clean;
	}
}
