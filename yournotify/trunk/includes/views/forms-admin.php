<?php
if (!defined('ABSPATH') || !current_user_can('manage_options')) exit;
$base = admin_url('admin.php?page=yournotify&tab=forms');
$view = isset($_GET['view']) && is_scalar($_GET['view']) ? sanitize_key($_GET['view']) : 'all';
$editing = isset($_GET['form_id']);
$form = $editing ? Yournotify_Forms::get($_GET['form_id']) : null;
?>
<nav aria-label="Forms navigation" style="margin:20px 0"><ul class="subsubsub" style="float:none">
<?php $i=0; foreach (['all'=>'All Forms','new'=>'Add New Form','connection'=>'API Connection'] as $key=>$label): ?>
<li><?php if ($i++) echo '<span aria-hidden="true"> | </span>'; ?><a href="<?php echo esc_url(add_query_arg('view',$key,$base)); ?>" <?php echo !$editing && $view===$key ? 'class="current" aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a></li>
<?php endforeach; ?></ul></nav>
<?php
if ($editing && !$form) { echo '<div class="notice notice-error"><p>Form not found. Return to All Forms.</p></div>'; return; }
if ($view === 'connection') : ?>
<h2>API Connection</h2><p>Connect your Yournotify account to sync forms with your lists.</p>
<form method="post" action="options.php">
<?php settings_fields('yournotify_subscribers'); ?>
<table class="form-table"><tr><th><label for="yn_api_key">API Key</label></th><td><input id="yn_api_key" type="password" name="yournotify_api_key" class="regular-text" value="" placeholder="<?php echo get_option('yournotify_api_key') ? '****************' : ''; ?>" autocomplete="new-password" aria-describedby="yn-api-key-description"><p id="yn-api-key-description" class="description"><?php echo get_option('yournotify_api_key') ? 'An API key is saved. Leave unchanged to keep it, or enter a replacement.' : 'Enter your Yournotify API key.'; ?></p></td></tr></table>
<?php submit_button('Save Connection','primary','yn-connection-save'); ?></form>
<?php return; endif;
if (!$editing && $view !== 'new'): $forms=Yournotify_Forms::all(); ?>
<h2>Forms <a class="page-title-action" href="<?php echo esc_url(add_query_arg('view','new',$base)); ?>">Add New Form</a></h2>
<p>Build the fields you want to collect. Each form has its own settings, shortcode and submissions.</p>
<table class="widefat striped"><thead><tr><th scope="col">ID</th><th scope="col">Form name</th><th scope="col">List ID</th><th scope="col">Status</th><th scope="col">Shortcode</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($forms as $item): $url=add_query_arg('form_id',$item['id'],$base); ?>
<tr><td><?php echo (int)$item['id']; ?></td><td><strong><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($item['name']); ?></a></strong></td><td><?php echo esc_html($item['list_id'] ?: '—'); ?></td><td><?php echo $item['active'] ? 'Active' : 'Paused'; ?></td><td><code><?php echo esc_html('[yournotify_form id="'.$item['id'].'"]'); ?></code></td><td><a href="<?php echo esc_url($url); ?>">Edit</a> | <a href="<?php echo esc_url(add_query_arg('section','submissions',$url)); ?>">Submissions</a></td></tr>
<?php endforeach; if (!$forms) echo '<tr><td colspan="6">No forms yet. Select Add New Form to get started.</td></tr>'; ?>
</tbody></table>
<?php return; endif;
$form=$form ?: ['id'=>0,'name'=>'','list_id'=>'','notification_email'=>'','notification_subject'=>'New form submission','button_text'=>'Submit','success_message'=>'Thank you! Your submission has been received.','active'=>1,'fields'=>wp_json_encode(Yournotify_Forms::default_fields())];
$section=isset($_GET['section']) && is_scalar($_GET['section']) ? sanitize_key($_GET['section']) : 'settings';
if (!empty($_GET['form_saved'])) echo '<div class="notice notice-success is-dismissible"><p>Form saved.</p></div>';
?>
<h2><?php echo $form['id'] ? esc_html($form['name']).' <small>— Form #'.(int)$form['id'].'</small>' : 'Add New Form'; ?></h2>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="yn-form-editor" data-initial-section="<?php echo esc_attr($section); ?>">
<?php wp_nonce_field('yournotify_form_save'); ?>
<input type="hidden" name="action" value="yournotify_form_save"><input type="hidden" name="id" value="<?php echo (int)$form['id']; ?>">
<div role="tablist" aria-label="Form editor" style="display:flex;gap:8px;margin:20px 0;flex-wrap:wrap">
<?php foreach (['settings'=>'Settings','fields'=>'Fields','shortcode'=>'Shortcode','submissions'=>'Submissions'] as $key=>$label): ?>
<button class="button" type="button" role="tab" id="yn-tab-<?php echo esc_attr($key); ?>" aria-controls="yn-panel-<?php echo esc_attr($key); ?>" aria-selected="false"><?php echo esc_html($label); ?></button>
<?php endforeach; ?></div>
<section role="tabpanel" id="yn-panel-settings" aria-labelledby="yn-tab-settings">
<table class="form-table">
<tr><th><label for="yn-form-name">Form name <span aria-hidden="true">*</span></label></th><td><input id="yn-form-name" name="name" class="regular-text" maxlength="160" required value="<?php echo esc_attr($form['name']); ?>"></td></tr>
<tr><th><label for="yn-form-list">Yournotify List ID</label></th><td><input id="yn-form-list" name="list_id" class="regular-text" inputmode="numeric" pattern="[1-9][0-9]{0,9}" value="<?php echo esc_attr($form['list_id']); ?>"><p class="description">Optional. Sync collected contacts to this list. Enable and require an Email or Telephone field when using a List ID.</p></td></tr>
<tr><th><label for="yn-form-email">Notification email</label></th><td><input id="yn-form-email" name="notification_email" type="email" class="regular-text" maxlength="254" value="<?php echo esc_attr($form['notification_email']); ?>"><p class="description">Optional. Send submission notifications to this address. All submissions are saved under this form.</p></td></tr>
<tr><th><label for="yn-form-subject">Notification subject</label></th><td><input id="yn-form-subject" name="notification_subject" class="regular-text" maxlength="200" value="<?php echo esc_attr($form['notification_subject']); ?>"><p class="description">Use a field key in braces to include its value, for example {partner_program}.</p></td></tr>
<tr><th><label for="yn-form-button">Button text <span aria-hidden="true">*</span></label></th><td><input id="yn-form-button" name="button_text" class="regular-text" maxlength="120" required value="<?php echo esc_attr($form['button_text']); ?>"></td></tr>
<tr><th><label for="yn-form-success">Success message <span aria-hidden="true">*</span></label></th><td><textarea id="yn-form-success" name="success_message" class="large-text" rows="3" maxlength="1000" required><?php echo esc_textarea($form['success_message']); ?></textarea></td></tr>
<tr><th>Status</th><td><label><input type="checkbox" name="active" value="1" <?php checked($form['active'],1); ?>> Active — accept submissions</label><p class="description">Pausing preserves the form ID and submissions.</p></td></tr>
</table></section>
<section role="tabpanel" id="yn-panel-fields" aria-labelledby="yn-tab-fields">
<p>Add, remove and arrange fields to collect what you need. Changes apply only to this form.</p>
<div id="yn-fields-list">
<?php
if (!function_exists('yournotify_admin_field_row')) {
function yournotify_admin_field_row($key,$field) {
    $prefix='fields['.$key.']';
    ?><fieldset class="yn-field-editor" style="border:1px solid #c3c4c7;background:white;padding:16px;margin:12px 0"><legend style="font-weight:600;padding:0 6px">Form field</legend><div style="display:flex;flex-wrap:wrap;gap:16px;align-items:start">
    <label>Field key <span aria-hidden="true">*</span><br><input name="<?php echo esc_attr($prefix.'[name]'); ?>" value="<?php echo esc_attr($field['name'] ?? $key); ?>" pattern="[a-z][a-z0-9_]{0,63}" maxlength="64" required></label>
    <label>Label <span aria-hidden="true">*</span><br><input name="<?php echo esc_attr($prefix.'[label]'); ?>" value="<?php echo esc_attr($field['label']); ?>" maxlength="120" required></label>
    <label>Field type<br><select name="<?php echo esc_attr($prefix.'[type]'); ?>" data-field-type><?php foreach (Yournotify_Forms::field_types() as $type=>$label): ?><option value="<?php echo esc_attr($type); ?>" <?php selected($field['type'],$type); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
    <label>Placeholder<br><input name="<?php echo esc_attr($prefix.'[placeholder]'); ?>" value="<?php echo esc_attr($field['placeholder'] ?? ''); ?>" maxlength="160"></label>
    <label>Order<br><input class="small-text" type="number" min="0" max="999" name="<?php echo esc_attr($prefix.'[position]'); ?>" value="<?php echo (int)$field['position']; ?>"></label>
    <label><input type="checkbox" name="<?php echo esc_attr($prefix.'[required]'); ?>" value="1" <?php checked($field['required'],1); ?>> Required</label>
    <label><input type="checkbox" name="<?php echo esc_attr($prefix.'[active]'); ?>" value="1" <?php checked($field['active'],1); ?>> Enabled</label>
    <button type="button" class="button-link-delete" data-remove-field>Remove field</button>
    <label class="yn-select-options">Dropdown options (one per line)<br><textarea name="<?php echo esc_attr($prefix.'[options]'); ?>" rows="3"><?php echo esc_textarea(implode("\n",$field['options'] ?? [])); ?></textarea></label>
    <label>Default value<br><input name="<?php echo esc_attr($prefix.'[default]'); ?>" value="<?php echo esc_attr($field['default'] ?? ''); ?>" maxlength="160"></label>
    </div></fieldset><?php
}}
foreach(Yournotify_Forms::fields($form) as $key=>$field) yournotify_admin_field_row($key,$field);
?></div>
<template id="yn-new-field-template"><?php yournotify_admin_field_row('__ROW__',['name'=>'','label'=>'','type'=>'text','position'=>10,'required'=>0,'active'=>1]); ?></template>
<p><button type="button" class="button" id="yn-add-field">Add Field</button></p>
<p class="description">Field keys identify the saved values. For list sync, Name, Email and Telephone populate the contact details; other fields become contact attributes.</p>
</section>
<section role="tabpanel" id="yn-panel-shortcode" aria-labelledby="yn-tab-shortcode">
<?php if ($form['id']): ?><p>Add this shortcode to a page, post, widget or Shortcode block:</p><p><code><?php echo esc_html('[yournotify_form id="'.$form['id'].'"]'); ?></code></p><p>Saved changes apply wherever this form ID is used.</p><?php else: ?><p>Create the form to generate its shortcode.</p><?php endif; ?>
</section>
<section role="tabpanel" id="yn-panel-submissions" aria-labelledby="yn-tab-submissions">
<?php if ($form['id']) Yournotify_Form_Submissions::admin_list($form['id'],$base); else echo '<p>Create the form to start collecting submissions.</p>'; ?>
</section>
<?php submit_button($form['id'] ? 'Save Form' : 'Create Form','primary','yn-form-save'); ?>
</form>
