<?php

declare(strict_types=1);

use Campanella\Core\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Errors go to the server log, never to the visitor.
ini_set('display_errors', '0');

$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("The PHP packages are missing. Run: composer install\n");
}
require $root . '/vendor/autoload.php';

$request = Request::createFromGlobals();
new Kernel($root)->frontController()->handle($request)->prepare($request)->send();
