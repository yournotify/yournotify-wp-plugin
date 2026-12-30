=== Yournotify ===
Contributors: yournotify
Tags: email, newsletter, forms, woocommerce, smtp
Requires at least: 6.3
Requires PHP: 8.1
Tested up to: 7.0
Stable tag: 2.6.5
License: GPLv3 or later

Connect WordPress to Yournotify: custom forms, contact syncing, SMTP email, WooCommerce automation and publisher ad placements.

== Description ==

Yournotify provides marketing and communication infrastructure for African businesses. Acquire, engage and retain customers through connected messaging, automation and measurement.

This WordPress plugin connects your website through the existing tabs: **Forms, SMTP, WooCommerce and Ads**. The wider Yournotify platform supports Email, SMS, WhatsApp, Voice, Calls, Rewards, Lead generation, Ads, Referrals, Automation and Attribution. These services are managed in your Yournotify account; availability depends on your plan and configuration.

**Forms**

Create forms from one table. Every form uses the same field builder and `[yournotify_form id="N"]` shortcode, replacing N with the form's saved ID.

Add, remove and arrange Text, Email, Telephone, International Telephone, Long text, Dropdown, Multiple Choices, Checkbox, Website URL, Number and Date fields. Set each field's label, placeholder, default value, required rule and enabled status. Dropdowns have their own options. Each form also has its own button text, success message and active or paused status.

All valid submissions are saved against their form and can be viewed in the form's Submissions section. Optionally select an existing Yournotify list to sync contacts, and/or a notification email address to receive submitted details. Forms that only store responses need neither. List syncing requires a mapped Email or Telephone field. Additional fields sync only through explicit contact or attribute mappings.

Connect your account under Forms > API Connection when using list sync. API credentials, list destinations and notification recipients stay on the server. Multiple forms can appear on the same page with independent submission state.

**SMTP**

Send WordPress email through smtp.yournotify.com using your Yournotify SMTP credentials and verified sender email.

**WooCommerce**

Connect your store's customer and order automation to Yournotify. Existing WooCommerce configuration remains available in its own tab.

**Publisher Ads**

Connect your website to the Yournotify publisher network using your property's public key and placement IDs. Choose automatic placements before or after articles, after page content, or before homepage content. For precise placement, insert the Yournotify Ad editor block or `[yournotify_ad placement="manual"]` shortcode.

Ads are optional and disabled until configured. Test mode is enabled by default and generates no advertiser charges or publisher earnings. Register your website in Yournotify, configure the corresponding placements, preview your pages, then disable test mode when you are ready for live delivery. Use a publisher public key, never a private account API key.

== External service ==

Yournotify is an external service. When a form has a List ID configured, the plugin verifies list access and sends its collected contact details and custom attributes to the Yournotify API to add or update the contact. Existing list memberships are preserved. A Yournotify account and API key are required for list sync. Account import notifications follow your Yournotify settings.

Forms store submitted values in your WordPress database. If a notification email is configured, the plugin sends the submitted values to that saved recipient using WordPress mail. Without list sync or a notification email, submissions stay in WordPress. SMTP sends WordPress email through Yournotify when enabled. WooCommerce integration sends customer and order information when configured.

Service: https://yournotify.com
Privacy policy: https://yournotify.com/privacy-policy

== Installation ==

1. Install and activate Yournotify from Plugins > Add New, or upload the plugin ZIP.
2. Open Yournotify > Forms > Add New Form.
3. Enter a name, then use Fields to design what you want to collect.
4. Optionally set a Yournotify List ID and/or notification email in Settings. Connect your API key under Forms > API Connection if you use list sync.
5. Create the form and copy its `[yournotify_form id="N"]` shortcode into a page, post, widget or Shortcode block.
6. Open that form's Submissions section to see collected responses.
7. Configure SMTP and WooCommerce in their respective tabs as needed.
8. To display publisher ads, create your website property and placements at https://web.yournotify.com/publisher/properties. Under Yournotify > Ads, enter the publisher public key and placement IDs, enable the required locations, then test before switching to live mode.

== Frequently Asked Questions ==

= Can I create different forms with different fields? =

Yes. Each form owns its fields, settings, destinations and submissions. You can use the same builder for enquiries, newsletter signups, applications, feedback or other information you want to collect.

= Do all forms need a List ID? =

No. A List ID is optional and is only used when you want to sync collected contacts to Yournotify. Require an Email or Telephone field for list sync. Other forms can collect any supported fields without either contact field.

= Is a Yournotify account required? =

Standalone forms can store submissions in WordPress without a Yournotify account. Contact syncing, Yournotify SMTP, connected WooCommerce automation and publisher ads require the corresponding Yournotify account configuration. Messaging and other paid platform services have their own usage charges and plan requirements.

= Can I control where ads appear? =

Yes. Use the automatic placement options, the Yournotify Ad editor block, or the `[yournotify_ad placement="manual"]` shortcode. Placements must match those configured for your publisher property. Test mode does not generate charges or earnings.

= How do plugin updates arrive? =

Releases are published to WordPress.org and delivered through WordPress's normal plugin update mechanism. Enable auto-updates under Plugins if you want WordPress to install future releases automatically. New releases may briefly await WordPress.org review before an update is offered.

= What changed for existing shortcodes? =

Version 2.3.0 removes `[yournotify_subscribe]` and `[yournotify_contact]`. Create saved forms and replace old embeds with the exact `[yournotify_form id="N"]` shortcode from each editor. There is no legacy shortcode alias, global default form, default list or automatic shortcode replacement. Missing, invalid and paused form IDs do not accept submissions. Refresh cached form pages after updating.

= What happens if delivery fails? =

The submission stays saved under its form. Administrators can inspect each delivery status in Submissions. Failed list-sync, notification and receipt operations have bounded scheduled retries. A saved submission is acknowledged without requiring the visitor to submit it again.

== Upgrade Notice ==

= 2.6.0 =
Live Chat settings move into the main settings tabs. Existing widget settings migrate automatically.


= 2.5.0 =
Back up your site before updating. Existing forms, IDs, shortcodes and submission history are preserved. Existing attribute mappings are retained explicitly; new fields sync only when mapped. Confirmation, receipts, appearance overrides and retention are optional. This release requires PHP 8.1 and WordPress 6.3.


= 2.4.0 =
Ads placements are optional and disabled until configured. Enter a publisher public key, never an account API key. Existing standalone Ads settings are retained; deactivate the standalone adapter to use the integrated blocks.


= 2.3.0 =
Breaking form change: replace `[yournotify_subscribe]` and `[yournotify_contact]` with saved `[yournotify_form id="N"]` forms. Legacy shortcodes and default-list routing are removed. Configure fields and optional destinations under Yournotify > Forms, then refresh cached pages.

== Changelog ==

= 2.6.5 =
* Use the Conversations customer entry points for embedded chat and tickets.

= 2.6.4 =
* Standardize the integration on the versioned Tickets SDK.

= 2.6.3 =
* Load the Support integration from the versioned Yournotify CDN.

= 2.6.2 =
* Prevent duplicate Live Chat launchers on pages containing a chat support embed.

= 2.6.1 =
* Independent Ticketing tab and support shortcode for embedded requests or a support button.
* Optional combined Live Chat and Ticketing entry point. Existing Live Chat activation is unchanged.

= 2.6.0 =
* Live Chat is now available in the main Yournotify settings tabs.
* Existing chat widget settings migrate automatically; conversations and widget IDs are retained.
* Uses the hosted Live Chat widget, including FAQs, history and WhatsApp handoff.


= 2.5.1 =
* Coordinate database upgrades across concurrent requests to avoid duplicate-index attempts during plugin updates.

= 2.5.0 =
* Shared forms: optional email confirmation, submitter receipts, international telephone and multiple-choice fields.
* Select existing lists and explicitly map contact fields and attributes. Existing saved mappings are preserved on upgrade.
* Independent delivery status and bounded retries; repeated browser requests reuse a saved submission.
* Appearance preview, WordPress form block, privacy export/erasure and optional submission retention.
* Stable form extension hooks preserve website-specific workflows during normal WordPress updates.
* Optional Live Chat integration. Requires PHP 8.1 and WordPress 6.3 or newer.


= 2.4.2 =
* Preserve existing publisher article and directory placements when switching from the standalone Ads plugin.
* Avoid inserting an additional automatic ad into content containing a manual ad.

= 2.4.1 =
* Validates the publisher public-key format before saving or rendering ads, preventing private credentials from being output if pasted into the public-key field.


= 2.4.0 =
* Adds the Ads settings tab, opt-in article/page/homepage placements, a dynamic editor block and shortcode.
* Uses the shared Yournotify publisher SDK for ad delivery, measurement and earnings. Test mode is enabled by default.
* Keeps existing Forms, SMTP and WooCommerce settings unchanged.


= 2.3.0 =
* Organize settings into Forms, SMTP and WooCommerce.
* Add one forms table and a shared field builder for every form.
* Support custom text, email, telephone, long-text, dropdown, checkbox, URL, number and date fields.
* Save per-form field rules, optional List IDs, notification recipients, button text and success messages.
* Store submissions per form with admin-only viewing and delivery status.
* Use only `[yournotify_form id="N"]`; remove both legacy form shortcodes and default-list fallback.
* Verify list subscriptions, preserve existing memberships, and keep routing settings server-side.
* Isolate nonces, validation and AJAX state for each form.
* Preserve published WooCommerce functionality and SMTP settings.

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

== Publisher Ads service ==

The optional Ads feature loads https://cdn.yournotify.com/ads/v1/sdk.js and connects to https://api.yournotify.com/ads/network/ for ad delivery and measurement. Requests include the publisher property/placement, page topics, browser connection information and view/click events. No subscriber fields or private account API key are supplied by this adapter. Anonymous visitor persistence is off unless enabled by the publisher with the necessary consent. Test mode creates no advertiser charges or publisher earnings.

Service: https://yournotify.com/
Privacy: https://yournotify.com/privacy-policy/
Terms: https://yournotify.com/terms/

== Enhanced forms ==
Use the Yournotify Form block or existing shortcode. Choose an existing contact list and map only the fields to sync. Email confirmation and submitter receipts are optional per form and use the selected required email field. Confirming an address does not itself establish marketing consent.

Submission history separates confirmation, list sync, internal notification and receipt status. Failed syncs and notifications have bounded scheduled retries; WordPress scheduled tasks must be running. Mail acceptance does not prove inbox delivery. Existing Yournotify account permissions, opt-outs and sender rules still apply.

Use Appearance to preview optional colour/width overrides. Retention is disabled by default (0); configured retention removes eligible old local submissions, not contacts in Yournotify. WordPress personal-data export and erasure tools include form submissions.

Live Chat is optional and loads the Yournotify widget only when enabled with a public widget ID. Settings remain managed in your Yournotify workspace.
