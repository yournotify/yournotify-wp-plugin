<?php
if (!defined('ABSPATH')) exit;

function yournotify_settings_page_tabbed() {
    $active = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'subscribers';
    $tabs = [
      'subscribers'=>__('Subscriber Form','yournotify'),
      'contact'=>__('Contact Form','yournotify'),
      'smtp'=>__('SMTP','yournotify')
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

      <?php if ($active==='subscribers'): ?>
      <form method="post" action="options.php">
        <?php settings_fields('yournotify_subscribers'); ?>
        <h2 class="title"><?php esc_html_e('Subscriber Form','yournotify'); ?></h2>
        <table class="form-table">
          <tr>
            <th><label for="yn_list_id"><?php esc_html_e('Default List ID','yournotify'); ?></label></th>
            <td>
              <input id="yn_list_id" name="yournotify_list_id" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_list_id','')); ?>"/>
              <p class="description"><?php esc_html_e('New subscribers will be added to this list.','yournotify'); ?></p>
            </td>
          </tr>
          <tr>
            <th><label for="yn_api_key"><?php esc_html_e('API Key (JWT)','yournotify'); ?></label></th>
            <td>
              <input id="yn_api_key" type="password" name="yournotify_api_key" class="regular-text" value="<?php echo esc_attr(get_option('yournotify_api_key','')); ?>" autocomplete="new-password" />
              <p class="description"><?php esc_html_e('Used to authenticate subscribe requests.','yournotify'); ?></p>
            </td>
          </tr>
          
          <tr>
            <th><?php esc_html_e('Form Shortcode','yournotify'); ?></th>
            <td><code>[yournotify_subscribe]</code></td>
          </tr>
        </table>
        <?php submit_button(); ?>
      </form>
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

      <?php if ($active==='contact'): ?>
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
    </div>
    <?php
}
