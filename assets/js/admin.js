jQuery(document).ready(function($) {
    
    // ==========================================
    // EXPORT LOGIC
    // ==========================================
    
    $('#btn-export-db').on('click', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.prop('disabled', true).text(splitPressObj.strings.db_exporting);
        
        $('#export-progress-container').show();
        $('#export-status').text(splitPressObj.strings.db_exporting);
        $('#export-progress-bar').css('width', '50%');
        $('#export-downloads-list').empty();
        $('#export-files-count').empty();

        $.ajax({
            url: splitPressObj.ajax_url,
            type: 'POST',
            data: {
                action: 'splitpress_export_db',
                nonce: splitPressObj.nonce
            },
            success: function(response) {
                $btn.prop('disabled', false).text(originalText);
                if (response.success) {
                    $('#export-progress-bar').css('width', '100%');
                    $('#export-status').text(splitPressObj.strings.done);
                    
                    var downloadHtml = '<a href="' + response.data.download_url + '" class="download-link-btn" download>' + 
                                       '📥 ' + response.data.filename + ' (Config &amp; DB)</a>';
                    $('#export-downloads-list').html(downloadHtml);
                } else {
                    alert(response.data.message || splitPressObj.strings.error_generic);
                    resetExportUI();
                }
            },
            error: function() {
                $btn.prop('disabled', false).text(originalText);
                alert(splitPressObj.strings.error_generic);
                resetExportUI();
            }
        });
    });

    $('#btn-export-media').on('click', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var originalText = $btn.text();
        var chunkLimit = parseInt($('#splitpress-chunk-limit').val()) || 200;

        $btn.prop('disabled', true).text('Scanning media...');
        $('#export-progress-container').show();
        $('#export-status').text('Scanning media library...');
        $('#export-progress-bar').css('width', '10%');
        $('#export-downloads-list').empty();
        $('#export-files-count').empty();

        // Step 1: Scan
        $.ajax({
            url: splitPressObj.ajax_url,
            type: 'POST',
            data: {
                action: 'splitpress_scan_media',
                nonce: splitPressObj.nonce
            },
            success: function(response) {
                if (response.success) {
                    var totalFiles = response.data.total_files;
                    var totalSize = (response.data.total_size / (1024 * 1024)).toFixed(2);
                    
                    $('#export-files-count').text('Found ' + totalFiles + ' files (' + totalSize + ' MB)');
                    
                    if (totalFiles === 0) {
                        $('#export-progress-bar').css('width', '100%');
                        $('#export-status').text('No media files found to pack.');
                        $btn.prop('disabled', false).text(originalText);
                        return;
                    }

                    // Step 2: Zip in chunks
                    zipMediaChunk(0, 1, totalFiles, chunkLimit, $btn, originalText);
                } else {
                    alert(response.data.message || splitPressObj.strings.error_generic);
                    resetExportUI();
                    $btn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert(splitPressObj.strings.error_generic);
                resetExportUI();
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    function zipMediaChunk(startIndex, partNumber, totalFiles, chunkLimit, $btn, originalText) {
        $('#export-status').text(splitPressObj.strings.zipping_media + partNumber + '...');
        
        var percent = Math.min(100, Math.round((startIndex / totalFiles) * 100));
        $('#export-progress-bar').css('width', percent + '%');

        $.ajax({
            url: splitPressObj.ajax_url,
            type: 'POST',
            data: {
                action: 'splitpress_zip_media_chunk',
                nonce: splitPressObj.nonce,
                start_index: startIndex,
                part_number: partNumber,
                chunk_limit: chunkLimit
            },
            success: function(response) {
                if (response.success) {
                    if (response.data.done) {
                        $('#export-progress-bar').css('width', '100%');
                        $('#export-status').text(splitPressObj.strings.done);
                        $btn.prop('disabled', false).text(originalText);
                    } else {
                        // Append download button
                        var sizeMb = (response.data.size / (1024 * 1024)).toFixed(2);
                        var downloadHtml = '<a href="' + response.data.download_url + '" class="download-link-btn" download>' + 
                                           '📦 Download Media Part ' + partNumber + ' (' + sizeMb + ' MB)</a>';
                        $('#export-downloads-list').append(downloadHtml);

                        // Trigger next chunk
                        zipMediaChunk(response.data.next_index, partNumber + 1, totalFiles, chunkLimit, $btn, originalText);
                    }
                } else {
                    alert(response.data.message || splitPressObj.strings.error_generic);
                    resetExportUI();
                    $btn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert(splitPressObj.strings.error_generic);
                resetExportUI();
                $btn.prop('disabled', false).text(originalText);
            }
        });
    }

    function resetExportUI() {
        $('#export-progress-container').hide();
        $('#export-progress-bar').css('width', '0%');
    }

    // ==========================================
    // IMPORT LOGIC
    // ==========================================

    var $dropzone = $('#splitpress-dropzone');
    var $fileInput = $('#splitpress-file-input');

    $dropzone.on('click', function() {
        $fileInput.click();
    });

    $dropzone.on('dragover', function(e) {
        e.preventDefault();
        $dropzone.addClass('dragover');
    });

    $dropzone.on('dragleave drop', function(e) {
        e.preventDefault();
        $dropzone.removeClass('dragover');
    });

    $dropzone.on('drop', function(e) {
        var files = e.originalEvent.dataTransfer.files;
        if (files.length) {
            handleFileUpload(files[0]);
        }
    });

    $fileInput.on('change', function() {
        var files = this.files;
        if (files.length) {
            handleFileUpload(files[0]);
        }
    });

    function handleFileUpload(file) {
        $('#import-progress-container').show();
        $('#import-status').text('Uploading: ' + file.name);
        $('#import-progress-bar').css('width', '0%');
        $('#import-details').empty();

        var formData = new FormData();
        formData.append('action', 'splitpress_import_file');
        formData.append('nonce', splitPressObj.nonce);
        formData.append('backup_file', file);

        $.ajax({
            url: splitPressObj.ajax_url,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var percent = Math.round((e.loaded / e.total) * 100);
                        $('#import-progress-bar').css('width', percent + '%');
                        if (percent === 100) {
                            $('#import-status').text('Processing package...');
                        }
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    $('#import-status').text(splitPressObj.strings.done);
                    $('#import-progress-bar').css('width', '100%');
                    $('#import-details').html('<span style="color:#00ffcc; font-weight:bold;">✔ ' + response.data.message + '</span>');
                } else {
                    $('#import-status').text('Error during import');
                    $('#import-details').html('<span style="color:#ff3366;">✘ ' + (response.data.message || splitPressObj.strings.error_generic) + '</span>');
                }
            },
            error: function() {
                $('#import-status').text('Upload failed');
                $('#import-details').html('<span style="color:#ff3366;">✘ ' + splitPressObj.strings.error_generic + '</span>');
            }
        });
    }
});
