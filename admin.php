<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('administrateur');$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!fs_verify_csrf())throw new DomainException('Session expirée.');
  $action=$_POST['action']??'';
  if($action==='verification')fsValidateProfessional((int)$user['id'],(int)($_POST['donor_id']??0),fsTextInput($_POST,'decision',20),fsTextInput($_POST,'motif',500,false));
  elseif($action==='categorie'){
   $name=fsTextInput($_POST,'nom',100);$slug=fsTextInput($_POST,'slug',100);
   if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug))throw new InvalidArgumentException('Identifiant de catégorie invalide.');
   $id=(int)($_POST['categorie_id']??0);
   if($id)fsExec('UPDATE categories SET nom=?,slug=? WHERE id=?',[$name,$slug,$id]);
   else fsExec("INSERT INTO categories(nom,slug,icone) VALUES(?,?,'utensils')",[$name,$slug]);
  }elseif($action==='statut'){
   $id=(int)($_POST['user_id']??0);$status=$_POST['statut']??'';
   if(!in_array($status,['actif','suspendu'],true))throw new InvalidArgumentException('Statut invalide.');
   if(!fsExec("UPDATE users SET statut=? WHERE id=? AND role<>'admin'",[$status,$id]))throw new DomainException('Compte non modifié ou protégé.');
  }else throw new InvalidArgumentException('Action inconnue.');
  fs_flash('success','Modification enregistrée.');fs_redirect('admin.php');
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$page=max(1,(int)($_GET['page']??1));$offset=($page-1)*25;
$professionals=fsRows("SELECT p.*,u.email,u.statut FROM fs_donor_profiles p JOIN fs_users u ON u.id=p.user_id WHERE u.type_offreur<>'particulier' ORDER BY CASE WHEN p.verification='en_attente' THEN 0 ELSE 1 END,p.configured_at DESC LIMIT 25 OFFSET $offset");
$prosTotal=(int)fsOne("SELECT COUNT(*) n FROM fs_donor_profiles p JOIN fs_users u ON u.id=p.user_id WHERE u.type_offreur<>'particulier'")['n'];
fsPageStart('Administration','admin');fsErrors($errors);
?>
<section><h2><?= fs_text('Validation des donneurs professionnels') ?></h2>
<?php foreach($professionals as $p): ?><article class="space-card"><h3><?= fs_e($p['nom_public']) ?></h3><p><?= fs_e($p['email'].' · '.$p['etablissement'].' · '.$p['verification']) ?></p><p><?= fs_e($p['identifiant_pro']??'') ?></p><?php if($p['justificatif']): ?><a class="text-link" href="<?= fs_e(fs_url('justificatif.php?id='.(int)$p['user_id'])) ?>"><?= fs_text('Télécharger le justificatif privé') ?></a><?php endif; ?>
<form class="space-form" method="post"><?php fsCsrfField(); ?><input type="hidden" name="action" value="verification"><input type="hidden" name="donor_id" value="<?= (int)$p['user_id'] ?>"><?php fsSelect('Décision','decision','verifie',['verifie'=>'Valider','refuse'=>'Refuser']);fsField('Motif (obligatoire pour un refus)','motif','','textarea',false,'maxlength="500"'); ?><button class="button button-primary"><?= fs_text('Enregistrer la décision') ?></button></form>
<details><summary><?= fs_text('Historique des décisions') ?></summary><?php foreach(fsRows('SELECT v.*,u.prenom FROM verification_history v JOIN fs_users u ON u.id=v.admin_id WHERE donor_id=? ORDER BY id DESC',[$p['user_id']]) as $h): ?><p><?= fs_e($h['created_at'].' · '.$h['decision'].' · '.$h['prenom'].' · '.$h['motif']) ?></p><?php endforeach; ?></details></article><?php endforeach; ?>
<?php fsPagination($page,max(1,(int)ceil($prosTotal/25)),'admin.php'); ?></section>
<section class="space-card"><h2><?= fs_text('Catégories') ?></h2>
<?php foreach(fsRows('SELECT * FROM categories ORDER BY nom') as $cat): ?><form method="post" class="space-actions"><?php fsCsrfField(); ?><input type="hidden" name="action" value="categorie"><input type="hidden" name="categorie_id" value="<?= (int)$cat['id'] ?>"><label><?= fs_text('Nom') ?><input name="nom" value="<?= fs_e($cat['nom']) ?>" maxlength="100" required></label><label>Slug<input name="slug" value="<?= fs_e($cat['slug']) ?>" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="100" required></label><button class="button button-outline"><?= fs_text('Modifier') ?></button></form><?php endforeach; ?>
<form method="post" class="space-form"><?php fsCsrfField(); ?><input type="hidden" name="action" value="categorie"><?php fsField('Nouvelle catégorie','nom','','text',true,'maxlength="100"');fsField('Identifiant (slug)','slug','','text',true,'maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*"'); ?><button class="button button-primary"><?= fs_text('Ajouter') ?></button></form></section>
<section><h2><?= fs_text('Utilisateurs et statuts') ?></h2><div class="space-table"><table><thead><tr><th><?= fs_text('Utilisateur') ?></th><th><?= fs_text('Rôle') ?></th><th><?= fs_text('Statut') ?></th><th><?= fs_text('Action') ?></th></tr></thead><tbody>
<?php $up=max(1,(int)($_GET['u_page']??1));$uo=($up-1)*25;foreach(fsRows("SELECT id,prenom,nom,email,role,statut FROM fs_users ORDER BY id DESC LIMIT 25 OFFSET $uo") as $u): ?><tr><td><?= fs_e($u['prenom'].' '.$u['nom'].' · '.$u['email']) ?></td><td><?= fs_e($u['role']) ?></td><td><?= fs_e($u['statut']) ?></td><td><?php if($u['role']!=='administrateur'): ?><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="action" value="statut"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="button button-outline" name="statut" value="<?= $u['statut']==='actif'?'suspendu':'actif' ?>"><?= fs_text($u['statut']==='actif'?'Suspendre':'Réactiver') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="member-links"><?php if($up>1): ?><a href="<?= fs_e(fs_url('admin.php?u_page='.($up-1))) ?>"><?= fs_text('Précédent') ?></a><?php endif; ?><a href="<?= fs_e(fs_url('admin.php?u_page='.($up+1))) ?>"><?= fs_text('Suivant') ?></a></div></section>
<section class="space-card"><h2><?= fs_text('Derniers messages reçus') ?></h2><?php foreach(fsRows('SELECT * FROM fs_contact_messages ORDER BY id DESC LIMIT 25') as $m): ?><details><summary><?= fs_e($m['sujet'].' — '.$m['nom'].' · '.$m['created_at']) ?></summary><p><?= fs_e($m['email']) ?></p><p><?= nl2br(fs_e($m['message'])) ?></p><p><?= fs_e($m['email_status']) ?></p></details><?php endforeach; ?></section>
<?php fsPageEnd(); ?>
