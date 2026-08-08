<?php
/**
 * Plugin Name: SplitPress
 * Plugin URI: https://github.com/medtoledo/splitpress
 * Description: A premium migration and backup tool for WordPress that splits large database and segmented media libraries into manageable chunks to prevent server timeouts and upload limits.
 * Version: 1.0.0
 * Author: Med Toledo
 * Author URI: https://medtoledo.com
 * License: GPL2
 * Text Domain: splitpress
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Define Constants
define( 'SPLITPRESS_VERSION', '1.0.0' );
define( 'SPLITPRESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SPLITPRESS_URL', plugin_dir_url( __FILE__ ) );

// Autoload Classes / Includes
require_once SPLITPRESS_PATH . 'includes/class-db-exporter.php';
require_once SPLITPRESS_PATH . 'includes/class-media-packer.php';
require_once SPLITPRESS_PATH . 'includes/class-unzipper.php';

class SplitPress {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Admin Menu Hook
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        // Enqueue Admin Scripts
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            __( 'SplitPress', 'splitpress' ),
            __( 'SplitPress', 'splitpress' ),
            'manage_options',
            'splitpress',
            array( $this, 'render_admin_page' ),
            'dashicons-randomize',
            95
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_splitpress' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'splitpress-admin-css',
            SPLITPRESS_URL . 'assets/css/admin.css',
            array(),
            SPLITPRESS_VERSION
        );

        wp_enqueue_script(
            'splitpress-admin-js',
            SPLITPRESS_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            SPLITPRESS_VERSION,
            true
        );

        // Localize Script with dynamic variables & nonces
        wp_localize_script( 'splitpress-admin-js', 'splitPressObj', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'splitpress_security' ),
            'strings'   => array(
                'error_generic'  => __( 'Something went wrong. Please try again.', 'splitpress' ),
                'zipping_media'  => __( 'Packaging media folder... Part ', 'splitpress' ),
                'db_exporting'   => __( 'Exporting database...', 'splitpress' ),
                'restoring_db'   => __( 'Restoring database...', 'splitpress' ),
                'restoring_zip'  => __( 'Extracting media package...', 'splitpress' ),
                'done'           => __( 'Finished successfully!', 'splitpress' )
            )
        ) );
    }

    public function render_admin_page() {
        include SPLITPRESS_PATH . 'views/admin-page.php';
    }
}

// Initialize Plugin
add_action( 'plugins_loaded', array( 'SplitPress', 'get_instance' ) );
