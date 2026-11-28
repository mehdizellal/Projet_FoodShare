# Modèle logique natif FoodShare

La base réellement connectée est foodshare sur MySQL 8.0.19, port 3306. Elle contient **23 tables**, **27 clés étrangères compatibles** et **14 vues de lecture**. Les tables préexistantes sont conservées. La migration active est `20261127_native_schema_v2` ; les trois versions historiques sont inchangées.

```mermaid
erDiagram
 USERS ||--o| BUSINESS_PROFILES : configure
 USERS ||--o{ LISTINGS : publie
 CATEGORIES ||--o{ LISTINGS : classe
 LISTINGS ||--o{ LISTING_PHOTOS : illustre
 LISTINGS ||--o{ LISTING_ALLERGENS : contient
 ALLERGENS ||--o{ LISTING_ALLERGENS : definit
 USERS ||--o{ FAVORITES : sauvegarde
 LISTINGS |o--o{ FAVORITES : reference
 USERS |o--o{ FAVORITES : donneur_favori
 USERS ||--o{ RESERVATIONS : reserve
 LISTINGS ||--o{ RESERVATIONS : concerne
 RESERVATIONS ||--o{ RESERVATION_HISTORY : historise
 USERS |o--o{ RESERVATION_HISTORY : effectue
 RESERVATIONS ||--o{ REVIEWS : autorise
 USERS ||--o{ REVIEWS : auteur_et_cible
 LISTINGS ||--o{ LISTING_VIEWS : mesure
 USERS ||--o{ NOTIFICATIONS : recoit
 USERS |o--o{ CONTACT_MESSAGES : envoie
 USERS ||--o{ VERIFICATION_HISTORY : admin_et_donneur
```

| Table native | Clés et données utilisées |
| --- | --- |
| users | id INT signé ; email UNIQUE, mot_de_passe haché, nom/prenom, ville, téléphone, rôle natif, statut, photo, préférences et allergenes_evites JSON ; is_demo ajouté |
| business_profiles | id INT, user_id UNIQUE → users ; nom_commerce, type_commerce, siret, justificatif_path, statut_validation, dates ; description, contacts, photo, coordonnées et motif ajoutés |
| categories | id INT signé ; nom, slug UNIQUE, icone obligatoire, couleur, description ; 8 lignes conservées |
| listings | id INT signé ; donor_id → users, category_id → categories ; quantite et quantite_disponible DECIMAL(8,2), unité, dlc, retrait_debut/fin, adresse, ville, lat/lng, regimes JSON, statut, certification et conservation |
| listing_photos | id ; listing_id → listings, chemin, ordre |
| allergens | id INT signé ; nom UNIQUE, icone ; les 6 entrées existantes sont conservées |
| listing_allergens | PK(listing_id,allergen_id) ; FK listings et allergens |
| favorites | id ; user_id → users, listing_id nullable → listings, donor_id nullable → users ; UNIQUE(user_id,listing_id) ; les favoris de donneurs restent conservés |
| reservations | id INT signé ; listing_id → listings, beneficiary_id → users ; quantite DECIMAL(8,2), code_retrait VARCHAR(6) UNIQUE nullable, creneau obligatoire, statut natif ; instantanés de retrait, prix, unité et updated_at ajoutés |
| reservation_history | id ; reservation_id → reservations ; actor_id nullable → users ajouté, ancien/nouveau_statut, commentaire, date |
| reviews | id ; reservation_id → reservations, auteur_id/cible_id → users ; note, qualite_produit, ponctualite, courtoisie, commentaire, date ; conformite et UNIQUE(reservation_id,auteur_id) ajoutés |
| notifications | id ; user_id → users ; type, contenu, lien, lu, date |
| contact_messages | id ; user_id nullable → users ; nom, email, sujet, categorie, message, mail_status, created_at |
| auth_attempts | attempt_key CHAR(64) PK ; failures, window_start |
| listing_views | nouvelle table ; listing_id INT signé → listings, viewer_key haché, jour, beneficiaire ; UNIQUE(listing_id,viewer_key,jour) |
| verification_history | nouvelle table ; donor_id/admin_id INT signés → users ; decision, motif, created_at |
| schema_migrations | version PK, applied_at ; 001_integrated, 002_business_unique, 003_coordinate_pair, puis 20261127_native_schema_v2 |
| alerts, audit_logs, badges, messages, reports, user_badges | Tables préexistantes conservées ; leurs définitions et relations figurent dans database/schema.sql |

Les clés parentes historiques restent INT signés. Les nouvelles références reprennent leur COLUMN_TYPE réel, plutôt qu’imposer UNSIGNED. Les contrôles natifs des quantités, dates et paires de coordonnées restent actifs. La migration ne désactive jamais FOREIGN_KEY_CHECKS.

| Vue de lecture | Table(s) et correspondances principales |
| --- | --- |
| fs_users | users ; mot_de_passe → password_hash, rôle donneur_* → offreur, admin → administrateur, type_offreur calculé |
| fs_user_profiles | users ; id → user_id, préférences et contacts |
| fs_donor_profiles | business_profiles + users ; nom_commerce → nom_public, statut_validation → verification |
| fs_offres | listings ; donor_id → offreur_id, category_id → categorie_id, dlc → date_limite, quantite → quantite_totale, publiee/reservee → active |
| fs_commandes | reservations ; listing_id → offre_id, beneficiary_id → beneficiaire_id, retiree → recuperee |
| fs_favoris | favorites ; listing_id → offre_id ; seuls les favoris d’annonces sont exposés dans cette vue |
| fs_listing_photos / fs_listing_allergens / fs_listing_views | listing_id → offre_id ; ordre → position pour les photos |
| fs_reviews / fs_reservation_history | Alias d’auteur, donneur, réservation, dates et statuts attendus par les pages |
| fs_notifications / fs_auth_attempts / fs_contact_messages | Alias de message, date, compteur de connexion et statut d’envoi |

Les vues utilisent SQL SECURITY INVOKER et ne dupliquent aucune ligne. Les écritures de l’application ciblent explicitement les tables natives. Les rôles et statuts stockés restent ceux du schéma existant.

La migration ajoute les métadonnées de publication, de disponibilité et de réservation absentes. Elle déduit uniquement les dates/contacts déjà disponibles, sans inventer de coordonnées ou d’identité. Les instantanés d’adresse, instructions et créneau sont figés à la réservation. Le stock est diminué lors de la demande et ne doit être restitué qu’une fois.

Les formulaires actuels demandent des quantités entières ; le schéma conserve la précision décimale des données historiques. Les unités restent distinctes dans les statistiques. La validation d’un retrait et les avis après remise n’ont pas été simulés dans les tests de connexion : aucun aliment réel n’a été remis.

Définitions : database/schema.sql ; migration : database/migrations/20261127_native.php ; vues : database/migrations/20261127_native_views.php. Ne pas importer schema.sql dans une base existante : utiliser database/install.php.
