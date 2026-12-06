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
    'member_credentials'=>'email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at',
    'advertisers'=>'page_id,display_name,updated_at',
    'favorites'=>'email,analysis_id,created_at',
    'creative_previews'=>'analysis_id,mime_type,image_data,source_url,rights_note,updated_at',
];
$ok=true;
foreach($required as $table=>$columns) {
    try { $db->query("SELECT $columns FROM $table LIMIT 0"); echo "[OK] $table\n"; }
    catch(Throwable $e) { echo "[PENDENTE] $table\n"; $ok=false; }
}
$primary=['analyses'=>['id'],'observations'=>['page_id','market','observed_at'],'entitlements'=>['subscription_id'],'login_codes'=>['email'],'member_credentials'=>['email'],'advertisers'=>['page_id'],'favorites'=>['email','analysis_id'],'creative_previews'=>['analysis_id']];
foreach($primary as $table=>$columns) {
    try {
        $rows=$db->query("SHOW INDEX FROM $table WHERE Key_name='PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
        usort($rows,static fn($a,$b)=>(int)$a['Seq_in_index']<=>(int)$b['Seq_in_index']);
        if(array_column($rows,'Column_name')!==$columns) throw new RuntimeException();
        echo "[OK] Chave primaria $table\n";
    } catch(Throwable $e) { echo "[PENDENTE] Chave primaria $table\n"; $ok=false; }
}
exit($ok?0:1);
