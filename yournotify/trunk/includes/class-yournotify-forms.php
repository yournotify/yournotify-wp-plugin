<?php
/** Saved subscriber forms. API credentials stay in the existing server-side settings. */
if (!defined('ABSPATH')) exit;

class Yournotify_Forms {
    public static function init() {
        add_action('init', [__CLASS__, 'upgrade'], 4);
        add_action('admin_post_yournotify_form_save', [__CLASS__, 'handle_save']);
    }
    public static function table() { global $wpdb; return $wpdb->prefix . 'yournotify_subscriber_forms'; }
    public static function upgrade() {
        if (get_option('yournotify_forms_schema_version') === '2') return;
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table(); $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(160) NOT NULL,
            list_id varchar(32) NOT NULL,
            button_text varchar(120) NOT NULL DEFAULT 'Subscribe',
            success_message text NOT NULL,
            fields longtext NOT NULL,
            active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset;");
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) return;
        // Existing saved forms receive their own persisted field definitions once.
        $wpdb->query($wpdb->prepare("UPDATE $table SET fields=%s WHERE fields=''", wp_json_encode(self::default_fields())));
        update_option('yournotify_forms_schema_version', '2', false);
    }
    public static function all() { global $wpdb; return $wpdb->get_results('SELECT * FROM ' . self::table() . ' ORDER BY id ASC', ARRAY_A); }
    public static function get($id) {
        global $wpdb;
        if (!is_scalar($id) || !preg_match('/^[1-9][0-9]*$/', (string) $id)) return null;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id=%d', $id), ARRAY_A);
    }
    public static function default_fields() {
        return [
            'name' => ['label' => 'Full name', 'placeholder' => 'Full name', 'type' => 'text', 'required' => 1, 'active' => 1, 'position' => 1],
            'email' => ['label' => 'Email', 'placeholder' => 'Email', 'type' => 'email', 'required' => 1, 'active' => 1, 'position' => 2],
            'telephone' => ['label' => 'Telephone', 'placeholder' => 'Telephone', 'type' => 'tel', 'required' => 0, 'active' => 1, 'position' => 3],
        ];
    }
    public static function fields($form) {
        $fields = json_decode($form['fields'] ?? '', true);
        if (!is_array($fields)) return [];
        uasort($fields, function ($a, $b) { return $a['position'] <=> $b['position']; });
        return $fields;
    }
    public static function validate_fields($input) {
        if (!is_array($input)) return new WP_Error('fields', 'Invalid form fields.');
        $fields = [];
        foreach (self::default_fields() as $name => $default) {
            $field = $input[$name] ?? null;
            if (!is_array($field)) return new WP_Error('fields', 'Configure all form fields.');
            foreach ($field as $value) if (!is_scalar($value)) return new WP_Error('fields', 'Invalid field setting.');
            $label = sanitize_text_field($field['label'] ?? '');
            $placeholder = sanitize_text_field($field['placeholder'] ?? '');
            if ($label === '' || mb_strlen($label) > 120 || mb_strlen($placeholder) > 160) return new WP_Error('fields', 'Enter a label up to 120 characters and a placeholder up to 160 characters.');
            $fields[$name] = ['label' => $label, 'placeholder' => $placeholder, 'type' => $default['type'], 'required' => empty($field['required']) ? 0 : 1, 'active' => empty($field['active']) ? 0 : 1, 'position' => min(99, max(0, (int) ($field['position'] ?? $default['position'])))];
            if (!$fields[$name]['active']) $fields[$name]['required'] = 0;
        }
        if (!(($fields['email']['active'] && $fields['email']['required']) || ($fields['telephone']['active'] && $fields['telephone']['required']))) return new WP_Error('fields', 'Enable and require Email or Telephone so every submission includes a contact address.');
        return $fields;
    }
    public static function validate($input) {
        foreach (['name','list_id','button_text','success_message','active','id'] as $field) if (isset($input[$field]) && !is_scalar($input[$field])) return new WP_Error('invalid', 'Please enter a single value in each field.');
        $data = [
            'name' => sanitize_text_field($input['name'] ?? ''),
            'list_id' => trim((string) ($input['list_id'] ?? '')),
            'button_text' => sanitize_text_field($input['button_text'] ?? 'Subscribe'),
            'success_message' => sanitize_textarea_field($input['success_message'] ?? 'Subscribed successfully. Thank you!'),
            'active' => empty($input['active']) ? 0 : 1,
        ];
        if ($data['name'] === '' || mb_strlen($data['name']) > 160) return new WP_Error('name', 'Enter a form name of up to 160 characters.');
        if (!preg_match('/^[1-9][0-9]{0,9}$/', $data['list_id'])) return new WP_Error('list', 'Enter the numeric ID of an existing Yournotify list.');
        if ($data['button_text'] === '' || mb_strlen($data['button_text']) > 120) return new WP_Error('button', 'Enter button text of up to 120 characters.');
        if ($data['success_message'] === '' || mb_strlen($data['success_message']) > 1000) return new WP_Error('message', 'Enter a success message of up to 1,000 characters.');
        $fields = self::validate_fields($input['fields'] ?? self::default_fields());
        if (is_wp_error($fields)) return $fields;
        $data['fields'] = wp_json_encode($fields);
        return $data;
    }
    public static function save($input, $id = 0) {
        global $wpdb;
        if ($id && !isset($input['fields'])) { $existing = self::get($id); if ($existing) $input['fields'] = self::fields($existing); }
        $data = self::validate($input);
        if (is_wp_error($data)) return $data;
        if ($id && !self::get($id)) return new WP_Error('missing', 'This form no longer exists.');
        $data['updated_at'] = current_time('mysql');
        if ($id) $result = $wpdb->update(self::table(), $data, ['id' => $id]);
        else { $data['created_at'] = $data['updated_at']; $result = $wpdb->insert(self::table(), $data); $id = $wpdb->insert_id; }
        return $result === false ? new WP_Error('database', 'The form could not be saved. Please try again.') : (int) $id;
    }
    public static function handle_save() {
        if (!current_user_can('manage_options')) wp_die('You are not allowed to manage forms.', '', ['response' => 403]);
        check_admin_referer('yournotify_form_save');
        $input = wp_unslash($_POST);
        $raw_id = $input['id'] ?? '0';
        if (!is_scalar($raw_id) || !preg_match('/^[0-9]+$/', (string) $raw_id)) wp_die('Invalid form ID.', '', ['response' => 400]);
        $id = (int) $raw_id;
        $result = self::save($input, $id);
        if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()), 'Unable to save form', ['back_link' => true, 'response' => 400]);
        wp_safe_redirect(add_query_arg(['page' => 'yournotify', 'tab' => 'forms', 'form_id' => $result, 'form_saved' => 1], admin_url('admin.php')));
        exit;
    }
    public static function admin_nav($view = 'all') {
        $base = admin_url('admin.php?page=yournotify&tab=forms');
        echo '<nav class="yn-forms-nav" aria-label="Forms navigation" style="margin:20px 0"><ul class="subsubsub" style="float:none">';
        $items = ['all' => 'All Forms', 'new' => 'Add New Form', 'contact' => 'Contact Form', 'connection' => 'API Connection'];
        $i = 0;
        foreach ($items as $key => $label) {
            if ($i++) echo ' <span aria-hidden="true"> | </span> ';
            echo '<li><a ' . ($view === $key ? 'class="current" aria-current="page" ' : '') . 'href="' . esc_url(add_query_arg('view', $key, $base)) . '">' . esc_html($label) . '</a></li>';
        }
        echo '</ul></nav>';
    }
    public static function admin_page() {
        $view = isset($_GET['view']) && is_scalar($_GET['view']) ? sanitize_key($_GET['view']) : 'all';
        $raw_id = $_GET['form_id'] ?? '';
        $editing = is_scalar($raw_id) && $raw_id !== '';
        $form = $editing ? self::get($raw_id) : null;
        self::admin_nav($editing ? 'edit' : $view);
        $base = admin_url('admin.php?page=yournotify&tab=forms');
        if ($editing && !$form) { echo '<div class="notice notice-error"><p>Form not found. Return to All Forms.</p></div>'; return; }
        if ($view === 'connection') { self::connection_page(); return; }
        if (!$editing && $view !== 'new') {
            ?>
            <h2>Forms <a class="page-title-action" href="<?php echo esc_url(add_query_arg('view', 'new', $base)); ?>">Add New Form</a></h2>
            <p>Create a form for each audience. Open a form to manage its fields, list ID and shortcode.</p>
            <table class="widefat striped"><thead><tr><th scope="col">ID</th><th scope="col">Form name</th><th scope="col">List ID</th><th scope="col">Status</th><th scope="col">Shortcode</th><th scope="col">Actions</th></tr></thead><tbody>
            <?php foreach (self::all() as $item) : $url = add_query_arg('form_id', $item['id'], $base); ?><tr>
                <td><?php echo (int) $item['id']; ?></td><td><strong><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($item['name']); ?></a></strong></td><td><?php echo esc_html($item['list_id']); ?></td><td><?php echo $item['active'] ? 'Active' : 'Paused'; ?></td>
                <td><code><?php echo esc_html('[yournotify_form id="' . $item['id'] . '"]'); ?></code></td><td><a href="<?php echo esc_url($url); ?>">Edit</a></td>
            </tr><?php endforeach; ?>
            <?php if (!self::all()) echo '<tr><td colspan="6">No forms yet. Select Add New Form to create your first form.</td></tr>'; ?>
            <tr><td>—</td><td><strong><a href="<?php echo esc_url(add_query_arg('view', 'contact', $base)); ?>">Contact form</a></strong></td><td>—</td><td>Email enquiries</td><td><code>[yournotify_contact]</code></td><td><a href="<?php echo esc_url(add_query_arg('view', 'contact', $base)); ?>">Edit fields</a></td></tr>
            </tbody></table>
            <?php return;
        }
        $form = $form ?: ['id' => 0, 'name' => '', 'list_id' => '', 'button_text' => 'Subscribe', 'success_message' => 'Subscribed successfully. Thank you!', 'active' => 1, 'fields' => wp_json_encode(self::default_fields())];
        if (!empty($_GET['form_saved'])) echo '<div class="notice notice-success is-dismissible"><p>Form saved.</p></div>';
        ?>
        <h2><?php echo $form['id'] ? esc_html($form['name']) . ' <small>— Form #' . (int) $form['id'] . '</small>' : 'Add New Form'; ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="yn-form-editor">
            <?php wp_nonce_field('yournotify_form_save'); ?>
            <input type="hidden" name="action" value="yournotify_form_save"><input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
            <div class="yn-editor-tabs" role="tablist" aria-label="Form editor" style="display:flex;gap:8px;margin:20px 0">
                <?php foreach (['settings' => 'Settings', 'fields' => 'Fields', 'shortcode' => 'Shortcode'] as $key => $label): ?>
                <button class="button<?php echo $key === 'settings' ? ' button-primary' : ''; ?>" type="button" role="tab" id="yn-tab-<?php echo esc_attr($key); ?>" aria-controls="yn-panel-<?php echo esc_attr($key); ?>" aria-selected="<?php echo $key === 'settings' ? 'true' : 'false'; ?>"><?php echo esc_html($label); ?></button>
                <?php endforeach; ?>
            </div>
            <section role="tabpanel" id="yn-panel-settings" aria-labelledby="yn-tab-settings">
            <table class="form-table">
                <tr><th><label for="yn-form-name">Form name <span aria-hidden="true">*</span></label></th><td><input id="yn-form-name" name="name" class="regular-text" maxlength="160" required value="<?php echo esc_attr($form['name']); ?>"></td></tr>
                <tr><th><label for="yn-form-list">Yournotify List ID <span aria-hidden="true">*</span></label></th><td><input id="yn-form-list" name="list_id" class="regular-text" inputmode="numeric" pattern="[1-9][0-9]{0,9}" required value="<?php echo esc_attr($form['list_id']); ?>"><p class="description">The existing Yournotify list that receives submissions from this form.</p></td></tr>
                <tr><th><label for="yn-form-button">Button text <span aria-hidden="true">*</span></label></th><td><input id="yn-form-button" name="button_text" class="regular-text" maxlength="120" required value="<?php echo esc_attr($form['button_text']); ?>"></td></tr>
                <tr><th><label for="yn-form-success">Success message <span aria-hidden="true">*</span></label></th><td><textarea id="yn-form-success" name="success_message" class="large-text" rows="3" maxlength="1000" required><?php echo esc_textarea($form['success_message']); ?></textarea></td></tr>
                <tr><th>Status</th><td><label><input type="checkbox" name="active" value="1" <?php checked($form['active'], 1); ?>> Active — accept submissions</label><p class="description">Pausing preserves the form ID and shortcode.</p></td></tr>
            </table></section>
            <section role="tabpanel" id="yn-panel-fields" aria-labelledby="yn-tab-fields">
            <p>Configure the contact fields collected by this form. Require Email or Telephone so every submission has a contact address.</p>
            <table class="widefat striped"><thead><tr><th scope="col">Field</th><th scope="col">Label</th><th scope="col">Placeholder</th><th scope="col">Order</th><th scope="col">Required</th><th scope="col">Enabled</th></tr></thead><tbody>
            <?php foreach (self::fields($form) as $name => $field): ?>
                <tr><td><code><?php echo esc_html($name); ?></code><br><?php echo esc_html($field['type']); ?></td>
                <?php foreach (['label' => 120, 'placeholder' => 160] as $property => $max): ?><td><input aria-label="<?php echo esc_attr($name . ' ' . $property); ?>" name="fields[<?php echo esc_attr($name); ?>][<?php echo esc_attr($property); ?>]" value="<?php echo esc_attr($field[$property]); ?>" maxlength="<?php echo (int) $max; ?>" <?php echo $property === 'label' ? 'required' : ''; ?>></td><?php endforeach; ?>
                <td><input class="small-text" type="number" min="0" max="99" aria-label="<?php echo esc_attr($name . ' order'); ?>" name="fields[<?php echo esc_attr($name); ?>][position]" value="<?php echo (int) $field['position']; ?>"></td>
                <?php foreach (['required', 'active'] as $property): ?><td><input type="checkbox" aria-label="<?php echo esc_attr($name . ' ' . $property); ?>" name="fields[<?php echo esc_attr($name); ?>][<?php echo esc_attr($property); ?>]" value="1" <?php checked($field[$property], 1); ?>></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody></table></section>
            <section role="tabpanel" id="yn-panel-shortcode" aria-labelledby="yn-tab-shortcode">
                <?php if ($form['id']): ?><p>Add this shortcode to a page, post, widget or Shortcode block:</p><p><code><?php echo esc_html('[yournotify_form id="' . $form['id'] . '"]'); ?></code></p><p>Saved changes apply wherever you use this form ID.</p><?php else: ?><p>Create the form to generate its shortcode.</p><?php endif; ?>
            </section>
            <?php submit_button($form['id'] ? 'Save Form' : 'Create Form', 'primary', 'yn-form-save'); ?>
        </form>
        <?php
    }
    public static function connection_page() {
        ?>
        <h2>API Connection</h2><p>Connect your Yournotify account. Each form uses its own saved list ID.</p>
        <form method="post" action="options.php">
            <?php settings_fields('yournotify_subscribers'); ?>
            <table class="form-table"><tr><th><label for="yn_api_key">API Key</label></th><td><input id="yn_api_key" type="password" name="yournotify_api_key" class="regular-text" value="" autocomplete="new-password"><p class="description"><?php echo get_option('yournotify_api_key') ? 'An API key is saved. Leave blank to keep it, or enter a replacement.' : 'Enter your Yournotify API key to connect your forms.'; ?></p></td></tr></table>
            <?php submit_button('Save Connection', 'primary', 'yn-connection-save'); ?>
        </form>
        <?php
    }
}
Yournotify_Forms::init();
