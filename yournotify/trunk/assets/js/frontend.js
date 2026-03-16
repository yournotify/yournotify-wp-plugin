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
		var name = ($form.find('input[name="name"]').val() || $form.find('.yournotify-subscribe__name-input').val() || '').trim();
		var email = ($form.find('input[name="email"]').val() || $form.find('.yournotify-subscribe__email-input').val() || '').trim();
		var tel = ($form.find('input[name="telephone"]').val() || $form.find('.yournotify-subscribe__telephone-input').val() || '').trim();
		var apiKey = ($form.find('input[name="api_key"]').val() || $form.find('.yournotify-subscribe__key-input').val() || '').trim();
		var listId = ($form.find('input[name="list_id"]').val() || $form.find('.yournotify-subscribe__list-input').val() || '').trim();

		var data = {
			action: 'yournotify_subscribe_submit',
			security: (window.YournotifyVars && YournotifyVars.nonce) ? YournotifyVars.nonce : ($form.find('input[name="_wpnonce"]').val() || ''),
			name: name,
			email: email,
			telephone: tel
		};
		if (apiKey) data.api_key = apiKey;
		if (listId) data.list_id = listId;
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

		var data = gatherData($form);
		if (!data.email) {
			renderMessage($notice, '<div class="alert alert-danger">Email is required.</div>', true);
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
				var msg = (resp.data && resp.data.message) ? resp.data.message : '<div class="alert alert-success">Subscribed successfully.</div>';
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

	// Submit intercept
	$(document).on('submit', '.yournotify-subscribe-form', handleSubmit);
	$(document).on('submit', 'form.yournotify-subscribe', handleSubmit);
	// Guard: prevent default click submits and route to handler
	$(document).on('click', '.yournotify-subscribe-form button[type="submit"], .yournotify-subscribe-form input[type="submit"], form.yournotify-subscribe button[type="submit"], form.yournotify-subscribe input[type="submit"]', function(e){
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
