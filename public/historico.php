<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
$role = memberRole($_SESSION['email'] ?? '');
if (!$role) go('login.php');
$pageId = trim((string)($_POST['page'] ?? $_GET['page'] ?? ''));
$market = strtoupper(trim((string)($_POST['market'] ?? $_GET['market'] ?? '')));
$validPage = preg_match('/^[0-9]{1,64}$/D', $pageId);
$validMarket = preg_match('/^[A-Z]{2,3}$/D', $market);
$days = (int)($_GET['days'] ?? 7);
if (!in_array($days,[7,14,30,90],true)) $days=7;
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'admin') { http_response_code(403); exit('Acesso restrito.'); }
    $count = filter_var($_POST['count'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>4294967295]]);
    if (!$validPage || !$validMarket || $count === false) {
        $message = 'Confira a página, o mercado e o número de anúncios.';
    } else {
        $written=query("INSERT INTO observations (page_id,market,observed_at,active_ads,source_label,source_url) VALUES (?,?,UTC_TIMESTAMP(),?,'Consulta manual',NULL) ON DUPLICATE KEY UPDATE page_id=VALUES(page_id)", [$pageId,$market,$count])->rowCount();
        if ($written===0) $message='Já existe uma observação para esse instante. Nenhum registro anterior foi alterado.';
        else go('historico.php?'.http_build_query(['page'=>$pageId,'market'=>$market]));
    }
}
if ($role !== 'admin' && (!$validPage || !query('SELECT 1 FROM analyses WHERE page_id=? AND published_at <= UTC_TIMESTAMP() LIMIT 1', [$pageId])->fetchColumn())) {
    http_response_code(404);
    exit('Página indisponível.');
}
page($role==='admin'?'Registro e histórico de contagens':'Histórico',true);
?>
<?php if($role==='admin'): workspaceStart('history'); else: ?><nav aria-label="Navegação da página"><a href="painel.php">Voltar à central</a></nav><?php endif; ?>
<?php if ($role==='admin'): ?>
<section class="workspace-form-card"><h2>Registrar observação</h2><p class="workspace-hint">Informe somente a contagem realmente observada. O horário atual será registrado em UTC.</p><form method="post"><?= csrf() ?>
<label>ID da página anunciante<input name="page" required pattern="[0-9]{1,64}" value="<?= h($pageId) ?>"></label>
<label>Mercado (ex. BR)<input name="market" required pattern="[A-Za-z]{2,3}" value="<?= h($market) ?>"></label>
<label>Anúncios ativos na consulta atual<input type="number" min="0" max="4294967295" name="count" required></label><button class="btn--secondary">Registrar contagem</button></form></section>
<?php endif; if ($message): ?><p role="alert"><?= h($message) ?></p><?php endif;
if ($validPage):
    $availableMarkets=query('SELECT DISTINCT market FROM observations WHERE page_id=? ORDER BY market',[$pageId])->fetchAll(PDO::FETCH_COLUMN);
    if (!$validMarket) $market=$availableMarkets[0] ?? 'BR';
    $localStart=(new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo')))->modify('-'.($days-1).' days');
    $startUtc=$localStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $series=query("SELECT source_label,source_url FROM observations WHERE page_id=? AND market=? AND observed_at>=? AND observed_at<=UTC_TIMESTAMP() ORDER BY observed_at DESC LIMIT 1",[$pageId,$market,$startUtc])->fetch(PDO::FETCH_ASSOC);
    // Brasília day boundaries: fixed UTC-03:00 for the current 90-day window; no timezone tables required.
    $dailyRows=$series ? query("SELECT o.observed_at,o.active_ads FROM observations o JOIN (
        SELECT MAX(observed_at) AS last_at FROM observations WHERE page_id=? AND market=? AND BINARY source_label=BINARY ? AND (BINARY source_url <=> BINARY ?) AND observed_at>=? AND observed_at<=UTC_TIMESTAMP() GROUP BY DATE(DATE_SUB(observed_at,INTERVAL 3 HOUR))
    ) d ON d.last_at=o.observed_at WHERE o.page_id=? AND o.market=? ORDER BY o.observed_at",[$pageId,$market,$series['source_label'],$series['source_url'],$startUtc,$pageId,$market])->fetchAll(PDO::FETCH_ASSOC) : [];
    $rows=query('SELECT market,observed_at,active_ads,source_label,source_url FROM observations WHERE page_id=? AND market=? AND observed_at>=? AND observed_at<=UTC_TIMESTAMP() ORDER BY observed_at DESC,market LIMIT 100',[$pageId,$market,$startUtc])->fetchAll(PDO::FETCH_ASSOC);
?>
<form method="get"><input type="hidden" name="page" value="<?= h($pageId) ?>"><label>Filtrar por mercado<input name="market" maxlength="3" value="<?= h($market) ?>"></label><label>Período<select name="days"><?php foreach ([7,14,30,90] as $d): ?><option value="<?= $d ?>" <?= $d===$days?'selected':'' ?>><?= $d ?> dias</option><?php endforeach; ?></select></label><button class="btn--secondary">Filtrar</button></form>
<?php $advertiserName=query('SELECT display_name FROM advertisers WHERE page_id=?',[$pageId])->fetchColumn(); ?><h2><?= h($advertiserName ?: 'Página '.$pageId) ?> · <?= h($market) ?></h2>
<?php if ($dailyRows): ?>
<p class="intel-note">Série do gráfico: <?= h($series['source_label']) ?>. Apenas observações com o mesmo rótulo e endereço de fonte da última consulta do período. A tabela abaixo mantém todas as fontes.</p>
<?php
$values=array_map('intval',array_column($dailyRows,'active_ads'));
$peak=max($values); $avg=array_sum($values)/count($values);
$start=strtotime($localStart->format('Y-m-d').' UTC');
$points=[]; $segments=[]; $segment=[]; $prevDay=null;
foreach ($dailyRows as $d) {
    $x=48+($days>1?((strtotime(localDate($d['observed_at'],'Y-m-d').' UTC')-$start)/86400)/($days-1)*644:0);
    $y=196-($peak>0?(int)$d['active_ads']/$peak*168:0);
    $day=localDate($d['observed_at'],'Y-m-d'); $stamp=strtotime($day.' UTC');
    if($prevDay!==null && $stamp-$prevDay>86400){$segments[]=$segment;$segment=[];}
    $segment[]=[$x,$y];$points[]=[$x,$y];$prevDay=$stamp;
}
if($segment)$segments[]=$segment;
?>
<div class="intel-metrics">
<div class="intel-metric"><small>Última contagem do período</small><strong><?= end($values) ?></strong></div>
<div class="intel-metric"><small>Média dos dias observados</small><strong><?= number_format($avg,1,',','.') ?></strong></div>
<div class="intel-metric"><small>Pico observado</small><strong><?= $peak ?></strong></div>
</div>
<div class="intel-chart"><svg viewBox="0 0 720 230" role="img" aria-label="Histórico de anúncios ativos: <?= h($market) ?>">
<?php foreach ([28,70,112,154,196] as $i=>$y): ?><line x1="48" y1="<?= $y ?>" x2="692" y2="<?= $y ?>" stroke="#444" stroke-dasharray="4 4"/><text x="40" y="<?= $y+4 ?>" text-anchor="end" fill="#bbb" font-size="12"><?= number_format($peak*(4-$i)/4,0,',','.') ?></text><?php endforeach; ?>
<?php foreach($segments as $seg): if(count($seg)>1): ?><polyline class="motion-chart-line" pathLength="1" points="<?= h(implode(' ',array_map(static fn($p)=>sprintf('%.2F,%.2F',$p[0],$p[1]),$seg))) ?>" fill="none" stroke="#fa1839" stroke-width="3" stroke-linejoin="round"/><?php endif; endforeach; ?>
<?php foreach ($points as $i=>$p): ?><circle cx="<?= sprintf('%.2F',$p[0]) ?>" cy="<?= sprintf('%.2F',$p[1]) ?>" r="4" fill="#fa1839"><title><?= h(localDate($dailyRows[$i]['observed_at'])) ?>: <?= $values[$i] ?> anúncios</title></circle><?php endforeach; ?>
<text x="48" y="220" fill="#bbb" font-size="12"><?= gmdate('d/m',$start) ?></text><text x="692" y="220" text-anchor="end" fill="#bbb" font-size="12"><?= (new DateTimeImmutable('now',new DateTimeZone('America/Sao_Paulo')))->format('d/m') ?></text>
</svg><p class="intel-note">Última observação de cada dia registrado; dias sem dados não são zeros. Lacunas entre dias sem consulta não são conectadas. Nenhuma contagem intermediária é estimada.</p></div>
<?php endif; ?>
<h2>Registros do período (até 100)</h2>
<?php if (!$rows): ?><p>Nenhuma observação neste período. Selecione outro período ou mercado.</p><?php else: ?>
<div class="intel-table"><table><thead><tr><th>Consulta (Brasília)</th><th>Mercado</th><th>Anúncios ativos</th><th>Fonte</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= h(localDate($row['observed_at'])) ?></td><td><?= h($row['market']) ?></td><td><?= (int)$row['active_ads'] ?></td><td><?= h($row['source_label']) ?><?php if($row['source_url'] && parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?> <a href="<?= h($row['source_url']) ?>" target="_blank" rel="noopener noreferrer">Consultar</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; elseif($role==='admin'): workspaceEmpty('Selecione uma página','Informe o ID e o mercado para registrar uma observação e consultar o histórico.'); endif; if($role==='admin')workspaceEnd(); ?></main></body></html>
