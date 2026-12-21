<?php
/** Per-form submitter copies. Delivery and retries never repeat the provider notification or list sync. */
defined('ABSPATH') || exit;
class Yournotify_Form_Receipts {
    public static function prepare($submission) {
        $form=Yournotify_Forms::get($submission['form_id']);
        $email=sanitize_email($submission['confirmation_email']??$submission['values']['email']??'');
        if(empty($form['receipt_enabled'])||!is_email($email))return null;
        return ['email'=>$email,'subject'=>sanitize_text_field($form['receipt_subject']?:get_bloginfo('name').' — Submission received'),'message'=>trim($form['receipt_message']??'') ?: 'Thank you. We have received your submission.','rows'=>Yournotify_Form_Email::rows($submission),'attempts'=>0];
    }
    public static function send($record_id) {
        return Yournotify_Form_Tools::lock('delivery:'.$record_id,function()use($record_id){return self::send_locked($record_id);});
    }
    private static function send_locked($record_id) {
        global $wpdb;$record_id=absint($record_id);$lock='yournotify_receipt_lock_'.$record_id;
        if(!add_option($lock,time(),'','no')){if((int)get_option($lock)<time()-120)delete_option($lock);return;}
        try{
            $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Yournotify_Form_Submissions::table().' WHERE id=%d',$record_id),ARRAY_A);
            if(!Yournotify_Form_Verification::can_process($record_id)||!$row||!in_array($row['receipt_status'],['pending','failed'],true))return;
            $form=Yournotify_Forms::get($row['form_id']);if(!$form||!$form['active'])return;
            $data=json_decode($row['data'],true);$receipt=$data['receipt']??null;
            if(!$receipt||!is_email($receipt['email']??'')||($receipt['attempts']??0)>=5)return;
            $body=Yournotify_Form_Email::render($receipt['subject'],$receipt['message']??'Thank you. We have received your submission.',$receipt['rows']??array_combine(array_values($data['labels']??[]),array_map(fn($k)=>$data['values'][$k]??'',array_keys($data['labels']??[]))),apply_filters('yournotify_receipt_action',[],$record_id),(string)$record_id);
            $sent=apply_filters('yournotify_receipt_transport',null,$receipt['email'],$receipt['subject'],$body,$record_id);
            // A mock transport may exercise delivery locally; the default preview never sends.
            if($sent===null&&apply_filters('yournotify_preview_mode', false)){$wpdb->update(Yournotify_Form_Submissions::table(),['receipt_status'=>'preview_saved'],['id'=>$record_id]);return;}
            if($sent===null)$sent=wp_mail($receipt['email'],$receipt['subject'],$body,Yournotify_Form_Email::headers());
            $receipt['attempts']=($receipt['attempts']??0)+1;$receipt['last_attempt']=gmdate('c');$data['receipt']=$receipt;
            $wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data),'receipt_status'=>$sent===true?'sent':'failed'],['id'=>$record_id]);
            wp_clear_scheduled_hook('yournotify_retry_receipt',[$record_id]);
            if($sent!==true&&$receipt['attempts']<5)wp_schedule_single_event(time()+300*(2**($receipt['attempts']-1)),'yournotify_retry_receipt',[$record_id]);
        }finally{delete_option($lock);}
    }
}
add_action('yournotify_submission_delivered',function($submission,$record){if(empty($submission['skip_receipt']))Yournotify_Form_Receipts::send($record);},20,2);
add_action('yournotify_retry_receipt',['Yournotify_Form_Receipts','send']);
