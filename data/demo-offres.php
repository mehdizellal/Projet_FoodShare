<?php
declare(strict_types=1);

/** Catalogue autonome, également repris dans database/foodshare.sql. */
$rows = [
    [1, 'Panier de légumes variés', 'Un panier de carottes, tomates, salades et poivrons frais. Environ 3 kg de légumes à cuisiner.', 'fruits-legumes', 'Fruits & légumes', 'legumes', 3.50, 12, 'Lyon', '69003', 0, '17:00', '19:00', 'commerce', 45.7597, 4.8550],
    [2, 'Pains et viennoiseries du jour', 'Baguettes artisanales, pains de campagne et viennoiseries préparés ce matin.', 'boulangerie', 'Boulangerie', 'pains', 2.00, 8, 'Lyon', '69002', 0, '18:00', '20:00', 'commerce', 45.7480, 4.8270],
    [3, 'Repas cuisinés (assortiment)', 'Un assortiment de plats cuisinés avec légumes et accompagnements. Allergènes à vérifier auprès de l’offreur.', 'plats-prepares', 'Plats préparés', 'repas', 0.00, 15, 'Villeurbanne', '69100', 0, '12:00', '14:00', 'association', 45.7719, 4.8902],
    [4, 'Yaourts et laitages', 'Un lot de yaourts nature, de lait et de produits laitiers frais. À conserver au réfrigérateur.', 'produits-laitiers', 'Produits laitiers', 'laitages', 1.50, 10, 'Lyon', '69007', 1, '10:00', '12:00', 'commerce', 45.7360, 4.8371],
    [5, 'Fruits de saison', 'Un panier de pommes, bananes, oranges et fruits de saison mûrs, prêts à être dégustés.', 'fruits-legumes', 'Fruits & légumes', 'fruits', 0.00, 6, 'Écully', '69130', 0, '16:00', '18:00', 'particulier', 45.7750, 4.7789],
    [6, 'Produits d’épicerie variés', 'Pâtes, bocaux et conserves non ouverts, avec dates et emballages vérifiés.', 'epicerie', 'Épicerie', 'epicerie', 0.00, 20, 'Tassin-la-Demi-Lune', '69160', 1, '14:00', '18:00', 'association', 45.7611, 4.7750],
    [7, 'Corbeille de pommes et poires', 'Deux kilos de pommes et poires de producteurs locaux, idéales pour les compotes.', 'fruits-legumes', 'Fruits & légumes', 'fruits', 2.50, 9, 'Lyon', '69004', 2, '16:00', '19:00', 'commerce', 45.7775, 4.8278],
    [8, 'Baguettes de tradition', 'Un lot de trois baguettes artisanales du jour, à partager ou à congeler.', 'boulangerie', 'Boulangerie', 'pains', 1.00, 14, 'Villeurbanne', '69100', 1, '18:00', '20:00', 'commerce', 45.7700, 4.8800],
    [9, 'Fromages et desserts lactés', 'Un assortiment de fromages et desserts lactés, dans le respect de la chaîne du froid.', 'produits-laitiers', 'Produits laitiers', 'laitages', 3.00, 7, 'Caluire-et-Cuire', '69300', 2, '11:00', '13:00', 'commerce', 45.7971, 4.8421],
    [10, 'Couscous aux légumes', 'Un plat végétarien cuisiné ce matin avec semoule et légumes de saison.', 'plats-prepares', 'Plats préparés', 'repas', 0.00, 18, 'Lyon', '69008', 0, '18:00', '20:00', 'association', 45.7336, 4.8690],
    [11, 'Filets de poisson frais', 'Deux portions de poisson frais à cuisiner aujourd’hui. Transport dans un sac isotherme demandé.', 'viandes-poissons', 'Viandes & poissons', 'repas', 4.00, 5, 'Oullins', '69600', 1, '16:00', '18:00', 'commerce', 45.7143, 4.8078],
    [12, 'Pâtes et conserves solidaires', 'Des produits secs et conserves pour préparer plusieurs repas en famille.', 'epicerie', 'Épicerie', 'epicerie', 0.00, 25, 'Bron', '69500', 3, '14:00', '17:00', 'association', 45.7386, 4.9130],
    [13, 'Jus de fruits et boissons', 'Un lot de jus de fruits et boissons sans alcool, bouteilles scellées.', 'boissons', 'Boissons', 'fruits', 1.50, 16, 'Lyon', '69006', 1, '15:00', '18:00', 'commerce', 45.7719, 4.8528],
    [14, 'Panier surprise du marché', 'Un assortiment surprise de produits frais disponibles à la fin du marché.', 'autres', 'Autres', 'legumes', 3.00, 11, 'Sainte-Foy-lès-Lyon', '69110', 2, '12:00', '14:00', 'commerce', 45.7361, 4.7963],
    [15, 'Croissants et pains au chocolat', 'Six viennoiseries artisanales pour un petit-déjeuner ou un goûter partagé.', 'boulangerie', 'Boulangerie', 'pains', 2.50, 8, 'Lyon', '69009', 0, '17:00', '19:00', 'commerce', 45.7808, 4.8043],
    [16, 'Légumes pour une soupe maison', 'Courgettes, pommes de terre, carottes et poireaux pour une soupe généreuse.', 'fruits-legumes', 'Fruits & légumes', 'legumes', 0.00, 4, 'Dardilly', '69570', 4, '17:00', '19:00', 'particulier', 45.8066, 4.7530],
    [17, 'Salades et bowls du jour', 'Des salades complètes avec céréales et légumes, préparées en cuisine ce matin.', 'plats-prepares', 'Plats préparés', 'repas', 3.50, 9, 'Lyon', '69003', 1, '13:00', '15:00', 'commerce', 45.7600, 4.8590],
    [18, 'Lot de yaourts nature', 'Huit yaourts nature en pots, à récupérer avec un sac isotherme.', 'produits-laitiers', 'Produits laitiers', 'laitages', 0.00, 6, 'Vénissieux', '69200', 3, '10:00', '12:00', 'association', 45.6978, 4.8854],
    [19, 'Riz, lentilles et pois chiches', 'Un panier de produits secs riches en protéines végétales, emballages non ouverts.', 'epicerie', 'Épicerie', 'epicerie', 2.00, 13, 'Lyon', '69005', 2, '15:00', '18:00', 'commerce', 45.7580, 4.8000],
    [20, 'Poulet rôti et accompagnement', 'Une portion de poulet rôti et de légumes. À consommer rapidement, informations sur place.', 'viandes-poissons', 'Viandes & poissons', 'repas', 4.50, 4, 'Meyzieu', '69330', 0, '18:00', '20:00', 'commerce', 45.7661, 5.0028],
    [21, 'Smoothies aux fruits frais', 'Des bouteilles de smoothies préparés le jour même, sans sucre ajouté.', 'boissons', 'Boissons', 'fruits', 2.00, 10, 'Villeurbanne', '69100', 2, '16:00', '18:00', 'commerce', 45.7740, 4.8860],
    [22, 'Panier solidaire familial', 'Un assortiment de fruits, de légumes et de produits secs pour une famille.', 'autres', 'Autres', 'legumes', 0.00, 7, 'Décines-Charpieu', '69150', 5, '14:00', '17:00', 'association', 45.7691, 4.9597],
    [23, 'Oranges et bananes à partager', 'Des fruits mûrs de notre panier de la semaine, à partager entre voisins.', 'fruits-legumes', 'Fruits & légumes', 'fruits', 0.00, 3, 'Lyon', '69001', 1, '17:00', '19:00', 'particulier', 45.7690, 4.8300],
    [24, 'Pain de campagne et brioche', 'Un pain de campagne et une brioche artisanale, cuits aujourd’hui.', 'boulangerie', 'Boulangerie', 'pains', 1.80, 6, 'Saint-Priest', '69800', 6, '17:00', '19:00', 'commerce', 45.6965, 4.9439],
];

$today = new DateTimeImmutable('today');
$now = new DateTimeImmutable('now');
return array_map(static function (array $row) use ($today, $now): array {
    [$id, $title, $description, $slug, $category, $image, $price, $quantity, $city, $postalCode, $offset, $startTime, $endTime, $providerType, $latitude, $longitude] = $row;
    return [
        'id' => $id, 'title' => $title, 'description' => $description,
        'category_slug' => $slug, 'category' => $category,
        'image' => 'assets/images/' . $image . '.jpg',
        'price' => $price, 'quantity' => $quantity, 'city' => $city,
        'postal_code' => $postalCode, 'date' => $today->modify('+' . $offset . ' days')->format('Y-m-d'),
        'start_time' => $startTime, 'end_time' => $endTime,
        'provider_type' => $providerType, 'latitude' => $latitude, 'longitude' => $longitude,
        'created_at' => $now->modify('-' . $id . ' minutes')->format('Y-m-d H:i:s'),
    ];
}, $rows);
