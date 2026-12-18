<?php
/**
 * Price Robot for WooCommerce - Core Class
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Price_Robot
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Price_Robot_Core' ) ) :

	/**
	 * Alg_WC_Price_Robot_Core class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	class Alg_WC_Price_Robot_Core {

		/**
		 * Crons.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var Alg_WC_Price_Robot_Crons
		 */
		public $crons;

		/**
		 * Admin.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var Alg_WC_Price_Robot_Admin
		 */
		public $admin;

		/**
		 * Is WC version below 3.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var bool
		 */
		public $is_wc_version_below_3;

		/**
		 * Price filter.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var string
		 */
		public $price_filter;

		/**
		 * Constructor.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @todo (feature) By product pageviews?
		 */
		public function __construct() {
			// Initialize crons and admin classes.
			$this->crons = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-price-robot-crons.php';
			$this->admin = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-price-robot-admin.php';

			// Price robots.
			require_once plugin_dir_path( __FILE__ ) . 'robots/class-alg-wc-price-robot-abstract.php';
			require_once plugin_dir_path( __FILE__ ) . 'robots/class-alg-wc-price-robot-formula.php';

			// Deprecated price robots.
			if ( 'yes' === get_option( 'alg_price_robot_last_sale_enabled', 'no' ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'robots/deprecated/class-alg-wc-price-robot-last-sale.php';
			}
			if ( 'yes' === get_option( 'alg_price_robot_pretty_price_enabled', 'no' ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'robots/deprecated/class-alg-wc-price-robot-pretty-price.php';
			}

			// Check WC version.
			$this->is_wc_version_below_3 = version_compare( get_option( 'woocommerce_version', null ), '3.0.0', '<' );

			// Automatic pricing.
			if ( 'yes' === get_option( 'alg_price_robot_general_auto_pricing_enabled', 'yes' ) ) {
				$this->add_price_hooks();
			}
		}

		/**
		 * Add price hooks.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @todo (dev) `alg_price_robot_general_display_as_sale`: Do we really need all filters - maybe `woocommerce_product_is_on_sale` alone is good enough?
		 */
		public function add_price_hooks() {
			$this->price_filter = (
				$this->is_wc_version_below_3 ?
				'woocommerce_get_price' :
				'woocommerce_product_get_price'
			);

			// Price filter.
			add_filter(
				$this->price_filter,
				array( $this, 'get_robot_price' ),
				PHP_INT_MAX,
				2
			);

			// Price filter - variations.
			add_filter(
				'woocommerce_variation_prices_price',
				array( $this, 'get_robot_price' ),
				PHP_INT_MAX,
				2
			);
			add_filter(
				'woocommerce_get_variation_prices_hash',
				array( $this, 'get_variation_prices_hash' ),
				PHP_INT_MAX,
				2
			);
			if ( ! $this->is_wc_version_below_3 ) {
				add_filter(
					'woocommerce_product_variation_get_price',
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX,
					2
				);
			}

			// Display as sale.
			if ( 'yes' === get_option( 'alg_price_robot_general_display_as_sale', 'yes' ) ) {
				$sale_price_filter = (
					$this->is_wc_version_below_3 ?
					'woocommerce_get_sale_price' :
					'woocommerce_product_get_sale_price'
				);

				// Sale price filters.
				add_filter(
					$sale_price_filter,
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX,
					2
				);
				add_filter(
					'woocommerce_product_is_on_sale',
					array( $this, 'price_robot_on_sale' ),
					PHP_INT_MAX,
					2
				);

				// Sale price filters - variations.
				add_filter(
					'woocommerce_variation_prices_sale_price',
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX,
					2
				);
				if ( ! $this->is_wc_version_below_3 ) {
					add_filter(
						'woocommerce_product_variation_get_sale_price',
						array( $this, 'get_robot_price' ),
						PHP_INT_MAX,
						2
					);
				}
			}
		}

		/**
		 * Get robot price.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param float      $price        Original price.
		 * @param WC_Product $product      Product object.
		 * @param bool       $advisor_mode Advisor mode flag.
		 *
		 * @return float Modified price.
		 *
		 * @todo (dev) `$price = ( abs( $price - $original_price ) < 1 ? $original_price : $price );`?
		 * @todo (dev) `woocommerce_get_sale_price`: Rethink.
		 * @todo (dev) Rename function?
		 * @todo (dev) Rename `alg_woocommerce_price_robot` filter?
		 */
		public function get_robot_price( $price, $product, $advisor_mode = false ) {
			if (
				(
					$advisor_mode ||
					$this->is_price_robot_enabled( $this->get_product_or_variation_parent_id( $product ) )
				) &&
				(
					0 !== $price ||
					'yes' === get_option( 'alg_wc_price_robot_process_zero_price', 'no' )
				) &&
				(
					'' !== $price ||
					'yes' === get_option( 'alg_wc_price_robot_process_empty_price', 'no' )
				)
			) {
				if (
					'' === $price &&
					in_array(
						current_filter(),
						array(
							'woocommerce_get_sale_price',
							'woocommerce_product_get_sale_price',
							'woocommerce_variation_prices_sale_price',
							'woocommerce_product_variation_get_sale_price',
						),
						true
					)
				) {
					return $price;
				}

				if ( ! $price ) {
					$price = 0;
				}

				$product_id     = $this->get_product_id( $product );
				$original_price = $price;
				$modified_price = apply_filters(
					'alg_woocommerce_price_robot',
					$price,
					$product_id,
					$original_price
				);

				$price = (
					$modified_price > 0 ?
					round( $modified_price, get_option( 'woocommerce_price_num_decimals', 2 ) ) :
					0
				);
			}
			return $price;
		}

		/**
		 * Get product ID.
		 *
		 * @version 1.3.0
		 * @since   1.1.0
		 *
		 * @param WC_Product $product Product object.
		 *
		 * @return int Product ID.
		 */
		public function get_product_id( $product ) {
			return (
				'no' === get_option( 'alg_price_robot_general_variable_as_single', 'no' ) ?
				$this->get_product_or_variation_id( $product ) :
				$this->get_product_or_variation_parent_id( $product )
			);
		}

		/**
		 * Get product or variation ID.
		 *
		 * @version 2.1.0
		 * @since   1.1.0
		 *
		 * @param WC_Product $product Product object.
		 *
		 * @return int Product or variation ID.
		 */
		public function get_product_or_variation_id( $product ) {
			return (
				$this->is_wc_version_below_3 ?
				( ! empty( $product->variation_id ) ? $product->variation_id : $product->id ) :
				$product->get_id()
			);
		}

		/**
		 * Get product or variation parent ID.
		 *
		 * @version 1.3.0
		 * @since   1.1.0
		 *
		 * @param WC_Product $product Product object.
		 *
		 * @return int Product or variation parent ID.
		 */
		public function get_product_or_variation_parent_id( $product ) {
			return (
				$this->is_wc_version_below_3 ?
				$product->id :
				(
					$product->is_type( 'variation' ) ?
					$product->get_parent_id() :
					$product->get_id()
				)
			);
		}

		/**
		 * Get variation prices hash.
		 *
		 * @version 2.1.0
		 * @since   1.1.0
		 *
		 * @param array      $price_hash Price hash.
		 * @param WC_Product $product    Product object.
		 *
		 * @return array Modified price hash.
		 *
		 * @todo (dev) Redo this?
		 */
		public function get_variation_prices_hash( $price_hash, $product ) {
			$product_id = $this->get_product_or_variation_parent_id( $product );

			$price_hash['alg_wc_price_robot_price_hash'] = array(
				'products'     => array(
					$product_id => array(
						'enabled' => ( $this->is_price_robot_enabled( $product_id ) ? 'yes' : 'no' ),
					),
				),
				'general'      => array(
					'display_as_sale'    => get_option( 'alg_price_robot_general_display_as_sale', 'yes' ),
					'variable_as_single' => get_option( 'alg_price_robot_general_variable_as_single', 'no' ),
				),
				'last_sale'    => array(
					'discount_timeframe_days' => get_option( 'alg_price_robot_last_sale_discount_timeframe_days', 30 ),
					'discount_step_percent'   => get_option( 'alg_price_robot_last_sale_discount_step_percent', 5 ),
					'discount_max_percent'    => get_option( 'alg_price_robot_last_sale_discount_max_percent', 25 ),
					'min_stock'               => get_option( 'alg_price_robot_last_sale_min_stock', 0 ),
					'goal_sale_rate'          => get_option( 'alg_price_robot_last_sale_goal_sale_rate', 0 ),
				),
				'pretty_price' => array(
					'round_type' => get_option( 'alg_price_robot_pretty_price_round_type', 'ceil' ),
					'max_price'  => get_option( 'alg_price_robot_pretty_price_max_price', 0 ),
				),
				'orders_cron'  => array(
					'started' => get_option( 'alg_wc_price_robot_get_orders_cron_started', 0 ),
				),
			);

			return $price_hash;
		}

		/**
		 * Get product price original.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param WC_Product $product Product object.
		 *
		 * @return float Original product price.
		 *
		 * @todo (dev) `woocommerce_variation_prices_price`, `woocommerce_get_variation_prices_hash`, etc.
		 */
		public function get_product_price_original( $product ) {
			if ( isset( $this->price_filter ) ) {
				remove_filter(
					$this->price_filter,
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX
				);
				remove_filter(
					'woocommerce_product_variation_get_price',
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX
				);

				$price = $product->get_price();

				add_filter(
					'woocommerce_product_variation_get_price',
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX,
					2
				);
				add_filter(
					$this->price_filter,
					array( $this, 'get_robot_price' ),
					PHP_INT_MAX,
					2
				);
			} else {
				$price = $product->get_price();
			}

			return $price;
		}

		/**
		 * Price robot on sale.
		 *
		 * @version 1.3.0
		 * @since   1.0.0
		 *
		 * @param bool       $is_on_sale Whether the product is on sale.
		 * @param WC_Product $product    Product object.
		 *
		 * @return bool Whether the product is on sale.
		 */
		public function price_robot_on_sale( $is_on_sale, $product ) {
			$product_id = $this->get_product_or_variation_parent_id( $product );
			if ( $this->is_price_robot_enabled( $product_id ) ) {
				// Get original price.
				$original_price = $this->get_product_price_original( $product );

				// Get robot(s) price.
				$robot_price = $this->get_robot_price( $original_price, $product, true );

				// Decide if on sale.
				return ( $robot_price < $original_price ? true : $is_on_sale );
			}

			return $is_on_sale;
		}

		/**
		 * Get data last updated message.
		 *
		 * @version 2.1.0
		 * @since   1.1.0
		 */
		public function get_data_last_updated_message() {
			$cron_finished_time = get_option( 'get_orders_cron_finished', 0 );
			return (
				0 !== (int) $cron_finished_time ?
				sprintf(
					/* Translators: %s: Date. */
					__( 'Data last updated on %s.', 'price-robot-for-woocommerce' ),
					date( 'Y-m-d H:i:s', $cron_finished_time ) // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				) :
				''
			);
		}

		/**
		 * Is price robot enabled.
		 *
		 * @version 2.0.0
		 * @since   1.3.0
		 *
		 * @param int $product_id Product ID.
		 *
		 * @return bool Whether the price robot is enabled for the product.
		 *
		 * @todo (dev) Finish this, e.g., in admin.
		 */
		public function is_price_robot_enabled( $product_id ) {
			return (
				'yes' === get_option( 'alg_wc_price_robot_all_products', 'no' ) ||
				'yes' === get_post_meta( $product_id, '_price_robot_enabled', true )
			);
		}
	}

endif;

return new Alg_WC_Price_Robot_Core();
