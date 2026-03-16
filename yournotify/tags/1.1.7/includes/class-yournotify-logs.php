<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Logs {
    public static function activate() {
        global $wpdb;
        $table = $wpdb->prefix . 'yournotify_mail_logs';
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            to_email TEXT NOT NULL,
            subject TEXT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'queued',
            message_id VARCHAR(191) NULL,
            response_code INT NULL,
            error TEXT NULL,
            meta LONGTEXT NULL,
            PRIMARY KEY (id),
            KEY status_idx (status),
            KEY created_idx (created_at)
        ) $charset;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function add_menu() {
        add_submenu_page('yournotify', __('Email Logs','yournotify'), __('Email Logs','yournotify'), 'manage_options', 'yournotify-logs', [__CLASS__,'render']);
    }

    public static function render() {
        if (!current_user_can('manage_options')) return;
        global $wpdb; $table = $wpdb->prefix.'yournotify_mail_logs';
        $results = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 300", ARRAY_A);
        echo '<div class="wrap"><h1>'.esc_html__('Yournotify – Email Logs','yournotify').'</h1>';
        echo '<table class="widefat fixed striped"><thead><tr><th>ID</th><th>Date</th><th>To</th><th>Subject</th><th>Status</th><th>Message ID</th><th>Code</th><th>Error</th></tr></thead><tbody>';
        foreach ((array)$results as $r) {
            printf('<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td><span class="yn-status yn-%s">%s</span></td><td>%s</td><td>%s</td><td>%s</td></tr>',
                intval($r['id']),
                esc_html($r['created_at']),
                esc_html(wp_trim_words($r['to_email'],20)),
                esc_html(wp_trim_words($r['subject'] ?: '',20)),
                esc_attr($r['status']),
                esc_html($r['status']),
                esc_html($r['message_id'] ?: ''),
                esc_html($r['response_code'] ?: ''),
                esc_html(wp_trim_words($r['error'] ?: '',20))
            );
        }
        echo '</tbody></table></div>';
    }

    public static function insert_log($args) {
        global $wpdb; $table = $wpdb->prefix.'yournotify_mail_logs';
        $wpdb->insert($table, [
            'to_email' => $args['to_email'] ?? '',
            'subject'  => $args['subject'] ?? '',
            'status'   => $args['status'] ?? 'queued',
            'meta'     => wp_json_encode($args['meta'] ?? []),
        ]);
        return (int)$wpdb->insert_id;
    }

    public static function update_log($id, $data) {
        global $wpdb; $table = $wpdb->prefix.'yournotify_mail_logs';
        $wpdb->update($table, $data, ['id' => (int)$id]);
    }
}
