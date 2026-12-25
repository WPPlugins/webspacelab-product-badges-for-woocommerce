<?php
/**
 * Plugin Name:          WebspaceLab Product Badges for WooCommerce
 * Description:          Add custom badges such as Organic, Hot, New or Sale to WooCommerce products. Show them over the product image or in the product description.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               webspacelab
 * Author URI:           https://webspacelab.net
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          webspacelab-product-badges-for-woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'WSLCB_VERSION', '1.0.0' );
define( 'WSLCB_FILE', __FILE__ );
define( 'WSLCB_PATH', plugin_dir_path( __FILE__ ) );
define( 'WSLCB_URL', plugin_dir_url( __FILE__ ) );

require_once WSLCB_PATH . 'includes/class-wslcb-plugin.php';

/**
 * Declare compatibility with WooCommerce features (HPOS and Cart/Checkout blocks).
 *
 * @return void
 */
function wslcb_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WSLCB_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WSLCB_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'wslcb_declare_wc_compatibility' );

add_action( 'plugins_loaded', array( 'WSLCB_Plugin', 'instance' ) );
