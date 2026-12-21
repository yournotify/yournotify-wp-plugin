<?php
/** Email ownership gate for saved forms. No API credentials or plaintext tokens are persisted. */
defined('ABSPATH') || exit;
class Yournotify_Form_Verification {
    public static function signature($form,$stamp) { return hash_hmac('sha256',(int)$form.':'.(int)$stamp,wp_salt('nonce')); }
    public static function validate_guard($form,$post) {
        if(empty($form['verify_email']))return true;
        $stamp=(string)($post['yn_started']??'');$sig=(string)($post['yn_signature']??'');
        if(!ctype_digit($stamp)||!hash_equals(self::signature($form['id'],$stamp),$sig)||time()-(int)$stamp>DAY_IN_SECONDS)return new WP_Error('challenge','Please refresh this page before submitting.');
        if(time()-(int)$stamp<2)return new WP_Error('challenge','Please take a moment to check your details, then submit again.');
        return true;
    }
    public static function rate_limit($scope,$value,$limit,$seconds) {
        $key='yn_guard_'.hash_hmac('sha256',$scope.':'.strtolower($value),wp_salt('auth'));
        $count=(int)get_transient($key);if($count>=$limit)return new WP_Error('rate','Too many attempts. Please try again later.');
        set_transient($key,$count+1,$seconds);return true;
    }
    public static function row($id) { global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.Yournotify_Form_Submissions::table().' WHERE id=%d',$id),ARRAY_A); }
    public static function can_process($id) { $row=self::row($id);return $row&&in_array($row['verification_status']??'not_required',['verified','not_required'],true); }
    public static function status_label($row) {
        $data=json_decode($row['data'],true);$v=$data['verification']??[];
        if(($row['verification_status']??'')==='pending')return ($v['expires']??0)<time()?'Expired — not processed':(!empty($v['mail_sent'])?'Awaiting email confirmation':'Confirmation email failed');
        if(($row['verification_status']??'')==='verified')return 'Confirmed'.(!empty($v['verified_at'])?' · '.$v['verified_at']:'');
        return ($row['verification_status']??'')==='legacy_unverified'?'Legacy — email not confirmed':'Not required';
    }
    public static function queue($submission) {
        global $wpdb;
        $email=strtolower($submission['confirmation_email']??$submission['values']['email']??'');if(!is_email($email))return new WP_Error('email','Enter a valid email address.');
        // Identical retries share one record; their payload never creates duplicate profiles.
        $fingerprint=hash_hmac('sha256',$submission['form_id'].':'.wp_json_encode($submission['values']),wp_salt('auth'));
        $lock='yn_queue_'.$fingerprint;if(!add_option($lock,time(),'','no')){if((int)get_option($lock)<time()-120)delete_option($lock);return new WP_Error('busy','This submission is being saved. Please try again in a moment.');}
        try {
            $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Yournotify_Form_Submissions::table().' WHERE verification_key=%s',$fingerprint),ARRAY_A);
            if($row){
                $data=json_decode($row['data'],true);$v=$data['verification']??[];
                if($row['verification_status']==='verified'&&($row['notification_status']!=='monthly_limit'||($v['expires']??0)>time()))return (int)$row['id'];
                if(($v['expires']??0)>time()&&!empty($v['mail_sent']))return (int)$row['id'];
                if(($v['expires']??0)>time())return self::send((int)$row['id']);
                $wpdb->update(Yournotify_Form_Submissions::table(),['verification_key'=>null,'verification_status'=>'expired'],['id'=>$row['id']]);
            }
            $limit=self::rate_limit('email',$email,3,HOUR_IN_SECONDS);if(is_wp_error($limit))return $limit;
            $submission['verification_key']=$fingerprint;
            $record=Yournotify_Form_Submissions::record($submission);if(is_wp_error($record))return $record;
            return self::send($record);
        } finally {delete_option($lock);}
    }
    public static function send($id) {
        return Yournotify_Form_Tools::lock('delivery:'.$id,function()use($id){return self::send_locked($id);});
    }
    private static function send_locked($id) {
        global $wpdb;$row=self::row($id);$data=json_decode($row['data']??'{}',true);$v=$data['verification']??[];
        if(!$row||$row['verification_status']!=='pending')return new WP_Error('verification','Submission is not awaiting confirmation.');
        if(!empty($v['last_sent'])&&$v['last_sent']>time()-60)return new WP_Error('wait','Please wait a minute before requesting another confirmation email.');
        $token=bin2hex(random_bytes(32));$v['token_hash']=hash('sha256',$token);$v['expires']=time()+DAY_IN_SECONDS;$v['last_sent']=time();$v['mail_sent']=false;
        $data['verification']=$v;
        if($wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data)],['id'=>$id])===false)return new WP_Error('storage','Could not save confirmation details. Please try again.');
        $url=add_query_arg(['action'=>'yournotify_confirm_email','submission'=>$id,'token'=>$token],admin_url('admin-post.php'));
        $email=$v['submission']['confirmation_email']??$v['submission']['values']['email'];
        $subject=get_bloginfo('name').' — Confirm your email';
        $body=Yournotify_Form_Email::render($subject,'Please confirm your email to complete your submission. This link expires in 24 hours. If you did not submit a form, you can ignore this email.',[],['label'=>'Confirm submission','url'=>$url],(string)$id);
        $sent=apply_filters('yournotify_verification_transport',null,$email,$subject,$body,$id);
        if($sent===null&&apply_filters('yournotify_preview_mode', false))$sent=true;
        if($sent===null)$sent=wp_mail($email,$subject,$body,Yournotify_Form_Email::headers());
        $data['verification']['mail_sent']=$sent===true;
        $wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data)],['id'=>$id]);
        return $sent===true?$id:new WP_Error('verification_delivery','Your details are saved, but the confirmation email could not be sent. Please retry in a minute or contact the website team.');
    }
    public static function validate_token($id,$token) {
        $row=self::row($id);$data=$row?json_decode($row['data'],true):[];$v=$data['verification']??[];
        if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token)||empty($v['token_hash'])||!hash_equals($v['token_hash'],hash('sha256',$token)))return new WP_Error('token','This confirmation link is not valid. Please use the link in your confirmation email.');
        if($row['verification_status']==='verified'){if($row['notification_status']==='monthly_limit'&&($v['expires']??0)<time())return new WP_Error('expired','This unsent request has expired. Submit a new request when your monthly allowance is available.');return $row;}
        if($row['verification_status']!=='pending'||($v['expires']??0)<time())return new WP_Error('expired','This confirmation link has expired. Please submit the form again to receive a new link.');
        return $row;
    }
    public static function confirm($id,$token) {
        $row=self::validate_token($id,$token);if(is_wp_error($row))return $row;
        return self::process($id);
    }
    public static function process($id) {
        return Yournotify_Form_Tools::lock('delivery:'.$id,function()use($id){return self::process_locked($id);});
    }
    private static function process_locked($id) {
        global $wpdb;$lock='yn_verify_'.$id;
        if(!add_option($lock,time(),'','no')){if((int)get_option($lock)<time()-120)delete_option($lock);return new WP_Error('busy','Your confirmation is being processed. Please try again in a moment.');}
        try {
            $row=self::row($id);$data=json_decode($row['data']??'{}',true);$v=$data['verification']??[];
            if(!$row||!in_array($row['verification_status'],['pending','verified'],true)||empty($v['submission']))return new WP_Error('verification','This submission cannot be processed.');
            $s=$v['submission'];$form=Yournotify_Forms::get($s['form_id']);
            if(!$form||!$form['active'])return new WP_Error('paused','This form is currently paused. Please contact the website team.');
            // Recheck live routing and taxonomy constraints before releasing a delayed request.
            $check=apply_filters('yournotify_verified_submission', $s, $id);if(is_wp_error($check))return $check;$s=$check;
            if($row['verification_status']==='pending'){
                if(($v['expires']??0)<time())return new WP_Error('expired','This link has expired. Please submit the form again.');
                $v['verified_at']=gmdate('c');$data['verification']=$v;
                if($wpdb->update(Yournotify_Form_Submissions::table(),['verification_status'=>'verified','data'=>wp_json_encode($data)],['id'=>$id])===false)return new WP_Error('storage','Confirmation could not be saved. Please try again.');
            }
            do_action('yournotify_email_verified',$id,$s);
            if(empty($v['processed'])){
                $processed=apply_filters('yournotify_form_recorded',true,$s,$id);if(is_wp_error($processed))return $processed;
                $data['verification']['processed']=true;
                $statuses=['data'=>wp_json_encode($data)];
                foreach(['list_status','notification_status','receipt_status'] as $field)if(in_array($row[$field],['awaiting_email','monthly_limit'],true))$statuses[$field]='pending';
                if($wpdb->update(Yournotify_Form_Submissions::table(),$statuses,['id'=>$id])===false)return new WP_Error('storage','Confirmation was saved. Please reopen your link to complete processing.');
            }
            $s['api_key']=get_option('yournotify_api_key','');
            $s['notification_email']=$s['notification_email']!==''?($form['notification_email']?:$s['notification_email']):'';
            // Service-request recipients are resolved again by the site filter, never from posted addresses.
            $s=apply_filters('yournotify_verified_submission',$s,$id);if(is_wp_error($s))return $s;
            return Yournotify_Form_Submissions::deliver($s,$id);
        } finally {delete_option($lock);}
    }
    public static function page() {
        nocache_headers();header('X-Robots-Tag: noindex, nofollow',true);header('Referrer-Policy: no-referrer',true);
        $id=absint(is_scalar($_REQUEST['submission']??null)?$_REQUEST['submission']:0);$token=is_string($_REQUEST['token']??null)?wp_unslash($_REQUEST['token']):'';
        $row=self::validate_token($id,$token);$result=null;
        // GET is read-only: security scanners cannot confirm ownership by following links.
        if(!is_wp_error($row)&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
            if(!wp_verify_nonce($_POST['_wpnonce']??'','yn_confirm_'.$id))$result=new WP_Error('nonce','Please reopen your confirmation link and try again.');
            else {$result=self::confirm($id,$token);do_action('yournotify_email_confirmation_completed',$id,$result);}
        }
        $error=is_wp_error($row)?$row:(is_wp_error($result)?$result:null);
        $title=$error?'Unable to confirm':($result===true?'Email confirmed':'Confirm your email');
        status_header($error?400:200);
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.esc_html($title.' | '.get_bloginfo('name')).'</title></head><body><main style="max-width:640px;margin:8vh auto;padding:24px;font:18px/1.6 system-ui;color:#202020">'.Yournotify_Form_Email::brand().'<h1>'.esc_html($title).'</h1>';
        if($error)echo '<p>'.esc_html($error->get_error_message()).'</p>';
        elseif($result===true)echo '<p>'.esc_html(apply_filters('yournotify_email_confirmed_message','Thank you. Your email has been confirmed and your submission has been received. ',$id)).'</p>';
        else {echo '<p>Confirm the email address used for your submission to '.esc_html(get_bloginfo('name')).'.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="yournotify_confirm_email"><input type="hidden" name="submission" value="'.$id.'"><input type="hidden" name="token" value="'.esc_attr($token).'">';wp_nonce_field('yn_confirm_'.$id);echo '<button type="submit" style="padding:12px 20px;font:inherit;background:#26202d;color:white;border:0;cursor:pointer">Confirm submission</button></form>';}
        if($result===true)do_action('yournotify_email_confirmed_page',$id);
        echo '<p><a href="'.esc_url(home_url('/')).'">Return to '.esc_html(get_bloginfo('name')).'</a></p></main></body></html>';exit;
    }
}
add_action('admin_post_nopriv_yournotify_confirm_email',['Yournotify_Form_Verification','page']);
add_action('admin_post_yournotify_confirm_email',['Yournotify_Form_Verification','page']);

add_action('admin_post_yournotify_retry_verified',function(){
 if(!current_user_can('manage_options'))wp_die('Not allowed.','',['response'=>403]);
 $id=absint($_GET['submission']??0);check_admin_referer('yn_retry_verified_'.$id);
 $row=Yournotify_Form_Verification::row($id);if(!$row||$row['verification_status']!=='verified')wp_die('Only email-confirmed submissions can be processed.');
 $result=Yournotify_Form_Verification::process($id);
 if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'Processing incomplete',['back_link'=>true]);
 wp_safe_redirect(add_query_arg(['page'=>'yournotify','tab'=>'forms','form_id'=>$row['form_id'],'section'=>'submissions'],admin_url('admin.php')));exit;
});
