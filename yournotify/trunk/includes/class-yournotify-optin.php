<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/class-yournotify-forms.php';

/** Every public subscriber form must select a saved, active form explicitly. */
add_action('init', function () {
    add_shortcode('yournotify_form', 'yournotify_render_subscriber_form');
});

function yournotify_render_subscriber_form($atts = [], $content = null, $tag = 'yournotify_form') {
    $atts = is_array($atts) ? $atts : [];
    $saved = Yournotify_Forms::get($atts['id'] ?? '');
    $fields = $saved ? Yournotify_Forms::fields($saved) : [];
    if (!$saved || !$saved['active'] || !$fields) return '<p class="yournotify-form-unavailable">' . esc_html__('This subscription form is currently unavailable.', 'yournotify') . '</p>';
    $form_id = (int) $saved['id'];
    static $instance_number = 0;
    $instance = 'yournotify-form-' . ++$instance_number . '-';
    $html = '<form method="post" class="yournotify-subscribe-form" onsubmit="return false" aria-label="' . esc_attr($saved['name']) . '">';
    foreach (['action' => 'yournotify_form_submit', '_wpnonce' => wp_create_nonce('yournotify_form:' . $form_id), 'form_id' => $form_id] as $name => $value) $html .= '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
    $html .= '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input name="yn_website" tabindex="-1" autocomplete="off" value=""></label></div>';
    foreach ($fields as $name => $field) {
        if (!$field['active']) continue;
        $html .= '<p class="yn-field yn-' . esc_attr($name) . '"><label for="' . esc_attr($instance . $name) . '">' . esc_html($field['label']) . ($field['required'] ? ' <span aria-hidden="true" style="display:inline">*</span>' : '') . '</label><input id="' . esc_attr($instance . $name) . '" type="' . esc_attr($field['type']) . '" name="' . esc_attr($name) . '" autocomplete="' . esc_attr($name === 'telephone' ? 'tel' : $name) . '" placeholder="' . esc_attr($field['placeholder']) . '" maxlength="' . ($name === 'name' ? '200' : ($name === 'telephone' ? '50' : '254')) . '"' . ($field['required'] ? ' required' : '') . '></p>';
    }
    $html .= '<p class="yn-actions"><button type="submit">' . esc_html($saved['button_text']) . '</button></p><div class="js-yournotify-frontend-notice" role="status" aria-live="polite"></div></form>';
    return $html;
}

/** Resolve the destination and field rules exclusively from the selected saved form. */
function yournotify_prepare_subscription($post) {
    foreach ($post as $value) if (!is_scalar($value)) return new WP_Error('invalid_fields', 'Please enter a single value in each field.');
    $raw_id = (string) ($post['form_id'] ?? '');
    if (!preg_match('/^[1-9][0-9]*$/', $raw_id)) return new WP_Error('invalid_form', 'This subscription form is unavailable.');
    $id = (int) $raw_id;
    $saved = Yournotify_Forms::get($raw_id);
    if (!$saved || !$saved['active']) return new WP_Error('invalid_form', 'This subscription form is unavailable.');
    if (!wp_verify_nonce($post['_wpnonce'] ?? '', 'yournotify_form:' . $id)) return new WP_Error('nonce', 'Please refresh the page and try again.');
    if (!empty($post['yn_website'])) return new WP_Error('spam', 'Unable to submit this form.');
    $fields = Yournotify_Forms::fields($saved);
    if (!$fields) return new WP_Error('configuration', 'This form has no configured fields.');
    $contact = [];
    foreach ($fields as $name => $field) {
        if (!$field['active']) continue;
        $value = trim((string) ($post[$name] ?? ''));
        if ($field['required'] && $value === '') return new WP_Error($name, sprintf('%s is required.', $field['label']));
        if ($name === 'email' && $value !== '' && !is_email($value)) return new WP_Error('email', 'Please enter a valid email address.');
        if ($name === 'telephone' && $value !== '' && (strlen($value) > 50 || !preg_match('/^[+0-9()\s.\-]+$/', $value) || !preg_match('/[0-9]{3}/', preg_replace('/[^0-9]/', '', $value)))) return new WP_Error('telephone', 'Please enter a valid telephone number.');
        if ($name === 'name' && mb_strlen($value) > 200) return new WP_Error('name', 'Please enter a name up to 200 characters.');
        if ($value !== '') $contact[$name] = $name === 'email' ? sanitize_email($value) : sanitize_text_field($value);
    }
    if (empty($contact['email']) && empty($contact['telephone'])) return new WP_Error('contact', 'Please enter an email address or telephone number.');
    $key = (string) get_option('yournotify_api_key', '');
    $list = $saved['list_id'];
    if ($key === '' || !preg_match('/^[1-9][0-9]{0,9}$/', $list)) return new WP_Error('configuration', 'Subscriptions are temporarily unavailable. Please contact the website team.');
    return ['form_id' => $id, 'list_id' => $list, 'api_key' => $key, 'contact' => $contact, 'message' => $saved['success_message']];
}

/** Additive import preserves memberships in other lists when someone uses another form. */
function yournotify_send_subscription($submission) {
    $list = Yournotify_API::request('lists/' . rawurlencode($submission['list_id']), 'GET', null, $submission['api_key']);
    if (is_wp_error($list) || !Yournotify_API::is_success($list) || ($list['_http_status'] ?? 500) < 200 || ($list['_http_status'] ?? 500) >= 300) return new WP_Error('list_unavailable', 'We could not connect this form to its mailing list. Please try again later.');
    $result = Yournotify_API::request('contacts/import', 'POST', ['category' => 'contacts', 'target_mode' => 'existing', 'csv' => [$submission['contact']], 'lists' => [(int) $submission['list_id']]], $submission['api_key']);
    if (is_wp_error($result)) return new WP_Error('upstream', 'We could not complete your subscription. Please try again later.');
    $counts = $result['data']['result'] ?? [];
    if (($result['_http_status'] ?? 500) < 200 || ($result['_http_status'] ?? 500) >= 300 || !Yournotify_API::is_success($result) || ((int) ($counts['created'] ?? 0) + (int) ($counts['updated'] ?? 0)) < 1) return new WP_Error('upstream', 'We could not confirm your subscription. Please try again later.');
    return true;
}

function yournotify_handle_form_submission() {
    $submission = yournotify_prepare_subscription(wp_unslash($_POST));
    if (is_wp_error($submission)) wp_send_json_error(['message' => $submission->get_error_message()], $submission->get_error_code() === 'nonce' ? 403 : 400);
    $rate_key = 'yn_sub_rate_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $attempts = (int) get_transient($rate_key);
    if ($attempts >= 10) wp_send_json_error(['message' => 'Too many attempts. Please try again in a few minutes.'], 429);
    set_transient($rate_key, $attempts + 1, 10 * MINUTE_IN_SECONDS);
    $sent = yournotify_send_subscription($submission);
    if (is_wp_error($sent)) wp_send_json_error(['message' => $sent->get_error_message()], 502);
    wp_send_json_success(['message' => $submission['message']]);
}
add_action('wp_ajax_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
add_action('wp_ajax_nopriv_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
