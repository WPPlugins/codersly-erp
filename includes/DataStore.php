<?php
/**
 * Operational data store for Codersly ERP.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Stores growing ERP records in a dedicated indexed table while keeping
 * settings/configuration in WordPress options. Legacy option arrays are read
 * only when the table is unavailable.
 */
final class DataStore {
    /** @var array<string,string> */
    private static $collections = [
        'employees'          => 'codersly_erp_employees',
        'employee_requests'  => 'codersly_erp_employee_requests',
        'departments'        => 'codersly_erp_departments',
        'designations'       => 'codersly_erp_designations',
        'announcements'      => 'codersly_erp_announcements',
        'leave_requests'     => 'codersly_erp_leave_requests',
        'leave_policies'     => 'codersly_erp_leave_policies',
        'leave_entitlements' => 'codersly_erp_leave_entitlements',
        'holidays'           => 'codersly_erp_holidays',
        'contacts'           => 'codersly_erp_contacts',
        'crm_companies'      => 'codersly_erp_crm_companies',
        'contact_groups'     => 'codersly_erp_contact_groups',
        'crm_notes'          => 'codersly_erp_crm_notes',
        'crm_followups'      => 'codersly_erp_crm_followups',
        'tasks'              => 'codersly_erp_tasks',
        'customers'          => 'codersly_erp_customers',
        'vendors'            => 'codersly_erp_vendors',
        'transactions'       => 'codersly_erp_transactions',
        'products'           => 'codersly_erp_products',
        'activity_logs'      => 'codersly_erp_activity_logs',
    ];

    /** @return array<string,string> */
    public static function collections() {
        return self::$collections;
    }

    /** @param string $collection @return string */
    public static function option_name( $collection ) {
        $collection = sanitize_key( $collection );
        return self::$collections[ $collection ] ?? '';
    }

    /** @param string $collection @return bool */
    public static function is_collection( $collection ) {
        return '' !== self::option_name( $collection );
    }

    /**
     * @param string $collection Collection key.
     * @param bool   $include_deleted Include archived records.
     * @return array<int,array<string,mixed>>
     */
    public static function get_records( $collection, $include_deleted = false ) {
        $collection = sanitize_key( $collection );
        $option = self::option_name( $collection );
        if ( '' === $option ) {
            return [];
        }

        if ( ! Database::is_ready() ) {
            $records = get_option( $option, [] );
            $records = is_array( $records ) ? array_values( $records ) : [];
            return $include_deleted ? $records : array_values( array_filter( $records, static function ( $record ) { return is_array( $record ) && empty( $record['_deleted'] ); } ) );
        }

        global $wpdb;
        $table = Database::table_name();
        if ( $include_deleted ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $encoded = $wpdb->get_col(
                $wpdb->prepare(
                    'SELECT data FROM %i WHERE collection = %s ORDER BY id ASC',
                    $table,
                    $collection
                )
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $encoded = $wpdb->get_col(
                $wpdb->prepare(
                    'SELECT data FROM %i WHERE collection = %s AND deleted_at IS NULL ORDER BY id ASC',
                    $table,
                    $collection
                )
            );
        }
        $records = [];
        foreach ( $encoded as $value ) {
            $row = maybe_unserialize( $value );
            if ( is_array( $row ) ) {
                $records[] = $row;
            }
        }
        return $records;
    }

    /**
     * Replace a collection atomically enough for import/bulk workflows.
     * CRUD methods below use row-level operations and should be preferred.
     *
     * @param string $collection Collection key.
     * @param array  $records Records.
     */
    public static function save_records( $collection, array $records ) {
        $collection = sanitize_key( $collection );
        $option = self::option_name( $collection );
        if ( '' === $option ) {
            return;
        }
        if ( ! Database::is_ready() ) {
            update_option( $option, array_values( $records ), false );
            return;
        }

        global $wpdb;
        $table = Database::table_name();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( 'START TRANSACTION' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->delete( $table, [ 'collection' => $collection ], [ '%s' ] );
        if ( false === $deleted ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query( 'ROLLBACK' );
            return;
        }
        $ok = true;
        foreach ( array_values( $records ) as $record ) {
            if ( ! is_array( $record ) || false === self::insert_db_record( $collection, $record ) ) {
                $ok = false;
                break;
            }
        }
        if ( $ok ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query( 'COMMIT' );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query( 'ROLLBACK' );
        }
    }

    /**
     * Internal insert/upsert used by migration and CRUD.
     *
     * @param string $collection Collection key.
     * @param array  $record Record.
     * @return bool
     */
    public static function insert_db_record( $collection, array $record ) {
        if ( ! Database::is_ready() ) {
            return false;
        }
        global $wpdb;
        $collection = sanitize_key( $collection );
        $id = ! empty( $record['id'] ) ? sanitize_text_field( (string) $record['id'] ) : wp_generate_uuid4();
        $record['id'] = $id;
        $created_at = self::valid_mysql_datetime( $record['created_at'] ?? '' ) ?: current_time( 'mysql' );
        $updated_at = self::valid_mysql_datetime( $record['updated_at'] ?? '' ) ?: $created_at;
        $record['created_at'] = $created_at;
        $record['updated_at'] = $updated_at;
        $deleted_at = ! empty( $record['_deleted'] ) ? ( self::valid_mysql_datetime( $record['deleted_at'] ?? '' ) ?: $updated_at ) : null;
        $index = self::index_values( $record );
        $table = Database::table_name();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        return false !== $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO %i (collection,record_id,status,email,reference_key,record_date,data,created_at,updated_at,deleted_at)
                 VALUES (%s,%s,%s,%s,%s,NULLIF(%s,''),%s,%s,%s,NULLIF(%s,''))
                 ON DUPLICATE KEY UPDATE status=VALUES(status),email=VALUES(email),reference_key=VALUES(reference_key),record_date=VALUES(record_date),data=VALUES(data),created_at=VALUES(created_at),updated_at=VALUES(updated_at),deleted_at=VALUES(deleted_at)",
                $table,
                $collection,
                $id,
                $index['status'],
                $index['email'],
                $index['reference_key'],
                $index['record_date'] ?: '',
                maybe_serialize( $record ),
                $created_at,
                $updated_at,
                $deleted_at ?: ''
            )
        );
    }

    /** @param string $collection @param array $record @return string */
    public static function add_record( $collection, array $record ) {
        $collection = sanitize_key( $collection );
        if ( ! self::is_collection( $collection ) ) {
            return '';
        }
        $id = ! empty( $record['id'] ) ? sanitize_text_field( (string) $record['id'] ) : wp_generate_uuid4();
        $record['id'] = $id;
        $record['created_at'] = $record['created_at'] ?? current_time( 'mysql' );
        $record['updated_at'] = current_time( 'mysql' );

        if ( Database::is_ready() ) {
            self::insert_db_record( $collection, $record );
        } else {
            $records = self::get_records( $collection, true );
            $records[] = $record;
            self::save_records( $collection, $records );
        }
        if ( 'activity_logs' !== $collection ) {
            self::log( sprintf( '%s record added', $collection ), $record['name'] ?? $record['title'] ?? $id );
        }
        return $id;
    }

    /** @param string $collection @param string $id @param array $updates @return bool */
    public static function update_record( $collection, $id, array $updates ) {
        $collection = sanitize_key( $collection );
        $id = sanitize_text_field( $id );
        if ( ! self::is_collection( $collection ) || '' === $id ) {
            return false;
        }
        $existing = self::find_record( $collection, $id, true );
        if ( empty( $existing ) ) {
            return false;
        }
        $created_at = $existing['created_at'] ?? current_time( 'mysql' );
        $record = array_merge( $existing, $updates );
        $record['id'] = $id;
        $record['created_at'] = $created_at;
        $record['updated_at'] = current_time( 'mysql' );
        unset( $record['_deleted'], $record['deleted_at'] );

        if ( Database::is_ready() ) {
            $changed = self::insert_db_record( $collection, $record );
        } else {
            $records = self::get_records( $collection, true );
            $changed = false;
            foreach ( $records as $index => $candidate ) {
                if ( (string) ( $candidate['id'] ?? '' ) === $id ) {
                    $records[ $index ] = $record;
                    $changed = true;
                    break;
                }
            }
            if ( $changed ) {
                self::save_records( $collection, $records );
            }
        }
        if ( $changed && 'activity_logs' !== $collection ) {
            self::log( sprintf( '%s record updated', $collection ), $updates['name'] ?? $updates['title'] ?? $id );
        }
        return (bool) $changed;
    }

    /** @param string $collection @param string $id @param bool $include_deleted @return array<string,mixed> */
    public static function find_record( $collection, $id, $include_deleted = false ) {
        $collection = sanitize_key( $collection );
        $id = sanitize_text_field( $id );
        if ( ! self::is_collection( $collection ) || '' === $id ) {
            return [];
        }
        if ( ! Database::is_ready() ) {
            foreach ( self::get_records( $collection, true ) as $record ) {
                if ( (string) ( $record['id'] ?? '' ) === $id && ( $include_deleted || empty( $record['_deleted'] ) ) ) {
                    return $record;
                }
            }
            return [];
        }
        global $wpdb;
        $table = Database::table_name();
        if ( $include_deleted ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    'SELECT data, deleted_at FROM %i WHERE collection = %s AND record_id = %s LIMIT 1',
                    $table,
                    $collection,
                    $id
                ),
                ARRAY_A
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    'SELECT data, deleted_at FROM %i WHERE collection = %s AND record_id = %s AND deleted_at IS NULL LIMIT 1',
                    $table,
                    $collection,
                    $id
                ),
                ARRAY_A
            );
        }
        if ( ! is_array( $row ) ) {
            return [];
        }
        $record = maybe_unserialize( $row['data'] );
        return is_array( $record ) ? $record : [];
    }

    /** @param string $collection */
    public static function clear_records( $collection ) {
        $collection = sanitize_key( $collection );
        if ( ! self::is_collection( $collection ) ) {
            return;
        }
        if ( Database::is_ready() ) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->delete( Database::table_name(), [ 'collection' => $collection ], [ '%s' ] );
        } else {
            self::save_records( $collection, [] );
        }
        if ( 'activity_logs' !== $collection ) {
            self::log( sprintf( '%s records deleted all', $collection ), 'all' );
        }
    }

    /** @param string $collection @param string $id @return bool */
    public static function delete_record( $collection, $id ) {
        $collection = sanitize_key( $collection );
        $id = sanitize_text_field( $id );
        $record = self::find_record( $collection, $id, true );
        if ( empty( $record ) ) {
            return false;
        }
        $record['_deleted'] = true;
        $record['deleted_at'] = current_time( 'mysql' );
        $record['updated_at'] = current_time( 'mysql' );
        $record['status'] = $record['status'] ?? 'archived';
        if ( Database::is_ready() ) {
            $changed = self::insert_db_record( $collection, $record );
        } else {
            $records = self::get_records( $collection, true );
            $changed = false;
            foreach ( $records as $index => $candidate ) {
                if ( (string) ( $candidate['id'] ?? '' ) === $id ) {
                    $records[ $index ] = $record;
                    $changed = true;
                    break;
                }
            }
            if ( $changed ) {
                self::save_records( $collection, $records );
            }
        }
        if ( $changed && 'activity_logs' !== $collection ) {
            self::log( sprintf( '%s record archived', $collection ), $id );
        }
        return (bool) $changed;
    }

    /** @param string $collection @param array $rows @return int */
    public static function import_records( $collection, array $rows ) {
        $count = 0;
        foreach ( $rows as $row ) {
            if ( ! is_array( $row ) || empty( array_filter( $row ) ) ) {
                continue;
            }
            self::add_record( $collection, $row );
            $count++;
        }
        return $count;
    }

    /** @param string $key @param array $default @return array<string,mixed> */
    public static function get_settings( $key, array $default = [] ) {
        $settings = get_option( 'codersly_erp_' . sanitize_key( $key ), $default );
        return is_array( $settings ) ? $settings : $default;
    }

    /** @param string $key @param array $settings */
    public static function save_settings( $key, array $settings ) {
        update_option( 'codersly_erp_' . sanitize_key( $key ), $settings, false );
        self::log( 'settings updated', $key );
    }

    /** @param string $action @param string $details */
    public static function log( $action, $details = '' ) {
        $record = [
            'id'         => wp_generate_uuid4(),
            'action'     => sanitize_text_field( $action ),
            'details'    => sanitize_text_field( $details ),
            'created_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
            'user_id'    => get_current_user_id(),
        ];
        if ( Database::is_ready() ) {
            self::insert_db_record( 'activity_logs', $record );
            global $wpdb;
            $table = Database::table_name();
            // Keep the newest 500 audit rows without loading/re-writing the full collection.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query(
                $wpdb->prepare(
                    'DELETE FROM %i WHERE collection = %s AND id NOT IN (SELECT id FROM (SELECT id FROM %i WHERE collection = %s ORDER BY id DESC LIMIT 500) AS keep_rows)',
                    $table,
                    'activity_logs',
                    $table,
                    'activity_logs'
                )
            );
            return;
        }
        $logs = self::get_records( 'activity_logs', true );
        array_unshift( $logs, $record );
        self::save_records( 'activity_logs', array_slice( $logs, 0, 100 ) );
    }

    /** @param mixed $value @return string|null */
    private static function valid_mysql_datetime( $value ) {
        $value = sanitize_text_field( (string) $value );
        return preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value ) ? $value : null;
    }

    /** @param array $record @return array<string,string|null> */
    private static function index_values( array $record ) {
        $email = '';
        foreach ( [ 'email', 'employee_email', 'contact_email', 'customer_email', 'vendor_email', 'owner_email' ] as $key ) {
            if ( ! empty( $record[ $key ] ) && is_email( $record[ $key ] ) ) {
                $email = sanitize_email( $record[ $key ] );
                break;
            }
        }
        $reference = '';
        foreach ( [ 'employee_id', 'invoice_number', 'bill_number', 'sku', 'reference', 'transaction_id' ] as $key ) {
            if ( ! empty( $record[ $key ] ) ) {
                $reference = substr( sanitize_text_field( (string) $record[ $key ] ), 0, 100 );
                break;
            }
        }
        $record_date = null;
        foreach ( [ 'date', 'start_date', 'followup_date', 'transaction_date', 'created_at' ] as $key ) {
            if ( empty( $record[ $key ] ) ) {
                continue;
            }
            $candidate = substr( sanitize_text_field( (string) $record[ $key ] ), 0, 10 );
            if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $candidate ) ) {
                $record_date = $candidate;
                break;
            }
        }
        return [
            'status'        => substr( sanitize_key( (string) ( $record['status'] ?? '' ) ), 0, 64 ),
            'email'         => $email,
            'reference_key' => $reference,
            'record_date'   => $record_date,
        ];
    }
}
