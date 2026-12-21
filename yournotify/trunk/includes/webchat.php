<?php
/** Public widget integration. The widget ID is an embed identifier, never an API secret. */
defined('ABSPATH')||exit;
function yournotify_webchat_id($value){$value=is_string($value)?strtolower(trim($value)):'';return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/',$value)?$value:'';}
add_action('admin_init',function(){
 register_setting('yournotify_webchat','yournotify_webchat_id',['type'=>'string','sanitize_callback'=>'yournotify_webchat_id']);
 register_setting('yournotify_webchat','yournotify_webchat_enabled',['type'=>'boolean','sanitize_callback'=>fn($v)=>(bool)$v]);
});
add_action('admin_menu',function(){add_submenu_page('yournotify','WebChat','WebChat','manage_options','yournotify-webchat',function(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>Yournotify WebChat</h1><form method="post" action="options.php">';settings_fields('yournotify_webchat');
 echo '<table class="form-table"><tr><th scope="row">Website chat</th><td><label><input type="checkbox" name="yournotify_webchat_enabled" value="1" '.checked(get_option('yournotify_webchat_enabled'),true,false).'> Enabled</label></td></tr><tr><th scope="row"><label for="yn-widget-id">Widget ID</label></th><td><input id="yn-widget-id" class="regular-text" name="yournotify_webchat_id" value="'.esc_attr(get_option('yournotify_webchat_id','')).'" pattern="[a-fA-F0-9-]{36}"><p class="description">Use the ID from this website’s Yournotify workspace. Branding, required fields and the contact list are managed in Yournotify.</p></td></tr></table>';
 submit_button();echo '</form><p><a href="https://web.yournotify.com/conversations/webchat/setting" target="_blank" rel="noopener noreferrer">Manage WebChat settings ↗</a></p></div>';
});});
add_action('wp_enqueue_scripts',function(){
 if(!get_option('yournotify_webchat_enabled')||(apply_filters('yournotify_preview_mode', false)))return;
 $id=yournotify_webchat_id(get_option('yournotify_webchat_id',''));if(!$id)return;
 wp_enqueue_script('yournotify-webchat-loader',plugins_url('../assets/js/webchat.js',__FILE__),[],'2.3.10.1',['strategy'=>'defer','in_footer'=>true]);
 wp_localize_script('yournotify-webchat-loader','YournotifyWebChat',['url'=>'https://web.yournotify.com/api/webchat/embed/'.$id.'.js']);
});
