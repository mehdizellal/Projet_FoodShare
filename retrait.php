<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');fsDonorProfile($user);$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!fs_verify_csrf())throw new DomainException('Session expirée.');
  $id=fsValidatePickup((int)$user['id'],fsTextInput($_POST,'code',32),($_POST['remise']??'')==='1',($_POST['especes']??'')==='1');
  fs_flash('success','Retrait FS-'.$id.' confirmé. Les statistiques ont été actualisées.');fs_redirect('reservations-donneur.php');
 }catch(Throwable $e){$errors[]=fsPublicError($e);}
}
fsPageStart('Valider un retrait','recues');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<p><?= fs_text('Demandez le code au bénéficiaire au moment de la remise. Un code est utilisable une seule fois pendant le créneau prévu.') ?></p>
<section class="space-card member-pickup-panel"><form class="space-form" method="post"><?php fsCsrfField();fsField('Code de retrait (6 caractères)','code','','text',true,'maxlength="6" pattern="[A-Fa-f0-9]{6}" autocomplete="off"'); ?>
<label class="form-checkbox"><input type="checkbox" name="remise" value="1" required><span><?= fs_text('Je confirme avoir réellement remis les aliments au bénéficiaire.') ?></span></label>
<?php if(getenv('FOODSHARE_ALLOW_PAID')==='1'): ?><label><input type="checkbox" name="especes" value="1"> <?= fs_text('Pour une offre payante autorisée : les espèces ont réellement été reçues.') ?></label><?php endif; ?>
<button class="button button-primary"><?= fs_text('Confirmer le retrait') ?></button></form></section><?php fsPageEnd(); ?>
