<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(2);
require __DIR__.'/../app/integration_setup.php';
function ck(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function reject(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException|RuntimeException){ck(true,$label);return;}throw new LogicException($label);}
$d=sys_get_temp_dir().'/goburn-integration-'.bin2hex(random_bytes(12));
if(!mkdir($d,0700))exit(2);
$id='81606f20-5ef7-4d54-b420-6024a8f36046';$url='https://lastlink.com/p/fixture';$key=str_repeat('a',64);
$initial=['admin_email'=>'fixture@example.invalid','webhook_key'=>$key,'sales_enabled'=>false,'lastlink_product'=>$id,'custom'=>'unchanged'];
$write=static fn(array $cfg)=>file_put_contents($d.'/service.php','<?php return '.var_export($cfg,true).';'.PHP_EOL);
try{
    $write($initial);
    ck(integrationProductValid($id)&&!integrationProductValid('offer-code'),'UUID validation');
    ck(integrationCheckoutValid($url),'official HTTPS checkout');
    foreach(['https://lastlink.com.example.invalid/p/fixture','http://lastlink.com/p/fixture','https://user:pass@lastlink.com/p/fixture','https://lastlink.com:444/p/fixture','https://lastlink.com/elsewhere'] as $bad)ck(!integrationCheckoutValid($bad),'invalid checkout rejected');
    reject(static fn()=>saveIntegrationConfig($d,'invalid',$url,'Fixture'),'invalid product rejected');
    ck((require $d.'/service.php')===$initial,'invalid input leaves configuration intact');
    saveIntegrationConfig($d,'',$url,'Fixture');$saved=require $d.'/service.php';
    ck($saved['lastlink_product']===$id&&$saved['webhook_key']===$key&&$saved['custom']==='unchanged'&&$saved['sales_enabled']===false,'preservation of existing fields');
    ck((fileperms($d.'/service.php')&0777)===0600,'private config permissions');
    $backups=glob($d.'/service-backup-*');ck(count($backups)===1&&(fileperms($backups[0])&0777)===0600&&(require $backups[0])===$initial,'private backup of previous configuration');
    ck(integrationTestReceipt($d,$key)===null,'no test receipt yet');
    recordIntegrationTest($d,$key,'unknown');ck(integrationTestReceipt($d,$key)===null,'unknown test event ignored');
    recordIntegrationTest($d,$key,'Product_Access_Started');$receipt=integrationTestReceipt($d,$key);
    ck($receipt['event']==='Product_Access_Started'&&count($receipt)===2&&!str_contains(file_get_contents($d.'/lastlink-test-receipt.json'),$key),'sanitized receipt');
    saveIntegrationConfig($d,$id,$url,'Fixture',true);$rotated=require $d.'/service.php';
    ck($rotated['webhook_key']!==$key&&strlen($rotated['webhook_key'])===64,'key rotation');
    ck(integrationTestReceipt($d,$rotated['webhook_key'])===null,'old receipt invalid for rotated key');
    recordIntegrationTest($d,$rotated['webhook_key'],'Product_Access_Ended');ck(integrationTestReceipt($d,$rotated['webhook_key'])['event']==='Product_Access_Ended','end receipt for current key');
    $locked=array_replace($rotated,['sales_enabled'=>true]);$write($locked);
    reject(static fn()=>saveIntegrationConfig($d,$id,$url,'Fixture',true),'sales enabled blocks change');
    ck((require $d.'/service.php')===$locked,'commercial state unchanged');
    $write($rotated);$lock=fopen($d.'/.lastlink-config.lock','c');flock($lock,LOCK_EX);
    try{reject(static fn()=>saveIntegrationConfig($d,$id,$url,'Fixture'),'concurrent lock blocks change');}finally{flock($lock,LOCK_UN);fclose($lock);}
    ck((require $d.'/service.php')===$rotated,'locked config intact');
    unlink($d.'/lastlink-test-receipt.json');symlink($d.'/service.php',$d.'/lastlink-test-receipt.json');ck(integrationTestReceipt($d,$key)===null,'receipt symlink rejected');
}finally{foreach(glob($d.'/*')?:[] as $p)unlink($p);@unlink($d.'/.lastlink-config.lock');rmdir($d);}
