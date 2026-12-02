"""Check the real WordPress update feed, not only the public download listing.

Exit 0: update is offered; 2: package exists but distribution is pending;
1: invalid input, unexpected metadata, or network failure.
"""
import argparse
import json
import re
import sys
import urllib.parse
import urllib.request


def offered_release(payload, expected):
    item = payload.get('plugins', {})
    item = item.get('yournotify/yournotify.php', {}) if isinstance(item, dict) else {}
    return (item.get('new_version') == expected and
            item.get('package') == f'https://downloads.wordpress.org/plugin/yournotify.{expected}.zip')


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('version')
    parser.add_argument('--installed', default='2.3.0')
    args = parser.parse_args()
    for value in (args.version, args.installed):
        if not re.fullmatch(r'\d+\.\d+\.\d+', value):
            parser.error('Versions must be major.minor.patch')
    if tuple(map(int,args.installed.split('.'))) >= tuple(map(int,args.version.split('.'))):
        parser.error('Installed version must precede the release')
    metadata_url = 'https://api.wordpress.org/plugins/info/1.2/?' + urllib.parse.urlencode({
        'action':'plugin_information', 'request[slug]':'yournotify'})
    with urllib.request.urlopen(metadata_url, timeout=30) as response:
        metadata = json.load(response)
    if metadata.get('version') != args.version:
        print(f"Directory reports {metadata.get('version')}; expected {args.version}.")
        return 2
    plugin = {'Name':'Yournotify WP Plugin', 'PluginURI':'https://yournotify.com',
              'Version':args.installed, 'Author':'Yournotify', 'AuthorURI':'https://yournotify.com',
              'TextDomain':'yournotify'}
    data = urllib.parse.urlencode({'plugins':json.dumps({'plugins':{'yournotify/yournotify.php':plugin},
        'active':['yournotify/yournotify.php']}), 'all':'true', 'locale':'["en_US"]', 'php_version':'8.2'}).encode()
    request = urllib.request.Request('https://api.wordpress.org/plugins/update-check/1.1/', data=data,
        headers={'User-Agent':'WordPress/7.1.5; https://yournotify.com/'})
    with urllib.request.urlopen(request, timeout=30) as response:
        payload = json.load(response)
    if offered_release(payload,args.version):
        print(f'AVAILABLE: WordPress offers {args.installed} -> {args.version} through its normal update service.')
        return 0
    print(f'PENDING: {args.version} is downloadable, but WordPress does not yet offer it to {args.installed} installations. '
          'Check release confirmation and the WordPress security-review hold. Do not treat ZIP availability as rollout completion.')
    return 2

if __name__ == '__main__':
    try:
        sys.exit(main())
    except (OSError,ValueError) as exc:
        print(f'Distribution check failed: {exc}',file=sys.stderr)
        sys.exit(1)
