<?php
/**
 * Plugin Name: Yournotify WP Plugin
 * Plugin URI: https://yournotify.com
 * Description: Yournotify WP Plugin to power your email and sms marketing communications with features to support (WooCommerce, Automation, SMTP, Subscriber Form)
 * Version: 1.1.9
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
require_once YOURNOTIFY_PLUGIN_DIR . 'admin-settings.php';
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
    add_menu_page('Yournotify Settings','Yournotify','manage_options','yournotify','yournotify_settings_page_router');
}
add_action('admin_menu', 'yournotify_add_admin_menu');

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


require_once __DIR__ . '/admin-settings-tabbed.php';
require_once __DIR__ . '/admin-settings-router.php';

// Ensure [yournotify_subscribe] shortcode exists and falls back to legacy
add_action('init', function () {
    if (function_exists('shortcode_exists') && function_exists('do_shortcode') && !shortcode_exists('yournotify_subscribe')) {
        add_shortcode('yournotify_subscribe', function($atts = [], $content = '') {
            if (shortcode_exists('yournotify_optin_form')) {
                $pairs = [];
                foreach ($atts as $k=>$v) { $pairs.append($k+'="'+esc_attr($v)+'"'); }
            }
            return do_shortcode('[yournotify_optin_form]');
        });
    }
});

// Redirect legacy selected_list_id option to new yournotify_list_id
add_filter('pre_option_yournotify_selected_list_id', function($pre){
    $lid = get_option('yournotify_list_id', '');
    return $lid ? $lid : $pre;
});


// Ensure API key is present for subscribe submissions (server-side)
add_action('init', function(){
    if (defined('DOING_AJAX') && DOING_AJAX) {
        $action = isset($_POST['action']) ? sanitize_key($_POST['action']) : '';
        if (strpos($action, 'yournotify_subscribe') === 0 || strpos($action, 'yournotify_optin') === 0) {
            if (empty($_POST['api_key'])) {
                $k = get_option('yournotify_api_key', '');
                if ($k) { $_POST['api_key'] = $k; }
            }
        }
    }
}, 0);

// Add hidden api_key to any Yournotify subscribe/optin form on the page (client-side)
add_action('wp_footer', function(){
    $k = get_option('yournotify_api_key','');
    if (!$k) return;
    $k_js = json_encode($k);
    echo '<script>(function(){try{var k='.$k_js.';var forms=document.querySelectorAll("form input[name=\\\'action\\\'][value^=\\\'yournotify_subscribe\\\'],form input[name=\\\'action\\\'][value^=\\\'yournotify_optin\\\']");for(var i=0;i<forms.length;i++){var f=forms[i].form||forms[i].closest(\"form\");if(!f)continue;if(!f.querySelector(\"input[name=api_key]\")){var s=document.createElement(\"input\");s.type=\"hidden\";s.name=\"api_key\";s.value=k;f.appendChild(s);} } }catch(e){} })();</script>';
}, 100);

