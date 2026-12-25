<?php
/**
 * "Product Badges" box on the product edit screen.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lets shop managers pick badges for a single product.
 */
class WSLCB_Product_Meta_Box {

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_product', array( __CLASS__, 'add' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	/**
	 * Register the meta box.
	 *
	 * @return void
	 */
	public static function add() {
		add_meta_box(
			'wslcb-product-badges',
			__( 'Product Badges', 'webspacelab-product-badges-for-woocommerce' ),
			array( __CLASS__, 'render' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param WP_Post $post Current product post.
	 * @return void
	 */
	public static function render( $post ) {
		$product   = wc_get_product( $post->ID );
		$selected  = $product ? array_map( 'absint', (array) $product->get_meta( '_wslcb_badges' ) ) : array();
		$hide_auto = $product && 'yes' === $product->get_meta( '_wslcb_hide_auto' );
		$badges    = WSLCB_Badges::get_all();
		$rules     = WSLCB_Post_Type::rules();

		wp_nonce_field( 'wslcb_save_product_badges', 'wslcb_product_nonce' );

		if ( empty( $badges ) ) {
			printf(
				'<p>%1$s <a href="%2$s">%3$s</a></p>',
				esc_html__( 'You have not created any badges yet.', 'webspacelab-product-badges-for-woocommerce' ),
				esc_url( admin_url( 'post-new.php?post_type=' . WSLCB_Post_Type::POST_TYPE ) ),
				esc_html__( 'Add a badge', 'webspacelab-product-badges-for-woocommerce' )
			);
			return;
		}
		?>
		<p><?php esc_html_e( 'Show these badges on this product:', 'webspacelab-product-badges-for-woocommerce' ); ?></p>
		<ul class="wslcb-product-badge-list">
			<?php foreach ( $badges as $badge_id => $badge ) : ?>
				<li>
					<label>
						<input type="checkbox" name="wslcb_product_badges[]" value="<?php echo esc_attr( (string) $badge_id ); ?>" <?php checked( in_array( (int) $badge_id, $selected, true ) ); ?> />
						<span class="wslcb-badge wslcb-shape-<?php echo esc_attr( $badge['shape'] ); ?>" style="<?php echo esc_attr( 'background-color:' . $badge['bg_color'] . ';color:' . $badge['text_color'] ); ?>"><?php echo esc_html( str_replace( '{discount}', '25%', $badge['label'] ) ); ?></span>
					</label>
					<?php if ( 'manual' !== $badge['rule'] ) : ?>
						<span class="description">
							<?php
							/* translators: %s: automatic rule, e.g. "Products on sale". */
							printf( esc_html__( 'Automatic: %s', 'webspacelab-product-badges-for-woocommerce' ), esc_html( $rules[ $badge['rule'] ] ) );
							?>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p>
			<label>
				<input type="checkbox" name="wslcb_hide_auto" value="yes" <?php checked( $hide_auto ); ?> />
				<?php esc_html_e( 'Hide automatic badges on this product', 'webspacelab-product-badges-for-woocommerce' ); ?>
			</label>
		</p>
		<p class="description">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WSLCB_Post_Type::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage badges', 'webspacelab-product-badges-for-woocommerce' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Save the selection onto the product object (WooCommerce saves it).
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save( $product ) {
		if ( ! isset( $_POST['wslcb_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wslcb_product_nonce'] ) ), 'wslcb_save_product_badges' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		$ids = array();
		if ( isset( $_POST['wslcb_product_badges'] ) && is_array( $_POST['wslcb_product_badges'] ) ) {
			foreach ( array_map( 'absint', wp_unslash( $_POST['wslcb_product_badges'] ) ) as $badge_id ) {
				if ( $badge_id && WSLCB_Post_Type::POST_TYPE === get_post_type( $badge_id ) ) {
					$ids[] = $badge_id;
				}
			}
		}

		if ( $ids ) {
			$product->update_meta_data( '_wslcb_badges', array_values( array_unique( $ids ) ) );
		} else {
			$product->delete_meta_data( '_wslcb_badges' );
		}

		if ( isset( $_POST['wslcb_hide_auto'] ) ) {
			$product->update_meta_data( '_wslcb_hide_auto', 'yes' );
		} else {
			$product->delete_meta_data( '_wslcb_hide_auto' );
		}
	}
}
