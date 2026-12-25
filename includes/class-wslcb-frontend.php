<?php
/**
 * Storefront output.
 *
 * Block themes and product blocks are handled with render_block filters,
 * classic themes with the standard WooCommerce template hooks.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders badges on the storefront.
 */
class WSLCB_Frontend {

	/**
	 * Locations already used for the main product on a single product page.
	 *
	 * @var array
	 */
	private static $single_rendered = array();

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'setup_hooks' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_shortcode( 'wslcb_badges', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Register display hooks according to the settings.
	 *
	 * @return void
	 */
	public static function setup_hooks() {
		if ( is_admin() || ! WSLCB_Settings::get( 'enabled' ) ) {
			return;
		}

		/**
		 * Whether to register the image and description output points even when the global
		 * "Badge location" doesn't use them. Add-ons with per-badge locations return true.
		 * Badges are still only printed where their location allows.
		 *
		 * @param bool $all Default false.
		 */
		$all_points = (bool) apply_filters( 'wslcb_register_all_locations', false );
		$location   = WSLCB_Settings::get( 'display_location' );
		$on_image   = $all_points || in_array( $location, array( 'image', 'both' ), true );
		$in_desc    = $all_points || in_array( $location, array( 'description', 'both' ), true );

		if ( WSLCB_Settings::get( 'hide_sale_flash' ) ) {
			add_filter( 'woocommerce_sale_flash', '__return_empty_string', 99 );
			add_filter( 'render_block_woocommerce/product-sale-badge', '__return_empty_string', 99 );
		}

		// Product blocks (block themes, and product blocks used in classic themes).
		if ( $on_image ) {
			add_filter( 'render_block_woocommerce/product-image', array( __CLASS__, 'block_image' ), 10, 3 );
			add_filter( 'render_block_woocommerce/product-image-gallery', array( __CLASS__, 'block_image' ), 10, 3 );
		}
		if ( $in_desc ) {
			add_filter( 'render_block_core/post-title', array( __CLASS__, 'block_title' ), 10, 3 );
			add_filter( 'render_block_core/post-excerpt', array( __CLASS__, 'block_excerpt' ), 10, 3 );
			add_filter( 'render_block_woocommerce/product-summary', array( __CLASS__, 'block_excerpt' ), 10, 3 );
		}

		// Block themes fire some classic hooks for compatibility; skip them to avoid duplicates.
		if ( wp_is_block_theme() ) {
			return;
		}

		if ( $on_image ) {
			add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'classic_loop_image_start' ), 9 );
			add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'classic_loop_image_end' ), 11 );
			add_action( 'woocommerce_before_single_product_summary', array( __CLASS__, 'classic_single_image' ), 21 );
		}
		if ( $in_desc ) {
			add_action( 'woocommerce_after_shop_loop_item_title', array( __CLASS__, 'classic_loop_description' ), 7 );
			$priority = 'after' === WSLCB_Settings::get( 'description_position' ) ? 21 : 19;
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'classic_single_description' ), $priority );
		}
	}

	/**
	 * Enqueue storefront assets.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! WSLCB_Settings::get( 'enabled' ) ) {
			return;
		}

		wp_enqueue_style( 'wslcb-badges', WSLCB_URL . 'assets/css/frontend.css', array(), WSLCB_VERSION );

		$css = sprintf( '.wslcb-badges{font-size:%dpx;}', (int) WSLCB_Settings::get( 'font_size' ) );
		if ( WSLCB_Settings::get( 'hide_sale_flash' ) ) {
			$css .= '.wc-block-components-product-sale-badge{display:none !important;}';
		}
		wp_add_inline_style( 'wslcb-badges', $css );

		if ( is_product() && WSLCB_Settings::get( 'show_on_single' ) ) {
			wp_enqueue_script(
				'wslcb-badges',
				WSLCB_URL . 'assets/js/frontend.js',
				array(),
				WSLCB_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Build the badge markup for a product.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $variant 'overlay' (on the image) or 'inline' (in text).
	 * @param string     $context 'loop' or 'single'.
	 * @return string Escaped HTML, or an empty string.
	 */
	public static function get_badges_html( $product, $variant = 'overlay', $context = 'loop' ) {
		$badges = WSLCB_Badges::get_for_product( $product );
		if ( empty( $badges ) ) {
			return '';
		}

		$global_location = WSLCB_Settings::get( 'display_location' );
		$global_position = WSLCB_Settings::get( 'image_position' );
		$positions       = WSLCB_Settings::choices()['image_position'];
		$groups          = array();

		foreach ( $badges as $badge ) {
			// Optional per-badge overrides (provided by add-ons); empty means "use the global setting".
			$location = ! empty( $badge['location'] ) && in_array( $badge['location'], array( 'image', 'description', 'both' ), true ) ? $badge['location'] : $global_location;
			// Location applies to the image/description output points; other contexts (shortcode, add-ons) show all badges.
			if ( in_array( $context, array( 'loop', 'single' ), true ) ) {
				$wanted = 'overlay' === $variant ? 'image' : 'description';
				if ( $location !== $wanted && 'both' !== $location ) {
					continue;
				}
			}
			$position = 'overlay' === $variant && ! empty( $badge['position'] ) && isset( $positions[ $badge['position'] ] ) ? $badge['position'] : $global_position;
			$group    = 'overlay' === $variant ? $position : 'inline';

			$groups[ $group ][] = $badge;
		}

		if ( empty( $groups ) ) {
			return '';
		}

		$html = '';
		foreach ( $groups as $group => $group_badges ) {
			$classes = array( 'wslcb-badges', 'wslcb-badges--' . $variant, 'wslcb-badges--' . $context );
			if ( 'overlay' === $variant ) {
				$classes[] = 'wslcb-pos-' . $group;
			}

			$html .= '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
			foreach ( $group_badges as $badge ) {
				$html .= self::badge_html( $badge, $product, $context );
			}
			$html .= '</div>';
		}

		/**
		 * Filter the badge markup for a product. The result is passed through
		 * wp_kses() with the tags allowed by the wslcb_allowed_html filter.
		 *
		 * @param string     $html    Badge HTML.
		 * @param array      $badges  Badges.
		 * @param WC_Product $product Product.
		 * @param string     $variant 'overlay' or 'inline'.
		 * @param string     $context 'loop', 'single' or 'shortcode'.
		 */
		return (string) apply_filters( 'wslcb_badges_html', $html, $badges, $product, $variant, $context );
	}

	/**
	 * Markup of a single badge.
	 *
	 * @param array      $badge   Badge data.
	 * @param WC_Product $product Product.
	 * @param string     $context 'loop', 'single' or 'shortcode'.
	 * @return string
	 */
	private static function badge_html( $badge, $product, $context ) {
		$attributes = array(
			'class' => 'wslcb-badge wslcb-badge-' . (int) $badge['id'] . ' wslcb-shape-' . $badge['shape'],
			'style' => 'background-color:' . $badge['bg_color'] . ';color:' . $badge['text_color'],
		);

		/**
		 * Filter the HTML attributes of a badge. Values are escaped on output.
		 *
		 * @param array      $attributes Attribute => value.
		 * @param array      $badge      Badge data.
		 * @param WC_Product $product    Product.
		 * @param string     $context    'loop', 'single' or 'shortcode'.
		 */
		$attributes = (array) apply_filters( 'wslcb_badge_attributes', $attributes, $badge, $product, $context );

		/**
		 * Filter the inner HTML of a badge. Must be safe HTML; the result is passed
		 * through wp_kses() with the tags allowed by the wslcb_allowed_html filter.
		 *
		 * @param string     $content Escaped badge label.
		 * @param array      $badge   Badge data.
		 * @param WC_Product $product Product.
		 * @param string     $context 'loop', 'single' or 'shortcode'.
		 */
		$content = (string) apply_filters( 'wslcb_badge_content', esc_html( $badge['label'] ), $badge, $product, $context );

		$attr_html = '';
		foreach ( $attributes as $name => $value ) {
			$name = strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $name ) );
			if ( '' !== $name && '' !== (string) $value ) {
				$attr_html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
			}
		}

		return '<span' . $attr_html . '>' . $content . '</span>';
	}

	/**
	 * Allowed HTML for badge output.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$allowed = array(
			'div'  => array( 'class' => true ),
			'span' => array(
				'class' => true,
				'style' => true,
			),
		);

		/**
		 * Filter the HTML tags and attributes allowed in badge output.
		 *
		 * @param array $allowed wp_kses() allowed HTML.
		 */
		return (array) apply_filters( 'wslcb_allowed_html', $allowed );
	}

	/**
	 * Echo badges for a product.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $variant Variant.
	 * @param string     $context Context.
	 * @return void
	 */
	private static function output( $product, $variant, $context ) {
		echo wp_kses( self::get_badges_html( $product, $variant, $context ), self::allowed_html() );
	}

	/**
	 * Whether badges are enabled for a context.
	 *
	 * @param string $context 'loop' or 'single'.
	 * @return bool
	 */
	private static function context_enabled( $context ) {
		return (bool) WSLCB_Settings::get( 'single' === $context ? 'show_on_single' : 'show_on_shop' );
	}

	/**
	 * Is this the main product of the current single product page?
	 *
	 * @param WC_Product $product Product.
	 * @return string 'single' or 'loop'.
	 */
	private static function context_for( $product ) {
		return ( is_product() && (int) get_queried_object_id() === $product->get_id() ) ? 'single' : 'loop';
	}

	/**
	 * Allow a location to be used only once for the main product.
	 *
	 * @param string $location Location key.
	 * @return bool True the first time.
	 */
	private static function claim_single( $location ) {
		if ( isset( self::$single_rendered[ $location ] ) ) {
			return false;
		}
		self::$single_rendered[ $location ] = true;
		return true;
	}

	/**
	 * Find the product a block is rendering.
	 *
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return WC_Product|null
	 */
	private static function product_from_block( $block, $instance ) {
		$product_id = 0;
		if ( $instance instanceof WP_Block && ! empty( $instance->context['postId'] ) ) {
			$product_id = (int) $instance->context['postId'];
		}
		if ( ! $product_id && ! empty( $block['attrs']['productId'] ) ) {
			$product_id = (int) $block['attrs']['productId'];
		}
		if ( ! $product_id ) {
			$product_id = (int) get_the_ID();
		}
		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			return null;
		}
		$product = wc_get_product( $product_id );
		return $product ? $product : null;
	}

	/**
	 * Insert HTML right after the opening tag of a block's wrapper.
	 *
	 * @param string $content Block HTML.
	 * @param string $html    HTML to insert.
	 * @return string
	 */
	private static function insert_into_wrapper( $content, $html ) {
		$pos = strpos( $content, '>' );
		if ( false === $pos ) {
			return $content . $html;
		}
		return substr( $content, 0, $pos + 1 ) . $html . substr( $content, $pos + 1 );
	}

	/**
	 * Product image / gallery blocks: badges over the image.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function block_image( $content, $block, $instance = null ) {
		$product = self::product_from_block( $block, $instance );
		if ( ! $product || '' === trim( $content ) ) {
			return $content;
		}
		$context = self::context_for( $product );
		if ( ! self::context_enabled( $context ) || ( 'single' === $context && ! self::claim_single( 'image' ) ) ) {
			return $content;
		}
		$html = wp_kses( self::get_badges_html( $product, 'overlay', $context ), self::allowed_html() );
		return '' === $html ? $content : self::insert_into_wrapper( $content, $html );
	}

	/**
	 * Post title block in product lists: badges below the title.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function block_title( $content, $block, $instance = null ) {
		$product = self::product_from_block( $block, $instance );
		if ( ! $product || 'loop' !== self::context_for( $product ) || ! self::context_enabled( 'loop' ) ) {
			return $content;
		}
		return $content . wp_kses( self::get_badges_html( $product, 'inline', 'loop' ), self::allowed_html() );
	}

	/**
	 * Excerpt / product summary block on the single product page.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function block_excerpt( $content, $block, $instance = null ) {
		$product = self::product_from_block( $block, $instance );
		if ( ! $product || 'single' !== self::context_for( $product ) || ! self::context_enabled( 'single' ) || ! self::claim_single( 'description' ) ) {
			return $content;
		}
		$html = wp_kses( self::get_badges_html( $product, 'inline', 'single' ), self::allowed_html() );
		return 'after' === WSLCB_Settings::get( 'description_position' ) ? $content . $html : $html . $content;
	}

	/**
	 * Classic loop: start wrapping the product thumbnail.
	 *
	 * @return void
	 */
	public static function classic_loop_image_start() {
		if ( self::context_enabled( 'loop' ) ) {
			add_filter( 'woocommerce_product_get_image', array( __CLASS__, 'wrap_loop_image' ), 10, 2 );
		}
	}

	/**
	 * Classic loop: stop wrapping the product thumbnail.
	 *
	 * @return void
	 */
	public static function classic_loop_image_end() {
		remove_filter( 'woocommerce_product_get_image', array( __CLASS__, 'wrap_loop_image' ), 10 );
	}

	/**
	 * Wrap a loop thumbnail so badges can sit on top of it.
	 *
	 * @param string     $image   Image HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function wrap_loop_image( $image, $product ) {
		$html = wp_kses( self::get_badges_html( $product, 'overlay', 'loop' ), self::allowed_html() );
		if ( '' === $html ) {
			return $image;
		}
		return '<span class="wslcb-image-wrap">' . $image . $html . '</span>';
	}

	/**
	 * Classic single product: badges are printed here and moved onto the gallery by JS.
	 *
	 * @return void
	 */
	public static function classic_single_image() {
		global $product;
		if ( ! $product instanceof WC_Product || 'single' !== self::context_for( $product ) || ! self::context_enabled( 'single' ) || ! self::claim_single( 'image' ) ) {
			return;
		}
		self::output( $product, 'overlay', 'single' );
	}

	/**
	 * Classic loop: badges below the product title.
	 *
	 * @return void
	 */
	public static function classic_loop_description() {
		global $product;
		if ( $product instanceof WC_Product && self::context_enabled( 'loop' ) ) {
			self::output( $product, 'inline', 'loop' );
		}
	}

	/**
	 * Classic single product: badges near the short description.
	 *
	 * @return void
	 */
	public static function classic_single_description() {
		global $product;
		if ( ! $product instanceof WC_Product || 'single' !== self::context_for( $product ) || ! self::context_enabled( 'single' ) || ! self::claim_single( 'description' ) ) {
			return;
		}
		self::output( $product, 'inline', 'single' );
	}

	/**
	 * [wslcb_badges id="123"] shortcode. Without an ID it uses the current product.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts       = shortcode_atts( array( 'id' => 0 ), $atts, 'wslcb_badges' );
		$product_id = absint( $atts['id'] );
		if ( ! $product_id ) {
			$product_id = (int) get_the_ID();
		}
		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			return '';
		}
		return wp_kses( self::get_badges_html( $product, 'inline', 'shortcode' ), self::allowed_html() );
	}
}
