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
        return (string) apply_filters( 'codersly_erp/admin/capability', 'manage_options' );
    }
}
