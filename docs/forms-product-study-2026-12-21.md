# Yournotify WordPress forms: product and upgrade study

Date: 21 December 2026. Scope: source review of public 2.4.2 and the restored MarTech integration. This is a proposed implementation scope; no runtime or production changes were made for this study.

## Recommendation

Extend the existing Forms tab into a reusable form product. Publish common capabilities in the normal WordPress.org plugin, with a documented extension contract for site-specific behaviour. MarTech should consume that common implementation rather than maintain duplicate form classes inside an independently updated directory.

## Evidence from the current code

| Area | Public plugin | MarTech additions / conclusion |
|---|---|---|
| Forms | Saved forms, configurable fields, shortcode, pause, submissions inbox | Retain existing form IDs and embeds |
| Fields | Text, email, telephone, textarea, select, checkbox, URL, number, date | International telephone normalization and multiple choices are reusable |
| Contact sync | Existing list ID, additive contact import | Already targets an existing list; the form path does not create a list per submission |
| Mapping | All configured values other than name/email/telephone are automatically submitted as attributes | Replace with explicit mappings and server-enforced plan permissions; never silently change existing mappings during upgrade |
| Confirmation | No email ownership gate | Optional email confirmation before processing is reusable |
| Notifications | One administrator email, configurable subject, plain-text body | Branded email and separate submitter receipt are reusable |
| Recovery | Saves submission and records delivery failures; visitor receives an error after partial success | MarTech adds independent status checks and bounded list/receipt retries, but needs generalization and concurrency tests |
| Extensions | Limited public form hooks | MarTech supplies preparation, verification, delivery, and completion hooks used by its theme |
| Privacy | No form privacy exporter/eraser registration found | Add retention controls and WordPress privacy-tool support |

Relevant files: `yournotify/trunk/includes/class-yournotify-forms.php`, `class-yournotify-optin.php`, `class-yournotify-form-submissions.php`, and `includes/views/forms-admin.php`. MarTech reference: its restored `class-yournotify-form-verification.php`, `class-yournotify-form-receipts.php`, `class-yournotify-form-email.php`, and `class-yournotify-phone.php`.

## First release scope

1. List selector populated from the connected Yournotify account; explicit mapping to name, first name, last name, email, telephone, and permitted custom attributes. Collection-only forms remain possible.
2. Optional email confirmation, configurable confirmation/receipt content, international telephone fields, and multiple-choice fields. Email confirmation establishes control of an address; marketing consent must be recorded separately.
3. Save each submission once, then track contact sync, notification, receipt, and any automation handoff separately. A retry of a failed operation must not repeat successful operations.
4. A shared submission identifier, bounded retries, visible pending/failed/completed states, and manual retry of the failed operation. Do not describe mail acceptance as confirmed inbox delivery.
5. Basic appearance controls and live preview using existing site styling by default. Keep the shortcode; add a form-selection WordPress block without duplicating the rendering engine.
6. Stable extension hooks so MarTech's account access, directory approvals, claims, plan entitlements, and private routing can remain outside the public plugin.

Keep setup compact in the existing Forms area: Create/Edit with Fields, Appearance, and After submission sections, plus Preview and Save. Keep Submissions as a separate results view. Use WordPress-native controls, concise labels, and no mandatory setup wizard.

## Submission and delivery contract

Validate configured fields and restrictions → save submission → confirm email if required → sync mapped contact to the selected existing list → run configured notification/receipt actions and eligible Yournotify automation.

Contact identity, opt-outs, subscription permissions, sender approval, billing, and campaign delivery remain controlled by the existing Yournotify API. The plugin must not introduce a second campaign engine or bypass Listmonk. Explicitly configured re-consent must be distinguished from ordinary contact updates.

Store a submission snapshot and operation statuses locally, not a second CRM. Snapshot the selected destination and mapping so editing a form does not silently reroute an old queued submission. Use the current credential at execution time; do not persist API keys with submissions. Define how pauses, disabled actions, deletions, and revoked connections affect queued work.

Automatic network retries cannot guarantee exactly-once side effects by themselves: the API/automation endpoint must honor a stable operation identifier, or the worker must reconcile an uncertain response before retrying. This requires verification against current backend behaviour before release.

## Further work after the reliable core

Conditional fields and notification routing, reusable templates, and optional redirect confirmations. Implement rules server-side as well as in the browser. File uploads and more complex workflows should be separate increments with explicit storage limits and validation.

## Migration and release requirements

- Support both the public schema 3 and MarTech schema 5 with additive, checked migrations. Never reset a newer schema marker to an older value.
- Preserve existing IDs, shortcodes, fields, submissions, settings, and pending confirmations. Import existing mapping behaviour explicitly, then allow administrators to review it; do not silently drop fields.
- Remove MarTech-specific preview flags, account wording, fixed branding, and assumptions about a field literally named `email` from shared code. Provide a configurable recipient field and common transport hooks.
- Package and isolate required telephone-library dependencies; test on sites with other Composer-based plugins.
- Retain MarTech's update protection until the standard package and separate extension pass the upgrade tests together.
- Test the actual published-package replacement, not merely a source folder. Confirm unrelated SMTP, WooCommerce, Ads, and webchat behaviour remains intact.

## Acceptance scenarios

| Scenario | Required evidence |
|---|---|
| Newsletter | Confirmation and consent behave as configured; one contact/list membership; repeated confirmation does not repeat actions |
| Enquiry without sync | One local submission, correct internal notification and optional receipt, no contact API call |
| Registration with automation | Existing contact reused; same configured list; follow-up targets only that recipient |
| Partial failure | Failed receipt or sync retries without another successful email or duplicate automation |
| Concurrency and timeouts | Double-submit, competing workers, and lost API responses reconcile against stable operation IDs |
| Account restrictions | Free/inactive attribute restrictions and existing opt-outs are enforced by the API |
| MarTech upgrade | Sign-in, claims, plans, private requests, and pending confirmations survive package replacement |
| Public-site upgrade | Yournotify.com and Doingsoon settings, forms, SMTP and ads remain compatible |
| Hosting conditions | Cached forms, expired nonces, low-traffic scheduling, multisite and supported PHP/WordPress versions are covered |

## External references

- Gravity Forms treats conditional rules as applying to fields, confirmations, notifications, and integrations: https://www.gravityforms.com/feature/conditional-logic/
- WordPress provides plugin privacy export and erasure hooks: https://developer.wordpress.org/plugins/privacy/privacy-related-options-hooks-and-capabilities/
- Action Scheduler provides bounded background processing; it is a candidate to evaluate, not a dependency selected or installed by this study: https://actionscheduler.org/perf/
