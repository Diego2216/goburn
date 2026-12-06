<?php
declare(strict_types=1);

function checkoutReady(array $offer): bool
{
    require_once __DIR__.'/smtp.php';
    $url = $offer['checkout_url'];
    return smtpReady() && is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
        && parse_url($url, PHP_URL_SCHEME) === 'https'
        && parse_url($url, PHP_URL_HOST) === 'lastlink.com'
        && parse_url($url, PHP_URL_USER) === null
        && parse_url($url, PHP_URL_PASS) === null
        && $offer['plan_label'] !== ''
        && $offer['lastlink_product'] !== ''
        && strlen($offer['webhook_key']) >= 32
        && filter_var($offer['admin_email'], FILTER_VALIDATE_EMAIL)
        && filter_var($offer['mail_from'], FILTER_VALIDATE_EMAIL);
}

function settings(): array
{
    static $settings;
    return $settings ??= array_replace(require __DIR__.'/../config/service.example.php',
        is_file(__DIR__.'/../config/service.php') ? require __DIR__.'/../config/service.php' : []);
}

function database(): PDO
{
    static $db;
    if (!$db) {
        $path = __DIR__.'/../config/database.php';
        if (!is_file($path)) {
            throw new RuntimeException('Database unavailable');
        }
        $cfg = require $path;
        $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $db;
}

function query(string $sql, array $args = []): PDOStatement
{
    $stmt = database()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function memberRole(string $email): ?string
{
    if ($email === '') return null;
    if ($email === strtolower(trim(settings()['admin_email']))) return 'admin';
    return query('SELECT 1 FROM entitlements WHERE email=? AND active=1 LIMIT 1', [$email])->fetchColumn() ? 'member' : null;
}

function isHttps(): bool
{
    return in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')),['on','1'],true);
}

function webSession(): void
{
    if (!isHttps() && $_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(403);
        exit('Ative o HTTPS antes de enviar dados de acesso.');
    }
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true, 'secure'=>true, 'samesite'=>'Lax', 'path'=>'/']);
    session_name('GOBURNSESSID');
    session_start();
    if (!isHttps() && isset($_SESSION['email'])) { $_SESSION=[]; session_regenerate_id(true); }
    if (isset($_SESSION['email']) && time()-(int)($_SESSION['last_seen'] ?? 0)>7200) {
        $_SESSION=[];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['email'])) {
        require_once __DIR__.'/member_auth.php';
        if (memberRole($_SESSION['email'])!==($_SESSION['role']??null) || !memberSessionValid($_SESSION['email'],(string)($_SESSION['credential_version']??''))) {
            $_SESSION=[];session_regenerate_id(true);
        }
    }
    if (isset($_SESSION['email'])) $_SESSION['last_seen']=time();
    header('Cache-Control: no-store');
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Formulário expirado. Reabra a página.');
    }
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}

function go(string $path): never
{
    header('Location: '.$path, true, 303);
    exit;
}

function localDate(?string $value, string $format='d/m/Y H:i'): string {
    if (!$value) return 'Sem registro';
    return (new DateTimeImmutable($value,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format($format);
}
function motionControl(): string {
    return '<label class="motion-control">Intensidade visual<select id="motion-mode"><option value="lite">Lite</option><option value="performance" selected>Performance</option><option value="ultra">Ultra</option></select></label>';
}
function assetUrl(string $relative): string
{
    $file = GOBURN_PUBLIC_ROOT.'/'.$relative;
    $hash = is_file($file) ? hash_file('sha256', $file) : false;
    return h($relative.($hash !== false ? '?v='.substr($hash, 0, 16) : ''));
}

function brandHeader(): void
{
    echo '<a class="skip-link" href="#conteudo">Pular para o conteúdo</a><header class="top"><a class="brand" href="./" aria-label="GoBurn, início"><img src="'.assetUrl('assets/goburn.webp').'" alt="" width="38" height="38">GoBurn</a><nav aria-label="Principal"><a class="section-link" href="./#metodo">Como funciona</a><a class="section-link" href="./#amostra">Amostra</a><a class="section-link" href="./#perguntas">Perguntas</a><a class="access-link" href="'.(isset($_SESSION['email'])?(memberRole($_SESSION['email'])==='admin'?'gestao.php':'painel.php'):'login.php').'">'.(isset($_SESSION['email'])?'Minha conta':'Login') .'</a>'.(!isset($_SESSION['email'])?'<a class="access-link" href="login.php?mode=admin">Entrar na gestão</a>':'').'</nav></header>';
}

function page(string $title): void
{
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090909"><link rel="icon" href="'.assetUrl('assets/goburn.webp').'"><title>'.h($title).' | GoBurn</title><link rel="stylesheet" href="'.assetUrl('assets/tokens.css').'"><link rel="stylesheet" href="'.assetUrl('assets/site.css').'"><link rel="stylesheet" href="'.assetUrl('assets/motion.css').'"><script src="'.assetUrl('assets/motion.js').'" defer></script><script src="'.assetUrl('assets/ui.js').'" defer></script></head><body>';
    brandHeader();
    echo '<main class="inside" id="conteudo" tabindex="-1"><h1>'.h($title).'</h1>';
}

set_exception_handler(static function (Throwable $e): void {
    error_log('GoBurn: falha de processamento em '.basename($e->getFile()).' linha '.$e->getLine());
    http_response_code(503);
    echo 'Serviço temporariamente indisponível.';
});
