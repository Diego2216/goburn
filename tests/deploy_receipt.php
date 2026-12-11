<?php
require __DIR__.'/../app/deploy_receipt.php';
function ck(bool $v,string $s):void{if(!$v)throw new RuntimeException($s);echo "OK: $s\n";}
$d=sys_get_temp_dir().'/goburn-receipt-'.bin2hex(random_bytes(12));mkdir($d,0700);
try {
ck(deploymentReceipt($d)['state']==='unverified','missing');
file_put_contents($d.'/last-deployed',str_repeat('a',40)."\n");
$r=deploymentReceipt($d);ck($r['state']==='recorded'&&$r['receipt']===substr(hash('sha256',str_repeat('a',40)),0,24)&&!str_contains(json_encode($r),str_repeat('a',40)),'fingerprint only');
touch($d.'/paused');ck(deploymentReceipt($d)['state']==='unverified','paused');unlink($d.'/paused');
file_put_contents($d.'/last-deployed','secret');ck(deploymentReceipt($d)['state']==='unverified','malformed');
unlink($d.'/last-deployed');symlink('/etc/passwd',$d.'/last-deployed');ck(deploymentReceipt($d)['state']==='unverified','symlink rejected');
}finally{@unlink($d.'/paused');@unlink($d.'/last-deployed');rmdir($d);}
