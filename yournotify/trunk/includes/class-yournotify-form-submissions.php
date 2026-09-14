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
            PRIMARY KEY  (id),
            KEY form_id (form_id)
        ) $charset;");
    }
    public static function record($submission) {
        global $wpdb;
        $labels=[]; foreach ($submission['fields'] as $key=>$field) if ($field['active']) $labels[$key]=$field['label'];
        $result=$wpdb->insert(self::table(),['form_id'=>$submission['form_id'],'created_at'=>current_time('mysql'),'data'=>wp_json_encode(['values'=>$submission['values'],'labels'=>$labels]),'list_status'=>$submission['list_id'] !== '' ? 'pending' : 'not_requested','notification_status'=>$submission['notification_email'] !== '' ? 'pending' : 'not_requested']);
        return $result === false ? new WP_Error('storage','We could not save your submission. Please try again.') : (int)$wpdb->insert_id;
    }
    public static function deliver($submission,$record_id) {
        global $wpdb; $statuses=[];
        if ($submission['list_id'] !== '') {
            $sent=yournotify_send_subscription($submission);
            $statuses['list_status']=is_wp_error($sent) ? 'failed' : 'synced';
        }
        if ($submission['notification_email'] !== '') {
            $lines=[];
            foreach ($submission['fields'] as $key=>$field) if ($field['active']) $lines[]=$field['label'].': '.($submission['values'][$key] ?? '');
            $subject=preg_replace_callback('/\{([a-z][a-z0-9_]*)\}/',function($m) use ($submission){return sanitize_text_field($submission['values'][$m[1]] ?? '');},$submission['notification_subject']);
            $subject=sanitize_text_field($subject);
            $headers=[]; if (!empty($submission['contact']['email'])) $headers[]='Reply-To: '.$submission['contact']['email'];
            $sent_mail=wp_mail($submission['notification_email'],$subject ?: 'New form submission',implode("\n\n",$lines),$headers);
            $statuses['notification_status']=$sent_mail ? 'sent' : 'failed';
        }
        if ($statuses) $wpdb->update(self::table(),$statuses,['id'=>$record_id]);
        if (($statuses['list_status'] ?? '') === 'failed') return new WP_Error('list_delivery','Your details were saved, but list sync could not be completed. Please contact the website team.');
        if (($statuses['notification_status'] ?? '') === 'failed') return new WP_Error('notification_delivery','Your submission was saved, but the email notification could not be sent. Please contact the website team.');
        return true;
    }
    public static function admin_list($id,$base) {
        if (!current_user_can('manage_options')) return;
        global $wpdb; $table=self::table();
        $page=isset($_GET['submission_page']) && is_scalar($_GET['submission_page']) ? max(1,min(100000,absint($_GET['submission_page']))) : 1;
        $count=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE form_id=%d",$id));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE form_id=%d ORDER BY id DESC LIMIT 20 OFFSET %d",$id,($page-1)*20),ARRAY_A);
        echo '<p>'.(int)$count.' submissions. Latest first.</p><table class="widefat striped"><thead><tr><th scope="col">Received</th><th scope="col">Collected fields</th><th scope="col">List sync</th><th scope="col">Email notification</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $data=json_decode($row['data'],true) ?: [];
            echo '<tr><td>'.esc_html($row['created_at']).'</td><td>';
            foreach (($data['values'] ?? []) as $key=>$value) echo '<p><strong>'.esc_html($data['labels'][$key] ?? $key).':</strong> '.nl2br(esc_html($value)).'</p>';
            echo '</td><td>'.esc_html(str_replace('_',' ',$row['list_status'])).'</td><td>'.esc_html(str_replace('_',' ',$row['notification_status'])).'</td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="4">No submissions on this page.</td></tr>';
        echo '</tbody></table><p>';
        foreach (['Previous'=>$page-1,'Next'=>$page+1] as $label=>$target) if ($target>=1 && ($target-1)*20<$count) echo '<a class="button" href="'.esc_url(add_query_arg(['form_id'=>$id,'section'=>'submissions','submission_page'=>$target],$base)).'">'.esc_html($label).'</a> ';
        echo '</p>';
    }
}
