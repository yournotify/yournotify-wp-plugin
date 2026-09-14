=== Yournotify ===
Contributors: yournotify
Tags: email, newsletter, forms, woocommerce, smtp
Requires at least: 4.6
Requires PHP: 7.4
Tested up to: 7.0
Stable tag: 2.3.0
License: GPLv3 or later

Create subscriber forms with separate lists, send WordPress email through Yournotify SMTP, and connect WooCommerce automation.

== Description ==

Manage Yournotify through three tabs: Forms, SMTP and WooCommerce.

**Forms**

Create and manage subscriber forms from a table. Each form has its own name, Yournotify List ID, field settings, button text, success message and active or paused status. Open a form to switch between Settings, Fields and Shortcode.

Configure Name, Email and Telephone fields independently for each form: change labels, placeholders, order, visibility and required status. Require Email or Telephone to collect a contact address. Embed a saved form with `[yournotify_form id="1"]`, replacing 1 with its generated ID. Multiple forms can appear on the same page.

Connect your account under Forms > API Connection. API credentials and destination list IDs stay on the server. Subscriptions require API confirmation and preserve the contact's existing list memberships. Contact enquiry field settings are also available under Forms.

**SMTP**

Send WordPress email through smtp.yournotify.com using your Yournotify SMTP credentials and verified sender email.

**WooCommerce**

Connect your store's customer and order automation to Yournotify. Existing WooCommerce configuration remains available in its own tab.

== External service ==

Yournotify is an external service. A Yournotify account and API key are needed for subscriber forms. When a visitor submits a form, the plugin sends the enabled contact fields (name, email and/or telephone) and the form's destination list ID to the Yournotify API to add or update that contact. List access is checked before submission. Account import notifications follow your Yournotify settings.

SMTP sends WordPress email through Yournotify when enabled. WooCommerce integration sends customer and order information when configured.

Service: https://yournotify.com
Privacy policy: https://yournotify.com/privacy-policy

== Installation ==

1. Install and activate Yournotify from Plugins > Add New, or upload the plugin ZIP.
2. Open Yournotify > Forms > API Connection and save your API key.
3. Select Add New Form. Enter a name and an existing Yournotify List ID.
4. Configure the form's fields, button text and success message, then create the form.
5. Copy its `[yournotify_form id="1"]` shortcode into a page, post or Shortcode block, using the ID shown in the form editor.
6. Configure SMTP and WooCommerce in their respective tabs as needed.

== Frequently Asked Questions ==

= Can forms subscribe to different lists? =

Yes. Each saved form has its own List ID. Editing one form does not change another form's settings.

= Can I create a telephone-only form? =

Yes. In Fields, enable and require Telephone, then disable Email if you do not need it. At least Email or Telephone must be enabled and required.

= What changed for existing subscriber shortcodes? =

Version 2.3.0 removes `[yournotify_subscribe]` and global default-list routing. Create a saved form and replace old embeds with the exact `[yournotify_form id="N"]` shortcode shown in its editor. The old shortcode is not registered and there is no fallback or automatic shortcode replacement. Missing, invalid and paused form IDs do not accept submissions. Refresh cached form pages after updating.

= Where are contact enquiry settings? =

Open Forms > Contact Form to manage fields for `[yournotify_contact]`. Existing contact enquiries, SMTP and WooCommerce settings are retained.

== Upgrade Notice ==

= 2.3.0 =
Breaking subscriber-form change: replace `[yournotify_subscribe]` with a saved `[yournotify_form id="N"]`. The default-list form and all subscriber fallback routing are removed. Create forms under Yournotify > Forms and refresh cached pages.

== Changelog ==

= 2.3.0 =
* Organize settings into Forms, SMTP and WooCommerce.
* Add a forms table and separate Settings, Fields and Shortcode editor sections.
* Save independent List IDs, field labels, placeholders, ordering, visibility, required rules and messages for each form.
* Add the explicit `[yournotify_form id="N"]` shortcode; remove the legacy subscriber shortcode and default-list fallback.
* Verify subscriptions through the API, preserve other list memberships, and keep credentials server-side.
* Isolate per-form validation, nonces and AJAX state.
* Preserve published WooCommerce features and contact enquiry field controls.

= 2.2.0 =
* Add WooCommerce automation settings, event storage and integration.

= 2.1.7 =
* Route plugin email sends through wp_mail() when SMTP override is enabled.
* Load helper classes explicitly from the plugin bootstrap.


= 2.1.6 =
* Normalize plugin API calls to the current Yournotify endpoints.
* Add shared API client for bearer API-key requests.
* Fix automation/email/SMS helper compatibility with the current API surface.


*Release Date - 23 May 2022*

* Initial release!

*Updated Date - 17 Feburary 2025*

* New version!
