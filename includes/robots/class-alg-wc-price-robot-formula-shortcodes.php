<?php
/**
 * Price Robot for WooCommerce - Robot - Formula - Shortcodes
 *
 * @version 2.0.0
 * @since   1.3.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Price_Robot\Robots\Shortcodes
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Price_Robot_Formula_Shortcodes' ) ) :

	/**
	 * Alg_WC_Price_Robot_Formula_Shortcodes class.
	 *
	 * @version 2.0.0
	 * @since   1.3.0
	 */
	class Alg_WC_Price_Robot_Formula_Shortcodes {

		/**
		 * Shortcodes.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var array List of shortcodes.
		 */
		public $shortcodes;

		/**
		 * Prefix.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var string
		 */
		public $prefix;

		/**
		 * Data.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var array
		 */
		public $data;

		/**
		 * Constructor.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @todo (v2.1.0) Escape all output.
		 * @todo (feature) Shortcode: `product_data`?
		 */
		public function __construct() {
			$this->shortcodes = array(
				'if',
				'if_user_id',
				'if_user_id_not',
				'if_product_id',
				'if_product_id_not',
				'round',
				'floor',
				'ceil',
				'product_last_sale_time',
				'product_meta',
				'product_function',
				'product_price',
				'product_original_price',
				'product_id',
				'user_id',
				'function',
				'current_time',
				'min',
				'max',
			);

			$this->prefix = get_option( 'alg_wc_price_robot_formula_shortcode_prefix', '' );

			foreach ( $this->shortcodes as $shortcode ) {
				add_shortcode(
					$this->prefix . $shortcode,
					array( $this, 'shortcode_' . $shortcode )
				);
			}
		}

		/**
		 * Shortcode: `min`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_min( $atts, $content = '' ) {
			if ( '' !== $content && isset( $atts['value'] ) ) {
				return max( $atts['value'], $this->process_content( $content ) );
			}
		}

		/**
		 * Shortcode: `max`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_max( $atts, $content = '' ) {
			if ( '' !== $content && isset( $atts['value'] ) ) {
				return min( $atts['value'], $this->process_content( $content ) );
			}
		}

		/**
		 * Shortcode: `current_time`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_current_time( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			return current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		}

		/**
		 * Shortcode: `if`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 *
		 * @todo (feature) More operators.
		 */
		public function shortcode_if( $atts, $content = '' ) {
			$res = false;
			if ( '' !== $content && isset( $atts['value1'], $atts['value2'], $atts['operator'] ) ) {
				$value1 = do_shortcode( str_replace( array( '{', '}' ), array( '[', ']' ), $atts['value1'] ) );
				$value2 = do_shortcode( str_replace( array( '{', '}' ), array( '[', ']' ), $atts['value2'] ) );
				switch ( $atts['operator'] ) {
					case 'in':
						$res = ( in_array( $value1, array_map( 'trim', explode( ',', $value2 ) ) ) ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
						break;
					case 'not_in':
						$res = ( ! in_array( $value1, array_map( 'trim', explode( ',', $value2 ) ) ) ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
						break;
				}
			}
			return ( $res ? do_shortcode( $content ) : '' );
		}

		/**
		 * Shortcode: `if_product_id`.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_if_product_id( $atts, $content = '' ) {
			return (
				(
					'' !== $content &&
					isset( $atts['ids'] ) &&
					'' !== $atts['ids'] &&
					isset( $this->data ) &&
					in_array(
						(int) $this->data['product_id'],
						array_map( 'intval', array_map( 'trim', explode( ',', $atts['ids'] ) ) ),
						true
					)
				) ?
				do_shortcode( $content ) :
				''
			);
		}

		/**
		 * Shortcode: `if_product_id_not`.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_if_product_id_not( $atts, $content = '' ) {
			return (
				(
					'' !== $content &&
					isset( $atts['ids'] ) &&
					'' !== $atts['ids'] &&
					isset( $this->data ) &&
					! in_array(
						(int) $this->data['product_id'],
						array_map( 'intval', array_map( 'trim', explode( ',', $atts['ids'] ) ) ),
						true
					)
				) ?
				do_shortcode( $content ) :
				''
			);
		}

		/**
		 * Shortcode: `if_user_id`.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_if_user_id( $atts, $content = '' ) {
			return (
				(
					'' !== $content &&
					isset( $atts['ids'] ) &&
					'' !== $atts['ids'] &&
					in_array(
						get_current_user_id(),
						array_map( 'intval', array_map( 'trim', explode( ',', $atts['ids'] ) ) ),
						true
					)
				) ?
				do_shortcode( $content ) :
				''
			);
		}

		/**
		 * Shortcode: `if_user_id_not`.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_if_user_id_not( $atts, $content = '' ) {
			return (
				(
					'' !== $content &&
					isset( $atts['ids'] ) &&
					'' !== $atts['ids'] &&
					! in_array(
						get_current_user_id(),
						array_map( 'intval', array_map( 'trim', explode( ',', $atts['ids'] ) ) ),
						true
					)
				) ?
				do_shortcode( $content ) :
				''
			);
		}

		/**
		 * Shortcode: `user_id`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_user_id( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			return get_current_user_id();
		}

		/**
		 * Shortcode: `function`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_function( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			return (
				(
					isset( $atts['name'] ) &&
					'' !== $atts['name'] &&
					function_exists( $atts['name'] )
				) ?
				$atts['name']() :
				''
			);
		}

		/**
		 * Shortcode: `round`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 *
		 * @todo    (feature) `$atts['precision']`
		 */
		public function shortcode_round( $atts, $content = '' ) {
			$round_func = (
				(
					isset( $atts['function'] ) &&
					'' !== $atts['function'] &&
					function_exists( $atts['function'] )
				) ?
				$atts['function'] :
				'round'
			);
			return $this->output( $round_func( $this->process_content( $content ) ), $atts );
		}

		/**
		 * Shortcode: `floor`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_floor( $atts, $content = '' ) {
			return $this->output( floor( $this->process_content( $content ) ), $atts );
		}

		/**
		 * Shortcode: `ceil`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_ceil( $atts, $content = '' ) {
			return $this->output( ceil( $this->process_content( $content ) ), $atts );
		}

		/**
		 * Shortcode: `product_meta`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_product_meta( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( isset( $this->data ) && isset( $atts['key'] ) ) {
				return $this->output( get_post_meta( $this->data['product_id'], $atts['key'], true ), $atts );
			}
		}

		/**
		 * Shortcode: `product_last_sale_time`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_product_last_sale_time( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( isset( $this->data ) ) {
				$last_sale_time = get_post_meta( $this->data['product_id'], '_last_sale', true );
				if ( '' === $last_sale_time ) {
					$last_sale_time = get_post_time( 'U', false, $this->data['product_id'] ); // Product creation time.
				}
				if ( isset( $atts['min_date'] ) ) {
					$min_time = strtotime( $atts['min_date'] );
					if ( $last_sale_time < $min_time ) {
						$last_sale_time = $min_time;
					}
				}
				if ( isset( $atts['max_date'] ) ) {
					$max_time = strtotime( $atts['max_date'] );
					if ( $last_sale_time > $max_time ) {
						$last_sale_time = $max_time;
					}
				}
				return $this->output( $last_sale_time, $atts );
			}
		}

		/**
		 * Shortcode: `product_function`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 *
		 * @todo    (feature) function param(s)
		 */
		public function shortcode_product_function( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if (
				isset( $this->data ) &&
				isset( $atts['name'] ) &&
				( $product = wc_get_product( $this->data['product_id'] ) ) && // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.FoundInControlStructure, Generic.CodeAnalysis.AssignmentInCondition.Found
				is_callable( array( $product, $atts['name'] ) )
			) {
				return $this->output( $product->{$atts['name']}(), $atts );
			}
		}

		/**
		 * Shortcode: `product_id`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_product_id( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( isset( $this->data ) ) {
				return $this->output( $this->data['product_id'], $atts );
			}
		}

		/**
		 * Shortcode: `product_price`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_product_price( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( isset( $this->data ) ) {
				return $this->output( $this->data['price'], $atts );
			}
		}

		/**
		 * Shortcode: `product_original_price`.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param array  $atts    Attributes.
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function shortcode_product_original_price( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( isset( $this->data ) ) {
				return $this->output( $this->data['original_price'], $atts );
			}
		}

		/**
		 * Process content.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param string $content Content.
		 *
		 * @return string
		 */
		public function process_content( $content ) {
			$content = do_shortcode( $content );
			if ( '' !== $content ) {
				$content = WC_Eval_Math::evaluate( $content );
			}

			return $content;
		}

		/**
		 * Output.
		 *
		 * @version 2.0.0
		 * @since   1.3.0
		 *
		 * @param mixed $value Value.
		 * @param array $atts  Attributes.
		 *
		 * @return mixed
		 */
		public function output( $value, $atts ) {
			return (
				'' === $value ?
				( isset( $atts['on_empty'] ) ? wp_kses_post( $atts['on_empty'] ) : 0 ) :
				$value
			);
		}

		/**
		 * Do shortcode.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param string $content Content.
		 * @param array  $data    Data.
		 *
		 * @return string
		 */
		public function do_shortcode( $content, $data ) {
			$this->data = $data;

			$value = do_shortcode( $content );

			unset( $this->data );

			return $value;
		}
	}

endif;

return new Alg_WC_Price_Robot_Formula_Shortcodes();
