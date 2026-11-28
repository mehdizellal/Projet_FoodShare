<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('FOODSHARE_DB_PORT')!=='33077'||getenv('FOODSHARE_DB_NAME')!=='foodshare_test')exit(2);
require dirname(__DIR__).'/includes/bootstrap.php';
$when=(float)($argv[3]??0);while(microtime(true)<$when)usleep(1000);
try{$r=fsCreateReservation((int)$argv[1],(int)$argv[2],1);echo json_encode(['ok'=>true]+$r);}
catch(Throwable $e){echo json_encode(['ok'=>false,'error'=>fsPublicError($e),'class'=>get_class($e)]);}
