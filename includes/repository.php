<?php
declare(strict_types=1);

function fs_offers(): array
{
    $database = fs_database();
    if ($database === null) {
        return require FOODSHARE_ROOT . '/data/demo-offres.php';
    }
    $statement = $database->query("SELECT o.*, c.nom AS category, c.slug AS category_slug, u.type_offreur AS provider_type FROM offres o JOIN categories c ON c.id = o.categorie_id JOIN users u ON u.id = o.offreur_id WHERE o.statut = 'active' AND o.quantite_disponible > 0 AND o.date_disponibilite >= CURRENT_DATE ORDER BY o.created_at DESC, o.id ASC");
    return array_map(static fn (array $row): array => [
        'id' => (int) $row['id'], 'title' => $row['titre'], 'description' => $row['description'],
        'category' => $row['category'], 'category_slug' => $row['category_slug'], 'image' => $row['image'],
        'price' => (float) $row['prix'], 'quantity' => (int) $row['quantite_disponible'],
        'city' => $row['ville'], 'postal_code' => $row['code_postal'], 'date' => $row['date_disponibilite'],
        'start_time' => substr($row['heure_debut'], 0, 5), 'end_time' => substr($row['heure_fin'], 0, 5),
        'provider_type' => $row['provider_type'], 'latitude' => (float) $row['latitude'],
        'longitude' => (float) $row['longitude'], 'created_at' => $row['created_at'],
    ], $statement->fetchAll());
}

function fs_normalize(string $value): string
{
    $value = str_replace(['-', '’', "'"], ' ', $value);
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    return trim(strtolower($ascii === false ? $value : $ascii));
}

function fs_format_availability(array $offer): string
{
    $today = date('Y-m-d');
    $tomorrow = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
    $label = $offer['date'] === $today ? fs_t("Aujourd'hui") : ($offer['date'] === $tomorrow ? fs_t('Demain') : (new DateTimeImmutable($offer['date']))->format('d/m'));
    $formatTime = static function (string $value): string {
        [$hour, $minute] = explode(':', $value);
        return (int) $hour . 'h' . ($minute === '00' ? '' : $minute);
    };
    return $label . ' ' . $formatTime($offer['start_time']) . ' - ' . $formatTime($offer['end_time']);
}

/** Filtrage commun pour les réponses API et les pages sans JavaScript. */
function fs_filter_offers(array $offers, array $filters = []): array
{
    $terms = preg_split('/\s+/u', fs_normalize((string) ($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $location = fs_normalize(trim((string) ($filters['location'] ?? '')));
    $category = (string) ($filters['category'] ?? '');
    $availability = (array) ($filters['availability'] ?? []);
    $providers = (array) ($filters['provider'] ?? []);
    $today = date('Y-m-d');
    $tomorrow = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
    $daysUntilSunday = (7 - (int) date('w')) % 7;
    $weekEnd = (new DateTimeImmutable('today'))->modify('+' . $daysUntilSunday . ' days')->format('Y-m-d');
    $offers = array_values(array_filter($offers, static function (array $offer) use ($terms, $location, $category, $availability, $providers, $today, $tomorrow, $weekEnd): bool {
        $haystack = fs_normalize(implode(' ', [$offer['title'], $offer['description'], $offer['category'], $offer['category_slug'], $offer['city'], $offer['postal_code']]));
        foreach ($terms as $term) {
            if (!str_contains($haystack, $term)) return false;
        }
        if ($category !== '' && $category !== 'all' && $category !== 'toutes' && $offer['category_slug'] !== $category) return false;
        if ($location !== '' && !str_contains(fs_normalize($offer['city'] . ' ' . $offer['postal_code']), $location)) return false;
        if ($providers !== [] && !in_array($offer['provider_type'], $providers, true)) return false;
        if ($availability !== []) {
            $matches = (in_array('today', $availability, true) && $offer['date'] === $today)
                || (in_array('tomorrow', $availability, true) && $offer['date'] === $tomorrow)
                || (in_array('week', $availability, true) && $offer['date'] >= $today && $offer['date'] <= $weekEnd);
            if (!$matches) return false;
        }
        return true;
    }));
    $latitude = filter_var($filters['lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($filters['lng'] ?? null, FILTER_VALIDATE_FLOAT);
    if (($filters['sort'] ?? '') === 'distance' && $latitude !== false && $longitude !== false && abs($latitude) <= 90 && abs($longitude) <= 180) {
        foreach ($offers as &$offer) {
            $dLat = deg2rad($offer['latitude'] - $latitude);
            $dLng = deg2rad($offer['longitude'] - $longitude);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($latitude)) * cos(deg2rad($offer['latitude'])) * sin($dLng / 2) ** 2;
            $offer['distance'] = round(6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 2);
        }
        unset($offer);
    }
    $sort = (string) ($filters['sort'] ?? 'newest');
    usort($offers, static function (array $a, array $b) use ($sort): int {
        return match ($sort) {
            'oldest' => strcmp($a['created_at'], $b['created_at']) ?: $b['id'] <=> $a['id'],
            'price_asc' => $a['price'] <=> $b['price'] ?: $a['id'] <=> $b['id'],
            'price_desc' => $b['price'] <=> $a['price'] ?: $a['id'] <=> $b['id'],
            'distance' => ($a['distance'] ?? PHP_FLOAT_MAX) <=> ($b['distance'] ?? PHP_FLOAT_MAX) ?: $a['id'] <=> $b['id'],
            default => strcmp($b['created_at'], $a['created_at']) ?: $a['id'] <=> $b['id'],
        };
    });
    return $offers;
}

function fs_favorite_ids(): array
{
    $user = fs_current_user();
    $database = fs_database();
    if ($user === null || $database === null) return [];
    $statement = $database->prepare('SELECT offre_id FROM favoris WHERE user_id = ? ORDER BY created_at DESC');
    $statement->execute([$user['id']]);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

/** Additive profile storage, optional for compatibility with existing databases. */
function fs_profiles_available(): bool {
 $db=fs_database(); if(!$db)return false;
 try {$db->query('SELECT user_id, ville, telephone FROM user_profiles LIMIT 0'); return true;}
 catch(PDOException $e){return false;}
}
function fs_categories(): array {
 $defaults=[''=>'Toutes les catégories','plats-prepares'=>'Plats préparés','boulangerie'=>'Boulangerie','fruits-legumes'=>'Fruits & légumes','produits-laitiers'=>'Produits laitiers','boissons'=>'Boissons','conserves'=>'Conserves','produits-secs'=>'Produits secs','autres'=>'Autres'];
 $db=fs_database();
 if(!$db)return $defaults+['viandes-poissons'=>'Viandes & poissons','epicerie'=>'Épicerie'];
 $categories=[''=>'Toutes les catégories'];
 foreach($db->query('SELECT slug, nom FROM categories ORDER BY nom')->fetchAll() as $row)$categories[$row['slug']]=$row['nom'];
 return $categories;
}
