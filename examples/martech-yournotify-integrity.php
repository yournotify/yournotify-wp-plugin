<?php
/**
 * Plugin Name: MarTech Africa Yournotify Integrity
 * Description: Protects the site-specific form integration and reports missing dependencies.
 */
defined('ABSPATH') || exit;

function mta_yournotify_dependencies_ready() {
    foreach (['Yournotify_Form_Verification' => ['signature', 'validate_guard', 'rate_limit', 'queue', 'can_process'], 'Yournotify_Form_Submissions' => ['record', 'deliver'], 'Yournotify_Form_Receipts' => ['send'], 'Yournotify_Form_Email' => ['render'], 'Yournotify_Forms' => ['get', 'fields']] as $class => $methods) {
        foreach ($methods as $method) if (!is_callable([$class, $method])) return false;
    }
    return function_exists('yournotify_phone_normalize');
}

// The directory, account and plan workflows require the managed site build.
// A stock replacement previously removed their verification and delivery gates.
// Standard releases now carry the shared forms API. Validate the actual unpacked
// package before WordPress replaces the installed directory.
add_filter('upgrader_source_selection', function ($source, $remote_source, $upgrader, $extra) {
    if (($extra['plugin'] ?? '') !== 'yournotify/yournotify.php' && !is_file(trailingslashit($source).'yournotify.php')) return $source;
    $manifest=json_decode((string)@file_get_contents(trailingslashit($source).'forms-api.json'),true);
    if (($manifest['api']??0)!==1 || version_compare($manifest['version']??'0','2.5.0','<')) return new WP_Error('mta_yournotify_incompatible','This Yournotify package does not support the required forms API.');
    foreach (['class-yournotify-form-verification.php','class-yournotify-form-receipts.php','class-yournotify-form-email.php','class-yournotify-form-tools.php','class-yournotify-phone.php','class-yournotify-forms.php','class-yournotify-form-submissions.php','livechat.php'] as $file) {
        if (!is_file(trailingslashit($source).'includes/'.$file)) return new WP_Error('mta_yournotify_incomplete','This Yournotify package is missing a required forms module.');
    }
    if (!is_file(trailingslashit($source).'vendor/autoload.php')) return new WP_Error('mta_yournotify_dependency','This Yournotify package is missing its telephone library.');
    return $source;
},100,4);

add_filter('site_status_tests', function ($tests) {
    $tests['direct']['mta_yournotify_dependencies'] = ['label' => 'MarTech Africa forms and account access', 'test' => function () {
        $ready = mta_yournotify_dependencies_ready();
        return ['label' => $ready ? 'MarTech Africa form dependencies are available' : 'MarTech Africa account and form dependencies are missing', 'status' => $ready ? 'good' : 'critical', 'badge' => ['label' => 'MarTech Africa', 'color' => 'blue'], 'description' => '<p>' . ($ready ? 'Email verification, submission delivery, receipts and telephone validation are loaded.' : 'Restore the managed Yournotify integration before accepting submissions or account access.') . '</p>', 'actions' => '', 'test' => 'mta_yournotify_dependencies'];
    }];
    return $tests;
});

add_action('admin_notices', function () {
    if (current_user_can('manage_options') && !mta_yournotify_dependencies_ready()) echo '<div class="notice notice-error"><p>MarTech Africa account access and forms need attention: the managed Yournotify integration is incomplete. Restore it before processing submissions.</p></div>';
});

// Fail closed if the integration is ever deactivated or damaged. Never replace
// verification with a permissive stub or expose a partial sign-in form.
add_action('template_redirect', function () {
    if (mta_yournotify_dependencies_ready()) return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    if (!preg_match('~^(manage(?:/.*)?|planner|claim-profile|experts/(?:submit|request-service)|tools/submit|contact|partners|newsletter)$~', $path)) return;
    nocache_headers();
    header('Retry-After: 300');
    wp_die('Account access and forms are temporarily unavailable. Please try again shortly.', 'Temporarily unavailable', ['response' => 503]);
}, -10000);
foreach (['wp_ajax_yournotify_form_submit', 'wp_ajax_nopriv_yournotify_form_submit'] as $hook) {
    add_action($hook, function () {
        if (!mta_yournotify_dependencies_ready()) wp_send_json_error(['message' => 'This form is temporarily unavailable. Please try again shortly.'], 503);
    }, -10000);
}
