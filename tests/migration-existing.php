<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('FOODSHARE_DB_PORT')!=='33077'||getenv('FOODSHARE_DB_NAME')!=='foodshare_test')exit("Instance isolée requise.\n");
require dirname(__DIR__).'/includes/bootstrap.php';
$legacy='foodshare_legacy_test_'.bin2hex(random_bytes(4));
$db=new PDO('mysql:host=127.0.0.1;port=33077;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE DATABASE `'.$legacy.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$db->exec('USE `'.$legacy.'`');
$schema=explode('-- Pas de suppression',file_get_contents(FOODSHARE_ROOT.'/database/foodshare.sql'))[0];
$schema=preg_replace('/CREATE DATABASE IF NOT EXISTS foodshare[^;]*;|USE foodshare;/i','',$schema);
foreach(explode(';',$schema) as $sql)if(trim($sql)!=='')$db->exec($sql);
$hash=fsHashPassword('LegacyTest!2026');
$db->prepare("INSERT INTO users(nom,prenom,email,password_hash,role,type_offreur) VALUES('Test','Donneur','legacy-donor@example.test',?,'offreur','particulier'),('Test','Bénéficiaire','legacy-member@example.test',?,'beneficiaire',NULL)")->execute([$hash,$hash]);
$db->exec("INSERT INTO categories(nom,slug) VALUES('Ancienne catégorie','ancienne-categorie')");
$db->exec("INSERT INTO offres(titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude) VALUES('Annonce historique','Données à conserver',1,1,'assets/images/pains.jpg',0,5,'Ville test','00000',CURRENT_DATE+INTERVAL 1 DAY,'12:00','14:00',45.76,4.85)");
$db->exec("INSERT INTO commandes(beneficiaire_id,offre_id,quantite,montant_total) VALUES(2,1,2,0)");
$db->exec('INSERT INTO favoris(user_id,offre_id) VALUES(2,1)');
$before=$db->query('SELECT id,email,password_hash FROM users ORDER BY id')->fetchAll();
$environment=array_merge(getenv(),['FOODSHARE_DB_NAME'=>$legacy]);
for($i=0;$i<2;$i++){
 $pipes=[];$process=proc_open([PHP_BINARY,FOODSHARE_ROOT.'/database/install.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,FOODSHARE_ROOT,$environment);
 fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($process)!==0)throw new RuntimeException($out.$err);echo $out;
}
$checks=[
 'Comptes et hachages historiques conservés'=>$before===$db->query('SELECT id,email,password_hash FROM users ORDER BY id')->fetchAll(),
 'Annonce existante conservée'=>(int)$db->query('SELECT COUNT(*) FROM offres')->fetchColumn()===1,
 'Stock disponible historique conservé'=>(int)$db->query('SELECT quantite_disponible FROM offres WHERE id=1')->fetchColumn()===5,
 'Stock total déduit des réservations'=>(int)$db->query('SELECT quantite_totale FROM offres WHERE id=1')->fetchColumn()===7,
 'Commande et favori conservés'=>(int)$db->query('SELECT COUNT(*) FROM commandes')->fetchColumn()===1&&(int)$db->query('SELECT COUNT(*) FROM favoris')->fetchColumn()===1,
 'Historique de migration sans doublon'=>(int)$db->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn()===1,
 'Ancienne annonce non certifiée masquée'=>(int)$db->query('SELECT conformite FROM offres WHERE id=1')->fetchColumn()===0
];
foreach($checks as $label=>$valid){if(!$valid)throw new RuntimeException($label);echo "OK $label\n";}
file_put_contents(__DIR__.'/runtime/migration-results.json',json_encode(['date'=>date(DATE_ATOM),'checks'=>count($checks),'database'=>$legacy,'success'=>true],JSON_PRETTY_PRINT));
echo count($checks)." contrôles de migration existante réussis.\n";
