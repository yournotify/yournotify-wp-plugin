=== Yournotify ===
Contributors: yournotify
Tags: email, newsletter, widget, yournotify, wordpress, form, plugin, woocommerce, smtp
Requires at least: 4.6
Tested up to: 6.8
Stable tag: 1.1.2
License: GPLv3 or later

Yournotify WP plugin with integration for WooCommerce and features to support SMTP, drip campaigns, and more for email & SMS marketing.

== Description ==

This plugin registers a custom WordPress widget called **Yournotify**. This widget will allow you to connect to your Yournotify account with your API key and you will be able to select the list you want your visitors to subscribe to.

You can also setup integration with your WooCommerce store to capture customers details and sync them directly to account on Yournotify. Works for order confirmation, pending order, uncompleted order with drip campaign feature.

This widget can be used for all sorts of things, like: newsletter, lead capture, email sequence, and much more!

The Widget will output an email and telephone input field and a submit button, that's all you need to capture your visitor's email address and telephone. Main idea behind this plugin is that's easy and simple to use.

You can also use this plugin as your SMTP to process all your communication via Yournotify SMTP Server.

== External service ==

• This plugin uses external service (https://yournotify.com) via AJAX to pull your contact list, we use these data to populate your admin list selection for your newsletter subscribers.
• The link to the external service: https://yournotify.com
• The link to our data privacy policy page with information what we use your data for: https://yournotify.com/privacy-policy

== Installation ==

**From your WordPress dashboard**

1. Visit 'Plugins > Add New',
2. Search for 'Yournotify' and install the plugin,
3. Activate 'Yournotify' from your Plugins page.

**From WordPress.org**

1. Download 'Yournotify'.
2. Upload the 'yournotify' directory to your '/wp-content/plugins/' directory, using your favorite method (ftp, sftp, scp, etc...)
3. Activate 'Yournotify' from your Plugins page.

**Once the plugin is activated you will find the widget (Yournotify) in Appearance -> Widgets or in your page builder, if it supports widgets**

== Frequently Asked Questions ==

= How do I disable the default widget form styles? =

You can do that easily with a help of custom WP filter. Please add this code to your theme:

`add_filter( 'yournotify/disable_frontend_styles', '__return_true' );`

= Does this plugin support shortcode? =

Yes. You can use the following on any page or post:

`[yournotify_optin_form]`


== Screenshots ==

1. Widget settings
2. Widget frontend with basic design
3. Widget frontend with styled design

== Changelog ==

*Release Date - 23 May 2022*

* Initial release!

*Updated Date - 17 Feburary 2025*

* New version!

= 1.1.0 =
* New: API (HTTPS) delivery mode with JSON payload to /campaigns/email
* New: Delivery Mode toggle (API / SMTP) + optional fallback
* New: Email Logs page and delivery webhook (HMAC)
* New: Templates CPT + header X-YN-Template
* New: API & SMTP “Send Test” tools in Settings

= 1.1.1 =
* New: Tabbed settings UI (API / SMTP / Tests / Subscriber Form)
* Tweak: Keeps logs & templates as separate submenu pages