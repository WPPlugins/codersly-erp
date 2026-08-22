<?php
/**
 * Upgrade placeholder metadata only.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Placeholders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Feature map.
 */
final class Feature_Map {
    /**
     * Get feature list.
     *
     * @return array<string,array<string,string>>
     */
    public static function get_features() {
        return [
            'payroll'              => [ 'title' => __( 'Payroll', 'codersly-erp' ), 'description' => __( 'Salary structures, pay runs, payslips, loans, deductions, overtime, and payroll reports.', 'codersly-erp' ) ],
            'attendance'           => [ 'title' => __( 'Attendance', 'codersly-erp' ), 'description' => __( 'Clock in/out, shifts, roster, attendance import, correction requests, and reports.', 'codersly-erp' ) ],
            'assets'               => [ 'title' => __( 'Assets', 'codersly-erp' ), 'description' => __( 'Asset list, categories, requests, allotments, handover, maintenance, and reports.', 'codersly-erp' ) ],
            'recruitment'          => [ 'title' => __( 'Recruitment', 'codersly-erp' ), 'description' => __( 'Job openings, candidates, question sets, interviews, offer letters, and hiring pipeline.', 'codersly-erp' ) ],
            'documents'            => [ 'title' => __( 'Documents', 'codersly-erp' ), 'description' => __( 'Employee documents, company documents, requests, expiry reminders, and version history.', 'codersly-erp' ) ],
            'training'             => [ 'title' => __( 'Training', 'codersly-erp' ), 'description' => __( 'Programs, sessions, participants, certificates, feedback, and reports.', 'codersly-erp' ) ],
            'performance'          => [ 'title' => __( 'Performance', 'codersly-erp' ), 'description' => __( 'Goals, OKRs, reviews, feedback, ratings, promotions, increments, and performance reports.', 'codersly-erp' ) ],
            'approvals'            => [ 'title' => __( 'Approvals', 'codersly-erp' ), 'description' => __( 'Approval dashboard, workflow builder, multi-step approvals, and approval reports.', 'codersly-erp' ) ],
            'org-chart'            => [ 'title' => __( 'Org Chart', 'codersly-erp' ), 'description' => __( 'Organization chart, department tree, and reporting manager hierarchy.', 'codersly-erp' ) ],
            'cv-import'            => [ 'title' => __( 'CV Import', 'codersly-erp' ), 'description' => __( 'Read supported CV files, map employee fields, preview extracted data, and create employee records with Codersly ERP Pro.', 'codersly-erp' ) ],
            'custom-fields'        => [ 'title' => __( 'Custom Fields', 'codersly-erp' ), 'description' => __( 'Create unlimited employee profile fields, field groups, required/optional rules, and custom HR data sections with Codersly ERP Pro.', 'codersly-erp' ) ],
            'frontend-portal'      => [ 'title' => __( 'Employee Requests', 'codersly-erp' ), 'description' => __( 'Employee payslip and salary certificate requests from the frontend dashboard.', 'codersly-erp' ) ],
            'crm-deals'            => [ 'title' => __( 'CRM Deals / Pipeline', 'codersly-erp' ), 'description' => __( 'Deals, pipeline board, stages, activities, win/loss reasons, and reports.', 'codersly-erp' ) ],
            'crm-automation'       => [ 'title' => __( 'CRM Automation', 'codersly-erp' ), 'description' => __( 'Automation rules, lead assignment, follow-up reminders, email templates, and automation logs.', 'codersly-erp' ) ],
            'advanced-contacts'    => [ 'title' => __( 'Advanced CRM Contacts', 'codersly-erp' ), 'description' => __( 'Custom CRM fields, contact timeline, email history, segmentation, lead scoring, and deal associations.', 'codersly-erp' ) ],
            'crm-reports'          => [ 'title' => __( 'Advanced CRM Reports', 'codersly-erp' ), 'description' => __( 'Deal, pipeline, conversion, email, automation, and advanced CRM analytics reports.', 'codersly-erp' ) ],
            'reimbursements'       => [ 'title' => __( 'Reimbursements', 'codersly-erp' ), 'description' => __( 'Employee reimbursement requests, approvals, payments, categories, and reports.', 'codersly-erp' ) ],
            'inventory'            => [ 'title' => __( 'Inventory', 'codersly-erp' ), 'description' => __( 'Stock items, stock in/out, adjustments, low stock alerts, valuation, and reports.', 'codersly-erp' ) ],
            'purchase-orders'      => [ 'title' => __( 'Purchase Orders', 'codersly-erp' ), 'description' => __( 'Purchase orders, receipts, vendor bills, settings, and purchase reports.', 'codersly-erp' ) ],
            'invoices'             => [ 'title' => __( 'Sales / Invoices', 'codersly-erp' ), 'description' => __( 'Invoices, estimates, payments received, due list, PDF invoices, and email invoices.', 'codersly-erp' ) ],
            'bills'                => [ 'title' => __( 'Purchases / Bills', 'codersly-erp' ), 'description' => __( 'Vendor bills, vendor payments, due tracking, purchase accounting, and payables workflow.', 'codersly-erp' ) ],
            'banking'              => [ 'title' => __( 'Banking / Cash Ledger', 'codersly-erp' ), 'description' => __( 'Cash accounts, bank accounts, transfers, reconciliation, and ledgers.', 'codersly-erp' ) ],
            'accounting-books'     => [ 'title' => __( 'Books & Financial Statements', 'codersly-erp' ), 'description' => __( 'Chart of accounts, journal entries, general ledger, trial balance, profit and loss, balance sheet, and cash flow statements.', 'codersly-erp' ) ],
            'tax-vat'              => [ 'title' => __( 'Tax / VAT', 'codersly-erp' ), 'description' => __( 'Tax and VAT rates, transaction mapping, tax summary, and reports.', 'codersly-erp' ) ],
            'advanced-reports'     => [ 'title' => __( 'Advanced Accounting Reports', 'codersly-erp' ), 'description' => __( 'Cash flow, inventory, reimbursement, purchase order, approval, and department-wise accounting reports.', 'codersly-erp' ) ],
            'notifications'        => [ 'title' => __( 'Notification Automation', 'codersly-erp' ), 'description' => __( 'Email templates, notification rules, reminders, and automation logs.', 'codersly-erp' ) ],
            'audit-logs'           => [ 'title' => __( 'Audit Logs', 'codersly-erp' ), 'description' => __( 'Detailed user, employee, payroll, attendance, export, and system audit logs.', 'codersly-erp' ) ],
            'advanced-permissions' => [ 'title' => __( 'Advanced Role/Permission Matrix', 'codersly-erp' ), 'description' => __( 'Advanced role-based access control for HR, CRM, Accounting, and employee portal users.', 'codersly-erp' ) ],
            'white-label'          => [ 'title' => __( 'White Label', 'codersly-erp' ), 'description' => __( 'Customize branding for company and portal screens.', 'codersly-erp' ) ],
            'advanced-export'      => [ 'title' => __( 'Advanced Export / PDF Export', 'codersly-erp' ), 'description' => __( 'Filtered export, scheduled export, PDF export, salary sheet export, and export logs.', 'codersly-erp' ) ],
            'woocommerce-integration' => [ 'title' => __( 'WooCommerce Integration', 'codersly-erp' ), 'description' => __( 'Sync WooCommerce orders, customers, products, stock, sales reports, and ERP accounting records with Codersly ERP Pro.', 'codersly-erp' ) ],
            'integrations'         => [ 'title' => __( 'Integrations', 'codersly-erp' ), 'description' => __( 'Signed outbound webhooks and external-service integration settings.', 'codersly-erp' ) ],
        ];
    }

    /**
     * Get one feature.
     *
     * @param string $feature Feature key.
     * @return array<string,string>
     */
    public static function get_feature( $feature ) {
        $feature  = sanitize_key( $feature );
        $features = self::get_features();

        return isset( $features[ $feature ] ) ? $features[ $feature ] : [
            'title'       => __( 'Codersly ERP Pro Feature', 'codersly-erp' ),
            'description' => __( 'This feature is available in Codersly ERP Pro.', 'codersly-erp' ),
        ];
    }
}
