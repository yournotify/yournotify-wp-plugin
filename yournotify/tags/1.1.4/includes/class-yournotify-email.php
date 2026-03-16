<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_Email {
    public function send_email($title, $subject, $html, $text, $status, $to, $name, $attribs) {
        $api_key = get_option('yournotify_api_key');
        $from_email = get_option('yournotify_from_email');

        $body = array(
            'name' => $title,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
            'from' => $from_email,
            'status' => $status,
            'channel' => "email",
            'lists' => array(
                (object)[
                    "email" => $to,
                    "name" => $name,
                    "attribs" => $attribs,
                ]
            ),
        );

        $response = wp_remote_post('https://api.yournotify.com/send-email', array(
            'method' => 'POST',
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($body)
        ));

        if (is_wp_error($response)) {
            error_log('Email sending failed: ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['success']) && $body['success']) {
            return true;
        } else {
            error_log('Email sending failed: ' . wp_remote_retrieve_body($response));
            return false;
        }
    }
}
?>