<?php
/**
 * Sticky add to cart bar of the product page.
 *
 * The bar has no form of its own: its button presses the button of the product form, so every check
 * of WooCommerce and of other plugins runs as usual.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Sticky bar.
 */
class Sticky_Bar {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/**
	 * The product that gets a bar on this request, if any.
	 *
	 * @return \WC_Product|null
	 */
	private function product() {
		if ( ! Settings::enabled( 'sticky' ) || is_embedded_view() ) {
			return null;
		}

		$product = viewed_product();
		if ( ! $product || $product->is_type( 'external' ) || price_is_hidden( $product ) ) {
			return null;
		}

		$buyable = $product->is_type( 'grouped' ) || ( $product->is_purchasable() && $product->is_in_stock() );

		/**
		 * Lets other code switch the bar off for a product.
		 *
		 * @param bool        $show    Whether to show the bar.
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'megv_sa_show_sticky_bar', $buyable, $product ) ? $product : null;
	}

	/**
	 * Load the files.
	 *
	 * @return void
	 */
	public function assets() {
		if ( $this->product() ) {
			enqueue_feature( 'sticky', array( dock_script() ) );
		}
	}

	/**
	 * Print the bar.
	 *
	 * @return void
	 */
	public function render() {
		$product = $this->product();
		if ( ! $product ) {
			return;
		}

		$choose = __( 'Choose options', 'meg-sticky-add-to-cart' );
		$add    = $product->single_add_to_cart_text();
		$narrow = 'narrow' === get_option( 'megv_sa_sticky_screens', 'all' );
		$price  = $product->get_price_html();
		?>
		<div class="megv-sa-bar<?php echo $narrow ? ' megv-sa-bar--narrow' : ''; ?>" data-megv-sa="bar" data-add="<?php echo esc_attr( $add ); ?>" data-choose="<?php echo esc_attr( $choose ); ?>" data-type="<?php echo esc_attr( $product->get_type() ); ?>" role="region" aria-label="<?php esc_attr_e( 'Add to cart', 'meg-sticky-add-to-cart' ); ?>" hidden>
			<div class="megv-sa-bar__inner">
				<?php echo $product->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'megv-sa-bar__image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
				<div class="megv-sa-bar__text">
					<span class="megv-sa-bar__name"><?php echo esc_html( wp_strip_all_tags( $product->get_name() ) ); ?></span>
					<span class="megv-sa-bar__price price"><?php echo wp_kses_post( $price ); ?></span>
				</div>
				<button type="button" class="megv-sa-bar__button button alt wp-element-button"><?php echo esc_html( $product->is_type( 'simple' ) ? $add : $choose ); ?></button>
			</div>
		</div>
		<?php
	}
}
