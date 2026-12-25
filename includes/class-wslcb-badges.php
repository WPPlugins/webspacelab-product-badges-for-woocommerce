<?php
/**
 * Works out which badges a product should show.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Badge resolver.
 */
class WSLCB_Badges {

	/**
	 * All published badges, loaded once per request.
	 *
	 * @var array|null
	 */
	private static $all = null;

	/**
	 * Resolved badges per product ID.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Get all published badges ordered by menu order.
	 *
	 * @return array
	 */
	public static function get_all() {
		if ( null !== self::$all ) {
			return self::$all;
		}

		self::$all = array();
		$ids       = get_posts(
			array(
				'post_type'        => WSLCB_Post_Type::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		if ( empty( $ids ) ) {
			return self::$all;
		}

		update_meta_cache( 'post', $ids );

		foreach ( $ids as $id ) {
			$badge = WSLCB_Post_Type::get_badge( $id );

			// Include sub-categories of selected categories.
			if ( 'category' === $badge['rule'] && $badge['categories'] ) {
				$expanded = $badge['categories'];
				foreach ( $badge['categories'] as $term_id ) {
					$children = get_term_children( $term_id, 'product_cat' );
					if ( ! is_wp_error( $children ) ) {
						$expanded = array_merge( $expanded, array_map( 'absint', $children ) );
					}
				}
				$badge['categories'] = array_unique( $expanded );
			}

			self::$all[ $id ] = $badge;
		}

		return self::$all;
	}

	/**
	 * Get the badges to show for a product.
	 *
	 * @param WC_Product|int $product Product or product ID.
	 * @return array List of badge arrays, each with a ready-to-display 'label'.
	 */
	public static function get_for_product( $product ) {
		$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
		if ( ! $product ) {
			return array();
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product ) {
				return array();
			}
		}

		$product_id = $product->get_id();
		if ( isset( self::$cache[ $product_id ] ) ) {
			return self::$cache[ $product_id ];
		}

		$manual    = array_map( 'absint', (array) $product->get_meta( '_wslcb_badges' ) );
		$hide_auto = 'yes' === $product->get_meta( '_wslcb_hide_auto' );
		$result    = array();

		foreach ( self::get_all() as $badge_id => $badge ) {
			if ( ! self::is_in_schedule( $badge_id ) ) {
				continue;
			}
			$show =in_array( (int) $badge_id, $manual, true ) || ( ! $hide_auto && self::matches_rule( $badge, $product ) );
			if ( ! $show ) {
				continue;
			}

			$label = self::parse_label( $badge['label'], $product );
			if ( '' === $label ) {
				continue;
			}

			$badge['label_raw'] = $badge['label'];
			$badge['label']     = $label;
			$result[]       = $badge;
		}

		$max = (int) WSLCB_Settings::get( 'max_badges' );
		if ( $max > 0 ) {
			$result = array_slice( $result, 0, $max );
		}

		/**
		 * Filter the badges shown for a product.
		 *
		 * @param array      $result  Badges.
		 * @param WC_Product $product Product.
		 */
		$result = (array) apply_filters( 'wslcb_product_badges', $result, $product );

		self::$cache[ $product_id ] = $result;
		return $result;
	}

	/**
	 * Check whether a badge's automatic rule matches a product.
	 *
	 * @param array      $badge   Badge data.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function matches_rule( $badge, $product ) {
		switch ( $badge['rule'] ) {
			case 'all':
				$matches = true;
				break;
			case 'on_sale':
				$matches = $product->is_on_sale();
				break;
			case 'featured':
				$matches = $product->is_featured();
				break;
			case 'out_of_stock':
				$matches = ! $product->is_in_stock();
				break;
			case 'new':
				$created = $product->get_date_created();
				$matches = $created && ( time() - $created->getTimestamp() ) < ( DAY_IN_SECONDS * (int) $badge['new_days'] );
				break;
			case 'category':
				$matches = ! empty( $badge['categories'] ) && (bool) array_intersect( $badge['categories'], array_map( 'absint', $product->get_category_ids() ) );
				break;
			default:
				$matches = false;
		}

		/**
		 * Filter whether a badge's automatic rule matches a product.
		 *
		 * Use it to add custom rules (see wslcb_badge_rules) or extra conditions.
		 *
		 * @param bool       $matches Whether the rule matches.
		 * @param array      $badge   Badge data.
		 * @param WC_Product $product Product.
		 */
		return (bool) apply_filters( 'wslcb_badge_matches_rule', (bool) $matches, $badge, $product );
	}

	/**
	 * Replace placeholders in a badge label.
	 *
	 * A label that uses {discount} is hidden when the product has no discount.
	 *
	 * @param string     $label   Raw label.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function parse_label( $label, $product ) {
		$raw   = trim( (string) $label );
		$label = $raw;
		if ( false !== strpos( $label, '{discount}' ) ) {
			$discount = self::get_discount_percentage( $product );
			if ( $discount <= 0 ) {
				return '';
			}
			$label = str_replace( '{discount}', $discount . '%', $label );
		}

		/**
		 * Filter a badge label after the built-in placeholders are replaced.
		 * Return an empty string to hide the badge on this product.
		 *
		 * @param string     $label   Label with {discount} replaced.
		 * @param string     $raw     Label as entered by the shop manager.
		 * @param WC_Product $product Product.
		 */
		$label = trim( (string) apply_filters( 'wslcb_badge_label', $label, $raw, $product ) );

		// Never show raw placeholders (for example from a deactivated add-on).
		if ( preg_match( '/\{[a-z_]+\}/', $label ) ) {
			return '';
		}
		return $label;
	}

	/**
	 * Is a badge inside its optional schedule?
	 *
	 * Start and end dates (format Y-m-d\TH:i, site time zone) are set by add-ons. They are
	 * respected here too, so a scheduled badge never appears early or late, even when the
	 * add-on that set the dates is inactive.
	 *
	 * @param int $badge_id Badge ID.
	 * @return bool
	 */
	public static function is_in_schedule( $badge_id ) {
		$start = (string) get_post_meta( $badge_id, '_wslcb_start_date', true );
		$end   = (string) get_post_meta( $badge_id, '_wslcb_end_date', true );
		if ( '' === $start && '' === $end ) {
			return true;
		}
		$now = wp_date( 'Y-m-d\TH:i' );
		return ( '' === $start || $now >= $start ) && ( '' === $end || $now <= $end );
	}

	/**
	 * Highest discount percentage of a product (for variable products, of any variation).
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function get_discount_percentage( $product ) {
		if ( ! $product->is_on_sale() ) {
			return 0;
		}

		$max = 0;
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices( true );
			foreach ( $prices['regular_price'] as $variation_id => $regular ) {
				$sale = isset( $prices['sale_price'][ $variation_id ] ) ? $prices['sale_price'][ $variation_id ] : '';
				$max  = max( $max, self::percentage( $regular, $sale ) );
			}
		} elseif ( ! $product->is_type( 'grouped' ) ) {
			$max = self::percentage( $product->get_regular_price(), $product->get_sale_price() );
		}

		return (int) round( $max );
	}

	/**
	 * Discount percentage between two prices.
	 *
	 * @param string|float $regular Regular price.
	 * @param string|float $sale    Sale price.
	 * @return float
	 */
	private static function percentage( $regular, $sale ) {
		if ( '' === $regular || '' === $sale || null === $sale ) {
			return 0;
		}
		$regular = (float) $regular;
		$sale    = (float) $sale;
		if ( $regular <= 0 || $sale >= $regular ) {
			return 0;
		}
		return ( ( $regular - $sale ) / $regular ) * 100;
	}
}
