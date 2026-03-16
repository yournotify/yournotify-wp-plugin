<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_SMS {
    public function send_sms($title, $subject, $text, $status, $to, $name, $attribs) {
        $api_key = get_option('yournotify_api_key');
        $from_sender_id = get_option('yournotify_from_sender_id');

        $body = array(
            'name' => $title,
            'subject' => $subject,
            'text' => $text,
            'from' => $from_sender_id,
            'status' => $status,
            'channel' => "sms",
            'lists' => array(
                (object)[
                    "telephone" => $to,
                    "name" => $name,
                    "attribs" => $attribs,
                ]
            ),
        );

        $response = wp_remote_post('https://api.yournotify.com/send-sms', array(
            'method' => 'POST',
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($body)
        ));

        if (is_wp_error($response)) {
            error_log('SMS sending failed: ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['success']) && $body['success']) {
            return true;
        } else {
            error_log('SMS sending failed: ' . wp_remote_retrieve_body($response));
            return false;
        }
    }
}
?>