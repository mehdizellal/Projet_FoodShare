<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/bootstrap.php';
$metadata=json_decode(file_get_contents(FOODSHARE_ROOT.'/docs/functions-metadata.json'),true,512,JSON_THROW_ON_ERROR);
$files=[];$it=new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator(FOODSHARE_ROOT,FilesystemIterator::SKIP_DOTS),static function($file){
 return !$file->isDir()||!in_array($file->getFilename(),['.git','vendor','storage','uploads','runtime','Microsoft'],true);
}));
foreach($it as $file)if($file->isFile()&&$file->getExtension()==='php')$files[str_replace('\\','/',substr($file->getPathname(),strlen(FOODSHARE_ROOT)+1))]=file_get_contents($file->getPathname());
$readme=file_get_contents(FOODSHARE_ROOT.'/README.md');
$marker="<!-- generated-functions -->";$readme=explode($marker,$readme)[0].$marker."\n";
foreach($metadata as $name=>$m){
 $f=new ReflectionFunction($name);$path=str_replace('\\','/',substr($f->getFileName(),strlen(FOODSHARE_ROOT)+1));
 $params=[];$example=[];
 foreach($f->getParameters() as $p){$params[]=(string)$p->getType().' $'.$p->getName().($p->isOptional()?' (facultatif)':'');$example[]='$'.$p->getName();}
 $body=implode('',array_slice(file($f->getFileName()),$f->getStartLine()-1,$f->getEndLine()-$f->getStartLine()+1));
 preg_match_all('/\\b([a-z_][a-z0-9_]*)\\s*\\(/i',$body,$matches);$native=[];
 foreach(array_unique($matches[1]) as $called)if(function_exists($called)&&(new ReflectionFunction($called))->isInternal())$native[]=$called;
 sort($native);$calls=[];
 foreach($files as $source=>$content){
  $withoutDefinition=preg_replace('/function\\s+'.preg_quote($name,'/').'\\s*\\(/i','definition(',$content);
  if(preg_match('/\\b'.preg_quote($name,'/').'\\s*\\(/i',$withoutDefinition))$calls[]=$source;
 }
 $readme.="\n### ".$name."()\n\n";
 $readme.="**Fichier :** [".$path."](".$path.") · ligne ".$f->getStartLine().".\n\n";
 $readme.="**Objectif :** ".$m['goal']."\n\n";
 $readme.="**Paramètres :** ".($params?implode(' ; ',$params):'Aucun.')."\n\n";
 $readme.="**Retour :** `".$f->getReturnType()."` — ".$m['result']."\n\n**Traitement :**\n\n";
 foreach($m['steps'] as $i=>$step)$readme.=($i+1).". ".rtrim($step,'.').".\n";
 $readme.="\n**Fonctions PHP natives :** ".($native?implode(', ',array_map(static fn($n)=>'`'.$n.'()`',$native)):'Les accès PDO ou les fonctions métier appelées effectuent le traitement').".\n\n";
 $readme.="**Modules appelants :** ".implode(', ',array_map(static fn($p)=>'`'.$p.'`',$calls)).".\n\n";
 $readme.="**Exemple :** `".$name."(".implode(', ',$example).");`\n\n";
 $readme.="**Sécurité :** ".$m['security']."\n\n**Exceptions et erreurs :** ".$m['errors']."\n";
}
file_put_contents(FOODSHARE_ROOT.'/README.md',$readme);
echo count($metadata)." fonctions métier documentées dans README.md.\n";
