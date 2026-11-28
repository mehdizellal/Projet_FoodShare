<?php
declare(strict_types=1);
function fsDatabaseSnapshot(PDO $db): string {
 $folder=dirname(__DIR__).'/storage/database';
 if(!is_dir($folder)&&!mkdir($folder,0700,true))throw new RuntimeException('Sauvegarde impossible : dossier de stockage.');
 $path=$folder.'/foodshare-before-native-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sql';
 $file=fopen($path,'xb');if(!$file)throw new RuntimeException('Sauvegarde impossible : ouverture du fichier.');
 $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
 try{
  fwrite($file,"-- Sauvegarde de la base courante uniquement. Aucun compte MySQL ni mot de passe de connexion.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
  foreach($db->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as $entry){
   $table=str_replace('`','``',$entry[0]);
   $ddl=$db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
   fwrite($file,$ddl.";\n");
   $s=$db->query("SELECT * FROM `$table`");
   while($row=$s->fetch(PDO::FETCH_ASSOC)){
    $keys=implode(',',array_map(static fn($k)=>'`'.str_replace('`','``',$k).'`',array_keys($row)));
    $values=implode(',',array_map(static fn($v)=>$v===null?'NULL':$db->quote((string)$v),array_values($row)));
    fwrite($file,"INSERT INTO `$table` ($keys) VALUES ($values);\n");
   }
  }
  fwrite($file,"SET FOREIGN_KEY_CHECKS=1;\n");$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}finally{fclose($file);}
 return 'storage/database/'.basename($path);
}
