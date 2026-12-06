<?php
declare(strict_types=1);
require __DIR__.'/../app/smtp.php';
$message=loginEmailMessage('editor@example.invalid','012345abcd');
if (!str_contains($message,'multipart/alternative') || !str_contains($message,'012345abcd') || !str_contains($message,'From: GoBurn <serviceads@goburn.com.br>')) throw new RuntimeException('Modelo invalido');
try {
    loginEmailMessage("editor@example.invalid\r\nBcc: test@example.invalid",'012345abcd');
    throw new RuntimeException('Cabecalho inseguro');
} catch (InvalidArgumentException $e) {}
try {
    loginEmailMessage('editor@example.invalid','wrong');
    throw new RuntimeException('Codigo invalido aceito');
} catch (InvalidArgumentException $e) {}
echo "Modelo SMTP: OK\n";
