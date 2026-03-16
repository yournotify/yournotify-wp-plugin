<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_Drip {
    public function __construct() {
        add_action('yournotify_run_drip_campaign', array($this, 'run_drip_campaign'), 10, 2);
    }

    public function schedule_drip_campaign($user_id, $campaign_id) {
        if (get_option('yournotify_enable_drip_campaigns', 'no') !== 'yes') {
            return false;
        }

        $campaign = $this->get_campaign($campaign_id);
        if (!$campaign) {
            return false;
        }

        foreach ($campaign['steps'] as $step) {
            wp_schedule_single_event(time() + $step['delay'], 'yournotify_run_drip_campaign', array($user_id, $step));
        }

        return true;
    }

    public function run_drip_campaign($user_id, $step) {
        if (get_option('yournotify_enable_drip_campaigns', 'no') !== 'yes') {
            return;
        }

        $user_info = get_userdata($user_id);

        if ($step['type'] === 'email') {
            $email = new Yournotify_Email();
            $email->send_email(
                $step['subject'],
                $step['heading'],
                $step['message'],
                $step['footer'],
                'running',
                get_option('yournotify_from_email'),
                $user_info->user_email,
                $user_info->user_name,
                '{}'
            );
        } elseif ($step['type'] === 'sms') {
            $sms = new Yournotify_SMS();
            $sms->send_sms(
                $step['subject'],
                $step['heading'],
                $step['message'],
                'running',
                get_option('yournotify_from_sender_id'),
                $user_info->user_phone,
                $user_info->user_name,
                '{}'
            );
        }
    }

    private function get_campaign($campaign_id) {
        $campaigns = get_option('yournotify_drip_campaigns', array());
        return isset($campaigns[$campaign_id]) ? $campaigns[$campaign_id] : false;
    }
}

new Yournotify_Drip();
?>