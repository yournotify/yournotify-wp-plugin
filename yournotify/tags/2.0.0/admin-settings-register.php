<?php
if (!defined('ABSPATH')) exit;
// Register all options early so options.php accepts them
add_action('admin_init', function(){
    // Subscriber Form
    register_setting('yournotify_subscribers','yournotify_list_id', [
        'type' => 'string',
        'sanitize_callback' => function($v){ return is_string($v) ? trim($v) : ''; },
        'show_in_rest' => false,
    ]);
    register_setting('yournotify_subscribers','yournotify_api_key', [
        'type' => 'string',
        'sanitize_callback' => function($v){ return is_string($v) ? trim($v) : ''; },
        'show_in_rest' => false,
    ]);
    register_setting('yournotify_subscribers','yournotify_double_optin', [
        'type' => 'boolean',
        'sanitize_callback' => function($v){ return $v ? 1 : 0; },
        'show_in_rest' => false,
    ]);
    register_setting('yournotify_subscribers','yournotify_success_redirect', [
        'type' => 'string',
        'sanitize_callback' => function($v){ return is_string($v) ? esc_url_raw(trim($v)) : ''; },
        'show_in_rest' => false,
    ]);
    // SMTP
    register_setting('yournotify_smtp','yournotify_smtp_enable', [
        'type' => 'boolean',
        'sanitize_callback' => function($v){ return $v ? 1 : 0; },
        'show_in_rest' => false,
    ]);
    register_setting('yournotify_smtp','yournotify_smtp_user', [
        'type' => 'string',
        'sanitize_callback' => function($v){ return is_string($v) ? trim($v) : ''; },
        'show_in_rest' => false,
    ]);
    register_setting('yournotify_smtp','yournotify_smtp_pass', [
        'type' => 'string',
        'sanitize_callback' => function($v){ return is_string($v) ? trim($v) : ''; },
        'show_in_rest' => false,
    ]);
});
