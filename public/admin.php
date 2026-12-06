<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/intelligence.php';
webSession();
requireAdmin();
$id = max(0,(int)($_GET['id'] ?? 0));
$row = $id ? query('SELECT * FROM analyses WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC)
           : ['title'=>'','editorial_text'=>'','source_url'=>'','page_id'=>(validPageId((string)($_GET['page'] ?? ''))?(string)$_GET['page']:''),'niche'=>'','language_code'=>'','offer_market'=>'','funnel_type'=>'','product_type'=>'','visibility'=>'subscriber','published_at'=>null];
if (!$row) { http_response_code(404); exit('Análise desconhecida.'); }
$error = '';
if(!$id && $_SERVER['REQUEST_METHOD']==='GET' && is_string($_GET['meta']??null)){
    try{$ref=metaLibraryReference($_GET['meta']);$row['source_url']=$ref['url'];$row['page_id']=$ref['page_id'];}
    catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    foreach (['title','editorial_text','source_url','visibility','page_id','niche','language_code','offer_market','funnel_type','product_type'] as $key) $row[$key]=trim((string)($_POST[$key] ?? ''));
    $row['offer_market']=strtoupper($row['offer_market']);
    $publish = ($_POST['action'] ?? '') === 'publish';
    if (strlen($row['niche'])>80 || !validOfferMarket($row['offer_market']) || !array_key_exists($row['language_code'],languageCodes()) || !array_key_exists($row['funnel_type'],funnelTypes()) || !array_key_exists($row['product_type'],productTypes()) || ($row['page_id'] !== '' && !preg_match('/^[0-9]{1,64}$/D', $row['page_id'])) || $row['title']==='' || strlen($row['title'])>200 || $row['editorial_text']==='' || strlen($row['editorial_text'])>65535 ||
        strlen($row['source_url'])>2048 || !filter_var($row['source_url'], FILTER_VALIDATE_URL) ||
        parse_url($row['source_url'],PHP_URL_SCHEME)!=='https' || !in_array($row['visibility'],['public','subscriber'],true)) {
        $error='Revise o título, o texto, o ID numérico da página, a visibilidade e o link HTTPS da fonte.';
    } else {
        $args=[$row['title'],$row['editorial_text'],$row['source_url'],$row['visibility'],$row['page_id'] ?: null,$row['niche'],$row['language_code'],$row['offer_market'],$row['funnel_type'],$row['product_type']];
        if ($id) {
            $args[]=$id;
            $published=$publish ? 'COALESCE(published_at, UTC_TIMESTAMP())' : 'NULL';
            query("UPDATE analyses SET title=?,editorial_text=?,source_url=?,visibility=?,page_id=?,niche=?,language_code=?,offer_market=?,funnel_type=?,product_type=?,published_at=$published WHERE id=?", $args);
        } else {
            $published=$publish ? 'UTC_TIMESTAMP()' : 'NULL';
            query("INSERT INTO analyses (title,editorial_text,source_url,visibility,page_id,niche,language_code,offer_market,funnel_type,product_type,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,$published)",$args);
            $id=(int)database()->lastInsertId();
        }
        go('admin.php?id='.$id.'&saved=1');
    }
}
$catalogSearch=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,200):'';
$catalogStatus=in_array($_GET['status']??'', ['published','draft'],true)?$_GET['status']:'all';
$catalogPage=min(100000,max(0,(int)($_GET['p']??0)));
$catalogWhere=match($catalogStatus){'published'=>' AND published_at<=UTC_TIMESTAMP()','draft'=>' AND published_at IS NULL',default=>''};
$catalogOffset=$catalogPage*25;
$catalogRows=query("SELECT id,title,niche,offer_market,visibility,published_at FROM analyses WHERE title LIKE ? $catalogWhere ORDER BY id DESC LIMIT 26 OFFSET $catalogOffset",['%'.$catalogSearch.'%'])->fetchAll(PDO::FETCH_ASSOC);
page('Curadoria e ofertas',true);
?>
<?php workspaceStart('curation'); ?>
<div class="workspace-heading"><div><p class="kicker">Editorial</p><h2><?= $id?'Editar análise':'Nova análise' ?></h2><p>Organize informações observadas, fontes e interpretação editorial.</p></div><a class="button btn--secondary" href="admin.php">Nova análise</a></div>
<div class="workspace-editor"><section class="workspace-form-card">
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php elseif (isset($_GET['saved'])): ?><p role="status">Análise salva.</p><?php endif; ?>
<form method="post"><?= csrf() ?>
<h3>Identificação da oferta</h3><label>Título<input name="title" maxlength="200" required value="<?= h($row['title']) ?>"></label>
<label>Link da fonte<input name="source_url" type="url" required value="<?= h($row['source_url']) ?>"></label>
<label>ID da página anunciante (opcional — identificador numérico da biblioteca de anúncios)<input name="page_id" inputmode="numeric" pattern="[0-9]{1,64}" value="<?= h($row['page_id'] ?? '') ?>"></label>
<h3>Classificação</h3><div class="intel-meta-form">
<label>Nicho<input name="niche" maxlength="80" value="<?= h($row['niche']) ?>" placeholder="Ex.: educação"></label>
<label>Mercado da oferta<input name="offer_market" maxlength="3" pattern="[A-Za-z]{2,3}" value="<?= h($row['offer_market']) ?>" placeholder="BR, US"></label>
<?php foreach (['language_code'=>['Idioma',languageCodes()],'funnel_type'=>['Estrutura de venda',funnelTypes()],'product_type'=>['Tipo de produto',productTypes()]] as $key=>[$label,$options]): ?>
<label><?= h($label) ?><select name="<?= h($key) ?>"><?php foreach ($options as $value=>$caption): ?><option value="<?= h($value) ?>" <?= $row[$key]===$value?'selected':'' ?>><?= h($caption) ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?></div>
<h3>Conteúdo editorial</h3><p class="workspace-hint">Descreva o observado, sua interpretação e as limitações. Não apresente atividade como prova de vendas.</p><label>Análise<textarea name="editorial_text" rows="8" required><?= h($row['editorial_text']) ?></textarea></label>
<label>Visibilidade<select name="visibility"><option value="subscriber">Assinantes</option><option value="public" <?= $row['visibility']==='public'?'selected':'' ?>>Amostra pública</option></select></label>
<div class="workspace-actions"><button class="btn--secondary" name="action" value="draft">Salvar como rascunho</button><button class="btn--primary" name="action" value="publish">Publicar análise</button></div>
</form>
<?php if($id): ?><p><a class="button" href="criativos.php?id=<?= $id ?>">Gerenciar prévia autorizada</a></p><?php endif; ?>
</section><aside class="workspace-guide"><p class="kicker">Padrão de publicação</p><h3>Antes de publicar</h3><ul><li>Confira a fonte original e a data.</li><li>Separe fatos observados de interpretação.</li><li>Classifique nicho, idioma e mercado.</li><li>Use somente criativos autorizados.</li><li>Escolha público ou assinantes.</li></ul><p>O rascunho permanece restrito à gestão.</p><?php if($id): ?><a href="criativos.php?id=<?= $id ?>">Gerenciar criativo</a><?php endif; ?></aside></div>
<section class="workspace-form-card"><div class="workspace-heading"><h2>Análises cadastradas</h2></div>
<form method="get" class="intel-controls catalog-controls"><label>Buscar título<input type="search" name="q" value="<?= h($catalogSearch) ?>"></label><label>Status<select name="status"><?php foreach(['all'=>'Todas','published'=>'Publicadas','draft'=>'Rascunhos'] as $key=>$label): ?><option value="<?= h($key) ?>" <?= $catalogStatus===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><button class="btn--secondary">Filtrar</button></form>
<?php if(!$catalogRows): workspaceEmpty('Nenhuma análise encontrada','Crie a primeira análise ou ajuste os filtros.','admin.php','Nova análise'); else: ?>
<div class="intel-table"><table><thead><tr><th>Título</th><th>Mercado</th><th>Visibilidade</th><th>Status</th><th>Ação</th></tr></thead><tbody><?php foreach(array_slice($catalogRows,0,25) as $item): ?><tr><td><?= h($item['title']) ?></td><td><?= h($item['offer_market']?:'—') ?></td><td><?= $item['visibility']==='public'?'Pública':'Assinantes' ?></td><td><span class="workspace-status <?= $item['published_at']?'is-active':'' ?>"><?= $item['published_at']?'Publicada':'Rascunho' ?></span></td><td><a href="?id=<?= (int)$item['id'] ?>">Editar</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<nav class="intel-pages" aria-label="Paginação"><?php $params=['q'=>$catalogSearch,'status'=>$catalogStatus];if($catalogPage>0)echo '<a href="?'.h(http_build_query($params+['p'=>$catalogPage-1])).'">Anterior</a>';if(count($catalogRows)>25)echo '<a href="?'.h(http_build_query($params+['p'=>$catalogPage+1])).'">Próxima</a>'; ?></nav></section>
<?php workspaceEnd(); ?></main></body></html>
