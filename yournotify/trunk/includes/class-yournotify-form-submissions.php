<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Form_Submissions {
    public static function table() { global $wpdb; return $wpdb->prefix . 'yournotify_form_submissions'; }
    public static function upgrade() {
        global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table=self::table(); $charset=$wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            data longtext NOT NULL,
            list_status varchar(20) NOT NULL DEFAULT 'not_requested',
            notification_status varchar(20) NOT NULL DEFAULT 'not_requested',
            verification_status varchar(20) NOT NULL DEFAULT 'not_required',
            verification_key varchar(64) DEFAULT NULL,
            request_key varchar(64) DEFAULT NULL,
            receipt_status varchar(20) NOT NULL DEFAULT 'not_requested',
            PRIMARY KEY  (id),
            KEY form_id (form_id),
            UNIQUE KEY verification_key (verification_key),
            UNIQUE KEY request_key (request_key)
        ) $charset;");
    }
    public static function record($submission) {
        global $wpdb;
        if(!empty($submission['verification_key'])){$existing=$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::table().' WHERE verification_key=%s',$submission['verification_key']));if($existing)return (int)$existing;}
        if (!empty($submission['request_key'])) {
            $existing=$wpdb->get_row($wpdb->prepare('SELECT id,data FROM '.self::table().' WHERE request_key=%s',$submission['request_key']),ARRAY_A);
            if ($existing) {
                $prior=json_decode($existing['data'],true);
                return ($prior['values']??[])===$submission['values']?(int)$existing['id']:new WP_Error('request_changed','This submission has already been saved. Reload the form to send a new response.');
            }
        }
        $labels=[]; foreach ($submission['fields'] as $key=>$field) if ($field['active']) $labels[$key]=$field['label'];
        $receipt=Yournotify_Form_Receipts::prepare($submission);
        $waiting=!empty($submission['verify_email']);
        $safe=$submission;unset($safe['api_key']);
        $extra=['delivery'=>$safe]; if($waiting){$safe=$submission;unset($safe['api_key']);$extra+=['verification'=>['submission'=>$safe,'expires'=>time()+DAY_IN_SECONDS,'processed'=>false]];}
        $result=$wpdb->insert(self::table(),['request_key'=>$submission['request_key']??null,'verification_status'=>$waiting?'pending':'not_required','verification_key'=>$submission['verification_key']??null,'form_id'=>$submission['form_id'],'created_at'=>current_time('mysql'),'receipt_status'=>$receipt?($waiting?'awaiting_email':'pending'):'not_requested','data'=>wp_json_encode($extra+['receipt'=>$receipt,'values'=>$submission['values'],'labels'=>$labels,'sync'=>['list_id'=>$submission['list_id'],'contact'=>$submission['contact'],'attempts'=>0]]),'list_status'=>$submission['list_id'] !== '' ? ($waiting?'awaiting_email':'pending') : 'not_requested','notification_status'=>$submission['notification_email'] !== '' ? ($waiting?'awaiting_email':'pending') : 'not_requested']);
        if($result===false && !empty($submission['request_key'])) {
            $existing=$wpdb->get_row($wpdb->prepare('SELECT id,data FROM '.self::table().' WHERE request_key=%s',$submission['request_key']),ARRAY_A);
            if ($existing && (json_decode($existing['data'],true)['values']??[])===$submission['values']) return (int)$existing['id'];
        }
        if($result===false)return new WP_Error('storage','We could not save your submission. Please try again.');
        $id=(int)$wpdb->insert_id;do_action('yournotify_submission_record_created',$id,$submission);return $id;
    }
    public static function deliver($submission,$record_id) {
        return Yournotify_Form_Tools::lock('delivery:'.$record_id,function()use($submission,$record_id){return self::deliver_locked($submission,$record_id);});
    }
    public static function deliver_locked($submission,$record_id) {
        global $wpdb; $statuses=[];
        $form=Yournotify_Forms::get($submission['form_id']);
        if (!$form || !$form['active']) return new WP_Error('paused','This form is paused.');
        if(!Yournotify_Form_Verification::can_process($record_id))return new WP_Error('unverified','Confirm your email before processing this submission.');
        $gate=apply_filters('yournotify_delivery_allowed',true,$submission,$record_id);if(is_wp_error($gate))return $gate;
        $current=Yournotify_Form_Verification::row($record_id);
        if ($submission['list_id'] !== '' && in_array($current['list_status'],['pending','failed'],true)) {
            $sent=apply_filters('yournotify_subscription_transport',null,$submission,$record_id);
            if($sent===null)$sent=yournotify_send_subscription($submission);
            $statuses['list_status']=is_wp_error($sent) ? 'failed' : 'synced';
            if(is_wp_error($sent)&&!wp_next_scheduled('yournotify_retry_list_sync',[(int)$record_id]))wp_schedule_single_event(time()+300,'yournotify_retry_list_sync',[(int)$record_id]);
        }
        if ($submission['notification_email'] !== '' && in_array($current['notification_status'],['pending','failed'],true)) {
            $subject=preg_replace_callback('/\{([a-z][a-z0-9_]*)\}/',function($m) use ($submission){return sanitize_text_field($submission['values'][$m[1]] ?? '');},$submission['notification_subject']);
            $subject=sanitize_text_field($subject);
            $headers=Yournotify_Form_Email::headers($submission['contact']['email']??'');
            $body=Yournotify_Form_Email::render($subject ?: 'New form submission','A new submission has been received.',Yournotify_Form_Email::rows($submission),[],(string)$record_id);
            $transport=apply_filters('yournotify_notification_transport',null,$submission,$record_id);
            if(is_array($transport)&&isset($transport['success'],$transport['status']))$statuses['notification_status']=$transport['success']?sanitize_key($transport['status']):'failed';
            else {$sent_mail=wp_mail($submission['notification_email'],$subject ?: 'New form submission',$body,$headers);$statuses['notification_status']=$sent_mail?'sent':'failed';}
        }
        if (($statuses['notification_status']??'')==='failed' && !wp_next_scheduled('yournotify_retry_notification',[(int)$record_id])) wp_schedule_single_event(time()+300,'yournotify_retry_notification',[(int)$record_id]);
        if ($statuses) $wpdb->update(self::table(),$statuses,['id'=>$record_id]);
        do_action('yournotify_submission_delivered',$submission,$record_id,$statuses);
        // A saved submission with queued list retry should not make the visitor resend the form.
        if (($statuses['notification_status'] ?? '') === 'failed') return new WP_Error('notification_delivery','Your submission was saved. The notification is queued for retry.');
        return true;
    }
    public static function admin_list($id,$base) {
        if (!current_user_can('manage_options')) return;
        global $wpdb; $table=self::table();
        $page=isset($_GET['submission_page']) && is_scalar($_GET['submission_page']) ? max(1,min(100000,absint($_GET['submission_page']))) : 1;
        $count=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE form_id=%d",$id));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE form_id=%d ORDER BY id DESC LIMIT 20 OFFSET %d",$id,($page-1)*20),ARRAY_A);
        echo '<p>'.(int)$count.' submissions. Latest first.</p><table class="widefat striped"><thead><tr><th scope="col">Received</th><th scope="col">Collected fields</th><th scope="col">Email confirmation</th><th scope="col">List sync</th><th scope="col">Email notification</th><th scope="col">Submitter receipt</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $data=json_decode($row['data'],true) ?: [];
            echo '<tr><td>'.esc_html($row['created_at']).'</td><td>';
            foreach (($data['values'] ?? []) as $key=>$value) echo '<p><strong>'.esc_html($data['labels'][$key] ?? $key).':</strong> '.nl2br(esc_html($value)).'</p>';
            echo '</td><td>'.esc_html(Yournotify_Form_Verification::status_label($row)).(($row['verification_status']==='verified'&&(empty($data['verification']['processed'])||$row['notification_status']==='failed'))?' <a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=yournotify_retry_verified&submission='.(int)$row['id']),'yn_retry_verified_'.(int)$row['id'])).'">Retry processing</a>':'').'</td><td>'.esc_html(str_replace('_',' ',$row['list_status'])).(($row['list_status']==='failed')?' <a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=yournotify_retry_list&record_id='.(int)$row['id']),'yournotify_retry_list_'.(int)$row['id'])).'">Retry sync</a>':'').'</td><td>'.esc_html(str_replace('_',' ',$row['notification_status'])).'</td><td>'.esc_html(str_replace('_',' ',$row['receipt_status']??'not_requested')).'</td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="6">No submissions on this page.</td></tr>';
        echo '</tbody></table><p>';
        foreach (['Previous'=>$page-1,'Next'=>$page+1] as $label=>$target) if ($target>=1 && ($target-1)*20<$count) echo '<a class="button" href="'.esc_url(add_query_arg(['form_id'=>$id,'section'=>'submissions','submission_page'=>$target],$base)).'">'.esc_html($label).'</a> ';
        echo '</p>';
    }
}

/** Retry only list delivery: never resend the provider notification. No API keys in jobs or records. */
function yournotify_retry_list_sync($record_id,$manual=false) {
 return Yournotify_Form_Tools::lock('delivery:'.$record_id,function()use($record_id,$manual){return yournotify_retry_list_sync_locked($record_id,$manual);});
}
function yournotify_retry_list_sync_locked($record_id,$manual=false) {
 global $wpdb;$record_id=absint($record_id);
 $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Yournotify_Form_Submissions::table().' WHERE id=%d',$record_id),ARRAY_A);
 if(!Yournotify_Form_Verification::can_process($record_id)||!$row||!in_array($row['list_status'],['failed','pending'],true))return;
 $form=Yournotify_Forms::get($row['form_id']);if(!$form||!$form['active'])return;
 $data=json_decode($row['data'],true);$sync=$data['sync']??[];
 if(empty($sync['list_id'])||empty($sync['contact']))return;
 if(!$manual&&($sync['attempts']??0)>=5)return;
 $lock='yournotify_sync_lock_'.$record_id;if(!add_option($lock,time(),'','no')){if((int)get_option($lock)<time()-120)delete_option($lock);return;}
 try {
  $submission=['form_id'=>(int)$row['form_id'],'list_id'=>$sync['list_id'],'contact'=>$sync['contact'],'api_key'=>get_option('yournotify_api_key','')];
  $gate=apply_filters('yournotify_delivery_allowed',true,$submission,$record_id);if(is_wp_error($gate))return;
  $sent=apply_filters('yournotify_subscription_transport',null,$submission,$record_id);if($sent===null)$sent=yournotify_send_subscription($submission);
  $data['sync']['attempts']=($sync['attempts']??0)+1;$data['sync']['last_attempt']=gmdate('c');
  $wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data),'list_status'=>is_wp_error($sent)?'failed':'synced'],['id'=>$record_id]);
  wp_clear_scheduled_hook('yournotify_retry_list_sync',[$record_id]);
  if(is_wp_error($sent)&&$data['sync']['attempts']<5)wp_schedule_single_event(time()+min(86400,300*(2**$data['sync']['attempts'])),'yournotify_retry_list_sync',[$record_id]);
 } finally {delete_option($lock);}
}
add_action('yournotify_retry_list_sync','yournotify_retry_list_sync');
add_action('admin_post_yournotify_retry_list',function(){
 if(!current_user_can('manage_options'))wp_die('Not allowed.','',['response'=>403]);
 $id=absint($_GET['record_id']??0);check_admin_referer('yournotify_retry_list_'.$id);
 yournotify_retry_list_sync($id,true);wp_safe_redirect(admin_url('admin.php?page=yournotify&tab=forms'));exit;
});

add_action('yournotify_retry_notification',function($id){
 Yournotify_Form_Tools::lock('delivery:'.$id,function()use($id){
  global $wpdb;$row=Yournotify_Form_Verification::row($id);
  if(!$row||$row['notification_status']!=='failed'||!Yournotify_Form_Verification::can_process($id))return;
  $data=json_decode($row['data'],true);$s=$data['delivery']??$data['verification']['submission']??null;
  if(!$s||($data['notification_attempts']??0)>=5)return;
  $form=Yournotify_Forms::get($row['form_id']);if(!$form||!$form['active'])return;
  $data['notification_attempts']=($data['notification_attempts']??0)+1;
  $wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data)],['id'=>$id]);
  // Retry only this failed operation. Do not repeat a failed sync or receipt here.
  $s['list_id']='';$s['skip_receipt']=true;$s['api_key']=get_option('yournotify_api_key','');
  wp_clear_scheduled_hook('yournotify_retry_notification',[(int)$id]);
  Yournotify_Form_Submissions::deliver_locked($s,$id);
  if($data['notification_attempts']>=5)wp_clear_scheduled_hook('yournotify_retry_notification',[(int)$id]);
 });
});
