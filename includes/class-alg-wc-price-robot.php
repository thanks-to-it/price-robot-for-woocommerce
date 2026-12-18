<?php
/**
 * Price Robot for WooCommerce - Main Class
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Price_Robot
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Price_Robot' ) ) :

	/**
	 * Alg_WC_Price_Robot class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	final class Alg_WC_Price_Robot {

		/**
		 * Plugin version.
		 *
		 * @since 1.1.0
		 *
		 * @var string
		 */
		public $version = ALG_WC_PRICE_ROBOT_VERSION;

		/**
		 * Core.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var Alg_WC_Price_Robot_Core
		 */
		public $core;

		/**
		 * The single instance of the class.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @var Alg_WC_Price_Robot
		 */
		protected static $instance = null;

		/**
		 * Main Alg_WC_Price_Robot Instance.
		 *
		 * Ensures only one instance of Alg_WC_Price_Robot is loaded or can be loaded.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 *
		 * @static
		 *
		 * @return Alg_WC_Price_Robot
		 */
		public static function instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Alg_WC_Price_Robot Constructor.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @access public
		 */
		public function __construct() {
			// Check for active WooCommerce plugin.
			if ( ! function_exists( 'WC' ) ) {
				return;
			}

			// Declare compatibility with custom order tables for WooCommerce.
			add_action( 'before_woocommerce_init', array( $this, 'wc_declare_compatibility' ) );

			// Pro.
			if ( 'price-robot-for-woocommerce-pro.php' === basename( ALG_WC_PRICE_ROBOT_FILE ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'pro/class-alg-wc-price-robot-pro.php';
			}

			// Include required files.
			$this->includes();

			// Admin.
			if ( is_admin() ) {
				$this->admin();
			}
		}

		/**
		 * WC declare compatibility.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @see https://developer.woocommerce.com/docs/hpos-extension-recipe-book/
		 */
		public function wc_declare_compatibility() {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				$files = (
					defined( 'ALG_WC_PRICE_ROBOT_FILE_FREE' ) ?
					array( ALG_WC_PRICE_ROBOT_FILE, ALG_WC_PRICE_ROBOT_FILE_FREE ) :
					array( ALG_WC_PRICE_ROBOT_FILE )
				);
				foreach ( $files as $file ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
						'custom_order_tables',
						$file,
						true
					);
				}
			}
		}

		/**
		 * Include required core files used in admin and on the frontend.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function includes() {
			require_once plugin_dir_path( __FILE__ ) . 'settings/class-alg-wc-price-robot-settings-section.php';
			$this->core = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-price-robot-core.php';
		}

		/**
		 * Admin.
		 *
		 * @version 1.3.0
		 * @since   1.2.0
		 */
		public function admin() {
			// Action links.
			add_filter( 'plugin_action_links_' . plugin_basename( ALG_WC_PRICE_ROBOT_FILE ), array( $this, 'action_links' ) );

			// Settings.
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_woocommerce_settings_tab' ) );

			// Version update.
			if ( get_option( 'alg_wc_price_robot_version', '' ) !== $this->version ) {
				add_action( 'admin_init', array( $this, 'version_updated' ) );
			}
		}

		/**
		 * Show action links on the plugin screen.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @param mixed $links Action links for the plugin.
		 *
		 * @return array Modified action links for the plugin.
		 */
		public function action_links( $links ) {
			$custom_links = array();

			$custom_links[] = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=alg_wc_price_robot' ) . '">' .
				__( 'Settings', 'price-robot-for-woocommerce' ) .
			'</a>';

			return array_merge( $custom_links, $links );
		}

		/**
		 * Add Woocommerce settings tab to WooCommerce settings.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @param array $settings Existing WooCommerce settings.
		 *
		 * @return array Modified WooCommerce settings.
		 */
		public function add_woocommerce_settings_tab( $settings ) {
			$settings[] = require_once plugin_dir_path( __FILE__ ) . 'settings/class-alg-wc-price-robot-settings.php';
			return $settings;
		}

		/**
		 * Version updated.
		 *
		 * @version 1.2.0
		 * @since   1.2.0
		 */
		public function version_updated() {
			update_option( 'alg_wc_price_robot_version', $this->version );
		}

		/**
		 * Get the plugin url.
		 *
		 * @version 1.3.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_url() {
			return untrailingslashit( plugin_dir_url( ALG_WC_PRICE_ROBOT_FILE ) );
		}

		/**
		 * Get the plugin path.
		 *
		 * @version 1.3.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_path() {
			return untrailingslashit( plugin_dir_path( ALG_WC_PRICE_ROBOT_FILE ) );
		}
	}

endif;
