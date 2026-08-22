<?php
/**
 * WordPress personal data exporter/eraser integration.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Privacy integration. */
final class Privacy {
    /** @var Privacy|null */
    private static $instance = null;

    /** @return Privacy */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Register WordPress privacy callbacks. */
    public function init() {
        add_filter( 'wp_privacy_personal_data_exporters', [ $this, 'register_exporter' ] );
        add_filter( 'wp_privacy_personal_data_erasers', [ $this, 'register_eraser' ] );
    }

    /** @param array $exporters Exporters. @return array */
    public function register_exporter( $exporters ) {
        $exporters['codersly-erp'] = [
            'exporter_friendly_name' => __( 'Codersly ERP', 'codersly-erp' ),
            'callback'               => [ $this, 'export_personal_data' ],
        ];
        return $exporters;
    }

    /** @param array $erasers Erasers. @return array */
    public function register_eraser( $erasers ) {
        $erasers['codersly-erp'] = [
            'eraser_friendly_name' => __( 'Codersly ERP', 'codersly-erp' ),
            'callback'             => [ $this, 'erase_personal_data' ],
        ];
        return $erasers;
    }

    /** Collections that directly store a person's email address. */
    private function personal_collections() {
        return [
            'employees' => __( 'ERP Employee', 'codersly-erp' ),
            'contacts'  => __( 'ERP CRM Contact', 'codersly-erp' ),
            'customers' => __( 'ERP Customer', 'codersly-erp' ),
            'vendors'   => __( 'ERP Vendor', 'codersly-erp' ),
        ];
    }

    /** Export matching ERP personal records through WordPress Privacy Tools. */
    public function export_personal_data( $email_address, $page = 1 ) {
        if ( absint( $page ) > 1 ) {
            return [ 'data' => [], 'done' => true ];
        }
        $email_address = sanitize_email( $email_address );
        $data = [];
        if ( ! $email_address || ! is_email( $email_address ) ) {
            return [ 'data' => [], 'done' => true ];
        }

        foreach ( $this->personal_collections() as $collection => $label ) {
            foreach ( DataStore::get_records( $collection, true ) as $record ) {
                $record_email = sanitize_email( (string) ( $record['email'] ?? '' ) );
                if ( ! $record_email || 0 !== strcasecmp( $record_email, $email_address ) ) {
                    continue;
                }
                $fields = [];
                foreach ( $record as $key => $value ) {
                    if ( 0 === strpos( (string) $key, '_' ) || is_array( $value ) || is_object( $value ) ) {
                        continue;
                    }
                    $fields[] = [
                        'name'  => ucwords( str_replace( [ '_', '-' ], ' ', (string) $key ) ),
                        'value' => (string) $value,
                    ];
                }
                $data[] = [
                    'group_id'    => 'codersly-erp-' . sanitize_key( $collection ),
                    'group_label' => $label,
                    'item_id'     => 'codersly-erp-' . sanitize_key( $collection ) . '-' . sanitize_key( (string) ( $record['id'] ?? wp_generate_uuid4() ) ),
                    'data'        => $fields,
                ];
            }
        }
        return [ 'data' => $data, 'done' => true ];
    }

    /** Anonymize direct identifiers while retaining operational record references. */
    public function erase_personal_data( $email_address, $page = 1 ) {
        if ( absint( $page ) > 1 ) {
            return [ 'items_removed' => false, 'items_retained' => false, 'messages' => [], 'done' => true ];
        }
        $email_address = sanitize_email( $email_address );
        if ( ! $email_address || ! is_email( $email_address ) ) {
            return [ 'items_removed' => false, 'items_retained' => false, 'messages' => [], 'done' => true ];
        }

        $removed = false;
        $retained = false;
        $hash = substr( hash_hmac( 'sha256', strtolower( $email_address ), wp_salt( 'nonce' ) ), 0, 12 );
        $anonymous_email = 'erased-' . $hash . '@example.invalid';

        foreach ( array_keys( $this->personal_collections() ) as $collection ) {
            foreach ( DataStore::get_records( $collection, true ) as $record ) {
                $record_email = sanitize_email( (string) ( $record['email'] ?? '' ) );
                if ( ! $record_email || 0 !== strcasecmp( $record_email, $email_address ) ) {
                    continue;
                }
                $updates = [
                    'email' => $anonymous_email,
                ];
                foreach ( [ 'name', 'phone', 'address', 'emergency_contact', 'notes' ] as $field ) {
                    if ( array_key_exists( $field, $record ) ) {
                        $updates[ $field ] = 'name' === $field ? __( 'Erased User', 'codersly-erp' ) : '';
                    }
                }
                foreach ( $record as $key => $value ) {
                    if ( 0 === strpos( (string) $key, 'custom_' ) ) {
                        $updates[ $key ] = '';
                    }
                }
                if ( DataStore::update_record( $collection, (string) ( $record['id'] ?? '' ), $updates ) ) {
                    $removed = true;
                    $retained = true; // IDs/status/business references intentionally remain.
                }
            }
        }

        $messages = [];
        if ( $retained ) {
            $messages[] = __( 'Direct ERP personal identifiers were anonymized. Operational IDs and non-personal business references were retained for record integrity.', 'codersly-erp' );
        }
        return [
            'items_removed'  => $removed,
            'items_retained' => $retained,
            'messages'       => $messages,
            'done'           => true,
        ];
    }
}
