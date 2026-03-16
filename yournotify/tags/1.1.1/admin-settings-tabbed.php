<?php
if (!defined('ABSPATH')) exit;

/**
 * Yournotify Settings (Tabbed)
 * Tabs: API, SMTP, Tests, Subscriber Form
 */
function yournotify_settings_page_tabbed() {
    if (!current_user_can('manage_options')) return;

    $active = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'api';
    $tabs = [
        'api'         => __('API', 'yournotify'),
        'smtp'        => __('SMTP', 'yournotify'),
        'tests'       => __('Tests', 'yournotify'),
        'subscribers' => __('Subscriber Form', 'yournotify'),
    ];
    $webhook_url = esc_url_raw( rest_url('yournotify/v1/webhook') );
    $nonce_api  = wp_create_nonce('yn_send_test');
    $nonce_smtp = wp_create_nonce('yn_send_test_smtp');
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('Yournotify – Settings', 'yournotify'); ?></h1>

      <div class="notice notice-info">
        <p><?php printf(
            __('Delivery Webhook URL: <code>%s</code>. Configure this in Yournotify and set the same Webhook Secret in Settings.', 'yournotify'),
            $webhook_url
        ); ?></p>
      </div>

      <h2 class="nav-tab-wrapper">
        <?php foreach ($tabs as $slug => $label):
          $url = add_query_arg(['page'=>'yournotify','tab'=>$slug], admin_url('admin.php'));
          $cls = 'nav-tab' . ($active === $slug ? ' nav-tab-active' : '');
        ?>
          <a class="<?php echo esc_attr($cls); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </h2>

      <?php if ($active === 'api'): ?>
        <form method="post" action="options.php">
          <?php settings_fields('yournotify_settings_group'); ?>
          <h2 class="title"><?php esc_html_e('API Settings', 'yournotify'); ?></h2>
          <table class="form-table" role="presentation">
            <tr>
              <th><label for="yournotify_api_key"><?php esc_html_e('API Key','yournotify'); ?></label></th>
              <td><input type="password" id="yournotify_api_key" name="yournotify_api_key" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_api_key','')); ?>" placeholder="YN_live_xxx"></td>
            </tr>
          </table>

          <h2 class="title"><?php esc_html_e('Mailer Settings', 'yournotify'); ?></h2>
          <table class="form-table" role="presentation">
            <tr>
              <th><?php esc_html_e('Default From Email','yournotify'); ?></th>
              <td><input type="email" name="yournotify_from_email" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_email', get_option('admin_email'))); ?>"></td>
            </tr>
            <tr>
              <th><?php esc_html_e('Default From Name','yournotify'); ?></th>
              <td><input type="text" name="yournotify_from_name" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_name', get_bloginfo('name'))); ?>"></td>
            </tr>
            <tr>
              <th><?php esc_html_e('Webhook Secret','yournotify'); ?></th>
              <td><input type="text" name="yournotify_webhook_secret" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_webhook_secret','')); ?>"></td>
            </tr>
          </table>

          <h2 class="title"><?php esc_html_e('Delivery Mode', 'yournotify'); ?></h2>
          <table class="form-table" role="presentation">
            <tr>
              <th><?php esc_html_e('Mode','yournotify'); ?></th>
              <td>
                <select name="yournotify_mail_mode">
                  <option value="api"  <?php selected(get_option('yournotify_mail_mode','api'),'api');  ?>><?php esc_html_e('API (HTTPS 443)','yournotify'); ?></option>
                  <option value="smtp" <?php selected(get_option('yournotify_mail_mode','api'),'smtp'); ?>><?php esc_html_e('Direct SMTP (587/465)','yournotify'); ?></option>
                </select>
                <p class="description"><?php esc_html_e('API mode avoids host SMTP blocks (recommended on Go54).','yournotify'); ?></p>
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e('Fallback to SMTP if API fails','yournotify'); ?></th>
              <td><label><input type="checkbox" name="yournotify_fallback_enable" value="1" <?php checked(get_option('yournotify_fallback_enable',0),1); ?>> <?php esc_html_e('Enable fallback','yournotify'); ?></label></td>
            </tr>
          </table>
          <?php submit_button(); ?>
        </form>
      <?php endif; ?>

      <?php if ($active === 'smtp'): ?>
        <form method="post" action="options.php">
          <?php settings_fields('yournotify_settings_group'); ?>
          <h2 class="title"><?php esc_html_e('SMTP Settings','yournotify'); ?></h2>
          <table class="form-table" role="presentation">
            <tr><th><?php esc_html_e('SMTP Host','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_host" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_host','smtp.yournotify.com')); ?>"></td></tr>
            <tr><th><?php esc_html_e('Username','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_user" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_user','')); ?>"></td></tr>
            <tr><th><?php esc_html_e('Password','yournotify'); ?></th><td><input type="password" name="yournotify_smtp_pass" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_pass','')); ?>"></td></tr>
            <tr>
              <th><?php esc_html_e('Encryption','yournotify'); ?></th>
              <td>
                <select name="yournotify_smtp_secure">
                  <option value="tls" <?php selected(get_option('yournotify_smtp_secure','tls'),'tls'); ?>>TLS (587)</option>
                  <option value="ssl" <?php selected(get_option('yournotify_smtp_secure','tls'),'ssl'); ?>>SSL (465)</option>
                  <option value=""    <?php selected(get_option('yournotify_smtp_secure','tls'),''); ?>><?php esc_html_e('None (not recommended)','yournotify'); ?></option>
                </select>
              </td>
            </tr>
            <tr><th><?php esc_html_e('Port','yournotify'); ?></th><td><input type="number" name="yournotify_smtp_port" class="small-text" value="<?php echo esc_attr(get_option('yournotify_smtp_port',587)); ?>"></td></tr>
          </table>
          <?php submit_button(); ?>
        </form>
      <?php endif; ?>

      <?php if ($active === 'tests'): ?>
        <div>
          <h2 class="title"><?php esc_html_e('Send Test Email (SMTP Mode)','yournotify'); ?></h2>
          <p><?php esc_html_e('Uses your SMTP configuration (587/465) and shows PHPMailer debug output.','yournotify'); ?></p>
          <table class="form-table"><tr><th><?php esc_html_e('Recipient','yournotify'); ?></th><td><input type="email" id="yn_smtp_to" class="regular-text" placeholder="you@example.com"></td></tr>
          <tr><th><?php esc_html_e('Subject','yournotify'); ?></th><td><input type="text" id="yn_smtp_subject" class="regular-text" value="Yournotify SMTP Test"></td></tr>
          <tr><th><?php esc_html_e('Message (HTML)','yournotify'); ?></th><td><textarea id="yn_smtp_message" class="large-text code" rows="5"><p><?php esc_html_e('This is a Yournotify SMTP test from WordPress.','yournotify'); ?></p></textarea></td></tr></table>
          <p><button type="button" class="button" id="yn_send_test_smtp_btn"><?php esc_html_e('Send SMTP Test','yournotify'); ?></button> <span id="yn_send_test_smtp_status" style="margin-left:8px;"></span></p>
          <div id="yn_send_test_smtp_result" style="display:none;"><h3><?php esc_html_e('PHPMailer Debug Output','yournotify'); ?></h3><pre id="yn_send_test_smtp_debug" style="max-height:300px; overflow:auto;"></pre></div>

          <hr />
          <h2 class="title"><?php esc_html_e('Send Test Email (API Mode)','yournotify'); ?></h2>
          <p><?php esc_html_e('Sends to the Yournotify API and shows the JSON payload + response.','yournotify'); ?></p>
          <table class="form-table"><tr><th><?php esc_html_e('Recipient','yournotify'); ?></th><td><input type="email" id="yn_test_to" class="regular-text" placeholder="you@example.com"></td></tr>
          <tr><th><?php esc_html_e('Subject','yournotify'); ?></th><td><input type="text" id="yn_test_subject" class="regular-text" value="Yournotify Test Email"></td></tr>
          <tr><th><?php esc_html_e('Message (HTML)','yournotify'); ?></th><td><textarea id="yn_test_message" class="large-text code" rows="5"><p><?php esc_html_e('This is a Yournotify API test from WordPress.','yournotify'); ?></p></textarea></td></tr></table>
          <p><button type="button" class="button button-primary" id="yn_send_test_btn"><?php esc_html_e('Send API Test','yournotify'); ?></button> <span id="yn_send_test_status" style="margin-left:8px;"></span></p>
          <div id="yn_send_test_result" style="display:none;"><h3><?php esc_html_e('Request Payload','yournotify'); ?></h3><pre id="yn_send_test_payload" style="max-height:240px; overflow:auto;"></pre><h3><?php esc_html_e('API Response','yournotify'); ?></h3><pre id="yn_send_test_response" style="max-height:240px; overflow:auto;"></pre></div>
        </div>

        <script>
        (function($){
          $('#yn_send_test_smtp_btn').on('click', function(){
            var to=$('#yn_smtp_to').val(), sub=$('#yn_smtp_subject').val(), msg=$('#yn_smtp_message').val();
            $('#yn_send_test_smtp_status').text('<?php echo esc_js(__('Sending…','yournotify')); ?>'); $('#yn_send_test_smtp_result').hide();
            $.post(ajaxurl,{action:'yournotify_send_test_smtp',_ajax_nonce:'<?php echo $nonce_smtp; ?>',to:to,subject:sub,message:msg},function(res){
              $('#yn_send_test_smtp_status').text(res&&res.success?'<?php echo esc_js(__('Sent','yournotify')); ?>':'<?php echo esc_js(__('Failed','yournotify')); ?>');
              if(res&&res.data){$('#yn_send_test_smtp_debug').text(res.data.debug||'');$('#yn_send_test_smtp_result').show();}
            }).fail(function(xhr){$('#yn_send_test_smtp_status').text('<?php echo esc_js(__('Failed','yournotify')); ?>');$('#yn_send_test_smtp_debug').text(xhr.responseText||'Request failed');$('#yn_send_test_smtp_result').show();});
          });

          $('#yn_send_test_btn').on('click', function(){
            var to=$('#yn_test_to').val(), sub=$('#yn_test_subject').val(), msg=$('#yn_test_message').val();
            $('#yn_send_test_status').text('<?php echo esc_js(__('Sending…','yournotify')); ?>'); $('#yn_send_test_result').hide();
            $.post(ajaxurl,{action:'yournotify_send_test_api',_ajax_nonce:'<?php echo $nonce_api; ?>',to:to,subject:sub,message:msg},function(res){
              $('#yn_send_test_status').text(res&&res.success?'<?php echo esc_js(__('Sent','yournotify')); ?>':'<?php echo esc_js(__('Failed','yournotify')); ?>');
              if(res&&res.data){ if(res.data.payload){ $('#yn_send_test_payload').text(JSON.stringify(res.data.payload,null,2)); } $('#yn_send_test_response').text(JSON.stringify(res.data.response||{},null,2)); $('#yn_send_test_result').show(); }
            }).fail(function(xhr){$('#yn_send_test_status').text('<?php echo esc_js(__('Failed','yournotify')); ?>');$('#yn_send_test_response').text(xhr.responseText||'Request failed');$('#yn_send_test_result').show();});
          });
        })(jQuery);
        </script>
      <?php endif; ?>

      <?php if ($active === 'subscribers'): ?>
        <div>
          <h2 class="title"><?php esc_html_e('Subscriber Form','yournotify'); ?></h2>
          <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=yournotify-subscribers')); ?>"><?php esc_html_e('Open Subscriber Form Settings','yournotify'); ?></a></p>
        </div>
      <?php endif; ?>
    </div>
    <?php
}

// Register options (safe if already registered elsewhere)
add_action('admin_init', function(){
  foreach ([
    'yournotify_api_key','yournotify_from_email','yournotify_from_name','yournotify_webhook_secret',
    'yournotify_mail_mode','yournotify_fallback_enable',
    'yournotify_smtp_host','yournotify_smtp_user','yournotify_smtp_pass','yournotify_smtp_secure','yournotify_smtp_port'
  ] as $opt){ register_setting('yournotify_settings_group', $opt); }
});
