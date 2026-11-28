<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/bootstrap.php';
$u=fsRequireRole('beneficiaire');
try{
 $lat=$_GET['lat']??'';$lng=$_GET['lng']??'';
 if($lat!==''||$lng!=='')[$lat,$lng]=fsCoordinates($lat,$lng,true);else $lat=$lng=null;
 $radius=filter_var($_GET['radius']??5,FILTER_VALIDATE_FLOAT);
 $city=is_string($_GET['city']??null)?mb_substr(trim($_GET['city']),0,100):'';
 fs_json(['donors'=>fsGetNearbyDonors($lat,$lng,$radius===false?0:$radius,$city)]);
}catch(Throwable $e){fs_json(['error'=>fsPublicError($e)],422);}
