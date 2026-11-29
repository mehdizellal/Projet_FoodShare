<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
chdir(dirname(__DIR__));
$views=['donneur.php','beneficiaire.php','annonces.php','annonce.php','reservations-donneur.php','retrait.php','statistiques.php','profil-donneur.php','profil.php','favoris.php','commandes.php','carte.php','includes/map-panel.php'];
$presentation=['fsPageStart','fsPageEnd','fsErrors','fsField','fsSelect','fsCsrfField','fsPagination','fsLeafletAssets','fsOfferSection','fs_e','fs_text','fs_t','fs_url','fs_icon','fs_json_html','fs_locale'];
function businessCalls(string $source,array $presentation):array {
 $tokens=token_get_all($source);$calls=[];$count=count($tokens);
 for($i=0;$i<$count;$i++){
  $t=$tokens[$i];if(!is_array($t)||$t[0]!==T_STRING||!str_starts_with($t[1],'fs')||in_array($t[1],$presentation,true))continue;
  $j=$i+1;while(isset($tokens[$j])&&is_array($tokens[$j])&&$tokens[$j][0]===T_WHITESPACE)$j++;
  if(($tokens[$j]??null)!=='(')continue;
  $call=$t[1];$depth=0;
  for(;$j<$count;$j++){
   $part=$tokens[$j];if($part==='(')$depth++;if($part===')')$depth--;
   if(!is_array($part)||!in_array($part[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true))$call.=is_array($part)?$part[1]:$part;
   if($depth===0)break;
  }
  $calls[]=$call;
 }
 return $calls;
}
$checks=[];
foreach($views as $path){
 $before=shell_exec('git show 58918f4:'.$path);if(!is_string($before)||$before==='')throw new RuntimeException('Sauvegarde absente : '.$path);
 $after=file_get_contents($path);
 if(businessCalls($before,$presentation)!==businessCalls($after,$presentation))throw new RuntimeException('Appel métier modifié : '.$path);
 $checks[]=$path;echo 'OK appels métier et SQL conservés : '.$path.PHP_EOL;
}
$allowed=[...$views,'includes/member-presentation.php','assets/css/membres.css','assets/css/donneur.css','assets/css/beneficiaire.css','tests/ui-presentation-contracts.php','docs/UI-REFRESH.md'];
exec('git -c core.safecrlf=false diff --name-only 58918f4',$changed,$status);
if($status!==0)throw new RuntimeException('Comparaison Git indisponible.');
foreach($changed as $path)if(!in_array($path,$allowed,true))throw new RuntimeException('Fichier hors périmètre modifié : '.$path);
echo "Périmètre Git conforme : backend, fonctions, configuration, JavaScript et pages publiques inchangés.\n";
