<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

function yournotify_settings_page() {
    ?>
    <div class="wrap">
        <form method="post" action="options.php" class="needs-validation w-50" novalidate>
            <?php
            settings_fields('yournotify_settings_group');
            do_settings_sections('yournotify-settings');
            submit_button();
            if (isset($_GET['settings-updated'])) {
                if ($_GET['settings-updated'] === 'true') {
                    echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully.</p></div>';
                } else {
                    echo '<div class="notice notice-error is-dismissible"><p>Failed to save settings.</p></div>';
                }
            }
            ?>
        </form>
    <?php
}

function yournotify_register_settings() {
    register_setting('yournotify_settings_group', 'yournotify_api_key', array(
        'sanitize_callback' => 'yournotify_validate_api_key'
    ));
    register_setting('yournotify_settings_group', 'yournotify_api_name');
    register_setting('yournotify_settings_group', 'yournotify_smtp_settings');
    register_setting('yournotify_settings_group', 'yournotify_notification_method');
    register_setting('yournotify_settings_group', 'yournotify_list_id');
    register_setting('yournotify_settings_group', 'yournotify_enable_drip_campaigns');

    add_settings_section('yournotify_main_section', 'Main Settings', null, 'yournotify-settings');

    add_settings_field('yournotify_api_key', 'API Key', 'yournotify_api_key_callback', 'yournotify-settings', 'yournotify_main_section');
    add_settings_field('yournotify_api_name', 'API Name', 'yournotify_api_name_callback', 'yournotify-settings', 'yournotify_main_section');
    add_settings_field('yournotify_smtp_settings', 'SMTP Settings', 'yournotify_smtp_settings_callback', 'yournotify-settings', 'yournotify_main_section');
    add_settings_field('yournotify_notification_method', 'Notification Method', 'yournotify_notification_method_callback', 'yournotify-settings', 'yournotify_main_section');
    add_settings_field('yournotify_list_id', 'Choose Form List', 'yournotify_list_id_callback', 'yournotify-settings', 'yournotify_main_section');
    add_settings_field('yournotify_enable_drip_campaigns', 'Enable Drip Campaigns', 'yournotify_enable_drip_campaigns_callback', 'yournotify-settings', 'yournotify_main_section');
}

function yournotify_api_key_callback() {
    $api_key = get_option('yournotify_api_key');
    echo '<input type="text" name="yournotify_api_key" value="' . esc_attr($api_key) . '" class="form-control" required />';
}

function yournotify_api_name_callback() {
    $api_name = get_option('yournotify_api_name');
    echo '<input type="text" name="yournotify_api_name" value="' . esc_attr($api_name) . '" class="form-control" required />';
}

function yournotify_smtp_settings_callback() {
    $smtp_settings = get_option('yournotify_smtp_settings');
    if (is_string($smtp_settings)) {
        $smtp_settings = json_decode($smtp_settings, true);
    }
    if (!isset($smtp_settings['host'])) {
        $smtp_settings['host'] = 'smtp.yournotify.com';
    }
    if (!isset($smtp_settings['port'])) {
        $smtp_settings['port'] = 587;
    }
    if (!isset($smtp_settings['encryption'])) {
        $smtp_settings['encryption'] = 'tls';
    }
    ?>
    <div class="mb-3">
        <input type="text" id="smtp_host" name="yournotify_smtp_settings[host]" value="<?php echo esc_attr($smtp_settings['host']); ?>" class="form-control" required disabled />
    </div>
    <div class="mb-3">
        <input type="text" id="smtp_username" name="yournotify_smtp_settings[username]" value="<?php echo esc_attr($smtp_settings['username']); ?>" class="form-control" placeholder="API name" required />
    </div>
    <div class="mb-3">
        <input type="password" id="smtp_password" name="yournotify_smtp_settings[password]" value="<?php echo esc_attr($smtp_settings['password']); ?>" class="form-control" placeholder="API key" required />
    </div>
    <div class="mb-3">
        <select id="smtp_encryption" name="yournotify_smtp_settings[encryption]" class="form-select" required disabled>
            <option value="ssl" <?php selected($smtp_settings['encryption'], 'ssl'); ?>>SSL</option>
            <option value="tls" <?php selected($smtp_settings['encryption'], 'tls'); ?>>TLS</option>
        </select>
    </div>
    <div class="mb-3">
        <input type="text" id="smtp_port" name="yournotify_smtp_settings[port]" value="<?php echo esc_attr($smtp_settings['port']); ?>" class="form-control" required disabled />
    </div>
    <?php
}

function yournotify_notification_method_callback() {
    $notification_method = get_option('yournotify_notification_method', 'both');
    ?>
    <div class="mb-3">
        <select id="notification_method" name="yournotify_notification_method" class="form-select" required>
            <option value="email" <?php selected($notification_method, 'email'); ?>>Email</option>
            <option value="sms" <?php selected($notification_method, 'sms'); ?>>SMS</option>
            <option value="both" <?php selected($notification_method, 'both'); ?>>Both</option>
        </select>
    </div>
    <?php
}

function yournotify_list_id_callback() {
    $api_key = get_option('yournotify_api_key');
    $response = wp_remote_get('https://api.yournotify.com/lists?per_page=all', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json'
        )
    ));

    if (is_wp_error($response)) {
        echo '<div class="alert alert-danger">Failed to fetch lists (or refresh).</div>';
        return;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (!isset($body['data'])) {
        echo '<div class="alert alert-danger">Failed to fetch lists.</div>';
        return;
    }

    $lists = isset($body['data']['results']) && is_array($body['data']['results']) ? $body['data']['results'] : (is_array($body['data']) ? $body['data'] : array());
    $selected_list_id = get_option('yournotify_list_id');
    ?>
    <div class="mb-3">
        <select id="list_id" name="yournotify_list_id" class="form-select" required>
            <?php if (!empty($lists)) : ?>
                <?php foreach ($lists as $list) : ?>
                    <option value="<?php echo esc_attr($list['id']); ?>" <?php selected($selected_list_id, $list['id']); ?>>
                        <?php echo esc_html($list['name']); ?>
                    </option>
                <?php endforeach; ?>
            <?php else : ?>
                <option value=""><?php esc_html_e('No lists available', 'yournotify'); ?></option>
            <?php endif; ?>
        </select>
    </div>
    <?php
}

function yournotify_enable_drip_campaigns_callback() {
    $enable_drip_campaigns = get_option('yournotify_enable_drip_campaigns', 'no');
    ?>
    <div class="mb-3">
        <select id="enable_drip_campaigns" name="yournotify_enable_drip_campaigns" class="form-select" required>
            <option value="yes" <?php selected($enable_drip_campaigns, 'yes'); ?>>Yes</option>
            <option value="no" <?php selected($enable_drip_campaigns, 'no'); ?>>No</option>
        </select>
    </div>
    <?php
}

function yournotify_validate_api_key($api_key) {
    $response = wp_remote_get('https://api.yournotify.com/account/api/' . $api_key, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json'
        )
    ));

    if (is_wp_error($response)) {
        add_settings_error('yournotify_api_key', 'invalid_api_key', 'Invalid API Key.');
        return get_option('yournotify_api_key');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (isset($body['data']['name'])) {
        update_option('yournotify_api_name', $body['data']['name']);
        add_settings_error('yournotify_api_key', 'valid_api_key', 'API Key validated successfully.', 'updated');
        return $api_key;
    } else {
        add_settings_error('yournotify_api_key', 'invalid_api_key', 'Invalid API Key.');
        return get_option('yournotify_api_key');
    }
}

function yournotify_revalidate_api_key() {
    $api_key = sanitize_text_field($_POST['api_key']);
    $response = wp_remote_get('https://api.yournotify.com/account/api/' . $api_key, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json'
        )
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => '<div class="alert alert-danger">Invalid API Key.</div>'));
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (isset($body['data']['name'])) {
        update_option('yournotify_api_key', $api_key);
        update_option('yournotify_api_name', $body['data']['name']);
        wp_send_json_success(array('message' => '<div class="alert alert-success">API Key validated successfully.</div>'));
    } else {
        wp_send_json_error(array('message' => '<div class="alert alert-danger">Invalid API Key.</div>'));
    }
}
add_action('wp_ajax_yournotify_revalidate_api_key', 'yournotify_revalidate_api_key');

add_action('admin_init', 'yournotify_register_settings');
?>