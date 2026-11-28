<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/bootstrap.php';
try{echo fsExpireReservations()." réservation(s) expirée(s).\n";}
catch(Throwable $e){fwrite(STDERR,fsPublicError($e)."\n");exit(1);}
