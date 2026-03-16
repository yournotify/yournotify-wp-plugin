<?php
if (!defined('ABSPATH')) exit;
/**
 * Force WP to use Yournotify SMTP when enabled.
 */
add_action('phpmailer_init', function($phpmailer){
  if (!get_option('yournotify_smtp_enable')) return;
  $phpmailer->isSMTP();
  $phpmailer->Host = 'smtp.yournotify.com';
  $phpmailer->SMTPAuth = true;
  $phpmailer->Username = get_option('yournotify_smtp_user','');
  $phpmailer->Password = get_option('yournotify_smtp_pass','');
  $phpmailer->SMTPSecure = 'tls';
  $phpmailer->Port = 587;
});
// Optional from overrides (kept minimal/no settings fields exposed)
add_filter('wp_mail_from', function($from){
  $set = sanitize_email(get_option('yournotify_from_email',''));
  return $set ? $set : $from;
});
add_filter('wp_mail_from_name', function($name){
  $set = get_option('yournotify_from_name','');
  return $set ? $set : $name;
});
