<?php
/** Minimal PSR-4 style autoloader for LPSEO classes. */
namespace LPSEO;

if (!defined('ABSPATH')) { exit; }

spl_autoload_register(static function ($class) {
    $prefix = 'LPSEO\\';
    if (strpos($class, $prefix) !== 0) { return; }
    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($path)) { require_once $path; }
});
