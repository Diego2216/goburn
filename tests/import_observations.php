<?php
declare(strict_types=1);
require __DIR__.'/../app/import_observations.php';
function verify(bool $ok,string $msg): void{if(!$ok)throw new RuntimeException($msg);}
$h="page_id,market,observed_at,active_ads,source_label,source_url\n";
$r="123,BR,2020-01-01 00:00:00,0,Consulta autorizada,https://example.com/ad\n";
verify(parseObservations($h.$r)[0][3]===0,'Zero é válido');
foreach([$h,$h.$r.$r,$h.str_replace(',0,',',-1,',$r),$h.str_replace('https:','http:',$r),$h.str_replace('2020-01-01','2020-02-30',$r)] as $bad){$rejected=false;try{parseObservations($bad);}catch(InvalidArgumentException){$rejected=true;}verify($rejected,'CSV inválido aceito');}
echo "Validação CSV concluída.\n";
