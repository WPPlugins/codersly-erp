<?php
/**
 * Plugin Name: Codersly ERP
 * Plugin URI: https://codersly.com/product/codersly-erp-for-small-business-wordpress-plugin/
 * Description: ERP for small businesses with HRM, leave, CRM, products and services, basic accounting, reports, role-based access, privacy tools, and optional Pro expansion.
 * Version: 1.0.6
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Codersly
 * Author URI: https://codersly.com
 * Text Domain: codersly-erp
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Codersly_ERP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CODERSLY_ERP_VERSION', '1.0.6' );
define( 'CODERSLY_ERP_FILE', __FILE__ );
define( 'CODERSLY_ERP_PATH', plugin_dir_path( __FILE__ ) );
define( 'CODERSLY_ERP_URL', plugin_dir_url( __FILE__ ) );
define( 'CODERSLY_ERP_BASENAME', plugin_basename( __FILE__ ) );
define( 'CODERSLY_ERP_SLUG', 'codersly-erp' );

require_once CODERSLY_ERP_PATH . 'includes/functions.php';
require_once CODERSLY_ERP_PATH . 'includes/Database.php';
require_once CODERSLY_ERP_PATH . 'includes/DataStore.php';
require_once CODERSLY_ERP_PATH . 'includes/Roles.php';
require_once CODERSLY_ERP_PATH . 'includes/Privacy.php';
require_once CODERSLY_ERP_PATH . 'includes/Placeholders/Feature_Map.php';
require_once CODERSLY_ERP_PATH . 'includes/Placeholders/Placeholder_Renderer.php';
require_once CODERSLY_ERP_PATH . 'includes/Admin/Assets.php';
require_once CODERSLY_ERP_PATH . 'includes/Admin/Form_Handler.php';
require_once CODERSLY_ERP_PATH . 'includes/Admin/AdminMenu.php';
require_once CODERSLY_ERP_PATH . 'includes/Admin/Placeholder.php';
require_once CODERSLY_ERP_PATH . 'includes/Plugin.php';

register_activation_hook( __FILE__, [ 'Codersly_ERP\\Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'Codersly_ERP\\Plugin', 'deactivate' ] );

add_action(
    'plugins_loaded',
    static function () {
        Codersly_ERP\Plugin::instance()->init();
    }
);
