<?php
/**
 * Plugin Name:       COD Confirm Chat for WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/cod-confirm-chat-for-woocommerce/
 * Description:       Confirm WooCommerce Cash on Delivery orders with customers over WhatsApp using click-to-chat links. Arabic-first, RTL ready.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Mo Abdo
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cod-confirm-chat-for-woocommerce
 * Requires Plugins:  woocommerce
 *
 * @package COD_WhatsApp_Confirm
 */

defined( 'ABSPATH' ) || exit;

define( 'CODWC_VERSION', '1.0.0' );
define( 'CODWC_FILE', __FILE__ );
define( 'CODWC_PATH', plugin_dir_path( __FILE__ ) );
define( 'CODWC_URL', plugin_dir_url( __FILE__ ) );

require_once CODWC_PATH . 'includes/class-codwc-plugin.php';

/**
 * Begins execution of the plugin.
 *
 * @return CODWC_Plugin
 */
function codwc() {
	return CODWC_Plugin::instance();
}

codwc();
