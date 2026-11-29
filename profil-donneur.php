<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');$errors=[];
$p=fsOne('SELECT * FROM fs_donor_profiles WHERE user_id=?',[$user['id']]);
$personal=fsOne('SELECT * FROM fs_user_profiles WHERE user_id=?',[$user['id']])??[];
$values=$p??['nom_public'=>$user['prenom'].' '.$user['nom'],'etablissement'=>$user['type_offreur']==='particulier'?'particulier':'commerce','description'=>'','ville'=>$personal['ville']??'','adresse'=>'','telephone'=>$personal['telephone']??'','latitude'=>'','longitude'=>'','identifiant_pro'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $values=array_merge($values,array_intersect_key($_POST,$values));
 try{
  if(!fs_verify_csrf())throw new DomainException('Session expirée.');
  fsCreateDonorProfile((int)$user['id'],$_POST,$_FILES);fs_flash('success','Profil enregistré. Les professionnels attendent la validation de l’équipe avant publication.');fs_redirect('donneur.php');
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
fsPageStart($p?'Mon profil donneur':'Configurer mon profil donneur','profil');require __DIR__.'/includes/member-presentation.php';fsLeafletAssets();fsErrors($errors);
?>
<p><?= fs_text('Votre adresse exacte reste privée pour les particuliers. Les bénéficiaires la reçoivent après confirmation de leur réservation.') ?></p>
<?php if($p): ?><p><span class="badge status-<?= fs_e($p['verification']) ?>"><?= fs_e($p['verification']) ?></span> <?= fs_e($p['motif']??'') ?></p><?php endif; ?>
<section class="space-card"><form class="space-form" method="post" enctype="multipart/form-data">
<?php fsCsrfField();echo '<fieldset><legend>'.fs_text('Mon profil').'</legend>';fsField('Nom public du commerce ou du projet','nom_public',$values['nom_public'],'text',true,'maxlength="150"');
fsSelect('Type d’activité','etablissement',$values['etablissement'],$user['type_offreur']==='particulier'?['particulier'=>'Particulier']:['commerce'=>'Commerce alimentaire','restaurant'=>'Restaurant','boulangerie'=>'Boulangerie','association'=>'Association','autre'=>'Autre']);
fsField('Présentation de votre activité','description',$values['description'],'textarea',true,'maxlength="5000"');
fsField('Photo du commerce ou du projet','photo','','file',false,'accept="image/jpeg,image/png,image/webp"');
if(!empty($p['photo']))echo '<img class="profile-photo" src="'.fs_e(fs_url($p['photo'])).'" alt="Photo du profil">';
echo '<div class="form-row">';fsField('Ville','ville',$values['ville'],'text',true,'maxlength="100"');fsField('Téléphone de contact','telephone',$values['telephone'],'tel',true,'maxlength="30"');echo '</div>';
fsField('Adresse de retrait','adresse',$values['adresse'],'text',true,'maxlength="255"');
?>
</fieldset>
<fieldset><legend><?= fs_text('Position du lieu de retrait') ?></legend>
<p><?= fs_text('Cliquez sur la carte ou saisissez les coordonnées. La position du navigateur est utilisée uniquement avec votre accord.') ?></p>
<button class="button button-outline" type="button" data-locate-picker><?= fs_text('Utiliser ma position') ?></button><p role="status" data-map-status></p>
<div class="map-panel" data-location-picker></div>
<div class="form-row"><?php fsField('Latitude','latitude',$values['latitude'],'number',false,'step="any" min="-90" max="90"');fsField('Longitude','longitude',$values['longitude'],'number',false,'step="any" min="-180" max="180"'); ?></div>
</fieldset>
<?php if($user['type_offreur']!=='particulier'): ?>
<fieldset><legend><?= fs_text('Vérification professionnelle') ?></legend>
<p><?= fs_text('Un administrateur contrôlera votre justificatif. Modifier ce profil soumet une nouvelle vérification.') ?></p>
<?php fsField('Identifiant professionnel','identifiant_pro',$values['identifiant_pro'],'text',true,'maxlength="100"');fsField('Justificatif professionnel (PDF ou image, 5 Mo maximum)','justificatif','','file',empty($p['justificatif']),'accept="application/pdf,image/jpeg,image/png,image/webp"'); ?>
</fieldset><?php endif; ?>
<button class="button button-primary"><?= fs_text('Enregistrer mon profil') ?></button>
</form></section><div class="member-links"><a href="<?= fs_e(fs_url('profil.php')) ?>"><?= fs_text('Informations personnelles et mot de passe') ?></a><a href="<?= fs_e(fs_url('donneur.php')) ?>"><?= fs_text('Tableau de bord') ?></a></div>
<?php fsPageEnd(); ?>
