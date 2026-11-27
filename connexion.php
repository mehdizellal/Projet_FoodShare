<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (fs_current_user()) fs_redirect('offres.php');
$errors = [];
$email = '';
$databaseReady = fs_is_database_available();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!fs_verify_csrf()) $errors[] = fs_t('Votre session a expiré. Réessayez.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors[] = fs_t('Saisissez une adresse e-mail valide.');
    if ($password === '' || strlen($password) > 1024) $errors[] = fs_t('Saisissez votre mot de passe.');
    if (!$databaseReady) $errors[] = fs_database_help();
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'since' => time()];
    if (time() - (int) $attempts['since'] > 60) $attempts = ['count' => 0, 'since' => time()];
    if ((int) $attempts['count'] >= 5) $errors[] = fs_t('Trop de tentatives. Patientez une minute avant de réessayer.');
    if ($errors === []) {
        $statement = fs_database()->prepare('SELECT id, prenom, nom, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                fs_database()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            fs_login_user($user);
            fs_flash('success', fs_t('Bienvenue sur FoodShare !'));
            fs_redirect('offres.php');
        }
        $attempts['count']++;
        $_SESSION['login_attempts'] = $attempts;
        $errors[] = fs_t('Adresse e-mail ou mot de passe incorrect.');
    }
}
$pageTitle = fs_t('Connexion');
$activePage = 'connexion';
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="auth-page"><div class="auth-shell"><aside class="auth-art"><a class="brand" href="<?= fs_e(fs_url('index.php')) ?>"><img src="<?= fs_e(fs_url('assets/images/logo.svg')) ?>" alt="FS FoodShare" width="62" height="62"></a><span class="eyebrow"><?= fs_text('Le partage commence avec vous') ?></span><h2><?= fs_text('Une seconde vie pour les aliments. Un nouveau lien entre nous.') ?></h2><img class="auth-illustration" src="<?= fs_e(fs_url('assets/images/illustrations/community.svg')) ?>" alt="" width="430" height="220"><p><?= fs_text($activePage === 'connexion' ? fs_t('Heureux de vous revoir ! Ensemble, donnons une seconde vie aux aliments.') : fs_t('Rejoignez FoodShare et participez à un monde avec moins de gaspillage et plus de partage.')) ?></p><span class="auth-art-note">♡ <?= fs_text('Un geste simple. Une communauté plus forte.') ?></span></aside><section class="auth-card" aria-labelledby="connexion-title">
<span class="eyebrow"><?= fs_text('Heureux de vous retrouver') ?></span><h1 id="connexion-title"><?= fs_text('Bon retour sur FoodShare') ?></h1><p><?= fs_text('Connectez-vous pour retrouver vos favoris et réserver des aliments près de chez vous.') ?></p>
<?php if(!$databaseReady): ?><div class="notice notice-info" role="status"><?= fs_e(fs_database_help()) ?></div><?php endif; ?>
<?php if($errors): ?><div class="notice notice-error" role="alert"><ul><?php foreach($errors as $error): ?><li><?= fs_text($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="auth-form" method="post" action="<?= fs_e(fs_url('connexion.php')) ?>">
<input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>">
<div class="form-field"><label for="email"><?= fs_text('Adresse e-mail') ?></label><input id="email" name="email" type="email" autocomplete="email" value="<?= fs_e($email) ?>" maxlength="190" placeholder="vous@exemple.fr" required></div>
<div class="form-field"><label for="password"><?= fs_text('Mot de passe') ?></label><div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" maxlength="1024" required><button type="button" data-password-toggle="password" aria-pressed="false"><?= fs_text('Afficher') ?></button></div></div>
<button class="button button-primary auth-submit" type="submit"><?= fs_text('Se connecter') ?></button></form>
<p class="auth-switch"><?= fs_text('Pas encore de compte ?') ?> <a href="<?= fs_e(fs_url('inscription.php')) ?>"><?= fs_text('Créer un compte') ?></a></p><a class="back-link" href="<?= fs_e(fs_url('offres.php')) ?>">← <?= fs_text('Continuer à explorer les offres') ?></a>
</section></div></main><?php require __DIR__.'/includes/footer.php'; ?>