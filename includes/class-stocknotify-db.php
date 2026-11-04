<?php
/**
 * Data access for back-in-stock subscriptions.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around the subscribers table.
 */
class Stocknotify_DB {

	/**
	 * Table name without the $wpdb prefix.
	 *
	 * @var string
	 */
	const TABLE = 'stocknotify_subscribers';

	/**
	 * Get the fully-prefixed table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Check whether a pending subscription already exists.
	 *
	 * @param int    $product_id   Product (or parent product) ID.
	 * @param int    $variation_id Variation ID, or 0 for a simple product.
	 * @param string $email        Subscriber email address.
	 * @return bool
	 */
	public static function subscription_exists( $product_id, $variation_id, $email ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// A dedicated plugin table has no core caching API; results change on every subscribe request, so caching adds complexity without benefit here.
		$id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE product_id = %d AND variation_id = %d AND email = %s AND status = 'pending'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id,
				$email
			)
		);

		return (bool) $id;
	}

	/**
	 * Save a pending subscription for a product/variation/email combo.
	 *
	 * The table has a unique key on (product_id, variation_id, email), so a
	 * subscriber who was already notified once (or unsubscribed) for this
	 * product still has a row here. Re-subscribing must reset that existing
	 * row to `pending` rather than attempt a second insert, which would
	 * violate the unique key.
	 *
	 * @param int    $product_id   Product (or parent product) ID.
	 * @param int    $variation_id Variation ID, or 0 for a simple product.
	 * @param string $email        Subscriber email address.
	 * @return bool
	 */
	public static function save_subscription( $product_id, $variation_id, $email ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// A dedicated plugin table has no core caching API; results change on every subscribe request, so caching adds complexity without benefit here.
		$existing_id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE product_id = %d AND variation_id = %d AND email = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id,
				$email
			)
		);

		if ( $existing_id ) {
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$table,
				array(
					'status'      => 'pending',
					'created_at'  => current_time( 'mysql', true ),
					'notified_at' => null,
				),
				array( 'id' => $existing_id ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);

			return false !== $result;
		}

		$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$table,
			array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'email'        => $email,
				'status'       => 'pending',
				'created_at'   => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Get pending (not yet notified) subscribers for a product or variation.
	 *
	 * @param int $product_id   Product (or parent product) ID.
	 * @param int $variation_id Variation ID, or 0 for a simple product.
	 * @return object[] Rows with at least `id` and `email` columns.
	 */
	public static function get_pending_subscriptions( $product_id, $variation_id ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// A dedicated plugin table has no core caching API; results change on every stock update, so caching adds complexity without benefit here.
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT id, email FROM {$table} WHERE product_id = %d AND variation_id = %d AND status = 'pending'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id
			)
		);
	}

	/**
	 * Count pending subscribers for a product, including all its variations.
	 *
	 * @param int $product_id Product (or parent product) ID.
	 * @return int
	 */
	public static function count_pending_for_product( $product_id ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// A dedicated plugin table has no core caching API; the count changes on every subscribe/notify, so caching adds complexity without benefit here.
		$count = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = 'pending'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id
			)
		);

		return (int) $count;
	}

	/**
	 * Look up the email address of a subscription.
	 *
	 * @param int $id Subscription row id.
	 * @return string Empty string when the row does not exist.
	 */
	public static function get_email_by_id( $id ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// A one-off lookup keyed by primary key, on a dedicated table with no core caching API.
		$email = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT email FROM {$table} WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$id
			)
		);

		return $email ? (string) $email : '';
	}

	/**
	 * Get every subscription stored for an email address (privacy export).
	 *
	 * @param string $email Subscriber email address.
	 * @return object[]
	 */
	public static function get_subscriptions_by_email( $email ) {
		global $wpdb;

		$table = self::table_name();

		// Table name is derived from $wpdb->prefix + a hardcoded constant, not user input.
		// Privacy exports are rare, one-off requests; caching adds nothing here.
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT product_id, variation_id, status, created_at, notified_at FROM {$table} WHERE email = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$email
			)
		);
	}

	/**
	 * Delete every subscription stored for an email address (privacy erasure).
	 *
	 * @param string $email Subscriber email address.
	 * @return int Number of rows removed.
	 */
	public static function delete_by_email( $email ) {
		global $wpdb;

		// A dedicated plugin table has no core caching API; this write doesn't need one.
		$result = $wpdb->delete( self::table_name(), array( 'email' => $email ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $result ? (int) $result : 0;
	}

	/**
	 * Mark a subscription as notified so it is not emailed again.
	 *
	 * @param int $id Subscription row id.
	 * @return bool
	 */
	public static function mark_notified( $id ) {
		global $wpdb;

		// A dedicated plugin table has no core caching API; this write doesn't need one.
		$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::table_name(),
			array(
				'status'      => 'notified',
				'notified_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Columns the subscribers list may be sorted by.
	 *
	 * @return string[]
	 */
	public static function sortable_columns() {
		return array( 'email', 'status', 'created_at', 'notified_at' );
	}

	/**
	 * Build the WHERE clause shared by the list and count queries.
	 *
	 * @param array $args Query args (`status`, `search`).
	 * @return array Two items: SQL string and prepare() parameters.
	 */
	private static function build_where( $args ) {
		global $wpdb;

		$clauses = array();
		$params  = array();

		if ( ! empty( $args['status'] ) && in_array( $args['status'], array( 'pending', 'notified' ), true ) ) {
			$clauses[] = 'status = %s';
			$params[]  = $args['status'];
		}

		if ( ! empty( $args['search'] ) ) {
			$clauses[] = 'email LIKE %s';
			$params[]  = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}

		$where = $clauses ? 'WHERE ' . implode( ' AND ', $clauses ) : '';

		return array( $where, $params );
	}

	/**
	 * Get subscriptions for the admin list and CSV export.
	 *
	 * @param array $args {
	 *     Optional. Query args.
	 *
	 *     @type string $status  `pending`, `notified`, or empty for all.
	 *     @type string $search  Partial email address to match.
	 *     @type string $orderby One of self::sortable_columns().
	 *     @type string $order   `ASC` or `DESC`.
	 *     @type int    $limit   Rows to return; 0 for no limit.
	 *     @type int    $offset  Rows to skip.
	 * }
	 * @return object[]
	 */
	public static function query_subscribers( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status'  => '',
				'search'  => '',
				'orderby' => 'created_at',
				'order'   => 'DESC',
				'limit'   => 20,
				'offset'  => 0,
			)
		);

		$table   = self::table_name();
		$orderby = in_array( $args['orderby'], self::sortable_columns(), true ) ? $args['orderby'] : 'created_at';
		$order   = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';

		list( $where, $params ) = self::build_where( $args );

		// $table, $where, $orderby and $order are built from hardcoded fragments or whitelisted values, never raw input.
		$sql = "SELECT id, product_id, variation_id, email, status, created_at, notified_at FROM {$table} {$where} ORDER BY {$orderby} {$order}, id DESC";

		if ( absint( $args['limit'] ) > 0 ) {
			$sql     .= ' LIMIT %d OFFSET %d';
			$params[] = absint( $args['limit'] );
			$params[] = absint( $args['offset'] );
		}

		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		// Admin-only listing of a dedicated table; caching would show stale rows after subscribe/notify/delete.
		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Count subscriptions matching the given filters.
	 *
	 * @param array $args Query args (`status`, `search`).
	 * @return int
	 */
	public static function count_subscribers( $args = array() ) {
		global $wpdb;

		$table = self::table_name();

		list( $where, $params ) = self::build_where( $args );

		$sql = "SELECT COUNT(*) FROM {$table} {$where}";

		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		// Admin-only count of a dedicated table; caching would show stale totals.
		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Rank products and variations by how many customers are waiting.
	 *
	 * @param int $limit Maximum rows to return.
	 * @param int $days  Window, in days, for the recently-notified count.
	 * @return object[] Rows with `product_id`, `variation_id`, `waiting`, `oldest` (UTC) and `notified_recent`.
	 */
	public static function get_demand( $limit = 50, $days = 30 ) {
		global $wpdb;

		$table = self::table_name();
		$since = gmdate( 'Y-m-d H:i:s', time() - ( absint( $days ) * DAY_IN_SECONDS ) );

		// Admin-only report on a dedicated table; caching would show stale demand after subscribe/notify.
		// $table is $wpdb->prefix plus a hardcoded constant; the date and limit are bound by prepare().
		$sql = "SELECT product_id, variation_id, SUM( status = 'pending' ) AS waiting, MIN( CASE WHEN status = 'pending' THEN created_at END ) AS oldest, SUM( status = 'notified' AND notified_at >= %s ) AS notified_recent FROM {$table} GROUP BY product_id, variation_id HAVING waiting > 0 ORDER BY waiting DESC, oldest ASC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( $sql, $since, absint( $limit ) ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
	}

	/**
	 * Delete subscriptions by row id.
	 *
	 * @param int[] $ids Subscription row ids.
	 * @return int Number of rows removed.
	 */
	public static function delete_by_ids( $ids ) {
		global $wpdb;

		$ids = array_filter( array_map( 'absint', (array) $ids ) );

		if ( ! $ids ) {
			return 0;
		}

		$table        = self::table_name();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// $placeholders is only a list of %d tokens; the ids are bound by prepare().
		$result = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the %d tokens are built into $placeholders above.
				$ids
			)
		);

		return $result ? (int) $result : 0;
	}
}
