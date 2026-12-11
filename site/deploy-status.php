<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true)){
    header('Allow: GET, HEAD');http_response_code(405);exit;
}
// No session, credentials, SQL, shell commands or request-controlled paths.
require __DIR__.'/../private/app/deploy_receipt.php';
$data=deploymentReceipt(__DIR__.'/../goburn-deploy-state');
if(($_SERVER['REQUEST_METHOD']??'')!=='HEAD')echo json_encode($data,JSON_THROW_ON_ERROR);
