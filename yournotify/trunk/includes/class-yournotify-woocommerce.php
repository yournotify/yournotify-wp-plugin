<?php
if (!defined('ABSPATH')) exit;

class Yournotify_WooCommerce {
    const VERSION = '1.0.0';
    const CRON_HOOK = 'yournotify_wc_abandoned_cart_cron';

    public function __construct() {
        add_filter('cron_schedules', [$this, 'cron_schedules']);
        add_action('admin_init', [$this, 'maybe_install']);
        add_action('admin_post_yournotify_wc_manual_sync', [$this, 'manual_sync']);
        add_action('admin_post_yournotify_wc_test_event', [$this, 'test_event']);
        add_action('admin_post_yournotify_wc_clear_logs', [$this, 'clear_logs']);
        add_action(self::CRON_HOOK, [$this, 'process_abandoned_carts']);

        if (!$this->woocommerce_available()) return;
        add_action('woocommerce_new_order', [$this, 'new_order'], 20, 1);
        add_action('woocommerce_checkout_order_processed', [$this, 'checkout_order_processed'], 20, 3);
        add_action('woocommerce_order_status_changed', [$this, 'order_status_changed'], 20, 4);
        add_action('woocommerce_created_customer', [$this, 'customer_saved'], 20, 1);
        add_action('woocommerce_update_customer', [$this, 'customer_saved'], 20, 1);
        add_action('woocommerce_add_to_cart', [$this, 'capture_cart']);
        add_action('woocommerce_cart_updated', [$this, 'capture_cart']);
        add_action('wp_loaded', [$this, 'capture_cart'], 30);
        add_action('woocommerce_thankyou', [$this, 'mark_cart_recovered'], 20, 1);
    }

    public static function activate() {
        self::create_tables();
        update_option('yournotify_wc_schema_version', self::VERSION, false);
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + 300, 'yournotify_every_fifteen_minutes', self::CRON_HOOK);
        }
    }

    public function maybe_install() {
        if (get_option('yournotify_wc_schema_version') !== self::VERSION) self::activate();
        if (!wp_next_scheduled(self::CRON_HOOK)) wp_schedule_event(time() + 300, 'yournotify_every_fifteen_minutes', self::CRON_HOOK);
    }

    public function cron_schedules($schedules) {
        if (!isset($schedules['yournotify_every_fifteen_minutes'])) {
            $schedules['yournotify_every_fifteen_minutes'] = [
                'interval' => 15 * MINUTE_IN_SECONDS,
                'display' => __('Every fifteen minutes', 'yournotify'),
            ];
        }
        return $schedules;
    }

    public static function logs_table() { global $wpdb; return $wpdb->prefix . 'yournotify_wc_logs'; }
    public static function carts_table() { global $wpdb; return $wpdb->prefix . 'yournotify_wc_carts'; }

    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $logs = self::logs_table();
        $carts = self::carts_table();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta("CREATE TABLE IF NOT EXISTS $logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            event_key VARCHAR(128) NOT NULL DEFAULT '',
            object_type VARCHAR(64) NOT NULL DEFAULT '',
            object_id VARCHAR(128) NULL,
            channel VARCHAR(32) NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'queued',
            response_code INT NULL,
            error TEXT NULL,
            request LONGTEXT NULL,
            response LONGTEXT NULL,
            PRIMARY KEY (id),
            KEY status_idx (status),
            KEY event_idx (event_key),
            KEY created_idx (created_at)
        ) $charset;");
        dbDelta("CREATE TABLE IF NOT EXISTS $carts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            cart_key VARCHAR(191) NOT NULL,
            email VARCHAR(191) NULL,
            telephone VARCHAR(64) NULL,
            name VARCHAR(191) NULL,
            cart_hash VARCHAR(191) NULL,
            cart_total DECIMAL(18,4) NOT NULL DEFAULT 0,
            currency VARCHAR(16) NULL,
            checkout_url TEXT NULL,
            items LONGTEXT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            notified_at DATETIME NULL,
            recovered_order_id BIGINT UNSIGNED NULL,
            PRIMARY KEY (id),
            UNIQUE KEY cart_key_uq (cart_key),
            KEY status_seen_idx (status, last_seen_at),
            KEY email_idx (email)
        ) $charset;");
    }

    public static function register_settings() {
        foreach (['yournotify_wc_customer_list_id','yournotify_wc_buyer_list_id','yournotify_wc_abandoned_list_id','yournotify_wc_vip_list_id','yournotify_wc_email_from','yournotify_wc_sms_sender','yournotify_wc_whatsapp_sender','yournotify_wc_whatsapp_template','yournotify_wc_email_subject'] as $option) {
            register_setting('yournotify_woocommerce', $option, ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'show_in_rest' => false]);
        }
        foreach (['yournotify_wc_email_body','yournotify_wc_sms_body','yournotify_wc_whatsapp_body'] as $option) {
            register_setting('yournotify_woocommerce', $option, ['type' => 'string', 'sanitize_callback' => 'wp_kses_post', 'show_in_rest' => false]);
        }
        foreach (['yournotify_wc_enable','yournotify_wc_sync_customers','yournotify_wc_sync_orders','yournotify_wc_emit_events','yournotify_wc_enable_abandoned_cart'] as $option) {
            register_setting('yournotify_woocommerce', $option, ['type' => 'boolean', 'sanitize_callback' => function($v){ return $v ? 1 : 0; }, 'show_in_rest' => false]);
        }
        register_setting('yournotify_woocommerce', 'yournotify_wc_abandoned_delay_minutes', ['type' => 'integer', 'sanitize_callback' => function($v){ return max(15, min(10080, absint($v))); }, 'show_in_rest' => false]);
        register_setting('yournotify_woocommerce', 'yournotify_wc_vip_threshold', ['type' => 'integer', 'sanitize_callback' => function($v){ return max(0, absint($v)); }, 'show_in_rest' => false]);
        foreach (['yournotify_wc_events','yournotify_wc_notification_events','yournotify_wc_notification_channels'] as $option) {
            register_setting('yournotify_woocommerce', $option, ['type' => 'array', 'sanitize_callback' => [__CLASS__, 'sanitize_array'], 'show_in_rest' => false]);
        }
    }

    public static function sanitize_array($value) {
        if (!is_array($value)) return [];
        return array_values(array_unique(array_filter(array_map('sanitize_key', $value))));
    }

    public static function event_labels() {
        return [
            'order_created' => __('Order created', 'yournotify'),
            'order_pending' => __('Order pending payment', 'yournotify'),
            'order_processing' => __('Order processing', 'yournotify'),
            'order_completed' => __('Order completed', 'yournotify'),
            'order_failed' => __('Order failed', 'yournotify'),
            'order_cancelled' => __('Order cancelled', 'yournotify'),
            'order_refunded' => __('Order refunded', 'yournotify'),
            'cart_abandoned' => __('Cart abandoned', 'yournotify'),
        ];
    }

    public static function default_events() { return ['order_created','order_pending','order_processing','order_completed','order_failed','order_cancelled','order_refunded','cart_abandoned']; }
    public static function default_notification_events() { return ['order_created','order_completed','order_failed','cart_abandoned']; }
    public static function default_notification_channels() { return ['email']; }

    public function woocommerce_available() { return class_exists('WooCommerce') || function_exists('wc_get_order'); }
    public function enabled() { return (bool) get_option('yournotify_wc_enable', 0) && (bool) get_option('yournotify_api_key', ''); }
    public function event_enabled($key) { return in_array($key, $this->option_array('yournotify_wc_events', self::default_events()), true); }

    public function new_order($order_id) { $this->handle_order_event('order_created', $order_id); }
    public function checkout_order_processed($order_id, $posted_data = [], $order = null) { $this->handle_order_event('order_created', $order_id, $order); $this->mark_cart_recovered($order_id); }
    public function order_status_changed($order_id, $old_status, $new_status, $order) { $this->handle_order_event('order_' . sanitize_key($new_status), $order_id, $order); }

    public function customer_saved($customer_id) {
        if (!$this->enabled() || !get_option('yournotify_wc_sync_customers', 1) || !class_exists('WC_Customer')) return;
        $customer = new WC_Customer($customer_id);
        $contact = [
            'external_id' => 'woo_customer_' . $customer_id,
            'email' => $customer->get_email(),
            'telephone' => $customer->get_billing_phone(),
            'name' => trim($customer->get_first_name() . ' ' . $customer->get_last_name()),
            'attribs' => ['source' => 'woocommerce', 'customer_type' => 'registered', 'woocommerce_customer_id' => $customer_id, 'billing_city' => $customer->get_billing_city(), 'billing_country' => $customer->get_billing_country()],
        ];
        if (!$contact['email'] && !$contact['telephone']) return;
        $this->sync_contact($contact, [$this->option_int('yournotify_wc_customer_list_id')], 'customer_saved', $customer_id);
        $this->identify_profile($contact, 'customer_saved', $customer_id);
    }

    public function handle_order_event($event_key, $order_id, $order = null) {
        if (!$this->enabled() || !get_option('yournotify_wc_sync_orders', 1) || !$this->event_enabled($event_key) || !function_exists('wc_get_order')) return;
        $order = $order ?: wc_get_order($order_id);
        if (!$order) return;
        $contact = $this->contact_from_order($order);
        if (!$contact['email'] && !$contact['telephone']) return;
        $payload = $this->order_payload($order, $event_key);
        $this->sync_contact($contact, $this->lists_for_order($order), $event_key, $order_id);
        $this->identify_profile($contact, $event_key, $order_id);
        if (get_option('yournotify_wc_emit_events', 1)) $this->emit_event('woocommerce.' . str_replace('_', '.', $event_key), $contact, $payload, $event_key, $order_id);
        $this->send_notifications($event_key, $contact, $payload, $order_id);
    }

    public function capture_cart() {
        if (!$this->enabled() || !get_option('yournotify_wc_enable_abandoned_cart', 0) || !function_exists('WC') || (is_admin() && !wp_doing_ajax())) return;
        $wc = WC();
        if (!$wc || empty($wc->cart) || $wc->cart->is_empty()) return;
        $customer = $wc->customer;
        $email = $customer ? $customer->get_billing_email() : '';
        $telephone = $customer ? $customer->get_billing_phone() : '';
        if (!$email && !$telephone) return;
        global $wpdb;
        $wpdb->replace(self::carts_table(), [
            'cart_key' => $this->cart_key($email, $telephone),
            'email' => sanitize_email($email),
            'telephone' => sanitize_text_field($telephone),
            'name' => $customer ? sanitize_text_field(trim($customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name())) : '',
            'cart_hash' => method_exists($wc->cart, 'get_cart_hash') ? $wc->cart->get_cart_hash() : '',
            'cart_total' => (float) $wc->cart->get_total('edit'),
            'currency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : '',
            'checkout_url' => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/'),
            'items' => wp_json_encode($this->cart_items($wc->cart)),
            'status' => 'active',
            'last_seen_at' => current_time('mysql'),
            'notified_at' => null,
            'recovered_order_id' => null,
        ]);
    }

    public function mark_cart_recovered($order_id) {
        if (!$order_id || !function_exists('wc_get_order')) return;
        $order = wc_get_order($order_id);
        if (!$order) return;
        global $wpdb;
        $wpdb->update(self::carts_table(), ['status' => 'recovered', 'recovered_order_id' => (int) $order_id], ['cart_key' => $this->cart_key($order->get_billing_email(), $order->get_billing_phone())]);
    }

    public function process_abandoned_carts() {
        if (!$this->enabled() || !get_option('yournotify_wc_enable_abandoned_cart', 0)) return;
        global $wpdb;
        $delay = max(15, absint(get_option('yournotify_wc_abandoned_delay_minutes', 60)));
        $threshold = gmdate('Y-m-d H:i:s', current_time('timestamp', true) - ($delay * MINUTE_IN_SECONDS));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM " . self::carts_table() . " WHERE status = 'active' AND notified_at IS NULL AND last_seen_at <= %s ORDER BY last_seen_at ASC LIMIT 25", $threshold), ARRAY_A);
        foreach ((array) $rows as $row) {
            $contact = ['external_id' => 'woo_cart_' . md5($row['cart_key']), 'email' => $row['email'], 'telephone' => $row['telephone'], 'name' => $row['name'], 'attribs' => ['source' => 'woocommerce', 'customer_type' => 'abandoned_cart', 'cart_total' => $row['cart_total'], 'cart_currency' => $row['currency']]];
            $payload = ['cart_id' => (int) $row['id'], 'cart_total' => (float) $row['cart_total'], 'currency' => $row['currency'], 'checkout_url' => $row['checkout_url'], 'items' => json_decode((string) $row['items'], true) ?: []];
            $this->sync_contact($contact, [$this->option_int('yournotify_wc_abandoned_list_id')], 'cart_abandoned', $row['id']);
            $this->identify_profile($contact, 'cart_abandoned', $row['id']);
            if (get_option('yournotify_wc_emit_events', 1)) $this->emit_event('woocommerce.cart.abandoned', $contact, $payload, 'cart_abandoned', $row['id']);
            $this->send_notifications('cart_abandoned', $contact, $payload, $row['id']);
            $wpdb->update(self::carts_table(), ['status' => 'abandoned', 'notified_at' => current_time('mysql')], ['id' => (int) $row['id']]);
        }
    }

    public function manual_sync() {
        if (!current_user_can('manage_options')) wp_die(__('Sorry, you are not allowed to do that.', 'yournotify'));
        check_admin_referer('yournotify_wc_manual_sync');
        if (!$this->woocommerce_available() || !function_exists('wc_get_orders')) $this->redirect('woocommerce_missing');
        $orders = wc_get_orders(['limit' => max(1, min(500, absint($_POST['limit'] ?? 50))), 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects']);
        $synced = 0;
        foreach ((array) $orders as $order) { if ($order && method_exists($order, 'get_id')) { $this->handle_order_event('order_' . sanitize_key($order->get_status()), $order->get_id(), $order); $synced++; } }
        $this->redirect('manual_synced_' . $synced);
    }

    public function test_event() {
        if (!current_user_can('manage_options')) wp_die(__('Sorry, you are not allowed to do that.', 'yournotify'));
        check_admin_referer('yournotify_wc_test_event');
        if (!$this->enabled()) $this->redirect('not_enabled');
        $contact = ['external_id' => 'woo_test_' . get_current_user_id(), 'email' => get_option('admin_email'), 'telephone' => '', 'name' => get_bloginfo('name'), 'attribs' => ['source' => 'woocommerce', 'test' => true]];
        $payload = ['store_url' => home_url('/'), 'test' => true, 'created_at' => current_time('mysql')];
        $this->sync_contact($contact, [$this->option_int('yournotify_wc_customer_list_id')], 'test_event', 'test');
        $this->identify_profile($contact, 'test_event', 'test');
        $this->emit_event('woocommerce.test', $contact, $payload, 'test_event', 'test');
        $this->redirect('test_sent');
    }

    public function clear_logs() {
        if (!current_user_can('manage_options')) wp_die(__('Sorry, you are not allowed to do that.', 'yournotify'));
        check_admin_referer('yournotify_wc_clear_logs');
        global $wpdb; $wpdb->query('TRUNCATE TABLE ' . self::logs_table());
        $this->redirect('logs_cleared');
    }

    protected function sync_contact($contact, $lists, $event_key, $object_id) {
        if (!get_option('yournotify_wc_sync_customers', 1)) return false;
        return $this->request('contacts', 'POST', ['name' => $contact['name'], 'email' => $contact['email'], 'telephone' => $contact['telephone'], 'lists' => $this->clean_ids($lists), 'attribs' => array_merge($contact['attribs'], ['external_id' => $contact['external_id']])], $event_key, 'contact', $object_id, 'contact');
    }

    protected function identify_profile($contact, $event_key, $object_id) {
        return $this->request('automations/identify', 'POST', ['external_id' => $contact['external_id'], 'email' => $contact['email'], 'telephone' => $contact['telephone'], 'name' => $contact['name'], 'traits' => $contact['attribs']], $event_key, 'profile', $object_id, 'automation');
    }

    protected function emit_event($event, $contact, $payload, $event_key, $object_id) {
        return $this->request('automations/events', 'POST', ['event' => $event, 'source_type' => 'custom', 'source_id' => 'woocommerce', 'external_id' => $contact['external_id'], 'email' => $contact['email'], 'telephone' => $contact['telephone'], 'name' => $contact['name'], 'traits' => $contact['attribs'], 'payload' => $payload, 'properties' => $payload, 'context' => ['plugin' => 'yournotify-wordpress', 'integration' => 'woocommerce', 'site_url' => home_url('/')]], $event_key, 'event', $object_id, 'automation');
    }

    protected function send_notifications($event_key, $contact, $payload, $object_id) {
        if (!in_array($event_key, $this->option_array('yournotify_wc_notification_events', self::default_notification_events()), true)) return;
        foreach ($this->option_array('yournotify_wc_notification_channels', self::default_notification_channels()) as $channel) {
            $message = $this->render_message($channel, $event_key, $payload, $contact);
            if ($channel === 'email' && $contact['email']) {
                $this->request('campaigns/email/direct', 'POST', ['from' => get_option('yournotify_wc_email_from') ?: get_option('yournotify_smtp_from_email'), 'subject' => $message['subject'], 'html' => nl2br(esc_html($message['body'])), 'text' => wp_strip_all_tags($message['body']), 'name' => 'WooCommerce ' . $event_key, 'recipients' => [['email' => $contact['email'], 'name' => $contact['name'], 'attribs' => $payload]], 'campaign_type' => 'transactional'], $event_key, 'notification', $object_id, 'email');
            } elseif ($channel === 'sms' && $contact['telephone']) {
                $this->request('campaigns/sms/direct', 'POST', ['from' => get_option('yournotify_wc_sms_sender'), 'text' => wp_strip_all_tags($message['body']), 'body' => wp_strip_all_tags($message['body']), 'name' => 'WooCommerce ' . $event_key, 'recipients' => [['telephone' => $contact['telephone'], 'name' => $contact['name'], 'attribs' => $payload]], 'campaign_type' => 'transactional'], $event_key, 'notification', $object_id, 'sms');
            } elseif ($channel === 'whatsapp' && $contact['telephone']) {
                $this->request('campaigns/whatsapp/direct', 'POST', ['from' => get_option('yournotify_wc_whatsapp_sender'), 'template_name' => get_option('yournotify_wc_whatsapp_template'), 'text' => wp_strip_all_tags($message['body']), 'body' => wp_strip_all_tags($message['body']), 'name' => 'WooCommerce ' . $event_key, 'recipients' => [['telephone' => $contact['telephone'], 'name' => $contact['name'], 'attribs' => $payload]], 'campaign_type' => 'transactional'], $event_key, 'notification', $object_id, 'whatsapp');
            }
        }
    }

    protected function request($endpoint, $method, $payload, $event_key, $object_type, $object_id, $channel) {
        $log_id = $this->insert_log($event_key, $object_type, $object_id, $channel, $payload);
        $response = Yournotify_API::request($endpoint, $method, $payload);
        if (is_wp_error($response)) { $this->update_log($log_id, ['status' => 'failed', 'error' => $response->get_error_message()]); return false; }
        $code = absint($response['_http_status'] ?? 0);
        $success = Yournotify_API::is_success($response) || ($code >= 200 && $code < 300);
        $this->update_log($log_id, ['status' => $success ? 'success' : 'failed', 'response_code' => $code, 'error' => $success ? null : $this->response_error($response), 'response' => wp_json_encode($response)]);
        return $success;
    }

    protected function insert_log($event_key, $object_type, $object_id, $channel, $payload) {
        global $wpdb;
        $wpdb->insert(self::logs_table(), ['event_key' => sanitize_text_field($event_key), 'object_type' => sanitize_text_field($object_type), 'object_id' => sanitize_text_field((string) $object_id), 'channel' => sanitize_text_field($channel), 'status' => 'queued', 'request' => wp_json_encode($payload)]);
        return (int) $wpdb->insert_id;
    }

    protected function update_log($id, $data) { global $wpdb; $wpdb->update(self::logs_table(), $data, ['id' => (int) $id]); }
    protected function response_error($response) { return is_array($response) ? sanitize_text_field($response['message'] ?? wp_json_encode($response)) : ''; }

    protected function contact_from_order($order) {
        $payload = $this->order_payload($order, 'order_' . sanitize_key($order->get_status()));
        $customer_id = $order->get_customer_id();
        return ['external_id' => $customer_id ? 'woo_customer_' . $customer_id : 'woo_order_customer_' . $order->get_id(), 'email' => $order->get_billing_email(), 'telephone' => $order->get_billing_phone(), 'name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()), 'attribs' => array_merge(['source' => 'woocommerce', 'customer_type' => $customer_id ? 'registered' : 'guest', 'woocommerce_customer_id' => $customer_id], $payload)];
    }

    protected function order_payload($order, $event_key) {
        $items = [];
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $items[] = ['product_id' => $product ? $product->get_id() : $item->get_product_id(), 'variation_id' => $item->get_variation_id(), 'sku' => $product ? $product->get_sku() : '', 'name' => $item->get_name(), 'quantity' => $item->get_quantity(), 'total' => (float) $item->get_total(), 'categories' => $product ? wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'names']) : []];
        }
        return ['event_key' => $event_key, 'order_id' => $order->get_id(), 'order_number' => $order->get_order_number(), 'order_status' => $order->get_status(), 'order_total' => (float) $order->get_total(), 'currency' => $order->get_currency(), 'payment_method' => $order->get_payment_method(), 'shipping_method' => $order->get_shipping_method(), 'coupon_codes' => $order->get_coupon_codes(), 'billing_city' => $order->get_billing_city(), 'billing_country' => $order->get_billing_country(), 'view_url' => $order->get_view_order_url(), 'items' => $items];
    }

    protected function lists_for_order($order) {
        $lists = [$this->option_int('yournotify_wc_customer_list_id'), $this->option_int('yournotify_wc_buyer_list_id')];
        $threshold = absint(get_option('yournotify_wc_vip_threshold', 0));
        if ($threshold > 0 && (float) $order->get_total() >= $threshold) $lists[] = $this->option_int('yournotify_wc_vip_list_id');
        return $lists;
    }

    protected function cart_key($email, $telephone) { return md5(strtolower(trim((string) $email)) . '|' . preg_replace('/\D+/', '', (string) $telephone)); }
    protected function cart_items($cart) { $items = []; foreach ($cart->get_cart() as $cart_item) { $product = $cart_item['data'] ?? null; $items[] = ['product_id' => (int) ($cart_item['product_id'] ?? 0), 'variation_id' => (int) ($cart_item['variation_id'] ?? 0), 'sku' => $product && method_exists($product, 'get_sku') ? $product->get_sku() : '', 'name' => $product && method_exists($product, 'get_name') ? $product->get_name() : '', 'quantity' => (int) ($cart_item['quantity'] ?? 0), 'line_total' => (float) ($cart_item['line_total'] ?? 0)]; } return $items; }

    protected function render_message($channel, $event_key, $payload, $contact) {
        $body = get_option('yournotify_wc_' . $channel . '_body', $event_key === 'cart_abandoned' ? 'Hi {{name}}, you left items in your cart. Complete checkout here: {{checkout_url}}' : 'Hi {{name}}, your {{event}} update is ready. Order {{order_number}} total: {{order_total}} {{currency}}.');
        $vars = ['{{store_name}}' => get_bloginfo('name'), '{{event}}' => str_replace('_', ' ', $event_key), '{{name}}' => $contact['name'], '{{order_id}}' => $payload['order_id'] ?? '', '{{order_number}}' => $payload['order_number'] ?? '', '{{order_total}}' => $payload['order_total'] ?? ($payload['cart_total'] ?? ''), '{{currency}}' => $payload['currency'] ?? '', '{{checkout_url}}' => $payload['checkout_url'] ?? '', '{{view_url}}' => $payload['view_url'] ?? ''];
        return ['subject' => strtr(get_option('yournotify_wc_email_subject', 'Your order update from {{store_name}}'), $vars), 'body' => strtr($body, $vars)];
    }

    protected function option_array($key, $default = []) { $value = get_option($key, $default); return is_array($value) ? $value : $default; }
    protected function option_int($key) { return absint(get_option($key, 0)); }
    protected function clean_ids($ids) { return array_values(array_unique(array_filter(array_map('absint', (array) $ids)))); }
    protected function redirect($notice) { wp_safe_redirect(add_query_arg(['page' => 'yournotify', 'tab' => 'woocommerce', 'yn_notice' => rawurlencode($notice)], admin_url('admin.php'))); exit; }

    public static function recent_logs($limit = 50) { global $wpdb; self::create_tables(); return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::logs_table() . ' ORDER BY id DESC LIMIT %d', max(1, min(300, absint($limit)))), ARRAY_A); }
    public static function cart_stats() { global $wpdb; self::create_tables(); $stats = ['active' => 0, 'abandoned' => 0, 'recovered' => 0]; foreach ((array) $wpdb->get_results('SELECT status, COUNT(*) AS total FROM ' . self::carts_table() . ' GROUP BY status', ARRAY_A) as $row) $stats[$row['status']] = (int) $row['total']; return $stats; }
}
?>