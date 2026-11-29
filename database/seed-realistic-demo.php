<?php
declare(strict_types=1);
/**
 * PHP CLI seulement. Aucune mise à jour, suppression, migration ou remise à zéro.
 * Exécution : php database/seed-realistic-demo.php
 * Contrôle seul : php database/seed-realistic-demo.php --check
 * Une relance conserve les dates, mots de passe et actions effectuées dans le site.
 * En cas de jeu partiel/divergent, le script s'arrête sans réparer ni écraser.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_once __DIR__.'/demo-maroc-data.php';
require_once __DIR__.'/demo-maroc-tools.php';

$db=fsDb();$locked=false;
try {
    fmAssert(count(array_diff(array_slice($argv,1),['--check']))===0,'Option admise : --check uniquement.');
    $check=in_array('--check',$argv,true);
    $preflight=fmPreflight($db);$data=fsMarocData();
    fmAssert((int)fmOne($db,'SELECT GET_LOCK(?,10) acquired',['foodshare:'.FM_MARKER])['acquired']===1,'Une autre exécution du peuplement est en cours.');
    $locked=true;
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->beginTransaction();
    $before=fmSnapshot($db);$existing=0;
    foreach($data['accounts'] as $a) if(fmOne($db,'SELECT id FROM users WHERE email=?',[$a['email']]))$existing++;
    fmAssert($existing===0 || $existing===5,'Jeu partiel ou collision de compte. Aucune donnée existante ne sera modifiée.');
    $created=$existing===0;
    if($check) fmAssert(!$created,'Le jeu est absent. Exécutez le script sans --check pour le créer.');
    $folder=FOODSHARE_ROOT.'/storage/demo-maroc';
    if(!$check && !is_dir($folder))fmAssert(mkdir($folder,0700,true),'Création du dossier de rapport impossible.');
    if($created) {
        // Référentiels existants, résolus par noms ; jamais modifiés.
        $categories=$db->query('SELECT slug,id FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
        $allergens=$db->query('SELECT nom,id FROM allergens')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($data['listings'] as $row) {
            fmAssert(isset($categories[$row[3]]),'Catégorie absente : '.$row[3]);
            foreach($row[9] as $name)fmAssert(isset($allergens[$name]),'Allergène absent : '.$name);
            fmAssert(is_file(FOODSHARE_ROOT.'/assets/images/'.$row[8].'.jpg'),'Visuel local absent.');
        }
        // Journal d'empreintes avant toute insertion : aucune donnée brute.
        $baseline=$folder.'/baseline-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
        fmAssert(file_put_contents($baseline,json_encode($before,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)!==false,'Écriture du journal de préservation impossible.');
        $now=new DateTimeImmutable($preflight['target']['clock']);
        $format=static fn(DateTimeImmutable $d): string=>$d->format('Y-m-d H:i:s');
        $ids=['users'=>[],'listings'=>[],'reservations'=>[]];$records=[];
        foreach($data['accounts'] as $key=>$a) {
            $ids['users'][$key]=fmInsert($db,'users',[
                'nom'=>$a['nom'],'prenom'=>$a['prenom'],'email'=>$a['email'],
                'mot_de_passe'=>fsHashPassword($a['password']),'role'=>$a['role'],'statut'=>'actif',
                'ville'=>$a['ville'],'adresse'=>$a['adresse'],'lat'=>$a['lat'],'lng'=>$a['lng'],
                'photo'=>'assets/images/illustrations/community.svg','preferences'=>FM_MARKER,
                'is_demo'=>1,'date_inscription'=>$format($now->modify('-130 days'))
            ]);
            if($a['role']==='donneur_pro') fmInsert($db,'business_profiles',[
                'user_id'=>$ids['users'][$key],'nom_commerce'=>$a['nom'],'type_commerce'=>$a['type'],
                'siret'=>'DEMO-MA-'.strtoupper($key).'-SANS-VALEUR-LEGALE',
                'statut_validation'=>'valide','date_soumission'=>$format($now->modify('-129 days')),
                'date_validation'=>$format($now->modify('-128 days')),
                'description'=>'[DÉMO] '.FM_MARKER.' — '.$a['description'],
                'photo'=>'assets/images/illustrations/community.svg','ville'=>$a['ville'],'adresse'=>$a['adresse'],
                'latitude'=>$a['lat'],'longitude'=>$a['lng'],
                'motif'=>FM_MARKER.' : validation fictive exclusivement pour les tests. Aucun justificatif réel.'
            ]);
        }
        foreach($data['listings'] as $index=>$row) {
            [$key,$donor,$title,$category,$quantity,$unit,$status,$days,$image,$names,$description]=$row;
            $a=$data['accounts'][$donor];
            if($days>0) {
                $day=$now->modify("-$days days");
                $published=$day->setTime(8,0);$start=$day->setTime(17,0);$end=$day->setTime(19,0);
            } else {
                $published=$now->modify('-30 minutes');
                $short=in_array($key,['couscous','tajine','salades','croissants'],true);
                $start=$now->modify($short?'+2 hours':'+24 hours');
                $end=$now->modify($short?'+5 hours':'+26 hours');
            }
            $createdAt=$published->modify('-5 minutes');$dlc=$end->modify('+2 hours');
            $used=0;
            foreach($data['reservations'] as $r) if($r[2]===$key && in_array($r[3],['en_attente','confirmee','retiree'],true))$used+=$r[4];
            $conservation=in_array($category,['plats-cuisines','boissons'],true)
                ?'Simulation : conserver entre 0 et 4 °C ; transporter en sac isotherme ; consommer avant la DLC.'
                :($category==='boulangerie'?'Simulation : conserver emballé, au sec, à température ambiante ; consommer avant la date indiquée.':'Simulation : conserver au frais, dans un endroit propre et ventilé ; laver avant consommation.');
            $instructions='[DÉMO] Aucun retrait réel. Présenter le code fictif dans le créneau ; prévoir un contenant réutilisable. Point de carte de démonstration uniquement.';
            $listing=[
                'donor_id'=>$ids['users'][$donor],'category_id'=>(int)$categories[$category],
                'titre'=>'[DÉMO] '.$title,'description'=>'[DÉMO] '.FM_MARKER.' — '.$description.' Don gratuit fictif ; photo illustrative du projet ; aucun aliment réellement proposé.',
                'quantite'=>$quantity,'quantite_disponible'=>$quantity-$used,'unite'=>$unit,'max_reservations'=>10,
                'dlc'=>$format($dlc),'retrait_debut'=>$format($start),'retrait_fin'=>$format($end),
                'adresse'=>$a['adresse'],'ville'=>$a['ville'],'code_postal'=>$donor==='tetouan'?'93000':'90000',
                'regimes'=>json_encode(in_array($key,['fruits','legumes','jus','salades','harira','couscous'],true)?['vegetarien']:[],JSON_THROW_ON_ERROR),
                'lat'=>$a['lat'],'lng'=>$a['lng'],'statut'=>$status,
                'conditions_conservation'=>$conservation,'instructions_retrait'=>$instructions,'certifie_consommable'=>1,
                'date_creation'=>$format($createdAt),'prix'=>0,'type_offre'=>'don_gratuit',
                'image'=>'assets/images/'.$image.'.jpg','date_preparation'=>$createdAt->format('Y-m-d'),
                'disponible_debut'=>$format($published),'disponible_fin'=>$format($end),
                'published_at'=>$format($published),'validation_manuelle'=>$key==='tajine'?1:0
            ];
            $id=fmInsert($db,'listings',$listing);$ids['listings'][$key]=$id;$records[$key]=$listing;
            fmInsert($db,'listing_photos',['listing_id'=>$id,'chemin'=>$listing['image'],'ordre'=>0]);
            foreach($names as $name)fmInsert($db,'listing_allergens',['listing_id'=>$id,'allergen_id'=>(int)$allergens[$name]]);
            // Visiteurs fictifs distincts, sur le jour où l'offre était visible.
            for($v=0;$v<6+$index%7;$v++)fmInsert($db,'listing_views',[
                'listing_id'=>$id,'viewer_key'=>hash('sha256',FM_MARKER.':'.$key.':viewer:'.$v),
                'jour'=>$published->format('Y-m-d'),'beneficiaire'=>$v%3===0?0:1
            ]);
        }
        foreach($data['reservations'] as [$key,$beneficiary,$listing,$status,$quantity]) {
            $l=$records[$listing];$beneficiaryId=$ids['users'][$beneficiary];$donorId=(int)$l['donor_id'];
            $start=new DateTimeImmutable($l['retrait_debut']);$end=new DateTimeImmutable($l['retrait_fin']);
            $isPast=in_array($status,['retiree','annulee','expiree'],true);
            $creation=$isPast?(new DateTimeImmutable($l['published_at']))->modify('+1 hour'):$now->modify('-10 minutes');
            $final=match($status) {
                'retiree'=>$start->modify('+30 minutes'),
                'annulee'=>$creation->modify('+30 minutes'),
                'expiree'=>$end->modify('+10 minutes'),
                default=>$creation
            };
            $code=$status==='en_attente'?null:fsNewPickupCode();
            $id=fmInsert($db,'reservations',[
                'listing_id'=>$ids['listings'][$listing],'beneficiary_id'=>$beneficiaryId,'quantite'=>$quantity,
                'code_retrait'=>$code,'creneau'=>$l['retrait_debut'].' / '.$l['retrait_fin'],'statut'=>$status,
                'motif_annulation'=>in_array($status,['annulee','expiree'],true)?'[DÉMO] '.($status==='annulee'?'Annulation avant le créneau ; stock libéré.':'Créneau dépassé ; stock libéré.') : null,
                'date_creation'=>$format($creation),'date_retrait'=>$status==='retiree'?$format($final):null,
                'retrait_debut'=>$l['retrait_debut'],'retrait_fin'=>$l['retrait_fin'],
                'adresse_retrait'=>$l['adresse'],'instructions_retrait'=>$l['instructions_retrait'],
                'prix_unitaire'=>0,'montant_total'=>0,'mode_paiement'=>'a_la_recuperation','unite'=>$l['unite'],'updated_at'=>$format($final)
            ]);
            $ids['reservations'][$key]=$id;
            $initial=$status==='en_attente'?'en_attente':'confirmee';
            fmInsert($db,'reservation_history',[
                'reservation_id'=>$id,'actor_id'=>$beneficiaryId,'ancien_statut'=>null,'nouveau_statut'=>$initial,
                'commentaire'=>'[DÉMO] '.FM_MARKER.' : création de la réservation fictive.','date'=>$format($creation)
            ]);
            if($initial!==$status)fmInsert($db,'reservation_history',[
                'reservation_id'=>$id,'actor_id'=>$status==='annulee'?$beneficiaryId:($status==='expiree'?null:$donorId),
                'ancien_statut'=>$initial,'nouveau_statut'=>$status,
                'commentaire'=>'[DÉMO] '.FM_MARKER.' : '.($status==='retiree'?'retrait historique confirmé.':'fin de réservation ; stock rendu disponible.'),
                'date'=>$format($final)
            ]);
            foreach([$beneficiaryId,$donorId] as $recipient)fmInsert($db,'notifications',[
                'user_id'=>$recipient,'type'=>'info','contenu'=>"[DÉMO] Réservation FS-$id : $status. Exemple fictif pour tester les espaces membres.",
                'lien'=>$recipient===$beneficiaryId?'commandes.php':'reservations-donneur.php','date'=>$format($final)
            ]);
        }
        foreach($data['favorites'] as $beneficiary=>$listings)foreach($listings as $key)fmInsert($db,'favorites',[
            'user_id'=>$ids['users'][$beneficiary],'listing_id'=>$ids['listings'][$key],
            'donor_id'=>$records[$key]['donor_id'],'date'=>$format($now)
        ]);
        foreach($data['reviews'] as [$key,$score,$comment]) {
            $r=fmOne($db,'SELECT * FROM reservations WHERE id=?',[$ids['reservations'][$key]]);
            $l=fmOne($db,'SELECT donor_id FROM listings WHERE id=?',[$r['listing_id']]);
            fmInsert($db,'reviews',[
                'reservation_id'=>$r['id'],'auteur_id'=>$r['beneficiary_id'],'cible_id'=>$l['donor_id'],
                'note'=>$score,'qualite_produit'=>$score,'ponctualite'=>5,'courtoisie'=>5,'conformite'=>$score,
                'commentaire'=>$comment,'date'=>$format((new DateTimeImmutable($r['date_retrait']))->modify('+2 hours'))
            ]);
        }
    } else {
        $ids=fmInventory($db,$data);
    }
    $verification=fmVerify($db,$data,$ids,$created);
    $preservation=fmPreserved($before,fmSnapshot($db),!$created);
    $db->commit();
    $report=['package'=>FM_MARKER,'checked_at'=>date('c'),'created'=>$created,
        'inserted'=>$created?['users'=>5,'business_profiles'=>2,'listings'=>18,'listing_photos'=>18,'listing_allergens'=>$verification['allergen_links'],'listing_views'=>$verification['views'],'reservations'=>11,'reservation_history'=>$verification['history'],'favorites'=>10,'reviews'=>3,'notifications'=>22]:[],
        'preflight'=>$preflight,'preservation'=>$preservation,'verification'=>$verification,'ids'=>$ids];
    if(!$check) {
        fmAssert(file_put_contents($folder.'/latest.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)!==false,'Données validées mais écriture du rapport impossible.');
    }
    echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
} catch(Throwable $e) {
    if($db->inTransaction())$db->rollBack();
    $message=$e instanceof PDOException?'Erreur SQL (SQLSTATE '.$e->getCode().'). Transaction annulée ; aucune correction automatique.':$e->getMessage();
    fwrite(STDERR,$message."\n");exit(1);
} finally {
    if($locked)fmOne($db,'SELECT RELEASE_LOCK(?) released',['foodshare:'.FM_MARKER]);
}
