<?php
/**
 * Discount rule CRUD and query helpers.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Rule;

defined( 'ABSPATH' ) || exit;

class Repository {

	/**
	 * Columns stored as JSON in the database.
	 *
	 * @var string[]
	 */
	const JSON_COLUMNS = array( 'product_ids', 'category_ids', 'exclude_product_ids', 'bulk_tiers', 'cart_tiers' );

	/**
	 * Per-request cache for per-customer usage counts.
	 *
	 * @var array
	 */
	private static $customer_usage_cache = array();

	/**
	 * Get all active and currently scheduled rules.
	 *
	 * @return array
	 */
	public static function get_active_rules() {
		global $wpdb;

		$now = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM {$wpdb->prefix}bsdisc_rules
				WHERE status = 'active'
				AND ( schedule_start IS NULL OR schedule_start <= %s )
				AND ( schedule_end IS NULL OR schedule_end >= %s )
				ORDER BY priority ASC",
				$now,
				$now
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( __CLASS__, 'decode_rule' ), $rows );
	}

	/**
	 * Get a single rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return array|null
	 */
	public static function get_rule( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM {$wpdb->prefix}bsdisc_rules WHERE id = %d",
				$id
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return null;
		}

		return self::decode_rule( $row );
	}

	/**
	 * Insert a new rule.
	 *
	 * @param array $data Rule data.
	 * @return int|false Inserted ID or false on failure.
	 */
	public static function insert( $data ) {
		global $wpdb;

		$data               = self::encode_rule( $data );
		$data['created_at'] = current_time( 'mysql' );
		$data['updated_at'] = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $wpdb->prefix . 'bsdisc_rules', $data );

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update an existing rule.
	 *
	 * @param int   $id   Rule ID.
	 * @param array $data Rule data.
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$data               = self::encode_rule( $data );
		$data['updated_at'] = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update( $wpdb->prefix . 'bsdisc_rules', $data, array( 'id' => $id ) );

		return false !== $result;
	}

	/**
	 * Delete a rule.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete( $wpdb->prefix . 'bsdisc_rules', array( 'id' => $id ) );

		return false !== $result;
	}

	/**
	 * Get paginated list for admin with search/status filtering.
	 *
	 * @param array $args Query arguments.
	 * @return array { items: array, total: int }
	 */
	public static function get_admin_list( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'per_page' => 20,
			'page'     => 1,
			'status'   => '',
			'search'   => '',
			'orderby'  => 'priority',
			'order'    => 'ASC',
		);

		$args  = wp_parse_args( $args, $defaults );
		$where = array( '1=1' );
		$values = array();

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}

		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'title LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}

		$where_sql = implode( ' AND ', $where );

		/* Allowed order columns */
		$allowed_orderby = array( 'id', 'title', 'type', 'priority', 'status', 'created_at', 'usage_count' );
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'priority';
		$order   = 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC';

		$offset = ( absint( $args['page'] ) - 1 ) * absint( $args['per_page'] );
		$limit  = absint( $args['per_page'] );

		$table = $wpdb->prefix . 'bsdisc_rules';

		if ( ! empty( $values ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$total = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE {$where_sql}",
					...$values
				)
			);

			$items = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
					array_merge( $values, array( $limit, $offset ) )
				),
				ARRAY_A
			);
			// phpcs:enable
		} else {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

			$items = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
					$limit,
					$offset
				),
				ARRAY_A
			);
			// phpcs:enable
		}

		return array(
			'items' => is_array( $items ) ? array_map( array( __CLASS__, 'decode_rule' ), $items ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Get usage count for a specific customer on a rule.
	 *
	 * @param int    $rule_id     Rule ID.
	 * @param int    $customer_id Customer user ID.
	 * @param string $email       Customer email.
	 * @return int
	 */
	public static function get_customer_usage_count( $rule_id, $customer_id, $email ) {
		global $wpdb;

		$cache_key = (int) $rule_id . '|' . (int) $customer_id . '|' . strtolower( trim( (string) $email ) );
		if ( isset( self::$customer_usage_cache[ $cache_key ] ) ) {
			return self::$customer_usage_cache[ $cache_key ];
		}

		if ( $customer_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}bsdisc_usage_log WHERE rule_id = %d AND customer_id = %d",
					$rule_id,
					$customer_id
				)
			);
			self::$customer_usage_cache[ $cache_key ] = $count;
			return $count;
		}

		if ( ! empty( $email ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}bsdisc_usage_log WHERE rule_id = %d AND customer_email = %s",
					$rule_id,
					$email
				)
			);
			self::$customer_usage_cache[ $cache_key ] = $count;
			return $count;
		}

		self::$customer_usage_cache[ $cache_key ] = 0;
		return 0;
	}

	/**
	 * Log a rule usage event.
	 *
	 * @param int    $rule_id     Rule ID.
	 * @param int    $order_id    WC Order ID.
	 * @param int    $customer_id Customer user ID.
	 * @param string $email       Customer email.
	 * @param float  $amount      Discount amount.
	 */
	public static function log_usage( $rule_id, $order_id, $customer_id, $email, $amount ) {
		$amount = (float) $amount;
		if ( $amount <= 0 ) {
			return;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'bsdisc_usage_log',
			array(
				'rule_id'         => $rule_id,
				'order_id'        => $order_id,
				'customer_id'     => $customer_id,
				'customer_email'  => $email,
				'discount_amount' => $amount,
				'created_at'      => current_time( 'mysql' ),
			)
		);

		/* Increment usage_count on the rule */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}bsdisc_rules SET usage_count = usage_count + 1 WHERE id = %d",
				$rule_id
			)
		);

		self::$customer_usage_cache = array();
	}

	/**
	 * Get total savings for the current month.
	 *
	 * @return float
	 */
	public static function get_monthly_savings() {
		global $wpdb;

		$start = current_datetime()->format( 'Y-m-01 00:00:00' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE( SUM( discount_amount ), 0 ) FROM {$wpdb->prefix}bsdisc_usage_log WHERE created_at >= %s",
				$start
			)
		);

		return (float) $result;
	}

	/**
	 * Get top rules by usage count.
	 *
	 * @param int $limit Number of rules.
	 * @return array
	 */
	public static function get_top_rules( $limit = 5 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title, type, usage_count FROM {$wpdb->prefix}bsdisc_rules WHERE usage_count > 0 ORDER BY usage_count DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * JSON-decode array columns in a rule row.
	 *
	 * @param array $rule Raw DB row.
	 * @return array
	 */
	public static function decode_rule( $rule ) {
		foreach ( self::JSON_COLUMNS as $col ) {
			if ( isset( $rule[ $col ] ) && is_string( $rule[ $col ] ) ) {
				$decoded      = json_decode( $rule[ $col ], true );
				$rule[ $col ] = is_array( $decoded ) ? $decoded : array();
			} else {
				$rule[ $col ] = array();
			}
		}

		if ( isset( $rule['type'] ) && 'storewide' === $rule['type'] ) {
			$rule['type']       = 'percentage';
			$rule['applies_to'] = 'all_products';
		}

		if ( isset( $rule['type'] ) && 'category' === $rule['type'] ) {
			$rule['applies_to'] = 'specific_categories';
		}

		return $rule;
	}

	/**
	 * JSON-encode array columns before DB insert/update.
	 *
	 * @param array $data Rule data.
	 * @return array
	 */
	private static function encode_rule( $data ) {
		if ( isset( $data['type'] ) && 'storewide' === $data['type'] ) {
			$data['type']       = 'percentage';
			$data['applies_to'] = 'all_products';
		}

		if ( isset( $data['type'] ) && 'category' === $data['type'] ) {
			$data['applies_to'] = 'specific_categories';
		}

		foreach ( self::JSON_COLUMNS as $col ) {
			if ( isset( $data[ $col ] ) && is_array( $data[ $col ] ) ) {
				$data[ $col ] = wp_json_encode( $data[ $col ] );
			}
		}

		return $data;
	}
}
