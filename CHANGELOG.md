# Changelog

## Next

- Added lowercase engagement namespaces, Voice, Lists, shared Contact events, Rewards, Loyalty, Referrals, reliability controls and contract tests.

## 2.3.0 — 2026-09-14

- Added saved subscriber forms with separate list IDs, stable `[yournotify_form id="1"]` shortcodes and create/edit/pause controls.
- Removed the legacy subscriber shortcode and all default-list fallback routing. Existing embeds must be updated.
- Added exactly three main tabs: Forms, SMTP and WooCommerce, with a forms table and Settings/Fields/Shortcode editor sections.
- Added per-form field labels, placeholders, ordering, visibility and required rules, including telephone-only forms.
- Retained the published 2.2.0 WooCommerce implementation and current contact enquiry controls.
- Removed API credentials from shortcode HTML and ignored browser-provided list/key overrides.
- Replaced the false-success fallback with verified API submission using additive list membership.
- Isolated form nonces, validation, submission state, success messages and errors when multiple forms share a page.
