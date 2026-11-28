<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
$filters=[];
foreach(['q','location','location2','category','sort','donor','lat','lng'] as $k)$filters[$k]=is_string($_GET[$k]??null)?mb_substr($_GET[$k],0,200):'';
foreach(['availability','provider'] as $k)$filters[$k]=array_values(array_filter((array)($_GET[$k]??[]),'is_string'));
if(($_GET['favorites']??'')==='1'){
 $u=fs_current_user();
 if($u&&$u['role']==='beneficiaire')$filters['favorite_user']=$u['id'];
 else $filters['ids']=is_array($_GET['ids']??null)?array_slice($_GET['ids'],0,100):[];
}
try{fs_json(fsGetAvailableListings($filters,max(1,(int)($_GET['page']??1)),6));}
catch(Throwable $e){fs_json(['error'=>fsPublicError($e),'offers'=>[],'total'=>0],503);}
