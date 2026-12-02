<?php
/**
 * Keeps StockNotify from running at the same time as RestockRadar.
 *
 * RestockRadar is the full version of this plugin. Both at once would show
 * shoppers two sign-up boxes and send them two emails, so when RestockRadar is
 * the plugin in charge, StockNotify pauses itself: it adds nothing to the shop
 * and sends no emails. Its saved waiting list is left untouched.
 *
 * RestockRadar follows the matching rule, so only one of the two is ever
 * paused. If RestockRadar was switched on while StockNotify was already
 * running, RestockRadar is the one that waits until the owner chooses.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether StockNotify should sit out, and says so in the admin.
 */
class Stocknotify_Compat {

	/**
	 * Option RestockRadar keeps: 'no' while it is paused behind StockNotify,
	 * anything else (or nothing) when it is the plugin in charge.
	 *
	 * @var string
	 */
	const RESTOCKRADAR_TAKEOVER_OPTION = 'restockradar_takeover';

	/**
	 * Register the paused-mode notice. Only created while StockNotify is
	 * paused, so a normal install never runs any of this.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'maybe_render_notice' ) );
	}

	/**
	 * Whether RestockRadar is switched on.
	 *
	 * @return bool
	 */
	public static function restockradar_active() {
		return defined( 'RESTOCKRADAR_VERSION' ) || class_exists( 'RestockRadar', false );
	}

	/**
	 * Whether StockNotify should sit out: RestockRadar is on and is the one in
	 * charge (it is not itself waiting behind StockNotify).
	 *
	 * @return bool
	 */
	public static function is_paused() {
		return self::restockradar_active() && 'no' !== get_option( self::RESTOCKRADAR_TAKEOVER_OPTION, 'yes' );
	}

	/**
	 * Explain on the Plugins screen why StockNotify is doing nothing, and where
	 * the saved waiting list can be brought across.
	 */
	public function maybe_render_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$move_url = add_query_arg(
			array(
				'page' => 'restockradar-subscribers',
				'tab'  => 'settings',
			),
			admin_url( 'admin.php' )
		) . '#restockradar-move';

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'StockNotify is paused.', 'stocknotify' ),
			esc_html__( 'RestockRadar is running, and only one back in stock plugin can run at a time. So StockNotify adds no sign-up box and sends no emails. Your StockNotify waiting list is still saved. You can deactivate StockNotify once you have moved it.', 'stocknotify' ),
			esc_url( $move_url ),
			esc_html__( 'Move my waiting list to RestockRadar', 'stocknotify' )
		);
	}
}
