<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) { fwrite(STDERR, "ÉCHEC : $message\n"); exit(1); }
    $checks++;
}
$offers = require FOODSHARE_ROOT . '/data/demo-offres.php';
check(count($offers) === 24, 'Le catalogue contient exactement 24 offres.');
check(count(array_unique(array_column($offers, 'id'))) === 24, 'Chaque offre possède un identifiant unique.');
$sorted = fs_filter_offers($offers);
check(array_column(array_slice($sorted, 0, 6), 'id') === [1, 2, 3, 4, 5, 6], 'Les six cartes de référence sont affichées dans l’ordre.');
check(count(fs_filter_offers($offers, ['q' => 'epicerie'])) > 0, 'La recherche ignore les accents.');
check(array_column(fs_filter_offers($offers, ['q' => 'LYON légumes', 'category' => 'fruits-legumes', 'location' => '69003']), 'id') === [1], 'Les mots-clés peuvent apparaître dans des champs distincts et dans un ordre différent.');
check(array_column(fs_filter_offers($offers, ['q' => "d'epicerie", 'location' => 'Tassin la Demi Lune']), 'id') === [6], 'La recherche normalise les apostrophes et les traits d’union.');
$filtered = fs_filter_offers($offers, ['category' => 'fruits-legumes', 'location' => '69003', 'availability' => ['today'], 'provider' => ['commerce']]);
check(array_column($filtered, 'id') === [1], 'Les quatre filtres peuvent être combinés.');
check(fs_filter_offers($offers, ['location' => 'inconnue']) === [], 'Une recherche sans résultat retourne une liste vide.');
$tomorrow = fs_filter_offers($offers, ['availability' => ['tomorrow']]);
check(count($tomorrow) > 0 && count(array_filter($tomorrow, static fn ($offer) => $offer['date'] !== date('Y-m-d', strtotime('tomorrow')))) === 0, 'La disponibilité demain est exacte.');
$weekOffers = [
    array_replace($offers[0], ['id' => 901, 'date' => (new DateTimeImmutable('sunday this week'))->format('Y-m-d')]),
    array_replace($offers[0], ['id' => 902, 'date' => (new DateTimeImmutable('monday next week'))->format('Y-m-d')]),
    array_replace($offers[0], ['id' => 903, 'date' => date('Y-m-d')]),
];
$weekIds = array_column(fs_filter_offers($weekOffers, ['availability' => ['week']]), 'id');
sort($weekIds);
check($weekIds === [901, 903], 'Cette semaine inclut aujourd’hui et dimanche, mais exclut le lundi suivant.');
$tiedOffers = [array_replace($offers[0], ['id' => 11]), array_replace($offers[0], ['id' => 12])];
check(array_column(fs_filter_offers($tiedOffers, ['sort' => 'oldest']), 'id') === [12, 11], 'Le tri plus anciennes suit le même ordre que le navigateur en cas de dates identiques.');
$cheap = fs_filter_offers($offers, ['sort' => 'price_asc']);
check($cheap[0]['price'] === 0.0 && $cheap[count($cheap) - 1]['price'] === 4.5, 'Le tri des prix fonctionne.');
$near = fs_filter_offers($offers, ['sort' => 'distance', 'lat' => '45.7597', 'lng' => '4.8550']);
check($near[0]['id'] === 1 && $near[0]['distance'] === 0.0, 'Le calcul de proximité utilise les coordonnées.');
check(fs_format_availability($offers[0]) === "Aujourd'hui 17h - 19h", 'Le créneau de retrait est correctement formaté.');
check(fs_e('<script>') === '&lt;script&gt;', 'Le texte HTML est échappé.');
$_POST['csrf_token'] = fs_csrf_token();
check(fs_verify_csrf(), 'Un jeton CSRF valide est accepté.');
$_POST['csrf_token'] = 'invalid';
check(!fs_verify_csrf(), 'Un jeton CSRF invalide est rejeté.');
check(fs_current_user() === null, 'Un visiteur ne possède pas de compte implicite.');
$_SERVER['SCRIPT_NAME'] = '/FoodShare/actions/rechercher_offres.php';
check(fs_url('offres.php') === '/FoodShare/offres.php', 'Les URLs fonctionnent dans un sous-dossier XAMPP.');
echo "$checks vérifications backend réussies.\n";
