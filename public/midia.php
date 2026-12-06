<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
webSession();
$role=memberRole($_SESSION['email'] ?? '');
if (!$role || !in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) { http_response_code(404); exit; }
$id=max(0,(int)($_GET['id'] ?? 0));
$row=query('SELECT c.mime_type,c.image_data FROM creative_previews c JOIN analyses a ON a.id=c.analysis_id WHERE c.analysis_id=?'.($role==='admin'?'':' AND a.published_at<=UTC_TIMESTAMP()'),[$id])->fetch(PDO::FETCH_ASSOC);
if (!$row || !in_array($row['mime_type'],['image/jpeg','image/png','image/webp'],true)) { http_response_code(404); exit; }
$bytes=$row['image_data'];
if (is_resource($bytes)) $bytes=stream_get_contents($bytes);
if (!is_string($bytes)) { http_response_code(404); exit; }
header('Content-Type: '.$row['mime_type']);
header('Content-Length: '.strlen($bytes));
header('Cross-Origin-Resource-Policy: same-origin');
if ($_SERVER['REQUEST_METHOD']==='GET') echo $bytes;
