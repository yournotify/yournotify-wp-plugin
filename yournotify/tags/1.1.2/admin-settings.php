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
            ?>
            
            <h2 class="title">Mailer Settings</h2>
            <table class="form-table" role="presentation">
              <tr>
                <th scope="row"><label for="yournotify_from_email">Default From Email</label></th>
                <td><input type="email" id="yournotify_from_email" name="yournotify_from_email" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_email', get_option('admin_email'))); ?>" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yournotify_from_name">Default From Name</label></th>
                <td><input type="text" id="yournotify_from_name" name="yournotify_from_name" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_name', get_bloginfo('name'))); ?>" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yournotify_webhook_secret">Webhook Secret</label></th>
                <td><input type="text" id="yournotify_webhook_secret" name="yournotify_webhook_secret" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_webhook_secret', '')); ?>" /></td>
              </tr>
            </table>

            
            <h2 class="title">Delivery Mode</h2>
            <table class="form-table" role="presentation">
              <tr>
                <th scope="row"><label for="yournotify_mail_mode">Mode</label></th>
                <td>
                  <select id="yournotify_mail_mode" name="yournotify_mail_mode">
                    <option value="api" <?php selected(get_option('yournotify_mail_mode','api'),'api'); ?>>API (HTTPS 443)</option>
                    <option value="smtp" <?php selected(get_option('yournotify_mail_mode','api'),'smtp'); ?>>Direct SMTP (587/465)</option>
                  </select>
                  <p class="description">Choose how WordPress should send emails. API avoids host SMTP blocks (recommended on Go54).</p>
                </td>
              </tr>
              <tr>
                <th scope="row"><label for="yournotify_fallback_enable">Fallback to SMTP if API fails</label></th>
                <td>
                  <label><input type="checkbox" id="yournotify_fallback_enable" name="yournotify_fallback_enable" value="1" <?php checked(get_option('yournotify_fallback_enable',0),1); ?> /> Enable fallback</label>
                  <p class="description">If API send fails, try Direct SMTP as a backup (may be blocked on some hosts).</p>
                </td>
              </tr>
            </table>

            
            <hr />
            <h2 class="title">Send Test Email (API Mode)</h2>
            <hr />
            <h2 class="title">Send Test Email (SMTP Mode)</h2>
            <p>Uses your saved SMTP configuration (587/465) and shows PHPMailer debug output.</p>
            <table class="form-table" role="presentation">
              <tr>
                <th scope="row"><label for="yn_smtp_to">Recipient</label></th>
                <td><input type="email" id="yn_smtp_to" class="regular-text" placeholder="you@example.com" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yn_smtp_subject">Subject</label></th>
                <td><input type="text" id="yn_smtp_subject" class="regular-text" value="Yournotify SMTP Test" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yn_smtp_message">Message (HTML)</label></th>
                <td><textarea id="yn_smtp_message" class="large-text code" rows="5"><p>This is a Yournotify SMTP test from WordPress.</p></textarea></td>
              </tr>
            </table>
            <?php $yn_ajax_nonce_smtp = wp_create_nonce('yn_send_test_smtp'); ?>
            <p>
              <button type="button" class="button" id="yn_send_test_smtp_btn">Send SMTP Test</button>
              <span id="yn_send_test_smtp_status" style="margin-left:8px;"></span>
            </p>
            <div id="yn_send_test_smtp_result" style="display:none;">
              <h3>PHPMailer Debug Output</h3>
              <pre id="yn_send_test_smtp_debug" style="max-height:300px; overflow:auto;"></pre>
            </div>
            <script>
            (function($){
              $('#yn_send_test_smtp_btn').on('click', function(){
                var to = $('#yn_smtp_to').val();
                var sub = $('#yn_smtp_subject').val();
                var msg = $('#yn_smtp_message').val();
                $('#yn_send_test_smtp_status').text('Sending...');
                $('#yn_send_test_smtp_result').hide();
                $.post(ajaxurl, {
                  action: 'yournotify_send_test_smtp',
                  _ajax_nonce: '<?php echo $yn_ajax_nonce_smtp; ?>',
                  to: to, subject: sub, message: msg
                }, function(res){
                  $('#yn_send_test_smtp_status').text(res && res.success ? 'Sent' : 'Failed');
                  if (res && res.data) {
                    $('#yn_send_test_smtp_debug').text(res.data.debug || '');
                    $('#yn_send_test_smtp_result').show();
                  }
                }).fail(function(xhr){
                  $('#yn_send_test_smtp_status').text('Failed');
                  $('#yn_send_test_smtp_debug').text(xhr.responseText || 'Request failed');
                  $('#yn_send_test_smtp_result').show();
                });
              });
            })(jQuery);
            </script>

            <p>Verify connectivity and see the exact JSON payload we send to <code>https://api.yournotify.com/campaigns/email</code>.</p>
            <table class="form-table" role="presentation">
              <tr>
                <th scope="row"><label for="yn_test_to">Recipient</label></th>
                <td><input type="email" id="yn_test_to" class="regular-text" placeholder="you@example.com" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yn_test_subject">Subject</label></th>
                <td><input type="text" id="yn_test_subject" class="regular-text" value="Yournotify Test Email" /></td>
              </tr>
              <tr>
                <th scope="row"><label for="yn_test_message">Message (HTML)</label></th>
                <td><textarea id="yn_test_message" class="large-text code" rows="5"><p>This is a Yournotify API test from WordPress.</p></textarea></td>
              </tr>
            </table>
            <?php $yn_ajax_nonce = wp_create_nonce('yn_send_test'); ?>
            <p>
              <button type="button" class="button button-primary" id="yn_send_test_btn">Send Test</button>
              <span id="yn_send_test_status" style="margin-left:8px;"></span>
            </p>
            <div id="yn_send_test_result" style="display:none;">
              <h3>Request Payload</h3>
              <pre id="yn_send_test_payload" style="max-height:240px; overflow:auto;"></pre>
              <h3>API Response</h3>
              <pre id="yn_send_test_response" style="max-height:240px; overflow:auto;"></pre>
            </div>
            <script>
            (function($){
              $('#yn_send_test_btn').on('click', function(){
                var to = $('#yn_test_to').val();
                var sub = $('#yn_test_subject').val();
                var msg = $('#yn_test_message').val();
                $('#yn_send_test_status').text('Sending...');
                $('#yn_send_test_result').hide();
                $.post(ajaxurl, {
                  action: 'yournotify_send_test_api',
                  _ajax_nonce: '<?php echo $yn_ajax_nonce; ?>',
                  to: to, subject: sub, message: msg
                }, function(res){
                  $('#yn_send_test_status').text(res && res.success ? 'Sent' : 'Failed');
                  if (res && res.data) {
                    if (res.data.payload) {
                      $('#yn_send_test_payload').text(JSON.stringify(res.data.payload, null, 2));
                    }
                    $('#yn_send_test_response').text(JSON.stringify(res.data.response || {}, null, 2));
                    $('#yn_send_test_result').show();
                  }
                }).fail(function(xhr){
                  $('#yn_send_test_status').text('Failed');
                  $('#yn_send_test_response').text(xhr.responseText || 'Request failed');
                  $('#yn_send_test_result').show();
                });
              });
            })(jQuery);
            </script>
            <?php submit_button();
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

    $lists = $body['data']['results'];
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

add_action('admin_init', function(){
    register_setting('yournotify_settings_group', 'yournotify_from_email');
    register_setting('yournotify_settings_group', 'yournotify_from_name');
    register_setting('yournotify_settings_group', 'yournotify_webhook_secret');
});
