<?php
declare(strict_types=1);
require __DIR__.'/../app/smtp.php';
function ck(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function reject(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException){ck(true,$label);return;}throw new LogicException($label);}
$email='editor@example.invalid';$code='012345abcd';$pass=str_repeat('a',24);
$m=loginEmailMessage($email,$code);$decoded=quoted_printable_decode($m);
ck(str_contains($m,'multipart/alternative')&&str_contains($m,'From: GoBurn <serviceads@goburn.com.br>'),'MIME and sender');
ck(str_contains($decoded,$code)&&str_contains($m,'To: <'.$email.'>'),'code and recipient');
ck(str_contains($decoded,'10 minutos'),'recovery validity');
$r=recoveryEmailMessage($email,$code);
ck(str_contains($r,'Subject: GoBurn - Recuperar senha'),'recovery subject');
$t=quoted_printable_decode(loginEmailMessage($email,$code,true));
ck(!str_contains($t,$code)&&str_contains($t,'SMTP OK'),'test email contains no valid code');
$w=quoted_printable_decode(credentialEmailMessage($email,$pass));
ck(str_contains($w,'Subject: GoBurn - Seu login e senha')&&str_contains($w,$pass),'welcome template');
ck(str_contains($w,'48 horas')&&str_contains($w,'https://goburn.com.br/login.php'),'temporary validity and login link');
reject(static fn()=>loginEmailMessage($email,'wrong'),'bad code rejected');
reject(static fn()=>loginEmailMessage("editor@example.invalid\r\nBcc: other@example.invalid",$code),'header injection blocked');
reject(static fn()=>credentialEmailMessage($email,'short'),'bad temporary password rejected');
reject(static fn()=>credentialEmailMessage("editor@example.invalid\r\nBcc: other@example.invalid",$pass),'welcome header injection blocked');
ck(smtpSettings()===null&&!smtpReady(),'no production config in fixture');
