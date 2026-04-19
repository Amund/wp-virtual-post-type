<?php
/**
 * Simple PSR-4 autoloader for testing without Composer.
 */

spl_autoload_register(function (string $class): void {
    // VirtualPostType namespace - source files
    $prefix = 'VirtualPostType\\';
    $base_dir = dirname(__DIR__) . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});
