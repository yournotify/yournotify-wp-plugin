<?php
if (!defined('ABSPATH')) exit;
function yournotify_settings_page_tabbed() {
    $active = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'subscribers';
    $tabs = ['subscribers'=>__('Subscriber Form','yournotify'), 'smtp'=>__('SMTP','yournotify')];
    ?>
    <div class="wrap">
    <h1><?php esc_html_e('Yournotify Settings','yournotify'); ?></h1>
    <h2 class="nav-tab-wrapper">
      <?php foreach($tabs as $slug=>$label): $url = add_query_arg(['page'=>'yournotify','tab'=>$slug], admin_url('admin.php')); $cls='nav-tab'.($active===$slug?' nav-tab-active':''); ?>
        <a class="<?php echo esc_attr($cls); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
      <?php endforeach; ?>
    </h2>
    <?php if ($active==='subscribers'): ?>
      <form method="post" action="options.php">
        <?php settings_fields('yournotify_subscribers'); ?>
        <h2 class="title"><?php esc_html_e('Subscriber Form','yournotify'); ?></h2>
        <table class="form-table">
          <tr><th><label for="yn_list_id"><?php esc_html_e('Default List ID','yournotify'); ?></label></th>
              <td><input id="yn_list_id" name="yournotify_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_list_id','')); ?>"/>
              <p class="description"><?php esc_html_e('List to add new subscribers to.','yournotify'); ?></p></td></tr>
          <tr><th><?php esc_html_e('Double Opt-in','yournotify'); ?></th>
              <td><label><input type="checkbox" name="yournotify_double_optin" value="1" <?php checked(get_option('yournotify_double_optin',0),1); ?>> <?php esc_html_e('Require confirmation email','yournotify'); ?></label></td></tr>
          <tr><th><?php esc_html_e('Success Redirect (optional)','yournotify'); ?></th>
              <td><input type="url" name="yournotify_success_redirect" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_success_redirect','')); ?>"></td></tr>
          <tr><th><?php esc_html_e('Form Shortcode','yournotify'); ?></th><td><code>[yournotify_subscribe]</code></td></tr>
        </table>
        <?php submit_button(); ?>
      </form>
    <?php endif; ?>

    <?php if ($active==='smtp'): ?>
      <form method="post" action="options.php">
        <?php settings_fields('yournotify_smtp'); ?>
        <h2 class="title"><?php esc_html_e('Yournotify SMTP Override','yournotify'); ?></h2>
        <table class="form-table">
          <tr><th><?php esc_html_e('Enable SMTP Override','yournotify'); ?></th><td><label><input type="checkbox" name="yournotify_smtp_enable" value="1" <?php checked(get_option('yournotify_smtp_enable',0),1); ?>> <?php esc_html_e('Route all wp_mail() via Yournotify SMTP','yournotify'); ?></label></td></tr>
          <tr><th><?php esc_html_e('Host','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_host" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_host','smtp.yournotify.com')); ?>"></td></tr>
          <tr><th><?php esc_html_e('Username','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_user" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_user','')); ?>"></td></tr>
          <tr><th><?php esc_html_e('Password','yournotify'); ?></th><td><input type="password" name="yournotify_smtp_pass" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_pass','')); ?>"></td></tr>
          <tr><th><?php esc_html_e('Encryption','yournotify'); ?></th><td><select name="yournotify_smtp_secure"><option value="tls" <?php selected(get_option('yournotify_smtp_secure','tls'),'tls'); ?>>TLS (587)</option><option value="ssl" <?php selected(get_option('yournotify_smtp_secure','tls'),'ssl'); ?>>SSL (465)</option></select></td></tr>
          <tr><th><?php esc_html_e('Port','yournotify'); ?></th><td><input type="number" name="yournotify_smtp_port" class="small-text" value="<?php echo esc_attr(get_option('yournotify_smtp_port',587)); ?>"></td></tr>
          <tr><th><?php esc_html_e('From Email','yournotify'); ?></th><td><input type="email" name="yournotify_from_email" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_email', get_option('admin_email'))); ?>"></td></tr>
          <tr><th><?php esc_html_e('From Name','yournotify'); ?></th><td><input type="text" name="yournotify_from_name" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_from_name', get_bloginfo('name'))); ?>"></td></tr>
        </table>
        <?php submit_button(); ?>
      </form>

      <hr />
      <h2 class="title"><?php esc_html_e('Send SMTP Test','yournotify'); ?></h2>
      <table class="form-table">
        <tr><th><?php esc_html_e('Recipient','yournotify'); ?></th><td><input type="email" id="yn_smtp_to" class="regular-text" placeholder="you@example.com"></td></tr>
        <tr><th><?php esc_html_e('Subject','yournotify'); ?></th><td><input type="text" id="yn_smtp_subject" class="regular-text" value="Yournotify SMTP Test"></td></tr>
        <tr><th><?php esc_html_e('Message (HTML)','yournotify'); ?></th><td><textarea id="yn_smtp_message" class="large-text code" rows="5"><p><?php esc_html_e('This is a Yournotify SMTP test from WordPress.','yournotify'); ?></p></textarea></td></tr>
      </table>
      <p><button type="button" class="button button-primary" id="yn_send_test_smtp_btn"><?php esc_html_e('Send Test','yournotify'); ?></button> <span id="yn_send_test_smtp_status" style="margin-left:8px;"></span></p>
      <div id="yn_send_test_smtp_result" style="display:none;"><h3><?php esc_html_e('PHPMailer Debug Output','yournotify'); ?></h3><pre id="yn_send_test_smtp_debug" style="max-height:300px;overflow:auto;"></pre></div>

      <script>
      (function($){
        $('#yn_send_test_smtp_btn').on('click', function(){
          var to=$('#yn_smtp_to').val(), sub=$('#yn_smtp_subject').val(), msg=$('#yn_smtp_message').val();
          $('#yn_send_test_smtp_status').text('<?php echo esc_js(__('Sending…','yournotify')); ?>'); $('#yn_send_test_smtp_result').hide();
          $.post(ajaxurl,{action:'yournotify_send_test_smtp',_ajax_nonce:'<?php echo wp_create_nonce('yn_send_test_smtp'); ?>',to:to,subject:sub,message:msg},function(res){
            $('#yn_send_test_smtp_status').text(res&&res.success?'<?php echo esc_js(__('Sent','yournotify')); ?>':'<?php echo esc_js(__('Failed','yournotify')); ?>');
            if(res&&res.data){ $('#yn_send_test_smtp_debug').text(res.data.debug||''); $('#yn_send_test_smtp_result').show(); }
          }).fail(function(xhr){ $('#yn_send_test_smtp_status').text('<?php echo esc_js(__('Failed','yournotify')); ?>'); $('#yn_send_test_smtp_debug').text(xhr.responseText||''); $('#yn_send_test_smtp_result').show(); });
        });
      })(jQuery);
      </script>
    <?php endif; ?>
    </div>
    <?php
}

// Register options
add_action('admin_init', function(){
  register_setting('yournotify_subscribers','yournotify_list_id');
  register_setting('yournotify_subscribers','yournotify_double_optin');
  register_setting('yournotify_subscribers','yournotify_success_redirect');

  register_setting('yournotify_smtp','yournotify_smtp_enable');
  register_setting('yournotify_smtp','yournotify_smtp_user');
  register_setting('yournotify_smtp','yournotify_smtp_pass');
  });

// AJAX test
add_action('wp_ajax_yournotify_send_test_smtp', function(){
  check_ajax_referer('yn_send_test_smtp');
  $to = sanitize_email($_POST['to'] ?? '');
  $subject = sanitize_text_field($_POST['subject'] ?? 'Test');
  $message = wp_kses_post($_POST['message'] ?? 'Test');
  if (!$to) wp_send_json_error(['debug'=>'Missing recipient']);
  $debug = '';
  add_action('phpmailer_init', function($phpmailer) use (&$debug){
    $phpmailer->SMTPDebug = 2;
    $phpmailer->Debugoutput = function($str,$level) use (&$debug){ $debug .= "[{$level}] ".$str."\n"; };
  }, 99);
  $ok = wp_mail($to, $subject, $message);
  if ($ok) wp_send_json_success(['debug'=>$debug]);
  wp_send_json_error(['debug'=>$debug]);
});
