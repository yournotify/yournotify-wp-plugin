<?php
if (!defined('ABSPATH')) {
    exit;
}

class Yournotify_API {
    const BASE_URL = 'https://api.yournotify.com/';

    public static function request($endpoint, $method = 'GET', $body = null, $api_key = null) {
        $api_key = $api_key ?: get_option('yournotify_api_key');
        $url = self::BASE_URL . ltrim($endpoint, '/');
        $args = array(
            'method'  => strtoupper($method),
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 30,
        );

        if ($body !== null && in_array($args['method'], array('POST', 'PUT', 'PATCH'), true)) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($payload)) {
            $payload = array('status' => 'failed', 'message' => wp_remote_retrieve_body($response));
        }
        $payload['_http_status'] = $status_code;
        return $payload;
    }

    public static function is_success($payload) {
        return is_array($payload) && (($payload['status'] ?? null) === 'success' || ($payload['success'] ?? false) === true);
    }

    public static function identify($external_id, $traits = array()) {
        return self::request('automations/identify', 'POST', array_merge($traits, array('external_id' => (string) $external_id, 'integration_id' => 'woocommerce')));
    }

    public static function track($event, $external_id, $properties = array(), $options = array()) {
        return self::request('automations/events', 'POST', array_merge($options, array('event' => (string) $event, 'external_id' => (string) $external_id, 'integration_id' => 'woocommerce', 'properties' => $properties)));
    }

    public static function send_voice($payload) { return self::request('campaigns/voice', 'POST', $payload); }
    public static function create_list($payload) { return self::request('lists', 'POST', $payload); }
    public static function update_list($id, $payload) { return self::request('lists/' . absint($id), 'PUT', $payload); }
    public static function delete_list($id) { return self::request('lists/' . absint($id), 'DELETE'); }
}
