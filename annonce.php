<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');$profile=fsDonorProfile($user);$errors=[];
$id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
if($id===false){http_response_code(404);exit('Annonce introuvable.');}
$old=$id?fsOne('SELECT * FROM fs_offres WHERE id=? AND offreur_id=?',[$id,$user['id']]):null;
if($id&&!$old){http_response_code(404);exit('Annonce introuvable.');}
$values=$old??['titre'=>'','description'=>'','categorie_id'=>'','quantite_totale'=>10,'unite'=>'portions','max_reservations'=>'','prix'=>'0','date_preparation'=>date('Y-m-d'),'date_limite'=>'','disponible_debut'=>date('Y-m-d\TH:i'),'disponible_fin'=>'','retrait_debut'=>'','retrait_fin'=>'','adresse'=>$profile['adresse'],'regime'=>'','conservation'=>'','instructions'=>'','conformite'=>0,'statut'=>'active','validation_manuelle'=>0];
$chosen=$id?array_column(fsRows('SELECT allergen_id FROM fs_listing_allergens WHERE offre_id=?',[$id]),'allergen_id'):[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $values=array_merge($values,array_intersect_key($_POST,$values));$chosen=is_array($_POST['allergens']??null)?$_POST['allergens']:[];
 try{
  if(!fs_verify_csrf())throw new DomainException('Session expirée.');
  $photos=fsUploadedPhotos($_FILES['photos']??[]);
  $saved=$id?fsUpdateListing($id,(int)$user['id'],$_POST,$photos):fsCreateListing((int)$user['id'],$_POST,$photos);
  fs_flash('success','Annonce enregistrée. Une publication disponible est visible dans le catalogue commun.');fs_redirect('annonces.php');
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
$categories=[];foreach(fsRows('SELECT id,nom FROM categories ORDER BY nom') as $c)$categories[$c['id']]=$c['nom'];
fsPageStart($id?'Modifier une annonce':'Ajouter une annonce','ajouter');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<p><?= fs_text('Les dons sont gratuits. Les champs de stock et de retrait sont verrouillés dès qu’une réservation active ou un retrait existe.') ?></p>
<section class="space-card"><form class="space-form" method="post" enctype="multipart/form-data">
<?php fsCsrfField();echo '<fieldset><legend>'.fs_text($id?'Modifier une annonce':'Ajouter une annonce').'</legend>';fsField('Titre','titre',$values['titre'],'text',true,'maxlength="190"');fsField('Description','description',$values['description'],'textarea',true,'maxlength="5000"');
fsSelect('Catégorie','categorie_id',$values['categorie_id'],$categories);
echo '<div class="form-row">';fsField('Quantité totale','quantite_totale',$values['quantite_totale'],'number',true,'min="1" max="999999"');fsSelect('Unité','unite',$values['unite'],['portions'=>'Portions','kg'=>'Kg','pieces'=>'Pièces']);echo '</div>';
fsField('Nombre maximal de réservations (facultatif)','max_reservations',$values['max_reservations'],'number',false,'min="1"');
if(getenv('FOODSHARE_ALLOW_PAID')==='1')fsField('Prix unitaire en espèces au retrait','prix',$values['prix'],'number',true,'min="0" max="99999" step="0.01"');
else echo '<input type="hidden" name="prix" value="0">';
fsField('Photos (5 maximum, JPEG / PNG / WebP, 5 Mo chacune)','photos[]','','file',false,'multiple accept="image/jpeg,image/png,image/webp"');
if($id)foreach(fsRows('SELECT chemin FROM fs_listing_photos WHERE offre_id=? ORDER BY position',[$id]) as $p)echo '<img class="profile-photo" alt="Photo de l’annonce" src="'.fs_e(fs_url($p['chemin'])).'">';
echo '<small>'.fs_text('De nouvelles photos remplacent la sélection de cette annonce.').'</small>';
echo '</fieldset><fieldset><legend>'.fs_text('Date de préparation').'</legend>';
fsField('Date de préparation','date_preparation',$values['date_preparation'],'date');
foreach(['date_limite'=>'Date limite de consommation','disponible_debut'=>'Début de disponibilité','disponible_fin'=>'Fin de disponibilité','retrait_debut'=>'Début du créneau de retrait','retrait_fin'=>'Fin du créneau de retrait'] as $k=>$label)fsField($label,$k,str_replace(' ','T',substr($values[$k]??'',0,16)),'datetime-local');
fsField('Adresse de retrait','adresse',$values['adresse'],'text',true,'maxlength="255"');
fsField('Régime alimentaire (facultatif)','regime',$values['regime'],'text',false,'maxlength="100"');
?>
</fieldset>
<fieldset><legend><?= fs_text('Allergènes présents') ?></legend><div class="check-grid">
<?php foreach(fsRows('SELECT * FROM allergens ORDER BY nom') as $a): ?><label><input type="checkbox" name="allergens[]" value="<?= (int)$a['id'] ?>" <?= in_array($a['id'],$chosen)?'checked':'' ?>> <?= fs_e($a['nom']) ?></label><?php endforeach; ?>
</div></fieldset>
<fieldset><legend><?= fs_text('Conditions de conservation') ?></legend>
<?php fsField('Conditions de conservation','conservation',$values['conservation'],'textarea',true,'maxlength="3000"');fsField('Instructions de retrait','instructions',$values['instructions'],'textarea',true,'maxlength="3000"'); ?>
</fieldset>
<fieldset><legend><?= fs_text('État de publication') ?></legend>
<label class="form-checkbox"><input type="checkbox" name="conformite" value="1" required <?= !empty($values['conformite'])?'checked':'' ?>><span><?= fs_text('Je certifie la conformité alimentaire des produits et le respect de leur conservation.') ?></span></label>
<label class="form-checkbox"><input type="checkbox" name="validation_manuelle" value="1" <?= !empty($values['validation_manuelle'])?'checked':'' ?>><span><?= fs_text('Je souhaite confirmer manuellement chaque demande.') ?></span></label>
<?php fsSelect('État de publication','statut',$values['statut'],['active'=>'Publier','brouillon'=>'Enregistrer un brouillon']); ?>
</fieldset>
<button class="button button-primary"><?= fs_text('Enregistrer l’annonce') ?></button>
</form></section><?php fsPageEnd(); ?>
