<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$settings=require dirname(__DIR__).'/config/database.php';
$phase='connexion';$lock=null;
try {
 if(!preg_match('/^[A-Za-z0-9_]+$/',$settings['database']))throw new RuntimeException('Nom de base invalide.');
 $adminUser=getenv('FOODSHARE_DB_ADMIN_USER')?:$settings['username'];
 $adminPassword=getenv('FOODSHARE_DB_ADMIN_PASSWORD');
 if($adminPassword===false)$adminPassword=$settings['password'];
 $db=new PDO("mysql:host={$settings['host']};port={$settings['port']};dbname={$settings['database']};charset=utf8mb4",$adminUser,$adminPassword,[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
 $identity=$db->query('SELECT DATABASE() db,CURRENT_USER() account,@@port port,VERSION() version')->fetch();
 echo "Connexion : {$identity['account']} / {$identity['db']} / port {$identity['port']} / {$identity['version']}.\n";
 // Une base existante est exigée : aucune création ni modification d'une autre base.
 $phase='vérification du schéma';
 $columns=$db->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','listings','reservations')")->fetchAll();
 $present=[];foreach($columns as $c)$present[$c['TABLE_NAME']][$c['COLUMN_NAME']]=true;
 if(!isset($present['users']['mot_de_passe'],$present['listings']['donor_id'],$present['reservations']['beneficiary_id']))
  throw new RuntimeException('Cette installation attend le schéma natif users/listings/reservations. Aucun ancien schéma français ne sera superposé. Pour une base vide, importer database/schema.sql puis relancer.');
 $lock='foodshare-install-'.$settings['database'];
 $s=$db->prepare('SELECT GET_LOCK(?,10)');$s->execute([$lock]);
 if((int)$s->fetchColumn()!==1){$lock=null;throw new RuntimeException('Une installation est déjà en cours.');}
 $version='20261127_native_schema_v2';
 $s=$db->prepare('SELECT version FROM schema_migrations WHERE version=?');$s->execute([$version]);
 if(!$s->fetchColumn()){
  $phase='sauvegarde';
  require __DIR__.'/snapshot.php';
  $backup=fsDatabaseSnapshot($db);
  echo "Sauvegarde préalable : $backup\n";
  $phase='migration native';
  $migrate=require __DIR__.'/migrations/20261127_native.php';$migrate($db);
  $db->prepare('INSERT INTO schema_migrations(version) VALUES(?)')->execute([$version]);
  echo "Migration $version appliquée.\n";
 }else echo "Migration $version déjà appliquée ; aucune donnée réimportée.\n";
 $phase='contrôle des clés étrangères';
 $incompatible=$db->query("SELECT k.CONSTRAINT_NAME,k.TABLE_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME
 FROM information_schema.KEY_COLUMN_USAGE k
 JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA=k.TABLE_SCHEMA AND c.TABLE_NAME=k.TABLE_NAME AND c.COLUMN_NAME=k.COLUMN_NAME
 JOIN information_schema.COLUMNS p ON p.TABLE_SCHEMA=k.REFERENCED_TABLE_SCHEMA AND p.TABLE_NAME=k.REFERENCED_TABLE_NAME AND p.COLUMN_NAME=k.REFERENCED_COLUMN_NAME
 WHERE k.TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL AND c.COLUMN_TYPE<>p.COLUMN_TYPE")->fetchAll();
 if($incompatible)throw new RuntimeException('Types de clés étrangères incompatibles : '.json_encode($incompatible,JSON_UNESCAPED_UNICODE));
 $n=(int)$db->query('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE()')->fetchColumn();
 echo "$n clés étrangères compatibles. Installation terminée ; tables et données existantes conservées.\n";
}catch(Throwable $e){
 $code=$e instanceof PDOException?(int)($e->errorInfo[1]??0):0;
 $detail=$e instanceof PDOException?match($code){
  1045=>'Authentification refusée : vérifier le serveur/port et le couple utilisateur/mot de passe dans .env.',
  1049=>'Base absente sur ce serveur : vérifier le port, sans créer une seconde base par erreur.',
  1142,1227=>'Privilèges insuffisants : utiliser les variables locales FOODSHARE_DB_ADMIN_USER et FOODSHARE_DB_ADMIN_PASSWORD pour les migrations.',
  3780=>'Colonnes de clé étrangère incompatibles. '.($e->errorInfo[2]??''),
  default=>'Erreur SQL '.$code.' ; consulter le schéma et les droits du compte de migration.'
 }:$e->getMessage();
 fwrite(STDERR,"Installation interrompue pendant $phase : $detail\n");exit(1);
}finally{
 if($lock!==null&&isset($db)){$s=$db->prepare('SELECT RELEASE_LOCK(?)');$s->execute([$lock]);}
}
