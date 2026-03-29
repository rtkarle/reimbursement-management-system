<?php
/**
 * Simple PSR-4 autoloader for App\ namespace.
 * Maps App\Models\Foo → app/Models/Foo.php
 *     App\Services\Bar → app/Services/Bar.php
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $base   = __DIR__ . '/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;

    $relative = substr($class, strlen($prefix));
    $file     = $base . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) require_once $file;
});
