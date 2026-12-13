<?php
declare(strict_types=1);
// A source must be authorized; importing a file does not establish that authorization.
function parseObservations(string $csv): array {
    if (strlen($csv)>262144) throw new InvalidArgumentException('CSV acima de 256 KB.');
    $stream=fopen('php://temp','w+');
    if (!$stream) throw new RuntimeException('Arquivo indisponível.');
    try {
        fwrite($stream,preg_replace('/^\xEF\xBB\xBF/','',$csv)); rewind($stream);
        $header=fgetcsv($stream,0,',','"','');
        if ($header!==['page_id','market','observed_at','active_ads','source_label','source_url']) throw new InvalidArgumentException('Cabeçalho CSV inválido.');
        $out=[]; $seen=[]; $line=1;
        while (($r=fgetcsv($stream,0,',','"',''))!==false) {
            $line++;
            if ($r===[null]) continue;
            if (count($out)>=500 || count($r)!==6) throw new InvalidArgumentException("Linha $line: limite de linhas ou colunas incorreto.");
            [$id,$market,$at,$count,$label,$url]=array_map(static fn($v)=>trim((string)$v),$r);
            $market=strtoupper($market);
            $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$at,new DateTimeZone('UTC'));
            $validDate=$date && $date->format('Y-m-d H:i:s')===$at && $date->getTimestamp()<=time() && $at>='2000-01-01 00:00:00';
            if (!preg_match('/^[0-9]{1,64}$/D',$id) || !preg_match('/^[A-Z]{2,3}$/D',$market) || !$validDate ||
                !preg_match('/^(0|[1-9][0-9]{0,9})$/D',$count) || (float)$count>4294967295 || $label==='' || strlen($label)>120 ||
                strlen($url)>2048 || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_USER)!==null || parse_url($url,PHP_URL_PASS)!==null) {
                throw new InvalidArgumentException("Linha $line: dados inválidos. Revise ID, mercado, data UTC, contagem e fonte HTTPS.");
            }
            $key=$id.'|'.$market.'|'.$at;
            if(isset($seen[$key])) throw new InvalidArgumentException("Linha $line: registro duplicado no arquivo.");
            $seen[$key]=true;
            $out[]=[$id,$market,$at,(int)$count,$label,$url];
        }
        if (!$out) throw new InvalidArgumentException('Nenhum registro no CSV.');
        return $out;
    } finally { fclose($stream); }
}
function importObservations(array $rows): array {
    $db=database(); $db->beginTransaction(); $added=0;$existing=0;
    try {
        foreach($rows as $r) {
            // A repeat import must not overwrite a prior observation.
            $s=query('SELECT active_ads,source_label,source_url FROM observations WHERE page_id=? AND market=? AND observed_at=? FOR UPDATE',array_slice($r,0,3));
            $old=$s->fetch(PDO::FETCH_ASSOC);
            if($old) {
                if ((int)$old['active_ads']!==$r[3] || $old['source_label']!==$r[4] || $old['source_url']!==$r[5]) throw new InvalidArgumentException('Conflito com observação existente. Nenhum registro foi alterado.');
                $existing++; continue;
            }
            query('INSERT INTO observations(page_id,market,observed_at,active_ads,source_label,source_url) VALUES(?,?,?,?,?,?)',$r);
            $added++;
        }
        $db->commit(); return [$added,$existing];
    } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
}

/** Input comes only from a validated, administrator-confirmed session preview. */
function saveMetaDrafts(array $refs): array {
    if (!$refs || count($refs)>200) throw new InvalidArgumentException('Revise o lote antes de salvar.');
    $db=database();
    if ((int)query("SELECT GET_LOCK('goburn_meta_drafts', 3)")->fetchColumn()!==1) {
        throw new InvalidArgumentException('Outra importação está em andamento. Tente novamente.');
    }
    try {
        $db->beginTransaction();
        $pages=array_column($refs,'page_id','url');
        $urls=array_keys($pages);
        $marks=implode(',',array_fill(0,count($urls),'?'));
        $found=query("SELECT id, source_url, page_id FROM analyses WHERE source_url IN ($marks) ORDER BY id FOR UPDATE",$urls);
        $known=[];
        foreach ($found as $item) {
            $url=$item['source_url'];
            $known[$url] ??= (int)$item['id'];
            $page=$pages[$url]??'';
            if ($page!=='' && ($item['page_id']??'')!=='' && $page!==$item['page_id']) {
                throw new InvalidArgumentException('O anúncio já está associado a outra página. Revise o lote.');
            }
        }
        $ids=[];$added=0;
        foreach ($refs as $ref) {
            $url=$ref['url'];
            if (!isset($known[$url])) {
                $title=$ref['ad_id']!==''?'Anúncio Meta '.$ref['ad_id']:'Página Meta '.$ref['page_id'];
                query("INSERT INTO analyses (title,editorial_text,source_url,visibility,page_id,published_at) VALUES (?,'',?,'subscriber',?,NULL)",
                    [$title,$url,$ref['page_id']===''?null:$ref['page_id']]);
                $known[$url]=(int)$db->lastInsertId();
                $added++;
            }
            $ids[]=$known[$url];
        }
        $db->commit();
        return [$added,$ids];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    } finally {
        query("SELECT RELEASE_LOCK('goburn_meta_drafts')")->fetchColumn();
    }
}
