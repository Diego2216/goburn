<?php
declare(strict_types=1);
require __DIR__.'/../app/common.php';
webSession();
$role = memberRole($_SESSION['email'] ?? '');
if (!$role) go('login.php');
$pageId = trim((string)($_POST['page'] ?? $_GET['page'] ?? ''));
$market = strtoupper(trim((string)($_POST['market'] ?? $_GET['market'] ?? '')));
$validPage = preg_match('/^[0-9]{1,64}$/D', $pageId);
$validMarket = preg_match('/^[A-Z]{2,3}$/D', $market);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'admin') { http_response_code(403); exit('Acesso restrito.'); }
    $count = filter_var($_POST['count'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>4294967295]]);
    if (!$validPage || !$validMarket || $count === false) {
        $message = 'Confira a página, o mercado e o número de anúncios.';
    } else {
        query('INSERT INTO observations (page_id,market,observed_at,active_ads) VALUES (?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE active_ads=VALUES(active_ads)', [$pageId,$market,$count]);
        go('historico.php?'.http_build_query(['page'=>$pageId,'market'=>$market]));
    }
}
if ($role !== 'admin' && (!$validPage || !query('SELECT 1 FROM analyses WHERE page_id=? AND published_at <= UTC_TIMESTAMP() LIMIT 1', [$pageId])->fetchColumn())) {
    http_response_code(404);
    exit('Página indisponível.');
}
page('Histórico');
?>
<nav><a href="painel.php">Catálogo</a><?php if ($role==='admin'): ?><a href="admin.php">Editar curadoria</a><?php endif; ?></nav>
<?php if ($role==='admin'): ?>
<form method="post"><?= csrf() ?>
<label>ID da página anunciante<input name="page" required pattern="[0-9]{1,64}" value="<?= h($pageId) ?>"></label>
<label>Mercado (ex. BR)<input name="market" required pattern="[A-Za-z]{2,3}" value="<?= h($market) ?>"></label>
<label>Anúncios ativos na consulta atual<input type="number" min="0" max="4294967295" name="count" required></label><button>Registrar contagem</button></form>
<?php endif; if ($message): ?><p role="alert"><?= h($message) ?></p><?php endif;
if ($validPage):
    $sql = 'SELECT market,observed_at,active_ads FROM observations WHERE page_id=?';
    $args = [$pageId];
    if ($market!=='') { $sql .= ' AND market=?'; $args[]=$market; }
    $rows=query($sql.' ORDER BY observed_at DESC,market LIMIT 100',$args)->fetchAll(PDO::FETCH_ASSOC);
?>
<form method="get"><input type="hidden" name="page" value="<?= h($pageId) ?>"><label>Filtrar por mercado<input name="market" maxlength="3" value="<?= h($market) ?>"></label><button>Filtrar</button></form>
<h2>Últimas observações da página <?= h($pageId) ?></h2>
<?php if (!$rows): ?><p>Nenhuma observação registrada para esta consulta.</p><?php else: ?>
<table><thead><tr><th>Consulta (UTC)</th><th>Mercado</th><th>Anúncios ativos</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= h($row['observed_at']) ?></td><td><?= h($row['market']) ?></td><td><?= (int)$row['active_ads'] ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; endif; ?></main></body></html>
