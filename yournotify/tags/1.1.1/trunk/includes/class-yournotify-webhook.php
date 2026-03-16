<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Webhook {
    public static function bootstrap() {
        add_action('rest_api_init', function () {
            register_rest_route('yournotify/v1', '/webhook', [
                'methods' => 'POST',
                'permission_callback' => '__return_true',
                'callback' => [__CLASS__,'handle'],
            ]);
        });
        add_action('admin_notices', [__CLASS__,'notice']);
    }

    public static function notice() {
        if (!current_user_can('manage_options')) return;
        $screen = get_current_screen(); if (!$screen || strpos($screen->id,'yournotify')===false) return;
        $url = esc_url_raw( rest_url('yournotify/v1/webhook') );
        echo '<div class="notice notice-info"><p>Delivery Webhook URL: <code>'.$url.'</code>. Configure this in Yournotify and set the same Webhook Secret in Settings.</p></div>';
    }

    public static function handle($req) {
        $secret = get_option('yournotify_webhook_secret');
        $hdr = $req->get_header('x-yn-signature');
        if (!$secret || !$hdr) return new WP_REST_Response(['ok'=>false,'error'=>'unauthorized'], 401);
        $raw = $req->get_body();
        $calc = hash_hmac('sha256', $raw, $secret);
        if (!hash_equals($calc, $hdr)) return new WP_REST_Response(['ok'=>false,'error'=>'bad signature'], 401);

        $data = json_decode($raw, true);
        if (!$data) return new WP_REST_Response(['ok'=>false], 200);

        global $wpdb; $table = $wpdb->prefix.'yournotify_mail_logs';
        $wpdb->update($table, [
            'status' => sanitize_text_field($data['status'] ?? 'unknown'),
            'response_code' => intval($data['code'] ?? 0),
            'meta' => wp_json_encode($data['meta'] ?? [])
        ], ['message_id' => sanitize_text_field($data['message_id'] ?? '')]);

        return new WP_REST_Response(['ok'=>true], 200);
    }
}
