<?php
declare(strict_types=1);
require_once __DIR__.'/meta_archive.php';

/** Private configuration only. No database, network request or change to billing. */
function saveMetaConfig(string $dir,string $token,string $version): void {
    if(!metaArchiveReady(['token'=>$token,'version'=>$version]))throw new InvalidArgumentException('Confira o token e a versão Graph autorizada.');
    if(!is_dir($dir)||is_link($dir)||!is_writable($dir))throw new RuntimeException('config_unavailable');
    $path=$dir.'/meta.php';$lockPath=$dir.'/.meta-config.lock';
    $mask=umask(0077);$lock=null;$tmp=null;
    try {
        if(is_link($path)||is_link($lockPath))throw new RuntimeException('config_unavailable');
        $lock=@fopen($lockPath,'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)||!chmod($lockPath,0600))throw new RuntimeException('config_unavailable');
        if(is_link($path)||(file_exists($path)&&!is_file($path)))throw new RuntimeException('config_unavailable');
        $tmp=tempnam($dir,'meta-stage-');
        if(!$tmp||dirname($tmp)!==realpath($dir)||!chmod($tmp,0600))throw new RuntimeException('config_unavailable');
        $data='<?php return '.var_export(['token'=>$token,'version'=>$version],true).';'.PHP_EOL;
        if(file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))throw new RuntimeException('config_unavailable');
        if(function_exists('opcache_invalidate'))@opcache_invalidate($path,true);
    } finally {
        if(is_string($tmp)&&is_file($tmp))@unlink($tmp);
        if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
        umask($mask);
    }
}

/** Exactly one page, no automatic pagination. No IDs or provider payload in result. */
function metaConnectivity(array $cfg,string $country,string $pageId,?callable $request=null): array {
    metaArchiveParams($country,$pageId);
    if(!metaArchiveReady($cfg))return ['state'=>'meta_nao_configurada'];
    try {
        $page=($request??'metaArchivePage')($cfg,$country,$pageId,'');
        if(!is_array($page)||!is_array($page['ids']??null)||!is_string($page['after']??null))return ['state'=>'resposta_invalida'];
        return ['state'=>'consulta_aceita','has_results'=>count($page['ids'])>0,'has_more'=>$page['after']!==''];
    } catch(Throwable $e) {
        $safe=['token_invalido_ou_expirado','limite_de_consultas','permissao_insuficiente','indisponivel','consulta_rejeitada','curl_indisponivel','falha_transporte','resposta_invalida','paginacao_invalida','meta_nao_configurada'];
        return ['state'=>in_array($e->getMessage(),$safe,true)?$e->getMessage():'falha_transporte'];
    }
}
