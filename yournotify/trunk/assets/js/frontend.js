/**
 * Yournotify - frontend area.
 */
(function ($) {
	function ensureNotice($form) {
		var $notice = $form.find('.js-yournotify-frontend-notice');
		if (!$notice.length) {
			$notice = $('<div class="js-yournotify-frontend-notice"/>');
			var $submit = $form.find('button[type="submit"], input[type="submit"]').last();
			if ($submit.length) { $notice.insertAfter($submit); }
			else { $form.append($notice); }
		}
		return $notice;
	}

	function setSubmitting($btn, submitting) {
		if (!$btn || !$btn.length) return;
		if (submitting) {
			$btn.data('yn-text', $btn.is('input,button') ? ($btn.is('input') ? $btn.val() : $btn.text()) : '');
			if ($btn.is('input')) $btn.val(window.YournotifyVars && YournotifyVars.i18n ? YournotifyVars.i18n.loading : 'Submitting…');
			else $btn.text(window.YournotifyVars && YournotifyVars.i18n ? YournotifyVars.i18n.loading : 'Submitting…');
			$btn.prop('disabled', true).addClass('is-loading');
		} else {
			var original = $btn.data('yn-text');
			if (typeof original === 'string') { if ($btn.is('input')) $btn.val(original); else $btn.text(original); }
			$btn.prop('disabled', false).removeClass('is-loading');
		}
	}

	function gatherData($form) {
		var name = ($form.find('input[name="name"]').val() || '').trim();
		var email = ($form.find('input[name="email"]').val() || '').trim();
		var tel = ($form.find('input[name="telephone"]').val() || '').trim();
		var data = {
            action: 'yournotify_form_submit',
            _wpnonce: $form.find('input[name="_wpnonce"]').val() || '',
            form_id: $form.find('input[name="form_id"]').val() || '',
            yn_website: $form.find('input[name="yn_website"]').val() || '',
            name: name,
            email: email,
            telephone: tel
        };
		return data;
	}

	function renderMessage($notice, html, isError) {
		if (!$notice || !$notice.length) return;
		var cls = isError ? 'yn-error' : 'yn-success';
		$notice.removeClass('yn-error yn-success').addClass(cls).html(html);
	}

	function handleSubmit(e) {
		if (e) e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"], input[type="submit"]').first();
		var $notice = ensureNotice($form);
		renderMessage($notice, '');

		if ($btn.prop('disabled')) return false;
		if ($form[0].reportValidity && !$form[0].reportValidity()) return false;
		var data = gatherData($form);
		if (!data.email && !data.telephone) {
			renderMessage($notice, '<div class="alert alert-danger">Enter an email address or telephone number.</div>', true);
			return false;
		}

		setSubmitting($btn, true);

		$.ajax({
			url: (window.YournotifyVars && YournotifyVars.ajax_url) ? YournotifyVars.ajax_url : (window.ajaxurl || '/wp-admin/admin-ajax.php'),
			method: 'POST',
			data: data,
			dataType: 'json'
			}).done(function(resp){
			if (resp && resp.success) {
				var msg = (resp.data && resp.data.message) ? resp.data.message : 'Subscribed successfully.';
				$notice.removeClass('yn-error').addClass('yn-success').text(msg);
							try { $form[0].reset(); } catch(err){}
			} else {
			var errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : (window.YournotifyVars && window.YournotifyVars.i18n ? window.YournotifyVars.i18n.generic_error : 'Something went wrong. Please try again.');
				$notice.removeClass('yn-success').addClass('yn-error').text(errMsg);
			}
		}).fail(function(xhr){
			var err = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || ((window.YournotifyVars && window.YournotifyVars.i18n) ? window.YournotifyVars.i18n.generic_error : 'Something went wrong. Please try again.');
			$notice.removeClass('yn-success').addClass('yn-error').text(err);
		}).always(function(){
			setSubmitting($btn, false);
		});

		return false;
	}

	// Submit intercept
	$(document).on('submit', '.yournotify-subscribe-form', handleSubmit);
	// Guard: prevent default click submits and route to handler
	$(document).on('click', '.yournotify-subscribe-form button[type="submit"], .yournotify-subscribe-form input[type="submit"]', function(e){
		e.preventDefault();
		$(this).closest('form').trigger('submit');
		return false;
	});

		// Contact form: simpler generic serialize + AJAX
		function handleContactSubmit(e){
			if (e) e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"], input[type="submit"]').first();
			var $notice = ensureNotice($form);
			renderMessage($notice, '');

			setSubmitting($btn, true);

				var data = $form.serializeArray();
				// Do NOT override security; server maps _wpnonce -> security internally

			$.ajax({
				url: (window.YournotifyVars && window.YournotifyVars.ajax_url) ? window.YournotifyVars.ajax_url : (window.ajaxurl || '/wp-admin/admin-ajax.php'),
				method: 'POST',
				data: $.param(data),
				dataType: 'json'
			}).done(function(resp){
				if (resp && resp.success) {
					var msg = (resp.data && resp.data.message) ? resp.data.message : '<div class="alert alert-success">Message sent successfully.</div>';
					renderMessage($notice, msg, false);
					try { $form[0].reset(); } catch(err){}
				} else {
					var errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : (window.YournotifyVars && window.YournotifyVars.i18n ? window.YournotifyVars.i18n.generic_error : 'Something went wrong. Please try again.');
					renderMessage($notice, '<div class="alert alert-danger">'+ errMsg +'</div>', true);
				}
			}).fail(function(){
				var err = (window.YournotifyVars && window.YournotifyVars.i18n) ? window.YournotifyVars.i18n.generic_error : 'Something went wrong. Please try again.';
				renderMessage($notice, '<div class="alert alert-danger">'+ err +'</div>', true);
			}).always(function(){
				setSubmitting($btn, false);
			});

			return false;
		}

		$(document).on('submit', '.yournotify-contact-form', handleContactSubmit);
		$(document).on('click', '.yournotify-contact-form button[type="submit"], .yournotify-contact-form input[type="submit"]', function(e){
			e.preventDefault();
			$(this).closest('form').trigger('submit');
			return false;
		});

}(jQuery));
