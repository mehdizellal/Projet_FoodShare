<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('FOODSHARE_DB_PORT')!=='33077'||getenv('FOODSHARE_DB_NAME')!=='foodshare_test')exit("Base isolée foodshare_test:33077 requise.\n");
require dirname(__DIR__).'/includes/bootstrap.php';
$report=json_decode(file_get_contents(__DIR__.'/runtime/members-results.json'),true);
$donor=(int)fsOne('SELECT id FROM users WHERE email=?',[$report['fixtures']['donor']])['id'];$checks=0;
function verify(bool $c,string $s): void {global $checks;if(!$c)throw new RuntimeException($s);echo "OK $s\n";$checks++;}
function newBeneficiary(): int {
 $u=fsRegisterUser(['prenom'=>'Test','nom'=>'Concurrence','email'=>'race-'.bin2hex(random_bytes(8)).'@example.test','ville'=>'Ville de test','role'=>'beneficiaire','password'=>'RaceTest!2026','password_confirmation'=>'RaceTest!2026','accept_conditions'=>'1']);return (int)$u['id'];
}
function newListing(int $quantity=10,bool $manual=false): int {
 global $donor;$now=new DateTimeImmutable();
 return fsCreateListing($donor,['titre'=>'TEST Concurrence '.bin2hex(random_bytes(4)),'description'=>'Annonce technique de test isolé.','categorie_id'=>fsOne('SELECT id FROM categories LIMIT 1')['id'],'quantite_totale'=>$quantity,'unite'=>'portions','max_reservations'=>'','prix'=>'0','date_preparation'=>date('Y-m-d'),'date_limite'=>$now->modify('+3 days')->format('Y-m-d\TH:i'),'disponible_debut'=>$now->modify('-10 minutes')->format('Y-m-d\TH:i'),'disponible_fin'=>$now->modify('+2 days')->format('Y-m-d\TH:i'),'retrait_debut'=>$now->modify('-5 minutes')->format('Y-m-d\TH:i'),'retrait_fin'=>$now->modify('+1 day')->format('Y-m-d\TH:i'),'adresse'=>'Test de concurrence','conservation'=>'Au frais','instructions'=>'Test','conformite'=>'1','validation_manuelle'=>$manual?'1':'0']);
}
function race(array $pairs): array {
 $when=microtime(true)+1;$processes=[];
 foreach($pairs as [$user,$offer]){
  $pipes=[];$p=proc_open([PHP_BINARY,__DIR__.'/reservation-worker.php',(string)$user,(string)$offer,(string)$when],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($p))throw new RuntimeException('Impossible de démarrer le test concurrent.');
  fclose($pipes[0]);$processes[]=[$p,$pipes];
 }
 $results=[];
 foreach($processes as [$p,$pipes]){
  $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($p);
  if($status!==0||$err!=='')throw new RuntimeException('Processus de test : '.$err);
  $r=json_decode($out,true,512,JSON_THROW_ON_ERROR);$results[]=$r;
 }
 return $results;
}
try{
 $a=newBeneficiary();$b=newBeneficiary();$offer=newListing(1);
 $results=race([[$a,$offer],[$b,$offer]]);
 verify(count(array_filter($results,static fn($r)=>$r['ok']))===1,'Deux processus simultanés, une seule réservation du dernier article');
 verify((int)fsOne('SELECT quantite_disponible FROM offres WHERE id=?',[$offer])['quantite_disponible']===0&&(int)fsOne('SELECT COUNT(*) n FROM commandes WHERE offre_id=?',[$offer])['n']===1,'Stock jamais négatif, aucune surréservation');
 $user=newBeneficiary();fsCreateReservation($user,newListing(),1);fsCreateReservation($user,newListing(),1);
 $results=race([[$user,newListing()],[$user,newListing()]]);
 verify(count(array_filter($results,static fn($r)=>$r['ok']))===1,'Limite de trois réservations protégée sous concurrence');
 verify((int)fsOne("SELECT COUNT(*) n FROM commandes WHERE beneficiaire_id=? AND statut='confirmee'",[$user])['n']===3,'Exactement trois réservations actives après la course');
 $pendingOffer=newListing(5,true);$pendingUser=newBeneficiary();$pending=fsCreateReservation($pendingUser,$pendingOffer,2);$id=$pending['commande_id'];
 verify($pending['statut']==='en_attente'&&fsOne('SELECT code_retrait FROM commandes WHERE id=?',[$id])['code_retrait']===null,'Validation manuelle : stock réservé sans code avant confirmation');
 fsChangeReservation($id,$donor,'confirmer');
 verify(strlen(fsOne('SELECT code_retrait FROM commandes WHERE id=?',[$id])['code_retrait'])===12,'Confirmation manuelle délivrant un code unique');
 fsExec('UPDATE commandes SET retrait_fin=NOW()-INTERVAL 1 MINUTE WHERE id=?',[$id]);
 fsChangeReservation($id,$donor,'absence','Bénéficiaire non présenté pendant le créneau.');
 verify(fsOne('SELECT statut FROM commandes WHERE id=?',[$id])['statut']==='absence'&&(int)fsOne('SELECT quantite_disponible FROM offres WHERE id=?',[$pendingOffer])['quantite_disponible']===5,'Absence justifiée après le créneau et stock rétabli');
 try{fsChangeReservation($id,$donor,'absence','Nouvel essai');throw new RuntimeException('Absence répétée acceptée.');}catch(DomainException $e){verify(true,'Absence répétée rejetée, aucune double restitution');}
 $expiredOffer=newListing(4);$expiredUser=newBeneficiary();$expired=fsCreateReservation($expiredUser,$expiredOffer,2);
 fsExec('UPDATE commandes SET retrait_fin=NOW()-INTERVAL 1 MINUTE WHERE id=?',[$expired['commande_id']]);
 fsExpireReservations();fsExpireReservations();
 verify(fsOne('SELECT statut FROM commandes WHERE id=?',[$expired['commande_id']])['statut']==='expiree'&&(int)fsOne('SELECT quantite_disponible FROM offres WHERE id=?',[$expiredOffer])['quantite_disponible']===4,'Expiration rejouable sans absence automatique ni double stock');
 fsExec('UPDATE offres SET date_limite=NOW()-INTERVAL 1 MINUTE WHERE id=?',[$expiredOffer]);
 try{fsCreateReservation(newBeneficiary(),$expiredOffer,1);throw new RuntimeException('Offre expirée acceptée.');}catch(DomainException $e){verify(true,'Réservation d’une annonce expirée rejetée');}
 foreach(['simple','SansChiffre!','TOUTMAJ123!'] as $weak){try{fsHashPassword($weak);throw new RuntimeException('Mot de passe faible accepté.');}catch(InvalidArgumentException $e){verify(true,'Mot de passe faible rejeté : '.strlen($weak).' octets');}}
 verify(abs(fsCalculateDistance(0,0,0,1)-111.1949)<0.01,'Distance Haversine connue');
 try{fsCoordinates(91,181,true);throw new RuntimeException('GPS invalide accepté.');}catch(InvalidArgumentException $e){verify(true,'Coordonnées hors limites rejetées');}
 $zero=fsRows('SELECT id FROM offres WHERE quantite_disponible>quantite_totale OR quantite_disponible<0');verify($zero===[],'Invariant de stock préservé dans toute la base de test');
 file_put_contents(__DIR__.'/runtime/concurrency-results.json',json_encode(['date'=>date(DATE_ATOM),'checks'=>$checks,'success'=>true],JSON_PRETTY_PRINT));
 echo "$checks contrôles concurrence et sécurité réussis.\n";
}catch(Throwable $e){fwrite(STDERR,'ÉCHEC : '.$e->getMessage()."\n");exit(1);}
