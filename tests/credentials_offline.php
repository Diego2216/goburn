<?php
declare(strict_types=1);
require __DIR__.'/../app/member_auth.php';
function ck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
ck(!validMemberPassword(str_repeat('x',11)),'11 bytes rejected');
ck(validMemberPassword(str_repeat('x',12)),'12 bytes accepted');
ck(validMemberPassword(str_repeat('x',72)),'72 bytes accepted');
ck(!validMemberPassword(str_repeat('x',73)),'73 bytes rejected');
ck(!validMemberPassword(str_repeat('x',12)."\0"),'NUL rejected');
ck(validMemberPassword(str_repeat('é',6))&&!validMemberPassword(str_repeat('é',37)),'UTF-8 byte limits');
$p=newTemporaryPassword();$q=newTemporaryPassword();
ck(preg_match('/^[a-f0-9]{24}$/D',$p)===1&&validMemberPassword($p),'temporary format');
ck($p!==$q,'independent temporary credentials');
$h=password_hash($p,PASSWORD_DEFAULT);$h2=password_hash($p,PASSWORD_DEFAULT);
ck(password_verify($p,$h)&&!password_verify($q,$h),'password hash verification');
ck(strlen(credentialVersion($h))===64&&credentialVersion($h)!==credentialVersion($h2),'version changes after new hash');
ck(authenticateMember('invalid','short')===null,'invalid login stops before database');
ck(authenticateMember('invalid',str_repeat('x',12))===null,'invalid email stops before database');
ck(!memberSessionValid('fixture@example.invalid',''),'empty session version rejected');
ck(changeInitialPassword('fixture@example.invalid','version','short')===null,'invalid first password rejected');
ck(recoverAccountPassword('fixture@example.invalid','version','short')===null,'invalid recovery password rejected');
