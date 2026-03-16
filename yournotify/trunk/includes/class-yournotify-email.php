<?php
if (!defined('ABSPATH')) {
    exit;
}

class Yournotify_Email {
    public function send_email($title, $subject, $html, $text = '', $status = 'draft', $from = '', $to = null, $name = '', $attribs = array()) {
        $from_email = $from ?: get_option('yournotify_from_email');
        $recipient = is_array($to) ? $to : array(array(
            'email' => $to,
            'name' => $name,
            'attribs' => is_array($attribs) ? $attribs : array(),
        ));

        $payload = array(
            'name'       => $title,
            'subject'    => $subject,
            'html'       => $html,
            'body'       => $html,
            'text'       => $text,
            'from'       => $from_email,
            'from_email' => $from_email,
            'status'     => $status,
            'channel'    => 'email',
            'lists'      => $recipient,
        );

        $response = Yournotify_API::request('campaigns/email', 'POST', $payload);
        if (is_wp_error($response)) {
            error_log('Email sending failed: ' . $response->get_error_message());
            return false;
        }
        if (Yournotify_API::is_success($response)) {
            return true;
        }
        error_log('Email sending failed: ' . wp_json_encode($response));
        return false;
    }
}
?>
