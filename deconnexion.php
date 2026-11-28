<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!fs_verify_csrf()){http_response_code(403);exit('Session expirée.');}
 $_SESSION=[];
 $params=session_get_cookie_params();
 setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$params['path'],'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax']);
 session_destroy();fs_redirect('index.php');
}
$pageTitle='Déconnexion';require __DIR__.'/includes/header.php';
?>
<main id="main-content" class="auth-page"><section class="auth-card"><h1><?= fs_text('Se déconnecter') ?></h1><form method="post"><input type="hidden" name="csrf_token" value="<?= fs_e(fs_csrf_token()) ?>"><button class="button button-primary"><?= fs_text('Confirmer la déconnexion') ?></button></form></section></main>
<?php require __DIR__.'/includes/footer.php'; ?>
