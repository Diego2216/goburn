<?php
declare(strict_types=1);
// Run only against the isolated integration database, never production.
require __DIR__.'/../app/common.php';
require __DIR__.'/../app/member_auth.php';
require __DIR__.'/../app/lastlink.php';
restore_exception_handler();
if (PHP_SAPI!=='cli' || database()->query('SELECT DATABASE()')->fetchColumn()!=='goburn_test') throw new RuntimeException('Somente banco isolado goburn_test');
function verify(bool $ok,string $reason): void { if(!$ok) throw new RuntimeException($reason);echo "[OK] $reason\n"; }
$id='test-'.bin2hex(random_bytes(12));$email=$id.'@example.invalid';$product='test-product';
$start=['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>['Product'=>['Id'=>$product],'Member'=>['Email'=>$email],'SubscriptionId'=>$id,'AccessType'=>'Subscription','AccessStartedAt'=>'2026-11-01T09:00:00.1234567Z']];
$end=$start;$end['Event']='Product_Access_Ended';$end['Data']['AccessEndedAt']='2026-11-01T09:00:00.1234568Z';
try {
    verify(issueFirstMemberPassword($email)===null,'Nao emitir credencial sem acesso');
    verify(applyEvent(array_replace($start,['IsTest'=>true]),$product)===null,'Evento de teste nao libera acesso');
    verify(applyEvent($start,'different-product')===null,'Outro produto nao libera acesso');
    verify(applyEvent($start,$product)===$email,'Inicio de acesso aceito');
    $temp=issueFirstMemberPassword($email);
    verify(is_string($temp)&&strlen($temp)===24,'Primeira senha temporaria');
    verify(issueFirstMemberPassword($email)===null,'Segunda emissao automatica bloqueada');
    applyEvent($start,$product);
    verify(issueFirstMemberPassword($email)===null,'Evento duplicado preserva senha');
    $a=authenticateMember($email,$temp);
    verify(is_array($a)&&$a['must_change'],'Primeiro login exige troca');
    verify(!memberSessionValid($email,$a['version']),'Senha temporaria nao libera sessao definitiva');
    $new=bin2hex(random_bytes(12));
    $version=changeInitialPassword($email,$a['version'],$new);
    verify(is_string($version)&&memberSessionValid($email,$version),'Troca e sessao definitiva');
    verify(authenticateMember($email,$temp)===null,'Senha temporaria anterior invalida');
    verify(authenticateMember($email,$new)['must_change']===false,'Segundo login sem codigo');
    $renew=$start;$renew['Data']['AccessStartedAt']='2026-11-02T09:00:00Z';
    verify(applyEvent($renew,$product)===$email&&issueFirstMemberPassword($email)===null,'Renovacao preserva senha');
    $end['Data']['AccessEndedAt']='2026-11-03T09:00:00Z';
    applyEvent($end,$product);
    verify(!memberSessionValid($email,$version)&&authenticateMember($email,$new)===null,'Revogacao bloqueia login e sessao');
    applyEvent($start,$product);
    verify(memberRole($email)===null,'Evento antigo nao reativa acesso');
    $start['Data']['AccessStartedAt']='2026-11-04T09:00:00Z';applyEvent($start,$product);
    $replacement=issueMemberPassword($email);
    verify(is_string($replacement)&&!memberSessionValid($email,$version),'Redefinicao invalida sessao anterior');
    for($i=0;$i<5;$i++)verify(authenticateMember($email,'incorreta-123456')===null,'Tentativa incorreta');
    verify(authenticateMember($email,$replacement)===null,'Bloqueio apos cinco falhas');
    query('UPDATE member_credentials SET locked_until=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE email=?',[$email]);
    verify(is_array(authenticateMember($email,$replacement)),'Desbloqueio apos intervalo');
    query('UPDATE member_credentials SET temporary_until=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE email=?',[$email]);
    verify(authenticateMember($email,$replacement)===null,'Senha temporaria expirada');
    $recovered=bin2hex(random_bytes(12));$prior=currentCredentialVersion($email);
    verify(recoverAccountPassword($email,'versao-incorreta',$recovered)===null,'Recuperacao antiga nao sobrescreve senha');
    $v=recoverAccountPassword($email,$prior,$recovered);
    verify(is_string($v)&&memberSessionValid($email,$v),'Recuperacao confirmada');
} finally {
    query('DELETE FROM login_codes WHERE email=?',[$email]);
    query('DELETE FROM member_credentials WHERE email=?',[$email]);
    query('DELETE FROM entitlements WHERE subscription_id=?',[$id]);
}
