<?php
if (!defined('ABSPATH')) exit;

function yournotify_settings_page_tabbed() {
    $active = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'forms';
    if ($active === 'subscribers') $active = 'forms';
    if ($active === 'contact') { $active = 'forms'; $_GET['view'] = 'contact'; }
    if (!in_array($active, ['forms', 'smtp', 'woocommerce'], true)) $active = 'forms';
    $contact_view = $active === 'forms' && isset($_GET['view']) && $_GET['view'] === 'contact';
    $tabs = [
      'forms'=>__('Forms','yournotify'),
      'smtp'=>__('SMTP','yournotify'),
      'woocommerce'=>__('WooCommerce','yournotify')
    ];
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('Yournotify Settings','yournotify'); ?></h1>
      <h2 class="nav-tab-wrapper">
        <?php foreach($tabs as $slug=>$label): 
          $url = add_query_arg(['page'=>'yournotify','tab'=>$slug], admin_url('admin.php'));
          $cls='nav-tab'.($active===$slug?' nav-tab-active':''); ?>
          <a class="<?php echo esc_attr($cls); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </h2>

      <?php if ($active==='forms' && !$contact_view): ?>
      <?php Yournotify_Forms::admin_page(); ?>
      <?php endif; ?>

      <?php if ($active==='smtp'): ?>
      <form method="post" action="options.php">
        <?php settings_fields('yournotify_smtp'); ?>
        <h2 class="title"><?php esc_html_e('Yournotify SMTP Override','yournotify'); ?></h2>
        <p class="description"><?php esc_html_e('Server fixed to smtp.yournotify.com:587 (TLS). Only enter your SMTP username and password.','yournotify'); ?></p>
        <table class="form-table">
          <tr><th><?php esc_html_e('Enable SMTP Override','yournotify'); ?></th><td><label><input type="checkbox" name="yournotify_smtp_enable" value="1" <?php checked(get_option('yournotify_smtp_enable',0),1); ?>> <?php esc_html_e('Route all wp_mail() via Yournotify SMTP','yournotify'); ?></label></td></tr>
          <tr><th><?php esc_html_e('Host','yournotify'); ?></th><td><input type="text" class="regular-text" value="smtp.yournotify.com" disabled="disabled"> <span class="description"><?php esc_html_e('Fixed','yournotify'); ?></span></td></tr>
          <tr><th><?php esc_html_e('Port','yournotify'); ?></th><td><input type="text" class="small-text" value="587" disabled="disabled"> <span class="description"><?php esc_html_e('Fixed (TLS)','yournotify'); ?></span></td></tr>
          <tr><th><?php esc_html_e('Encryption','yournotify'); ?></th><td><input type="text" class="regular-text" value="TLS" disabled="disabled"></td></tr>
          <tr><th><?php esc_html_e('Username','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_user" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_user','')); ?>"></td></tr>
          <tr><th><?php esc_html_e('Password','yournotify'); ?></th><td><input type="password" name="yournotify_smtp_pass" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_pass','')); ?>"></td></tr>
          <tr><th><?php esc_html_e('From Email','yournotify'); ?></th><td><input type="email" name="yournotify_smtp_from_email" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_from_email','')); ?>"> <p class="description"><?php esc_html_e('Required when SMTP Override is enabled. Enter Yournotify SenderID (verified sender email).','yournotify'); ?></p></td></tr>
          <tr><th><?php esc_html_e('From Name','yournotify'); ?></th><td><input type="text" name="yournotify_smtp_from_name" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_smtp_from_name','')); ?>"> <p class="description"><?php esc_html_e('Optional. Sets the From name on outgoing emails.','yournotify'); ?></p></td></tr>
        </table>
        <?php submit_button(); ?>
      </form>
      <?php endif; ?>

      <?php if ($contact_view): ?>
      <?php Yournotify_Forms::admin_nav('contact'); ?>
      <h2 class="title"><?php esc_html_e('Contact Form','yournotify'); ?></h2>
      <p class="description"><?php esc_html_e('Manage the fields that appear in the [yournotify_contact] form.','yournotify'); ?></p>

      <?php
        if (!class_exists('Yournotify_Contact_Form')) {
          require_once __DIR__ . '/includes/class-yournotify-contact.php';
        }
        $fields = method_exists('Yournotify_Contact_Form','get_active_fields') ? Yournotify_Contact_Form::get_active_fields() : [];
        // Fetch all fields (active + inactive) for management UI
        if (class_exists('Yournotify_Contact_Form')) {
          global $wpdb; $tbl = Yournotify_Contact_Form::table_fields();
          $all_fields = $wpdb->get_results("SELECT * FROM {$tbl} ORDER BY position ASC, id ASC");
        } else {
          $all_fields = [];
        }
      ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('yournotify_contact_fields'); ?>
        <input type="hidden" name="action" value="yournotify_contact_fields_update" />
        <table class="widefat striped">
          <thead>
            <tr>
              <th><?php esc_html_e('Label','yournotify'); ?></th>
              <th><?php esc_html_e('Name','yournotify'); ?></th>
              <th><?php esc_html_e('Type','yournotify'); ?></th>
              <th><?php esc_html_e('Position','yournotify'); ?></th>
              <th><?php esc_html_e('Required','yournotify'); ?></th>
              <th><?php esc_html_e('Active','yournotify'); ?></th>
              <th><?php esc_html_e('Actions','yournotify'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($all_fields)) : foreach ($all_fields as $f): ?>
              <tr>
                <td><?php echo esc_html($f->label); ?></td>
                <td><code><?php echo esc_html($f->name); ?></code></td>
                <td><?php echo esc_html($f->type); ?></td>
                <td><input type="number" name="fields[<?php echo (int)$f->id; ?>][position]" value="<?php echo (int)$f->position; ?>" class="small-text" /></td>
                <td><input type="checkbox" name="fields[<?php echo (int)$f->id; ?>][required]" value="1" <?php checked($f->required,1); ?> /></td>
                <td><input type="checkbox" name="fields[<?php echo (int)$f->id; ?>][active]" value="1" <?php checked($f->active,1); ?> /></td>
                <td>
                  <a class="button-link delete" href="<?php echo esc_url( wp_nonce_url( add_query_arg(['action'=>'yournotify_contact_fields_delete','id'=>$f->id], admin_url('admin-post.php')), 'yournotify_contact_fields') ); ?>" onclick="return confirm('<?php echo esc_attr__('Delete this field?','yournotify'); ?>');"><?php esc_html_e('Delete','yournotify'); ?></a>
                </td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="7"><?php esc_html_e('No fields yet. Add one below.','yournotify'); ?></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
        <?php submit_button(__('Save Changes','yournotify')); ?>
      </form>

      <h3><?php esc_html_e('Add Field','yournotify'); ?></h3>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="yn-add-field-form">
        <?php wp_nonce_field('yournotify_contact_fields'); ?>
        <input type="hidden" name="action" value="yournotify_contact_fields_add" />
        <table class="form-table">
          <tr>
            <th><label for="yn_new_label"><?php esc_html_e('Label','yournotify'); ?></label></th>
            <td><input id="yn_new_label" name="label" class="regular-text" required /></td>
          </tr>
          <tr>
            <th><label for="yn_new_name"><?php esc_html_e('Name (slug)','yournotify'); ?></label></th>
            <td><input id="yn_new_name" name="name" class="regular-text" required /> <p class="description"><?php esc_html_e('Lowercase, letters and underscores only.','yournotify'); ?></p></td>
          </tr>
          <tr>
            <th><label for="yn_new_type"><?php esc_html_e('Type','yournotify'); ?></label></th>
            <td>
              <select id="yn_new_type" name="type">
                <option value="text">text</option>
                <option value="email">email</option>
                <option value="textarea">textarea</option>
              </select>
            </td>
          </tr>
          <tr>
            <th><?php esc_html_e('Required','yournotify'); ?></th>
            <td><label><input type="checkbox" name="required" value="1" /> <?php esc_html_e('Yes','yournotify'); ?></label></td>
          </tr>
          <tr>
            <th><label for="yn_new_pos"><?php esc_html_e('Position','yournotify'); ?></label></th>
            <td><input id="yn_new_pos" type="number" name="position" class="small-text" value="0" /></td>
          </tr>
        </table>
        <?php submit_button(__('Add Field','yournotify')); ?>
      </form>
      <?php endif; ?>

      <?php if ($active==='woocommerce'): ?>
      <?php
        $wc_available = class_exists('WooCommerce') || function_exists('wc_get_order');
        $event_labels = class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::event_labels() : [];
        $events = get_option('yournotify_wc_events', class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::default_events() : []);
        $notification_events = get_option('yournotify_wc_notification_events', class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::default_notification_events() : []);
        $channels = get_option('yournotify_wc_notification_channels', class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::default_notification_channels() : []);
        $stats = class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::cart_stats() : ['active'=>0,'abandoned'=>0,'recovered'=>0];
        $logs = class_exists('Yournotify_WooCommerce') ? Yournotify_WooCommerce::recent_logs(80) : [];
        $notice = isset($_GET['yn_notice']) ? sanitize_text_field(wp_unslash($_GET['yn_notice'])) : '';
      ?>
      <h2 class="title"><?php esc_html_e('WooCommerce','yournotify'); ?></h2>
      <?php if ($notice): ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html(str_replace('_', ' ', $notice)); ?></p></div>
      <?php endif; ?>
      <?php if (!$wc_available): ?>
        <div class="notice notice-warning"><p><?php esc_html_e('WooCommerce is not active. Enable WooCommerce to start syncing store activity.','yournotify'); ?></p></div>
      <?php endif; ?>
      <form method="post" action="options.php">
        <?php settings_fields('yournotify_woocommerce'); ?>
        <table class="form-table">
          <tr><th><?php esc_html_e('Enable Integration','yournotify'); ?></th><td><label><input type="checkbox" name="yournotify_wc_enable" value="1" <?php checked(get_option('yournotify_wc_enable',0),1); ?>> <?php esc_html_e('Sync WooCommerce customers, orders, carts, and automation events to Yournotify','yournotify'); ?></label></td></tr>
          <tr><th><?php esc_html_e('Sync Features','yournotify'); ?></th><td>
            <label><input type="checkbox" name="yournotify_wc_sync_customers" value="1" <?php checked(get_option('yournotify_wc_sync_customers',1),1); ?>> <?php esc_html_e('Create/update Yournotify contacts','yournotify'); ?></label><br>
            <label><input type="checkbox" name="yournotify_wc_sync_orders" value="1" <?php checked(get_option('yournotify_wc_sync_orders',1),1); ?>> <?php esc_html_e('Sync order lifecycle events','yournotify'); ?></label><br>
            <label><input type="checkbox" name="yournotify_wc_emit_events" value="1" <?php checked(get_option('yournotify_wc_emit_events',1),1); ?>> <?php esc_html_e('Trigger Yournotify automations','yournotify'); ?></label><br>
            <label><input type="checkbox" name="yournotify_wc_enable_abandoned_cart" value="1" <?php checked(get_option('yournotify_wc_enable_abandoned_cart',0),1); ?>> <?php esc_html_e('Track abandoned carts','yournotify'); ?></label>
          </td></tr>
          <tr><th><?php esc_html_e('List Mapping','yournotify'); ?></th><td>
            <p><label><?php esc_html_e('Customers List ID','yournotify'); ?><br><input name="yournotify_wc_customer_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_customer_list_id','')); ?>"></label></p>
            <p><label><?php esc_html_e('Buyers List ID','yournotify'); ?><br><input name="yournotify_wc_buyer_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_buyer_list_id','')); ?>"></label></p>
            <p><label><?php esc_html_e('Abandoned Cart List ID','yournotify'); ?><br><input name="yournotify_wc_abandoned_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_abandoned_list_id','')); ?>"></label></p>
            <p><label><?php esc_html_e('VIP List ID','yournotify'); ?><br><input name="yournotify_wc_vip_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_vip_list_id','')); ?>"></label></p>
            <p><label><?php esc_html_e('VIP Threshold','yournotify'); ?><br><input type="number" name="yournotify_wc_vip_threshold" class="small-text" value="<?php echo esc_attr(get_option('yournotify_wc_vip_threshold',0)); ?>"> <?php esc_html_e('order total or higher','yournotify'); ?></label></p>
          </td></tr>
          <tr><th><?php esc_html_e('Events','yournotify'); ?></th><td>
            <?php foreach($event_labels as $key=>$label): ?>
              <label style="display:inline-block; min-width:220px; margin:0 16px 8px 0;"><input type="checkbox" name="yournotify_wc_events[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, (array)$events, true)); ?>> <?php echo esc_html($label); ?></label>
            <?php endforeach; ?>
          </td></tr>
          <tr><th><?php esc_html_e('Transactional Notifications','yournotify'); ?></th><td>
            <p><?php esc_html_e('Send direct transactional messages from selected WooCommerce events.','yournotify'); ?></p>
            <?php foreach($event_labels as $key=>$label): ?>
              <label style="display:inline-block; min-width:220px; margin:0 16px 8px 0;"><input type="checkbox" name="yournotify_wc_notification_events[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, (array)$notification_events, true)); ?>> <?php echo esc_html($label); ?></label>
            <?php endforeach; ?>
            <hr>
            <label><input type="checkbox" name="yournotify_wc_notification_channels[]" value="email" <?php checked(in_array('email', (array)$channels, true)); ?>> <?php esc_html_e('Email','yournotify'); ?></label>&nbsp;&nbsp;
            <label><input type="checkbox" name="yournotify_wc_notification_channels[]" value="sms" <?php checked(in_array('sms', (array)$channels, true)); ?>> <?php esc_html_e('SMS','yournotify'); ?></label>&nbsp;&nbsp;
            <label><input type="checkbox" name="yournotify_wc_notification_channels[]" value="whatsapp" <?php checked(in_array('whatsapp', (array)$channels, true)); ?>> <?php esc_html_e('WhatsApp','yournotify'); ?></label>
          </td></tr>
          <tr><th><?php esc_html_e('Sender IDs','yournotify'); ?></th><td>
            <p><label><?php esc_html_e('Email From','yournotify'); ?><br><input type="email" name="yournotify_wc_email_from" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_email_from','')); ?>"></label></p>
            <p><label><?php esc_html_e('SMS SenderID','yournotify'); ?><br><input name="yournotify_wc_sms_sender" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_sms_sender','')); ?>"></label></p>
            <p><label><?php esc_html_e('WhatsApp SenderID','yournotify'); ?><br><input name="yournotify_wc_whatsapp_sender" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_whatsapp_sender','')); ?>"></label></p>
            <p><label><?php esc_html_e('WhatsApp Template Name','yournotify'); ?><br><input name="yournotify_wc_whatsapp_template" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_wc_whatsapp_template','')); ?>"></label></p>
          </td></tr>
          <tr><th><?php esc_html_e('Message Templates','yournotify'); ?></th><td>
            <p><label><?php esc_html_e('Email Subject','yournotify'); ?><br><input name="yournotify_wc_email_subject" class="large-text" value="<?php echo esc_attr(get_option('yournotify_wc_email_subject','Your order update from {{store_name}}')); ?>"></label></p>
            <p><label><?php esc_html_e('Email Body','yournotify'); ?><br><textarea name="yournotify_wc_email_body" class="large-text code" rows="4"><?php echo esc_textarea(get_option('yournotify_wc_email_body','Hi {{name}}, your {{event}} update is ready. Order {{order_number}} total: {{order_total}} {{currency}}.')); ?></textarea></label></p>
            <p><label><?php esc_html_e('SMS Body','yournotify'); ?><br><textarea name="yournotify_wc_sms_body" class="large-text code" rows="3"><?php echo esc_textarea(get_option('yournotify_wc_sms_body','Hi {{name}}, order {{order_number}} is now {{event}}. Total: {{order_total}} {{currency}}.')); ?></textarea></label></p>
            <p><label><?php esc_html_e('WhatsApp Body','yournotify'); ?><br><textarea name="yournotify_wc_whatsapp_body" class="large-text code" rows="3"><?php echo esc_textarea(get_option('yournotify_wc_whatsapp_body','Hi {{name}}, your order {{order_number}} update: {{event}}.')); ?></textarea></label></p>
            <p class="description"><?php esc_html_e('Variables: {{store_name}}, {{event}}, {{name}}, {{order_id}}, {{order_number}}, {{order_total}}, {{currency}}, {{checkout_url}}, {{view_url}}.','yournotify'); ?></p>
          </td></tr>
          <tr><th><?php esc_html_e('Abandoned Cart','yournotify'); ?></th><td>
            <label><?php esc_html_e('Delay before abandoned cart event','yournotify'); ?><br><input type="number" name="yournotify_wc_abandoned_delay_minutes" class="small-text" value="<?php echo esc_attr(get_option('yournotify_wc_abandoned_delay_minutes',60)); ?>"> <?php esc_html_e('minutes','yournotify'); ?></label>
            <p class="description"><?php printf(esc_html__('Cart stats: %1$d active, %2$d abandoned, %3$d recovered.','yournotify'), (int)$stats['active'], (int)$stats['abandoned'], (int)$stats['recovered']); ?></p>
          </td></tr>
        </table>
        <?php submit_button(__('Save WooCommerce Settings','yournotify')); ?>
      </form>

      <h3><?php esc_html_e('Actions','yournotify'); ?></h3>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block; margin-right:8px;">
        <?php wp_nonce_field('yournotify_wc_manual_sync'); ?><input type="hidden" name="action" value="yournotify_wc_manual_sync"><input type="number" name="limit" value="50" class="small-text"> <?php submit_button(__('Sync Recent Orders','yournotify'), 'secondary', 'submit', false); ?>
      </form>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block; margin-right:8px;">
        <?php wp_nonce_field('yournotify_wc_test_event'); ?><input type="hidden" name="action" value="yournotify_wc_test_event"><?php submit_button(__('Send Test Event','yournotify'), 'secondary', 'submit', false); ?>
      </form>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;">
        <?php wp_nonce_field('yournotify_wc_clear_logs'); ?><input type="hidden" name="action" value="yournotify_wc_clear_logs"><?php submit_button(__('Clear Logs','yournotify'), 'delete', 'submit', false); ?>
      </form>

      <h3><?php esc_html_e('Recent WooCommerce Activity','yournotify'); ?></h3>
      <table class="widefat striped">
        <thead><tr><th><?php esc_html_e('Date','yournotify'); ?></th><th><?php esc_html_e('Event','yournotify'); ?></th><th><?php esc_html_e('Object','yournotify'); ?></th><th><?php esc_html_e('Channel','yournotify'); ?></th><th><?php esc_html_e('Status','yournotify'); ?></th><th><?php esc_html_e('Code','yournotify'); ?></th><th><?php esc_html_e('Error','yournotify'); ?></th></tr></thead>
        <tbody>
          <?php if ($logs): foreach($logs as $log): ?>
            <tr><td><?php echo esc_html($log['created_at']); ?></td><td><?php echo esc_html($log['event_key']); ?></td><td><?php echo esc_html($log['object_type'].' '.$log['object_id']); ?></td><td><?php echo esc_html($log['channel']); ?></td><td><?php echo esc_html($log['status']); ?></td><td><?php echo esc_html($log['response_code']); ?></td><td><?php echo esc_html(wp_trim_words((string)$log['error'], 16)); ?></td></tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7"><?php esc_html_e('No WooCommerce activity logged yet.','yournotify'); ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
    <?php
}
