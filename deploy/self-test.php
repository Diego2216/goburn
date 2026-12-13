<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$base=is_dir(__DIR__.'/goburn-private/app')?__DIR__.'/goburn-private/app':__DIR__.'/../app';
require $base.'/common.php';
restore_exception_handler();
require_once $base.'/smtp.php';
require_once $base.'/member_auth.php';
require_once $base.'/integration_setup.php';
require_once $base.'/deploy_receipt.php';
require $base.'/intelligence.php';
require $base.'/creatives.php';
require $base.'/import_observations.php';
require $base.'/lastlink.php';
require $base.'/meta_archive.php';
function assertCheck(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "[OK] $label\n";
}
assertCheck(localDate('2026-12-06 01:00:00')==='05/12/2026 22:00','Data de Brasilia');
assertCheck(validPageId('123') && !validPageId('abc') && validOfferMarket('BR') && !validOfferMarket('BRASIL'),'Filtros');
assertCheck(activityDelta(9,12)===-3 && activityDelta(null,4)===null,'Variacao e ausencia de dados');
assertCheck(creativeMime('invalid')===null && !creativeSourceValid('http://example.invalid'),'Validacao de criativos');
$csv="page_id,market,observed_at,active_ads,source_label,source_url\n123,BR,2025-01-01 01:00:00,12,Teste,https://example.invalid\n";
$rows=parseObservations($csv);
assertCheck(count($rows)===1 && $rows[0][3]===12,'CSV somente leitura');
assertCheck(accessTime('2026-11-01T09:00:00.1234567Z')==='2026-11-01 09:00:00.1234567','Precisao de eventos Lastlink');
assertCheck(accessTime('2026-11-01T06:00:00-03:00')==='2026-11-01 09:00:00.0000000','Fuso do evento Lastlink');
applyEvent(['Event'=>'Product_Access_Started','IsTest'=>true],'test-product');
try { applyEvent(['Event'=>'Product_Access_Started','IsTest'=>false,'Data'=>[]],'test-product'); throw new RuntimeException('Evento inválido aceito'); }
catch(InvalidArgumentException $e) { echo "[OK] Evento inválido rejeitado sem tocar no banco\n"; }
$message=loginEmailMessage('editor@example.invalid','012345abcd');
assertCheck(str_contains($message,'multipart/alternative') && str_contains($message,'012345abcd'),'Modelo SMTP');
try { loginEmailMessage("editor@example.invalid\r\nBcc: test@example.invalid",'012345abcd'); throw new RuntimeException('Cabecalho inseguro'); }
catch(InvalidArgumentException $e) { echo "[OK] Bloqueio de injecao em cabecalho\n"; }
$temporary=newTemporaryPassword();
assertCheck(validMemberPassword($temporary) && strlen($temporary)===24 && !validMemberPassword('curta'),'Senha temporaria forte');
$hash=password_hash($temporary,PASSWORD_DEFAULT);
assertCheck(password_verify($temporary,$hash) && !password_verify('senha-incorreta',$hash) && strlen(credentialVersion($hash))===64,'Hash de senha e versao');
$welcome=credentialEmailMessage('editor@example.invalid',$temporary);
assertCheck(str_contains($welcome,'Subject: GoBurn - Seu login e senha') && str_contains($welcome,$temporary),'Modelo de credenciais');
assertCheck(str_contains(recoveryEmailMessage('editor@example.invalid','012345abcd'),'Subject: GoBurn - Recuperar senha'),'Modelo de recuperacao');
assertCheck(count(adminMenu())===8 && adminMenu()['curation'][0]==='admin.php','Navegacao administrativa');
assertCheck(str_contains(workspaceIcon('chart'),'<svg') && str_contains(workspaceIcon('chart'),'aria-hidden="true"'),'Icones locais acessiveis');
assertCheck(integrationCheckoutValid('https://lastlink.com/p/C840E4FB4/checkout-payment') && !integrationCheckoutValid('https://lastlink.com.example.invalid/p/test'),'Checkout oficial');
assertCheck(integrationProductValid('81606f20-5ef7-4d54-b420-6024a8f36046') && !integrationProductValid('C840E4FB4'),'ID do produto distinto da oferta');
assertCheck(integrationTestReceipt(__DIR__.'/nonexistent-test-directory',str_repeat('a',64))===null,'Sem recibo nao ha teste confirmado');
assertCheck(!metaArchiveReady([])&&metaArchiveReady(['token'=>str_repeat('x',32),'version'=>'v27.0']),'Configuracao Meta');
assertCheck(metaArchiveParams('PT','123')['ad_type']==='ALL'&&metaArchiveParams('GB','123','abc')['after']==='abc','Consulta Meta comercial');
foreach(['BR','US'] as $country){try{metaArchiveParams($country,'123');throw new RuntimeException('Mercado indevido');}catch(InvalidArgumentException $e){}}
assertCheck(metaArchiveError(400,190)==='token_invalido_ou_expirado'&&metaArchiveError(429,0)==='limite_de_consultas','Erros Meta sem segredos');
assertCheck(metaLibraryReference('https://www.facebook.com/ads/library/?id=123&country=BR')['url']==='https://www.facebook.com/ads/library/?id=123','Referencia oficial canonica');
assertCheck(count(metaLibraryBatch("https://www.facebook.com/ads/library/?id=123\nhttps://facebook.com/ads/library/?id=123&country=US"))===1,'Deduplicacao de links');
$sample="https://www.facebook.com/ads/library/?id=123&view_all_page_id=456\n";
assertCheck(metaLibraryBatch(str_repeat($sample,200))[0]['page_id']==='456','Lote de 200 preserva pagina');
try{metaLibraryBatch(rtrim(str_repeat($sample,201)));throw new RuntimeException('Lote acima do limite');}catch(InvalidArgumentException $e){}
foreach(['https://facebook.com.example.invalid/ads/library/?id=123','https://www.facebook.com/ads/library/?id=123&id=456','https://www.facebook.com/ads/library/?id=abc'] as $bad){try{metaLibraryReference($bad);throw new RuntimeException('Link indevido');}catch(InvalidArgumentException $e){}}
assertCheck(deploymentReceipt(__DIR__.'/nonexistent-deploy-state')['state']==='unverified','Recibo ausente nao confirma deploy');
echo "TESTES LOCAIS OK: sem envio, pagamento ou alteracao do banco.\n";
