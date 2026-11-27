<?php
declare(strict_types=1);

/** Tests HTTP réels, réservés à une instance MariaDB de test isolée sur 33077. */
if (PHP_SAPI !== 'cli' || getenv('FOODSHARE_TEST_DATABASE') !== 'isolated-33077') {
    if (PHP_SAPI !== 'cli') http_response_code(404);
    exit("Pour les tests uniquement : FOODSHARE_TEST_DATABASE=isolated-33077. Nécessite une base foodshare initialisée sur le port 33077 et PHP sur 8089.\n");
}
$database = new PDO('mysql:host=127.0.0.1;port=33077;dbname=foodshare;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$baseUrl = 'http://127.0.0.1:8089/';
$cookieFiles = [];
$checks = 0;
$createdIds = [];
$reservedQuantity = 0;

function assertion(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}

function browser(): string
{
    global $cookieFiles;
    $path = tempnam(sys_get_temp_dir(), 'foodshare-http-');
    $cookieFiles[] = $path;
    return $path;
}

function request(string $cookie, string $path, ?array $form = null, bool $json = false): array
{
    global $baseUrl;
    $curl = curl_init($baseUrl . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => false, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]);
    if ($form !== null) curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($form)]);
    if ($json) curl_setopt($curl, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    return ['status' => $status, 'body' => $body, 'json' => $json ? json_decode($body, true, 512, JSON_THROW_ON_ERROR) : null];
}

function csrf(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $html, $matches)) throw new RuntimeException('Jeton CSRF absent de la page.');
    return $matches[1];
}

try {
    assertion((int) $database->query('SELECT COUNT(*) FROM offres')->fetchColumn() === 24, 'Import : 24 offres attendues.');
    assertion((int) $database->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 8, 'Import : 8 catégories attendues.');
    $visitor = browser();
    $search = request($visitor, 'actions/rechercher_offres.php?q=epicerie', null, true);
    assertion($search['status'] === 200 && $search['json']['total'] > 0 && $search['json']['demo'] === false, 'Recherche dans MySQL.');
    $private = request($visitor, 'database/foodshare.sql');
    assertion($private['status'] === 403, 'Le fichier SQL privé est protégé par le routeur.');
    $login = request($visitor, 'connexion.php');
    $visitorToken = csrf($login['body']);
    $reserve = request($visitor, 'actions/reserver.php', ['csrf_token' => $visitorToken, 'offre_id' => 1, 'quantite' => 1], true);
    assertion($reserve['status'] === 401, 'Un visiteur ne peut pas réserver.');
    $beforeCount = (int) $database->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $roleAttack = request($visitor, 'inscription.php', ['csrf_token' => $visitorToken, 'prenom' => 'Test', 'nom' => 'Admin', 'email' => 'admin-attempt@example.test', 'password' => 'Password!2026', 'password_confirmation' => 'Password!2026', 'role' => 'administrateur', 'accept_conditions' => '1']);
    assertion($roleAttack['status'] === 200 && (int) $database->query('SELECT COUNT(*) FROM users')->fetchColumn() === $beforeCount, 'L’inscription administrateur est rejetée.');
    $userEmail = 'test-' . bin2hex(random_bytes(6)) . '@example.test';
    $newUser = request($visitor, 'inscription.php', ['csrf_token' => $visitorToken, 'prenom' => 'Alice', 'nom' => '<Test>', 'email' => $userEmail, 'password' => 'Password!2026', 'password_confirmation' => 'Password!2026', 'role' => 'beneficiaire', 'type_offreur' => 'commerce', 'accept_conditions' => '1']);
    assertion($newUser['status'] === 303, 'L’inscription valide ouvre une session et redirige.');
    $find = $database->prepare('SELECT * FROM users WHERE email = ?');
    $find->execute([$userEmail]);
    $registered = $find->fetch();
    $createdIds[] = (int) $registered['id'];
    assertion($registered['role'] === 'beneficiaire' && $registered['password_hash'] !== 'Password!2026' && password_verify('Password!2026', $registered['password_hash']), 'Le mot de passe est correctement haché.');
    $catalogue = request($visitor, 'offres.php');
    assertion($catalogue['status'] === 200 && str_contains($catalogue['body'], 'Alice'), 'La session authentifiée est conservée.');
    $token = csrf($catalogue['body']);
    assertion($token !== $visitorToken, 'Le jeton CSRF change après authentification.');
    $forbiddenFavorite = request($visitor, 'actions/toggle_favori.php', ['csrf_token' => 'bad', 'offre_id' => 1], true);
    assertion($forbiddenFavorite['status'] === 403, 'Une écriture sans jeton CSRF valide est rejetée.');
    $favorite = request($visitor, 'actions/toggle_favori.php', ['csrf_token' => $token, 'offre_id' => 1], true);
    assertion($favorite['status'] === 200 && $favorite['json']['favorite'] === true, 'Le favori est ajouté en base.');
    $favorite = request($visitor, 'actions/toggle_favori.php', ['csrf_token' => $token, 'offre_id' => 1], true);
    assertion($favorite['status'] === 200 && $favorite['json']['favorite'] === false, 'Le favori est retiré de la base.');
    $initialQuantity = (int) $database->query('SELECT quantite_disponible FROM offres WHERE id = 1')->fetchColumn();
    $reserve = request($visitor, 'actions/reserver.php', ['csrf_token' => $token, 'offre_id' => 1, 'quantite' => 99], true);
    assertion($reserve['status'] === 409 && (int) $database->query('SELECT quantite_disponible FROM offres WHERE id = 1')->fetchColumn() === $initialQuantity, 'Un stock insuffisant rejette la commande sans modifier le stock.');
    $reserve = request($visitor, 'actions/reserver.php', ['csrf_token' => $token, 'offre_id' => 1, 'quantite' => 2], true);
    assertion($reserve['status'] === 201 && $reserve['json']['remaining_quantity'] === $initialQuantity - 2, 'La réservation retire exactement deux unités du stock.');
    $reservedQuantity = 2;
    $order = $database->prepare('SELECT * FROM commandes WHERE beneficiaire_id = ?');
    $order->execute([$registered['id']]);
    $orderRow = $order->fetch();
    assertion((int) $orderRow['quantite'] === 2 && (float) $orderRow['montant_total'] === 7.0 && $orderRow['mode_paiement'] === 'a_la_recuperation', 'La commande stocke la quantité, le total et le règlement au retrait.');
    $orders = request($visitor, 'commandes.php');
    assertion($orders['status'] === 200 && str_contains($orders['body'], 'Panier de légumes variés'), 'Le bénéficiaire retrouve sa commande.');
    $favorite = request($visitor, 'actions/toggle_favori.php', ['csrf_token' => $token, 'offre_id' => 2], true);
    assertion($favorite['status'] === 200, 'Le jeton CSRF reste valide après une réservation AJAX.');
    $offreur = browser();
    $offreurLogin = request($offreur, 'connexion.php');
    $offreurLogin = request($offreur, 'connexion.php', ['csrf_token' => csrf($offreurLogin['body']), 'email' => 'marche@foodshare.test', 'password' => 'Offreur!2026']);
    assertion($offreurLogin['status'] === 303, 'Un offreur peut se connecter.');
    $offreurPage = request($offreur, 'offres.php');
    $offreurReserve = request($offreur, 'actions/reserver.php', ['csrf_token' => csrf($offreurPage['body']), 'offre_id' => 1, 'quantite' => 1], true);
    assertion($offreurReserve['status'] === 403, 'Un offreur ne peut pas commander.');
    $logout = request($visitor, 'deconnexion.php', ['csrf_token' => $token]);
    assertion($logout['status'] === 303, 'La déconnexion POST fonctionne.');
    $orderAfterLogout = request($visitor, 'commandes.php');
    assertion($orderAfterLogout['status'] === 303, 'Les commandes ne sont plus accessibles après déconnexion.');
    $newSession = request($visitor, 'connexion.php');
    $loginAgain = request($visitor, 'connexion.php', ['csrf_token' => csrf($newSession['body']), 'email' => $userEmail, 'password' => 'Password!2026']);
    assertion($loginAgain['status'] === 303, 'Le nouveau compte peut se reconnecter avec password_verify.');
    echo "$checks vérifications HTTP/MySQL réussies.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'ÉCHEC : ' . $error->getMessage() . "\n");
    exit(1);
} finally {
    foreach ($createdIds as $userId) {
        $database->prepare('DELETE FROM commandes WHERE beneficiaire_id = ?')->execute([$userId]);
        $database->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }
    if ($reservedQuantity > 0) $database->prepare('UPDATE offres SET quantite_disponible = quantite_disponible + ? WHERE id = 1')->execute([$reservedQuantity]);
    foreach ($cookieFiles as $path) if (is_file($path)) unlink($path);
}
