<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');$profile=fsDonorProfile($user);$stats=fsGetDonorStatistics((int)$user['id']);
fsPageStart('Tableau de bord donneur','donneur');require __DIR__.'/includes/member-presentation.php';
?>
<div class="space-top member-donor-welcome"><p><?= fs_text('Bienvenue') ?>, <?= fs_e($profile['nom_public']) ?>.</p><div class="space-actions"><a class="button button-primary" href="<?= fs_e(fs_url('annonce.php')) ?>"><?= fs_text('Ajouter une annonce') ?></a><a class="button button-outline" href="<?= fs_e(fs_url('retrait.php')) ?>"><?= fs_text('Valider un retrait') ?></a></div></div>
<?php if($profile['verification']!=='verifie'&&$user['type_offreur']!=='particulier'): ?><div class="notice"><?= fs_text('Vérification professionnelle') ?> : <?= fs_e($profile['verification']) ?>. <?= fs_e($profile['motif']??'') ?> <?= fs_text('Vous pouvez préparer des brouillons ; la publication attend la validation.') ?></div><?php endif; ?>
<?php require __DIR__.'/includes/stats-panel.php'; ?>
<div class="member-feed-grid"><section class="space-card"><h2><?= fs_text('Dernières notifications') ?></h2><?php foreach(fsRows('SELECT message,created_at FROM fs_notifications WHERE user_id=? ORDER BY id DESC LIMIT 8',[$user['id']]) as $n): ?><p><?= fs_e($n['message']) ?> <small><?= fs_e($n['created_at']) ?></small></p><?php endforeach; ?></section>
<section class="space-card"><h2><?= fs_text('Derniers avis reçus') ?></h2><?php foreach(fsRows('SELECT note,commentaire,created_at FROM fs_reviews WHERE donor_id=? ORDER BY id DESC LIMIT 10',[$user['id']]) as $r): ?><p><strong><?= (int)$r['note'] ?>/5</strong> <?= fs_e($r['commentaire']) ?></p><?php endforeach; ?><?php if(!(int)$stats['rating']['total']): ?><p><?= fs_text('Aucun avis après retrait pour le moment.') ?></p><?php endif; ?></section>
</div>
<?php fsPageEnd(); ?>
