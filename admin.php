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
<link rel="stylesheet" href="<?= fs_e(fs_url('assets/css/admin.css')) ?>">
<div class="admin-dashboard">
<svg class="admin-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><defs>
 <symbol id="admin-icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
 <symbol id="admin-icon-shield" viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 5 7.8 8 9 3-1.2 8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.3 2.3 4.7-4.7"/></symbol>
 <symbol id="admin-icon-layers" viewBox="0 0 24 24"><path d="m12 3 10 5-10 5L2 8l10-5Zm-9 10 9 4.5 9-4.5M3 17.5 12 22l9-4.5"/></symbol>
 <symbol id="admin-icon-users" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3.5"/><path d="M2.5 21v-2a6.5 6.5 0 0 1 13 0v2M17 4a3.5 3.5 0 0 1 0 7m2 3a6 6 0 0 1 3 5v2"/></symbol>
 <symbol id="admin-icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></symbol>
 <symbol id="admin-icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
 <symbol id="admin-icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L20 5"/></symbol>
 <symbol id="admin-icon-file" viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Zm0 0v6h6M8 13h8m-8 4h5"/></symbol>
 <symbol id="admin-icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
 <symbol id="admin-icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
</defs></svg>
<aside class="admin-sidebar" aria-label="<?= fs_text('Navigation de l’administration') ?>">
 <a class="admin-sidebar-brand" href="#admin-overview"><img src="<?= fs_e(fs_url('assets/images/logo.svg')) ?>" alt="FS" width="44" height="44"><span><strong><?= fs_text('Administration') ?></strong><small>FoodShare</small></span></a>
 <p class="admin-nav-caption"><?= fs_text('Espace de gestion') ?></p>
 <nav class="admin-nav" aria-label="<?= fs_text('Sections de l’administration') ?>">
  <a class="admin-nav-link admin-nav-overview" href="#admin-overview"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-grid"/></svg><span><?= fs_text('Tableau de bord') ?></span></a>
  <a class="admin-nav-link" href="#admin-professionals"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-shield"/></svg><span><?= fs_text('Validation des donneurs') ?></span></a>
  <a class="admin-nav-link" href="#admin-categories"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-layers"/></svg><span><?= fs_text('Catégories') ?></span></a>
  <a class="admin-nav-link" href="#admin-users"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-users"/></svg><span><?= fs_text('Gestion des utilisateurs') ?></span></a>
  <a class="admin-nav-link" href="#admin-messages"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-mail"/></svg><span><?= fs_text('Messages reçus') ?></span></a>
 </nav>
 <div class="admin-sidebar-note"><?= fs_icon('leaf') ?><strong><?= fs_text('Le partage, en confiance.') ?></strong><p><?= fs_text('Chaque geste compte pour une communauté plus solidaire.') ?></p></div>
 <a class="admin-back-link" href="<?= fs_e(fs_url('offres.php')) ?>"><?= fs_text('Explorer les offres') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></a>
</aside>

<div class="admin-content">
 <header class="admin-topbar">
  <div><p class="admin-eyebrow">FOODSHARE · <?= fs_text('Administration') ?></p><h1><?= fs_text('Espace Administrateur') ?></h1><p class="admin-subtitle"><?= fs_text('Gestion et supervision de FoodShare') ?></p></div>
  <a class="admin-account" href="<?= fs_e(fs_url('profil.php')) ?>"><span class="admin-avatar" aria-hidden="true"><?= fs_e(mb_strtoupper(mb_substr($user['prenom'],0,1).mb_substr($user['nom'],0,1))) ?></span><span><strong><?= fs_e($user['prenom'].' '.$user['nom']) ?></strong><small><?= fs_text('Administrateur') ?></small></span></a>
 </header>

 <section class="admin-overview" id="admin-overview" aria-labelledby="admin-overview-title">
  <div class="admin-welcome"><div><span class="admin-hero-label"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-shield"/></svg><?= fs_text('Espace de confiance') ?></span><h2 id="admin-overview-title"><?= fs_text('Une communauté bien accompagnée.') ?></h2><p><?= fs_text('Validez les donneurs, organisez les catégories et accompagnez les membres au même endroit.') ?></p><a href="#admin-professionals"><?= fs_text('Consulter les dossiers') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></a></div><div class="admin-hero-art" aria-hidden="true"><?= fs_icon('leaf') ?><span>FS</span></div></div>
  <div class="admin-overview-grid">
   <a class="admin-overview-card admin-overview-card--metric" href="#admin-professionals"><span class="admin-card-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-shield"/></svg></span><strong><?= (int)$prosTotal ?></strong><span><?= fs_text('Dossiers professionnels') ?></span><small><?= fs_text('Tous les statuts') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></small></a>
   <a class="admin-overview-card" href="#admin-categories"><span class="admin-card-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-layers"/></svg></span><strong><?= fs_text('Catégories') ?></strong><span><?= fs_text('Un catalogue bien organisé') ?></span><small><?= fs_text('Gérer les catégories') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></small></a>
   <a class="admin-overview-card" href="#admin-users"><span class="admin-card-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-users"/></svg></span><strong><?= fs_text('Utilisateurs') ?></strong><span><?= fs_text('Des comptes et des accès suivis') ?></span><small><?= fs_text('Consulter les membres') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></small></a>
   <a class="admin-overview-card" href="#admin-messages"><span class="admin-card-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-mail"/></svg></span><strong><?= fs_text('Messages') ?></strong><span><?= fs_text('À l’écoute de la communauté') ?></span><small><?= fs_text('Lire les messages') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></small></a>
  </div>
 </section>

 <section class="admin-section" id="admin-professionals" aria-labelledby="admin-professionals-title">
  <div class="admin-section-heading"><div><span class="admin-section-number">01</span><h2 id="admin-professionals-title"><?= fs_text('Validation des donneurs professionnels') ?></h2><p><?= fs_text('Consultez les justificatifs et suivez chaque décision.') ?></p></div><span class="admin-count"><?= (int)$prosTotal ?> <?= fs_text('dossier(s)') ?></span></div>
  <div class="admin-professionals-grid">
  <?php if(!$professionals): ?><div class="admin-empty"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-shield"/></svg><h3><?= fs_text('Aucun dossier à afficher') ?></h3><p><?= fs_text('Les profils professionnels apparaîtront dans cet espace.') ?></p></div><?php endif; ?>
  <?php foreach($professionals as $p): ?>
   <article class="space-card admin-professional-card">
    <div class="admin-professional-head"><span class="admin-business-icon" aria-hidden="true"><?= fs_icon('package') ?></span><div><h3><?= fs_e($p['nom_public']) ?></h3><p><?= fs_e($p['etablissement']) ?></p></div><span class="admin-badge admin-badge--<?= fs_e($p['verification']) ?>"><?= fs_text(match($p['verification']){'verifie'=>'Vérifié','refuse'=>'Refusé',default=>'En attente'}) ?></span></div>
    <dl class="admin-professional-info"><div><dt><?= fs_text('E-mail') ?></dt><dd><?= fs_e($p['email']) ?></dd></div><div><dt><?= fs_text('Identifiant professionnel') ?></dt><dd><?= fs_e($p['identifiant_pro']??'') ?></dd></div></dl>
    <?php if($p['justificatif']): ?><a class="text-link admin-document" href="<?= fs_e(fs_url('justificatif.php?id='.(int)$p['user_id'])) ?>"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-file"/></svg><?= fs_text('Télécharger le justificatif privé') ?><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-arrow"/></svg></a><?php endif; ?>
    <form class="space-form admin-verification-form" method="post">
     <?php fsCsrfField(); ?><input type="hidden" name="action" value="verification"><input type="hidden" name="donor_id" value="<?= (int)$p['user_id'] ?>">
     <?php fsSelect('Décision','decision','verifie',['verifie'=>'Valider','refuse'=>'Refuser']);fsField('Motif (obligatoire pour un refus)','motif','','textarea',false,'maxlength="500"'); ?>
     <button class="button button-primary"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-check"/></svg><?= fs_text('Enregistrer la décision') ?></button>
    </form>
    <details class="admin-history"><summary><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-clock"/></svg><?= fs_text('Historique des décisions') ?></summary><div class="admin-history-content"><?php foreach(fsRows('SELECT v.*,u.prenom FROM verification_history v JOIN fs_users u ON u.id=v.admin_id WHERE donor_id=? ORDER BY id DESC',[$p['user_id']]) as $h): ?><p class="admin-history-item"><?= fs_e($h['created_at'].' · '.$h['decision'].' · '.$h['prenom'].' · '.$h['motif']) ?></p><?php endforeach; ?><p class="admin-history-empty"><?= fs_text('Aucune décision enregistrée.') ?></p></div></details>
   </article>
  <?php endforeach; ?>
  </div>
  <?php fsPagination($page,max(1,(int)ceil($prosTotal/25)),'admin.php'); ?>
 </section>

 <section class="space-card admin-section admin-categories" id="admin-categories" aria-labelledby="admin-categories-title">
  <div class="admin-section-heading"><div><span class="admin-section-number">02</span><h2 id="admin-categories-title"><?= fs_text('Catégories') ?></h2><p><?= fs_text('Des repères clairs pour retrouver chaque aliment.') ?></p></div><span class="admin-heading-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-layers"/></svg></span></div>
  <div class="admin-categories-layout">
   <div class="admin-category-list">
    <h3 class="admin-minor-title"><?= fs_text('Catégories existantes') ?></h3>
    <?php foreach(fsRows('SELECT * FROM categories ORDER BY nom') as $cat): ?>
    <form method="post" class="space-actions admin-category-row">
     <?php fsCsrfField(); ?><input type="hidden" name="action" value="categorie"><input type="hidden" name="categorie_id" value="<?= (int)$cat['id'] ?>">
     <label><span><?= fs_text('Nom') ?></span><input name="nom" value="<?= fs_e($cat['nom']) ?>" maxlength="100" required></label>
     <label><span>Slug</span><input name="slug" value="<?= fs_e($cat['slug']) ?>" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="100" required></label>
     <button class="button button-outline"><?= fs_text('Modifier') ?></button>
    </form>
    <?php endforeach; ?>
   </div>
   <div class="admin-new-category"><span class="admin-card-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-plus"/></svg></span><h3><?= fs_text('Ajouter une catégorie') ?></h3><p><?= fs_text('Complétez le catalogue avec un nouveau repère.') ?></p>
    <form method="post" class="space-form admin-category-create">
     <?php fsCsrfField(); ?><input type="hidden" name="action" value="categorie">
     <?php fsField('Nouvelle catégorie','nom','','text',true,'maxlength="100"');fsField('Identifiant (slug)','slug','','text',true,'maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*"'); ?>
     <button class="button button-primary"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-plus"/></svg><?= fs_text('Ajouter') ?></button>
    </form>
   </div>
  </div>
 </section>

 <section class="admin-section" id="admin-users" aria-labelledby="admin-users-title">
  <div class="admin-section-heading"><div><span class="admin-section-number">03</span><h2 id="admin-users-title"><?= fs_text('Utilisateurs et statuts') ?></h2><p><?= fs_text('Retrouvez les membres et gérez les accès à la communauté.') ?></p></div><span class="admin-heading-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-users"/></svg></span></div>
  <div class="space-table admin-users-table" tabindex="0" role="region" aria-label="<?= fs_text('Tableau des utilisateurs') ?>"><table><caption class="sr-only"><?= fs_text('Utilisateurs et statuts') ?></caption><thead><tr><th scope="col"><?= fs_text('Utilisateur') ?></th><th scope="col"><?= fs_text('Rôle') ?></th><th scope="col"><?= fs_text('Statut') ?></th><th scope="col"><?= fs_text('Action') ?></th></tr></thead><tbody>
   <?php $up=max(1,(int)($_GET['u_page']??1));$uo=($up-1)*25;foreach(fsRows("SELECT id,prenom,nom,email,role,statut FROM fs_users ORDER BY id DESC LIMIT 25 OFFSET $uo") as $u): ?>
   <tr><td><div class="admin-user-identity"><span class="admin-user-avatar" aria-hidden="true"><?= fs_e(mb_strtoupper(mb_substr($u['prenom'],0,1).mb_substr($u['nom'],0,1))) ?></span><span><strong><?= fs_e($u['prenom'].' '.$u['nom']) ?></strong><small><?= fs_e($u['email']) ?></small></span></div></td>
    <td><span class="admin-role admin-role--<?= fs_e($u['role']) ?>"><?= fs_text(match($u['role']){'administrateur'=>'Administrateur','offreur'=>'Donneur','beneficiaire'=>'Bénéficiaire','moderateur'=>'Modérateur',default=>$u['role']}) ?></span></td>
    <td><span class="admin-badge admin-badge--<?= fs_e($u['statut']) ?>"><?= fs_text(match($u['statut']){'actif'=>'Actif','suspendu'=>'Suspendu','en_attente'=>'En attente','banni'=>'Banni',default=>$u['statut']}) ?></span></td>
    <td><?php if($u['role']!=='administrateur'): ?><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="action" value="statut"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="button button-outline admin-account-action" name="statut" value="<?= $u['statut']==='actif'?'suspendu':'actif' ?>"><?= fs_text($u['statut']==='actif'?'Suspendre':'Réactiver') ?></button></form><?php else: ?><span class="admin-protected"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-shield"/></svg><?= fs_text('Compte protégé') ?></span><?php endif; ?></td></tr>
   <?php endforeach; ?>
  </tbody></table></div>
  <div class="member-links admin-user-pagination"><?php if($up>1): ?><a href="<?= fs_e(fs_url('admin.php?u_page='.($up-1))) ?>"><?= fs_text('Précédent') ?></a><?php endif; ?><a href="<?= fs_e(fs_url('admin.php?u_page='.($up+1))) ?>"><?= fs_text('Suivant') ?></a></div>
 </section>

 <section class="space-card admin-section admin-messages" id="admin-messages" aria-labelledby="admin-messages-title">
  <div class="admin-section-heading"><div><span class="admin-section-number">04</span><h2 id="admin-messages-title"><?= fs_text('Derniers messages reçus') ?></h2><p><?= fs_text('Les échanges de la communauté, simplement accessibles.') ?></p></div><span class="admin-heading-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-mail"/></svg></span></div>
  <?php foreach(fsRows('SELECT * FROM fs_contact_messages ORDER BY id DESC LIMIT 25') as $m): ?>
   <details class="admin-message"><summary><span class="admin-message-icon"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-mail"/></svg></span><span class="admin-message-heading"><strong><?= fs_e($m['sujet']) ?></strong><small><?= fs_e($m['nom']) ?></small></span><time><?= fs_e($m['created_at']) ?></time></summary><div class="admin-message-content"><div class="admin-message-meta"><span><?= fs_e($m['email']) ?></span><span class="admin-badge admin-mail-status admin-mail-status--<?= fs_e($m['email_status']) ?>"><?= fs_text(match($m['email_status']){'accepte'=>'Envoi accepté','refuse'=>'Envoi refusé','non_configure'=>'Non configuré','non_envoye'=>'Non envoyé',default=>$m['email_status']}) ?></span></div><p class="admin-message-body"><?= nl2br(fs_e($m['message'])) ?></p></div></details>
  <?php endforeach; ?>
  <div class="admin-empty admin-messages-empty"><svg class="admin-icon" aria-hidden="true"><use href="#admin-icon-mail"/></svg><h3><?= fs_text('Aucun message à afficher') ?></h3><p><?= fs_text('Les messages de contact apparaîtront ici.') ?></p></div>
 </section>
 <p class="admin-signature">FoodShare <span>·</span> <?= fs_text('Moins de gaspillage, plus de partage') ?></p>
</div>
</div>
<?php fsPageEnd(); ?>
