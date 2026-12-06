<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
$row=query("SELECT title,editorial_text,source_url,published_at FROM analyses WHERE visibility='public' AND published_at<=UTC_TIMESTAMP() ORDER BY published_at DESC,id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
page('Amostra pública');
?>
<nav aria-label="Navegação da amostra"><a href="./">Voltar à apresentação</a></nav>
<article class="reading-pane">
<?php if($row): ?><p class="intel-note"><?= h(localDate($row['published_at'])) ?> · Brasília</p><h2><?= h($row['title']) ?></h2><p class="analysis"><?= h($row['editorial_text']) ?></p>
<?php if(parse_url($row['source_url'],PHP_URL_SCHEME)==='https'): ?><a href="<?= h($row['source_url']) ?>" target="_blank" rel="noopener noreferrer">Consultar fonte original ↗</a><?php endif; ?>
<?php else: ?><p>Nenhuma análise pública foi publicada. Conheça nosso método de pesquisa.</p><a href="./#metodo">Como funciona</a><?php endif; ?>
<p>Atividade de anúncios não prova vendas.</p></article></main></body></html>
