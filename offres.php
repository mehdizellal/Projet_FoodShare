<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = fs_t('Les offres près de chez vous');
$activePage = 'offres';
$filters=['q'=>is_string($_GET['q']??null)?$_GET['q']:'','location'=>is_string($_GET['city']??null)?$_GET['city']:'','donor'=>(int)($_GET['donor']??0)];
$catalogueError='';
try{$result=fsGetAvailableListings($filters,max(1,(int)($_GET['page']??1)),6);}catch(Throwable $e){$result=['offers'=>[],'total'=>0,'pages'=>1,'page'=>1];$catalogueError=fsPublicError($e);}
$offers=$result['offers'];
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$searchCity = is_string($_GET['city'] ?? null) ? $_GET['city'] : '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/hero.php';
?>
<main id="main-content" class="catalogue-layout">
<?php if($catalogueError): ?><div class="catalogue-demo notice notice-error" role="status"><?= fs_e($catalogueError) ?></div><?php endif; ?>
    <div class="filter-column"><?php require __DIR__ . '/includes/filters.php'; ?></div>
    <section class="catalogue" aria-label="<?= fs_text('Les offres alimentaires') ?>">
        <form class="search-form" id="search-form" action="<?= fs_e(fs_url('offres.php')) ?>" method="get" role="search"><label class="input-with-icon search-keyword"><?= fs_icon('search') ?><input name="q" id="search-input" type="search" placeholder="<?= fs_text('Rechercher une offre (ex. pain, fruits, repas...)') ?>" aria-label="<?= fs_text('Rechercher un produit ou un mot-clé') ?>" value="<?= fs_e($searchQuery) ?>"></label><label class="input-with-icon search-city"><?= fs_icon('pin') ?><input name="city" placeholder="<?= fs_text('Ville ou code postal') ?>" aria-label="<?= fs_text('Ville ou code postal') ?>" value="<?= fs_e($searchCity) ?>"></label><button class="button button-primary" type="submit"><?= fs_text('Rechercher') ?></button></form>
        <div class="offers-toolbar"><h2><span id="offer-count"><?= (int)$result['total'] ?></span> <span id="offer-count-label"><?= fs_text('offres disponibles') ?></span></h2><label class="sort-label" for="sort-offers"><?= fs_text('Trier par') ?> <select id="sort-offers" name="sort"><option value="newest"><?= fs_text('Plus récentes') ?></option><option value="oldest"><?= fs_text('Plus anciennes') ?></option><option value="availability"><?= fs_text('Quantité disponible') ?></option><option value="rating"><?= fs_text('Donneurs les mieux notés') ?></option><option value="popular"><?= fs_text('Les plus réservées') ?></option><option value="price_asc"><?= fs_text('Prix croissant') ?></option><option value="price_desc"><?= fs_text('Prix décroissant') ?></option><option value="distance"><?= fs_text('Proches de moi') ?></option></select></label></div>
        <div class="offers-grid" id="offers-grid" aria-live="polite" aria-busy="false"><?php foreach (array_slice($offers, 0, 6) as $offer) { require __DIR__ . '/includes/offre-card.php'; } ?></div>
        <nav class="pagination" id="pagination" data-pages="<?= (int)$result['pages'] ?>" aria-label="<?= fs_text('Pages d’offres') ?>"></nav>
        <noscript><p class="notice"><?= fs_text('Activez JavaScript pour combiner les filtres, consulter le détail et enregistrer vos favoris. Vous pouvez aussi') ?> <a href="<?= fs_e(fs_url('actions/rechercher_offres.php')) ?>"><?= fs_text('consulter les offres au format JSON') ?></a>.</p></noscript>
    </section>
    <?php require __DIR__ . '/includes/info-sidebar.php'; ?>
</main>
<?php require __DIR__ . '/includes/about-strip.php'; ?>
<template id="offer-card-template"><?php $offer = $offers[0] ?? ['id'=>0,'title'=>'','description'=>'','category'=>'','category_slug'=>'','image'=>'assets/images/illustrations/community.svg','price'=>0,'quantity'=>0,'city'=>'','postal_code'=>'','date'=>date('Y-m-d'),'start_time'=>'00:00','end_time'=>'00:00']; require __DIR__ . '/includes/offre-card.php'; ?></template>
<script type="application/json" id="offers-data"><?= json_encode($offers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
