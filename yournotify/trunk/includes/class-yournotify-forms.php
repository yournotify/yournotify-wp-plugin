<?php
/** Saved forms and their field definitions. API credentials stay in the existing server-side settings. */
if (!defined('ABSPATH')) exit;

class Yournotify_Forms {
    public static function init() {
        add_action('init', [__CLASS__, 'upgrade'], 4);
        add_action('admin_post_yournotify_form_save', [__CLASS__, 'handle_save']);
    }
    public static function table() { global $wpdb; return $wpdb->prefix . 'yournotify_subscriber_forms'; }
    public static function upgrade() {
        if (get_option('yournotify_forms_schema_version') === '3') return;
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table(); $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(160) NOT NULL,
            list_id varchar(32) NOT NULL,
            notification_email varchar(254) NOT NULL DEFAULT '',
            notification_subject varchar(200) NOT NULL DEFAULT '',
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
        Yournotify_Form_Submissions::upgrade();
        update_option('yournotify_forms_schema_version', '3', false);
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
    public static function field_types() { return ['text' => 'Text', 'email' => 'Email', 'tel' => 'Telephone', 'textarea' => 'Long text', 'select' => 'Dropdown', 'checkbox' => 'Checkbox', 'url' => 'Website URL', 'number' => 'Number', 'date' => 'Date']; }
    public static function validate_fields($input) {
        if (!is_array($input) || count($input) > 40) return new WP_Error('fields', 'Add up to 40 fields.');
        $fields = []; $active = 0;
        foreach ($input as $key => $field) {
            if (!is_array($field)) return new WP_Error('fields', 'Invalid field settings.');
            foreach ($field as $property => $value) if (!is_scalar($value) && !($property === 'options' && is_array($value))) return new WP_Error('fields', 'Invalid field setting.');
            $name = (string) ($field['name'] ?? $key);
            if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/', $name) || isset($fields[$name]) || in_array($name, ['form_id', 'action', '_wpnonce', 'yn_website'], true)) return new WP_Error('fields', 'Use a unique field key starting with a letter, containing lowercase letters, numbers and underscores. Avoid reserved routing keys.');
            $label = sanitize_text_field($field['label'] ?? '');
            $placeholder = sanitize_text_field($field['placeholder'] ?? '');
            $type = $field['type'] ?? 'text';
            if (!isset(self::field_types()[$type])) return new WP_Error('fields', 'Choose a supported field type.');
            if ($label === '' || mb_strlen($label) > 120 || mb_strlen($placeholder) > 160) return new WP_Error('fields', 'Enter a label up to 120 characters and a placeholder up to 160 characters.');
            $options = $field['options'] ?? [];
            if (is_string($options)) $options = preg_split('/\r\n|\r|\n/', $options);
            foreach ($options as $option) if (!is_scalar($option)) return new WP_Error('fields', 'Invalid dropdown option.');
            $options = array_values(array_unique(array_filter(array_map('sanitize_text_field', $options), 'strlen')));
            if (count($options) > 50) return new WP_Error('fields', 'Use up to 50 dropdown options.');
            foreach ($options as $option) if (mb_strlen($option) > 160) return new WP_Error('fields', 'Keep dropdown options under 160 characters.');
            if ($type === 'select' && !$options) return new WP_Error('fields', 'Add at least one dropdown option.');
            $default = sanitize_text_field($field['default'] ?? '');
            if ($type === 'select' && $default !== '' && !in_array($default, $options, true)) return new WP_Error('fields', 'A dropdown default must match one of its options.');
            if (mb_strlen($default) > 160) return new WP_Error('fields', 'Keep default values under 160 characters.');
            $fields[$name] = ['label' => $label, 'placeholder' => $placeholder, 'type' => $type, 'options' => $options, 'default' => $default, 'required' => empty($field['required']) ? 0 : 1, 'active' => empty($field['active']) ? 0 : 1, 'position' => min(999, max(0, (int) ($field['position'] ?? count($fields))))];
            if (!$fields[$name]['active']) $fields[$name]['required'] = 0;
            else $active++;
        }
        if (!$active) return new WP_Error('fields', 'Enable at least one field.');
        return $fields;
    }
    public static function validate($input) {
        foreach (['name','list_id','button_text','success_message','active','id','notification_email','notification_subject'] as $field) if (isset($input[$field]) && !is_scalar($input[$field])) return new WP_Error('invalid', 'Please enter a single value in each field.');
        $data = [
            'name' => sanitize_text_field($input['name'] ?? ''),
            'list_id' => trim((string) ($input['list_id'] ?? '')),
            'notification_email' => trim((string) ($input['notification_email'] ?? '')),
            'notification_subject' => sanitize_text_field($input['notification_subject'] ?? 'New form submission'),
            'button_text' => sanitize_text_field($input['button_text'] ?? 'Submit'),
            'success_message' => sanitize_textarea_field($input['success_message'] ?? 'Subscribed successfully. Thank you!'),
            'active' => empty($input['active']) ? 0 : 1,
        ];
        if ($data['name'] === '' || mb_strlen($data['name']) > 160) return new WP_Error('name', 'Enter a form name of up to 160 characters.');
        if ($data['list_id'] !== '' && !preg_match('/^[1-9][0-9]{0,9}$/', $data['list_id'])) return new WP_Error('list', 'Enter the numeric ID of an existing Yournotify list.');
        if ($data['button_text'] === '' || mb_strlen($data['button_text']) > 120) return new WP_Error('button', 'Enter button text of up to 120 characters.');
        if ($data['success_message'] === '' || mb_strlen($data['success_message']) > 1000) return new WP_Error('message', 'Enter a success message of up to 1,000 characters.');
        $fields = self::validate_fields($input['fields'] ?? self::default_fields());
        if (is_wp_error($fields)) return $fields;
        if ($data['notification_email'] !== '' && !is_email($data['notification_email'])) return new WP_Error('notification', 'Enter a valid notification email address or leave it blank.');
        if (mb_strlen($data['notification_subject']) > 200) return new WP_Error('notification', 'Use a subject of up to 200 characters.');
        if ($data['list_id'] !== '') {
            $address = false;
            foreach ($fields as $name => $field) if ($field['active'] && $field['required'] && in_array($field['type'], ['email', 'tel'], true)) $address = true;
            if (!$address) return new WP_Error('fields', 'To sync to a Yournotify list, enable and require an Email or Telephone field.');
        }
        $data['fields'] = wp_json_encode($fields);
        return $data;
    }
    public static function save($input, $id = 0) {
        global $wpdb;
        if ($id) {
            $existing = self::get($id);
            if ($existing) {
                if (!isset($input['fields'])) $input['fields'] = self::fields($existing);
                foreach (['notification_email', 'notification_subject'] as $key) if (!isset($input[$key])) $input[$key] = $existing[$key];
            }
        }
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
    public static function admin_page() {
        if (!current_user_can('manage_options')) wp_die('You are not allowed to manage forms.');
        require __DIR__ . '/views/forms-admin.php';
    }
}
Yournotify_Forms::init();
