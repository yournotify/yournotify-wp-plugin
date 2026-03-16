<?php
if (!defined('ABSPATH')) {
    exit;
}

class Yournotify_SMS {
    public function send_sms($title, $subject = '', $text = '', $status = 'draft', $from = '', $to = null, $name = '', $attribs = array()) {
        $sender = $from ?: get_option('yournotify_from_sender_id');
        $recipient = is_array($to) ? $to : array(array(
            'telephone' => $to,
            'name' => $name,
            'attribs' => is_array($attribs) ? $attribs : array(),
        ));

        $payload = array(
            'name'    => $title,
            'subject' => $subject,
            'text'    => $text,
            'body'    => $text,
            'from'    => $sender,
            'sender'  => $sender,
            'status'  => $status,
            'channel' => 'sms',
            'lists'   => $recipient,
        );

        $response = Yournotify_API::request('campaigns/sms', 'POST', $payload);
        if (is_wp_error($response)) {
            error_log('SMS sending failed: ' . $response->get_error_message());
            return false;
        }
        if (Yournotify_API::is_success($response)) {
            return true;
        }
        error_log('SMS sending failed: ' . wp_json_encode($response));
        return false;
    }
}
?>
