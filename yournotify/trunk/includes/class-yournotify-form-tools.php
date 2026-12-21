<?php
defined('ABSPATH') || exit;

/** Shared form configuration. Website-specific workflows use the existing hooks. */
class Yournotify_Form_Tools {
    public static function appearance($input) {
        if (!is_array($input)) return [];
        $out=[];
        foreach (['accent','background','text'] as $key) {
            $color=is_string($input[$key]??null)?sanitize_hex_color($input[$key]):null;
            if ($color) $out[$key]=$color;
        }
        if (isset($input['width']) && is_scalar($input['width']) && (int)$input['width']>0) $out['width']=min(1200,max(240,(int)$input['width']));
        return $out;
    }
    public static function style($form) {
        $settings=self::appearance(json_decode($form['appearance']??'[]',true)); $style='';
        foreach (['accent','background','text'] as $key) if (isset($settings[$key])) $style.='--yn-form-'.$key.':'.$settings[$key].';';
        foreach (['background'=>'background-color','text'=>'color'] as $key=>$property) if(isset($settings[$key]))$style.=$property.':'.$settings[$key].';';
        if (isset($settings['width'])) $style.='max-width:'.$settings['width'].'px;';
        return $style;
    }
    public static function contact($fields,$values) {
        $contact=[];
        foreach ($fields as $key=>$field) {
            if (empty($field['active'])) continue;
            $target=$field['sync_to']??''; $value=$values[$key]??'';
            if ($target==='' || $value==='') continue;
            if (str_starts_with($target,'attribute:')) $contact['attribs'][substr($target,10)]=$value;
            elseif (in_array($target,['name','firstname','lastname','email','telephone'],true)) $contact[$target]=$value;
        }
        if (empty($contact['name'])) {
            $name=trim(($contact['firstname']??$contact['attribs']['first_name']??'').' '.($contact['lastname']??$contact['attribs']['last_name']??''));
            if ($name!=='') $contact['name']=$name;
        }
        return $contact;
    }
    public static function lock($id,$callback) {
        global $wpdb;
        $name='yn_'.hash('sha256',$wpdb->prefix.':'.$id);
        $name=substr($name,0,64);
        if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$name))!==1) return new WP_Error('busy','This submission is being processed. Please try again shortly.');
        try {return $callback();} finally {$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$name));}
    }
    public static function process_record($submission,$id) {
        return self::lock('delivery:'.$id,function()use($submission,$id){
            global $wpdb;
            $row=Yournotify_Form_Verification::row($id);$data=json_decode($row['data']??'{}',true);
            if (!empty($data['record_processed'])) return true;
            $result=apply_filters('yournotify_form_recorded',true,$submission,$id);
            if (is_wp_error($result)) return $result;
            // Reload because extension hooks can update the same record.
            $row=Yournotify_Form_Verification::row($id);$data=json_decode($row['data']??'{}',true);
            $data['record_processed']=true;
            return $wpdb->update(Yournotify_Form_Submissions::table(),['data'=>wp_json_encode($data)],['id'=>$id])===false?new WP_Error('storage','Unable to save processing status.'):true;
        });
    }
    public static function lists() {
        if (!current_user_can('manage_options')) wp_send_json_error(['message'=>'Not allowed.'],403);
        check_ajax_referer('yournotify_lists');
        $page=max(1,absint($_GET['page']??1));$search=sanitize_text_field(is_scalar($_GET['search']??'')?wp_unslash($_GET['search']??''):'');
        $response=Yournotify_API::request('lists?'.http_build_query(['per_page'=>100,'page'=>$page,'search'=>$search,'options'=>'1','counts'=>'0']));
        if (is_wp_error($response)||!Yournotify_API::is_success($response)) wp_send_json_error(['message'=>'Unable to load lists. Check your connection and retry.'],502);
        $data=$response['data']??[];$items=[];
        foreach (($data['results']??[]) as $item) if (!empty($item['id'])) $items[]=['id'=>(string)$item['id'],'name'=>sanitize_text_field($item['name']??('List #'.$item['id']))];
        wp_send_json_success(['items'=>$items,'more'=>isset($data['has_more'])?(bool)$data['has_more']:$page*50<(int)($data['total']??0)]);
    }
    public static function privacy($email,$page=1,$erase=false) {
        global $wpdb;$table=Yournotify_Form_Submissions::table();
        // Scan in bounded pages; exact address comparison avoids substring matches.
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id,form_id,data FROM $table ORDER BY id LIMIT 100 OFFSET %d",(max(1,(int)$page)-1)*100),ARRAY_A);
        $items=[];$removed=false;$retained=false;
        foreach ($rows as $row) {
            $data=json_decode($row['data'],true)?:[];$matches=false;
            foreach (($data['values']??[]) as $value) if (is_string($value)&&strtolower(trim($value))===strtolower($email)) $matches=true;
            if (!$matches) continue;
            if ($erase) {
                // Keep row IDs while paging to avoid skipping later matching submissions.
                $result=self::lock('delivery:'.$row['id'],function()use($wpdb,$table,$row){
                    self::cancel((int)$row['id']);
                    return $wpdb->update($table,['data'=>'{}','verification_status'=>'erased','verification_key'=>null,'request_key'=>null,'list_status'=>'erased','notification_status'=>'erased','receipt_status'=>'erased'],['id'=>$row['id']]);
                });
                if (is_wp_error($result)||$result===false) $retained=true;else $removed=true;
            } else {
                $fields=[];foreach (($data['values']??[]) as $key=>$value) $fields[]=['name'=>$data['labels'][$key]??$key,'value'=>is_scalar($value)?(string)$value:wp_json_encode($value)];
                $items[]=['group_id'=>'yournotify-forms','group_label'=>'Yournotify form submissions','item_id'=>'yournotify-submission-'.$row['id'],'data'=>$fields];
            }
        }
        return $erase?['items_removed'=>$removed,'items_retained'=>$retained,'messages'=>$retained?['A submission is being processed. Please retry erasure.']:[],'done'=>count($rows)<100]:['data'=>$items,'done'=>count($rows)<100];
    }
    public static function cancel($id) {
        foreach (['yournotify_retry_receipt','yournotify_retry_list_sync','yournotify_retry_notification'] as $hook) wp_clear_scheduled_hook($hook,[$id]);
    }
    public static function prune() {
        global $wpdb;
        foreach (Yournotify_Forms::all() as $form) {
            if (empty($form['retention_days'])) continue;
            $cutoff=wp_date('Y-m-d H:i:s',time()-(int)$form['retention_days']*DAY_IN_SECONDS,wp_timezone());
            $ids=$wpdb->get_col($wpdb->prepare('SELECT id FROM '.Yournotify_Form_Submissions::table()." WHERE form_id=%d AND created_at<%s AND list_status NOT IN ('pending','awaiting_email') AND notification_status NOT IN ('pending','awaiting_email') AND receipt_status NOT IN ('pending','awaiting_email') ORDER BY id LIMIT 100",$form['id'],$cutoff));
            foreach ($ids as $id) self::lock('delivery:'.$id,function()use($wpdb,$id){self::cancel((int)$id);$wpdb->delete(Yournotify_Form_Submissions::table(),['id'=>$id]);});
        }
    }
}
add_action('wp_ajax_yournotify_form_lists',['Yournotify_Form_Tools','lists']);
add_action('yournotify_forms_prune',['Yournotify_Form_Tools','prune']);
add_action('init',function(){
    if (!wp_next_scheduled('yournotify_forms_prune')) wp_schedule_event(time()+DAY_IN_SECONDS,'daily','yournotify_forms_prune');
});
add_filter('wp_privacy_personal_data_exporters',function($items){$items['yournotify-forms']=['exporter_friendly_name'=>'Yournotify forms','callback'=>[Yournotify_Form_Tools::class,'privacy']];return $items;});
add_filter('wp_privacy_personal_data_erasers',function($items){$items['yournotify-forms']=['eraser_friendly_name'=>'Yournotify forms','callback'=>function($email,$page){return Yournotify_Form_Tools::privacy($email,$page,true);}];return $items;});

add_action('init',function(){
    wp_register_script('yournotify-form-block',plugins_url('../assets/js/form-block.js',__FILE__),['wp-blocks','wp-element','wp-components','wp-block-editor'],'2.5.0',true);
    register_block_type('yournotify/form',['api_version'=>3,'editor_script'=>'yournotify-form-block','attributes'=>['id'=>['type'=>'integer','default'=>0]],'render_callback'=>function($attrs){return !empty($attrs['id'])?yournotify_render_form(['id'=>(int)$attrs['id']]):'';}]);
});
add_action('enqueue_block_editor_assets',function(){
    $forms=[];foreach(Yournotify_Forms::all() as $form)if($form['active'])$forms[]=['label'=>$form['name'],'value'=>(int)$form['id']];
    wp_localize_script('yournotify-form-block','YournotifyForms',$forms);
});
