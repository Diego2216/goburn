<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root = $argv[1] ?? '';
if (!is_dir($root.'/config') || !is_file($root.'/config/service.php') || !is_file($root.'/config/database.php')) {
    fwrite(STDERR,"Diretorio privado invalido.\n"); exit(1);
}
$path = $root.'/config/smtp.php';
if (file_exists($path)) { echo "SMTP ja configurado; arquivo preservado.\n"; exit(0); }
$password = rtrim((string)fgets(STDIN),"\r\n");
if ($password==='' || strlen($password)>1024 || str_contains($password,"\0")) { fwrite(STDERR,"Senha invalida.\n"); exit(1); }
umask(0077);
$handle = fopen($path,'x');
if (!$handle) { fwrite(STDERR,"Nao foi possivel criar a configuracao.\n"); exit(1); }
$content = '<?php return '.var_export(['password'=>$password],true).';'.PHP_EOL;
if (fwrite($handle,$content)!==strlen($content) || !fclose($handle)) { @unlink($path); exit(1); }
chmod($path,0600);
echo "Configuracao SMTP salva no diretorio privado.\n";
