<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('beneficiaire');$mapCity=fsOne('SELECT ville FROM fs_user_profiles WHERE user_id=?',[$user['id']])['ville']??'';
fsPageStart('Carte des donneurs','carte');require __DIR__.'/includes/member-presentation.php';require __DIR__.'/includes/map-panel.php';fsPageEnd();
