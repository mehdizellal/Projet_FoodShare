<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('beneficiaire');$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!fs_verify_csrf())throw new DomainException('Session expirée.');
  $id=(int)($_POST['id']??0);
  if(($_POST['action']??'')==='avis')fsRateDonor((int)$user['id'],$id,$_POST);
  elseif(($_POST['action']??'')==='annuler')fsCancelReservation($id,(int)$user['id']);
  else throw new InvalidArgumentException('Action inconnue.');
  fs_flash('success','Votre demande a été enregistrée.');fs_redirect('commandes.php');
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$total=(int)fsOne('SELECT COUNT(*) n FROM fs_commandes WHERE beneficiaire_id=?',[$user['id']])['n'];
$pages=max(1,(int)ceil($total/12));$page=max(1,min($pages,(int)($_GET['page']??1)));$offset=($page-1)*12;
$rows=fsRows("SELECT c.*,o.titre,o.ville,p.nom_public,(SELECT id FROM fs_reviews WHERE commande_id=c.id AND author_id=c.beneficiaire_id) review_id FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id LEFT JOIN fs_donor_profiles p ON p.user_id=o.offreur_id WHERE c.beneficiaire_id=? ORDER BY c.id DESC LIMIT 12 OFFSET $offset",[$user['id']]);
fsPageStart('Mes réservations','commandes');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<p><?= fs_text('Trois réservations actives maximum. L’annulation est possible avant le début du créneau. Pour changer une quantité, annulez puis effectuez une nouvelle réservation si le stock le permet.') ?></p>
<?php if(!$rows): ?><div class="empty-state"><p><?= fs_text('Vous n’avez pas encore réservé d’offre.') ?></p><a class="button button-primary" href="<?= fs_e(fs_url('offres.php')) ?>"><?= fs_text('Découvrir les offres') ?></a></div><?php endif; ?>
<?php foreach($rows as $r): ?>
<article class="space-card reservation-card" id="reservation-<?= (int)$r['id'] ?>">
<span class="badge status-<?= fs_e($r['statut']) ?>">FS-<?= (int)$r['id'] ?> · <?= fs_e($r['statut']) ?></span><h2><?= fs_e($r['titre']) ?></h2>
<dl><dt><?= fs_text('Donneur') ?></dt><dd><?= fs_e($r['nom_public']??'Donneur') ?></dd><dt><?= fs_text('Quantité') ?></dt><dd><?= (int)$r['quantite'] ?> <?= fs_e($r['unite']) ?></dd><dt><?= fs_text('Créneau de retrait') ?></dt><dd><?= fs_e($r['retrait_debut'].' → '.$r['retrait_fin']) ?></dd><dt><?= fs_text('Montant prévu') ?></dt><dd><?= (float)$r['montant_total']===0.0?fs_text('Don gratuit, sans frais obligatoires. Aucun paiement en ligne.'):fs_e(number_format((float)$r['montant_total'],2,',',' ').' € en espèces au retrait') ?></dd>
<?php if(in_array($r['statut'],['confirmee','recuperee'],true)): ?><dt><?= fs_text('Adresse du lieu de retrait') ?></dt><dd><?= fs_e($r['adresse_retrait']??'') ?> · <?= fs_e($r['ville']) ?></dd><dt><?= fs_text('Instructions') ?></dt><dd><?= fs_e($r['instructions_retrait']??'') ?></dd><?php endif; ?></dl>
<?php if($r['statut']==='confirmee'): ?><p><?= fs_text('Présentez-vous pendant ce créneau avec votre code :') ?></p><code class="pickup-code"><?= fs_e($r['code_retrait']??'Code indisponible : contactez l’équipe pour cette ancienne réservation.') ?></code><?php endif; ?>
<?php if(in_array($r['statut'],['en_attente','confirmee'],true)&&strtotime($r['retrait_debut'])>time()): ?><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="button button-outline" name="action" value="annuler"><?= fs_text('Annuler ma réservation') ?></button></form><?php endif; ?>
<?php if($r['statut']==='recuperee'&&!$r['review_id']): ?><details><summary><?= fs_text('Donner mon avis après ce retrait') ?></summary><form class="space-form" method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="avis"><div class="check-grid"><?php foreach(['note'=>'Note globale','qualite'=>'Qualité des aliments','conformite'=>'Conformité de l’annonce','ponctualite'=>'Ponctualité','courtoisie'=>'Courtoisie'] as $key=>$label)fsSelect($label,$key,5,[1=>'1 ★',2=>'2 ★',3=>'3 ★',4=>'4 ★',5=>'5 ★']); ?></div><?php fsField('Commentaire','commentaire','','textarea',true,'maxlength="2000"'); ?><button class="button button-primary"><?= fs_text('Publier mon avis') ?></button></form></details><?php endif; ?>
<details><summary><?= fs_text('Historique de la réservation') ?></summary><?php foreach(fsRows('SELECT * FROM fs_reservation_history WHERE commande_id=? ORDER BY id',[$r['id']]) as $h): ?><p><?= fs_e($h['created_at'].' · '.$h['nouveau_statut'].' '.$h['motif']) ?></p><?php endforeach; ?></details>
</article><?php endforeach; ?>
<?php fsPagination($page,$pages,'commandes.php');fsPageEnd(); ?>
