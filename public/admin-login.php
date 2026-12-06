<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require_once GOBURN_ROOT.'/app/smtp.php';
require_once GOBURN_ROOT.'/app/member_auth.php';
webSession();
$message='';$email='';$step=1;
$reset=$_SESSION['password_recovery']??null;
if (!is_array($reset)||($reset['expires']??0)<time()) { unset($_SESSION['password_recovery']);$reset=null; }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=is_string($_POST['action']??null)?$_POST['action']:'';
    $email=is_string($_POST['email']??null)?strtolower(trim($_POST['email'])):'';
    $valid=strlen($email)<=254 && filter_var($email,FILTER_VALIDATE_EMAIL);
    if ($action==='request') {
        unset($_SESSION['password_recovery']);$reset=null;
        $message='Se o e-mail estiver autorizado, você receberá um código para cadastrar uma nova senha.';
        if ($valid) $step=2;
        if (!smtpReady()) { $message='Recuperação por e-mail temporariamente indisponível. Procure o atendimento.'; $step=1; }
        elseif ($valid && memberRole($email)) {
            $code=bin2hex(random_bytes(5));$digest=hash('sha256',$code);
            $db=database();$db->beginTransaction();
            try {
                query("INSERT INTO login_codes(email,digest,issued_at) VALUES (?,'','2000-01-01') ON DUPLICATE KEY UPDATE email=VALUES(email)",[$email]);
                $issued=query('UPDATE login_codes SET digest=?,issued_at=UTC_TIMESTAMP(),attempts=0 WHERE email=? AND issued_at<=UTC_TIMESTAMP()-INTERVAL 1 MINUTE',[$digest,$email])->rowCount();
                $db->commit();
            } catch(Throwable $e) { if($db->inTransaction())$db->rollBack();throw $e; }
            if ($issued && !sendRecoveryCode($email,$code)) {
                query('UPDATE login_codes SET attempts=5 WHERE email=? AND digest=?',[$email,$digest]);
                error_log('GoBurn: falha no envio de recuperacao.');
            }
        }
    } elseif ($action==='verify') {
        $step=$valid?2:1;
        $message='Código inválido ou expirado.';
        $code=is_string($_POST['code']??null)?strtolower(trim($_POST['code'])):'';
        if ($valid && memberRole($email)) {
            $db=database();$db->beginTransaction();
            try {
                $digest=query('SELECT digest FROM login_codes WHERE email=? AND attempts<5 AND issued_at>UTC_TIMESTAMP()-INTERVAL 10 MINUTE FOR UPDATE',[$email])->fetchColumn();
                $ok=is_string($digest)&&hash_equals($digest,hash('sha256',$code));
                if ($ok) {
                    query('DELETE FROM login_codes WHERE email=?',[$email]);
                    $version=currentCredentialVersion($email);
                } elseif ($digest) query('UPDATE login_codes SET attempts=attempts+1 WHERE email=?',[$email]);
                $db->commit();
            } catch(Throwable $e) { if($db->inTransaction())$db->rollBack();throw $e; }
            if ($ok) {
                session_regenerate_id(true);
                $_SESSION=['password_recovery'=>['email'=>$email,'version'=>$version,'expires'=>time()+600],'csrf'=>bin2hex(random_bytes(32))];
                go('admin-login.php');
            }
        }
    } elseif ($action==='reset' && $reset) {
        $pass=is_string($_POST['password']??null)?$_POST['password']:'';
        $confirm=is_string($_POST['confirm']??null)?$_POST['confirm']:'';
        if ($pass!==$confirm || !validMemberPassword($pass)) $message='Use uma senha de 12 a 72 bytes e confirme-a.';
        else {
            $version=recoverAccountPassword($reset['email'],$reset['version'],$pass);
            if ($version) startMemberSession($reset['email'],$version);
            unset($_SESSION['password_recovery']);$reset=null;
            $message='Não foi possível atualizar a senha. Solicite um novo código.';
        }
    }
}
if ($reset) $step=3;
page('Cadastrar ou recuperar senha');
?>
<div class="login-layout"><section class="login-box"><p class="kicker">Segurança da conta</p><h2><?= $step===3?'Defina sua nova senha':($step===2?'Confira seu e-mail':'Confirme sua identidade') ?></h2>
<p><?= $step===3?'O código foi validado. A partir de agora você entrará com e-mail e senha.':($step===2?'Digite o código do e-mail “GoBurn - Recuperar senha”.':'Utilize este recurso apenas para cadastrar ou recuperar sua senha, não para o login diário.') ?></p>
<?php if($message): ?><p role="status"><?= h($message) ?></p><?php endif; ?>
<?php if(!isHttps()): ?><a class="button" href="https://goburn.com.br/admin-login.php">Abrir conexão segura</a>
<?php elseif($step===3): ?><form method="post"><?= csrf() ?><label>Nova senha<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><label>Confirmar senha<input name="confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><button class="btn--primary" name="action" value="reset">Salvar senha e entrar</button></form>
<?php elseif($step===2): ?><form method="post"><?= csrf() ?><input type="hidden" name="email" value="<?= h($email) ?>"><label>Código recebido<input name="code" autocomplete="one-time-code" maxlength="10" required></label><button class="btn--primary" name="action" value="verify">Validar código</button></form><form method="post" class="resend-form" data-cooldown="<?= ($action??'')==='request'?60:0 ?>"><?= csrf() ?><input type="hidden" name="email" value="<?= h($email) ?>"><button class="btn--secondary" name="action" value="request">Reenviar código</button><small aria-live="polite"></small></form>
<?php else: ?><form method="post"><?= csrf() ?><label>E-mail cadastrado<input name="email" type="email" autocomplete="email" required maxlength="254" value="<?= h($email) ?>"></label><button class="btn--primary" name="action" value="request">Receber código de recuperação</button></form><?php endif; ?>
<p><a href="login.php">Voltar ao login com senha</a></p></section></div></main></body></html>
