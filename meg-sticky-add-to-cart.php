<?php
/**
 * Plugin Name:          MEG Sticky Add to Cart & Delivery Date for WooCommerce
 * Description:          Sticky add to cart bar, estimated delivery date, recently viewed products and a back to top button. Each one is switched on separately.
 * Version:              1.0.1
 * Requires at least:    7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               MEG Venture
 * Author URI:           https://megventure.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          meg-sticky-add-to-cart
 * Domain Path:          /languages
 * WC requires at least: 10.0
 * WC tested up to:      11.4
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

define( 'MEGV_SA_VERSION', '1.0.1' );
define( 'MEGV_SA_FILE', __FILE__ );
define( 'MEGV_SA_PATH', plugin_dir_path( __FILE__ ) );

require_once MEGV_SA_PATH . 'includes/class-rules.php';
require_once MEGV_SA_PATH . 'includes/class-settings.php';
require_once MEGV_SA_PATH . 'includes/class-sticky-bar.php';
require_once MEGV_SA_PATH . 'includes/class-delivery.php';
require_once MEGV_SA_PATH . 'includes/class-recently-viewed.php';
require_once MEGV_SA_PATH . 'includes/class-back-to-top.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MEGV_SA_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MEGV_SA_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', __NAMESPACE__ . '\\missing_woocommerce_notice' );
			return;
		}

		( new Settings() )->register();
		( new Sticky_Bar() )->register();
		( new Delivery() )->register();
		( new Recently_Viewed() )->register();
		( new Back_To_Top() )->register();
	}
);

/**
 * Version of a style or script: the plugin version and the time the file last changed, so that a
 * reinstalled file is not served from a browser or CDN cache.
 *
 * @param string $path File, relative to the plugin folder.
 * @return string
 */
function asset_version( $path ) {
	$file = MEGV_SA_PATH . $path;

	return file_exists( $file ) ? MEGV_SA_VERSION . '.' . filemtime( $file ) : MEGV_SA_VERSION;
}

/**
 * Enqueue the style and script of one feature.
 *
 * @param string   $name    File name without extension.
 * @param string[] $depends Script dependencies.
 * @return string Script handle.
 */
function enqueue_feature( $name, $depends = array() ) {
	$handle = 'megv-sa-' . $name;
	$css    = 'assets/css/' . $name . '.css';
	$js     = 'assets/js/' . $name . '.js';

	wp_enqueue_style( $handle, plugins_url( $css, MEGV_SA_FILE ), array(), asset_version( $css ) );
	wp_enqueue_script(
		$handle,
		plugins_url( $js, MEGV_SA_FILE ),
		$depends,
		asset_version( $js ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	return $handle;
}

/**
 * Register the scripts that keep fixed elements clear of other things at the bottom of the screen:
 * the common core (dock.js) and what WooCommerce needs of it.
 *
 * @return string Script handle.
 */
function dock_script() {
	$scripts = array(
		'megv-sa-dock-core' => array( 'assets/js/dock.js', array() ),
		'megv-sa-dock'      => array( 'assets/js/woo-dock.js', array( 'megv-sa-dock-core' ) ),
	);
	foreach ( $scripts as $handle => $script ) {
		wp_register_script(
			$handle,
			plugins_url( $script[0], MEGV_SA_FILE ),
			$script[1],
			asset_version( $script[0] ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	return 'megv-sa-dock';
}

/**
 * Whether this request is the product page inside a quick view popup.
 *
 * @return bool
 */
function is_embedded_view() {
	return isset( $_GET['megv_qv'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * The product of the single product page being viewed, if any.
 *
 * @return \WC_Product|null
 */
function viewed_product() {
	if ( ! is_singular( 'product' ) ) {
		return null;
	}

	$id = get_queried_object_id();
	if ( ! $id || post_password_required( $id ) ) {
		return null;
	}

	$product = wc_get_product( $id );

	return $product ? $product : null;
}

/**
 * Whether another plugin hides the price of a product from the current visitor.
 *
 * @param \WC_Product $product Product.
 * @return bool
 */
function price_is_hidden( $product ) {
	$hidden = function_exists( 'megv_hp_is_price_hidden' ) && \megv_hp_is_price_hidden( $product );

	/**
	 * Lets other code say that the price of a product must not be shown.
	 *
	 * @param bool        $hidden  Whether the price is hidden.
	 * @param \WC_Product $product Product.
	 */
	return (bool) apply_filters( 'megv_sa_price_hidden', $hidden, $product );
}

/**
 * Tell administrators that WooCommerce is needed.
 *
 * @return void
 */
function missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'MEG Sticky Add to Cart & Delivery Date for WooCommerce needs WooCommerce to be installed and active.', 'meg-sticky-add-to-cart' )
	);
}
