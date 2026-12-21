<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/class-yournotify-forms.php';
require_once __DIR__ . '/class-yournotify-form-verification.php';

/** A single shortcode renders every saved form. No legacy shortcode aliases. */
add_action('init', function () { add_shortcode('yournotify_form', 'yournotify_render_form'); });

/** Pair short fields in their saved order; keep long fields and incomplete rows full width. */
function yournotify_form_field_layouts($fields) {
    $layouts=[]; $pending=null;
    foreach ($fields as $key=>$field) {
        if (empty($field['active']) || $field['type']==='hidden' || $key==='consent') continue;
        $short=in_array($field['type'],['text','email','url','number','date','tel','select'],true) && true;
        if ($key==='country' || !$short) $pending=null;
        $layouts[$key]='yn-field-full';
        if (!$short) continue;
        if ($pending!==null) {
            $layouts[$pending]=$layouts[$key]='yn-field-half';
            $pending=null;
        } else $pending=$key;
    }
    return $layouts;
}

function yournotify_render_form($atts = []) {
    $atts=is_array($atts) ? $atts : [];
    $saved=Yournotify_Forms::get($atts['id'] ?? '');
    $fields=$saved ? apply_filters('yournotify_form_fields',Yournotify_Forms::fields($saved),$saved,'render') : [];
    if (!$saved || !$saved['active'] || !$fields) return '<p class="yournotify-form-unavailable">'.esc_html__('This form is currently unavailable.','yournotify').'</p>';
    $id=(int)$saved['id']; static $instance_number=0; $instance='yournotify-form-'.++$instance_number.'-';
    $html='<form method="post" class="yournotify-form yournotify-contact-form yournotify-subscribe-form" onsubmit="return false" aria-label="'.esc_attr($saved['name']).'" style="'.esc_attr(Yournotify_Form_Tools::style($saved)).'">';
    foreach (['action'=>'yournotify_form_submit','_wpnonce'=>wp_create_nonce('yournotify_form:'.$id),'form_id'=>$id] as $key=>$value) $html.='<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
    if(!empty($saved['verify_email'])){$stamp=time();$html.='<input type="hidden" name="yn_started" value="'.$stamp.'"><input type="hidden" name="yn_signature" value="'.esc_attr(Yournotify_Form_Verification::signature($id,$stamp)).'">';}
    $html.='<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input name="yn_website" tabindex="-1" autocomplete="off" value=""></label></div>';
    $consent_html=''; $layouts=yournotify_form_field_layouts($fields);
    foreach ($fields as $key=>$field) {
        if (!$field['active']) continue;
        $type=$field['type']; $required=$field['required'] ? ' required' : ''; $default=$field['default'] ?? '';
        if($key==='consent'&&$type==='checkbox'){
            $consent_html='<p class="yn-field yn-consent yn-checkbox"><input type="checkbox" id="'.esc_attr($instance.$key).'" name="consent"'.$required.' value="1"'.checked($default,'1',false).'><label for="'.esc_attr($instance.$key).'">'.esc_html($field['label']).($required?' <span aria-hidden="true">*</span>':'').'</label></p>';
            continue;
        }
        if ($type === 'hidden') {$html.='<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($default).'">';continue;}
        if ($type === 'multiselect') {
            $html.='<fieldset class="yn-field yn-field-full yn-multiselect yn-'.esc_attr($key).'" data-required="'.($field['required']?'1':'0').'"><legend>'.esc_html($field['label']).($required?' *':'').'</legend><details class="yn-choices"><summary>'.esc_html($field['placeholder']?:'Choose one or more').' <span class="yn-choice-count" aria-live="polite"></span></summary><div class="yn-choice-options">';
            foreach($field['options'] as $i=>$option)$html.='<label class="yn-choice"><input type="checkbox" name="'.esc_attr($key).'[]" value="'.esc_attr($option).'"'.checked($default,$option,false).'><span>'.esc_html($field['option_labels'][$option]??$option).'</span></label>';
            $html.='</div></details></fieldset>';continue;
        }
        $html.='<p class="yn-field '.esc_attr($layouts[$key]).' yn-'.esc_attr($key).' yn-'.esc_attr($type).'"><label for="'.esc_attr($instance.$key).'">'.esc_html($field['label']).($required ? ' <span aria-hidden="true" style="display:inline">*</span>' : '').'</label>';
        $attributes=($type==='number'?' step="any"':'').' id="'.esc_attr($instance.$key).'" name="'.esc_attr($key).'"'.$required;
        if ($type === 'textarea') $html.='<textarea'.$attributes.' rows="5" maxlength="5000" placeholder="'.esc_attr($field['placeholder']).'">'.esc_textarea($default).'</textarea>';
        elseif ($type === 'select') {
            $html.='<select'.$attributes.'><option value="">'.esc_html($field['placeholder'] ?: 'Select an option').'</option>';
            foreach ($field['options'] as $option) $html.='<option value="'.esc_attr($option).'"'.selected($default,$option,false).'>'.esc_html($field['option_labels'][$option]??$option).'</option>';
            $html.='</select>';
        } elseif ($type === 'international_tel') $html.=yournotify_phone_input($instance,$key,$field,$attributes);
        elseif ($type === 'checkbox') $html.='<input type="checkbox"'.$attributes.' value="1"'.checked($default,'1',false).'>';
        else $html.='<input type="'.esc_attr($type).'"'.$attributes.' value="'.esc_attr($default).'" maxlength="500" placeholder="'.esc_attr($field['placeholder']).'" autocomplete="'.esc_attr(['name'=>'name','first_name'=>'given-name','last_name'=>'family-name','email'=>'email','telephone'=>'tel','organisation'=>'organization'][$key] ?? 'off').'">';
        $html.='</p>';
    }
    return $html.'<div class="yn-form-footer">'.$consent_html.'<p class="yn-actions"><button type="submit">'.esc_html($saved['button_text']).'</button></p></div><div class="js-yournotify-frontend-notice" role="status" aria-live="polite"></div></form>';
}

function yournotify_prepare_subscription($post) {
    foreach (['form_id','_wpnonce','yn_website','yn_started','yn_signature','yn_request'] as $key) if(isset($post[$key])&&!is_scalar($post[$key]))return new WP_Error('invalid_fields','Invalid form fields.');
    $raw_id=(string)($post['form_id'] ?? '');
    $saved=Yournotify_Forms::get($raw_id);
    if (!$saved || !$saved['active']) return new WP_Error('invalid_form','This form is unavailable.');
    $id=(int)$saved['id'];
    if (!wp_verify_nonce($post['_wpnonce'] ?? '', 'yournotify_form:'.$id)) return new WP_Error('nonce','Please refresh the page and try again.');
    if (!empty($post['yn_website'])) return new WP_Error('spam','Unable to submit this form.');
    $guard=Yournotify_Form_Verification::validate_guard($saved,$post);if(is_wp_error($guard))return $guard;
    $fields=apply_filters('yournotify_form_fields',Yournotify_Forms::fields($saved),$saved,'validate',$post);
    if (!$fields) return new WP_Error('configuration','This form has no configured fields.');
    foreach($post as $key=>$value)if(!is_scalar($value)&&(($fields[$key]['type']??'')!=='multiselect'||!is_array($value)))return new WP_Error('invalid_fields','Please enter a single value in each field.');
    $values=[]; $contact=[]; $size=0; $phone_fields=[];
    foreach ($fields as $key=>$field) {
        if (!$field['active']) continue;
        $type=$field['type'];
        if($type==='multiselect'){
            $chosen=$post[$key]??[];
            if(!is_array($chosen)||count($chosen)>250)return new WP_Error('option','Please choose from the available options.');
            foreach($chosen as $choice)if(!is_string($choice)||!in_array($choice,$field['options'],true))return new WP_Error('option','Please choose from the available options.');
            $chosen=array_values(array_unique($chosen));
            if($field['required']&&!$chosen)return new WP_Error('required',sprintf('%s is required.',$field['label']));
            $values[$key]=implode("\n",array_map('sanitize_text_field',$chosen));
            $size+=strlen($values[$key]);if($size>50000)return new WP_Error('length','Please shorten your submission.');
            continue;
        }
        $value=trim((string)($post[$key] ?? ''));
        if ($field['required'] && ($value === '' || ($type==='checkbox' && $value!=='1'))) return new WP_Error('required',sprintf('%s is required.',$field['label']));
        $limit=$type==='textarea' ? 5000 : (in_array($key,['name','first_name','last_name'],true) ? 200 : 500);
        if (mb_strlen($value)>$limit) return new WP_Error('length',sprintf('%s is too long.',$field['label']));
        $size+=strlen($value); if ($size>50000) return new WP_Error('length','Please shorten your submission.');
        if ($value !== '') {
            if ($type==='international_tel') {
                $country=(string)($post['yn_phone_country_'.$key]??'');
                $value=yournotify_phone_normalize($value,$country);
                if(is_wp_error($value)) return $value;
                $country_key='yn_phone_country_'.$key;
                $values[$country_key]=$country;
                $phone_fields[$country_key]=['label'=>$field['label'].' country','active'=>1];
            }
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
        if ($value!=='' && in_array($type,['tel','international_tel'],true) && ($key==='telephone' || (!isset($fields['telephone']) && !isset($contact['telephone'])))) $contact['telephone']=$value;
        if ($key==='name' && $value!=='') $contact['name']=$values[$key];
    }
    // Preserve separate name fields as attributes while supplying the API contact name.
    if(empty($contact['name'])){
        $name=trim(($values['first_name']??'').' '.($values['last_name']??''));
        if(mb_strlen($name)>200)return new WP_Error('length','Please keep your full name within 200 characters.');
        if($name!=='')$contact['name']=$name;
    }
    $contact=Yournotify_Form_Tools::contact($fields,$values);
    $fields=array_merge($fields,$phone_fields);
    $list=$saved['list_id']; $key='';
    if ($list!=='') {
        $key=(string)get_option('yournotify_api_key','');
        if ($key==='' || !preg_match('/^[1-9][0-9]{0,9}$/',$list)) return new WP_Error('configuration','This form is temporarily unavailable. Please contact the website team.');
        if (empty($contact['email']) && empty($contact['telephone'])) return new WP_Error('contact','Enter an email address or telephone number.');
    }
    return apply_filters('yournotify_prepared_submission',['confirmation_email'=>$values[$saved['confirmation_field']??'email']??'', 'verify_email'=>!empty($saved['verify_email']),'form_id'=>$id,'list_id'=>$list,'api_key'=>$key,'contact'=>$contact,'values'=>$values,'fields'=>$fields,'notification_email'=>$saved['notification_email'],'notification_subject'=>$saved['notification_subject'],'message'=>$saved['success_message']],$post);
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
    // Count invalid attempts too, before expensive taxonomy and field validation.
    $rate=Yournotify_Form_Verification::rate_limit('ip', (string)($_SERVER['REMOTE_ADDR']??'unknown'), 20, 10*MINUTE_IN_SECONDS);
    if(is_wp_error($rate))wp_send_json_error(['message'=>$rate->get_error_message()],429);
    $submission = yournotify_prepare_subscription(wp_unslash($_POST));
    if (is_wp_error($submission)) wp_send_json_error(['message' => $submission->get_error_message()], $submission->get_error_code() === 'nonce' ? 403 : 400);
    if(!empty($submission['verify_email'])){
        $queued=Yournotify_Form_Verification::queue($submission);
        if(is_wp_error($queued))wp_send_json_error(['message'=>$queued->get_error_message()],400);
        $row=Yournotify_Form_Verification::row($queued);
        if(($row['notification_status']??'')==='monthly_limit')wp_send_json_error(['message'=>'Your email is confirmed. This request is waiting for the account allowance to become available.'],400);
        wp_send_json_success(['message'=>$row['verification_status']==='verified'?'This submission has already been confirmed.':'Check your email to confirm your submission.']);
    }
    if (!empty($_POST['yn_request'])) {
        $request=sanitize_text_field(wp_unslash($_POST['yn_request']));
        if (!preg_match('/^[a-zA-Z0-9-]{16,80}$/',$request)) wp_send_json_error(['message'=>'Please reload the form.'],400);
        $submission['request_key']=hash('sha256',$submission['form_id'].':'.$request);
    }
    $record = Yournotify_Form_Submissions::record($submission);
    if (is_wp_error($record)) wp_send_json_error(['message' => $record->get_error_message()], 500);
    $saved_record=Yournotify_Form_Verification::row($record);
    $saved_data=json_decode($saved_record['data']??'{}',true);
    if (!empty($saved_data['delivery'])) {
        $submission=$saved_data['delivery'];
        $submission['api_key']=get_option('yournotify_api_key','');
    }
    $processed=Yournotify_Form_Tools::process_record($submission,$record);
    if(is_wp_error($processed))wp_send_json_error(['message'=>$processed->get_error_message()],500);
    $sent = Yournotify_Form_Submissions::deliver($submission, $record);
    if (is_wp_error($sent) && $sent->get_error_code()!=='notification_delivery') wp_send_json_error(['message' => $sent->get_error_message()], 502);
    wp_send_json_success(['message' => $submission['message']]);
}
add_action('wp_ajax_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
add_action('wp_ajax_nopriv_yournotify_form_submit', 'yournotify_handle_form_submission', 999);
