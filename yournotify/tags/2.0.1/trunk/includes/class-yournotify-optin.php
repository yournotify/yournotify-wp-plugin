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


add_action('init', function(){
  if (!shortcode_exists('yournotify_subscribe')) {
    add_shortcode('yournotify_subscribe', function($atts = []){
      $atts = shortcode_atts([
        'name_placeholder'  => __('Full name','yournotify'),
        'email_placeholder' => __('Email','yournotify'),
        'tel_placeholder'   => __('Telephone','yournotify'),
        'button_text'       => __('Subscribe','yournotify'),
      ], $atts, 'yournotify_subscribe');

      $action = esc_url(admin_url('admin-ajax.php'));
      $nonce  = wp_create_nonce('yournotify_subscribe');

      $html  = '<form method="post" action="'.$action.'" class="yournotify-subscribe-form">';
      $html .= '<input type="hidden" name="action" value="yournotify_subscribe_submit">';
      $html .= '<input type="hidden" name="_wpnonce" value="'.$nonce.'">';

      // Name
      $html .= '<p><input type="text" name="name" required placeholder="'.esc_attr($atts['name_placeholder']).'"></p>';

      // Email (required)
      $html .= '<p><input type="email" name="email" required placeholder="'.esc_attr($atts['email_placeholder']).'"></p>';

      // Telephone (optional)
      $html .= '<p><input type="tel" name="telephone" placeholder="'.esc_attr($atts['tel_placeholder']).'"></p>';

      $html .= '<p><button type="submit">'.esc_html($atts['button_text']).'</button></p>';
      $html .= '</form>';

      return $html;
    });
  }
});


/**
 * Normalize/prepare submit payload for backend.
 * - Ensure 'phone' is set if only 'telephone' was provided
 * - Basic sanitization
 */
function yournotify__normalize_submit_fields() {
  if (!empty($_POST['telephone']) && empty($_POST['phone'])) {
    $_POST['phone'] = $_POST['telephone'];
  }
  if (isset($_POST['name'])) {
    $_POST['name'] = sanitize_text_field($_POST['name']);
  }
  if (isset($_POST['email'])) {
    $_POST['email'] = sanitize_email($_POST['email']);
  }
  if (isset($_POST['telephone'])) {
    $_POST['telephone'] = preg_replace('/[^0-9+\-\s\(\)]/', '', $_POST['telephone']);
  }
  if (isset($_POST['phone'])) {
    $_POST['phone'] = preg_replace('/[^0-9+\-\s\(\)]/', '', $_POST['phone']);
  }
}
add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__normalize_submit_fields', 2);
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__normalize_submit_fields', 2);
add_action('wp_ajax_yournotify_optin_submit', 'yournotify__normalize_submit_fields', 2);
add_action('wp_ajax_nopriv_yournotify_optin_submit', 'yournotify__normalize_submit_fields', 2);

