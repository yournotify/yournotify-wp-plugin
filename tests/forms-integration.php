<?php
/** Run with the local site's wp eval-file. All external requests/mail are intercepted. */
if (!defined('ABSPATH') || !defined('WP_CLI')) exit;
if (wp_parse_url(home_url(), PHP_URL_HOST) !== '127.0.0.1') WP_CLI::error('Local WordPress only.');
if (!defined('DOING_AJAX')) define('DOING_AJAX', true);
$GLOBALS['yn_forms_checks'] = 0;
function yn_form_check($ok, $message) { if (!$ok) throw new RuntimeException($message); $GLOBALS['yn_forms_checks']++; }
add_filter('wp_die_ajax_handler', function () { return function () { throw new RuntimeException('ajax-done'); }; });
add_filter('pre_wp_mail', '__return_false', PHP_INT_MAX);
$requests = []; $mode = 'success';
add_filter('pre_http_request', function ($pre, $args, $url) use (&$requests, &$mode) {
    $requests[] = ['url' => $url, 'args' => $args];
    if ($mode === 'timeout') return new WP_Error('timeout', 'Synthetic timeout');
    $get = $args['method'] === 'GET';
    $code = ($mode === 'invalid_list' && $get) || ($mode === 'failure' && !$get) ? 403 : 200;
    $result = $get ? ['status' => $code === 200 ? 'success' : 'failed', 'data' => ['id' => basename($url)]] : ['status' => $code === 200 ? 'success' : 'failed', 'data' => ['importMode' => 'inline', 'result' => ['created' => $mode === 'skipped' ? 0 : 1, 'updated' => 0, 'skipped' => $mode === 'skipped' ? 1 : 0]]];
    if ($mode === 'queued' && !$get) { $code = 202; $result = ['status' => 'queued', 'data' => ['queued' => true]]; }
    return ['headers' => [], 'body' => wp_json_encode($result), 'response' => ['code' => $code, 'message' => 'Synthetic'], 'cookies' => []];
}, PHP_INT_MAX, 3);
global $wpdb;
$wpdb->query('START TRANSACTION');
try {
    update_option('yournotify_api_key', 'synthetic-private-key');
    update_option('yournotify_list_id', '101');
    $input = ['name' => 'Test form A', 'list_id' => '201', 'button_text' => 'Join A', 'success_message' => 'Thank you A', 'active' => 1];
    $a = Yournotify_Forms::save($input);
    $b = Yournotify_Forms::save(array_replace($input, ['name' => 'Test form B', 'list_id' => '202', 'success_message' => 'Thank you B']));
    yn_form_check(is_int($a) && is_int($b) && $a !== $b, 'Distinct saved form IDs');
    $html = do_shortcode('[yournotify_form id="' . $a . '"][yournotify_form id="' . $b . '"][yournotify_subscribe button_text="Legacy Join"]');
    yn_form_check(substr_count($html, '<form ') === 2 && !shortcode_exists('yournotify_subscribe'), 'Only explicit saved forms render; old shortcode is not registered');
    yn_form_check(!str_contains($html, 'synthetic-private-key') && !str_contains($html, 'name="api_key"') && !str_contains($html, 'name="jwt"') && !str_contains($html, 'name="list_id"'), 'Credentials/list routing absent from public HTML');
    preg_match_all('/\bid="([^"]+)"/', $html, $ids);
    yn_form_check(count($ids[1]) === count(array_unique($ids[1])), 'Unique field IDs for forms on one page');
    $base = ['form_id' => (string) $a, '_wpnonce' => wp_create_nonce('yournotify_form:' . $a), 'name' => "O'Brien", 'email' => 'forms@example.test', 'telephone' => '+234 800 123 4567', 'api_key' => 'injected', 'list_id' => '999'];
    $prepared = yournotify_prepare_subscription($base);
    yn_form_check(!is_wp_error($prepared) && $prepared['list_id'] === '201' && $prepared['api_key'] === 'synthetic-private-key' && $prepared['contact']['name'] === "O'Brien", 'Server-bound list and key');
    $base_b = array_replace($base, ['form_id' => (string) $b, '_wpnonce' => wp_create_nonce('yournotify_form:' . $b)]);
    yn_form_check(yournotify_prepare_subscription($base_b)['list_id'] === '202', 'Second form uses its own list');
    foreach ([['form_id' => '0'], ['form_id' => ''], ['form_id' => (string) $b], ['form_id' => '999999999'], ['form_id' => ['1']], ['_wpnonce' => 'bad'], ['email' => 'not-an-email'], ['email' => 'a@example.test<script>'], ['name' => ''], ['telephone' => 'letters'], ['yn_website' => 'spam']] as $change) yn_form_check(is_wp_error(yournotify_prepare_subscription(array_replace($base, $change))), 'Reject tampering/invalid field');
    $legacy = $base; unset($legacy['form_id'], $legacy['_wpnonce']); $legacy['security'] = wp_create_nonce('yournotify_subscribe');
    yn_form_check(is_wp_error(yournotify_prepare_subscription($legacy)), 'Legacy submission cannot resolve a default list');
    Yournotify_Forms::save(array_replace($input, ['list_id' => '203']), $a);
    yn_form_check(yournotify_prepare_subscription($base)['list_id'] === '203', 'Existing embed picks up edited list');
    update_option('yournotify_list_id', '102');
    yn_form_check(yournotify_prepare_subscription($base)['list_id'] === '203' && is_wp_error(yournotify_prepare_subscription($legacy)), 'Historical default options are ignored');
    Yournotify_Forms::save(array_replace($input, ['active' => 0]), $a);
    yn_form_check(is_wp_error(yournotify_prepare_subscription($base)) && !str_contains(do_shortcode('[yournotify_form id="' . $a . '"]'), '<form'), 'Paused form fails closed');
    Yournotify_Forms::save($input, $a);
    foreach ([['list_id' => '-1'], ['list_id' => 'bad'], ['name' => ''], ['success_message' => ''], ['list_id' => ['1']]] as $change) yn_form_check(is_wp_error(Yournotify_Forms::save(array_replace($input, $change))), 'Invalid admin save rejected');
    yn_form_check(is_wp_error(Yournotify_Forms::save($input, 999999999)), 'Missing ID does not silently create');
    $fields = Yournotify_Forms::default_fields();
    $fields['telephone']['required'] = 1; $fields['telephone']['label'] = 'Mobile number'; $fields['telephone']['position'] = 0;
    $fields['name']['active'] = 0;
    Yournotify_Forms::save(array_replace($input, ['fields' => $fields]), $a);
    $custom_html = do_shortcode('[yournotify_form id="' . $a . '"]');
    yn_form_check(str_contains($custom_html, 'Mobile number') && !str_contains($custom_html, 'name="name"') && strpos($custom_html, 'yn-telephone') < strpos($custom_html, 'yn-email'), 'Per-form label, visibility and order render');
    yn_form_check(is_wp_error(yournotify_prepare_subscription(array_replace($base, ['telephone' => '']))), 'Saved telephone requirement enforced on server');
    yn_form_check(!isset(yournotify_prepare_subscription($base)['contact']['name']), 'Disabled field ignored even if submitted');
    yn_form_check(str_contains(do_shortcode('[yournotify_form id="' . $b . '"]'), 'name="name"'), 'Field edits are isolated to selected form');
    $fields['email']['active'] = 0;
    Yournotify_Forms::save(array_replace($input, ['fields' => $fields]), $a);
    $phone_only = yournotify_prepare_subscription(array_replace($base, ['email' => '']));
    yn_form_check(!is_wp_error($phone_only) && !isset($phone_only['contact']['email']) && isset($phone_only['contact']['telephone']), 'Telephone-only form supports SMS contacts');
    $fields['telephone']['required'] = 0;
    yn_form_check(is_wp_error(Yournotify_Forms::save(array_replace($input, ['fields' => $fields]), $a)), 'Cannot save a form without a required contact address');
    Yournotify_Forms::save(array_replace($input, ['fields' => Yournotify_Forms::default_fields()]), $a);
    yn_form_check(!str_contains(do_shortcode('[yournotify_form][yournotify_form id="0"]'), '<form'), 'Missing and zero IDs have no fallback');
    $requests = []; $mode = 'success';
    yn_form_check(yournotify_send_subscription($prepared) === true, 'Subscription succeeds after API confirmation');
    yn_form_check(count($requests) === 2 && str_ends_with($requests[0]['url'], '/lists/201') && str_ends_with($requests[1]['url'], '/contacts/import'), 'Verify list and use additive import');
    $payload = json_decode($requests[1]['args']['body'], true);
    yn_form_check($payload['lists'] === [201] && count($payload['csv']) === 1 && $payload['csv'][0]['email'] === 'forms@example.test', 'API payload contains only target list/contact');
    yn_form_check($requests[1]['args']['headers']['Authorization'] === 'Bearer synthetic-private-key', 'Server API authentication');
    foreach (['timeout', 'invalid_list', 'failure', 'skipped', 'queued'] as $failure) { $mode = $failure; yn_form_check(is_wp_error(yournotify_send_subscription($prepared)), 'No false success: ' . $failure); }
    $mode = 'success'; $_SERVER['REMOTE_ADDR'] = '192.0.2.248'; $rate = 'yn_guard_'.hash_hmac('sha256','ip:'.$_SERVER['REMOTE_ADDR'],wp_salt('auth')); delete_transient($rate);
    foreach ([$base, $base_b] as $post) {
        $_POST = wp_slash($post); ob_start();
        try { do_action('wp_ajax_nopriv_yournotify_form_submit'); } catch (RuntimeException $e) { if ($e->getMessage() !== 'ajax-done') throw $e; }
        $response = json_decode(ob_get_clean(), true);
        yn_form_check($response['success'] === true, 'Actual AJAX handler successful');
    }
    set_transient($rate, 20, 600); $_POST = wp_slash($base); $request_count = count($requests); ob_start();
    try { do_action('wp_ajax_nopriv_yournotify_form_submit'); } catch (RuntimeException $e) { if ($e->getMessage() !== 'ajax-done') throw $e; }
    $response = json_decode(ob_get_clean(), true);
    yn_form_check($response['success'] === false && count($requests) === $request_count, 'Rate limit stops API request');
    $before = count(Yournotify_Forms::all()); Yournotify_Forms::upgrade(); yn_form_check(count(Yournotify_Forms::all()) === $before, 'Upgrade is idempotent');
} finally {
    $wpdb->query('ROLLBACK'); wp_cache_flush();
}
WP_CLI::success($GLOBALS['yn_forms_checks'] . ' saved-form checks passed. External HTTP/mail intercepted; fixture changes rolled back.');
