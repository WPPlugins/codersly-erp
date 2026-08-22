<?php
/**
 * Global helper functions.
 *
 * @package Codersly_ERP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'codersly_erp_has_active_pro' ) ) {
    /**
     * Determine whether Codersly ERP Pro is active and licensed.
     *
     * @return bool
     */
    function codersly_erp_has_active_pro() {
        return (bool) apply_filters( 'codersly_erp/pro/is_active', false );
    }
}

if ( ! function_exists( 'codersly_erp_current_page' ) ) {
    /**
     * Get current admin page slug safely.
     *
     * @return string
     */
    function codersly_erp_current_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current admin page.
        return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
    }
}

if ( ! function_exists( 'codersly_erp_current_section' ) ) {
    /**
     * Get current admin section safely.
     *
     * @param string $default Default section.
     * @return string
     */
    function codersly_erp_current_section( $default = 'overview' ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current admin section.
        return isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : sanitize_key( $default );
    }
}

if ( ! function_exists( 'codersly_erp_current_sub_section' ) ) {
    /**
     * Get current admin sub-section safely.
     *
     * @param string $default Default sub-section.
     * @return string
     */
    function codersly_erp_current_sub_section( $default = '' ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current admin sub-section.
        return isset( $_GET['sub-section'] ) ? sanitize_key( wp_unslash( $_GET['sub-section'] ) ) : sanitize_key( $default );
    }
}

if ( ! function_exists( 'codersly_erp_admin_url' ) ) {
    /**
     * Build an admin URL for Codersly ERP pages.
     *
     * @param string $page Page slug.
     * @param array  $args Query args.
     * @return string
     */
    function codersly_erp_admin_url( $page, array $args = [] ) {
        $args = array_merge( [ 'page' => sanitize_key( $page ) ], $args );
        return add_query_arg( array_map( 'sanitize_text_field', $args ), admin_url( 'admin.php' ) );
    }
}

if ( ! function_exists( 'codersly_erp_capability' ) ) {
    /**
     * Default admin capability, filterable for future roles.
     *
     * @return string
     */
    function codersly_erp_capability() {
        return (string) apply_filters( 'codersly_erp/admin/capability', 'codersly_erp_access' );
    }
}

if ( ! function_exists( 'codersly_erp_user_can' ) ) {
    /**
     * Check an ERP capability while preserving administrator access.
     *
     * @param string $capability ERP capability.
     * @return bool
     */
    function codersly_erp_user_can( $capability ) {
        $capability = sanitize_key( $capability );
        return current_user_can( $capability ) || current_user_can( 'manage_options' );
    }
}

if ( ! function_exists( 'codersly_erp_page_capability' ) ) {
    /**
     * Map ERP admin pages to their minimum capability.
     *
     * @param string $page Page slug.
     * @return string
     */
    function codersly_erp_page_capability( $page ) {
        $map = [
            'codersly-erp'                      => 'codersly_erp_access',
            'codersly-erp-hrm'                  => 'codersly_erp_manage_hrm',
            'codersly-erp-leave-attendance'     => 'codersly_erp_manage_hrm',
            'codersly-erp-payroll'              => 'codersly_erp_manage_payroll',
            'codersly-erp-crm'                  => 'codersly_erp_manage_crm',
            'codersly-erp-accounting'           => 'codersly_erp_manage_accounting',
            'codersly-erp-inventory'            => 'codersly_erp_manage_inventory',
            'codersly-erp-assets'               => 'codersly_erp_manage_assets',
            'codersly-erp-recruitment'          => 'codersly_erp_manage_recruitment',
            'codersly-erp-performance-training' => 'codersly_erp_manage_hrm',
            'codersly-erp-frontend-portal'      => 'codersly_erp_approve_requests',
            'codersly-erp-woocommerce'          => 'codersly_erp_manage_integrations',
            'codersly-erp-reports'              => 'codersly_erp_view_reports',
            'codersly-erp-company'              => 'codersly_erp_manage_settings',
            'codersly-erp-tools'                => 'codersly_erp_manage_settings',
            'codersly-erp-settings'             => 'codersly_erp_manage_settings',
            'codersly-erp-upgrade-pro'          => 'codersly_erp_access',
        ];
        $page = sanitize_key( $page );
        return $map[ $page ] ?? 'codersly_erp_access';
    }
}

if ( ! function_exists( 'codersly_erp_collection_capability' ) ) {
    /**
     * Map Free data collections to the capability required to modify them.
     *
     * @param string $collection Collection key.
     * @return string
     */
    function codersly_erp_collection_capability( $collection ) {
        $collection = sanitize_key( $collection );
        if ( in_array( $collection, [ 'employees', 'departments', 'designations', 'announcements', 'leave_requests', 'leave_policies', 'leave_entitlements', 'holidays' ], true ) ) {
            return 'codersly_erp_manage_hrm';
        }
        if ( 'employee_requests' === $collection ) {
            return 'codersly_erp_approve_requests';
        }
        if ( in_array( $collection, [ 'contacts', 'crm_companies', 'contact_groups', 'crm_notes', 'crm_followups', 'tasks' ], true ) ) {
            return 'codersly_erp_manage_crm';
        }
        if ( in_array( $collection, [ 'customers', 'vendors', 'transactions' ], true ) ) {
            return 'codersly_erp_manage_accounting';
        }
        if ( 'products' === $collection ) {
            return 'codersly_erp_manage_inventory';
        }
        return 'codersly_erp_manage_settings';
    }
}

if ( ! function_exists( 'codersly_erp_module_capability' ) ) {
    /**
     * Map Pro modules to granular Free-plugin capabilities.
     *
     * @param string $module Module slug.
     * @return string
     */
    function codersly_erp_module_capability( $module ) {
        $map = [
            'payroll'         => 'codersly_erp_manage_payroll',
            'attendance'      => 'codersly_erp_manage_hrm',
            'assets'          => 'codersly_erp_manage_assets',
            'recruitment'     => 'codersly_erp_manage_recruitment',
            'documents'       => 'codersly_erp_manage_hrm',
            'training'        => 'codersly_erp_manage_hrm',
            'performance'     => 'codersly_erp_manage_hrm',
            'approvals'       => 'codersly_erp_approve_requests',
            'frontend-portal' => 'codersly_erp_approve_requests',
            'crm-pro'         => 'codersly_erp_manage_crm',
            'accounting-pro'  => 'codersly_erp_manage_accounting',
            'woocommerce'     => 'codersly_erp_manage_integrations',
            'custom-fields'   => 'codersly_erp_manage_hrm',
            'reports-pro'     => 'codersly_erp_view_reports',
            'settings-pro'    => 'codersly_erp_manage_settings',
        ];
        $module = sanitize_key( $module );
        return $map[ $module ] ?? 'codersly_erp_access';
    }
}
