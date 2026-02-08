/**
 * WP Auto Social Share - Admin JavaScript
 */
(function($) {
    'use strict';

    $(document).ready(function() {

        // Toggle password visibility for token fields
        $('input[type="password"]').each(function() {
            var $input = $(this);
            var $toggle = $('<button type="button" class="button button-secondary" style="margin-left: 5px;">Show</button>');

            $toggle.on('click', function() {
                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $toggle.text('Hide');
                } else {
                    $input.attr('type', 'password');
                    $toggle.text('Show');
                }
            });

            $input.after($toggle);
        });

        // Auto-scroll log viewer to bottom
        var $logViewer = $('.wpass-log-viewer');
        if ($logViewer.length) {
            $logViewer.scrollTop($logViewer[0].scrollHeight);
        }

        // Confirm before clearing log
        $('[data-confirm]').on('click', function(e) {
            if (!confirm($(this).data('confirm'))) {
                e.preventDefault();
            }
        });

        // Caption template preview
        var $captionTemplate = $('textarea[name="wpass_caption_template"]');
        if ($captionTemplate.length) {
            var $preview = $('<div class="wpass-caption-preview" style="margin-top: 10px; padding: 10px; background: #f0f0f1; border-radius: 3px;"><strong>Preview:</strong> <span></span></div>');
            $captionTemplate.after($preview);

            function updatePreview() {
                var template = $captionTemplate.val();
                var preview = template
                    .replace(/{title}/g, 'My Awesome Blog Post')
                    .replace(/{link}/g, 'https://example.com/my-post')
                    .replace(/{excerpt}/g, 'This is a preview excerpt of the blog post...');
                $preview.find('span').text(preview);
            }

            $captionTemplate.on('input', updatePreview);
            updatePreview();
        }
    });

})(jQuery);
