<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_SMTP {
    public function configure_smtp($phpmailer) {
        $smtp_settings = get_option('yournotify_smtp_settings');
        $smtp_settings = json_decode($smtp_settings, true);

        $phpmailer->isSMTP();
        $phpmailer->Host = $smtp_settings['host'];
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $smtp_settings['username'];
        $phpmailer->Password = $smtp_settings['password'];
        $phpmailer->SMTPSecure = $smtp_settings['encryption'];
        $phpmailer->Port = $smtp_settings['port'];
    }
}

add_action('phpmailer_init', array(new Yournotify_SMTP(), 'configure_smtp'));
?>