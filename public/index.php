<?php
declare(strict_types=1);

require __DIR__ . '/../app/common.php';


$sample = null;
$unavailable = false;
$configPath = dirname(__DIR__) . '/config/database.php';
if (is_file($configPath)) {
    try {
        $sample = database()->query("SELECT title, editorial_text, source_url FROM analyses
            WHERE visibility = 'public' AND published_at <= UTC_TIMESTAMP()
            ORDER BY published_at DESC, id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('GoBurn: falha na leitura da amostra pública.');
        http_response_code(503);
        $unavailable = true;
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b0b10">
<link rel="icon" href="assets/goburn.webp">
<title>GoBurn | Curadoria de anúncios</title>
<link rel="stylesheet" href="assets/site.css">
</head>
<body>
<?php brandHeader(); ?>
<main>
<div class="hero">
<canvas class="terrain" aria-hidden="true"></canvas>
<div class="hero-copy">
<p class="kicker">Inteligência de anúncios</p>
<h1>Por dentro<br>do <em>anúncio.</em></h1>
<p class="intro">Descubra como uma oferta chama atenção, apresenta o produto e convida à compra.</p>
<a class="button" href="#amostra">Explorar a curadoria <span aria-hidden="true">↓</span></a>
</div>
<div class="mark-stage" aria-hidden="true"><i></i><img src="assets/goburn.webp" alt="" width="720" height="720" fetchpriority="high"></div>
</div>
<div class="cards">
<section class="panel" id="amostra" aria-labelledby="sample">
<h2 id="sample">Amostra da curadoria</h2>
<?php if ($unavailable): ?>
<p>A consulta está temporariamente indisponível. Tente novamente em instantes.</p>
<?php elseif ($sample): ?>
<h3><?= h($sample['title']) ?></h3>
<p class="analysis"><?= h($sample['editorial_text']) ?></p>
<?php if (filter_var($sample['source_url'], FILTER_VALIDATE_URL) && parse_url($sample['source_url'], PHP_URL_SCHEME) === 'https'): ?>
<a href="<?= h($sample['source_url']) ?>">Consultar anúncio original ↗</a>
<?php endif; ?>
<?php else: ?>
<p>A primeira análise está em preparação.</p>
<?php endif; ?>
</section>
<section class="panel"><h2>Assinatura GoBurn</h2><p>Acesse o catálogo de análises e consulte o anúncio original de cada oferta.</p>
<?php $offer = settings();
if (parse_url($offer['checkout_url'], PHP_URL_SCHEME) === 'https' && parse_url($offer['checkout_url'], PHP_URL_HOST) === 'lastlink.com' && $offer['plan_label'] !== ''): ?>
<a href="<?= h($offer['checkout_url']) ?>">Assinar · <?= h($offer['plan_label']) ?></a>
<?php else: ?><p>Inscrições em preparação.</p><?php endif; ?></section>
</div></main>
<script src="assets/terrain.js" defer></script>
</body>
</html>
