<?php
/**
 * Badge custom post type and its edit screen.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the badge post type (Products > Badges).
 */
class WSLCB_Post_Type {

	const POST_TYPE = 'wslcb_badge';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'admin_list_order' ) );
	}

	/**
	 * Sort the admin badge list by the badge "Order" value unless another sort is chosen.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function admin_list_order( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) || $query->get( 'orderby' ) ) {
			return;
		}
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
	}

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Product Badges', 'webspacelab-product-badges-for-woocommerce' ),
					'singular_name'      => __( 'Product Badge', 'webspacelab-product-badges-for-woocommerce' ),
					'menu_name'          => __( 'Badges', 'webspacelab-product-badges-for-woocommerce' ),
					'all_items'          => __( 'Badges', 'webspacelab-product-badges-for-woocommerce' ),
					'add_new'            => __( 'Add New Badge', 'webspacelab-product-badges-for-woocommerce' ),
					'add_new_item'       => __( 'Add New Badge', 'webspacelab-product-badges-for-woocommerce' ),
					'edit_item'          => __( 'Edit Badge', 'webspacelab-product-badges-for-woocommerce' ),
					'new_item'           => __( 'New Badge', 'webspacelab-product-badges-for-woocommerce' ),
					'search_items'       => __( 'Search Badges', 'webspacelab-product-badges-for-woocommerce' ),
					'not_found'          => __( 'No badges found.', 'webspacelab-product-badges-for-woocommerce' ),
					'not_found_in_trash' => __( 'No badges found in Trash.', 'webspacelab-product-badges-for-woocommerce' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'edit.php?post_type=product',
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'page-attributes' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
				'hierarchical'    => false,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Default badge values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			'text'       => '',
			'bg_color'   => '#d63638',
			'text_color' => '#ffffff',
			'shape'      => 'rounded',
			'rule'       => 'manual',
			'new_days'   => 30,
			'categories' => array(),
		);

		/**
		 * Filter the badge fields and their default values.
		 *
		 * Each key is stored as the post meta key "_wslcb_{key}" and loaded by get_badge().
		 * Add-ons that add fields must also save them on the wslcb_save_badge action.
		 *
		 * @param array $defaults Field => default value.
		 */
		return (array) apply_filters( 'wslcb_badge_defaults', $defaults );
	}

	/**
	 * Available shapes.
	 *
	 * @return array
	 */
	public static function shapes() {
		$shapes = array(
			'square'  => __( 'Square', 'webspacelab-product-badges-for-woocommerce' ),
			'rounded' => __( 'Rounded', 'webspacelab-product-badges-for-woocommerce' ),
			'pill'    => __( 'Pill', 'webspacelab-product-badges-for-woocommerce' ),
			'circle'  => __( 'Circle', 'webspacelab-product-badges-for-woocommerce' ),
		);

		/**
		 * Filter the available badge shapes. A shape "foo" gets the CSS class "wslcb-shape-foo".
		 *
		 * @param array $shapes Shape key => label.
		 */
		return (array) apply_filters( 'wslcb_badge_shapes', $shapes );
	}

	/**
	 * Available display rules.
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = array(
			'manual'       => __( 'Only products I select (on the product edit screen)', 'webspacelab-product-badges-for-woocommerce' ),
			'all'          => __( 'All products', 'webspacelab-product-badges-for-woocommerce' ),
			'on_sale'      => __( 'Products on sale', 'webspacelab-product-badges-for-woocommerce' ),
			'featured'     => __( 'Featured products', 'webspacelab-product-badges-for-woocommerce' ),
			'new'          => __( 'New products', 'webspacelab-product-badges-for-woocommerce' ),
			'out_of_stock' => __( 'Out of stock products', 'webspacelab-product-badges-for-woocommerce' ),
			'category'     => __( 'Products in selected categories', 'webspacelab-product-badges-for-woocommerce' ),
		);

		/**
		 * Filter the available "Show on" rules. Decide whether a custom rule matches
		 * a product with the wslcb_badge_matches_rule filter.
		 *
		 * @param array $rules Rule key => label.
		 */
		return (array) apply_filters( 'wslcb_badge_rules', $rules );
	}

	/**
	 * Get the stored values of a badge, with defaults filled in.
	 *
	 * @param int $post_id Badge ID.
	 * @return array
	 */
	public static function get_badge( $post_id ) {
		$data = array( 'id' => (int) $post_id );
		foreach ( self::defaults() as $key => $default ) {
			$value        = get_post_meta( $post_id, '_wslcb_' . $key, true );
			$data[ $key ] = ( '' === $value || null === $value ) ? $default : $value;
		}

		$data['categories'] = array_filter( array_map( 'absint', (array) $data['categories'] ) );
		$data['new_days']   = max( 1, absint( $data['new_days'] ) );
		if ( ! array_key_exists( $data['shape'], self::shapes() ) ) {
			$data['shape'] = 'rounded';
		}
		if ( ! array_key_exists( $data['rule'], self::rules() ) ) {
			$data['rule'] = 'manual';
		}
		$data['bg_color']   = sanitize_hex_color( $data['bg_color'] ) ? $data['bg_color'] : '#d63638';
		$data['text_color'] = sanitize_hex_color( $data['text_color'] ) ? $data['text_color'] : '#ffffff';
		$data['label']      = '' !== $data['text'] ? $data['text'] : get_post_field( 'post_title', $post_id );

		return $data;
	}

	/**
	 * Register the badge settings meta box.
	 *
	 * @return void
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'wslcb-badge-settings',
			__( 'Badge Settings', 'webspacelab-product-badges-for-woocommerce' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the badge settings meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$badge      = self::get_badge( $post->ID );
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		wp_nonce_field( 'wslcb_save_badge', 'wslcb_badge_nonce' );
		?>
		<table class="form-table wslcb-badge-form" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Preview', 'webspacelab-product-badges-for-woocommerce' ); ?></th>
				<td>
					<div class="wslcb-preview-area">
						<span id="wslcb-preview" class="wslcb-badge wslcb-shape-<?php echo esc_attr( $badge['shape'] ); ?>" data-fallback="<?php esc_attr_e( 'Badge', 'webspacelab-product-badges-for-woocommerce' ); ?>" style="<?php echo esc_attr( 'background-color:' . $badge['bg_color'] . ';color:' . $badge['text_color'] ); ?>"><?php echo esc_html( $badge['label'] ? $badge['label'] : __( 'Badge', 'webspacelab-product-badges-for-woocommerce' ) ); ?></span>
					</div>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wslcb-text"><?php esc_html_e( 'Badge text', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="wslcb-text" name="wslcb[text]" value="<?php echo esc_attr( $badge['text'] ); ?>" maxlength="60" />
					<p class="description"><?php esc_html_e( 'Leave empty to use the badge title. Use {discount} to show the sale percentage, for example "{discount} OFF".', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wslcb-bg-color"><?php esc_html_e( 'Background color', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td><input type="text" class="wslcb-color-field" id="wslcb-bg-color" name="wslcb[bg_color]" value="<?php echo esc_attr( $badge['bg_color'] ); ?>" data-default-color="#d63638" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="wslcb-text-color"><?php esc_html_e( 'Text color', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td><input type="text" class="wslcb-color-field" id="wslcb-text-color" name="wslcb[text_color]" value="<?php echo esc_attr( $badge['text_color'] ); ?>" data-default-color="#ffffff" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="wslcb-shape"><?php esc_html_e( 'Shape', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td>
					<select id="wslcb-shape" name="wslcb[shape]">
						<?php foreach ( self::shapes() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $badge['shape'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wslcb-rule"><?php esc_html_e( 'Show on', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td>
					<select id="wslcb-rule" name="wslcb[rule]">
						<?php foreach ( self::rules() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $badge['rule'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Whatever you choose here, you can also add this badge to any product by hand in the "Product Badges" box on the product edit screen.', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr class="wslcb-rule-row wslcb-rule-row-new">
				<th scope="row"><label for="wslcb-new-days"><?php esc_html_e( 'Product is new for', 'webspacelab-product-badges-for-woocommerce' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="wslcb-new-days" name="wslcb[new_days]" value="<?php echo esc_attr( (string) $badge['new_days'] ); ?>" min="1" max="365" step="1" />
					<?php esc_html_e( 'days after it was created', 'webspacelab-product-badges-for-woocommerce' ); ?>
				</td>
			</tr>
			<tr class="wslcb-rule-row wslcb-rule-row-category">
				<th scope="row"><?php esc_html_e( 'Categories', 'webspacelab-product-badges-for-woocommerce' ); ?></th>
				<td>
					<?php if ( empty( $categories ) || is_wp_error( $categories ) ) : ?>
						<p><?php esc_html_e( 'No product categories found.', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
					<?php else : ?>
						<fieldset class="wslcb-category-list">
							<legend class="screen-reader-text"><?php esc_html_e( 'Categories', 'webspacelab-product-badges-for-woocommerce' ); ?></legend>
							<?php foreach ( $categories as $term ) : ?>
								<label>
									<input type="checkbox" name="wslcb[categories][]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php checked( in_array( (int) $term->term_id, $badge['categories'], true ) ); ?> />
									<?php echo esc_html( $term->name ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'Products in sub-categories of a selected category are included.', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<?php
			/**
			 * Print extra rows in the badge settings table.
			 *
			 * @param array   $badge Badge data.
			 * @param WP_Post $post  Badge post.
			 */
			do_action( 'wslcb_badge_meta_box_fields', $badge, $post );
			?>
		</table>
		<?php
	}

	/**
	 * Validate the core badge fields.
	 *
	 * @param array $input Raw fields, already unslashed and run through sanitize_text_field().
	 * @return array Field => clean value, for the core fields only.
	 */
	public static function sanitize_fields( $input ) {
		$input      = is_array( $input ) ? $input : array();
		$defs       = self::defaults();
		$bg_color   = isset( $input['bg_color'] ) ? sanitize_hex_color( $input['bg_color'] ) : '';
		$text_color = isset( $input['text_color'] ) ? sanitize_hex_color( $input['text_color'] ) : '';
		$categories = array();

		if ( isset( $input['categories'] ) && is_array( $input['categories'] ) ) {
			foreach ( $input['categories'] as $term_id ) {
				$term_id = absint( $term_id );
				if ( $term_id && term_exists( $term_id, 'product_cat' ) ) {
					$categories[] = $term_id;
				}
			}
		}

		return array(
			'text'       => isset( $input['text'] ) ? sanitize_text_field( $input['text'] ) : '',
			'bg_color'   => $bg_color ? $bg_color : $defs['bg_color'],
			'text_color' => $text_color ? $text_color : $defs['text_color'],
			'shape'      => isset( $input['shape'] ) && array_key_exists( $input['shape'], self::shapes() ) ? $input['shape'] : $defs['shape'],
			'rule'       => isset( $input['rule'] ) && array_key_exists( $input['rule'], self::rules() ) ? $input['rule'] : $defs['rule'],
			'new_days'   => isset( $input['new_days'] ) ? max( 1, min( 365, absint( $input['new_days'] ) ) ) : $defs['new_days'],
			'categories' => $categories,
		);
	}

	/**
	 * Save badge settings.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['wslcb_badge_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wslcb_badge_nonce'] ) ), 'wslcb_save_badge' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$input = isset( $_POST['wslcb'] ) && is_array( $_POST['wslcb'] ) ? map_deep( wp_unslash( $_POST['wslcb'] ), 'sanitize_text_field' ) : array();

		foreach ( self::sanitize_fields( $input ) as $key => $value ) {
			update_post_meta( $post_id, '_wslcb_' . $key, $value );
		}

		/**
		 * Fires after a badge's settings are saved (nonce and capability already checked).
		 *
		 * @param int   $post_id Badge ID.
		 * @param array $input   Submitted badge fields, unslashed and run through sanitize_text_field().
		 */
		do_action( 'wslcb_save_badge', $post_id, $input );
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		return array(
			'cb'            => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'         => __( 'Title', 'webspacelab-product-badges-for-woocommerce' ),
			'wslcb_preview' => __( 'Preview', 'webspacelab-product-badges-for-woocommerce' ),
			'wslcb_rule'    => __( 'Show on', 'webspacelab-product-badges-for-woocommerce' ),
			'wslcb_order'   => __( 'Order', 'webspacelab-product-badges-for-woocommerce' ),
		);
	}

	/**
	 * List table column content.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function column_content( $column, $post_id ) {
		$badge = self::get_badge( $post_id );
		switch ( $column ) {
			case 'wslcb_preview':
				$label = str_replace( '{discount}', '25%', $badge['label'] );
				printf(
					'<span class="wslcb-badge wslcb-shape-%1$s" style="%2$s">%3$s</span>',
					esc_attr( $badge['shape'] ),
					esc_attr( 'background-color:' . $badge['bg_color'] . ';color:' . $badge['text_color'] ),
					esc_html( $label )
				);
				break;
			case 'wslcb_rule':
				$rules = self::rules();
				echo esc_html( $rules[ $badge['rule'] ] );
				break;
			case 'wslcb_order':
				echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
				break;
		}
	}

	/**
	 * Title field placeholder.
	 *
	 * @param string  $placeholder Placeholder.
	 * @param WP_Post $post        Post.
	 * @return string
	 */
	public static function title_placeholder( $placeholder, $post ) {
		if ( self::POST_TYPE === $post->post_type ) {
			return __( 'Badge name, e.g. Organic', 'webspacelab-product-badges-for-woocommerce' );
		}
		return $placeholder;
	}

	/**
	 * Admin assets for badge screens and the product edit screen.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_badge_screen   = self::POST_TYPE === $screen->post_type;
		$is_product_screen = 'product' === $screen->post_type && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );

		if ( ! $is_badge_screen && ! $is_product_screen ) {
			return;
		}

		wp_enqueue_style( 'wslcb-badges', WSLCB_URL . 'assets/css/frontend.css', array(), WSLCB_VERSION );
		wp_enqueue_style( 'wslcb-admin', WSLCB_URL . 'assets/css/admin.css', array(), WSLCB_VERSION );

		if ( $is_badge_screen && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wslcb-admin', WSLCB_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), WSLCB_VERSION, true );
		}
	}
}
