<?php
declare(strict_types=1);
require __DIR__.'/../app/common.php';
require __DIR__.'/../app/lastlink.php';
// Let failures produce a non-zero exit status in CLI.
restore_exception_handler();
function verify(bool $ok,string $reason): void {
    if (!$ok) throw new RuntimeException($reason);
}
$id = bin2hex(random_bytes(12));
$email = $id.'@example.invalid';
$product = 'test-product';
$event = ['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>[
    'Product'=>['Id'=>$product], 'Member'=>['Email'=>$email],
    'SubscriptionId'=>$id,'AccessType'=>'subscription','AccessStartedAt'=>'2026-11-01T09:00:00.1234567Z',
]];
try {
    applyEvent(array_replace($event,['IsTest'=>true]),$product);
    applyEvent($event,'unrelated');
    verify(memberRole($email)===null,'Teste ou outro produto liberou acesso');
    applyEvent($event,$product);
    applyEvent($event,$product);
    verify(memberRole($email)==='member','Liberação falhou');
    $end=$event;
    $end['Event']='Product_Access_Ended';
    $end['Data']['AccessEndedAt']='2026-11-01T09:00:00.1234568Z';
    applyEvent($end,$product);
    applyEvent($event,$product);
    verify(memberRole($email)===null,'Evento antigo reativou acesso');
    $event['Data']['AccessStartedAt']=$end['Data']['AccessEndedAt'];
    applyEvent($event,$product);
    verify(memberRole($email)===null,'Empate reativou acesso');
    $event['Data']['AccessStartedAt']='2026-11-02T09:00:00Z';
    applyEvent($event,$product);
    verify(memberRole($email)==='member','Nova liberação falhou');
    echo "Eventos de acesso validados.\n";
} finally {
    query('DELETE FROM entitlements WHERE subscription_id=?',[$id]);
}
