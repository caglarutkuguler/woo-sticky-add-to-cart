<?php
/**
 * Estimated delivery date on the product page.
 *
 * The page carries the lines of the coming days with the moment each one ends, so a cached page
 * shows the right one without a request.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Delivery estimate.
 */
class Delivery {

	const META_EXTRA = '_megv_sa_extra_days';
	const META_HIDE  = '_megv_sa_no_estimate';

	const MAX_VARIATIONS = 200;

	/**
	 * Products already printed in this request.
	 *
	 * @var array
	 */
	private $printed = array();

	/**
	 * Variations by parent, see shipping_variations().
	 *
	 * @var array
	 */
	private $variations = array();

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render' ) );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'after_block' ) );
		add_action( 'woocommerce_product_options_shipping_product_data', array( $this, 'product_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product' ) );
	}

	/**
	 * The product that gets an estimate on this request, if any.
	 *
	 * @return \WC_Product|null
	 */
	private function product() {
		if ( ! Settings::enabled( 'delivery' ) ) {
			return null;
		}

		$product = viewed_product();
		if ( ! $product || $product->is_type( array( 'external', 'grouped' ) ) || 'yes' === $product->get_meta( self::META_HIDE ) ) {
			return null;
		}
		if ( ! $product->is_in_stock() ) {
			return null;
		}

		if ( $product->is_type( 'variable' ) ) {
			$ships = $this->shipping_variations( $product );

			return $ships['yes'] ? $product : null;
		}

		return ( $product->needs_shipping() && ! $product->is_on_backorder( 1 ) ) ? $product : null;
	}

	/**
	 * Which variations leave from stock as parcels (yes) and which are virtual, on backorder or
	 * sold out (no).
	 *
	 * @param \WC_Product $product Variable product.
	 * @return array{yes: int[], no: int[]}
	 */
	private function shipping_variations( $product ) {
		if ( isset( $this->variations[ $product->get_id() ] ) ) {
			return $this->variations[ $product->get_id() ];
		}

		$out      = array(
			'yes' => array(),
			'no'  => array(),
		);
		$children = $product->get_visible_children();

		// Very large products get no estimate rather than hundreds of queries or a wrong date.
		if ( count( $children ) <= self::MAX_VARIATIONS ) {
			_prime_post_caches( $children );
			foreach ( $children as $id ) {
				$variation = wc_get_product( $id );
				if ( ! $variation ) {
					continue;
				}
				$ships = $variation->is_in_stock() && $variation->needs_shipping() && ! $variation->is_on_backorder( 1 );

				$out[ $ships ? 'yes' : 'no' ][] = (int) $id;
			}
		}

		$this->variations[ $product->get_id() ] = $out;

		return $out;
	}

	/**
	 * Load the files.
	 *
	 * @return void
	 */
	public function assets() {
		if ( $this->product() ) {
			enqueue_feature( 'delivery' );
		}
	}

	/**
	 * The plan of a product. A stored value that cannot be read gives no plan: no estimate is
	 * better than a date that is too early.
	 *
	 * @param \WC_Product $product Product.
	 * @return array|null
	 */
	public static function plan( $product ) {
		$days  = array( '1', '2', '3', '4', '5' );
		$list  = Rules::holidays( (string) get_option( 'megv_sa_delivery_holidays', '' ) );
		$extra = (string) $product->get_meta( self::META_EXTRA );

		$plan  = array(
			'cutoff'        => Rules::time_of_day( get_option( 'megv_sa_delivery_cutoff', '14:00' ) ),
			'handling'      => Rules::whole( get_option( 'megv_sa_delivery_handling', 0 ), 0, 60 ),
			'min'           => Rules::whole( get_option( 'megv_sa_delivery_min', 2 ), 0, 60 ),
			'max'           => Rules::whole( get_option( 'megv_sa_delivery_max', 4 ), 0, 90 ),
			'ship_days'     => Rules::weekdays( get_option( 'megv_sa_delivery_ship_days', $days ) ),
			'delivery_days' => Rules::weekdays( get_option( 'megv_sa_delivery_days', $days ) ),
			'holidays'      => $list['valid'],
		);
		$extra = '' === $extra ? 0 : Rules::whole( $extra, 0, 365 );

		if ( null === $extra || $list['invalid'] || in_array( null, $plan, true ) ) {
			return null;
		}
		$plan['handling'] += $extra;

		/**
		 * Lets other code change the delivery plan of a product.
		 *
		 * @param array       $plan    Plan, see Rules::window().
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'megv_sa_delivery_plan', $plan, $product );
	}

	/**
	 * Print the estimate.
	 *
	 * @return void
	 */
	public function render() {
		echo $this->markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup().
	}

	/**
	 * Append the estimate to the "Add to Cart + Options" block.
	 *
	 * @param string $content Block output.
	 * @return string
	 */
	public function after_block( $content ) {
		return $content . $this->markup();
	}

	/**
	 * HTML of the estimate, once per product.
	 *
	 * @return string
	 */
	private function markup() {
		global $product;

		$viewed = $this->product();
		if ( ! $viewed || isset( $this->printed[ $viewed->get_id() ] ) || ! $product instanceof \WC_Product || $product->get_id() !== $viewed->get_id() ) {
			return '';
		}

		$plan     = self::plan( $viewed );
		$schedule = $plan ? Rules::schedule( new \DateTimeImmutable( 'now', wp_timezone() ), $plan ) : array();
		if ( ! $schedule ) {
			return '';
		}

		$lines = array();
		foreach ( $schedule as $entry ) {
			$lines[] = array( $entry['until'], $this->line( $entry['first'], $entry['last'] ) );
		}

		$this->printed[ $viewed->get_id() ] = true;

		// A variable product whose variations differ: the script follows the chosen one.
		$attribute = '';
		$hidden    = '';
		if ( $viewed->is_type( 'variable' ) ) {
			$ships = $this->shipping_variations( $viewed );
			if ( $ships['no'] ) {
				$attribute = sprintf( ' data-without="%s"', esc_attr( implode( ',', $ships['no'] ) ) );
				$hidden    = ' hidden';
			}
		}

		return sprintf(
			'<p class="megv-sa-delivery" data-megv-sa="delivery" data-lines="%1$s"%3$s%4$s>%2$s</p>',
			esc_attr( (string) wp_json_encode( $lines ) ),
			esc_html( $lines[0][1] ),
			$attribute,
			$hidden
		);
	}

	/**
	 * Text of one window.
	 *
	 * @param \DateTimeImmutable $first Earliest day.
	 * @param \DateTimeImmutable $last  Latest day.
	 * @return string
	 */
	private function line( $first, $last ) {
		/* translators: date format of the delivery estimate, see https://www.php.net/manual/datetime.format.php */
		$format = __( 'D, j M', 'meg-sticky-add-to-cart' );
		$from   = wp_date( $format, $first->getTimestamp(), $first->getTimezone() );

		if ( $first->format( 'Ymd' ) === $last->format( 'Ymd' ) ) {
			/* translators: %s: date. */
			return sprintf( __( 'Estimated delivery: %s', 'meg-sticky-add-to-cart' ), $from );
		}

		/* translators: 1: earliest date, 2: latest date. */
		return sprintf( __( 'Estimated delivery: %1$s – %2$s', 'meg-sticky-add-to-cart' ), $from, wp_date( $format, $last->getTimestamp(), $last->getTimezone() ) );
	}

	/**
	 * Fields in the Shipping tab of a product.
	 *
	 * @return void
	 */
	public function product_fields() {
		global $product_object;

		if ( ! $product_object instanceof \WC_Product ) {
			return;
		}

		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_EXTRA,
				'label'             => __( 'Extra preparation days', 'meg-sticky-add-to-cart' ),
				'value'             => (string) $product_object->get_meta( self::META_EXTRA ),
				'type'              => 'number',
				'desc_tip'          => true,
				'description'       => __( 'Added to the preparation days of the delivery estimate, for example for made to order goods.', 'meg-sticky-add-to-cart' ),
				'custom_attributes' => array(
					'min'       => 0,
					'max'       => 365,
					'step'      => 1,
					'inputmode' => 'numeric',
				),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_HIDE,
				'label'       => __( 'Delivery estimate', 'meg-sticky-add-to-cart' ),
				'value'       => (string) $product_object->get_meta( self::META_HIDE ),
				'description' => __( 'Do not show it for this product', 'meg-sticky-add-to-cart' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the product fields. WooCommerce has checked the nonce and the capability.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public function save_product( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before this hook.
		if ( isset( $_POST[ self::META_EXTRA ] ) ) {
			$raw  = sanitize_text_field( wp_unslash( $_POST[ self::META_EXTRA ] ) );
			$days = Rules::whole( $raw, 0, 365 );
			if ( '' === $raw || 0 === $days ) {
				$product->delete_meta_data( self::META_EXTRA );
			} elseif ( null !== $days ) {
				$product->update_meta_data( self::META_EXTRA, (string) $days );
			} elseif ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
				\WC_Admin_Meta_Boxes::add_error( __( 'Extra preparation days must be a whole number from 0 to 365.', 'meg-sticky-add-to-cart' ) );
			}
		}

		if ( isset( $_POST[ self::META_HIDE ] ) ) {
			$product->update_meta_data( self::META_HIDE, 'yes' );
		} else {
			$product->delete_meta_data( self::META_HIDE );
		}
		// phpcs:enable
	}
}
