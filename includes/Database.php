<?php
/**
 * Database schema and legacy data migration for Codersly ERP.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Owns the indexed operational-record table used by the Free plugin.
 * Configuration continues to use the WordPress Options API.
 */
final class Database {
    const SCHEMA_VERSION = '1.0.6.1';
    const SCHEMA_OPTION  = 'codersly_erp_db_schema_version';

    /** @var bool|null */
    private static $ready = null;

    /** @return string */
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'codersly_erp_records';
    }

    /** Install or upgrade the operational table. */
    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = self::table_name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            collection varchar(64) NOT NULL,
            record_id varchar(100) NOT NULL,
            status varchar(64) NOT NULL DEFAULT '',
            email varchar(190) NOT NULL DEFAULT '',
            reference_key varchar(100) NOT NULL DEFAULT '',
            record_date date DEFAULT NULL,
            data longtext NOT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            deleted_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY collection_record (collection,record_id),
            KEY collection_status (collection,status),
            KEY collection_date (collection,record_date),
            KEY email (email(100)),
            KEY reference_key (reference_key)
        ) {$charset};";

        dbDelta( $sql );
        self::$ready = null;
        if ( self::is_ready() ) {
            update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, false );
        }
    }

    /** @return bool */
    public static function is_ready() {
        if ( null !== self::$ready ) {
            return self::$ready;
        }
        global $wpdb;
        $table = self::table_name();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        self::$ready = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
        return self::$ready;
    }

    /**
     * Migrate legacy option arrays once, leaving the original options untouched
     * as rollback backups. Existing table rows always win.
     *
     * @param array<string,string> $collections Collection => option map.
     */
    public static function migrate_legacy_options( array $collections ) {
        if ( ! self::is_ready() ) {
            return;
        }
        global $wpdb;
        $table = self::table_name();

        foreach ( $collections as $collection => $option ) {
            $collection = sanitize_key( $collection );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM %i WHERE collection = %s',
                    $table,
                    $collection
                )
            );
            if ( $count > 0 ) {
                continue;
            }
            $rows = get_option( $option, [] );
            if ( ! is_array( $rows ) || empty( $rows ) ) {
                continue;
            }
            foreach ( $rows as $row ) {
                if ( is_array( $row ) ) {
                    DataStore::insert_db_record( $collection, $row );
                }
            }
        }
    }
}
