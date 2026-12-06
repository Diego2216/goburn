<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/intelligence.php';
webSession();
requireAdmin();
$error='';
$id=trim((string)($_POST['page_id'] ?? $_GET['page'] ?? ''));
$name=trim((string)($_POST['display_name'] ?? ''));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!validPageId($id) || $name==='' || strlen($name)>180) $error='Informe o ID numérico e um nome de até 180 bytes.';
    else {
        query('INSERT INTO advertisers(page_id,display_name,updated_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),updated_at=VALUES(updated_at)',[$id,$name]);
        go('anunciantes.php?page='.rawurlencode($id).'&saved=1');
    }
} elseif (validPageId($id)) {
    $name=(string)query('SELECT display_name FROM advertisers WHERE page_id=?',[$id])->fetchColumn();
}
$q=substr(trim((string)($_GET['q'] ?? '')),0,180);
$rows=query('SELECT p.page_id,ad.display_name,ad.updated_at FROM (SELECT page_id FROM advertisers UNION SELECT page_id FROM analyses WHERE page_id IS NOT NULL UNION SELECT page_id FROM observations) p LEFT JOIN advertisers ad ON ad.page_id=p.page_id WHERE p.page_id LIKE ? OR ad.display_name LIKE ? ORDER BY ad.display_name IS NULL,ad.display_name,p.page_id LIMIT 100',['%'.$q.'%','%'.$q.'%'])->fetchAll(PDO::FETCH_ASSOC);
page('Anunciantes',true);
?>
<?php workspaceStart('advertisers'); ?>
<div class="workspace-heading"><div><p class="kicker">Base de anunciantes</p><h2><?= $name!==''?'Editar anunciante':'Cadastrar anunciante' ?></h2><p>Vincule a identidade da página às análises e contagens.</p></div><a class="button btn--secondary" href="anunciantes.php">Novo anunciante</a></div><section class="workspace-form-card">
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Anunciante salvo.</p><?php endif; ?>
<form method="post"><?= csrf() ?><label>ID da página na biblioteca de anúncios<input name="page_id" required pattern="[0-9]{1,64}" value="<?= h($id) ?>"></label><label>Nome do anunciante<input name="display_name" required maxlength="180" value="<?= h($name) ?>"></label><button class="btn--secondary">Salvar anunciante</button></form></section>
<section class="workspace-form-card"><h2>Cadastro e páginas conhecidas</h2>
<form method="get"><label>Buscar nome ou ID<input name="q" value="<?= h($q) ?>"></label><button class="btn--secondary">Buscar</button></form>
<?php if (!$rows): workspaceEmpty('Nenhum anunciante encontrado','Cadastre uma página ou busque por outro nome ou ID.'); endif; ?>
<div class="intel-grid"><?php foreach ($rows as $r): ?><section class="intel-card"><h2><?= h($r['display_name'] ?? 'Sem nome cadastrado') ?></h2><p>ID <?= h($r['page_id']) ?></p><div class="intel-actions"><a href="?page=<?= h($r['page_id']) ?>">Editar</a><a href="admin.php?page=<?= h($r['page_id']) ?>">Nova análise</a><a href="historico.php?page=<?= h($r['page_id']) ?>">Contagens</a></div></section><?php endforeach; ?></div>
</section><?php workspaceEnd(); ?></main></body></html>
