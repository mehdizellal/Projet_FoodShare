<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/bootstrap.php';
try{
 $password=getenv('FOODSHARE_DEMO_PASSWORD')?:'DemoFood!2026';
 $users=[];
 foreach(['donneur'=>'donneur_particulier','beneficiaire'=>'beneficiaire'] as $label=>$role){
  $email='demo-'.$label.'@foodshare.test';$u=fsOne('SELECT * FROM fs_users WHERE email=?',[$email]);
  if($u&&!$u['is_demo'])throw new DomainException('Adresse réservée déjà utilisée par un compte existant ; aucun changement effectué.');
  if(!$u){
   $u=fsRegisterUser(['nom'=>'Démonstration','prenom'=>ucfirst($label),'email'=>$email,'ville'=>'Ville de démonstration','role'=>$role,'password'=>$password,'password_confirmation'=>$password,'accept_conditions'=>'1']);
   fsExec('UPDATE users SET is_demo=1 WHERE id=?',[$u['id']]);
  }$users[$label]=(int)$u['id'];
 }
 $donor=$users['donneur'];
 if(!fsOne('SELECT user_id FROM fs_donor_profiles WHERE user_id=?',[$donor]))
  fsCreateDonorProfile($donor,['nom_public'=>'Démonstration FoodShare — aucun commerce réel','etablissement'=>'particulier','description'=>'Compte fictif pour la démonstration universitaire. Aucun retrait réel.','ville'=>'Ville de démonstration','adresse'=>'Lieu fictif — aucune collecte réelle','telephone'=>'+000000000','latitude'=>'','longitude'=>'']);
 $examples=require FOODSHARE_ROOT.'/data/demo-offres.php';$created=0;
 foreach(array_slice($examples,0,6) as $offer){
  $title='DÉMONSTRATION — '.$offer['title'];
  if(fsOne('SELECT id FROM fs_offres WHERE offreur_id=? AND titre=?',[$donor,$title]))continue;
  $category=fsOne('SELECT id FROM categories WHERE slug=?',[$offer['category_slug']])??fsOne('SELECT id FROM categories LIMIT 1');
  $now=new DateTimeImmutable();
  $id=fsCreateListing($donor,['titre'=>$title,'description'=>'Annonce fictive de démonstration. Aucun retrait réel. '.$offer['description'],'categorie_id'=>$category['id'],'quantite_totale'=>10,'unite'=>'portions','max_reservations'=>'','prix'=>'0','date_preparation'=>date('Y-m-d'),'date_limite'=>$now->modify('+2 days')->format('Y-m-d\TH:i'),'disponible_debut'=>$now->modify('-1 minute')->format('Y-m-d\TH:i'),'disponible_fin'=>$now->modify('+1 day')->format('Y-m-d\TH:i'),'retrait_debut'=>$now->modify('+1 hour')->format('Y-m-d\TH:i'),'retrait_fin'=>$now->modify('+4 hours')->format('Y-m-d\TH:i'),'adresse'=>'Lieu fictif — aucune collecte réelle','conservation'=>'Donnée de démonstration : vérifier les conditions pour une offre réelle.','instructions'=>'Démonstration universitaire uniquement.','conformite'=>'1']);
  fsExec('UPDATE listings SET image=? WHERE id=?',[$offer['image'],$id]);$created++;
 }
 echo "$created annonce(s) de démonstration ajoutée(s). Aucun compte existant réinitialisé.\n";
}catch(Throwable $e){fwrite(STDERR,fsPublicError($e)."\n");exit(1);}
