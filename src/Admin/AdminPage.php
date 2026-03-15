<?php
/**
 * WooCommerce submenu page with tab navigation.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Admin;

defined( 'ABSPATH' ) || exit;

class AdminPage {

	const PAGE_SLUG = 'bsdisc-discounts';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
	}

	/**
	 * Register the submenu page under WooCommerce.
	 */
	public static function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Smart Discounts', 'beltoft-smart-discounts' ),
			__( 'Discounts', 'beltoft-smart-discounts' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Render the admin page.
	 */
	public static function render_page() {
		$tabs = array(
			'dashboard' => __( 'Dashboard', 'beltoft-smart-discounts' ),
			'rules'     => __( 'Discount Rules', 'beltoft-smart-discounts' ),
			'settings'  => __( 'Settings', 'beltoft-smart-discounts' ),
		);

		/**
		 * Filter admin page tabs — Pro can add its own tabs.
		 *
		 * @param array $tabs Slug => label pairs.
		 */
		$tabs = apply_filters( 'bsdisc_admin_tabs', $tabs );

		$current_tab = isset( $_GET['tab'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			: 'dashboard';

		if ( ! isset( $tabs[ $current_tab ] ) ) {
			$current_tab = 'dashboard';
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Smart Discounts', 'beltoft-smart-discounts' ) . '</h1>';

		/* Tab navigation */
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $slug => $label ) {
			$url   = add_query_arg(
				array(
					'page' => self::PAGE_SLUG,
					'tab'  => $slug,
				),
				admin_url( 'admin.php' )
			);
			$class = ( $slug === $current_tab ) ? 'nav-tab nav-tab-active' : 'nav-tab';
			echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
			echo esc_html( $label );
			echo '</a>';
		}
		echo '</nav>';

		echo '<div class="bsdisc-tab-content" style="margin-top:20px;">';

		switch ( $current_tab ) {
			case 'dashboard':
				DashboardTab::render();
				break;
			case 'rules':
				RulesTab::render();
				break;
			case 'settings':
				SettingsTab::render();
				break;
			default:
				/**
				 * Render custom admin tabs registered by add-ons.
				 *
				 * @param string $current_tab Active tab slug.
				 */
				do_action( "bsdisc_admin_tab_{$current_tab}" );
				break;
		}

		echo '</div>';
		echo '</div>';
	}
}
