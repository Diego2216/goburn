<?php
declare(strict_types=1);
require __DIR__.'/../app/meta_setup.php';
function ck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
$d=sys_get_temp_dir().'/meta-fixture-'.bin2hex(random_bytes(12));
mkdir($d,0700);
$token=str_repeat('x',32);$cfg=['token'=>$token,'version'=>'v99.0'];
try{
    saveMetaConfig($d,$token,'v99.0');
    ck(metaArchiveConfig($d)===$cfg&&(fileperms($d.'/meta.php')&0777)===0600,'private config');
    try{saveMetaConfig($d,"invalid\n",'v99.0');throw new RuntimeException('invalid accepted');}catch(InvalidArgumentException $e){}
    ck(metaArchiveConfig($d)===$cfg,'invalid preserves existing');
    $new=str_repeat('y',32);saveMetaConfig($d,$new,'v98.0');
    ck(metaArchiveConfig($d)===['token'=>$new,'version'=>'v98.0'],'replacement');
    $calls=0;
    $mock=static function($c,$m,$p,$cursor)use(&$calls){$calls++;if($m!=='PT'||$p!=='123'||$cursor!=='')throw new RuntimeException('unexpected query');return ['ids'=>['12345'],'after'=>'opaque'];};
    $r=metaConnectivity($cfg,'PT','123',$mock);
    ck($r===['state'=>'consulta_aceita','has_results'=>true,'has_more'=>true]&&$calls===1,'one page without IDs');
    foreach(['BR','US'] as $m){try{metaConnectivity($cfg,$m,'123',$mock);throw new RuntimeException('market accepted');}catch(InvalidArgumentException $e){}}
    ck($calls===1,'unsupported markets not queried');
    $r=metaConnectivity($cfg,'PT','123',static fn()=>throw new RuntimeException('token_invalido_ou_expirado'));
    ck($r===['state'=>'token_invalido_ou_expirado'],'safe error');
    $r=metaConnectivity($cfg,'PT','123',static fn()=>throw new RuntimeException('secret '.$token));
    ck($r===['state'=>'falha_transporte'],'raw error suppressed');
    ck(metaConnectivity([],'PT','123',$mock)===['state'=>'meta_nao_configurada']&&$calls===1,'missing config no request');
    unlink($d.'/meta.php');symlink('/etc/passwd',$d.'/meta.php');
    try{saveMetaConfig($d,$token,'v99.0');throw new LogicException('symlink accepted');}catch(RuntimeException $e){}
    ck(is_link($d.'/meta.php'),'symlink refused');
}finally{foreach(glob($d.'/*')?:[] as $p)unlink($p);@unlink($d.'/.meta-config.lock');rmdir($d);}
