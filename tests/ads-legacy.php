<?php
// Standalone adapter migration without a database or live ad traffic.
define('ABSPATH',__DIR__);
$opts=[];$hooks=[];
function get_option($k,$d=[]){global $opts;return $opts[$k]??$d;}
function add_action($k,$cb){global $hooks;$hooks[$k][]=$cb;}
function add_filter($k,$cb,$priority=10){add_action($k,$cb);}
function add_shortcode($k,$cb){}
function wp_register_script(...$a){}
function register_block_type(...$a){}
function add_settings_error(...$a){}
function plugins_url($p,$f){return $p;}
function wp_enqueue_script(...$a){}
function sanitize_key($v){return $v;}
function is_feed(){return false;}
function is_singular($t=''){return $t==='post';}
function get_queried_object_id(){return 1;}
function wp_get_post_categories(...$a){return [];}
function wp_get_post_tags(...$a){return [];}
function is_wp_error($v){return false;}
function wp_json_encode($v){return json_encode($v);}
function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES);}
function has_shortcode($s,$k){return str_contains($s,'['.$k);}
function is_admin(){return false;}
function is_main_query(){return true;}
function in_the_loop(){return true;}
function post_password_required(){return false;}
function is_front_page(){return false;}
function check($v,$label){if(!$v)throw new Exception($label);}
require __DIR__.'/../yournotify/trunk/includes/class-yournotify-ads.php';
$opts['yournotify_ads']=['publicKey'=>'yn_pub_'.str_repeat('a',36),'enabled'=>true,'test'=>false,'articles'=>false,'article_footer_enabled'=>true,'sidebars'=>true,'placements'=>['article'=>'old-unused','article_footer'=>'footer-id','tools_sidebar'=>'tools-id','experts_sidebar'=>'experts-id']];
foreach($hooks['init'] as $cb)$cb();
check(str_contains(Yournotify_Ads::content('body'),'footer-id'),'Existing footer must survive');
check(!str_contains(Yournotify_Ads::content('body'),'old-unused'),'Old unused article must not replace footer');
ob_start();foreach($hooks['mta_tool_sidebar'] as $cb)$cb();$html=ob_get_clean();check(str_contains($html,'tools-id'),'Tools sidebar survives');
check(str_contains(Yournotify_Ads::render(['placement'=>'experts_sidebar']),'experts-id'),'Existing shortcode survives');
$raw='body [yournotify_ad placement="manual"]';check(Yournotify_Ads::content($raw)===$raw,'No duplicate automatic slot');
$next=Yournotify_Ads::settings();$next['articles']=false;$next['sidebars']=false;unset($next['article_footer_enabled']);
$opts['yournotify_ads']=Yournotify_Ads::sanitize($next);
check(Yournotify_Ads::content('body')==='body','Disabling migrated footer persists');
check($opts['yournotify_ads']['placements']['tools_sidebar']==='tools-id','Disabled sidebar retains placement');
ob_start();foreach($hooks['mta_tool_sidebar'] as $cb)$cb();check(ob_get_clean()==='','Disabled sidebar renders nothing');
check($opts['yournotify_ads']['test']===false,'Live/test mode preserved');
echo "Passed legacy article, sidebar, shortcode, deduplication, disabled state and mode tests.\n";
