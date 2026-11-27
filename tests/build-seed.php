<?php
declare(strict_types=1);

// Utilitaire CLI pour régénérer les données SQL depuis le catalogue de démonstration.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Europe/Paris');
$offers = require dirname(__DIR__) . '/data/demo-offres.php';
$sql = <<<'SQL'
-- FoodShare · MySQL 5.7+/8 et MariaDB · import via phpMyAdmin ou mysql.
-- L'import crée des tables et insère des données : utiliser une base foodshare neuve.
-- Les créneaux sont calculés à la date de l'import, et non à la génération du fichier.
CREATE DATABASE IF NOT EXISTS foodshare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foodshare;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('beneficiaire','offreur','administrateur') NOT NULL DEFAULT 'beneficiaire',
    type_offreur ENUM('commerce','association','particulier') DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    UNIQUE KEY categories_slug_unique (slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(190) NOT NULL,
    description TEXT NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    offreur_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    prix DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    quantite_disponible INT UNSIGNED NOT NULL DEFAULT 1,
    ville VARCHAR(100) NOT NULL,
    code_postal VARCHAR(10) NOT NULL,
    date_disponibilite DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    statut ENUM('active','retiree','terminee') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT offres_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories(id),
    CONSTRAINT offres_offreur_fk FOREIGN KEY (offreur_id) REFERENCES users(id),
    INDEX offres_disponibilite_idx (statut, date_disponibilite),
    INDEX offres_localisation_idx (code_postal, ville),
    INDEX offres_categorie_idx (categorie_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favoris (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    offre_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY favoris_user_offre_unique (user_id, offre_id),
    CONSTRAINT favoris_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT favoris_offre_fk FOREIGN KEY (offre_id) REFERENCES offres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commandes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    beneficiaire_id INT UNSIGNED NOT NULL,
    offre_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    montant_total DECIMAL(10,2) NOT NULL,
    statut ENUM('confirmee','recuperee','annulee') NOT NULL DEFAULT 'confirmee',
    mode_paiement ENUM('a_la_recuperation') NOT NULL DEFAULT 'a_la_recuperation',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT commandes_beneficiaire_fk FOREIGN KEY (beneficiaire_id) REFERENCES users(id),
    CONSTRAINT commandes_offre_fk FOREIGN KEY (offre_id) REFERENCES offres(id),
    INDEX commandes_beneficiaire_idx (beneficiaire_id, created_at)
) ENGINE=InnoDB;

-- Pas de suppression, pas de remplacement de comptes existants.
-- Une nouvelle importation dans une base déjà initialisée est bloquée par les clés uniques.
START TRANSACTION;

SQL;
$quote = static fn (string $value): string => "'" . str_replace(["\\", "'"], ["\\\\", "''"], $value) . "'";
$beneficiaryHash = password_hash('Partage!2026', PASSWORD_DEFAULT);
$providerHash = password_hash('Offreur!2026', PASSWORD_DEFAULT);
$users = [
    [1, 'Martin', 'Clara', 'clara@foodshare.test', $beneficiaryHash, 'beneficiaire', null],
    [2, 'du quartier', 'Le marché', 'marche@foodshare.test', $providerHash, 'offreur', 'commerce'],
    [3, 'Solidarité Lyon', 'Association', 'association@foodshare.test', $providerHash, 'offreur', 'association'],
    [4, 'Dubois', 'Camille', 'camille@foodshare.test', $providerHash, 'offreur', 'particulier'],
];
foreach ($users as $user) {
    $sql .= 'INSERT INTO users (id,nom,prenom,email,password_hash,role,type_offreur) VALUES (' . implode(',', array_map(static fn ($value) => $value === null ? 'NULL' : (is_int($value) ? (string) $value : $quote($value)), $user)) . ");\n";
}
$categories = ['fruits-legumes' => ['Fruits & légumes', 1], 'boulangerie' => ['Boulangerie', 2], 'produits-laitiers' => ['Produits laitiers', 3], 'plats-prepares' => ['Plats préparés', 4], 'viandes-poissons' => ['Viandes & poissons', 5], 'epicerie' => ['Épicerie', 6], 'boissons' => ['Boissons', 7], 'autres' => ['Autres', 8]];
foreach ($categories as $slug => [$name, $id]) {
    $sql .= 'INSERT INTO categories (id,nom,slug) VALUES (' . $id . ',' . $quote($name) . ',' . $quote($slug) . ");\n";
}
$today = new DateTimeImmutable('today');
foreach ($offers as $offer) {
    $offset = (int) $today->diff(new DateTimeImmutable($offer['date']))->format('%a');
    $providerId = ['commerce' => 2, 'association' => 3, 'particulier' => 4][$offer['provider_type']];
    $values = [
        (string) $offer['id'], $quote($offer['title']), $quote($offer['description']), (string) $categories[$offer['category_slug']][1], (string) $providerId,
        $quote($offer['image']), number_format($offer['price'], 2, '.', ''), (string) $offer['quantity'], $quote($offer['city']), $quote($offer['postal_code']),
        'DATE_ADD(CURRENT_DATE, INTERVAL ' . $offset . ' DAY)', $quote($offer['start_time']), $quote($offer['end_time']),
        (string) $offer['latitude'], (string) $offer['longitude'], "'active'", 'DATE_SUB(NOW(), INTERVAL ' . $offer['id'] . ' MINUTE)',
    ];
    $sql .= 'INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (' . implode(',', $values) . ");\n";
}
$sql .= "\nCOMMIT;\n";
file_put_contents(dirname(__DIR__) . '/database/foodshare.sql', $sql);
echo "database/foodshare.sql régénéré : 24 offres, 8 catégories, 4 comptes de démonstration.\n";
