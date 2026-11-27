<?php
/** $offer is supplied by the catalogue or a detail template. */
$timeLabel = fs_format_availability($offer);
$alternate = (int) $offer['id'] % 2 === 0;
?>
<article class="offer-card" data-offer-id="<?= (int)$offer['id'] ?>">
    <div class="offer-photo"><img src="<?= fs_e(fs_url($offer['image'])) ?>" alt="<?= fs_e($offer['title']) ?>" width="400" height="240"<?= (int)$offer['id'] > 3 ? ' loading="lazy"' : '' ?>>
        <button class="favorite-button" type="button" data-favorite-id="<?= (int)$offer['id'] ?>" aria-label="<?= fs_text('Ajouter aux favoris') ?> : <?= fs_e($offer['title']) ?>" aria-pressed="false"><?= fs_icon('heart') ?></button>
        <span class="category-badge <?= fs_e($offer['category_slug']) ?>"><?= fs_text($offer['category']) ?></span>
    </div>
    <div class="offer-content"><h3 class="offer-title"><button type="button" data-offer-id="<?= (int)$offer['id'] ?>"><?= fs_e($offer['title']) ?></button></h3><p class="offer-meta"><?= fs_icon('calendar') ?><span class="offer-time"><?= fs_e(fs_format_availability($offer)) ?></span></p><p class="offer-meta"><?= fs_icon('pin') ?><span class="offer-location"><?= fs_e($offer['city']) ?> (<?= fs_e($offer['postal_code']) ?>)</span></p></div>
    <button class="offer-lock" type="button" data-offer-id="<?= (int)$offer['id'] ?>"><?= fs_icon(fs_current_user() && fs_current_user()['role'] === 'beneficiaire' ? 'package' : 'lock') ?><span><strong class="lock-title"><?= fs_current_user() && fs_current_user()['role'] === 'beneficiaire' ? fs_t('Découvrir cette offre') : ($alternate ? fs_t('Commande après connexion') : fs_t('Réservé aux bénéficiaires connectés')) ?></strong><span class="lock-copy"><?= fs_current_user() && fs_current_user()['role'] === 'beneficiaire' ? fs_t('Réservez, puis récupérez sur place') : ($alternate ? fs_t('Connectez-vous pour en bénéficier') : fs_t('Connectez-vous pour passer commande')) ?></span></span></button>
</article>
