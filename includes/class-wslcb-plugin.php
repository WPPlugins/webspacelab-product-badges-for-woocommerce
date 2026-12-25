<?php
/**
 * Main plugin bootstrap.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin components once WooCommerce is available.
 */
final class WSLCB_Plugin {

	/**
	 * Single instance.
	 *
	 * @var WSLCB_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the plugin instance.
	 *
	 * @return WSLCB_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		require_once WSLCB_PATH . 'includes/class-wslcb-settings.php';
		require_once WSLCB_PATH . 'includes/class-wslcb-post-type.php';
		require_once WSLCB_PATH . 'includes/class-wslcb-badges.php';
		require_once WSLCB_PATH . 'includes/class-wslcb-product-meta-box.php';
		require_once WSLCB_PATH . 'includes/class-wslcb-frontend.php';

		WSLCB_Settings::init();
		WSLCB_Post_Type::init();
		WSLCB_Product_Meta_Box::init();
		WSLCB_Frontend::init();

		add_filter( 'plugin_action_links_' . plugin_basename( WSLCB_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 *
	 * @return void
	 */
	public function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'WebspaceLab Product Badges for WooCommerce requires WooCommerce to be installed and active.', 'webspacelab-product-badges-for-woocommerce' )
		);
	}

	/**
	 * Add quick links on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$custom = array(
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'edit.php?post_type=' . WSLCB_Post_Type::POST_TYPE ) ),
				esc_html__( 'Badges', 'webspacelab-product-badges-for-woocommerce' )
			),
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( WSLCB_Settings::page_url() ),
				esc_html__( 'Settings', 'webspacelab-product-badges-for-woocommerce' )
			),
		);
		return array_merge( $custom, $links );
	}
}
