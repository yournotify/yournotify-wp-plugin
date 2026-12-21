<?php
// Yournotify isolated dependency loader; see scripts/scope-phone-dependency.py.
spl_autoload_register(static function ($class) {
    foreach (['YournotifyVendor\\Phone\\' => '/giggsey/libphonenumber-for-php-lite/src/', 'Symfony\\Polyfill\\Mbstring\\' => '/symfony/polyfill-mbstring/'] as $prefix => $directory) {
        if (strncmp($class,$prefix,strlen($prefix))!==0) continue;
        $file=__DIR__.$directory.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
        if (is_file($file)) require_once $file;
    }
});
require_once __DIR__.'/symfony/polyfill-mbstring/bootstrap.php';
