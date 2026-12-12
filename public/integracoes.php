<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
requireAdmin();
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
require_once GOBURN_ROOT.'/app/integration_setup.php';
$config=settings();$message='';
$id=(string)($config['lastlink_product']??'');
$url=(string)($config['checkout_url']??'');
$plan=(string)($config['plan_label']??'');
if($url==='')$url='https://lastlink.com/p/C840E4FB4/checkout-payment';
if($plan==='')$plan='R$ 49,00/mês';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=$_POST['action']??'';
    if(!in_array($action,['configure','rotate'],true)){http_response_code(400);exit;}
    if($action==='configure'){
        $id=is_string($_POST['product']??null)?trim($_POST['product']):'';
        $url=is_string($_POST['checkout']??null)?trim($_POST['checkout']):'';
        $plan=is_string($_POST['plan']??null)?trim($_POST['plan']):'';
    }
    try{
        saveIntegrationConfig(GOBURN_ROOT.'/config',$id,$url,$plan,$action==='rotate');
        go('integracoes.php?saved=1');
    }catch(InvalidArgumentException $e){$message=$e->getMessage();}
    catch(Throwable $e){error_log('GoBurn: falha de configuracao Lastlink.');$message='Não foi possível salvar a configuração privada. Verifique as permissões da hospedagem ou utilize o configurador SSH.';}
}
$keyReady=integrationKeyValid($config['webhook_key']??null);
$productReady=integrationProductValid((string)($config['lastlink_product']??''));
$receipt=integrationTestReceipt(GOBURN_ROOT.'/config',(string)($config['webhook_key']??''));
page('Integrações',true);
workspaceStart('integrations');
?>
<div class="workspace-heading"><div><p class="kicker">Lastlink</p><h2>Conectar assinaturas</h2><p>Configure a integração sem utilizar o terminal. Esta página é exclusiva da gestão.</p></div></div>
<?php if($message): ?><p role="alert"><?= h($message) ?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Configuração privada salva.</p><?php endif; ?>
<section class="workspace-form-card"><h3>1. Configuração do produto</h3>
<p>O checkout e o plano já estão preenchidos com a oferta GoBurn Pro. O ID do produto é diferente do código da oferta. Pode ficar em branco durante o teste de conexão; eventos reais não serão processados até preenchê-lo.</p>
<form method="post"><?= csrf() ?>
<label>ID do produto Lastlink (UUID)<input name="product" maxlength="36" value="<?= h($id) ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></label>
<label>Link do checkout<input name="checkout" type="url" maxlength="2048" required value="<?= h($url) ?>"></label>
<label>Descrição do plano<input name="plan" maxlength="120" required value="<?= h($plan) ?>"></label>
<button class="btn--primary" name="action" value="configure" <?= ($config['sales_enabled']??false)===true?'disabled':'' ?>>Salvar configuração e gerar URL</button></form>
<p class="workspace-hint">Este formulário não habilita vendas, não altera o administrador nem realiza cobranças.</p></section>
<section class="workspace-form-card"><h3>2. Webhook privado</h3>
<?php if($keyReady): ?>
<p>Copie esta URL somente para o painel da Lastlink. Não compartilhe em capturas, chats ou documentos.</p>
<label>URL do webhook (oculta por segurança)<input type="password" id="webhook-url" readonly autocomplete="off" spellcheck="false" value="<?= h('https://goburn.com.br/lastlink.php?key='.rawurlencode($config['webhook_key'])) ?>"></label>
<div class="workspace-actions"><button class="btn--secondary" type="button" data-copy-target="webhook-url">Copiar URL do webhook</button><span data-copy-feedback role="status"></span></div>
<form method="post" data-confirm="A URL anterior deixará de funcionar imediatamente. Atualize a Lastlink e teste novamente. Continuar?"><?= csrf() ?><button class="btn--secondary" name="action" value="rotate" <?= ($config['sales_enabled']??false)===true?'disabled':'' ?>>Gerar nova chave privada</button></form>
<p class="workspace-hint">Renove a chave se a URL tiver sido exposta. A nova URL deve substituir a anterior na Lastlink.</p>
<?php else: ?><p>Salve a configuração acima para gerar a chave na própria hospedagem.</p><?php endif; ?>
<dl class="workspace-checks"><div><dt>Chave privada</dt><dd><?= $keyReady?'Configurada':'Pendente' ?></dd></div><div><dt>ID do produto</dt><dd><?= $productReady?'Configurado':'Pendente — apenas testes' ?></dd></div><div><dt>Último teste com a chave atual</dt><dd><?= $receipt?h(localDate($receipt['received_at']).' · '.$receipt['event']):'Aguardando teste' ?></dd></div><div><dt>Vendas no site</dt><dd><?= ($config['sales_enabled']??false)===true?'Habilitadas':'Desabilitadas' ?></dd></div></dl>
</section>
<section class="workspace-form-card"><h3>3. Configuração na Lastlink</h3><ol><li>Nome: GoBurn — Gestão de Assinaturas.</li><li>Cole a URL privada acima.</li><li>Selecione Início liberação de acesso e Fim liberação de acesso.</li><li>Use Testar. Eventos de teste não criam assinantes, nem enviam credenciais.</li><li>Confira o ID real em Produtos → GoBurn → Integrações → Astron Members (não salve essa outra integração). O teste Lastlink usa dados fictícios e não serve para descobrir o ID real. Salve o ID aqui antes de testar uma compra.</li></ol><a class="button btn--secondary" href="https://lastlink.com/app/" target="_blank" rel="noopener noreferrer">Abrir Lastlink</a></section>
<section class="workspace-form-card"><h3>Meta Ads Library</h3><p>Configure credenciais privadas e teste uma consulta autorizada, sem sincronização automática.</p><a class="button btn--secondary" href="meta-integracao.php">Configurar Meta</a></section>
<?php workspaceEnd(); ?></main></body></html>
