<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = fs_t('Les offres près de chez vous');
$activePage = 'offres';
$offers = fs_offers();
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$searchCity = is_string($_GET['city'] ?? null) ? $_GET['city'] : '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/hero.php';
?>
<main id="main-content" class="catalogue-layout">
<?php if(!fs_is_database_available()): ?><div class="catalogue-demo notice notice-info" role="status"><?= fs_text('Catalogue de démonstration : ces offres illustrent le fonctionnement du projet.') ?></div><?php else: ?><div class="catalogue-demo notice notice-info" role="status"><?= fs_text('Données enregistrées en base : elles peuvent inclure le jeu de démonstration.') ?></div><?php endif; ?>
    <div class="filter-column"><?php require __DIR__ . '/includes/filters.php'; ?></div>
    <section class="catalogue" aria-label="<?= fs_text('Les offres alimentaires') ?>">
        <form class="search-form" id="search-form" action="<?= fs_e(fs_url('offres.php')) ?>" method="get" role="search"><label class="input-with-icon search-keyword"><?= fs_icon('search') ?><input name="q" id="search-input" type="search" placeholder="<?= fs_text('Rechercher une offre (ex. pain, fruits, repas...)') ?>" aria-label="<?= fs_text('Rechercher un produit ou un mot-clé') ?>" value="<?= fs_e($searchQuery) ?>"></label><label class="input-with-icon search-city"><?= fs_icon('pin') ?><input name="city" placeholder="<?= fs_text('Ville ou code postal') ?>" aria-label="<?= fs_text('Ville ou code postal') ?>" value="<?= fs_e($searchCity) ?>"></label><button class="button button-primary" type="submit"><?= fs_text('Rechercher') ?></button></form>
        <div class="offers-toolbar"><h2><span id="offer-count"><?= count($offers) ?></span> <span id="offer-count-label"><?= fs_text('offres disponibles') ?></span></h2><label class="sort-label" for="sort-offers"><?= fs_text('Trier par') ?> <select id="sort-offers" name="sort"><option value="newest"><?= fs_text('Plus récentes') ?></option><option value="oldest"><?= fs_text('Plus anciennes') ?></option><option value="price_asc"><?= fs_text('Prix croissant') ?></option><option value="price_desc"><?= fs_text('Prix décroissant') ?></option><option value="distance"><?= fs_text('Proches de moi') ?></option></select></label></div>
        <div class="offers-grid" id="offers-grid" aria-live="polite" aria-busy="false"><?php foreach (array_slice($offers, 0, 6) as $offer) { require __DIR__ . '/includes/offre-card.php'; } ?></div>
        <nav class="pagination" id="pagination" aria-label="<?= fs_text('Pages d’offres') ?>"></nav>
        <noscript><p class="notice"><?= fs_text('Activez JavaScript pour combiner les filtres, consulter le détail et enregistrer vos favoris. Vous pouvez aussi') ?> <a href="<?= fs_e(fs_url('actions/rechercher_offres.php')) ?>"><?= fs_text('consulter les 24 offres au format JSON') ?></a>.</p></noscript>
    </section>
    <?php require __DIR__ . '/includes/info-sidebar.php'; ?>
</main>
<?php require __DIR__ . '/includes/about-strip.php'; ?>
<template id="offer-card-template"><?php $offer = $offers[0] ?? (require __DIR__ . '/data/demo-offres.php')[0]; require __DIR__ . '/includes/offre-card.php'; ?></template>
<script type="application/json" id="offers-data"><?= json_encode($offers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
