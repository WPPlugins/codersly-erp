<?php
/**
 * ERP roles and capabilities.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Installs and upgrades ERP capabilities without removing existing site roles.
 */
final class Roles {
    /**
     * Capability list granted to WordPress administrators.
     *
     * @return array<int,string>
     */
    public static function all_capabilities() {
        return [
            'codersly_erp_access',
            'codersly_erp_manage_hrm',
            'codersly_erp_manage_payroll',
            'codersly_erp_manage_crm',
            'codersly_erp_manage_accounting',
            'codersly_erp_manage_inventory',
            'codersly_erp_manage_assets',
            'codersly_erp_manage_recruitment',
            'codersly_erp_approve_requests',
            'codersly_erp_view_reports',
            'codersly_erp_export_data',
            'codersly_erp_manage_integrations',
            'codersly_erp_manage_settings',
        ];
    }

    /**
     * Install/update bundled ERP roles and administrator capabilities.
     *
     * @return void
     */
    public static function install() {
        $administrator = get_role( 'administrator' );
        if ( $administrator ) {
            foreach ( self::all_capabilities() as $capability ) {
                $administrator->add_cap( $capability );
            }
        }

        self::upsert_role(
            'codersly_erp_hr_manager',
            __( 'ERP HR Manager', 'codersly-erp' ),
            [
                'read'                          => true,
                'codersly_erp_access'           => true,
                'codersly_erp_manage_hrm'       => true,
                'codersly_erp_manage_payroll'   => true,
                'codersly_erp_manage_assets'    => true,
                'codersly_erp_manage_recruitment' => true,
                'codersly_erp_approve_requests'=> true,
                'codersly_erp_view_reports'     => true,
                'codersly_erp_export_data'      => true,
            ]
        );

        self::upsert_role(
            'codersly_erp_accountant',
            __( 'ERP Accountant', 'codersly-erp' ),
            [
                'read'                              => true,
                'codersly_erp_access'               => true,
                'codersly_erp_manage_accounting'    => true,
                'codersly_erp_manage_inventory'     => true,
                'codersly_erp_view_reports'         => true,
                'codersly_erp_export_data'          => true,
                'codersly_erp_manage_integrations'  => true,
            ]
        );

        self::upsert_role(
            'codersly_erp_crm_manager',
            __( 'ERP CRM Manager', 'codersly-erp' ),
            [
                'read'                         => true,
                'codersly_erp_access'          => true,
                'codersly_erp_manage_crm'      => true,
                'codersly_erp_view_reports'    => true,
                'codersly_erp_export_data'     => true,
            ]
        );
    }

    /**
     * Add a role or update its Codersly ERP capabilities.
     *
     * @param string              $slug Role slug.
     * @param string              $name Role display name.
     * @param array<string,bool>  $caps Capabilities.
     * @return void
     */
    private static function upsert_role( $slug, $name, array $caps ) {
        $role = get_role( $slug );
        if ( ! $role ) {
            add_role( $slug, $name, $caps );
            return;
        }

        foreach ( self::all_capabilities() as $capability ) {
            if ( ! empty( $caps[ $capability ] ) ) {
                $role->add_cap( $capability );
            } else {
                $role->remove_cap( $capability );
            }
        }
        if ( ! empty( $caps['read'] ) ) {
            $role->add_cap( 'read' );
        }
    }
}
