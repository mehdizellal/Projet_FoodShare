<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
$config=require __DIR__.'/config/contact.php';
$emailReady=$config['enabled'] && filter_var($config['to'], FILTER_VALIDATE_EMAIL) && filter_var($config['from'], FILTER_VALIDATE_EMAIL) && function_exists('mail');
$ready=fs_is_database_available();
$current=fs_current_user();
$values=['nom'=>$current?($current['prenom'].' '.$current['nom']):'','email'=>$current['email']??'','sujet'=>'','message'=>''];
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 foreach($values as $key=>$default)$values[$key]=is_string($_POST[$key]??null)?trim($_POST[$key]):'';
 if(!fs_verify_csrf())$errors[]='Votre session a expiré. Réessayez.';
 if(!$ready)$errors[]=fs_database_help();
 if(strlen($values['nom'])<2||strlen($values['nom'])>100)$errors[]='Saisissez un nom entre 2 et 100 caractères.';
 if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL)||strlen($values['email'])>190||preg_match('/[\r\n]/',$values['email']))$errors[]='Saisissez une adresse e-mail valide.';
 if(strlen($values['sujet'])<3||strlen($values['sujet'])>150||preg_match('/[\r\n]/',$values['sujet']))$errors[]='Saisissez un sujet entre 3 et 150 caractères.';
 if(strlen($values['message'])<10||strlen($values['message'])>5000)$errors[]='Saisissez un message entre 10 et 5000 caractères.';
 if(($_POST['website']??'')!=='')$errors[]='Le formulaire n’a pas pu être envoyé.';
 if(time()-(int)($_SESSION['contact_last_attempt']??0)<60)$errors[]='Patientez une minute avant un nouvel envoi.';
 if(!$errors){
  $_SESSION['contact_last_attempt']=time();
  $subject='=?UTF-8?B?'.base64_encode('[FoodShare] '.$values['sujet']).'?=';
  $body=$values['nom']."\n".$values['email']."\n\n".$values['message'];
  $headers=['From'=>$config['from'],'Reply-To'=>$values['email'],'Content-Type'=>'text/plain; charset=UTF-8','MIME-Version'=>'1.0'];
  try{
   fsExec('INSERT INTO contact_messages(user_id,nom,email,sujet,message) VALUES(?,?,?,?,?)',[$current['id']??null,$values['nom'],$values['email'],$values['sujet'],$values['message']]);
   $messageId=(int)fsDb()->lastInsertId();
  }catch(Throwable $e){$errors[]=fsPublicError($e);}
  $accepted=false;
  if(!$errors&&$emailReady)$accepted=@mail($config['to'],$subject,$body,$headers);
  if(!$errors){
   fsExec('UPDATE contact_messages SET mail_status=? WHERE id=?',[$accepted?'sent':($emailReady?'failed':'not_configured'),$messageId]);
   fs_flash('success',$accepted?'Message enregistré. Le serveur de messagerie a accepté l’envoi, sans garantie de livraison.':'Message enregistré dans FoodShare. Aucun envoi par e-mail n’est confirmé.');
   fs_redirect('contact.php');
  }
  if($accepted){fs_flash('success','Le serveur de messagerie a accepté votre message. Sa livraison ne peut pas être garantie.');fs_redirect('contact.php');}
  $errors[]='Le serveur de messagerie a refusé le message. Aucun envoi n’est confirmé.';
 }
}
$pageTitle='Nous contacter';$activePage='';require __DIR__.'/includes/header.php';
?>
<main id="main-content" class="page-content"><div class="contact-layout"><div><span class="eyebrow"><?= fs_text('Besoin d’un coup de main ?') ?></span><h1 class="page-title"><?= fs_text('Nous contacter') ?></h1><p class="page-lead"><?= fs_text('Une question sur FoodShare ? Commencez par la FAQ ou envoyez un message à l’équipe depuis ce formulaire.') ?></p><a class="button button-outline" href="<?= fs_e(fs_url('comment-ca-marche.php#faq')) ?>"><?= fs_text('Les questions fréquentes') ?> →</a><p class="contact-note"><?= fs_text('Ne communiquez jamais votre mot de passe ou des données sensibles dans un message.') ?></p></div>
<section class="feature-card"><?php if(!$ready): ?><div class="notice notice-info" role="status"><?= fs_e(fs_database_help()) ?></div><?php endif; ?>
<?php if($errors): ?><div class="notice notice-error" role="alert"><ul><?php foreach($errors as $error): ?><li><?= fs_text($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="contact-form" method="post" action="<?= fs_e(fs_url('contact.php')) ?>"><input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>">
<div class="honeypot" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
<?php foreach(['nom'=>'Nom','email'=>'Adresse e-mail','sujet'=>'Sujet'] as $key=>$label): ?><div class="form-field"><label for="<?= $key ?>"><?= fs_text($label) ?></label><input id="<?= $key ?>" name="<?= $key ?>" type="<?= $key==='email'?'email':'text' ?>" value="<?= fs_e($values[$key]) ?>" maxlength="<?= $key==='email'?190:($key==='nom'?100:150) ?>" required></div><?php endforeach; ?>
<div class="form-field"><label for="message"><?= fs_text('Message') ?></label><textarea id="message" name="message" minlength="10" maxlength="5000" rows="6" required><?= fs_e($values['message']) ?></textarea></div>
<button class="button button-primary" type="submit" <?= !$ready?'disabled':'' ?>><?= fs_text('Envoyer') ?></button>
</form></section></div></main><?php require __DIR__.'/includes/footer.php'; ?>
