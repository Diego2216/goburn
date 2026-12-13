<?php
declare(strict_types=1);
require ($argv[1]??dirname(__DIR__)).'/app/intelligence.php';
function ck(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function reject(string $s,string $label):void {try{metaLibraryBatch($s);}catch(InvalidArgumentException){ck(true,$label);return;}throw new RuntimeException($label);}
$ref='https://www.facebook.com/ads/library/?id=123&view_all_page_id=456';
ck(metaLibraryReference($ref)===['ad_id'=>'123','page_id'=>'456','url'=>'https://www.facebook.com/ads/library/?id=123'],'IDs distinct');
ck(count(metaLibraryBatch($ref."\n".$ref))===1,'deduplicate');
ck(count(metaLibraryBatch(str_repeat($ref."\n",200)))===1,'200 references accepted');
reject(rtrim(str_repeat($ref."\n",201)),'201 rejected');
reject($ref."\n".str_replace('456','789',$ref),'conflicting page ID');
reject('https://facebook.com.example.invalid/ads/library/?id=123','fake host');
reject('https://www.facebook.com/ads/library/?id=123&id=456','duplicate parameter');
reject('https://user:pass@www.facebook.com/ads/library/?id=123','credential URL');
reject('http://www.facebook.com/ads/library/?id=123','HTTP rejected');
reject('https://www.facebook.com/ads/library/?id=abc','non-numeric ID');
ck(activityDelta(0,5)===-5 && activityDelta(null,5)===null,'missing is not zero');
