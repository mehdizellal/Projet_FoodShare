<?php $sessionPayload = ['user'=>fs_current_user(),'csrf'=>fs_csrf_token(),'favorites'=>fs_favorite_ids()]; ?>
<footer class="site-footer">
<div class="footer-grid">
<div class="footer-intro"><a class="brand" href="<?= fs_e(fs_url('index.php')) ?>"><img src="<?= fs_e(fs_url('assets/images/logo.svg')) ?>" alt="FS" width="48" height="48"><span class="brand-name">Food<span>Share</span></span></a>
<p><?= fs_text('Chaque aliment mérite une seconde chance.') ?><br><?= fs_text('FoodShare rapproche ceux qui partagent et ceux qui en ont besoin.') ?><br><?= fs_text('Ensemble, réduisons le gaspillage alimentaire au quotidien.') ?><br><?= fs_text('Construisons une communauté plus solidaire et durable.') ?></p></div>
<div><h2><?= fs_text('Explorer FoodShare') ?></h2><?php foreach($publicNavigation as [$url,$label]): ?><a href="<?= fs_e(fs_url($url)) ?>"><?= fs_text($label) ?></a><?php endforeach; ?><a href="<?= fs_e(fs_url('connexion.php')) ?>"><?= fs_text('Connexion') ?></a><a href="<?= fs_e(fs_url('inscription.php')) ?>"><?= fs_text('Inscription') ?></a></div>
<div><h2><?= fs_text('Aide & informations') ?></h2><?php foreach(['contact.php'=>'Nous contacter','comment-ca-marche.php#faq'=>'FAQ','conditions.php'=>'Conditions d’utilisation','confidentialite.php'=>'Confidentialité','sources.php'=>'Ressources & sources','status.php'=>'État de la plateforme','equipe.php'=>'Notre équipe'] as $url=>$label): ?><a href="<?= fs_e(fs_url($url)) ?>"><?= fs_text($label) ?></a><?php endforeach; ?></div>
<div class="footer-team"><h2><?= fs_text('Notre équipe') ?></h2><?php foreach(require FOODSHARE_ROOT.'/config/team.php' as $member): ?><a href="<?= fs_e(fs_url('equipe.php')) ?>"><?= fs_text($member['prenom']) ?> <?= fs_e($member['nom']) ?></a><?php endforeach; ?><small><?= fs_text('Informations à compléter') ?></small></div>
</div>
<div class="footer-bottom"><span>© <?= date('Y') ?> FoodShare · <?= fs_text('Projet universitaire') ?></span><div><a href="<?= fs_e(fs_url('confidentialite.php')) ?>"><?= fs_text('Confidentialité') ?></a><a href="<?= fs_e(fs_url('conditions.php')) ?>"><?= fs_text('Conditions d’utilisation') ?></a><a href="#top"><?= fs_text('Retour en haut') ?> ↑</a></div></div>
</footer>
<?php require __DIR__ . '/chatbot.php'; ?>
<dialog class="offer-dialog" id="offer-dialog" aria-label="<?= fs_text('Détail de l’offre') ?>"><button class="icon-button dialog-close" data-close-dialog type="button" aria-label="<?= fs_text('Fermer') ?>"><?= fs_icon('close') ?></button><div id="offer-dialog-content"></div></dialog>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script type="application/json" id="session-data"><?= fs_json_html($sessionPayload) ?></script>
</body></html>
