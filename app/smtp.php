<?php
declare(strict_types=1);

// The secret lives only in the hosting account, outside public_html and Git.
function smtpSettings(): ?array
{
    static $loaded=false, $settings=null;
    if ($loaded) return $settings;
    $loaded=true;
    $file = __DIR__.'/../config/smtp.php';
    if (!is_readable($file)) return null;
    $cfg = require $file;
    if (!is_array($cfg) || !is_string($cfg['password'] ?? null) || $cfg['password'] === '') return null;
    return $settings=['username'=>'serviceads@goburn.com.br','password'=>$cfg['password']];
}

function smtpReady(): bool
{
    return extension_loaded('curl') && in_array('smtps', curl_version()['protocols'] ?? [], true) && smtpSettings() !== null;
}

function loginEmailMessage(string $email, string $code, bool $test=false): string
{
    if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email) || !preg_match('/^[a-f0-9]{10}$/D',$code)) {
        throw new InvalidArgumentException('Mensagem invalida');
    }
    $boundary = 'goburn-'.bin2hex(random_bytes(16));
    $plain = "GoBurn\nSeu codigo de acesso: ".$code."\nValido por 10 minutos. Se nao solicitou, ignore esta mensagem. Nunca compartilhe seu codigo.";
    $html = '<!doctype html><html lang="pt-BR"><body style="margin:0;background:#090909;color:#ffffff;font-family:Arial,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:32px 16px"><table role="presentation" width="100%" style="max-width:520px;background:#171717;border:1px solid #383838;border-top:4px solid #fa1839;border-collapse:separate"><tr><td style="padding:32px"><p style="font-size:24px;font-weight:bold;margin:0;color:#fff"><span style="color:#fa1839">&#9889;</span> GoBurn</p><p style="color:#c6c6c6;font-size:12px;letter-spacing:1px;margin-top:8px">INTELIGÊNCIA DE ANÚNCIOS</p><h1 style="font-size:26px;color:#fff;margin:32px 0 12px">Seu acesso está a um passo.</h1><p style="color:#c6c6c6;line-height:1.6">Use o código abaixo para entrar na sua conta GoBurn.</p><div style="background:#090909;border:1px solid #fa1839;padding:18px 8px;text-align:center;font-family:monospace;font-size:28px;letter-spacing:3px;font-weight:bold;color:#fff">'.htmlspecialchars($code, ENT_QUOTES, 'UTF-8').'</div><p style="color:#c6c6c6;font-size:14px;line-height:1.6">Válido por 10 minutos. Nunca compartilhe seu código. Se você não solicitou este acesso, ignore esta mensagem.</p><p style="color:#9a9a9a;font-size:12px;border-top:1px solid #383838;padding-top:20px">GoBurn · Mensagem automática de segurança</p></td></tr></table></td></tr></table></body></html>';
    if ($test) {
        $plain = "GoBurn\nTeste SMTP concluido. Esta mensagem nao contem um codigo de acesso. Solicite o codigo pelo site.";
        $html = str_replace(
            ['Seu acesso está a um passo.','Use o código abaixo para entrar na sua conta GoBurn.',htmlspecialchars($code, ENT_QUOTES, 'UTF-8'),'Válido por 10 minutos. Nunca compartilhe seu código. Se você não solicitou este acesso, ignore esta mensagem.'],
            ['Teste de envio GoBurn','Esta mensagem confirma apenas a entrega do e-mail.','SMTP OK','Nenhum código de acesso foi gerado neste teste. Para entrar, solicite o código pelo site.'],
            $html
        );
    }
    $crlf = "\r\n";
    $headers = [
        'From: GoBurn <serviceads@goburn.com.br>',
        'To: <'.$email.'>',
        $test ? 'Subject: GoBurn - Teste SMTP' : 'Subject: Seu acesso GoBurn',
        'Date: '.gmdate('D, d M Y H:i:s').' +0000',
        'Message-ID: <'.bin2hex(random_bytes(16)).'@goburn.com.br>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="'.$boundary.'"',
    ];
    return implode($crlf,$headers).$crlf.$crlf
        .'--'.$boundary.$crlf.'Content-Type: text/plain; charset=UTF-8'.$crlf.'Content-Transfer-Encoding: quoted-printable'.$crlf.$crlf
        .quoted_printable_encode(str_replace("\n",$crlf,$plain)).$crlf
        .'--'.$boundary.$crlf.'Content-Type: text/html; charset=UTF-8'.$crlf.'Content-Transfer-Encoding: quoted-printable'.$crlf.$crlf
        .quoted_printable_encode($html).$crlf.'--'.$boundary.'--'.$crlf;
}

function sendLoginCode(string $email, string $code, bool $test=false): bool
{
    return sendGoBurnMessage($email,loginEmailMessage($email,$code,$test));
}

function sendGoBurnMessage(string $email,string $message): bool
{
    if (!smtpReady()) { error_log('GoBurn: SMTP nao configurado.'); return false; }
    $cfg = smtpSettings();
    $stream = fopen('php://temp','w+b');
    if (!$stream) return false;
    $curl = null;
    try {
        if (fwrite($stream,$message)!==strlen($message) || !rewind($stream)) return false;
        $curl = curl_init('smtps://email-ssl.com.br:465');
        if (!$curl) return false;
        if (!curl_setopt_array($curl,[
            CURLOPT_USERNAME=>$cfg['username'],
            CURLOPT_PASSWORD=>$cfg['password'],
            CURLOPT_USE_SSL=>CURLUSESSL_ALL,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_MAIL_FROM=>'<'.$cfg['username'].'>',
            CURLOPT_MAIL_RCPT=>['<'.$email.'>'],
            CURLOPT_UPLOAD=>true,
            CURLOPT_INFILE=>$stream,
            CURLOPT_INFILESIZE=>strlen($message),
            CURLOPT_CONNECTTIMEOUT=>8,
            CURLOPT_TIMEOUT=>20,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_VERBOSE=>false,
        ])) return false;
        $ok = curl_exec($curl);
        $response = (int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        $duration = (int)round(1000*(float)curl_getinfo($curl,CURLINFO_TOTAL_TIME));
        if ($ok===false || $response!==250) {
            error_log('GoBurn: falha SMTP; codigo '.curl_errno($curl).'/'.$response.'; tempo_ms='.$duration);
            return false;
        }
        error_log('GoBurn: SMTP aceito; tempo_ms='.$duration);
        return true;
    } catch (Throwable $error) {
        error_log('GoBurn: falha no transporte SMTP.');
        return false;
    } finally {
        if ($curl!==null) unset($curl);
        fclose($stream);
    }
}

function recoveryEmailMessage(string $email,string $code): string {
    return str_replace(
        ['Subject: Seu acesso GoBurn'],
        ['Subject: GoBurn - Recuperar senha'],
        loginEmailMessage($email,$code)
    );
}
function sendRecoveryCode(string $email,string $code): bool {
    return sendGoBurnMessage($email,recoveryEmailMessage($email,$code));
}
function credentialEmailMessage(string $email,string $password): string {
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||preg_match('/[\r\n]/',$email)||!preg_match('/^[a-f0-9]{24}$/D',$password)) throw new InvalidArgumentException('Credencial invalida');
    $boundary='goburn-'.bin2hex(random_bytes(16));$nl="\r\n";
    $plain="Bem-vindo a GoBurn!\nAcesse https://goburn.com.br/login.php\nLogin: ".$email."\nSenha temporaria: ".$password."\nValidade de 48 horas. Defina sua senha definitiva no primeiro acesso. Nao compartilhe suas credenciais.";
    $html='<html lang="pt-BR"><body style="background:#090909;color:#fff;font-family:Arial,sans-serif;padding:20px"><div style="max-width:520px;margin:auto;background:#171717;border-top:4px solid #fa1839;padding:28px"><h1>GoBurn</h1><h2>Seu acesso foi liberado</h2><p>Login: '.htmlspecialchars($email,ENT_QUOTES,'UTF-8').'</p><p>Senha temporária:</p><p style="font-family:monospace;overflow-wrap:anywhere;color:#fff;border:1px solid #fa1839;padding:12px">'.htmlspecialchars($password,ENT_QUOTES,'UTF-8').'</p><p><a style="color:#ff7589" href="https://goburn.com.br/login.php">Entrar na GoBurn</a></p><p>Válida por 48 horas. Defina sua senha definitiva no primeiro acesso. Não compartilhe suas credenciais.</p></div></body></html>';
    $headers=['From: GoBurn <serviceads@goburn.com.br>','To: <'.$email.'>','Subject: GoBurn - Seu login e senha','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <'.bin2hex(random_bytes(16)).'@goburn.com.br>','MIME-Version: 1.0','Content-Type: multipart/alternative; boundary="'.$boundary.'"'];
    return implode($nl,$headers).$nl.$nl.'--'.$boundary.$nl.'Content-Type: text/plain; charset=UTF-8'.$nl.'Content-Transfer-Encoding: quoted-printable'.$nl.$nl.quoted_printable_encode(str_replace("\n",$nl,$plain)).$nl.'--'.$boundary.$nl.'Content-Type: text/html; charset=UTF-8'.$nl.'Content-Transfer-Encoding: quoted-printable'.$nl.$nl.quoted_printable_encode($html).$nl.'--'.$boundary.'--'.$nl;
}
function sendMemberCredentials(string $email,string $password): bool {
    return sendGoBurnMessage($email,credentialEmailMessage($email,$password));
}
