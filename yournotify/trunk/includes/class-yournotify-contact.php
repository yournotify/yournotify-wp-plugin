<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Contact_Form {
  public static function init() {
    add_shortcode('yournotify_contact', [__CLASS__, 'shortcode']);
    add_action('wp_ajax_yournotify_contact_submit', [__CLASS__, 'handle_submit']);
    add_action('wp_ajax_nopriv_yournotify_contact_submit', [__CLASS__, 'handle_submit']);

    // Admin field management handlers
    add_action('admin_post_yournotify_contact_fields_add', [__CLASS__, 'admin_add_field']);
    add_action('admin_post_yournotify_contact_fields_update', [__CLASS__, 'admin_update_fields']);
    add_action('admin_post_yournotify_contact_fields_delete', [__CLASS__, 'admin_delete_field']);
  }

  public static function table_fields(){ global $wpdb; return $wpdb->prefix . 'yournotify_contact_fields'; }
  public static function table_submissions(){ global $wpdb; return $wpdb->prefix . 'yournotify_contact_submissions'; }

  public static function activate(){
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    $fields = self::table_fields();
    $subs   = self::table_submissions();
    $sql1 = "CREATE TABLE {$fields} (
      id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(64) NOT NULL,
      label VARCHAR(128) NOT NULL,
      type VARCHAR(20) NOT NULL DEFAULT 'text',
      required TINYINT(1) NOT NULL DEFAULT 0,
      active TINYINT(1) NOT NULL DEFAULT 1,
      position INT NOT NULL DEFAULT 0,
      PRIMARY KEY (id),
      UNIQUE KEY name (name)
    ) {$charset};";
    $sql2 = "CREATE TABLE {$subs} (
      id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
      created_at DATETIME NOT NULL,
      ip VARCHAR(45) DEFAULT NULL,
      user_agent TEXT DEFAULT NULL,
      data LONGTEXT DEFAULT NULL,
      PRIMARY KEY (id)
    ) {$charset};";
    dbDelta($sql1); dbDelta($sql2);

    // Seed defaults if empty
    $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$fields}");
    if ($count === 0) {
      $defaults = [
        ['name'=>'name','label'=>'Your Name','type'=>'text','required'=>1,'position'=>10],
        ['name'=>'email','label'=>'Your Email','type'=>'email','required'=>1,'position'=>20],
        ['name'=>'message','label'=>'Message','type'=>'textarea','required'=>1,'position'=>30],
      ];
      foreach ($defaults as $d) {
        $wpdb->insert($fields, [
          'name'=>$d['name'], 'label'=>$d['label'], 'type'=>$d['type'],
          'required'=>$d['required'], 'active'=>1, 'position'=>$d['position']
        ]);
      }
    }

    // Recommended business enquiry fields. These remain ordinary native
    // fields that administrators can reorder, require, disable, or delete.
    $recommended = [
      ['name'=>'telephone','label'=>'Telephone','type'=>'text','required'=>0,'position'=>30],
      ['name'=>'organisation','label'=>'Organisation','type'=>'text','required'=>0,'position'=>40],
    ];
    foreach ($recommended as $field) {
      $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$fields} WHERE name=%s", $field['name']));
      if (!$exists) $wpdb->insert($fields, array_merge($field, ['active'=>1]));
    }
    $wpdb->query("UPDATE {$fields} SET position=50 WHERE name='message' AND position < 50");
  }

  public static function get_active_fields(){
    global $wpdb; $tbl = self::table_fields();
    return $wpdb->get_results("SELECT * FROM {$tbl} WHERE active=1 ORDER BY position ASC, id ASC", ARRAY_A);
  }

  public static function shortcode($atts = []){
    $atts = shortcode_atts([
      'to'      => get_option('admin_email'),
      'subject' => sprintf(__('New contact message from %s','yournotify'), get_bloginfo('name')),
      'submit'  => __('Send','yournotify')
    ], $atts, 'yournotify_contact');

    $fields = self::get_active_fields();
    if (!$fields) {
      // ensure defaults exist
      self::activate();
      $fields = self::get_active_fields();
    }

    $nonce = wp_create_nonce('yournotify_contact');
    $ts    = time();

    ob_start();
    echo '<form method="post" action="" class="yournotify-contact-form" onsubmit="return false">';
    echo '<input type="hidden" name="action" value="yournotify_contact_submit" />';
    echo '<input type="hidden" name="_wpnonce" value="'.esc_attr($nonce).'" />';
    echo '<input type="hidden" name="to" value="'.esc_attr($atts['to']).'" />';
    echo '<input type="hidden" name="subject" value="'.esc_attr($atts['subject']).'" />';
    echo '<input type="hidden" name="ts" value="'.esc_attr($ts).'" />';
    // Honeypot (must remain empty)
    echo '<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">'
       .'<label>Leave this field empty<input type="text" name="url" tabindex="-1" autocomplete="off" value=""></label>'
       .'</div>';

    foreach ($fields as $f) {
      $name = esc_attr($f['name']); $label = esc_html($f['label']); $req = (int) $f['required'] ? ' required' : '';
      echo '<p class="yn-field yn-'.esc_attr($f['type']).'">';
      echo '<label>'. $label .'</label>';
      if ($f['type']==='textarea') {
        echo '<textarea name="'.$name.'"'.$req.'></textarea>';
      } else {
        $type = in_array($f['type'], ['email','text'], true) ? $f['type'] : 'text';
        echo '<input type="'.$type.'" name="'.$name.'"'.$req.' />';
      }
      echo '</p>';
    }
    echo '<p class="yn-actions"><button type="submit">'.esc_html($atts['submit']).'</button></p>';
    echo '<div class="js-yournotify-frontend-notice"></div>';
    echo '</form>';
    return ob_get_clean();
  }

  public static function handle_submit(){
    // Normalize nonce param (security)
    if (empty($_REQUEST['security']) && !empty($_REQUEST['_wpnonce'])) {
      $_REQUEST['security'] = $_REQUEST['_wpnonce'];
    }
    check_ajax_referer('yournotify_contact','security');

    // Honeypot
    if (!empty($_POST['url'])) {
      wp_send_json_error(['message'=>__('Spam detected.','yournotify')], 400);
    }
    // Time threshold (at least 2 seconds)
    $ts = isset($_POST['ts']) ? (int) $_POST['ts'] : 0;
    if ($ts && (time() - $ts) < 2) {
      wp_send_json_error(['message'=>__('Please wait a moment before submitting.','yournotify')], 400);
    }

    // Rate limit by IP (max 3 per 10 minutes)
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    $key = 'yn_cf_rate_'.md5($ip);
    $count = (int) get_transient($key);
    if ($count >= 3) {
      wp_send_json_error(['message'=>__('Too many submissions. Please try again later.','yournotify')], 429);
    }

    // Validate required fields based on schema
    $fields = self::get_active_fields();
    $data = [];
    foreach ($fields as $f) {
      $n = $f['name']; $val = isset($_POST[$n]) ? wp_unslash($_POST[$n]) : '';
      if ((int)$f['required'] && $val==='') {
        wp_send_json_error(['message'=>sprintf(__('Field "%s" is required.','yournotify'), $f['label'])], 400);
      }
      if ($f['type']==='email' && $val && !is_email($val)) {
        wp_send_json_error(['message'=>sprintf(__('"%s" must be a valid email.','yournotify'), $f['label'])], 400);
      }
      $data[$n] = sanitize_textarea_field($val);
    }

    $to = isset($_POST['to']) ? sanitize_email($_POST['to']) : get_option('admin_email');
    if (!$to || !is_email($to)) { $to = get_option('admin_email'); }
    $subject = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : sprintf(__('New contact message from %s','yournotify'), get_bloginfo('name'));

    // Build message
    $lines = [];
    foreach ($fields as $f) {
      $n = $f['name']; $label = $f['label']; $val = isset($data[$n]) ? $data[$n] : '';
      $lines[] = $label.': '. $val;
    }
    $body = implode("\n", $lines);

    $headers = [];
    // Set reply-to if email field exists
    if (!empty($data['email']) && is_email($data['email'])) {
      $headers[] = 'Reply-To: '.$data['email'];
    }

    $sent = wp_mail($to, $subject, $body, $headers);
    if (!$sent) {
      wp_send_json_error(['message'=>__('Failed to send message. Please try again later.','yournotify')], 500);
    }

    // Log submission
    global $wpdb; $tbl = self::table_submissions();
    $wpdb->insert($tbl, [
      'created_at' => current_time('mysql'),
      'ip'         => $ip,
      'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 500) : '',
      'data'       => wp_json_encode($data),
    ]);

    // Increment rate limit counter
    set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);

    wp_send_json_success(['message'=>__('Message sent successfully. Thank you!','yournotify')]);
  }

  // Admin handlers
  public static function admin_add_field(){
    if (!current_user_can('manage_options')) wp_die(__('Unauthorized','yournotify'));
    check_admin_referer('yournotify_contact_fields');
    $name  = sanitize_key($_POST['name'] ?? '');
    $label = sanitize_text_field($_POST['label'] ?? '');
    $type  = sanitize_text_field($_POST['type'] ?? 'text');
    $required = !empty($_POST['required']) ? 1 : 0;
    $position = isset($_POST['position']) ? (int) $_POST['position'] : 0;
    if (!$name || !$label) wp_redirect(add_query_arg(['page'=>'yournotify','tab'=>'contact','err'=>'1'], admin_url('admin.php')));
    global $wpdb; $tbl = self::table_fields();
    $wpdb->insert($tbl, ['name'=>$name,'label'=>$label,'type'=>$type,'required'=>$required,'active'=>1,'position'=>$position]);
    wp_redirect(add_query_arg(['page'=>'yournotify','tab'=>'contact','ok'=>'1'], admin_url('admin.php')));
    exit;
  }

  public static function admin_update_fields(){
    if (!current_user_can('manage_options')) wp_die(__('Unauthorized','yournotify'));
    check_admin_referer('yournotify_contact_fields');
    global $wpdb; $tbl = self::table_fields();
    if (!empty($_POST['fields']) && is_array($_POST['fields'])) {
      foreach ($_POST['fields'] as $id => $row) {
        $id = (int) $id;
        $position = isset($row['position']) ? (int) $row['position'] : 0;
        $required = !empty($row['required']) ? 1 : 0;
        $active   = !empty($row['active']) ? 1 : 0;
        $wpdb->update($tbl, ['position'=>$position,'required'=>$required,'active'=>$active], ['id'=>$id]);
      }
    }
    wp_redirect(add_query_arg(['page'=>'yournotify','tab'=>'contact','ok'=>'1'], admin_url('admin.php')));
    exit;
  }

  public static function admin_delete_field(){
    if (!current_user_can('manage_options')) wp_die(__('Unauthorized','yournotify'));
    check_admin_referer('yournotify_contact_fields');
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id) { global $wpdb; $tbl = self::table_fields(); $wpdb->delete($tbl, ['id'=>$id]); }
    wp_redirect(add_query_arg(['page'=>'yournotify','tab'=>'contact','ok'=>'1'], admin_url('admin.php')));
    exit;
  }
}

Yournotify_Contact_Form::init();

?>
