<?php
if (!defined('ABSPATH') || strpos(home_url(), '127.0.0.1') === false) throw new Exception('Local WordPress only');
function yn_ad_assert($condition,$message) {if(!$condition)throw new Exception($message);}
$old=get_option('yournotify_ads',null);
try {
 $settings=Yournotify_Ads::sanitize(['publicKey'=>'yn_pub_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','enabled'=>'1','test'=>'1','placements'=>['article'=>'placement_test','manual'=>'manual_test'],'articles'=>'1']);
 yn_ad_assert($settings['test']===true && $settings['persistViewer']===false,'Safe defaults');
 update_option('yournotify_ads',$settings);
 $html=do_shortcode('[yournotify_ad placement="manual"]');
 yn_ad_assert(strpos($html,'manual_test')!==false,'Shortcode placement');
 yn_ad_assert(strpos($html,'yn_pub_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa')!==false,'Public key rendered');
 yn_ad_assert(strpos($html,'&quot;test&quot;:true')!==false,'Test mode rendered');
 yn_ad_assert(wp_script_is('yournotify-publisher-sdk','enqueued'),'Shared SDK enqueued');
 yn_ad_assert(wp_script_is('yournotify-publisher-mount','enqueued'),'Adapter enqueued');
 yn_ad_assert(Yournotify_Ads::render(['placement'=>'unknown'])==='','Unknown placement empty');
 yn_ad_assert(WP_Block_Type_Registry::get_instance()->is_registered('yournotify/ad'),'Editor block registered');
 $block=render_block(['blockName'=>'yournotify/ad','attrs'=>['placement'=>'manual'],'innerBlocks'=>[],'innerHTML'=>'','innerContent'=>[]]);
 yn_ad_assert(strpos($block,'manual_test')!==false,'Dynamic block renders saved placement');
 $bad=Yournotify_Ads::sanitize(['publicKey'=>'<script>alert(1)</script>']);yn_ad_assert($bad===$settings,'Invalid key preserves configuration');
 $settings['enabled']=false;update_option('yournotify_ads',$settings);yn_ad_assert(do_shortcode('[yournotify_ad]')==='','Disabled adapter is inert');
 echo "Ads integration passed: settings, public key, test mode, shortcode, dynamic block, shared SDK, disabled/no-fill configuration.\n";
} finally {if($old===null)delete_option('yournotify_ads');else update_option('yournotify_ads',$old);}
