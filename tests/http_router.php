<?php
declare(strict_types=1);
// Test-only adapter models HTTPS flag, not TLS. Never package in production.
if(PHP_SAPI!=='cli-server'||getenv('GOBURN_HTTP_FIXTURE')!=='1'||($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'||!preg_match('#^/tmp/goburn\.[A-Za-z0-9]+/src$#D',dirname(__DIR__))){http_response_code(403);exit;}
$nonce=getenv('GOBURN_HTTP_NONCE');
if(!is_string($nonce)||strlen($nonce)!==32){http_response_code(403);exit;}
header('X-GoBurn-Fixture: '.$nonce);
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
if($path==='/__fixture_ready'){echo 'fixture';return true;}
$allowed=['/importar.php'=>'importar.php','/integracoes.php'=>'integracoes.php','/meta-integracao.php'=>'meta-integracao.php','/'=>'index.php','/login.php'=>'login.php','/gestao.php'=>'gestao.php','/painel.php'=>'painel.php','/admin.php'=>'admin.php','/analise.php'=>'analise.php','/amostra.php'=>'amostra.php','/lastlink.php'=>'lastlink.php'];
if(!isset($allowed[$path])){http_response_code(404);return true;}
$_SERVER['HTTPS']=($_SERVER['HTTP_X_FIXTURE_INSECURE']??'')==='1'?'off':'on';
require dirname(__DIR__).'/public/'.$allowed[$path];
return true;
