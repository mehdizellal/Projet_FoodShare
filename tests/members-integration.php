<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(getenv('FOODSHARE_DB_PORT')!=='33077'||getenv('FOODSHARE_DB_NAME')!=='foodshare_test')exit("Tests réservés à FOODSHARE_DB_PORT=33077 et FOODSHARE_DB_NAME=foodshare_test.\n");
require dirname(__DIR__).'/includes/bootstrap.php';
$base='http://127.0.0.1:8089/';$checks=[];$cookies=[];$prefix='FS-TEST-'.bin2hex(random_bytes(5));
$dir=__DIR__.'/runtime';if(!is_dir($dir))mkdir($dir,0750,true);
$png=$dir.'/test-photo.png';file_put_contents($png,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jp1sAAAAASUVORK5CYII='));
function ok(bool $condition,string $label): void {global $checks;if(!$condition)throw new RuntimeException($label);$checks[]=$label;echo 'OK '.$label."\n";}
function browser(): string {global $cookies;$f=tempnam(sys_get_temp_dir(),'fs-test-');$cookies[]=$f;return $f;}
function request(string $cookie,string $path,?array $form=null,bool $json=false,bool $upload=false): array {
 global $base;$c=curl_init($base.$path);
 curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false]);
 if($form!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$upload?$form:http_build_query($form)]);
 if($json)curl_setopt($c,CURLOPT_HTTPHEADER,['Accept: application/json']);
 $body=curl_exec($c);if($body===false)throw new RuntimeException(curl_error($c));
 $out=['status'=>curl_getinfo($c,CURLINFO_RESPONSE_CODE),'body'=>$body,'redirect'=>curl_getinfo($c,CURLINFO_REDIRECT_URL)];
 curl_close($c);$out['json']=$json?json_decode($body,true):null;return $out;
}
function csrf(array $response): string {preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$response['body'],$m);if(empty($m[1]))throw new RuntimeException('Jeton CSRF absent : '.substr($response['body'],0,200));return $m[1];}
function register(string $cookie,string $role,string $suffix): array {
 global $prefix;$email=strtolower($prefix.'-'.$suffix).'@example.test';
 $form=['prenom'=>'Test','nom'=>'<Équipe>','email'=>$email,'ville'=>'Ville de test','telephone'=>'+239 123 4567','role'=>$role,'password'=>'TestFood!2026','password_confirmation'=>'TestFood!2026','accept_conditions'=>'1','csrf_token'=>csrf(request($cookie,'inscription.php'))];
 $r=request($cookie,'inscription.php',$form);
 ok($r['status']===303,'Inscription '.$suffix.' et redirection');
 return [fsOne('SELECT * FROM users WHERE email=?',[$email]),$r,$form];
}
function listingData(string $token,string $title): array {
 $now=new DateTimeImmutable();
 return ['csrf_token'=>$token,'titre'=>$title,'description'=>'Aliments de test isolé, jamais des commerces réels.','categorie_id'=>fsOne('SELECT id FROM categories ORDER BY id LIMIT 1')['id'],'quantite_totale'=>10,'unite'=>'portions','max_reservations'=>'','prix'=>'0','date_preparation'=>date('Y-m-d'),
 'date_limite'=>$now->modify('+3 days')->format('Y-m-d\TH:i'),'disponible_debut'=>$now->modify('-10 minutes')->format('Y-m-d\TH:i'),'disponible_fin'=>$now->modify('+2 days')->format('Y-m-d\TH:i'),
 'retrait_debut'=>$now->modify('-2 minutes')->format('Y-m-d\TH:i'),'retrait_fin'=>$now->modify('+1 day')->format('Y-m-d\TH:i'),'adresse'=>'Adresse privée de test 42','regime'=>'Végétarien','conservation'=>'Au frais','instructions'=>'Apporter un sac','conformite'=>'1','statut'=>'active'];
}
try {
 $visitor=browser();$home=request($visitor,'index.php');ok($home['status']===200,'Accueil visiteur');
 $vtoken=csrf($home);
 ok(request($visitor,'storage/verification/test.pdf')['status']===403,'Stockage privé interdit en HTTP');
 ok(request($visitor,'actions/reserver.php',['csrf_token'=>$vtoken,'offre_id'=>1,'quantite'=>1],true)['status']===401,'Réservation visiteur interdite');
 $attack=request($visitor,'inscription.php',['csrf_token'=>$vtoken,'prenom'=>'Test','nom'=>'Test','email'=>strtolower($prefix).'@example.test','ville'=>'Test','role'=>'administrateur','password'=>'TestFood!2026','password_confirmation'=>'TestFood!2026','accept_conditions'=>'1']);
 ok(!fsOne('SELECT id FROM users WHERE email=?',[strtolower($prefix).'@example.test']),'Auto-inscription administrateur rejetée');
 $donor=browser();[$du,$redirect]=$reg=register($donor,'donneur_particulier','donneur');
 ok(str_ends_with($redirect['redirect'],'profil-donneur.php'),'Premier accès donneur vers configuration');
 ok(fsVerifyPassword('TestFood!2026',$du['password_hash'])&&$du['password_hash']!=='TestFood!2026','Hachage du mot de passe');
 $pform=['csrf_token'=>csrf(request($donor,'profil-donneur.php')),'nom_public'=>$prefix.' particulier','etablissement'=>'particulier','description'=>'Profil de test isolé','ville'=>'Ville de test','adresse'=>'Adresse privée de test 42','telephone'=>'+239 123 4567','latitude'=>'45.760000','longitude'=>'4.850000','photo'=>new CURLFile($png,'image/png','photo.png'),'verification'=>'verifie'];
 ok(request($donor,'profil-donneur.php',$pform,false,true)['status']===303,'Profil initial avec photo et GPS enregistré');
 $profile=fsOne('SELECT * FROM donor_profiles WHERE user_id=?',[$du['id']]);
 ok($profile['verification']==='sans_objet'&&is_file(FOODSHARE_ROOT.'/'.$profile['photo'])&&(float)$profile['latitude']===45.76,'Photo réelle et GPS persistants, statut serveur');
 $dtoken=csrf(request($donor,'annonce.php'));$data=listingData($dtoken,$prefix.' dix portions');$data['photos[0]']=new CURLFile($png,'image/png','portion.png');
 $created=request($donor,'annonce.php',$data,false,true);ok($created['status']===303,'Publication de dix portions');
 $offer=fsOne('SELECT * FROM offres WHERE offreur_id=? ORDER BY id DESC LIMIT 1',[$du['id']]);$offerId=(int)$offer['id'];
 ok((int)$offer['quantite_disponible']===10&&count(fsRows('SELECT * FROM listing_photos WHERE offre_id=?',[$offerId]))===1,'Stock initial et photo de l’annonce');
 $bare=$data;unset($bare['photos[0]']);$beforeListings=(int)fsOne('SELECT COUNT(*) n FROM offres WHERE offreur_id=?',[$du['id']])['n'];
 $bad=$bare;$bad['quantite_totale']=0;request($donor,'annonce.php',$bad);
 ok((int)fsOne('SELECT COUNT(*) n FROM offres WHERE offreur_id=?',[$du['id']])['n']===$beforeListings,'Quantité nulle rejetée côté serveur');
 $bad=$bare;$bad['date_limite']=(new DateTimeImmutable('-1 day'))->format('Y-m-d\\TH:i');request($donor,'annonce.php',$bad);
 ok((int)fsOne('SELECT COUNT(*) n FROM offres WHERE offreur_id=?',[$du['id']])['n']===$beforeListings,'Date limite passée rejetée côté serveur');
 $danger=$dir.'/dangerous-test.txt';file_put_contents($danger,"<?php echo 'fixture non exécutable';");
 $bad=$bare;$bad['photos[0]']=new CURLFile($danger,'application/octet-stream','danger.php');request($donor,'annonce.php',$bad,false,true);
 ok((int)fsOne('SELECT COUNT(*) n FROM offres WHERE offreur_id=?',[$du['id']])['n']===$beforeListings,'Téléversement de script dangereux rejeté');
 $catalogue=request($visitor,'actions/rechercher_offres.php?q='.urlencode($prefix),null,true);
 ok($catalogue['status']===200&&$catalogue['json']['total']>=1&&$catalogue['json']['demo']===false,'Annonce publique provenant de MySQL');
 $publicOffer=$catalogue['json']['offers'][0];
 ok($publicOffer['latitude']===null&&$publicOffer['longitude']===null&&!str_contains($catalogue['body'],'Adresse privée'),'Coordonnées et adresse privée absentes du catalogue');
 $b=browser();[$bu,$br,$bform]=register($b,'beneficiaire','beneficiaire');
 ok(str_ends_with($br['redirect'],'beneficiaire.php'),'Redirection bénéficiaire vers son espace');
 $btoken=csrf(request($b,'beneficiaire.php'));
 ok(request($b,'donneur.php')['status']===403,'Bénéficiaire exclu de l’espace donneur');
 ok(request($donor,'beneficiaire.php')['status']===403,'Donneur exclu de l’espace bénéficiaire');
 ok(request($donor,'actions/reserver.php',['csrf_token'=>$dtoken,'offre_id'=>$offerId,'quantite'=>1],true)['status']===403,'Donneur interdit de réservation');
 ok(request($b,'actions/toggle_favori.php',['csrf_token'=>'incorrect','offre_id'=>$offerId],true)['status']===403,'CSRF invalide rejeté');
 $fav=request($b,'actions/toggle_favori.php',['csrf_token'=>$btoken,'offre_id'=>$offerId],true);
 ok($fav['status']===200&&$fav['json']['favorite']===true,'Favori enregistré dans MySQL');
 $sync=request($b,'actions/sync-favoris.php',['csrf_token'=>$btoken,'ids'=>[$offerId,$offerId]],true);
 ok($sync['status']===200&&(int)fsOne('SELECT COUNT(*) n FROM favoris WHERE user_id=? AND offre_id=?',[$bu['id'],$offerId])['n']===1,'Synchronisation sans doublon');
 ok(request($b,'actions/reserver.php',['csrf_token'=>$btoken,'offre_id'=>$offerId,'quantite'=>99],true)['status']===409,'Stock insuffisant rejeté');
 $res=request($b,'actions/reserver.php',['csrf_token'=>$btoken,'offre_id'=>$offerId,'quantite'=>2],true);
 ok($res['status']===201&&$res['json']['remaining_quantity']===8,'Réservation de deux portions, stock huit');
 $rid=(int)$res['json']['commande_id'];$order=fsOne('SELECT * FROM commandes WHERE id=?',[$rid]);
 ok($order['statut']==='confirmee'&&strlen($order['code_retrait'])===12&&(float)$order['montant_total']===0.0,'Confirmation, code unique et don gratuit');
 $page=request($b,'commandes.php');ok(str_contains($page['body'],'Adresse privée de test 42')&&str_contains($page['body'],$order['code_retrait']),'Adresse autorisée et code visibles après confirmation');
 $alter=$data;unset($alter['photos[0]']);$alter['quantite_totale']=20;
 ok(request($donor,'annonce.php?id='.$offerId,$alter)['status']===200&&(int)fsOne('SELECT quantite_totale FROM offres WHERE id=?',[$offerId])['quantite_totale']===10,'Champs critiques verrouillés avec réservation');
 $rate=['csrf_token'=>$btoken,'action'=>'avis','id'=>$rid,'note'=>5,'qualite'=>5,'conformite'=>5,'ponctualite'=>5,'courtoisie'=>5,'commentaire'=>'Avis après test'];
 request($b,'commandes.php',$rate);ok(!fsOne('SELECT id FROM reviews WHERE commande_id=?',[$rid]),'Avis impossible avant retrait');
 $pickup=request($donor,'retrait.php',['csrf_token'=>$dtoken,'code'=>$order['code_retrait'],'remise'=>'1']);
 ok($pickup['status']===303&&fsOne('SELECT statut FROM commandes WHERE id=?',[$rid])['statut']==='recuperee','Retrait réellement confirmé avec le code');
 ok(request($donor,'retrait.php',['csrf_token'=>$dtoken,'code'=>$order['code_retrait'],'remise'=>'1'])['status']===200&&(int)fsOne("SELECT COUNT(*) n FROM reservation_history WHERE commande_id=? AND nouveau_statut='recuperee'",[$rid])['n']===1,'Code réutilisé refusé');
 ok(request($b,'commandes.php',$rate)['status']===303,'Avis enregistré après retrait');
 request($b,'commandes.php',$rate);ok((int)fsOne('SELECT COUNT(*) n FROM reviews WHERE commande_id=?',[$rid])['n']===1,'Avis dupliqué refusé');
 $stats=fsGetDonorStatistics((int)$du['id']);ok((int)$stats['orders']['picked']===1&&(int)$stats['units'][0]['quantite']===2&&(float)$stats['rating']['average']===5.0,'Statistiques calculées depuis les retraits et avis réels');
 $pdf=request($donor,'rapport.php?year='.date('Y'));ok($pdf['status']===200&&str_starts_with($pdf['body'],'%PDF-'),'Rapport PDF véritable généré par Dompdf');
 file_put_contents(__DIR__.'/runtime/rapport-test.pdf',$pdf['body']);
 $view=['csrf_token'=>$btoken,'offre_id'=>$offerId];request($b,'actions/vue.php',$view,true);request($b,'actions/vue.php',$view,true);
 ok((int)fsOne('SELECT COUNT(*) n FROM listing_views WHERE offre_id=?',[$offerId])['n']===1,'Consultations répétées dédupliquées');
 $other=browser();[$otherUser]=register($other,'donneur_particulier','autre-donneur');$ot=csrf(request($other,'profil-donneur.php'));
 $otherProfile=$pform;$otherProfile['csrf_token']=$ot;$otherProfile['nom_public']=$prefix.' autre donneur';unset($otherProfile['photo']);request($other,'profil-donneur.php',$otherProfile);
 ok(request($other,'annonce.php?id='.$offerId)['status']===404,'Modification de l’annonce d’un autre donneur interdite');
 request($other,'retrait.php',['csrf_token'=>$ot,'code'=>$order['code_retrait'],'remise'=>'1']);ok(fsOne('SELECT statut FROM commandes WHERE id=?',[$rid])['statut']==='recuperee','Code inaccessible aux autres donneurs');
 $duplicate=browser();$form=$bform;$form['csrf_token']=csrf(request($duplicate,'inscription.php'));ok(request($duplicate,'inscription.php',$form)['status']===200&&(int)fsOne('SELECT COUNT(*) n FROM users WHERE email=?',[$bu['email']])['n']===1,'Adresse e-mail dupliquée rejetée');
 $professional=browser();[$pu]=register($professional,'donneur_professionnel','professionnel');
 $pf=$pform;$pf['csrf_token']=csrf(request($professional,'profil-donneur.php'));$pf['nom_public']=$prefix.' commerce';$pf['etablissement']='restaurant';$pf['justificatif']=new CURLFile($png,'image/png','preuve.png');unset($pf['photo']);
 ok(request($professional,'profil-donneur.php',$pf,false,true)['status']===303,'Profil professionnel avec justificatif privé');
 $ptoken=csrf(request($professional,'annonce.php'));$pl=listingData($ptoken,$prefix.' commerce');$pl['statut']='brouillon';ok(request($professional,'annonce.php',$pl)['status']===303,'Professionnel en attente autorisé à préparer un brouillon');
 $proOffer=fsOne('SELECT id FROM offres WHERE offreur_id=?',[$pu['id']]);$pl['statut']='active';
 request($professional,'annonce.php?id='.$proOffer['id'],$pl);ok(fsOne('SELECT statut FROM offres WHERE id=?',[$proOffer['id']])['statut']==='brouillon','Publication professionnelle interdite avant validation');
 $admin=browser();[$au]=register($admin,'beneficiaire','admin');
 fsExec("UPDATE users SET role='administrateur' WHERE id=?",[$au['id']]);
 $atoken=csrf(request($admin,'admin.php'));
 ok(request($professional,'justificatif.php?id='.$pu['id'])['status']===403,'Justificatif interdit au donneur');
 ok(request($admin,'justificatif.php?id='.$pu['id'])['status']===200,'Justificatif téléchargeable par administrateur');
 ok(request($admin,'admin.php',['csrf_token'=>$atoken,'action'=>'verification','donor_id'=>$pu['id'],'decision'=>'verifie','motif'=>'Test isolé validé'])['status']===303,'Validation administrative avec historique');
 ok(request($professional,'annonce.php?id='.$proOffer['id'],$pl)['status']===303,'Publication professionnelle après validation');
 $near=request($b,'actions/donneurs-proches.php?city=Ville+de+test&radius=5',null,true);ok($near['status']===200&&count($near['json']['donors'])>=2,'Recherche de donneurs par ville depuis MySQL');
 $geo=request($b,'actions/donneurs-proches.php?lat=45.76&lng=4.85&radius=1',null,true);ok($geo['status']===200&&count($geo['json']['donors'])>=1&&count(array_filter($geo['json']['donors'],static fn($d)=>$d['type_offreur']==='particulier'))===0,'Recherche GPS, distance et protection des particuliers');
 $cancel=request($b,'actions/reserver.php',['csrf_token'=>$btoken,'offre_id'=>$proOffer['id'],'quantite'=>1],true);
 ok($cancel['status']===201,'Deuxième réservation sur commerce vérifié');
 $cancelId=$cancel['json']['commande_id'];fsExec('UPDATE commandes SET retrait_debut=NOW()+INTERVAL 1 HOUR WHERE id=?',[$cancelId]);
 ok(request($b,'commandes.php',['csrf_token'=>$btoken,'action'=>'annuler','id'=>$cancelId])['status']===303&&(int)fsOne('SELECT quantite_disponible FROM offres WHERE id=?',[$proOffer['id']])['quantite_disponible']===10,'Annulation autorisée et restitution exacte du stock');
 $personal=['csrf_token'=>$btoken,'nom'=>'Profil test','prenom'=>'Test','email'=>$bu['email'],'ville'=>'Ville de test','telephone'=>'+239 765 4321','preferences'=>'Végétarien','allergenes'=>'Lait','current_password'=>'TestFood!2026','new_password'=>'BenefNew!2026','password_confirmation'=>'BenefNew!2026','photo'=>new CURLFile($png,'image/png','profil.png'),'role'=>'administrateur'];
 ok(request($b,'profil.php',$personal,false,true)['status']===303,'Modification réelle du profil, photo et mot de passe');
 $saved=fsOne('SELECT u.*,p.preferences,p.photo FROM users u JOIN user_profiles p ON p.user_id=u.id WHERE u.id=?',[$bu['id']]);
 ok($saved['preferences']==='Végétarien'&&is_file(FOODSHARE_ROOT.'/'.$saved['photo'])&&$saved['role']==='beneficiaire'&&fsVerifyPassword('BenefNew!2026',$saved['password_hash']),'Préférences persistantes, nouveau hachage et rôle protégé');
 $btoken=csrf(request($b,'beneficiaire.php'));
 $contact=request($b,'contact.php',['csrf_token'=>$btoken,'nom'=>'Test isolé','email'=>$bu['email'],'sujet'=>'Assistance réservation','message'=>'Message réel enregistré pendant le test.','website'=>'']);
 ok($contact['status']===303&&fsOne('SELECT email_status FROM contact_messages WHERE email=?',[$bu['email']])['email_status']==='non_configure','Contact enregistré sans prétendre envoyer un e-mail');
 ok(request($b,'deconnexion.php',['csrf_token'=>$btoken])['status']===303,'Déconnexion vers l’accueil');
 ok(request($b,'commandes.php')['status']===303,'Pages privées inaccessibles après déconnexion');
 $login=request($b,'connexion.php',['csrf_token'=>csrf(request($b,'connexion.php')),'email'=>$bu['email'],'password'=>'BenefNew!2026']);
 ok($login['status']===303&&str_ends_with($login['redirect'],'beneficiaire.php'),'Reconnexion avec rôle et favoris conservés');
 ok(str_contains(request($b,'favoris.php')['body'],$prefix),'Favori retrouvé après reconnexion');
 fsExec("UPDATE users SET statut='suspendu' WHERE id=?",[$bu['id']]);ok(request($b,'commandes.php')['status']===303,'Compte suspendu révoqué dès la requête suivante');
 fsExec("UPDATE users SET statut='actif' WHERE id=?",[$bu['id']]);
 $report=['date'=>date(DATE_ATOM),'checks'=>count($checks),'passed'=>$checks,'fixtures'=>['prefix'=>$prefix,'donor'=>$du['email'],'beneficiary'=>$bu['email'],'professional'=>$pu['email'],'admin'=>$au['email'],'password'=>'TestFood!2026','beneficiary_password'=>'BenefNew!2026'],'database'=>'foodshare_test:33077'];
 file_put_contents(__DIR__.'/runtime/members-results.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 echo count($checks)." contrôles HTTP/MySQL réussis.\n";
}catch(Throwable $e){fwrite(STDERR,'ÉCHEC : '.$e->getMessage()."\n");exit(1);}
finally{foreach($cookies as $cookie)if(is_file($cookie))unlink($cookie);}
