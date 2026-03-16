<?php
if (!defined('ABSPATH')) exit;

/**
 * Router for Yournotify settings.
 * Uses unique callback yournotify_settings_page_router to avoid collisions.
 */
function yournotify_settings_page_router() {
    if (!current_user_can('manage_options')) return;

    // Show webhook info (simple and safe)
    $webhook_url = esc_url_raw( rest_url('yournotify/v1/webhook') );
    echo '<div class="notice notice-info"><p>';
    echo sprintf( esc_html__('Delivery Webhook URL: %s . Configure this in Yournotify and set the same Webhook Secret in Settings.', 'yournotify'), '<code>'.$webhook_url.'</code>' );
    echo '</p></div>';

    // Try tabbed UI
    try {
        if (file_exists(__DIR__ . '/admin-settings-tabbed.php')) {
            require_once __DIR__ . '/admin-settings-tabbed.php';
            if (function_exists('yournotify_settings_page_tabbed')) {
                yournotify_settings_page_tabbed();
                return;
            }
        }
    } catch (Throwable $e) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div>';
        }
    }

    // Fallback to legacy UI if tabbed not available
    if (file_exists(__DIR__ . '/admin-settings.php')) {
        require_once __DIR__ . '/admin-settings.php';
        if (function_exists('yournotify_settings_page')) {
            yournotify_settings_page();
            return;
        }
    }

    echo '<div class="wrap"><h1>Yournotify</h1><p>'.esc_html__('Settings UI not found.', 'yournotify').'</p></div>';
}
