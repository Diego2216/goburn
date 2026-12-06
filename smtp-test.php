<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=$argv[1]??'';
$email=$argv[2]??'';
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !is_file($root.'/app/smtp.php')) {
    fwrite(STDERR,"Uso: php smtp-test.php DIRETORIO_PRIVADO EMAIL_DESTINO\n");exit(2);
}
require $root.'/app/smtp.php';
if (!smtpReady()) { fwrite(STDERR,"SMTP ainda nao configurado.\n");exit(1); }
if (!sendLoginCode($email,bin2hex(random_bytes(5)),true)) { fwrite(STDERR,"Falha de envio. Confira o log tecnico.\n");exit(1); }
echo "Mensagem de teste aceita pelo SMTP. O codigo NAO concede acesso. Confirme o recebimento.\n";
