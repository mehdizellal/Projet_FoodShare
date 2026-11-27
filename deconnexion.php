<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && fs_verify_csrf()) {
    $_SESSION = [];
    session_regenerate_id(true);
    fs_flash('success', fs_t('Vous êtes déconnecté. À bientôt sur FoodShare !'));
    fs_redirect('offres.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fs_flash('error', fs_t('Votre session a expiré. Réessayez.'));
    fs_redirect('offres.php');
}
$pageTitle = fs_t('Déconnexion');
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="auth-page"><section class="auth-card"><h1><?= fs_text('Se déconnecter') ?></h1><p><?= fs_text('Vous pourrez continuer à consulter toutes les offres.') ?></p><form method="post"><input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>"><button class="btn btn-primary" type="submit"><?= fs_text('Confirmer la déconnexion') ?></button></form></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
