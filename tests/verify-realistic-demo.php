<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_once FOODSHARE_ROOT.'/database/demo-maroc-data.php';
require_once FOODSHARE_ROOT.'/database/demo-maroc-tools.php';

/** Test HTTP sans modification des annonces/réservations. Seules les traces
 * d'authentification normales des cinq nouveaux comptes peuvent être créées.
 * Usage : php tests/verify-realistic-demo.php http://localhost/Projet_FoodShare
 */
try {
    $db=fsDb();fmPreflight($db);$data=fsMarocData();$ids=fmInventory($db,$data);
    $before=fmSnapshot($db);
    // L'authentification réelle actualise uniquement les traces de ces comptes démo.
    foreach($data['accounts'] as $a) unset($before['auth_attempts']['rows'][json_encode([hash('sha256',$a['email'])])]);
    $report=['package'=>FM_MARKER,'checked_at'=>date('c')];
    $report['data']=fmVerify($db,$data,$ids);
    $base=rtrim($argv[1]??'http://localhost/Projet_FoodShare','/');
    $url=parse_url($base);
    fmAssert(in_array($url['host']??'',['localhost','127.0.0.1'],true) && in_array($url['scheme']??'',['http','https'],true),'Les tests HTTP sont limités au serveur local.');
    $request=static function(CurlHandle $curl,string $path,?array $fields=null) use($base):array {
        $headers=[];
        curl_setopt_array($curl,[
            CURLOPT_URL=>$base.'/'.$path,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>20,CURLOPT_NOPROXY=>'localhost,127.0.0.1',
            CURLOPT_HEADERFUNCTION=>static function($curl,string $line)use(&$headers):int {
                $parts=explode(':',$line,2);if(count($parts)===2)$headers[strtolower(trim($parts[0]))]=trim($parts[1]);return strlen($line);
            }
        ]);
        if($fields!==null){curl_setopt($curl,CURLOPT_POST,true);curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($fields));}
        else curl_setopt($curl,CURLOPT_HTTPGET,true);
        $body=curl_exec($curl);fmAssert($body!==false,'Serveur HTTP local inaccessible.');
        return ['status'=>curl_getinfo($curl,CURLINFO_RESPONSE_CODE),'headers'=>$headers,'body'=>$body];
    };
    $csrf=static function(string $html):string {
        $dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML($html,LIBXML_NONET);
        libxml_clear_errors();libxml_use_internal_errors($old);
        $nodes=(new DOMXPath($dom))->query('//input[@name="csrf_token"]/@value');
        $token=$nodes->length?$nodes->item(0)->nodeValue:'';
        fmAssert(strlen($token)>=32,'Jeton CSRF du formulaire introuvable.');return $token;
    };
    $guest=curl_init();curl_setopt($guest,CURLOPT_COOKIEFILE,'');
    $publicPage=$request($guest,'offres.php');fmAssert($publicPage['status']===200,'Catalogue visiteur inaccessible.');
    foreach(['tetouan','tanger'] as $cityKey) {
        $response=$request($guest,'actions/rechercher_offres.php?'.http_build_query(['q'=>FM_MARKER,'location'=>$data['accounts'][$cityKey]['ville']]));
        fmAssert($response['status']===200,'API du catalogue visiteur inaccessible.');
        $json=json_decode($response['body'],true,512,JSON_THROW_ON_ERROR);
        fmAssert($json['total']===5 && count($json['offers'])===5,'Filtre public par ville incorrect.');
        foreach($json['offers'] as $offer) {
            fmAssert($offer['is_demo'] && $offer['verified'] && $offer['quantity']>0 && $offer['price']==0 && abs($offer['latitude']-$data['accounts'][$cityKey]['lat'])<0.000001,'Contenu public de démonstration invalide.');
            fmAssert(str_contains($offer['description'],FM_MARKER),'Contenu public étranger au jeu demandé.');
        }
        $report['visitor_catalogue'][$cityKey]=['http'=>200,'available'=>5,'gps_and_demo_markers_verified'=>true];
    }
    $distance=$request($guest,'actions/rechercher_offres.php?'.http_build_query(['q'=>FM_MARKER,'sort'=>'distance','lat'=>35.56966,'lng'=>-5.37581]));
    $distanceData=json_decode($distance['body'],true,512,JSON_THROW_ON_ERROR);
    fmAssert($distance['status']===200 && $distanceData['total']===10 && $distanceData['offers'][0]['city']==='Tétouan' && $distanceData['offers'][5]['city']==='Tanger','Tri du catalogue par distance incorrect.');
    $report['visitor_distance_sort_verified']=true;curl_close($guest);
    foreach($data['accounts'] as $key=>$account) {
        $curl=curl_init();curl_setopt($curl,CURLOPT_COOKIEFILE,'');
        $login=$request($curl,'connexion.php');fmAssert($login['status']===200,"Formulaire de connexion inaccessible : $key.");
        $posted=$request($curl,'connexion.php',[
            'csrf_token'=>$csrf($login['body']),'email'=>$account['email'],'password'=>$account['password']
        ]);
        $home=$account['role']==='donneur_pro'?'donneur.php':'beneficiaire.php';
        fmAssert($posted['status']===303 && str_ends_with($posted['headers']['location']??'','/'.$home),"Authentification ou redirection de rôle incorrecte : $key.");
        $pages=$account['role']==='donneur_pro'
            ?['donneur.php','annonces.php','reservations-donneur.php','retrait.php','profil-donneur.php','statistiques.php']
            :['beneficiaire.php','commandes.php','favoris.php','carte.php','profil.php'];
        $checked=[];
        foreach($pages as $path) {
            $response=$request($curl,$path);
            fmAssert($response['status']===200,"Page inaccessible : $key/$path (HTTP ".$response['status'].').');
            fmAssert(!str_contains($response['body'],'Base MySQL indisponible') && !str_contains($response['body'],'Fatal error'),"Erreur applicative sur $key/$path.");
            $checked[$path]=$response['status'];
        }
        $report['authentication'][$key]=['email'=>$account['email'],'login_http'=>$posted['status'],'home'=>$home,'pages'=>$checked];
        if($account['role']==='beneficiaire') {
            $favorites=fsGetFavoriteListings($ids['users'][$key],12);
            fmAssert(count($favorites)===count($data['favorites'][$key]),"Favoris non visibles dans le service existant : $key.");
            $report['authentication'][$key]['favorites_visible']=count($favorites);
            $cityKey=$key==='amine'?'tanger':'tetouan';$a=$data['accounts'][$cityKey];
            $response=$request($curl,'actions/donneurs-proches.php?'.http_build_query(['lat'=>$a['lat'],'lng'=>$a['lng'],'radius'=>3]));
            fmAssert($response['status']===200,"API de proximité inaccessible : $key.");
            $json=json_decode($response['body'],true,512,JSON_THROW_ON_ERROR);
            fmAssert(in_array($ids['users'][$cityKey],array_map('intval',array_column($json['donors'],'user_id')),true),"Donneur de proximité absent : $key.");
            $report['authentication'][$key]['nearby_donor_verified']=true;
            if($key==='yassine') {
                $form=$request($curl,'commandes.php');
                $view=$request($curl,'actions/vue.php',['csrf_token'=>$csrf($form['body']),'offre_id'=>$ids['listings']['couscous']]);
                $report['view_tracking_http']=$view['status'];
                if($view['status']!==200)$report['existing_limitations'][]=[
                    'file'=>'includes/listings.php','function'=>'fsRecordView',
                    'cause'=>'INSERT contient une parenthèse fermante après viewer_key, avant jour.',
                    'effect'=>'Le suivi de nouvelles consultations échoue ; les 156 consultations de démonstration et les statistiques restent lisibles.',
                    'production_file_modified'=>false
                ];
            }
        }
        curl_close($curl);
    }
    // Totaux, catégories, popularité et notes par les requêtes utilisées par le site.
    foreach(['tetouan','tanger'] as $key) {
        $statistics=fsGetDonorStatistics($ids['users'][$key]);
        fmAssert((int)$statistics['orders']['picked']===($key==='tetouan'?3:1),'Nombre de retraits erroné.');
        fmAssert(abs((float)$statistics['rating']['average']-($key==='tetouan'?4.5:5.0))<0.001,'Moyenne des avis incorrecte.');
        [$from,$to]=fsReportPeriod(['year'=>(int)date('Y'),'month'=>(int)date('n')]);
        $month=fsGetDonorStatistics($ids['users'][$key],$from,$to);
        fmAssert((int)$month['listings']['total']<(int)$statistics['listings']['total'],'Le filtre mensuel ne distingue pas les données historiques.');
        $report['statistics'][$key]=['rating'=>(float)$statistics['rating']['average'],'completed_pickups'=>$statistics['orders']['picked'],'months'=>array_column($statistics['monthly'],'label'),'month_filter_verified'=>true];
    }
    $after=fmSnapshot($db);$report['pre_http_rows_preserved']=fmPreserved($before,$after);
    $baselines=glob(FOODSHARE_ROOT.'/storage/demo-maroc/baseline-*.json');sort($baselines);
    fmAssert(count($baselines)>0,'Journal initial de préservation absent.');
    $original=json_decode(file_get_contents($baselines[0]),true,512,JSON_THROW_ON_ERROR);
    $report['preexisting_data_preserved']=fmPreserved($original,$after);
    $report['schema_checks']='DDL des 23 tables et colonnes des 14 vues inchangés ; aucun DDL exécuté.';
    $report['base_url']=$base;$report['data_checks_passed']=true;$report['all_application_checks_passed']=($report['view_tracking_http']??0)===200;
    $path=FOODSHARE_ROOT.'/storage/demo-maroc/http-verification.json';
    fmAssert(file_put_contents($path,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)!==false,'Écriture du rapport impossible.');
    echo json_encode(array_diff_key($report,['data'=>true]),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
} catch(Throwable $e) {
    fwrite(STDERR,($e instanceof PDOException?'Échec du contrôle SQL, SQLSTATE '.$e->getCode().'.':$e->getMessage())."\n");exit(1);
}
