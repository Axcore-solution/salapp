<?php

// Works with a normal `composer install` (autoload-dev maps Tests\) and with a production-style vendor/ that lacks dev autoload.
require __DIR__.'/../vendor/autoload.php';

spl_autoload_register(function (string $class) {
    if (str_starts_with($class, 'Tests\\')) {
        $file = __DIR__.'/'.str_replace('\\', '/', substr($class, 6)).'.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
