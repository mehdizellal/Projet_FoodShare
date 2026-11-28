<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')fs_json(['error'=>'Méthode non autorisée.'],405);
if(!fs_verify_csrf())fs_json(['error'=>'Session expirée.'],403);
$u=fs_current_user();if(!$u)fs_json(['error'=>'Connexion requise.'],401);
if($u['role']!=='beneficiaire')fs_json(['error'=>'Les favoris de compte sont réservés aux bénéficiaires.'],403);
$id=filter_var($_POST['offre_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)fs_json(['error'=>'Offre invalide.'],422);
try{
 $active=fsTransaction(function()use($u,$id): bool{
  fsOne('SELECT id FROM fs_users WHERE id=? FOR UPDATE',[$u['id']]);
  $exists=fsOne('SELECT id FROM fs_favoris WHERE user_id=? AND offre_id=?',[$u['id'],$id]);
  if($exists)fsRemoveFavorite((int)$u['id'],$id);else fsAddFavorite((int)$u['id'],$id);return !$exists;
 });
 fs_json(['favorite'=>$active,'offre_id'=>$id]);
}catch(Throwable $e){fs_json(['error'=>fsPublicError($e)],422);}
