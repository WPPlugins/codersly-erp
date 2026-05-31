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
        add_action( 'admin_post_codersly_erp_preview_cv_redirect', [ $this, 'preview_cv_redirect' ] );
        add_action( 'wp_ajax_codersly_erp_preview_cv', [ $this, 'preview_cv' ] );
        add_action( 'wp_ajax_codersly_erp_save_followup', [ $this, 'save_followup_ajax' ] );
    }

    /**
     * Permission check.
     *
     * @return void
     */
    private function guard() {
        if ( ! current_user_can( codersly_erp_capability() ) ) {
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
        if ( ! current_user_can( codersly_erp_capability() ) ) {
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
        } else {
            DataStore::add_record( 'crm_followups', $fields );
        }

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
        if ( ! current_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $record_id = isset( $_GET['record_id'] ) ? sanitize_text_field( wp_unslash( $_GET['record_id'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value for verification.
        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'codersly_erp_delete_record_' . $collection . '_' . $record_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'codersly-erp' ) );
        }
        if ( DataStore::is_collection( $collection ) && '' !== $record_id ) {
            DataStore::delete_record( $collection, $record_id );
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
        if ( ! current_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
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
        if ( ! current_user_can( codersly_erp_capability() ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'codersly-erp' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is read and verified immediately below.
        $collection = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : '';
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
        wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'status-updated', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=codersly-erp' ) ) );
        exit;
    }

    /**
     * Load a small safe demo data set so new users can understand the plugin quickly.
     *
     * @return void
     */
    public function load_demo_data() {
        if ( ! current_user_can( codersly_erp_capability() ) ) {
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
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by guard() above.
        $posted_fields = isset( $_POST['fields'] ) ? map_deep( wp_unslash( $_POST['fields'] ), 'sanitize_textarea_field' ) : [];
        $fields        = is_array( $posted_fields ) ? $this->sanitize_fields( $posted_fields ) : [];
        DataStore::save_settings( $key, $fields );
        $this->redirect( admin_url( 'admin.php?page=codersly-erp-settings' ) );
    }

    /**
     * Export collection to CSV.
     *
     * @return void
     */
    public function export_csv() {
        if ( ! current_user_can( codersly_erp_capability() ) ) {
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
            $value = str_replace( '"', '""', (string) $value );
            $escaped[] = '"' . $value . '"';
        }
        return implode( ',', $escaped );
    }

    /**
     * Ajax: read a CV file and return best-effort employee fields without storing the file.
     *
     * @return void
     */
    public function preview_cv() {
        if ( ! current_user_can( codersly_erp_capability() ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do this.', 'codersly-erp' ) ], 403 );
        }
        check_ajax_referer( 'codersly_erp_admin_nonce', 'nonce' );

        $result = $this->read_cv_upload_fields();
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( [ 'message' => $result->get_error_message() ], 400 );
        }

        wp_send_json_success(
            [
                'fields'  => $result,
                'message' => __( 'CV data was read into the form. Review and click Save to create the employee.', 'codersly-erp' ),
            ]
        );
    }

    /**
     * Non-JavaScript fallback: read CV data, store it briefly, and return to Import CV tab.
     *
     * @return void
     */
    public function preview_cv_redirect() {
        $this->guard();

        $fallback = codersly_erp_admin_url( 'codersly-erp-hrm', [ 'section' => 'people', 'sub-section' => 'cv-import' ] );
        $redirect = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : $fallback; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by guard; URL is validated below.
        $redirect = wp_validate_redirect( $redirect, $fallback );
        $result   = $this->read_cv_upload_fields();

        if ( is_wp_error( $result ) ) {
            wp_safe_redirect( add_query_arg( 'codersly_erp_status', 'cv-upload-error', $redirect ) );
            exit;
        }

        set_transient( 'codersly_erp_cv_preview_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( add_query_arg( [ 'codersly_erp_status' => 'cv-read', 'hrmh_show_form' => 'employees' ], $redirect ) );
        exit;
    }

    /**
     * Read the uploaded CV and return parsed employee fields without storing the file.
     *
     * @return array<string,string>|\WP_Error
     */
    private function read_cv_upload_fields() {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified before this helper is called.
        if ( empty( $_FILES['cv_file']['tmp_name'] ) ) {
            return new \WP_Error( 'codersly_erp_cv_missing_file', __( 'Please choose a CV file.', 'codersly-erp' ) );
        }

        $file = $_FILES['cv_file']; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WordPress temp upload, validated below after nonce verification.
        $name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';
        $tmp  = isset( $file['tmp_name'] ) ? sanitize_text_field( wp_unslash( $file['tmp_name'] ) ) : '';
        $size = isset( $file['size'] ) ? absint( $file['size'] ) : 0;
        $ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
        $allowed = [ 'pdf', 'doc', 'docx', 'rtf', 'txt', 'csv' ];
        $filetype = function_exists( 'wp_check_filetype_and_ext' ) ? wp_check_filetype_and_ext( $tmp, $name ) : [ 'ext' => $ext ];
        $detected_ext = ! empty( $filetype['ext'] ) ? strtolower( (string) $filetype['ext'] ) : $ext;

        if ( '' === $tmp || ! is_uploaded_file( $tmp ) || ! in_array( $ext, $allowed, true ) || ! in_array( $detected_ext, $allowed, true ) || $size > 8 * MB_IN_BYTES ) {
            if ( '' !== $tmp && file_exists( $tmp ) ) {
                wp_delete_file( $tmp );
            }
            return new \WP_Error( 'codersly_erp_cv_invalid_file', __( 'Please upload a valid PDF, DOC, DOCX, RTF, TXT, or CSV file up to 8MB.', 'codersly-erp' ) );
        }

        $text = $this->extract_cv_text( $tmp, $ext );
        if ( file_exists( $tmp ) ) {
            wp_delete_file( $tmp );
        }

        return $this->parse_employee_fields_from_text( $text, $name );
    }

    /**
     * Extract text from a CV file using lightweight built-in readers.
     *
     * The plugin does not store CV files. It reads the uploaded temporary file,
     * extracts text with the strongest available method, and deletes the temp file.
     *
     * @param string $path File path.
     * @param string $ext Extension.
     * @return string
     */
    private function extract_cv_text( $path, $ext ) {
        $raw = (string) file_get_contents( $path );

        if ( 'pdf' === $ext ) {
            return $this->extract_pdf_text( $path, $raw );
        }

        if ( 'docx' === $ext && class_exists( '\ZipArchive' ) ) {
            $zip = new \ZipArchive();
            if ( true === $zip->open( $path ) ) {
                $xml = (string) $zip->getFromName( 'word/document.xml' );
                $zip->close();
                $xml = preg_replace( '/<w:tab\/>/i', ' ', $xml );
                $xml = preg_replace( '/<w:br\/>/i', "\n", $xml );
                $xml = preg_replace( '/<\/w:p>/i', "\n", $xml );
                return trim( html_entity_decode( wp_strip_all_tags( $xml ), ENT_QUOTES | ENT_XML1, 'UTF-8' ) );
            }
        }

        if ( 'doc' === $ext ) {
            $raw = preg_replace( '/[^\x09\x0A\x0D\x20-\x7E]/', ' ', $raw );
            return trim( preg_replace( '/\s+/', ' ', (string) $raw ) );
        }

        if ( 'rtf' === $ext ) {
            $raw = preg_replace_callback(
                "/\\\\'([0-9a-fA-F]{2})/",
                static function ( $match ) {
                    return chr( hexdec( $match[1] ) );
                },
                $raw
            );
            $raw = preg_replace( '/\\\\[a-z]+-?\d* ?/i', ' ', $raw );
            $raw = str_replace( [ '{', '}' ], ' ', $raw );
            return trim( wp_strip_all_tags( $raw ) );
        }

        if ( 'csv' === $ext ) {
            return $this->extract_csv_text_for_employee_preview( $path );
        }

        return trim( wp_strip_all_tags( $raw ) );
    }

    /**
     * Extract PDF text with a pure PHP stream parser and simple fallback.
     *
     * @param string $path File path.
     * @param string $raw Raw PDF bytes.
     * @return string
     */
    private function extract_pdf_text( $path, $raw ) {
        $text = $this->extract_pdf_text_from_streams( $raw );
        if ( strlen( trim( $text ) ) > 20 ) {
            return $text;
        }

        // Last-resort fallback for very simple uncompressed PDFs.
        $cv_text = '';
        if ( preg_match_all( '/\(([^()]*)\)/', $raw, $matches ) ) {
            $cv_text = implode( "\n", array_map( [ $this, 'decode_pdf_literal_string' ], $matches[1] ) );
        }
        $printable = preg_replace( '/[^\P{C}\n\r\t]+/u', ' ', $cv_text ? $cv_text : $raw );
        return trim( (string) $printable );
    }

    /**
     * Extract text from PDF content streams using pure PHP.
     *
     * @param string $raw Raw PDF bytes.
     * @return string
     */
    private function extract_pdf_text_from_streams( $raw ) {
        $text_parts = [];
        if ( ! preg_match_all( '/stream\s*\r?\n(.*?)\r?\nendstream/s', $raw, $matches, PREG_OFFSET_CAPTURE ) ) {
            return '';
        }

        foreach ( $matches[1] as $match ) {
            $stream = (string) $match[0];
            $offset = (int) $match[1];
            $dict   = substr( $raw, max( 0, $offset - 1200 ), 1200 );

            if ( false !== strpos( $dict, 'FlateDecode' ) ) {
                $decoded = $this->decode_flate_stream( $stream );
                if ( '' === $decoded ) {
                    continue;
                }
                $stream = $decoded;
            }

            if ( false === strpos( $stream, 'BT' ) || ( false === strpos( $stream, 'TJ' ) && false === strpos( $stream, 'Tj' ) ) ) {
                continue;
            }

            $part = $this->extract_text_from_pdf_content_stream( $stream );
            if ( '' !== trim( $part ) ) {
                $text_parts[] = $part;
            }
        }

        return trim( implode( "\n", $text_parts ) );
    }

    /**
     * Decode a flate stream.
     *
     * @param string $stream Stream bytes.
     * @return string
     */
    private function decode_flate_stream( $stream ) {
        $stream = trim( $stream );
        foreach ( [ 'zlib_decode', 'gzuncompress', 'gzinflate' ] as $fn ) {
            if ( function_exists( $fn ) ) {
                $decoded = @call_user_func( $fn, $stream );
                if ( is_string( $decoded ) && '' !== $decoded ) {
                    return $decoded;
                }
            }
        }
        return '';
    }

    /**
     * Extract readable strings from PDF BT/ET text blocks.
     *
     * @param string $content Content stream.
     * @return string
     */
    private function extract_text_from_pdf_content_stream( $content ) {
        $lines = [];
        $line = '';
        $last_y = null;

        if ( ! preg_match_all( '/BT(.*?)ET/s', $content, $blocks ) ) {
            return '';
        }

        foreach ( $blocks[1] as $block ) {
            $text = preg_replace( '/\s+/', ' ', $this->extract_pdf_strings_from_block( $block ) );
            if ( '' === trim( (string) $text ) ) {
                continue;
            }

            $y = null;
            if ( preg_match( '/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+Tm/', $block, $tm ) ) {
                $y = (float) $tm[6];
            }

            if ( null !== $last_y && null !== $y && abs( $y - $last_y ) > 2.0 ) {
                if ( '' !== trim( $line ) ) {
                    $lines[] = trim( $line );
                }
                $line = $text;
            } else {
                $line .= $text;
            }

            if ( null !== $y ) {
                $last_y = $y;
            }
        }

        if ( '' !== trim( $line ) ) {
            $lines[] = trim( $line );
        }

        return trim( implode( "\n", $lines ) );
    }

    /**
     * Extract literal and hex strings from a PDF text block.
     *
     * @param string $block PDF text block.
     * @return string
     */
    private function extract_pdf_strings_from_block( $block ) {
        $out = '';
        $len = strlen( $block );
        for ( $i = 0; $i < $len; $i++ ) {
            $char = $block[ $i ];
            if ( '(' === $char ) {
                $literal = '';
                $depth = 1;
                $i++;
                for ( ; $i < $len; $i++ ) {
                    $c = $block[ $i ];
                    if ( '\\' === $c && $i + 1 < $len ) {
                        $literal .= '\\' . $block[ $i + 1 ];
                        $i++;
                        continue;
                    }
                    if ( '(' === $c ) {
                        $depth++;
                    } elseif ( ')' === $c ) {
                        $depth--;
                        if ( 0 === $depth ) {
                            break;
                        }
                    }
                    $literal .= $c;
                }
                $out .= $this->decode_pdf_literal_string( $literal );
            } elseif ( '<' === $char && ( $i + 1 >= $len || '<' !== $block[ $i + 1 ] ) ) {
                $end = strpos( $block, '>', $i + 1 );
                if ( false !== $end ) {
                    $hex = substr( $block, $i + 1, $end - $i - 1 );
                    $out .= $this->decode_pdf_hex_string( $hex );
                    $i = $end;
                }
            }
        }
        return $out;
    }

    /**
     * Decode a PDF literal string.
     *
     * @param string $value Encoded literal string content.
     * @return string
     */
    private function decode_pdf_literal_string( $value ) {
        $value = preg_replace_callback(
            '/\\\\([nrtbf()\\\\])/',
            static function ( $match ) {
                $map = [ 'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\b", 'f' => "\f", '(' => '(', ')' => ')', '\\' => '\\' ];
                return $map[ $match[1] ] ?? $match[1];
            },
            $value
        );
        $value = preg_replace_callback(
            '/\\\\([0-7]{1,3})/',
            static function ( $match ) {
                return chr( octdec( $match[1] ) );
            },
            (string) $value
        );
        $value = str_replace( [ "\x00", "\xc2\xa0" ], ' ', (string) $value );
        return (string) preg_replace( '/[\t ]+/', ' ', $value );
    }

    /**
     * Decode a PDF hex string.
     *
     * @param string $hex Hex content.
     * @return string
     */
    private function decode_pdf_hex_string( $hex ) {
        $hex = preg_replace( '/[^0-9a-fA-F]/', '', $hex );
        if ( '' === $hex ) {
            return '';
        }
        if ( 1 === strlen( $hex ) % 2 ) {
            $hex .= '0';
        }
        $bytes = pack( 'H*', $hex );
        if ( false === $bytes ) {
            return '';
        }
        if ( 0 === strpos( $bytes, "\xFE\xFF" ) && function_exists( 'mb_convert_encoding' ) ) {
            return (string) mb_convert_encoding( substr( $bytes, 2 ), 'UTF-8', 'UTF-16BE' );
        }
        if ( preg_match( '/^(?:\x00[\x20-\x7E])+$/', $bytes ) && function_exists( 'mb_convert_encoding' ) ) {
            return (string) mb_convert_encoding( $bytes, 'UTF-8', 'UTF-16BE' );
        }
        $bytes = str_replace( [ "\x00", "\xc2\xa0" ], ' ', (string) $bytes );
        return (string) preg_replace( '/[\t ]+/', ' ', $bytes );
    }

    /**
     * Read the first employee-like row from a CSV file for preview only.
     *
     * @param string $path CSV path.
     * @return string
     */
    private function extract_csv_text_for_employee_preview( $path ) {
        $contents = (string) file_get_contents( $path );
        if ( '' === $contents ) {
            return '';
        }

        $lines  = preg_split( '/\r\n|\r|\n/', trim( $contents ) );
        $header = isset( $lines[0] ) ? str_getcsv( $lines[0] ) : [];
        $row    = isset( $lines[1] ) ? str_getcsv( $lines[1] ) : [];

        if ( ! is_array( $header ) || empty( $header ) ) {
            return '';
        }

        if ( ! is_array( $row ) ) {
            $row = $header;
            $header = range( 1, count( $row ) );
        }

        $lines = [];
        foreach ( $header as $index => $label ) {
            $label = trim( (string) $label );
            $value = isset( $row[ $index ] ) ? trim( (string) $row[ $index ] ) : '';
            if ( '' !== $label && '' !== $value ) {
                $lines[] = $label . ': ' . $value;
            }
        }

        return implode( "\n", $lines );
    }

    /**
     * Parse likely employee fields from CV text.
     *
     * @param string $text CV text.
     * @param string $filename Original filename.
     * @return array<string,string>
     */
    private function parse_employee_fields_from_text( $text, $filename ) {
        $text = $this->normalize_cv_text( (string) $text );
        $text = preg_replace( "/\r\n|\r/", "\n", $text );
        $lines = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ) ) );
        $joined = implode( "\n", $lines );

        $email = '';
        if ( preg_match( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $joined, $m ) ) {
            $email = sanitize_email( $m[0] );
        }

        $phone = '';
        if ( preg_match( '/(?:\+?88[-\s]?)?(01[3-9][0-9]{8})/', preg_replace( '/[\s\-.()]/', '', $joined ), $m ) ) {
            $phone = sanitize_text_field( $m[1] );
        } elseif ( preg_match( '/(?:\+?\d[\d\s().\-]{7,}\d)/', $joined, $m ) ) {
            $phone = sanitize_text_field( trim( $m[0] ) );
        }

        $first_line_name = '';
        $name_line_index = null;
        foreach ( $lines as $index => $line ) {
            if ( strlen( $line ) > 2 && strlen( $line ) < 80 && ! preg_match( '/:|@|https?:|www\.|curriculum|resume|cv|phone|email|mobile|career objective|employment history|academic qualification/i', $line ) ) {
                $first_line_name = $line;
                $name_line_index = $index;
                break;
            }
        }
        $name = $first_line_name;
        if ( '' === $name ) {
            $name = $this->value_after_label( $joined, [ 'name', 'full name', 'candidate name', 'applicant name' ] );
        }
        if ( '' === $name ) {
            $name = ucwords( str_replace( [ '-', '_' ], ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) );
        }

        $top_address = '';
        if ( null !== $name_line_index && isset( $lines[ $name_line_index + 1 ] ) && ! preg_match( '/:|@|https?:|www\.|01\d{9}/i', $lines[ $name_line_index + 1 ] ) ) {
            $top_address = $lines[ $name_line_index + 1 ];
        }
        $address = $top_address;
        if ( '' === $address ) {
            $address = $this->value_after_label( $joined, [ 'permanent address', 'present address', 'current address', 'address', 'current location', 'location' ] );
        }
        $address = $this->humanize_cv_compact_text( $address );

        $designation = '';
        if ( preg_match( '/(?:^|\n)\s*\d+\.\s*([^\n(]{3,80})(?:\([^\n)]*\))?\s*\n\s*\(\s*\d{1,2}\s*[A-Za-z]{3,9}\s*\d{4}/i', $joined, $m ) ) {
            $designation = $this->humanize_cv_compact_text( trim( $m[1] ) );
        }
        if ( '' === $designation ) {
            $designation = $this->humanize_cv_compact_text( $this->value_after_label( $joined, [ 'designation', 'position', 'job title', 'title' ] ) );
        }

        $joining_date = '';
        if ( preg_match( '/\(\s*(\d{1,2}\s*[A-Za-z]{3,9}\s*\d{4})\s*[-–]/i', $joined, $m ) ) {
            $joining_date = $this->cv_date_to_iso( $m[1] );
        }

        $blood_group = $this->value_after_label( $joined, [ 'blood group', 'blood' ] );
        if ( '' !== $blood_group && preg_match( '/\b(AB|A|B|O)\s*[+\-]/i', $blood_group, $m ) ) {
            $blood_group = strtoupper( str_replace( ' ', '', $m[0] ) );
        }

        $department = $this->value_after_label( $joined, [ 'department', 'team' ] );
        $emergency  = $this->value_after_label( $joined, [ 'emergency contact', 'emergency phone' ] );

        return [
            'employee_id'       => 'EMP-' . gmdate( 'Ymd-His' ),
            'name'              => sanitize_text_field( $name ),
            'email'             => $email,
            'phone'             => $phone,
            'address'           => sanitize_textarea_field( $address ),
            'department'        => sanitize_text_field( $department ),
            'designation'       => sanitize_text_field( $designation ),
            'joining_date'      => sanitize_text_field( $joining_date ),
            'blood_group'       => sanitize_text_field( $blood_group ),
            'emergency_contact' => sanitize_text_field( $emergency ),
            'status'            => 'active',
        ];
    }

    /**
     * Pull a value that appears after common labels.
     *
     * @param string            $text Labels source.
     * @param array<int,string> $labels Labels.
     * @return string
     */
    private function value_after_label( $text, array $labels ) {
        foreach ( $labels as $label ) {
            $parts = preg_split( '/\s+/', trim( $label ) );
            $parts = array_map(
                static function ( $part ) {
                    return preg_quote( $part, '/' );
                },
                is_array( $parts ) ? $parts : []
            );
            $label_pattern = implode( '\s*', $parts );
            if ( '' !== $label_pattern && preg_match( '/(?:^|\n)\s*' . $label_pattern . '\s*[:\-]\s*([^\n]+)/i', $text, $m ) ) {
                return trim( $m[1] );
            }
        }
        return '';
    }


    /**
     * Add spaces to compact CamelCase titles produced by some PDF streams.
     *
     * @param string $value Text.
     * @return string
     */
    private function humanize_cv_compact_text( $value ) {
        $value = preg_replace( '/([a-z])([A-Z])/', '$1 $2', (string) $value );
        $value = preg_replace( '/([A-Z]{2,})([A-Z][a-z])/', '$1 $2', (string) $value );
        return trim( preg_replace( '/\s+/', ' ', (string) $value ) );
    }

    /**
     * Convert common CV dates to YYYY-MM-DD for date inputs.
     *
     * @param string $date Date text.
     * @return string
     */
    private function cv_date_to_iso( $date ) {
        $date = preg_replace( '/(\d{1,2})([A-Za-z]{3,9})(\d{4})/', '$1 $2 $3', (string) $date );
        $timestamp = strtotime( (string) $date );
        return false === $timestamp ? '' : gmdate( 'Y-m-d', $timestamp );
    }

    /**
     * Normalize text extracted from CV files.
     *
     * @param string $text Text.
     * @return string
     */
    private function normalize_cv_text( $text ) {
        $text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = str_replace( [ "\x00", "\xc2\xa0" ], ' ', $text );
        $text = preg_replace( '/[\t ]+/', ' ', $text );
        $text = preg_replace( '/\n{3,}/', "\n\n", (string) $text );
        return trim( (string) $text );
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
