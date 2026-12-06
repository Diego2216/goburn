<?php
declare(strict_types=1);
function creativeMime(string $bytes): ?string {
    if ($bytes==='' || strlen($bytes)>524288) return null;
    $info=@getimagesizefromstring($bytes);
    if (!$info || $info[0]<1 || $info[1]<1 || $info[0]>2400 || $info[1]>2400 || $info[0]*$info[1]>4000000) return null;
    $type=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    return in_array($type,['image/jpeg','image/png','image/webp'],true) && $type===($info['mime'] ?? '') ? $type : null;
}
function creativeSourceValid(string $url): bool {
    return strlen($url)<=2048 && filter_var($url,FILTER_VALIDATE_URL)!==false
        && parse_url($url,PHP_URL_SCHEME)==='https'
        && parse_url($url,PHP_URL_USER)===null && parse_url($url,PHP_URL_PASS)===null;
}
