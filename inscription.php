<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
if($u=fs_current_user())fsRedirectByRole($u);
$errors=[];$databaseReady=fs_is_database_available();$profilesReady=true;
$values=['prenom'=>'','nom'=>'','email'=>'','role'=>'beneficiaire','ville'=>'','telephone'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 foreach($values as $k=>$default)$values[$k]=is_string($_POST[$k]??null)?trim($_POST[$k]):$default;
 try{
  if(!fs_verify_csrf())throw new DomainException('Votre session a expiré. Réessayez.');
  $u=fsRegisterUser($_POST);fs_login_user($u);
  fs_flash('success','Votre compte a été créé. Bienvenue sur FoodShare !');fsRedirectByRole($u);
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$pageTitle = fs_t('Inscription');
$activePage = 'inscription';
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="auth-page"><div class="auth-shell"><aside class="auth-art"><a class="brand" href="<?= fs_e(fs_url('index.php')) ?>"><img src="<?= fs_e(fs_url('assets/images/logo.svg')) ?>" alt="FS FoodShare" width="62" height="62"></a><span class="eyebrow"><?= fs_text('Le partage commence avec vous') ?></span><h2><?= fs_text('Une seconde vie pour les aliments. Un nouveau lien entre nous.') ?></h2><img class="auth-illustration" src="<?= fs_e(fs_url('assets/images/illustrations/community.svg')) ?>" alt="" width="430" height="220"><p><?= fs_text($activePage === 'connexion' ? fs_t('Heureux de vous revoir ! Ensemble, donnons une seconde vie aux aliments.') : fs_t('Rejoignez FoodShare et participez à un monde avec moins de gaspillage et plus de partage.')) ?></p><span class="auth-art-note">♡ <?= fs_text('Un geste simple. Une communauté plus forte.') ?></span></aside><section class="auth-card auth-card-wide" aria-labelledby="inscription-title">
<span class="eyebrow"><?= fs_text('Le partage commence ici') ?></span><h1 id="inscription-title"><?= fs_text('Rejoignez FoodShare') ?></h1><p><?= fs_text('Ensemble, donnons une seconde chance aux bons aliments.') ?></p>
<?php if(!$databaseReady): ?><div class="notice notice-info" role="status"><?= fs_e(fs_database_help()) ?></div><?php endif; ?>
<?php if($databaseReady && !$profilesReady): ?><div class="notice notice-info" role="status"><?= fs_text('Ville et téléphone seront disponibles après la migration du profil. Vous pouvez créer votre compte sans ces champs.') ?></div><?php endif; ?>
<?php if($errors): ?><div class="notice notice-error" role="alert"><ul><?php foreach($errors as $error): ?><li><?= fs_text($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="auth-form" method="post" action="<?= fs_e(fs_url('inscription.php')) ?>"><input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>">
<div class="form-row"><?php foreach(['prenom'=>fs_t('Prénom'),'nom'=>fs_t('Nom')] as $key=>$label): ?><div class="form-field"><label for="<?= $key ?>"><?= fs_text($label) ?></label><input id="<?= $key ?>" name="<?= $key ?>" autocomplete="<?= $key === 'prenom' ? 'given-name' : 'family-name' ?>" value="<?= fs_e($values[$key]) ?>" maxlength="100" required></div><?php endforeach; ?></div>
<div class="form-field"><label for="email"><?= fs_text('Adresse e-mail') ?></label><input id="email" name="email" type="email" autocomplete="email" value="<?= fs_e($values['email']) ?>" maxlength="190" required></div>
<div class="form-row"><div class="form-field"><label for="ville"><?= fs_text('Ville') ?></label><input id="ville" name="ville" required autocomplete="address-level2" value="<?= fs_e($values['ville']) ?>" maxlength="100" <?= !$profilesReady ? 'disabled' : '' ?>></div><div class="form-field"><label for="telephone"><?= fs_text('Téléphone (facultatif)') ?></label><input id="telephone" name="telephone" type="tel" autocomplete="tel" value="<?= fs_e($values['telephone']) ?>" maxlength="30" <?= !$profilesReady ? 'disabled' : '' ?>></div></div>
<div class="form-field"><label for="role"><?= fs_text('Type de compte') ?></label><select id="role" name="role"><option value="beneficiaire" <?= $values['role']==='beneficiaire'?'selected':'' ?>><?= fs_text('Bénéficiaire — réserver des aliments') ?></option><option value="donneur_particulier" <?= $values['role']==='donneur_particulier'?'selected':'' ?>><?= fs_text('Donneur particulier') ?></option><option value="donneur_professionnel" <?= $values['role']==='donneur_professionnel'?'selected':'' ?>><?= fs_text('Donneur professionnel') ?></option></select></div>

<div class="form-field"><label for="password"><?= fs_text('Mot de passe') ?></label><div class="password-field"><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" aria-describedby="password-help password-strength" required><button type="button" data-password-toggle="password" aria-pressed="false"><?= fs_text('Afficher') ?></button></div><small id="password-help"><?= fs_text('10 à 72 octets, avec majuscule, minuscule, chiffre et symbole.') ?></small><meter id="password-meter" min="0" max="4" value="0" aria-label="<?= fs_text('Robustesse du mot de passe') ?>"></meter><small id="password-strength" role="status"></small></div>
<div class="form-field"><label for="password_confirmation"><?= fs_text('Confirmez le mot de passe') ?></label><div class="password-field"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="72" required><button type="button" data-password-toggle="password_confirmation" aria-pressed="false"><?= fs_text('Afficher') ?></button></div></div>
<label class="form-checkbox"><input type="checkbox" name="accept_conditions" value="1" required <?= ($_POST['accept_conditions']??'')==='1'?'checked':'' ?>><span><?= fs_text('J’accepte les conditions de partage et m’engage à respecter les autres membres.') ?> <a href="<?= fs_e(fs_url('conditions.php')) ?>"><?= fs_text('Conditions d’utilisation') ?></a> · <a href="<?= fs_e(fs_url('confidentialite.php')) ?>"><?= fs_text('Confidentialité') ?></a></span></label>
<button class="button button-primary auth-submit" type="submit"><?= fs_text('Créer mon compte') ?></button></form>
<p class="auth-switch"><?= fs_text('Déjà membre ?') ?> <a href="<?= fs_e(fs_url('connexion.php')) ?>"><?= fs_text('Se connecter') ?></a></p></section></div></main><?php require __DIR__.'/includes/footer.php'; ?>
