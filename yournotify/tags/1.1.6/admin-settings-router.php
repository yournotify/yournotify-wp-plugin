<?php
if (!defined('ABSPATH')) exit;

/**
 * Minimal router: renders the tabbed settings (Subscriber Form, SMTP).
 * No webhook banner, no legacy API stuff.
 */
function yournotify_settings_page_router() {
    if (!current_user_can('manage_options')) {
        wp_die(__('Sorry, you are not allowed to access this page.'));
    }
    if (file_exists(__DIR__ . '/admin-settings-tabbed.php')) {
        require_once __DIR__ . '/admin-settings-tabbed.php';
        if (function_exists('yournotify_settings_page_tabbed')) {
            yournotify_settings_page_tabbed();
            return;
        }
    }
    echo '<div class="wrap"><h1>Yournotify</h1><p>'.esc_html__('Settings UI not found.','yournotify').'</p></div>';
}
