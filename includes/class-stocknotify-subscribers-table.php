<?php
/**
 * List table for the subscribers screen.
 *
 * Loaded on demand from Stocknotify_Subscribers_Page, because WP_List_Table
 * is only available in the admin.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Renders subscribers with status filters, search, sorting and bulk delete.
 */
class Stocknotify_Subscribers_Table extends WP_List_Table {

	/**
	 * Rows per page.
	 *
	 * @var int
	 */
	const PER_PAGE = 20;

	/**
	 * Set up the table.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'subscriber',
				'plural'   => 'subscribers',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Status filter from the request, limited to known values.
	 *
	 * @return string
	 */
	private function get_status() {
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return in_array( $status, array( 'pending', 'notified' ), true ) ? $status : '';
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'          => '<input type="checkbox" />',
			'email'       => __( 'Email', 'stocknotify' ),
			'product'     => __( 'Product', 'stocknotify' ),
			'status'      => __( 'Status', 'stocknotify' ),
			'created_at'  => __( 'Subscribed', 'stocknotify' ),
			'notified_at' => __( 'Notified', 'stocknotify' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'email'       => array( 'email', false ),
			'status'      => array( 'status', false ),
			'created_at'  => array( 'created_at', true ),
			'notified_at' => array( 'notified_at', false ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'bulk-delete' => __( 'Delete', 'stocknotify' ),
		);
	}

	/**
	 * All / Pending / Notified links with counts.
	 *
	 * @return array
	 */
	protected function get_views() {
		$current = $this->get_status();
		$base    = admin_url( 'admin.php?page=' . Stocknotify_Subscribers_Page::SLUG );
		$labels  = array(
			''         => __( 'All', 'stocknotify' ),
			'pending'  => __( 'Pending', 'stocknotify' ),
			'notified' => __( 'Notified', 'stocknotify' ),
		);
		$views   = array();

		foreach ( $labels as $status => $label ) {
			$url   = $status ? add_query_arg( 'status', $status, $base ) : $base;
			$count = Stocknotify_DB::count_subscribers( array( 'status' => $status ) );

			$views[ $status ? $status : 'all' ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( $url ),
				$current === $status ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $count ) )
			);
		}

		return $views;
	}

	/**
	 * Load the current page of rows.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		// Read-only list filtering; orderby is whitelisted inside Stocknotify_DB.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order   = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$filters = array(
			'status' => $this->get_status(),
			'search' => $search,
		);

		$total = Stocknotify_DB::count_subscribers( $filters );

		$this->items = Stocknotify_DB::query_subscribers(
			array_merge(
				$filters,
				array(
					'orderby' => $orderby,
					'order'   => $order,
					'limit'   => self::PER_PAGE,
					'offset'  => ( $this->get_pagenum() - 1 ) * self::PER_PAGE,
				)
			)
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
			)
		);
	}

	/**
	 * Message when nothing matches.
	 */
	public function no_items() {
		esc_html_e( 'No subscribers found.', 'stocknotify' );
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="subscriber[]" value="%d" />', (int) $item->id );
	}

	/**
	 * Email column with a delete row action.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_email( $item ) {
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => Stocknotify_Subscribers_Page::SLUG,
					'action'     => 'delete',
					'subscriber' => (int) $item->id,
				),
				admin_url( 'admin.php' )
			),
			'stocknotify_delete_' . (int) $item->id
		);

		$actions = array(
			'delete' => sprintf(
				'<a href="%s" class="submitdelete">%s</a>',
				esc_url( $delete_url ),
				esc_html__( 'Delete', 'stocknotify' )
			),
		);

		return '<strong>' . esc_html( $item->email ) . '</strong>' . $this->row_actions( $actions );
	}

	/**
	 * Product (and variation) column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_product( $item ) {
		$info = Stocknotify_Subscribers_Page::describe_item( (int) $item->product_id, (int) $item->variation_id );
		$name = esc_html( $info['product'] );

		if ( $info['edit_url'] ) {
			$name = sprintf( '<a href="%s">%s</a>', esc_url( $info['edit_url'] ), $name );
		}

		if ( $info['variation'] ) {
			$name .= '<br /><small>' . esc_html( $info['variation'] ) . '</small>';
		}

		return $name;
	}

	/**
	 * Status column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_status( $item ) {
		return 'notified' === $item->status
			? esc_html__( 'Notified', 'stocknotify' )
			: esc_html__( 'Pending', 'stocknotify' );
	}

	/**
	 * Subscribed date column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_created_at( $item ) {
		return esc_html( Stocknotify_Subscribers_Page::format_date( $item->created_at ) );
	}

	/**
	 * Notified date column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_notified_at( $item ) {
		$date = Stocknotify_Subscribers_Page::format_date( $item->notified_at );

		return $date ? esc_html( $date ) : '<span aria-hidden="true">&ndash;</span>';
	}

	/**
	 * Fallback for any column without its own method.
	 *
	 * @param object $item        Row.
	 * @param string $column_name Column key.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( (string) $item->$column_name ) : '';
	}
}
