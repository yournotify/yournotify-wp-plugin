# Yournotify WordPress 2.5.0

Release scope: shared saved forms, optional email confirmation, receipts, international telephone and multiple-choice fields; explicit contact mappings, connected list selection, per-operation retry states, ordinary request deduplication, appearance preview, form block, privacy export/erasure and opt-in local retention. WebChat remains optional.

Existing IDs, shortcodes, settings, records and mappings are preserved. The migration is additive and does not downgrade newer schemas. New fields are not automatically added to contact attributes. Yournotify's API remains responsible for contact identity, subscription entitlements, suppression and sending. This release does not create a second campaign engine.

The pinned telephone library is namespaced by scripts/scope-phone-dependency.py to avoid collisions with other plugins. Upstream source and licences remain in the package. Run that script after any Composer install and before validating a release.

MarTech's account and directory logic remains in its theme/extensions. Its source-selection guard now accepts packages declaring shared forms API 1 and containing all required modules, rather than freezing the plugin to a custom fork. Its phone-region helper calls the plugin's public helper rather than the underlying library directly. The local preview transport flag is supplied by a site extension, not the public plugin.

## Verification before publication

- 35 shared release checks: explicit mapping, optional confirmation, separate receipt/notification states, failed-operation recovery, request reuse, conflicting payload rejection, concurrent worker exclusion, privacy export/erasure, international telephone normalization, schema preservation.
- 47 original saved-form checks; 33 unified form checks; 5 administrative checks.
- MarTech: 178 submission and verification checks; 31 account/access/privacy checks; 76 plan and invitation checks; existing receipt test.
- WordPress package installer replaced both original local installations with the release ZIP; shared and MarTech checks passed again after actual directory replacement.
- Browser JavaScript tests cover field editing, optional delivery settings, separate forms, duplicate-submit guard, errors and retries. Editor screens inspected from rendered WordPress HTML in headless Chrome.
- Existing Ads server tests, legacy placements, SDK lifecycle/remount tests and distribution checks passed.
- Test transports intercepted external HTTP and mail. No customer submissions or campaign messages were sent by these tests.

Production rollout uses the official WordPress.org package through WordPress's upgrader. Backups of the databases, installed Yournotify plugins and MU plugins were taken for all three sites before rollout. Live post-update checks must record the installed version, package checksum comparison, schema, required classes, saved forms, public pages and error logs. HTTP success alone is not evidence of inbox delivery.

Conditional fields, file uploads and expanded workflows remain outside this release.

## 2.5.1 migration concurrency patch

During the Doingsoon rollout, simultaneous initialization attempted the same unique indexes. The schema completed correctly, but the migration needs coordination before other installations update. Version 2.5.1 serializes migration work using a database advisory lock and rereads the schema version from the database after acquiring it. A local two-process test starts from version 5 with missing request-key storage and indexes: the first process completes the migration, the second issues no duplicate schema changes, and both observe version 6 and the required unique indexes. The 35 shared form checks also pass on the patch.
