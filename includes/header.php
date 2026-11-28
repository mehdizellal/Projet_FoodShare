<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'FoodShare';
$activePage = $activePage ?? '';
$currentUser = fs_current_user();
$publicNavigation = ['accueil'=>['index.php','Accueil'],'offres'=>['offres.php','Offres'],'apropos'=>['a-propos.php','À propos'],'fonctionnement'=>['comment-ca-marche.php','Comment ça marche']];
$memberNavigation = $currentUser ? match($currentUser['role']) {
 'offreur'=>['donneur'=>['donneur.php','Tableau de bord'],'annonces'=>['annonces.php','Mes annonces'],'ajouter'=>['annonce.php','Ajouter une annonce'],'recues'=>['reservations-donneur.php','Réservations'],'statistiques'=>['statistiques.php','Statistiques'],'profil'=>['profil-donneur.php','Mon profil']],
 'beneficiaire'=>['beneficiaire'=>['beneficiaire.php','Accueil'],'offres'=>['offres.php','Offres'],'favoris'=>['favoris.php','Mes favoris'],'carte'=>['carte.php','Carte'],'commandes'=>['commandes.php','Mes réservations'],'profil'=>['profil.php','Mon profil']],
 'administrateur'=>['admin'=>['admin.php','Administration'],'offres'=>['offres.php','Offres'],'profil'=>['profil.php','Mon profil']],
 default=>[]
} : [];
?><!DOCTYPE html>
<html lang="<?= fs_locale() ?>" dir="<?= fs_locale() === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#218B5A">
<meta name="description" content="<?= fs_text('Moins de gaspillage, plus de partage') ?>">
<title><?= fs_text($pageTitle) ?> · FoodShare</title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('foodshare:theme')==='dark'?'dark':'light'}catch(e){document.documentElement.dataset.theme='light'}</script>
<link rel="icon" href="<?= fs_e(fs_url('assets/images/favicon.svg')) ?>" type="image/svg+xml">
<?php foreach (['style','offres','responsive','theme','espace'] as $sheet): ?><link rel="stylesheet" href="<?= fs_e(fs_url('assets/css/'.$sheet.'.css')) ?>"><?php endforeach; ?>
<script id="i18n-data" type="application/json"><?= fs_json_html(['locale'=>fs_locale(),'dictionary'=>fs_dictionary(),'base'=>fs_url()]) ?></script>
<?php foreach (['i18n','main','filters','favoris','experience','chatbot','espace'] as $script): ?><script defer src="<?= fs_e(fs_url('assets/js/'.$script.'.js')) ?>"></script><?php endforeach; ?>
</head>
<body id="top"<?= $currentUser ? ' class="member-page"' : '' ?>>
<?php require __DIR__ . '/icons.php'; ?>
<a class="skip-link" href="#main-content"><?= fs_text('Aller au contenu') ?></a>
<header class="site-header">
<a class="brand" href="<?= fs_e(fs_url('index.php')) ?>" aria-label="<?= fs_text('FoodShare, accueil') ?>">
<img class="brand-mark" src="<?= fs_e(fs_url('assets/images/logo.svg')) ?>" alt="" width="49" height="49">
<span class="brand-copy"><span class="brand-name">Food<span>Share</span></span><span class="brand-tagline"><?= fs_text('Moins de gaspillage, plus de partage') ?></span></span>
</a>
<nav class="main-nav" id="main-nav" aria-label="<?= fs_text('Navigation principale') ?>">
<?php foreach(($memberNavigation ?: $publicNavigation) as $key=>[$url,$label]): ?><a href="<?= fs_e(fs_url($url)) ?>"<?= $activePage === $key ? ' class="active" aria-current="page"' : '' ?>><?= fs_text($label) ?></a><?php endforeach; ?>
</nav>
<div class="header-actions">
<form class="language-form" action="<?= fs_e(fs_url('actions/langue.php')) ?>" method="post">
<input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>">
<input type="hidden" name="return" value="<?= fs_e(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php')) ?>">
<label class="sr-only" for="language"><?= fs_text('Langue') ?></label>
<select id="language" name="language" aria-label="<?= fs_text('Langue') ?>">
<?php foreach(['fr'=>'FR · Français','en'=>'EN · English','ar'=>'AR · العربية'] as $value=>$label): ?><option value="<?= $value ?>"<?= fs_locale() === $value ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
</select><button class="language-submit" type="submit">OK</button>
</form>
<button id="theme-toggle" class="icon-button" type="button" aria-label="<?= fs_text('Changer de thème') ?>" aria-pressed="false"><span aria-hidden="true">☾</span></button>
<?php if($currentUser): ?>
<a class="button button-outline account-button" href="<?= fs_e(fs_url(fsRoleHome($currentUser))) ?>"><?= fs_icon('user') ?><span><?= fs_e($currentUser['prenom']) ?></span></a>
<form action="<?= fs_e(fs_url('deconnexion.php')) ?>" method="post" class="logout-form"><input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>"><button class="button button-primary" type="submit"><?= fs_text('Déconnexion') ?></button></form>
<?php else: ?>
<a class="button button-outline" href="<?= fs_e(fs_url('connexion.php')) ?>"<?= $activePage === 'connexion' ? ' aria-current="page"' : '' ?>><?= fs_text('Connexion') ?></a>
<a class="button button-primary" href="<?= fs_e(fs_url('inscription.php')) ?>"<?= $activePage === 'inscription' ? ' aria-current="page"' : '' ?>><?= fs_text('Inscription') ?></a>
<?php endif; ?>
<button class="icon-button menu-toggle" id="menu-toggle" aria-controls="main-nav" aria-expanded="false" aria-label="<?= fs_text('Ouvrir le menu') ?>"><?= fs_icon('menu') ?></button>
</div>
</header>
<?php foreach(fs_flashes() as $flash): ?><div class="flash-message <?= fs_e($flash['type'] ?? 'info') ?>" role="status"><?= fs_text($flash['message'] ?? '') ?></div><?php endforeach; ?>
