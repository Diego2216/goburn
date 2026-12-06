<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/intelligence.php';
webSession();
if (memberRole($_SESSION['email'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acesso restrito.');
}
$id = max(0,(int)($_GET['id'] ?? 0));
$row = $id ? query('SELECT * FROM analyses WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC)
           : ['title'=>'','editorial_text'=>'','source_url'=>'','page_id'=>(validPageId((string)($_GET['page'] ?? ''))?(string)$_GET['page']:''),'niche'=>'','language_code'=>'','offer_market'=>'','funnel_type'=>'','product_type'=>'','visibility'=>'subscriber','published_at'=>null];
if (!$row) { http_response_code(404); exit('Análise desconhecida.'); }
$error = '';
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
page('Editar curadoria');
?>
<nav aria-label="Navegação da página"><a href="gestao.php">Gestão</a> · <a href="painel.php">Catálogo</a> · <a href="admin.php">Nova análise</a> · <a href="historico.php">Registrar contagem</a> · <a href="anunciantes.php">Anunciantes</a></nav>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php elseif (isset($_GET['saved'])): ?><p role="status">Análise salva.</p><?php endif; ?>
<form method="post"><?= csrf() ?>
<label>Título<input name="title" maxlength="200" required value="<?= h($row['title']) ?>"></label>
<label>Link da fonte<input name="source_url" type="url" required value="<?= h($row['source_url']) ?>"></label>
<label>ID da página anunciante (opcional — identificador numérico da biblioteca de anúncios)<input name="page_id" inputmode="numeric" pattern="[0-9]{1,64}" value="<?= h($row['page_id'] ?? '') ?>"></label>
<div class="intel-meta-form">
<label>Nicho<input name="niche" maxlength="80" value="<?= h($row['niche']) ?>" placeholder="Ex.: educação"></label>
<label>Mercado da oferta<input name="offer_market" maxlength="3" pattern="[A-Za-z]{2,3}" value="<?= h($row['offer_market']) ?>" placeholder="BR, US"></label>
<?php foreach (['language_code'=>['Idioma',languageCodes()],'funnel_type'=>['Estrutura de venda',funnelTypes()],'product_type'=>['Tipo de produto',productTypes()]] as $key=>[$label,$options]): ?>
<label><?= h($label) ?><select name="<?= h($key) ?>"><?php foreach ($options as $value=>$caption): ?><option value="<?= h($value) ?>" <?= $row[$key]===$value?'selected':'' ?>><?= h($caption) ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?></div>
<label>Análise<textarea name="editorial_text" rows="8" required><?= h($row['editorial_text']) ?></textarea></label>
<label>Visibilidade<select name="visibility"><option value="subscriber">Assinantes</option><option value="public" <?= $row['visibility']==='public'?'selected':'' ?>>Amostra pública</option></select></label>
<button class="btn--secondary" name="action" value="draft">Salvar como rascunho</button> <button class="btn--primary" name="action" value="publish">Publicar</button>
</form>
<?php if($id): ?><p><a class="button" href="criativos.php?id=<?= $id ?>">Gerenciar prévia autorizada</a></p><?php endif; ?>
<h2>Análises cadastradas</h2><ul>
<?php foreach (query('SELECT id,title,published_at FROM analyses ORDER BY id DESC') as $item): ?>
<li><a href="?id=<?= (int)$item['id'] ?>"><?= h($item['title']) ?></a> · <?= $item['published_at']?'Publicada':'Rascunho' ?></li>
<?php endforeach; ?></ul></main></body></html>
