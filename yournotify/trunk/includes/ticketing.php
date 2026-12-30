<?php
/** Customer support integration. Independent from Live Chat activation. */
defined('ABSPATH') || exit;
class Yournotify_Ticketing {
 const OPTION='yournotify_ticketing';
 static function settings(){ $s=get_option(self::OPTION,[]);return is_array($s)?$s:[]; }
 static function sanitize($input){$input=is_array($input)?$input:[];$id=Yournotify_Live_Chat::widget_id($input['portal_id']??'');if((!empty($input['enabled'])||!empty($input['portal_id']))&&!$id){add_settings_error(self::OPTION,'portal_id',__('Enter a valid Ticketing portal ID.','yournotify'));return self::settings();}return ['enabled'=>!empty($input['enabled']),'portal_id'=>$id];}
 static function boot(){add_action('admin_init',function(){register_setting(self::OPTION,self::OPTION,['type'=>'array','sanitize_callback'=>[__CLASS__,'sanitize'],'show_in_rest'=>false]);});add_shortcode('yournotify_support',[__CLASS__,'shortcode']);}
 static function page_has_chat(){
  if(!is_singular())return false;
  $post=get_post();if(!$post||!has_shortcode($post->post_content,'yournotify_support'))return false;
  if(!preg_match_all('/'.get_shortcode_regex(['yournotify_support']).'/s',$post->post_content,$matches,PREG_SET_ORDER))return false;
  foreach($matches as $match){if($match[1]==='['&&$match[6]===']')continue;$atts=shortcode_parse_atts($match[3]);if(is_array($atts)&&in_array($atts['channel']??'tickets',['livechat','both'],true))return true;}
  return false;
 }
 static function shortcode($atts=[]){
  if(is_admin()||is_feed()||apply_filters('yournotify_preview_mode',false))return '';
  $atts=shortcode_atts(['channel'=>'tickets','display'=>'embedded','height'=>'700'],$atts,'yournotify_support');
  if(!in_array($atts['channel'],['tickets','livechat','both'],true)||!in_array($atts['display'],['embedded','button'],true))return '';
  $config=[];$tickets=self::settings();$chat=Yournotify_Live_Chat::settings();
  if(in_array($atts['channel'],['tickets','both'],true)&&!empty($tickets['enabled'])&&Yournotify_Live_Chat::widget_id($tickets['portal_id']??''))$config['ticketing']=$tickets['portal_id'];
  if(in_array($atts['channel'],['livechat','both'],true)&&!empty($chat['enabled'])&&Yournotify_Live_Chat::widget_id($chat['widget_id']??''))$config['livechat']=$chat['widget_id'];
  if(!$config)return '';
  wp_enqueue_script('yournotify-support',plugins_url('../assets/js/support.js',__FILE__),[], '2.6.5',['strategy'=>'defer','in_footer'=>true]);
  $height=max(360,min(1200,(int)$atts['height']));
  $label=$atts['channel']==='livechat'?__('Live Chat','yournotify'):($atts['channel']==='tickets'?__('Support tickets','yournotify'):__('Support','yournotify'));
  $data=' data-yn-support="'.esc_attr(wp_json_encode($config)).'"';
  if($atts['display']==='button')return '<button type="button" class="wp-element-button"'.$data.'>'.esc_html($label).'</button>';
  return '<div'.$data.' style="height:'.esc_attr($height).'px;width:100%"></div>';
 }
 static function admin_page(){if(!current_user_can('manage_options'))return;$s=self::settings(); ?>
 <form method="post" action="options.php"><?php settings_fields(self::OPTION);settings_errors(self::OPTION); ?>
 <table class="form-table"><tr><th><?php esc_html_e('Ticketing','yournotify'); ?></th><td><input type="hidden" name="yournotify_ticketing[enabled]" value="0"><label><input type="checkbox" name="yournotify_ticketing[enabled]" value="1" <?php checked(!empty($s['enabled'])); ?>> <?php esc_html_e('Enable','yournotify'); ?></label></td></tr>
 <tr><th><label for="yn-ticketing-portal"><?php esc_html_e('Portal ID','yournotify'); ?></label></th><td><input id="yn-ticketing-portal" name="yournotify_ticketing[portal_id]" class="regular-text" value="<?php echo esc_attr($s['portal_id']??''); ?>"></td></tr>
 <tr><th><?php esc_html_e('Embed','yournotify'); ?></th><td><code>[yournotify_support channel="tickets"]</code></td></tr>
 <tr><th><?php esc_html_e('Open button','yournotify'); ?></th><td><code>[yournotify_support channel="tickets" display="button"]</code></td></tr>
 <tr><th><?php esc_html_e('Live Chat and Ticketing','yournotify'); ?></th><td><code>[yournotify_support channel="both" display="button"]</code></td></tr></table>
 <p><a href="https://web.yournotify.com/docs#ticketing" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Integration documentation','yournotify'); ?></a></p>
 <?php submit_button(); ?></form><?php }
}
Yournotify_Ticketing::boot();
