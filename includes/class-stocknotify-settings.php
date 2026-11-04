<?php
/**
 * Plugin settings: option storage, defaults and the settings screen.
 *
 * @package StockNotify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores form text and placement options and renders WooCommerce > StockNotify Settings.
 */
class Stocknotify_Settings {

	/**
	 * Option name (a single array holding every setting).
	 *
	 * @var string
	 */
	const OPTION = 'stocknotify_settings';

	/**
	 * Settings API group and page slug.
	 *
	 * @var string
	 */
	const SLUG = 'stocknotify-settings';

	/**
	 * Maximum length of any text setting.
	 *
	 * @var int
	 */
	const MAX_LENGTH = 200;

	/**
	 * Default values. Text defaults are translatable, so this is built at call time.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'auto_placement'  => 1,
			'prefill_email'   => 1,
			'heading'         => __( 'Notify me when this product is back in stock', 'stocknotify' ),
			'placeholder'     => __( 'Enter your email', 'stocknotify' ),
			'button_text'     => __( 'Notify Me', 'stocknotify' ),
			'success_message' => __( 'You will be notified by email when this product is back in stock.', 'stocknotify' ),
		);
	}

	/**
	 * Get one setting, falling back to its default when unset or empty.
	 *
	 * @param string $key Setting key.
	 * @return string|int
	 */
	public static function get( $key ) {
		$defaults = self::defaults();

		if ( ! isset( $defaults[ $key ] ) ) {
			return '';
		}

		$saved = get_option( self::OPTION, array() );

		// The checkbox is stored as 0/1, so "0" is a real value; text settings fall back when empty.
		if ( in_array( $key, array( 'auto_placement', 'prefill_email' ), true ) ) {
			return is_array( $saved ) && array_key_exists( $key, $saved ) ? (int) (bool) $saved[ $key ] : $defaults[ $key ];
		}

		if ( is_array( $saved ) && isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) {
			return (string) $saved[ $key ];
		}

		return $defaults[ $key ];
	}

	/**
	 * Set up hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'redirect_legacy_url' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'option_page_capability_' . self::SLUG, array( $this, 'capability' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( STOCKNOTIFY_PLUGIN_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Let shop managers, not only administrators, save these settings.
	 *
	 * @return string
	 */
	public function capability() {
		return Stocknotify_Subscribers_Page::CAPABILITY;
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = self::tab_url();

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'stocknotify' ) . '</a>' );

		return $links;
	}

	/**
	 * URL of the Settings tab on the StockNotify page.
	 *
	 * @return string
	 */
	public static function tab_url() {
		return add_query_arg(
			array(
				'page' => Stocknotify_Subscribers_Page::SLUG,
				'tab'  => 'settings',
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Send the old stand-alone settings URL to the Settings tab.
	 */
	public function redirect_legacy_url() {
		if ( isset( $_GET['page'] ) && self::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) ) && current_user_can( Stocknotify_Subscribers_Page::CAPABILITY ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- redirect only, no state change.
			wp_safe_redirect( self::tab_url() );
			exit;
		}
	}

	/**
	 * Register the option, section and fields with the Settings API.
	 */
	public function register_settings() {
		register_setting(
			self::SLUG,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'stocknotify_form',
			__( 'Subscription form', 'stocknotify' ),
			array( $this, 'render_section' ),
			self::SLUG
		);

		add_settings_field(
			'auto_placement',
			__( 'Automatic placement', 'stocknotify' ),
			array( $this, 'render_checkbox' ),
			self::SLUG,
			'stocknotify_form',
			array(
				'key'         => 'auto_placement',
				'label'       => __( 'Show the form automatically on product pages', 'stocknotify' ),
				'description' => __( 'Turn this off if you place the form yourself with the block or the [stocknotify] shortcode.', 'stocknotify' ),
			)
		);

		add_settings_field(
			'prefill_email',
			__( 'Prefill email', 'stocknotify' ),
			array( $this, 'render_checkbox' ),
			self::SLUG,
			'stocknotify_form',
			array(
				'key'         => 'prefill_email',
				'label'       => __( 'Prefill the email field for logged-in customers', 'stocknotify' ),
				'description' => __( 'Uses the customer\'s billing email, or their account email if none is saved.', 'stocknotify' ),
			)
		);

		$text_fields = array(
			'heading'         => __( 'Heading', 'stocknotify' ),
			'placeholder'     => __( 'Email placeholder', 'stocknotify' ),
			'button_text'     => __( 'Button text', 'stocknotify' ),
			'success_message' => __( 'Success message', 'stocknotify' ),
		);

		foreach ( $text_fields as $key => $label ) {
			add_settings_field(
				$key,
				$label,
				array( $this, 'render_text' ),
				self::SLUG,
				'stocknotify_form',
				array(
					'key'       => $key,
					'label_for' => 'stocknotify-' . $key,
				)
			);
		}
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * Text values equal to the default are not stored, so the default stays
	 * translatable if the site language changes.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array(
			'auto_placement' => empty( $input['auto_placement'] ) ? 0 : 1,
			'prefill_email'  => empty( $input['prefill_email'] ) ? 0 : 1,
		);

		foreach ( array( 'heading', 'placeholder', 'button_text', 'success_message' ) as $key ) {
			// options.php has already unslashed the submitted option array.
			$value = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
			$value = mb_substr( $value, 0, self::MAX_LENGTH );

			$clean[ $key ] = ( $value === $defaults[ $key ] ) ? '' : $value;
		}

		return $clean;
	}

	/**
	 * Section intro.
	 */
	public function render_section() {
		echo '<p>' . esc_html__( 'Customize the text customers see. Leave a field empty to use the default.', 'stocknotify' ) . '</p>';
	}

	/**
	 * Output a text input for a setting.
	 *
	 * @param array $args Field args (`key`).
	 */
	public function render_text( $args ) {
		$key      = $args['key'];
		$defaults = self::defaults();

		printf(
			'<input type="text" class="regular-text" id="%1$s" name="%2$s[%3$s]" value="%4$s" placeholder="%5$s" maxlength="%6$d" />',
			esc_attr( 'stocknotify-' . $key ),
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			esc_attr( self::get( $key ) ),
			esc_attr( $defaults[ $key ] ),
			(int) self::MAX_LENGTH
		);
	}

	/**
	 * Output a checkbox for a setting.
	 *
	 * @param array $args Field args (`key`, `label`, `description`).
	 */
	public function render_checkbox( $args ) {
		$key = $args['key'];

		printf(
			'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s[%3$s]" value="1" %4$s /> %5$s</label>',
			esc_attr( 'stocknotify-' . $key ),
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( (bool) self::get( $key ), true, false ),
			esc_html( $args['label'] )
		);

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Output the Settings tab content (called from the StockNotify page).
	 */
	public static function render_tab() {
		if ( ! current_user_can( Stocknotify_Subscribers_Page::CAPABILITY ) ) {
			return;
		}

		settings_errors();
		?>
		<form method="post" action="options.php">
			<?php
			settings_fields( self::SLUG );
			do_settings_sections( self::SLUG );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'Place the form yourself', 'stocknotify' ); ?></h2>
		<p>
			<?php esc_html_e( 'Use the "Back in Stock Notify" block in the block editor or the Site Editor, or add this shortcode:', 'stocknotify' ); ?>
		</p>
		<p><code>[stocknotify]</code> <?php esc_html_e( 'for the current product, or', 'stocknotify' ); ?> <code>[stocknotify product_id="123"]</code></p>
		<p class="description">
			<?php esc_html_e( 'The form only appears for out-of-stock products, and for variable products only when an out-of-stock variation is selected.', 'stocknotify' ); ?>
		</p>
		<?php
	}
}
