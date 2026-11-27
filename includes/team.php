<section id="equipe" class="team-section">
<div class="section-heading"><span class="eyebrow"><?= fs_text('Un projet, une équipe') ?></span><h2><?= fs_text('Les visages du partage') ?></h2><p><?= fs_text('Les identités, rôles et photos seront complétés par les quatre membres du projet.') ?></p></div>
<div class="team-grid">
<?php foreach(require FOODSHARE_ROOT . '/config/team.php' as $index=>$member):
$photo = $member['photo'] ?? '';
$localPhoto = is_string($photo) && preg_match('~^assets/images/[a-zA-Z0-9_./-]+\.(?:png|jpe?g|webp)$~', $photo) && !str_contains($photo, '..') && is_file(FOODSHARE_ROOT.'/'.$photo);
?><article class="team-card"><?php if($localPhoto): ?><img src="<?= fs_e(fs_url($photo)) ?>" alt="<?= fs_e($member['prenom']) ?>" width="64" height="64"><?php else: ?><span class="avatar" aria-hidden="true"><?= $index+1 ?></span><?php endif; ?><h3><?= fs_text($member['prenom']) ?> <?= fs_e($member['nom']) ?></h3><p><?= fs_text($member['role']) ?></p>
<?php if(!empty($member['url']) && filter_var($member['url'],FILTER_VALIDATE_URL) && parse_url($member['url'],PHP_URL_SCHEME)==='https'): ?><a href="<?= fs_e($member['url']) ?>" rel="noopener noreferrer"><?= fs_text('Profil professionnel') ?></a><?php endif; ?>
</article><?php endforeach; ?>
</div></section>