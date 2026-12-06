<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
$role = memberRole($_SESSION['email'] ?? '');
if (!$role) go('login.php');
$search = substr(trim((string)($_GET['q'] ?? '')),0,200);
$view = in_array($_GET['view'] ?? '', ['daily','profile'],true) ? $_GET['view'] : 'dashboard';
$sort = in_array($_GET['sort'] ?? '', ['count','name','recent'],true) ? $_GET['sort'] : 'recent';
$markets = query("SELECT DISTINCT o.market FROM observations o WHERE EXISTS (SELECT 1 FROM analyses a WHERE a.page_id=o.page_id AND a.published_at<=UTC_TIMESTAMP()) ORDER BY o.market")->fetchAll(PDO::FETCH_COLUMN);
$market = strtoupper(trim((string)($_GET['market'] ?? ($markets[0] ?? 'BR'))));
if (!preg_match('/^[A-Z]{2,3}$/D',$market)) $market='BR';
if (!in_array($market,$markets,true)) $markets[]=$market;
$after = min(1000000,max(0,(int)($_GET['p'] ?? 0)));
$offset = $after*20;
$latest = "LEFT JOIN observations o ON o.page_id=a.page_id AND o.market=? AND o.observed_at=(SELECT MAX(o2.observed_at) FROM observations o2 WHERE o2.page_id=a.page_id AND o2.market=o.market)";
$stats = query("SELECT COUNT(DISTINCT a.page_id) AS pages, COUNT(DISTINCT CASE WHEN o.active_ads IS NOT NULL THEN a.page_id END) AS measured, MAX(o.observed_at) AS last_checked FROM analyses a $latest WHERE a.published_at<=UTC_TIMESTAMP()",[$market])->fetch(PDO::FETCH_ASSOC);
$total = query("SELECT SUM(t.active_ads) FROM (SELECT DISTINCT a.page_id,o.active_ads FROM analyses a $latest WHERE a.published_at<=UTC_TIMESTAMP() AND o.active_ads IS NOT NULL) t",[$market])->fetchColumn();
$order = match($sort) {'count'=>'o.active_ads IS NULL,o.active_ads DESC,a.published_at DESC,a.id DESC','name'=>'a.title ASC,a.id DESC',default=>'a.published_at DESC,a.id DESC'};
$daily = $view==='daily' ? ' AND a.published_at>=UTC_DATE()' : '';
$rows = $view==='profile' ? [] : query("SELECT a.title,a.editorial_text,a.source_url,a.page_id,a.published_at,o.active_ads,o.observed_at,
    (SELECT prev.active_ads FROM observations prev WHERE prev.page_id=o.page_id AND prev.market=o.market AND prev.observed_at<o.observed_at ORDER BY prev.observed_at DESC LIMIT 1) AS previous_count
    FROM analyses a $latest WHERE a.published_at<=UTC_TIMESTAMP() $daily AND (a.title LIKE ? OR a.editorial_text LIKE ? OR a.page_id LIKE ?)
    ORDER BY $order LIMIT 21 OFFSET $offset",[$market,'%'.$search.'%','%'.$search.'%','%'.$search.'%'])->fetchAll(PDO::FETCH_ASSOC);
function navUrl(string $view,string $market): string {return '?'.http_build_query(['view'=>$view,'market'=>$market]);}
page('Central de inteligência');
?>
<div class="intel-shell">
<aside class="intel-nav" aria-label="Navegação da central">
<p class="kicker">GoBurn / Monitor</p>
<a class="<?= $view==='dashboard'?'current':'' ?>" href="<?= h(navUrl('dashboard',$market)) ?>">Visão geral</a>
<a class="<?= $view==='daily'?'current':'' ?>" href="<?= h(navUrl('daily',$market)) ?>">Ofertas do dia</a>
<a class="<?= $view==='profile'?'current':'' ?>" href="<?= h(navUrl('profile',$market)) ?>">Meu perfil</a>
<?php if ($role==='admin'): ?><a href="admin.php">Administrar análises</a><a href="historico.php">Registrar contagem</a><?php endif; ?>
<form method="post" action="login.php"><?= csrf() ?><button name="action" value="logout">Sair</button></form>
</aside>
<div class="intel-content">
<?php if ($view==='profile'): ?>
<section class="intel-panel"><p class="kicker">Minha conta</p><h2><?= h($_SESSION['email']) ?></h2><p><?= $role==='admin'?'Perfil de administrador':'Acesso de assinante ativo' ?></p><p>O acesso é validado a cada consulta. A cobrança e a renovação são administradas pela plataforma de pagamento.</p></section>
<?php else: ?>
<p class="kicker"><?= $view==='daily'?'Publicações de hoje (UTC)':'Curadoria e observações' ?></p>
<div class="intel-metrics">
<div class="intel-metric"><small>Páginas na curadoria</small><strong><?= (int)$stats['pages'] ?></strong></div>
<div class="intel-metric"><small>Páginas com contagem · <?= h($market) ?></small><strong><?= (int)$stats['measured'] ?></strong></div>
<div class="intel-metric"><small>Últimas contagens somadas · <?= h($market) ?></small><strong><?= $total===null?'—':number_format((int)$total,0,',','.') ?></strong></div>
</div>
<p class="intel-note">Último registro: <?= h($stats['last_checked'] ?? 'Nenhuma observação') ?><?= $stats['last_checked']?' UTC':'' ?>. Contagens manuais, não estimativas de vendas nem monitoramento em tempo real.</p>
<form method="get" class="intel-controls">
<input type="hidden" name="view" value="<?= h($view) ?>">
<label>Buscar título, análise ou ID<input type="search" name="q" value="<?= h($search) ?>"></label>
<label>Mercado<select name="market"><?php foreach ($markets as $m): ?><option value="<?= h($m) ?>" <?= $m===$market?'selected':'' ?>><?= h($m) ?></option><?php endforeach; ?></select></label>
<label>Ordenar<select name="sort"><?php foreach (['recent'=>'Publicação recente','count'=>'Mais anúncios','name'=>'Título'] as $key=>$label): ?><option value="<?= h($key) ?>" <?= $sort===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
<button>Aplicar</button>
</form>
<div class="intel-grid">
<?php if (!$rows): ?><p>Nenhuma análise encontrada.</p><?php endif;
foreach (array_slice($rows,0,20) as $row): ?>
<section class="intel-card">
<div class="intel-card-top"><small><?= h(substr($row['published_at'],0,10)) ?> UTC</small><span><?= h($market) ?></span></div>
<h2><?= h($row['title']) ?></h2>
<?php if ($row['page_id']): ?>
<div class="intel-count"><strong><?= $row['active_ads']===null?'—':number_format((int)$row['active_ads'],0,',','.') ?></strong> <span>Anúncios observados</span>
<?php if ($row['previous_count']!==null && $row['active_ads']!==null): $delta=(int)$row['active_ads']-(int)$row['previous_count']; ?><small class="<?= $delta>0?'intel-up':($delta<0?'intel-down':'') ?>"><?= $delta>0?'+':'' ?><?= $delta ?> desde o registro anterior</small><?php endif; ?></div>
<small><?= h($row['observed_at'] ?? 'Sem contagem neste mercado') ?><?= $row['observed_at']?' UTC':'' ?></small>
<?php endif; ?>
<p class="analysis"><?= h($row['editorial_text']) ?></p>
<div class="intel-actions">
<?php if (parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?><a href="<?= h($row['source_url']) ?>" target="_blank" rel="noopener noreferrer">Consultar fonte ↗</a><?php endif; ?>
<?php if ($row['page_id']): ?><a href="historico.php?<?= h(http_build_query(['page'=>$row['page_id'],'market'=>$market])) ?>">Histórico →</a><?php endif; ?>
</div></section>
<?php endforeach; ?>
</div>
<nav class="intel-pages"><?php
if ($after>0) echo '<a href="?'.h(http_build_query(['view'=>$view,'market'=>$market,'sort'=>$sort,'q'=>$search,'p'=>$after-1])).'">Anterior</a> ';
if (count($rows)>20) echo '<a href="?'.h(http_build_query(['view'=>$view,'market'=>$market,'sort'=>$sort,'q'=>$search,'p'=>$after+1])).'">Próxima</a>';
?></nav>
<?php endif; ?>
</div></div></main></body></html>
