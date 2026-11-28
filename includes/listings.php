<?php
declare(strict_types=1);

function fsValidateImageUpload(array $file): array {
 if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Téléchargement incomplet (5 Mo maximum par photo).');
 $tmp=$file['tmp_name']??'';
 if(!is_string($tmp)||!is_uploaded_file($tmp)||filesize($tmp)>5*1024*1024)throw new InvalidArgumentException('Fichier image invalide ou trop volumineux.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$size=@getimagesize($tmp);
 $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if(!$size||!isset($extensions[$mime])||$size[0]>8000||$size[1]>8000||$size[0]*$size[1]>24000000)throw new InvalidArgumentException('Photo JPEG, PNG ou WebP de 24 mégapixels maximum requise.');
 return ['tmp'=>$tmp,'extension'=>$extensions[$mime]];
}
function fsStoreUpload(array $file,bool $private=false): string {
 if($private){
  if(($file['error']??4)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??'')||filesize($file['tmp_name'])>5*1024*1024)throw new InvalidArgumentException('Justificatif invalide (5 Mo maximum).');
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
  if($mime==='application/pdf')$valid=['tmp'=>$file['tmp_name'],'extension'=>'pdf'];
  else $valid=fsValidateImageUpload($file);
 }else $valid=fsValidateImageUpload($file);
 $folder=$private?'storage/verification':'uploads/photos';
 if(!is_dir(FOODSHARE_ROOT.'/'.$folder)&&!mkdir(FOODSHARE_ROOT.'/'.$folder,0750,true))throw new RuntimeException('Dossier de stockage indisponible.');
 $relative=$folder.'/'.bin2hex(random_bytes(20)).'.'.$valid['extension'];
 if(!move_uploaded_file($valid['tmp'],FOODSHARE_ROOT.'/'.$relative))throw new RuntimeException('Enregistrement du fichier impossible.');
 return $relative;
}
function fsUploadedPhotos(array $files): array {
 if(!isset($files['name']))return [];
 $names=(array)$files['name'];if(count($names)>5)throw new InvalidArgumentException('Cinq photos maximum.');
 $result=[];
 foreach($names as $i=>$name){
  $file=[];foreach(['name','tmp_name','error','size','type'] as $k)$file[$k]=is_array($files[$k]??null)?($files[$k][$i]??null):($files[$k]??null);
  if(($file['error']??4)===UPLOAD_ERR_NO_FILE)continue;
  fsValidateImageUpload($file);$result[]=$file;
 }
 return $result;
}
function fsCoordinates(mixed $lat,mixed $lng,bool $required=false): array {
 if(($lat===''||$lat===null)&&($lng===''||$lng===null)&&!$required)return [null,null];
 $a=filter_var($lat,FILTER_VALIDATE_FLOAT);$b=filter_var($lng,FILTER_VALIDATE_FLOAT);
 if($a===false||$b===false||abs($a)>90||abs($b)>180)throw new InvalidArgumentException('Coordonnées GPS invalides.');
 return [(float)$a,(float)$b];
}
function fsSaveDonorLocation(int $userId,mixed $lat,mixed $lng): void {
 fsAssertActor($userId,'offreur');[$lat,$lng]=fsCoordinates($lat,$lng);
 fsExec('UPDATE business_profiles SET latitude=?,longitude=? WHERE user_id=?',[$lat,$lng,$userId]);
}
function fsCreateDonorProfile(int $userId,array $data,array $files=[]): void {
 $user=fsAssertActor($userId,'offreur');$old=fsOne('SELECT * FROM fs_donor_profiles WHERE user_id=?',[$userId]);
 $name=fsTextInput($data,'nom_public',150);$type=fsTextInput($data,'etablissement',40);
 $allowed=$user['type_offreur']==='particulier'?['particulier']:['restaurant','boulangerie','commerce','association','autre'];
 if(!in_array($type,$allowed,true))throw new InvalidArgumentException('Type d’établissement incompatible avec votre compte.');
 $desc=fsTextInput($data,'description',5000);$city=fsTextInput($data,'ville',100);
 $address=fsTextInput($data,'adresse',255);$phone=fsTextInput($data,'telephone',30);
 if(!preg_match('/^[+0-9(). -]{6,30}$/',$phone))throw new InvalidArgumentException('Téléphone invalide.');
 [$lat,$lng]=fsCoordinates($data['latitude']??null,$data['longitude']??null);
 $identifier=fsTextInput($data,'identifiant_pro',100,$user['type_offreur']!=='particulier');
 $photo=$old['photo']??null;$proof=$old['justificatif']??null;
 if(($files['photo']['error']??4)!==4)$photo=fsStoreUpload($files['photo']);
 if(($files['justificatif']['error']??4)!==4)$proof=fsStoreUpload($files['justificatif'],true);
 if($user['type_offreur']!=='particulier'&&!$proof)throw new InvalidArgumentException('Un justificatif professionnel est nécessaire.');
 $status=$user['type_offreur']==='particulier'?'sans_objet':'en_attente';
 fsTransaction(function()use($userId,$name,$type,$desc,$photo,$city,$address,$phone,$identifier,$proof,$status,$lat,$lng): void {
  fsExec('INSERT INTO business_profiles(user_id,nom_commerce,type_commerce,description,photo,ville,adresse,telephone,siret,justificatif_path,statut_validation) VALUES(?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nom_commerce=VALUES(nom_commerce),type_commerce=VALUES(type_commerce),description=VALUES(description),photo=VALUES(photo),ville=VALUES(ville),adresse=VALUES(adresse),telephone=VALUES(telephone),siret=VALUES(siret),justificatif_path=VALUES(justificatif_path),statut_validation=VALUES(statut_validation),date_validation=NULL,motif=NULL',[$userId,$name,$type,$desc,$photo,$city,$address,$phone,$identifier,$proof,'en_attente']);
  fsSaveDonorLocation($userId,$lat,$lng);
  fsExec('UPDATE users SET ville=?,telephone=? WHERE id=?',[$city,$phone,$userId]);
 });
}
function fsCanPublish(int $userId): array {
 $u=fsAssertActor($userId,'offreur');$p=fsOne('SELECT * FROM fs_donor_profiles WHERE user_id=?',[$userId]);
 if(!$p)throw new DomainException('Configurez votre profil donneur.');
 if($u['type_offreur']!=='particulier'&&$p['verification']!=='verifie')throw new DomainException('La validation professionnelle est requise avant publication.');
 return $p;
}
function fsDate(string $value): string {
 $value=str_replace('T',' ',trim($value));
 $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i',substr($value,0,16));$errors=DateTimeImmutable::getLastErrors();
 if(!$d||($errors&&($errors['warning_count']||$errors['error_count']))||$d->format('Y-m-d H:i')!==substr($value,0,16))throw new InvalidArgumentException('Date ou heure invalide.');
 return $d->format('Y-m-d H:i:s');
}
function fsValidateListingData(array $data): array {
 $v=[];
 foreach(['titre'=>190,'description'=>5000,'adresse'=>255,'conservation'=>3000,'instructions'=>3000] as $k=>$max)$v[$k]=fsTextInput($data,$k,$max);
 $v['regime']=fsTextInput($data,'regime',100,false);
 $v['categorie_id']=filter_var($data['categorie_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $v['quantite_totale']=filter_var($data['quantite_totale']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>999999]]);
 if(!$v['categorie_id']||!fsOne('SELECT id FROM categories WHERE id=?',[$v['categorie_id']])||!$v['quantite_totale'])throw new InvalidArgumentException('Catégorie ou quantité invalide.');
 $v['unite']=$data['unite']??'';
 if(!in_array($v['unite'],['portions','kg','pieces'],true))throw new InvalidArgumentException('Unité invalide.');
 $max=$data['max_reservations']??'';$v['max_reservations']=($max===''||$max===null)?null:filter_var($max,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
 if($v['max_reservations']===false)throw new InvalidArgumentException('Nombre maximal de réservations invalide.');
 foreach(['date_limite','disponible_debut','disponible_fin','retrait_debut','retrait_fin'] as $key)$v[$key]=fsDate(fsTextInput($data,$key,25));
 $prep=fsTextInput($data,'date_preparation',10);
 $date=DateTimeImmutable::createFromFormat('!Y-m-d',$prep);
 if(!$date||$date->format('Y-m-d')!==$prep||$prep>date('Y-m-d')||$prep>substr($v['date_limite'],0,10))throw new InvalidArgumentException('Date de préparation invalide.');
 $v['date_preparation']=$prep;
 if(strtotime($v['date_limite'])<=time()||strtotime($v['retrait_fin'])<=time()||$v['retrait_debut']>=$v['retrait_fin']||$v['disponible_debut']>=$v['disponible_fin']||$v['retrait_debut']<$v['disponible_debut']||$v['retrait_fin']>$v['disponible_fin']||$v['disponible_fin']>$v['date_limite'])
 throw new InvalidArgumentException('Les dates doivent respecter disponibilité, créneau de retrait et date limite.');
 if(($data['conformite']??'')!=='1')throw new InvalidArgumentException('Certifiez la conformité alimentaire.');
 $v['conformite']=1;$v['validation_manuelle']=($data['validation_manuelle']??'')==='1'?1:0;
 $price=$data['prix']??'0';
 if(!is_scalar($price)||!preg_match('/^\d{1,5}(\.\d{1,2})?$/',(string)$price))throw new InvalidArgumentException('Prix invalide.');
 $v['prix']=number_format((float)$price,2,'.','');
 if((float)$v['prix']>0&&getenv('FOODSHARE_ALLOW_PAID')!=='1')throw new InvalidArgumentException('FoodShare autorise uniquement les dons gratuits.');
 $v['type_offre']=(float)$v['prix']>0?'offre_payante_sur_place':'don_gratuit';
 $v['statut']=($data['statut']??'active')==='brouillon'?'brouillon':'active';
 $ids=$data['allergens']??[];
 if(!is_array($ids)||count($ids)>14)throw new InvalidArgumentException('Allergènes invalides.');
 $v['allergens']=array_values(array_unique(array_map('intval',$ids)));
 foreach($v['allergens'] as $id)if(!fsOne('SELECT id FROM allergens WHERE id=?',[$id]))throw new InvalidArgumentException('Allergène inconnu.');
 return $v;
}
function fsWriteListing(?int $listingId,int $userId,array $data,array $photos=[]): int {
 $profile=fsOne('SELECT * FROM fs_donor_profiles WHERE user_id=?',[$userId]);fsAssertActor($userId,'offreur');
 if(!$profile)throw new DomainException('Configurez votre profil donneur.');
 $v=fsValidateListingData($data);if($v['statut']==='active')fsCanPublish($userId);
 if(count($photos)>5)throw new InvalidArgumentException('Cinq photos maximum.');
 $paths=[];foreach($photos as $file)$paths[]=fsStoreUpload($file);
 return fsTransaction(function()use($listingId,$userId,$v,$profile,$paths): int {
  $old=$listingId?fsOne('SELECT * FROM fs_offres WHERE id=? AND offreur_id=? FOR UPDATE',[$listingId,$userId]):null;
  if($listingId&&!$old)throw new DomainException('Annonce introuvable ou non autorisée.');
  $count=$listingId?fsOne("SELECT COUNT(*) n,COALESCE(SUM(quantite),0) q FROM fs_commandes WHERE offre_id=? AND statut IN ('en_attente','confirmee','recuperee')",[$listingId]):['n'=>0,'q'=>0];
  if((int)$count['n']>0){
   foreach(['quantite_totale','unite','categorie_id','max_reservations','prix','date_limite','retrait_debut','retrait_fin','adresse','statut','validation_manuelle'] as $k)
    if((string)$v[$k]!== (string)$old[$k])throw new DomainException('Des réservations existent : les champs de stock, de retrait et de publication sont verrouillés.');
  }
  if((int)$count['n']>0){
   foreach(['date_preparation','regime','conservation'] as $key)if((string)$v[$key]!== (string)$old[$key])throw new DomainException('Les informations alimentaires sont verrouillées pour les réservations existantes.');
   $previous=array_map('intval',array_column(fsRows('SELECT allergen_id FROM fs_listing_allergens WHERE offre_id=?',[$listingId]),'allergen_id'));
   $next=$v['allergens'];sort($previous);sort($next);
   if($previous!==$next)throw new DomainException('Les allergènes sont verrouillés pour les réservations existantes.');
  }
  $columns=$v;unset($columns['allergens']);
  $columns['quantite_disponible']=$v['quantite_totale']-(int)$count['q'];
  if($columns['quantite_disponible']<0)throw new DomainException('Quantité insuffisante pour les réservations existantes.');
  $columns+=['offreur_id'=>$userId,'ville'=>$profile['ville'],'code_postal'=>'','latitude'=>$profile['latitude'],'longitude'=>$profile['longitude'],
   'date_disponibilite'=>substr($v['retrait_debut'],0,10),'heure_debut'=>substr($v['retrait_debut'],11),'heure_fin'=>substr($v['retrait_fin'],11),
   'image'=>$paths[0]??($old['image']??'assets/images/illustrations/community.svg')];
  if(!$old)$columns['published_at']=$v['statut']==='active'?date('Y-m-d H:i:s'):null;
  elseif(!$old['published_at']&&$v['statut']==='active')$columns['published_at']=date('Y-m-d H:i:s');
  $columns=fsNativeListingColumns($columns);
  if($old){
   $sets=implode(',',array_map(static fn($k)=>"$k=?",array_keys($columns)));
   fsExec("UPDATE listings SET $sets WHERE id=? AND donor_id=?",[...array_values($columns),$listingId,$userId]);$id=$listingId;
  }else{
   $keys=implode(',',array_keys($columns));$marks=implode(',',array_fill(0,count($columns),'?'));
   fsExec("INSERT INTO listings($keys) VALUES($marks)",array_values($columns));$id=(int)fsDb()->lastInsertId();
  }
  fsExec('DELETE FROM listing_allergens WHERE listing_id=?',[$id]);
  foreach($v['allergens'] as $allergen)fsExec('INSERT INTO listing_allergens(listing_id,allergen_id) VALUES(?,?)',[$id,$allergen]);
  if($paths){
   fsExec('DELETE FROM listing_photos WHERE listing_id=?',[$id]);
   foreach($paths as $i=>$path)fsExec('INSERT INTO listing_photos(listing_id,chemin,ordre) VALUES(?,?,?)',[$id,$path,$i]);
  }
  return $id;
 });
}
function fsCreateListing(int $userId,array $data,array $photos=[]): int {return fsWriteListing(null,$userId,$data,$photos);}
function fsUpdateListing(int $id,int $userId,array $data,array $photos=[]): int {return fsWriteListing($id,$userId,$data,$photos);}
function fsListingStatus(int $id,int $userId,string $action): void {
 fsAssertActor($userId,'offreur');
 fsTransaction(function()use($id,$userId,$action): void {
  $o=fsOne('SELECT * FROM fs_offres WHERE id=? AND offreur_id=? FOR UPDATE',[$id,$userId]);
  if(!$o)throw new DomainException('Annonce non autorisée.');
  if(fsOne("SELECT id FROM fs_commandes WHERE offre_id=? AND statut IN ('en_attente','confirmee') LIMIT 1",[$id]))throw new DomainException('Traitez les réservations actives avant d’annuler.');
  if($action==='annuler')fsExec("UPDATE listings SET statut='annulee' WHERE id=?",[$id]);
  elseif($action==='republier'){
   fsCanPublish($userId);
   if(strtotime($o['date_limite']??'')<=time()||strtotime($o['retrait_fin']??'')<=time()||(int)$o['quantite_disponible']<=0||!$o['conformite'])throw new DomainException('Modifiez les dates, le stock et la conformité avant de republier.');
   fsExec("UPDATE listings SET statut='publiee',published_at=COALESCE(published_at,NOW()) WHERE id=?",[$id]);
  }else throw new InvalidArgumentException('Action inconnue.');
 });
}
function fsCalculateDistance(float $lat1,float $lng1,float $lat2,float $lng2): float {
 fsCoordinates($lat1,$lng1,true);fsCoordinates($lat2,$lng2,true);
 $a=sin(deg2rad($lat2-$lat1)/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin(deg2rad($lng2-$lng1)/2)**2;
 return 6371*2*atan2(sqrt(min(1,$a)),sqrt(max(0,1-$a)));
}
function fsPublicListingWhere(): string {
 return "o.statut='active' AND o.quantite_disponible>0 AND o.conformite=1 AND o.disponible_debut<=NOW() AND o.disponible_fin>NOW() AND o.date_limite>NOW() AND o.retrait_fin>NOW() AND u.statut='actif' AND u.role='offreur' AND (u.type_offreur='particulier' OR p.verification='verifie')".
 (getenv('FOODSHARE_ALLOW_PAID')==='1'?'':" AND o.prix=0 AND o.type_offre='don_gratuit'");
}
function fsListingPayload(array $o): array {
 return ['id'=>(int)$o['id'],'title'=>$o['titre'],'description'=>$o['description'],'category'=>$o['category'],'category_slug'=>$o['category_slug'],
 'image'=>$o['image'],'price'=>(float)$o['prix'],'quantity'=>(int)$o['quantite_disponible'],'unit'=>$o['unite'],
 'city'=>$o['ville'],'postal_code'=>$o['code_postal'],'date'=>substr($o['retrait_debut'],0,10),
 'start_time'=>substr($o['retrait_debut'],11,5),'end_time'=>substr($o['retrait_fin'],11,5),
 'provider_type'=>$o['type_offreur'],'provider'=>$o['nom_public'],'verified'=>$o['verification']==='verifie',
 'latitude'=>$o['type_offreur']==='particulier'?null:($o['latitude']===null?null:(float)$o['latitude']),
 'longitude'=>$o['type_offreur']==='particulier'?null:($o['longitude']===null?null:(float)$o['longitude']),
 'rating'=>$o['rating']===null?null:(float)$o['rating'],'reviews'=>(int)$o['review_count'],'created_at'=>$o['published_at']??$o['created_at'],
 'allergens'=>$o['allergens']??'','conservation'=>$o['conservation'],'regime'=>$o['regime'],'is_demo'=>(bool)$o['is_demo']];
}
function fsGetAvailableListings(array $filters=[],int $page=1,int $limit=6): array {
 $limit=max(1,min(24,$limit));$page=max(1,$page);$where=fsPublicListingWhere();$args=[];
 foreach(preg_split('/\s+/u',trim(is_string($filters['q']??null)?$filters['q']:''),-1,PREG_SPLIT_NO_EMPTY)?:[] as $word){$where.=" AND CONCAT_WS(' ',o.titre,o.description,c.nom,o.ville,o.code_postal) LIKE ?";$args[]='%'.$word.'%';}
 foreach(['location'=>"CONCAT_WS(' ',o.ville,o.code_postal)",'location2'=>"CONCAT_WS(' ',o.ville,o.code_postal)",'category'=>'c.slug'] as $k=>$column){
  $value=$filters[$k]??'';if(is_string($value)&&$value!==''&&!in_array($value,['all','toutes'],true)){$where.=" AND $column LIKE ?";$args[]=$k==='category'?$value:'%'.$value.'%';}
 }
 if(array_key_exists('ids',$filters)){
  $ids=array_values(array_filter(array_map('intval',(array)$filters['ids']),static fn($n)=>$n>0));
  if(!$ids)$where.=' AND 1=0';else{$where.=' AND o.id IN ('.implode(',',array_fill(0,count($ids),'?')).')';$args=[...$args,...$ids];}
 }
 if(!empty($filters['donor'])){$where.=' AND o.offreur_id=?';$args[]=(int)$filters['donor'];}
 $provider=array_values(array_intersect((array)($filters['provider']??[]),['commerce','association','particulier']));
 if($provider){$where.=' AND u.type_offreur IN ('.implode(',',array_fill(0,count($provider),'?')).')';$args=[...$args,...$provider];}
 $availability=[];foreach((array)($filters['availability']??[]) as $v){
  if($v==='today')$availability[]='DATE(o.retrait_debut)=CURRENT_DATE';
  if($v==='tomorrow')$availability[]='DATE(o.retrait_debut)=CURRENT_DATE+INTERVAL 1 DAY';
  if($v==='week')$availability[]='DATE(o.retrait_debut) BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE,INTERVAL (6-WEEKDAY(CURRENT_DATE)) DAY)';
 }
 if($availability)$where.=' AND ('.implode(' OR ',$availability).')';
 if(!empty($filters['favorite_user'])){$where.=' AND EXISTS(SELECT 1 FROM fs_favoris f WHERE f.offre_id=o.id AND f.user_id=?)';$args[]=(int)$filters['favorite_user'];}
 $from=' FROM fs_offres o JOIN fs_users u ON u.id=o.offreur_id JOIN fs_donor_profiles p ON p.user_id=u.id JOIN categories c ON c.id=o.categorie_id';
 $total=(int)(fsOne("SELECT COUNT(*) n $from WHERE $where",$args)['n']);
 $pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;
 $order=match($filters['sort']??'newest'){'oldest'=>'o.published_at ASC,o.id ASC','availability'=>'o.quantite_disponible DESC,o.id DESC','rating'=>'rating DESC,review_count DESC,o.id DESC','popular'=>'reservation_count DESC,o.id DESC','price_asc'=>'o.prix ASC,o.id DESC','price_desc'=>'o.prix DESC,o.id DESC',default=>'o.published_at DESC,o.id DESC'};
 if(($filters['sort']??'')==='distance'){
  [$lat,$lng]=fsCoordinates($filters['lat']??null,$filters['lng']??null,true);
  $distance="CASE WHEN u.type_offreur='particulier' OR o.latitude IS NULL THEN 1e10 ELSE 6371*2*ASIN(SQRT(LEAST(1,POW(SIN(RADIANS(o.latitude-?)/2),2)+COS(RADIANS(?))*COS(RADIANS(o.latitude))*POW(SIN(RADIANS(o.longitude-?)/2),2)))) END";
  $order="$distance ASC,o.id DESC";$args=[...$args,$lat,$lat,$lng];
 }
 $select="SELECT o.*,c.nom category,c.slug category_slug,u.type_offreur,u.is_demo,p.nom_public,p.verification,
 (SELECT AVG(note) FROM fs_reviews WHERE donor_id=u.id) rating,(SELECT COUNT(*) FROM fs_reviews WHERE donor_id=u.id) review_count,
 (SELECT COUNT(*) FROM fs_commandes WHERE offre_id=o.id AND statut IN ('en_attente','confirmee','recuperee')) reservation_count,
 (SELECT GROUP_CONCAT(a.nom SEPARATOR ', ') FROM fs_listing_allergens la JOIN allergens a ON a.id=la.allergen_id WHERE la.offre_id=o.id) allergens";
 $rows=fsRows("$select $from WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset",$args);
 return ['offers'=>array_map('fsListingPayload',$rows),'total'=>$total,'page'=>$page,'pages'=>$pages,'demo'=>false];
}
function fsGetNearbyDonors(?float $lat,?float $lng,float $radius=5,string $city=''): array {
 if(!in_array($radius,[1.0,3.0,5.0,10.0,25.0],true))throw new InvalidArgumentException('Rayon invalide.');
 if($lat!==null||$lng!==null)fsCoordinates($lat,$lng,true);
 if($lat===null&&trim($city)==='')throw new InvalidArgumentException('Choisissez une ville ou autorisez votre position.');
 $where=fsPublicListingWhere();$args=[];
 if($city!==''){$where.=' AND o.ville LIKE ?';$args[]='%'.$city.'%';}
 // Aucun GPS de particulier n’est renvoyé, même approximatif : la ville reste le point de recherche.
 $rows=fsRows("SELECT p.user_id,p.nom_public,p.etablissement,p.ville,u.type_offreur,
 CASE WHEN u.type_offreur='particulier' THEN NULL ELSE p.latitude END latitude,
 CASE WHEN u.type_offreur='particulier' THEN NULL ELSE p.longitude END longitude,COUNT(o.id) offres
 FROM fs_offres o JOIN fs_users u ON u.id=o.offreur_id JOIN fs_donor_profiles p ON p.user_id=u.id WHERE $where
 GROUP BY p.user_id,p.nom_public,p.etablissement,p.ville,u.type_offreur,p.latitude,p.longitude LIMIT 200",$args);
 $result=[];
 foreach($rows as $r){
  $r['distance']=null;
  if($lat!==null&&$r['latitude']!==null){$r['distance']=round(fsCalculateDistance($lat,$lng,(float)$r['latitude'],(float)$r['longitude']),2);if($r['distance']>$radius)continue;}
  elseif($lat!==null&&$city==='')continue;
  $r['url']=fs_url('offres.php?donor='.(int)$r['user_id']);$result[]=$r;
 }
 usort($result,static fn($a,$b)=>($a['distance']??PHP_FLOAT_MAX)<=>($b['distance']??PHP_FLOAT_MAX));return $result;
}
function fsRecordView(int $id): void {
 $o=fsOne('SELECT o.id,o.offreur_id FROM fs_offres o JOIN fs_users u ON u.id=o.offreur_id JOIN fs_donor_profiles p ON p.user_id=u.id WHERE o.id=? AND '.fsPublicListingWhere(),[$id]);
 if(!$o)return;
 $user=fs_current_user();if($user&&(int)$user['id']===(int)$o['offreur_id'])return;
 $_SESSION['view_key']??=bin2hex(random_bytes(32));$key=hash('sha256',$_SESSION['view_key']);
 fsExec('INSERT IGNORE INTO listing_views(listing_id,viewer_key),jour,beneficiaire) VALUES(?,?,CURRENT_DATE,?)',[$id,$key,$user&&$user['role']==='beneficiaire'?1:0]);
}

function fsGetFavoriteListings(int $userId,int $limit=12,int $offset=0): array {
 fsAssertActor($userId,'beneficiaire');$limit=max(1,min(24,$limit));$offset=max(0,$offset);
 $rows=fsRows("SELECT o.*,cat.nom category,cat.slug category_slug,u.type_offreur,u.is_demo,
 p.nom_public,p.verification,(SELECT AVG(note) FROM fs_reviews WHERE donor_id=u.id) rating,
 (SELECT COUNT(*) FROM fs_reviews WHERE donor_id=u.id) review_count,(".fsPublicListingWhere().") available
 FROM fs_favoris f JOIN fs_offres o ON o.id=f.offre_id JOIN fs_users u ON u.id=o.offreur_id
 LEFT JOIN fs_donor_profiles p ON p.user_id=u.id JOIN categories cat ON cat.id=o.categorie_id
 WHERE f.user_id=? ORDER BY f.created_at DESC LIMIT $limit OFFSET $offset",[$userId]);
 return array_map(static function($o){$p=fsListingPayload($o);$p['available']=(bool)$o['available'];return $p;},$rows);
}

/** Correspondance explicite du formulaire avec listings. */
function fsNativeListingColumns(array $values): array {
 $map=['offreur_id'=>'donor_id','categorie_id'=>'category_id','quantite_totale'=>'quantite','date_limite'=>'dlc','regime'=>'regimes',
 'latitude'=>'lat','longitude'=>'lng','conservation'=>'conditions_conservation','instructions'=>'instructions_retrait','conformite'=>'certifie_consommable'];
 $derived=['date_disponibilite','heure_debut','heure_fin'];
 $same=['titre','description','quantite_disponible','unite','max_reservations','retrait_debut','retrait_fin','adresse','ville','code_postal','statut',
 'prix','type_offre','image','date_preparation','disponible_debut','disponible_fin','published_at','validation_manuelle'];
 $result=[];
 foreach($values as $key=>$value){
  if(in_array($key,$derived,true))continue;
  if(!isset($map[$key])&&!in_array($key,$same,true))throw new LogicException('Colonne annonce inconnue : '.$key);
  if($key==='statut')$value=match($value){'active'=>'publiee','terminee'=>'retiree',default=>$value};
  if($key==='regime')$value=$value===''?null:json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
  $result[$map[$key]??$key]=$value;
 }
 return $result;
}
