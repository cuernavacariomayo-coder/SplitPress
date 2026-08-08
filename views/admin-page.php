<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap splitpress-wrap">
    <header class="splitpress-header">
        <h1 class="splitpress-title">Split<span>Press</span></h1>
        <p class="splitpress-subtitle"><?php _e( 'The premium migration and backup utility designed for huge WordPress sites.', 'splitpress' ); ?></p>
    </header>

    <div class="splitpress-grid">
        <!-- Export Card -->
        <div class="splitpress-card">
            <h2 class="card-title">📦 <?php _e( 'Export / Backup', 'splitpress' ); ?></h2>
            <p class="card-desc"><?php _e( 'Export your WordPress installation. You can choose to download the structure/database or your media files in segmented packages.', 'splitpress' ); ?></p>
            
            <div class="splitpress-settings">
                <label for="splitpress-chunk-limit">
                    <strong><?php _e( 'Max Media Package Size:', 'splitpress' ); ?></strong>
                </label>
                <div class="input-group">
                    <input type="number" id="splitpress-chunk-limit" value="200" min="50" max="1024" />
                    <span>MB</span>
                </div>
                <small><?php _e( 'Helps prevent memory and upload limit errors. Keep it between 100MB and 400MB.', 'splitpress' ); ?></small>
            </div>

            <div class="splitpress-actions">
                <button id="btn-export-db" class="button button-primary button-hero">
                    <?php _e( '1. Export Database &amp; Config (.wpsm)', 'splitpress' ); ?>
                </button>
                <button id="btn-export-media" class="button button-secondary button-hero">
                    <?php _e( '2. Export Segmented Media (ZIP)', 'splitpress' ); ?>
                </button>
            </div>

            <!-- Export Progress -->
            <div id="export-progress-container" class="splitpress-progress-box" style="display: none;">
                <h4 id="export-status"><?php _e( 'Preparing...', 'splitpress' ); ?></h4>
                <div class="progress-bar-bg">
                    <div id="export-progress-bar" class="progress-bar-fill" style="width: 0%;"></div>
                </div>
                <p id="export-files-count"></p>
                <div id="export-downloads-list" class="download-links-list"></div>
            </div>
        </div>

        <!-- Import Card -->
        <div class="splitpress-card">
            <h2 class="card-title">📥 <?php _e( 'Import / Restore', 'splitpress' ); ?></h2>
            <p class="card-desc"><?php _e( 'Restore a previously exported SplitPress backup. Upload the configuration package first, followed by the media ZIP archives.', 'splitpress' ); ?></p>
            
            <div id="splitpress-dropzone" class="splitpress-dropzone">
                <div class="dropzone-inner">
                    <span class="dashicons dashicons-cloud-upload"></span>
                    <h3><?php _e( 'Drag &amp; Drop Backup File Here', 'splitpress' ); ?></h3>
                    <p><?php _e( 'or click to browse your computer', 'splitpress' ); ?></p>
                    <input type="file" id="splitpress-file-input" style="display: none;" accept=".wpsm,.zip" />
                </div>
            </div>

            <!-- Import Progress -->
            <div id="import-progress-container" class="splitpress-progress-box" style="display: none;">
                <h4 id="import-status"><?php _e( 'Uploading...', 'splitpress' ); ?></h4>
                <div class="progress-bar-bg">
                    <div id="import-progress-bar" class="progress-bar-fill" style="width: 0%;"></div>
                </div>
                <p id="import-details"></p>
            </div>
        </div>
    </div>
</div>
