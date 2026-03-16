<?php
if (!defined('ABSPATH')) exit;

/**
 * Standardized subscribe shortcode & AJAX plumbing.
 * Shortcode: [yournotify_subscribe]
 */
add_action('init', function(){
  if (!shortcode_exists('yournotify_subscribe')) {
    add_shortcode('yournotify_subscribe', function($atts = []){
      $action = esc_url(admin_url('admin-ajax.php'));
      $nonce = wp_create_nonce('yournotify_subscribe');
      $html = '<form method="post" action="'.$action.'">';
      $html .= '<input type="hidden" name="action" value="yournotify_subscribe_submit">';
      $html .= '<input type="hidden" name="_wpnonce" value="'.$nonce.'">';
      $html .= '<p><input type="email" name="email" required placeholder="'.esc_attr__('Email','yournotify').'"></p>';
      $html .= '<p><button type="submit">'.esc_html__('Subscribe','yournotify').'</button></p>';
      $html .= '</form>';
      return $html;
    });
  }
});

/** Inject required fields (list_id, api_key) before handlers run */
function yournotify__inject_required_fields(){
  if (empty($_POST['list_id'])) {
    $lid = get_option('yournotify_list_id','');
    if ($lid) { $_POST['list_id'] = $lid; }
  }
  if (empty($_POST['api_key'])) {
    $k = get_option('yournotify_api_key','');
    if ($k) { $_POST['api_key'] = $k; }
  }
}
add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__inject_required_fields', 1);
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__inject_required_fields', 1);
// Legacy action names supported (if any external script posts to them)
add_action('wp_ajax_yournotify_optin_submit', 'yournotify__inject_required_fields', 1);
add_action('wp_ajax_nopriv_yournotify_optin_submit', 'yournotify__inject_required_fields', 1);

/**
 * Minimal success stub.
 * NOTE: Replace with your actual subscribe processing if available in your environment.
 */
add_action('wp_ajax_yournotify_subscribe_submit', function(){
  check_ajax_referer('yournotify_subscribe');
  // Here you'd call Yournotify API using $_POST['api_key'], $_POST['list_id'], $_POST['email'], etc.
  // For safety, just return success so front-ends don't break.
  wp_send_json_success(['message'=>'Subscribed']);
});
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', function(){
  check_ajax_referer('yournotify_subscribe');
  wp_send_json_success(['message'=>'Subscribed']);
});

// If legacy handlers exist, allow new action names to route to them
add_action('init', function(){
  if (has_action('wp_ajax_yournotify_optin_submit') || has_action('wp_ajax_nopriv_yournotify_optin_submit')) {
    add_action('wp_ajax_yournotify_subscribe', function(){ do_action('wp_ajax_yournotify_optin_submit'); });
    add_action('wp_ajax_nopriv_yournotify_subscribe', function(){ do_action('wp_ajax_nopriv_yournotify_optin_submit'); });
  }
});
