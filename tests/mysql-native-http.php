<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||!in_array('--allow-foodshare-fixtures',$argv,true)){fwrite(STDERR,"CLI uniquement. Option explicite --allow-foodshare-fixtures requise.\n");exit(2);}
require dirname(__DIR__).'/includes/bootstrap.php';
$db=fsDb();$identity=$db->query('SELECT DATABASE() db,CURRENT_USER() account,@@port port')->fetch();
if($identity['db']!=='foodshare'||(int)$identity['port']!==3306)throw new RuntimeException('Ce contrôle est limité à foodshare en 3306.');
$base='http://localhost/Projet_FoodShare/';
$tag='TEST-CONNEXION-'.date('YmdHis').'-'.bin2hex(random_bytes(3));
$folder=FOODSHARE_ROOT.'/storage/tests';if(!is_dir($folder))mkdir($folder,0700,true);
$results=[];$fixtures=[];
function check(bool $ok,string $label):void {global $results;$results[]=['test'=>$label,'ok'=>$ok];echo ($ok?'OK ':'ECHEC ').$label."\n";if(!$ok)throw new RuntimeException($label);}
function http(string $path,string $jar,?array $data=null,bool $json=false):array {
 global $base;
 $headers=[];$c=curl_init($base.$path);
 curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar,CURLOPT_TIMEOUT=>20,
 CURLOPT_HEADERFUNCTION=>static function($c,$line)use(&$headers){if(str_contains($line,':')){[$k,$v]=explode(':',$line,2);$headers[strtolower(trim($k))]=trim($v);}return strlen($line);},
 CURLOPT_HTTPHEADER=>$json?['Accept: application/json']:[]]);
 if($data!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
 $body=curl_exec($c);$code=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);$error=curl_error($c);curl_close($c);
 if($body===false)throw new RuntimeException('HTTP indisponible : '.$error);
 return ['code'=>$code,'headers'=>$headers,'body'=>$body];
}
function token(array $r):string {
 if(!preg_match('/name="csrf_token" value="([^"]+)"/',$r['body'],$m))throw new RuntimeException('Jeton CSRF absent, HTTP '.$r['code']);
 return html_entity_decode($m[1],ENT_QUOTES,'UTF-8');
}
function form(string $path,string $jar,array $data,bool $json=false):array {
 $get=http($path,$jar);$data['csrf_token']=token($get);return http($path,$jar,$data,$json);
}
try{
 check($identity['account']==='foodshare_app@localhost','PDO utilise foodshare_app et foodshare:3306');
 check(fs_is_database_available(),'Migration native reconnue par PHP');
 $password='Test!'.bin2hex(random_bytes(12)).'Aa9';
 foreach(['beneficiaire'=>'beneficiaire','donneur'=>'donneur_particulier'] as $label=>$role){
  $jar=$folder.'/'.$tag.'-'.$label.'.cookies';
  $email=strtolower($tag.'-'.$label).'@foodshare.test';
  $r=form('inscription.php',$jar,['nom'=>$tag,'prenom'=>'Test '.$label,'email'=>$email,'ville'=>'Ville TEST FoodShare','telephone'=>'+239 0000000','role'=>$role,'password'=>$password,'password_confirmation'=>$password,'accept_conditions'=>'1']);
  check($r['code']===303&&str_ends_with($r['headers']['location']??'',$label==='beneficiaire'?'beneficiaire.php':'profil-donneur.php'),'Inscription HTTP '.$label.' et redirection');
  $s=$db->prepare('SELECT id,mot_de_passe,role,statut,ville FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
  check((bool)$u&&$u['role']===$role&&$u['ville']==='Ville TEST FoodShare','Compte '.$label.' enregistré dans users');
  check(password_verify($password,$u['mot_de_passe'])&&$u['mot_de_passe']!==$password,'Hachage sécurisé du mot de passe '.$label);
  $db->prepare('UPDATE users SET is_demo=1 WHERE id=?')->execute([$u['id']]);
  $fixtures[$label]=['id'=>(int)$u['id'],'email'=>$email,'jar'=>$jar];
  $r=form('deconnexion.php',$jar,[]);
  $r=form('connexion.php',$jar,['email'=>$email,'password'=>$password]);
  check($r['code']===303&&str_ends_with($r['headers']['location']??'',$label==='beneficiaire'?'beneficiaire.php':'profil-donneur.php'),'Connexion HTTP '.$label.' et redirection');
  $r=http($label==='beneficiaire'?'beneficiaire.php':'profil-donneur.php',$jar);
  check($r['code']===200&&str_contains($r['body'],$tag),'Utilisateur '.$label.' relu en MySQL dans sa session');
 }
 $donor=$fixtures['donneur'];$beneficiary=$fixtures['beneficiaire'];
 $r=form('profil-donneur.php',$donor['jar'],['nom_public'=>$tag.' Donneur fictif','etablissement'=>'particulier','description'=>'Profil fictif réservé au contrôle de connexion MySQL.','ville'=>'Ville TEST FoodShare','telephone'=>'+239 0000000','adresse'=>'Adresse fictive TEST FoodShare','latitude'=>'','longitude'=>'','identifiant_pro'=>'']);
 check($r['code']===303&&str_ends_with($r['headers']['location']??'','donneur.php'),'Profil donneur enregistré dans business_profiles');
 $category=(int)$db->query('SELECT id FROM categories ORDER BY id LIMIT 1')->fetchColumn();
 $r=form('annonce.php',$donor['jar'],['titre'=>$tag.' Annonce fictive','description'=>'ANNONCE FICTIVE : contrôle technique MySQL, aucun aliment réel disponible.',
 'categorie_id'=>$category,'quantite_totale'=>5,'unite'=>'portions','max_reservations'=>3,'prix'=>0,'date_preparation'=>date('Y-m-d'),
 'disponible_debut'=>date('Y-m-d\TH:i',time()-3600),'disponible_fin'=>date('Y-m-d\TH:i',time()+86400),
 'retrait_debut'=>date('Y-m-d\TH:i',time()-1800),'retrait_fin'=>date('Y-m-d\TH:i',time()+7200),
 'date_limite'=>date('Y-m-d\TH:i',time()+172800),'adresse'=>'Adresse fictive TEST FoodShare','regime'=>'végétarien',
 'conservation'=>'TEST : conserver au frais.','instructions'=>'TEST : aucune remise réelle.','conformite'=>'1','statut'=>'active']);
 check($r['code']===303&&str_ends_with($r['headers']['location']??'','annonces.php'),'Création annonce par HTTP');
 $s=$db->prepare('SELECT * FROM listings WHERE donor_id=? AND titre=?');$s->execute([$donor['id'],$tag.' Annonce fictive']);$listing=$s->fetch();
 check((bool)$listing&&$listing['statut']==='publiee'&&(int)$listing['quantite_disponible']===5,'Annonce enregistrée dans listings');
 $fixtures['listing']=(int)$listing['id'];
 $r=http('offres.php?q='.urlencode($tag),$folder.'/'.$tag.'-public.cookies');
 check($r['code']===200&&str_contains($r['body'],$tag.' Annonce fictive'),'Annonce visible dans la page publique Offres');
 $r=http('actions/rechercher_offres.php?q='.urlencode($tag),$beneficiary['jar'],null,true);
 check($r['code']===200&&str_contains($r['body'],$tag),'Catalogue JSON connecté à listings');
 $csrf=token(http('beneficiaire.php',$beneficiary['jar']));
 $r=http('actions/toggle_favori.php',$beneficiary['jar'],['csrf_token'=>$csrf,'offre_id'=>$listing['id']],true);
 check($r['code']===200&&(json_decode($r['body'],true)['favorite']??false),'Favori HTTP enregistré dans favorites');
 $r=http('actions/reserver.php',$beneficiary['jar'],['csrf_token'=>$csrf,'offre_id'=>$listing['id'],'quantite'=>1],true);
 check($r['code']===201,'Réservation HTTP enregistrée dans reservations');
 $reservation=json_decode($r['body'],true);$fixtures['reservation']=$reservation['commande_id'];
 $s=$db->prepare('SELECT statut,code_retrait,creneau FROM reservations WHERE id=?');$s->execute([$fixtures['reservation']]);$record=$s->fetch();
 check($record['statut']==='confirmee'&&strlen($record['code_retrait'])===6&&$record['creneau']!=='','Réservation native : statut, code unique de six caractères et créneau');
 $s=$db->prepare('SELECT quantite_disponible FROM listings WHERE id=?');$s->execute([$listing['id']]);
 check((int)$s->fetchColumn()===4,'Stock natif diminué dans la transaction');
 // Pas de fausse déclaration de remise : le test s'arrête avant la validation du retrait.
 foreach(['donneur.php','annonces.php','reservations-donneur.php','statistiques.php','retrait.php'] as $page){
  $r=http($page,$donor['jar']);check($r['code']===200,'Page donneur '.$page);
 }
 foreach(['beneficiaire.php','favoris.php','commandes.php','profil.php','carte.php'] as $page){
  $r=http($page,$beneficiary['jar']);check($r['code']===200,'Page bénéficiaire '.$page);
 }
 // Vérification des protections sans changer de données.
 foreach(['.env','storage/database/','database/install.php'] as $path){
  $r=http($path,$beneficiary['jar']);check(in_array($r['code'],[403,404],true),'Accès HTTP interdit à '.$path);
 }
 $status='passed';
}catch(Throwable $e){$status='failed';echo 'ARRET : '.$e->getMessage()."\n";}
finally{
 $report=['at'=>date(DATE_ATOM),'status'=>$status??'failed','identity'=>$identity,'tag'=>$tag,'fixtures'=>$fixtures,'results'=>$results];
 foreach($report['fixtures'] as &$f)if(is_array($f))unset($f['jar']);unset($f);
 file_put_contents($folder.'/mysql-native-http-latest.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
 echo "Rapport : storage/tests/mysql-native-http-latest.json\n";
}
exit(($status??'failed')==='passed'?0:1);
