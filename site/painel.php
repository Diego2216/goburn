<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/intelligence.php';
webSession();
$role = memberRole($_SESSION['email'] ?? '');
if (!$role) go('login.php');
$search = substr(trim((string)($_GET['q'] ?? '')),0,200);
$view = in_array($_GET['view'] ?? '', ['daily','profile','favorites','radar'],true) ? $_GET['view'] : 'dashboard';
$sort = in_array($_GET['sort'] ?? '', ['count','name','recent','growth'],true) ? $_GET['sort'] : 'recent';
$markets = query("SELECT DISTINCT o.market FROM observations o WHERE EXISTS (SELECT 1 FROM analyses a WHERE a.page_id=o.page_id AND a.published_at<=UTC_TIMESTAMP()) ORDER BY o.market")->fetchAll(PDO::FETCH_COLUMN);
$market = strtoupper(trim((string)($_GET['market'] ?? ($markets[0] ?? 'BR'))));
if (!preg_match('/^[A-Z]{2,3}$/D',$market)) $market='BR';
if (!in_array($market,$markets,true)) $markets[]=$market;
$email = $_SESSION['email'];
$niche=substr(trim((string)($_GET['niche'] ?? '')),0,80);
$language=(string)($_GET['language'] ?? '');
$funnel=(string)($_GET['funnel'] ?? '');
$product=(string)($_GET['product'] ?? '');
$offerMarket=strtoupper(trim((string)($_GET['offer_market'] ?? '')));
if (!array_key_exists($language,languageCodes())) $language='';
if (!array_key_exists($funnel,funnelTypes())) $funnel='';
if (!array_key_exists($product,productTypes())) $product='';
if (!validOfferMarket($offerMarket)) $offerMarket='';
$filters=['view'=>$view,'market'=>$market,'sort'=>$sort,'q'=>$search,'niche'=>$niche,'language'=>$language,'funnel'=>$funnel,'product'=>$product,'offer_market'=>$offerMarket];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=(string)($_POST['action'] ?? '');
    if (!in_array($action,['save','remove'],true) || !setFavorite($email,(int)($_POST['id'] ?? 0),$action==='save')) { http_response_code(400); exit('Análise indisponível.'); }
    go('painel.php?'.http_build_query($filters));
}
$after = min(1000000,max(0,(int)($_GET['p'] ?? 0)));
$offset = $after*20;
$latest = "LEFT JOIN observations o ON o.page_id=a.page_id AND o.market=? AND o.observed_at=(SELECT MAX(o2.observed_at) FROM observations o2 WHERE o2.page_id=a.page_id AND o2.market=o.market AND o2.observed_at<=UTC_TIMESTAMP())";
$stats = query("SELECT COUNT(DISTINCT a.page_id) AS pages, COUNT(DISTINCT CASE WHEN o.active_ads IS NOT NULL THEN a.page_id END) AS measured, MAX(o.observed_at) AS last_checked FROM analyses a $latest WHERE a.published_at<=UTC_TIMESTAMP()",[$market])->fetch(PDO::FETCH_ASSOC);
$week = (int)query("SELECT COUNT(*) FROM analyses WHERE published_at<=UTC_TIMESTAMP() AND published_at>=UTC_TIMESTAMP()-INTERVAL 7 DAY")->fetchColumn();
$todayStart=(new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
if ($view==='radar') $sort='growth';
$filters['sort']=$sort;
$order = match($sort) {'growth'=>'growth_delta DESC,a.id DESC','count'=>'o.active_ads IS NULL,o.active_ads DESC,a.published_at DESC,a.id DESC','name'=>'a.title ASC,a.id DESC',default=>'a.published_at DESC,a.id DESC'};
$daily = $view==='daily' ? ' AND a.published_at>=?' : '';
$where="a.published_at<=UTC_TIMESTAMP() $daily AND (a.title LIKE ? OR a.editorial_text LIKE ? OR a.page_id LIKE ? OR ad.display_name LIKE ?)";
$params=[$email,$market,...($view==='daily'?[$todayStart]:[]),'%'.$search.'%','%'.$search.'%','%'.$search.'%','%'.$search.'%'];
foreach (['a.niche'=>$niche,'a.language_code'=>$language,'a.funnel_type'=>$funnel,'a.product_type'=>$product,'a.offer_market'=>$offerMarket] as $column=>$value) {
    if ($value!=='') { $where.=" AND $column=?"; $params[]=$value; }
}
if ($view==='favorites') $where.=' AND fav.analysis_id IS NOT NULL';
$previous="(SELECT prev.active_ads FROM observations prev WHERE prev.page_id=o.page_id AND prev.market=o.market AND BINARY prev.source_label=BINARY o.source_label AND (BINARY prev.source_url <=> BINARY o.source_url) AND prev.observed_at<o.observed_at ORDER BY prev.observed_at DESC LIMIT 1)";
if ($view==='radar') $where.=" AND $previous IS NOT NULL AND o.active_ads<>$previous";
$rows = $view==='profile' ? [] : query("SELECT a.id,a.title,LEFT(a.editorial_text,240) AS editorial_text,a.source_url,a.page_id,a.published_at,a.niche,a.language_code,a.offer_market,a.funnel_type,a.product_type,ad.display_name,o.active_ads,o.observed_at,o.source_label,fav.analysis_id AS favorite,cp.analysis_id AS has_preview,cp.source_url AS preview_source,
    $previous AS previous_count,CAST(o.active_ads AS SIGNED)-CAST($previous AS SIGNED) AS growth_delta
    FROM analyses a LEFT JOIN advertisers ad ON ad.page_id=a.page_id LEFT JOIN favorites fav ON fav.analysis_id=a.id AND fav.email=? LEFT JOIN creative_previews cp ON cp.analysis_id=a.id $latest WHERE $where
    ORDER BY $order LIMIT 21 OFFSET $offset",$params)->fetchAll(PDO::FETCH_ASSOC);
$niches=query("SELECT DISTINCT niche FROM analyses WHERE published_at<=UTC_TIMESTAMP() AND niche<>'' ORDER BY niche LIMIT 200")->fetchAll(PDO::FETCH_COLUMN);
$offerMarkets=query("SELECT DISTINCT offer_market FROM analyses WHERE published_at<=UTC_TIMESTAMP() AND offer_market<>'' ORDER BY offer_market")->fetchAll(PDO::FETCH_COLUMN);
function navUrl(string $view,string $market): string {return '?'.http_build_query(['view'=>$view,'market'=>$market]);}
page('Central de inteligência',true);
?>
<div class="intel-shell workspace-shell">
<nav class="intel-nav workspace-nav subscriber-nav" aria-label="Navegação do assinante">
<p class="kicker">Área do assinante</p>
<a class="<?= $view==='dashboard'?'current':'' ?>" <?= $view==='dashboard'?'aria-current="page"':'' ?> href="<?= h(navUrl('dashboard',$market)) ?>">Descobrir</a>
<a class="<?= $view==='daily'?'current':'' ?>" <?= $view==='daily'?'aria-current="page"':'' ?> href="<?= h(navUrl('daily',$market)) ?>">Hoje</a>
<a class="<?= $view==='favorites'?'current':'' ?>" <?= $view==='favorites'?'aria-current="page"':'' ?> href="<?= h(navUrl('favorites',$market)) ?>">Favoritos</a>
<a class="<?= $view==='radar'?'current':'' ?>" <?= $view==='radar'?'aria-current="page"':'' ?> href="<?= h(navUrl('radar',$market)) ?>">Radar de variações</a>
<a class="<?= $view==='profile'?'current':'' ?>" <?= $view==='profile'?'aria-current="page"':'' ?> href="<?= h(navUrl('profile',$market)) ?>">Conta</a>
<?php if ($role==='admin'): ?><a href="gestao.php">Gestão</a><a href="admin.php">Administrar análises</a><a href="anunciantes.php">Anunciantes</a><a href="historico.php">Registrar contagem</a><?php endif; ?>
<form method="post" action="login.php"><?= csrf() ?><button class="btn--ghost" name="action" value="logout">Sair</button></form>
</nav>
<div class="intel-content workspace-content">
<?php if ($view==='profile'): ?>
<section class="intel-panel"><p class="kicker">Minha conta</p><h2><?= h($_SESSION['email']) ?></h2><p><?= $role==='admin'?'Perfil de administrador':'Acesso de assinante ativo' ?></p><p>O acesso é validado a cada consulta. A cobrança e a renovação são administradas pela plataforma de pagamento.</p><?= motionControl() ?></section>
<?php else: ?>
<p class="kicker"><?= $view==='daily'?'Publicações de hoje (Brasília)':($view==='favorites'?'Análises favoritas':($view==='radar'?'Altas e quedas entre observações da mesma fonte':'Curadoria e observações')) ?></p>
<div class="intel-metrics">
<div class="intel-metric"><small>Páginas na curadoria</small><strong><?= (int)$stats['pages'] ?></strong></div>
<div class="intel-metric"><small>Páginas com contagem · <?= h($market) ?></small><strong><?= (int)$stats['measured'] ?></strong></div>
<div class="intel-metric"><small>Novas análises · últimos 7 dias</small><strong><?= $week ?></strong></div>
</div>
<p class="intel-note">Último registro: <?= h(localDate($stats['last_checked'])) ?> (Brasília). Contagens manuais ou importadas de fontes autorizadas não representam vendas ou monitoramento em tempo real.</p>
<form method="get" class="intel-controls">
<input type="hidden" name="view" value="<?= h($view) ?>">
<label>Buscar anunciante, título ou ID<input type="search" name="q" value="<?= h($search) ?>"></label>
<label>Mercado<select name="market"><?php foreach ($markets as $m): ?><option value="<?= h($m) ?>" <?= $m===$market?'selected':'' ?>><?= h($m) ?></option><?php endforeach; ?></select></label>
<label>Ordenar<select name="sort"><?php foreach (['recent'=>'Publicação recente','count'=>'Mais anúncios','growth'=>'Maior crescimento','name'=>'Título'] as $key=>$label): ?><option value="<?= h($key) ?>" <?= $sort===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
<details class="advanced-filters" <?= ($niche||$offerMarket||$language||$funnel||$product)?'open':'' ?>><summary>Filtros avançados<?= ($niche||$offerMarket||$language||$funnel||$product)?' · ativos':'' ?></summary><div class="filter-fields"><label>Nicho<select name="niche"><option value="">Todos</option><?php foreach (array_unique(array_merge($niches,$niche!==''?[$niche]:[])) as $n): ?><option value="<?= h($n) ?>" <?= $n===$niche?'selected':'' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
<label>País da oferta<select name="offer_market"><option value="">Todos</option><?php foreach (array_unique(array_merge($offerMarkets,$offerMarket!==''?[$offerMarket]:[])) as $m): ?><option value="<?= h($m) ?>" <?= $m===$offerMarket?'selected':'' ?>><?= h($m) ?></option><?php endforeach; ?></select></label>
<?php foreach (['language'=>['Idioma',languageCodes(),$language],'funnel'=>['Estrutura',funnelTypes(),$funnel],'product'=>['Produto',productTypes(),$product]] as $key=>[$label,$options,$selected]): ?><label><?= h($label) ?><select name="<?= h($key) ?>"><?php foreach ($options as $value=>$caption): ?><option value="<?= h($value) ?>" <?= $value===$selected?'selected':'' ?>><?= h($value===''?'Todos':$caption) ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
</div></details><button class="btn--secondary">Aplicar filtros</button><a class="filter-reset" href="<?= h(navUrl($view,$market)) ?>">Limpar filtros</a>
</form>
<div class="intel-grid intel-list">
<?php if (!$rows):
    $filtered=$search!==''||$niche!==''||$offerMarket!==''||$language!==''||$funnel!==''||$product!=='';
    [$emptyTitle,$emptyText]=match($view){
       'favorites'=>['Seus favoritos aparecerão aqui','Salve análises no catálogo para consultar mais tarde.'],
       'daily'=>['Nenhuma publicação de hoje','Explore as análises disponíveis no catálogo.'],
       'radar'=>['Nenhuma variação comparável','O radar precisa de pelo menos duas observações da mesma fonte e mercado.'],
       default=>$filtered?['Nenhum resultado para os filtros','Tente outro termo ou remova os filtros.']:['Curadoria em preparação','As análises publicadas serão exibidas aqui, sempre com fontes identificadas.'],
    };
    workspaceEmpty($emptyTitle,$emptyText,'painel.php','Explorar catálogo');
    if($role==='admin' && $view==='dashboard' && !$filtered)echo '<p class="workspace-hint"><a href="admin.php">Cadastrar uma análise na gestão</a></p>';
endif;
foreach (array_slice($rows,0,20) as $row): ?>
<section class="intel-card catalog-card">
<?php if($row['has_preview']): ?><a class="catalog-preview" href="analise.php?<?= h(http_build_query(['id'=>(int)$row['id'],'market'=>$market])) ?>"><img loading="lazy" decoding="async" src="midia.php?id=<?= (int)$row['id'] ?>" alt="Prévia autorizada da análise <?= h($row['title']) ?>"></a><?php endif; ?>
<div class="intel-card-top"><small><?= h(localDate($row['published_at'],'d/m/Y')) ?></small><span><?= h($market) ?></span></div>
<h2><a href="analise.php?<?= h(http_build_query(['id'=>(int)$row['id'],'market'=>$market])) ?>"><?= h($row['title']) ?></a></h2>
<?php if ($row['display_name']): ?><p class="intel-advertiser"><?= h($row['display_name']) ?></p><?php endif; ?>
<div class="intel-tags"><?php foreach ([$row['niche'],languageCodes()[$row['language_code']] ?? '',$row['offer_market'],funnelTypes()[$row['funnel_type']] ?? '',productTypes()[$row['product_type']] ?? ''] as $tag): if ($tag!=='' && $tag!=='Não classificado'): ?><span><?= h($tag) ?></span><?php endif; endforeach; ?></div>
<form class="intel-favorite" method="post" action="?<?= h(http_build_query($filters)) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="motion-fav btn--ghost" name="action" value="<?= $row['favorite']?'remove':'save' ?>"><svg class="gb-fav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3H18V21L12 17L6 21Z" <?= $row['favorite']?'class="is-saved"':'' ?>/></svg><?= $row['favorite']?'Remover favorito':'Salvar favorito' ?></button></form>
<?php if ($row['page_id']): ?>
<div class="intel-count"><strong><?= $row['active_ads']===null?'—':number_format((int)$row['active_ads'],0,',','.') ?></strong> <span>Anúncios observados</span>
<?php if ($row['previous_count']!==null && $row['active_ads']!==null): $delta=(int)$row['active_ads']-(int)$row['previous_count']; ?><small class="<?= $delta>0?'intel-up':($delta<0?'intel-down':'') ?>"><?= $delta>0?'▲ +':($delta<0?'▼ ':'— ') ?><?= $delta ?> desde o registro anterior da mesma fonte</small><?php endif; ?></div>
<small><?= h(localDate($row['observed_at'])) ?><?= $row['observed_at']?' · Brasília · '.h($row['source_label']):'' ?></small>
<?php endif; ?>
<p class="analysis analysis-summary"><?= h(preg_replace('/\s+/u',' ', $row['editorial_text']) ?? '') ?></p><a class="analysis-link" href="analise.php?<?= h(http_build_query(['id'=>(int)$row['id'],'market'=>$market])) ?>">Ler análise completa</a>
<div class="intel-actions">
<?php if (parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?><a href="<?= h($row['source_url']) ?>" target="_blank" rel="noopener noreferrer">Consultar fonte ↗</a><?php endif; ?>
<?php if ($row['page_id']): ?><a href="historico.php?<?= h(http_build_query(['page'=>$row['page_id'],'market'=>$market])) ?>">Histórico →</a><?php endif; ?>
</div></section>
<?php endforeach; ?>
</div>
<nav class="intel-pages" aria-label="Paginação"><?php
if ($after>0) echo '<a href="?'.h(http_build_query($filters+['p'=>$after-1])).'">Anterior</a> ';
if (count($rows)>20) echo '<a href="?'.h(http_build_query($filters+['p'=>$after+1])).'">Próxima</a>';
?></nav>
<?php endif; ?>
</div></div></main></body></html>
