<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/bootstrap.php';
$checks=0;
function ensure(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$dictionary=fs_dictionary();
foreach(['fr','en','ar'] as $lang){
 $_SESSION['language']=$lang;
 foreach($dictionary as $key=>$translations)ensure(isset($translations[$lang])&&is_string($translations[$lang])&&$translations[$lang]!=='','Translation: '.$key.' '.$lang);
 ensure(fs_locale()===$lang,'Locale '.$lang);
 ensure(fs_t('Accueil')===['fr'=>'Accueil','en'=>'Home','ar'=>'الرئيسية'][$lang],'Navigation '.$lang);
 foreach(fs_faq() as $entry){
  ensure(isset($dictionary[$entry['question']][$lang]),'FAQ question '.$lang);
  ensure(isset($dictionary[$entry['answer']][$lang]),'FAQ answer '.$lang);
  ensure(is_file(FOODSHARE_ROOT.'/'.explode('#',$entry['url'])[0]),'FAQ route');
 }
 ensure(fs_t('Un contenu utilisateur inédit')==='Un contenu utilisateur inédit','User content remains unchanged');
}
ensure(count(fs_faq())===18,'18 FAQ entries');
$_SESSION['language']=['invalid'];
ensure(fs_locale()==='fr','Invalid locale safely defaults to FR');
$_SESSION['language']='fr';$_POST['csrf_token']=['bad'];
ensure(!fs_verify_csrf(),'Array CSRF rejected');
$_POST['csrf_token']=fs_csrf_token();ensure(fs_verify_csrf(),'Valid CSRF accepted');
$_SERVER['SCRIPT_NAME']='/Projet_FoodShare/actions/langue.php';
ensure(fs_url('index.php')==='/Projet_FoodShare/index.php','Nested action base URL');
ensure(!str_contains(file_get_contents(FOODSHARE_ROOT.'/index.php'),"require __DIR__ . '/offres.php'"),'Home never includes catalogue');
$_SERVER['SCRIPT_NAME']='/actions/langue.php';
ensure(fs_url('a-propos.php')==='/a-propos.php','Root action redirect uses URL separators on Windows');
echo "$checks contrôles de traduction, FAQ, navigation et CSRF réussis.\n";

/** Optional real HTTP/profile checks against the isolated fixture only. */
if(getenv('FOODSHARE_TEST_DATABASE')==='isolated-33077'){
 $db=new PDO('mysql:host=127.0.0.1;port=33077;dbname=foodshare;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $cookies=[];$created=[];
 $request=static function(string $cookie,string $path,?array $data=null):array{
  $curl=curl_init('http://127.0.0.1:8089/'.$path);
  curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Accept: application/json']]);
  if($data!==null)curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
  $body=curl_exec($curl);if($body===false)throw new RuntimeException(curl_error($curl));
  $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);return [$status,$body];
 };
 $token=static function(string $body):string{preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$body,$match);return $match[1]??'';};
 try{
  foreach([['beneficiaire','commerce'],['offreur','particulier'],['offreur','commerce'],['offreur','association']] as [$role,$type]){
   $cookie=tempnam(sys_get_temp_dir(),'fs-profile-');$cookies[]=$cookie;
   [$status,$body]=$request($cookie,'inscription.php');ensure($status===200,'Registration GET');
   $email='profile-'.bin2hex(random_bytes(8)).'@example.test';
   $form=['csrf_token'=>$token($body),'prenom'=>'Test','nom'=>'<Profile>','email'=>$email,'password'=>'Profile!2026','password_confirmation'=>'Profile!2026','role'=>$role,'type_offreur'=>$type,'ville'=>'São Tomé','telephone'=>'+239 123 4567','accept_conditions'=>'1'];
   [$status]=$request($cookie,'inscription.php',$form);ensure($status===303,'Profile registration '.$role.' '.$type);
   $find=$db->prepare('SELECT u.*, p.ville,p.telephone FROM users u JOIN user_profiles p ON p.user_id=u.id WHERE u.email=?');$find->execute([$email]);$user=$find->fetch();
   ensure(is_array($user),'Profile is saved atomically');$created[]=(int)$user['id'];
   ensure($user['ville']==='São Tomé'&&$user['telephone']==='+239 123 4567','Profile fields round trip');
   ensure($user['role']===$role&&($role!=='offreur'||$user['type_offreur']===$type),'Public role is preserved');
   ensure(password_verify('Profile!2026',$user['password_hash']),'Password hash verifies');
   [$status,$body]=$request($cookie,'offres.php');ensure($status===200&&str_contains($body,'Test'),'Authenticated session');
   [$status,$body]=$request($cookie,'commandes.php');ensure($status===200,'Role account page');
   if($role==='offreur'){
    [$status,$body]=$request($cookie,'actions/reserver.php',['csrf_token'=>$token($body),'offre_id'=>1,'quantite'=>1]);ensure($status===403,'Donor cannot reserve with valid CSRF');
   }
  }
  $cookie=tempnam(sys_get_temp_dir(),'fs-profile-');$cookies[]=$cookie;
  [$status,$body]=$request($cookie,'inscription.php');$form['csrf_token']=$token($body);$form['email']='attack-'.bin2hex(random_bytes(8)).'@example.test';$form['role']='administrateur';
  $before=(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
  [$status]=$request($cookie,'inscription.php',$form);
  ensure($status===200&&(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===$before,'Administrator registration rejected without writes');
  $form['role']='beneficiaire';$form['csrf_token']='invalid';[$status]=$request($cookie,'inscription.php',$form);
  ensure($status===200&&(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===$before,'Invalid registration CSRF rejected without writes');
  foreach(['en'=>'Home','ar'=>'الرئيسية','fr'=>'Accueil'] as $language=>$label){
   [$status,$body]=$request($cookie,'index.php');$csrf=$token($body);
   [$status]=$request($cookie,'actions/langue.php',['csrf_token'=>$csrf,'language'=>$language,'return'=>'https://invalid.example/']);
   ensure($status===303,'Locale POST redirects safely');
   [$status,$body]=$request($cookie,'index.php');ensure(str_contains($body,'lang="'.$language.'"')&&str_contains($body,$label),'Server-rendered locale '.$language);
  }
  $db->exec(file_get_contents(FOODSHARE_ROOT.'/database/migrations/20261106_categories.sql'));
  $db->exec(file_get_contents(FOODSHARE_ROOT.'/database/migrations/20261106_categories.sql'));
  ensure((int)$db->query("SELECT COUNT(*) FROM categories WHERE slug IN ('conserves','produits-secs')")->fetchColumn()===2,'Category migration is additive and idempotent');
  echo "Isolated profile/role/language checks passed; total: $checks.\n";
 }finally{
  foreach($created as $id)$db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
  foreach($cookies as $file)if(is_file($file))unlink($file);
 }
}
