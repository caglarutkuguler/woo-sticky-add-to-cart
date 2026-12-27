<?php
/**
 * Back to top button.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Back to top.
 */
class Back_To_Top {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'render' ), 6 );
	}

	/**
	 * Whether the button is shown on this request.
	 *
	 * @return bool
	 */
	private function shown() {
		return Settings::enabled( 'top' ) && ! is_embedded_view() && apply_filters( 'megv_sa_show_back_to_top', true );
	}

	/**
	 * Load the files.
	 *
	 * @return void
	 */
	public function assets() {
		if ( $this->shown() ) {
			enqueue_feature( 'top', array( dock_script() ) );
		}
	}

	/**
	 * Print the button.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->shown() ) {
			return;
		}

		$side = 'left' === get_option( 'megv_sa_top_side', 'right' ) ? 'left' : 'right';
		$ring = 'yes' === get_option( 'megv_sa_top_ring', 'no' );
		?>
		<button type="button" class="megv-sa-top megv-sa-top--<?php echo esc_attr( $side ); ?>" data-megv-sa="top" data-after="<?php echo (int) Settings::number( 'megv_sa_top_after' ); ?>" style="--megv-sa-top-bg:<?php echo esc_attr( Rules::color( get_option( 'megv_sa_top_background', '#222222' ), '#222222' ) ); ?>;--megv-sa-top-fg:<?php echo esc_attr( Rules::color( get_option( 'megv_sa_top_color', '#ffffff' ), '#ffffff' ) ); ?>;" aria-label="<?php esc_attr_e( 'Back to top', 'meg-sticky-add-to-cart' ); ?>" title="<?php esc_attr_e( 'Back to top', 'meg-sticky-add-to-cart' ); ?>" hidden>
			<?php if ( $ring ) : ?>
				<svg class="megv-sa-top__ring" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="24" r="21" pathLength="100" /></svg>
			<?php endif; ?>
			<svg class="megv-sa-top__arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7" /></svg>
		</button>
		<?php
	}
}
