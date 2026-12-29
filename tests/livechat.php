<?php
/** Local WordPress integration test; no HTTP or email; saved options roll back. */
if (!defined('ABSPATH') || !defined('WP_CLI')) exit;
if (wp_parse_url(home_url(), PHP_URL_HOST) !== '127.0.0.1') WP_CLI::error('Local WordPress only.');
add_filter('pre_http_request', function () { return new WP_Error('test_http_blocked', 'External requests disabled during tests'); });
add_filter('pre_wp_mail', '__return_false', PHP_INT_MAX);
global $wpdb;
$wpdb->query('START TRANSACTION');
$checks=0;
$check=function($condition,$name) use (&$checks) { if (!$condition) throw new RuntimeException($name); $checks++; };
try {
    delete_option('yournotify_livechat'); delete_option('yournotify_livechat_migrated');
    delete_option('yournotify_webchat_id'); delete_option('yournotify_webchat_enabled');
    Yournotify_Live_Chat::migrate();
    $check(Yournotify_Live_Chat::settings()===[], 'New installations remain disabled');
    Yournotify_Live_Chat::enqueue();
    $check(!wp_script_is('yournotify-livechat-loader','enqueued'), 'Disabled widget loads no script');
    delete_option('yournotify_livechat_migrated');
    $id='00000000-0000-4000-8000-000000000001';
    update_option('yournotify_webchat_id',$id); update_option('yournotify_webchat_enabled',1);
    Yournotify_Live_Chat::migrate();
    $s=Yournotify_Live_Chat::settings();
    $check($s===['widget_id'=>$id,'enabled'=>true], 'Existing configuration migrates intact');
    $check(get_option('yournotify_webchat_id',null)===null && get_option('yournotify_webchat_enabled',null)===null,'Old options are removed');
    Yournotify_Live_Chat::migrate();
    $check(Yournotify_Live_Chat::settings()===$s,'Migration is idempotent');
    foreach (['../x.js','https://example.com/evil.js','<script>', ['id'], ''] as $value) {
        $check(Yournotify_Live_Chat::sanitize(['widget_id'=>$value,'enabled'=>1])===$s,'Invalid enabled widget rejected');
    }
    $check(Yournotify_Live_Chat::sanitize(['widget_id'=>$id,'enabled'=>0])===['widget_id'=>$id,'enabled'=>false],'Disable preserves widget ID');
    Yournotify_Live_Chat::enqueue(); Yournotify_Live_Chat::enqueue();
    $scripts=wp_scripts();
    $check(count(array_filter($scripts->queue,fn($h)=>$h==='yournotify-livechat-loader'))===1,'Repeated enqueue has one loader');
    $data=$scripts->get_data('yournotify-livechat-loader','data');
    $check(str_contains($data,'/livechat/embed/'.$id.'.js') && !str_contains($data,'Authorization') && !str_contains($data,'api_key'),'Public config contains public ID only');
    wp_dequeue_script('yournotify-livechat-loader');
    add_filter('yournotify_preview_mode','__return_true'); Yournotify_Live_Chat::enqueue(); remove_filter('yournotify_preview_mode','__return_true');
    $check(!wp_script_is('yournotify-livechat-loader','enqueued'),'Preview does not load widget');
    wp_set_current_user(0); ob_start(); Yournotify_Live_Chat::admin_page(); $html=ob_get_clean();
    $check($html==='','Non-admin cannot render settings');
    $admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']); wp_set_current_user((int)$admin[0]);
    do_action('admin_init');
    require_once dirname(__DIR__).'/yournotify/trunk/admin-settings-tabbed.php';
    $_GET['tab']='livechat'; ob_start(); yournotify_settings_page_tabbed(); $html=ob_get_clean();
    $check(str_contains($html,'nav-tab-active') && str_contains($html,'Live Chat') && str_contains($html,'_wpnonce'),'Standard tab uses WordPress settings/nonce');
    $check(!str_contains($html,'yournotify-webchat') && !str_contains($html,'yournotify_webchat'),'No old UI route or fields');
} finally { $wpdb->query('ROLLBACK'); wp_cache_flush(); }
WP_CLI::success($checks.' Live Chat checks passed. No external requests; fixture options rolled back.');
