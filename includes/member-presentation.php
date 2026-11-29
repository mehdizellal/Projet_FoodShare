<?php if(in_array($user['role'],['offreur','beneficiaire'],true)): ?>
<link rel="stylesheet" href="<?= fs_e(fs_url('assets/css/membres.css')) ?>">
<link rel="stylesheet" href="<?= fs_e(fs_url($user['role']==='offreur'?'assets/css/donneur.css':'assets/css/beneficiaire.css')) ?>">
<div class="member-shell member-shell--<?= $user['role']==='offreur'?'donor':'beneficiary' ?>" aria-hidden="true">
 <span class="member-sidebar-label"><?= fs_text('Votre espace solidaire') ?></span>
 <div class="member-sidebar-note"><?= fs_icon('leaf') ?><strong>FoodShare</strong><p><?= fs_text('Moins de gaspillage, plus de partage') ?></p></div>
</div>
<?php endif; ?>
