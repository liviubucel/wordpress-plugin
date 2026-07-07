/**
 * Admin JavaScript for Hosting Solution plugin
 */
jQuery(document).ready(function($) {
    // Media uploader for custom logo
    $('#zebrabyte-hs-upload-logo-btn').on('click', function(e) {
        e.preventDefault();
        
        // If the media frame already exists, reopen it.
        var custom_uploader = wp.media({
            title: 'Choose Logo',
            button: {
                text: 'Use Image'
            },
            multiple: false
        }).on('select', function() {
            var attachment = custom_uploader.state().get('selection').first().toJSON();
            $('#zebrabyte-hs-custom-logo-url').val(attachment.url);
            $('#zebrabyte-hs-logo-preview').attr('src', attachment.url).show();
        }).open();
    });

    $('#zebrabyte-hs-remove-logo-btn').on('click', function(e) {
        e.preventDefault();
        $('#zebrabyte-hs-custom-logo-url').val('');
        $('#zebrabyte-hs-logo-preview').attr('src', '').hide();
    });
}); 