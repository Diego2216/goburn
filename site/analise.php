<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/intelligence.php';
webSession();
$role=memberRole($_SESSION['email'] ?? '');
if(!$role) go('login.php');
$id=max(0,(int)($_GET['id'] ?? 0));
$row=query("SELECT a.*,ad.display_name,cp.analysis_id AS has_preview,cp.source_url AS preview_source FROM analyses a LEFT JOIN advertisers ad ON ad.page_id=a.page_id LEFT JOIN creative_previews cp ON cp.analysis_id=a.id WHERE a.id=? AND a.published_at<=UTC_TIMESTAMP()",[$id])->fetch(PDO::FETCH_ASSOC);
if(!$row){http_response_code(404);exit('Análise indisponível.');}
$market=strtoupper(trim((string)($_GET['market'] ?? 'BR')));
if(!preg_match('/^[A-Z]{2,3}$/D',$market))$market='BR';
page($row['title'],true);
?>
<nav aria-label="Navegação da análise"><a href="painel.php">Voltar a Descobrir</a><?php if($row['page_id']): ?><a href="historico.php?<?= h(http_build_query(['page'=>$row['page_id'],'market'=>$market])) ?>">Histórico</a><?php endif; ?></nav>
<article class="reading-pane workspace-reading">
<p class="intel-note"><?= h(localDate($row['published_at'])) ?> · Brasília<?= $row['display_name']?' · '.h($row['display_name']):'' ?></p>
<div class="intel-tags"><?php foreach([$row['niche'],languageCodes()[$row['language_code']] ?? '',$row['offer_market'],funnelTypes()[$row['funnel_type']] ?? '',productTypes()[$row['product_type']] ?? ''] as $tag): if($tag!==''&&$tag!=='Não classificado'): ?><span><?= h($tag) ?></span><?php endif; endforeach; ?></div>
<?php if($row['has_preview']): ?><figure class="creative-figure"><img class="creative-preview" src="midia.php?id=<?= $id ?>" alt="Prévia autorizada do anúncio" loading="lazy"><figcaption><a href="<?= h($row['preview_source']) ?>" target="_blank" rel="noopener noreferrer">Fonte da imagem ↗</a></figcaption></figure><?php endif; ?>
<h2>Análise editorial</h2><p class="analysis"><?= h($row['editorial_text']) ?></p>
<?php if(parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?><a class="button btn--secondary" href="<?= h($row['source_url']) ?>" target="_blank" rel="noopener noreferrer">Consultar fonte original ↗</a><?php endif; ?>
<p class="intel-note">Contagem de anúncios não é evidência de vendas ou faturamento.</p>
</article></main></body></html>
