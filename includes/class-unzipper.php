<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SplitPress_Unzipper {

    public static function init() {
        add_action( 'wp_ajax_splitpress_import_file', array( __CLASS__, 'ajax_import_file' ) );
    }

    public static function ajax_import_file() {
        check_ajax_referer( 'splitpress_security', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'splitpress' ) ) );
        }

        if ( empty( $_FILES['backup_file'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file uploaded.', 'splitpress' ) ) );
        }

        $file = $_FILES['backup_file'];
        $filename = sanitize_file_name( $file['name'] );
        $tmp_name = $file['tmp_name'];

        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/splitpress-temp';

        if ( ! file_exists( $temp_dir ) ) {
            wp_mkdir_p( $temp_dir );
        }

        $dest_path = $temp_dir . '/' . $filename;

        if ( ! move_uploaded_file( $tmp_name, $dest_path ) ) {
            wp_send_json_error( array( 'message' => __( 'Failed to save uploaded file.', 'splitpress' ) ) );
        }

        $ext = pathinfo( $filename, PATHINFO_EXTENSION );

        if ( 'wpsm' === $ext ) {
            // Restore DB & configuration
            $result = self::restore_config_package( $dest_path );
            unlink( $dest_path ); // clean file

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }

            wp_send_json_success( array(
                'message' => __( 'Database restored successfully!', 'splitpress' ),
                'type'    => 'config'
            ) );

        } elseif ( 'zip' === $ext ) {
            // Restore media
            $result = self::restore_media_package( $dest_path );
            unlink( $dest_path ); // clean file

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }

            wp_send_json_success( array(
                'message' => __( 'Media extracted successfully!', 'splitpress' ),
                'type'    => 'media'
            ) );
        } else {
            unlink( $dest_path );
            wp_send_json_error( array( 'message' => __( 'Unsupported file format.', 'splitpress' ) ) );
        }
    }

    private static function restore_config_package( $filepath ) {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/splitpress-temp';

        $zip = new ZipArchive();
        if ( $zip->open( $filepath ) !== TRUE ) {
            return new WP_Error( 'zip_error', __( 'Cannot open configuration package.', 'splitpress' ) );
        }

        // Extract files inside temp folder
        $zip->extractTo( $temp_dir, array( 'database.sql', 'metadata.json' ) );
        $zip->close();

        $sql_path = $temp_dir . '/database.sql';
        $meta_path = $temp_dir . '/metadata.json';

        if ( ! file_exists( $sql_path ) ) {
            return new WP_Error( 'missing_db', __( 'Database dump missing from package.', 'splitpress' ) );
        }

        // Import SQL
        $imported = self::import_sql_file( $sql_path );

        // Clean temp files
        unlink( $sql_path );
        if ( file_exists( $meta_path ) ) {
            unlink( $meta_path );
        }

        if ( is_wp_error( $imported ) ) {
            return $imported;
        }

        return true;
    }

    private static function restore_media_package( $filepath ) {
        $upload_dir = wp_upload_dir();
        $dest_dir = $upload_dir['basedir']; // Restore directly inside /wp-content/uploads

        $zip = new ZipArchive();
        if ( $zip->open( $filepath ) !== TRUE ) {
            return new WP_Error( 'zip_error', __( 'Cannot open media package.', 'splitpress' ) );
        }

        $zip->extractTo( $dest_dir );
        $zip->close();

        return true;
    }

    private static function import_sql_file( $sql_path ) {
        global $wpdb;

        $handle = fopen( $sql_path, 'r' );
        if ( ! $handle ) {
            return new WP_Error( 'file_error', __( 'Cannot read database dump.', 'splitpress' ) );
        }

        $query = '';
        while ( ( $line = fgets( $handle ) ) !== false ) {
            // Skip comments and empty lines
            if ( '' === trim( $line ) || '--' === substr( trim( $line ), 0, 2 ) ) {
                continue;
            }

            $query .= $line;

            // Execute query if line ends with semicolon
            if ( ';' === substr( trim( $line ), -1 ) ) {
                $wpdb->query( $query );
                $query = '';
            }
        }

        fclose( $handle );
        return true;
    }
}

SplitPress_Unzipper::init();
