<?php
if (!defined('ABSPATH')) exit;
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
