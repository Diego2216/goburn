<?php
declare(strict_types=1);

require __DIR__.'/_bootstrap.php';


$sample = null;
$unavailable = false;
$configPath = GOBURN_ROOT . '/config/database.php';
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
<meta name="theme-color" content="#090909">
<link rel="icon" href="assets/goburn.webp">
<title>GoBurn | Curadoria de anúncios</title>
<link rel="stylesheet" href="assets/site.css">
<link rel="stylesheet" href="assets/motion.css">
<script src="assets/motion.js" defer></script>
</head>
<body>
<?php brandHeader(); ?>
<main>
<div class="hero motion-scene" data-network="hero">
<canvas class="terrain" aria-hidden="true"></canvas>
<div class="hero-copy">
<p class="kicker">Inteligência de anúncios</p>
<h1 data-motion-reveal>Encontre sinais.<br><em>Analise ofertas.</em></h1>
<p class="intro">Uma central para pesquisar anúncios, acompanhar sua atividade e entender estratégias de venda antes de tomar decisões de tráfego.</p>
<a class="button" href="#amostra">Explorar a curadoria <span aria-hidden="true">↓</span></a>
</div>
<div class="mark-stage motion-parallax" aria-hidden="true"><i></i><img src="assets/goburn.webp" alt="" width="720" height="720" fetchpriority="high"></div>
</div>
<section class="landing-benefits" aria-labelledby="benefits"><p class="kicker">Seu processo de pesquisa</p><h2 id="benefits">Menos dispersão. Mais contexto.</h2><div class="landing-grid">
<article class="panel"><small>01 / CURADORIA</small><h3>Entenda a oferta</h3><p>Análises editoriais com links para as fontes originais e classificação por nicho, idioma e estrutura de venda.</p></article>
<article class="panel"><small>02 / RADAR</small><h3>Acompanhe atividade</h3><p>Compare contagens observadas no mesmo mercado e consulte históricos. Atividade de anúncios não é prova de vendas.</p></article>
<article class="panel"><small>03 / ORGANIZAÇÃO</small><h3>Construa sua seleção</h3><p>Use filtros e favoritos para voltar às análises que fazem sentido para sua estratégia.</p></article>
</div></section>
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
if (!$unavailable && $offer['sales_enabled'] === true && is_file($configPath) && checkoutReady($offer)): ?>
<a class="button" href="<?= h($offer['checkout_url']) ?>">Assinar · <?= h($offer['plan_label']) ?></a>
<?php else: ?><p>Inscrições em preparação.</p><?php endif; ?></section>
</div><section class="landing-benefits landing-faq"><h2>Perguntas frequentes</h2>
<details><summary>A GoBurn garante vendas?</summary><p>Não. A plataforma organiza análises e observações para apoiar pesquisa. Resultados dependem de diversos fatores.</p></details>
<details><summary>As contagens são em tempo real?</summary><p>Não. Cada contagem tem uma data de observação. A cobertura depende das fontes consultadas e da rotina editorial.</p></details>
<details><summary>Como funciona o acesso?</summary><p>Após a liberação da assinatura, use o e-mail registrado na compra para receber um código de acesso.</p></details></section>
<footer class="landing-footer">GoBurn · Inteligência de anúncios <a href="login.php">Área do assinante</a></footer></main>
<script src="assets/terrain.js" defer></script>
</body>
</html>
