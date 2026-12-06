<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/lastlink.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!isHttps()) { http_response_code(403); exit; }
$config = settings();
if (strlen($config['webhook_key']) < 32 || $config['lastlink_product'] === '') {
    http_response_code(503);
    exit;
}
if (!is_string($_GET['key'] ?? null) || !hash_equals($config['webhook_key'], $_GET['key'])) {
    http_response_code(403);
    exit;
}
$body = file_get_contents('php://input', false, null, 0, 131073);
if ($body === false || strlen($body) > 131072) {
    http_response_code(413);
    exit;
}
try {
    $event = json_decode($body,true,32,JSON_THROW_ON_ERROR);
    if (!is_array($event) || !is_string($event['Event'] ?? null)) throw new InvalidArgumentException();
    applyEvent($event,$config['lastlink_product']);
    http_response_code(204);
} catch (JsonException|InvalidArgumentException|TypeError|DateMalformedStringException $e) {
    http_response_code(400);
}
