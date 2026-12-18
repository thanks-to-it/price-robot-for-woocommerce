<?php
/**
 * Plugin Name: Advanced Conditional Pricing for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/price-robot-for-woocommerce/
 * Description: The plugin automatically calculates the optimal price for products in WooCommerce. Can work as an advisor or in automatic mode.
 * Version: 2.1.0
 * Author: Algoritmika Ltd
 * Author URI: https://profiles.wordpress.org/algoritmika/
 * Requires PHP: 7.4
 * Requires at least: 5.0
 * Text Domain: price-robot-for-woocommerce
 * Domain Path: /langs
 * WC tested up to: 11.3
 * Requires Plugins: woocommerce
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package Algoritmika\WC_Price_Robot
 */

defined( 'ABSPATH' ) || exit;

if ( 'price-robot-for-woocommerce.php' === basename( __FILE__ ) ) {
	if ( ! function_exists( 'alg_wc_price_robot_is_pro_activated' ) ) {
		/**
		 * Check if Pro plugin version is activated.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 */
		function alg_wc_price_robot_is_pro_activated() {
			$plugin = 'price-robot-for-woocommerce-pro/price-robot-for-woocommerce-pro.php';
			return (
				in_array( $plugin, (array) get_option( 'active_plugins', array() ), true ) ||
				(
					is_multisite() &&
					array_key_exists( $plugin, (array) get_site_option( 'active_sitewide_plugins', array() ) )
				)
			);
		}
	}

	if ( alg_wc_price_robot_is_pro_activated() ) {
		defined( 'ALG_WC_PRICE_ROBOT_FILE_FREE' ) || define( 'ALG_WC_PRICE_ROBOT_FILE_FREE', __FILE__ );
		return;
	}
}

/**
 * Plugin version.
 */
defined( 'ALG_WC_PRICE_ROBOT_VERSION' ) || define( 'ALG_WC_PRICE_ROBOT_VERSION', '2.1.0' );

/**
 * Plugin file.
 */
defined( 'ALG_WC_PRICE_ROBOT_FILE' ) || define( 'ALG_WC_PRICE_ROBOT_FILE', __FILE__ );

/**
 * Include the main plugin class.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/class-alg-wc-price-robot.php';

if ( ! function_exists( 'alg_wc_price_robot' ) ) {
	/**
	 * Returns the main instance of Alg_WC_Price_Robot to prevent the need to use globals.
	 *
	 * @version 1.3.0
	 * @since   1.0.0
	 */
	function alg_wc_price_robot() {
		return Alg_WC_Price_Robot::instance();
	}
}

/**
 * Initialize the plugin.
 */
add_action( 'plugins_loaded', 'alg_wc_price_robot' );
