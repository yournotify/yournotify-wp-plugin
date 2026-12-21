"""Run after composer install. Isolate the pinned phone library from other WP plugins."""
from pathlib import Path

root = Path(__file__).resolve().parents[1] / 'yournotify/trunk'
for path in (root / 'vendor/giggsey/libphonenumber-for-php-lite/src').rglob('*.php'):
    source = path.read_text()
    # The pinned lite library uses relative class references within this namespace.
    source=source.replace('libphonenumber\\', 'YournotifyVendor\\Phone\\')
    path.write_text(source.replace('namespace libphonenumber;', 'namespace YournotifyVendor\\Phone;'))
(root / 'vendor/autoload.php').write_text('''<?php
// Yournotify isolated dependency loader; see scripts/scope-phone-dependency.py.
spl_autoload_register(static function ($class) {
    foreach (['YournotifyVendor\\\\Phone\\\\' => '/giggsey/libphonenumber-for-php-lite/src/', 'Symfony\\\\Polyfill\\\\Mbstring\\\\' => '/symfony/polyfill-mbstring/'] as $prefix => $directory) {
        if (strncmp($class,$prefix,strlen($prefix))!==0) continue;
        $file=__DIR__.$directory.str_replace('\\\\','/',substr($class,strlen($prefix))).'.php';
        if (is_file($file)) require_once $file;
    }
});
require_once __DIR__.'/symfony/polyfill-mbstring/bootstrap.php';
''')
print('Phone library isolated under YournotifyVendor\\Phone; upstream licence retained.')
