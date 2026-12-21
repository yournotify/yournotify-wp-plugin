<?php
if (!defined('WP_CLI') || wp_parse_url(home_url(),PHP_URL_HOST)!=='127.0.0.1') exit;
global $checks; $checks=0;
function yn_unified_check($ok,$message){global $checks;if(!$ok)throw new RuntimeException($message);$checks++;}
$http=[];$mail=[];
add_filter('pre_http_request',function($pre,$args,$url)use(&$http){$http[]=$url;return new WP_Error('blocked','No external HTTP in this test');},PHP_INT_MAX,3);
add_filter('pre_wp_mail',function($pre,$args)use(&$mail){$mail[]=$args;return true;},PHP_INT_MAX,2);
global $wpdb;$wpdb->query('START TRANSACTION');
try {
    $fields=[
      'work_email'=>['label'=>'Work email','type'=>'email','sync_to'=>'email','required'=>1,'active'=>1,'position'=>1],
      'proposal'=>['label'=>'Proposal','type'=>'textarea','sync_to'=>'attribute:proposal','required'=>1,'active'=>1,'position'=>2],
      'program'=>['label'=>'Program','type'=>'select','options'=>['Solutions','Technology'],'required'=>1,'active'=>1,'position'=>0],
      'consent'=>['label'=>'Contact me','type'=>'checkbox','required'=>1,'active'=>1,'position'=>3],
      'website'=>['label'=>'Website','type'=>'url','required'=>0,'active'=>1,'position'=>4],
    ];
    $input=['name'=>'QA configurable form','list_id'=>'','notification_email'=>'receiver@example.test','notification_subject'=>'Enquiry: {program}','button_text'=>'Send','success_message'=>'Received','fields'=>$fields,'active'=>1];
    $id=Yournotify_Forms::save($input);yn_unified_check(is_int($id),'Save arbitrary custom fields without a form type or List ID');
    $post=['form_id'=>(string)$id,'_wpnonce'=>wp_create_nonce('yournotify_form:'.$id),'work_email'=>'sender@example.test','proposal'=>"Our proposal\nSecond line",'program'=>'Solutions','consent'=>'1','website'=>'https://example.test','to'=>'attacker@example.test','subject'=>'Forged','list_id'=>'999'];
    $prepared=yournotify_prepare_subscription($post);
    yn_unified_check(!is_wp_error($prepared) && $prepared['notification_email']==='receiver@example.test' && $prepared['list_id']==='', 'Routing uses saved settings only');
    yn_unified_check($prepared['contact']['email']==='sender@example.test','Custom email key maps to contact email');
    yn_unified_check($prepared['contact']['attribs']['proposal']===$post['proposal'],'Custom values preserved as attributes');
    foreach([['program'=>'Invented'],['consent'=>''],['proposal'=>''],['website'=>'javascript:alert(1)'],['work_email'=>['bad']],['form_id'=>'0'],['form_id'=>'']] as $change)yn_unified_check(is_wp_error(yournotify_prepare_subscription(array_replace($post,$change))),'Reject invalid custom submission');
    $html=do_shortcode('[yournotify_form id="'.$id.'"]');
    yn_unified_check(str_contains($html,'<select') && str_contains($html,'<textarea') && str_contains($html,'type="checkbox"'),'Render custom field types');
    yn_unified_check(!str_contains($html,'receiver@example.test') && !str_contains($html,'Enquiry:'),'Notification settings are not public');
    $record=Yournotify_Form_Submissions::record($prepared);yn_unified_check(is_int($record),'Record submission under selected form');
    yn_unified_check(Yournotify_Form_Submissions::deliver($prepared,$record)===true && count($http)===0,'No list setting means no API calls');
    yn_unified_check(count($mail)===1 && $mail[0]['to']==='receiver@example.test' && $mail[0]['subject']==='Enquiry: Solutions','Email recipient and subject resolved on server');
    yn_unified_check(str_contains(wp_strip_all_tags($mail[0]['message']),$post['proposal']) && in_array('Reply-To: sender@example.test',$mail[0]['headers'],true),'Notification includes all configured fields and reply address');
    $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Yournotify_Form_Submissions::table().' WHERE id=%d',$record),ARRAY_A);
    yn_unified_check((int)$row['form_id']===$id && $row['notification_status']==='sent' && json_decode($row['data'],true)['values']['program']==='Solutions','Inbox persistence and delivery status');
    $survey=['feedback'=>['label'=>'Feedback','type'=>'textarea','required'=>1,'active'=>1,'position'=>1]];
    $other=Yournotify_Forms::save(array_replace($input,['name'=>'QA feedback','notification_email'=>'','fields'=>$survey]));
    yn_unified_check(is_int($other),'Collection-only form requires no email or telephone');
    $other_prepared=yournotify_prepare_subscription(['form_id'=>(string)$other,'_wpnonce'=>wp_create_nonce('yournotify_form:'.$other),'feedback'=>'Private feedback']);
    yn_unified_check(!is_wp_error($other_prepared),'Collect arbitrary feedback');
    $other_record=Yournotify_Form_Submissions::record($other_prepared);
    yn_unified_check(Yournotify_Form_Submissions::deliver($other_prepared,$other_record)===true && count($mail)===1 && !$http,'Storage-only form sends nothing');
    wp_set_current_user(1);ob_start();Yournotify_Form_Submissions::admin_list($id,admin_url('admin.php?page=yournotify&tab=forms'));$inbox=ob_get_clean();
    yn_unified_check(str_contains($inbox,'Our proposal') && !str_contains($inbox,'Private feedback'),'Inbox isolates form submissions');
    wp_set_current_user(0);ob_start();Yournotify_Form_Submissions::admin_list($id,'');yn_unified_check(ob_get_clean()==='','Inbox requires admin permission');
    $duplicates=$fields;$duplicates['duplicate']=array_replace($fields['work_email'],['name'=>'work_email']);
    yn_unified_check(is_wp_error(Yournotify_Forms::save(array_replace($input,['fields'=>$duplicates]))),'Reject duplicate field keys');
    $reserved=$fields;$reserved['action']=$fields['proposal'];yn_unified_check(is_wp_error(Yournotify_Forms::save(array_replace($input,['fields'=>$reserved]))),'Reject reserved routing field keys');
    yn_unified_check(!shortcode_exists('yournotify_contact') && !shortcode_exists('yournotify_subscribe'),'No old shortcode registrations');
    yn_unified_check(!has_action('wp_ajax_nopriv_yournotify_contact_submit') && !has_action('wp_ajax_nopriv_yournotify_subscribe_submit'),'No old form submission endpoints');
    add_filter('pre_wp_mail','__return_false',PHP_INT_MAX);
    $failed_record=Yournotify_Form_Submissions::record($prepared);
    yn_unified_check(is_wp_error(Yournotify_Form_Submissions::deliver($prepared,$failed_record)),'Notification failure is reported instead of claiming success');
    $failed_status=$wpdb->get_var($wpdb->prepare('SELECT notification_status FROM '.Yournotify_Form_Submissions::table().' WHERE id=%d',$failed_record));
    yn_unified_check($failed_status==='failed','Failed notification keeps the submission and delivery status');
    $ids=get_option('yn_growth_form_ids',[]);
    foreach(yn_growth_partner_catalog() as $key=>$copy){$form=Yournotify_Forms::get($ids['partner_'.$key]);$rendered=yn_growth_saved_form('partner_'.$key);yn_unified_check($form && str_contains($rendered,'value="yournotify_form_submit"') && str_contains($rendered,'name="partner_program"'),'Partner form uses the unified renderer: '.$key);}
} finally {$wpdb->query('ROLLBACK');wp_cache_flush();}
WP_CLI::success($checks.' unified form checks passed. HTTP/mail intercepted and records rolled back.');
