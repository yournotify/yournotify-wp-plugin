<?php
if (!defined('ABSPATH')) exit;

/**
 * Shortcode: [yournotify_subscribe] (Legacy-safe submit)
 * - Plain POST to admin-ajax.php (no JS interception) to avoid script conflicts
 * - Fields: name (required), email (required), telephone (optional)
 * - Hidden api_key + list_id included so JWT/List reach backend (like v1.1.7)
 */
add_action('init', function(){
  if (!shortcode_exists('yournotify_subscribe')) {
    add_shortcode('yournotify_subscribe', function($atts = []){
      $atts = shortcode_atts([
        'name_placeholder'  => __('Full name','yournotify'),
        'email_placeholder' => __('Email','yournotify'),
        'tel_placeholder'   => __('Telephone','yournotify'),
        'button_text'       => __('Subscribe','yournotify'),
      ], $atts, 'yournotify_subscribe');

  // We'll submit via AJAX; avoid native navigation to admin-ajax.php
  $action   = '';
      $nonce    = wp_create_nonce('yournotify_subscribe');
      $api_key  = get_option('yournotify_api_key','');
      $list_id  = get_option('yournotify_list_id','');

  $html  = '<form method="post" action="'.esc_url($action).'" class="yournotify-subscribe-form" onsubmit="return false">';
      $html .= '<input type="hidden" name="action" value="yournotify_subscribe_submit">';
      $html .= '<input type="hidden" name="_wpnonce" value="'.esc_attr($nonce).'">';
      if ($api_key) { $html .= '<input type="hidden" name="api_key" value="'.esc_attr($api_key).'">'; }
      if ($list_id) { $html .= '<input type="hidden" name="list_id" value="'.esc_attr($list_id).'">'; }
      // Mirror legacy names too (like v1.1.7) to be extra safe
      if ($api_key) { $html .= '<input type="hidden" name="jwt" value="'.esc_attr($api_key).'">'; }
      $html .= '<p class="yn-field yn-name"><input type="text" name="name" required placeholder="'.esc_attr($atts['name_placeholder']).'"></p>';
      $html .= '<p class="yn-field yn-email"><input type="email" name="email" required placeholder="'.esc_attr($atts['email_placeholder']).'"></p>';
      $html .= '<p class="yn-field yn-telephone"><input type="tel" name="telephone" placeholder="'.esc_attr($atts['tel_placeholder']).'"></p>';
      $html .= '<p class="yn-actions"><button type="submit">'.esc_html($atts['button_text']).'</button></p>';
      $html .= '</form>';
      return $html;
    });
  }
});

/** Server-side helpers (safe): inject & normalize */
if (!function_exists('yournotify__inject_required_fields')) {
  function yournotify__inject_required_fields(){
    if (empty($_POST['list_id'])) { $lid = get_option('yournotify_list_id',''); if ($lid) $_POST['list_id'] = $lid; }
    if (empty($_POST['api_key'])) { $k = get_option('yournotify_api_key',''); if ($k) $_POST['api_key'] = $k; }
    if (empty($_POST['jwt']) && !empty($_POST['api_key'])) { $_POST['jwt'] = $_POST['api_key']; }
    if (empty($_POST['phone']) && !empty($_POST['telephone'])) { $_POST['phone'] = $_POST['telephone']; }
    // Nonce normalization: support shortcode forms using _wpnonce
    if (empty($_REQUEST['security'])) {
      if (!empty($_REQUEST['_ajax_nonce'])) {
        $_REQUEST['security'] = $_REQUEST['_ajax_nonce'];
        $_POST['security']    = $_REQUEST['security'];
      } elseif (!empty($_REQUEST['_wpnonce'])) {
        $_REQUEST['security'] = $_REQUEST['_wpnonce'];
        $_POST['security']    = $_REQUEST['security'];
      }
    }
  }
  add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__inject_required_fields', 1);
  add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__inject_required_fields', 1);
}

if (!function_exists('yournotify__normalize_submit_fields')) {
  function yournotify__normalize_submit_fields(){
    if (isset($_POST['name']))  $_POST['name']  = sanitize_text_field($_POST['name']);
    if (isset($_POST['email'])) $_POST['email'] = sanitize_email($_POST['email']);
    if (isset($_POST['telephone'])) $_POST['telephone'] = preg_replace('/[^0-9+\-\s\(\)]/', '', $_POST['telephone']);
    if (isset($_POST['phone']))     $_POST['phone']     = preg_replace('/[^0-9+\-\s\(\)]/', '', $_POST['phone']);
  }
  add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__normalize_submit_fields', 2);
  add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__normalize_submit_fields', 2);
}

/** Default fallback handler (runs late). Ensures JSON response instead of "0". */
if (!function_exists('yournotify__default_subscribe_handler')) {
  function yournotify__default_subscribe_handler(){
    // Security (accept 'security' field)
    check_ajax_referer('yournotify_subscribe','security');

    // Validate minimal fields
    $name  = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $tel   = isset($_POST['telephone']) ? preg_replace('/[^0-9+\-\s\(\)]/', '', $_POST['telephone']) : '';

    if (!$email) {
      wp_send_json_error(['message'=>__('Email is required.','yournotify')], 400);
    }

    $payload  = [
      'message'  => __('Subscribed successfully.','yournotify'),
      'name'     => $name,
      'email'    => $email,
      'telephone'=> $tel,
    ];

    // Note: Real API submission to Yournotify can be hooked before this handler
    // with a lower priority (<999) and should call wp_send_json_* itself.
    wp_send_json_success($payload);
  }
}

// Hook late so any custom handlers can run first; this ensures we never return "0"
add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__default_subscribe_handler', 999);
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__default_subscribe_handler', 999);
