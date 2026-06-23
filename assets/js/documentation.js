+function ($) {
    'use strict';

    function highlightDocumentation() {
        var $container = $('.monitoring-documentation-field .plugin-details-content');

        if (!$container.length) {
            return;
        }

        $container.find('pre').addClass('prettyprint');

        if (typeof prettyPrint === 'function') {
            prettyPrint(null, $container.get(0));
        }
    }

    $(document).ready(function () {
        highlightDocumentation();
    });

    $(document).on('click', '.form-tabs .nav-tabs a', function () {
        window.setTimeout(highlightDocumentation, 50);
    });
}(window.jQuery);
