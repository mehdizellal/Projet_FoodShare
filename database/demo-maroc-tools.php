<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

const FM_MARKER = 'FS-DEMO-MAROC-V1';

function fmAssert(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
function fmOne(PDO $db, string $sql, array $args=[]): ?array {
    $s=$db->prepare($sql); $s->execute($args); return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
function fmInsert(PDO $db, string $table, array $row): int {
    foreach (array_merge([$table],array_keys($row)) as $name)
        fmAssert((bool)preg_match('/^[a-z_]+$/D',$name),'Identifiant SQL inattendu.');
    $columns=implode(',',array_keys($row));
    $s=$db->prepare("INSERT INTO $table ($columns) VALUES (".implode(',',array_fill(0,count($row),'?')).')');
    $s->execute(array_values($row)); return (int)$db->lastInsertId();
}
function fmPreflight(PDO $db): array {
    $cfg=require FOODSHARE_ROOT.'/config/database.php';
    fmAssert($cfg['host']==='127.0.0.1' && (int)$cfg['port']===3306 && $cfg['database']==='foodshare','Cible refusée : foodshare sur 127.0.0.1:3306 requis.');
    $target=fmOne($db,'SELECT DATABASE() db,@@port port,VERSION() version,NOW() clock');
    fmAssert($target['db']==='foodshare' && (int)$target['port']===3306,'Serveur ou base inattendu.');
    $tables=$db->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $columns=[];
    foreach ($db->query('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()')->fetchAll() as $r)
        $columns[$r['TABLE_NAME']][$r['COLUMN_NAME']]=$r;
    $required=[
        'users'=>'id nom prenom email mot_de_passe role statut ville adresse lat lng photo preferences date_inscription is_demo',
        'business_profiles'=>'id user_id nom_commerce type_commerce siret statut_validation date_soumission date_validation description photo ville adresse latitude longitude motif',
        'listings'=>'id donor_id category_id titre description quantite quantite_disponible unite max_reservations dlc retrait_debut retrait_fin adresse ville code_postal regimes lat lng statut conditions_conservation instructions_retrait certifie_consommable date_creation prix type_offre image date_preparation disponible_debut disponible_fin published_at validation_manuelle',
        'reservations'=>'id listing_id beneficiary_id quantite code_retrait creneau statut motif_annulation date_creation date_retrait retrait_debut retrait_fin adresse_retrait instructions_retrait prix_unitaire montant_total mode_paiement unite updated_at',
        'favorites'=>'id user_id listing_id donor_id date','reviews'=>'id reservation_id auteur_id cible_id note commentaire qualite_produit ponctualite courtoisie conformite date',
        'reservation_history'=>'id reservation_id ancien_statut nouveau_statut commentaire date actor_id',
        'listing_photos'=>'id listing_id chemin ordre','listing_allergens'=>'listing_id allergen_id',
        'listing_views'=>'id listing_id viewer_key jour beneficiaire',
        'notifications'=>'id user_id type contenu lien lu date','categories'=>'id nom slug','allergens'=>'id nom'
    ];
    foreach($required as $table=>$names) {
        fmAssert(isset($tables[$table]) && $tables[$table]==='InnoDB',"Table transactionnelle manquante : $table.");
        foreach(explode(' ',$names) as $column) fmAssert(isset($columns[$table][$column]),"Colonne requise manquante : $table.$column.");
    }
    $expected=['users.role'=>['donneur_pro','beneficiaire'],'users.statut'=>['actif'],
        'business_profiles.statut_validation'=>['valide'],
        'listings.statut'=>['publiee','reservee','retiree','expiree','annulee'],
        'listings.unite'=>['portions','pieces','kg'],
        'reservations.statut'=>['en_attente','confirmee','retiree','annulee','expiree']];
    $enums=[];
    foreach($expected as $key=>$values) {
        [$table,$column]=explode('.',$key); $type=$columns[$table][$column]['COLUMN_TYPE'];
        fmAssert(str_starts_with($type,'enum('),"Enum attendu : $key.");
        preg_match_all("/'((?:[^']|'')*)'/u",$type,$matches);
        $allowed=array_map(static fn($s)=>str_replace("''","'",$s),$matches[1]);$enums[$key]=$allowed;
        foreach($values as $value) fmAssert(in_array($value,$allowed,true),"Valeur non autorisée : $key/$value.");
    }
    $fk=$db->query('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll();
    foreach(['business_profiles.user_id:users','listings.donor_id:users','listings.category_id:categories','reservations.listing_id:listings','reservations.beneficiary_id:users','favorites.user_id:users','favorites.listing_id:listings','reviews.reservation_id:reservations','reviews.auteur_id:users','reviews.cible_id:users','reservation_history.reservation_id:reservations','reservation_history.actor_id:users','listing_views.listing_id:listings','listing_photos.listing_id:listings','listing_allergens.listing_id:listings','listing_allergens.allergen_id:allergens'] as $key) {
        [$left,$right]=explode(':',$key);[$t,$c]=explode('.',$left);
        fmAssert((bool)array_filter($fk,static fn($r)=>$r['TABLE_NAME']===$t && $r['COLUMN_NAME']===$c && $r['REFERENCED_TABLE_NAME']===$right),"Clé étrangère absente : $key.");
    }
    $unique=$db->query('SELECT TABLE_NAME,INDEX_NAME,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) cols FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND NON_UNIQUE=0 GROUP BY TABLE_NAME,INDEX_NAME')->fetchAll();
    foreach(['users:email','business_profiles:user_id','reservations:code_retrait','favorites:user_id,listing_id','reviews:reservation_id,auteur_id','listing_views:listing_id,viewer_key,jour','listing_allergens:listing_id,allergen_id'] as $key) {
        [$t,$c]=explode(':',$key);
        fmAssert((bool)array_filter($unique,static fn($r)=>$r['TABLE_NAME']===$t && $r['cols']===$c),"Contrainte unique absente : $key.");
    }
    fmAssert(!$db->query('SHOW TRIGGERS')->fetchAll(),'Des triggers nécessitent une revue avant insertion.');
    return ['target'=>$target,'tables'=>count($tables),'foreign_keys'=>count($fk),'unique_indexes'=>count($unique),'enums'=>$enums];
}
/** Empreintes seulement : aucun enregistrement ni secret n'est écrit dans le rapport. */
function fmSnapshot(PDO $db): array {
    $snapshot=[];
    foreach($db->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$table,$type]) {
        fmAssert((bool)preg_match('/^[a-z_]+$/D',$table),'Nom de table inattendu.');
        if($type==='BASE TABLE') {
            $ddl=$db->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM)[1];
            $entry=['schema'=>hash('sha256',preg_replace('/ AUTO_INCREMENT=\d+/','',$ddl)),'inspection'=>'DDL complet'];
        } else {
            // SHOW VIEW est volontairement absent des droits du compte courant.
            // Les colonnes restent consultables avec SELECT ; aucun DDL n'est exécuté.
            $metadata=$db->prepare('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
            $metadata->execute([$table]);
            $entry=['schema'=>hash('sha256',json_encode($metadata->fetchAll(PDO::FETCH_ASSOC),JSON_THROW_ON_ERROR)),'inspection'=>'colonnes de la vue'];
        }
        if($type==='BASE TABLE') {
            $pk=$db->prepare("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX");
            $pk->execute([$table]);$keys=$pk->fetchAll(PDO::FETCH_COLUMN);
            fmAssert((bool)$keys,"Clé primaire requise pour la comparaison : $table.");
            $entry['rows']=[];
            foreach($db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $key=json_encode(array_map(static fn($k)=>$row[$k],$keys),JSON_THROW_ON_ERROR);
                $entry['rows'][$key]=hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));
            }
            ksort($entry['rows']);
        }
        $snapshot[$table]=$entry;
    }
    ksort($snapshot);return $snapshot;
}
function fmPreserved(array $before,array $after,bool $exact=false): array {
    fmAssert(array_keys($before)===array_keys($after),'La liste des tables/vues a changé.');
    $oldRows=0;$tables=0;
    foreach($before as $table=>$entry) {
        fmAssert($entry['schema']===$after[$table]['schema'],"Structure modifiée : $table.");
        if(!isset($entry['rows']))continue;
        $tables++;
        foreach($entry['rows'] as $key=>$hash) {
            fmAssert(($after[$table]['rows'][$key]??null)===$hash,"Enregistrement préexistant modifié ou supprimé : $table.");
            $oldRows++;
        }
        if($exact) fmAssert($entry['rows']===$after[$table]['rows'],"Idempotence non respectée : $table.");
    }
    return ['base_tables'=>$tables,'tables_and_views'=>count($before),'original_rows_unchanged'=>$oldRows,'no_extra_rows'=>$exact];
}
function fmInventory(PDO $db,array $data): array {
    $ids=['users'=>[],'listings'=>[],'reservations'=>[]];
    foreach($data['accounts'] as $key=>$a) {
        $u=fmOne($db,'SELECT id,is_demo,preferences FROM users WHERE email=?',[$a['email']]);
        fmAssert($u!==null && (int)$u['is_demo']===1 && $u['preferences']===FM_MARKER,"Compte absent ou collision avec un compte non possédé : $key.");
        $ids['users'][$key]=(int)$u['id'];
    }
    foreach($data['listings'] as [$key,$donor,$title]) {
        $l=fmOne($db,'SELECT id,description FROM listings WHERE donor_id=? AND titre=?',[$ids['users'][$donor],'[DÉMO] '.$title]);
        fmAssert($l!==null && str_contains($l['description'],FM_MARKER),"Annonce absente ou collision : $key.");
        $ids['listings'][$key]=(int)$l['id'];
    }
    foreach($data['reservations'] as [$key,$beneficiary,$listing]) {
        $r=fmOne($db,'SELECT id FROM reservations WHERE beneficiary_id=? AND listing_id=? ORDER BY id LIMIT 1',[$ids['users'][$beneficiary],$ids['listings'][$listing]]);
        fmAssert($r!==null,"Réservation de démonstration absente : $key.");$ids['reservations'][$key]=(int)$r['id'];
    }
    return $ids;
}
function fmVerify(PDO $db,array $data,array $ids,bool $fresh=false): array {
    $result=['users'=>count($ids['users']),'listings'=>count($ids['listings']),'reservations'=>count($ids['reservations']),'favorites'=>0,'reviews'=>0,'photos'=>0,'allergen_links'=>0,'history'=>0,'views'=>0,'statuses'=>[]];
    foreach($data['accounts'] as $key=>$a) {
        $u=fmOne($db,'SELECT * FROM users WHERE id=?',[$ids['users'][$key]]);
        fmAssert($u['role']===$a['role'] && $u['statut']==='actif' && (int)$u['is_demo']===1,"Rôle ou état incorrect : $key.");
        fmAssert($u['mot_de_passe']!==$a['password'] && password_get_info($u['mot_de_passe'])['algo']!==null && fsVerifyPassword($a['password'],$u['mot_de_passe']),"Hachage incompatible : $key.");
        if($a['role']==='donneur_pro') {
            $p=fmOne($db,'SELECT * FROM business_profiles WHERE user_id=?',[$u['id']]);
            fmAssert($p!==null && $p['statut_validation']==='valide' && $p['nom_commerce']===$a['nom'] && abs((float)$p['latitude']-$a['lat'])<0.000001 && abs((float)$p['longitude']-$a['lng'])<0.000001,"Profil professionnel incorrect : $key.");
        } else {
            $n=(int)fmOne($db,"SELECT COUNT(*) n FROM reservations WHERE beneficiary_id=? AND statut IN ('en_attente','confirmee') AND retrait_fin>NOW()",[$u['id']])['n'];
            fmAssert($n<=3,"Limite de réservations actives dépassée : $key.");
        }
    }
    foreach($data['listings'] as [$key,$donor,$title,$category,$quantity,$unit,$status]) {
        $l=fmOne($db,'SELECT * FROM listings WHERE id=?',[$ids['listings'][$key]]);
        fmAssert((int)$l['donor_id']===$ids['users'][$donor] && $l['statut']===$status,"Lien ou statut incorrect : $key.");
        $used=(float)fmOne($db,"SELECT COALESCE(SUM(quantite),0) n FROM reservations WHERE listing_id=? AND statut IN ('en_attente','confirmee','retiree')",[$l['id']])['n'];
        fmAssert(abs((float)$l['quantite']-$used-(float)$l['quantite_disponible'])<0.001,"Stock incohérent : $key.");
        fmAssert($l['quantite']>0 && $l['retrait_debut']<$l['retrait_fin'] && $l['retrait_fin']<=$l['dlc'] && $l['disponible_debut']<=$l['retrait_debut'] && $l['disponible_fin']<=$l['dlc'] && $l['date_preparation']<=substr($l['published_at'],0,10),"Dates invalides : $key.");
        fmAssert($l['lat']>=35.50 && $l['lat']<=35.82 && $l['lng']>=-5.90 && $l['lng']<=-5.30,"GPS invalide : $key.");
        foreach(['adresse','description','conditions_conservation','instructions_retrait'] as $field) fmAssert(trim($l[$field]??'')!=='',"Champ requis vide : $key/$field.");
        fmAssert(is_file(FOODSHARE_ROOT.'/'.$l['image']),"Image absente : $key.");
        $photos=(int)fmOne($db,'SELECT COUNT(*) n FROM listing_photos WHERE listing_id=? AND chemin=?',[$l['id'],$l['image']])['n'];fmAssert($photos===1,"Photo associée incorrecte : $key.");$result['photos']+=$photos;
        $result['allergen_links']+=(int)fmOne($db,'SELECT COUNT(*) n FROM listing_allergens WHERE listing_id=?',[$l['id']])['n'];
        $result['views']+=(int)fmOne($db,'SELECT COUNT(*) n FROM listing_views WHERE listing_id=?',[$l['id']])['n'];
        $badViews=(int)fmOne($db,'SELECT COUNT(*) n FROM listing_views WHERE listing_id=? AND (jour<DATE(?) OR jour>LEAST(CURRENT_DATE,DATE(?)))',[$l['id'],$l['published_at'],$l['disponible_fin']])['n'];
        fmAssert($badViews===0,"Consultation hors période : $key.");
    }
    foreach($data['reservations'] as [$key,$beneficiary,$listing,$status,$quantity]) {
        $r=fmOne($db,'SELECT * FROM reservations WHERE id=?',[$ids['reservations'][$key]]);
        $l=fmOne($db,'SELECT * FROM listings WHERE id=?',[$ids['listings'][$listing]]);
        fmAssert((int)$r['beneficiary_id']===$ids['users'][$beneficiary] && (int)$r['listing_id']===(int)$l['id'] && $r['statut']===$status && (float)$r['quantite']===(float)$quantity,"Réservation incohérente : $key.");
        fmAssert($r['date_creation']>=$l['date_creation'] && $r['date_creation']<=$r['retrait_debut'] && $r['retrait_debut']===$l['retrait_debut'] && $r['retrait_fin']===$l['retrait_fin'] && $r['adresse_retrait']===$l['adresse'] && $r['unite']===$l['unite'] && $r['creneau']!=='',"Instantané de retrait invalide : $key.");
        if($status!=='en_attente')fmAssert((bool)preg_match('/^[0-9A-F]{6}$/D',$r['code_retrait']??''),"Code de retrait absent : $key.");
        if($status==='retiree')fmAssert($r['date_retrait']>=$r['retrait_debut'] && $r['date_retrait']<=$r['retrait_fin'] && $r['date_retrait']<=date('Y-m-d H:i:s'),"Retrait historique incorrect : $key.");
        elseif($fresh && in_array($status,['confirmee','en_attente'],true))fmAssert($r['retrait_debut']>date('Y-m-d H:i:s'),"Créneau à venir dépassé : $key. Les dates existantes ne sont jamais rafraîchies.");
        $events=$db->prepare('SELECT * FROM reservation_history WHERE reservation_id=? ORDER BY date,id');$events->execute([$r['id']]);$events=$events->fetchAll();$previous=null;$time=$r['date_creation'];
        fmAssert(count($events)>=1,"Historique absent : $key.");
        foreach($events as $event) {
            fmAssert($event['ancien_statut']===$previous && $event['date']>=$time && $event['date']>= $r['date_creation'],"Chaîne historique invalide : $key.");
            $previous=$event['nouveau_statut'];$time=$event['date'];
        }
        fmAssert($previous===$r['statut'],"Dernier événement divergent : $key.");
        $result['history']+=count($events);$result['statuses'][$status]=($result['statuses'][$status]??0)+1;
    }
    foreach($data['favorites'] as $beneficiary=>$listings) foreach($listings as $listing) {
        fmAssert(fmOne($db,'SELECT id FROM favorites WHERE user_id=? AND listing_id=?',[$ids['users'][$beneficiary],$ids['listings'][$listing]])!==null,'Favori absent.');$result['favorites']++;
    }
    foreach($data['reviews'] as [$key,$score]) {
        $r=fmOne($db,'SELECT v.*,r.beneficiary_id,r.statut,r.date_retrait,l.donor_id FROM reviews v JOIN reservations r ON r.id=v.reservation_id JOIN listings l ON l.id=r.listing_id WHERE v.reservation_id=?',[$ids['reservations'][$key]]);
        fmAssert($r!==null && $r['statut']==='retiree' && $r['auteur_id']===$r['beneficiary_id'] && $r['cible_id']===$r['donor_id'] && (int)$r['note']===$score && $r['date']>=$r['date_retrait'],'Avis sans retrait confirmé ou destinataire incorrect.');$result['reviews']++;
    }
    foreach(['tetouan','tanger'] as $key) {
        $stats=fsGetDonorStatistics($ids['users'][$key]);$expected=$key==='tetouan'?10:8;
        fmAssert((int)$stats['listings']['total']===$expected && (int)$stats['views']['total']>0 && count($stats['monthly'])>=2,'Statistiques sources incomplètes.');
        $public=fsGetAvailableListings(['donor'=>$ids['users'][$key]],1,24);
        $expectedActive=$fresh?5:(int)fmOne($db,"SELECT COUNT(*) n FROM listings WHERE donor_id=? AND statut IN ('publiee','reservee') AND quantite_disponible>0 AND certifie_consommable=1 AND disponible_debut<=NOW() AND disponible_fin>NOW() AND dlc>NOW() AND retrait_fin>NOW()",[$ids['users'][$key]])['n'];
        fmAssert($public['total']===$expectedActive,'Catalogue public incorrect ou dates dépassées. Aucune actualisation automatique du jeu existant.');
        foreach($public['offers'] as $offer) fmAssert($offer['is_demo'] && $offer['verified'] && $offer['quantity']>0 && $offer['latitude']!==null,'Offre publique incohérente.');
        $result['donors'][$key]=['id'=>$ids['users'][$key],'public_available'=>$public['total'],'statistics'=>$stats];
    }
    $nearTetouan=fsGetNearbyDonors(35.56966,-5.37581,3.0);$nearTanger=fsGetNearbyDonors(35.76727,-5.79975,3.0);
    fmAssert(in_array($ids['users']['tetouan'],array_column($nearTetouan,'user_id')) && !in_array($ids['users']['tanger'],array_column($nearTetouan,'user_id')),'Filtre GPS Tétouan incorrect.');
    fmAssert(in_array($ids['users']['tanger'],array_column($nearTanger,'user_id')) && !in_array($ids['users']['tetouan'],array_column($nearTanger,'user_id')),'Filtre GPS Tanger incorrect.');
    $result['distance_km']=round(fsCalculateDistance(35.56966,-5.37581,35.76727,-5.79975),2);
    return $result;
}
