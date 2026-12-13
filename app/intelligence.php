<?php
declare(strict_types=1);
function funnelTypes(): array {
    return [''=>'Não classificado','vsl'=>'VSL','quiz'=>'Quiz','sales_page'=>'Página de vendas','other'=>'Outro'];
}
function productTypes(): array {
    return [''=>'Não classificado','digital'=>'Infoproduto','physical'=>'Produto físico','subscription'=>'Assinatura','service'=>'Serviço','other'=>'Outro'];
}
function languageCodes(): array {
    return [''=>'Não classificado','pt'=>'Português','en'=>'Inglês','es'=>'Espanhol','fr'=>'Francês','de'=>'Alemão','it'=>'Italiano','other'=>'Outro'];
}
function validPageId(string $id): bool { return preg_match('/^[0-9]{1,64}$/D',$id)===1; }
function validOfferMarket(string $market): bool { return $market==='' || preg_match('/^[A-Z]{2,3}$/D',$market)===1; }
function activityDelta(?int $latest,?int $previous): ?int {
    return $latest===null || $previous===null ? null : $latest-$previous;
}
function setFavorite(string $email,int $id,bool $save): bool {
    if ($email==='' || $id<=0) return false;
    if (!$save) {
        query('DELETE FROM favorites WHERE email=? AND analysis_id=?',[$email,$id]);
        return true;
    }
    if (!query('SELECT 1 FROM analyses WHERE id=? AND published_at<=UTC_TIMESTAMP()',[$id])->fetchColumn()) return false;
    query('INSERT INTO favorites(email,analysis_id,created_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE analysis_id=VALUES(analysis_id)',[$email,$id]);
    return true;
}

/** Parse official public references locally; never fetch a URL or infer ad counts. */
function metaLibraryReference(string $url): array {
    if(strlen($url)>2048 || !filter_var($url,FILTER_VALIDATE_URL))throw new InvalidArgumentException('Link Meta inválido.');
    $p=parse_url($url);
    if(($p['scheme']??'')!=='https'||!in_array(strtolower($p['host']??''),['facebook.com','www.facebook.com','m.facebook.com'],true)||isset($p['user'])||isset($p['pass'])||($p['port']??443)!==443||!in_array($p['path']??'',['/ads/library','/ads/library/'],true))throw new InvalidArgumentException('Use um link HTTPS oficial da Biblioteca de Anúncios.');
    $ids=[];
    foreach(explode('&',$p['query']??'') as $pair){
        [$key,$value]=array_pad(explode('=',$pair,2),2,'');
        $key=urldecode($key);$value=urldecode($value);
        if(!in_array($key,['id','view_all_page_id'],true))continue;
        if(isset($ids[$key])||!validPageId($value))throw new InvalidArgumentException('Identificador Meta inválido ou repetido.');
        $ids[$key]=$value;
    }
    if(!$ids)throw new InvalidArgumentException('O link precisa conter o ID do anúncio ou da página.');
    $ad=$ids['id']??'';$page=$ids['view_all_page_id']??'';
    return ['ad_id'=>$ad,'page_id'=>$page,'url'=>'https://www.facebook.com/ads/library/?'.http_build_query($ad!==''?['id'=>$ad]:['view_all_page_id'=>$page])];
}
function metaLibraryBatch(string $input): array {
    if(strlen($input)>65536)throw new InvalidArgumentException('Limite de 64 KB.');
    $lines=preg_split('/\r\n|\r|\n/',$input);$out=[];
    $total=0;
    foreach($lines as $i=>$line){
        if(trim($line)==='')continue;
        if(++$total>200)throw new InvalidArgumentException('Limite de 200 links.');
        try{$ref=metaLibraryReference(trim($line));}catch(InvalidArgumentException $e){throw new InvalidArgumentException('Linha '.($i+1).': '.$e->getMessage());}
        if(isset($out[$ref['url']])&&$out[$ref['url']]['page_id']!==$ref['page_id'])throw new InvalidArgumentException('Referências conflitantes para o mesmo anúncio.');
        $out[$ref['url']]=$ref;
    }
    if(!$out)throw new InvalidArgumentException('Informe pelo menos um link.');
    return array_values($out);
}
