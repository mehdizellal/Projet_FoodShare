<?php
declare(strict_types=1);

function fsAddFavorite(int $userId,int $offerId): void {
 fsAssertActor($userId,'beneficiaire');
 if(!fsOne('SELECT id FROM fs_offres WHERE id=?',[$offerId]))throw new DomainException('Offre introuvable.');
 fsExec('INSERT IGNORE INTO favorites(user_id,listing_id) VALUES(?,?)',[$userId,$offerId]);
}
function fsRemoveFavorite(int $userId,int $offerId): void {
 fsAssertActor($userId,'beneficiaire');fsExec('DELETE FROM favorites WHERE user_id=? AND listing_id=?',[$userId,$offerId]);
}
function fsCheckReservationLimit(int $userId): void {
 $n=(int)fsOne("SELECT COUNT(*) n FROM fs_commandes WHERE beneficiaire_id=? AND statut IN ('en_attente','confirmee') AND retrait_fin>NOW()",[$userId])['n'];
 if($n>=3)throw new DomainException('Trois réservations actives maximum. Annulez ou terminez une réservation.');
}
function fsCheckAvailability(array $offer,int $quantity): void {
 if($quantity<1||$quantity>99)throw new InvalidArgumentException('Choisissez une quantité entre 1 et 99.');
 if($offer['statut']!=='active'||!(int)$offer['conformite']||strtotime($offer['date_limite']??'')<=time()||strtotime($offer['retrait_fin']??'')<=time()||strtotime($offer['disponible_fin']??'')<=time()||strtotime($offer['disponible_debut']??'')>time())
 throw new DomainException('Cette offre est indisponible ou expirée.');
 if((int)$offer['quantite_disponible']<$quantity)throw new DomainException('La quantité demandée n’est plus disponible.');
 if((float)$offer['prix']>0&&getenv('FOODSHARE_ALLOW_PAID')!=='1')throw new DomainException('Les offres payantes sont désactivées.');
 fsCanPublish((int)$offer['offreur_id']);
 if($offer['max_reservations']){
  $n=(int)fsOne("SELECT COUNT(*) n FROM fs_commandes WHERE offre_id=? AND statut IN ('en_attente','confirmee','recuperee')",[$offer['id']])['n'];
  if($n>=(int)$offer['max_reservations'])throw new DomainException('Nombre maximal de réservations atteint.');
 }
}
function fsReservationHistory(int $id,?int $actor,?string $from,string $to,string $reason=''): void {
 fsExec('INSERT INTO reservation_history(reservation_id,actor_id,ancien_statut,nouveau_statut,commentaire) VALUES(?,?,?,?,?)',[$id,$actor,$from==='recuperee'?'retiree':$from,$to==='recuperee'?'retiree':$to,$reason]);
}
function fsCreateReservation(int $userId,int $offerId,int $quantity): array {
 fsAssertActor($userId,'beneficiaire');
 return fsTransaction(function()use($userId,$offerId,$quantity): array {
  fsOne('SELECT id FROM fs_users WHERE id=? FOR UPDATE',[$userId]);fsCheckReservationLimit($userId);
  $offer=fsOne('SELECT * FROM fs_offres WHERE id=? FOR UPDATE',[$offerId]);
  if(!$offer)throw new DomainException('Offre introuvable.');
  fsCheckAvailability($offer,$quantity);
  if(fsOne("SELECT id FROM fs_commandes WHERE beneficiaire_id=? AND offre_id=? AND statut IN ('en_attente','confirmee')",[$userId,$offerId]))throw new DomainException('Vous avez déjà une réservation active pour cette offre.');
  $status=$offer['validation_manuelle']?'en_attente':'confirmee';$code=$status==='confirmee'?fsNewPickupCode():null;
  $total=number_format((float)$offer['prix']*$quantity,2,'.','');
  fsExec("INSERT INTO reservations(beneficiary_id,listing_id,quantite,montant_total,statut,mode_paiement,code_retrait,retrait_debut,retrait_fin,adresse_retrait,instructions_retrait,prix_unitaire,unite,creneau,updated_at) VALUES(?,?,?,?,?,'a_la_recuperation',?,?,?,?,?,?,?,?,NOW())",[$userId,$offerId,$quantity,$total,$status,$code,$offer['retrait_debut'],$offer['retrait_fin'],$offer['adresse'],$offer['instructions'],$offer['prix'],$offer['unite'],$offer['retrait_debut'].' / '.$offer['retrait_fin']]);
  $id=(int)fsDb()->lastInsertId();
  if(fsExec('UPDATE listings SET quantite_disponible=quantite_disponible-? WHERE id=? AND quantite_disponible>=?',[$quantity,$offerId,$quantity])!==1)throw new DomainException('Le stock vient de changer.');
  fsReservationHistory($id,$userId,null,$status);
  fsNotify((int)$offer['offreur_id'],'Nouvelle réservation FS-'.$id.' sur '.$offer['titre']);
  return ['commande_id'=>$id,'remaining_quantity'=>(int)$offer['quantite_disponible']-$quantity,'statut'=>$status];
 });
}
/** Ordre commun de verrouillage : bénéficiaire, annonce, réservation. */
function fsLockedReservation(int $id): array {
 $base=fsOne('SELECT beneficiaire_id,offre_id FROM fs_commandes WHERE id=?',[$id]);
 if(!$base)throw new DomainException('Réservation introuvable.');
 fsOne('SELECT id FROM fs_users WHERE id=? FOR UPDATE',[$base['beneficiaire_id']]);
 fsOne('SELECT id FROM fs_offres WHERE id=? FOR UPDATE',[$base['offre_id']]);
 $r=fsOne('SELECT c.*,o.offreur_id,o.date_limite,o.statut offre_statut FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE c.id=? FOR UPDATE',[$id]);
 if(!$r)throw new DomainException('Réservation introuvable.');return $r;
}
function fsChangeReservation(int $id,int $actor,string $action,string $reason=''): void {
 $u=fsAssertActor($actor,['beneficiaire','offreur']);
 fsTransaction(function()use($id,$actor,$action,$reason,$u): void {
  $r=fsLockedReservation($id);$from=$r['statut'];$reason=trim($reason);
  if(mb_strlen($reason)>500)throw new InvalidArgumentException('Motif : 500 caractères maximum.');
  $donor=$u['role']==='offreur'&&(int)$r['offreur_id']===$actor;
  $beneficiary=$u['role']==='beneficiaire'&&(int)$r['beneficiaire_id']===$actor;
  $restore=false;
  if($action==='annuler'&&$beneficiary){
   if(!in_array($from,['en_attente','confirmee'],true)||strtotime($r['retrait_debut'])<=time())throw new DomainException('L’annulation est autorisée uniquement avant le début du retrait.');
   $to='annulee';$restore=true;
  }elseif($action==='refuser'&&$donor){
   if($from!=='en_attente'||$reason==='')throw new DomainException('Seule une demande en attente peut être refusée, avec un motif.');
   $to='refusee';$restore=true;
  }elseif($action==='confirmer'&&$donor){
   fsCanPublish($actor);
   if($from!=='en_attente'||strtotime($r['retrait_fin'])<=time()||strtotime($r['date_limite'])<=time()||$r['offre_statut']!=='active')throw new DomainException('Cette demande ne peut plus être confirmée.');
   $to='confirmee';fsExec('UPDATE reservations SET code_retrait=? WHERE id=?',[fsNewPickupCode(),$id]);
  }elseif($action==='absence'&&$donor){
   if(!in_array($from,['confirmee','expiree'],true)||strtotime($r['retrait_fin'])>=time()||$reason==='')throw new DomainException('Déclarez une absence seulement après la fin du créneau, avec justification.');
   $to='absence';$restore=$from==='confirmee';
  }else throw new DomainException('Action non autorisée pour cette réservation.');
  if($restore)fsExec('UPDATE listings SET quantite_disponible=LEAST(quantite,quantite_disponible+?) WHERE id=?',[$r['quantite'],$r['offre_id']]);
  fsExec('UPDATE reservations SET statut=?,updated_at=NOW() WHERE id=?',[$to,$id]);
  fsReservationHistory($id,$actor,$from,$to,$reason);
  fsNotify($donor?(int)$r['beneficiaire_id']:(int)$r['offreur_id'],'Réservation FS-'.$id.' : '.$to);
 });
}
function fsCancelReservation(int $id,int $userId): void {fsChangeReservation($id,$userId,'annuler');}
function fsValidatePickup(int $donorId,string $code,bool $handedOver,bool $cash=false): int {
 fsAssertActor($donorId,'offreur');$code=strtoupper(trim($code));
 if(!$handedOver||!preg_match('/^[A-F0-9]{6}$/',$code))throw new InvalidArgumentException('Saisissez le code et confirmez la remise réelle des aliments.');
 // Limite locale supplémentaire pour les tentatives de code.
 if((int)($_SESSION['pickup_attempts']??0)>=20&&(int)($_SESSION['pickup_since']??0)>time()-300)throw new DomainException('Trop de codes essayés. Patientez cinq minutes.');
 if((int)($_SESSION['pickup_since']??0)<time()-300){$_SESSION['pickup_attempts']=0;$_SESSION['pickup_since']=time();}
 $_SESSION['pickup_attempts']=($_SESSION['pickup_attempts']??0)+1;
 $base=fsOne('SELECT c.id FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE c.code_retrait=? AND o.offreur_id=?',[$code,$donorId]);
 if(!$base)throw new DomainException('Code inconnu pour vos annonces.');
 return fsTransaction(function()use($base,$donorId,$cash): int {
  $r=fsLockedReservation((int)$base['id']);
  if((int)$r['offreur_id']!==$donorId||$r['statut']!=='confirmee')throw new DomainException('Code déjà utilisé ou réservation non confirmée.');
  if(strtotime($r['retrait_debut'])>time()||strtotime($r['retrait_fin'])<time()||strtotime($r['date_limite'])<time())throw new DomainException('Le retrait doit se faire dans le créneau et avant la date limite.');
  if((float)$r['montant_total']>0&&!$cash)throw new DomainException('Confirmez les espèces réellement reçues lors du retrait.');
  fsExec("UPDATE reservations SET statut='retiree',date_retrait=NOW(),updated_at=NOW(),cash_received_at=? WHERE id=?",[(float)$r['montant_total']>0?date('Y-m-d H:i:s'):null,$r['id']]);
  fsReservationHistory((int)$r['id'],$donorId,'confirmee','recuperee','Remise réelle confirmée par le donneur.');
  fsNotify((int)$r['beneficiaire_id'],'Retrait FS-'.$r['id'].' confirmé. Vous pouvez donner votre avis.');
  return (int)$r['id'];
 });
}
function fsRateDonor(int $userId,int $reservationId,array $data): void {
 fsAssertActor($userId,'beneficiaire');$scores=[];
 foreach(['note','qualite','conformite','ponctualite','courtoisie'] as $k){
  $n=filter_var($data[$k]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5]]);
  if(!$n)throw new InvalidArgumentException('Chaque évaluation doit être comprise entre 1 et 5.');$scores[]=$n;
 }
 $comment=fsTextInput($data,'commentaire',2000);
 try {fsTransaction(function()use($userId,$reservationId,$scores,$comment): void {
  $r=fsOne('SELECT c.*,o.offreur_id FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE c.id=? AND c.beneficiaire_id=? FOR UPDATE',[$reservationId,$userId]);
  if(!$r||$r['statut']!=='recuperee'||!$r['retiree_at'])throw new DomainException('Un retrait réel confirmé est nécessaire pour laisser un avis.');
  fsExec('INSERT INTO reviews(reservation_id,auteur_id,cible_id,note,qualite_produit,conformite,ponctualite,courtoisie,commentaire) VALUES(?,?,?,?,?,?,?,?,?)',[$reservationId,$userId,$r['offreur_id'],...$scores,$comment]);
 });}catch(PDOException $e){if(($e->errorInfo[1]??0)===1062)throw new DomainException('Vous avez déjà évalué ce retrait.');throw $e;}
}
function fsExpireReservations(): int {
 if(PHP_SAPI!=='cli')throw new DomainException('Commande réservée à la ligne de commande.');
 $rows=fsRows("SELECT c.id FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE c.statut IN ('en_attente','confirmee') AND (c.retrait_fin<NOW() OR o.date_limite<NOW() OR o.disponible_fin<NOW())");
 $n=0;
 foreach($rows as $row)$n+=fsTransaction(function()use($row): int {
  $r=fsLockedReservation((int)$row['id']);
  $o=fsOne('SELECT disponible_fin FROM fs_offres WHERE id=?',[$r['offre_id']]);
  if(!in_array($r['statut'],['en_attente','confirmee'],true)||(strtotime($r['retrait_fin'])>=time()&&strtotime($r['date_limite'])>=time()&&strtotime($o['disponible_fin'])>=time()))return 0;
  fsExec("UPDATE reservations SET statut='expiree',updated_at=NOW() WHERE id=?",[$r['id']]);
  fsExec('UPDATE listings SET quantite_disponible=LEAST(quantite,quantite_disponible+?) WHERE id=?',[$r['quantite'],$r['offre_id']]);
  fsReservationHistory((int)$r['id'],null,$r['statut'],'expiree','Fin du délai, sans déclaration automatique d’absence.');return 1;
 });
 fsExec("UPDATE listings SET statut='expiree' WHERE statut IN ('publiee','reservee') AND (dlc<NOW() OR retrait_fin<NOW() OR disponible_fin<NOW())");
 fsExec('DELETE FROM auth_attempts WHERE window_start<NOW()-INTERVAL 1 DAY');
 return $n;
}
function fsUpdateUserProfile(int $userId,array $data,array $files=[]): void {
 $user=fsAssertActor($userId,['beneficiaire','offreur','administrateur']);
 $nom=fsTextInput($data,'nom',100);$prenom=fsTextInput($data,'prenom',100);$email=strtolower(fsTextInput($data,'email',190));
 $city=fsTextInput($data,'ville',100);$phone=fsTextInput($data,'telephone',30,false);
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||($phone!==''&&!preg_match('/^[+0-9(). -]{6,30}$/',$phone)))throw new InvalidArgumentException('E-mail ou téléphone invalide.');
 $preferences=fsTextInput($data,'preferences',1000,false);$allergens=fsTextInput($data,'allergenes',1000,false);
 $newPassword=$data['new_password']??'';$hash=null;
 if(!is_string($newPassword))throw new InvalidArgumentException('Mot de passe invalide.');
 if($email!==$user['email']||$newPassword!==''){
  if(!is_string($data['current_password']??null)||!fsVerifyPassword($data['current_password'],$user['password_hash']))throw new DomainException('Votre mot de passe actuel est requis pour modifier l’e-mail ou le mot de passe.');
  if($newPassword!==''){
   if($newPassword!==($data['password_confirmation']??''))throw new InvalidArgumentException('Les mots de passe ne correspondent pas.');
   $hash=fsHashPassword($newPassword);
  }
 }
 $photo=fsOne('SELECT photo FROM fs_user_profiles WHERE user_id=?',[$userId])['photo']??null;
 if(($files['photo']['error']??4)!==4)$photo=fsStoreUpload($files['photo']);
 fsTransaction(function()use($userId,$nom,$prenom,$email,$city,$phone,$preferences,$allergens,$photo,$hash): void {
  fsExec('UPDATE users SET nom=?,prenom=?,email=? WHERE id=?',[$nom,$prenom,$email,$userId]);
  if($hash)fsExec('UPDATE users SET mot_de_passe=? WHERE id=?',[$hash,$userId]);
  fsExec('UPDATE users SET ville=?,telephone=?,photo=?,preferences=?,allergenes_evites=? WHERE id=?',[$city,$phone,$photo,$preferences,$allergens===''?null:json_encode($allergens,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$userId]);
 });
 fs_login_user(fsOne('SELECT * FROM fs_users WHERE id=?',[$userId]));
}

function fsNewPickupCode(): string {
 for($i=0;$i<20;$i++){
  $code=strtoupper(bin2hex(random_bytes(3)));
  if(!fsOne('SELECT id FROM reservations WHERE code_retrait=?',[$code]))return $code;
 }
 throw new RuntimeException('Impossible de générer un code de retrait disponible.');
}
