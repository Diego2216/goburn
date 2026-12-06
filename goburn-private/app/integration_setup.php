<?php
declare(strict_types=1);

function integrationProductValid(string $id): bool {
    return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$id)===1;
}
function integrationCheckoutValid(string $url): bool {
    return strlen($url)<=2048 && filter_var($url,FILTER_VALIDATE_URL)!==false
        && parse_url($url,PHP_URL_SCHEME)==='https' && parse_url($url,PHP_URL_HOST)==='lastlink.com'
        && parse_url($url,PHP_URL_USER)===null && parse_url($url,PHP_URL_PASS)===null
        && (parse_url($url,PHP_URL_PORT)??443)===443
        && str_starts_with((string)parse_url($url,PHP_URL_PATH),'/p/');
}
function integrationKeyValid(mixed $key): bool {return is_string($key)&&strlen($key)>=32&&strlen($key)<=256;}
/** Only called by an authenticated administrator via a CSRF-protected HTTPS POST. */
function saveIntegrationConfig(string $dir,string $id,string $url,string $plan): void {
    if (($id!==''&&!integrationProductValid($id))||!integrationCheckoutValid($url)||trim($plan)===''||strlen($plan)>120||preg_match('/[\x00-\x1f\x7f]/',$plan))
        throw new InvalidArgumentException('Confira o ID do produto, o checkout oficial e o plano.');
    $path=$dir.'/service.php';
    if(!is_file($path)||is_link($path))throw new RuntimeException('Configuracao privada indisponivel.');
    $mask=umask(0077);
    $lock=null;$tmp=null;
    try {
        $lock=fopen($dir.'/.lastlink-config.lock','c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Configuracao em uso.');
        $cfg=require $path;
        if(!is_array($cfg)||($cfg['sales_enabled']??false)===true)throw new RuntimeException('Alteracao bloqueada enquanto as vendas estiverem habilitadas.');
        if($id===''&&is_string($cfg['lastlink_product']??null)&&$cfg['lastlink_product']!=='')$id=$cfg['lastlink_product'];
        $cfg['lastlink_product']=$id;$cfg['checkout_url']=$url;$cfg['plan_label']=$plan;$cfg['sales_enabled']=false;
        if(!integrationKeyValid($cfg['webhook_key']??null))$cfg['webhook_key']=bin2hex(random_bytes(32));
        $backup=tempnam($dir,'service-backup-');
        if(!$backup||!chmod($backup,0600)||!copy($path,$backup))throw new RuntimeException('Nao foi possivel criar backup privado.');
        $tmp=tempnam($dir,'service-stage-');
        if(!$tmp||!chmod($tmp,0600))throw new RuntimeException('Falha na preparacao da configuracao.');
        $data='<?php return '.var_export($cfg,true).';'.PHP_EOL;
        if(file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))throw new RuntimeException('Falha ao gravar configuracao.');
        if(function_exists('opcache_invalidate'))@opcache_invalidate($path,true);
    } finally {
        if(is_string($tmp)&&is_file($tmp))@unlink($tmp);
        if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
        umask($mask);
    }
}
