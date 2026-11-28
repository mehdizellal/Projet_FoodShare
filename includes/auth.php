<?php
declare(strict_types=1);

function fsDb(): PDO {
 $db=fs_database(); if(!$db)throw new RuntimeException(fs_database_help()); return $db;
}
function fsRows(string $sql,array $args=[]): array {
 $s=fsDb()->prepare($sql);$s->execute($args);return $s->fetchAll();
}
function fsOne(string $sql,array $args=[]): ?array { return fsRows($sql,$args)[0]??null; }
function fsExec(string $sql,array $args=[]): int {
 $s=fsDb()->prepare($sql);$s->execute($args);return $s->rowCount();
}
function fsTransaction(callable $work): mixed {
 $db=fsDb();$db->beginTransaction();
 try {$result=$work($db);$db->commit();return $result;}
 catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fsHashPassword(string $password): string {
 if(strlen($password)<10||strlen($password)>72||!preg_match('/[a-z]/',$password)||!preg_match('/[A-Z]/',$password)||!preg_match('/[0-9]/',$password)||!preg_match('/[^a-zA-Z0-9]/',$password))
  throw new InvalidArgumentException('Mot de passe : 10 à 72 octets, majuscule, minuscule, chiffre et symbole.');
 return password_hash($password,PASSWORD_DEFAULT);
}
function fsVerifyPassword(string $password,string $hash): bool {
 return $password!=='' && strlen($password)<=1024 && password_verify($password,$hash);
}
function fsTextInput(array $data,string $key,int $max,bool $required=true): string {
 $value=$data[$key]??'';if(!is_string($value))throw new InvalidArgumentException('Champ invalide : '.$key);
 $value=trim($value);
 if(($required&&$value==='')||mb_strlen($value)>$max)throw new InvalidArgumentException('Champ manquant ou trop long : '.$key);
 return $value;
}
function fsRegisterUser(array $data): array {
 $nom=fsTextInput($data,'nom',100);$prenom=fsTextInput($data,'prenom',100);$email=strtolower(fsTextInput($data,'email',190));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Adresse e-mail invalide.');
 $city=fsTextInput($data,'ville',100);$phone=fsTextInput($data,'telephone',30,false);
 if($phone!==''&&!preg_match('/^[+0-9(). -]{6,30}$/',$phone))throw new InvalidArgumentException('Téléphone invalide.');
 $role=$data['role']??'';$type=null;
 if($role==='donneur_particulier'){$role='offreur';$type='particulier';}
 elseif($role==='donneur_professionnel'){$role='offreur';$type='commerce';}
 elseif($role==='offreur'){$type=$data['type_offreur']??'';if(!in_array($type,['particulier','commerce','association'],true))throw new InvalidArgumentException('Type de donneur invalide.');}
 elseif($role!=='beneficiaire')throw new InvalidArgumentException('Rôle non autorisé.');
 $password=$data['password']??null;
 if(!is_string($password)||$password!==($data['password_confirmation']??null))throw new InvalidArgumentException('Les deux mots de passe doivent correspondre.');
 if(($data['accept_conditions']??'')!=='1')throw new InvalidArgumentException('Acceptez les conditions de partage.');
 $hash=fsHashPassword($password);
 try {
  return fsTransaction(function()use($nom,$prenom,$email,$role,$type,$city,$phone,$hash): array {
   fsExec("INSERT INTO users(nom,prenom,email,mot_de_passe,role,ville,telephone,statut) VALUES(?,?,?,?,?,?,?,'actif')",[$nom,$prenom,$email,$hash,$role==='offreur'?($type==='particulier'?'donneur_particulier':'donneur_pro'):$role,$city,$phone]);
   $id=(int)fsDb()->lastInsertId();
   return fsOne('SELECT id,nom,prenom,email,role,type_offreur,statut FROM fs_users WHERE id=?',[$id]);
  });
 }catch(PDOException $e){if(($e->errorInfo[1]??0)===1062)throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');throw $e;}
}
function fsLoginUser(string $email,string $password): array {
 $email=strtolower(trim($email));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)throw new InvalidArgumentException('Identifiants incorrects.');
 $key=hash('sha256',$email);
 fsExec('INSERT IGNORE INTO auth_attempts(attempt_key,failures,window_start) VALUES(?,0,NOW())',[$key]);
 // Le verrou empêche de contourner la limite avec plusieurs sessions simultanées.
 $user=fsTransaction(function()use($key,$email,$password): ?array {
  $a=fsOne('SELECT * FROM fs_auth_attempts WHERE cle=? FOR UPDATE',[$key]);
  $count=strtotime($a['fenetre'])<time()-300?0:(int)$a['tentatives'];
  if($count>=10)throw new DomainException('Trop de tentatives. Patientez cinq minutes.');
  $u=fsOne('SELECT * FROM fs_users WHERE email=?',[$email]);
  $hash=$u['password_hash']??'$2y$10$qV3ZvOEHt6EavpC/MGPxB.WS6wnezRoPtvyml9AoMw0ZIkCMaFObq';
  $valid=fsVerifyPassword($password,$hash);
  if(!$u||!$valid||$u['statut']!=='actif'){
   fsExec('UPDATE auth_attempts SET failures=?,window_start=IF(?=0,NOW(),window_start) WHERE attempt_key=?',[$count+1,$count,$key]);return null;
  }
  fsExec('UPDATE auth_attempts SET failures=0,window_start=NOW() WHERE attempt_key=?',[$key]);return $u;
 });
 if(!$user)throw new DomainException('Adresse e-mail ou mot de passe incorrect, ou compte indisponible.');
 if(password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)){
  try{fsExec('UPDATE users SET mot_de_passe=? WHERE id=?',[fsHashPassword($password),$user['id']]);}catch(InvalidArgumentException $e){}
 }
 fs_login_user($user);return $user;
}
function fsRoleHome(array $user): string {
 if($user['role']==='administrateur')return 'admin.php';
 if($user['role']==='offreur')return fsOne('SELECT user_id FROM fs_donor_profiles WHERE user_id=?',[$user['id']])?'donneur.php':'profil-donneur.php';
 return 'beneficiaire.php';
}
function fsRedirectByRole(array $user): never {fs_redirect(fsRoleHome($user));}
function fsRequireRole(string|array $roles): array {
 header('Cache-Control: no-store, private');
 $user=fs_current_user();
 if(!$user){
  if(str_contains($_SERVER['HTTP_ACCEPT']??'','application/json'))fs_json(['error'=>'Connexion requise.'],401);
  fs_redirect('connexion.php');
 }
 if(!in_array($user['role'],(array)$roles,true)){
  if(str_contains($_SERVER['HTTP_ACCEPT']??'','application/json'))fs_json(['error'=>'Accès réservé au rôle autorisé.'],403);
  http_response_code(403);echo 'Accès réservé au rôle autorisé.';exit;
 }
 return $user;
}
function fsAssertActor(int $id,string|array $roles): array {
 $u=fsOne('SELECT * FROM fs_users WHERE id=?',[$id]);
 if(!$u||$u['statut']!=='actif'||!in_array($u['role'],(array)$roles,true))throw new DomainException('Compte non autorisé.');
 return $u;
}
function fsPublicError(Throwable $e): string {
 return $e instanceof PDOException ? 'La base de données est indisponible ou nécessite php database/install.php. Aucune opération n’est confirmée.' : (($e instanceof DomainException||$e instanceof InvalidArgumentException)?$e->getMessage():'L’opération n’a pas abouti. Réessayez.');
}
function fsNotify(int $userId,string $message): void {fsExec('INSERT INTO notifications(user_id,contenu) VALUES(?,?)',[$userId,$message]);}
