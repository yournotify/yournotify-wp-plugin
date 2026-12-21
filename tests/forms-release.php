<?php
if (!defined('WP_CLI') || wp_parse_url(home_url(),PHP_URL_HOST)!=='127.0.0.1') exit;
global $wpdb; $wpdb->query('START TRANSACTION');$GLOBALS['yn_release_checks']=0;remove_action('shutdown','_wp_cron');
function release_check($ok,$message){if(!$ok)throw new RuntimeException($message);$GLOBALS['yn_release_checks']++;}
add_filter('pre_http_request',function(){throw new RuntimeException('Unexpected external request');},999);
add_filter('pre_wp_mail',function(){throw new RuntimeException('Unexpected real mail');},999);
try {
    release_check(yournotify_phone_normalize('08130740607','NG')==='+2348130740607','International telephone normalization');
    release_check(yournotify_phone_region('+442079460018')==='GB','International region preserved');
    $other=new wpdb(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);
    $lock=substr('yn_'.hash('sha256',$wpdb->prefix.':qa-concurrent'),0,64);
    $other->get_var($other->prepare('SELECT GET_LOCK(%s,0)',$lock));
    $blocked=Yournotify_Form_Tools::lock('qa-concurrent',function(){throw new RuntimeException('Concurrent processing was not blocked');});
    release_check(is_wp_error($blocked),'Concurrent database workers are excluded');
    $other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)',$lock));$other->close();
    $fields=Yournotify_Forms::default_fields();
    $fields['work_email']=$fields['email'];unset($fields['email']);
    $fields['interest']=['label'=>'Interest','type'=>'multiselect','required'=>1,'active'=>1,'position'=>4,'options'=>['Email','SMS'],'sync_to'=>'attribute:interest'];
    $fields['internal_note']=['label'=>'Note','type'=>'text','required'=>0,'active'=>1,'position'=>5,'sync_to'=>''];
    $input=['name'=>'Release QA','list_id'=>'','fields'=>$fields,'active'=>1,'verify_email'=>1,'confirmation_field'=>'work_email','receipt_enabled'=>1,'notification_email'=>'team@example.test','appearance'=>['accent'=>'#123456','background'=>'#fff','width'=>620]];
    $id=Yournotify_Forms::save($input);release_check(is_int($id),'Create configurable confirmation form');
    $form=Yournotify_Forms::get($id);
    $stamp=time()-3;$post=['form_id'=>(string)$id,'_wpnonce'=>wp_create_nonce('yournotify_form:'.$id),'yn_started'=>(string)$stamp,'yn_signature'=>Yournotify_Form_Verification::signature($id,$stamp),'name'=>'Release QA','work_email'=>'release@example.test','interest'=>['SMS'],'internal_note'=>'Local only'];
    $submission=yournotify_prepare_subscription($post);
    release_check(!is_wp_error($submission),'Prepare confirmed form');
    release_check($submission['confirmation_email']==='release@example.test','Configured recipient field');
    release_check($submission['contact']['email']==='release@example.test','Explicit email mapping');
    release_check(($submission['contact']['attribs']??[])===['interest'=>"SMS"],'Only explicitly mapped attributes');
    release_check(!isset($submission['contact']['attribs']['internal_note']),'Unmapped value remains local');
    release_check(str_contains(yournotify_render_form(['id'=>$id]),'--yn-form-accent:#123456'),'Configured appearance rendered');
    release_check(is_wp_error(Yournotify_Forms::save(array_replace($input,['confirmation_field'=>'missing']))),'Reject invalid confirmation mapping');
    $invalid=$fields;$invalid['internal_note']['sync_to']='email';
    release_check(is_wp_error(Yournotify_Forms::save(array_replace($input,['fields'=>$invalid]))),'Reject invalid duplicate mapping');
    $invalid=$post;$invalid['interest']=['Invented'];release_check(is_wp_error(yournotify_prepare_subscription($invalid)),'Reject unconfigured multiple choice');
    $transports=['verification'=>0,'notification'=>0,'receipt'=>0];$token='';$notification_ok=false;
    add_filter('yournotify_verification_transport',function($pre,$to,$subject,$html)use(&$transports,&$token){$transports['verification']++;preg_match('/token=([a-f0-9]{64})/',$html,$m);$token=$m[1]??'';return true;},999,4);
    add_filter('yournotify_notification_transport',function()use(&$transports,&$notification_ok){$transports['notification']++;return ['success'=>$notification_ok,'status'=>'sent'];},999);
    add_filter('yournotify_receipt_transport',function()use(&$transports){$transports['receipt']++;return true;},999);
    $record=Yournotify_Form_Verification::queue($submission);release_check(is_int($record),'Save confirmation request');
    release_check(Yournotify_Form_Verification::queue($submission)===$record,'Identical pending submission reused');
    release_check($transports===['verification'=>1,'notification'=>0,'receipt'=>0],'No delivery before confirmation');
    release_check(is_wp_error(Yournotify_Form_Verification::confirm($record,'invalid')),'Invalid confirmation rejected');
    $result=Yournotify_Form_Verification::confirm($record,$token);
    release_check(is_wp_error($result),'Internal callers retain failed notification result');
    $row=Yournotify_Form_Verification::row($record);
    release_check($row['notification_status']==='failed'&&$row['receipt_status']==='sent','Independent delivery statuses');
    release_check((bool)wp_next_scheduled('yournotify_retry_notification',[$record]),'Failed notification queued');
    $notification_ok=true;do_action('yournotify_retry_notification',$record);
    release_check(Yournotify_Form_Verification::row($record)['notification_status']==='sent','Failed notification recovered');
    release_check($transports['receipt']===1,'Notification retry does not repeat receipt');
    Yournotify_Form_Verification::confirm($record,$token);
    release_check($transports['notification']===2 && $transports['receipt']===1,'Repeated confirmation does not redeliver');
    // Ordinary forms also retain a client request ID across retries.
    $input['verify_email']=0;$input['receipt_enabled']=0;$input['notification_email']='';
    $plain=Yournotify_Forms::save($input);$post['form_id']=(string)$plain;$post['_wpnonce']=wp_create_nonce('yournotify_form:'.$plain);
    $s=yournotify_prepare_subscription($post);$s['request_key']=hash('sha256','qa-'.$plain);
    $one=Yournotify_Form_Submissions::record($s);$two=Yournotify_Form_Submissions::record($s);
    release_check(is_int($one)&&$one===$two,'Ordinary request deduplicated');
    $changed=$s;$changed['values']['name']='Different';release_check(is_wp_error(Yournotify_Form_Submissions::record($changed)),'Request ID cannot replace saved payload');
    $calls=0;add_filter('yournotify_form_recorded',function($ok)use(&$calls){$calls++;return $ok;},999);
    Yournotify_Form_Tools::process_record($s,$one);Yournotify_Form_Tools::process_record($s,$one);
    release_check($calls===1,'Processed hook runs once on ordinary retry');
    $raw=Yournotify_Form_Verification::row($one)['data'];release_check(!str_contains($raw,'"api_key"'),'No credential in submission snapshot');
    // Keep confirmed receipt destination independent from any private routing override.
    $r=Yournotify_Form_Receipts::prepare($submission);release_check($r['email']==='release@example.test','Receipt uses configured submitter');
    $export=[];$page=1;do{$batch=Yournotify_Form_Tools::privacy('release@example.test',$page++);$export=array_merge($export,$batch['data']);}while(!$batch['done']&&$page<100);
    release_check(count($export)>=2,'WordPress privacy export finds submissions');
    $page=1;do{$batch=Yournotify_Form_Tools::privacy('release@example.test',$page++,true);}while(!$batch['done']&&$page<100);
    release_check(Yournotify_Form_Verification::row($one)['data']==='{}','Privacy erasure clears payload');
    release_check(!Yournotify_Form_Verification::can_process($record),'Erased submission cannot be delivered');
    // Mapping migration explicitly preserves existing configurations.
    $legacy=Yournotify_Form_Tools::contact(Yournotify_Forms::legacy_mappings(['email'=>['type'=>'email','active'=>1],'company'=>['type'=>'text','active'=>1]]),['email'=>'legacy@example.test','company'=>'Company']);
    release_check($legacy===['email'=>'legacy@example.test','attribs'=>['company'=>'Company']],'Legacy mappings preserved explicitly');
    $legacy_name=Yournotify_Form_Tools::contact(Yournotify_Forms::legacy_mappings(['first_name'=>['type'=>'text','active'=>1],'last_name'=>['type'=>'text','active'=>1]]),['first_name'=>'Ada','last_name'=>'Example']);
    release_check($legacy_name['name']==='Ada Example' && $legacy_name['attribs']===['first_name'=>'Ada','last_name'=>'Example'],'Legacy separate name fields retain full name and attributes');
    $before=Yournotify_Forms::get($id);Yournotify_Forms::upgrade();release_check(Yournotify_Forms::get($id)===$before,'Migration is idempotent');
    update_option('yournotify_forms_schema_version','99');Yournotify_Forms::upgrade();release_check(get_option('yournotify_forms_schema_version')==='99','Future schema never downgraded');
    WP_CLI::success($GLOBALS['yn_release_checks'].' shared form release checks passed. All transports intercepted.');
} finally {$wpdb->query('ROLLBACK');wp_cache_flush();}
