<?php
/**
 * WP_List_Table for discount rules.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Admin;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Rule\Repository;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class RulesListTable extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'rule',
				'plural'   => 'rules',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Column definitions.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'title'      => __( 'Title', 'beltoft-smart-discounts' ),
			'type'       => __( 'Type', 'beltoft-smart-discounts' ),
			'discount'   => __( 'Discount', 'beltoft-smart-discounts' ),
			'applies_to' => __( 'Applies To', 'beltoft-smart-discounts' ),
			'schedule'   => __( 'Schedule', 'beltoft-smart-discounts' ),
			'priority'   => __( 'Priority', 'beltoft-smart-discounts' ),
			'status'     => __( 'Status', 'beltoft-smart-discounts' ),
			'usage'      => __( 'Usage', 'beltoft-smart-discounts' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'title'    => array( 'title', false ),
			'type'     => array( 'type', false ),
			'priority' => array( 'priority', true ),
			'status'   => array( 'status', false ),
			'usage'    => array( 'usage_count', false ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		return array(
			'delete' => __( 'Delete', 'beltoft-smart-discounts' ),
		);
	}

	/**
	 * Checkbox column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="rule_ids[]" value="%d" />', (int) $item['id'] );
	}

	/**
	 * Title column with row actions.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_title( $item ) {
		$edit_url   = add_query_arg(
			array(
				'page'    => AdminPage::PAGE_SLUG,
				'tab'     => 'rules',
				'action'  => 'edit',
				'rule_id' => $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'    => AdminPage::PAGE_SLUG,
					'tab'     => 'rules',
					'action'  => 'delete',
					'rule_id' => $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'bsdisc_delete_rule_' . $item['id']
		);

		$actions = array(
			'edit'   => '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'beltoft-smart-discounts' ) . '</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this rule?', 'beltoft-smart-discounts' ) ) . '\')">' . esc_html__( 'Delete', 'beltoft-smart-discounts' ) . '</a>',
		);

		return '<strong><a href="' . esc_url( $edit_url ) . '">' . esc_html( $item['title'] ) . '</a></strong>' . $this->row_actions( $actions );
	}

	/**
	 * Type column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_type( $item ) {
		return esc_html( ucwords( str_replace( '_', ' ', $item['type'] ) ) );
	}

	/**
	 * Discount column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_discount( $item ) {
		switch ( $item['type'] ) {
			case 'percentage':
			case 'category':
				return esc_html( $item['discount_value'] . '%' );

			case 'fixed':
				return wp_kses_post( wc_price( $item['discount_value'] ) );

			case 'bulk_quantity':
			case 'cart_total':
				$tier_key = 'bulk_quantity' === $item['type'] ? 'bulk_tiers' : 'cart_tiers';
				$count    = is_array( $item[ $tier_key ] ) ? count( $item[ $tier_key ] ) : 0;
				/* translators: %d: number of tiers */
				return esc_html( sprintf( _n( '%d tier', '%d tiers', $count, 'beltoft-smart-discounts' ), $count ) );

			default:
				return esc_html( $item['discount_value'] );
		}
	}

	/**
	 * Applies To column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_applies_to( $item ) {
		switch ( $item['applies_to'] ) {
			case 'all_products':
				return esc_html__( 'All Products', 'beltoft-smart-discounts' );
			case 'specific_products':
				$count = is_array( $item['product_ids'] ) ? count( $item['product_ids'] ) : 0;
				/* translators: %d: number of products */
				return esc_html( sprintf( _n( '%d product', '%d products', $count, 'beltoft-smart-discounts' ), $count ) );
			case 'specific_categories':
				$count = is_array( $item['category_ids'] ) ? count( $item['category_ids'] ) : 0;
				/* translators: %d: number of categories */
				return esc_html( sprintf( _n( '%d category', '%d categories', $count, 'beltoft-smart-discounts' ), $count ) );
			default:
				return esc_html( ucwords( str_replace( '_', ' ', $item['applies_to'] ) ) );
		}
	}

	/**
	 * Schedule column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_schedule( $item ) {
		if ( empty( $item['schedule_start'] ) && empty( $item['schedule_end'] ) ) {
			return '<em>' . esc_html__( 'Always', 'beltoft-smart-discounts' ) . '</em>';
		}

		$parts = array();
		if ( ! empty( $item['schedule_start'] ) ) {
			/* translators: %s: start date */
			$parts[] = sprintf( __( 'From: %s', 'beltoft-smart-discounts' ), $this->format_schedule_datetime( $item['schedule_start'] ) );
		}
		if ( ! empty( $item['schedule_end'] ) ) {
			/* translators: %s: end date */
			$parts[] = sprintf( __( 'Until: %s', 'beltoft-smart-discounts' ), $this->format_schedule_datetime( $item['schedule_end'] ) );
		}

		return esc_html( implode( ' ', $parts ) );
	}

	/**
	 * Format a stored schedule datetime in the site timezone.
	 *
	 * @param mixed $value Stored datetime value.
	 * @return string
	 */
	private function format_schedule_datetime( $value ) {
		$raw = trim( (string) $value );
		if ( '' === $raw ) {
			return '';
		}

		$timezone   = wp_timezone();
		$normalized = str_replace( 'T', ' ', $raw );
		$dt         = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $normalized, $timezone );

		if ( false === $dt ) {
			$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $normalized, $timezone );
		}

		if ( false === $dt ) {
			$dt = date_create_immutable( $raw, $timezone );
		}

		if ( false === $dt ) {
			return $raw;
		}

		return wp_date( 'M j, Y g:i A', $dt->getTimestamp(), $timezone );
	}

	/**
	 * Priority column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_priority( $item ) {
		return esc_html( $item['priority'] );
	}

	/**
	 * Status column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_status( $item ) {
		$class = 'bsdisc-status-' . esc_attr( $item['status'] );
		return '<span class="' . $class . '">' . esc_html( ucfirst( $item['status'] ) ) . '</span>';
	}

	/**
	 * Usage column.
	 *
	 * @param array $item Row data.
	 * @return string
	 */
	public function column_usage( $item ) {
		$count = (int) $item['usage_count'];
		$limit = (int) $item['usage_limit'];

		if ( $limit > 0 ) {
			return esc_html( $count . ' / ' . $limit );
		}

		return esc_html( (string) $count );
	}

	/**
	 * Prepare items for display.
	 */
	public function prepare_items() {
		$per_page = 20;

		/*
		 * Explicitly set column headers to avoid the WP_List_Table cache bug.
		 *
		 * WordPress calls get_column_headers() during the admin header (for
		 * Screen Options) before the page callback runs. That caches an empty
		 * array because the list table hasn't been instantiated yet. Setting
		 * _column_headers here ensures columns are always available.
		 */
		$this->_column_headers = array(
			$this->get_columns(),
			array(),
			$this->get_sortable_columns(),
			$this->get_primary_column_name(),
		);

		$args = array(
			'per_page' => $per_page,
			'page'     => $this->get_pagenum(),
			'orderby'  => isset( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'priority', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'order'    => isset( $_REQUEST['order'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : 'ASC', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);

		if ( isset( $_REQUEST['status'] ) && '' !== $_REQUEST['status'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['status'] = sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( isset( $_REQUEST['s'] ) && '' !== $_REQUEST['s'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['search'] = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$result = Repository::get_admin_list( $args );

		$this->items = $result['items'];

		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}
}
