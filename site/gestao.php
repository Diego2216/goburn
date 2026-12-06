<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
if (memberRole($_SESSION['email'] ?? '')!=='admin') { http_response_code(403); exit('Acesso restrito.'); }
$view=($_GET['view'] ?? '')==='members'?'members':'overview';
$stats=query("SELECT COUNT(*) AS total,SUM(published_at<=UTC_TIMESTAMP()) AS published,SUM(published_at IS NULL) AS drafts FROM analyses")->fetch(PDO::FETCH_ASSOC);
$subs=query("SELECT COUNT(*) AS subscriptions,COUNT(DISTINCT CASE WHEN active=1 THEN email END) AS active_members,COALESCE(SUM(active=1),0) AS active_subscriptions FROM entitlements")->fetch(PDO::FETCH_ASSOC);
$advertisers=(int)query("SELECT COUNT(*) FROM (SELECT page_id FROM advertisers UNION SELECT page_id FROM analyses WHERE page_id IS NOT NULL UNION SELECT page_id FROM observations) p")->fetchColumn();
$last=query('SELECT MAX(observed_at) FROM observations WHERE observed_at<=UTC_TIMESTAMP()')->fetchColumn();
$q=substr(trim((string)($_GET['q'] ?? '')),0,254);
$status=in_array($_GET['status'] ?? '',['active','inactive'],true)?$_GET['status']:'all';
$offset=min(1000000,max(0,(int)($_GET['p'] ?? 0)))*50;
$rows=[];
if ($view==='members') {
    $having=match($status){'active'=>' HAVING MAX(active)=1','inactive'=>' HAVING MAX(active)=0',default=>''};
    $rows=query("SELECT email,MAX(active) AS active,COUNT(*) AS subscriptions,MAX(effective_at) AS last_event FROM entitlements WHERE email LIKE ? GROUP BY email $having ORDER BY last_event DESC,email LIMIT 51 OFFSET $offset",['%'.$q.'%'])->fetchAll(PDO::FETCH_ASSOC);
}
page('Gestão GoBurn');
?>
<div class="intel-shell">
<aside class="intel-nav" aria-label="Administração"><p class="kicker">Administração</p>
<a class="<?= $view==='overview'?'current':'' ?>" <?= $view==='overview'?'aria-current="page"':'' ?> href="gestao.php">Visão geral</a><a class="<?= $view==='members'?'current':'' ?>" <?= $view==='members'?'aria-current="page"':'' ?> href="?view=members">Assinantes</a>
<a href="admin.php">Curadoria e ofertas</a><a href="anunciantes.php">Anunciantes</a><a href="historico.php">Registrar contagens</a><a href="importar.php">Importar CSV</a><a href="painel.php">Central do assinante</a>
<form method="post" action="login.php"><?= csrf() ?><button class="btn--ghost" name="action" value="logout">Sair</button></form></aside>
<div class="intel-content">
<?php if ($view==='overview'): ?>
<p class="kicker">Indicadores operacionais</p>
<div class="intel-metrics">
<?php foreach (['Assinantes com acesso ativo'=>(int)$subs['active_members'],'Assinaturas com acesso ativo'=>(int)$subs['active_subscriptions'],'Análises publicadas'=>(int)$stats['published'],'Análises em rascunho'=>(int)$stats['drafts'],'Anunciantes e páginas conhecidos'=>$advertisers,'Registros de assinatura'=>(int)$subs['subscriptions']] as $label=>$value): ?>
<div class="intel-metric"><small><?= h($label) ?></small><strong><?= number_format($value,0,',','.') ?></strong></div><?php endforeach; ?>
</div>
<p class="intel-note">Última contagem: <?= h(localDate($last ?: null)) ?><?= $last?' (Brasília)':'' ?>. Acesso ativo não equivale necessariamente a cobrança recente. Receita e estornos serão exibidos somente após integração financeira validada.</p>
<div class="intel-grid">
<section class="intel-card"><h2>Curadoria</h2><p>Crie, classifique e publique análises ou organize rascunhos.</p><a class="button" href="admin.php">Administrar</a></section>
<section class="intel-card"><h2>Radar</h2><p>Cadastre páginas e registre as contagens de anúncios por mercado.</p><a class="button" href="anunciantes.php">Anunciantes</a></section>
<section class="intel-card"><h2>Assinaturas</h2><p>Consulte direitos de acesso registrados pela Lastlink.</p><a class="button" href="?view=members">Consultar</a></section>
</div>
<?php else: ?>
<h2>Assinantes e direitos de acesso</h2><p>Consulta somente leitura. Alterações de acesso dependem de eventos válidos da Lastlink. Nenhuma cobrança é executada aqui.</p>
<form method="get" class="intel-controls"><input type="hidden" name="view" value="members"><label>Buscar e-mail<input name="q" value="<?= h($q) ?>"></label><label>Acesso<select name="status"><?php foreach(['all'=>'Todos','active'=>'Ativo','inactive'=>'Inativo'] as $key=>$label): ?><option value="<?= h($key) ?>" <?= $status===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><button class="btn--secondary">Filtrar</button></form>
<?php if (!$rows): ?><p>Nenhum assinante encontrado.</p><?php else: ?>
<div class="intel-table"><table><thead><tr><th>E-mail</th><th>Acesso</th><th>Assinaturas registradas</th><th>Último evento (Brasília)</th></tr></thead><tbody>
<?php foreach(array_slice($rows,0,50) as $row): ?><tr><td><?= h($row['email']) ?></td><td><?= (int)$row['active']===1?'Ativo':'Inativo' ?></td><td><?= (int)$row['subscriptions'] ?></td><td><?= h(localDate($row['last_event'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<nav class="intel-pages" aria-label="Paginação"><?php $params=['view'=>'members','q'=>$q,'status'=>$status];if($offset>0)echo '<a href="?'.h(http_build_query($params+['p'=>intdiv($offset,50)-1])).'">Anterior</a>';if(count($rows)>50)echo '<a href="?'.h(http_build_query($params+['p'=>intdiv($offset,50)+1])).'">Próxima</a>'; ?></nav>
<?php endif; ?>
</div></div></main></body></html>
