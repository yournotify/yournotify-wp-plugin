<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_Subscription {
    public function add_contact($name, $email, $telephone, $selected_list_id = null) {
        $api_key = get_option('yournotify_api_key');
        if (is_null($selected_list_id)) {
            $selected_list_id = get_option('yournotify_list_id');
        }

        $body = array(
            'name' => $name,
            'email' => $email,
            'telephone' => $telephone,
            'lists' => array($selected_list_id)
        );

        $response = wp_remote_post('https://api.yournotify.com/contacts', array(
            'method' => 'POST',
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($body)
        ));

        if (is_wp_error($response)) {
            error_log('Subscription failed: ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['status']) && $body['status'] === "success") {
            return true;
        } else {
            error_log('Subscription failed: ' . wp_remote_retrieve_body($response));
            return false;
        }
    }
}
?>