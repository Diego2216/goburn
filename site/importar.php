<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/import_observations.php';
require_once GOBURN_ROOT.'/app/intelligence.php';
webSession();
requireAdmin();
$error='';$result=null;$refs=[];$links='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {
        if(($_POST['action']??'')==='links'){
            $links=is_string($_POST['links']??null)?$_POST['links']:'';
            if(($_POST['authorized']??'')!=='yes')throw new InvalidArgumentException('Confirme a autorização.');
            $refs=metaLibraryBatch($links);
        }else{
        $u=$_FILES['csv'] ?? [];
        if(($_POST['authorized'] ?? '')!=='yes' || ($u['error'] ?? -1)!==UPLOAD_ERR_OK || !is_string($u['tmp_name'] ?? null) || !is_uploaded_file($u['tmp_name']) || ($u['size'] ?? 0)>262144) throw new InvalidArgumentException('Envie CSV autorizado de até 256 KB.');
        $csv=file_get_contents($u['tmp_name'],false,null,0,262145);
        if($csv===false) throw new InvalidArgumentException('Não foi possível ler o arquivo.');
        $rows=parseObservations($csv);
        if(($_POST['action'] ?? '')==='import') $result=importObservations($rows);
        else $result=[count($rows),null];
        }
    } catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
page('Importar observações',true);
?>
<?php workspaceStart('import'); ?><div class="workspace-heading"><div><p class="kicker">Importação autorizada</p><h2>Enviar arquivo CSV</h2></div><a class="button btn--secondary" href="historico.php">Registro manual</a></div><section class="workspace-form-card">
<p>Importação de contagens obtidas de fonte autorizada. O arquivo deve ter UTF-8, separador vírgula, no máximo 500 linhas de dados e horários UTC. A importação é atômica e não sobrescreve observações existentes. Use o mesmo rótulo e URL estável somente para contagens com metodologia e cobertura equivalentes.</p>
<pre>page_id,market,observed_at,active_ads,source_label,source_url</pre>
<?php if($error): ?><p role="alert"><?= h($error) ?></p><?php elseif($result!==null): ?><p role="status"><?= $result[1]===null?(int)$result[0].' linhas válidas. Nenhum dado gravado.':(int)$result[0].' registros importados; '.(int)$result[1].' já existentes.' ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf() ?><label>Arquivo CSV<input type="file" name="csv" accept=".csv,text/csv" required></label><label class="creative-consent"><input type="checkbox" name="authorized" value="yes" required> Confirmo autorização de coleta e uso dos dados conforme a fonte.</label><button class="btn--secondary" name="action" value="validate">Validar arquivo</button> <button class="btn--primary" name="action" value="import">Importar registros</button></form>
</section>
<section class="workspace-form-card"><h2>Referências oficiais Meta</h2><p>Cole até 200 links, um por linha. A validação é local, não consulta a Meta nem grava anúncios. Abra cada referência para revisão editorial.</p>
<form method="post"><?= csrf() ?><label>Links<textarea name="links" rows="6" required maxlength="65536"><?= h($links) ?></textarea></label><label class="creative-consent"><input type="checkbox" name="authorized" value="yes" required> Confirmo autorização de uso.</label><button class="btn--secondary" name="action" value="links">Validar referências</button></form>
<?php if($refs): ?><p role="status"><?= count($refs) ?> referências únicas; nenhuma gravada.</p><div class="intel-table"><table><thead><tr><th>Anúncio</th><th>Página</th><th>Revisão</th></tr></thead><tbody><?php foreach($refs as $ref): ?><tr><td><?= h($ref['ad_id']?:'—') ?></td><td><?= h($ref['page_id']?:'—') ?></td><td><a href="admin.php?meta=<?= h(rawurlencode($ref['url'])) ?>">Nova análise</a><?php if($ref['page_id']!==''): ?> · <a href="anunciantes.php?page=<?= h($ref['page_id']) ?>">Anunciante</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php workspaceEnd(); ?></main></body></html>
