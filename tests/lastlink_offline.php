<?php
declare(strict_types=1);
require __DIR__.'/../app/lastlink.php';
function ck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function rejects(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException){ck(true,$label);return;}throw new RuntimeException($label);}
ck(accessTime('2026-12-12T12:00:00.1234567Z')==='2026-12-12 12:00:00.1234567','seven digits');
ck(accessTime('2026-12-12T09:00:00-03:00')==='2026-12-12 12:00:00.0000000','offset UTC');
ck(accessTime('2026-12-12T12:00:00.1')==='2026-12-12 12:00:00.1000000','fraction padding');
ck(strcmp(accessTime('2026-12-12T12:00:00.1234567Z'),accessTime('2026-12-12T12:00:00.1234568Z'))<0,'event ordering');
foreach(['2026-02-30T12:00:00Z','2026-12-12T24:00:00Z','2026-12-12T12:00:00+99:99','2026-12-12T12:00:00+00:99','0000-01-01T00:00:00Z','0001-01-01T00:00:00+01:00','9999-12-31T23:59:59-03:00'] as $bad)rejects(static fn()=>accessTime($bad),'invalid date '.$bad);
ck(applyEvent(['Event'=>'Product_Access_Started','IsTest'=>true],'fixture')===null,'test never enters database');
ck(applyEvent(['Event'=>'unknown'],'fixture')===null,'unknown ignored');
rejects(static fn()=>applyEvent(['Event'=>'Product_Access_Started','IsTest'=>'true'],'fixture'),'test flag must be boolean');
ck(applyEvent(['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>['Product'=>['Id'=>'other'],'AccessType'=>'Subscription']],'fixture')===null,'other product ignored');
rejects(static fn()=>applyEvent(['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>[]],'fixture'),'invalid payload rejected');
