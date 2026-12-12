<?php
declare(strict_types=1);
require __DIR__.'/../app/meta_archive.php';
function ck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function rejects(callable $fn,string $expected):void{try{$fn();}catch(RuntimeException $e){ck($e->getMessage()===$expected,$expected);return;}throw new LogicException('Unexpected success');}
$empty='{"data":[],"paging":{"next":"https://example.invalid/?token=secret","cursors":{"after":"cursor1"}}}';
ck(metaArchiveDecode($empty,200,'123')===['ids'=>[],'after'=>'cursor1'],'empty page retains continuation');
rejects(static fn()=>metaArchiveDecode($empty,200,'123','cursor1'),'paginacao_invalida');
rejects(static fn()=>metaArchiveDecode('{"data":[],"paging":{"next":"x"}}',200,'123'),'paginacao_invalida');
rejects(static fn()=>metaArchiveDecode('gateway error',503,'123'),'indisponivel');
rejects(static fn()=>metaArchiveDecode('limit',429,'123'),'limite_de_consultas');
rejects(static fn()=>metaArchiveDecode('{"data":[{"id":"12","page_id":"999"}]}',200,'123'),'resposta_invalida');
$cfg=['token'=>str_repeat('x',32),'version'=>'v99.0'];
$pages=static fn($c,$m,$p,$a)=>match($a){''=>['ids'=>[],'after'=>'c1'],'c1'=>['ids'=>['1','1'],'after'=>'c2'],'c2'=>['ids'=>['1','2'],'after'=>'']};
ck(metaArchiveCount($cfg,'PT','123',3,$pages)===['count'=>2,'complete'=>true,'pages'=>3],'complete unique count');
ck(metaArchiveCount($cfg,'PT','123',2,$pages)===['count'=>1,'complete'=>false,'pages'=>2],'bounded partial count');
$cycle=static fn($c,$m,$p,$a)=>['ids'=>['1'],'after'=>'c1'];
rejects(static fn()=>metaArchiveCount($cfg,'PT','123',3,$cycle),'paginacao_invalida');
