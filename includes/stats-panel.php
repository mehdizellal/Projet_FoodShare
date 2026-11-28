<?php
$metrics=[
 'Annonces publiées'=>$stats['listings']['published'],'Annonces actives'=>$stats['listings']['active'],
 'Annonces expirées'=>$stats['listings']['expired'],'Sans réservation'=>$stats['listings']['without_reservation'],
 'Avec réservation'=>$stats['listings']['with_reservation'],'Demandes en attente'=>$stats['orders']['pending'],
 'Réservations confirmées'=>$stats['orders']['confirmed'],'Retraits effectués'=>$stats['orders']['picked'],
 'Quantités redistribuées'=>implode(' · ',array_map(static fn($u)=>$u['quantite'].' '.$u['unite'],$stats['units']))?:'0',
 'Consultations dédupliquées'=>$stats['views']['total'],'Note moyenne'=>$stats['rating']['average']===null?'—':number_format((float)$stats['rating']['average'],2).'/5',
 'Bénéficiaires ayant retiré'=>$stats['orders']['beneficiaries']
];
?><div class="stat-grid"><?php foreach($metrics as $label=>$value): ?><article class="stat-card"><strong><?= fs_e($value) ?></strong><span><?= fs_text($label) ?></span></article><?php endforeach; ?></div>
<p class="muted"><?= (int)$stats['views']['members'] ?> <?= fs_text('consultations de bénéficiaires connectés. Une consultation par annonce, session et jour ; les unités alimentaires sont comptabilisées séparément.') ?></p>
<div class="chart-grid"><?php foreach(['monthly'=>'Activité mensuelle','statuses'=>'Réservations par statut','top'=>'Annonces les plus consultées','categories'=>'Catégories les plus demandées','impact'=>'Impact alimentaire par mois et unité'] as $key=>$title): ?>
<section class="space-card chart-card"><h2><?= fs_text($title) ?></h2><div class="chart-box"><canvas data-chart="<?= $key ?>" aria-label="<?= fs_text($title) ?>" role="img"></canvas></div><details><summary><?= fs_text('Consulter les données') ?></summary><ul><?php foreach($stats[$key] as $row): ?><li><?= fs_e($row['label'].' : '.$row['value'].' '.($row['unite']??'')) ?></li><?php endforeach; ?><?php if(!$stats[$key]): ?><li><?= fs_text('Aucune donnée pour cette période.') ?></li><?php endif; ?></ul></details></section><?php endforeach; ?></div>
<script type="application/json" id="statistics-data"><?= fs_json_html($stats) ?></script>
<script defer src="<?= fs_e(fs_url('assets/vendor/chart.umd.js')) ?>"></script>
