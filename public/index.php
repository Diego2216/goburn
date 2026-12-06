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
<link rel="icon" href="<?= assetUrl('assets/goburn.webp') ?>">
<title>GoBurn | Curadoria de anúncios</title>
<meta name="description" content="Pesquise anúncios, analise ofertas e acompanhe contagens observadas por mercado."><meta property="og:title" content="GoBurn — Inteligência de anúncios"><meta property="og:description" content="Análises editoriais, fontes originais e históricos de atividade."><meta property="og:image" content="https://goburn.com.br/assets/goburn.webp"><link rel="stylesheet" href="<?= assetUrl('assets/tokens.css') ?>"><link rel="stylesheet" href="<?= assetUrl('assets/site.css') ?>">
<link rel="stylesheet" href="<?= assetUrl('assets/motion.css') ?>">
<script src="<?= assetUrl('assets/motion.js') ?>" defer></script>
</head>
<body>
<?php brandHeader(); ?>
<main id="conteudo" tabindex="-1">
<div class="hero motion-scene" data-network="hero">
<canvas class="terrain" aria-hidden="true"></canvas>
<div class="hero-copy">
<p class="kicker">Inteligência de anúncios</p>
<h1 data-motion-reveal>Pesquise anúncios.<br><em>Entenda as ofertas.</em></h1>
<p class="intro">Análises editoriais, histórico por anunciante e fontes originais para orientar sua pesquisa antes de investir em tráfego.</p>
<a class="button btn--primary" href="<?= $sample?'amostra.php':'#metodo' ?>"><?= $sample?'Ver uma análise completa':'Conhecer o método' ?></a>
</div>
<div class="product-preview"><div class="preview-head"><img src="<?= assetUrl('assets/goburn.webp') ?>" alt="" width="32" height="32"><strong>GoBurn</strong><small>Visão do produto</small></div><div class="preview-body"><aside aria-label="Exemplo de navegação"><span>Descobrir</span><span>Hoje</span><span>Favoritos</span><span>Radar de variações</span></aside><div><p class="preview-label">Pesquisa de ofertas</p><h2><?= $sample?h($sample['title']):'Análises e histórico' ?></h2><p><?= $sample?'Amostra pública disponível':'A curadoria inicial está em preparação.' ?></p><div class="preview-fields"><span>Nicho</span><span>Mercado</span><span>Estrutura</span></div><p class="preview-note">Amostra da estrutura da plataforma. Sem indicadores fictícios.</p></div></div></div>
</div>
<section class="method-strip" aria-label="Princípios da curadoria"><span>Fonte original identificada</span><span>Contagem com data e mercado</span><span>Atividade não é venda</span></section>
<section class="product-story" id="metodo" tabindex="-1" aria-labelledby="method-title"><div><p class="kicker">Método GoBurn</p><h2 id="method-title">Da pesquisa dispersa à análise organizada.</h2><p>Reúna suas referências em um só lugar. Compare ofertas por nicho, idioma e formato de venda, sempre com a fonte original.</p><p class="intel-note">Cada observação registra a fonte, o mercado e a data da consulta. Comparamos apenas contagens de fontes e mercados equivalentes. A atividade observada não comprova vendas nem faturamento.</p></div><div class="story-steps"><article><b>01</b><h3>Descubra</h3><p>Identifique anúncios e ofertas em fontes autorizadas. Consulte o anúncio original e a classificação editorial por nicho, idioma e estrutura.</p></article><article><b>02</b><h3>Acompanhe</h3><p>Acompanhe o histórico de contagens registradas na mesma fonte e mercado, respeitando as datas de consulta.</p></article><article><b>03</b><h3>Organize</h3><p>Salve suas referências e use a análise editorial para orientar sua própria pesquisa, antes de decidir investir em tráfego.</p></article></div></section>
<div class="cards">
<section class="panel" id="amostra" aria-labelledby="sample">
<h2 id="sample">Amostra da curadoria</h2>
<?php if ($unavailable): ?>
<p>A consulta está temporariamente indisponível. Tente novamente em instantes.</p>
<?php elseif ($sample): ?>
<h3><?= h($sample['title']) ?></h3>
<p class="analysis analysis-summary"><?= h($sample['editorial_text']) ?></p><a href="amostra.php">Ler análise completa</a>
<?php if (filter_var($sample['source_url'], FILTER_VALIDATE_URL) && parse_url($sample['source_url'], PHP_URL_SCHEME) === 'https'): ?>
<a href="<?= h($sample['source_url']) ?>">Consultar anúncio original ↗</a>
<?php endif; ?>
<?php else: ?>
<p>Nenhuma análise pública publicada até o momento.</p><a class="button btn--secondary method-link" href="#metodo">Conheça nosso método <span aria-hidden="true">↑</span></a>
<?php endif; ?>
</section>
<section class="panel subscription-panel"><h2>Assinatura GoBurn</h2><p>Acesse o catálogo de análises e consulte o anúncio original de cada oferta.</p>
<?php $offer = settings();
if (!$unavailable && $offer['sales_enabled'] === true && is_file($configPath) && checkoutReady($offer)): ?>
<a class="button btn--primary" href="<?= h($offer['checkout_url']) ?>">Assinar · <?= h($offer['plan_label']) ?></a>
<?php else: ?><p>Inscrições em preparação.</p><?php endif; ?></section>
</div><section class="landing-benefits landing-faq" id="perguntas"><h2>Perguntas frequentes</h2>
<details><summary>Preciso conectar minha conta de anúncios?</summary><p>Não. A pesquisa no catálogo GoBurn não exige acesso à sua conta de anúncios nem às suas campanhas.</p></details>
<details><summary>A GoBurn garante vendas?</summary><p>Não. A plataforma organiza análises e observações para apoiar pesquisa. Resultados dependem de diversos fatores.</p></details>
<details><summary>As contagens são em tempo real?</summary><p>Não. Cada contagem tem uma data de observação. A cobertura depende das fontes consultadas e da rotina editorial.</p></details>
<details><summary>Como funciona o acesso?</summary><p>Após a liberação da assinatura, receba seu login e uma senha temporária pelo WhatsApp ou e-mail. Troque a senha no primeiro acesso e entre com seu e-mail e senha.</p></details><details><summary>De onde vêm os dados?</summary><p>Da curadoria editorial e de consultas ou importações autorizadas, identificadas por fonte e data.</p></details></section>
<footer class="landing-footer"><span>GoBurn · Inteligência de anúncios</span><nav aria-label="Informações do serviço"><a href="#metodo">Método</a><a href="#perguntas">Perguntas frequentes</a><a href="login.php">Login</a></nav><small>Condições comerciais, documentos legais e atendimento oficial serão disponibilizados antes da abertura das assinaturas.</small></footer></main>
<script src="<?= assetUrl('assets/terrain.js') ?>" defer></script>
</body>
</html>
