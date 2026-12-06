<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require_once GOBURN_ROOT.'/app/member_auth.php';
webSession();
$message=''; $email='';
$pending=$_SESSION['pending_member']??null;
if (!is_array($pending) || ($pending['expires']??0)<time()) { unset($_SESSION['pending_member']); $pending=null; }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=is_string($_POST['action']??null)?$_POST['action']:'';
    if ($action==='logout') {
        $_SESSION=[];
        $params=session_get_cookie_params();
        setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$params['path'],'domain'=>$params['domain'],'secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
        session_destroy();go('./');
    }
    if ($action==='cancel') { unset($_SESSION['pending_member']);go('login.php'); }
    if ($action==='login') {
        $email=is_string($_POST['email']??null)?strtolower(trim($_POST['email'])):'';
        $password=is_string($_POST['password']??null)?$_POST['password']:'';
        $limit=$_SESSION['member_login_limit']??['count'=>0,'until'=>0];
        if ($limit['until']<=time()) $limit=['count'=>0,'until'=>time()+900];
        $limit['count']++;
        $_SESSION['member_login_limit']=$limit;
        $result=$limit['count']<=10?authenticateMember($email,$password):null;
        if ($result) {
            if (!$result['must_change']) startMemberSession($email,$result['version']);
            session_regenerate_id(true);
            $_SESSION=['pending_member'=>['email'=>$email,'version'=>$result['version'],'expires'=>time()+600],'csrf'=>bin2hex(random_bytes(32))];
            go('login.php');
        }
        $message='Não foi possível entrar. Confira seu login e senha ou solicite um novo acesso ao suporte pelo WhatsApp.';
    }
    if ($action==='change' && $pending) {
        $password=is_string($_POST['password']??null)?$_POST['password']:'';
        $confirm=is_string($_POST['confirm']??null)?$_POST['confirm']:'';
        if ($password!==$confirm || !validMemberPassword($password)) $message='Use de 12 a 72 bytes e confirme a mesma senha.';
        else {
            $version=changeInitialPassword($pending['email'],$pending['version'],$password);
            if ($version) startMemberSession($pending['email'],$version);
            $message='Não foi possível alterar. Escolha uma senha diferente da temporária ou solicite novo acesso.';
        }
    }
}
if (isset($_SESSION['email'])) go('painel.php');
page('Login');
?>
<div class="login-layout"><section class="login-box">
<p class="kicker">Acesso do assinante</p>
<h2><?= $pending?'Crie sua senha definitiva':'Entre na sua conta' ?></h2>
<p><?= $pending?'Por segurança, substitua a senha temporária enviada pelo WhatsApp.':'Use o e-mail da assinatura e a senha recebida pelo WhatsApp.' ?></p>
<?php if($message): ?><p role="alert"><?= h($message) ?></p><?php endif; ?>
<?php if(!isHttps()): ?><p class="login-security">Acesse somente pela conexão segura.</p><a class="button btn--secondary" href="https://goburn.com.br/login.php">Abrir acesso seguro</a>
<?php elseif($pending): ?><form method="post"><?= csrf() ?><label>Nova senha<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><label>Confirmar senha<input type="password" name="confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label><button class="btn--primary" name="action" value="change">Salvar e entrar</button></form><form method="post"><?= csrf() ?><button class="btn--ghost" name="action" value="cancel">Cancelar</button></form>
<?php else: ?><form method="post"><?= csrf() ?><label>Login (e-mail)<input type="email" name="email" autocomplete="username" required maxlength="254" value="<?= h($email) ?>"></label><label>Senha<input type="password" name="password" autocomplete="current-password" required maxlength="72"></label><button class="btn--primary" name="action" value="login">Entrar</button></form>
<p class="login-help">Esqueceu a senha? Solicite a redefinição pelo canal de atendimento no WhatsApp. Nunca compartilhe sua senha definitiva.</p><?php endif; ?>
<a href="admin-login.php">Entrar na gestão</a>
</section></div></main></body></html>
