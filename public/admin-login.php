<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require_once GOBURN_ROOT.'/app/smtp.php';
webSession();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$params['path'],
                'domain'=>$params['domain'],'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax']);
        }
        session_destroy();
        go('./');
    }
    $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
    $valid = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL);
    if ($action === 'request') {
        $message = 'Se o e-mail tiver acesso, você receberá um código válido por dez minutos.';
        if (!smtpReady()) { $message='Envio de códigos temporariamente indisponível.'; $valid=false; }
        if ($valid && memberRole($email)==='admin') {
            $code = bin2hex(random_bytes(5));
            $digest = hash('sha256', $code);
            $db = database();
            $db->beginTransaction();
            query("INSERT INTO login_codes (email,digest,issued_at) VALUES (?, '', '2000-01-01') ON DUPLICATE KEY UPDATE email=VALUES(email)", [$email]);
            $issued = query('UPDATE login_codes SET digest=?,issued_at=UTC_TIMESTAMP(),attempts=0 WHERE email=? AND issued_at <= UTC_TIMESTAMP() - INTERVAL 1 MINUTE', [$digest,$email])->rowCount();
            $db->commit();
            if ($issued) {
                if (!sendLoginCode($email,$code)) {
                    query('UPDATE login_codes SET attempts=5 WHERE email=? AND digest=?', [$email,$digest]);
                    error_log('GoBurn OTP: envio falhou; codigo invalidado.');
                } else {
                    error_log('GoBurn OTP: mensagem aceita pelo SMTP.');
                }
            } else {
                error_log('GoBurn OTP: reenvio bloqueado pelo intervalo minimo.');
            }
        }
    } elseif ($action === 'verify') {
        $message = 'Código inválido ou expirado.';
        if ($valid && memberRole($email)==='admin') {
            $db = database();
            $db->beginTransaction();
            $row = query('SELECT digest FROM login_codes WHERE email=? AND attempts < 5 AND issued_at > UTC_TIMESTAMP() - INTERVAL 10 MINUTE FOR UPDATE', [$email])->fetchColumn();
            $success = $row && hash_equals($row, hash('sha256', strtolower(trim((string)($_POST['code'] ?? '')))));
            if ($success) query('DELETE FROM login_codes WHERE email=?', [$email]);
            elseif ($row) query('UPDATE login_codes SET attempts=attempts+1 WHERE email=?', [$email]);
            $db->commit();
            if ($success && memberRole($email)==='admin') {
                session_regenerate_id(true);
                $_SESSION['email'] = $email;
                $_SESSION['last_seen'] = time();
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                go('gestao.php');
            }
        }
    }
}
page('Entrar na gestão');
$step=isset($action)&&in_array($action,['request','verify'],true)&&!empty($valid)?2:1;
?>
<div class="login-layout"><section class="login-box"><p class="kicker">Acesso administrativo</p><h2><?= $step===2?'Confira seu e-mail':'Informe seu e-mail' ?></h2>
<p><?= $step===2?'Digite o código mais recente do e-mail “Seu acesso GoBurn”.':'Use o e-mail administrativo autorizado.' ?></p>
<?php if($message): ?><p role="status"><?= h($message) ?></p><?php endif; ?>
<?php if(!isHttps()): ?><p class="login-security" role="status">O acesso seguro ainda está em configuração. Nenhum código deve ser solicitado por HTTP.</p><a class="button btn--secondary" href="https://goburn.com.br/admin-login.php">Abrir acesso seguro</a>
<?php elseif($step===1): ?><form method="post"><?= csrf() ?><label>E-mail administrativo<input type="email" name="email" autocomplete="email" required value="<?= h($email ?? '') ?>"></label><button class="btn--primary" name="action" value="request">Receber código</button></form>
<?php else: ?><p class="login-email"><?= h($email) ?></p><form method="post"><?= csrf() ?><input type="hidden" name="email" value="<?= h($email) ?>"><label>Código recebido<input name="code" autocomplete="one-time-code" maxlength="10" required autocapitalize="none" spellcheck="false"></label><button class="btn--primary" name="action" value="verify">Entrar</button></form>
<form method="post" class="resend-form" data-cooldown="<?= $action==='request'?60:0 ?>"><?= csrf() ?><input type="hidden" name="email" value="<?= h($email) ?>"><button class="btn--secondary" name="action" value="request">Reenviar código</button><small aria-live="polite"></small></form><a href="admin-login.php">Usar outro e-mail</a><?php endif; ?>
<p class="login-help">Não recebeu? Confira a pasta de spam. Somente o último código solicitado pelo site é válido por dez minutos. E-mails de teste SMTP não permitem acesso.</p></section></div>
</main></body></html>
