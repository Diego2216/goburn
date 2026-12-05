<?php
declare(strict_types=1);
require __DIR__.'/../app/common.php';
webSession();
$role = memberRole($_SESSION['email'] ?? '');
if (!$role) go('login.php');
$search = trim((string)($_GET['q'] ?? ''));
$after = max(0, (int)($_GET['p'] ?? 0));
$offset = min($after, 1000000)*20;
$rows = query("SELECT title,editorial_text,source_url,page_id,published_at FROM analyses
    WHERE published_at <= UTC_TIMESTAMP() AND (title LIKE ? OR editorial_text LIKE ?)
    ORDER BY published_at DESC,id DESC LIMIT 21 OFFSET $offset", ['%'.$search.'%', '%'.$search.'%'])->fetchAll(PDO::FETCH_ASSOC);
page('Curadoria');
?>
<nav><?php if ($role==='admin'): ?><a href="admin.php">Administrar análises</a><?php endif; ?>
<form method="post" action="login.php"><?= csrf() ?><button name="action" value="logout">Sair</button></form></nav>
<form method="get"><label>Buscar no catálogo<input type="search" name="q" value="<?= h($search) ?>"></label><button>Buscar</button></form>
<?php if (!$rows): ?><p>Nenhuma análise encontrada.</p><?php endif;
foreach (array_slice($rows,0,20) as $row): ?>
<section><small><?= h(substr($row['published_at'],0,10)) ?></small><h2><?= h($row['title']) ?></h2><p class="analysis"><?= h($row['editorial_text']) ?></p>
<?php if (parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?><a href="<?= h($row['source_url']) ?>">Consultar fonte</a><?php endif; ?>
<?php if ($row['page_id']): ?><p><a href="historico.php?page=<?= h($row['page_id']) ?>">Ver histórico do anunciante</a></p><?php endif; ?></section>
<?php endforeach;
if ($after>0) echo '<a href="?'.h(http_build_query(['q'=>$search,'p'=>$after-1])).'">Anterior</a> ';
if (count($rows)>20) echo '<a href="?'.h(http_build_query(['q'=>$search,'p'=>$after+1])).'">Próxima</a>';
?>
</main></body></html>
