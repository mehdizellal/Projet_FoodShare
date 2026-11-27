<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$expectsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
function reservation_error(string $message, int $status = 422): never
{
    global $expectsJson;
    if ($expectsJson) fs_json(['error' => $message], $status);
    fs_flash('error', $message);
    fs_redirect('offres.php');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reservation_error(fs_t('Envoyez votre réservation depuis une offre.'), 405);
if (!fs_verify_csrf()) reservation_error(fs_t('Votre session a expiré. Actualisez la page avant de réserver.'), 403);
$user = fs_current_user();
if ($user === null) {
    if ($expectsJson) fs_json(['error' => fs_t('Connectez-vous avec un compte bénéficiaire pour réserver.'), 'login_url' => fs_url('connexion.php')], 401);
    fs_flash('info', fs_t('Connectez-vous avec un compte bénéficiaire pour réserver une offre.'));
    fs_redirect('connexion.php');
}
if ($user['role'] !== 'beneficiaire') reservation_error(fs_t('Les commandes sont réservées aux comptes bénéficiaires.'), 403);
$database = fs_database();
if ($database === null) reservation_error(fs_database_help(), 503);
$offerId = filter_var($_POST['offre_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantity = filter_var($_POST['quantite'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
if ($offerId === false || $quantity === false) reservation_error(fs_t('Choisissez une offre et une quantité entre 1 et 99.'));
try {
    $database->beginTransaction();
    $statement = $database->prepare('SELECT * FROM offres WHERE id = ? FOR UPDATE');
    $statement->execute([$offerId]);
    $offer = $statement->fetch();
    if (!$offer || $offer['statut'] !== 'active' || $offer['date_disponibilite'] < date('Y-m-d')) {
        $database->rollBack();
        reservation_error(fs_t('Cette offre n’est plus disponible.'), 409);
    }
    if ((int) $offer['quantite_disponible'] < $quantity) {
        $database->rollBack();
        reservation_error(fs_t('La quantité demandée n’est plus disponible.'), 409);
    }
    $total = number_format((float) $offer['prix'] * $quantity, 2, '.', '');
    $statement = $database->prepare("INSERT INTO commandes (beneficiaire_id, offre_id, quantite, montant_total, statut, mode_paiement) VALUES (?, ?, ?, ?, 'confirmee', 'a_la_recuperation')");
    $statement->execute([$user['id'], $offerId, $quantity, $total]);
    $orderId = (int) $database->lastInsertId();
    $statement = $database->prepare('UPDATE offres SET quantite_disponible = quantite_disponible - ? WHERE id = ? AND quantite_disponible >= ?');
    $statement->execute([$quantity, $offerId, $quantity]);
    if ($statement->rowCount() !== 1) throw new RuntimeException('Stock modifié.');
    $database->commit();
    if ($expectsJson) fs_json(['success' => true, 'commande_id' => $orderId, 'remaining_quantity' => (int) $offer['quantite_disponible'] - $quantity, 'redirect' => fs_url('commandes.php')], 201);
    fs_flash('success', fs_t('Votre réservation est confirmée. Retrouvez les informations de retrait dans vos commandes.'));
    fs_redirect('commandes.php');
} catch (Throwable $exception) {
    if ($database->inTransaction()) $database->rollBack();
    reservation_error(fs_t('La réservation n’a pas pu être enregistrée. Aucun stock n’a été retiré. Réessayez.'), 500);
}
