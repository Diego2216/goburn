<?php
declare(strict_types=1);
// Fail closed before connecting to a database.
$root=realpath(__DIR__.'/..');
$mode=$argv[1]??'';
if(PHP_SAPI!=='cli'||getenv('GOBURN_HTTP_FIXTURE')!=='1'||!is_string($root)||!preg_match('#^/tmp/goburn\.[A-Za-z0-9]+/src$#D',$root)||!in_array($mode,['seed','revoke'],true))exit(2);
foreach(['database.php','service.php'] as $name){
    $file=$root.'/config/'.$name;
    if(!is_file($file)||is_link($file))exit(2);
}
$socket=dirname($root).'/mysql.sock';
$db=require $root.'/config/database.php';
$service=require $root.'/config/service.php';
if(($db['dsn']??null)!=='mysql:unix_socket='.$socket.';dbname=goburn_test;charset=utf8mb4'||($db['user']??null)!=='fixture'||($service['admin_email']??null)!=='editor@example.invalid'||($service['lastlink_product']??null)!=='test-product'||($service['sales_enabled']??false)!==false||is_file($root.'/config/smtp.php')||is_file($root.'/public/_location.php'))exit(2);
require $root.'/app/common.php';
require $root.'/app/member_auth.php';
require $root.'/app/lastlink.php';
restore_exception_handler();
if(database()->query('SELECT DATABASE()')->fetchColumn()!=='goburn_test'||database()->query('SELECT @@socket')->fetchColumn()!==$socket)exit(2);
$email='member-http@example.invalid';
$event=['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>['Product'=>['Id'=>'test-product'],'Member'=>['Email'=>$email],'SubscriptionId'=>'http-fixture','AccessType'=>'subscription','AccessStartedAt'=>'2026-01-01T00:00:00Z']];
if($mode==='revoke'){
    $event['Event']='Product_Access_Ended';$event['Data']['AccessEndedAt']='2026-01-02T00:00:00Z';
    applyEvent($event,'test-product');
    if(memberRole($email)!==null)exit(1);
    exit;
}
if(currentCredentialVersion('editor@example.invalid')!==''||currentCredentialVersion($email)!==''||memberRole($email)!==null)exit(2);
if(!recoverAccountPassword('editor@example.invalid','','fixture-admin-2026'))exit(1);
if(applyEvent($event,'test-product')!==$email)exit(1);
query('INSERT INTO member_credentials(email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at) VALUES (?,?,1,UTC_TIMESTAMP()+INTERVAL 48 HOUR,0,NULL,UTC_TIMESTAMP())',[$email,password_hash('fixture-temp-2026',PASSWORD_DEFAULT)]);
