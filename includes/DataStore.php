<?php
/**
 * Lightweight option-based data store for the Free plugin.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Data store class.
 */
final class DataStore {
    /**
     * Supported collections and option names.
     *
     * @var array<string,string>
     */
    private static $collections = [
        'employees'         => 'codersly_erp_employees',
        'employee_requests' => 'codersly_erp_employee_requests',
        'departments'    => 'codersly_erp_departments',
        'designations'   => 'codersly_erp_designations',
        'announcements'  => 'codersly_erp_announcements',
        'leave_requests' => 'codersly_erp_leave_requests',
        'leave_policies' => 'codersly_erp_leave_policies',
        'holidays'       => 'codersly_erp_holidays',
        'contacts'       => 'codersly_erp_contacts',
        'crm_companies'  => 'codersly_erp_crm_companies',
        'contact_groups'    => 'codersly_erp_contact_groups',
        'crm_notes'         => 'codersly_erp_crm_notes',
        'crm_followups'     => 'codersly_erp_crm_followups',
        'tasks'             => 'codersly_erp_tasks',
        'customers'      => 'codersly_erp_customers',
        'vendors'        => 'codersly_erp_vendors',
        'transactions'   => 'codersly_erp_transactions',
        'products'       => 'codersly_erp_products',
        'activity_logs'  => 'codersly_erp_activity_logs',
    ];

    /**
     * Get option name for collection.
     *
     * @param string $collection Collection key.
     * @return string
     */
    public static function option_name( $collection ) {
        $collection = sanitize_key( $collection );
        return self::$collections[ $collection ] ?? '';
    }

    /**
     * Determine if collection exists.
     *
     * @param string $collection Collection key.
     * @return bool
     */
    public static function is_collection( $collection ) {
        return '' !== self::option_name( $collection );
    }

    /**
     * Get records.
     *
     * @param string $collection Collection key.
     * @param bool   $include_deleted Include soft-deleted records.
     * @return array<int,array<string,mixed>>
     */
    public static function get_records( $collection, $include_deleted = false ) {
        $option = self::option_name( $collection );
        if ( '' === $option ) {
            return [];
        }

        $records = get_option( $option, [] );
        if ( ! is_array( $records ) ) {
            return [];
        }

        $records = array_values( $records );
        if ( $include_deleted ) {
            return $records;
        }

        return array_values(
            array_filter(
                $records,
                static function ( $record ) {
                    return empty( $record['_deleted'] );
                }
            )
        );
    }

    /**
     * Save records.
     *
     * @param string $collection Collection key.
     * @param array  $records Records.
     * @return void
     */
    public static function save_records( $collection, array $records ) {
        $option = self::option_name( $collection );
        if ( '' === $option ) {
            return;
        }

        update_option( $option, array_values( $records ), false );
    }

    /**
     * Add record.
     *
     * @param string $collection Collection key.
     * @param array  $record Record.
     * @return string Record ID.
     */
    public static function add_record( $collection, array $record ) {
        $records = self::get_records( $collection, true );
        $id = ! empty( $record['id'] ) ? sanitize_key( $record['id'] ) : wp_generate_uuid4();
        $record['id'] = $id;
        $record['created_at'] = $record['created_at'] ?? current_time( 'mysql' );
        $record['updated_at'] = current_time( 'mysql' );
        $records[] = $record;
        self::save_records( $collection, $records );
        self::log( sprintf( '%s record added', $collection ), $record['name'] ?? $record['title'] ?? $id );
        return $id;
    }



    /**
     * Update an existing record.
     *
     * @param string $collection Collection key.
     * @param string $id Record ID.
     * @param array  $updates Updated fields.
     * @return bool
     */
    public static function update_record( $collection, $id, array $updates ) {
        $id = sanitize_text_field( $id );
        $records = self::get_records( $collection, true );
        $changed = false;

        foreach ( $records as $index => $record ) {
            if ( (string) ( $record['id'] ?? '' ) !== $id ) {
                continue;
            }

            $created_at = $record['created_at'] ?? current_time( 'mysql' );
            $records[ $index ] = array_merge( $record, $updates );
            $records[ $index ]['id'] = $id;
            $records[ $index ]['created_at'] = $created_at;
            $records[ $index ]['updated_at'] = current_time( 'mysql' );
            unset( $records[ $index ]['_deleted'], $records[ $index ]['deleted_at'] );
            $changed = true;
            break;
        }

        if ( $changed ) {
            self::save_records( $collection, $records );
            self::log( sprintf( '%s record updated', $collection ), $updates['name'] ?? $updates['title'] ?? $id );
            return true;
        }

        return false;
    }

    /**
     * Clear all records in a collection.
     *
     * @param string $collection Collection key.
     * @return void
     */
    public static function clear_records( $collection ) {
        if ( ! self::is_collection( $collection ) ) {
            return;
        }
        self::save_records( $collection, [] );
        if ( 'activity_logs' !== sanitize_key( $collection ) ) {
            self::log( sprintf( '%s records deleted all', $collection ), 'all' );
        }
    }

    /**
     * Delete record.
     *
     * @param string $collection Collection key.
     * @param string $id Record ID.
     * @return bool
     */
    public static function delete_record( $collection, $id ) {
        $id = sanitize_text_field( $id );
        $records = self::get_records( $collection, true );
        $changed = false;

        foreach ( $records as $index => $record ) {
            if ( (string) ( $record['id'] ?? '' ) !== $id ) {
                continue;
            }

            $records[ $index ]['_deleted'] = true;
            $records[ $index ]['deleted_at'] = current_time( 'mysql' );
            $records[ $index ]['updated_at'] = current_time( 'mysql' );
            $records[ $index ]['status'] = $records[ $index ]['status'] ?? 'archived';
            $changed = true;
            break;
        }

        if ( $changed ) {
            self::save_records( $collection, $records );
            self::log( sprintf( '%s record archived', $collection ), $id );
            return true;
        }

        return false;
    }

    /**
     * Import CSV rows into a collection.
     *
     * @param string $collection Collection key.
     * @param array  $rows Rows.
     * @return int Count.
     */
    public static function import_records( $collection, array $rows ) {
        $count = 0;
        foreach ( $rows as $row ) {
            if ( empty( array_filter( $row ) ) ) {
                continue;
            }
            self::add_record( $collection, $row );
            $count++;
        }
        return $count;
    }

    /**
     * Get settings option.
     *
     * @param string $key Settings key.
     * @param array  $default Default value.
     * @return array<string,mixed>
     */
    public static function get_settings( $key, array $default = [] ) {
        $settings = get_option( 'codersly_erp_' . sanitize_key( $key ), $default );
        return is_array( $settings ) ? $settings : $default;
    }

    /**
     * Save settings option.
     *
     * @param string $key Settings key.
     * @param array  $settings Settings.
     * @return void
     */
    public static function save_settings( $key, array $settings ) {
        update_option( 'codersly_erp_' . sanitize_key( $key ), $settings, false );
        self::log( 'settings updated', $key );
    }

    /**
     * Add activity log.
     *
     * @param string $action Action.
     * @param string $details Details.
     * @return void
     */
    public static function log( $action, $details = '' ) {
        $logs = self::get_records( 'activity_logs' );
        array_unshift(
            $logs,
            [
                'id'         => wp_generate_uuid4(),
                'action'     => sanitize_text_field( $action ),
                'details'    => sanitize_text_field( $details ),
                'created_at' => current_time( 'mysql' ),
                'user_id'    => get_current_user_id(),
            ]
        );
        $logs = array_slice( $logs, 0, 100 );
        self::save_records( 'activity_logs', $logs );
    }
}
