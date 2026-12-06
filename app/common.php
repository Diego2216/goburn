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
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf']))) {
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

function page(string $title, bool $workspace=false): void
{
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090909"><link rel="icon" href="'.assetUrl('assets/goburn.webp').'"><title>'.h($title).' | GoBurn</title><link rel="stylesheet" href="'.assetUrl('assets/tokens.css').'"><link rel="stylesheet" href="'.assetUrl('assets/site.css').'"><link rel="stylesheet" href="'.assetUrl('assets/motion.css').'"><script src="'.assetUrl('assets/motion.js').'" defer></script><script src="'.assetUrl('assets/ui.js').'" defer></script></head><body>';
    brandHeader();
    echo '<main class="inside'.($workspace?' workspace':'').'" id="conteudo" tabindex="-1"><h1>'.h($title).'</h1>';
}

set_exception_handler(static function (Throwable $e): void {
    error_log('GoBurn: falha de processamento em '.basename($e->getFile()).' linha '.$e->getLine());
    http_response_code(503);
    echo 'Serviço temporariamente indisponível.';
});

/** Shared admin navigation: do not render for an unauthorized account. */
function adminMenu(): array {
    return [
      'overview'=>['gestao.php','Visão geral','dashboard'],
      'members'=>['gestao.php?view=members','Assinantes','users'],
      'curation'=>['admin.php','Curadoria e ofertas','book'],
      'advertisers'=>['anunciantes.php','Anunciantes','target'],
      'history'=>['historico.php','Registrar contagens','chart'],
      'import'=>['importar.php','Importar CSV','upload'],
      'integrations'=>['integracoes.php','Integrações','target'],
      'catalog'=>['painel.php','Central do assinante','grid'],
    ];
}
function workspaceIcon(string $key): string {
    $paths=[
      'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
      'users'=>'<circle cx="9" cy="7" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M16 4a3 3 0 0 1 0 6m5 10v-3a5 5 0 0 0-4-5"/>',
      'book'=>'<path d="M4 4h12a3 3 0 0 1 3 3v13H7a3 3 0 0 1-3-3zM4 16h15M8 8h7m-7 4h7"/>',
      'target'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
      'chart'=>'<path d="M3 3v18h18M6 15l5-6 4 3 6-7"/>',
      'upload'=>'<path d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/>',
      'grid'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 9v12"/>',
      'logout'=>'<path d="M10 4H4v16h6m4-13 5 5-5 5m5-5H9"/>',
      'empty'=>'<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8m-8 4h5"/>',
    ];
    return '<svg class="workspace-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.($paths[$key]??$paths['grid']).'</svg>';
}
function requireAdmin(): void {
    $role=memberRole($_SESSION['email']??'');
    if (!$role) go('login.php?mode=admin');
    if ($role!=='admin') {
        http_response_code(403);page('Acesso restrito');
        echo '<section class="intel-panel"><h2>Área exclusiva da administração</h2><p>Seu perfil não possui acesso a esta área.</p><a class="button btn--secondary" href="painel.php">Voltar à central</a></section></main></body></html>';
        exit;
    }
}
function workspaceStart(string $active): void {
    echo '<div class="intel-shell workspace-shell"><aside class="intel-nav workspace-nav" aria-label="Administração"><p class="kicker">Administração</p>';
    foreach(adminMenu() as $key=>[$url,$label,$icon]){
        $selected=$active===$key;
        echo '<a'.($selected?' class="current" aria-current="page"':'').' href="'.h($url).'">'.workspaceIcon($icon).'<span>'.h($label).'</span></a>';
    }
    echo '<div class="workspace-nav-divider"></div><form method="post" action="login.php">'.csrf().'<button class="btn--ghost" name="action" value="logout">'.workspaceIcon('logout').' Sair</button></form></aside><div class="intel-content workspace-content">';
}
function workspaceEnd(): void { echo '</div></div>'; }
function workspaceEmpty(string $title,string $description,string $href='',string $action=''): void {
    echo '<div class="workspace-empty">'.workspaceIcon('empty').'<h3>'.h($title).'</h3><p>'.h($description).'</p>';
    if($href!=='' && $action!=='')echo '<a class="button btn--secondary" href="'.h($href).'">'.h($action).'</a>';
    echo '</div>';
}
