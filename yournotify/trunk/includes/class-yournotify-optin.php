<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/class-yournotify-forms.php';

/** A single shortcode renders every saved form. No legacy shortcode aliases. */
add_action('init', function () { add_shortcode('yournotify_form', 'yournotify_render_form'); });

function yournotify_render_form($atts = []) {
    $atts=is_array($atts) ? $atts : [];
    $saved=Yournotify_Forms::get($atts['id'] ?? '');
    $fields=$saved ? Yournotify_Forms::fields($saved) : [];
    if (!$saved || !$saved['active'] || !$fields) return '<p class="yournotify-form-unavailable">'.esc_html__('This form is currently unavailable.','yournotify').'</p>';
    $id=(int)$saved['id']; static $instance_number=0; $instance='yournotify-form-'.++$instance_number.'-';
    $html='<form method="post" class="yournotify-form yournotify-contact-form yournotify-subscribe-form" onsubmit="return false" aria-label="'.esc_attr($saved['name']).'">';
    foreach (['action'=>'yournotify_form_submit','_wpnonce'=>wp_create_nonce('yournotify_form:'.$id),'form_id'=>$id] as $key=>$value) $html.='<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
    $html.='<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input name="yn_website" tabindex="-1" autocomplete="off" value=""></label></div>';
    foreach ($fields as $key=>$field) {
        if (!$field['active']) continue;
        $type=$field['type']; $required=$field['required'] ? ' required' : ''; $default=$field['default'] ?? '';
        $html.='<p class="yn-field yn-'.esc_attr($key).' yn-'.esc_attr($type).'"><label for="'.esc_attr($instance.$key).'">'.esc_html($field['label']).($required ? ' <span aria-hidden="true" style="display:inline">*</span>' : '').'</label>';
        $attributes=' id="'.esc_attr($instance.$key).'" name="'.esc_attr($key).'"'.$required;
        if ($type === 'textarea') $html.='<textarea'.$attributes.' rows="5" maxlength="5000" placeholder="'.esc_attr($field['placeholder']).'">'.esc_textarea($default).'</textarea>';
        elseif ($type === 'select') {
            $html.='<select'.$attributes.'><option value="">'.esc_html($field['placeholder'] ?: 'Select an option').'</option>';
            foreach ($field['options'] as $option) $html.='<option value="'.esc_attr($option).'"'.selected($default,$option,false).'>'.esc_html($option).'</option>';
            $html.='</select>';
        } elseif ($type === 'checkbox') $html.='<input type="checkbox"'.$attributes.' value="1"'.checked($default,'1',false).'>';
        else $html.='<input type="'.esc_attr($type).'"'.$attributes.' value="'.esc_attr($default).'" maxlength="500" placeholder="'.esc_attr($field['placeholder']).'" autocomplete="'.esc_attr(['name'=>'name','email'=>'email','telephone'=>'tel','organisation'=>'organization'][$key] ?? 'off').'">';
        $html.='</p>';
    }
    return $html.'<p class="yn-actions"><button type="submit">'.esc_html($saved['button_text']).'</button></p><div class="js-yournotify-frontend-notice" role="status" aria-live="polite"></div></form>';
}

function yournotify_prepare_subscription($post) {
    foreach ($post as $value) if (!is_scalar($value)) return new WP_Error('invalid_fields','Please enter a single value in each field.');
    $raw_id=(string)($post['form_id'] ?? '');
    $saved=Yournotify_Forms::get($raw_id);
    if (!$saved || !$saved['active']) return new WP_Error('invalid_form','This form is unavailable.');
    $id=(int)$saved['id'];
    if (!wp_verify_nonce($post['_wpnonce'] ?? '', 'yournotify_form:'.$id)) return new WP_Error('nonce','Please refresh the page and try again.');
    if (!empty($post['yn_website'])) return new WP_Error('spam','Unable to submit this form.');
    $fields=Yournotify_Forms::fields($saved);
    if (!$fields) return new WP_Error('configuration','This form has no configured fields.');
    $values=[]; $contact=[]; $size=0;
    foreach ($fields as $key=>$field) {
        if (!$field['active']) continue;
        $value=trim((string)($post[$key] ?? '')); $type=$field['type'];
        if ($field['required'] && ($value === '' || ($type==='checkbox' && $value!=='1'))) return new WP_Error('required',sprintf('%s is required.',$field['label']));
        $limit=$type==='textarea' ? 5000 : ($key==='name' ? 200 : 500);
        if (mb_strlen($value)>$limit) return new WP_Error('length',sprintf('%s is too long.',$field['label']));
        $size+=strlen($value); if ($size>50000) return new WP_Error('length','Please shorten your submission.');
        if ($value !== '') {
            if ($type==='email' && !is_email($value)) return new WP_Error('email','Please enter a valid email address.');
            if ($type==='tel' && (strlen($value)>50 || !preg_match('/^[+0-9()\s.\-]+$/',$value) || strlen(preg_replace('/[^0-9]/','',$value))<3)) return new WP_Error('telephone','Please enter a valid telephone number.');
            if ($type==='url' && (!filter_var($value,FILTER_VALIDATE_URL) || !in_array(strtolower(wp_parse_url($value,PHP_URL_SCHEME) ?? ''),['http','https'],true))) return new WP_Error('url','Please enter a full website URL beginning with https:// or http://.');
            if ($type==='select' && !in_array($value,$field['options'],true)) return new WP_Error('option','Please choose one of the available options.');
            if ($type==='checkbox' && $value!=='1') return new WP_Error('checkbox','Invalid checkbox value.');
            if ($type==='number' && (!is_numeric($value) || !is_finite((float)$value))) return new WP_Error('number','Please enter a valid number.');
            if ($type==='date' && (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/',$value,$date) || !checkdate((int)$date[2],(int)$date[3],(int)$date[1]))) return new WP_Error('date','Please enter a valid date.');
        }
        $values[$key]=$type==='textarea' ? sanitize_textarea_field($value) : sanitize_text_field($value);
        if ($value!=='' && $type==='email' && (!isset($contact['email']) || $key==='email')) $contact['email']=sanitize_email($value);
        if ($value!=='' && $type==='tel' && (!isset($contact['telephone']) || $key==='telephone')) $contact['telephone']=$value;
        if ($key==='name' && $value!=='') $contact['name']=$values[$key];
    }
    $attributes=array_diff_key($values,array_flip(['name','email','telephone']));
    if ($attributes) $contact['attribs']=$attributes;
    $list=$saved['list_id']; $key='';
    if ($list!=='') {
        $key=(string)get_option('yournotify_api_key','');
        if ($key==='' || !preg_match('/^[1-9][0-9]{0,9}$/',$list)) return new WP_Error('configuration','This form is temporarily unavailable. Please contact the website team.');
        if (empty($contact['email']) && empty($contact['telephone'])) return new WP_Error('contact','Enter an email address or telephone number.');
    }
    return ['form_id'=>$id,'list_id'=>$list,'api_key'=>$key,'contact'=>$contact,'values'=>$values,'fields'=>$fields,'notification_email'=>$saved['notification_email'],'notification_subject'=>$saved['notification_subject'],'message'=>$saved['success_message']];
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
    $record = Yournotify_Form_Submissions::record($submission);
    if (is_wp_error($record)) wp_send_json_error(['message' => $record->get_error_message()], 500);
    $sent = Yournotify_Form_Submissions::deliver($submission, $record);
    if (is_wp_error($sent)) wp_send_json_error(['message' => $sent->get_error_message()], 502);
    wp_send_json_success(['message' => $submission['message']]);
}
add_action('wp_ajax_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
add_action('wp_ajax_nopriv_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
