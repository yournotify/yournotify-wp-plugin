(function ($) {
    'use strict';
    $(document).on('submit', 'form.yournotify-form', function (event) {
        event.preventDefault();
        var form = this, $form = $(form), $button = $form.find('button[type="submit"]').first();
        if ($button.prop('disabled') || (form.reportValidity && !form.reportValidity())) return false;
        var $notice = $form.find('.js-yournotify-frontend-notice');
        var original = $button.text();
        var data = $form.serializeArray();
        $button.prop('disabled', true).text('Submitting…');
        $notice.removeClass('yn-success yn-error').text('');
        $.ajax({url: window.YournotifyVars ? YournotifyVars.ajax_url : '/wp-admin/admin-ajax.php', method: 'POST', data: $.param(data), dataType: 'json'})
        .done(function (response) {
            var success = response && response.success;
            var message = response && response.data && response.data.message;
            $notice.addClass(success ? 'yn-success' : 'yn-error').text(message || 'Unable to submit this form. Please try again.');
            if (success) form.reset();
        }).fail(function (xhr) {
            $notice.addClass('yn-error').text((xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Unable to submit this form. Please try again.');
        }).always(function () { $button.prop('disabled', false).text(original); });
        return false;
    });
}(jQuery));
