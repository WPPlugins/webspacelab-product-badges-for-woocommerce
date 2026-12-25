<?php
/**
 * Removes plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package WebspaceLab_Product_Badges_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wslcb_settings' );

$wslcb_badge_ids = get_posts(
	array(
		'post_type'        => 'wslcb_badge',
		'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft' ),
		'posts_per_page'   => 100,
		'fields'           => 'ids',
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);

foreach ( $wslcb_badge_ids as $wslcb_badge_id ) {
	wp_delete_post( $wslcb_badge_id, true );
}

delete_post_meta_by_key( '_wslcb_badges' );
delete_post_meta_by_key( '_wslcb_hide_auto' );
