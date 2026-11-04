<?php
/**
 * Admin screen listing subscribers, with bulk delete and CSV export.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers WooCommerce > StockNotify and handles its delete and export actions.
 */
class Stocknotify_Subscribers_Page {

	/**
	 * Menu/page slug.
	 *
	 * @var string
	 */
	const SLUG = 'stocknotify-subscribers';

	/**
	 * Capability required to view, delete and export subscribers.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Rows fetched per query while streaming the CSV export.
	 *
	 * @var int
	 */
	const EXPORT_BATCH = 500;

	/**
	 * Products shown on the Demand tab.
	 *
	 * @var int
	 */
	const DEMAND_LIMIT = 50;

	/**
	 * Product/variation rows fetched before grouping by product.
	 *
	 * @var int
	 */
	const DEMAND_ROWS = 500;

	/**
	 * Days counted for "recently notified" on the Demand tab.
	 *
	 * @var int
	 */
	const DEMAND_DAYS = 30;

	/**
	 * List table instance, created on page load.
	 *
	 * @var Stocknotify_Subscribers_Table|null
	 */
	private $table = null;

	/**
	 * Set up hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_stocknotify_export', array( $this, 'handle_export' ) );
	}

	/**
	 * Add the submenu under WooCommerce.
	 */
	public function register_menu() {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'StockNotify', 'stocknotify' ),
			__( 'StockNotify', 'stocknotify' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'on_load' ) );
		}
	}

	/**
	 * Build the list table and process delete actions before any output.
	 */
	public function on_load() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		if ( 'subscribers' !== $this->current_tab() ) {
			return;
		}

		require_once STOCKNOTIFY_PLUGIN_DIR . 'includes/class-stocknotify-subscribers-table.php';

		$this->table = new Stocknotify_Subscribers_Table();
		$action      = $this->table->current_action();

		if ( 'delete' === $action ) {
			$id = isset( $_GET['subscriber'] ) ? absint( wp_unslash( $_GET['subscriber'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.

			check_admin_referer( 'stocknotify_delete_' . $id );

			$this->redirect_after_delete( Stocknotify_DB::delete_by_ids( array( $id ) ) );
		}

		if ( 'bulk-delete' === $action ) {
			check_admin_referer( 'bulk-subscribers' );

			$ids = isset( $_REQUEST['subscriber'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['subscriber'] ) ) : array();

			$this->redirect_after_delete( Stocknotify_DB::delete_by_ids( $ids ) );
		}
	}

	/**
	 * Redirect back to the list with a deleted-count notice.
	 *
	 * @param int $deleted Number of rows removed.
	 */
	private function redirect_after_delete( $deleted ) {
		$args = array(
			'page'    => self::SLUG,
			'deleted' => (int) $deleted,
		);

		$status = $this->current_status();
		if ( $status ) {
			$args['status'] = $status;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Current tab: `subscribers` (default), `demand` or `settings`.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return in_array( $tab, array( 'demand', 'settings' ), true ) ? $tab : 'subscribers';
	}

	/**
	 * Output the Demand tab: products ranked by customers waiting.
	 */
	private function render_demand_tab() {
		$rows = Stocknotify_DB::get_demand( self::DEMAND_ROWS, self::DEMAND_DAYS );

		// Group variation rows under their parent product; simple products are a group of one.
		$groups = array();
		foreach ( $rows as $row ) {
			$pid = (int) $row->product_id;

			if ( ! isset( $groups[ $pid ] ) ) {
				$groups[ $pid ] = array(
					'waiting'   => 0,
					'notified'  => 0,
					'oldest'    => '',
					'own'       => null,
					'variation' => array(),
				);
			}

			$groups[ $pid ]['waiting']  += (int) $row->waiting;
			$groups[ $pid ]['notified'] += (int) $row->notified_recent;

			if ( $row->oldest && ( '' === $groups[ $pid ]['oldest'] || $row->oldest < $groups[ $pid ]['oldest'] ) ) {
				$groups[ $pid ]['oldest'] = $row->oldest;
			}

			if ( (int) $row->variation_id ) {
				$groups[ $pid ]['variation'][] = $row;
			} else {
				$groups[ $pid ]['own'] = $row;
			}
		}

		uasort(
			$groups,
			function ( $a, $b ) {
				return $b['waiting'] <=> $a['waiting'];
			}
		);
		$groups = array_slice( $groups, 0, self::DEMAND_LIMIT, true );

		if ( ! $groups ) {
			echo '<p>' . esc_html__( 'No customers are waiting for a product right now.', 'stocknotify' ) . '</p>';
			return;
		}

		echo '<p>' . esc_html__( 'Products and variations ranked by the number of customers waiting for them. Restock the top of this list first.', 'stocknotify' ) . '</p>';
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Product', 'stocknotify' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Waiting', 'stocknotify' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Longest wait', 'stocknotify' ); ?></th>
					<th scope="col">
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( __( 'Notified (last %d days)', 'stocknotify' ), self::DEMAND_DAYS ) );
						?>
					</th>
					<th scope="col"><?php esc_html_e( 'Stock', 'stocknotify' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $groups as $product_id => $group ) : ?>
					<?php
					$item     = self::describe_item( $product_id, 0 );
					$is_var   = ! empty( $group['variation'] );
					$oldest   = $group['oldest'] ? strtotime( $group['oldest'] . ' UTC' ) : 0;
					$parent   = wc_get_product( $product_id );
					$stock_tx = '&mdash;';

					if ( $parent && ! $is_var ) {
						$stock_tx = esc_html( $parent->is_in_stock() ? __( 'In stock', 'stocknotify' ) : __( 'Out of stock', 'stocknotify' ) );
					} elseif ( $is_var ) {
						$out = 0;
						foreach ( $group['variation'] as $var_row ) {
							$var_obj = wc_get_product( (int) $var_row->variation_id );
							if ( $var_obj && ! $var_obj->is_in_stock() ) {
								++$out;
							}
						}
						/* translators: %s: number of variations. */
						$stock_tx = esc_html( sprintf( _n( '%s variation out of stock', '%s variations out of stock', $out, 'stocknotify' ), number_format_i18n( $out ) ) );
					}
					?>
					<tr>
						<td>
							<?php if ( $item['edit_url'] ) : ?>
								<a href="<?php echo esc_url( $item['edit_url'] ); ?>"><strong><?php echo esc_html( $item['product'] ); ?></strong></a>
							<?php else : ?>
								<strong><?php echo esc_html( $item['product'] ); ?></strong>
							<?php endif; ?>
							<?php if ( $is_var ) : ?>
								<br /><span class="description"><?php esc_html_e( 'Variable product', 'stocknotify' ); ?></span>
							<?php endif; ?>
						</td>
						<td><strong><?php echo esc_html( number_format_i18n( $group['waiting'] ) ); ?></strong></td>
						<td><?php echo $oldest ? esc_html( human_time_diff( $oldest ) ) : '&mdash;'; ?></td>
						<td><?php echo esc_html( number_format_i18n( $group['notified'] ) ); ?></td>
						<td><?php echo $stock_tx; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above or a static entity. ?></td>
					</tr>
					<?php foreach ( $group['variation'] as $var_row ) : ?>
						<?php
						$var_item   = self::describe_item( $product_id, (int) $var_row->variation_id );
						$var_obj    = wc_get_product( (int) $var_row->variation_id );
						$var_oldest = $var_row->oldest ? strtotime( $var_row->oldest . ' UTC' ) : 0;
						$var_label  = $var_item['variation'] ? $var_item['variation'] : sprintf( /* translators: %d: variation ID. */ __( 'Variation #%d', 'stocknotify' ), (int) $var_row->variation_id );
						?>
						<tr>
							<td style="padding-left:2em;">&#8627; <?php echo esc_html( $var_label ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $var_row->waiting ) ); ?></td>
							<td><?php echo $var_oldest ? esc_html( human_time_diff( $var_oldest ) ) : '&mdash;'; ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $var_row->notified_recent ) ); ?></td>
							<td>
								<?php
								if ( ! $var_obj ) {
									echo '&mdash;';
								} else {
									echo esc_html( $var_obj->is_in_stock() ? __( 'In stock', 'stocknotify' ) : __( 'Out of stock', 'stocknotify' ) );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Output the page heading and tab navigation.
	 *
	 * @param string $tab Active tab.
	 */
	private function render_tabs( $tab ) {
		$base = admin_url( 'admin.php?page=' . self::SLUG );
		$tabs = array(
			'subscribers' => array( __( 'Subscribers', 'stocknotify' ), $base ),
			'demand'      => array( __( 'Demand', 'stocknotify' ), add_query_arg( 'tab', 'demand', $base ) ),
			'settings'    => array( __( 'Settings', 'stocknotify' ), add_query_arg( 'tab', 'settings', $base ) ),
		);

		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'StockNotify sections', 'stocknotify' ) . '">';
		foreach ( $tabs as $key => $data ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
				esc_url( $data[1] ),
				$key === $tab ? ' nav-tab-active' : '',
				$key === $tab ? ' aria-current="page"' : '',
				esc_html( $data[0] )
			);
		}
		echo '</nav>';
	}

	/**
	 * Read the status filter from the request (read-only, whitelisted).
	 *
	 * @return string `pending`, `notified` or an empty string.
	 */
	private function current_status() {
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return in_array( $status, array( 'pending', 'notified' ), true ) ? $status : '';
	}

	/**
	 * Read the search term from the request (read-only).
	 *
	 * @return string
	 */
	private function current_search() {
		return isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Output the page.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'stocknotify' ), 403 );
		}

		$tab = $this->current_tab();

		if ( 'subscribers' !== $tab ) {
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'StockNotify', 'stocknotify' ); ?></h1>
				<?php $this->render_tabs( $tab ); ?>
				<?php
				if ( 'demand' === $tab ) {
					$this->render_demand_tab();
				} else {
					Stocknotify_Settings::render_tab();
				}
				?>
			</div>
			<?php
			return;
		}

		if ( ! $this->table ) {
			return;
		}

		$status = $this->current_status();
		$search = $this->current_search();

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'stocknotify_export',
					'status' => $status,
					's'      => $search,
				),
				admin_url( 'admin-post.php' )
			),
			'stocknotify_export'
		);

		$deleted = isset( $_GET['deleted'] ) ? absint( wp_unslash( $_GET['deleted'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only count.

		$this->table->prepare_items();
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'StockNotify', 'stocknotify' ); ?></h1>
			<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Export CSV', 'stocknotify' ); ?></a>
			<hr class="wp-header-end">

			<?php $this->render_tabs( $tab ); ?>

			<?php if ( $deleted > 0 ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of subscriptions deleted. */
								_n( '%s subscription deleted.', '%s subscriptions deleted.', $deleted, 'stocknotify' ),
								number_format_i18n( $deleted )
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php $this->table->views(); ?>

			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
				<?php if ( $status ) : ?>
					<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
				<?php endif; ?>
				<?php
				$this->table->search_box( __( 'Search emails', 'stocknotify' ), 'stocknotify-search' );
				$this->table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Stream the current filter as a CSV download.
	 */
	public function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to export subscribers.', 'stocknotify' ), 403 );
		}

		check_admin_referer( 'stocknotify_export' );

		$args = array(
			'status'  => $this->current_status(),
			'search'  => $this->current_search(),
			'orderby' => 'created_at',
			'order'   => 'DESC',
			'limit'   => self::EXPORT_BATCH,
			'offset'  => 0,
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="stocknotify-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming to the response, not the filesystem.

		// UTF-8 byte order mark so Excel reads accented characters correctly.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv(
			$out,
			array(
				__( 'Email', 'stocknotify' ),
				__( 'Product', 'stocknotify' ),
				__( 'Variation', 'stocknotify' ),
				__( 'Product ID', 'stocknotify' ),
				__( 'Variation ID', 'stocknotify' ),
				__( 'Status', 'stocknotify' ),
				__( 'Subscribed', 'stocknotify' ),
				__( 'Notified', 'stocknotify' ),
			)
		);

		do {
			$rows = Stocknotify_DB::query_subscribers( $args );

			foreach ( $rows as $row ) {
				$item = self::describe_item( (int) $row->product_id, (int) $row->variation_id );

				fputcsv(
					$out,
					array_map(
						array( __CLASS__, 'csv_safe' ),
						array(
							$row->email,
							$item['product'],
							$item['variation'],
							(int) $row->product_id,
							(int) $row->variation_id,
							$row->status,
							self::format_date( $row->created_at ),
							self::format_date( $row->notified_at ),
						)
					)
				);
			}

			$fetched         = count( $rows );
			$args['offset'] += self::EXPORT_BATCH;
		} while ( self::EXPORT_BATCH === $fetched );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Neutralise spreadsheet formula injection in a CSV cell.
	 *
	 * Cells starting with = + - @ tab or CR can be executed as formulas by
	 * Excel and similar tools, so they are prefixed with a single quote.
	 *
	 * @param mixed $value Cell value.
	 * @return mixed
	 */
	public static function csv_safe( $value ) {
		if ( is_string( $value ) && '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Describe the product and variation a subscription points at.
	 *
	 * @param int $product_id   Product (or parent product) ID.
	 * @param int $variation_id Variation ID, or 0.
	 * @return array {
	 *     @type string $product   Product title (plain text).
	 *     @type string $variation Variation attributes, or an empty string.
	 *     @type string $edit_url  Edit link, or an empty string if the product is gone.
	 * }
	 */
	public static function describe_item( $product_id, $variation_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return array(
				/* translators: %d: product ID. */
				'product'   => sprintf( __( 'Deleted product #%d', 'stocknotify' ), $product_id ),
				'variation' => '',
				'edit_url'  => '',
			);
		}

		$variation = '';
		if ( $variation_id ) {
			$variation_product = wc_get_product( $variation_id );
			if ( $variation_product ) {
				$variation = wp_strip_all_tags( wc_get_formatted_variation( $variation_product, true ) );
			}
		}

		return array(
			'product'   => wp_strip_all_tags( $product->get_name() ),
			'variation' => $variation,
			'edit_url'  => (string) get_edit_post_link( $product_id, 'raw' ),
		);
	}

	/**
	 * Format a stored UTC datetime in the site's timezone.
	 *
	 * @param string|null $gmt MySQL datetime in UTC, or null.
	 * @return string Empty string when there is no date.
	 */
	public static function format_date( $gmt ) {
		if ( empty( $gmt ) || '0000-00-00 00:00:00' === $gmt ) {
			return '';
		}

		$timestamp = strtotime( $gmt . ' UTC' );

		return $timestamp ? wp_date( 'Y-m-d H:i', $timestamp ) : '';
	}
}
