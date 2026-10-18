<?php
/**
 * Front-end rendering: assets and the subscription form.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues front-end assets and renders the subscription form on the
 * single product page for simple, variable, and individual variations.
 */
class Stocknotify_Public {

	/**
	 * Register front-end hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'init', array( $this, 'register_shortcode_and_block' ) );
		// Variable products: inside the variation wrapper, just above the Add to cart button.
		add_action( 'woocommerce_single_variation', array( $this, 'render_form' ), 15 );
		// Simple products: out-of-stock items have no cart form, so sit where the button would be.
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_form' ), 25 );
	}

	/**
	 * Enqueue CSS/JS on single product pages.
	 */
	public function enqueue_assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$this->load_assets();
	}

	/**
	 * Enqueue CSS/JS. Safe to call more than once and late (from a shortcode
	 * or block on a page that is not a single product).
	 */
	private function load_assets() {
		static $localized = false;

		wp_enqueue_style(
			'stocknotify-public',
			STOCKNOTIFY_PLUGIN_URL . 'frontend/css/stocknotify-public.css',
			array(),
			STOCKNOTIFY_VERSION
		);

		wp_enqueue_script(
			'stocknotify-public',
			STOCKNOTIFY_PLUGIN_URL . 'frontend/js/stocknotify-public.js',
			array( 'jquery' ),
			STOCKNOTIFY_VERSION,
			true
		);

		if ( $localized ) {
			return;
		}

		$localized = true;

		wp_localize_script(
			'stocknotify-public',
			'stocknotifyPublic',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'emailRequired' => __( 'Please enter your email address.', 'stocknotify' ),
					'submitting'    => __( 'Submitting…', 'stocknotify' ),
					'genericError'  => __( 'Something went wrong. Please try again.', 'stocknotify' ),
				),
			)
		);
	}

	/**
	 * Register the [stocknotify] shortcode and the Back in Stock Notify block.
	 */
	public function register_shortcode_and_block() {
		add_shortcode( 'stocknotify', array( $this, 'shortcode' ) );

		wp_register_script(
			'stocknotify-block-editor',
			STOCKNOTIFY_PLUGIN_URL . 'blocks/notify-form/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			STOCKNOTIFY_VERSION,
			true
		);

		wp_set_script_translations( 'stocknotify-block-editor', 'stocknotify' );

		register_block_type(
			STOCKNOTIFY_PLUGIN_DIR . 'blocks/notify-form',
			array( 'render_callback' => array( $this, 'render_block' ) )
		);
	}

	/**
	 * [stocknotify] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes (`product_id`).
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'product_id' => 0 ), $atts, 'stocknotify' );

		return $this->get_form_html( absint( $atts['product_id'] ) );
	}

	/**
	 * Render callback for the block.
	 *
	 * @param array $attributes Block attributes (`productId`).
	 * @return string
	 */
	public function render_block( $attributes ) {
		$html = $this->get_form_html( isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0 );

		if ( '' === $html ) {
			return '';
		}

		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Build the form for a manually placed shortcode or block.
	 *
	 * @param int $product_id Product ID, or 0 for the current product.
	 * @return string Empty when there is nothing to show.
	 */
	private function get_form_html( $product_id ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		if ( $product_id ) {
			$product = wc_get_product( $product_id );
		} elseif ( isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product ) {
			$product = $GLOBALS['product'];
		} elseif ( is_singular( 'product' ) ) {
			$product = wc_get_product( get_the_ID() );
		} else {
			$product = null;
		}

		if ( ! $product instanceof WC_Product || $product->is_type( 'variation' ) || 'publish' !== get_post_status( $product->get_id() ) ) {
			return '';
		}

		$is_variable = $product->is_type( 'variable' );

		if ( ! $is_variable && $product->is_in_stock() ) {
			return '';
		}

		$this->load_assets();

		ob_start();
		$this->render_template(
			'subscription-form.php',
			array(
				'product_id' => $product->get_id(),
				'hidden'     => $is_variable,
			)
		);

		return (string) ob_get_clean();
	}

	/**
	 * Render the subscription form for the current product.
	 *
	 * For simple products the form only appears when the product is out
	 * of stock. For variable products the form is rendered hidden and is
	 * shown/hidden by JavaScript as the shopper selects a variation.
	 */
	public function render_form() {
		global $product;

		if ( ! $product instanceof WC_Product || ! Stocknotify_Settings::get( 'auto_placement' ) ) {
			return;
		}

		$is_variable = $product->is_type( 'variable' );

		// Render each product type from exactly one hook.
		if ( doing_action( 'woocommerce_single_variation' ) !== $is_variable ) {
			return;
		}

		if ( ! $is_variable && $product->is_in_stock() ) {
			return;
		}

		$this->render_template(
			'subscription-form.php',
			array(
				'product_id' => $product->get_id(),
				'hidden'     => $is_variable,
			)
		);
	}

	/**
	 * Load a template from templates/, falling back to a theme override
	 * at stocknotify/{template} if one exists.
	 *
	 * @param string $template File name inside templates/.
	 * @param array  $args     Variables made available to the template as $args.
	 */
	private function render_template( $template, $args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $args is read by the included template.
		$theme_override = locate_template( 'stocknotify/' . $template );
		$path           = $theme_override ? $theme_override : STOCKNOTIFY_PLUGIN_DIR . 'templates/' . $template;

		if ( ! file_exists( $path ) ) {
			return;
		}

		include $path;
	}
}
