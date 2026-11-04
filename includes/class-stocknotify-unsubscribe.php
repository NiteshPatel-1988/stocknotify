<?php
/**
 * Signed unsubscribe links for notification emails.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds and handles the unsubscribe link included in every notification email.
 *
 * The link carries a subscription id and an HMAC of that id and the email, so it
 * cannot be forged or used to remove someone else's data. A GET request only
 * shows a confirmation button, so mail scanners that prefetch links do not
 * unsubscribe anyone. A POST (the button, or a mail client's one-click
 * List-Unsubscribe request) removes every subscription for that email address.
 */
class Stocknotify_Unsubscribe {

	/**
	 * Query argument holding the subscription id.
	 *
	 * @var string
	 */
	const QUERY_ARG = 'stocknotify_unsubscribe';

	/**
	 * Query argument holding the signature.
	 *
	 * @var string
	 */
	const TOKEN_ARG = 'stocknotify_token';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_handle' ) );
	}

	/**
	 * Sign a subscription id and email.
	 *
	 * @param int    $id    Subscription row id.
	 * @param string $email Subscriber email address.
	 * @return string
	 */
	private static function sign( $id, $email ) {
		return hash_hmac( 'sha256', (int) $id . '|' . strtolower( $email ), wp_salt( 'auth' ) );
	}

	/**
	 * Build the unsubscribe URL for a subscription.
	 *
	 * @param int    $id    Subscription row id.
	 * @param string $email Subscriber email address.
	 * @return string
	 */
	public static function get_url( $id, $email ) {
		return add_query_arg(
			array(
				self::QUERY_ARG => (int) $id,
				self::TOKEN_ARG => self::sign( $id, $email ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Show the confirmation page (GET) or process the request (POST).
	 */
	public function maybe_handle() {
		// The signature below authenticates this request, so no WordPress nonce is used (mail clients cannot send one).
		if ( ! isset( $_GET[ self::QUERY_ARG ], $_GET[ self::TOKEN_ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$id    = absint( wp_unslash( $_GET[ self::QUERY_ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = sanitize_text_field( wp_unslash( $_GET[ self::TOKEN_ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$email = $id ? Stocknotify_DB::get_email_by_id( $id ) : '';

		nocache_headers();

		if ( '' === $email ) {
			$this->message( __( 'You have already been unsubscribed.', 'stocknotify' ) );
		}

		if ( ! hash_equals( self::sign( $id, $email ), $token ) ) {
			$this->message( __( 'This unsubscribe link is not valid.', 'stocknotify' ), 400 );
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';

		if ( 'POST' === $method ) {
			Stocknotify_DB::delete_by_email( $email );

			$this->message( __( 'You have been unsubscribed and will receive no more back-in-stock emails from this store.', 'stocknotify' ) );
		}

		$this->confirm_page( self::get_url( $id, $email ) );
	}

	/**
	 * Output a confirmation form and stop.
	 *
	 * @param string $url Signed unsubscribe URL to post to.
	 */
	private function confirm_page( $url ) {
		$html  = '<p>' . esc_html__( 'Stop all back-in-stock emails from this store and remove your email address from its waiting lists?', 'stocknotify' ) . '</p>';
		$html .= '<form method="post" action="' . esc_url( $url ) . '">';
		$html .= '<button type="submit">' . esc_html__( 'Unsubscribe', 'stocknotify' ) . '</button>';
		$html .= '</form>';

		wp_die( $html, esc_html__( 'Unsubscribe', 'stocknotify' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every fragment is escaped above.
	}

	/**
	 * Output a plain message page and stop.
	 *
	 * @param string $text   Message text.
	 * @param int    $status HTTP status code.
	 */
	private function message( $text, $status = 200 ) {
		wp_die( esc_html( $text ), esc_html__( 'Unsubscribe', 'stocknotify' ), array( 'response' => (int) $status ) );
	}
}
