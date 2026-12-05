<?php
declare(strict_types=1);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$sample = null;
$unavailable = false;
$configPath = dirname(__DIR__) . '/config/database.php';
if (is_file($configPath)) {
    try {
        $config = require $configPath;
        $db = new PDO($config['dsn'], $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $sample = $db->query("SELECT title, editorial_text, source_url FROM analyses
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
<title>GoBurn | Curadoria de anúncios</title>
<link rel="stylesheet" href="assets/site.css">
</head>
<body>
<header><strong>GoBurn</strong><span>Curadoria de anúncios</span></header>
<main>
<h1>Por dentro do anúncio.</h1>
<p class="intro">Veja como uma oferta chama atenção, apresenta o produto e convida à compra.</p>
<section aria-labelledby="sample">
<h2 id="sample">Amostra da curadoria</h2>
<?php if ($unavailable): ?>
<p>A consulta está temporariamente indisponível. Tente novamente em instantes.</p>
<?php elseif ($sample): ?>
<h3><?= escape($sample['title']) ?></h3>
<p class="analysis"><?= escape($sample['editorial_text']) ?></p>
<?php if (filter_var($sample['source_url'], FILTER_VALIDATE_URL) && parse_url($sample['source_url'], PHP_URL_SCHEME) === 'https'): ?>
<a href="<?= escape($sample['source_url']) ?>">Consultar anúncio original ↗</a>
<?php endif; ?>
<?php else: ?>
<p>A primeira análise está em preparação.</p>
<?php endif; ?>
</section>
</main>
</body>
</html>
