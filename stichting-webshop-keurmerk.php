<?php
/**
 * Plugin Name: Stichting Webshop Keurmerk
 * Plugin URI: https://www.keurmerk.info/installatie-en-implementatie-webshop-keurmerk/
 * Description: Toon het officiële Webshop Keurmerk-logo en je reviewwidget op je webshop. Vul je lidnummer in en klaar.
 * Version: 1.0.2
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Stichting Webshop Keurmerk
 * Author URI: https://www.keurmerk.info/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: stichting-webshop-keurmerk
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WEBSHOP_KEURMERK_VERSION', '1.0.2' );
define( 'WEBSHOP_KEURMERK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBSHOP_KEURMERK_URL', plugin_dir_url( __FILE__ ) );

require_once WEBSHOP_KEURMERK_DIR . 'includes/sanitize.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/render.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/settings.php';
require_once WEBSHOP_KEURMERK_DIR . 'includes/output.php';
