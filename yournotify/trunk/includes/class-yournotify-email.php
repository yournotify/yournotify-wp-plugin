<?php
if (!defined('ABSPATH')) {
    exit;
}

class Yournotify_Email {
    protected function smtp_enabled() {
        return (bool) get_option('yournotify_smtp_enable');
    }

    protected function normalize_recipients($to, $name = '', $attribs = array()) {
        if (is_array($to)) {
            $items = array();
            foreach ($to as $item) {
                if (is_string($item)) {
                    $items[] = array('email' => $item, 'name' => '', 'attribs' => array());
                } elseif (is_array($item)) {
                    $items[] = array(
                        'email' => $item['email'] ?? '',
                        'name' => $item['name'] ?? '',
                        'attribs' => is_array($item['attribs'] ?? null) ? $item['attribs'] : array(),
                    );
                }
            }
            return $items;
        }
        return array(array(
            'email' => $to,
            'name' => $name,
            'attribs' => is_array($attribs) ? $attribs : array(),
        ));
    }

    protected function send_via_wp_mail($subject, $html, $text, array $recipients) {
        $headers = array('Content-Type: text/html; charset=UTF-8');
        foreach ($recipients as $recipient) {
            $email = sanitize_email($recipient['email'] ?? '');
            if (!$email) {
                continue;
            }
            $body = $html ?: nl2br(esc_html($text));
            $sent = wp_mail($email, $subject, $body, $headers);
            if (!$sent) {
                error_log('Email sending failed via wp_mail for ' . $email);
                return false;
            }
        }
        return true;
    }

    public function send_email($title, $subject, $html, $text = '', $status = 'draft', $from = '', $to = null, $name = '', $attribs = array()) {
        $from_email = $from ?: get_option('yournotify_from_email');
        $recipients = $this->normalize_recipients($to, $name, $attribs);

        if ($this->smtp_enabled()) {
            return $this->send_via_wp_mail($subject, $html, $text, $recipients);
        }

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
            'lists'      => $recipients,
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
