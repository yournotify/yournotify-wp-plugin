# Yournotify WordPress Plugin

Official WordPress plugin for Yournotify.

Current capabilities:
- subscribe contacts to Yournotify lists
- send email campaigns through the current `campaigns/email` API
- send SMS campaigns through the current `campaigns/sms` API
- use bearer API-key auth against `api.yournotify.com`
- WooCommerce, automation, drip, and contact form integrations via the current API surface
- WooCommerce Contact identification and `order.completed` events through the shared Automation, Loyalty, Referral and Reward gateway
- Voice delivery and complete List creation/update/deletion helpers

## Structure

- `yournotify/trunk` contains the current plugin source
- `yournotify/tags` contains historical packaged releases

## Notes

This repo has been normalized to use the current Yournotify API instead of deprecated `/send-email` and `/send-sms` endpoints.

## Forms (2.3.0)

Main tabs: **Forms**, **SMTP**, **WooCommerce**. Forms opens to a table; every form uses the same builder with **Settings**, **Fields**, **Shortcode** and **Submissions** sections. There is no form-type selector or separate contact-form path.

```
[yournotify_form id="1"]
```

Use the generated ID. Add, remove and arrange custom text, email, telephone, textarea, dropdown, checkbox, URL, number and date fields. Each form owns its labels, placeholders, defaults, dropdown options, required/enabled flags and submitted values.

All submissions are stored per form. List ID and notification email are independent, optional settings. List syncing requires an enabled, required email or telephone field, while collection-only forms can use arbitrary fields. Submitted routing overrides are ignored. Explicitly mapped custom fields sync as contact attributes; additive import preserves existing list memberships. API credentials and notification recipients stay server-side. Delivery states and bounded retries are tracked in the form's inbox.

**Upgrade:** both `[yournotify_subscribe]` and `[yournotify_contact]` are removed. Replace old embeds with saved-form shortcodes. No default form, default list or legacy fallback exists. New installs start with an empty forms table. Schema version 3 preserves saved IDs and adds notification settings and per-form submission storage. Historical contact tables are retained in the database, but their shortcode and old endpoints are removed. Refresh cached form pages after upgrading.

Release and validation commands are in `examples/deployment-notes.md`. Tests intercept external HTTP/mail and roll back fixture data. The Yournotify website migration is maintained separately in its WordPress repository.

### Verify distribution after publishing

Run `python3 scripts/check-distribution.py 2.4.1 --installed 2.3.0`.
This calls WordPress.org's normal plugin update service. Exit 2 means distribution
is pending even if the plugin page and ZIP already show the new version.
WordPress's security-review hold can delay the update feed for up to six hours;
release confirmation, when enabled, is also required. Do not replace this with a
custom updater or ask all users to upload ZIPs. Recheck the same command after the
hold. Existing sites receive the update through their normal WordPress checks;
automatic installation follows each site's auto-update setting.

Reference: https://make.wordpress.org/performance/handbook/performance-lab/releasing-the-plugin/#review-and-test-the-deployment

### Listing artwork and copy

The `Update WordPress.org listing` workflow publishes only directory assets and the readme for the current stable release. It does not change executable plugin files or bump the version. WordPress.org reads listing copy from the stable tag, so the metadata action updates that readme as well as trunk.

The editable cover is `design/wordpress-cover.svg`; directory JPGs are supplied at 772×250 and 1544×500. It follows the website and November 2026 social-cover pattern: Arial, #6e24ff purple, the original logo, white headline and restrained diagonal shapes.
