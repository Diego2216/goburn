<?php
declare(strict_types=1);

/** Public-safe receipt of the controller's last successful smoke check, not a live application or database test. */
function deploymentReceipt(string $state): array {
    $unknown=['scope'=>'deploy_receipt_only','receipt'=>null,'state'=>'unverified'];
    if(!is_dir($state)||!is_readable($state)||is_link($state)||file_exists($state.'/paused'))return $unknown;
    $path=$state.'/last-deployed';
    if(!is_file($path)||is_link($path)||!is_readable($path))return $unknown;
    $value=@file_get_contents($path,false,null,0,64);
    if(!is_string($value)||preg_match('/\A[0-9a-f]{40}\n?\z/D',$value)!==1)return $unknown;
    return ['scope'=>'deploy_receipt_only','receipt'=>substr(hash('sha256',trim($value)),0,24),'state'=>'recorded'];
}
