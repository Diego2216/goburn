<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/import_observations.php';
webSession();
requireAdmin();
$error='';$result=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {
        $u=$_FILES['csv'] ?? [];
        if(($_POST['authorized'] ?? '')!=='yes' || ($u['error'] ?? -1)!==UPLOAD_ERR_OK || !is_string($u['tmp_name'] ?? null) || !is_uploaded_file($u['tmp_name']) || ($u['size'] ?? 0)>262144) throw new InvalidArgumentException('Envie CSV autorizado de até 256 KB.');
        $csv=file_get_contents($u['tmp_name'],false,null,0,262145);
        if($csv===false) throw new InvalidArgumentException('Não foi possível ler o arquivo.');
        $rows=parseObservations($csv);
        if(($_POST['action'] ?? '')==='import') $result=importObservations($rows);
        else $result=[count($rows),null];
    } catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
page('Importar observações',true);
?>
<?php workspaceStart('import'); ?><div class="workspace-heading"><div><p class="kicker">Importação autorizada</p><h2>Enviar arquivo CSV</h2></div><a class="button btn--secondary" href="historico.php">Registro manual</a></div><section class="workspace-form-card">
<p>Importação de contagens obtidas de fonte autorizada. O arquivo deve ter UTF-8, separador vírgula, no máximo 500 linhas de dados e horários UTC. A importação é atômica e não sobrescreve observações existentes. Use o mesmo rótulo e URL estável somente para contagens com metodologia e cobertura equivalentes.</p>
<pre>page_id,market,observed_at,active_ads,source_label,source_url</pre>
<?php if($error): ?><p role="alert"><?= h($error) ?></p><?php elseif($result!==null): ?><p role="status"><?= $result[1]===null?(int)$result[0].' linhas válidas. Nenhum dado gravado.':(int)$result[0].' registros importados; '.(int)$result[1].' já existentes.' ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf() ?><label>Arquivo CSV<input type="file" name="csv" accept=".csv,text/csv" required></label><label class="creative-consent"><input type="checkbox" name="authorized" value="yes" required> Confirmo autorização de coleta e uso dos dados conforme a fonte.</label><button class="btn--secondary" name="action" value="validate">Validar arquivo</button> <button class="btn--primary" name="action" value="import">Importar registros</button></form>
</section><?php workspaceEnd(); ?></main></body></html>
