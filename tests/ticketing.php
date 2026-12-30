<?php
if (!defined('ABSPATH') || !defined('WP_CLI')) exit;
if (wp_parse_url(home_url(),PHP_URL_HOST)!=='127.0.0.1') WP_CLI::error('Local only.');
add_filter('pre_http_request',fn()=>new WP_Error('test_blocked','No external requests'));
add_filter('pre_wp_mail','__return_false',PHP_INT_MAX);
global $wpdb;$wpdb->query('START TRANSACTION');$checks=0;
$check=function($ok,$name)use(&$checks){if(!$ok)throw new RuntimeException($name);$checks++;};
try{
$id='00000000-0000-4000-8000-000000000001';
delete_option('yournotify_ticketing');delete_option('yournotify_livechat');
$check(Yournotify_Ticketing::shortcode()==='','Disabled channels render nothing');
update_option('yournotify_ticketing',['enabled'=>true,'portal_id'=>$id]);
$html=Yournotify_Ticketing::shortcode();
$check(str_contains($html,'ticketing')&&!str_contains($html,'livechat'),'Ticketing does not enable chat');
$check(Yournotify_Ticketing::shortcode(['channel'=>'livechat'])==='','Disabled chat stays disabled');
$check(!str_contains($html,'api_key')&&!str_contains($html,'Authorization'),'Only public config');
$check(Yournotify_Ticketing::sanitize(['portal_id'=>'https://evil.test','enabled'=>1])===Yournotify_Ticketing::settings(),'Invalid identifier preserves valid configuration');
update_option('yournotify_livechat',['enabled'=>true,'widget_id'=>$id]);
$html=Yournotify_Ticketing::shortcode(['channel'=>'both','display'=>'button']);
$check(str_contains($html,'<button')&&str_contains($html,'livechat')&&str_contains($html,'ticketing'),'Combined button includes both enabled channels');
update_option('yournotify_ticketing',['enabled'=>false,'portal_id'=>$id]);
$html=Yournotify_Ticketing::shortcode(['channel'=>'both']);
$check(!str_contains($html,'ticketing')&&str_contains($html,'livechat'),'Ticket disable leaves chat available');
$check(Yournotify_Ticketing::shortcode(['channel'=>'invalid'])==='','Unknown channel rejected');
global $wp_query,$post;$savedPost=$post;$savedSingular=$wp_query->is_singular;
$wp_query->is_singular=true;$post=get_post(wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>'Support test','post_content'=>'[yournotify_support channel="both"]']));
$check(Yournotify_Ticketing::page_has_chat(),'Combined shortcode suppresses duplicate launcher');
wp_dequeue_script('yournotify-livechat-loader');Yournotify_Live_Chat::enqueue();$check(!wp_script_is('yournotify-livechat-loader','enqueued'),'Chat embed loads no floating launcher');
wp_update_post(['ID'=>$post->ID,'post_content'=>'[yournotify_support channel="tickets"]']);$post=get_post($post->ID);$check(!Yournotify_Ticketing::page_has_chat(),'Ticket-only pages preserve normal chat launcher');
$wp_query->is_singular=$savedSingular;$post=$savedPost;
wp_set_current_user(0);ob_start();Yournotify_Ticketing::admin_page();$html=ob_get_clean();$check($html==='','Non-admin cannot render settings');
}finally{$wpdb->query('ROLLBACK');wp_cache_flush();}
WP_CLI::success($checks.' Ticketing checks passed. No external requests.');
