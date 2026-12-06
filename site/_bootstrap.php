<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store');

$location = __DIR__.'/_location.php';
$root = is_file($location) ? require $location : dirname(__DIR__);
if (!is_string($root) || !is_file($root.'/app/common.php') || !is_file($root.'/config/service.example.php')) {
    http_response_code(503);
    exit('GoBurn: instalação em preparação.');
}
define('GOBURN_ROOT', $root);
define('GOBURN_PUBLIC_ROOT', __DIR__);
require GOBURN_ROOT.'/app/common.php';
