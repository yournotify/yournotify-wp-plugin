<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_WooCommerce {
    public function __construct() {
        add_action('woocommerce_thankyou', array($this, 'order_received'), 10, 1);
        add_action('woocommerce_cart_updated', array($this, 'cart_updated'));
    }

    public function order_received($order_id) {
        $order = wc_get_order($order_id);
        $email = $order->get_billing_email();
        $telephone = $order->get_billing_phone();
        $name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();

        $notification_method = get_option('yournotify_notification_method', 'both');

        if ($notification_method === 'email' || $notification_method === 'both') {
            if (!empty($email)) {
                // Trigger Email Campaign
                $email_campaign = new Yournotify_Email();
                $email_campaign->send_email(
                    'Order Received',
                    'Thank you for your order!',
                    '<p>Thank you for your order, ' . $name . '!</p>',
                    'Thank you for your order, ' . $name . '!',
                    'completed',
                    get_option('yournotify_from_email'),
                    $email,
                    $name,
                    array()
                );
            }
        }

        if ($notification_method === 'sms' || $notification_method === 'both') {
            if (!empty($telephone)) {
                // Trigger SMS Campaign
                $sms_campaign = new Yournotify_SMS();
                $sms_campaign->send_sms(
                    'Order Received',
                    'Thank you for your order!',
                    'Thank you for your order, ' . $name . '!',
                    'completed',
                    get_option('yournotify_from_sender_id'),
                    $telephone,
                    $name,
                    array()
                );
            }
        }

        // Add contact to subscription list
        $subscription = new Yournotify_Subscription();
        $subscription->add_contact($name, $email, $telephone);
    }

    public function cart_updated() {
        // Placeholder for cart recovery automation
    }
}
?>