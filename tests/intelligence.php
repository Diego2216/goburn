<?php
declare(strict_types=1);
require __DIR__.'/../app/common.php';
require __DIR__.'/../app/intelligence.php';
restore_exception_handler();
function verify(bool $ok,string $reason): void { if (!$ok) throw new RuntimeException($reason); }
verify(validPageId('12345')&&!validPageId('abc'),'ID');
verify(validOfferMarket('BR')&&!validOfferMarket('BR123'),'Mercado');
verify(activityDelta(0,5)===-5 && activityDelta(10,0)===10 && activityDelta(null,5)===null,'Variação');
$db=database();
$db->beginTransaction();
try {
    query("INSERT INTO analyses(title,editorial_text,source_url,visibility,published_at,niche,funnel_type) VALUES('TESTE','TESTE','https://example.com','subscriber',UTC_TIMESTAMP(),'educação','quiz')");
    $id=(int)$db->lastInsertId();
    $a='a@example.invalid'; $b='b@example.invalid';
    verify(setFavorite($a,$id,true)&&setFavorite($a,$id,true)&&setFavorite($b,$id,true),'Favoritar');
    verify((int)query('SELECT COUNT(*) FROM favorites WHERE analysis_id=?',[$id])->fetchColumn()===2,'Idempotência');
    verify(setFavorite($a,$id,false),'Remover');
    verify((int)query('SELECT COUNT(*) FROM favorites WHERE analysis_id=? AND email=?',[$id,$b])->fetchColumn()===1,'Isolamento por conta');
    query('UPDATE analyses SET published_at=NULL WHERE id=?',[$id]);
    verify(!setFavorite($a,$id,true),'Rascunho não pode ser favoritado');
    query('DELETE FROM analyses WHERE id=?',[$id]);
    verify((int)query('SELECT COUNT(*) FROM favorites WHERE analysis_id=?',[$id])->fetchColumn()===0,'Cascata');
    echo "Inteligência: testes de favoritos e validação concluídos.\n";
} finally { $db->rollBack(); }
