<?php
declare(strict_types=1);

function fsReportPeriod(array $input): array {
 $year=filter_var($input['year']??date('Y'),FILTER_VALIDATE_INT,['options'=>['min_range'=>2000,'max_range'=>2100]]);
 $month=filter_var($input['month']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>12]]);
 if($year===false||$month===false)throw new InvalidArgumentException('Mois ou année invalide.');
 if(!empty($input['from'])||!empty($input['to'])){
  $from=fsTextInput($input,'from',10);$to=fsTextInput($input,'to',10);
  foreach([$from,$to] as $s){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);if(!$d||$d->format('Y-m-d')!==$s)throw new InvalidArgumentException('Période invalide.');}
  if($from>$to)throw new InvalidArgumentException('Période inversée.');
  return [$from.' 00:00:00',(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d 00:00:00')];
 }
 $from=sprintf('%04d-%02d-01 00:00:00',$year,$month?:1);
 $to=(new DateTimeImmutable($from))->modify($month?'+1 month':'+1 year')->format('Y-m-d H:i:s');
 return [$from,$to];
}
function fsGetDonorStatistics(int $donorId,?string $from=null,?string $to=null): array {
 fsAssertActor($donorId,'offreur');$from??='2000-01-01 00:00:00';$to??='2101-01-01 00:00:00';
 $a=[$donorId,$from,$to];
 $listings=fsOne("SELECT COUNT(*) total,
 COALESCE(SUM(published_at IS NOT NULL),0) published,
 COALESCE(SUM(statut='active' AND quantite_disponible>0 AND date_limite>NOW() AND retrait_fin>NOW() AND disponible_debut<=NOW() AND disponible_fin>NOW()),0) active,
 COALESCE(SUM(statut='expiree' OR (statut='active' AND (date_limite<=NOW() OR retrait_fin<=NOW() OR disponible_fin<=NOW()))),0) expired,
 COALESCE(SUM(NOT EXISTS(SELECT 1 FROM fs_commandes c WHERE c.offre_id=fs_offres.id)),0) without_reservation,
 COALESCE(SUM(EXISTS(SELECT 1 FROM fs_commandes c WHERE c.offre_id=fs_offres.id)),0) with_reservation
 FROM fs_offres WHERE offreur_id=? AND created_at>=? AND created_at<?",$a);
 $orders=fsOne("SELECT COUNT(*) total,COALESCE(SUM(c.statut='en_attente'),0) pending,COALESCE(SUM(c.statut='confirmee'),0) confirmed,
 COALESCE(SUM(c.statut='recuperee'),0) picked,COUNT(DISTINCT CASE WHEN c.statut='recuperee' THEN c.beneficiaire_id END) beneficiaries
 FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE o.offreur_id=? AND c.created_at>=? AND c.created_at<?",$a);
 $views=fsOne('SELECT COUNT(*) total,COALESCE(SUM(v.beneficiaire),0) members FROM fs_listing_views v JOIN fs_offres o ON o.id=v.offre_id WHERE o.offreur_id=? AND v.jour>=DATE(?) AND v.jour<DATE(?)',$a);
 $rating=fsOne('SELECT AVG(note) average,COUNT(*) total FROM fs_reviews WHERE donor_id=? AND created_at>=? AND created_at<?',$a);
 $units=fsRows("SELECT c.unite,SUM(c.quantite) quantite FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE o.offreur_id=? AND c.statut='recuperee' AND c.retiree_at>=? AND c.retiree_at<? GROUP BY c.unite",$a);
 $monthly=fsRows("SELECT DATE_FORMAT(published_at,'%Y-%m') label,COUNT(*) value FROM fs_offres WHERE offreur_id=? AND published_at>=? AND published_at<? GROUP BY label ORDER BY label",$a);
 $statuses=fsRows("SELECT c.statut label,COUNT(*) value FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE o.offreur_id=? AND c.created_at>=? AND c.created_at<? GROUP BY c.statut",$a);
 $top=fsRows("SELECT o.titre label,COUNT(*) value FROM fs_listing_views v JOIN fs_offres o ON o.id=v.offre_id WHERE o.offreur_id=? AND v.jour>=DATE(?) AND v.jour<DATE(?) GROUP BY o.id,o.titre ORDER BY value DESC LIMIT 8",$a);
 $categories=fsRows("SELECT cat.nom label,COUNT(*) value FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id JOIN categories cat ON cat.id=o.categorie_id WHERE o.offreur_id=? AND c.created_at>=? AND c.created_at<? AND c.statut IN ('en_attente','confirmee','recuperee') GROUP BY cat.id,cat.nom ORDER BY value DESC",$a);
 $impact=fsRows("SELECT DATE_FORMAT(c.retiree_at,'%Y-%m') label,c.unite,SUM(c.quantite) value FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE o.offreur_id=? AND c.statut='recuperee' AND c.retiree_at>=? AND c.retiree_at<? GROUP BY label,c.unite ORDER BY label",$a);
 $listings['published']=(int)fsOne('SELECT COUNT(*) n FROM fs_offres WHERE offreur_id=? AND published_at>=? AND published_at<?',$a)['n'];
 $completed=fsOne("SELECT COUNT(*) n,COUNT(DISTINCT c.beneficiaire_id) beneficiaries FROM fs_commandes c JOIN fs_offres o ON o.id=c.offre_id WHERE o.offreur_id=? AND c.statut='recuperee' AND c.retiree_at>=? AND c.retiree_at<?",$a);
 $orders['picked']=(int)$completed['n'];$orders['beneficiaries']=(int)$completed['beneficiaries'];
 $profile=fsOne('SELECT p.verification,u.type_offreur FROM fs_donor_profiles p JOIN fs_users u ON u.id=p.user_id WHERE p.user_id=?',[$donorId]);
 if(!$profile||($profile['type_offreur']!=='particulier'&&$profile['verification']!=='verifie'))$listings['active']=0;
 return compact('listings','orders','views','rating','units','monthly','statuses','top','categories','impact','from','to');
}
function fsGenerateDonorPdfReport(int $donorId,string $from,string $to): string {
 fsAssertActor($donorId,'offreur');
 $autoload=FOODSHARE_ROOT.'/vendor/autoload.php';
 if(!is_file($autoload))throw new DomainException('Le rapport PDF nécessite composer install.');
 require_once $autoload;
 $stats=fsGetDonorStatistics($donorId,$from,$to);
 $profile=fsOne('SELECT nom_public FROM fs_donor_profiles WHERE user_id=?',[$donorId]);
 $logo='data:image/svg+xml;base64,'.base64_encode(file_get_contents(FOODSHARE_ROOT.'/assets/images/logo.svg'));
 $html='<html><meta charset="utf-8"><style>body{font-family:DejaVu Sans;font-size:11px;color:#164b35}h1{font-size:24px}table{width:100%;border-collapse:collapse;margin-bottom:20px}td,th{padding:8px;border:1px solid #dce5db;text-align:left}img{width:58px}</style><body><img src="'.$logo.'"><h1>FoodShare — Rapport du donneur</h1><h2>'.fs_e($profile['nom_public']??'').'</h2><p>Du '.fs_e(substr($from,0,10)).' au '.fs_e((new DateTimeImmutable($to))->modify('-1 day')->format('Y-m-d')).'</p><table>';
 foreach(['Annonces publiées'=>$stats['listings']['published'],'Réservations'=>$stats['orders']['total'],'Retraits confirmés'=>$stats['orders']['picked'],'Bénéficiaires ayant retiré'=>$stats['orders']['beneficiaries'],'Consultations dédupliquées'=>$stats['views']['total'],'Note moyenne'=>$stats['rating']['average']===null?'Aucun avis':number_format((float)$stats['rating']['average'],2).'/5'] as $k=>$v)$html.='<tr><td>'.fs_e($k).'</td><td>'.fs_e($v).'</td></tr>';
 $html.='</table><h2>Quantités réellement redistribuées</h2><p>';
 foreach($stats['units'] as $u)$html.=fs_e($u['quantite'].' '.$u['unite']).' ; ';
 $html.='</p>';
 foreach(['monthly'=>'Évolution des publications','categories'=>'Catégories demandées','impact'=>'Impact par mois et unité'] as $key=>$title){
  $html.='<h2>'.fs_e($title).'</h2><table><tr><th>Période / catégorie</th><th>Total</th></tr>';
  foreach($stats[$key] as $r)$html.='<tr><td>'.fs_e($r['label']).'</td><td>'.fs_e($r['value'].' '.($r['unite']??'')).'</td></tr>';
  $html.='</table>';
 }
 $html.='<p>Ces données proviennent des enregistrements MySQL du donneur. Les unités alimentaires sont comptabilisées séparément. Réservations comptées par date de création, retraits par date de remise.</p></body></html>';
 $cache=FOODSHARE_ROOT.'/storage/dompdf';if(!is_dir($cache))mkdir($cache,0750,true);
 $options=new Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('chroot',FOODSHARE_ROOT.'/assets');
 $options->set('tempDir',$cache);$options->set('fontCache',$cache);
 $pdf=new Dompdf\Dompdf($options);$pdf->loadHtml($html,'UTF-8');$pdf->setPaper('A4');$pdf->render();return $pdf->output();
}
function fsValidateProfessional(int $adminId,int $donorId,string $decision,string $reason): void {
 fsAssertActor($adminId,'administrateur');
 if(!in_array($decision,['verifie','refuse'],true)||mb_strlen($reason)>500||($decision==='refuse'&&trim($reason)===''))throw new InvalidArgumentException('Décision ou motif invalide.');
 fsTransaction(function()use($adminId,$donorId,$decision,$reason): void {
  $p=fsOne("SELECT p.* FROM fs_donor_profiles p JOIN fs_users u ON u.id=p.user_id WHERE p.user_id=? AND u.type_offreur<>'particulier' FOR UPDATE",[$donorId]);
  if(!$p||!$p['justificatif'])throw new DomainException('Profil ou justificatif absent.');
  fsExec('UPDATE business_profiles SET statut_validation=?,motif=?,date_validation=NOW() WHERE user_id=?',[$decision==='verifie'?'valide':'rejete',$reason,$donorId]);
  fsExec('INSERT INTO verification_history(donor_id,admin_id,decision,motif) VALUES(?,?,?,?)',[$donorId,$adminId,$decision,$reason]);
  fsNotify($donorId,'Vérification professionnelle : '.$decision.($reason?' — '.$reason:''));
 });
}
