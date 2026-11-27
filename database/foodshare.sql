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
INSERT INTO users (id,nom,prenom,email,password_hash,role,type_offreur) VALUES (1,'Martin','Clara','clara@foodshare.test','$2y$10$qV3ZvOEHt6EavpC/MGPxB.WS6wnezRoPtvyml9AoMw0ZIkCMaFObq','beneficiaire',NULL);
INSERT INTO users (id,nom,prenom,email,password_hash,role,type_offreur) VALUES (2,'du quartier','Le marché','marche@foodshare.test','$2y$10$.8Xn2FSgUmFaHBb9PxbbwOAlkI5rMpMHABIzGzDSRGtXQ5b2HZnrW','offreur','commerce');
INSERT INTO users (id,nom,prenom,email,password_hash,role,type_offreur) VALUES (3,'Solidarité Lyon','Association','association@foodshare.test','$2y$10$.8Xn2FSgUmFaHBb9PxbbwOAlkI5rMpMHABIzGzDSRGtXQ5b2HZnrW','offreur','association');
INSERT INTO users (id,nom,prenom,email,password_hash,role,type_offreur) VALUES (4,'Dubois','Camille','camille@foodshare.test','$2y$10$.8Xn2FSgUmFaHBb9PxbbwOAlkI5rMpMHABIzGzDSRGtXQ5b2HZnrW','offreur','particulier');
INSERT INTO categories (id,nom,slug) VALUES (1,'Fruits & légumes','fruits-legumes');
INSERT INTO categories (id,nom,slug) VALUES (2,'Boulangerie','boulangerie');
INSERT INTO categories (id,nom,slug) VALUES (3,'Produits laitiers','produits-laitiers');
INSERT INTO categories (id,nom,slug) VALUES (4,'Plats préparés','plats-prepares');
INSERT INTO categories (id,nom,slug) VALUES (5,'Viandes & poissons','viandes-poissons');
INSERT INTO categories (id,nom,slug) VALUES (6,'Épicerie','epicerie');
INSERT INTO categories (id,nom,slug) VALUES (7,'Boissons','boissons');
INSERT INTO categories (id,nom,slug) VALUES (8,'Autres','autres');
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (1,'Panier de légumes variés','Un panier de carottes, tomates, salades et poivrons frais. Environ 3 kg de légumes à cuisiner.',1,2,'assets/images/legumes.jpg',3.50,12,'Lyon','69003',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'17:00','19:00',45.7597,4.855,'active',DATE_SUB(NOW(), INTERVAL 1 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (2,'Pains et viennoiseries du jour','Baguettes artisanales, pains de campagne et viennoiseries préparés ce matin.',2,2,'assets/images/pains.jpg',2.00,8,'Lyon','69002',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'18:00','20:00',45.748,4.827,'active',DATE_SUB(NOW(), INTERVAL 2 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (3,'Repas cuisinés (assortiment)','Un assortiment de plats cuisinés avec légumes et accompagnements. Allergènes à vérifier auprès de l’offreur.',4,3,'assets/images/repas.jpg',0.00,15,'Villeurbanne','69100',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'12:00','14:00',45.7719,4.8902,'active',DATE_SUB(NOW(), INTERVAL 3 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (4,'Yaourts et laitages','Un lot de yaourts nature, de lait et de produits laitiers frais. À conserver au réfrigérateur.',3,2,'assets/images/laitages.jpg',1.50,10,'Lyon','69007',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'10:00','12:00',45.736,4.8371,'active',DATE_SUB(NOW(), INTERVAL 4 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (5,'Fruits de saison','Un panier de pommes, bananes, oranges et fruits de saison mûrs, prêts à être dégustés.',1,4,'assets/images/fruits.jpg',0.00,6,'Écully','69130',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'16:00','18:00',45.775,4.7789,'active',DATE_SUB(NOW(), INTERVAL 5 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (6,'Produits d’épicerie variés','Pâtes, bocaux et conserves non ouverts, avec dates et emballages vérifiés.',6,3,'assets/images/epicerie.jpg',0.00,20,'Tassin-la-Demi-Lune','69160',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'14:00','18:00',45.7611,4.775,'active',DATE_SUB(NOW(), INTERVAL 6 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (7,'Corbeille de pommes et poires','Deux kilos de pommes et poires de producteurs locaux, idéales pour les compotes.',1,2,'assets/images/fruits.jpg',2.50,9,'Lyon','69004',DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),'16:00','19:00',45.7775,4.8278,'active',DATE_SUB(NOW(), INTERVAL 7 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (8,'Baguettes de tradition','Un lot de trois baguettes artisanales du jour, à partager ou à congeler.',2,2,'assets/images/pains.jpg',1.00,14,'Villeurbanne','69100',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'18:00','20:00',45.77,4.88,'active',DATE_SUB(NOW(), INTERVAL 8 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (9,'Fromages et desserts lactés','Un assortiment de fromages et desserts lactés, dans le respect de la chaîne du froid.',3,2,'assets/images/laitages.jpg',3.00,7,'Caluire-et-Cuire','69300',DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),'11:00','13:00',45.7971,4.8421,'active',DATE_SUB(NOW(), INTERVAL 9 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (10,'Couscous aux légumes','Un plat végétarien cuisiné ce matin avec semoule et légumes de saison.',4,3,'assets/images/repas.jpg',0.00,18,'Lyon','69008',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'18:00','20:00',45.7336,4.869,'active',DATE_SUB(NOW(), INTERVAL 10 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (11,'Filets de poisson frais','Deux portions de poisson frais à cuisiner aujourd’hui. Transport dans un sac isotherme demandé.',5,2,'assets/images/repas.jpg',4.00,5,'Oullins','69600',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'16:00','18:00',45.7143,4.8078,'active',DATE_SUB(NOW(), INTERVAL 11 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (12,'Pâtes et conserves solidaires','Des produits secs et conserves pour préparer plusieurs repas en famille.',6,3,'assets/images/epicerie.jpg',0.00,25,'Bron','69500',DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY),'14:00','17:00',45.7386,4.913,'active',DATE_SUB(NOW(), INTERVAL 12 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (13,'Jus de fruits et boissons','Un lot de jus de fruits et boissons sans alcool, bouteilles scellées.',7,2,'assets/images/fruits.jpg',1.50,16,'Lyon','69006',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'15:00','18:00',45.7719,4.8528,'active',DATE_SUB(NOW(), INTERVAL 13 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (14,'Panier surprise du marché','Un assortiment surprise de produits frais disponibles à la fin du marché.',8,2,'assets/images/legumes.jpg',3.00,11,'Sainte-Foy-lès-Lyon','69110',DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),'12:00','14:00',45.7361,4.7963,'active',DATE_SUB(NOW(), INTERVAL 14 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (15,'Croissants et pains au chocolat','Six viennoiseries artisanales pour un petit-déjeuner ou un goûter partagé.',2,2,'assets/images/pains.jpg',2.50,8,'Lyon','69009',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'17:00','19:00',45.7808,4.8043,'active',DATE_SUB(NOW(), INTERVAL 15 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (16,'Légumes pour une soupe maison','Courgettes, pommes de terre, carottes et poireaux pour une soupe généreuse.',1,4,'assets/images/legumes.jpg',0.00,4,'Dardilly','69570',DATE_ADD(CURRENT_DATE, INTERVAL 4 DAY),'17:00','19:00',45.8066,4.753,'active',DATE_SUB(NOW(), INTERVAL 16 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (17,'Salades et bowls du jour','Des salades complètes avec céréales et légumes, préparées en cuisine ce matin.',4,2,'assets/images/repas.jpg',3.50,9,'Lyon','69003',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'13:00','15:00',45.76,4.859,'active',DATE_SUB(NOW(), INTERVAL 17 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (18,'Lot de yaourts nature','Huit yaourts nature en pots, à récupérer avec un sac isotherme.',3,3,'assets/images/laitages.jpg',0.00,6,'Vénissieux','69200',DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY),'10:00','12:00',45.6978,4.8854,'active',DATE_SUB(NOW(), INTERVAL 18 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (19,'Riz, lentilles et pois chiches','Un panier de produits secs riches en protéines végétales, emballages non ouverts.',6,2,'assets/images/epicerie.jpg',2.00,13,'Lyon','69005',DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),'15:00','18:00',45.758,4.8,'active',DATE_SUB(NOW(), INTERVAL 19 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (20,'Poulet rôti et accompagnement','Une portion de poulet rôti et de légumes. À consommer rapidement, informations sur place.',5,2,'assets/images/repas.jpg',4.50,4,'Meyzieu','69330',DATE_ADD(CURRENT_DATE, INTERVAL 0 DAY),'18:00','20:00',45.7661,5.0028,'active',DATE_SUB(NOW(), INTERVAL 20 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (21,'Smoothies aux fruits frais','Des bouteilles de smoothies préparés le jour même, sans sucre ajouté.',7,2,'assets/images/fruits.jpg',2.00,10,'Villeurbanne','69100',DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),'16:00','18:00',45.774,4.886,'active',DATE_SUB(NOW(), INTERVAL 21 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (22,'Panier solidaire familial','Un assortiment de fruits, de légumes et de produits secs pour une famille.',8,3,'assets/images/legumes.jpg',0.00,7,'Décines-Charpieu','69150',DATE_ADD(CURRENT_DATE, INTERVAL 5 DAY),'14:00','17:00',45.7691,4.9597,'active',DATE_SUB(NOW(), INTERVAL 22 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (23,'Oranges et bananes à partager','Des fruits mûrs de notre panier de la semaine, à partager entre voisins.',1,4,'assets/images/fruits.jpg',0.00,3,'Lyon','69001',DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),'17:00','19:00',45.769,4.83,'active',DATE_SUB(NOW(), INTERVAL 23 MINUTE));
INSERT INTO offres (id,titre,description,categorie_id,offreur_id,image,prix,quantite_disponible,ville,code_postal,date_disponibilite,heure_debut,heure_fin,latitude,longitude,statut,created_at) VALUES (24,'Pain de campagne et brioche','Un pain de campagne et une brioche artisanale, cuits aujourd’hui.',2,2,'assets/images/pains.jpg',1.80,6,'Saint-Priest','69800',DATE_ADD(CURRENT_DATE, INTERVAL 6 DAY),'17:00','19:00',45.6965,4.9439,'active',DATE_SUB(NOW(), INTERVAL 24 MINUTE));

COMMIT;
