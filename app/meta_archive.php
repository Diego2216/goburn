<?php
declare(strict_types=1);

/** Commercial coverage only. No political queries, scraping or implicit country substitution. */
function metaCommercialCountries(): array {
    return explode(' ','AT BE BG HR CY CZ DK EE FI FR DE GR HU IE IT LV LT LU MT NL PL PT RO SK SI ES SE GB');
}
function metaArchiveConfig(string $dir): array {
    $path=$dir.'/meta.php';
    if(!is_file($path)||is_link($path))return [];
    $cfg=require $path;
    return is_array($cfg)?$cfg:[];
}
function metaArchiveReady(array $cfg): bool {
    return is_string($cfg['token']??null)&&preg_match('/^[A-Za-z0-9._-]{20,4096}$/D',$cfg['token'])===1
        && is_string($cfg['version']??null)&&preg_match('/^v[0-9]{1,2}\.[0-9]$/D',$cfg['version'])===1;
}
function metaArchiveParams(string $country,string $pageId,string $after=''): array {
    if(!in_array($country,metaCommercialCountries(),true))throw new InvalidArgumentException('Mercado sem cobertura comercial oficial.');
    if(!preg_match('/^[0-9]{1,64}$/D',$pageId))throw new InvalidArgumentException('ID de pagina invalido.');
    if(strlen($after)>4096||preg_match('/[\x00-\x1f\x7f]/',$after))throw new InvalidArgumentException('Cursor invalido.');
    $params=['ad_reached_countries'=>json_encode([$country]),'search_page_ids'=>json_encode([$pageId]),'ad_type'=>'ALL','ad_active_status'=>'ACTIVE','fields'=>'id,page_id,page_name,ad_delivery_start_time,ad_delivery_stop_time,publisher_platforms,languages','limit'=>100];
    if($after!=='')$params['after']=$after;
    return $params;
}
function metaArchiveError(int $http,int $code): string {
    if($code===190||$http===401)return 'token_invalido_ou_expirado';
    if($http===429||in_array($code,[4,17,32,613,80004],true))return 'limite_de_consultas';
    if($http===403||in_array($code,[10,200],true))return 'permissao_insuficiente';
    return $http>=500?'indisponivel':'consulta_rejeitada';
}
/** Never follow paging.next (may contain credentials). Use only its opaque cursor. */
function metaArchivePage(array $cfg,string $country,string $pageId,string $after=''): array {
    $params=metaArchiveParams($country,$pageId,$after);
    if(!metaArchiveReady($cfg))throw new RuntimeException('meta_nao_configurada');
    if(!function_exists('curl_init'))throw new RuntimeException('curl_indisponivel');
    $url='https://graph.facebook.com/'.$cfg['version'].'/ads_archive?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
    $ch=curl_init($url);$body='';
    if($ch===false)throw new RuntimeException('falha_transporte');
    try {
        curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>2097152)return 0;$body.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        if($ok===false)throw new RuntimeException('falha_transporte');
        return metaArchiveDecode($body,$http,$pageId,$after);
    } finally {curl_close($ch);}
}
/** Parse provider response without network access; retain only IDs and continuation. */
function metaArchiveDecode(string $body,int $http,string $pageId,string $after=''): array {
    $json=json_decode($body,true,32);
    if($http!==200)throw new RuntimeException(metaArchiveError($http,is_array($json)?(int)($json['error']['code']??0):0));
    if(!is_array($json))throw new RuntimeException('resposta_invalida');
    if(isset($json['error']))throw new RuntimeException(metaArchiveError($http,(int)($json['error']['code']??0)));
    if(!is_array($json['data']??null)||!array_is_list($json['data']))throw new RuntimeException('resposta_invalida');
    $ids=[];
    foreach($json['data'] as $row){
        if(!is_array($row)||!is_string($row['id']??null)||!preg_match('/^[0-9]{1,64}$/D',$row['id'])||($row['page_id']??null)!==$pageId)throw new RuntimeException('resposta_invalida');
        $ids[]=$row['id'];
    }
    $next='';
    if(isset($json['paging']['next'])){
        $next=$json['paging']['cursors']['after']??null;
        if(!is_string($next)||$next===''||$next===$after||strlen($next)>4096||preg_match('/[\x00-\x1f\x7f]/',$next))throw new RuntimeException('paginacao_invalida');
    }
    return ['ids'=>$ids,'after'=>$next];
}
/** Bounded read-only query. A partial count must never be recorded as a complete observation. */
function metaArchiveCount(array $cfg,string $country,string $pageId,int $maxPages=5,?callable $request=null): array {
    if($maxPages<1||$maxPages>10)throw new InvalidArgumentException('Limite de paginas invalido.');
    $ids=[];$after='';$seen=[];
    for($i=0;$i<$maxPages;$i++){
        $page=($request??'metaArchivePage')($cfg,$country,$pageId,$after);
        foreach($page['ids'] as $id)$ids['ad:'.$id]=true;
        $after=$page['after'];
        if($after==='')return ['count'=>count($ids),'complete'=>true,'pages'=>$i+1];
        if(isset($seen[$after]))throw new RuntimeException('paginacao_invalida');
        $seen[$after]=true;
    }
    return ['count'=>count($ids),'complete'=>false,'pages'=>$maxPages];
}
