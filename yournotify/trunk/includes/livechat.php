<?php
/** Hosted Live Chat. Only the public widget identifier is exposed to visitors. */
defined('ABSPATH') || exit;

class Yournotify_Live_Chat {
    const OPTION = 'yournotify_livechat';

    static function widget_id($value) {
        $value = is_string($value) ? strtolower(trim($value)) : '';
        return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $value) ? $value : '';
    }
    static function migrate() {
        if (get_option('yournotify_livechat_migrated', false)) return;
        // One-time data migration; no old settings or routes remain in use.
        $old_id = get_option('yournotify_webchat_id', '');
        $old_enabled = get_option('yournotify_webchat_enabled', false);
        if (get_option(self::OPTION, null) === null && $old_id !== '') {
            $id = self::widget_id($old_id);
            update_option(self::OPTION, ['widget_id'=>$id, 'enabled'=>(bool)$old_enabled && $id !== ''], false);
        }
        delete_option('yournotify_webchat_id');
        delete_option('yournotify_webchat_enabled');
        update_option('yournotify_livechat_migrated', 1, false);
    }
    static function settings() {
        $s = get_option(self::OPTION, []);
        return is_array($s) ? $s : [];
    }
    static function sanitize($input) {
        $input = is_array($input) ? $input : [];
        $id = self::widget_id($input['widget_id'] ?? '');
        if ((!empty($input['enabled']) || !empty($input['widget_id'])) && $id === '') {
            add_settings_error(self::OPTION, 'widget_id', __('Enter a valid Live Chat widget ID.', 'yournotify'));
            return self::settings();
        }
        return ['widget_id'=>$id, 'enabled'=>!empty($input['enabled'])];
    }
    static function boot() {
        add_action('init', [__CLASS__, 'migrate']);
        add_action('admin_init', function () {
            register_setting('yournotify_livechat', self::OPTION, ['type'=>'array', 'sanitize_callback'=>[__CLASS__, 'sanitize'], 'show_in_rest'=>false]);
        });
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue']);
    }
    static function enqueue() {
        if (class_exists('Yournotify_Ticketing') && Yournotify_Ticketing::page_has_chat()) return;
        $s = self::settings();
        $id = self::widget_id($s['widget_id'] ?? '');
        if (empty($s['enabled']) || !$id || is_admin() || is_feed() || apply_filters('yournotify_preview_mode', false)) return;
        wp_enqueue_script('yournotify-livechat-loader', plugins_url('../assets/js/livechat.js', __FILE__), [], '2.6.0', ['strategy'=>'defer', 'in_footer'=>true]);
        wp_localize_script('yournotify-livechat-loader', 'YournotifyLiveChat', ['url'=>'https://api.yournotify.com/livechat/embed/'.$id.'.js']);
    }
    static function admin_page() {
        if (!current_user_can('manage_options')) return;
        $s = self::settings();
        ?>
        <form method="post" action="options.php">
        <?php settings_fields('yournotify_livechat'); settings_errors(self::OPTION); ?>
        <table class="form-table">
          <tr><th scope="row"><?php esc_html_e('Live Chat', 'yournotify'); ?></th><td>
            <input type="hidden" name="yournotify_livechat[enabled]" value="0">
            <label><input type="checkbox" name="yournotify_livechat[enabled]" value="1" <?php checked(!empty($s['enabled'])); ?>> <?php esc_html_e('Enable', 'yournotify'); ?></label>
          </td></tr>
          <tr><th scope="row"><label for="yn-livechat-widget"><?php esc_html_e('Widget ID', 'yournotify'); ?></label></th><td>
            <input id="yn-livechat-widget" class="regular-text" name="yournotify_livechat[widget_id]" value="<?php echo esc_attr($s['widget_id'] ?? ''); ?>" pattern="[a-fA-F0-9-]{36}" autocomplete="off">
            <p><a href="https://web.yournotify.com/conversations/livechat/setting" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Manage Live Chat', 'yournotify'); ?> ↗</a></p>
          </td></tr>
        </table>
        <?php submit_button(__('Save', 'yournotify')); ?>
        </form>
        <?php
    }
}
Yournotify_Live_Chat::boot();
