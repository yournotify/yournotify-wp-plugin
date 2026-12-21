(function ($) {
    'use strict';
    $(document).on('submit', 'form.yournotify-form', function (event) {
        event.preventDefault();
        var form = this, $form = $(form), $button = $form.find('button[type="submit"]').first();
        if ($button.prop('disabled') || (form.reportValidity && !form.reportValidity())) return false;
        var $notice = $form.find('.js-yournotify-frontend-notice');
        var original = $button.text();
        var request = $form.find('[name="yn_request"]');
        if (!request.length) { request=$('<input>',{type:'hidden',name:'yn_request'}).appendTo($form); }
        if (!request.val()) request.val(window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36)+'-'+Math.random().toString(36).slice(2)+'-'+Math.random().toString(36).slice(2));
        var data = $form.serializeArray();
        $button.prop('disabled', true).text('Submitting…');
        $notice.removeClass('yn-success yn-error').text('');
        $.ajax({url: window.YournotifyVars ? YournotifyVars.ajax_url : '/wp-admin/admin-ajax.php', method: 'POST', data: $.param(data), dataType: 'json'})
        .done(function (response) {
            var success = response && response.success;
            var message = response && response.data && response.data.message;
            $notice.addClass(success ? 'yn-success' : 'yn-error').text(message || 'Unable to submit this form. Please try again.');
            if (success) { document.dispatchEvent(new CustomEvent('yournotify:success', {detail: {formId: String($form.find('[name="form_id"]').val() || '')}})); form.reset(); request.val(''); }
        }).fail(function (xhr) {
            $notice.addClass('yn-error').text((xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Unable to submit this form. Please try again.');
        }).always(function () { $button.prop('disabled', false).text(original); });
        return false;
    });
}(jQuery));

// Searchable multiple-choice dropdowns retain native checkbox semantics.
document.querySelectorAll('.yn-multiselect').forEach(field=>{
 const options=field.querySelector('.yn-choice-options'),boxes=[...options.querySelectorAll('input[type="checkbox"]')],count=field.querySelector('.yn-choice-count');
 const search=document.createElement('input');search.type='search';search.className='yn-choice-search';search.placeholder='Filter options';search.setAttribute('aria-label','Filter '+field.querySelector('legend').textContent.replace('*','').trim());options.before(search);
 search.addEventListener('input',()=>{const q=search.value.trim().toLocaleLowerCase();boxes.forEach(box=>{box.closest('label').hidden=!box.closest('label').textContent.toLocaleLowerCase().includes(q);});});
 const update=()=>{const selected=boxes.filter(b=>b.checked);count.textContent=selected.length?'('+selected.length+' selected)':'';if(boxes[0])boxes[0].setCustomValidity(field.dataset.required==='1'&&!selected.length?'Choose at least one option.':'');};
 boxes.forEach(box=>box.addEventListener('change',update));if(boxes[0])boxes[0].addEventListener('invalid',()=>{field.querySelector('details').open=true;search.value='';boxes.forEach(b=>b.closest('label').hidden=false);});field.closest('form')?.addEventListener('reset',()=>setTimeout(update,0));update();
});
