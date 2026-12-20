<?php
/**
 * Plugin Name: Stichting Webshop Keurmerk
 * Plugin URI: https://www.keurmerk.info/installatie-en-implementatie-webshop-keurmerk/
 * Description: Toon het officiële Webshop Keurmerk-logo en je reviewwidget op je webshop. Vul je webshopnummer in en klaar.
 * Version: 1.1.3
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Stichting Webshop Keurmerk
 * Author URI: https://www.keurmerk.info/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: stichting-webshop-keurmerk
 * WC requires at least: 6.0
 * WC tested up to: 11.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WEBSHOP_KEURMERK_VERSION', '1.1.3' );
define( 'WEBSHOP_KEURMERK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBSHOP_KEURMERK_URL', plugin_dir_url( __FILE__ ) );

require_once WEBSHOP_KEURMERK_DIR . 'includes/sanitize.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/render.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/settings.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/output.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/invite-lib.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/invite.php';

// Werkt met de WooCommerce-bestellingenopslag HPOS: de plugin gebruikt alleen WC_Order-methodes.
add_action( 'before_woocommerce_init', 'webshop_keurmerk_declare_wc_compatibility' );
function webshop_keurmerk_declare_wc_compatibility() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
}
