<?php
declare(strict_types=1);
require __DIR__.'/../app/creatives.php';
function verify(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); }
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a4u0AAAAASUVORK5CYII=',true);
verify(creativeMime($png)==='image/png','PNG permitido');
verify(creativeMime('<svg xmlns="http://www.w3.org/2000/svg"/>')===null,'SVG proibido');
verify(creativeMime('<?php echo 1;')===null,'PHP proibido');
verify(creativeMime(str_repeat('x',524289))===null,'Tamanho máximo');
verify(creativeSourceValid('https://example.com/ad')&&!creativeSourceValid('http://example.com')&&!creativeSourceValid('https://user:pass@example.com'),'Fonte HTTPS');
echo "Validações de criativos concluídas.\n";
