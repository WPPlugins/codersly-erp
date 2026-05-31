<?php
/**
 * Main plugin class.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Codersly_ERP\Admin\AdminMenu;
use Codersly_ERP\Admin\Assets;
use Codersly_ERP\Admin\Form_Handler;

/**
 * Plugin bootstrap.
 */
final class Plugin {
    /**
     * Singleton instance.
     *
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Initialize plugin.
     *
     * @return void
     */
    public function init() {
        Assets::instance()->init();
        AdminMenu::instance()->init();
        Form_Handler::instance()->init();

        /**
         * Fires when Codersly ERP Free is loaded.
         * Pro add-on can hook into this action.
         */
        do_action( 'codersly_erp_loaded' );
    }

    /**
     * Plugin activation.
     *
     * @return void
     */
    public static function activate() {
        update_option( 'codersly_erp_version', CODERSLY_ERP_VERSION, false );
    }

    /**
     * Plugin deactivation.
     *
     * @return void
     */
    public static function deactivate() {
        // Keep user data. No license data exists in the Free plugin.
    }
}
