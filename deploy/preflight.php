<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = $argv[1] ?? dirname(__DIR__);
$errors = 0;
function check(bool $ok, string $label): void {
    global $errors;
    echo ($ok ? '[OK] ' : '[PENDENTE] ').$label.PHP_EOL;
    if (!$ok) $errors++;
}
check(PHP_VERSION_ID >= 80300, 'PHP 8.3 ou superior');
check(extension_loaded('pdo_mysql'), 'PDO MySQL');
check(extension_loaded('fileinfo'), 'Fileinfo para validação de imagens');
check(is_file($root.'/config/database.php'), 'Configuração privada do banco');
check(is_file($root.'/config/service.php'), 'Configuração privada do serviço');
if (is_file($root.'/app/common.php')) {
    require $root.'/app/common.php';
    restore_exception_handler();
    require_once $root.'/app/smtp.php';
    check(smtpReady(), 'SMTP autenticado configurado (sem envio)');
    try {
        $cfg = settings();
        check(checkoutReady($cfg), 'Configuração de checkout, produto, webhook e e-mails');
        check($cfg['sales_enabled'] === false, 'Vendas desabilitadas durante homologação');
        foreach (['analyses'=> 'id,title,editorial_text,source_url,visibility,published_at,page_id,niche,language_code,offer_market,funnel_type,product_type',
                  'observations'=>'page_id,market,observed_at,active_ads,source_label,source_url',
                  'entitlements'=>'subscription_id,email,active,effective_at',
                  'login_codes'=>'email,digest,issued_at,attempts',
                  'member_credentials'=>'email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at',
                  'advertisers'=>'page_id,display_name,updated_at',
                  'favorites'=>'email,analysis_id,created_at',
                  'creative_previews'=>'analysis_id,mime_type,image_data,source_url,rights_note,updated_at'] as $table=>$cols) {
            try { database()->query("SELECT $cols FROM $table LIMIT 0"); check(true, 'Tabela '.$table); }
            catch (Throwable $e) { check(false, 'Tabela '.$table); }
        }
    } catch (Throwable $e) { check(false, 'Configuração da aplicação'); }
} else { check(false, 'Arquivos privados da aplicação'); }
exit($errors ? 1 : 0);
