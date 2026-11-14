<?php

require dirname(__DIR__, 4).'/vendor/autoload.php';

// Prefer this checkout over the SDK version installed in the host application's vendor directory.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Mmt\\TradingServiceSdk\\';
    if (str_starts_with($class, $prefix)) {
        $path = dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
        if (is_file($path)) {
            require $path;
        }
    }
}, prepend: true);
