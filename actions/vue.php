<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')fs_json(['error'=>'Méthode non autorisée.'],405);
if(!fs_verify_csrf())fs_json(['error'=>'Session expirée.'],403);
try{fsRecordView((int)($_POST['offre_id']??0));fs_json(['success'=>true]);}
catch(Throwable $e){fs_json(['error'=>fsPublicError($e)],503);}
