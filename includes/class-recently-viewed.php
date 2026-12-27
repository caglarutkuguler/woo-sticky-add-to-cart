<?php
/**
 * Recently viewed products. The browser keeps the product numbers; the page itself is the same for
 * every visitor and the cards are fetched afterwards.
 *
 * @package Megventure\Woo\StickyAddToCart
 */

namespace Megventure\Woo\StickyAddToCart;

defined( 'ABSPATH' ) || exit;

/**
 * Recently viewed.
 */
class Recently_Viewed {

	const SHORTCODE = 'megv_recently_viewed';

	/**
	 * Whether the list is already on the page.
	 *
	 * @var bool
	 */
	private $printed = false;

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'classic' ), 25 );
		add_filter( 'render_block_core/template-part', array( $this, 'before_footer' ), 10, 2 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Load the files on product pages and on pages with the shortcode.
	 *
	 * @return void
	 */
	public function assets() {
		if ( Settings::enabled( 'recent' ) && ! is_embedded_view() && ( viewed_product() || $this->has_shortcode() ) ) {
			$this->enqueue();
		}
	}

	/**
	 * Whether the content of this page uses the shortcode.
	 *
	 * @return bool
	 */
	private function has_shortcode() {
		$post = is_singular() ? get_post() : null;

		return $post && has_shortcode( (string) $post->post_content, self::SHORTCODE );
	}

	/**
	 * Enqueue and configure.
	 *
	 * @return void
	 */
	private function enqueue() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		$product = viewed_product();
		$handle  = enqueue_feature( 'recent' );
		$config  = array(
			'url'     => esc_url_raw( rest_url( 'megv-sa/v1/recent' ) ),
			'current' => $product ? $product->get_id() : 0,
			'keep'    => Rules::MAX_IDS,
			'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		);
		wp_add_inline_script( $handle, 'window.megvSaRecent = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Empty section that the script fills.
	 *
	 * @return string
	 */
	private function markup() {
		$this->printed = true;

		return sprintf(
			'<section class="megv-sa-recent alignwide" data-megv-sa="recent" data-count="%1$d" aria-labelledby="megv-sa-recent-title" hidden><div class="megv-sa-recent__head"><h2 class="megv-sa-recent__title" id="megv-sa-recent-title">%2$s</h2><button type="button" class="megv-sa-recent__clear">%3$s</button></div><ul class="megv-sa-recent__list"></ul></section>',
			(int) Settings::number( 'megv_sa_recent_count' ),
			esc_html__( 'Recently viewed', 'meg-sticky-add-to-cart' ),
			esc_html__( 'Clear list', 'meg-sticky-add-to-cart' )
		);
	}

	/**
	 * Shortcode.
	 *
	 * @return string
	 */
	public function shortcode() {
		if ( ! Settings::enabled( 'recent' ) || $this->printed || is_admin() ) {
			return '';
		}
		$this->enqueue();

		return $this->markup();
	}

	/**
	 * Whether the list is added to this product page by itself.
	 *
	 * @return bool
	 */
	private function automatic() {
		return ! $this->printed
			&& Settings::enabled( 'recent' )
			&& 'no' !== get_option( 'megv_sa_recent_auto', 'yes' )
			&& ! is_embedded_view()
			&& viewed_product()
			&& ! $this->has_shortcode();
	}

	/**
	 * Classic themes: below the product.
	 *
	 * @return void
	 */
	public function classic() {
		if ( ! wp_is_block_theme() && $this->automatic() ) {
			echo $this->markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup().
		}
	}

	/**
	 * Block themes: above the footer.
	 *
	 * @param string $content Block output.
	 * @param array  $block   Block.
	 * @return string
	 */
	public function before_footer( $content, $block ) {
		$slug = isset( $block['attrs']['slug'] ) ? (string) $block['attrs']['slug'] : '';
		if ( 0 !== strpos( $slug, 'footer' ) || ! $this->automatic() ) {
			return $content;
		}

		return '<div class="megv-sa-recent-wrap wp-block-group has-global-padding is-layout-constrained">' . $this->markup() . '</div>' . $content;
	}

	/**
	 * REST route.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'megv-sa/v1',
			'/recent',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'items' ),
				// Public catalogue data only, filtered per product in the callback.
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Cards of the requested products that the visitor may see.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function items( $request ) {
		$items = array();
		$ids   = Settings::enabled( 'recent' ) ? Rules::ids( $request->get_param( 'ids' ) ) : array();

		// Loads the session and customer of the visitor, so that prices carry the same tax as on the pages.
		if ( $ids && function_exists( 'wc_load_cart' ) && ( null === WC()->customer || null === WC()->session ) ) {
			wc_load_cart();
		}

		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || $product->is_type( 'variation' ) || 'publish' !== $product->get_status() || ! $product->is_visible() || '' !== (string) get_post_field( 'post_password', $id ) ) {
				continue;
			}

			$image   = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
			$items[] = array(
				'id'    => $product->get_id(),
				'name'  => html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'url'   => $product->get_permalink(),
				'image' => $image ? $image : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
				'price' => price_is_hidden( $product ) ? '' : wp_kses_post( $product->get_price_html() ),
			);
		}

		$response = rest_ensure_response( $items );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}
