# Changelog

## Next

- Added lowercase engagement namespaces, Voice, Lists, shared Contact events, Rewards, Loyalty, Referrals, reliability controls and contract tests.

## 2.3.0 — 2026-09-14

- Added one shared form builder and `[yournotify_form id="N"]` shortcode for every form.
- Added the Forms table, per-form Settings/Fields/Shortcode/Submissions sections, and exactly three main tabs: Forms, SMTP, WooCommerce.
- Added custom fields, dropdown options, required/enabled flags, defaults and ordering.
- Made List ID and notification email optional, independent settings; store submissions under the selected form.
- Removed `[yournotify_subscribe]`, `[yournotify_contact]`, their old submission endpoints, and all default-list fallback routing. Existing embeds must be replaced.
- Kept credentials and destinations server-side; isolated validation, nonces and submission state across multiple forms.
- Confirmed list sync through additive contact import; saved custom attributes and preserved other memberships.
- Recorded delivery status and retained submissions when list sync or email delivery fails.
- Preserved published 2.2.0 WooCommerce support and existing SMTP configuration.
- Added a working WordPress.org publishing workflow with a dry-run mode and version checks.
