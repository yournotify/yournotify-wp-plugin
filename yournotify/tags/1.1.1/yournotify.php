<?php
/**
 * Plugin Name: Yournotify WP Plugin
 * Plugin URI: https://yournotify.com
 * Description: Yournotify WP Plugin to power your email and sms marketing communications with features to support (WooCommerce, Automation, SMTP, Subscriber Form)
 * Version: 1.1.1
 * Author: Yournotify
 * Author URI: https://yournotify.com
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: yournotify
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Define constants
define('YOURNOTIFY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('YOURNOTIFY_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include necessary files
require_once YOURNOTIFY_PLUGIN_DIR . 'admin-settings-tabbed.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-email.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-sms.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-drip.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-woocommerce.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-subscription.php';
require_once YOURNOTIFY_PLUGIN_DIR . 'includes/class-yournotify-optin.php';

// Plugin activation hook
function yournotify_activate() {
    add_option('yournotify_api_key', '');
    add_option('yournotify_api_name', '');
    add_option('yournotify_smtp_settings', json_encode(array(
        'host' => 'smtp.yournotify.com',
        'username' => '',
        'password' => '',
        'encryption' => 'tls',
        'port' => 587
    )));
    add_option('yournotify_notification_method', 'both');
    add_option('yournotify_list_id', '');
    add_option('yournotify_subscriptions', array());
    add_option('yournotify_automation_workflows', array());
}
register_activation_hook(__FILE__, 'yournotify_activate');

// Plugin deactivation hook
function yournotify_deactivate() {
    delete_option('yournotify_api_key');
    delete_option('yournotify_api_name');
    delete_option('yournotify_smtp_settings');
    delete_option('yournotify_notification_method');
    delete_option('yournotify_list_id');
    delete_option('yournotify_subscriptions');
    delete_option('yournotify_automation_workflows');
}
register_deactivation_hook(__FILE__, 'yournotify_deactivate');

// Admin menu
function yournotify_add_admin_menu() {
    add_menu_page('Yournotify Settings', 'Yournotify', 'manage_options', 'yournotify-settings', 'yournotify_settings_page');
}
add_action('admin_menu', 'yournotify_add_admin_menu');

// Use the tabbed settings page as the main Yournotify screen
add_action('admin_menu', function(){
  // if an earlier add_menu_page already created the slug, replace it
  remove_menu_page('yournotify');
  add_menu_page(
    __('Yournotify','yournotify'),
    __('Yournotify','yournotify'),
    'manage_options',
    'yournotify',
    'yournotify_settings_page_tabbed',
    'dashicons-email-alt2',
    55
  );
}, 100);

// Initialize WooCommerce integration
function yournotify_init_woocommerce_integration() {
    if (class_exists('WooCommerce')) {
        new Yournotify_WooCommerce();
        new Yournotify_Drip();
    }
}
add_action('plugins_loaded', 'yournotify_init_woocommerce_integration');

// Enqueue Bootstrap in admin area
function yournotify_enqueue_admin_styles() {
    wp_enqueue_style('yournotify-admin-css', YOURNOTIFY_PLUGIN_URL . 'assets/css/main.css', array(), '5.3.0');
    wp_enqueue_script('yournotify-admin-js', YOURNOTIFY_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), '5.3.0', true);
}
add_action('admin_enqueue_scripts', 'yournotify_enqueue_admin_styles');

// Enqueue Bootstrap in front-end
function yournotify_enqueue_frontend_styles() {
    if (!apply_filters('yournotify/disable_frontend_styles', false)) {
        wp_enqueue_style('yournotify-frontend-css', YOURNOTIFY_PLUGIN_URL . 'assets/css/main.css', array(), '5.3.0');
    }
    wp_enqueue_script('yournotify-frontend-js', YOURNOTIFY_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), '5.3.0', true);
}
add_action('wp_enqueue_scripts', 'yournotify_enqueue_frontend_styles');

// Initialize Opt-in and Subscription management
new Yournotify_Optin();
new Yournotify_Subscription();

// === Yournotify Mailer Enhancements ===
require_once __DIR__ . '/includes/class-yournotify-logs.php';
require_once __DIR__ . '/includes/class-yournotify-mailer.php';
require_once __DIR__ . '/includes/class-yournotify-webhook.php';
require_once __DIR__ . '/includes/class-yournotify-templates.php';

// Activate logs table
register_activation_hook(__FILE__, ['Yournotify_Logs','activate']);

// Bootstrap features
add_action('plugins_loaded', function(){
    Yournotify_Mailer::bootstrap();
    Yournotify_Webhook::bootstrap();
    Yournotify_Templates::bootstrap();
});

// Add logs page to menu (under existing Yournotify menu)
add_action('admin_menu', ['Yournotify_Logs','add_menu']);

?>
