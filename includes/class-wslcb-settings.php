<?php
/**
 * Settings page (Products > Badge Settings).
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the global plugin settings.
 */
class WSLCB_Settings {

	const OPTION = 'wslcb_settings';
	const GROUP  = 'wslcb_settings_group';
	const PAGE   = 'wslcb-settings';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_wslcb_create_starter_badges', array( __CLASS__, 'create_starter_badges' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'capability' ) );
	}

	/**
	 * Capability required to manage settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'manage_woocommerce';
	}

	/**
	 * URL of the settings page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return add_query_arg(
			array(
				'post_type' => 'product',
				'page'      => self::PAGE,
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'              => 1,
			'display_location'     => 'image',
			'image_position'       => 'top-left',
			'description_position' => 'before',
			'show_on_shop'         => 1,
			'show_on_single'       => 1,
			'max_badges'           => 3,
			'hide_sale_flash'      => 0,
			'font_size'            => 12,
		);
	}

	/**
	 * Allowed values for select fields.
	 *
	 * @return array
	 */
	public static function choices() {
		return array(
			'display_location'     => array(
				'image'       => __( 'Over the product image (default)', 'webspacelab-product-badges-for-woocommerce' ),
				'description' => __( 'In the product description', 'webspacelab-product-badges-for-woocommerce' ),
				'both'        => __( 'Both: over the image and in the description', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'image_position'       => array(
				'top-left'     => __( 'Top left', 'webspacelab-product-badges-for-woocommerce' ),
				'top-right'    => __( 'Top right', 'webspacelab-product-badges-for-woocommerce' ),
				'bottom-left'  => __( 'Bottom left', 'webspacelab-product-badges-for-woocommerce' ),
				'bottom-right' => __( 'Bottom right', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'description_position' => array(
				'before' => __( 'Before the short description', 'webspacelab-product-badges-for-woocommerce' ),
				'after'  => __( 'After the short description', 'webspacelab-product-badges-for-woocommerce' ),
			),
		);
	}

	/**
	 * Get all settings or a single setting.
	 *
	 * @param string|null $key Setting key.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		$settings = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		if ( null === $key ) {
			return $settings;
		}
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Add the settings submenu under Products.
	 *
	 * @return void
	 */
	public static function add_menu() {
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'Badge Settings', 'webspacelab-product-badges-for-woocommerce' ),
			__( 'Badge Settings', 'webspacelab-product-badges-for-woocommerce' ),
			self::capability(),
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register setting, sections and fields.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		$choices = self::choices();

		add_settings_section( 'wslcb_display', __( 'Display', 'webspacelab-product-badges-for-woocommerce' ), '__return_false', self::PAGE );
		add_settings_section( 'wslcb_visibility', __( 'Visibility', 'webspacelab-product-badges-for-woocommerce' ), '__return_false', self::PAGE );
		add_settings_section( 'wslcb_style', __( 'Style', 'webspacelab-product-badges-for-woocommerce' ), '__return_false', self::PAGE );

		$fields = array(
			'enabled'              => array(
				'section' => 'wslcb_display',
				'title'   => __( 'Enable badges', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Show product badges on the storefront', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'display_location'     => array(
				'section'     => 'wslcb_display',
				'title'       => __( 'Badge location', 'webspacelab-product-badges-for-woocommerce' ),
				'type'        => 'select',
				'options'     => $choices['display_location'],
				'description' => __( 'Where badges are shown. On shop pages, description badges appear below the product title.', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'image_position'       => array(
				'section' => 'wslcb_display',
				'title'   => __( 'Position on image', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'select',
				'options' => $choices['image_position'],
			),
			'description_position' => array(
				'section'     => 'wslcb_display',
				'title'       => __( 'Position in description', 'webspacelab-product-badges-for-woocommerce' ),
				'type'        => 'select',
				'options'     => $choices['description_position'],
				'description' => __( 'Used on the single product page.', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'show_on_shop'         => array(
				'section' => 'wslcb_visibility',
				'title'   => __( 'Shop and archive pages', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Show badges in product lists (shop, categories, related products, product blocks)', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'show_on_single'       => array(
				'section' => 'wslcb_visibility',
				'title'   => __( 'Single product page', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Show badges on the single product page', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'max_badges'           => array(
				'section'     => 'wslcb_visibility',
				'title'       => __( 'Maximum badges per product', 'webspacelab-product-badges-for-woocommerce' ),
				'type'        => 'number',
				'min'         => 0,
				'max'         => 20,
				'description' => __( 'Use 0 for no limit. Badges are shown in their "Order" value, lowest first.', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'hide_sale_flash'      => array(
				'section' => 'wslcb_visibility',
				'title'   => __( 'Default sale badge', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'       => __( 'Hide the default WooCommerce "Sale!" badge', 'webspacelab-product-badges-for-woocommerce' ),
				'description' => __( 'Useful if the default sale badge overlaps your badges, or if you use your own sale badge with {discount}.', 'webspacelab-product-badges-for-woocommerce' ),
			),
			'font_size'            => array(
				'section' => 'wslcb_style',
				'title'   => __( 'Font size (px)', 'webspacelab-product-badges-for-woocommerce' ),
				'type'    => 'number',
				'min'     => 8,
				'max'     => 40,
			),
		);

		foreach ( $fields as $key => $field ) {
			$field['key'] = $key;
			add_settings_field(
				'wslcb-' . $key,
				$field['title'],
				array( __CLASS__, 'render_field' ),
				self::PAGE,
				$field['section'],
				array_merge( $field, array( 'label_for' => 'wslcb-' . $key ) )
			);
		}
	}

	/**
	 * Render a single settings field.
	 *
	 * @param array $args Field arguments.
	 * @return void
	 */
	public static function render_field( $args ) {
		$key   = $args['key'];
		$value = self::get( $key );
		$name  = self::OPTION . '[' . $key . ']';
		$id    = 'wslcb-' . $key;

		switch ( $args['type'] ) {
			case 'checkbox':
				?>
				<label>
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( 1, (int) $value ); ?> />
					<?php echo esc_html( $args['label'] ); ?>
				</label>
				<?php
				break;

			case 'select':
				?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<?php foreach ( $args['options'] as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php
				break;

			case 'number':
				?>
				<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" min="<?php echo esc_attr( (string) $args['min'] ); ?>" max="<?php echo esc_attr( (string) $args['max'] ); ?>" step="1" />
				<?php
				break;
		}

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$choices  = self::choices();
		$output   = array();

		foreach ( array( 'enabled', 'show_on_shop', 'show_on_single', 'hide_sale_flash' ) as $key ) {
			$output[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		foreach ( array( 'display_location', 'image_position', 'description_position' ) as $key ) {
			$value          = isset( $input[ $key ] ) ? sanitize_key( $input[ $key ] ) : '';
			$output[ $key ] = array_key_exists( $value, $choices[ $key ] ) ? $value : $defaults[ $key ];
		}

		$output['max_badges'] = isset( $input['max_badges'] ) ? max( 0, min( 20, (int) $input['max_badges'] ) ) : $defaults['max_badges'];
		$output['font_size']  = isset( $input['font_size'] ) ? max( 8, min( 40, absint( $input['font_size'] ) ) ) : $defaults['font_size'];

		return $output;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag set by our own redirect.
		$created = isset( $_GET['wslcb_created'] ) ? absint( $_GET['wslcb_created'] ) : null;
		?>
		<div class="wrap wslcb-settings">
			<h1><?php esc_html_e( 'Badge Settings', 'webspacelab-product-badges-for-woocommerce' ); ?></h1>

			<?php if ( null !== $created ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						printf(
							/* translators: %d: number of badges created. */
							esc_html( _n( '%d starter badge was created.', '%d starter badges were created.', $created, 'webspacelab-product-badges-for-woocommerce' ) ),
							(int) $created
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<p>
				<?php esc_html_e( 'These settings apply to all badges. To create or edit badges, go to Products > Badges.', 'webspacelab-product-badges-for-woocommerce' ); ?>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WSLCB_Post_Type::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage badges', 'webspacelab-product-badges-for-woocommerce' ); ?></a>
			</p>

			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>

			<hr />
			<h2><?php esc_html_e( 'Starter badges', 'webspacelab-product-badges-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Create four ready-made badges to start from: Hot (featured products), Organic (manual), New (products added in the last 30 days) and Sale (shows the discount percentage). You can edit or delete them afterwards.', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="wslcb_create_starter_badges" />
				<?php wp_nonce_field( 'wslcb_create_starter_badges' ); ?>
				<?php submit_button( __( 'Create starter badges', 'webspacelab-product-badges-for-woocommerce' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Create a set of example badges.
	 *
	 * @return void
	 */
	public static function create_starter_badges() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'webspacelab-product-badges-for-woocommerce' ) );
		}
		check_admin_referer( 'wslcb_create_starter_badges' );

		$starters = array(
			array(
				'title'      => __( 'Hot', 'webspacelab-product-badges-for-woocommerce' ),
				'text'       => '',
				'bg_color'   => '#d63638',
				'text_color' => '#ffffff',
				'shape'      => 'rounded',
				'rule'       => 'featured',
			),
			array(
				'title'      => __( 'Organic', 'webspacelab-product-badges-for-woocommerce' ),
				'text'       => '',
				'bg_color'   => '#2e7d32',
				'text_color' => '#ffffff',
				'shape'      => 'pill',
				'rule'       => 'manual',
			),
			array(
				'title'      => __( 'New', 'webspacelab-product-badges-for-woocommerce' ),
				'text'       => '',
				'bg_color'   => '#2271b1',
				'text_color' => '#ffffff',
				'shape'      => 'square',
				'rule'       => 'new',
			),
			array(
				'title'      => __( 'Sale', 'webspacelab-product-badges-for-woocommerce' ),
				/* translators: {discount} is a placeholder that is replaced with the discount percentage. Keep it as is. */
				'text'       => __( '{discount} OFF', 'webspacelab-product-badges-for-woocommerce' ),
				'bg_color'   => '#f0a500',
				'text_color' => '#1d2327',
				'shape'      => 'circle',
				'rule'       => 'on_sale',
			),
		);

		$created = 0;
		foreach ( $starters as $index => $starter ) {
			$post_id = wp_insert_post(
				array(
					'post_type'   => WSLCB_Post_Type::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $starter['title'],
					'menu_order'  => $index,
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				continue;
			}
			foreach ( array( 'text', 'bg_color', 'text_color', 'shape', 'rule' ) as $key ) {
				update_post_meta( $post_id, '_wslcb_' . $key, $starter[ $key ] );
			}
			update_post_meta( $post_id, '_wslcb_new_days', 30 );
			++$created;
		}

		wp_safe_redirect( add_query_arg( 'wslcb_created', $created, self::page_url() ) );
		exit;
	}
}
