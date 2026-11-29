<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');fsDonorProfile($user);$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{if(!fs_verify_csrf())throw new DomainException('Session expirée.');fsChangeReservation((int)($_POST['id']??0),(int)$user['id'],is_string($_POST['action']??null)?$_POST['action']:'',fsTextInput($_POST,'motif',500,false));fs_flash('success','Réservation mise à jour.');fs_redirect('reservations-donneur.php');}
 catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$where='o.offreur_id=?';$args=[$user['id']];$id=(int)($_GET['offre_id']??0);
if($id){$where.=' AND o.id=?';$args[]=$id;}
$total=(int)fsOne("SELECT COUNT(*) n FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE $where",$args)['n'];
$pages=max(1,(int)ceil($total/15));$page=max(1,min($pages,(int)($_GET['page']??1)));$offset=($page-1)*15;
$rows=fsRows("SELECT c.*,o.titre,u.prenom,u.nom FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id JOIN fs_users u ON u.id=c.beneficiaire_id WHERE $where ORDER BY c.id DESC LIMIT 15 OFFSET $offset",$args);
fsPageStart('Réservations reçues','recues');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<a class="button button-primary" href="<?= fs_e(fs_url('retrait.php')) ?>"><?= fs_text('Valider un retrait par code') ?></a>
<div class="space-table" tabindex="0"><table><thead><tr><th><?= fs_text('Référence / annonce') ?></th><th><?= fs_text('Bénéficiaire') ?></th><th><?= fs_text('Quantité / créneau') ?></th><th><?= fs_text('Statut') ?></th><th><?= fs_text('Actions') ?></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td>FS-<?= (int)$r['id'] ?><br><?= fs_e($r['titre']) ?><br><small><?= fs_e($r['created_at']) ?></small></td><td><?= fs_e($r['prenom'].' '.$r['nom']) ?></td><td><?= (int)$r['quantite'] ?> <?= fs_e($r['unite']) ?><br><?= fs_e($r['retrait_debut'].' → '.$r['retrait_fin']) ?></td><td><span class="badge status-<?= fs_e($r['statut']) ?>"><?= fs_e($r['statut']) ?></span></td><td>
<?php if($r['statut']==='en_attente'): ?><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="button button-primary" name="action" value="confirmer"><?= fs_text('Confirmer') ?></button></form><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="motif" required maxlength="500" placeholder="<?= fs_text('Motif du refus') ?>"><button class="button button-outline" name="action" value="refuser"><?= fs_text('Refuser') ?></button></form><?php endif; ?>
<?php if(in_array($r['statut'],['confirmee','expiree'],true)&&strtotime($r['retrait_fin'])<time()): ?><form method="post"><?php fsCsrfField(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="motif" required maxlength="500" placeholder="<?= fs_text('Justification de l’absence') ?>"><button class="button button-outline" name="action" value="absence"><?= fs_text('Déclarer une absence') ?></button></form><?php endif; ?>
<details><summary><?= fs_text('Historique') ?></summary><?php foreach(fsRows('SELECT * FROM fs_reservation_history WHERE commande_id=? ORDER BY id',[$r['id']]) as $h): ?><p><?= fs_e($h['created_at'].' · '.$h['nouveau_statut'].' '.$h['motif']) ?></p><?php endforeach; ?></details>
</td></tr><?php endforeach; ?></tbody></table></div>
<?php fsPagination($page,$pages,'reservations-donneur.php',$id?['offre_id'=>$id]:[]);fsPageEnd(); ?>
