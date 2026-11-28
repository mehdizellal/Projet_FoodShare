-- Schéma natif FoodShare vérifié ; tables ordonnées selon leurs clés étrangères.
-- Pour une base VIDE uniquement ; ne pas réimporter sur foodshare existante.
SET NAMES utf8mb4;
CREATE TABLE `allergens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `auth_attempts` (
  `attempt_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `failures` int NOT NULL DEFAULT '0',
  `window_start` datetime NOT NULL,
  PRIMARY KEY (`attempt_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `badges` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `critere` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `palier` enum('bronze','argent','or') COLLATE utf8mb4_unicode_ci DEFAULT 'bronze',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `couleur` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT '#10B981',
  `description` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `schema_migrations` (
  `version` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('beneficiaire','donneur_particulier','donneur_pro','moderateur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'beneficiaire',
  `statut` enum('actif','en_attente','suspendu','banni') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `rayon_action_km` int DEFAULT '5',
  `score_confiance` decimal(3,2) DEFAULT '5.00',
  `token_activation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferences` text COLLATE utf8mb4_unicode_ci,
  `allergenes_evites` json DEFAULT NULL,
  `auth_version` int NOT NULL DEFAULT '1',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `date_inscription` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_derniere_connexion` datetime DEFAULT NULL,
  `is_demo` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role_statut` (`role`,`statut`),
  KEY `idx_users_ville` (`ville`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `verification_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `donor_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `decision` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motif` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fs_verification_donor_fk` (`donor_id`),
  KEY `fs_verification_admin_fk` (`admin_id`),
  CONSTRAINT `fs_verification_admin_fk` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fs_verification_donor_fk` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `alerts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `mot_cle` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` int DEFAULT NULL,
  `rayon_km` int DEFAULT '5',
  `active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `fk_alerts_user` (`user_id`),
  CONSTRAINT `fk_alerts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `business_profiles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `nom_commerce` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_commerce` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siret` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `justificatif_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut_validation` enum('en_attente','valide','rejete') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `date_soumission` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_validation` datetime DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `motif` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_user_unique` (`user_id`),
  CONSTRAINT `fk_business_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `contact_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `nom` varchar(201) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sujet` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categorie` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'assistance',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `mail_status` enum('pending','sent','failed','not_configured') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `contact_user_time` (`user_id`,`created_at`),
  CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `listings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `donor_id` int NOT NULL,
  `category_id` int NOT NULL,
  `titre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantite` decimal(8,2) NOT NULL,
  `quantite_disponible` decimal(8,2) NOT NULL,
  `unite` enum('portions','kg','pieces','paniers') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'portions',
  `max_reservations` int DEFAULT '1',
  `dlc` datetime NOT NULL,
  `retrait_debut` datetime NOT NULL,
  `retrait_fin` datetime NOT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_postal` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `regimes` json DEFAULT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `statut` enum('brouillon','publiee','reservee','retiree','expiree','annulee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'publiee',
  `recurrence` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `en_pause` tinyint(1) NOT NULL DEFAULT '0',
  `conditions_conservation` text COLLATE utf8mb4_unicode_ci,
  `instructions_retrait` text COLLATE utf8mb4_unicode_ci,
  `certifie_consommable` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `prix` decimal(8,2) NOT NULL DEFAULT '0.00',
  `type_offre` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'don_gratuit',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'assets/images/illustrations/community.svg',
  `date_preparation` date DEFAULT NULL,
  `disponible_debut` datetime DEFAULT NULL,
  `disponible_fin` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `validation_manuelle` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_listings_statut` (`statut`),
  KEY `idx_listings_dlc` (`dlc`),
  KEY `idx_listings_coords` (`lat`,`lng`),
  KEY `fk_listings_donor` (`donor_id`),
  KEY `fk_listings_category` (`category_id`),
  CONSTRAINT `fk_listings_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_listings_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ck_listing_coordinates` CHECK ((((`lat` is null) and (`lng` is null)) or ((`lat` is not null) and (`lng` is not null) and (`lat` between -(90) and 90) and (`lng` between -(180) and 180)))),
  CONSTRAINT `ck_listing_dates` CHECK (((`retrait_fin` > `retrait_debut`) and (`dlc` >= `retrait_fin`))),
  CONSTRAINT `ck_listing_stock` CHECK (((`quantite` > 0) and (`quantite_disponible` >= 0) and (`quantite_disponible` <= `quantite`)))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `contenu` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lien` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lu` tinyint(1) DEFAULT '0',
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notif_user` (`user_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `auteur_id` int NOT NULL,
  `cible_type` enum('listing','user','message','review') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cible_id` int NOT NULL,
  `motif` enum('produit_perime','fraude','comportement_inapproprie','contenu_choquant','autre') COLLATE utf8mb4_unicode_ci NOT NULL,
  `commentaire` text COLLATE utf8mb4_unicode_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('en_attente','traite','rejete') COLLATE utf8mb4_unicode_ci DEFAULT 'en_attente',
  `moderateur_id` int DEFAULT NULL,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_reports_auteur` (`auteur_id`),
  CONSTRAINT `fk_reports_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reservations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `listing_id` int NOT NULL,
  `beneficiary_id` int NOT NULL,
  `quantite` decimal(8,2) NOT NULL,
  `code_retrait` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_code_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creneau` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` enum('en_attente','confirmee','retiree','annulee','absence','expiree','refusee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `motif_annulation` text COLLATE utf8mb4_unicode_ci,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_retrait` datetime DEFAULT NULL,
  `retrait_debut` datetime DEFAULT NULL,
  `retrait_fin` datetime DEFAULT NULL,
  `adresse_retrait` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instructions_retrait` text COLLATE utf8mb4_unicode_ci,
  `prix_unitaire` decimal(8,2) NOT NULL DEFAULT '0.00',
  `montant_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `mode_paiement` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'a_la_recuperation',
  `unite` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'portions',
  `cash_received_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code_retrait` (`code_retrait`),
  KEY `idx_res_beneficiary_active` (`beneficiary_id`,`statut`),
  KEY `idx_res_statut` (`statut`),
  KEY `idx_res_code` (`code_retrait`),
  KEY `fk_res_listing` (`listing_id`),
  CONSTRAINT `fk_res_beneficiary` FOREIGN KEY (`beneficiary_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ck_res_quantity` CHECK ((`quantite` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reservation_id` int NOT NULL,
  `auteur_id` int NOT NULL,
  `cible_id` int NOT NULL,
  `note` tinyint NOT NULL,
  `commentaire` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualite_produit` tinyint DEFAULT NULL,
  `ponctualite` tinyint DEFAULT NULL,
  `courtoisie` tinyint DEFAULT NULL,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  `conformite` tinyint DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fs_review_reservation_author` (`reservation_id`,`auteur_id`),
  KEY `fk_reviews_auteur` (`auteur_id`),
  KEY `fk_reviews_cible` (`cible_id`),
  CONSTRAINT `fk_reviews_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_cible` FOREIGN KEY (`cible_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_chk_1` CHECK ((`note` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `user_badges` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `badge_id` int NOT NULL,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_ub_user` (`user_id`),
  KEY `fk_ub_badge` (`badge_id`),
  CONSTRAINT `fk_ub_badge` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `favorites` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `listing_id` int DEFAULT NULL,
  `donor_id` int DEFAULT NULL,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `favorites_user_listing_unique` (`user_id`,`listing_id`),
  KEY `fk_fav_listing` (`listing_id`),
  KEY `fk_fav_donor` (`donor_id`),
  CONSTRAINT `fk_fav_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `listing_allergens` (
  `listing_id` int NOT NULL,
  `allergen_id` int NOT NULL,
  PRIMARY KEY (`listing_id`,`allergen_id`),
  KEY `fk_la_allergen` (`allergen_id`),
  CONSTRAINT `fk_la_allergen` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_la_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `listing_photos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `listing_id` int NOT NULL,
  `chemin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `fk_photos_listing` (`listing_id`),
  CONSTRAINT `fk_photos_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `listing_views` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `listing_id` int NOT NULL,
  `viewer_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jour` date NOT NULL,
  `beneficiaire` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `view_daily` (`listing_id`,`viewer_key`,`jour`),
  CONSTRAINT `fs_view_listing_fk` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reservation_id` int NOT NULL,
  `sender_id` int NOT NULL,
  `contenu` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lu` tinyint(1) DEFAULT '0',
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_messages_res` (`reservation_id`),
  KEY `fk_messages_sender` (`sender_id`),
  CONSTRAINT `fk_messages_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reservation_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reservation_id` int NOT NULL,
  `ancien_statut` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nouveau_statut` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `commentaire` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date` datetime DEFAULT CURRENT_TIMESTAMP,
  `actor_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_history_res` (`reservation_id`),
  KEY `fs_history_actor_fk` (`actor_id`),
  CONSTRAINT `fk_history_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fs_history_actor_fk` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
