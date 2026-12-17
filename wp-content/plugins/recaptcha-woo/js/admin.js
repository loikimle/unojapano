/* Settings page: show / hide sections */
(function() {
    function toggle(buttonId, contentId, arrowSuffix) {
        var button = document.getElementById(buttonId);
        var content = document.getElementById(contentId);
        if (!button || !content) {
            return;
        }
        button.addEventListener('click', function(e) {
            e.preventDefault();
            var arrow = button.querySelector('.dashicons');
            var show = content.style.display === 'none';
            content.style.display = show ? 'block' : 'none';
            if (arrow) {
                arrow.className = 'dashicons dashicons-arrow-' + (show ? 'up' : 'down') + arrowSuffix;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggle('rcfwc-wpconfig-toggle', 'rcfwc-wpconfig-details', '-alt2');
        toggle('toggleButtonSkipMethods', 'toggleContentSkipMethods', '');
        toggle('toggleButtonOtherSettings', 'toggleContentOtherSettings', '');
    });
})();
