<?php
/**
 * Plugin Name: Yournotify WP Plugin
 * Plugin URI: https://yournotify.com
 * Description: Yournotify WP Plugin — SMTP, Subscriber Form, Contact Form, WooCommerce automation publisher ads and Live Chat.
 * Version: 2.6.3
 * Requires PHP: 8.1
 * Requires at least: 6.3
 * Author: Yournotify
 * Author URI: https://yournotify.com
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: yournotify
 * Domain Path: /languages
 */
if (!defined('ABSPATH')) exit;

// SMTP override (global-safe)
add_action('phpmailer_init', function($phpmailer){
    if (!get_option('yournotify_smtp_enable')) return;
    $phpmailer->isSMTP();
    $phpmailer->Host       = 'smtp.yournotify.com';
    $phpmailer->SMTPAuth   = true;
    $phpmailer->Username   = get_option('yournotify_smtp_user','');
    $phpmailer->Password   = get_option('yournotify_smtp_pass','');
    $phpmailer->SMTPSecure = 'tls';
    $phpmailer->Port       = 587;
    // Require From address/name; default name falls back to site name
    $from_email = sanitize_email((string) get_option('yournotify_smtp_from_email',''));
    $from_name  = trim((string) get_option('yournotify_smtp_from_name',''));
    if ($from_name === '') { $from_name = get_bloginfo('name'); }
    if ($from_email) {
        try { $phpmailer->setFrom($from_email, $from_name); } catch (Throwable $e) { /* ignore invalid from */ }
    } else {
        // No valid From: do not proceed with SMTP override
        return;
    }
}, 10);

// Frontend assets (form AJAX + styles)
add_action('wp_enqueue_scripts', function(){
    $ver = '2.6.0';
    $base = plugin_dir_url(__FILE__);
    // CSS (optional but available in assets)
    wp_enqueue_style('yournotify-frontend-css', $base . 'assets/css/main.css', [], $ver);
    // JS
    wp_enqueue_script('yournotify-frontend-js', $base . 'assets/js/frontend.js', ['jquery'], $ver, true);
    // Localize essentials for AJAX
    wp_localize_script('yournotify-frontend-js', 'YournotifyVars', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'i18n'     => [
            'loading' => __('Submitting…','yournotify'),
            'generic_error' => __('Something went wrong. Please try again.','yournotify'),
        ],
    ]);
});

require_once __DIR__ . '/includes/class-yournotify-ads.php';

// Shortcode/handlers
require_once __DIR__ . '/includes/class-yournotify-api.php';
require_once __DIR__ . '/includes/class-yournotify-optin.php';
require_once __DIR__ . '/includes/class-yournotify-form-email.php';
require_once __DIR__ . '/includes/class-yournotify-form-submissions.php';
require_once __DIR__ . '/includes/class-yournotify-form-receipts.php';
require_once __DIR__ . '/includes/class-yournotify-form-tools.php';
require_once __DIR__ . '/includes/class-yournotify-email.php';
require_once __DIR__ . '/includes/class-yournotify-sms.php';
require_once __DIR__ . '/includes/class-yournotify-subscription.php';
require_once __DIR__ . '/includes/class-yournotify-automation.php';
require_once __DIR__ . '/includes/class-yournotify-drip.php';
require_once __DIR__ . '/includes/class-yournotify-woocommerce.php';
new Yournotify_WooCommerce();

// Activation hook for DB tables
if (function_exists('register_activation_hook')) {
    register_activation_hook(__FILE__, function(){
        Yournotify_Forms::upgrade();
        if (class_exists('Yournotify_WooCommerce')) Yournotify_WooCommerce::activate();
    });
}

// Form editor tabs.
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'toplevel_page_yournotify') wp_enqueue_script('yournotify-forms-admin', plugin_dir_url(__FILE__) . 'assets/js/forms-admin.js', [], '2.6.0', true);
});

// Admin
if (is_admin()) {
    add_action('admin_menu', function(){
        add_menu_page('Yournotify Settings','Yournotify','manage_options','yournotify','yournotify_settings_page_router');
    });

    add_action('admin_init', function(){
        register_setting('yournotify_subscribers','yournotify_api_key', ['type'=>'string','sanitize_callback'=>function($v){ $value = is_string($v) ? trim($v) : ''; return $value !== '' ? $value : get_option('yournotify_api_key', ''); } ]);
    // Removed: Double Opt-in and Success Redirect settings

        register_setting('yournotify_smtp','yournotify_smtp_enable', ['type'=>'boolean','sanitize_callback'=>function($v){
            $enabled = $v?1:0;
            if ($enabled) {
                $email = isset($_POST['yournotify_smtp_from_email']) ? sanitize_email(trim($_POST['yournotify_smtp_from_email'])) : '';
                if (!$email) {
                    add_settings_error('yournotify_smtp_from_email','yn_from_missing', __('From Email is required when SMTP Override is enabled. Enter your Yournotify SenderID email.','yournotify'),'error');
                    return 0; // prevent enabling without required From
                }
            }
            return $enabled;
        } ]);
        register_setting('yournotify_smtp','yournotify_smtp_user', ['type'=>'string','sanitize_callback'=>function($v){return is_string($v)?trim($v):'';} ]);
        register_setting('yournotify_smtp','yournotify_smtp_pass', ['type'=>'string','sanitize_callback'=>function($v){return is_string($v)?trim($v):'';} ]);
        register_setting('yournotify_smtp','yournotify_smtp_from_email', ['type'=>'string','sanitize_callback'=>function($v){
            $email = is_string($v)? sanitize_email(trim($v)) : '';
            return $email ?: '';
        }]);
        register_setting('yournotify_smtp','yournotify_smtp_from_name',  ['type'=>'string','sanitize_callback'=>function($v){ return is_string($v)? trim($v):''; }]);
        if (class_exists('Yournotify_WooCommerce')) {
            Yournotify_WooCommerce::register_settings();
        }
    });

    if (!function_exists('yournotify_settings_page_router')) {
        function yournotify_settings_page_router() {
            if (!current_user_can('manage_options')) wp_die(__('Sorry, you are not allowed to access this page.'));
            try {
                require_once __DIR__ . '/admin-settings-tabbed.php';
                if (function_exists('yournotify_settings_page_tabbed')) { yournotify_settings_page_tabbed(); return; }
                throw new Exception('Settings UI not available.');
            } catch (Throwable $e) {
                error_log('[Yournotify] Settings fatal: '.$e->getMessage().' at '.$e->getFile().':'.$e->getLine());
                echo '<div class="wrap"><h1>Yournotify</h1><div class="notice notice-error"><p>'.esc_html__('Settings UI failed to load.','yournotify').'</p></div></div>';
            }
        }
    }
}

require_once __DIR__ . '/includes/livechat.php';
require_once __DIR__ . '/includes/ticketing.php';
