<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')fs_json(['error'=>'Méthode non autorisée.'],405);
if(!fs_verify_csrf())fs_json(['error'=>'Session expirée.'],403);
$u=fs_current_user();if(!$u||$u['role']!=='beneficiaire')fs_json(['error'=>'Compte bénéficiaire requis.'],403);
$ids=$_POST['ids']??[];if(!is_array($ids)||count($ids)>100)fs_json(['error'=>'100 favoris maximum par import.'],422);
try{
 fsTransaction(function()use($u,$ids): void{
  fsOne('SELECT id FROM fs_users WHERE id=? FOR UPDATE',[$u['id']]);
  foreach(array_unique(array_map('intval',$ids)) as $id)if($id>0&&fsOne('SELECT id FROM fs_offres WHERE id=?',[$id]))fsAddFavorite((int)$u['id'],$id);
 });fs_json(['success'=>true,'favorites'=>fs_favorite_ids()]);
}catch(Throwable $e){fs_json(['error'=>fsPublicError($e)],422);}
