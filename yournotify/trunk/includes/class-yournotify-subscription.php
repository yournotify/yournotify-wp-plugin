<?php
if (!defined('ABSPATH')) {
    exit;
}

class Yournotify_Subscription {
    public function add_contact($name, $email, $telephone, $selected_list_id = null) {
        if (!is_scalar($selected_list_id) || !preg_match('/^[1-9][0-9]*$/', (string) $selected_list_id)) return false;

        $payload = array(
            'name'      => $name,
            'email'     => $email,
            'telephone' => $telephone,
            'lists'     => $selected_list_id ? array($selected_list_id) : array(),
        );

        $response = Yournotify_API::request('contacts', 'POST', $payload);
        if (is_wp_error($response)) {
            error_log('Subscription failed: ' . $response->get_error_message());
            return false;
        }
        if (Yournotify_API::is_success($response)) {
            return true;
        }
        error_log('Subscription failed: ' . wp_json_encode($response));
        return false;
    }
}
?>
