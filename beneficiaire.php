<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('beneficiaire');
$profile=fsOne('SELECT * FROM fs_user_profiles WHERE user_id=?',[$user['id']])??[];
$favorites=fsGetFavoriteListings((int)$user['id'],6);
$recommended=fsGetAvailableListings(['location'=>$profile['ville']??'','sort'=>'popular'],1,6)['offers'];
$best=fsGetAvailableListings(['sort'=>'rating'],1,6)['offers'];
$recent=fsGetAvailableListings([],1,6)['offers'];
$offers=array_values(array_column([...$favorites,...$recommended,...$best,...$recent],null,'id'));
fsPageStart('Mon espace bénéficiaire','beneficiaire');require __DIR__.'/includes/member-presentation.php';
?>
<section class="member-welcome"><div><h2><?= fs_text('Moins de gaspillage, plus de partage') ?></h2><p><?= fs_text('Bienvenue') ?>, <?= fs_e($user['prenom']) ?>. <?= fs_text('Retrouvez vos favoris, vos retraits et les aliments à partager près de vous.') ?></p></div><img src="<?= fs_e(fs_url('assets/images/illustrations/community.svg')) ?>" alt="" aria-hidden="true" width="200" height="130"></section>
<div class="member-links"><a href="<?= fs_e(fs_url('favoris.php')) ?>"><?= fs_text('Tous mes favoris') ?></a><a href="<?= fs_e(fs_url('commandes.php')) ?>"><?= fs_text('Mes réservations et mon historique') ?></a><a href="<?= fs_e(fs_url('profil.php')) ?>"><?= fs_text('Mon profil') ?></a><a href="<?= fs_e(fs_url('contact.php')) ?>"><?= fs_text('Contacter l’équipe') ?></a></div>
<div class="member-import"><button class="button button-outline" type="button" data-sync-favorites><?= fs_text('Importer les favoris de ce navigateur') ?></button><span role="status" data-sync-status></span></div>
<div class="member-personal-grid"><?php fsOfferSection('Mes favoris',$favorites); ?>
<section class="space-card"><h2><?= fs_text('Mes réservations en cours') ?></h2><?php $current=fsRows("SELECT c.id,c.statut,c.quantite,c.retrait_debut,c.retrait_fin,o.titre FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE c.beneficiaire_id=? AND c.statut IN ('en_attente','confirmee') ORDER BY c.retrait_debut LIMIT 3",[$user['id']]);foreach($current as $r): ?><p><a class="text-link" href="<?= fs_e(fs_url('commandes.php#reservation-'.(int)$r['id'])) ?>">FS-<?= (int)$r['id'] ?> · <?= fs_e($r['titre'].' · '.$r['statut'].' · '.$r['retrait_debut']) ?></a></p><?php endforeach; ?><?php if(!$current): ?><p><?= fs_text('Aucune réservation en cours.') ?></p><?php endif; ?></section>
</div>
<?php fsOfferSection('Recommandées près de votre ville',$recommended);fsOfferSection('Donneurs les mieux notés',$best);fsOfferSection('Offres récemment publiées',$recent);$mapCity=$profile['ville']??'';require __DIR__.'/includes/map-panel.php'; ?>
<script type="application/json" id="offers-data"><?= fs_json_html($offers) ?></script>
<?php fsPageEnd(); ?>
