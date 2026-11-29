<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('beneficiaire');$total=(int)fsOne('SELECT COUNT(*) n FROM fs_favoris WHERE user_id=?',[$user['id']])['n'];
$pages=max(1,(int)ceil($total/12));$page=max(1,min($pages,(int)($_GET['page']??1)));$offers=fsGetFavoriteListings((int)$user['id'],12,($page-1)*12);
fsPageStart('Mes favoris','favoris');require __DIR__.'/includes/member-presentation.php';
?>
<p><?= fs_text('Les favoris de votre compte sont conservés après déconnexion. Une offre expirée reste dans cette liste avec sa disponibilité.') ?></p>
<div class="member-import"><button type="button" class="button button-outline" data-sync-favorites><?= fs_text('Importer les favoris de ce navigateur') ?></button><span role="status" data-sync-status></span></div>
<?php fsOfferSection('Vos offres sauvegardées',$offers);fsPagination($page,$pages,'favoris.php'); ?>
<script type="application/json" id="offers-data"><?= fs_json_html($offers) ?></script><?php fsPageEnd(); ?>
