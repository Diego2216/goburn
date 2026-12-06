<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = $argv[1] ?? '';
try {
    $cfg = require $root.'/config/database.php';
    $db = new PDO($cfg['dsn'],$cfg['user'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Throwable $e) { fwrite(STDERR,"Banco indisponivel; nenhuma alteracao realizada.\n"); exit(1); }
$required=[
    'analyses'=>'id,title,editorial_text,source_url,visibility,published_at,page_id,niche,language_code,offer_market,funnel_type,product_type',
    'observations'=>'page_id,market,observed_at,active_ads,source_label,source_url',
    'entitlements'=>'subscription_id,email,active,effective_at',
    'login_codes'=>'email,digest,issued_at,attempts',
    'advertisers'=>'page_id,display_name,updated_at',
    'favorites'=>'email,analysis_id,created_at',
    'creative_previews'=>'analysis_id,mime_type,image_data,source_url,rights_note,updated_at',
];
$ok=true;
foreach($required as $table=>$columns) {
    try { $db->query("SELECT $columns FROM $table LIMIT 0"); echo "[OK] $table\n"; }
    catch(Throwable $e) { echo "[PENDENTE] $table\n"; $ok=false; }
}
exit($ok?0:1);
