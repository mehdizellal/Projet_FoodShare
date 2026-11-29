<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/space-ui.php';
$user=fsRequireRole('offreur');fsDonorProfile($user);$errors=[];
try{[$from,$to]=fsReportPeriod($_GET);}catch(Throwable $e){$errors[]=fsPublicError($e);[$from,$to]=fsReportPeriod([]);}
$stats=fsGetDonorStatistics((int)$user['id'],$from,$to);
fsPageStart('Mes statistiques','statistiques');require __DIR__.'/includes/member-presentation.php';fsErrors($errors);
?>
<form method="get" class="space-form space-card member-period-form"><div class="form-row">
<?php fsField('Année','year',is_scalar($_GET['year']??null)?$_GET['year']:date('Y'),'number',true,'min="2000" max="2100"');fsSelect('Mois (0 : année entière)','month',$_GET['month']??0,[0=>'Année entière',1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre']); ?>
</div><details><summary><?= fs_text('Ou choisir une plage de dates') ?></summary><div class="form-row"><?php fsField('Du','from',is_string($_GET['from']??null)?$_GET['from']:'','date',false);fsField('Au','to',is_string($_GET['to']??null)?$_GET['to']:'','date',false); ?></div></details><button class="button button-primary"><?= fs_text('Actualiser') ?></button></form>
<p><?= fs_e(substr($from,0,10).' → '.(new DateTimeImmutable($to))->modify('-1 day')->format('Y-m-d')) ?></p><a class="button button-outline member-report-link" href="<?= fs_e(fs_url('rapport.php?'.http_build_query(['from'=>substr($from,0,10),'to'=>(new DateTimeImmutable($to))->modify('-1 day')->format('Y-m-d')]))) ?>"><?= fs_text('Télécharger mon rapport PDF') ?></a>
<?php require __DIR__.'/includes/stats-panel.php';fsPageEnd(); ?>
