<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/bootstrap.php';
if(($argv[1]??'')!== '--promote-existing'||!filter_var($argv[2]??'',FILTER_VALIDATE_EMAIL)){
 exit("Usage : php database/admin.php --promote-existing email-du-compte-existant\nCommande réservée au propriétaire du serveur, jamais disponible par HTTP.\n");
}
try{
 $u=fsOne('SELECT id,role FROM fs_users WHERE email=?',[$argv[2]]);
 if(!$u)throw new DomainException('Créez d’abord le compte via le formulaire public.');
 if(fsOne('SELECT user_id FROM fs_donor_profiles WHERE user_id=?',[$u['id']])||fsOne('SELECT id FROM fs_commandes WHERE beneficiaire_id=? LIMIT 1',[$u['id']]))throw new DomainException('Utilisez un compte réservé à l’administration, sans activité donneur ni réservation.');
 fsExec("UPDATE users SET role='admin' WHERE id=?",[$u['id']]);
 echo "Compte existant promu administrateur. Reconnectez-vous.\n";
}catch(Throwable $e){fwrite(STDERR,fsPublicError($e)."\n");exit(1);}
