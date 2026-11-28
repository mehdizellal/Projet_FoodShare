<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
if (!fs_verify_csrf()) { http_response_code(403); exit(fs_t('Votre session a expiré. Réessayez.')); }
$language = $_POST['language'] ?? '';
if (!is_string($language) || !in_array($language, ['fr','en','ar'], true)) { http_response_code(422); exit; }
$_SESSION['language'] = $language;
setcookie('foodshare_language', $language, ['expires'=>time()+31536000,'path'=>fs_url(),'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
$allowed = ['index.php','offres.php','a-propos.php','comment-ca-marche.php','connexion.php','inscription.php','commandes.php','contact.php','conditions.php','confidentialite.php','sources.php','status.php','equipe.php','donneur.php','beneficiaire.php','annonces.php','annonce.php','profil-donneur.php','reservations-donneur.php','statistiques.php','favoris.php','carte.php','profil.php','admin.php'];
$return = $_POST['return'] ?? '';
fs_redirect(is_string($return) && in_array($return, $allowed, true) ? $return : 'index.php');
