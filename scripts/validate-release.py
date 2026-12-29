"""Fail before publishing if release metadata or the source package is inconsistent."""
import os
import re
import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
source = root / 'yournotify/trunk'
version = os.environ.get('RELEASE_VERSION', '')
assert re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+', version), 'Use a numeric major.minor.patch version'
header = (source / 'yournotify.php').read_text()
readme = (source / 'readme.txt').read_text()
assert re.search(r'^ \* Version: ' + re.escape(version) + r'\s*$', header, re.M), 'PHP version mismatch'
assert re.search(r'^Stable tag: ' + re.escape(version) + r'\s*$', readme, re.M), 'Stable tag mismatch'
assert f'= {version} =' in readme, 'Missing release notes'
manifest=json.loads((source/'forms-api.json').read_text())
assert manifest['api']==1 and manifest['version']==version, 'Forms API manifest mismatch'
for module in ['forms','optin','form-submissions','form-verification','form-receipts','form-email','form-tools','phone']:
    assert (source/'includes'/('class-yournotify-'+module+'.php')).is_file(), 'Missing required forms module: '+module
assert (source/'includes/livechat.php').is_file() and (source/'assets/js/livechat.js').is_file(), 'Missing Live Chat module'
assert not (source/'includes/webchat.php').exists() and not (source/'assets/js/webchat.js').exists(), 'Retired chat files in package'
assert (source/'vendor/autoload.php').is_file(), 'Missing packaged telephone dependency'
assert 'namespace YournotifyVendor\\Phone;' in (source/'vendor/giggsey/libphonenumber-for-php-lite/src/PhoneNumberUtil.php').read_text(), 'Run scripts/scope-phone-dependency.py after composer install'
for path in source.rglob('*'):

    assert not path.is_symlink(), f'Symlink in package: {path}'
    assert path.name not in {'.env', 'wp-config.php', '.DS_Store'}, f'Unexpected private/local file: {path}'
    assert '.git' not in path.parts and '.svn' not in path.parts, 'Repository metadata in package'
print(f'Release {version} metadata and source package validated.')
