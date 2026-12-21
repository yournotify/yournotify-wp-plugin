<?php
/** Shared escaped, table-based transactional emails. Missing submitted values stay blank. */
defined('ABSPATH') || exit;
class Yournotify_Form_Email {
 public static function rows($submission) {
  $rows=[];
  foreach((array)($submission['fields']??[]) as $key=>$field){
   if(empty($field['active'])||($field['type']??'')==='hidden'||str_starts_with($key,'yn_'))continue;
   $value=$submission['values'][$key]??'';
   if(($field['type']??'')==='multiselect'&&is_string($value)&&$value!=='')$value=preg_split('/\r?\n/',$value);
   $labels=(array)($field['option_labels']??[]);$display=function($v)use($labels){return is_scalar($v)?($labels[(string)$v]??(string)$v):'';};
   $value=is_array($value)?array_map($display,$value):$display($value);
   if(($field['type']??'')==='checkbox'&&$value==='1')$value='Yes';
   $rows[$field['label']??ucwords(str_replace('_',' ',$key))]=is_array($value)?implode("\n",array_filter($value,'is_scalar')):(is_scalar($value)?(string)$value:'');
  }
  return $rows;
 }
 public static function brand() {
  $logo=(int)get_theme_mod('custom_logo');
  $brand=apply_filters('yournotify_email_brand',['url'=>$logo?wp_get_attachment_image_url($logo,'full'):'','alt'=>get_bloginfo('name'),'width'=>338,'height'=>0]);
  $content=esc_html(get_bloginfo('name'));
  if(is_array($brand)&&!empty($brand['url']))$content='<img src="'.esc_url($brand['url'],['http','https']).'" alt="'.esc_attr($brand['alt']??get_bloginfo('name')).'" width="'.min(520,max(1,absint($brand['width']??338))).'"'.(!empty($brand['height'])?' height="'.absint($brand['height']).'"':'').' style="display:block;width:338px;max-width:100%;height:auto;border:0">';
  return '<a href="'.esc_url(home_url('/')).'" style="display:inline-block;max-width:100%;color:#242129;font-weight:bold;text-decoration:none">'.$content.'</a>';
 }
 public static function render($title,$message,$rows=[],$action=[],$reference='') {
  $html='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body data-yournotify-email="1" style="margin:0;background:#f5f5f7;color:#242129;font:16px/1.6 Arial,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="640" cellspacing="0" cellpadding="0" style="width:100%;max-width:640px;background:#fff"><tr><td style="padding:24px 28px;border-top:4px solid #6b35b7">'.self::brand().'<h1 style="font-size:24px;line-height:1.3;margin:20px 0 12px">'.esc_html($title).'</h1><p style="margin:0 0 24px">'.nl2br(esc_html($message)).'</p>';
  if($rows){$html.='<table aria-label="Details" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;table-layout:fixed">';
   foreach($rows as $label=>$value){$value=is_scalar($value)?(string)$value:'';$html.='<tr><th scope="row" width="38%" style="padding:12px 10px;text-align:left;vertical-align:top;border-bottom:1px solid #e5e2e8;font-size:14px;overflow-wrap:anywhere">'.esc_html($label).'</th><td style="padding:12px 10px;vertical-align:top;border-bottom:1px solid #e5e2e8;overflow-wrap:anywhere;word-break:break-word">'.($value!==''?nl2br(esc_html($value)):'&nbsp;').'</td></tr>';}
   $html.='</table>';
  }
  if(!empty($action['url']))$html.='<p style="margin:24px 0"><a href="'.esc_url($action['url'],['https','http']).'" style="display:inline-block;padding:12px 20px;background:#6b35b7;color:#fff;text-decoration:none;font-weight:bold">'.esc_html($action['label']??'Continue').'</a></p>';
  if($reference!=='')$html.='<p style="font-size:13px;color:#625d68;margin:24px 0 0">Submission reference: '.esc_html($reference).'</p>';
  return $html.'</td></tr></table></td></tr></table></body></html>';
 }
 public static function headers($reply=''){ $headers=['Content-Type: text/html; charset=UTF-8'];if(is_email($reply))$headers[]='Reply-To: '.sanitize_email($reply);return $headers; }
}
// Keep a readable plain-text alternative in multipart mail clients.
add_action('phpmailer_init',function($mailer){
 if($mailer->ContentType!=='text/html'||!str_contains($mailer->Body,'data-yournotify-email="1"'))return;
 $plain=preg_replace('/<img\b[^>]*alt="([^"]*)"[^>]*>/i','$1',$mailer->Body);
 $plain=preg_replace('/<a\b[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is','$2 ($1)',$plain);
 $mailer->AltBody=html_entity_decode(wp_strip_all_tags(str_replace(['</tr>','</p>','<br />','<br>'],"\n",str_replace('</th>',': ',$plain))),ENT_QUOTES,'UTF-8');
},20);
