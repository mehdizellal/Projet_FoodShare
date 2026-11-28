<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$c=require dirname(__DIR__).'/config/database.php';
try{
 $admin=getenv('FOODSHARE_DB_ADMIN_USER')?:$c['username'];
 $password=getenv('FOODSHARE_DB_ADMIN_PASSWORD');if($password===false)$password=$c['password'];
 $dsn="mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
 $db=new PDO($dsn,$admin,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 if($c['database']!=='foodshare')throw new RuntimeException('Provisionnement limité explicitement à foodshare.');
 $exists=$db->query("SELECT COUNT(*) FROM mysql.user WHERE User='foodshare_app' AND Host='localhost'")->fetchColumn();
 if($exists){
  if($c['username']!=='foodshare_app')throw new RuntimeException('foodshare_app existe déjà : son mot de passe ne sera pas remplacé.');
  $app=new PDO($dsn,$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  echo "Compte foodshare_app déjà configuré et connexion vérifiée.\n";exit;
 }
 $secret=bin2hex(random_bytes(32));
 $db->exec("CREATE USER 'foodshare_app'@'localhost' IDENTIFIED BY ".$db->quote($secret));
 $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON `foodshare`.* TO 'foodshare_app'@'localhost'");
 $app=new PDO($dsn,'foodshare_app',$secret,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $identity=$app->query('SELECT CURRENT_USER() account,DATABASE() db,@@port port')->fetch(PDO::FETCH_ASSOC);
 $app->query('SELECT id FROM fs_users LIMIT 0');
 $file=dirname(__DIR__).'/.env';$env=file_get_contents($file);
 if($env===false)throw new RuntimeException('.env absent ; aucune configuration changée.');
 $set=static function(string $key,string $value)use(&$env):void {
  if(str_contains($value,"\n")||str_contains($value,"\r"))throw new RuntimeException('Valeur locale invalide.');
  $line=$key.'="'.$value.'"';
  if(preg_match('/^'.preg_quote($key,'/').'=/m',$env))$env=preg_replace_callback('/^'.preg_quote($key,'/').'=.*$/m',static fn()=>$line,$env);
  else $env=rtrim($env)."\n".$line."\n";
 };
 // Les identifiants administrateur restent uniquement dans le même .env ignoré par Git.
 $set('FOODSHARE_DB_ADMIN_USER',$admin);$set('FOODSHARE_DB_ADMIN_PASSWORD',$password);
 $set('FOODSHARE_DB_USER','foodshare_app');$set('FOODSHARE_DB_PASSWORD',$secret);
 if(file_put_contents($file,$env,LOCK_EX)===false)throw new RuntimeException('Écriture .env impossible.');
 echo "Compte dédié testé : {$identity['account']} / {$identity['db']} / port {$identity['port']}.\n";
 echo "Privilèges accordés : SELECT, INSERT, UPDATE, DELETE sur foodshare uniquement. .env mis à jour sans affichage des secrets.\n";
}catch(Throwable $e){
 fwrite(STDERR,$e instanceof PDOException?'Provisionnement refusé (code '.($e->errorInfo[1]??$e->getCode())."). Aucun secret affiché.\n":$e->getMessage()."\n");exit(1);
}
