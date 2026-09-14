# WordPress.org release

The published plugin is `yournotify` at https://wordpress.org/plugins/yournotify/.
SVN: https://plugins.svn.wordpress.org/yournotify/.
Source for the next release is `yournotify/trunk/`. Historical local tags are archival; never overwrite a published tag.

The old GitHub release workflow was a placeholder and had no configured SVN secrets. The release workflow now runs real SVN preparation/publishing through the pinned 10up action. It keeps existing WordPress.org assets and historical releases.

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
RELEASE_VERSION=2.3.0 python3 scripts/validate-release.py
find yournotify/trunk -name '*.php' -print0 | xargs -0 -n1 php -l
node --check yournotify/trunk/assets/js/frontend.js
node --check yournotify/trunk/assets/js/forms-admin.js
```

Integration tests intercept external requests and mail and roll back fixture data. Frontend tests in `tests/forms-frontend.cjs` use jsdom/jquery with a rendered two-form HTML fixture. No test should create real subscribers or send live messages.

## 2.3.0 upgrade

Only explicit saved-form subscriber shortcodes are supported. Replace `[yournotify_subscribe]` with `[yournotify_form id="N"]`. No default list or legacy fallback exists. New installs start without forms; existing saved forms retain their IDs and receive persisted field settings in schema version 2. The Yournotify website's theme, newsletter widget and post 6656 were explicitly migrated to Form #1 during site deployment; this site-specific migration is not part of the plugin upgrade.

The release incorporates published 2.2.0 WooCommerce functionality, which was missing from the old standalone bootstrap/settings files, and preserves the repository's newer API helper methods.
