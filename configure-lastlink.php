<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
umask(0077);
$root=realpath($argv[1]??'');
$mode=$argv[2]??'--status';
if (!$root || !is_file($root.'/config/service.php') || !is_file($root.'/config/database.php')) { fwrite(STDERR,"Diretorio privado invalido.\n"); exit(1); }
$path=$root.'/config/service.php';
if (is_link($path)) { fwrite(STDERR,"Arquivo de configuracao inesperado.\n");exit(1); }
function llCheckout(string $url): bool {
    return strlen($url)<=2048 && filter_var($url,FILTER_VALIDATE_URL)!==false && parse_url($url,PHP_URL_SCHEME)==='https' && parse_url($url,PHP_URL_HOST)==='lastlink.com' && parse_url($url,PHP_URL_USER)===null && parse_url($url,PHP_URL_PASS)===null && (parse_url($url,PHP_URL_PORT)??443)===443 && str_starts_with((string)parse_url($url,PHP_URL_PATH),'/p/');
}
function llProduct(string $id): bool {return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$id)===1;}
function llKey(array $cfg): bool {return is_string($cfg['webhook_key']??null)&&strlen($cfg['webhook_key'])>=32;}
function llStatus(array $cfg): void {
    echo 'Produto: '.(llProduct((string)($cfg['lastlink_product']??''))?'OK':'PENDENTE').PHP_EOL;
    echo 'Checkout: '.(llCheckout((string)($cfg['checkout_url']??''))?'OK':'PENDENTE').PHP_EOL;
    echo 'Plano comercial: '.(trim((string)($cfg['plan_label']??''))!==''?'OK':'PENDENTE').PHP_EOL;
    echo 'Chave webhook: '.(llKey($cfg)?'OK':'PENDENTE').PHP_EOL;
    echo 'Vendas: '.(($cfg['sales_enabled']??false)===true?'HABILITADAS':'DESABILITADAS').PHP_EOL;
}
try {
    $cfg=require $path;
    if (!is_array($cfg)) throw new RuntimeException('Configuracao invalida.');
    if ($mode==='--status') {llStatus($cfg);exit;}
    if ($mode==='--webhook-url') {
        if (!llKey($cfg)||!llProduct((string)($cfg['lastlink_product']??''))) throw new RuntimeException('Configure o produto antes.');
        echo "URL privada: copie apenas para a Lastlink. Nao compartilhe em chats ou capturas.\nhttps://goburn.com.br/lastlink.php?key=".rawurlencode($cfg['webhook_key']).PHP_EOL;exit;
    }
    if ($mode!=='--configure') throw new RuntimeException('Use --status, --configure ou --webhook-url.');
    if (($cfg['sales_enabled']??false)===true) throw new RuntimeException('Vendas habilitadas; alteracao interrompida.');
    echo 'ID do produto (UUID): ';$id=trim((string)fgets(STDIN));
    echo 'URL oficial do checkout: ';$url=trim((string)fgets(STDIN));
    echo 'Descricao do plano (preco e periodicidade): ';$plan=trim((string)fgets(STDIN));
    if (!llProduct($id)||!llCheckout($url)||$plan===''||strlen($plan)>120||preg_match('/[\x00-\x1f\x7f]/',$plan)) throw new RuntimeException('Dados invalidos; nenhum arquivo alterado.');
    $lock=fopen($root.'/config/.lastlink-config.lock','c');
    if (!$lock||!flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Configuracao em uso.');
    // Reload under lock to preserve settings changed by another operator.
    $cfg=require $path;
    if (!is_array($cfg)||($cfg['sales_enabled']??false)===true) throw new RuntimeException('Configuracao mudou; interrompido.');
    $cfg['lastlink_product']=$id;$cfg['checkout_url']=$url;$cfg['plan_label']=$plan;$cfg['sales_enabled']=false;
    if (!llKey($cfg)) $cfg['webhook_key']=bin2hex(random_bytes(32));
    $backup=tempnam($root.'/config','service-backup-');
    if (!$backup||!copy($path,$backup)||!chmod($backup,0600)) throw new RuntimeException('Falha no backup; interrompido.');
    $tmp=tempnam($root.'/config','service-stage-');
    if (!$tmp) throw new RuntimeException('Falha ao preparar configuracao.');
    try {
        $data='<?php return '.var_export($cfg,true).';'.PHP_EOL;
        if (file_put_contents($tmp,$data)!==strlen($data)||!chmod($tmp,0600)||!rename($tmp,$path)) throw new RuntimeException('Falha ao salvar; backup preservado.');
    } finally { if(is_file($tmp))unlink($tmp); }
    echo "Configuracao salva. Vendas continuam desabilitadas.\n";llStatus($cfg);
} catch(Throwable $e) { fwrite(STDERR,($e instanceof RuntimeException?$e->getMessage():'Falha na configuracao local.').PHP_EOL);exit(1); }
