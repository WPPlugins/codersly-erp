<?php
/**
 * Codersly ERP uninstall routine.
 *
 * Data preservation policy: the Free plugin never deletes saved HRM, CRM,
 * Accounting, Company, Settings, or Activity Log options on uninstall. Site
 * owners can remove data manually later if they explicitly choose to.
 *
 * @package Codersly_ERP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Intentionally keep all codersly_erp_* options and records.
