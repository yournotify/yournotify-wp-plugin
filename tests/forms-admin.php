<?php
if(wp_parse_url(home_url(),PHP_URL_HOST)!=='127.0.0.1')exit;
add_filter('wp_die_handler',function(){return function($message){throw new RuntimeException(wp_strip_all_tags($message));};});
add_filter('wp_redirect',function($url){throw new RuntimeException('redirect:'.$url);});
global $wpdb;$wpdb->query('START TRANSACTION');$checks=0;
try{
 wp_set_current_user(0);$_POST=['name'=>'QA','list_id'=>'201'];
 try{Yournotify_Forms::handle_save();throw new Exception('Permission check failed');}catch(RuntimeException $e){if(strpos($e->getMessage(),'not allowed')===false)throw $e;$checks++;}
 wp_set_current_user(1);$_REQUEST=$_POST=['_wpnonce'=>'bad'];
 try{Yournotify_Forms::handle_save();throw new Exception('Nonce check failed');}catch(RuntimeException $e){$checks++;}
 $_POST=['_wpnonce'=>wp_create_nonce('yournotify_form_save'),'id'=>'0','name'=>'QA admin save','list_id'=>'205','active'=>1];$_REQUEST=$_POST;
 try{Yournotify_Forms::handle_save();throw new Exception('Expected redirect');}catch(RuntimeException $e){if(strpos($e->getMessage(),'redirect:')!==0)throw $e;$checks++;}
 $id=(int)$wpdb->get_var("SELECT id FROM ".Yournotify_Forms::table()." WHERE name='QA admin save'");
 if(!$id)throw new Exception('Create failed');$checks++;
 $_POST['id']=(string)$id;$_POST['list_id']='206';$_POST['active']=0;$_REQUEST=$_POST;
 try{Yournotify_Forms::handle_save();}catch(RuntimeException $e){if(strpos($e->getMessage(),'redirect:')!==0)throw $e;}
 $form=Yournotify_Forms::get($id);if($form['list_id']!=='206'||$form['active']!=0)throw new Exception('Edit/pause failed');$checks++;
}finally{$wpdb->query('ROLLBACK');wp_cache_flush();}
WP_CLI::success($checks.' admin capability, nonce, create, edit and pause checks passed.');
