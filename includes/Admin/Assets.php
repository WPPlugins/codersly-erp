<?php
/**
 * Admin assets.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Assets class.
 */
final class Assets {
    /**
     * Instance.
     *
     * @var Assets|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Assets
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Init hooks.
     *
     * @return void
     */
    public function init() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    /**
     * Enqueue admin assets only on plugin pages.
     *
     * @return void
     */
    public function enqueue() {
        $page = function_exists( 'codersly_erp_current_page' ) ? codersly_erp_current_page() : '';

        $pages = [
            'codersly-erp',
            'codersly-erp-hrm',
            'codersly-erp-leave-attendance',
            'codersly-erp-payroll',
            'codersly-erp-inventory',
            'codersly-erp-assets',
            'codersly-erp-recruitment',
            'codersly-erp-performance-training',
            'codersly-erp-crm',
            'codersly-erp-accounting',
            'codersly-erp-woocommerce',
            'codersly-erp-reports',
            'codersly-erp-upgrade-pro',
            'codersly-erp-company',
            'codersly-erp-tools',
            'codersly-erp-settings',
            'codersly-erp-frontend-portal',
        ];

        if ( ! in_array( $page, $pages, true ) ) {
            return;
        }

        $style_path    = CODERSLY_ERP_PATH . 'assets/css/admin.css';
        $style_version = file_exists( $style_path ) ? (string) filemtime( $style_path ) : CODERSLY_ERP_VERSION;

        wp_enqueue_style(
            'codersly-erp-admin',
            CODERSLY_ERP_URL . 'assets/css/admin.css',
            [],
            $style_version
        );

        wp_add_inline_style( 'codersly-erp-admin', self::critical_css() );

        $script_path    = CODERSLY_ERP_PATH . 'assets/js/admin.js';
        $script_version = file_exists( $script_path ) ? (string) filemtime( $script_path ) : CODERSLY_ERP_VERSION;

        wp_enqueue_script(
            'codersly-erp-admin',
            CODERSLY_ERP_URL . 'assets/js/admin.js',
            [ 'jquery' ],
            $script_version,
            true
        );

        wp_localize_script(
            'codersly-erp-admin',
            'coderslyERPAdmin',
            [
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'codersly_erp_admin_nonce' ),
                'page'    => $page,
            ]
        );
    }

    /**
     * Critical admin CSS to prevent stale-cache UI issues on forms and Pro placeholders.
     *
     * @return string
     */
    private static function critical_css() {
        return '.hrmh-wrap .hrmh-form-grid{display:flex!important;flex-direction:column!important;gap:18px!important;max-width:760px!important}.hrmh-wrap .hrmh-field{display:flex!important;flex-direction:column!important;gap:7px!important;width:100%!important;max-width:760px!important}.hrmh-wrap .hrmh-field label{display:block!important;font-weight:600!important;margin:0!important;color:#1d2327!important}.hrmh-wrap .hrmh-field input,.hrmh-wrap .hrmh-field select,.hrmh-wrap .hrmh-field textarea{display:block!important;width:100%!important;max-width:760px!important;min-height:40px!important;border-radius:8px!important;box-sizing:border-box!important}.hrmh-wrap .hrmh-tabs{display:flex!important;flex-wrap:wrap!important;gap:8px!important;row-gap:8px!important}.hrmh-wrap .hrmh-tabs .nav-tab{min-height:32px!important;padding:6px 12px!important;gap:8px!important;white-space:nowrap!important;box-sizing:border-box!important;align-items:center!important}.hrmh-wrap .hrmh-sub-tabs{display:flex!important;flex-wrap:wrap!important;gap:12px!important}.hrmh-wrap .hrmh-is-pro-tab{border-color:#fdba74!important;background:#fff7ed!important;color:#9a3412!important;position:relative!important;min-width:max-content!important;padding-right:38px!important;line-height:1.2!important;overflow:visible!important}.hrmh-wrap .hrmh-is-pro-tab:hover,.hrmh-wrap .hrmh-is-pro-tab:focus{border-color:#f97316!important;background:#ffedd5!important;color:#7c2d12!important}.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:after{content:attr(data-pro-label);display:inline-flex!important;align-items:center!important;justify-content:center!important;position:absolute!important;top:50%!important;right:8px!important;transform:translateY(-50%)!important;height:16px!important;min-height:16px!important;margin:0!important;padding:0 6px!important;border-radius:999px!important;background:#f97316!important;color:#fff!important;border:1px solid #ea580c!important;font-size:10px!important;font-weight:700!important;line-height:16px!important;white-space:nowrap!important;box-sizing:border-box!important;opacity:0!important;visibility:hidden!important;pointer-events:none!important}.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:hover:after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus:after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus-visible:after{opacity:1!important;visibility:visible!important}.hrmh-wrap .hrmh-pro-placeholder,.hrmh-wrap .hrmh-placeholder-card{border-color:#fdba74!important;background:#fff7ed!important}.hrmh-wrap .hrmh-pro-placeholder__badge,.hrmh-wrap .hrmh-placeholder-card:hover:after,.hrmh-wrap .hrmh-placeholder-card:focus-within:after{background:#f97316!important;color:#fff!important;border:1px solid #ea580c!important}.hrmh-wrap .hrmh-placeholder-card[data-pro-label]:hover:after,.hrmh-wrap .hrmh-placeholder-card[data-pro-label]:focus-within:after{content:attr(data-pro-label);display:inline-flex;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:700}/* Final Pro badge placement: reserve badge space beside the label so it never overlaps text and never changes tab height. */.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label],.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label],.hrmh-wrap .hrmh-is-pro-tab[data-pro-label] {display: inline-flex !important;align-items: center !important;justify-content: center !important;gap: 6px !important;min-height: 30px !important;height: 30px !important;padding: 5px 12px !important;line-height: 1.15 !important;overflow: visible !important;white-space: nowrap !important;box-sizing: border-box !important;}.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label] {min-height: 28px !important;height: 28px !important;padding: 4px 10px !important;}.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]::after {content: attr(data-pro-label) !important;position: static !important;inset: auto !important;transform: none !important;display: inline-flex !important;align-items: center !important;justify-content: center !important;flex: 0 0 auto !important;width: auto !important;min-width: 24px !important;height: 15px !important;min-height: 15px !important;margin: 0 !important;padding: 0 6px !important;border: 1px solid #ea580c !important;border-radius: 999px !important;background: #f97316 !important;color: #fff !important;font-size: 10px !important;font-weight: 700 !important;line-height: 15px !important;letter-spacing: 0 !important;white-space: nowrap !important;opacity: 0 !important;visibility: hidden !important;pointer-events: none !important;box-sizing: border-box !important;}.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:hover::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus-visible::after {opacity: 1 !important;visibility: visible !important;}.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label],.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label],.hrmh-wrap .hrmh-is-pro-tab[data-pro-label] {position: relative !important;display: inline-flex !important;align-items: center !important;justify-content: flex-start !important;flex: 0 0 auto !important;min-width: max-content !important;min-height: 28px !important;height: 28px !important;padding: 4px 10px !important;line-height: 1 !important;white-space: nowrap !important;overflow: visible !important;box-sizing: border-box !important;transition: padding-right .16s ease, background-color .16s ease, border-color .16s ease !important;}.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label] {min-height: 28px !important;height: 28px !important;padding: 4px 10px !important;}.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:hover,.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:focus,.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:focus-visible,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:hover,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:focus,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:focus-visible,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:hover,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus-visible {padding-right: 39px !important;}.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]::after,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]::after {content: attr(data-pro-label) !important;position: absolute !important;top: 50% !important;right: 8px !important;transform: translateY(-50%) !important;display: inline-flex !important;align-items: center !important;justify-content: center !important;min-width: 22px !important;width: auto !important;height: 14px !important;min-height: 14px !important;margin: 0 !important;padding: 0 5px !important;border: 1px solid #ea580c !important;border-radius: 999px !important;background: #f97316 !important;color: #fff !important;font-size: 9px !important;font-weight: 700 !important;line-height: 14px !important;white-space: nowrap !important;opacity: 0 !important;visibility: hidden !important;pointer-events: none !important;box-sizing: border-box !important;}.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:hover::after,.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:focus::after,.hrmh-wrap .hrmh-tabs .nav-tab.hrmh-is-pro-tab[data-pro-label]:focus-visible::after,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:hover::after,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:focus::after,.hrmh-wrap .hrmh-sub-tab.hrmh-is-pro-tab[data-pro-label]:focus-visible::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:hover::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus::after,.hrmh-wrap .hrmh-is-pro-tab[data-pro-label]:focus-visible::after {opacity: 1 !important;visibility: visible !important;}.hrmh-wrap .hrmh-card-grid,.hrmh-wrap .hrmh-placeholder-grid,.hrmh-wrap .hrmh-report-card-grid,.hrmh-wrap .hrmh-upgrade-card-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:16px!important;align-items:stretch!important}.hrmh-wrap .hrmh-section-hero,.hrmh-wrap .hrmh-upgrade-hero{display:flex!important;align-items:flex-start!important;gap:14px!important;margin:14px 0 18px!important;padding:18px 20px!important;border:1px solid #dcdcde!important;border-radius:16px!important;background:#fff!important;box-shadow:0 1px 4px rgba(0,0,0,.04)!important}.hrmh-wrap .hrmh-section-hero>.dashicons,.hrmh-wrap .hrmh-upgrade-hero>.dashicons{width:42px!important;height:42px!important;min-width:42px!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;border-radius:12px!important;background:#f0f6fc!important;color:#2271b1!important;font-size:23px!important;line-height:42px!important}.hrmh-wrap .hrmh-report-card,.hrmh-wrap .hrmh-upgrade-feature-card{position:relative!important;display:grid!important;grid-template-columns:42px minmax(0,1fr)!important;gap:13px!important;min-height:118px!important;padding:18px!important;border:1px solid #dcdcde!important;border-radius:14px!important;background:#fff!important;box-shadow:0 1px 4px rgba(0,0,0,.045)!important;box-sizing:border-box!important}.hrmh-wrap .hrmh-report-card.is-pro,.hrmh-wrap .hrmh-upgrade-feature-card.is-pro,.hrmh-wrap .hrmh-pro-placeholder,.hrmh-wrap .hrmh-placeholder-card,.hrmh-wrap .hrmh-feature-panel.is-pro{background:#fff!important;border-color:#f97316!important}.hrmh-wrap .hrmh-report-card-icon,.hrmh-wrap .hrmh-upgrade-feature-card-icon{width:42px!important;height:42px!important;min-width:42px!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;border-radius:12px!important;background:#f0f6fc!important;color:#2271b1!important;font-size:22px!important;line-height:42px!important}.hrmh-wrap .is-pro .hrmh-report-card-icon,.hrmh-wrap .is-pro .hrmh-upgrade-feature-card-icon{background:#fff7ed!important;color:#ea580c!important}.hrmh-wrap .hrmh-report-card h3,.hrmh-wrap .hrmh-upgrade-feature-card h3{margin:0 0 6px!important;font-size:15px!important;line-height:1.25!important;color:#1d2327!important}.hrmh-wrap .hrmh-report-card p,.hrmh-wrap .hrmh-upgrade-feature-card p{margin:0!important;color:#50575e!important;line-height:1.45!important}.hrmh-wrap .hrmh-report-card-badge,.hrmh-wrap .hrmh-upgrade-feature-card-badge{position:absolute!important;top:12px!important;right:12px!important;padding:2px 8px!important;border:1px solid #ea580c!important;border-radius:999px!important;background:#fff!important;color:#ea580c!important;font-size:11px!important;font-weight:800!important;line-height:1.1!important}.hrmh-wrap .hrmh-report-card .button,.hrmh-wrap .hrmh-upgrade-feature-card .button{margin-top:12px!important}@media(max-width:1100px){.hrmh-wrap .hrmh-card-grid,.hrmh-wrap .hrmh-placeholder-grid,.hrmh-wrap .hrmh-report-card-grid,.hrmh-wrap .hrmh-upgrade-card-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}@media(max-width:680px){.hrmh-wrap .hrmh-card-grid,.hrmh-wrap .hrmh-placeholder-grid,.hrmh-wrap .hrmh-report-card-grid,.hrmh-wrap .hrmh-upgrade-card-grid{grid-template-columns:1fr!important}.hrmh-wrap .hrmh-section-hero,.hrmh-wrap .hrmh-upgrade-hero{flex-direction:column!important}}.hrmh-wrap .hrmh-card.is-unlocked{border-color:#dcdcde!important;background:#fff!important}.hrmh-wrap .hrmh-card.is-unlocked .hrmh-card-icon{background:#edf7ed!important;color:#008a20!important}.hrmh-wrap .hrmh-card-badge.is-unlocked{border-color:#00a32a!important;color:#008a20!important;background:#fff!important}';
    }
}
