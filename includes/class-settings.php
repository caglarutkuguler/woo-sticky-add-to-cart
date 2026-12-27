<?php
/**
 * Settings under WooCommerce > Settings > Products > Sticky cart & delivery date.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Settings section.
 */
class Settings {

	const SECTION = 'megv_sa';

	/**
	 * Number fields: option => array( default, lowest, highest ).
	 */
	const NUMBERS = array(
		'megv_sa_delivery_handling' => array( 0, 0, 60 ),
		'megv_sa_delivery_min'      => array( 2, 0, 60 ),
		'megv_sa_delivery_max'      => array( 4, 0, 90 ),
		'megv_sa_recent_count'      => array( 4, 2, 8 ),
		'megv_sa_top_after'         => array( 600, 100, 5000 ),
	);

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_get_sections_products', array( $this, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( $this, 'fields' ), 10, 2 );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
		add_filter( 'plugin_action_links_' . plugin_basename( MEGV_SA_FILE ), array( $this, 'link' ) );
		add_action( 'admin_init', array( $this, 'privacy_text' ) );
	}

	/**
	 * Whether a feature is switched on.
	 *
	 * @param string $feature sticky, delivery, recent or top.
	 * @return bool
	 */
	public static function enabled( $feature ) {
		return 'yes' === get_option( 'megv_sa_' . $feature . '_enabled', 'no' );
	}

	/**
	 * A number setting inside its range.
	 *
	 * @param string $option Option name.
	 * @return int
	 */
	public static function number( $option ) {
		list( $fallback, $min, $max ) = self::NUMBERS[ $option ];
		$value                        = Rules::whole( get_option( $option, $fallback ), $min, $max );

		return null === $value ? $fallback : $value;
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function section( $sections ) {
		$sections[ self::SECTION ] = __( 'Sticky cart & delivery date', 'meg-sticky-add-to-cart' );

		return $sections;
	}

	/**
	 * Refuse invalid input and keep the stored value.
	 *
	 * @param mixed $value  Cleaned value.
	 * @param array $option Field.
	 * @param mixed $raw    Submitted value.
	 * @return mixed
	 */
	public function sanitize( $value, $option, $raw ) {
		$id = isset( $option['id'] ) ? (string) $option['id'] : '';
		if ( 0 !== strpos( $id, 'megv_sa_' ) ) {
			return $value;
		}

		if ( isset( self::NUMBERS[ $id ] ) ) {
			list( $fallback, $min, $max ) = self::NUMBERS[ $id ];
			$number                       = Rules::whole( $raw, $min, $max );
			if ( null === $number ) {
				/* translators: 1: field name, 2: lowest value, 3: highest value. */
				$this->error( sprintf( __( '%1$s must be a whole number from %2$d to %3$d. The previous value was kept.', 'meg-sticky-add-to-cart' ), $option['title'], $min, $max ) );

				return get_option( $id, $fallback );
			}

			return $number;
		}

		if ( 'megv_sa_delivery_cutoff' === $id ) {
			$time = Rules::time_of_day( $raw );
			if ( null === $time ) {
				$this->error( __( 'Enter the cut-off time as HH:MM, for example 14:00. The previous value was kept.', 'meg-sticky-add-to-cart' ) );

				return get_option( $id, '14:00' );
			}

			return $time;
		}

		if ( 'megv_sa_delivery_ship_days' === $id || 'megv_sa_delivery_days' === $id ) {
			return array_map( 'strval', Rules::weekdays( $value ) );
		}

		if ( 'megv_sa_delivery_holidays' === $id ) {
			$parsed = Rules::holidays( (string) $value );
			if ( $parsed['invalid'] ) {
				/* translators: %s: the lines that were not understood. */
				$this->error( sprintf( __( 'These holiday lines are not dates and were left out: %s', 'meg-sticky-add-to-cart' ), esc_html( implode( ', ', array_slice( $parsed['invalid'], 0, 10 ) ) ) ) );
			}

			return implode( "\n", $parsed['valid'] );
		}

		if ( 'megv_sa_top_background' === $id ) {
			return Rules::color( $value, '#222222' );
		}
		if ( 'megv_sa_top_color' === $id ) {
			return Rules::color( $value, '#ffffff' );
		}

		return $value;
	}

	/**
	 * Show an error on the settings screen.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function error( $message ) {
		if ( class_exists( 'WC_Admin_Settings' ) ) {
			\WC_Admin_Settings::add_error( $message );
		}
	}

	/**
	 * Fields of the section.
	 *
	 * @param array  $settings Fields.
	 * @param string $section  Current section.
	 * @return array
	 */
	public function fields( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}

		$weekdays = array();
		foreach ( range( 1, 7 ) as $day ) {
			// 1 January 2024 was a Monday.
			$weekdays[ (string) $day ] = wp_date( 'l', gmmktime( 12, 0, 0, 1, $day, 2024 ), new \DateTimeZone( 'UTC' ) );
		}

		$fields = array(
			$this->title( 'megv_sa_sticky', __( 'Sticky add to cart bar', 'meg-sticky-add-to-cart' ), __( 'A bar at the bottom of the product page that appears once the visitor has scrolled past the add to cart button.', 'meg-sticky-add-to-cart' ) ),
			$this->checkbox( 'megv_sa_sticky_enabled', __( 'Enable', 'meg-sticky-add-to-cart' ), __( 'Show the sticky bar on product pages', 'meg-sticky-add-to-cart' ) ),
			array(
				'title'   => __( 'Screens', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_sticky_screens',
				'type'    => 'select',
				'default' => 'all',
				'options' => array(
					'all'    => __( 'All screen sizes', 'meg-sticky-add-to-cart' ),
					'narrow' => __( 'Only screens up to 782 px wide', 'meg-sticky-add-to-cart' ),
				),
			),
			$this->end( 'megv_sa_sticky' ),

			$this->title( 'megv_sa_delivery', __( 'Estimated delivery date', 'meg-sticky-add-to-cart' ), __( 'Shown under the add to cart button of products that are shipped and in stock. It is an estimate from the rules below, not a promise from a carrier. Every visitor sees the same dates: they do not change with the country, the shipping zone or the shipping method, so set the transit days for the slowest area you ship to, or say so in your shipping policy. The time zone is the one in Settings > General.', 'meg-sticky-add-to-cart' ) ),
			$this->checkbox( 'megv_sa_delivery_enabled', __( 'Enable', 'meg-sticky-add-to-cart' ), __( 'Show an estimated delivery date', 'meg-sticky-add-to-cart' ) ),
			array(
				'title'             => __( 'Order cut-off time', 'meg-sticky-add-to-cart' ),
				'desc'              => __( 'Orders from this time on count from the next dispatch day. Format HH:MM.', 'meg-sticky-add-to-cart' ),
				'id'                => 'megv_sa_delivery_cutoff',
				'type'              => 'text',
				'default'           => '14:00',
				'custom_attributes' => array(
					'maxlength' => 5,
					'pattern'   => '([01][0-9]|2[0-3]):[0-5][0-9]',
				),
			),
			array(
				'title'   => __( 'Days you send orders', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_delivery_ship_days',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => array( '1', '2', '3', '4', '5' ),
				'options' => $weekdays,
			),
			array(
				'title'   => __( 'Days parcels are delivered', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_delivery_days',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => array( '1', '2', '3', '4', '5' ),
				'options' => $weekdays,
			),
			$this->number_field( 'megv_sa_delivery_handling', __( 'Preparation days', 'meg-sticky-add-to-cart' ), __( 'Dispatch days needed before an order leaves. 0 sends orders placed before the cut-off the same day.', 'meg-sticky-add-to-cart' ) ),
			$this->number_field( 'megv_sa_delivery_min', __( 'Shortest transit (days)', 'meg-sticky-add-to-cart' ), '' ),
			$this->number_field( 'megv_sa_delivery_max', __( 'Longest transit (days)', 'meg-sticky-add-to-cart' ), __( 'If this is smaller than the shortest transit, the shortest transit is used.', 'meg-sticky-add-to-cart' ) ),
			array(
				'title'       => __( 'Holidays', 'meg-sticky-add-to-cart' ),
				'desc'        => __( 'One date per line. 2027-04-23 is one day, 12-25 repeats every year. Nothing is sent or delivered on these days.', 'meg-sticky-add-to-cart' ),
				'id'          => 'megv_sa_delivery_holidays',
				'type'        => 'textarea',
				'css'         => 'min-width:300px;height:110px;',
				'default'     => '',
				'placeholder' => "01-01\n12-25",
			),
			$this->end( 'megv_sa_delivery' ),

			$this->title( 'megv_sa_recent', __( 'Recently viewed products', 'meg-sticky-add-to-cart' ), __( 'The list is kept in the browser of the visitor, not on your site. It also works with full page caching. Use the shortcode [megv_recently_viewed] to place it on other pages.', 'meg-sticky-add-to-cart' ) ),
			$this->checkbox( 'megv_sa_recent_enabled', __( 'Enable', 'meg-sticky-add-to-cart' ), __( 'Show recently viewed products', 'meg-sticky-add-to-cart' ) ),
			$this->checkbox( 'megv_sa_recent_auto', __( 'Product pages', 'meg-sticky-add-to-cart' ), __( 'Add the list to product pages automatically', 'meg-sticky-add-to-cart' ), 'yes' ),
			$this->number_field( 'megv_sa_recent_count', __( 'Number of products', 'meg-sticky-add-to-cart' ), '' ),
			$this->end( 'megv_sa_recent' ),

			$this->title( 'megv_sa_top', __( 'Back to top button', 'meg-sticky-add-to-cart' ), '' ),
			$this->checkbox( 'megv_sa_top_enabled', __( 'Enable', 'meg-sticky-add-to-cart' ), __( 'Show a back to top button', 'meg-sticky-add-to-cart' ) ),
			$this->checkbox( 'megv_sa_top_ring', __( 'Reading progress', 'meg-sticky-add-to-cart' ), __( 'Draw a ring around the button that fills as the page is read', 'meg-sticky-add-to-cart' ) ),
			array(
				'title'   => __( 'Side', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_top_side',
				'type'    => 'select',
				'default' => 'right',
				'options' => array(
					'right' => __( 'Right', 'meg-sticky-add-to-cart' ),
					'left'  => __( 'Left', 'meg-sticky-add-to-cart' ),
				),
			),
			$this->number_field( 'megv_sa_top_after', __( 'Appear after scrolling (px)', 'meg-sticky-add-to-cart' ), '' ),
			array(
				'title'   => __( 'Button colour', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_top_background',
				'type'    => 'color',
				'default' => '#222222',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Arrow colour', 'meg-sticky-add-to-cart' ),
				'id'      => 'megv_sa_top_color',
				'type'    => 'color',
				'default' => '#ffffff',
				'css'     => 'width:6em;',
			),
			$this->end( 'megv_sa_top' ),

			$this->title( 'megv_sa_data', __( 'Uninstall', 'meg-sticky-add-to-cart' ), '' ),
			$this->checkbox( 'megv_sa_delete_data', __( 'Data', 'meg-sticky-add-to-cart' ), __( 'Delete these settings and the delivery fields of products when the plugin is deleted', 'meg-sticky-add-to-cart' ) ),
			$this->end( 'megv_sa_data' ),
		);

		return $fields;
	}

	/**
	 * Start of a group.
	 *
	 * @param string $id    ID.
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @return array
	 */
	private function title( $id, $title, $desc ) {
		return array(
			'title' => $title,
			'desc'  => $desc,
			'type'  => 'title',
			'id'    => $id,
		);
	}

	/**
	 * End of a group.
	 *
	 * @param string $id ID.
	 * @return array
	 */
	private function end( $id ) {
		return array(
			'type' => 'sectionend',
			'id'   => $id,
		);
	}

	/**
	 * A checkbox.
	 *
	 * @param string $id      ID.
	 * @param string $title   Title.
	 * @param string $desc    Label.
	 * @param string $initial Default.
	 * @return array
	 */
	private function checkbox( $id, $title, $desc, $initial = 'no' ) {
		return array(
			'title'   => $title,
			'desc'    => $desc,
			'id'      => $id,
			'type'    => 'checkbox',
			'default' => $initial,
		);
	}

	/**
	 * A number field.
	 *
	 * @param string $id    ID.
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @return array
	 */
	private function number_field( $id, $title, $desc ) {
		list( $fallback, $min, $max ) = self::NUMBERS[ $id ];

		return array(
			'title'             => $title,
			'desc'              => $desc,
			'id'                => $id,
			'type'              => 'number',
			'default'           => (string) $fallback,
			'css'               => 'width:90px;',
			'custom_attributes' => array(
				'min'       => $min,
				'max'       => $max,
				'step'      => 1,
				'inputmode' => 'numeric',
			),
		);
	}

	/**
	 * Settings link in the plugin list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function link( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=products&section=' . self::SECTION ) ),
				esc_html__( 'Settings', 'meg-sticky-add-to-cart' )
			)
		);

		return $links;
	}

	/**
	 * Suggested text for the privacy policy.
	 *
	 * @return void
	 */
	public function privacy_text() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'MEG Sticky Add to Cart & Delivery Date for WooCommerce',
				wp_kses_post( '<p>' . __( 'If "Recently viewed products" is on, your browser keeps the numbers of the last products you opened (in local storage) and sends them to this shop to show the list. The shop does not store them. "Clear list" removes them.', 'meg-sticky-add-to-cart' ) . '</p>' )
			);
		}
	}
}
