<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';
$user=fsRequireRole('offreur');
try{
 [$from,$to]=fsReportPeriod($_GET);
 $bytes=fsGenerateDonorPdfReport((int)$user['id'],$from,$to);
 header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="FoodShare-rapport.pdf"');
 header('Content-Length: '.strlen($bytes));echo $bytes;
}catch(Throwable $e){http_response_code(422);header('Content-Type: text/plain; charset=utf-8');echo fsPublicError($e);}
