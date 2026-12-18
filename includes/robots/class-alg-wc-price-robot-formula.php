<?php
/**
 * Price Robot for WooCommerce - Robot - Formula
 *
 * @version 2.0.0
 * @since   1.3.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Price_Robot\Robots
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Price_Robot_Formula' ) ) :

	/**
	 * Alg_WC_Price_Robot_Formula class.
	 *
	 * @version 2.0.0
	 * @since   1.3.0
	 */
	class Alg_WC_Price_Robot_Formula extends Alg_WC_Price_Robot_Abstract {

		/**
		 * Shortcodes.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var Alg_WC_Price_Robot_Formula_Shortcodes
		 */
		public $shortcodes;

		/**
		 * Constructor.
		 *
		 * @version 2.0.0
		 * @since   1.3.0
		 *
		 * @todo (dev) `alg_price_robot_` to `alg_wc_price_robot_`.
		 * @todo (desc) Add examples, etc.
		 */
		public function __construct() {
			$this->id       = 'formula';
			$this->priority = 5;

			add_action( 'init', array( $this, 'init_desc' ) );

			if ( 'yes' === get_option( 'alg_price_robot_' . $this->id . '_enabled', 'yes' ) ) {
				$this->shortcodes = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-price-robot-formula-shortcodes.php';
				require_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';
			}

			parent::__construct();
		}

		/**
		 * Init description.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function init_desc() {
			$this->desc = __( 'Formula', 'price-robot-for-woocommerce' );

			$this->robot_desc = '<ul style="list-style-type: disc; padding: revert;"><li>' . implode(
				'</li><li>',
				array(
					__( 'Applied to all products with <strong>price robot enabled</strong> option.', 'price-robot-for-woocommerce' ),
				)
			) . '</li></ul>';
		}

		/**
		 * Get price.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param float $price          Current product price.
		 * @param int   $product_id     Product ID.
		 * @param float $original_price Original product price.
		 *
		 * @return float Modified product price.
		 *
		 * @todo (dev) Remove new lines in the `$formula`.
		 */
		public function get_price( $price, $product_id, $original_price ) {
			$formula = get_option( 'alg_wc_price_robot_formula', '' );
			if ( '' !== $formula ) {
				// Process shortcodes.
				$price = $this->shortcodes->do_shortcode(
					$formula,
					array(
						'price'          => $price,
						'product_id'     => $product_id,
						'original_price' => $original_price,
					)
				);

				// Process math.
				if ( '' !== $price ) {
					$price = WC_Eval_Math::evaluate( $price );
				}
			}

			return $price;
		}

		/**
		 * Get settings.
		 *
		 * @version 2.0.0
		 * @since   1.3.0
		 *
		 * @todo (v2.0.0) Add examples, e.g., how to replace the deprecated robots.
		 * @todo (dev) `if ( isset( $this->shortcodes ) )`.
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Robot Options', 'price-robot-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_price_robot_formula_options',
				),
				array(
					'title'   => __( 'Formula', 'price-robot-for-woocommerce' ),
					'desc'    => sprintf(
						/* Translators: %s: Formula example. */
						__( 'E.g.: %s', 'price-robot-for-woocommerce' ),
						'<code>[ceil][product_price][/ceil]-0.01</code>'
					),
					'id'      => 'alg_wc_price_robot_formula',
					'default' => '',
					'type'    => 'textarea',
					'css'     => 'width:100%;',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_price_robot_formula_options',
				),
				array(
					'title' => __( 'Advanced Options', 'price-robot-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_price_robot_formula_advanced_options',
				),
				array(
					'title'   => __( 'Shortcode prefix', 'price-robot-for-woocommerce' ),
					'id'      => 'alg_wc_price_robot_formula_shortcode_prefix',
					'default' => '',
					'type'    => 'text',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_price_robot_formula_advanced_options',
				),
			);

			$shortcodes = array();
			if ( isset( $this->shortcodes ) ) {
				$shortcodes = array(
					array(
						'title' => __( 'Shortcodes', 'price-robot-for-woocommerce' ),
						'desc'  => (
							'<ul style="list-style-type: disc; padding: revert;"><li><code>[' . $this->shortcodes->prefix .
								implode(
									']</code></li><li><code>[' . $this->shortcodes->prefix,
									$this->shortcodes->shortcodes
								) .
							']</code></li></ul>'
						),
						'type'  => 'title',
						'id'    => 'alg_wc_price_robot_formula_shortcodes',
					),
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_price_robot_formula_shortcodes',
					),
				);
			}

			return array_merge( parent::get_settings(), $settings, $shortcodes );
		}
	}

endif;

return new Alg_WC_Price_Robot_Formula();
