<?php
/**
 * Removes stored data, only when the shop asked for it.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'megv_sa_delete_data' ) ) {
	return;
}

foreach ( array( 'sticky_enabled', 'sticky_screens', 'delivery_enabled', 'delivery_cutoff', 'delivery_ship_days', 'delivery_days', 'delivery_handling', 'delivery_min', 'delivery_max', 'delivery_holidays', 'recent_enabled', 'recent_auto', 'recent_count', 'top_enabled', 'top_ring', 'top_side', 'top_after', 'top_background', 'top_color', 'delete_data' ) as $megv_sa_key ) {
	delete_option( 'megv_sa_' . $megv_sa_key );
}

delete_post_meta_by_key( '_megv_sa_extra_days' );
delete_post_meta_by_key( '_megv_sa_no_estimate' );
