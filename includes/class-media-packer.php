<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SplitPress_Media_Packer {

    public static function init() {
        add_action( 'wp_ajax_splitpress_scan_media', array( __CLASS__, 'ajax_scan_media' ) );
        add_action( 'wp_ajax_splitpress_zip_media_chunk', array( __CLASS__, 'ajax_zip_media_chunk' ) );
    }

    public static function ajax_scan_media() {
        check_ajax_referer( 'splitpress_security', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'splitpress' ) ) );
        }

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir']; // Path to /wp-content/uploads
        
        $temp_dir = $upload_dir['basedir'] . '/splitpress-temp';
        if ( ! file_exists( $temp_dir ) ) {
            wp_mkdir_p( $temp_dir );
        }

        $files = self::scan_directory_recursive( $target_dir );

        // Save list of files to JSON state
        $state_file = $temp_dir . '/media_scan_state.json';
        file_put_contents( $state_file, json_encode( $files ) );

        wp_send_json_success( array(
            'total_files' => count( $files ),
            'total_size'  => array_sum( array_column( $files, 'size' ) )
        ) );
    }

    public static function ajax_zip_media_chunk() {
        check_ajax_referer( 'splitpress_security', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'splitpress' ) ) );
        }

        $start_index = isset( $_POST['start_index'] ) ? intval( $_POST['start_index'] ) : 0;
        $chunk_limit_mb = isset( $_POST['chunk_limit'] ) ? intval( $_POST['chunk_limit'] ) : 200;
        $chunk_limit_bytes = $chunk_limit_mb * 1024 * 1024;

        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/splitpress-temp';
        $state_file = $temp_dir . '/media_scan_state.json';

        if ( ! file_exists( $state_file ) ) {
            wp_send_json_error( array( 'message' => __( 'Scan state missing. Please scan first.', 'splitpress' ) ) );
        }

        $files = json_decode( file_get_contents( $state_file ), true );
        $total_files = count( $files );

        if ( $start_index >= $total_files ) {
            wp_send_json_success( array( 'done' => true ) );
        }

        $part_number = isset( $_POST['part_number'] ) ? intval( $_POST['part_number'] ) : 1;
        $zip_filename = 'splitpress_media_part_' . $part_number . '_' . time() . '.zip';
        $zip_filepath = $temp_dir . '/' . $zip_filename;

        $zip = new ZipArchive();
        if ( $zip->open( $zip_filepath, ZipArchive::CREATE ) !== TRUE ) {
            wp_send_json_error( array( 'message' => __( 'Cannot create ZIP package.', 'splitpress' ) ) );
        }

        $current_size = 0;
        $next_index = $start_index;

        for ( $i = $start_index; $i < $total_files; $i++ ) {
            $file_info = $files[$i];
            $absolute_path = $file_info['abs'];
            $relative_path = $file_info['rel'];
            $file_size = $file_info['size'];

            if ( file_exists( $absolute_path ) ) {
                $zip->addFile( $absolute_path, $relative_path );
                $current_size += $file_size;
            }

            $next_index = $i + 1;

            // Break loop if chunk size is exceeded
            if ( $current_size >= $chunk_limit_bytes ) {
                break;
            }
        }

        $zip->close();

        $done = ( $next_index >= $total_files );

        wp_send_json_success( array(
            'done'         => $done,
            'next_index'   => $next_index,
            'download_url' => content_url( '/uploads/splitpress-temp/' . $zip_filename ),
            'filename'     => $zip_filename,
            'size'         => filesize( $zip_filepath )
        ) );
    }

    private static function scan_directory_recursive( $dir ) {
        $result = array();
        $root_dir = wp_upload_dir()['basedir'];

        if ( ! file_exists( $dir ) ) {
            return $result;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ( $iterator as $file ) {
            // Exclude the splitpress-temp folder to prevent zipping backup cache files
            if ( strpos( $file->getPathname(), 'splitpress-temp' ) !== false ) {
                continue;
            }

            if ( $file->isFile() ) {
                $abs_path = $file->getPathname();
                // Get relative path within uploads folder
                $rel_path = ltrim( str_replace( $root_dir, '', $abs_path ), DIRECTORY_SEPARATOR );
                
                $result[] = array(
                    'abs'  => $abs_path,
                    'rel'  => str_replace( '\\', '/', $rel_path ), // standard slashes for zip compatibility
                    'size' => $file->getSize()
                );
            }
        }

        return $result;
    }
}

SplitPress_Media_Packer::init();
