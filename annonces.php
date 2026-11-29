<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');fsDonorProfile($user);$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{if(!fs_verify_csrf())throw new DomainException('Session expirée.');fsListingStatus((int)($_POST['id']??0),(int)$user['id'],is_string($_POST['action']??null)?$_POST['action']:'');fs_flash('success','Annonce mise à jour.');fs_redirect('annonces.php');}
 catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$total=(int)fsOne('SELECT COUNT(*) n FROM fs_offres WHERE offreur_id=?',[$user['id']])['n'];$pages=max(1,(int)ceil($total/15));$page=max(1,min($pages,(int)($_GET['page']??1)));$offset=($page-1)*15;
$rows=fsRows("SELECT o.*,(SELECT COUNT(*) FROM fs_listing_views v WHERE v.offre_id=o.id) vues,(SELECT COUNT(*) FROM fs_commandes c WHERE c.offre_id=o.id) reservations FROM fs_offres o WHERE offreur_id=? ORDER BY id DESC LIMIT 15 OFFSET $offset",[$user['id']]);
fsPageStart('Mes annonces','annonces');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<a class="button button-primary" href="<?= fs_e(fs_url('annonce.php')) ?>"><?= fs_text('Ajouter une annonce') ?></a>
<div class="space-table" tabindex="0"><table><thead><tr><?php foreach(['Annonce','Quantité','Publication / retrait','Vues / réservations','Statut','Actions'] as $h): ?><th><?= fs_text($h) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($rows as $o): $state=$o['statut'];if($state==='active'&&(strtotime($o['date_limite']??'')<time()||strtotime($o['retrait_fin']??'')<time()))$state='expiree';elseif($state==='active'&&(int)$o['quantite_disponible']===0)$state='reservee'; ?>
<tr><td><img src="<?= fs_e(fs_url($o['image'])) ?>" alt=""><strong><?= fs_e($o['titre']) ?></strong></td><td><?= (int)$o['quantite_disponible'] ?> / <?= (int)$o['quantite_totale'] ?> <?= fs_e($o['unite']) ?></td><td><?= fs_e($o['published_at']??'Brouillon') ?><br><?= fs_e($o['retrait_debut'].' → '.$o['retrait_fin']) ?></td><td><?= (int)$o['vues'] ?> / <?= (int)$o['reservations'] ?></td><td><span class="badge status-<?= fs_e($state) ?>"><?= fs_e($state) ?></span></td><td><a class="text-link" href="<?= fs_e(fs_url('annonce.php?id='.(int)$o['id'])) ?>"><?= fs_text('Consulter / modifier') ?></a><br><a class="text-link" href="<?= fs_e(fs_url('reservations-donneur.php?offre_id='.(int)$o['id'])) ?>"><?= fs_text('Réservations associées') ?></a><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="button button-outline" name="action" value="<?= $o['statut']==='active'?'annuler':'republier' ?>"><?= fs_text($o['statut']==='active'?'Annuler':'Republier') ?></button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php if(!$rows): ?><p><?= fs_text('Vous n’avez pas encore créé d’annonce.') ?></p><?php endif; ?>
<?php fsPagination($page,$pages,'annonces.php');fsPageEnd(); ?>
