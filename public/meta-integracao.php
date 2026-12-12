<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
requireAdmin();
if(!isHttps()){http_response_code(403);exit('Acesse por HTTPS.');}
header('X-Robots-Tag: noindex, nofollow');
require_once GOBURN_ROOT.'/app/meta_setup.php';
$dir=GOBURN_ROOT.'/config';
$cfg=metaArchiveConfig($dir);
$message='';$result=null;$country='';$pageId='';
$labels=['consulta_aceita'=>'Consulta oficial aceita nesta página e mercado.','token_invalido_ou_expirado'=>'Token inválido ou expirado.','limite_de_consultas'=>'Limite de consultas atingido.','permissao_insuficiente'=>'Permissão insuficiente.','indisponivel'=>'Serviço temporariamente indisponível.','consulta_rejeitada'=>'Consulta rejeitada pela Meta.','curl_indisponivel'=>'cURL indisponível.','falha_transporte'=>'Falha de transporte.','resposta_invalida'=>'Resposta inesperada.','paginacao_invalida'=>'Paginação inválida.','meta_nao_configurada'=>'Configure as credenciais primeiro.'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=$_POST['action']??'';
    if($action==='save'){
        try {
            saveMetaConfig($dir,is_string($_POST['token']??null)?trim($_POST['token']):'',is_string($_POST['version']??null)?trim($_POST['version']):'');
            go('meta-integracao.php?saved=1');
        }catch(InvalidArgumentException $e){$message=$e->getMessage();}
        catch(Throwable $e){$message='Não foi possível salvar a configuração privada. Verifique as permissões da hospedagem.';}
    }elseif($action==='test'){
        $country=is_string($_POST['country']??null)?$_POST['country']:'';
        $pageId=is_string($_POST['page_id']??null)?trim($_POST['page_id']):'';
        if(($_POST['authorized']??'')!=='1')$message='Confirme que a consulta oficial está autorizada.';
        elseif((int)($_SESSION['meta_test_at']??0)>time()-60)$message='Aguarde 60 segundos entre testes desta sessão.';
        else {
            try {
                metaArchiveParams($country,$pageId);
                $_SESSION['meta_test_at']=time();
                $result=metaConnectivity($cfg,$country,$pageId);
            }catch(InvalidArgumentException $e){$message=$e->getMessage();}
        }
    }else{http_response_code(400);exit;}
}
page('Integração Meta',true);
workspaceStart('integrations');
?>
<div class="workspace-heading"><div><p class="kicker">Meta Ads Library</p><h2>Configuração privada</h2><p>Consulta comercial oficial, somente leitura e sob demanda.</p></div><a class="button btn--secondary" href="integracoes.php">Voltar às integrações</a></div>
<?php if($message!==''): ?><p role="alert"><?= h($message) ?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Configuração salva. A conexão ainda precisa ser testada.</p><?php endif; ?>
<section class="workspace-form-card"><h3>Credenciais</h3><p><?= metaArchiveReady($cfg)?'Configuração presente (não confirma validade).':'Configuração pendente.' ?></p>
<form method="post"><?= csrf() ?>
<label>Versão Graph autorizada<input name="version" maxlength="5" required pattern="v[0-9]{1,2}\.[0-9]" value="<?= h(metaArchiveReady($cfg)?$cfg['version']:'') ?>" placeholder="vXX.X"></label>
<label>Token de acesso<input type="password" name="token" autocomplete="new-password" spellcheck="false" maxlength="4096" required></label>
<button class="btn--primary" name="action" value="save">Salvar ou substituir token</button></form>
<p class="workspace-hint">O token nunca é exibido novamente. Informe a versão disponível no aplicativo autorizado. Não compartilhe credenciais em chats ou capturas.</p></section>
<section class="workspace-form-card"><h3>Teste de conexão</h3>
<p>Uma única página de resultados. Não grava anúncios, não sincroniza e não confirma autorização de redistribuição. A cobertura prevista pelo conector é UE e Reino Unido; Brasil e EUA continuam na curadoria manual autorizada.</p>
<form method="post"><?= csrf() ?>
<label>Mercado comercial elegível<select name="country" required><option value="">Selecione</option><?php foreach(metaCommercialCountries() as $c): ?><option value="<?= h($c) ?>" <?= $country===$c?'selected':'' ?>><?= h($c) ?></option><?php endforeach; ?></select></label>
<label>ID numérico da página anunciante<input name="page_id" inputmode="numeric" pattern="[0-9]{1,64}" maxlength="64" required value="<?= h($pageId) ?>"></label>
<label><input type="checkbox" name="authorized" value="1" required> Confirmo que tenho autorização para esta consulta oficial.</label>
<button class="btn--secondary" name="action" value="test" <?= metaArchiveReady($cfg)?'':'disabled' ?>>Testar uma consulta</button></form>
<?php if($result!==null): ?><p role="status"><?= h($labels[$result['state']]??'Falha não identificada.') ?></p><?php if($result['state']==='consulta_aceita'): ?><p><?= $result['has_results']?'A resposta contém anúncios.':'A resposta está vazia.' ?> <?= $result['has_more']?'Há mais páginas; consulta deliberadamente parcial.':'' ?> Nenhum resultado foi armazenado.</p><?php endif; ?><?php endif; ?>
</section><?php workspaceEnd(); ?></main></body></html>
