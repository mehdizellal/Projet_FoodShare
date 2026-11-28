<?php fsLeafletAssets(); ?>
<section class="space-card"><h2><?= fs_text('Donneurs proches') ?></h2>
<p><?= fs_text('Seuls les donneurs FoodShare avec des offres disponibles apparaissent. Les particuliers sont listés par ville sans marqueur précis.') ?></p>
<form data-nearby-form class="space-form"><div class="form-row"><?php fsField('Ville (si vous ne partagez pas votre position)','city',$mapCity??'','text',false,'maxlength="100"');fsSelect('Rayon de recherche','radius',5,[1=>'1 km',3=>'3 km',5=>'5 km',10=>'10 km',25=>'25 km']); ?></div>
<div class="space-actions"><button class="button button-outline" type="button" data-nearby-locate><?= fs_text('Utiliser ma position') ?></button><button class="button button-primary"><?= fs_text('Rechercher les donneurs') ?></button></div></form>
<p role="status" data-nearby-status></p><div class="map-panel" data-nearby-map></div><div class="nearby-results" data-nearby-results></div></section>
