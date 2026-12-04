(function ($) {
    'use strict';

    $(document).on('click', '.fh-select-media', function (event) {
        event.preventDefault();

        var $field = $(this).closest('.fh-media-field');
        var frame = wp.media({
            title: 'Pilih foto',
            button: { text: 'Gunakan foto ini' },
            library: { type: 'image' },
            multiple: false
        });

        frame.on('select', function () {
            var image = frame.state().get('selection').first().toJSON();
            var preview = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;

            $field.find('input[type="hidden"]').val(image.id);
            $field.find('.fh-media-preview').attr('src', preview).prop('hidden', false);
            $field.find('.fh-remove-media').prop('hidden', false);
        });

        frame.open();
    });

    $(document).on('click', '.fh-remove-media', function (event) {
        event.preventDefault();

        var $field = $(this).closest('.fh-media-field');
        $field.find('input[type="hidden"]').val('');
        $field.find('.fh-media-preview').attr('src', '').prop('hidden', true);
        $(this).prop('hidden', true);
    });
}(jQuery));
