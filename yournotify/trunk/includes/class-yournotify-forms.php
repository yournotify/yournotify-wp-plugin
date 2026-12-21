<?php
/** Saved forms and their field definitions. API credentials stay in the existing server-side settings. */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/class-yournotify-phone.php';

class Yournotify_Forms {
    public static function init() {
        add_action('init', [__CLASS__, 'upgrade'], 4);
        add_action('admin_post_yournotify_form_save', [__CLASS__, 'handle_save']);
    }
    public static function table() { global $wpdb; return $wpdb->prefix . 'yournotify_subscriber_forms'; }
    public static function upgrade() {
        if ((int)get_option('yournotify_forms_schema_version') >= 6) return;
        global $wpdb;
        // A live site can load the first updated request and WP-CLI concurrently.
        // Serialize schema work on the database connection, not in a cached option.
        $lock = 'yn_forms_schema_' . substr(hash('sha256', DB_NAME . ':' . $wpdb->prefix), 0, 40);
        if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,30)', $lock)) !== 1) return;
        try {
            // Another request may have finished while this one waited. Bypass
            // the option cache populated before we acquired the lock.
            $version = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name=%s", 'yournotify_forms_schema_version'));
            if ((int)$version >= 6) return;
            self::upgrade_locked();
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }
    private static function upgrade_locked() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table(); $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(160) NOT NULL,
            list_id varchar(32) NOT NULL,
            notification_email varchar(254) NOT NULL DEFAULT '',
            notification_subject varchar(200) NOT NULL DEFAULT '',
            verify_email tinyint(1) NOT NULL DEFAULT 0,
            receipt_enabled tinyint(1) NOT NULL DEFAULT 0,
            receipt_subject varchar(200) NOT NULL DEFAULT '',
            receipt_message text NOT NULL,
            confirmation_field varchar(64) NOT NULL DEFAULT 'email',
            appearance longtext NOT NULL,
            retention_days int unsigned NOT NULL DEFAULT 0,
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
        foreach (self::all() as $existing) {
            $fields = self::legacy_mappings(self::fields($existing));
            $wpdb->update($table, ['fields'=>wp_json_encode($fields)], ['id'=>$existing['id']]);
        }
        // Only mark complete after both tables contain the new columns.
        if (!$wpdb->get_var("SHOW COLUMNS FROM $table LIKE 'appearance'") || !$wpdb->get_var('SHOW COLUMNS FROM '.Yournotify_Form_Submissions::table()." LIKE 'request_key'")) return;
        update_option('yournotify_forms_schema_version', '6', false);
    }
    public static function legacy_mappings($fields) {
        $assigned=[];
        foreach ($fields as $key=>$field) {
            if (isset($field['sync_to'])) { if ($field['sync_to']!=='') $assigned[$field['sync_to']]=true; continue; }
            $target='attribute:'.$key;
            if ($key==='name') $target='name';
            elseif (($field['type']??'')==='email' && ($key==='email'||!isset($fields['email'])) && empty($assigned['email'])) $target='email';
            elseif (in_array($field['type']??'', ['tel','international_tel'],true) && ($key==='telephone'||!isset($fields['telephone'])) && empty($assigned['telephone'])) $target='telephone';
            $fields[$key]['sync_to']=$target; $assigned[$target]=true;
        }
        return $fields;
    }
    public static function all() { global $wpdb; return $wpdb->get_results('SELECT * FROM ' . self::table() . ' ORDER BY id ASC', ARRAY_A); }
    public static function get($id) {
        global $wpdb;
        if (!is_scalar($id) || !preg_match('/^[1-9][0-9]*$/', (string) $id)) return null;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id=%d', $id), ARRAY_A);
    }
    public static function default_fields() {
        return [
            'name' => ['label' => 'Full name', 'placeholder' => 'Full name', 'type' => 'text', 'sync_to'=>'name', 'required' => 1, 'active' => 1, 'position' => 1],
            'email' => ['label' => 'Email', 'placeholder' => 'Email', 'type' => 'email', 'sync_to'=>'email', 'required' => 1, 'active' => 1, 'position' => 2],
            'telephone' => ['label' => 'Telephone', 'placeholder' => 'Telephone', 'type' => 'tel', 'sync_to'=>'telephone', 'required' => 0, 'active' => 1, 'position' => 3],
        ];
    }
    public static function fields($form) {
        $fields = json_decode($form['fields'] ?? '', true);
        if (!is_array($fields)) return [];
        uasort($fields, function ($a, $b) { return $a['position'] <=> $b['position']; });
        return $fields;
    }
    public static function field_types() { return ['text' => 'Text', 'email' => 'Email', 'tel' => 'Telephone', 'international_tel' => 'Telephone with country code', 'textarea' => 'Long text', 'select' => 'Dropdown', 'multiselect' => 'Multiple choices', 'checkbox' => 'Checkbox', 'url' => 'Website URL', 'number' => 'Number', 'date' => 'Date']; }
    public static function validate_fields($input) {
        if (!is_array($input) || count($input) > 64) return new WP_Error('fields', 'Add up to 64 fields.');
        $fields = []; $active = 0;
        foreach ($input as $key => $field) {
            if (!is_array($field)) return new WP_Error('fields', 'Invalid field settings.');
            foreach ($field as $property => $value) if (!is_scalar($value) && !($property === 'options' && is_array($value))) return new WP_Error('fields', 'Invalid field setting.');
            $name = (string) ($field['name'] ?? $key);
            if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/', $name) || isset($fields[$name]) || str_starts_with($name, 'yn_phone_country_') || in_array($name, ['form_id', 'action', '_wpnonce', 'yn_website', 'yn_started', 'yn_signature', 'yn_request'], true)) return new WP_Error('fields', 'Use a unique field key starting with a letter, containing lowercase letters, numbers and underscores. Avoid reserved routing keys.');
            $label = sanitize_text_field($field['label'] ?? '');
            $placeholder = sanitize_text_field($field['placeholder'] ?? '');
            $type = $field['type'] ?? 'text';
            if (!isset(self::field_types()[$type])) return new WP_Error('fields', 'Choose a supported field type.');
            if ($label === '' || mb_strlen($label) > 120 || mb_strlen($placeholder) > 160) return new WP_Error('fields', 'Enter a label up to 120 characters and a placeholder up to 160 characters.');
            $options = $field['options'] ?? [];
            if (is_string($options)) $options = preg_split('/\r\n|\r|\n/', $options);
            foreach ($options as $option) if (!is_scalar($option)) return new WP_Error('fields', 'Invalid dropdown option.');
            $options = array_values(array_unique(array_filter(array_map('sanitize_text_field', $options), 'strlen')));
            if (count($options) > 250) return new WP_Error('fields', 'Use up to 250 dropdown options.');
            foreach ($options as $option) if (mb_strlen($option) > 160) return new WP_Error('fields', 'Keep dropdown options under 160 characters.');
            if (in_array($type,['select','multiselect'],true) && !$options) return new WP_Error('fields', 'Add at least one dropdown option.');
            $default = sanitize_text_field($field['default'] ?? '');
            if (in_array($type,['select','multiselect'],true) && $default !== '' && !in_array($default, $options, true)) return new WP_Error('fields', 'A dropdown default must match one of its options.');
            if (mb_strlen($default) > 160) return new WP_Error('fields', 'Keep default values under 160 characters.');
            $country_default = strtoupper((string)($field['country_default'] ?? 'NG'));
            if ($type === 'international_tel' && !isset(yournotify_phone_countries()[$country_default])) return new WP_Error('fields', 'Choose a valid default telephone country.');
            $sync=(string)($field['sync_to']??'');
            if ($sync!=='' && !in_array($sync,['name','firstname','lastname','email','telephone'],true) && !preg_match('/^attribute:[a-z][a-z0-9_]{0,63}$/',$sync)) return new WP_Error('mapping','Choose a valid contact field or attribute key.');
            if ($sync==='email' && $type!=='email') return new WP_Error('mapping','Map Email to an email field.');
            if ($sync==='telephone' && !in_array($type,['tel','international_tel'],true)) return new WP_Error('mapping','Map Telephone to a telephone field.');
            foreach ($fields as $prior) if ($sync!=='' && $prior['sync_to']===$sync) return new WP_Error('mapping','Map each contact field only once.');
            $fields[$name] = ['sync_to'=>$sync, 'country_default'=>$country_default, 'label' => $label, 'placeholder' => $placeholder, 'type' => $type, 'options' => $options, 'default' => $default, 'required' => empty($field['required']) ? 0 : 1, 'active' => empty($field['active']) ? 0 : 1, 'position' => min(999, max(0, (int) ($field['position'] ?? count($fields))))];
            if (!$fields[$name]['active']) $fields[$name]['required'] = 0;
            else $active++;
        }
        if (!$active) return new WP_Error('fields', 'Enable at least one field.');
        return $fields;
    }
    public static function validate($input) {
        foreach (['name','list_id','button_text','success_message','active','id','notification_email','notification_subject','verify_email','receipt_enabled','receipt_subject','receipt_message','confirmation_field','retention_days'] as $field) if (isset($input[$field]) && !is_scalar($input[$field])) return new WP_Error('invalid', 'Please enter a single value in each field.');
        $data = [
            'name' => sanitize_text_field($input['name'] ?? ''),
            'list_id' => trim((string) ($input['list_id'] ?? '')),
            'notification_email' => trim((string) ($input['notification_email'] ?? '')),
            'notification_subject' => sanitize_text_field($input['notification_subject'] ?? 'New form submission'),
            'button_text' => sanitize_text_field($input['button_text'] ?? 'Submit'),
            'success_message' => sanitize_textarea_field($input['success_message'] ?? 'Subscribed successfully. Thank you!'),
            'active' => empty($input['active']) ? 0 : 1,
            'verify_email' => empty($input['verify_email']) ? 0 : 1,
            'receipt_enabled' => empty($input['receipt_enabled']) ? 0 : 1,
            'receipt_subject' => sanitize_text_field($input['receipt_subject'] ?? ''),
            'receipt_message' => sanitize_textarea_field($input['receipt_message'] ?? ''),
            'confirmation_field'=>sanitize_key($input['confirmation_field']??'email'),
            'retention_days'=>max(0,min(3650,(int)($input['retention_days']??0))),
            'appearance'=>wp_json_encode(Yournotify_Form_Tools::appearance($input['appearance']??[])),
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
            foreach ($fields as $name => $field) if ($field['active'] && $field['required'] && in_array($field['sync_to'], ['email', 'telephone'], true)) $address = true;
            if (!$address) return new WP_Error('fields', 'To sync to a Yournotify list, enable and require an Email or Telephone field.');
        }
        if(mb_strlen($data['receipt_subject'])>200 || mb_strlen($data['receipt_message'])>2000)return new WP_Error('receipt','Keep the receipt subject within 200 characters and its message within 2,000.');
        if(($data['receipt_enabled'] || $data['verify_email']) && (empty($fields[$data['confirmation_field']]['active']) || ($fields[$data['confirmation_field']]['type']??'')!=='email' || !$fields[$data['confirmation_field']]['required']))return new WP_Error('receipt','Select a required email field for confirmations and receipts.');
        $data['fields'] = wp_json_encode($fields);
        return $data;
    }
    public static function save($input, $id = 0) {
        global $wpdb;
        if ($id) {
            $existing = self::get($id);
            if ($existing) {
                if (!isset($input['fields'])) $input['fields'] = self::fields($existing);
                if (!isset($input['appearance'])) $input['appearance']=json_decode($existing['appearance']??'[]',true)?:[];
                foreach (['notification_email', 'notification_subject', 'verify_email', 'receipt_enabled', 'receipt_subject', 'receipt_message', 'confirmation_field', 'retention_days'] as $key) if (!isset($input[$key])) $input[$key] = $existing[$key];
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
