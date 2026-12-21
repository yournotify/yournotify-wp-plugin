# WordPress.org release

The published plugin is `yournotify` at https://wordpress.org/plugins/yournotify/.
SVN: https://plugins.svn.wordpress.org/yournotify/.
Source for the next release is `yournotify/trunk/`. Historical local tags are archival; never overwrite a published tag.

The old GitHub release workflow was a placeholder and had no configured SVN secrets. Publishing access was restored on 14 September 2026; the `yournotify` committer username and SVN password are now configured in encrypted repository Actions secrets. The release workflow now runs real SVN preparation/publishing through the pinned 10up action. It keeps existing WordPress.org assets and historical releases.

## Publish

1. Set the version in `yournotify/trunk/yournotify.php` and `readme.txt`; add changelog and upgrade notes.
2. Run local checks below, commit and push the release source.
3. Run **Release to WordPress.org** from GitHub Actions with the matching version and `dry_run=true`. Review the SVN file changes and generated ZIP.
4. Configure repository Actions secrets `SVN_USERNAME` (WordPress.org committer username) and `SVN_PASSWORD` (WordPress.org SVN password) through GitHub Settings > Secrets and variables > Actions. Never commit credentials. WordPress.org account/password recovery must be completed by the account owner where required.
5. Run the same workflow on the verified commit with `dry_run=false` to commit `trunk` and `tags/VERSION` together.
6. If release confirmation is enabled, confirm the tagged release in the WordPress.org Release Management dashboard. Verify the public plugin API version and download ZIP before declaring publication complete.

Public verification endpoint:
`https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request%5Bslug%5D=yournotify`

## Local checks

Use the local WordPress site (home host must be 127.0.0.1). Mirror the candidate runtime into its plugin directory before running:

```sh
wp --path=/path/to/local/wordpress eval-file tests/forms-integration.php
wp --path=/path/to/local/wordpress eval-file tests/forms-admin.php
wp --path=/path/to/local/wordpress eval-file tests/forms-unified.php
RELEASE_VERSION=2.3.0 python3 scripts/validate-release.py
find yournotify/trunk -name '*.php' -print0 | xargs -0 -n1 php -l
node --check yournotify/trunk/assets/js/frontend.js
node --check yournotify/trunk/assets/js/forms-admin.js
```

Integration tests intercept external requests and mail and roll back fixture data. Frontend tests in `tests/forms-frontend.cjs` use jsdom/jquery with a rendered two-form HTML fixture. No test should create real subscribers or send live messages.

## 2.3.0 upgrade

Replace both `[yournotify_subscribe]` and `[yournotify_contact]` with saved `[yournotify_form id="N"]` embeds. Every form uses the same field builder. There is no type selector, default form, default list or legacy fallback. List syncing and notification email are optional. Schema version 3 preserves existing saved IDs, adds notification settings, and creates per-form submission storage. Historical contact tables stay in the database.

The Yournotify website has a separate migration at `wordpress/scripts/wp-migrate-unified-forms.php`. Its newsletter uses Form #1, website contact uses Form #2, partner pages use Forms #3–7, and existing generic contact embeds use Form #8. It migrates contact inbox history into the saved contact form. This site-specific migration is not shipped in the plugin.

The release incorporates published 2.2.0 WooCommerce functionality, which was missing from the old standalone bootstrap/settings files, and preserves the repository's newer API helper methods.

The selected 10up action revision includes dry-run support. An earlier action tag did not honor this input and stopped at missing credentials; it made no SVN commit. Always check the dry-run outcome before publishing.

## Verified publication: 2.3.0

Source commit `3306c8ffad64a806bb08c2e0e1e90e1b32917425` was published successfully by [Actions run 34893192060](https://github.com/yournotify/yournotify-wp-plugin/actions/runs/34893192060), producing SVN revision **3695882**. WordPress.org's page and plugin-information API report 2.3.0. All 33 files from the [public ZIP](https://downloads.wordpress.org/plugin/yournotify.2.3.0.zip) match that source commit byte-for-byte. ZIP SHA-256: `061aa87112b5f23557ec36f3d586f920c0207cc23aed4d9cd54c9e1cd22e2796`.

Both SVN secrets are configured. For the next release, reuse them and run the workflow after the version/source checks; credentials only need attention if WordPress.org rejects authentication. The plugin's release-confirmation setting was disabled at publication and was not changed.

## Shared forms 2.5.0

Run `python3 scripts/scope-phone-dependency.py` after Composer installs. `validate-release.py` checks the forms API manifest, required modules and isolated dependency. Keep `forms-api.json` and the entire bundled dependency in the SVN package. Run saved-form, shared-release, editor and MarTech compatibility tests before publishing. See `docs/forms-release-2.5.0.md`.

The MarTech-only integrity extension example is outside the distributed plugin. Its custom account logic must never be copied into the public plugin directory. Preserve the normal WordPress update path; the extension checks each unpacked candidate for the shared forms contract.
