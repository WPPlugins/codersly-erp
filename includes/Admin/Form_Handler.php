<?php
/**
 * Admin form handlers.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Codersly_ERP\DataStore;

/**
 * Form handler class.
 */
final class Form_Handler {
    /**
     * Instance.
     *
     * @var Form_Handler|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Form_Handler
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
        add_action( 'admin_post_codersly_erp_save_record', [ $this, 'save_record' ] );
        add_action( 'admin_post_codersly_erp_delete_record', [ $this, 'delete_record' ] );
        add_action( 'admin_post_codersly_erp_delete_all_records', [ $this, 'delete_all_records' ] );
        add_action( 'admin_post_codersly_erp_update_record_status', [ $this, 'update_record_status' ] );
        add_action( 'admin_post_codersly_erp_load_demo_data', [ $this, 'load_demo_data' ] );
        add_action( 'admin_post_codersly_erp_save_settings', [ $this, 'save_settings' ] );
        add_action( 'admin_post_codersly_erp_export_csv', [ $this, 'export_csv' ] );
        add_action( 'admin_post_codersly_erp_import_csv', [ $this, 'import_csv' ] );
        add_action( 'wp_ajax_codersly_erp_save_followup', [ $this, 'save_followup_ajax' ] );
    }

    /**
     * Permission check.
     *
     * @return void
     */
    private function guard() {
        if ( ! codersly_erp_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        check_admin_referer( 'codersly_erp_admin_action' );
    }

    /**
     * Redirect safely.
     *
     * @param string $fallback Fallback URL.
     * @param string $status Status.
     * @return void
     */
    private function redirect( $fallback, $status = 'saved' ) {
        $redirect = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : ( isset( $_POST['_wp_http_referer'] ) ? wp_unslash( $_POST['_wp_http_referer'] ) : $fallback ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by caller; URL is validated below.
        $redirect = add_query_arg( 'codersly_erp_status', sanitize_key( $status ), wp_validate_redirect( $redirect, $fallback ) );
        wp_safe_redirect( $redirect );
        exit;
    }

    /**
     * Sanitize record fields.
     *
     * @param array $raw Raw fields.
     * @return array<string,mixed>
     */
    private function sanitize_fields( array $raw ) {
        $fields = [];
        foreach ( $raw as $key => $value ) {
            $key = sanitize_key( $key );
            if ( is_array( $value ) ) {
                $fields[ $key ] = array_map( 'sanitize_text_field', $value );
                continue;
            }
            if ( false !== strpos( $key, 'email' ) ) {
                $fields[ $key ] = sanitize_email( $value );
            } elseif ( false !== strpos( $key, 'amount' ) || false !== strpos( $key, 'price' ) || false !== strpos( $key, 'cost' ) ) {
                $fields[ $key ] = floatval( $value );
            } elseif ( false !== strpos( $key, 'description' ) || false !== strpos( $key, 'notes' ) || false !== strpos( $key, 'message' ) ) {
                $fields[ $key ] = sanitize_textarea_field( $value );
            } else {
                $fields[ $key ] = sanitize_text_field( $value );
            }
        }
        return $fields;
    }

    /**
     * Save a collection record.
     *
     * @return void
     */
    public function save_record() {
        $this->guard();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $collection = isset( $_POST['collection'] ) ? sanitize_key( wp_unslash( $_POST['collection'] ) ) : '';
        if ( ! DataStore::is_collection( $collection ) ) {
            wp_die( esc_html__( 'Invalid collection.', 'codersly-erp' ) );
        }
        if ( ! codersly_erp_user_can( codersly_erp_collection_capability( $collection ) ) ) {
            wp_die( esc_html__( 'You do not have permission to modify this module.', 'codersly-erp' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $posted_fields = isset( $_POST['fields'] ) ? map_deep( wp_unslash( $_POST['fields'] ), 'sanitize_textarea_field' ) : [];
        $fields        = is_array( $posted_fields ) ? $this->sanitize_fields( $posted_fields ) : [];
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $record_id = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : '';

        if ( 'employees' === $collection ) {
            $employee_id = isset( $fields['employee_id'] ) ? sanitize_text_field( $fields['employee_id'] ) : '';
            if ( '' === $employee_id ) {
                $employee_id = 'EMP-' . gmdate( 'Ymd-His' );
                $fields['employee_id'] = $employee_id;
            }
            foreach ( DataStore::get_records( 'employees', true ) as $employee_record ) {
                if ( ! empty( $employee_record['_deleted'] ) ) {
                    continue;
                }
                if ( (string) ( $employee_record['employee_id'] ?? '' ) === $employee_id && (string) ( $employee_record['id'] ?? '' ) !== (string) $record_id ) {
                    wp_die( esc_html__( 'This Employee ID is already used by another employee.', 'codersly-erp' ) );
                }
            }
        }

        if ( 'employees' === $collection ) {
            /**
             * Allow add-ons to validate employee fields before save.
             * Return a WP_Error to stop saving and show the validation message.
             */
            $validation = apply_filters( 'codersly_erp/employee/validate_fields', true, $fields, $record_id );
            if ( is_wp_error( $validation ) ) {
                wp_die( esc_html( $validation->get_error_message() ) );
            }
        }

        $is_update = '' !== $record_id;
        if ( $is_update ) {
            DataStore::update_record( $collection, $record_id, $fields );
            $saved_record_id = $record_id;
        } else {
            $saved_record_id = DataStore::add_record( $collection, $fields );
        }

        /**
         * Fires after a Codersly ERP record is saved.
         *
         * @param string              $collection      Collection key.
         * @param array<string,mixed> $fields          Sanitized saved fields.
         * @param string              $saved_record_id Saved record ID.
         * @param bool                $is_update       True when an existing record was updated.
         */
        do_action( 'codersly_erp/record/saved', $collection, $fields, $saved_record_id, $is_update );

        if ( 'employees' === $collection ) {
            /**
             * Fires after an employee record is saved.
             *
             * @param array<string,mixed> $fields          Sanitized employee fields.
             * @param string              $saved_record_id Saved employee record ID.
             * @param bool                $is_update       True when an existing employee was updated.
             */
            do_action( 'codersly_erp/employee/saved', $fields, $saved_record_id, $is_update );
        }

        $this->maybe_send_basic_notification( $collection, $fields, $is_update );

        if ( 'employees' === $collection ) {
            delete_transient( 'codersly_erp_cv_preview_' . get_current_user_id() );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $fallback = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : admin_url( 'admin.php?page=codersly-erp' );
        $this->redirect( $fallback, 'saved' );
    }

    /**
     * Save a CRM follow-up through AJAX from the Follow-up List page.
     *
     * @return void
     */
    public function save_followup_ajax() {
        if ( ! codersly_erp_user_can( 'codersly_erp_manage_crm' ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do this.', 'codersly-erp' ) ], 403 );
        }

        check_ajax_referer( 'codersly_erp_admin_nonce', 'nonce' );

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_ajax_referer() above.
        $posted_fields = isset( $_POST['fields'] ) ? map_deep( wp_unslash( $_POST['fields'] ), 'sanitize_textarea_field' ) : [];
        $fields        = is_array( $posted_fields ) ? $this->sanitize_fields( $posted_fields ) : [];

        $contact = isset( $fields['contact'] ) ? trim( (string) $fields['contact'] ) : '';
        $date    = isset( $fields['followup_date'] ) ? trim( (string) $fields['followup_date'] ) : '';

        if ( '' === $contact || '' === $date ) {
            wp_send_json_error( [ 'message' => __( 'Contact / Company and Follow-up Date are required.', 'codersly-erp' ) ], 400 );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_ajax_referer() above.
        $record_id = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : '';
        $updated   = '' !== $record_id;

        if ( $updated ) {
            DataStore::update_record( 'crm_followups', $record_id, $fields );
            $saved_followup_id = $record_id;
        } else {
            $saved_followup_id = DataStore::add_record( 'crm_followups', $fields );
        }
        do_action( 'codersly_erp/record/saved', 'crm_followups', $fields, $saved_followup_id, $updated );
        $this->maybe_send_basic_notification( 'crm_followups', $fields, $updated );

        wp_send_json_success(
            [
                'message'  => $updated ? __( 'Follow-up updated successfully.', 'codersly-erp' ) : __( 'Follow-up added successfully.', 'codersly-erp' ),
                'redirect' => codersly_erp_admin_url( 'codersly-erp-crm', [ 'section' => 'follow-ups', 'sub-section' => 'list', 'codersly_erp_status' => 'saved' ] ),
            ]
        );
    }

    /**
     * Delete record.
     *
     * @return void
     */
    public function delete_record() {
        if ( ! codersly_erp_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
        if ( ! codersly_erp_user_can( codersly_erp_collection_capability( $collection ) ) ) {
            wp_die( esc_html__( 'You do not have permission to modify this module.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $record_id = isset( $_GET['record_id'] ) ? sanitize_text_field( wp_unslash( $_GET['record_id'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value for verification.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'codersly_erp_delete_record_' . $collection . '_' . $record_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'codersly-erp' ) );
        }
        if ( DataStore::is_collection( $collection ) && '' !== $record_id ) {
            $deleted_record = [];
            foreach ( DataStore::get_records( $collection, true ) as $candidate_record ) {
                if ( (string) ( $candidate_record['id'] ?? '' ) === (string) $record_id ) { $deleted_record = $candidate_record; break; }
            }
            DataStore::delete_record( $collection, $record_id );
            do_action( 'codersly_erp/record/deleted', $collection, $record_id, is_array( $deleted_record ) ? $deleted_record : [] );
        }
        wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'deleted', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=codersly-erp' ) ) );
        exit;
    }



    /**
     * Delete all records from a collection.
     *
     * @return void
     */
    public function delete_all_records() {
        if ( ! codersly_erp_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
        if ( ! codersly_erp_user_can( codersly_erp_collection_capability( $collection ) ) ) {
            wp_die( esc_html__( 'You do not have permission to modify this module.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value for verification.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! DataStore::is_collection( $collection ) || ! wp_verify_nonce( $nonce, 'codersly_erp_delete_all_records_' . $collection ) ) {
            wp_die( esc_html__( 'Invalid delete all request.', 'codersly-erp' ) );
        }
        DataStore::clear_records( $collection );
        wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'deleted-all', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=codersly-erp' ) ) );
        exit;
    }

    /**
     * Update a record status from quick action links.
     *
     * @return void
     */
    public function update_record_status() {
        if ( ! codersly_erp_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
        $status_capability = in_array( $collection, [ 'leave_requests', 'employee_requests' ], true ) ? 'codersly_erp_approve_requests' : codersly_erp_collection_capability( $collection );
        if ( ! codersly_erp_user_can( $status_capability ) ) {
            wp_die( esc_html__( 'You do not have permission to change this status.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $record_id = isset( $_GET['record_id'] ) ? sanitize_text_field( wp_unslash( $_GET['record_id'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $status = isset( $_GET['record_status'] ) ? sanitize_key( wp_unslash( $_GET['record_status'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value for verification.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

        $allowed = [ 'approved', 'rejected', 'pending', 'open', 'closed', 'done' ];
        if ( ! DataStore::is_collection( $collection ) || '' === $record_id || ! in_array( $status, $allowed, true ) || ! wp_verify_nonce( $nonce, 'codersly_erp_update_status_' . $collection . '_' . $record_id . '_' . $status ) ) {
            wp_die( esc_html__( 'Invalid status update request.', 'codersly-erp' ) );
        }

        DataStore::update_record( $collection, $record_id, [ 'status' => $status ] );
        $updated_record = [];
        foreach ( DataStore::get_records( $collection, true ) as $candidate_record ) {
            if ( (string) ( $candidate_record['id'] ?? '' ) === (string) $record_id ) { $updated_record = $candidate_record; break; }
        }
        do_action( 'codersly_erp/record/status_changed', $collection, $record_id, $status, is_array( $updated_record ) ? $updated_record : [] );
        wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'status-updated', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=codersly-erp' ) ) );
        exit;
    }

    /**
     * Load a small safe demo data set so new users can understand the plugin quickly.
     *
     * @return void
     */
    public function load_demo_data() {
        if ( ! codersly_erp_user_can( 'codersly_erp_manage_settings' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'codersly_erp_load_demo_data' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'codersly-erp' ) );
        }

        if ( 0 === count( DataStore::get_records( 'departments' ) ) ) {
            DataStore::add_record( 'departments', [ 'name' => 'Administration', 'manager' => 'Demo Manager', 'description' => 'Sample department for onboarding.' ] );
            DataStore::add_record( 'departments', [ 'name' => 'Sales', 'manager' => 'Demo Sales Lead', 'description' => 'Sample sales department.' ] );
        }
        if ( 0 === count( DataStore::get_records( 'designations' ) ) ) {
            DataStore::add_record( 'designations', [ 'name' => 'HR Officer', 'department' => 'Administration', 'description' => 'Sample designation.' ] );
            DataStore::add_record( 'designations', [ 'name' => 'Sales Executive', 'department' => 'Sales', 'description' => 'Sample designation.' ] );
        }
        if ( 0 === count( DataStore::get_records( 'employees' ) ) ) {
            DataStore::add_record( 'employees', [ 'employee_id' => 'EMP-001', 'name' => 'Demo Employee', 'email' => get_option( 'admin_email' ), 'phone' => '01000000000', 'department' => 'Administration', 'designation' => 'HR Officer', 'joining_date' => gmdate( 'Y-m-d' ), 'status' => 'active' ] );
        }
        if ( 0 === count( DataStore::get_records( 'leave_requests' ) ) ) {
            DataStore::add_record( 'leave_requests', [ 'employee' => 'Demo Employee', 'leave_type' => 'Annual Leave', 'from_date' => gmdate( 'Y-m-d' ), 'to_date' => gmdate( 'Y-m-d', strtotime( '+1 day' ) ), 'status' => 'pending', 'reason' => 'Sample leave request for approval testing.' ] );
        }
        if ( 0 === count( DataStore::get_records( 'contacts' ) ) ) {
            DataStore::add_record( 'contacts', [ 'name' => 'Demo Customer', 'email' => 'customer@example.com', 'phone' => '01000000001', 'company' => 'Demo Company', 'group' => 'Lead', 'notes' => 'Sample CRM contact.' ] );
        }
        if ( 0 === count( DataStore::get_records( 'crm_followups' ) ) ) {
            DataStore::add_record( 'crm_followups', [ 'contact' => 'Demo Customer', 'followup_date' => gmdate( 'Y-m-d', strtotime( '+3 days' ) ), 'type' => 'call', 'priority' => 'medium', 'status' => 'open', 'notes' => 'Sample follow-up reminder.' ] );
        }
        if ( 0 === count( DataStore::get_records( 'customers' ) ) ) {
            DataStore::add_record( 'customers', [ 'name' => 'Demo Customer', 'email' => 'customer@example.com', 'phone' => '01000000001', 'address' => 'Sample address' ] );
        }
        if ( 0 === count( DataStore::get_records( 'vendors' ) ) ) {
            DataStore::add_record( 'vendors', [ 'name' => 'Demo Vendor', 'email' => 'vendor@example.com', 'phone' => '01000000002', 'address' => 'Sample vendor address' ] );
        }
        if ( 0 === count( DataStore::get_records( 'transactions' ) ) ) {
            DataStore::add_record( 'transactions', [ 'type' => 'sale', 'title' => 'Demo Sale', 'amount' => 15000, 'date' => gmdate( 'Y-m-d' ), 'status' => 'completed' ] );
            DataStore::add_record( 'transactions', [ 'type' => 'expense', 'title' => 'Demo Office Expense', 'amount' => 5000, 'date' => gmdate( 'Y-m-d' ), 'status' => 'completed' ] );
        }
        if ( 0 === count( DataStore::get_records( 'products' ) ) ) {
            DataStore::add_record( 'products', [ 'name' => 'Demo Service', 'category' => 'Service', 'price' => 5000, 'cost' => 2000, 'status' => 'active' ] );
        }

        wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'demo-data', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=codersly-erp-tools&section=demo-data' ) ) );
        exit;
    }

    /**
     * Send very small optional admin notifications for important Free actions.
     *
     * @param string $collection Collection key.
     * @param array  $fields Sanitized fields.
     * @param bool   $is_update Whether this is an update.
     * @return void
     */
    private function maybe_send_basic_notification( $collection, array $fields, $is_update ) {
        $settings = DataStore::get_settings( 'general_settings', [] );
        if ( empty( $settings['enable_email_notifications'] ) || 'yes' !== $settings['enable_email_notifications'] ) {
            return;
        }
        if ( ! in_array( $collection, [ 'leave_requests', 'tasks', 'crm_followups' ], true ) ) {
            return;
        }

        $to = ! empty( $settings['email_from'] ) ? sanitize_email( $settings['email_from'] ) : get_option( 'admin_email' );
        if ( empty( $to ) || ! is_email( $to ) ) {
            return;
        }

        $subject = sprintf( /* translators: %s: collection name. */ __( 'Codersly ERP notification: %s', 'codersly-erp' ), str_replace( '_', ' ', $collection ) );
        $message = sprintf( "A %s was %s in Codersly ERP.\n\nDetails:\n%s", str_replace( '_', ' ', $collection ), $is_update ? 'updated' : 'created', wp_json_encode( $fields ) );
        wp_mail( $to, $subject, $message );
    }

    /**
     * Save settings.
     *
     * @return void
     */
    public function save_settings() {
        $this->guard();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $key = isset( $_POST['settings_key'] ) ? sanitize_key( wp_unslash( $_POST['settings_key'] ) ) : 'settings';
        $required_capability = 'accounting_settings' === $key ? 'codersly_erp_manage_accounting' : 'codersly_erp_manage_settings';
        if ( ! codersly_erp_user_can( $required_capability ) ) {
            wp_die( esc_html__( 'You do not have permission to change these ERP settings.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $posted_fields = isset( $_POST['fields'] ) ? map_deep( wp_unslash( $_POST['fields'] ), 'sanitize_textarea_field' ) : [];
        $fields        = is_array( $posted_fields ) ? $this->sanitize_fields( $posted_fields ) : [];
        DataStore::save_settings( $key, $fields );
        $fallback_page = 'accounting_settings' === $key ? 'codersly-erp-accounting&section=settings' : 'codersly-erp-settings';
        $this->redirect( admin_url( 'admin.php?page=' . $fallback_page ) );
    }

    /**
     * Export collection to CSV.
     *
     * @return void
     */
    public function export_csv() {
        if ( ! codersly_erp_user_can( 'codersly_erp_export_data' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value for verification.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! DataStore::is_collection( $collection ) || ! wp_verify_nonce( $nonce, 'codersly_erp_export_' . $collection ) ) {
            wp_die( esc_html__( 'Invalid export request.', 'codersly-erp' ) );
        }
        $records = DataStore::get_records( $collection );
        $headers = [];
        foreach ( $records as $record ) {
            $headers = array_unique( array_merge( $headers, array_keys( $record ) ) );
        }
        if ( empty( $headers ) ) {
            $headers = [ 'id', 'name', 'email', 'status', 'created_at' ];
        }
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=codersly-erp-' . $collection . '.csv' );
        $header_line = $this->csv_line( $headers );
        echo $header_line . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/csv output; values are escaped by csv_line().
        foreach ( $records as $record ) {
            $row = [];
            foreach ( $headers as $header ) {
                $value = $record[ $header ] ?? '';
                $row[] = is_scalar( $value ) ? $value : wp_json_encode( $value );
            }
            $line = $this->csv_line( $row );
            echo $line . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/csv output; values are escaped by csv_line().
        }
        exit;
    }

    /**
     * Build one CSV line without using direct filesystem output handles.
     *
     * @param array<int|string,mixed> $values Values.
     * @return string
     */
    private function csv_line( array $values ) {
        $escaped = [];
        foreach ( $values as $value ) {
            $value = (string) $value;
            if ( '' !== $value && in_array( $value[0], [ '=', '+', '-', '@' ], true ) ) {
                $value = "'" . $value;
            }
            $value = str_replace( '"', '""', $value );
            $escaped[] = '"' . $value . '"';
        }
        return implode( ',', $escaped );
    }

    /**
     * Import CSV into collection.
     *
     * @return void
     */
    public function import_csv() {
        $this->guard();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $collection = isset( $_POST['collection'] ) ? sanitize_key( wp_unslash( $_POST['collection'] ) ) : '';
        if ( ! DataStore::is_collection( $collection ) ) {
            wp_die( esc_html__( 'Invalid collection.', 'codersly-erp' ) );
        }
        if ( ! codersly_erp_user_can( codersly_erp_collection_capability( $collection ) ) ) {
            wp_die( esc_html__( 'You do not have permission to import into this module.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
        if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
            $this->redirect( admin_url( 'admin.php?page=codersly-erp-tools' ), 'missing-file' );
        }
        $tmp = sanitize_text_field( wp_unslash( $_FILES['csv_file']['tmp_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
        $rows = [];
        $contents = (string) file_get_contents( $tmp );
        $lines = preg_split( '/\r\n|\r|\n/', trim( $contents ) );
        $header = isset( $lines[0] ) ? array_map( 'sanitize_key', str_getcsv( $lines[0] ) ) : [];
        foreach ( array_slice( $lines, 1 ) as $line ) {
            if ( '' === trim( $line ) ) {
                continue;
            }
            $data = str_getcsv( $line );
            $row = [];
            foreach ( $header as $index => $key ) {
                $row[ $key ] = isset( $data[ $index ] ) ? sanitize_text_field( $data[ $index ] ) : '';
            }
            $rows[] = $row;
        }
        DataStore::import_records( $collection, $rows );
        $this->redirect( admin_url( 'admin.php?page=codersly-erp-tools' ), 'imported' );
    }
}
