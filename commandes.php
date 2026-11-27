<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = fs_current_user();
if ($user === null) {
    fs_flash('info', fs_t('Connectez-vous pour retrouver vos réservations.'));
    fs_redirect('connexion.php');
}
$orders = [];
$databaseReady = fs_is_database_available();
if ($databaseReady && $user['role'] === 'beneficiaire') {
    $statement = fs_database()->prepare('SELECT co.*, o.titre, o.image, o.ville, o.code_postal, o.date_disponibilite, o.heure_debut, o.heure_fin, u.prenom AS offreur_prenom, u.nom AS offreur_nom FROM commandes co JOIN offres o ON o.id = co.offre_id JOIN users u ON u.id = o.offreur_id WHERE co.beneficiaire_id = ? ORDER BY co.created_at DESC');
    $statement->execute([$user['id']]);
    $orders = $statement->fetchAll();
}
$pageTitle = fs_t('Mes commandes');
$activePage = 'commandes';
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="content-page orders-page">
    <span class="eyebrow"><?= fs_text('Votre espace solidaire') ?></span>
    <h1><?= fs_text('Mes commandes') ?></h1>
    <p><?= fs_text('Retrouvez vos réservations et leurs créneaux de retrait. Aucun paiement en ligne : le règlement éventuel se fait auprès de l’offreur.') ?></p>
    <?php if (!$databaseReady): ?><div class="notice notice-info"><?= fs_e(fs_database_help()) ?></div><?php elseif ($user['role'] !== 'beneficiaire'): ?><div class="notice notice-info"><?= fs_text('Les commandes sont réservées aux comptes bénéficiaires. Vous êtes connecté avec un compte') ?> <?= fs_e($user['role']) ?>.</div><?php elseif (!$orders): ?><div class="empty-state"><h2><?= fs_text('Vos prochaines découvertes vous attendent') ?></h2><p><?= fs_text('Vous n’avez pas encore réservé d’offre. Un panier à partager est peut-être tout près !') ?></p><a class="btn btn-primary" href="<?= fs_e(fs_url('offres.php')) ?>"><?= fs_text('Découvrir les offres') ?></a></div><?php else: ?>
    <div class="orders-list">
        <?php foreach ($orders as $order): ?>
        <article class="order-card">
            <img src="<?= fs_e(fs_url($order['image'])) ?>" alt="<?= fs_e($order['titre']) ?>" width="180" height="120">
            <div><span class="order-reference"><?= fs_text('Réservation n°') ?><?= (int) $order['id'] ?> · <?= $order['statut'] === 'confirmee' ? fs_text('Confirmée') : fs_text(ucfirst($order['statut'])) ?></span><h2><?= fs_e($order['titre']) ?></h2><p><?= fs_e(fs_format_availability(['date' => $order['date_disponibilite'], 'start_time' => $order['heure_debut'], 'end_time' => $order['heure_fin']])) ?> · <?= fs_e($order['ville']) ?> (<?= fs_e($order['code_postal']) ?>)</p><p><?= fs_text('Offreur :') ?> <?= fs_e($order['offreur_prenom'] . ' ' . $order['offreur_nom']) ?> <?= fs_text('· Quantité :') ?> <?= (int) $order['quantite'] ?></p><strong><?= (float) $order['montant_total'] === 0.0 ? fs_t('Gratuit') : number_format((float) $order['montant_total'], 2, ',', ' ') . ' € ' . fs_t('à régler lors du retrait') ?></strong><p class="muted"><?= fs_text('Présentez le numéro de réservation à l’offreur au créneau indiqué. Prévoyez un sac adapté au transport des aliments.') ?></p></div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <a class="back-link" href="<?= fs_e(fs_url('offres.php')) ?>"><?= fs_text('← Revenir aux offres') ?></a>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
