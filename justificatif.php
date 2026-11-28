<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';$u=fsRequireRole('administrateur');
$p=fsOne('SELECT justificatif FROM fs_donor_profiles WHERE user_id=?',[(int)($_GET['id']??0)]);
$path=$p['justificatif']??'';
if(!preg_match('~^storage/verification/[a-f0-9]{40}\\.(pdf|jpg|png|webp)$~',$path)||!is_file(FOODSHARE_ROOT.'/'.$path)){http_response_code(404);exit;}
header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="justificatif.'.pathinfo($path,PATHINFO_EXTENSION).'"');
readfile(FOODSHARE_ROOT.'/'.$path);
