<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fs_json(['error' => fs_t('Méthode non autorisée.')], 405);
if (!fs_verify_csrf()) fs_json(['error' => fs_t('Votre session a expiré. Actualisez la page.')], 403);
$user = fs_current_user();
if ($user === null) fs_json(['error' => fs_t('Connectez-vous pour enregistrer vos favoris dans votre compte.')], 401);
$database = fs_database();
if ($database === null) fs_json(['error' => fs_database_help()], 503);
$offerId = filter_var($_POST['offre_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($offerId === false) fs_json(['error' => fs_t('Offre invalide.')], 422);
try {
    $database->beginTransaction();
    // Une ligne utilisateur verrouillée sérialise les bascules simultanées d'un même compte.
    $lock = $database->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $lock->execute([$user['id']]);
    $offer = $database->prepare('SELECT id FROM offres WHERE id = ?');
    $offer->execute([$offerId]);
    if (!$offer->fetchColumn()) {
        $database->rollBack();
        fs_json(['error' => 'Cette offre est introuvable.'], 404);
    }
    $check = $database->prepare('SELECT id FROM favoris WHERE user_id = ? AND offre_id = ?');
    $check->execute([$user['id'], $offerId]);
    $favoriteId = $check->fetchColumn();
    if ($favoriteId) {
        $database->prepare('DELETE FROM favoris WHERE id = ? AND user_id = ?')->execute([$favoriteId, $user['id']]);
    } else {
        $database->prepare('INSERT INTO favoris (user_id, offre_id) VALUES (?, ?)')->execute([$user['id'], $offerId]);
    }
    $database->commit();
    fs_json(['favorite' => !$favoriteId, 'offre_id' => $offerId]);
} catch (PDOException $exception) {
    if ($database->inTransaction()) $database->rollBack();
    fs_json(['error' => 'Le favori n’a pas pu être enregistré. Réessayez.'], 500);
}
