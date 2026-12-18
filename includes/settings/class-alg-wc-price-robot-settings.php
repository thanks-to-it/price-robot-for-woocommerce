<?php
/**
 * Price Robot for WooCommerce - Settings
 *
 * @version 2.0.0
 * @since   1.0.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Price_Robot\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Price_Robot_Settings' ) ) :

	/**
	 * Alg_WC_Price_Robot_Settings class.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Price_Robot_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_price_robot';
			$this->label = __( 'Price Robot', 'price-robot-for-woocommerce' );

			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-price-robot-settings-general.php';
		}

		/**
		 * Get settings.
		 *
		 * @version 1.3.0
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ),
				array(
					array(
						'title' => __( 'Reset Settings', 'price-robot-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'price-robot-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'price-robot-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'price-robot-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				add_action(
					'admin_notices',
					array( $this, 'admin_notices_settings_reset_success' ),
					PHP_INT_MAX
				);
			}
		}

		/**
		 * Admin notices settings reset success.
		 *
		 * @version 2.0.0
		 * @since   1.3.0
		 */
		public function admin_notices_settings_reset_success() {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'price-robot-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 */
		public function save() {
			parent::save();
			$this->maybe_reset_settings();
			global $current_section;
			do_action( 'alg_wc_price_robot_settings_saved', $current_section );
		}
	}

endif;

return new Alg_WC_Price_Robot_Settings();
