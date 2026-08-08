<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SplitPress_DB_Exporter {

    public static function init() {
        add_action( 'wp_ajax_splitpress_export_db', array( __CLASS__, 'ajax_export_db' ) );
    }

    public static function ajax_export_db() {
        check_ajax_referer( 'splitpress_security', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'splitpress' ) ) );
        }

        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/splitpress-temp';

        if ( ! file_exists( $temp_dir ) ) {
            wp_mkdir_p( $temp_dir );
        }

        // Clean old files in temp
        self::clean_temp_dir( $temp_dir );

        $sql_filename = 'splitpress_db_' . time() . '.sql';
        $sql_filepath = $temp_dir . '/' . $sql_filename;

        $exported = self::export_database( $sql_filepath );

        if ( is_wp_error( $exported ) ) {
            wp_send_json_error( array( 'message' => $exported->get_error_message() ) );
        }

        // Compress SQL file to ZIP
        $zip_filename = 'splitpress_config_' . time() . '.wpsm';
        $zip_filepath = $temp_dir . '/' . $zip_filename;

        $zip = new ZipArchive();
        if ( $zip->open( $zip_filepath, ZipArchive::CREATE ) === TRUE ) {
            $zip->addFile( $sql_filepath, 'database.sql' );
            
            // Add metadata json (active plugins/themes list)
            $metadata = array(
                'site_url'       => site_url(),
                'active_plugins' => get_option( 'active_plugins' ),
                'template'       => get_option( 'template' ),
                'stylesheet'     => get_option( 'stylesheet' ),
                'db_prefix'      => $GLOBALS['wpdb']->prefix,
                'created_at'     => current_time( 'mysql' )
            );
            $zip->addFromString( 'metadata.json', json_encode( $metadata, JSON_PRETTY_PRINT ) );
            $zip->close();
            
            // Remove raw sql
            unlink( $sql_filepath );

            wp_send_json_success( array(
                'download_url' => content_url( '/uploads/splitpress-temp/' . $zip_filename ),
                'filename'     => $zip_filename
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to create ZIP package.', 'splitpress' ) ) );
        }
    }

    private static function export_database( $filepath ) {
        global $wpdb;

        $handle = fopen( $filepath, 'w' );
        if ( ! $handle ) {
            return new WP_Error( 'file_error', __( 'Cannot write to temporary directory.', 'splitpress' ) );
        }

        fwrite( $handle, "-- SplitPress SQL Dump\n" );
        fwrite( $handle, "-- Created: " . current_time( 'mysql' ) . "\n\n" );
        fwrite( $handle, "SET FOREIGN_KEY_CHECKS=0;\n\n" );

        $tables = $wpdb->get_col( "SHOW TABLES" );

        foreach ( $tables as $table ) {
            // Write Drop Table Statement
            fwrite( $handle, "DROP TABLE IF EXISTS `$table`;\n" );

            // Write Create Table Statement
            $create_table = $wpdb->get_row( "SHOW CREATE TABLE `$table`", ARRAY_N );
            fwrite( $handle, $create_table[1] . ";\n\n" );

            // Query rows in chunks of 500 to avoid out-of-memory errors
            $offset = 0;
            $limit = 500;

            while ( true ) {
                $rows = $wpdb->get_results( "SELECT * FROM `$table` LIMIT $offset, $limit", ARRAY_A );
                if ( empty( $rows ) ) {
                    break;
                }

                foreach ( $rows as $row ) {
                    $fields = array();
                    foreach ( $row as $key => $value ) {
                        if ( is_null( $value ) ) {
                            $fields[] = 'NULL';
                        } else {
                            $fields[] = "'" . esc_sql( $value ) . "'";
                        }
                    }
                    fwrite( $handle, "INSERT INTO `$table` VALUES (" . implode( ',', $fields ) . ");\n" );
                }

                $offset += $limit;
            }
            fwrite( $handle, "\n" );
        }

        fwrite( $handle, "SET FOREIGN_KEY_CHECKS=1;\n" );
        fclose( $handle );

        return true;
    }

    private static function clean_temp_dir( $dir ) {
        $files = glob( $dir . '/*' );
        foreach ( $files as $file ) {
            if ( is_file( $file ) && ( time() - filemtime( $file ) > 3600 ) ) {
                unlink( $file );
            }
        }
    }
}

SplitPress_DB_Exporter::init();
